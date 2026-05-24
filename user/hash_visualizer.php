<?php
require_once '../includes/functions.php';
require_once '../includes/db.php';
start_session();
protect_page();

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    $result = [
        [
            'name'   => 'MD5',
            'hash'   => md5($password),
            'bits'   => '128-bit',
            'status' => 'broken',
            'label'  => 'Broken',
            'speed'  => '~10 billion/sec (GPU)',
            'note'   => 'Cryptographically broken. Vulnerable to collision attacks and rainbow tables. Never use for passwords.',
        ],
        [
            'name'   => 'SHA-1',
            'hash'   => sha1($password),
            'bits'   => '160-bit',
            'status' => 'broken',
            'label'  => 'Broken',
            'speed'  => '~4 billion/sec (GPU)',
            'note'   => 'Broken since 2017 (SHAttered collision attack). Still widely misused — must not be used for any security purpose.',
        ],
        [
            'name'   => 'SHA-256',
            'hash'   => hash('sha256', $password),
            'bits'   => '256-bit',
            'status' => 'fast',
            'label'  => 'Too Fast',
            'speed'  => '~3 billion/sec (GPU)',
            'note'   => 'Cryptographically secure but designed for speed, not passwords. A GPU can try billions of guesses per second.',
        ],
        [
            'name'   => 'SHA-512',
            'hash'   => hash('sha512', $password),
            'bits'   => '512-bit',
            'status' => 'fast',
            'label'  => 'Too Fast',
            'speed'  => '~1.5 billion/sec (GPU)',
            'note'   => 'Longer digest than SHA-256 but still far too fast for password storage. Not suitable for user credentials.',
        ],
        [
            'name'   => 'bcrypt',
            'hash'   => password_hash($password, PASSWORD_BCRYPT),
            'bits'   => '184-bit key',
            'status' => 'strong',
            'label'  => 'Recommended',
            'speed'  => '~20,000/sec (GPU)',
            'note'   => 'Purpose-built for passwords. Intentionally slow, automatically salted, and scales via an adjustable cost factor.',
        ],
    ];

    // Save the word + its hashes so it can be reverse-looked-up later
    store_hash_lookup($conn, $password);

    log_action($conn, $_SESSION['user_id'], "Used Hash Visualizer");
}

$_uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT COUNT(*) as c FROM tickets WHERE user_id = ? AND Answer IS NOT NULL AND read_by_user = 0");
$stmt->bind_param("i", $_uid);
$stmt->execute();
$unread_ticket_count = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

require_once 'templates/hash_visualizer.html';
?>
