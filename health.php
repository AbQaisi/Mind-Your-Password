<?php
// Lightweight health/liveness endpoint for Railway (and any uptime checker).
// Returns 200 so the container is considered healthy even while the DB is being
// linked. It also reports DB connectivity in the body without failing the check.
header('Content-Type: application/json');
http_response_code(200);

require_once __DIR__ . '/includes/db_config.php';
$cfg = myp_db_config();

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], $cfg['port']);
$db = ($conn && !$conn->connect_error) ? 'connected' : 'unavailable';
if ($conn && !$conn->connect_error) { $conn->close(); }

echo json_encode(['status' => 'ok', 'database' => $db, 'time' => date('c')]);
