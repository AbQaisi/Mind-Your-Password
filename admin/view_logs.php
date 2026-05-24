<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_admin_page();

// Delete a log record
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM log WHERE ID = $id");
    redirect('view_logs.php');
}

// Get all logs
$logs = $conn->query("SELECT log.*, users.Username 
                      FROM log 
                      JOIN users ON log.User_ID = users.ID 
                      ORDER BY log.Date_Time DESC");

// Include HTML view
require_once 'templates/view_logs.html';
?>