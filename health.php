<?php
// Liveness endpoint for Railway (and any uptime checker).
// The default path returns 200 instantly with NO database dependency, so the
// deployment healthcheck passes as soon as Apache/PHP are up. Add ?db=1 to also
// probe the database (with a short timeout) for manual verification.
header('Content-Type: application/json');
http_response_code(200);

$out = ['status' => 'ok', 'time' => date('c')];

$f = '/run/app/env.json';
$out['env_file'] = file_exists($f) ? 'present' : 'missing';
if (file_exists($f)) {
    $data = json_decode(@file_get_contents($f), true) ?: [];
    foreach (['RECAPTCHA_SITE_KEY','RECAPTCHA_SECRET_KEY','APP_HOST'] as $k) {
        $out['env_keys'][$k] = !empty($data[$k]) ? 'set' : 'empty';
    }
}

if (isset($_GET['db'])) {
    require_once __DIR__ . '/includes/db_config.php';
    $cfg = myp_db_config();
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = 'unavailable';
    $conn = mysqli_init();
    if ($conn) {
        $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
        if (@$conn->real_connect($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], $cfg['port'])) {
            $db = 'connected';
            $conn->close();
        }
    }
    $out['database'] = $db;
}

echo json_encode($out);
