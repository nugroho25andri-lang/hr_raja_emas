<?php
session_start();
require_once 'config.php';

/* =========================================================
   CEK LOGIN ADMIN
========================================================= */

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}


/* =========================================================
   CONFIG
========================================================= */

$limit  = 70;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;


/*
|--------------------------------------------------------------------------
| KKM
|--------------------------------------------------------------------------
|
| TOTAL:
|
| T1 + T2 + T3 + T4 + T5 + T6 + AADL
|
| T5 = penilaian_day5.nilai_akhir
| T6 = penilaian_day6.nilai_akhir
| AADL = penilaian_manual.total_manual
|
*/

$kkm = 750;


/* =========================================================
   HELPER
========================================================= */

function nilaiFormat($nilai)
{
    return number_format((float)$nilai, 0, ',', '.');
}


function nilaiClass($nilai)
{
    $nilai = (float)$nilai;

    if ($nilai <= 0) {
        return 'nilai-kosong';
    }

    if ($nilai >= 80) {
        return 'nilai-tinggi';
    }

    if ($nilai >= 50) {
        return 'nilai-sedang';
    }

    return 'nilai-rendah';
}


/* =========================================================
   FILTER BATCH
========================================================= */

$batch_result = $conn->query("
    SELECT MAX(batch) AS max_batch
    FROM peserta
");

$batch_berjalan = '';

if ($batch_result) {

    $batch_data =
        $batch_result->fetch_assoc();

    $batch_berjalan =
        $batch_data['max_batch'] ?? '';
}


$batch_filter = isset($_GET['batch'])
    ? trim($_GET['batch'])
    : $batch_berjalan;


$q_filter = isset($_GET['q'])
    ? trim($_GET['q'])
    : '';


$batch_safe =
    $conn->real_escape_string(
        $batch_filter
    );


$q_safe =
    $conn->real_escape_string(
        $q_filter
    );


/* =========================================================
   PESAN
========================================================= */

$saved =
    isset($_GET['saved']) &&
    $_GET['saved'] == '1';

$error_message = '';


/* =========================================================
   QUERY UTAMA
=========================================================

   MAPPING:

   Day 1 -> T1
   Day 2 -> T2
   Day 3 -> T3
   Day 4 -> T4
   Day 5 -> T5
   Day 6 -> T6


   SUMBER NILAI:

   T1-T4:
       jawaban_peserta.nilai

   T5:
       penilaian_day5.nilai_akhir

   T6:
       penilaian_day6.nilai_akhir

   AADL:
       penilaian_manual.total_manual

========================================================= */

$sql = "

    SELECT

        p.*,


        /* =================================================
           T1 - T4

           SUMBER:
           jawaban_peserta.nilai (via subquery t14,
           sudah di-agregasi per peserta supaya tidak
           dobel saat di-JOIN dengan tabel lain)
        ================================================= */

        COALESCE(t14.tes1, 0) AS tes1,
        COALESCE(t14.tes2, 0) AS tes2,
        COALESCE(t14.tes3, 0) AS tes3,
        COALESCE(t14.tes4, 0) AS tes4,


        /* =================================================
           DAY 5

           SUMBER:
           penilaian_day5.nilai_akhir
        ================================================= */

        COALESCE(pm.nilai_akhir, 0) AS tes5,


        /* =================================================
           DAY 6

           SUMBER:
           penilaian_day6.nilai_akhir
        ================================================= */

        COALESCE(pd6.nilai_akhir, 0) AS tes6,


        /* =================================================
           AADL (NILAI MANUAL)

           SUMBER:
           penilaian_manual.total_manual
        ================================================= */

        COALESCE(pmanual.total_manual, 0) AS nilai_aadl


    FROM peserta p


    /* =====================================================
       T1 - T4 (SUBQUERY)

       Diagregasi dulu per id_peserta SEBELUM di-JOIN ke
       peserta, supaya tidak terjadi duplikasi baris
       (fan-out) saat peserta juga punya banyak baris
       di penilaian_day5 / penilaian_day6 / penilaian_manual.
    ===================================================== */

    LEFT JOIN (

        SELECT

            j.id_peserta,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*1$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes1,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*2$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes2,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*3$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes3,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*4$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes4

        FROM jawaban_peserta j

        LEFT JOIN soal s
            ON j.id_soal = s.id

        GROUP BY j.id_peserta

    ) t14

        ON p.id = t14.id_peserta


    /* =====================================================
       DAY 5 (SUBQUERY, 1 BARIS PER PESERTA)
    ===================================================== */

    LEFT JOIN (

        SELECT d5.id_peserta, d5.nilai_akhir
        FROM penilaian_day5 d5
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_day5
            GROUP BY id_peserta
        ) latest_d5
            ON latest_d5.id_peserta = d5.id_peserta
           AND latest_d5.max_id = d5.id

    ) pm

        ON p.id = pm.id_peserta


    /* =====================================================
       DAY 6 (SUBQUERY, 1 BARIS PER PESERTA)
    ===================================================== */

    LEFT JOIN (

        SELECT d6.id_peserta, d6.nilai_akhir
        FROM penilaian_day6 d6
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_day6
            GROUP BY id_peserta
        ) latest_d6
            ON latest_d6.id_peserta = d6.id_peserta
           AND latest_d6.max_id = d6.id

    ) pd6

        ON p.id = pd6.id_peserta


    /* =====================================================
       AADL / NILAI MANUAL (SUBQUERY, 1 BARIS PER PESERTA)
    ===================================================== */

    LEFT JOIN (

        SELECT pmn.id_peserta, pmn.total_manual
        FROM penilaian_manual pmn
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_manual
            GROUP BY id_peserta
        ) latest_manual
            ON latest_manual.id_peserta = pmn.id_peserta
           AND latest_manual.max_id = pmn.id

    ) pmanual

        ON p.id = pmanual.id_peserta


    WHERE 1=1

";


/* =========================================================
   FILTER BATCH
========================================================= */

if ($batch_filter !== '') {

    $sql .= "

        AND p.batch = '$batch_safe'

    ";

}


/* =========================================================
   FILTER SEARCH
========================================================= */

if ($q_filter !== '') {

    $sql .= "

        AND (

            p.nama_peserta LIKE '%$q_safe%'

            OR

            p.nip LIKE '%$q_safe%'

        )

    ";

}


/* =========================================================
   ORDER
=========================================================

   GROUP BY p.id TIDAK DIPERLUKAN LAGI karena semua sumber
   nilai (T1-T4, T5, T6, AADL) sudah diagregasi jadi 1 baris
   per peserta lewat subquery di atas, jadi p sudah pasti
   1:1 dengan setiap baris hasil JOIN.

========================================================= */

$sql .= "

    ORDER BY p.id DESC

    LIMIT $limit
    OFFSET $offset

";


/* =========================================================
   EXECUTE QUERY UTAMA
========================================================= */

$result =
    $conn->query($sql);


if (!$result) {

    $error_message =
        "Query rekap gagal: " .
        $conn->error;

}


/* =========================================================
   TOTAL SEMUA PESERTA
========================================================= */

$total_all_result =
    $conn->query("

        SELECT COUNT(*) AS total

        FROM peserta

    ");


$total_all = 0;


if ($total_all_result) {

    $total_all =
        (int)$total_all_result
            ->fetch_assoc()['total'];

}


/* =========================================================
   TOTAL BATCH
========================================================= */

$total_batch_result =
    $conn->query("

        SELECT COUNT(
            DISTINCT batch
        ) AS total

        FROM peserta

    ");


$total_batch = 0;


if ($total_batch_result) {

    $total_batch =
        (int)$total_batch_result
            ->fetch_assoc()['total'];

}


/* =========================================================
   PESERTA BATCH INI
========================================================= */

$peserta_batch_ini = 0;


if ($batch_filter !== '') {

    $peserta_batch_ini_result =
        $conn->query("

            SELECT COUNT(*) AS total

            FROM peserta

            WHERE batch =
                '$batch_safe'

        ");


    if ($peserta_batch_ini_result) {

        $peserta_batch_ini =
            (int)$peserta_batch_ini_result
                ->fetch_assoc()['total'];

    }

} else {

    $peserta_batch_ini =
        $total_all;

}


/* =========================================================
   LULUS SEMUA
=========================================================

   TOTAL:

   T1 + T2 + T3 + T4 + T5 + T6


   T5:
       penilaian_day5.nilai_akhir


   T6:
       penilaian_day6.nilai_akhir

========================================================= */

$query_lulus_all = "

    SELECT COUNT(*) AS total

    FROM (

        SELECT

            p.id,

            (
                COALESCE(t14.tes1, 0) +
                COALESCE(t14.tes2, 0) +
                COALESCE(t14.tes3, 0) +
                COALESCE(t14.tes4, 0) +
                COALESCE(pm.nilai_akhir, 0) +
                COALESCE(pd6.nilai_akhir, 0) +
                COALESCE(pmanual.total_manual, 0)
            ) AS total_nilai


        FROM peserta p


        LEFT JOIN (

            SELECT

                j.id_peserta,

                SUM(
                    CASE
                        WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*1$'
                        THEN COALESCE(j.nilai, 0)
                        ELSE 0
                    END
                ) AS tes1,

                SUM(
                    CASE
                        WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*2$'
                        THEN COALESCE(j.nilai, 0)
                        ELSE 0
                    END
                ) AS tes2,

                SUM(
                    CASE
                        WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*3$'
                        THEN COALESCE(j.nilai, 0)
                        ELSE 0
                    END
                ) AS tes3,

                SUM(
                    CASE
                        WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*4$'
                        THEN COALESCE(j.nilai, 0)
                        ELSE 0
                    END
                ) AS tes4

            FROM jawaban_peserta j

            LEFT JOIN soal s
                ON j.id_soal = s.id

            GROUP BY j.id_peserta

        ) t14

            ON p.id = t14.id_peserta


        LEFT JOIN (

            SELECT id_peserta, MAX(nilai_akhir) AS nilai_akhir
            FROM penilaian_day5
            GROUP BY id_peserta

        ) pm

            ON p.id = pm.id_peserta


        LEFT JOIN (

            SELECT id_peserta, MAX(nilai_akhir) AS nilai_akhir
            FROM penilaian_day6
            GROUP BY id_peserta

        ) pd6

            ON p.id = pd6.id_peserta


        LEFT JOIN (

            SELECT id_peserta, MAX(total_manual) AS total_manual
            FROM penilaian_manual
            GROUP BY id_peserta

        ) pmanual

            ON p.id = pmanual.id_peserta


        HAVING total_nilai >= $kkm

    ) AS t

";


$lulus_all_result =
    $conn->query(
        $query_lulus_all
    );


$lulus_all = 0;


if ($lulus_all_result) {

    $lulus_all =
        (int)$lulus_all_result
            ->fetch_assoc()['total'];

}


/* =========================================================
   LULUS BATCH
========================================================= */

$lulus_batch = 0;


if ($batch_filter !== '') {

    $query_lulus_batch = "

        SELECT COUNT(*) AS total

        FROM (

            SELECT

                p.id,

                (
                    COALESCE(t14.tes1, 0) +
                    COALESCE(t14.tes2, 0) +
                    COALESCE(t14.tes3, 0) +
                    COALESCE(t14.tes4, 0) +
                    COALESCE(pm.nilai_akhir, 0) +
                    COALESCE(pd6.nilai_akhir, 0) +
                    COALESCE(pmanual.total_manual, 0)
                ) AS total_nilai


            FROM peserta p


            LEFT JOIN (

                SELECT

                    j.id_peserta,

                    SUM(
                        CASE
                            WHEN TRIM(UPPER(s.day))
                                REGEXP '^DAY[[:space:]]*1$'
                            THEN COALESCE(j.nilai, 0)
                            ELSE 0
                        END
                    ) AS tes1,

                    SUM(
                        CASE
                            WHEN TRIM(UPPER(s.day))
                                REGEXP '^DAY[[:space:]]*2$'
                            THEN COALESCE(j.nilai, 0)
                            ELSE 0
                        END
                    ) AS tes2,

                    SUM(
                        CASE
                            WHEN TRIM(UPPER(s.day))
                                REGEXP '^DAY[[:space:]]*3$'
                            THEN COALESCE(j.nilai, 0)
                            ELSE 0
                        END
                    ) AS tes3,

                    SUM(
                        CASE
                            WHEN TRIM(UPPER(s.day))
                                REGEXP '^DAY[[:space:]]*4$'
                            THEN COALESCE(j.nilai, 0)
                            ELSE 0
                        END
                    ) AS tes4

                FROM jawaban_peserta j

                LEFT JOIN soal s
                    ON j.id_soal = s.id

                GROUP BY j.id_peserta

            ) t14

                ON p.id = t14.id_peserta


            LEFT JOIN (

                SELECT id_peserta, MAX(nilai_akhir) AS nilai_akhir
                FROM penilaian_day5
                GROUP BY id_peserta

            ) pm

                ON p.id = pm.id_peserta


            LEFT JOIN (

                SELECT id_peserta, MAX(nilai_akhir) AS nilai_akhir
                FROM penilaian_day6
                GROUP BY id_peserta

            ) pd6

                ON p.id = pd6.id_peserta


            LEFT JOIN (

                SELECT id_peserta, MAX(total_manual) AS total_manual
                FROM penilaian_manual
                GROUP BY id_peserta

            ) pmanual

                ON p.id = pmanual.id_peserta


            WHERE p.batch =
                '$batch_safe'


            HAVING total_nilai >= $kkm

        ) AS t

    ";


    $lulus_batch_result =
        $conn->query(
            $query_lulus_batch
        );


    if ($lulus_batch_result) {

        $lulus_batch =
            (int)$lulus_batch_result
                ->fetch_assoc()['total'];

    }

}


/* =========================================================
   PAGINATION COUNT
========================================================= */

$count_sql = "

    SELECT COUNT(*) AS total

    FROM (

        SELECT p.id

        FROM peserta p

        WHERE 1=1

";


/* =========================================================
   FILTER BATCH COUNT
========================================================= */

if ($batch_filter !== '') {

    $count_sql .= "

        AND p.batch =
            '$batch_safe'

    ";

}


/* =========================================================
   FILTER SEARCH COUNT
========================================================= */

if ($q_filter !== '') {

    $count_sql .= "

        AND (

            p.nama_peserta
                LIKE '%$q_safe%'

            OR

            p.nip
                LIKE '%$q_safe%'

        )

    ";

}


/* =========================================================
   GROUP
========================================================= */

$count_sql .= "

        GROUP BY p.id

    ) AS count_table

";


$count_result =
    $conn->query(
        $count_sql
    );


$total_records = 0;


if ($count_result) {

    $total_records =
        (int)$count_result
            ->fetch_assoc()['total'];

}


/* =========================================================
   TOTAL PAGE
========================================================= */

$total_pages = max(
    1,
    (int)ceil(
        $total_records / $limit
    )
);


/* =========================================================
   NORMALISASI PAGE
========================================================= */

if (
    $page > $total_pages &&
    $total_records > 0
) {

    $page =
        $total_pages;

    $offset =
        ($page - 1) * $limit;

}


/* =========================================================
   DEBUG
========================================================= */

error_log(
    "REKAP CBT | " .
    "Batch: " .
    $batch_filter .
    " | Total peserta: " .
    $peserta_batch_ini .
    " | Lulus: " .
    $lulus_batch .
    " | KKM: " .
    $kkm
);

?>
<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Rekapitulasi Nilai - CBT REI
</title>


<!-- Bootstrap -->

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<!-- Font Awesome -->

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>


<style>

/* =========================================================
   STYLE ASLI
========================================================= */

:root {
    --bg-dark: #230b20;
    --bg-sidebar: #1d091a;
    --gold: #d4af37;
    --gold-hover: #b89628;
    --red-logout: #dc3545;
}

body {
    background-color: #f4f5f8;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin: 0;
    padding: 0;
}

.navbar-custom {
    background-color: var(--bg-dark);
    padding: 12px 30px;
    border-bottom: 2px solid var(--gold);
    position: sticky;
    top: 0;
    z-index: 1000;
    height: 66px;
}

.navbar-brand img {
    height: 38px;
}

.admin-profile {
    background-color: rgba(255, 255, 255, 0.1);
    padding: 6px 16px;
    border-radius: 30px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.avatar-circle {
    width: 38px;
    height: 38px;
    background-color: #e2c044;
    color: #230b20;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.wrapper {
    display: flex;
    min-height: calc(100vh - 66px);
}

.sidebar {
    width: 250px;
    background-color: var(--bg-dark);
    color: #bfaabf;
    flex-shrink: 0;
    padding-top: 20px;
    position: sticky;
    top: 66px;
    height: calc(100vh - 66px);
    overflow-y: auto;
}

.btn-action-delete {
    border: 1.5px solid #dc3545;
    color: #dc3545;
    font-weight: 600;
    border-radius: 6px;
    background: transparent;
    padding: 4px 8px;
    font-size: 0.85rem;
}

.btn-action-delete:hover {
    background: #dc3545;
    color: #fff;
}

.sidebar-heading {
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #d4af37;
    padding: 10px 24px;
    font-weight: 700;
}

.nav-link-custom {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 24px;
    color: #d8c5d8;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.95rem;
    transition: all 0.2s;
}

.nav-link-custom:hover {
    background-color: rgba(255, 255, 255, 0.05);
    color: #ffffff;
}

.nav-link-custom.active {
    background-color: rgba(255, 255, 255, 0.12);
    color: #ffffff;
    border-left: 4px solid var(--gold);
}

.content {
    flex-grow: 1;
    padding: 30px;
}

.card-table {
    border: none;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
    padding: 20px;
}

.badge-day {
    background-color: #2b1129;
    color: #fff;
    border-radius: 12px;
    padding: 4px 10px;
    font-weight: 600;
    font-size: 0.8rem;
}

.badge-menunggu {
    background-color: #fef5d1;
    color: #8a6d3b;
    font-weight: 700;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.75rem;
}

.badge-dikoreksi {
    background-color: #d4edda;
    color: #155724;
    font-weight: 700;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.75rem;
}

.btn-action-detail {
    border: 1.5px solid #17a2b8;
    color: #17a2b8;
    font-weight: 600;
    border-radius: 6px;
    background: transparent;
    padding: 4px 12px;
    font-size: 0.85rem;
}

.btn-action-detail:hover {
    background: #17a2b8;
    color: #fff;
}

.btn-action-edit {
    border: 1.5px solid #ffc107;
    color: #856404;
    font-weight: 600;
    border-radius: 6px;
    background: transparent;
    padding: 4px 8px;
    font-size: 0.85rem;
}

.btn-action-edit:hover {
    background: #ffc107;
    color: #000;
}

.text-preview {
    max-width: 280px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: #555;
}

.search-box {
    max-width: 280px;
    border-radius: 20px;
    padding-left: 35px;
    background-color: #f8f9fa;
}

.search-wrapper {
    position: relative;
}

.search-wrapper i {
    position: absolute;
    left: 12px;
    top: 10px;
    color: #aaa;
}


/* =========================================================
   STYLE REKAP
========================================================= */

:root {

    --rei-maroon: #230b20;
    --rei-maroon-dark: #170613;
    --rei-maroon-light: #3a1535;

    --rei-gold: #d4af37;
    --rei-gold-light: #f3d878;

    --bg-body: #f5f6fa;
    --white: #ffffff;

    --text-dark: #252733;
    --text-muted: #8b8f9a;

    --border: #ececf2;

    --success: #16a34a;
    --danger: #dc3545;
    --warning: #f59e0b;
    --info: #2563eb;

    --shadow-sm: 0 3px 15px rgba(35, 11, 32, 0.05);
    --shadow-md: 0 8px 30px rgba(35, 11, 32, 0.08);

    --radius: 16px;
}

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    padding: 0;
    background: linear-gradient(
        180deg,
        #f8f8fb 0%,
        #f3f4f8 100%
    );
    color: var(--text-dark);
    font-family: "Segoe UI",
        Tahoma,
        Geneva,
        Verdana,
        sans-serif;
    font-size: 14px;
}

.content {
    flex-grow: 1;
    min-width: 0;
    padding: 30px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.page-title {
    margin: 0;
    font-size: 1.55rem;
    font-weight: 800;
    color: var(--rei-maroon);
}

.page-subtitle {
    margin-top: 5px;
    margin-bottom: 0;
    color: var(--text-muted);
    font-size: 0.88rem;
}

.page-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 14px;
    background: rgba(212, 175, 55, 0.12);
    color: #9b7b10;
    border: 1px solid rgba(212, 175, 55, 0.25);
    border-radius: 30px;
    font-size: 0.78rem;
    font-weight: 700;
}

.stats-row {
    margin-bottom: 24px;
}

.card-stat {
    position: relative;
    height: 100%;
    padding: 20px;
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.card-stat:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-md);
}

.card-stat::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--rei-gold);
}

.card-stat-blue::before {
    background: #3b82f6;
}

.card-stat-purple::before {
    background: #8b5cf6;
}

.card-stat-green::before {
    background: #22c55e;
}

.card-stat-red::before {
    background: #ef4444;
}

.stat-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.stat-title {
    margin-bottom: 6px;
    color: var(--text-muted);
    font-size: 0.73rem;
    font-weight: 800;
    letter-spacing: .5px;
    text-transform: uppercase;
}

.stat-value {
    margin: 0;
    color: var(--text-dark);
    font-size: 1.9rem;
    line-height: 1.1;
    font-weight: 800;
}

.stat-description {
    margin-top: 6px;
    color: #a0a3ad;
    font-size: .72rem;
}

.stat-icon {
    flex-shrink: 0;
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    background: rgba(212, 175, 55, .12);
    color: var(--rei-gold);
    font-size: 1.25rem;
}

.icon-blue {
    background: rgba(59, 130, 246, .1);
    color: #3b82f6;
}

.icon-purple {
    background: rgba(139, 92, 246, .1);
    color: #8b5cf6;
}

.icon-green {
    background: rgba(34, 197, 94, .1);
    color: #16a34a;
}

.icon-red {
    background: rgba(239, 68, 68, .1);
    color: #dc3545;
}

.content-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    margin-bottom: 24px;
}

.card-header-custom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 22px;
    border-bottom: 1px solid var(--border);
}

.card-title {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--rei-maroon);
    font-size: 1rem;
    font-weight: 800;
}

.card-title i {
    color: var(--rei-gold);
}

.card-body-custom {
    padding: 22px;
}

.filter-box {
    padding: 16px;
    background: #fafafd;
    border: 1px solid var(--border);
    border-radius: 13px;
    margin-bottom: 20px;
}

.form-label-custom {
    display: block;
    margin-bottom: 7px;
    color: #666b78;
    font-size: .76rem;
    font-weight: 800;
    text-transform: uppercase;
}

.form-control,
.form-select {
    min-height: 40px;
    border: 1px solid #dedfe7;
    border-radius: 10px;
    font-size: .85rem;
    box-shadow: none !important;
    transition: .2s;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--rei-gold);
    box-shadow:
        0 0 0 3px rgba(212,175,55,.12) !important;
}

.search-input {
    position: relative;
}

.search-input i {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: #a0a3ad;
}

.search-input input {
    padding-left: 38px;
}

.btn-filter {
    min-height: 40px;
    border: none;
    border-radius: 10px;
    background: var(--rei-maroon);
    color: #fff;
    font-weight: 700;
    transition: .2s;
}

.btn-filter:hover {
    background: var(--rei-maroon-light);
    color: #fff;
    transform: translateY(-1px);
}

.btn-reset {
    min-height: 40px;
    border-radius: 10px;
    font-weight: 700;
}

.table-container {
    border: 1px solid var(--border);
    border-radius: 13px;
    overflow: hidden;
}

.table-responsive {
    max-height: 650px;
    overflow: auto;
}

.table-custom {
    margin: 0;
    min-width: 1150px;
    vertical-align: middle;
}

.table-custom thead th {
    position: sticky;
    top: 0;
    z-index: 5;
    padding: 13px 10px;
    background: var(--rei-maroon) !important;
    color: #fff !important;
    border: none;
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .3px;
    text-align: center;
    white-space: nowrap;
}

.table-custom tbody td {
    padding: 11px 9px;
    border-color: #eeeeF3;
    color: #505462;
    font-size: .82rem;
    text-align: center;
    white-space: nowrap;
}

.table-custom tbody tr {
    transition: .15s;
}

.table-custom tbody tr:hover {
    background: #fffdf5;
}

.table-custom tbody tr:nth-child(even) {
    background: #fcfcfd;
}

.table-custom tbody tr:nth-child(even):hover {
    background: #fffdf5;
}

.nama-peserta {
    text-align: left !important;
    color: var(--rei-maroon) !important;
    font-weight: 800 !important;
}

.penempatan {
    color: #6b7280 !important;
}

.nilai-box {
    display: inline-flex;
    min-width: 38px;
    height: 30px;
    align-items: center;
    justify-content: center;
    padding: 0 7px;
    border-radius: 8px;
    font-size: .76rem;
    font-weight: 800;
}

.nilai-tinggi {
    background: #e9f8ef;
    color: #15803d;
}

.nilai-sedang {
    background: #fff7df;
    color: #a16207;
}

.nilai-rendah {
    background: #fff0f0;
    color: #dc2626;
}

.nilai-kosong {
    background: #f1f2f4;
    color: #9ca3af;
}

.manual-box {
    background: #f2edff;
    color: #7c3aed;
}

.total-box {
    display: inline-flex;
    min-width: 65px;
    height: 34px;
    align-items: center;
    justify-content: center;
    padding: 0 10px;
    background: var(--rei-maroon);
    color: var(--rei-gold-light);
    border-radius: 9px;
    font-size: .8rem;
    font-weight: 900;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 10px;
    border-radius: 30px;
    font-size: .69rem;
    font-weight: 900;
}

.status-lulus {
    background: #eaf8ef;
    color: #15803d;
}

.status-gagal {
    background: #fff0f0;
    color: #dc2626;
}

.btn-action {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e3e4ea;
    border-radius: 9px;
    background: #fff;
    color: var(--rei-maroon);
    transition: .2s;
}

.btn-action:hover {
    background: var(--rei-maroon);
    color: var(--rei-gold-light);
    border-color: var(--rei-maroon);
}

.pagination-wrapper {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding-top: 18px;
}

.pagination-info {
    color: var(--text-muted);
    font-size: .78rem;
}

.pagination {
    margin: 0;
}

.page-link {
    margin: 0 2px;
    min-width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--border);
    border-radius: 8px !important;
    color: var(--rei-maroon);
    font-size: .78rem;
    font-weight: 700;
}

.page-link:hover {
    background: #faf6e7;
    color: var(--rei-maroon);
    border-color: var(--rei-gold);
}

.page-item.active .page-link {
    background: var(--rei-maroon);
    border-color: var(--rei-maroon);
    color: var(--rei-gold-light);
}

.ranking-card {
    height: 100%;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}

.ranking-header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 17px 20px;
    border-bottom: 1px solid var(--border);
    color: var(--rei-maroon);
    font-weight: 800;
}

.ranking-header i {
    font-size: 1.1rem;
}

.ranking-body {
    padding: 8px 20px 15px;
}

.ranking-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px dashed #ececf2;
}

.ranking-row:last-child {
    border-bottom: none;
}

.ranking-left {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.ranking-number {
    width: 27px;
    height: 27px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #f4f4f7;
    border-radius: 8px;
    color: #777b87;
    font-size: .7rem;
    font-weight: 900;
}

.ranking-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #464a55;
    font-size: .8rem;
    font-weight: 700;
}

.ranking-score {
    font-size: .85rem;
    font-weight: 900;
}

.empty-data {
    padding: 50px 20px;
    text-align: center;
    color: #9ca3af;
}

.empty-data i {
    margin-bottom: 12px;
    font-size: 2.5rem;
    color: #d5d7de;
}

.table-responsive::-webkit-scrollbar,
.sidebar::-webkit-scrollbar {
    width: 7px;
    height: 7px;
}

.table-responsive::-webkit-scrollbar-track,
.sidebar::-webkit-scrollbar-track {
    background: transparent;
}

.table-responsive::-webkit-scrollbar-thumb,
.sidebar::-webkit-scrollbar-thumb {
    background: #d4d5dc;
    border-radius: 10px;
}



/* =========================================================
   EDIT NILAI
========================================================= */

.nilai-input {
    display: none;
    width: 80px;
    height: 32px;
    padding: 3px 5px;
    margin: auto;
    text-align: center;
    border: 1px solid #dcdde3;
    border-radius: 8px;
    background: #ffffff;
    color: #230b20;
    font-size: .78rem;
    font-weight: 800;
    transition: .2s;
}

.nilai-input:hover {
    border-color: #d4af37;
}

.nilai-input:focus {
    outline: none;
    border-color: #d4af37;
    box-shadow:
        0 0 0 3px rgba(212,175,55,.15) !important;
}

.nilai-row.editing .nilai-view {
    display: none;
}

.nilai-row.editing .nilai-input {
    display: block;
}

.nilai-row.editing {
    background: #fffdf0 !important;
}

.nilai-row.editing .btn-edit-nilai {
    display: none;
}

.nilai-row:not(.editing) .btn-save-nilai,
.nilai-row:not(.editing) .btn-cancel-nilai {
    display: none !important;
}

.nilai-row.editing .btn-save-nilai,
.nilai-row.editing .btn-cancel-nilai {
    display: inline-flex !important;
}

.btn-save-nilai {
    color: #198754;
    border-color: #198754;
}

.btn-save-nilai:hover {
    background: #198754;
    color: #fff;
}

.btn-cancel-nilai {
    color: #dc3545;
    border-color: #dc3545;
}

.btn-cancel-nilai:hover {
    background: #dc3545;
    color: #fff;
}


/* =========================================================
   T5 DAY 5
========================================================= */

.t5-day5 {
    background: #f2edff;
    color: #7c3aed;
    font-weight: 900;
}

.aadl-clickable {
    cursor: pointer;
    transition: .15s;
}

.aadl-clickable:hover {
    background: #e4d9ff;
    transform: scale(1.05);
}

/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1200px) {

    .content {
        padding: 22px;
    }

    .stat-value {
        font-size: 1.6rem;
    }

    .stat-icon {
        width: 45px;
        height: 45px;
    }

}

@media (max-width: 768px) {

    .content {
        padding: 15px;
    }

    .page-header {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
    }

    .page-title {
        font-size: 1.3rem;
    }

    .card-body-custom {
        padding: 15px;
    }

    .card-header-custom {
        padding: 16px;
    }

    .pagination-wrapper {
        align-items: flex-start;
        flex-direction: column;
    }

}

</style>

</head>


<body>


<?php include 'navbar.php'; ?>


<div class="wrapper">


<?php include 'sidebar.php'; ?>


<?php
/* =========================================================
   DATA TIDAK LULUS
   KKM mengikuti variabel $kkm dari halaman utama.
   Jika $tidak_lulus_data sudah disiapkan oleh backend,
   data tersebut langsung digunakan.
========================================================= */

$kkm_tidak_lulus = isset($kkm) ? (float)$kkm : 750;

/*
 * SELALU AMBIL ULANG DATA TIDAK LULUS DARI DATABASE.
 *
 * Jangan menggunakan data lama yang mungkin masih tersimpan
 * dari proses sebelumnya, karena nilai pada tabel rekap dapat
 * diedit dan disimpan melalui update_nilai_rekap.php.
 */
$tidak_lulus_data = [];

$batch_sql = '';

    if (isset($batch_filter) && $batch_filter !== '') {

        $batch_safe_view = $conn->real_escape_string($batch_filter);

        $batch_sql = "
            AND p.batch = '$batch_safe_view'
        ";

    }

    $query_tidak_lulus_view = "

        SELECT
            p.id,
            p.nama_peserta,
            p.nip,
            p.jabatan,
            p.penempatan,
            p.batch,

            COALESCE(t14.tes1, 0) AS tes1,
            COALESCE(t14.tes2, 0) AS tes2,
            COALESCE(t14.tes3, 0) AS tes3,
            COALESCE(t14.tes4, 0) AS tes4,
            COALESCE(pm.nilai_akhir, 0) AS tes5,
            COALESCE(pd6.nilai_akhir, 0) AS tes6,
            COALESCE(pmanual.total_manual, 0) AS nilai_aadl,

            (
                COALESCE(t14.tes1, 0) +
                COALESCE(t14.tes2, 0) +
                COALESCE(t14.tes3, 0) +
                COALESCE(t14.tes4, 0) +
                COALESCE(pm.nilai_akhir, 0) +
                COALESCE(pd6.nilai_akhir, 0) +
                COALESCE(pmanual.total_manual, 0)
            ) AS total_nilai

        FROM peserta p

        LEFT JOIN (

            SELECT
                j.id_peserta,

                SUM(
                    CASE
                        WHEN TRIM(UPPER(s.day))
                            REGEXP '^DAY[[:space:]]*1$'
                        THEN COALESCE(j.nilai, 0)
                        ELSE 0
                    END
                ) AS tes1,

                SUM(
                    CASE
                        WHEN TRIM(UPPER(s.day))
                            REGEXP '^DAY[[:space:]]*2$'
                        THEN COALESCE(j.nilai, 0)
                        ELSE 0
                    END
                ) AS tes2,

                SUM(
                    CASE
                        WHEN TRIM(UPPER(s.day))
                            REGEXP '^DAY[[:space:]]*3$'
                        THEN COALESCE(j.nilai, 0)
                        ELSE 0
                    END
                ) AS tes3,

                SUM(
                    CASE
                        WHEN TRIM(UPPER(s.day))
                            REGEXP '^DAY[[:space:]]*4$'
                        THEN COALESCE(j.nilai, 0)
                        ELSE 0
                    END
                ) AS tes4

            FROM jawaban_peserta j

            LEFT JOIN soal s
                ON j.id_soal = s.id

            GROUP BY j.id_peserta

        ) t14
            ON p.id = t14.id_peserta

        LEFT JOIN (

            SELECT
                id_peserta,
                MAX(nilai_akhir) AS nilai_akhir

            FROM penilaian_day5

            GROUP BY id_peserta

        ) pm
            ON p.id = pm.id_peserta

        LEFT JOIN (

            SELECT
                id_peserta,
                MAX(nilai_akhir) AS nilai_akhir

            FROM penilaian_day6

            GROUP BY id_peserta

        ) pd6
            ON p.id = pd6.id_peserta

        LEFT JOIN (

            SELECT
                id_peserta,
                MAX(total_manual) AS total_manual

            FROM penilaian_manual

            GROUP BY id_peserta

        ) pmanual
            ON p.id = pmanual.id_peserta

        WHERE 1=1

        $batch_sql

        HAVING total_nilai < $kkm_tidak_lulus

        ORDER BY
            total_nilai ASC,
            p.nama_peserta ASC
    ";

    $result_tidak_lulus_view =
        $conn->query($query_tidak_lulus_view);

if ($result_tidak_lulus_view) {

    while ($row_tidak_lulus =
        $result_tidak_lulus_view->fetch_assoc()
    ) {

        $tidak_lulus_data[] =
            $row_tidak_lulus;

    }

}


/* Jumlah tidak lulus berdasarkan daftar aktual */
$tidak_lulus_batch =
    count($tidak_lulus_data);


/* Untuk tampilan */
$label_batch_tidak_lulus =
    isset($batch_filter) && $batch_filter !== ''
        ? $batch_filter
        : 'Semua Batch';
?>


<main class="content">


<!-- =====================================================
     PAGE HEADER
===================================================== -->

<div class="page-header">

    <div>

        <h1 class="page-title">

            <i class="fa-solid fa-chart-column me-2"></i>

            Rekapitulasi Nilai

        </h1>

        <p class="page-subtitle">

            Monitoring dan rekap hasil ujian peserta CBT REI

        </p>

    </div>


    <div class="page-badge">

        <i class="fa-solid fa-layer-group"></i>

        Batch:

        <?= htmlspecialchars(
            $batch_filter ?: 'Semua'
        ) ?>

    </div>

</div>


<?php if ($error_message): ?>

<div class="alert alert-danger">

    <?= htmlspecialchars(
        $error_message
    ) ?>

</div>

<?php endif; ?>


<?php if ($saved): ?>

<div class="alert alert-success alert-dismissible fade show">

    Nilai berhasil disimpan.

    <button
        type="button"
        class="btn-close"
        data-bs-dismiss="alert">
    </button>

</div>

<?php endif; ?>


<!-- =====================================================
     STATISTIK
===================================================== -->

<div class="row g-3 stats-row">


<!-- TOTAL PESERTA -->

<div class="col-xl col-lg-4 col-md-6">

    <div class="card-stat">

        <div class="stat-inner">

            <div>

                <div class="stat-title">
                    Total Peserta
                </div>

                <div class="stat-value">

                    <?= number_format(
                        $total_all
                    ) ?>

                </div>

                <div class="stat-description">
                    Semua peserta
                </div>

            </div>

            <div class="stat-icon">

                <i class="fa-solid fa-users"></i>

            </div>

        </div>

    </div>

</div>


<!-- TOTAL BATCH -->

<div class="col-xl col-lg-4 col-md-6">

    <div class="card-stat card-stat-blue">

        <div class="stat-inner">

            <div>

                <div class="stat-title">
                    Total Batch
                </div>

                <div class="stat-value">

                    <?= number_format(
                        $total_batch
                    ) ?>

                </div>

                <div class="stat-description">
                    Batch tersedia
                </div>

            </div>

            <div class="stat-icon icon-blue">

                <i class="fa-solid fa-layer-group"></i>

            </div>

        </div>

    </div>

</div>


<!-- PESERTA BATCH -->

<div class="col-xl col-lg-4 col-md-6">

    <div class="card-stat card-stat-purple">

        <div class="stat-inner">

            <div>

                <div class="stat-title">
                    Peserta Batch
                </div>

                <div class="stat-value">

                    <?= number_format(
                        $peserta_batch_ini
                    ) ?>

                </div>

                <div class="stat-description">

                    Batch

                    <?= htmlspecialchars(
                        $batch_filter ?: '-'
                    ) ?>

                </div>

            </div>

            <div class="stat-icon icon-purple">

                <i class="fa-solid fa-user-group"></i>

            </div>

        </div>

    </div>

</div>


<!-- LULUS ALL -->

<div class="col-xl col-lg-4 col-md-6">

    <div class="card-stat card-stat-green">

        <div class="stat-inner">

            <div>

                <div class="stat-title">
                    Lulus All
                </div>

                <div class="stat-value text-success">

                    <?= number_format(
                        $lulus_all
                    ) ?>

                </div>

                <div class="stat-description">

                    Total peserta lulus
                    (KKM <?= $kkm ?>)

                </div>

            </div>

            <div class="stat-icon icon-green">

                <i class="fa-solid fa-circle-check"></i>

            </div>

        </div>

    </div>

</div>


<!-- LULUS BATCH -->

<div class="col-xl col-lg-4 col-md-6">

    <div class="card-stat card-stat-green">

        <div class="stat-inner">

            <div>

                <div class="stat-title">
                    Lulus Batch
                </div>

                <div class="stat-value text-success">

                    <?= number_format(
                        $lulus_batch
                    ) ?>

                </div>

                <div class="stat-description">

                    Batch

                    <?= htmlspecialchars(
                        $batch_filter ?: '-'
                    ) ?>

                </div>

            </div>

            <div class="stat-icon icon-green">

                <i class="fa-solid fa-award"></i>

            </div>

        </div>

    </div>

</div>


</div>



<!-- =====================================================
     TIDAK LULUS
===================================================== -->

<div class="col-xl col-lg-4 col-md-6">

    <div
        class="card-stat card-stat-danger tidak-lulus-card"
        onclick="openTidakLulusModal()"
        role="button"
        tabindex="0"
        title="Klik untuk melihat peserta yang tidak lulus"
    >

        <div class="stat-inner">

            <div>

                <div class="stat-title">
                    Tidak Lulus
                </div>

                <div class="stat-value text-danger">

                    <?= number_format(
                        $tidak_lulus_batch
                    ) ?>

                </div>

                <div class="stat-description">

                    Klik untuk melihat nama peserta

                </div>

            </div>

            <div class="stat-icon icon-danger">

                <i class="fa-solid fa-user-xmark"></i>

            </div>

        </div>

    </div>

</div>

<!-- =====================================================
     REKAP TABLE
===================================================== -->

<div class="content-card">


<div class="card-header-custom">

    <h2 class="card-title">

        <i class="fa-solid fa-table-list"></i>

        Rekapitulasi Nilai Peserta

    </h2>


    <span class="text-muted small">

        <?= number_format(
            $total_records
        ) ?>

        data

    </span>

</div>


<div class="card-body-custom">


<!-- =====================================================
     FILTER
===================================================== -->

<div class="filter-box">

<form
    method="GET"
    class="row g-3 align-items-end"
>


<div class="col-lg-3 col-md-6">

<label class="form-label-custom">

    <i class="fa-solid fa-layer-group me-1"></i>

    Filter Batch

</label>


<select
    name="batch"
    class="form-select"
>

<option value="">
    Semua Batch
</option>


<?php

$b_query =
    $conn->query("

        SELECT DISTINCT batch

        FROM peserta

        WHERE batch IS NOT NULL

        AND batch <> ''

        ORDER BY batch DESC

    ");

if ($b_query):

while (
    $b = $b_query->fetch_assoc()
):

?>

<option
    value="<?= htmlspecialchars(
        $b['batch']
    ) ?>"

    <?= $batch_filter ==
        $b['batch']
            ? 'selected'
            : '' ?>
>

    <?= htmlspecialchars(
        $b['batch']
    ) ?>

</option>

<?php

endwhile;

endif;

?>

</select>

</div>


<div class="col-lg-5 col-md-6">

<label class="form-label-custom">

    <i class="fa-solid fa-magnifying-glass me-1"></i>

    Cari Peserta

</label>


<div class="search-input">

<i class="fa-solid fa-search"></i>

<input
    type="text"
    name="q"
    class="form-control"
    value="<?= htmlspecialchars(
        $q_filter
    ) ?>"
    placeholder="Cari berdasarkan nama atau NIP..."
>

</div>

</div>


<div class="col-lg-2 col-md-6">
<div class="d-flex gap-2">

    <button
        type="submit"
        class="btn btn-filter"
        style="white-space: nowrap;"
    >
        <i class="fa-solid fa-filter me-1"></i>
        Filter
    </button>

    <a
        href="export_rekap_excel.php?batch=<?= urlencode($batch_filter ?? '') ?>&q=<?= urlencode($q_filter ?? '') ?>"
        class="btn btn-success"
        style="white-space: nowrap;"
    >
        <i class="fa-solid fa-file-excel me-1"></i>
        Export Excel
    </a>

    <a
        href="?page=1"
        class="btn btn-outline-secondary btn-reset"
        style="white-space: nowrap;"
    >
        <i class="fa-solid fa-rotate-left me-1"></i>
        Reset
    </a>

</div>

</div>


</form>

</div>


<!-- =====================================================
     TABLE
===================================================== -->

<div class="table-container">

<div class="table-responsive">

<table class="table table-custom">

<div
    class="filter-box"
    style="margin-bottom:16px; background:#fffdf5; border-color:#f3e6b8;"
>

<small class="text-muted d-block mb-2 fw-bold text-uppercase" style="font-size:.7rem;">

<i class="fa-solid fa-circle-info me-1"></i>
Keterangan Singkatan

</small>

<div class="d-flex flex-wrap gap-3">

<span class="small"><strong>T1</strong> = Tes Tulis Company &amp; Gold</span>
<span class="small"><strong>T2</strong> = Tes Tulis Perhitungan dan Alat</span>
<span class="small"><strong>T3</strong> = Tes Tulis SOP dan Accurate</span>
<span class="small"><strong>T4</strong> = Tes Tulis Pembukuan</span>
<span class="small"><strong>T5</strong> = Tes Praktek Service Excellent &amp; Alur Transaksi</span>
<span class="small"><strong>T6</strong> = Final Test</span>
<span class="small"><strong>AADL</strong> = Attitude, Antusiasme, Disiplin, Loyalitas (Penilaian Manual)</span>

</div>

</div>
<thead>
<tr>

    <th>No</th>
    <th>Nama Staff</th>
    <th>Penempatan</th>

    <th>T1</th>
    <th>T2</th>
    <th>T3</th>
    <th>T4</th>
    <th>T5</th>
    <th>T6</th>

    <th>Nilai AADL</th>
    <th>Total</th>
    <th>Status</th>

    <th>Catatan</th>
    <th>Action</th>

</tr>
</thead>

<tbody>


<?php

$no = $offset + 1;


if (
    $result &&
    $result->num_rows > 0
):


while (
    $r = $result->fetch_assoc()
):


/* =====================================================
   NILAI T1
===================================================== */

$tes1 = (float)(
    $r['tes1'] ?? 0
);


/* =====================================================
   NILAI T2
===================================================== */

$tes2 = (float)(
    $r['tes2'] ?? 0
);


/* =====================================================
   NILAI T3
===================================================== */

$tes3 = (float)(
    $r['tes3'] ?? 0
);


/* =====================================================
   NILAI T4
===================================================== */

$tes4 = (float)(
    $r['tes4'] ?? 0
);


/* =====================================================
   NILAI T5
=====================================================

   SUMBER:

   penilaian_day5.nilai_akhir

   BUKAN:

   total_nilai

   BUKAN:

   penilaian_manual

===================================================== */

$tes5 = (float)(
    $r['tes5'] ?? 0
);


/* =====================================================
   NILAI T6
===================================================== */

$tes6 = (float)(
    $r['tes6'] ?? 0
);


/* =====================================================
   AADL

   SUMBER:
   penilaian_manual.total_manual
===================================================== */

$nilai_aadl = (float)(
    $r['nilai_aadl'] ?? 0
);


/* =====================================================
   TOTAL

   T1 + T2 + T3 + T4 + T5 + T6 + AADL
===================================================== */

$total =
    $tes1 +
    $tes2 +
    $tes3 +
    $tes4 +
    $tes5 +
    $tes6 +
    $nilai_aadl;


/* =====================================================
   STATUS
===================================================== */

$status =
    $total >= $kkm
        ? 'LULUS'
        : 'GAGAL';


$id_peserta =
    (int)$r['id'];

?>


<tr
    class="nilai-row"

    data-id="<?= $id_peserta ?>"

    data-nama="<?= htmlspecialchars(
        $r['nama_peserta'] ?? '-',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>


<td>

<span class="text-muted fw-bold">

<?= $no++ ?>

</span>

</td>


<td class="nama-peserta">

<?= htmlspecialchars(
    $r['nama_peserta'] ?? '-',
    ENT_QUOTES,
    'UTF-8'
) ?>

</td>


<td class="penempatan">

<?= htmlspecialchars(
    $r['penempatan'] ?? '-',
    ENT_QUOTES,
    'UTF-8'
) ?>

</td>


<!-- =====================================================
     T1
===================================================== -->

<td>

<span
    class="nilai-view nilai-box
    <?= nilaiClass($tes1) ?>"
>

<?= nilaiFormat($tes1) ?>

</span>


<input
    type="number"
    class="nilai-input"
    data-field="tes1"
    value="<?= $tes1 ?>"
    min="0"
    step="0.01"
>

</td>


<!-- =====================================================
     T2
===================================================== -->

<td>

<span
    class="nilai-view nilai-box
    <?= nilaiClass($tes2) ?>"
>

<?= nilaiFormat($tes2) ?>

</span>


<input
    type="number"
    class="nilai-input"
    data-field="tes2"
    value="<?= $tes2 ?>"
    min="0"
    step="0.01"
>

</td>


<!-- =====================================================
     T3
===================================================== -->

<td>

<span
    class="nilai-view nilai-box
    <?= nilaiClass($tes3) ?>"
>

<?= nilaiFormat($tes3) ?>

</span>


<input
    type="number"
    class="nilai-input"
    data-field="tes3"
    value="<?= $tes3 ?>"
    min="0"
    step="0.01"
>

</td>


<!-- =====================================================
     T4
===================================================== -->

<td>

<span
    class="nilai-view nilai-box
    <?= nilaiClass($tes4) ?>"
>

<?= nilaiFormat($tes4) ?>

</span>


<input
    type="number"
    class="nilai-input"
    data-field="tes4"
    value="<?= $tes4 ?>"
    min="0"
    step="0.01"
>

</td>


<!-- =====================================================
     T5 - DAY 5 TRAINER

     Sekarang bisa diedit langsung dari tabel.
     Saat disimpan, nilai ini akan dikirim sebagai
     field "tes5" ke update_nilai_rekap.php
===================================================== -->

<td>

<span
    class="nilai-view nilai-box t5-day5
    <?= nilaiClass($tes5) ?>"
>

<?= nilaiFormat($tes5) ?>

</span>


<input
    type="number"
    class="nilai-input"
    data-field="tes5"
    value="<?= $tes5 ?>"
    min="0"
    step="0.01"
>

</td>


<!-- =====================================================
     T6
===================================================== -->

<td>

<span
    class="nilai-view nilai-box
    <?= nilaiClass($tes6) ?>"
>

<?= nilaiFormat($tes6) ?>

</span>


<input
    type="number"
    class="nilai-input"
    data-field="tes6"
    value="<?= $tes6 ?>"
    min="0"
    step="0.01"
>

</td>


<!-- =====================================================
     AADL

     SUMBER:
     penilaian_manual.total_manual

     Sekarang bisa diedit langsung dari tabel (menimpa
     total_manual). Klik pada angka (di luar mode edit)
     tetap membuka modal rincian Attitude/Antusiasme/
     Disiplin/Loyalitas.
===================================================== -->

<td>

<span
    class="nilai-view nilai-box manual-box aadl-clickable"
    title="Klik untuk lihat detail"
    onclick="showAadlDetail(
        <?= $id_peserta ?>,
        <?= htmlspecialchars(
            json_encode(
                $r['nama_peserta'] ?? '-'
            ),
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    )"
>

<?= nilaiFormat(
    $nilai_aadl
) ?>

</span>


<input
    type="number"
    class="nilai-input"
    data-field="nilai_aadl"
    value="<?= $nilai_aadl ?>"
    min="0"
    step="0.01"
>

</td>


<!-- =====================================================
     TOTAL
===================================================== -->

<td>

<span class="total-box total-nilai">

<?= nilaiFormat(
    $total
) ?>

</span>

</td>


<!-- =====================================================
     STATUS
===================================================== -->

<td>

<span
    class="status-badge status-nilai
    <?= $status === 'LULUS'
        ? 'status-lulus'
        : 'status-gagal' ?>"
>

<i class="fa-solid
    <?= $status === 'LULUS'
        ? 'fa-check'
        : 'fa-xmark' ?>"
></i>


<span class="status-text">

<?= $status ?>

</span>

</span>

</td>
<!-- =====================================================
     CATATAN
===================================================== -->

<td class="catatan-cell">

    <?php if (!empty($r['catatan'])): ?>

        <div
            class="catatan-text"
            title="<?= htmlspecialchars(
                $r['catatan'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

            <?= htmlspecialchars(
                $r['catatan'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php else: ?>

        <span class="text-muted small">
            -
        </span>

    <?php endif; ?>

</td>

<!-- =====================================================
     ACTION
===================================================== -->

<td>

<div class="d-flex justify-content-center gap-1">


<!-- EDIT -->
<!-- 
<button
    type="button"
    class="btn-action btn-edit-nilai"
    title="Edit Nilai"
>

<i class="fa-solid fa-pen-to-square"></i>

</button> -->


<!-- SAVE -->

<button
    type="button"
    class="btn-action btn-save-nilai"
    title="Simpan"
    style="display:none;"
>

<i class="fa-solid fa-floppy-disk"></i>

</button>


<!-- CANCEL -->

<button
    type="button"
    class="btn-action btn-cancel-nilai"
    title="Batal"
    style="display:none;"
>

<i class="fa-solid fa-xmark"></i>

</button>

<!-- =====================================================
     CATATAN
===================================================== -->

<button
    type="button"
    class="btn-action btn-catatan-peserta"
    title="Catatan Peserta"

    onclick="showCatatan(
        <?= $id_peserta ?>,
        <?= htmlspecialchars(
            json_encode(
                $r['nama_peserta'] ?? '-'
            ),
            ENT_QUOTES,
            'UTF-8'
        ) ?>,
        <?= htmlspecialchars(
            json_encode(
                $r['catatan'] ?? ''
            ),
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    )"
>

    <i class="fa-solid fa-note-sticky"></i>

</button>
<!-- INFO -->

<button
    type="button"
    class="btn-action"
    title="Informasi peserta"

    onclick="showPeserta(

        <?= htmlspecialchars(
            json_encode(
                $r['nama_peserta'] ?? '-'
            ),
            ENT_QUOTES,
            'UTF-8'
        ) ?>,

        <?= htmlspecialchars(
            json_encode(
                $r['nip'] ?? '-'
            ),
            ENT_QUOTES,
            'UTF-8'
        ) ?>,

        <?= htmlspecialchars(
            json_encode(
                $total
            ),
            ENT_QUOTES,
            'UTF-8'
        ) ?>,

        <?= htmlspecialchars(
            json_encode(
                $status
            ),
            ENT_QUOTES,
            'UTF-8'
        ) ?>

    )"
>

<i class="fa-solid fa-eye"></i>

</button>


</div>

</td>


</tr>


<?php

endwhile;


else:

?>


<tr>

<td
    colspan="13"
    class="empty-data"
>

<i class="fa-solid fa-folder-open d-block"></i>


<strong>
    Data peserta tidak ditemukan
</strong>


<div class="small mt-1">

    Silakan ubah filter atau kata pencarian.

</div>


</td>

</tr>


<?php

endif;

?>


</tbody>

</table>

</div>

</div>


<!-- =====================================================
     PAGINATION
===================================================== -->

<?php if ($total_pages > 1): ?>


<div class="pagination-wrapper">


<div class="pagination-info">

Menampilkan

<strong>

<?= $total_records > 0
    ? $offset + 1
    : 0 ?>

</strong>


sampai


<strong>

<?= min(
    $offset + $limit,
    $total_records
) ?>

</strong>


dari


<strong>

<?= number_format(
    $total_records
) ?>

</strong>

peserta

</div>


<nav>

<ul class="pagination">


<?php if ($page > 1): ?>

<li class="page-item">

<a
    class="page-link"

    href="?page=<?= $page - 1 ?>&batch=<?= urlencode($batch_filter) ?>&q=<?= urlencode($q_filter) ?>"
>

<i class="fa-solid fa-chevron-left"></i>

</a>

</li>

<?php endif; ?>


<?php

$start_page =
    max(
        1,
        $page - 2
    );

$end_page =
    min(
        $total_pages,
        $page + 2
    );


for (
    $i = $start_page;
    $i <= $end_page;
    $i++
):

?>

<li
    class="page-item
    <?= $i == $page
        ? 'active'
        : '' ?>"
>

<a
    class="page-link"

    href="?page=<?= $i ?>&batch=<?= urlencode($batch_filter) ?>&q=<?= urlencode($q_filter) ?>"
>

<?= $i ?>

</a>

</li>

<?php endfor; ?>


<?php if ($page < $total_pages): ?>

<li class="page-item">

<a
    class="page-link"

    href="?page=<?= $page + 1 ?>&batch=<?= urlencode($batch_filter) ?>&q=<?= urlencode($q_filter) ?>"
>

<i class="fa-solid fa-chevron-right"></i>

</a>

</li>

<?php endif; ?>


</ul>

</nav>

</div>


<?php endif; ?>


</div>

</div>


<!-- =====================================================
     TOP 5 / BOTTOM 5
===================================================== -->

<div class="row g-3">


<!-- =====================================================
     TOP 5
===================================================== -->

<div class="col-lg-6">

<div class="ranking-card">


<div class="ranking-header">

<i class="fa-solid fa-trophy text-warning"></i>

Top 5 Nilai Tertinggi
<?php if ($batch_filter !== ''): ?>
    <small class="ms-2 text-muted" style="font-size:.72rem;">
        Batch <?= htmlspecialchars($batch_filter) ?>
    </small>
<?php else: ?>
    <small class="ms-2 text-muted" style="font-size:.72rem;">
        Semua Batch
    </small>
<?php endif; ?>

</div>


<div class="ranking-body">


<?php

/* =========================================================
   TOP 5
========================================================= */

$top5_sql = "

    SELECT

        p.nama_peserta,

        (
            COALESCE(t14.tes1, 0) +
            COALESCE(t14.tes2, 0) +
            COALESCE(t14.tes3, 0) +
            COALESCE(t14.tes4, 0) +
            COALESCE(pm.nilai_akhir, 0) +
            COALESCE(pd6.nilai_akhir, 0) +
            COALESCE(pmanual.total_manual, 0)
        ) AS total


    FROM peserta p


    LEFT JOIN (

        SELECT

            j.id_peserta,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*1$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes1,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*2$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes2,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*3$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes3,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*4$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes4

        FROM jawaban_peserta j

        LEFT JOIN soal s
            ON j.id_soal = s.id

        GROUP BY j.id_peserta

    ) t14

        ON p.id = t14.id_peserta


    LEFT JOIN (

        SELECT d5.id_peserta, d5.nilai_akhir
        FROM penilaian_day5 d5
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_day5
            GROUP BY id_peserta
        ) latest_d5
            ON latest_d5.id_peserta = d5.id_peserta
           AND latest_d5.max_id = d5.id

    ) pm

        ON p.id = pm.id_peserta


    LEFT JOIN (

        SELECT d6.id_peserta, d6.nilai_akhir
        FROM penilaian_day6 d6
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_day6
            GROUP BY id_peserta
        ) latest_d6
            ON latest_d6.id_peserta = d6.id_peserta
           AND latest_d6.max_id = d6.id

    ) pd6

        ON p.id = pd6.id_peserta


    LEFT JOIN (

        SELECT pmn.id_peserta, pmn.total_manual
        FROM penilaian_manual pmn
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_manual
            GROUP BY id_peserta
        ) latest_manual
            ON latest_manual.id_peserta = pmn.id_peserta
           AND latest_manual.max_id = pmn.id

    ) pmanual

        ON p.id = pmanual.id_peserta

";

    /* =========================================================
       FILTER BATCH TOP 5
       Mengikuti filter batch yang sedang dipilih di halaman.
       Jika Semua Batch, tidak ada pembatas batch.
    ========================================================= */

    if ($batch_filter !== '') {
        $top5_sql .= "
            WHERE p.batch = '$batch_safe'
        ";
    }

    $top5_sql .= "
        ORDER BY total DESC
        LIMIT 5
    ";



$top5 =
    $conn->query(
        $top5_sql
    );


$rank = 1;


if (
    $top5 &&
    $top5->num_rows > 0
):


while (
    $t = $top5->fetch_assoc()
):

?>


<div class="ranking-row">


<div class="ranking-left">


<div class="ranking-number">

<?= $rank++ ?>

</div>


<div class="ranking-name">

<?= htmlspecialchars(
    $t['nama_peserta']
) ?>

</div>


</div>


<div class="ranking-score text-success">

<?= nilaiFormat(
    $t['total']
) ?>

</div>


</div>


<?php

endwhile;


else:

?>


<div class="empty-data py-4">

Belum ada data.

</div>


<?php endif; ?>


</div>

</div>

</div>


<!-- =====================================================
     BOTTOM 5
===================================================== -->

<div class="col-lg-6">

<div class="ranking-card">


<div class="ranking-header">

<i class="fa-solid fa-triangle-exclamation text-danger"></i>

Bottom 5 Nilai Terendah

</div>


<div class="ranking-body">


<?php

/* =========================================================
   BOTTOM 5
========================================================= */

$bot5_sql = "

    SELECT

        p.nama_peserta,

        (
            COALESCE(t14.tes1, 0) +
            COALESCE(t14.tes2, 0) +
            COALESCE(t14.tes3, 0) +
            COALESCE(t14.tes4, 0) +
            COALESCE(pm.nilai_akhir, 0) +
            COALESCE(pd6.nilai_akhir, 0) +
            COALESCE(pmanual.total_manual, 0)
        ) AS total


    FROM peserta p


    LEFT JOIN (

        SELECT

            j.id_peserta,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*1$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes1,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*2$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes2,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*3$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes3,

            SUM(
                CASE
                    WHEN TRIM(UPPER(s.day)) REGEXP '^DAY[[:space:]]*4$'
                    THEN COALESCE(j.nilai, 0)
                    ELSE 0
                END
            ) AS tes4

        FROM jawaban_peserta j

        LEFT JOIN soal s
            ON j.id_soal = s.id

        GROUP BY j.id_peserta

    ) t14

        ON p.id = t14.id_peserta


    LEFT JOIN (

        SELECT d5.id_peserta, d5.nilai_akhir
        FROM penilaian_day5 d5
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_day5
            GROUP BY id_peserta
        ) latest_d5
            ON latest_d5.id_peserta = d5.id_peserta
           AND latest_d5.max_id = d5.id

    ) pm

        ON p.id = pm.id_peserta


    LEFT JOIN (

        SELECT d6.id_peserta, d6.nilai_akhir
        FROM penilaian_day6 d6
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_day6
            GROUP BY id_peserta
        ) latest_d6
            ON latest_d6.id_peserta = d6.id_peserta
           AND latest_d6.max_id = d6.id

    ) pd6

        ON p.id = pd6.id_peserta


    LEFT JOIN (

        SELECT pmn.id_peserta, pmn.total_manual
        FROM penilaian_manual pmn
        INNER JOIN (
            SELECT id_peserta, MAX(id) AS max_id
            FROM penilaian_manual
            GROUP BY id_peserta
        ) latest_manual
            ON latest_manual.id_peserta = pmn.id_peserta
           AND latest_manual.max_id = pmn.id

    ) pmanual

        ON p.id = pmanual.id_peserta


";

/* =========================================================
   FILTER BATCH BOTTOM 5
   Mengikuti filter batch yang sedang dipilih di halaman.
   Jika Semua Batch, tidak ada pembatas batch.
========================================================= */

if ($batch_filter !== '') {
    $bot5_sql .= "
        WHERE p.batch = '$batch_safe'
    ";
}

$bot5_sql .= "
    ORDER BY total ASC
    LIMIT 5
";



$bot5 =
    $conn->query(
        $bot5_sql
    );


$rank = 1;


if (
    $bot5 &&
    $bot5->num_rows > 0
):


while (
    $b = $bot5->fetch_assoc()
):

?>


<div class="ranking-row">


<div class="ranking-left">


<div class="ranking-number">

<?= $rank++ ?>

</div>


<div class="ranking-name">

<?= htmlspecialchars(
    $b['nama_peserta']
) ?>

</div>


</div>


<div class="ranking-score text-danger">

<?= nilaiFormat(
    $b['total']
) ?>

</div>


</div>


<?php

endwhile;


else:

?>


<div class="empty-data py-4">

Belum ada data.

</div>


<?php endif; ?>


</div>

</div>

</div>


</div>


</main>


<!-- =====================================================
     MODAL PESERTA TIDAK LULUS
===================================================== -->

<div
    class="modal fade"
    id="tidakLulusModal"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-xl modal-dialog-centered">

        <div class="modal-content border-0 shadow-lg">

            <div
                class="modal-header"
                style="
                    background:#230b20;
                    color:#fff;
                    border:none;
                "
            >

                <div>

                    <h5 class="modal-title mb-1">

                        <i
                            class="fa-solid fa-user-xmark me-2"
                            style="color:#ff6b6b;"
                        ></i>

                        Peserta Tidak Lulus

                    </h5>

                    <small style="opacity:.8;">

                        Batch:
                        <strong>
                            <?= htmlspecialchars(
                                $label_batch_tidak_lulus
                            ) ?>
                        </strong>

                        &nbsp; | &nbsp;

                        KKM:
                        <strong>
                            <?= nilaiFormat(
                                $kkm_tidak_lulus
                            ) ?>
                        </strong>

                    </small>

                </div>

                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal"
                ></button>

            </div>


            <div class="modal-body p-4">

                <div
                    class="d-flex justify-content-between
                           align-items-center mb-3
                           flex-wrap gap-2"
                >

                    <div>

                        <div class="fw-bold fs-5">

                            <?= number_format(
                                $tidak_lulus_batch
                            ) ?>

                            Peserta Tidak Lulus

                        </div>

                        <div class="text-muted small">

                            Nilai total di bawah KKM

                        </div>

                    </div>

                    <div>

                        <span class="badge bg-danger px-3 py-2">

                            KKM <?= nilaiFormat(
                                $kkm_tidak_lulus
                            ) ?>

                        </span>

                    </div>

                </div>


                <?php if (
                    empty($tidak_lulus_data)
                ): ?>

                    <div
                        class="text-center py-5"
                    >

                        <i
                            class="fa-solid fa-circle-check
                                   text-success"
                            style="font-size:50px;"
                        ></i>

                        <h5 class="mt-3">

                            Tidak ada peserta yang tidak lulus

                        </h5>

                        <p class="text-muted mb-0">

                            Semua peserta pada batch ini
                            memenuhi KKM.

                        </p>

                    </div>

                <?php else: ?>

                    <div
                        class="table-responsive
                               tidak-lulus-table-wrapper"
                    >

                        <table
                            class="table table-hover
                                   align-middle mb-0"
                        >

                            <thead>

                                <tr>

                                    <th
                                        style="width:55px;"
                                    >
                                        No
                                    </th>

                                    <th>
                                        Nama Peserta
                                    </th>

                                    <th>
                                        NIP
                                    </th>

                                    <th>
                                        Penempatan
                                    </th>

                                    <th
                                        class="text-center"
                                    >
                                        Total Nilai
                                    </th>

                                    <th
                                        class="text-center"
                                    >
                                        Selisih KKM
                                    </th>

                                    <th
                                        class="text-center"
                                    >
                                        Status
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php
                                $no_tidak_lulus = 1;
                                ?>

                                <?php foreach (
                                    $tidak_lulus_data
                                    as $tl
                                ): ?>

                                    <?php

                                    $tl_total =
                                        (float)(
                                            $tl['total_nilai']
                                            ?? 0
                                        );

                                    $selisih_kkm =
                                        $kkm_tidak_lulus
                                        - $tl_total;

                                    ?>

                                    <tr>

                                        <td>

                                            <span
                                                class="text-muted
                                                       fw-bold"
                                            >
                                                <?= $no_tidak_lulus++ ?>
                                            </span>

                                        </td>


                                        <td>

                                            <strong>

                                                <?= htmlspecialchars(
                                                    $tl['nama_peserta']
                                                    ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            </strong>

                                        </td>


                                        <td>

                                            <?= htmlspecialchars(
                                                $tl['nip']
                                                ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>


                                        <td>

                                            <?= htmlspecialchars(
                                                $tl['penempatan']
                                                ?? (
                                                    $tl['jabatan']
                                                    ?? '-'
                                                ),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>


                                        <td
                                            class="text-center"
                                        >

                                            <span
                                                class="badge
                                                       bg-danger
                                                       fs-6"
                                            >

                                                <?= nilaiFormat(
                                                    $tl_total
                                                ) ?>

                                            </span>

                                        </td>


                                        <td
                                            class="text-center
                                                   text-danger
                                                   fw-bold"
                                        >

                                            -
                                            <?= nilaiFormat(
                                                $selisih_kkm
                                            ) ?>

                                        </td>


                                        <td
                                            class="text-center"
                                        >

                                            <span
                                                class="badge
                                                       bg-danger"
                                            >

                                                <i
                                                    class="fa-solid
                                                           fa-xmark
                                                           me-1"
                                                ></i>

                                                TIDAK LULUS

                                            </span>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>


            <div class="modal-footer border-0">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >

                    Tutup

                </button>

            </div>

        </div>

    </div>

</div>


<style>

/* =========================================================
   CARD TIDAK LULUS
========================================================= */

.tidak-lulus-card {

    cursor: pointer;

    transition:
        transform .2s ease,
        box-shadow .2s ease;

}

.tidak-lulus-card:hover {

    transform: translateY(-3px);

    box-shadow:
        0 10px 25px rgba(220, 53, 69, .16);

}

.card-stat-danger {

    border-left:
        4px solid #dc3545;

}

.icon-danger {

    color: #dc3545 !important;

    background:
        rgba(220, 53, 69, .10) !important;

}


/* =========================================================
   TABLE MODAL
========================================================= */

.tidak-lulus-table-wrapper {

    max-height: 55vh;

    overflow-y: auto;

}

#tidakLulusModal
table thead th {

    position: sticky;

    top: 0;

    z-index: 2;

    background: #230b20;

    color: #fff;

    border-color: #230b20;

}

#tidakLulusModal
table tbody tr {

    transition:
        background .15s ease;

}

#tidakLulusModal
table tbody tr:hover {

    background:
        #fff8df;

}

</style>


<script>
  

/* =========================================================
   MODAL TIDAK LULUS
========================================================= */

function openTidakLulusModal() {

    const modalElement =
        document.getElementById(
            'tidakLulusModal'
        );

    if (!modalElement) {
        return;
    }

    if (
        typeof bootstrap !== 'undefined'
    ) {

        const modal =
            bootstrap.Modal.getOrCreateInstance(
                modalElement
            );

        modal.show();

    } else {

        console.error(
            'Bootstrap JS belum dimuat.'
        );

    }

}


/* =========================================================
   AKSESIBILITAS
   Enter / Space pada card
========================================================= */

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const card =
            document.querySelector(
                '.tidak-lulus-card'
            );

        if (!card) {
            return;
        }

        card.addEventListener(
            'keydown',
            function (event) {

                if (
                    event.key === 'Enter' ||
                    event.key === ' '
                ) {

                    event.preventDefault();

                    openTidakLulusModal();

                }

            }
        );

    }
);

</script>


</div>


<!-- =====================================================
     MODAL INFORMASI PESERTA
===================================================== -->
<!-- =====================================================
     MODAL INFORMASI PESERTA
===================================================== -->

<div
    class="modal fade"
    id="pesertaModal"
    tabindex="-1"
    aria-hidden="true"
>


<div class="modal-dialog modal-dialog-centered">


<div class="modal-content border-0 shadow-lg">


<div
    class="modal-header"

    style="
        background:#230b20;
        color:#fff;
        border:none;
    "
>


<h5 class="modal-title">


<i
    class="fa-solid fa-user-check me-2"
    style="color:#d4af37;"
></i>


Informasi Peserta


</h5>


<button
    type="button"
    class="btn-close btn-close-white"
    data-bs-dismiss="modal"
></button>


</div>


<div class="modal-body p-4">


<div class="mb-3">


<small class="text-muted">

    Nama Peserta

</small>


<div
    id="modalNama"
    class="fw-bold fs-5"
></div>


</div>


<div class="mb-3">


<small class="text-muted">

    NIP

</small>


<div
    id="modalNip"
    class="fw-semibold"
></div>


</div>


<div class="mb-3">


<small class="text-muted">

    Total Nilai

</small>


<div
    id="modalTotal"
    class="fw-bold fs-4"
    style="color:#230b20;"
></div>


</div>


<div>


<small class="text-muted">

    Status

</small>


<div id="modalStatus"></div>


</div>


</div>


<div class="modal-footer border-0">


<button
    type="button"
    class="btn btn-secondary"
    data-bs-dismiss="modal"
>

Tutup

</button>


</div>


</div>

</div>

</div>


<!-- =====================================================
     MODAL DETAIL AADL
===================================================== -->

<div
    class="modal fade"
    id="aadlModal"
    tabindex="-1"
    aria-hidden="true"
>


<div class="modal-dialog modal-dialog-centered">


<div class="modal-content border-0 shadow-lg">


<div
    class="modal-header"

    style="
        background:#230b20;
        color:#fff;
        border:none;
    "
>


<h5 class="modal-title">


<i
    class="fa-solid fa-clipboard-list me-2"
    style="color:#d4af37;"
></i>


Detail Nilai AADL


</h5>


<button
    type="button"
    class="btn-close btn-close-white"
    data-bs-dismiss="modal"
></button>


</div>


<div class="modal-body p-4">


<div class="mb-3">


<small class="text-muted">

    Nama Peserta

</small>


<div
    id="aadlModalNama"
    class="fw-bold fs-5"
></div>


</div>


<div id="aadlModalContent">


<div class="text-center text-muted py-3">

    Memuat data...

</div>


</div>


</div>


<div class="modal-footer border-0">


<button
    type="button"
    class="btn btn-secondary"
    data-bs-dismiss="modal"
>

Tutup

</button>


</div>


</div>

</div>

</div>

<!-- =====================================================
     MODAL CATATAN PESERTA
===================================================== -->

<div
    class="modal fade"
    id="catatanModal"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow-lg">

            <!-- HEADER -->

            <div
                class="modal-header"
                style="
                    background:#230b20;
                    color:#fff;
                    border:none;
                "
            >

                <h5 class="modal-title">

                    <i
                        class="fa-solid fa-note-sticky me-2"
                        style="color:#d4af37;"
                    ></i>

                    Catatan Peserta

                </h5>


                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal"
                ></button>

            </div>


            <!-- BODY -->

            <div class="modal-body p-4">

                <input
                    type="hidden"
                    id="catatanPesertaId"
                >


                <div class="mb-3">

                    <small class="text-muted d-block">
                        Nama Peserta
                    </small>

                    <div
                        id="catatanPesertaNama"
                        class="fw-bold fs-5"
                    >
                        -
                    </div>

                </div>


                <div class="mb-2">

                    <label
                        for="catatanPesertaText"
                        class="form-label fw-semibold"
                    >
                        Catatan
                    </label>

                    <textarea
                        id="catatanPesertaText"
                        class="form-control"
                        rows="6"
                        maxlength="5000"
                        placeholder="Tulis catatan peserta di sini..."
                    ></textarea>

                    <div class="text-muted small mt-1">

                        Catatan bersifat opsional.

                    </div>

                </div>


                <div
                    id="catatanSaveMessage"
                    class="mt-2"
                    style="display:none;"
                ></div>

            </div>


            <!-- FOOTER -->

            <div class="modal-footer border-0">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >

                    Batal

                </button>


                <button
                    type="button"
                    class="btn btn-primary"
                    id="btnSaveCatatan"
                    onclick="saveCatatan()"
                >

                    <i class="fa-solid fa-floppy-disk me-1"></i>

                    Simpan Catatan

                </button>

            </div>

        </div>

    </div>

</div>

<!-- =====================================================
     BOOTSTRAP
===================================================== -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js">
</script>


<script>

  /* =========================================================
   MODAL CATATAN PESERTA
========================================================= */

function showCatatan(
    idPeserta,
    namaPeserta,
    catatan
) {

    const idElement =
        document.getElementById(
            'catatanPesertaId'
        );

    const namaElement =
        document.getElementById(
            'catatanPesertaNama'
        );

    const textElement =
        document.getElementById(
            'catatanPesertaText'
        );

    const messageElement =
        document.getElementById(
            'catatanSaveMessage'
        );


    if (!idElement || !namaElement || !textElement) {

        console.error(
            'Element modal catatan tidak ditemukan.'
        );

        return;

    }


    idElement.value =
        idPeserta || '';


    namaElement.textContent =
        namaPeserta || '-';


    textElement.value =
        catatan || '';


    if (messageElement) {

        messageElement.style.display =
            'none';

        messageElement.innerHTML =
            '';

    }


    const saveButton =
        document.getElementById(
            'btnSaveCatatan'
        );


    if (saveButton) {

        saveButton.disabled =
            false;

        saveButton.innerHTML =
            '<i class="fa-solid fa-floppy-disk me-1"></i>' +
            ' Simpan Catatan';

    }


    const modalElement =
        document.getElementById(
            'catatanModal'
        );


    if (!modalElement) {

        console.error(
            'Modal catatan tidak ditemukan.'
        );

        return;

    }


    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );


    modal.show();


    setTimeout(
        function() {

            textElement.focus();

        },
        400
    );

}


/* =========================================================
   SAVE CATATAN
========================================================= */

function saveCatatan() {

    const idElement =
        document.getElementById(
            'catatanPesertaId'
        );


    const textElement =
        document.getElementById(
            'catatanPesertaText'
        );


    const saveButton =
        document.getElementById(
            'btnSaveCatatan'
        );


    const messageElement =
        document.getElementById(
            'catatanSaveMessage'
        );


    if (!idElement || !textElement) {

        alert(
            'Form catatan tidak ditemukan.'
        );

        return;

    }


    const idPeserta =
        idElement.value;


    const catatan =
        textElement.value.trim();


    if (!idPeserta) {

        alert(
            'ID peserta tidak ditemukan.'
        );

        return;

    }


    /*
     * Catatan BOLEH kosong.
     */


    const originalHTML =
        saveButton
            ? saveButton.innerHTML
            : '';


    if (saveButton) {

        saveButton.disabled =
            true;

        saveButton.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin me-1"></i>' +
            ' Menyimpan...';

    }


    if (messageElement) {

        messageElement.style.display =
            'none';

    }


    fetch(
        'save_catatan.php',
        {

            method:
                'POST',

            headers: {

                'Content-Type':
                    'application/x-www-form-urlencoded'

            },

            body:

                'id_peserta=' +
                encodeURIComponent(
                    idPeserta
                ) +

                '&catatan=' +
                encodeURIComponent(
                    catatan
                )

        }

    )


    .then(
        function(response) {

            return response
                .text()
                .then(
                    function(rawText) {

                        let data;


                        try {

                            data =
                                JSON.parse(
                                    rawText
                                );

                        } catch(error) {

                            console.error(
                                'Response server:',
                                rawText
                            );


                            throw new Error(
                                'Server tidak mengembalikan JSON.'
                            );

                        }


                        return data;

                    }
                );

        }
    )


    .then(
        function(data) {


            if (!data.success) {

                throw new Error(
                    data.message ||
                    'Gagal menyimpan catatan.'
                );

            }


            /*
             * Update catatan di baris tabel
             */

            const row =
                document.querySelector(
                    '.nilai-row[data-id="' +
                    CSS.escape(
                        String(idPeserta)
                    ) +
                    '"]'
                );


            if (row) {

                const cell =
                    row.querySelector(
                        '.catatan-cell'
                    );


                if (cell) {

                    if (catatan) {

                        cell.innerHTML =

                            '<div ' +
                                'class="catatan-text" ' +
                                'title="' +
                                    escapeHtml(
                                        catatan
                                    ) +
                                '"' +
                            '>' +

                                escapeHtml(
                                    catatan
                                ) +

                            '</div>';

                    } else {

                        cell.innerHTML =

                            '<span class="text-muted small">' +
                                '-' +
                            '</span>';

                    }

                }

            }


            if (saveButton) {

                saveButton.disabled =
                    false;

                saveButton.innerHTML =
                    originalHTML;

            }


            if (messageElement) {

                messageElement.style.display =
                    'block';

                messageElement.className =
                    'alert alert-success mt-2';

                messageElement.textContent =
                    data.message ||
                    'Catatan berhasil disimpan.';

            }


            /*
             * Tutup modal setelah berhasil
             */

            setTimeout(
                function() {

                    const modalElement =
                        document.getElementById(
                            'catatanModal'
                        );


                    if (modalElement) {

                        const modal =
                            bootstrap.Modal.getInstance(
                                modalElement
                            );


                        if (modal) {

                            modal.hide();

                        }

                    }

                },
                700
            );


        }
    )


    .catch(
        function(error) {


            console.error(
                'Save catatan error:',
                error
            );


            if (saveButton) {

                saveButton.disabled =
                    false;

                saveButton.innerHTML =
                    originalHTML;

            }


            if (messageElement) {

                messageElement.style.display =
                    'block';

                messageElement.className =
                    'alert alert-danger mt-2';

                messageElement.textContent =
                    error.message ||
                    'Gagal menyimpan catatan.';

            }

        }
    );

}

/* =========================================================
   MODAL DETAIL AADL
========================================================= */

function showAadlDetail(idPeserta, namaPeserta) {

    const namaEl =
        document.getElementById('aadlModalNama');

    const contentEl =
        document.getElementById('aadlModalContent');

    if (namaEl) {
        namaEl.textContent =
            namaPeserta || '-';
    }

    if (contentEl) {

        contentEl.innerHTML =
            '<div class="text-center py-3">' +
                '<i class="fa-solid fa-spinner fa-spin"></i> ' +
                'Memuat...' +
            '</div>';

    }

    const modalElement =
        document.getElementById('aadlModal');

    if (!modalElement) {

        console.error(
            'Modal AADL tidak ditemukan.'
        );

        return;

    }

    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );

    modal.show();


    fetch(
        'get_detail_aadl.php?id_peserta=' +
        encodeURIComponent(idPeserta)
    )

    .then(function(response) {

        if (!response.ok) {

            throw new Error(
                'HTTP Error ' +
                response.status
            );

        }

        return response.json();

    })

    .then(function(data) {

        if (
            !data.success ||
            !data.data ||
            data.data.length === 0
        ) {

            contentEl.innerHTML =

                '<div class="text-center text-muted py-3">' +

                    'Belum ada data penilaian AADL ' +
                    'untuk peserta ini.' +

                '</div>';

            return;

        }


        let html = '';


        data.data.forEach(function(item) {

            html += `

                <div
                    class="border rounded-3 p-3 mb-3"
                    style="background:#fafafd;"
                >

                    <div class="row g-2 mb-2">

                        <div class="col-6">

                            <small class="text-muted d-block">
                                Attitude
                            </small>

                            <span class="fw-bold">
                                ${
                                    Number(
                                        item.attitude || 0
                                    ).toLocaleString('id-ID')
                                }
                            </span>

                        </div>


                        <div class="col-6">

                            <small class="text-muted d-block">
                                Antusiasme
                            </small>

                            <span class="fw-bold">
                                ${
                                    Number(
                                        item.antusiasme || 0
                                    ).toLocaleString('id-ID')
                                }
                            </span>

                        </div>


                        <div class="col-6">

                            <small class="text-muted d-block">
                                Disiplin
                            </small>

                            <span class="fw-bold">
                                ${
                                    Number(
                                        item.disiplin || 0
                                    ).toLocaleString('id-ID')
                                }
                            </span>

                        </div>


                        <div class="col-6">

                            <small class="text-muted d-block">
                                Loyalitas
                            </small>

                            <span class="fw-bold">
                                ${
                                    Number(
                                        item.loyalitas || 0
                                    ).toLocaleString('id-ID')
                                }
                            </span>

                        </div>

                    </div>


                    <div class="mb-2">

                        <small class="text-muted d-block">
                            Total Manual
                        </small>

                        <span
                            class="fw-bold fs-5"
                            style="color:#7c3aed;"
                        >

                            ${
                                Number(
                                    item.total_manual || 0
                                ).toLocaleString('id-ID')
                            }

                        </span>

                    </div>


                    <div>

                        <small class="text-muted d-block">
                            Catatan
                        </small>

                        <div class="fst-italic">

                            ${
                                item.catatan
                                    ? escapeHtml(item.catatan)
                                    : '<span class="text-muted">Tidak ada catatan</span>'
                            }

                        </div>

                    </div>

                </div>

            `;

        });


        contentEl.innerHTML =
            html;

    })

    .catch(function(error) {

        console.error(
            'Error AADL:',
            error
        );

        if (contentEl) {

            contentEl.innerHTML =

                '<div class="text-center text-danger py-3">' +

                    'Gagal memuat data: ' +
                    escapeHtml(error.message) +

                '</div>';

        }

    });

}


/* =========================================================
   HELPER ESCAPE HTML
========================================================= */

function escapeHtml(value) {

    if (value === null || value === undefined) {
        return '';
    }

    const div =
        document.createElement('div');

    div.textContent =
        String(value);

    return div.innerHTML;

}


/* =========================================================
   KKM
========================================================= */

const KKM =
    Number(
        <?= json_encode((float)$kkm) ?>
    );


/* =========================================================
   MODAL PESERTA
========================================================= */

function showPeserta(
    nama,
    nip,
    total,
    status
) {

    const modalNama =
        document.getElementById(
            'modalNama'
        );

    const modalNip =
        document.getElementById(
            'modalNip'
        );

    const modalTotal =
        document.getElementById(
            'modalTotal'
        );

    const modalStatus =
        document.getElementById(
            'modalStatus'
        );


    if (modalNama) {

        modalNama.textContent =
            nama || '-';

    }


    if (modalNip) {

        modalNip.textContent =
            nip || '-';

    }


    if (modalTotal) {

        modalTotal.textContent =
            Number(
                total || 0
            ).toLocaleString(
                'id-ID'
            );

    }


    if (modalStatus) {

        if (
            String(status).toUpperCase() ===
            'LULUS'
        ) {

            modalStatus.innerHTML = `

                <span class="status-badge status-lulus">

                    <i class="fa-solid fa-check"></i>

                    LULUS

                </span>

            `;

        } else {

            modalStatus.innerHTML = `

                <span class="status-badge status-gagal">

                    <i class="fa-solid fa-xmark"></i>

                    GAGAL

                </span>

            `;

        }

    }


    const modalElement =
        document.getElementById(
            'pesertaModal'
        );


    if (!modalElement) {

        console.error(
            'Modal peserta tidak ditemukan.'
        );

        return;

    }


    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );


    modal.show();

}


/* =========================================================
   MODAL PESERTA TIDAK LULUS
========================================================= */

function openTidakLulusModal() {

    const modalElement =
        document.getElementById(
            'tidakLulusModal'
        );


    if (!modalElement) {

        console.error(
            'Modal tidakLulusModal tidak ditemukan.'
        );

        return;

    }


    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );


    modal.show();

}


/* =========================================================
   EDIT NILAI
========================================================= */

document.addEventListener(
    'DOMContentLoaded',
    function() {


        /* =================================================
           EDIT
        ================================================= */

        document
            .querySelectorAll(
                '.btn-edit-nilai'
            )
            .forEach(
                function(button) {

                    button.addEventListener(
                        'click',
                        function() {


                            const row =
                                this.closest(
                                    '.nilai-row'
                                );


                            if (!row) {
                                return;
                            }


                            const editingRow =
                                document.querySelector(
                                    '.nilai-row.editing'
                                );


                            if (
                                editingRow &&
                                editingRow !== row
                            ) {

                                alert(
                                    'Silakan simpan atau batalkan edit peserta sebelumnya.'
                                );

                                return;

                            }


                            row
                                .querySelectorAll(
                                    '.nilai-input'
                                )
                                .forEach(
                                    function(input) {

                                        input.dataset.original =
                                            input.value;

                                    }
                                );


                            row.classList.add(
                                'editing'
                            );

                        }
                    );

                }
            );


        /* =================================================
           CANCEL
        ================================================= */

        document
            .querySelectorAll(
                '.btn-cancel-nilai'
            )
            .forEach(
                function(button) {

                    button.addEventListener(
                        'click',
                        function() {


                            const row =
                                this.closest(
                                    '.nilai-row'
                                );


                            if (!row) {
                                return;
                            }


                            row
                                .querySelectorAll(
                                    '.nilai-input'
                                )
                                .forEach(
                                    function(input) {

                                        input.value =
                                            input.dataset.original;

                                    }
                                );


                            row.classList.remove(
                                'editing'
                            );

                        }
                    );

                }
            );


        /* =================================================
           SAVE
        ================================================= */

        document
            .querySelectorAll(
                '.btn-save-nilai'
            )
            .forEach(
                function(button) {

                    button.addEventListener(
                        'click',
                        function() {


                            const row =
                                this.closest(
                                    '.nilai-row'
                                );


                            if (!row) {
                                return;
                            }


                            const idPeserta =
                                row.dataset.id;


                            if (!idPeserta) {

                                alert(
                                    'ID peserta tidak ditemukan.'
                                );

                                return;

                            }


                            const tes1 =
                                getNilai(
                                    row,
                                    'tes1'
                                );


                            const tes2 =
                                getNilai(
                                    row,
                                    'tes2'
                                );


                            const tes3 =
                                getNilai(
                                    row,
                                    'tes3'
                                );


                            const tes4 =
                                getNilai(
                                    row,
                                    'tes4'
                                );


                            /*
                             * T5 SEKARANG BISA DIEDIT.
                             *
                             * Nilai diambil dari input
                             * data-field="tes5", akan
                             * disimpan ke:
                             * penilaian_day5.nilai_akhir
                             */

                            const tes5 =
                                getNilai(
                                    row,
                                    'tes5'
                                );


                            const tes6 =
                                getNilai(
                                    row,
                                    'tes6'
                                );


                            /*
                             * AADL SEKARANG BISA DIEDIT.
                             *
                             * Nilai diambil dari input
                             * data-field="nilai_aadl", akan
                             * disimpan ke:
                             * penilaian_manual.total_manual
                             *
                             * PERHATIAN: mengedit di sini
                             * hanya menimpa total_manual.
                             * Rincian Attitude/Antusiasme/
                             * Disiplin/Loyalitas di modal
                             * detail TIDAK otomatis ikut
                             * berubah kecuali backend
                             * disesuaikan.
                             */

                            const nilaiAadl =
                                getNilai(
                                    row,
                                    'nilai_aadl'
                                );


                            if (
                                tes1 < 0 ||
                                tes2 < 0 ||
                                tes3 < 0 ||
                                tes4 < 0 ||
                                tes5 < 0 ||
                                tes6 < 0 ||
                                nilaiAadl < 0
                            ) {

                                alert(
                                    'Nilai tidak boleh kurang dari 0.'
                                );

                                return;

                            }


                            const nama =
                                row.dataset.nama ||
                                'peserta';


                            const konfirmasi =
                                confirm(

                                    'Simpan perubahan nilai untuk ' +
                                    nama +
                                    '?\n\n' +

                                    'T1 : ' +
                                    tes1 +
                                    '\n' +

                                    'T2 : ' +
                                    tes2 +
                                    '\n' +

                                    'T3 : ' +
                                    tes3 +
                                    '\n' +

                                    'T4 : ' +
                                    tes4 +
                                    '\n' +

                                    'T5 : ' +
                                    tes5 +
                                    '\n' +

                                    'T6 : ' +
                                    tes6 +
                                    '\n\n' +

                                    'AADL : ' +
                                    nilaiAadl

                                );


                            if (!konfirmasi) {
                                return;
                            }


                            const originalHTML =
                                button.innerHTML;


                            button.disabled =
                                true;


                            button.innerHTML =
                                '<i class="fa-solid fa-spinner fa-spin"></i>';


                            fetch(
                                'update_nilai_rekap.php',
                                {

                                    method:
                                        'POST',

                                    headers: {

                                        'Content-Type':
                                            'application/x-www-form-urlencoded'

                                    },

                                    body:

                                        'id_peserta=' +
                                        encodeURIComponent(
                                            idPeserta
                                        ) +

                                        '&tes1=' +
                                        encodeURIComponent(
                                            tes1
                                        ) +

                                        '&tes2=' +
                                        encodeURIComponent(
                                            tes2
                                        ) +

                                        '&tes3=' +
                                        encodeURIComponent(
                                            tes3
                                        ) +

                                        '&tes4=' +
                                        encodeURIComponent(
                                            tes4
                                        ) +

                                        '&tes5=' +
                                        encodeURIComponent(
                                            tes5
                                        ) +

                                        '&tes6=' +
                                        encodeURIComponent(
                                            tes6
                                        ) +

                                        '&nilai_aadl=' +
                                        encodeURIComponent(
                                            nilaiAadl
                                        )

                                }

                            )


                            .then(
                                function(response) {

                                    return response
                                        .text()
                                        .then(
                                            function(rawText) {

                                                let data;


                                                try {

                                                    data =
                                                        JSON.parse(
                                                            rawText
                                                        );

                                                } catch(parseErr) {

                                                    console.error(
                                                        'Response mentah:',
                                                        rawText
                                                    );


                                                    throw new Error(

                                                        'Server tidak membalas JSON. ' +

                                                        'Cuplikan respons: ' +

                                                        rawText.substring(
                                                            0,
                                                            300
                                                        )

                                                    );

                                                }


                                                return data;

                                            }
                                        );

                                }
                            )


                            .then(
                                function(data) {


                                    button.disabled =
                                        false;


                                    button.innerHTML =
                                        originalHTML;


                                    if (
                                        !data.success
                                    ) {

                                        alert(
                                            data.message ||
                                            'Gagal menyimpan nilai.'
                                        );

                                        return;

                                    }


                                    updateNilaiTampilan(
                                        row,
                                        'tes1',
                                        tes1
                                    );


                                    updateNilaiTampilan(
                                        row,
                                        'tes2',
                                        tes2
                                    );


                                    updateNilaiTampilan(
                                        row,
                                        'tes3',
                                        tes3
                                    );


                                    updateNilaiTampilan(
                                        row,
                                        'tes4',
                                        tes4
                                    );


                                    updateNilaiTampilan(
                                        row,
                                        'tes5',
                                        tes5
                                    );


                                    updateNilaiTampilan(
                                        row,
                                        'tes6',
                                        tes6
                                    );


                                    updateNilaiTampilan(
                                        row,
                                        'nilai_aadl',
                                        nilaiAadl
                                    );


                                    updateTotal(
                                        row
                                    );


                                    row.classList.remove(
                                        'editing'
                                    );


                                    alert(
                                        data.message ||
                                        'Nilai berhasil disimpan.'
                                    );


                                    /*
                                     * Muat ulang halaman setelah nilai berhasil
                                     * disimpan. Dengan begitu: 
                                     * - tabel rekap mengambil nilai terbaru dari DB
                                     * - jumlah Tidak Lulus ikut berubah
                                     * - isi modal Tidak Lulus ikut berubah
                                     * - Top 5 / Bottom 5 ikut menggunakan nilai terbaru
                                     * - filter batch yang sedang aktif tetap dipertahankan
                                     */
                                    window.location.href = window.location.pathname + window.location.search + (window.location.search ? "&" : "?") + "_refresh=" + Date.now();


                                }
                            )


                            .catch(
                                function(error) {


                                    console.error(
                                        error
                                    );


                                    button.disabled =
                                        false;


                                    button.innerHTML =
                                        originalHTML;


                                    alert(

                                        'Terjadi kesalahan saat menyimpan nilai: ' +

                                        error.message

                                    );

                                }
                            );

                        }
                    );

                }
            );

    }
);


/* =========================================================
   GET NILAI INPUT
========================================================= */

function getNilai(
    row,
    field
) {

    const input =
        row.querySelector(
            '.nilai-input[data-field="' +
            field +
            '"]'
        );


    if (!input) {
        return 0;
    }


    let value =
        parseFloat(
            input.value
        );


    if (isNaN(value)) {

        value = 0;

    }


    return value;

}


/* =========================================================
   UPDATE TAMPILAN NILAI
========================================================= */

function updateNilaiTampilan(
    row,
    field,
    value
) {

    const input =
        row.querySelector(
            '.nilai-input[data-field="' +
            field +
            '"]'
        );


    if (!input) {
        return;
    }


    input.value =
        value;


    const cell =
        input.closest(
            'td'
        );


    if (!cell) {
        return;
    }


    const nilaiView =
        cell.querySelector(
            '.nilai-view'
        );


    if (nilaiView) {

        nilaiView.textContent =
            Number(
                value
            ).toLocaleString(
                'id-ID'
            );

    }

}


/* =========================================================
   PARSE NILAI FORMAT INDONESIA
========================================================= */

function parseNilaiIndonesia(text) {

    if (
        text === null ||
        text === undefined
    ) {

        return 0;

    }


    text =
        String(text)
            .trim();


    if (!text) {
        return 0;
    }


    /*
     * Format:
     *
     * 1.234
     * 1.234,50
     * 1234
     * 1234,50
     */


    text =
        text
            .replace(/\s/g, '')
            .replace(/\./g, '')
            .replace(',', '.');


    let value =
        parseFloat(
            text
        );


    if (isNaN(value)) {
        value = 0;
    }


    return value;

}


/* =========================================================
   AMBIL NILAI T5

   Sekarang T5 punya input sungguhan
   (data-field="tes5"), jadi tinggal
   pakai getNilai() langsung.
========================================================= */

function getNilaiT5(row) {

    return getNilai(row, 'tes5');

}


/* =========================================================
   AMBIL NILAI AADL

   Sekarang AADL punya input sungguhan
   (data-field="nilai_aadl"), jadi tinggal
   pakai getNilai() langsung.
========================================================= */

function getNilaiAADL(row) {

    return getNilai(row, 'nilai_aadl');

}


/* =========================================================
   UPDATE TOTAL
========================================================= */

function updateTotal(row) {


    const tes1 =
        getNilai(
            row,
            'tes1'
        );


    const tes2 =
        getNilai(
            row,
            'tes2'
        );


    const tes3 =
        getNilai(
            row,
            'tes3'
        );


    const tes4 =
        getNilai(
            row,
            'tes4'
        );


    const tes5 =
        getNilaiT5(
            row
        );


    const tes6 =
        getNilai(
            row,
            'tes6'
        );


    const nilaiAadl =
        getNilaiAADL(
            row
        );


    /*
     * TOTAL:
     *
     * T1 + T2 + T3 + T4 +
     * T5 + T6 + AADL
     */

    const total =

        tes1 +
        tes2 +
        tes3 +
        tes4 +
        tes5 +
        tes6 +
        nilaiAadl;


    const totalElement =
        row.querySelector(
            '.total-nilai'
        );


    if (totalElement) {

        totalElement.textContent =
            Number(
                total
            ).toLocaleString(
                'id-ID'
            );

    }


    const statusElement =
        row.querySelector(
            '.status-nilai'
        );


    if (!statusElement) {
        return;
    }


    if (
        total >= KKM
    ) {

        statusElement.classList.remove(
            'status-gagal'
        );


        statusElement.classList.add(
            'status-lulus'
        );


        statusElement.innerHTML =

            '<i class="fa-solid fa-check"></i>' +

            '<span class="status-text">' +

                'LULUS' +

            '</span>';

    } else {

        statusElement.classList.remove(
            'status-lulus'
        );


        statusElement.classList.add(
            'status-gagal'
        );


        statusElement.innerHTML =

            '<i class="fa-solid fa-xmark"></i>' +

            '<span class="status-text">' +

                'GAGAL' +

            '</span>';

    }

}


/* =========================================================
   AUTO FOCUS SEARCH
========================================================= */

document.addEventListener(
    'keydown',
    function(e) {


        if (

            e.key === '/' &&

            document.activeElement.tagName !==
                'INPUT' &&

            document.activeElement.tagName !==
                'SELECT' &&

            document.activeElement.tagName !==
                'TEXTAREA'

        ) {


            e.preventDefault();


            const search =
                document.querySelector(
                    'input[name="q"]'
                );


            if (search) {

                search.focus();

            }

        }

    }
);


/* =========================================================
   SECURITY - BLOKIR AKSES DEVTOOLS DASAR
========================================================= */


/* ---------------------------------------------------------
   BLOK KLIK KANAN
--------------------------------------------------------- */

document.addEventListener(
    'contextmenu',
    function(e) {

        e.preventDefault();

        return false;

    }
);


/* ---------------------------------------------------------
   BLOK SHORTCUT KEYBOARD
--------------------------------------------------------- */

document.addEventListener(
    'keydown',
    function(e) {


        /*
         * F12
         */

        if (
            e.key === 'F12'
        ) {

            e.preventDefault();
            e.stopPropagation();

            return false;

        }


        /*
         * CTRL + SHIFT + I
         */

        if (

            e.ctrlKey &&
            e.shiftKey &&
            (
                e.key === 'I' ||
                e.key === 'i'
            )

        ) {

            e.preventDefault();
            e.stopPropagation();

            return false;

        }


        /*
         * CTRL + SHIFT + J
         */

        if (

            e.ctrlKey &&
            e.shiftKey &&
            (
                e.key === 'J' ||
                e.key === 'j'
            )

        ) {

            e.preventDefault();
            e.stopPropagation();

            return false;

        }


        /*
         * CTRL + SHIFT + C
         */

        if (

            e.ctrlKey &&
            e.shiftKey &&
            (
                e.key === 'C' ||
                e.key === 'c'
            )

        ) {

            e.preventDefault();
            e.stopPropagation();

            return false;

        }


        /*
         * CTRL + U
         */

        if (

            e.ctrlKey &&
            (
                e.key === 'U' ||
                e.key === 'u'
            )

        ) {

            e.preventDefault();
            e.stopPropagation();

            return false;

        }

    },
    true
);


/* =========================================================
   BLOK DRAG SOURCE
========================================================= */

document.addEventListener(
    'dragstart',
    function(e) {

        e.preventDefault();

    },
    true
);


/* =========================================================
   BLOK COPY
========================================================= */

document.addEventListener(
    'copy',
    function(e) {

        e.preventDefault();

    },
    true
);


/* =========================================================
   BLOK CUT
========================================================= */

document.addEventListener(
    'cut',
    function(e) {

        e.preventDefault();

    },
    true
);


/* =========================================================
   BLOK SELECT
========================================================= */

document.addEventListener(
    'selectstart',
    function(e) {


        /*
         * Jangan blok select pada:
         * input
         * textarea
         * select
         */

        const tag =
            e.target.tagName
                ? e.target.tagName.toLowerCase()
                : '';


        if (

            tag === 'input' ||
            tag === 'textarea' ||
            tag === 'select'

        ) {

            return;

        }


        e.preventDefault();

    },
    true
);


/* =========================================================
   AKSESIBILITAS CARD TIDAK LULUS
========================================================= */

document.addEventListener(
    'DOMContentLoaded',
    function() {


        const card =
            document.querySelector(
                '.tidak-lulus-card'
            );


        if (!card) {
            return;
        }


        card.addEventListener(
            'keydown',
            function(event) {


                if (

                    event.key === 'Enter' ||
                    event.key === ' '

                ) {

                    event.preventDefault();

                    openTidakLulusModal();

                }

            }
        );

    }
);

</script>


</body>

</html>