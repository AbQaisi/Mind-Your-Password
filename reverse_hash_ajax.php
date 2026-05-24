<?php
require_once 'includes/functions.php';
require_once 'includes/db.php';
start_session();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

ensure_hash_lookup_table($conn);

$hash = strtolower(trim($_POST['hash'] ?? ''));
if ($hash === '') {
    echo json_encode(['success' => false, 'error' => 'Enter a hash to look up.']);
    exit;
}

// Search every reversible hash column for a match
$stmt = $conn->prepare("
    SELECT plaintext,
        CASE
            WHEN md5    = ? THEN 'MD5'
            WHEN sha1   = ? THEN 'SHA-1'
            WHEN sha256 = ? THEN 'SHA-256'
            WHEN sha512 = ? THEN 'SHA-512'
        END AS algo
    FROM hash_lookup
    WHERE md5 = ? OR sha1 = ? OR sha256 = ? OR sha512 = ?
    LIMIT 1
");
$stmt->bind_param("ssssssss", $hash, $hash, $hash, $hash, $hash, $hash, $hash, $hash);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($row) {
    echo json_encode(['success' => true, 'found' => true, 'plaintext' => $row['plaintext'], 'algo' => $row['algo']]);
} else {
    echo json_encode(['success' => true, 'found' => false]);
}
?>
