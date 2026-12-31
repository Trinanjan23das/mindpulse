<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$db = mindpulse_db();

// Small "at a glance" stats to make the dashboard feel alive rather than just a menu.
$userId = current_user_id();

$stmt = $db->prepare('SELECT concern_band, created_at FROM self_checks WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$lastCheck = $stmt->get_result()->fetch_assoc();

$stmt = $db->prepare('SELECT COUNT(*) AS n FROM chat_messages WHERE user_id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$chatCount = (int) $stmt->get_result()->fetch_assoc()['n'];

$stmt = $db->prepare("SELECT COUNT(*) AS n FROM bookings WHERE user_id = ? AND status IN ('pending','confirmed')");
$stmt->bind_param('i', $userId);
$stmt->execute();
$upcomingBookings = (int) $stmt->get_result()->fetch_assoc()['n'];

$pageTitle = 'Dashboard — MindPulse';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<h1 class="mp-page-title">Hi <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?> 👋</h1>
<p class="mp-page-sub">Here's your MindPulse space. Everything here is private to you.</p>

<div class="mp-grid cols-3" style="margin-bottom:28px;">
  <div class="mp-card" style="border-top:4px solid var(--mp-teal);">
    <div style="font-size:0.8rem;color:var(--mp-muted);margin-bottom:6px;">Latest self-check</div>
    <?php if ($lastCheck): ?>
      <span class="mp-badge <?= htmlspecialchars($lastCheck['concern_band']) ?>"><?= ucfirst($lastCheck['concern_band']) ?> concern</span>
      <div style="font-size:0.8rem;color:var(--mp-muted);margin-top:8px;"><?= date('d M Y', strtotime($lastCheck['created_at'])) ?></div>
    <?php else: ?>
      <div style="color:var(--mp-muted);font-size:0.9rem;">No self-check yet.</div>
    <?php endif; ?>
  </div>
  <div class="mp-card" style="border-top:4px solid var(--mp-purple);">
    <div style="font-size:0.8rem;color:var(--mp-muted);margin-bottom:6px;">AI Chat messages</div>
    <div style="font-size:1.6rem;font-weight:700;color:var(--mp-navy);"><?= $chatCount ?></div>
  </div>
  <div class="mp-card" style="border-top:4px solid var(--mp-blue);">
    <div style="font-size:0.8rem;color:var(--mp-muted);margin-bottom:6px;">Upcoming sessions</div>
    <div style="font-size:1.6rem;font-weight:700;color:var(--mp-navy);"><?= $upcomingBookings ?></div>
  </div>
</div>

<div class="mp-grid cols-3">
  <a href="chat.php" class="mp-tile accent-purple">
    <div class="icon">💬</div>
    <h3>AI Chat</h3>
    <p>Talk through what's on your mind in English or Romanized Hindi/Bengali.</p>
  </a>
  <a href="self_check.php" class="mp-tile accent-teal">
    <div class="icon">📝</div>
    <h3>Self Check</h3>
    <p>An age-tailored questionnaire to understand how you've been feeling.</p>
  </a>
  <a href="progress.php" class="mp-tile accent-amber">
    <div class="icon">📈</div>
    <h3>Progress</h3>
    <p>See how your mood signal has trended over time.</p>
  </a>
  <a href="resources.php" class="mp-tile accent-coral">
    <div class="icon">📚</div>
    <h3>Resources</h3>
    <p>Articles, exercises and tools matched to what you need right now.</p>
  </a>
  <a href="support.php" class="mp-tile accent-blue">
    <div class="icon">🩺</div>
    <h3>Professional Support</h3>
    <p>Book time with a verified psychologist, psychiatrist or counsellor.</p>
  </a>
  <a href="history.php" class="mp-tile accent-pink">
    <div class="icon">🕑</div>
    <h3>Session History</h3>
    <p>Revisit past conversations and self-checks.</p>
  </a>
  <a href="profile.php" class="mp-tile accent-purple">
    <div class="icon">👤</div>
    <h3>My Profile</h3>
    <p>Manage your personal information and preferences.</p>
  </a>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
