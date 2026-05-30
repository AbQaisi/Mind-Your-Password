<?php
function recaptcha_site_key() {
    return getenv('RECAPTCHA_SITE_KEY') ?: '';
}

function recaptcha_verify($token) {
    $secret = getenv('RECAPTCHA_SECRET_KEY') ?: '';
    if (!$secret || !$token) return true; // skip if keys not configured yet

    $response = @file_get_contents(
        'https://www.google.com/recaptcha/api/siteverify?secret='
        . urlencode($secret) . '&response=' . urlencode($token)
    );
    if (!$response) return false;
    $result = json_decode($response, true);
    return !empty($result['success']);
}
?>
