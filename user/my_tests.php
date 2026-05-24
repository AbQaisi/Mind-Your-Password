<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_page();

$user_id = $_SESSION['user_id'];

// Delete a test
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM password_tests WHERE ID = $id AND User_ID = $user_id");
    log_action($conn, $user_id, "Deleted a password test record");
    redirect('my_tests.php');
}

// Get all tests for this user
$tests = $conn->query("SELECT * FROM password_tests 
                       WHERE User_ID = $user_id 
                       ORDER BY Test_Date_Time DESC");

$stmt = $conn->prepare("SELECT COUNT(*) as c FROM tickets WHERE user_id = ? AND Answer IS NOT NULL AND read_by_user = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unread_ticket_count = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// Include HTML view
require_once 'templates/my_tests.html';
?>