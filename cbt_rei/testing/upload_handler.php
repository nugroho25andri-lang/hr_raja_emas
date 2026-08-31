<?php
/**
 * upload_handler.php
 * Menangani upload banyak file video sekaligus (stress test).
 * Mengembalikan JSON berisi statistik: jumlah berhasil/gagal, waktu proses, memory usage.
 */

header('Content-Type: application/json');

// ---- Konfigurasi ----
$uploadDir      = __DIR__ . '/uploads/';
$maxFiles       = 100;
$allowedExt     = ['mp4', 'mov', 'avi', 'mkv', 'wmv', 'flv', 'webm'];
$maxFileSizeMB  = 500; // batas per file, sesuaikan kebutuhan

// ---- Setup ----
$startTime = microtime(true);
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$response = [
    'total_files'           => 0,
    'success_count'         => 0,
    'fail_count'            => 0,
    'errors'                => [],
    'uploaded_files'        => [],
    'server_processing_time'=> 0,
    'peak_memory'           => '',
];

// ---- Validasi dasar ----
if (!isset($_FILES['videos'])) {
    http_response_code(400);
    $response['errors'][] = 'Tidak ada file yang dikirim.';
    echo json_encode($response);
    exit;
}

$files = $_FILES['videos'];
$fileCount = count($files['name']);
$response['total_files'] = $fileCount;

if ($fileCount > $maxFiles) {
    http_response_code(400);
    $response['errors'][] = "Jumlah file ($fileCount) melebihi batas maksimal ($maxFiles).";
    echo json_encode($response);
    exit;
}

// ---- Proses setiap file ----
for ($i = 0; $i < $fileCount; $i++) {

    $name     = $files['name'][$i];
    $tmpName  = $files['tmp_name'][$i];
    $error    = $files['error'][$i];
    $size     = $files['size'][$i];

    // Cek error upload bawaan PHP
    if ($error !== UPLOAD_ERR_OK) {
        $response['fail_count']++;
        $response['errors'][] = "$name: kode error PHP $error (" . uploadErrorMessage($error) . ")";
        continue;
    }

    // Cek ekstensi
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt)) {
        $response['fail_count']++;
        $response['errors'][] = "$name: ekstensi .$ext tidak diizinkan";
        continue;
    }

    // Cek ukuran file
    if ($size > $maxFileSizeMB * 1024 * 1024) {
        $response['fail_count']++;
        $response['errors'][] = "$name: ukuran " . round($size / 1024 / 1024, 2) . "MB melebihi batas {$maxFileSizeMB}MB";
        continue;
    }

    // Nama file unik agar tidak bentrok
    $safeName  = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    $newName   = uniqid('vid_', true) . '_' . $safeName;
    $targetPath = $uploadDir . $newName;

    // Pindahkan file
    if (move_uploaded_file($tmpName, $targetPath)) {
        $response['success_count']++;
        $response['uploaded_files'][] = [
            'original_name' => $name,
            'saved_as'      => $newName,
            'size_mb'       => round($size / 1024 / 1024, 2),
        ];
    } else {
        $response['fail_count']++;
        $response['errors'][] = "$name: gagal memindahkan file (cek permission folder uploads/)";
    }
}

// ---- Statistik akhir ----
$response['server_processing_time'] = round(microtime(true) - $startTime, 3);
$response['peak_memory'] = round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB';

echo json_encode($response, JSON_PRETTY_PRINT);

// ---- Helper ----
function uploadErrorMessage($code) {
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
            return 'Melebihi upload_max_filesize di php.ini';
        case UPLOAD_ERR_FORM_SIZE:
            return 'Melebihi MAX_FILE_SIZE di form';
        case UPLOAD_ERR_PARTIAL:
            return 'File hanya terupload sebagian (koneksi terputus)';
        case UPLOAD_ERR_NO_FILE:
            return 'Tidak ada file yang diupload';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Folder tmp tidak ditemukan di server';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Gagal menulis file ke disk';
        case UPLOAD_ERR_EXTENSION:
            return 'Upload dihentikan oleh ekstensi PHP';
        default:
            return 'Error tidak dikenal';
    }
}