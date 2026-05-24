<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_admin_page();

// Delete a test record
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM password_tests WHERE ID = $id");
    log_action($conn, $_SESSION['user_id'], "Deleted password test record ID: $id");
    redirect('password_tests.php');
}

// Get all password tests
$tests = $conn->query("SELECT password_tests.*, users.Username 
                       FROM password_tests 
                       JOIN users ON password_tests.User_ID = users.ID 
                       ORDER BY password_tests.Test_Date_Time DESC");

// Include HTML view
require_once 'templates/password_tests.html';
?>