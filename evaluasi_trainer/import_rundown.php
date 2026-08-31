<?php

require_once 'config.php';


/* ==========================================================
   HELPER
========================================================== */

function redirectError($message)
{
    header(
        'Location: input_rundown.php?import_error='
        . urlencode($message)
    );

    exit;
}


function normalizeHeader($value)
{
    $value = trim((string)$value);

    /*
     * Hilangkan BOM UTF-8
     */
    $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);

    return strtolower($value);
}


function cleanValue($value)
{
    return trim(
        preg_replace(
            '/\s+/',
            ' ',
            (string)$value
        )
    );
}


/* ==========================================================
   VALIDASI REQUEST
========================================================== */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        'Location: input_rundown.php'
    );

    exit;
}


/* ==========================================================
   VALIDASI FILE
========================================================== */

if (
    !isset($_FILES['file_csv'])
) {

    redirectError(
        'File CSV belum dipilih.'
    );
}


if (
    $_FILES['file_csv']['error']
    !== UPLOAD_ERR_OK
) {

    redirectError(
        'Terjadi kesalahan saat upload file.'
    );
}


$file = $_FILES['file_csv'];


/* ==========================================================
   VALIDASI EXTENSION
========================================================== */

$extension = strtolower(
    pathinfo(
        $file['name'],
        PATHINFO_EXTENSION
    )
);


if ($extension !== 'csv') {

    redirectError(
        'File harus berformat CSV.'
    );
}


/* ==========================================================
   BUKA FILE
========================================================== */

$handle = fopen(
    $file['tmp_name'],
    'r'
);


if (!$handle) {

    redirectError(
        'File CSV tidak dapat dibaca.'
    );
}


/* ==========================================================
   BACA HEADER
========================================================== */

$header = fgetcsv(
    $handle,
    0,
    ','
);


if (!$header) {

    fclose($handle);

    redirectError(
        'File CSV kosong.'
    );
}


/* ==========================================================
   NORMALISASI HEADER
========================================================== */

$headerMap = [];


foreach ($header as $index => $column) {

    $column =
        normalizeHeader($column);

    $headerMap[$column] =
        $index;
}


/* ==========================================================
   HEADER WAJIB
========================================================== */

$requiredHeaders = [

    'batch',

    'day',

    'tanggal',

    'jenis',

    'jam mulai',

    'jam selesai',

    'materi / kegiatan',

    'pemateri'

];


foreach ($requiredHeaders as $required) {

    if (
        !array_key_exists(
            $required,
            $headerMap
        )
    ) {

        fclose($handle);

        redirectError(
            'Kolom "' .
            $required .
            '" tidak ditemukan pada CSV.'
        );
    }
}


/* ==========================================================
   QUERY
========================================================== */


/*
 * Cari batch
 */

$stmtBatch = $pdo->prepare("
    SELECT
        id
    FROM evaluasi_batch
    WHERE nama_batch = ?
    LIMIT 1
");


/*
 * Insert rundown
 */

$stmtInsert = $pdo->prepare("
    INSERT INTO evaluasi_rundown
    (
        batch_id,
        day_ke,
        tanggal,
        tipe,
        jam_mulai,
        jam_selesai,
        materi,
        trainer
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
        ?
    )
");


/* ==========================================================
   HASIL
========================================================== */

$berhasil = 0;

$gagal = 0;

$errors = [];

$lineNumber = 1;


/* ==========================================================
   TRANSACTION
========================================================== */

$pdo->beginTransaction();


try {


    /* ======================================================
       BACA SEMUA BARIS
    ====================================================== */

    while (
        ($row = fgetcsv(
            $handle,
            0,
            ','
        )) !== false
    ) {

        $lineNumber++;


        /*
         * Pastikan jumlah kolom cukup
         */

        if (
            count($row) < count($header)
        ) {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: jumlah kolom tidak lengkap.";

            continue;
        }


        /* ==================================================
           AMBIL DATA
        ================================================== */

        $batchName = cleanValue(
            $row[
                $headerMap['batch']
            ] ?? ''
        );


        $day = cleanValue(
            $row[
                $headerMap['day']
            ] ?? ''
        );


        $tanggal = cleanValue(
            $row[
                $headerMap['tanggal']
            ] ?? ''
        );


        $tipe = strtolower(
            cleanValue(
                $row[
                    $headerMap['jenis']
                ] ?? ''
            )
        );


        $jamMulai = cleanValue(
            $row[
                $headerMap['jam mulai']
            ] ?? ''
        );


        $jamSelesai = cleanValue(
            $row[
                $headerMap['jam selesai']
            ] ?? ''
        );


        $materi = cleanValue(
            $row[
                $headerMap['materi / kegiatan']
            ] ?? ''
        );


        $trainer = cleanValue(
            $row[
                $headerMap['pemateri']
            ] ?? ''
        );


        /* ==================================================
           BARIS KOSONG
        ================================================== */

        if (
            $batchName === '' &&
            $materi === '' &&
            $tanggal === ''
        ) {

            continue;
        }


        /* ==================================================
           VALIDASI BATCH
        ================================================== */

        if ($batchName === '') {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: Batch kosong.";

            continue;
        }


        $stmtBatch->execute([
            $batchName
        ]);


        $batch = $stmtBatch->fetch(
            PDO::FETCH_ASSOC
        );


        if (!$batch) {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: Batch \""
                . $batchName
                . "\" tidak ditemukan.";

            continue;
        }


        /* ==================================================
           VALIDASI DAY
        ================================================== */

        if (
            !ctype_digit(
                (string)$day
            )
        ) {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: Day harus berupa angka 1-8.";

            continue;
        }


        $dayInt = (int)$day;


        if (
            $dayInt < 1 ||
            $dayInt > 8
        ) {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: Day harus antara 1 sampai 8.";

            continue;
        }


        /* ==================================================
           VALIDASI TANGGAL
        ================================================== */

        $dateObject =
            DateTime::createFromFormat(
                'Y-m-d',
                $tanggal
            );


        $dateValid =
            $dateObject &&
            $dateObject->format('Y-m-d')
            === $tanggal;


        if (!$dateValid) {

            /*
             * Coba format dd/mm/yyyy
             */

            $dateObject =
                DateTime::createFromFormat(
                    'd/m/Y',
                    $tanggal
                );


            if (
                $dateObject &&
                $dateObject->format('d/m/Y')
                === $tanggal
            ) {

                $tanggal =
                    $dateObject->format(
                        'Y-m-d'
                    );

            } else {

                $gagal++;

                $errors[] =
                    "Baris {$lineNumber}: "
                    . "Tanggal tidak valid. "
                    . "Gunakan YYYY-MM-DD.";

                continue;
            }
        }


        /* ==================================================
           VALIDASI JAM MULAI
        ================================================== */

        if (
            !preg_match(
                '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
                $jamMulai
            )
        ) {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: "
                . "Jam Mulai tidak valid.";

            continue;
        }


        /* ==================================================
           VALIDASI JAM SELESAI
        ================================================== */

        if (
            !preg_match(
                '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
                $jamSelesai
            )
        ) {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: "
                . "Jam Selesai tidak valid.";

            continue;
        }


        /* ==================================================
           VALIDASI URUTAN JAM
        ================================================== */

        if (
            $jamSelesai <= $jamMulai
        ) {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: "
                . "Jam selesai harus lebih besar "
                . "dari jam mulai.";

            continue;
        }


        /* ==================================================
           VALIDASI MATERI
        ================================================== */

        if ($materi === '') {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: "
                . "Materi / Kegiatan kosong.";

            continue;
        }


        /* ==================================================
           VALIDASI TIPE
        ================================================== */

        $allowedTypes = [

            'materi',
            'opening',
            'break',
            'isoma',
            'test',
            'closing',
            'lainnya'

        ];


        if (
            !in_array(
                $tipe,
                $allowedTypes,
                true
            )
        ) {

            $gagal++;

            $errors[] =
                "Baris {$lineNumber}: "
                . "Jenis \"{$tipe}\" tidak valid.";

            continue;
        }


        /* ==================================================
           INSERT
        ================================================== */

        $stmtInsert->execute([

            $batch['id'],

            $dayInt,

            $tanggal,

            $tipe,

            $jamMulai,

            $jamSelesai,

            $materi,

            $trainer

        ]);


        $berhasil++;

    }


    fclose($handle);


    /* ======================================================
       COMMIT
    ====================================================== */

    $pdo->commit();


} catch (Throwable $e) {


    if (
        $pdo->inTransaction()
    ) {

        $pdo->rollBack();

    }


    fclose($handle);


    redirectError(
        'Import gagal: '
        . $e->getMessage()
    );
}


/* ==========================================================
   SIMPAN LAPORAN ERROR KE SESSION
========================================================== */

if (
    session_status()
    === PHP_SESSION_NONE
) {

    session_start();

}


/*
 * Simpan maksimal 100 error
 */

$_SESSION['rundown_import_errors'] =
    array_slice(
        $errors,
        0,
        100
    );


/* ==========================================================
   REDIRECT
========================================================== */

header(
    'Location: input_rundown.php'
    . '?success_rundown=1'
    . '&imported='
    . $berhasil
    . '&failed='
    . $gagal
);

exit;