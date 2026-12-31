<?php
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged_in();

$errors = [];
$done = false;
$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$tokenRow = null;

if ($token !== '') {
    $db = mindpulse_db();
    $stmt = $db->prepare('SELECT id, user_id, expires_at, used_at FROM password_resets WHERE token = ?');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $tokenRow = $stmt->get_result()->fetch_assoc();
}

$validToken = $tokenRow && !$tokenRow['used_at'] && strtotime($tokenRow['expires_at']) > time();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (!$errors) {
            $db = mindpulse_db();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $tokenRow['user_id']);
            $stmt->execute();

            $stmt = $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
            $stmt->bind_param('i', $tokenRow['id']);
            $stmt->execute();

            $done = true;
        }
    }
}

$pageTitle = 'Reset password — MindPulse';
$mainNarrow = true;
require __DIR__ . '/includes/header.php';
?>
<div class="mp-auth-wrap">
  <div class="mp-auth-card mp-card">
    <div class="mp-auth-logo">
      <img src="assets/img/mindpulse_icon.jpg" alt="MindPulse logo" class="mp-auth-icon">
      <div class="mp-auth-wordmark">Mind<span class="pulse">Pulse</span></div>
      <strong class="mp-auth-welcome">Set a new password</strong>
    </div>

    <?php if ($done): ?>
      <div class="mp-alert success">Your password has been reset. You can log in with your new password now.</div>
      <a href="login.php" class="mp-btn block">Go to log in</a>
    <?php elseif (!$validToken): ?>
      <div class="mp-alert error">This reset link is invalid, already used, or has expired.</div>
      <a href="forgot_password.php" class="mp-btn block">Request a new link</a>
    <?php else: ?>
      <?php foreach ($errors as $e): ?>
        <div class="mp-alert error"><?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <div class="mp-field">
          <label for="password">New password</label>
          <input type="password" id="password" name="password" required minlength="8" autofocus>
          <div class="hint">At least 8 characters.</div>
        </div>
        <div class="mp-field">
          <label for="confirm_password">Confirm new password</label>
          <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
        </div>
        <button type="submit" class="mp-btn block">Reset password</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
