<?php
/**
 * Shared page header/nav. Include after auth.php is loaded and $pageTitle is set.
 * Expects (optional): $pageTitle, $activeNav (one of: dashboard, chat, selfcheck, resources, support, history, profile)
 */
$__user = current_user();
$__activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'MindPulse') ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="mp-shell">
  <nav class="mp-nav">
    <a href="<?= $__user ? 'dashboard.php' : 'index.php' ?>" class="mp-brand">
      <img src="assets/img/mindpulse_icon.jpg" alt="MindPulse logo">
      Mind<span class="pulse">Pulse</span>
    </a>
    <?php if ($__user): ?>
    <div class="mp-nav-links">
      <a href="dashboard.php" class="<?= $__activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="chat.php" class="<?= $__activeNav === 'chat' ? 'active' : '' ?>">AI Chat</a>
      <a href="self_check.php" class="<?= $__activeNav === 'selfcheck' ? 'active' : '' ?>">Self Check</a>
      <a href="progress.php" class="<?= $__activeNav === 'progress' ? 'active' : '' ?>">Progress</a>
      <a href="resources.php" class="<?= $__activeNav === 'resources' ? 'active' : '' ?>">Resources</a>
      <a href="support.php" class="<?= $__activeNav === 'support' ? 'active' : '' ?>">Professional Support</a>
      <a href="history.php" class="<?= $__activeNav === 'history' ? 'active' : '' ?>">History</a>
    </div>
    <div class="mp-nav-user">
      <a href="profile.php" class="mp-avatar" title="<?= htmlspecialchars($__user['full_name']) ?>"><?= htmlspecialchars(initials($__user['full_name'])) ?></a>
      <a href="logout.php" class="mp-btn secondary small">Log out</a>
    </div>
    <?php else: ?>
    <div class="mp-nav-user">
      <a href="login.php" class="mp-btn secondary small">Log in</a>
      <a href="register.php" class="mp-btn small">Sign up</a>
    </div>
    <?php endif; ?>
  </nav>
  <main class="mp-main<?= ($mainNarrow ?? false) ? ' narrow' : '' ?>">
    <?php if ($__user && $__activeNav !== 'dashboard'): ?>
    <div class="mp-backbar">
      <a href="dashboard.php" onclick="if(document.referrer && document.referrer.indexOf(location.host)!==-1){history.back();return false;}">&larr; Back</a>
      <a href="dashboard.php">Dashboard</a>
    </div>
    <?php endif; ?>
