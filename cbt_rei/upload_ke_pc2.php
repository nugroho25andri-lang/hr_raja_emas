<?php

// ==========================================================
// PC 1
// MENERUSKAN FILE KE PC 2
// ==========================================================

header('Content-Type: application/json; charset=utf-8');


// ==========================================================
// URL PC 2
// ==========================================================

$PC2_URL =
    'http://100.78.43.70/storage/upload.php';


// ==========================================================
// POST SAJA
// ==========================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    echo json_encode([
        'status' => 'error',
        'message' => 'POST required'
    ]);

    exit;
}


// ==========================================================
// CARI FILE
// ==========================================================

$fileKey = null;

if (isset($_FILES['file'])) {

    $fileKey = 'file';

} elseif (isset($_FILES['file_excel'])) {

    $fileKey = 'file_excel';

} elseif (isset($_FILES['file_upload'])) {

    $fileKey = 'file_upload';
}


if ($fileKey === null) {

    echo json_encode([
        'status' => 'error',
        'message' => 'Tidak ada file diterima'
    ]);

    exit;
}


$file = $_FILES[$fileKey];


// ==========================================================
// CEK ERROR
// ==========================================================

if ($file['error'] !== UPLOAD_ERR_OK) {

    echo json_encode([
        'status' => 'error',
        'message' => 'Upload error: ' . $file['error']
    ]);

    exit;
}


// ==========================================================
// DATA
// ==========================================================

$idPeserta =
    (int)($_POST['id_peserta'] ?? 0);

$nama =
    $_POST['nama'] ?? 'peserta';


// ==========================================================
// CURL
// ==========================================================

$curl = curl_init();


$postData = [

    'type' => 'file',

    'id_peserta' => $idPeserta,

    'nama' => $nama,

    'file' => new CURLFile(
        $file['tmp_name'],
        $file['type'] ?? 'application/octet-stream',
        $file['name']
    )

];


curl_setopt_array($curl, [

    CURLOPT_URL => $PC2_URL,

    CURLOPT_POST => true,

    CURLOPT_POSTFIELDS => $postData,

    CURLOPT_RETURNTRANSFER => true,

    CURLOPT_CONNECTTIMEOUT => 10,

    CURLOPT_TIMEOUT => 120

]);


$response =
    curl_exec($curl);


$curlError =
    curl_error($curl);


$httpCode =
    curl_getinfo(
        $curl,
        CURLINFO_HTTP_CODE
    );


curl_close($curl);


// ==========================================================
// CURL ERROR
// ==========================================================

if ($response === false || $curlError !== '') {

    echo json_encode([
        'status' => 'error',
        'message' =>
            'PC 1 gagal terhubung ke PC 2',
        'detail' => $curlError
    ]);

    exit;
}


// ==========================================================
// HTTP ERROR
// ==========================================================

if (
    $httpCode < 200 ||
    $httpCode >= 300
) {

    echo json_encode([
        'status' => 'error',
        'message' =>
            'PC 2 mengembalikan HTTP ' .
            $httpCode,
        'response' => $response
    ]);

    exit;
}


// ==========================================================
// RESPONSE PC 2
// ==========================================================

$data =
    json_decode(
        $response,
        true
    );


if (!is_array($data)) {

    echo json_encode([
        'status' => 'error',
        'message' =>
            'Response PC 2 tidak valid',
        'response' => $response
    ]);

    exit;
}


// ==========================================================
// TERUSKAN
// ==========================================================

echo json_encode(
    $data,
    JSON_UNESCAPED_UNICODE
);

exit;