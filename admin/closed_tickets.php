<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_admin_page();

// Reopen ticket
if (isset($_GET['reopen'])) {
    $id = (int)$_GET['reopen'];
    $conn->query("UPDATE tickets SET Status='open' WHERE ID=$id");
    redirect('closed_tickets.php');
}

// Delete ticket
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM tickets WHERE ID=$id");
    redirect('closed_tickets.php');
}

$category = trim($_GET['cat'] ?? '');
$allowed  = ['Password Security', 'Phishing', 'Hacking', 'Online Safety', 'Other'];

if ($category && in_array($category, $allowed)) {
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE Status='closed' AND Category=? ORDER BY Submitted_At DESC");
    $stmt->bind_param("s", $category);
    $stmt->execute();
    $tickets = $stmt->get_result();
    $stmt->close();
} else {
    $category = '';
    $tickets  = $conn->query("SELECT * FROM tickets WHERE Status='closed' ORDER BY Submitted_At DESC");
}

$total_closed = $conn->query("SELECT COUNT(*) as c FROM tickets WHERE Status='closed'")->fetch_assoc()['c'];

require_once 'templates/closed_tickets.html';
?>
