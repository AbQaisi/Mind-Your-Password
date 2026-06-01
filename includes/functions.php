<?php

// Start session if not already started
function start_session() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// Redirect to a page
function redirect($url) {
    header("Location: $url");
    exit();
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Check if admin is logged in
function is_admin() {
    return isset($_SESSION['username']) && $_SESSION['username'] == 'admin';
}

// Protect user pages (redirect to login if not logged in)
function protect_page() {
    if (!is_logged_in()) {
        redirect('../index.php');
    }
}

// Protect admin pages
function protect_admin_page() {
    if (!is_admin()) {
        redirect('../index.php');
    }
}

// Clean user input to prevent attacks
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Hash password
function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Log user actions into the log table
function log_action($conn, $user_id, $action) {
    $sql = "INSERT INTO log (User_ID, Action) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();
}

// Ensure the reverse-lookup table exists
function ensure_hash_lookup_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS hash_lookup (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        plaintext  VARCHAR(255) NOT NULL,
        md5        CHAR(32),
        sha1       CHAR(40),
        sha256     CHAR(64),
        sha512     CHAR(128),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_plain (plaintext)
    )");
}

// Record a word + its (reversible) hashes so it can be looked up later.
// bcrypt is intentionally excluded — it is salted and cannot be reversed by lookup.
function store_hash_lookup($conn, $word) {
    if ($word === '' || mb_strlen($word) > 255) return;
    ensure_hash_lookup_table($conn);
    $md5    = md5($word);
    $sha1   = sha1($word);
    $sha256 = hash('sha256', $word);
    $sha512 = hash('sha512', $word);
    $stmt = $conn->prepare("INSERT IGNORE INTO hash_lookup (plaintext, md5, sha1, sha256, sha512) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sssss", $word, $md5, $sha1, $sha256, $sha512);
    $stmt->execute();
    $stmt->close();
}


// Tier config: threshold = failures before lockout, lock_seconds = lockout duration
function get_lockout_tiers() {
    return [
        0 => ['threshold' => 3, 'lock_seconds' => 300],    // 5 min
        1 => ['threshold' => 2, 'lock_seconds' => 600],    // 10 min
        2 => ['threshold' => 1, 'lock_seconds' => 3600],   // 1 hour
    ];
}

function check_lockout($conn, $identifier, $type) {
    $tiers = get_lockout_tiers();
    $stmt  = $conn->prepare("SELECT fail_count, tier, locked_until FROM login_attempts WHERE identifier = ? AND type = ?");
    $stmt->bind_param("ss", $identifier, $type);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return ['locked' => false, 'seconds_left' => 0, 'attempts_left' => $tiers[0]['threshold'], 'tier' => 0];
    }
    $tier = min((int)$row['tier'], 2);
    if ($row['locked_until']) {
        $secs = strtotime($row['locked_until']) - time();
        if ($secs > 0) {
            return ['locked' => true, 'seconds_left' => $secs, 'attempts_left' => 0, 'tier' => $tier];
        }
    }
    $threshold     = $tiers[$tier]['threshold'];
    $attempts_left = max(0, $threshold - (int)$row['fail_count']);
    return ['locked' => false, 'seconds_left' => 0, 'attempts_left' => $attempts_left, 'tier' => $tier];
}

function record_failure($conn, $identifier, $type) {
    $tiers = get_lockout_tiers();
    $stmt  = $conn->prepare("SELECT fail_count, tier, locked_until FROM login_attempts WHERE identifier = ? AND type = ?");
    $stmt->bind_param("ss", $identifier, $type);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $fail_count   = $row ? (int)$row['fail_count'] : 0;
    $tier         = $row ? min((int)$row['tier'], 2) : 0;
    $locked_until = $row ? $row['locked_until'] : null;

    if ($locked_until && strtotime($locked_until) > time()) {
        return ['locked' => true, 'seconds_left' => strtotime($locked_until) - time(), 'attempts_left' => 0, 'tier' => $tier];
    }

    $fail_count++;
    $threshold = $tiers[$tier]['threshold'];

    if ($fail_count >= $threshold) {
        $lock_secs  = $tiers[$tier]['lock_seconds'];
        $new_until  = date('Y-m-d H:i:s', time() + $lock_secs);
        $new_tier   = min($tier + 1, 2);
        $new_fails  = 0;
        $stmt = $conn->prepare("INSERT INTO login_attempts (identifier, type, fail_count, tier, locked_until)
                                VALUES (?, ?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE fail_count=VALUES(fail_count), tier=VALUES(tier), locked_until=VALUES(locked_until)");
        $stmt->bind_param("ssiis", $identifier, $type, $new_fails, $new_tier, $new_until);
        $stmt->execute(); $stmt->close();
        return ['locked' => true, 'seconds_left' => $lock_secs, 'attempts_left' => 0, 'tier' => $tier];
    }

    $attempts_left = $threshold - $fail_count;
    $stmt = $conn->prepare("INSERT INTO login_attempts (identifier, type, fail_count, tier, locked_until)
                            VALUES (?, ?, ?, ?, NULL)
                            ON DUPLICATE KEY UPDATE fail_count=VALUES(fail_count), locked_until=NULL");
    $stmt->bind_param("ssii", $identifier, $type, $fail_count, $tier);
    $stmt->execute(); $stmt->close();
    return ['locked' => false, 'seconds_left' => 0, 'attempts_left' => $attempts_left, 'tier' => $tier];
}

function clear_lockout($conn, $identifier, $type) {
    $stmt = $conn->prepare("DELETE FROM login_attempts WHERE identifier = ? AND type = ?");
    $stmt->bind_param("ss", $identifier, $type);
    $stmt->execute(); $stmt->close();
}

?>