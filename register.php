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
            $check = $conn->query("SELECT ID FROM users WHERE Username = '$username'");
            if ($check === false) { die("Query failed: " . $conn->error); }
            if ($check->num_rows > 0) {
                $error = "Username already exists!";
            } else {
                $hashed = hash_password($password);
                $conn->query("INSERT INTO users (Username, Email, Password, Plain_Password)
                 VALUES ('$username', '$email', '$hashed', '$password')");
                redirect('index.php?registered=1');
            }
        }
    }
}

require_once 'includes/templates/register.html';
?>
