<?php
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'includes/recaptcha.php';
start_session();

if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('user/dashboard.php');
    }
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!recaptcha_verify($_POST['g-recaptcha-response'] ?? '')) {
        $error = "reCAPTCHA verification failed. Please try again.";
    } else {
        $username         = clean_input($_POST['username']);
        $email            = clean_input($_POST['email']);
        $password         = trim($_POST['password']);
        $confirm_password = trim($_POST['confirm_password']);

        if ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } else {
            $stmt = $conn->prepare("SELECT ID FROM users WHERE Username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = "Username already exists!";
                $stmt->close();
            } else {
                $stmt->close();
                $hashed = hash_password($password);
                $ins = $conn->prepare("INSERT INTO users (Username, Email, Password) VALUES (?, ?, ?)");
                $ins->bind_param("sss", $username, $email, $hashed);
                $ins->execute();
                $ins->close();
                redirect('index.php?registered=1');
            }
        }
    }
}

require_once 'includes/templates/register.html';
?>
