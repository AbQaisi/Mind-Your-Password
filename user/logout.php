<?php
require_once '../includes/functions.php';
start_session();

if (isset($_SESSION['user_id'])) {
    require_once '../includes/db.php';
    log_action($conn, $_SESSION['user_id'], 'Logout');
}

session_destroy();
redirect('../index.php');
?>