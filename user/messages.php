<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_page();

$user_id  = (int)$_SESSION['user_id'];

// Ensure tables exist before querying them
$conn->query("CREATE TABLE IF NOT EXISTS conversation_keys (
    convo_key   VARCHAR(64) PRIMARY KEY,
    salt        VARCHAR(128) NOT NULL,
    verifier    MEDIUMTEXT,
    verifier_iv VARCHAR(128),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS messages (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    sender_id               INT NOT NULL,
    recipient_id            INT NOT NULL,
    encrypted_content       MEDIUMTEXT NOT NULL,
    content_iv              VARCHAR(128) NOT NULL,
    encrypted_key_sender    MEDIUMTEXT,
    encrypted_key_recipient MEDIUMTEXT,
    sent_at                 DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read                 TINYINT(1) DEFAULT 0,
    FOREIGN KEY (sender_id)    REFERENCES users(ID) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(ID) ON DELETE CASCADE
)");

$stmt = $conn->prepare("SELECT COUNT(*) as c FROM tickets WHERE user_id = ? AND Answer IS NOT NULL AND read_by_user = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unread_ticket_count = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as c FROM messages WHERE recipient_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$unread_msg_count = 0;
if ($result) $unread_msg_count = (int)$result['c'];
$stmt->close();

require_once 'templates/messages.html';
?>
