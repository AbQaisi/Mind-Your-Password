<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_admin_page();

// Get user id from URL
$id = (int)$_GET['id'];

// Fetch user data
$result = $conn->query("SELECT * FROM users WHERE ID = $id");
if ($result->num_rows == 0) {
    redirect('manage_users.php');
}
$user = $result->fetch_assoc();

$error = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);

    if (!empty($_POST['password'])) {
        $password = hash_password($_POST['password']);
        $upd = $conn->prepare("UPDATE users SET Username=?, Email=?, Password=? WHERE ID=?");
        $upd->bind_param("sssi", $username, $email, $password, $id);
        $upd->execute(); $upd->close();
    } else {
        $upd = $conn->prepare("UPDATE users SET Username=?, Email=? WHERE ID=?");
        $upd->bind_param("ssi", $username, $email, $id);
        $upd->execute(); $upd->close();
    }

    log_action($conn, $_SESSION['user_id'], "Edited user: $username");
    redirect('manage_users.php');
}

// Include HTML view
require_once 'templates/edit_user.html';
?>