<?php
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged_in();

/**
 * Forgot Password — request step.
 *
 * NOTE: This project doesn't send emails yet (see README "Limitations").
 * When it runs on your own computer, the reset link is shown on screen in a
 * "demo mode" box. On a public website the link is never created or shown,
 * because anyone could type someone else's email and take over the account.
 */
$isLocalDemo = env('APP_ENV', 'production') === 'local'
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && in_array(strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')), ['localhost', '127.0.0.1', '[::1]'], true);

$errors = [];
$resetLink = null;
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $submitted = true;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif ($isLocalDemo) {
            $db = mindpulse_db();
            $stmt = $db->prepare('SELECT id, full_name FROM users WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', time() + 1800); // 30 minutes
                $stmt = $db->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)');
                $stmt->bind_param('iss', $user['id'], $token, $expiresAt);
                $stmt->execute();

                $base = rtrim(env('APP_URL', ''), '/');
                $resetLink = ($base !== '' ? $base . '/' : '') . 'reset_password.php?token=' . $token;
            }
            // Deliberately no "email not found" error here, to avoid confirming
            // which emails are registered — same message either way.
        }
    }
}

$pageTitle = 'Forgot password — MindPulse';
$mainNarrow = true;
require __DIR__ . '/includes/header.php';
?>
<div class="mp-auth-wrap">
  <div class="mp-auth-card mp-card">
    <div class="mp-auth-logo">
      <img src="assets/img/mindpulse_icon.jpg" alt="MindPulse logo" class="mp-auth-icon">
      <div class="mp-auth-wordmark">Mind<span class="pulse">Pulse</span></div>
      <strong class="mp-auth-welcome">Reset your password</strong>
    </div>

    <?php foreach ($errors as $e): ?>
      <div class="mp-alert error"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <?php if ($submitted && !$errors): ?>
      <?php if ($resetLink): ?>
        <div class="mp-alert info">
          <strong>Demo mode:</strong> this project doesn't have email sending configured, so here's your reset link directly
          (in a real deployment this would be emailed to you instead):
        </div>
        <div class="mp-card" style="background:#FCFCFF;word-break:break-all;margin-bottom:18px;">
          <a href="<?= htmlspecialchars($resetLink) ?>"><?= htmlspecialchars($resetLink) ?></a>
        </div>
        <p style="color:var(--mp-muted);font-size:0.85rem;">This link expires in 30 minutes and can only be used once.</p>
      <?php elseif (!$isLocalDemo): ?>
        <div class="mp-alert info">Password reset by email isn't available on this website yet. Please contact the MindPulse team.</div>
      <?php else: ?>
        <div class="mp-alert success">If an account exists for that email, a reset link has been generated.</div>
      <?php endif; ?>
      <div class="mp-auth-footer"><a href="login.php">Back to log in</a></div>
    <?php else: ?>
      <p class="mp-page-sub" style="margin-top:-6px;">Enter the email on your account and we'll help you reset your password.</p>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mp-field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" required autofocus>
        </div>
        <button type="submit" class="mp-btn block">Send reset link</button>
      </form>
      <div class="mp-auth-footer">Remembered it? <a href="login.php">Log in</a></div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
