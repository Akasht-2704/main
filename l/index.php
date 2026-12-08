<?php
require_once dirname(__DIR__) . '/config.php';

$url = defined('PLAY_STORE_URL') ? trim((string) PLAY_STORE_URL) : '';
if ($url === '') {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Play Store URL is not configured.';
    exit;
}

header('Location: ' . $url, true, 302);
exit;
