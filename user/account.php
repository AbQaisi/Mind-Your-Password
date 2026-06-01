<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_page();

$user_id = $_SESSION['user_id'];
$success = null;
$error = null;

// Get current user info
$result = $conn->query("SELECT * FROM users WHERE ID = $user_id");
$user = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);

    $chk = $conn->prepare("SELECT ID FROM users WHERE Username = ? AND ID != ?");
    $chk->bind_param("si", $username, $user_id);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows > 0) {
        $chk->close();
        $error = "Username already taken!";
    } else {
        $chk->close();
        if (!empty($_POST['new_password'])) {
            $current_ok = password_verify($_POST['current_password'], $user['Password'])
                       || hash('sha256', $_POST['current_password']) === $user['Password'];
            if (!$current_ok) {
                $error = "Current password is incorrect!";
            } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
                $error = "New passwords do not match!";
            } else {
                $new_password = hash_password($_POST['new_password']);
                $upd = $conn->prepare("UPDATE users SET Username=?, Email=?, Password=? WHERE ID=?");
                $upd->bind_param("sssi", $username, $email, $new_password, $user_id);
                $upd->execute(); $upd->close();
                $_SESSION['username'] = $username;
                log_action($conn, $user_id, "Updated account info and password");
                $success = "Account updated successfully!";
            }
        } else {
            $upd = $conn->prepare("UPDATE users SET Username=?, Email=? WHERE ID=?");
            $upd->bind_param("ssi", $username, $email, $user_id);
            $upd->execute(); $upd->close();
            $_SESSION['username'] = $username;
            log_action($conn, $user_id, "Updated account info");
            $success = "Account updated successfully!";
        }

        // Refresh user data
        $result = $conn->query("SELECT * FROM users WHERE ID = $user_id");
        $user = $result->fetch_assoc();
    }
}

// Get stats
$total = $conn->query("SELECT COUNT(*) as count FROM password_tests WHERE User_ID = $user_id")->fetch_assoc()['count'];
$weak = $conn->query("SELECT COUNT(*) as count FROM password_tests WHERE User_ID = $user_id AND Strength_Level = 'Weak'")->fetch_assoc()['count'];
$strong = $conn->query("SELECT COUNT(*) as count FROM password_tests WHERE User_ID = $user_id AND Strength_Level = 'Strong'")->fetch_assoc()['count'];
$very_strong = $conn->query("SELECT COUNT(*) as count FROM password_tests WHERE User_ID = $user_id AND Strength_Level = 'Very Strong'")->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as c FROM tickets WHERE user_id = ? AND Answer IS NOT NULL AND read_by_user = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unread_ticket_count = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// Include HTML view
require_once 'templates/account.html';
?>