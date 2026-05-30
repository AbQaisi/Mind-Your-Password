<?php
require_once 'includes/functions.php';
require_once 'includes/recaptcha.php';
start_session();

if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('user/dashboard.php');
    }
}

$lockout_until   = (int)($_GET['until'] ?? 0);
$lockout_seconds = max(0, $lockout_until - time());
$is_locked       = $lockout_seconds > 0;
$attempts_left   = isset($_GET['attempts_left']) ? (int)$_GET['attempts_left'] : -1;

require_once 'includes/templates/login.html';
?>
