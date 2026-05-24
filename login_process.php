<?php
session_start();
require_once 'includes/functions.php';
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verify_recaptcha()) {
        header('Location: login.php?error=captcha');
        exit();
    }

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Hash the password the same way we stored it
    $hashed_password = hash('sha256', $password);

    // Check if user exists
    $sql = "SELECT * FROM users WHERE Username = ? AND Password = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $hashed_password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();

        // Save user info in session
        $_SESSION['user_id'] = $user['ID'];
        $_SESSION['username'] = $user['Username'];

        // Log the login action
        $log_sql = "INSERT INTO log (User_ID, Action) VALUES (?, 'Login')";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("i", $user['ID']);
        $log_stmt->execute();

        // Redirect based on username
        if ($username == 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: user/dashboard.php');
        }
        exit();

    } else {
        header('Location: login.php?error=1');
        exit();
    }
}
?>