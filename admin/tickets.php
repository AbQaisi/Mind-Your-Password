<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_admin_page();

$conn->query("CREATE TABLE IF NOT EXISTS tickets (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(255) NOT NULL,
    Email VARCHAR(255) NOT NULL,
    Category VARCHAR(100) NOT NULL,
    Question TEXT NOT NULL,
    Answer TEXT NULL,
    Status ENUM('open','closed') DEFAULT 'open',
    Submitted_At DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$col = $conn->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tickets' AND COLUMN_NAME='Answer'");
if ($col->num_rows === 0) {
    $conn->query("ALTER TABLE tickets ADD COLUMN Answer TEXT NULL");
}

$col2 = $conn->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tickets' AND COLUMN_NAME='Follow_Up'");
if ($col2->num_rows === 0) {
    $conn->query("ALTER TABLE tickets ADD COLUMN Follow_Up TEXT NULL");
}

$col3 = $conn->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tickets' AND COLUMN_NAME='history'");
if ($col3->num_rows === 0) {
    $conn->query("ALTER TABLE tickets ADD COLUMN history TEXT NULL");
}

// Submit answer and auto-close ticket (also clears any pending follow-up)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answer_id'])) {
    $id     = (int)$_POST['answer_id'];
    $answer = trim($_POST['answer'] ?? '');
    if ($answer !== '') {
        // Before overwriting, save the current Answer+Follow_Up to history if a follow-up exists
        $fetch = $conn->prepare("SELECT Answer, Follow_Up, history FROM tickets WHERE ID=?");
        $fetch->bind_param("i", $id);
        $fetch->execute();
        $cur = $fetch->get_result()->fetch_assoc();
        $fetch->close();

        $hist = json_decode($cur['history'] ?? '[]', true);
        if (!is_array($hist)) $hist = [];
        if (!empty($cur['Follow_Up']) && !empty($cur['Answer'])) {
            $hist[] = ['answer' => $cur['Answer'], 'followup' => $cur['Follow_Up']];
        }
        $hist_json = json_encode($hist, JSON_UNESCAPED_UNICODE);

        $stmt = $conn->prepare("UPDATE tickets SET Answer=?, Follow_Up=NULL, Status='closed', read_by_user=0, history=? WHERE ID=?");
        $stmt->bind_param("ssi", $answer, $hist_json, $id);
        $stmt->execute();
        $stmt->close();
    }
    redirect('tickets.php');
}

// Toggle open/closed
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $conn->query("UPDATE tickets SET Status = IF(Status='open','closed','open') WHERE ID=$id");
    redirect('tickets.php');
}

// Delete ticket
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM tickets WHERE ID=$id");
    redirect('tickets.php');
}

$tickets     = $conn->query("SELECT * FROM tickets WHERE Status='open' ORDER BY Submitted_At DESC");
$open_count  = $conn->query("SELECT COUNT(*) as c FROM tickets WHERE Status='open'")->fetch_assoc()['c'];
$total_count = $conn->query("SELECT COUNT(*) as c FROM tickets")->fetch_assoc()['c'];

require_once 'templates/tickets.html';
?>
