<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

/** Session History — past AI chat sessions, self-checks and support bookings. */
$userId = current_user_id();
$db = mindpulse_db();

$stmt = $db->prepare("
    SELECT DATE(created_at) AS day,
           COUNT(*) AS message_count,
           SUBSTRING_INDEX(GROUP_CONCAT(topic ORDER BY created_at), ',', 1) AS first_topic
    FROM chat_messages
    WHERE user_id = ? AND sender = 'user'
    GROUP BY DATE(created_at)
    ORDER BY day DESC
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$chatDays = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/self_check_questions.php';

$stmt = $db->prepare('SELECT id, age_group, answers_json, total_score, concern_band, created_at FROM self_checks WHERE user_id = ? ORDER BY created_at DESC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$selfChecks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
foreach ($selfChecks as &$sc) {
    $decoded = json_decode($sc['answers_json'], true);
    $sc['question_count'] = is_array($decoded['answers'] ?? null) ? count($decoded['answers']) : 7;
    $sc['age_label'] = SELF_CHECK_AGE_GROUPS[$sc['age_group']] ?? null;
}
unset($sc);

$stmt = $db->prepare("
    SELECT b.status, t.full_name, t.role, s.slot_start
    FROM bookings b
    JOIN therapists t ON t.id = b.therapist_id
    JOIN therapist_slots s ON s.id = b.slot_id
    WHERE b.user_id = ?
    ORDER BY s.slot_start DESC
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Session History — MindPulse';
$activeNav = 'history';
require __DIR__ . '/includes/header.php';
?>
<h1 class="mp-page-title">Session History</h1>
<p class="mp-page-sub">A record of your past conversations, self-checks and support sessions.</p>

<div class="mp-grid cols-2">
  <div class="mp-card">
    <h3 style="margin-top:0;color:var(--mp-navy);">AI Chat sessions</h3>
    <?php if (!$chatDays): ?>
      <p style="color:var(--mp-muted);font-size:0.9rem;">No chat sessions yet.</p>
    <?php else: ?>
      <table class="mp-table">
        <thead><tr><th>Date</th><th>Messages</th><th>Main topic</th></tr></thead>
        <tbody>
          <?php foreach ($chatDays as $d): ?>
            <tr>
              <td><?= date('d M Y', strtotime($d['day'])) ?></td>
              <td><?= (int) $d['message_count'] ?></td>
              <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $d['first_topic'] ?? 'general'))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <a href="chat.php" class="mp-btn secondary small" style="margin-top:12px;">Continue chatting</a>
    <?php endif; ?>
  </div>

  <div class="mp-card">
    <h3 style="margin-top:0;color:var(--mp-navy);">Self-checks</h3>
    <?php if (!$selfChecks): ?>
      <p style="color:var(--mp-muted);font-size:0.9rem;">No self-checks yet.</p>
    <?php else: ?>
      <table class="mp-table">
        <thead><tr><th>Date</th><th>Age group</th><th>Score</th><th>Band</th></tr></thead>
        <tbody>
          <?php foreach ($selfChecks as $s): ?>
            <tr>
              <td><?= date('d M Y', strtotime($s['created_at'])) ?></td>
              <td><?= htmlspecialchars($s['age_label'] ?? '—') ?></td>
              <td><?= (int) $s['total_score'] ?>/<?= $s['question_count'] * 3 ?></td>
              <td><span class="mp-badge <?= htmlspecialchars($s['concern_band']) ?>"><?= ucfirst($s['concern_band']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<div class="mp-card" style="margin-top:22px;">
  <h3 style="margin-top:0;color:var(--mp-navy);">Professional Support sessions</h3>
  <?php if (!$bookings): ?>
    <p style="color:var(--mp-muted);font-size:0.9rem;">No sessions booked yet.</p>
  <?php else: ?>
    <table class="mp-table">
      <thead><tr><th>Date</th><th>Professional</th><th>Role</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($bookings as $b): ?>
          <tr>
            <td><?= date('d M Y, H:i', strtotime($b['slot_start'])) ?></td>
            <td><?= htmlspecialchars($b['full_name']) ?></td>
            <td><?= ucfirst($b['role']) ?></td>
            <td><span class="mp-badge <?= $b['status'] === 'confirmed' ? 'low' : ($b['status'] === 'cancelled' ? 'high' : 'mild') ?>"><?= ucfirst($b['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
