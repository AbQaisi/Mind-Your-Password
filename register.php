<?php
require_once 'includes/functions.php';
require_once 'includes/db.php';
start_session();

// If already logged in redirect away
if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('user/dashboard.php');
    }
}

$error = null;

// Handle registration
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verify_recaptcha()) {
        $error = "Please complete the reCAPTCHA.";
        require_once 'includes/templates/register.html';
        exit();
    }

    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);
    $password = clean_input($_POST['password']);
    $confirm_password = clean_input($_POST['confirm_password']);

    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        $check = $conn->query("SELECT ID FROM users WHERE Username = '$username'");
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

// Include the HTML view
require_once 'includes/templates/register.html';
?>