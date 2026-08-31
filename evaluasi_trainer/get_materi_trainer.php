<?php

require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $batch_id = (int)($_GET['batch_id'] ?? 0);
    $day_ke   = (int)($_GET['day_ke'] ?? 0);

    if ($batch_id <= 0 || $day_ke <= 0) {

        echo json_encode([
            'success' => false,
            'message' => 'Batch atau Day tidak valid.',
            'data' => [],
            'trainer' => []
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | AMBIL MATERI
    |--------------------------------------------------------------------------
    |
    | Materi tetap berdasarkan:
    | Batch + Day
    |
    */

    $stmt = $pdo->prepare("
        SELECT
            id,
            batch_id,
            day_ke,
            tanggal,
            tipe,
            jam_mulai,
            jam_selesai,
            materi
        FROM evaluasi_rundown
        WHERE batch_id = ?
          AND day_ke = ?
          AND materi IS NOT NULL
          AND TRIM(materi) <> ''
        ORDER BY
            tanggal ASC,
            jam_mulai ASC,
            id ASC
    ");

    $stmt->execute([
        $batch_id,
        $day_ke
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | FORMAT MATERI
    |--------------------------------------------------------------------------
    */

    $materi = [];

    $sudahAda = [];


    foreach ($rows as $row) {

        $namaMateri = trim(
            (string)($row['materi'] ?? '')
        );


        if ($namaMateri === '') {
            continue;
        }


        /*
        | Normalisasi untuk menghilangkan duplikat
        */

        $key = mb_strtolower(
            preg_replace('/\s+/', ' ', $namaMateri)
        );


        if (isset($sudahAda[$key])) {
            continue;
        }


        $sudahAda[$key] = true;


        $jamMulai = '';

        if (!empty($row['jam_mulai'])) {
            $jamMulai = substr(
                $row['jam_mulai'],
                0,
                5
            );
        }


        $jamSelesai = '';

        if (!empty($row['jam_selesai'])) {
            $jamSelesai = substr(
                $row['jam_selesai'],
                0,
                5
            );
        }


        $materi[] = [

            'id' => (int)$row['id'],

            'batch_id' => (int)$row['batch_id'],

            'day_ke' => (int)$row['day_ke'],

            'materi' => $namaMateri,

            'tipe' => trim(
                (string)($row['tipe'] ?? 'umum')
            ),

            'jam_mulai' => $jamMulai,

            'jam_selesai' => $jamSelesai,

            'jam' =>
                ($jamMulai !== '' || $jamSelesai !== '')
                ? $jamMulai . ' - ' . $jamSelesai
                : ''

        ];

    }


    /*
    |--------------------------------------------------------------------------
    | TRAINER TETAP
    |--------------------------------------------------------------------------
    |
    | TRAINER TIDAK DIAMBIL DARI RUNDOWN.
    |
    | Jadi trainer akan selalu muncul.
    |
    */

    $daftarTrainer = [

        'Hafiz',

        'Wafa',

        'Farhan',

        'Fathur',

        'Dana',

        'Bu Novi'

    ];


    $trainer = [];


    foreach ($daftarTrainer as $index => $nama) {

        $trainer[] = [

            'id' => $index + 1,

            'trainer' => $nama

        ];

    }


    /*
    |--------------------------------------------------------------------------
    | RESPONSE
    |--------------------------------------------------------------------------
    */

    echo json_encode([

        'success' => true,

        'message' =>
            'Materi dan trainer berhasil dimuat.',

        'data' =>
            $materi,

        'materi' =>
            $materi,

        'trainer' =>
            $trainer

    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([

        'success' => false,

        'message' =>
            'Terjadi kesalahan server.',

        'error' =>
            $e->getMessage(),

        'data' => [],

        'materi' => [],

        'trainer' => []

    ], JSON_UNESCAPED_UNICODE);

}