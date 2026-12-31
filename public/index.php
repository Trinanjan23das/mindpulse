<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user_id()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
