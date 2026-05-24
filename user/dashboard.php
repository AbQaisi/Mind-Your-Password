<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_page();

$user_id = $_SESSION['user_id'];

// Get user info
$result = $conn->query("SELECT * FROM users WHERE ID = $user_id");
$user = $result->fetch_assoc();

// Get user's test count
$test_count = $conn->query("SELECT COUNT(*) as count FROM password_tests WHERE User_ID = $user_id")->fetch_assoc()['count'];

// Count of strong / very strong passwords tested
$strong_count = (int)$conn->query("SELECT COUNT(*) as count FROM password_tests WHERE User_ID = $user_id AND Strength_Level IN ('Strong','Very Strong')")->fetch_assoc()['count'];

// Count of open tickets for this user
$open_tickets = (int)$conn->query("SELECT COUNT(*) as count FROM tickets WHERE user_id = $user_id AND Status = 'open'")->fetch_assoc()['count'];

// Get user's last 5 tests
$recent_tests = $conn->query("SELECT * FROM password_tests WHERE User_ID = $user_id ORDER BY Test_Date_Time DESC LIMIT 5");

$stmt = $conn->prepare("SELECT COUNT(*) as c FROM tickets WHERE user_id = ? AND Answer IS NOT NULL AND read_by_user = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unread_ticket_count = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// Include HTML view
require_once 'templates/dashboard.html';
?>