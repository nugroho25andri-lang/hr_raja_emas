<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Request harus menggunakan POST.'
    ]);

    exit;
}

$id = isset($_POST['id'])
    ? (int) $_POST['id']
    : 0;

$status = isset($_POST['status'])
    ? trim($_POST['status'])
    : '';

if ($id <= 0) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'ID request tidak valid.'
    ]);

    exit;
}

$allowedStatus = [
    'Menunggu',
    'Disetujui',
    'Ditolak'
];

if (!in_array($status, $allowedStatus, true)) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Status tidak valid.'
    ]);

    exit;
}

try {

    $stmt = $pdo->prepare("
        SELECT id, status
        FROM training_malam
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $id
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {

        http_response_code(404);

        echo json_encode([
            'success' => false,
            'message' => 'Data training malam tidak ditemukan.'
        ]);

        exit;
    }

    $update = $pdo->prepare("
        UPDATE training_malam
        SET status = ?
        WHERE id = ?
    ");

    $update->execute([
        $status,
        $id
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Status berhasil diperbarui menjadi ' . $status . '.',
        'id' => $id,
        'status' => $status
    ]);

    exit;

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);

    exit;
}