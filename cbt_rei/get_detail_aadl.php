<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit;
}

$id_peserta = isset($_GET['id_peserta']) ? (int)$_GET['id_peserta'] : 0;

if ($id_peserta <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID peserta tidak valid'
    ]);
    exit;
}

$stmt = $conn->prepare("
    SELECT
        id,
        attitude,
        antusiasme,
        disiplin,
        loyalitas,
        total_manual,
        catatan
    FROM penilaian_manual
    WHERE id_peserta = ?
    ORDER BY id DESC
");

$stmt->bind_param("i", $id_peserta);
$stmt->execute();

$result = $stmt->get_result();

$rows = [];

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

$stmt->close();

echo json_encode([
    'success' => true,
    'data'    => $rows
]);