<?php
// Load env vars written by entrypoint.sh (bypasses Apache/mod_php env isolation)
$_recaptcha_env_file = '/run/app/env.json';
if (file_exists($_recaptcha_env_file)) {
    $env = json_decode(file_get_contents($_recaptcha_env_file), true) ?: [];
    foreach ($env as $_k => $_v) if ($_v !== '') putenv("$_k=$_v");
    unset($env, $_k, $_v);
}

function recaptcha_env($name) {
    return getenv($name) ?: ($_ENV[$name] ?? '') ?: ($_SERVER[$name] ?? '') ?: '';
}

function recaptcha_site_key() {
    return recaptcha_env('RECAPTCHA_SITE_KEY');
}

function recaptcha_verify($token) {
    $secret = recaptcha_env('RECAPTCHA_SECRET_KEY');

    // Keys not configured — only skip in dev (set RECAPTCHA_DISABLE=1 explicitly)
    if (!$secret) {
        return recaptcha_env('RECAPTCHA_DISABLE') === '1';
    }

    // Token missing — always fail when secret is configured
    if (!$token) return false;

    $response = @file_get_contents(
        'https://www.google.com/recaptcha/api/siteverify?secret='
        . urlencode($secret) . '&response=' . urlencode($token)
        . '&remoteip=' . urlencode($_SERVER['REMOTE_ADDR'] ?? '')
    );
    if (!$response) return false;

    $result = json_decode($response, true);
    if (empty($result['success'])) return false;

    // Verify the response came from our own hostname
    $expected_host = recaptcha_env('APP_HOST') ?: ($_SERVER['HTTP_HOST'] ?? '');
    if ($expected_host && !empty($result['hostname'])) {
        if (strcasecmp($result['hostname'], $expected_host) !== 0) return false;
    }



    return true;
}
?>
