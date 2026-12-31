<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = current_user_id();
$db = mindpulse_db();
$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $formType = $_POST['form_type'] ?? '';

        if ($formType === 'profile') {
            $fullName = trim($_POST['full_name'] ?? '');
            $language = trim($_POST['preferred_language'] ?? 'English');

            if ($fullName === '' || mb_strlen($fullName) > 120) {
                $errors[] = 'Please enter a valid name.';
            } else {
                $stmt = $db->prepare('UPDATE users SET full_name = ?, preferred_language = ? WHERE id = ?');
                $stmt->bind_param('ssi', $fullName, $language, $userId);
                $stmt->execute();
                $success = 'Profile updated.';
            }
        } elseif ($formType === 'password') {
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            $stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            if (!$row || !password_verify($current, $row['password_hash'])) {
                $errors[] = 'Current password is incorrect.';
            } elseif (mb_strlen($new) < 8) {
                $errors[] = 'New password must be at least 8 characters.';
            } elseif ($new !== $confirm) {
                $errors[] = 'New passwords do not match.';
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->bind_param('si', $hash, $userId);
                $stmt->execute();
                $success = 'Password changed successfully.';
            }
        }
    }
}

$stmt = $db->prepare('SELECT full_name, email, preferred_language, created_at FROM users WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$pageTitle = 'My Profile — MindPulse';
$activeNav = '';
require __DIR__ . '/includes/header.php';
?>
<h1 class="mp-page-title">My Profile</h1>
<p class="mp-page-sub">Manage your personal information and preferences.</p>

<?php foreach ($errors as $e): ?><div class="mp-alert error"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
<?php if ($success): ?><div class="mp-alert success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="mp-grid cols-2">
  <div class="mp-card">
    <h3 style="margin-top:0;color:var(--mp-navy);">Personal information</h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="profile">
      <div class="mp-field">
        <label>Email</label>
        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>
      </div>
      <div class="mp-field">
        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
      </div>
      <div class="mp-field">
        <label for="preferred_language">Preferred language</label>
        <select id="preferred_language" name="preferred_language">
          <?php foreach (['English', 'Romanized Hindi', 'Romanized Bengali'] as $lang): ?>
            <option value="<?= $lang ?>" <?= $user['preferred_language'] === $lang ? 'selected' : '' ?>><?= $lang ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mp-field hint">Member since <?= date('d M Y', strtotime($user['created_at'])) ?></div>
      <button type="submit" class="mp-btn">Save changes</button>
    </form>
  </div>

  <div class="mp-card">
    <h3 style="margin-top:0;color:var(--mp-navy);">Change password</h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="password">
      <div class="mp-field">
        <label for="current_password">Current password</label>
        <input type="password" id="current_password" name="current_password" required>
      </div>
      <div class="mp-field">
        <label for="new_password">New password</label>
        <input type="password" id="new_password" name="new_password" required minlength="8">
      </div>
      <div class="mp-field">
        <label for="confirm_password">Confirm new password</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
      </div>
      <button type="submit" class="mp-btn secondary">Change password</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
