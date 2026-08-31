<?php
/**
 * =========================================================
 * bandwidth.php
 * Optimasi response PHP untuk mengurangi bandwidth
 * =========================================================
 */

if (!headers_sent()) {

    // JSON default
    if (
        isset($_SERVER['HTTP_ACCEPT']) &&
        strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
    ) {
        header('Content-Type: application/json; charset=utf-8');
    }

    // Jangan cache response PHP
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
}


/**
 * Aktifkan gzip jika tersedia.
 */
function enableCompression(): void
{
    if (
        !headers_sent() &&
        extension_loaded('zlib') &&
        !ini_get('zlib.output_compression') &&
        isset($_SERVER['HTTP_ACCEPT_ENCODING']) &&
        strpos($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip') !== false
    ) {
        ob_start('ob_gzhandler');
    }
}


/**
 * Response JSON hemat.
 */
function jsonResponse(
    array $data,
    int $statusCode = 200
): never {

    http_response_code($statusCode);

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}


/**
 * Ambil input JSON.
 */
function getJsonInput(): array
{
    $input = file_get_contents('php://input');

    if (!$input) {
        return [];
    }

    $data = json_decode($input, true);

    return is_array($data) ? $data : [];
}


/**
 * Bersihkan output buffer.
 */
function finishCompression(): void
{
    if (ob_get_level() > 0) {
        @ob_end_flush();
    }
}