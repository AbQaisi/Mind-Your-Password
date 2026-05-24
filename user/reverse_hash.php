<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_page();

ensure_hash_lookup_table($conn);

$_uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT COUNT(*) as c FROM tickets WHERE user_id = ? AND Answer IS NOT NULL AND read_by_user = 0");
$stmt->bind_param("i", $_uid);
$stmt->execute();
$unread_ticket_count = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

require_once 'templates/reverse_hash.html';
?>
