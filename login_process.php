<?php
session_start();
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'includes/recaptcha.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '') {
        header('Location: login.php?error=1');
        exit();
    }

    if (!recaptcha_verify($_POST['g-recaptcha-response'] ?? '')) {
        header('Location: login.php?error=captcha');
        exit();
    }

    $lock = check_lockout($conn, $username, 'login');
    if ($lock['locked']) {
        $until = time() + $lock['seconds_left'];
        header('Location: login.php?error=locked&until=' . $until . '&user=' . urlencode($username));
        exit();
    }

    $sql  = "SELECT * FROM users WHERE Username = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        header('Location: login.php?error=1');
        exit();
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    $user = $result->num_rows == 1 ? $result->fetch_assoc() : null;
    $authenticated = false;
    if ($user) {
        if (password_verify($password, $user['Password'])) {
            $authenticated = true;
        } elseif (hash('sha256', $password) === $user['Password']) {
            // Upgrade old SHA-256 hash to bcrypt
            $new_hash = password_hash($password, PASSWORD_BCRYPT);
            $upd = $conn->prepare("UPDATE users SET Password=? WHERE ID=?");
            $upd->bind_param("si", $new_hash, $user['ID']);
            $upd->execute(); $upd->close();
            $authenticated = true;
        }
    }
    if ($authenticated) {
        clear_lockout($conn, $username, 'login');

        $_SESSION['user_id']  = $user['ID'];
        $_SESSION['username'] = $user['Username'];

        $log_sql  = "INSERT INTO log (User_ID, Action) VALUES (?, 'Login')";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("i", $user['ID']);
        $log_stmt->execute();

        if ($username == 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: user/dashboard.php');
        }
        exit();
    } else {
        $lock = record_failure($conn, $username, 'login');
        if ($lock['locked']) {
            $until = time() + $lock['seconds_left'];
            header('Location: login.php?error=locked&until=' . $until . '&user=' . urlencode($username));
        } else {
            header('Location: login.php?error=1&attempts_left=' . $lock['attempts_left']);
        }
        exit();
    }
}
?>
