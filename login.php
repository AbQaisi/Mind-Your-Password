<?php
require_once 'includes/functions.php';
start_session();

// If already logged in redirect away
if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('user/dashboard.php');
    }
}

require_once 'includes/templates/login.html';
?>
