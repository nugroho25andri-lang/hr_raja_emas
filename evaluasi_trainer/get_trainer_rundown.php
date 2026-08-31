<?php

require_once 'config.php';

header('Content-Type: application/json; charset=UTF-8');

try {

    /*
    ============================================================
    PARAMETER
    ============================================================
    */

    $batch_id = isset($_GET['batch_id'])
        ? (int) $_GET['batch_id']
        : 0;

    $day_ke = isset($_GET['day_ke'])
        ? (int) $_GET['day_ke']
        : 0;


    /*
    ============================================================
    1. AMBIL MATERI
    ============================================================
    
    Materi tetap berdasarkan:
    
        batch_id
        +
        day_ke
    
    ============================================================
    */

    $materi = [];

    if ($batch_id > 0 && $day_ke > 0) {

        $sqlMateri = "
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
            WHERE batch_id = :batch_id
              AND day_ke = :day_ke
            ORDER BY
                tanggal ASC,
                jam_mulai ASC,
                id ASC
        ";

        $stmtMateri = $pdo->prepare($sqlMateri);

        $stmtMateri->execute([
            ':batch_id' => $batch_id,
            ':day_ke'   => $day_ke
        ]);

        $rowsMateri = $stmtMateri->fetchAll(PDO::FETCH_ASSOC);


        $materiSudahAda = [];


        foreach ($rowsMateri as $row) {

            $namaMateri = trim(
                (string)($row['materi'] ?? '')
            );


            if ($namaMateri === '') {
                continue;
            }


            /*
            Normalisasi nama materi
            agar tidak muncul duplikat.
            */

            $materiKey = mb_strtolower(
                preg_replace(
                    '/\s+/',
                    ' ',
                    $namaMateri
                ),
                'UTF-8'
            );


            if (isset($materiSudahAda[$materiKey])) {
                continue;
            }


            $materiSudahAda[$materiKey] = true;


            $jamMulai = '';

            if (!empty($row['jam_mulai'])) {

                $jamMulai = substr(
                    (string)$row['jam_mulai'],
                    0,
                    5
                );
            }


            $jamSelesai = '';

            if (!empty($row['jam_selesai'])) {

                $jamSelesai = substr(
                    (string)$row['jam_selesai'],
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
                    (string)($row['tipe'] ?? '')
                ),

                'tanggal' => $row['tanggal'] ?? '',

                'jam_mulai' => $jamMulai,

                'jam_selesai' => $jamSelesai,

                'jam' => trim(
                    $jamMulai . ' - ' . $jamSelesai
                )
            ];
        }
    }


    /*
    ============================================================
    2. AMBIL SEMUA TRAINER
    ============================================================
    
    PENTING:
    
    TIDAK ADA FILTER:
    
        batch_id
        day_ke
        materi
    
    Semua trainer diambil dari seluruh tabel
    evaluasi_rundown.
    
    ============================================================
    */

    $sqlTrainer = "
        SELECT trainer
        FROM evaluasi_rundown
        WHERE trainer IS NOT NULL
          AND TRIM(trainer) <> ''
        ORDER BY id ASC
    ";

    $stmtTrainer = $pdo->query($sqlTrainer);

    $rowsTrainer = $stmtTrainer->fetchAll(PDO::FETCH_ASSOC);


    /*
    ============================================================
    3. BUAT DAFTAR TRAINER UNIK
    ============================================================
    */

    $trainer = [];

    $trainerSudahAda = [];


    foreach ($rowsTrainer as $row) {

        $trainerText = trim(
            (string)($row['trainer'] ?? '')
        );


        if ($trainerText === '') {
            continue;
        }


        /*
        Contoh database:

        Farhan, Fathur

        Akan menjadi:

        Farhan
        Fathur
        */


        $parts = preg_split(
            '/\s*,\s*/',
            $trainerText,
            -1,
            PREG_SPLIT_NO_EMPTY
        );


        foreach ($parts as $namaTrainer) {

            $namaTrainer = trim(
                preg_replace(
                    '/\s+/',
                    ' ',
                    $namaTrainer
                )
            );


            if ($namaTrainer === '') {
                continue;
            }


            /*
            Key untuk menghindari duplikat.
            
            Wafa
            wafa
            WAFA
            
            dianggap satu trainer.
            */

            $trainerKey = mb_strtolower(
                $namaTrainer,
                'UTF-8'
            );


            if (isset($trainerSudahAda[$trainerKey])) {
                continue;
            }


            $trainerSudahAda[$trainerKey] = true;


            $trainer[] = [

                'id' => count($trainer) + 1,

                /*
                Beberapa nama field sekaligus
                agar kompatibel dengan JS lama.
                */

                'nama' => $namaTrainer,

                'trainer' => $namaTrainer,

                'name' => $namaTrainer,

                'label' => $namaTrainer,

                'value' => $namaTrainer
            ];
        }
    }


    /*
    ============================================================
    4. BUAT RUNDOWN
    ============================================================
    */

    $rundown = [];

    foreach ($materi as $item) {

        $rundown[] = [

            'id' => $item['id'],

            'batch_id' => $item['batch_id'],

            'day_ke' => $item['day_ke'],

            'tanggal' => $item['tanggal'],

            'jam' => $item['jam'],

            'jam_mulai' => $item['jam_mulai'],

            'jam_selesai' => $item['jam_selesai'],

            'materi' => $item['materi'],

            'tipe' => $item['tipe']
        ];
    }


    /*
    ============================================================
    5. RESPONSE
    ============================================================
    */

    echo json_encode(

        [

            'success' => true,

            'message' => 'Data berhasil dimuat.',

            /*
            Parameter yang diterima.
            */

            'batch_id' => $batch_id,

            'day_ke' => $day_ke,


            /*
            Materi:
            Batch + Day
            */

            'materi' => $materi,


            /*
            Trainer:
            SEMUA trainer
            */

            'trainer' => $trainer,


            /*
            Rundown:
            Batch + Day
            */

            'rundown' => $rundown,


            /*
            Kompatibilitas kode lama.
            */

            'data' => $rundown,


            /*
            Debug.
            */

            'debug' => [

                'jumlah_materi' => count($materi),

                'jumlah_trainer' => count($trainer),

                'trainer_list' => array_column(
                    $trainer,
                    'nama'
                )
            ]

        ],

        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES

    );

    exit;


} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode(

        [

            'success' => false,

            'message' => 'Terjadi kesalahan server.',

            'error' => $e->getMessage(),

            'materi' => [],

            'trainer' => [],

            'rundown' => [],

            'data' => [],

            'debug' => [

                'jumlah_materi' => 0,

                'jumlah_trainer' => 0

            ]

        ],

        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES

    );

    exit;
}