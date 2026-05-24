<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_page();

$user_id = (int)$_SESSION['user_id'];

// Handle follow-up submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['followup_id'])) {
    $id      = (int)$_POST['followup_id'];
    $followup = trim($_POST['followup'] ?? '');
    if ($followup !== '') {
        $stmt = $conn->prepare("UPDATE tickets SET Follow_Up=?, Status='open', read_by_user=0 WHERE ID=? AND user_id=?");
        $stmt->bind_param("sii", $followup, $id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: my_tickets.php');
    exit;
}

// Mark all answered tickets as read — clears the nav badge
$stmt = $conn->prepare("UPDATE tickets SET read_by_user = 1 WHERE user_id = ? AND Answer IS NOT NULL");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// Badge is now 0 (just cleared above)
$unread_ticket_count = 0;

// All tickets for this user, newest first
$stmt = $conn->prepare("SELECT * FROM tickets WHERE user_id = ? ORDER BY Submitted_At DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$tickets = $stmt->get_result();
$stmt->close();

require_once 'templates/my_tickets.html';
?>
