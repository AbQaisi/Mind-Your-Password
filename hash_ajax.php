<?php
require_once 'includes/functions.php';
require_once 'includes/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$password = $_POST['password'] ?? '';
if ($password === '') {
    echo json_encode(['success' => false, 'error' => 'Password required']);
    exit;
}

// Save the word + its hashes so it can be reverse-looked-up later
store_hash_lookup($conn, $password);

echo json_encode([
    'success' => true,
    'results' => [
        ['name' => 'MD5',     'hash' => md5($password),                           'bits' => '128-bit',     'status' => 'broken', 'label' => 'Broken',      'speed' => '~10B/sec (GPU)'],
        ['name' => 'SHA-1',   'hash' => sha1($password),                          'bits' => '160-bit',     'status' => 'broken', 'label' => 'Broken',      'speed' => '~4B/sec (GPU)'],
        ['name' => 'SHA-256', 'hash' => hash('sha256', $password),                'bits' => '256-bit',     'status' => 'fast',   'label' => 'Too Fast',    'speed' => '~3B/sec (GPU)'],
        ['name' => 'SHA-512', 'hash' => hash('sha512', $password),                'bits' => '512-bit',     'status' => 'fast',   'label' => 'Too Fast',    'speed' => '~1.5B/sec (GPU)'],
        ['name' => 'bcrypt',  'hash' => password_hash($password, PASSWORD_BCRYPT),'bits' => '184-bit key', 'status' => 'strong', 'label' => 'Recommended', 'speed' => '~20K/sec (GPU)'],
    ]
]);
