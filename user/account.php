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

    $check = $conn->query("SELECT ID FROM users WHERE Username = '$username' AND ID != $user_id");
    if ($check->num_rows > 0) {
        $error = "Username already taken!";
    } else {
        if (!empty($_POST['new_password'])) {
            $current_password = hash_password($_POST['current_password']);
            $new_password = hash_password($_POST['new_password']);

            if ($current_password !== $user['Password']) {
                $error = "Current password is incorrect!";
            } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
                $error = "New passwords do not match!";
            } else {
                $conn->query("UPDATE users SET Username='$username', Email='$email', Password='$new_password' WHERE ID=$user_id");
                $_SESSION['username'] = $username;
                log_action($conn, $user_id, "Updated account info and password");
                $success = "Account updated successfully!";
            }
        } else {
            $conn->query("UPDATE users SET Username='$username', Email='$email' WHERE ID=$user_id");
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