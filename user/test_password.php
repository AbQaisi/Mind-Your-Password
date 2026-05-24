<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
require_once '../includes/password_checker.php';
start_session();
protect_page();

$result = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];

    // Use PHP password checker instead of Python
    $result = check_password($password);

    if ($result !== null) {
        $user_id = $_SESSION['user_id'];
        $strength = $result['strength'];
        $feedback = implode(' ', $result['feedback']);
        $pass_escaped = $conn->real_escape_string($password);

        $conn->query("INSERT INTO password_tests 
                      (User_ID, Password_Entered, Strength_Level, Feedback) 
                      VALUES ('$user_id', '$pass_escaped', '$strength', '$feedback')");

        log_action($conn, $user_id, "Tested a password - Result: $strength");
    }
}

$_uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT COUNT(*) as c FROM tickets WHERE user_id = ? AND Answer IS NOT NULL AND read_by_user = 0");
$stmt->bind_param("i", $_uid);
$stmt->execute();
$unread_ticket_count = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// Include HTML view
require_once 'templates/test_password.html';
?>