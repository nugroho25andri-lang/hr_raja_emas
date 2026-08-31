<?php

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_evaluasi.php');
    exit;
}


$batch_id = (int)($_POST['batch_id'] ?? 0);

$day_ke = (int)($_POST['day_ke'] ?? 0);

$tanggal = trim($_POST['tanggal'] ?? '');

$jam_mulai = trim($_POST['jam_mulai'] ?? '');

$jam_selesai = trim($_POST['jam_selesai'] ?? '');

$materi = trim($_POST['materi'] ?? '');

$trainer = trim($_POST['trainer'] ?? '');

$tipe = trim($_POST['tipe'] ?? 'materi');


if ($batch_id <= 0) {
    die('Batch belum dipilih.');
}

if ($day_ke <= 0) {
    die('Day belum dipilih.');
}

if ($tanggal === '') {
    die('Tanggal wajib diisi.');
}

if ($jam_mulai === '') {
    die('Jam mulai wajib diisi.');
}

if ($jam_selesai === '') {
    die('Jam selesai wajib diisi.');
}

if ($materi === '') {
    die('Materi wajib diisi.');
}


try {

    $sql = "
        INSERT INTO evaluasi_materi
        (
            batch_id,
            day_ke,
            tanggal,
            jam_mulai,
            jam_selesai,
            materi,
            trainer,
            tipe,
            aktif
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            1
        )
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $batch_id,
        $day_ke,
        $tanggal,
        $jam_mulai,
        $jam_selesai,
        $materi,
        $trainer,
        $tipe
    ]);


    header(
        'Location: admin_evaluasi.php?rundown_batch=' .
        $batch_id .
        '&rundown_day=' .
        $day_ke .
        '&success_rundown=1'
    );

    exit;


} catch (Throwable $e) {

    die(
        '<h3>Gagal menyimpan rundown</h3>' .
        '<pre>' .
        htmlspecialchars($e->getMessage()) .
        '</pre>'
    );
}