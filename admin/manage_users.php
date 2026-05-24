<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_admin_page();

$error = null;

// Delete user
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM users WHERE ID = $id AND Username != 'admin'");
    redirect('manage_users.php');
}

// Add new user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);
    $password = hash_password($_POST['password']);

    $check = $conn->query("SELECT ID FROM users WHERE Username = '$username'");
    if ($check->num_rows > 0) {
        $error = "Username already exists!";
    } else {
        $conn->query("INSERT INTO users (Username, Password, Email) VALUES ('$username', '$password', '$email')");
        log_action($conn, $_SESSION['user_id'], "Added user: $username");
        redirect('manage_users.php');
    }
}

// Get all users
$users = $conn->query("SELECT * FROM users WHERE Username != 'admin' ORDER BY Created_At DESC");

// Include HTML view
require_once 'templates/manage_users.html';
?>