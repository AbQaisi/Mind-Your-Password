<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'includes/db.php';
header('Content-Type: application/json');

$conn->query("CREATE TABLE IF NOT EXISTS tickets (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(255) NOT NULL,
    Email VARCHAR(255) NOT NULL,
    Category VARCHAR(100) NOT NULL,
    Question TEXT NOT NULL,
    Status ENUM('open','closed') DEFAULT 'open',
    Submitted_At DATETIME DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$row = $conn->query("SELECT Username, Email FROM users WHERE ID = $uid")->fetch_assoc();
$name     = $row['Username'] ?? '';
$email    = $row['Email'] ?? '';
$category = trim($_POST['category'] ?? '');
$question = trim($_POST['question'] ?? '');

if (!$name || !$email || !$category || !$question) {
    echo json_encode(['success' => false, 'error' => 'All fields required']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO tickets (Name, Email, Category, Question, user_id) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("ssssi", $name, $email, $category, $question, $uid);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true]);
?>
