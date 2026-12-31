<?php
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged_in();

$errors = [];
$old = ['full_name' => '', 'email' => '', 'preferred_language' => 'English'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $old['full_name'] = trim($_POST['full_name'] ?? '');
        $old['email'] = trim($_POST['email'] ?? '');
        $old['preferred_language'] = trim($_POST['preferred_language'] ?? 'English');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($old['full_name'] === '' || mb_strlen($old['full_name']) > 120) {
            $errors[] = 'Please enter your full name.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (!$errors) {
            $db = mindpulse_db();
            $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->bind_param('s', $old['email']);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $errors[] = 'An account with this email already exists. Try logging in instead.';
            }
        }

        if (!$errors) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO users (full_name, email, password_hash, preferred_language) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $old['full_name'], $old['email'], $hash, $old['preferred_language']);
            $stmt->execute();
            login_user($db->insert_id);
            header('Location: dashboard.php');
            exit;
        }
    }
}

$pageTitle = 'Create your account — MindPulse';
$mainNarrow = true;
require __DIR__ . '/includes/header.php';
?>
<div class="mp-auth-wrap">
  <div class="mp-auth-card mp-card">
    <div class="mp-auth-logo">
      <img src="assets/img/mindpulse_icon.jpg" alt="MindPulse logo" class="mp-auth-icon">
      <div class="mp-auth-wordmark">Mind<span class="pulse">Pulse</span></div>
      <strong class="mp-auth-welcome">Create your account</strong>
    </div>

    <?php foreach ($errors as $e): ?>
      <div class="mp-alert error"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mp-field">
        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($old['full_name']) ?>" required>
      </div>
      <div class="mp-field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" required>
      </div>
      <div class="mp-field">
        <label for="preferred_language">Preferred language</label>
        <select id="preferred_language" name="preferred_language">
          <?php foreach (['English', 'Romanized Hindi', 'Romanized Bengali'] as $lang): ?>
            <option value="<?= $lang ?>" <?= $old['preferred_language'] === $lang ? 'selected' : '' ?>><?= $lang ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mp-field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="8">
        <div class="hint">At least 8 characters.</div>
      </div>
      <div class="mp-field">
        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
      </div>
      <button type="submit" class="mp-btn block">Create account</button>
    </form>
    <div class="mp-auth-footer">Already have an account? <a href="login.php">Log in</a></div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
