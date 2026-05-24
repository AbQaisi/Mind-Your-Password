<?php
require_once '../includes/functions.php';
start_session();

// Log the logout action before destroying session
if (isset($_SESSION['user_id'])) {
    require_once '../includes/db.php';
    log_action($conn, $_SESSION['user_id'], 'Logout');
}

// Destroy the session
session_destroy();

// Redirect to login page
redirect('../index.php');
?>