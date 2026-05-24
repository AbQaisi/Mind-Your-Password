<?php

// ── reCAPTCHA v2 keys ─────────────────────────────────────────────────────
// Replace these with your real keys from https://www.google.com/recaptcha/admin
define('RECAPTCHA_SITE_KEY',   'YOUR_RECAPTCHA_SITE_KEY');
define('RECAPTCHA_SECRET_KEY', 'YOUR_RECAPTCHA_SECRET_KEY');
// ─────────────────────────────────────────────────────────────────────────────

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
    return hash('sha256', $password);
}

// Verify reCAPTCHA v2 response — returns true if valid (or if keys are still placeholder)
function verify_recaptcha() {
    if (RECAPTCHA_SECRET_KEY === 'YOUR_RECAPTCHA_SECRET_KEY') return true;
    $token = $_POST['g-recaptcha-response'] ?? '';
    if (empty($token)) return false;
    $response = file_get_contents(
        'https://www.google.com/recaptcha/api/siteverify?secret=' .
        urlencode(RECAPTCHA_SECRET_KEY) . '&response=' . urlencode($token)
    );
    $data = json_decode($response, true);
    return !empty($data['success']) && $data['success'] === true;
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

?>