<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_admin_page();

// Get stats
$total_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE Username != 'admin'")->fetch_assoc()['count'];
$total_tests = $conn->query("SELECT COUNT(*) as count FROM password_tests")->fetch_assoc()['count'];
$total_logs = $conn->query("SELECT COUNT(*) as count FROM log")->fetch_assoc()['count'];

// Get recent logs
$logs = $conn->query("SELECT log.*, users.Username FROM log 
                      JOIN users ON log.User_ID = users.ID 
                      ORDER BY log.Date_Time DESC LIMIT 10");

// Include HTML view
require_once 'templates/dashboard.html';
?>