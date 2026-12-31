<?php
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged_in();

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $db = mindpulse_db();
        $stmt = $db->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Incorrect email or password.';
        } else {
            $upd = $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
            $upd->bind_param('i', $user['id']);
            $upd->execute();
            login_user((int) $user['id']);
            header('Location: dashboard.php');
            exit;
        }
    }
}

$pageTitle = 'Log in — MindPulse';
$mainNarrow = true;
require __DIR__ . '/includes/header.php';
?>
<div class="mp-auth-wrap">
  <div class="mp-auth-card mp-card">
    <div class="mp-auth-logo">
      <img src="assets/img/mindpulse_icon.jpg" alt="MindPulse logo" class="mp-auth-icon">
      <div class="mp-auth-wordmark">Mind<span class="pulse">Pulse</span></div>
      <strong class="mp-auth-welcome">Welcome back</strong>
    </div>

    <?php foreach ($errors as $e): ?>
      <div class="mp-alert error"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mp-field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required autofocus>
      </div>
      <div class="mp-field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
      </div>
      <div class="mp-forgot-link"><a href="forgot_password.php">Forgot password?</a></div>
      <button type="submit" class="mp-btn block">Log in</button>
    </form>
    <div class="mp-auth-footer">New to MindPulse? <a href="register.php">Create an account</a></div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
