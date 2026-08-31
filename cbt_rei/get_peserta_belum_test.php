<?php

session_start();

require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');


/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['admin_logged_in'])) {

    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| DETEKSI KOLOM PESERTA
|--------------------------------------------------------------------------
*/

$kolom_nama  = 'nama_peserta';
$kolom_nip   = 'nomor_ujian';
$kolom_batch = 'batch';


$res = $conn->query("
    SHOW COLUMNS FROM peserta
");


if ($res) {

    $columns = [];

    while ($row = $res->fetch_assoc()) {

        $columns[] = $row['Field'];

    }


    if (in_array('nama_peserta', $columns)) {

        $kolom_nama = 'nama_peserta';

    } elseif (in_array('nama', $columns)) {

        $kolom_nama = 'nama';

    } elseif (in_array('nama_lengkap', $columns)) {

        $kolom_nama = 'nama_lengkap';

    }


    if (in_array('nomor_ujian', $columns)) {

        $kolom_nip = 'nomor_ujian';

    } elseif (in_array('nip', $columns)) {

        $kolom_nip = 'nip';

    } elseif (in_array('username', $columns)) {

        $kolom_nip = 'username';

    }


    if (in_array('batch', $columns)) {

        $kolom_batch = 'batch';

    } elseif (in_array('batch_training', $columns)) {

        $kolom_batch = 'batch_training';

    } elseif (in_array('batch_id', $columns)) {

        $kolom_batch = 'batch_id';

    }

}


/*
|--------------------------------------------------------------------------
| PARAMETER
|--------------------------------------------------------------------------
*/

$batch = trim(
    $_GET['batch'] ?? ''
);

$day = trim(
    $_GET['day'] ?? ''
);

$search = trim(
    $_GET['q'] ?? ''
);


/*
|--------------------------------------------------------------------------
| AMBIL DAFTAR DAY
|--------------------------------------------------------------------------
*/

$days = [];


/*
| Day dari tabel soal
*/

$sql_days = "
    SELECT DISTINCT day
    FROM soal
    WHERE day IS NOT NULL
      AND TRIM(day) <> ''
    ORDER BY
        CAST(
            REGEXP_REPLACE(day, '[^0-9]', '')
            AS UNSIGNED
        ) ASC
";


$res_days = $conn->query($sql_days);


if ($res_days) {

    while ($row = $res_days->fetch_assoc()) {

        $d = trim(
            (string)$row['day']
        );

        if ($d !== '') {

            $days[] = $d;

        }

    }

}


/*
| Pastikan Day 5 tetap masuk
| walaupun soal Day 5 tidak dipakai
*/

if (!in_array('Day 5', $days)) {

    $days[] = 'Day 5';

}


/*
|--------------------------------------------------------------------------
| FILTER PESERTA
|--------------------------------------------------------------------------
*/

$where = [];

$params = [];

$types = '';


if ($batch !== '') {

    $where[] = "
        p.`{$kolom_batch}` = ?
    ";

    $params[] = $batch;

    $types .= 's';

}


if ($search !== '') {

    $where[] = "
        (
            p.`{$kolom_nama}` LIKE ?
            OR
            p.`{$kolom_nip}` LIKE ?
        )
    ";

    $like = "%{$search}%";

    $params[] = $like;
    $params[] = $like;

    $types .= 'ss';

}


$where_sql = '';

if (!empty($where)) {

    $where_sql =
        ' WHERE '
        . implode(
            ' AND ',
            $where
        );

}


/*
|--------------------------------------------------------------------------
| AMBIL SEMUA PESERTA
|--------------------------------------------------------------------------
*/

$sql_peserta = "
    SELECT

        p.id,

        p.`{$kolom_nama}` AS nama_peserta,

        p.`{$kolom_nip}` AS nip,

        p.`{$kolom_batch}` AS batch

    FROM peserta p

    {$where_sql}

    ORDER BY
        p.`{$kolom_nama}` ASC
";


$stmt = $conn->prepare(
    $sql_peserta
);


if (!$stmt) {

    echo json_encode([
        'status' => 'error',
        'message' => $conn->error
    ]);

    exit;

}


if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );

}


$stmt->execute();


$result = $stmt->get_result();


$peserta = [];


while ($row = $result->fetch_assoc()) {

    $peserta[(int)$row['id']] = [

        'id' => (int)$row['id'],

        'nama' => $row['nama_peserta'],

        'nip' => $row['nip'],

        'batch' => $row['batch'],

        'belum' => []

    ];

}


$stmt->close();


/*
|--------------------------------------------------------------------------
| CEK DAY
|--------------------------------------------------------------------------
*/

foreach ($days as $current_day) {


    /*
    |--------------------------------------------------------------------------
    | DAY 5
    |--------------------------------------------------------------------------
    */

    if (
        strtolower(
            trim($current_day)
        )
        ===
        'day 5'
    ) {

        if (empty($peserta)) {
            continue;
        }


        $ids = array_keys($peserta);


        $placeholders = implode(
            ',',
            array_fill(
                0,
                count($ids),
                '?'
            )
        );


        $types_ids = str_repeat(
            'i',
            count($ids)
        );


        $sql_check = "
            SELECT DISTINCT id_peserta
            FROM penilaian_day5
            WHERE id_peserta IN (
                {$placeholders}
            )
        ";


        $stmt_check =
            $conn->prepare(
                $sql_check
            );


        if ($stmt_check) {

            $stmt_check->bind_param(
                $types_ids,
                ...$ids
            );

            $stmt_check->execute();

            $res_check =
                $stmt_check->get_result();


            $sudah = [];


            while (
                $r =
                $res_check->fetch_assoc()
            ) {

                $sudah[
                    (int)$r['id_peserta']
                ] = true;

            }


            $stmt_check->close();


            foreach (
                $peserta as $id => &$p
            ) {

                if (
                    !isset(
                        $sudah[$id]
                    )
                ) {

                    $p['belum'][] =
                        'Day 5';

                }

            }

            unset($p);

        }


        continue;

    }


    /*
    |--------------------------------------------------------------------------
    | DAY NORMAL
    |--------------------------------------------------------------------------
    */

    if (empty($peserta)) {
        continue;
    }


    $ids = array_keys($peserta);


    $placeholders = implode(
        ',',
        array_fill(
            0,
            count($ids),
            '?'
        )
    );


    /*
    | Cari peserta yang sudah punya jawaban
    | pada Day tersebut.
    */

    $sql_check = "
        SELECT DISTINCT
            jp.id_peserta

        FROM jawaban_peserta jp

        INNER JOIN soal s
            ON s.id = jp.id_soal

        WHERE
            s.day = ?

            AND jp.id_peserta IN (
                {$placeholders}
            )
    ";


    $stmt_check =
        $conn->prepare(
            $sql_check
        );


    if (!$stmt_check) {
        continue;
    }


    $params_check =
        array_merge(
            [$current_day],
            $ids
        );


    $types_check =
        's'
        . str_repeat(
            'i',
            count($ids)
        );


    $stmt_check->bind_param(
        $types_check,
        ...$params_check
    );


    $stmt_check->execute();


    $res_check =
        $stmt_check->get_result();


    $sudah = [];


    while (
        $r =
        $res_check->fetch_assoc()
    ) {

        $sudah[
            (int)$r['id_peserta']
        ] = true;

    }


    $stmt_check->close();


    /*
    | Peserta yang tidak ditemukan
    | berarti belum mengerjakan.
    */

    foreach (
        $peserta as $id => &$p
    ) {

        if (
            !isset(
                $sudah[$id]
            )
        ) {

            $p['belum'][] =
                $current_day;

        }

    }

    unset($p);

}


/*
|--------------------------------------------------------------------------
| FILTER DAY
|--------------------------------------------------------------------------
*/

$data = [];


foreach ($peserta as $p) {

    if (empty($p['belum'])) {

        continue;

    }


    /*
    | Jika filter Day dipilih
    */

    if (
        $day !== ''
        &&
        !in_array(
            $day,
            $p['belum']
        )
    ) {

        continue;

    }


    $data[] = $p;

}


/*
|--------------------------------------------------------------------------
| RESPONSE
|--------------------------------------------------------------------------
*/

echo json_encode([

    'status' => 'success',

    'total' => count($data),

    'data' => $data

], JSON_UNESCAPED_UNICODE);

exit;