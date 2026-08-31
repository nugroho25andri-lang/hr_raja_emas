<?php

require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| VALIDASI AKSES
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION['evaluasi_access']) ||
    $_SESSION['evaluasi_access'] !== true
) {

    header('Location: akses.php');

    exit;

}


/*
|--------------------------------------------------------------------------
| HANYA POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: evaluasi_ruangan.php');

    exit;

}


/*
|--------------------------------------------------------------------------
| BATCH
|--------------------------------------------------------------------------
*/

$batch_id =
    (int) ($_SESSION['evaluasi_batch_id'] ?? 0);


if ($batch_id <= 0) {

    die('Batch tidak valid.');

}


/*
|--------------------------------------------------------------------------
| AMBIL NILAI
|--------------------------------------------------------------------------
*/

$nilai = [];


for (
    $i = 1;
    $i <= 10;
    $i++
) {

    $value =
        (int) ($_POST["ruangan_$i"] ?? 0);


    if (
        $value < 1 ||
        $value > 5
    ) {

        die(
            'Penilaian nomor '
            . $i
            . ' tidak valid.'
        );

    }


    $nilai[$i] =
        $value;

}


/*
|--------------------------------------------------------------------------
| CATATAN
|--------------------------------------------------------------------------
*/

$catatan =
    trim(
        $_POST['catatan']
        ?? ''
    );


if (
    strlen($catatan)
    > 2000
) {

    $catatan =
        substr(
            $catatan,
            0,
            2000
        );

}


/*
|--------------------------------------------------------------------------
| SIMPAN DATABASE
|--------------------------------------------------------------------------
*/

try {

    $stmt =
        $pdo->prepare("
            INSERT INTO evaluasi_ruangan
            (
                batch_id,

                kebersihan,
                kenyamanan,
                suhu_ac,
                pencahayaan,
                kursi_meja,
                ketenangan,
                fasilitas,
                perangkat_presentasi,
                audio,
                nilai_keseluruhan,

                catatan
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
                ?,
                ?,
                ?,
                ?
            )
        ");


    $stmt->execute([

        $batch_id,

        $nilai[1],
        $nilai[2],
        $nilai[3],
        $nilai[4],
        $nilai[5],
        $nilai[6],
        $nilai[7],
        $nilai[8],
        $nilai[9],
        $nilai[10],

        $catatan

    ]);


} catch (PDOException $e) {

    die(
        'Gagal menyimpan penilaian: '
        . $e->getMessage()
    );

}


/*
|--------------------------------------------------------------------------
| REDIRECT SELESAI
|--------------------------------------------------------------------------
*/

header(
    'Location: selesai.php?type=ruangan'
);

exit;