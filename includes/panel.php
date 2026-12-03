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
 * Extract manufacturer_code from QR / q value (first 3 chars).
 * Current print: M67 + couponCode → M67
 */
function txp_manufacturer_code_from_q($q)
{
    $q = strtoupper(txp_normalize_q($q));
    $len = defined('QR_MFG_CODE_LEN') ? (int) QR_MFG_CODE_LEN : 3;
    if ($q === '' || strlen($q) < $len) {
        return '';
    }
    return substr($q, 0, $len);
}

/**
 * Resolve client-panel base URL for a manufacturer_code.
 */
function txp_panel_base_url($manufacturerCode)
{
    global $manufacturer_panels;
    if (!is_array($manufacturer_panels) || $manufacturerCode === '') {
        return '';
    }
    $key = strtoupper($manufacturerCode);
    if (empty($manufacturer_panels[$key])) {
        return '';
    }
    return rtrim((string) $manufacturer_panels[$key], '/');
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

    $mfgCode = txp_manufacturer_code_from_q($q);
    $base = txp_panel_base_url($mfgCode);
    if ($base === '') {
        return ['ok' => false, 'http' => 0, 'body' => null, 'error' => 'Unknown manufacturer code'];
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
