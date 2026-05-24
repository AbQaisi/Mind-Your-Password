<?php
// Lightweight health/liveness endpoint for Railway (and any uptime checker).
// Returns 200 so the container is considered healthy even while the DB is being
// linked. It also reports DB connectivity in the body without failing the check.
header('Content-Type: application/json');
http_response_code(200);

$db = 'unknown';
$host = getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: 'db';
$port = (int)(getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: 3306);
$user = getenv('DB_USER') ?: getenv('MYSQLUSER') ?: 'user';
$pass = getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: 'password';
$name = getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: 'myapp';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($host, $user, $pass, $name, $port);
$db = ($conn && !$conn->connect_error) ? 'connected' : 'unavailable';
if ($conn && !$conn->connect_error) { $conn->close(); }

echo json_encode(['status' => 'ok', 'database' => $db, 'time' => date('c')]);
