<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

/**
 * Professional Support (process 4.0 Licensed Therapy).
 * 4.1 Verify User & Provider -> 4.2 Schedule Session happen here: the user
 * picks an open slot, and the booking is created inside a transaction with a
 * row lock on the slot so two users can never book the same slot (no double-booking).
 */
$userId = current_user_id();
$db = mindpulse_db();
$message = $_SESSION['support_flash_ok'] ?? null;
$error = $_SESSION['support_flash_err'] ?? null;
unset($_SESSION['support_flash_ok'], $_SESSION['support_flash_err']);

/**
 * Rolling availability: keep every professional stocked with open slots for the
 * next 7 days (10:00, 15:00, 17:00). Seed slots were created relative to the
 * import date, so without this the list goes empty a few days later.
 * Idempotent: an existing slot at the same start time is never duplicated.
 */
function mindpulse_ensure_open_slots(mysqli $db): void
{
    $res = $db->query("SELECT t.id,
        (SELECT COUNT(*) FROM therapist_slots s WHERE s.therapist_id = t.id AND s.is_booked = 0 AND s.slot_start >= NOW()) AS open_cnt
        FROM therapists t");
    if (!$res) {
        return;
    }
    $ins = $db->prepare(
        "INSERT INTO therapist_slots (therapist_id, slot_start, slot_end)
         SELECT ?, DATE_ADD(CURDATE(), INTERVAL ? DAY) + INTERVAL ? HOUR,
                   DATE_ADD(CURDATE(), INTERVAL ? DAY) + INTERVAL ? HOUR + INTERVAL 45 MINUTE
         FROM DUAL
         WHERE NOT EXISTS (SELECT 1 FROM therapist_slots
                           WHERE therapist_id = ? AND slot_start = DATE_ADD(CURDATE(), INTERVAL ? DAY) + INTERVAL ? HOUR)"
    );
    if (!$ins) {
        return;
    }
    while ($t = $res->fetch_assoc()) {
        if ((int) $t['open_cnt'] >= 6) {
            continue;
        }
        $tid = (int) $t['id'];
        for ($d = 1; $d <= 7; $d++) {
            foreach ([10, 15, 17] as $h) {
                $ins->bind_param('iiiiiiii', $tid, $d, $h, $d, $h, $tid, $d, $h);
                $ins->execute();
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'book') {
            $slotId = (int) ($_POST['slot_id'] ?? 0);
            $note = trim($_POST['note'] ?? '');

            $db->begin_transaction();
            try {
                // Lock the slot row so a concurrent booking request can't grab it too.
                $stmt = $db->prepare('SELECT id, therapist_id, is_booked FROM therapist_slots WHERE id = ? FOR UPDATE');
                $stmt->bind_param('i', $slotId);
                $stmt->execute();
                $slot = $stmt->get_result()->fetch_assoc();

                if (!$slot) {
                    throw new RuntimeException('That slot no longer exists.');
                }
                if ((int) $slot['is_booked'] === 1) {
                    throw new RuntimeException('Sorry, that slot was just booked by someone else. Please pick another.');
                }

                // A cancelled booking still holds the UNIQUE slot_id; clear it so the slot can be booked again.
                $stmt = $db->prepare('DELETE FROM bookings WHERE slot_id = ? AND status = "cancelled"');
                $stmt->bind_param('i', $slotId);
                $stmt->execute();

                $stmt = $db->prepare('UPDATE therapist_slots SET is_booked = 1 WHERE id = ?');
                $stmt->bind_param('i', $slotId);
                $stmt->execute();

                $stmt = $db->prepare('INSERT INTO bookings (user_id, therapist_id, slot_id, status, user_note, confirmed_at) VALUES (?, ?, ?, "confirmed", ?, NOW())');
                $stmt->bind_param('iiis', $userId, $slot['therapist_id'], $slotId, $note);
                $stmt->execute();
                $bookingId = $db->insert_id;

                $stmt = $db->prepare('INSERT INTO progress_logs (user_id, source, source_id, note) VALUES (?, "therapy_session", ?, "Booked a professional support session")');
                $stmt->bind_param('ii', $userId, $bookingId);
                $stmt->execute();

                $db->commit();
                $message = 'Your session is confirmed. You can see it under "Your upcoming sessions" below.';
            } catch (Throwable $e) {
                $db->rollback();
                $error = $e->getMessage();
            }
        } elseif ($action === 'cancel') {
            $bookingId = (int) ($_POST['booking_id'] ?? 0);
            $db->begin_transaction();
            try {
                $stmt = $db->prepare('SELECT slot_id FROM bookings WHERE id = ? AND user_id = ? AND status IN ("pending","confirmed") FOR UPDATE');
                $stmt->bind_param('ii', $bookingId, $userId);
                $stmt->execute();
                $booking = $stmt->get_result()->fetch_assoc();

                if (!$booking) {
                    throw new RuntimeException('Booking not found.');
                }

                $stmt = $db->prepare('UPDATE bookings SET status = "cancelled" WHERE id = ?');
                $stmt->bind_param('i', $bookingId);
                $stmt->execute();

                $stmt = $db->prepare('UPDATE therapist_slots SET is_booked = 0 WHERE id = ?');
                $stmt->bind_param('i', $booking['slot_id']);
                $stmt->execute();

                $db->commit();
                $message = 'Your session has been cancelled.';
            } catch (Throwable $e) {
                $db->rollback();
                $error = $e->getMessage();
            }
        }
    }
}

// Post/Redirect/Get: after a booking or cancel, redirect so Back/Refresh never re-submits the form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($message) { $_SESSION['support_flash_ok'] = $message; }
    if ($error)   { $_SESSION['support_flash_err'] = $error; }
    header('Location: support.php');
    exit;
}

mindpulse_ensure_open_slots($db);

// Upcoming sessions for this user.
$stmt = $db->prepare("
    SELECT b.id, b.status, t.full_name, t.role, s.slot_start, s.slot_end
    FROM bookings b
    JOIN therapists t ON t.id = b.therapist_id
    JOIN therapist_slots s ON s.id = b.slot_id
    WHERE b.user_id = ? AND b.status IN ('pending','confirmed') AND s.slot_start >= NOW()
    ORDER BY s.slot_start ASC
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$myBookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Therapists with their open upcoming slots.
$therapists = $db->query('SELECT id, full_name, role, specialization, bio FROM therapists ORDER BY full_name')->fetch_all(MYSQLI_ASSOC);
$slotsByTherapist = [];
$slotRes = $db->query('SELECT id, therapist_id, slot_start, slot_end FROM therapist_slots WHERE is_booked = 0 AND slot_start >= NOW() ORDER BY slot_start ASC');
while ($row = $slotRes->fetch_assoc()) {
    $slotsByTherapist[$row['therapist_id']][] = $row;
}

$pageTitle = 'Professional Support — MindPulse';
$activeNav = 'support';
require __DIR__ . '/includes/header.php';
?>
<h1 class="mp-page-title">Professional Support</h1>
<p class="mp-page-sub">Book a session with a verified psychologist, psychiatrist or counsellor. This is a pathway to qualified human support, not a replacement for it.</p>

<?php if ($message): ?><div class="mp-alert success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="mp-alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php if ($myBookings): ?>
  <h3 style="color:var(--mp-navy);">Your upcoming sessions</h3>
  <div class="mp-grid cols-2" style="margin-bottom:28px;">
    <?php foreach ($myBookings as $b): ?>
      <div class="mp-card">
        <div class="mp-badge <?= $b['status'] === 'confirmed' ? 'low' : 'mild' ?>"><?= ucfirst($b['status']) ?></div>
        <h4 style="margin:10px 0 4px;color:var(--mp-navy);"><?= htmlspecialchars($b['full_name']) ?> <span style="font-weight:400;color:var(--mp-muted);">(<?= ucfirst($b['role']) ?>)</span></h4>
        <p style="margin:0 0 12px;color:var(--mp-muted);font-size:0.9rem;"><?= date('D, d M Y · H:i', strtotime($b['slot_start'])) ?> – <?= date('H:i', strtotime($b['slot_end'])) ?></p>
        <form method="post" onsubmit="return confirm('Cancel this session?');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="cancel">
          <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
          <button type="submit" class="mp-btn secondary small">Cancel session</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<h3 style="color:var(--mp-navy);">Available professionals</h3>
<div class="mp-grid cols-2">
  <?php foreach ($therapists as $t): ?>
    <div class="mp-card">
      <h4 style="margin:0 0 2px;color:var(--mp-navy);"><?= htmlspecialchars($t['full_name']) ?></h4>
      <div style="color:var(--mp-purple-dark);font-size:0.85rem;font-weight:600;margin-bottom:6px;"><?= ucfirst($t['role']) ?> · <?= htmlspecialchars($t['specialization']) ?></div>
      <p style="color:var(--mp-muted);font-size:0.88rem;margin:0 0 14px;"><?= htmlspecialchars($t['bio']) ?></p>

      <?php $slots = $slotsByTherapist[$t['id']] ?? []; ?>
      <?php if (!$slots): ?>
        <p style="font-size:0.85rem;color:var(--mp-muted);">No open slots right now.</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($slots as $s): ?>
            <form method="post" style="display:flex;align-items:center;justify-content:space-between;gap:10px;border:1px solid var(--mp-border);border-radius:10px;padding:8px 12px;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="book">
              <input type="hidden" name="slot_id" value="<?= $s['id'] ?>">
              <span style="font-size:0.87rem;"><?= date('D, d M · H:i', strtotime($s['slot_start'])) ?></span>
              <button type="submit" class="mp-btn small">Book</button>
            </form>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
