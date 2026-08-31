<?php

header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';


/* =========================================================
   RESPONSE HELPER
========================================================= */

function responseJson(
    $success,
    $message,
    $extra = []
) {

    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;

}


/* =========================================================
   VALIDASI METHOD
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    responseJson(
        false,
        'Method tidak diizinkan.'
    );

}


/* =========================================================
   AMBIL DATA
========================================================= */

$idPeserta =
    isset($_POST['id_peserta'])
        ? (int)$_POST['id_peserta']
        : 0;


$catatan =
    isset($_POST['catatan'])
        ? trim($_POST['catatan'])
        : '';


/* =========================================================
   VALIDASI ID
========================================================= */

if ($idPeserta <= 0) {

    responseJson(
        false,
        'ID peserta tidak valid.'
    );

}


/* =========================================================
   BATASI PANJANG CATATAN
========================================================= */

if (mb_strlen($catatan) > 5000) {

    responseJson(
        false,
        'Catatan maksimal 5000 karakter.'
    );

}


/* =========================================================
   CEK PESERTA
========================================================= */

$stmtCheck =
    $conn->prepare(
        "SELECT id
         FROM peserta
         WHERE id = ?
         LIMIT 1"
    );


if (!$stmtCheck) {

    responseJson(
        false,
        'Gagal menyiapkan pengecekan peserta: ' .
        $conn->error
    );

}


$stmtCheck->bind_param(
    'i',
    $idPeserta
);


$stmtCheck->execute();


$resultCheck =
    $stmtCheck->get_result();


if (
    !$resultCheck ||
    $resultCheck->num_rows === 0
) {

    $stmtCheck->close();

    responseJson(
        false,
        'Peserta tidak ditemukan.'
    );

}


$stmtCheck->close();


/* =========================================================
   SIMPAN CATATAN
========================================================= */

/*
 * Jika kosong:
 * simpan NULL
 *
 * Jika ada isi:
 * simpan text
 */

if ($catatan === '') {

    $stmt =
        $conn->prepare(
            "UPDATE peserta
             SET catatan = NULL
             WHERE id = ?"
        );


    if (!$stmt) {

        responseJson(
            false,
            'Gagal menyiapkan query: ' .
            $conn->error
        );

    }


    $stmt->bind_param(
        'i',
        $idPeserta
    );

} else {

    $stmt =
        $conn->prepare(
            "UPDATE peserta
             SET catatan = ?
             WHERE id = ?"
        );


    if (!$stmt) {

        responseJson(
            false,
            'Gagal menyiapkan query: ' .
            $conn->error
        );

    }


    $stmt->bind_param(
        'si',
        $catatan,
        $idPeserta
    );

}


/* =========================================================
   EXECUTE
========================================================= */

if (!$stmt->execute()) {

    $error =
        $stmt->error;

    $stmt->close();


    responseJson(
        false,
        'Gagal menyimpan catatan: ' .
        $error
    );

}


$stmt->close();


/* =========================================================
   SUCCESS
========================================================= */

responseJson(
    true,
    'Catatan berhasil disimpan.',
    [
        'id_peserta' => $idPeserta,
        'catatan' => $catatan
    ]
);