<?php

require_once 'config.php';

// ==========================================================
// HANYA MENERIMA REQUEST POST
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: evaluasi.php');
    exit;
}


// ==========================================================
// HELPER
// ==========================================================

/**
 * Cek nilai valid antara 1 sampai 5
 */
function nilaiValid($nilai)
{
    return is_numeric($nilai)
        && (int)$nilai >= 1
        && (int)$nilai <= 5;
}


/**
 * Ambil nilai dari POST
 */
function ambilNilai($key)
{
    if (isset($_POST[$key]) && $_POST[$key] !== '') {
        return (int) $_POST[$key];
    }

    return 0;
}


// ==========================================================
// AMBIL DATA UTAMA
// ==========================================================

$batch_id  = isset($_POST['batch_id'])
    ? (int) $_POST['batch_id']
    : 0;

$day_ke = isset($_POST['day_ke'])
    ? (int) $_POST['day_ke']
    : 0;

$materi_id = isset($_POST['materi_id'])
    ? (int) $_POST['materi_id']
    : 0;


// ==========================================================
// VALIDASI DATA DASAR
// ==========================================================

if ($batch_id <= 0) {
    die('Batch tidak valid.');
}

if ($day_ke <= 0) {
    die('Hari pelatihan tidak valid.');
}

if ($materi_id <= 0) {
    die('Materi tidak valid.');
}


// ==========================================================
// VALIDASI BATCH
// ==========================================================

try {

    $stmt = $pdo->prepare("
        SELECT id, nama_batch
        FROM evaluasi_batch
        WHERE id = ?
        AND aktif = 1
        LIMIT 1
    ");

    $stmt->execute([
        $batch_id
    ]);

    $batch = $stmt->fetch();

    if (!$batch) {
        die('Batch tidak ditemukan atau sudah tidak aktif.');
    }

} catch (Throwable $e) {

    die(
        '<h3>Gagal membaca data batch</h3>' .
        '<pre>' .
        htmlspecialchars($e->getMessage()) .
        '</pre>'
    );
}


// ==========================================================
// VALIDASI MATERI
// ==========================================================

try {

    $stmt = $pdo->prepare("
        SELECT
            id,
            batch_id,
            day_ke,
            materi,
            trainer,
            tipe,
            aktif
        FROM evaluasi_materi
        WHERE id = ?
        AND batch_id = ?
        AND day_ke = ?
        AND aktif = 1
        LIMIT 1
    ");

    $stmt->execute([
        $materi_id,
        $batch_id,
        $day_ke
    ]);

    $materi = $stmt->fetch();

    if (!$materi) {
        die('Materi atau trainer tidak ditemukan.');
    }

} catch (Throwable $e) {

    die(
        '<h3>Gagal membaca data materi</h3>' .
        '<pre>' .
        htmlspecialchars($e->getMessage()) .
        '</pre>'
    );
}


// ==========================================================
// VALIDASI NILAI TRAINER
// ==========================================================

$nilaiTrainer = [];

for ($i = 1; $i <= 10; $i++) {

    $field = 'nilai_' . $i;

    $nilai = ambilNilai($field);

    if (!nilaiValid($nilai)) {

        die(
            'Penilaian trainer nomor ' .
            $i .
            ' belum diisi atau tidak valid.'
        );
    }

    $nilaiTrainer[$i] = $nilai;
}


// ==========================================================
// NILAI KESELURUHAN TRAINER
// ==========================================================

$nilai_keseluruhan = ambilNilai('nilai_keseluruhan');

if (!nilaiValid($nilai_keseluruhan)) {

    die('Nilai keseluruhan trainer belum diisi atau tidak valid.');
}


// ==========================================================
// PENILAIAN RUANGAN
// ==========================================================

$nilaiRuangan = [];
$adaPenilaianRuangan = false;

for ($i = 1; $i <= 10; $i++) {

    /*
    Mendukung dua kemungkinan nama field:

    ruangan_1
    ruangan_2
    dst

    ATAU

    nilai_ruangan_1
    nilai_ruangan_2
    dst
    */

    $field1 = 'ruangan_' . $i;
    $field2 = 'nilai_ruangan_' . $i;

    $nilai = 0;

    if (
        isset($_POST[$field1]) &&
        $_POST[$field1] !== ''
    ) {

        $nilai = (int) $_POST[$field1];

    } elseif (
        isset($_POST[$field2]) &&
        $_POST[$field2] !== ''
    ) {

        $nilai = (int) $_POST[$field2];
    }


    // Jika ada satu nilai ruangan yang diisi
    if ($nilai > 0) {

        $adaPenilaianRuangan = true;

        if (!nilaiValid($nilai)) {

            die(
                'Penilaian ruangan nomor ' .
                $i .
                ' tidak valid.'
            );
        }
    }

    $nilaiRuangan[$i] = $nilai;
}


// ==========================================================
// JIKA EVALUASI RUANGAN DIISI,
// SEMUA NILAI WAJIB 1-5
// ==========================================================

if ($adaPenilaianRuangan) {

    for ($i = 1; $i <= 10; $i++) {

        if (!nilaiValid($nilaiRuangan[$i])) {

            die(
                'Penilaian ruangan nomor ' .
                $i .
                ' belum diisi.'
            );
        }
    }
}


// ==========================================================
// CATATAN
// ==========================================================

$catatanTrainer = trim(
    $_POST['catatan_trainer'] ?? ''
);

$catatanRuangan = trim(
    $_POST['catatan_ruangan'] ?? ''
);


// Batasi panjang catatan
$catatanTrainer = mb_substr(
    $catatanTrainer,
    0,
    2000,
    'UTF-8'
);

$catatanRuangan = mb_substr(
    $catatanRuangan,
    0,
    2000,
    'UTF-8'
);


// ==========================================================
// SIMPAN DATA
// ==========================================================

try {

    // Mulai transaction
    $pdo->beginTransaction();


    // ======================================================
    // SIMPAN EVALUASI TRAINER
    // ======================================================

    $sqlTrainer = "
        INSERT INTO evaluasi_trainer
        (
            batch_id,
            materi_id,
            trainer,
            materi,
            day_ke,

            nilai_1,
            nilai_2,
            nilai_3,
            nilai_4,
            nilai_5,
            nilai_6,
            nilai_7,
            nilai_8,
            nilai_9,
            nilai_10,

            nilai_keseluruhan,
            catatan
        )
        VALUES
        (
            :batch_id,
            :materi_id,
            :trainer,
            :materi,
            :day_ke,

            :nilai_1,
            :nilai_2,
            :nilai_3,
            :nilai_4,
            :nilai_5,
            :nilai_6,
            :nilai_7,
            :nilai_8,
            :nilai_9,
            :nilai_10,

            :nilai_keseluruhan,
            :catatan
        )
    ";


    $stmtTrainer = $pdo->prepare(
        $sqlTrainer
    );


    $stmtTrainer->execute([

        ':batch_id' => $batch_id,

        ':materi_id' => $materi_id,

        ':trainer' => $materi['trainer'],

        ':materi' => $materi['materi'],

        ':day_ke' => $day_ke,


        ':nilai_1' => $nilaiTrainer[1],

        ':nilai_2' => $nilaiTrainer[2],

        ':nilai_3' => $nilaiTrainer[3],

        ':nilai_4' => $nilaiTrainer[4],

        ':nilai_5' => $nilaiTrainer[5],

        ':nilai_6' => $nilaiTrainer[6],

        ':nilai_7' => $nilaiTrainer[7],

        ':nilai_8' => $nilaiTrainer[8],

        ':nilai_9' => $nilaiTrainer[9],

        ':nilai_10' => $nilaiTrainer[10],


        ':nilai_keseluruhan' => $nilai_keseluruhan,

        ':catatan' => $catatanTrainer

    ]);


    // ======================================================
    // SIMPAN EVALUASI RUANGAN
    // ======================================================

    if ($adaPenilaianRuangan) {

        $sqlRuangan = "
            INSERT INTO evaluasi_ruangan
            (
                batch_id,

                nilai_1,
                nilai_2,
                nilai_3,
                nilai_4,
                nilai_5,
                nilai_6,
                nilai_7,
                nilai_8,
                nilai_9,
                nilai_10,

                catatan
            )
            VALUES
            (
                :batch_id,

                :nilai_1,
                :nilai_2,
                :nilai_3,
                :nilai_4,
                :nilai_5,
                :nilai_6,
                :nilai_7,
                :nilai_8,
                :nilai_9,
                :nilai_10,

                :catatan
            )
        ";


        $stmtRuangan = $pdo->prepare(
            $sqlRuangan
        );


        $stmtRuangan->execute([

            ':batch_id' => $batch_id,

            ':nilai_1' => $nilaiRuangan[1],

            ':nilai_2' => $nilaiRuangan[2],

            ':nilai_3' => $nilaiRuangan[3],

            ':nilai_4' => $nilaiRuangan[4],

            ':nilai_5' => $nilaiRuangan[5],

            ':nilai_6' => $nilaiRuangan[6],

            ':nilai_7' => $nilaiRuangan[7],

            ':nilai_8' => $nilaiRuangan[8],

            ':nilai_9' => $nilaiRuangan[9],

            ':nilai_10' => $nilaiRuangan[10],

            ':catatan' => $catatanRuangan

        ]);
    }


    // ======================================================
    // SEMUA BERHASIL
    // ======================================================

    $pdo->commit();


} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    /*
    Untuk sementara tampilkan error database.
    Setelah sistem sudah normal,
    error ini sebaiknya dicatat ke log.
    */

    die(
        '<!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Gagal Menyimpan</title>

            <link
                href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
                rel="stylesheet"
            >
        </head>

        <body class="bg-light">

        <div class="container">

            <div class="card shadow border-0 mt-5 mx-auto"
                 style="max-width:700px;">

                <div class="card-body p-4">

                    <h3 class="text-danger">
                        Gagal Menyimpan Penilaian
                    </h3>

                    <p>
                        Terjadi kesalahan pada database.
                    </p>

                    <div class="alert alert-danger">

                        <strong>Detail Error:</strong>

                        <pre class="mb-0 mt-2">' .
                        htmlspecialchars(
                            $e->getMessage(),
                            ENT_QUOTES,
                            'UTF-8'
                        ) .
                        '</pre>

                    </div>

                    <a
                        href="javascript:history.back()"
                        class="btn btn-primary"
                    >
                        Kembali
                    </a>

                </div>

            </div>

        </div>

        </body>
        </html>'
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die(
        '<!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Terjadi Kesalahan</title>

            <link
                href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
                rel="stylesheet"
            >
        </head>

        <body class="bg-light">

        <div class="container">

            <div class="card shadow border-0 mt-5 mx-auto"
                 style="max-width:700px;">

                <div class="card-body p-4">

                    <h3 class="text-danger">
                        Terjadi Kesalahan
                    </h3>

                    <div class="alert alert-danger">

                        <pre class="mb-0">' .
                        htmlspecialchars(
                            $e->getMessage(),
                            ENT_QUOTES,
                            'UTF-8'
                        ) .
                        '</pre>

                    </div>

                    <a
                        href="javascript:history.back()"
                        class="btn btn-primary"
                    >
                        Kembali
                    </a>

                </div>

            </div>

        </div>

        </body>
        </html>'
    );
}


// ==========================================================
// HALAMAN BERHASIL
// ==========================================================

?>
<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<title>Penilaian Berhasil</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<style>

body {
    background: #f4f6f9;
}

.success-box {
    max-width: 600px;
    margin: 100px auto;
}

</style>

</head>

<body>

<div class="container">

    <div class="card success-box shadow border-0">

        <div class="card-body text-center p-5">

            <div style="font-size:70px;">
                ✅
            </div>

            <h2 class="mt-3">
                Terima Kasih
            </h2>

            <p class="text-muted">
                Penilaian Anda berhasil disimpan.
            </p>

            <p>
                Penilaian diberikan secara
                <strong>anonim</strong>.
            </p>

            <div class="alert alert-success">

                Terima kasih telah memberikan evaluasi
                secara jujur dan objektif.

            </div>

        </div>

    </div>

</div>

</body>
</html>