<?php

require_once __DIR__ . '/config.php';

header(
    'Content-Type: application/json; charset=utf-8'
);


try {

    $id =
        (int)($_POST['id'] ?? 0);

    $status =
        trim($_POST['status'] ?? '');


    if ($id <= 0) {

        throw new Exception(
            'ID request tidak valid.'
        );

    }


    $allowedStatus = [
        'Menunggu',
        'Disetujui',
        'Ditolak'
    ];


    if (
        !in_array(
            $status,
            $allowedStatus,
            true
        )
    ) {

        throw new Exception(
            'Status tidak valid.'
        );

    }


    // Pastikan data ada
    $check =
        $pdo->prepare("
            SELECT id
            FROM training_malam
            WHERE id = ?
            LIMIT 1
        ");


    $check->execute([
        $id
    ]);


    if (!$check->fetch()) {

        throw new Exception(
            'Data training malam tidak ditemukan.'
        );

    }


    // UPDATE STATUS
    $update =
        $pdo->prepare("
            UPDATE training_malam
            SET status = ?
            WHERE id = ?
            LIMIT 1
        ");


    $update->execute([
        $status,
        $id
    ]);


    echo json_encode([
        'success' => true,
        'message' =>
            'Status berhasil diperbarui menjadi ' .
            $status . '.'
    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' =>
            $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);

}