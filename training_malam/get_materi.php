<?php

require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $stmt = $pdo->query("
        SELECT
            id,
            nama_materi,
            deskripsi
        FROM materi_training
        WHERE status = 'Aktif'
        ORDER BY urutan ASC, nama_materi ASC
    ");

    echo json_encode(
        $stmt->fetchAll(),
        JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}