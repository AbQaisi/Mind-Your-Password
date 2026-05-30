<?php
// Load env vars written by entrypoint.sh into PHP's env table
$_myp_env = '/run/app/env.json';
if (file_exists($_myp_env)) {
    $env = json_decode(file_get_contents($_myp_env), true) ?: [];
    foreach ($env as $_k => $_v) if ($_v !== '') putenv("$_k=$_v");
    unset($env, $_k, $_v);
}
unset($_myp_env);

function recaptcha_env($name) {
    return getenv($name) ?: ($_ENV[$name] ?? '') ?: ($_SERVER[$name] ?? '') ?: '';
}

function recaptcha_site_key() {
    return recaptcha_env('RECAPTCHA_SITE_KEY') ?: '6Lej4AQtAAAAAK-izVnpm6zRz-kmc6O86wEjFS88';
}

function recaptcha_verify($token) {
    $secret = recaptcha_env('RECAPTCHA_SECRET_KEY');

    if (!$secret) {
        return recaptcha_env('RECAPTCHA_DISABLE') === '1';
    }

    if (!$token) return false;

    $response = @file_get_contents(
        'https://www.google.com/recaptcha/api/siteverify?secret='
        . urlencode($secret) . '&response=' . urlencode($token)
        . '&remoteip=' . urlencode($_SERVER['REMOTE_ADDR'] ?? '')
    );
    if (!$response) return false;

    $result = json_decode($response, true);
    if (empty($result['success'])) return false;

    $expected_host = recaptcha_env('APP_HOST') ?: ($_SERVER['HTTP_HOST'] ?? '');
    if ($expected_host && !empty($result['hostname'])) {
        if (strcasecmp($result['hostname'], $expected_host) !== 0) return false;
    }

    return true;
}
?>
