<?php

/**
 * Normalize q from URL (?q=... or ?q="...").
 */
function txp_normalize_q($q)
{
    $q = trim((string) $q);
    return trim($q, "\"'");
}

/**
 * Extract client_code from QR / q value.
 * Default QR: [mfg 3][client 3][...] → e.g. M67C67... → C67
 */
function txp_client_code_from_q($q)
{
    $q = strtoupper(txp_normalize_q($q));
    $mfgLen = defined('QR_MFG_CODE_LEN') ? (int) QR_MFG_CODE_LEN : 3;
    $clientLen = defined('QR_CLIENT_CODE_LEN') ? (int) QR_CLIENT_CODE_LEN : 3;
    $need = $mfgLen + $clientLen;
    if ($q === '' || strlen($q) < $need) {
        return '';
    }
    return substr($q, $mfgLen, $clientLen);
}

/**
 * Resolve client-panel base URL for a client_code.
 */
function txp_panel_base_url($clientCode)
{
    global $client_panels;
    if (!is_array($client_panels) || $clientCode === '') {
        return '';
    }
    $key = strtoupper($clientCode);
    if (empty($client_panels[$key])) {
        return '';
    }
    return rtrim((string) $client_panels[$key], '/');
}

/**
 * Call client-panel public product-by-qr API (read-only).
 *
 * @return array{ok:bool,http:int,body:array|null,error:string}
 */
function txp_fetch_product_by_qr($q)
{
    $q = txp_normalize_q($q);
    if ($q === '') {
        return ['ok' => false, 'http' => 0, 'body' => null, 'error' => 'Missing QR code'];
    }

    $clientCode = txp_client_code_from_q($q);
    $base = txp_panel_base_url($clientCode);
    if ($base === '') {
        return ['ok' => false, 'http' => 0, 'body' => null, 'error' => 'Unknown client code'];
    }

    $path = defined('PANEL_PRODUCT_API_PATH') ? PANEL_PRODUCT_API_PATH : '/api/public/product-by-qr';
    $url = $base . $path . '?q=' . rawurlencode($q);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 2,
    ]);
    $raw = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cerr = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $cerr !== '') {
        return ['ok' => false, 'http' => $http, 'body' => null, 'error' => 'Panel request failed'];
    }

    $body = json_decode($raw, true);
    if (!is_array($body)) {
        return ['ok' => false, 'http' => $http, 'body' => null, 'error' => 'Invalid panel response'];
    }

    return ['ok' => true, 'http' => $http, 'body' => $body, 'error' => ''];
}
