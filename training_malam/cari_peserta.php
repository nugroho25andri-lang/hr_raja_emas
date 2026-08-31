<?php

require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $q = trim($_GET['q'] ?? '');

    if ($q === '') {
        echo json_encode([]);
        exit;
    }

    $keyword = '%' . $q . '%';

    $sql = "
        SELECT
            id,
            nip,
            nama_peserta,
            jabatan,
            batch,
            cabang,
            penempatan
        FROM peserta
        WHERE nama_peserta LIKE ?
           OR nip LIKE ?
        ORDER BY nama_peserta ASC
        LIMIT 20
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $keyword,
        $keyword
    ]);

    $data = $stmt->fetchAll();

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);

}