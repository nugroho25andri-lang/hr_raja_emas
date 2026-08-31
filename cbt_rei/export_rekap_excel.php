<?php
/**
 * ============================================================
 * export_rekap_excel.php
 * ============================================================
 *
 * EXPORT REKAP NILAI CBT REI KE EXCEL
 *
 * TANPA PHPSPREADSHEET
 * TANPA COMPOSER
 * TANPA EXT-ZIP
 *
 * Format:
 *   .xls
 *
 * Sumber nilai:
 *
 * T1 = Day 1 -> jawaban_peserta.nilai
 * T2 = Day 2 -> jawaban_peserta.nilai
 * T3 = Day 3 -> jawaban_peserta.nilai
 * T4 = Day 4 -> jawaban_peserta.nilai
 * T5 = penilaian_day5.nilai_akhir
 * T6 = penilaian_day6.nilai_akhir
 * AADL = penilaian_manual.total_manual
 *
 * TOTAL =
 * T1 + T2 + T3 + T4 + T5 + T6 + AADL
 *
 * KKM = 750
 *
 * Filter:
 * ?batch=
 * ?q=
 *
 * Contoh:
 * export_rekap_excel.php?batch=Batch%201&q=
 *
 * ============================================================
 */

session_start();

require_once 'config.php';


/* ============================================================
   CEK LOGIN ADMIN
============================================================ */

if (!isset($_SESSION['admin_logged_in'])) {

    header("Location: login.php");

    exit;
}


/* ============================================================
   SET TIMEZONE
============================================================ */

date_default_timezone_set('Asia/Jakarta');


/* ============================================================
   CONFIG
============================================================ */

$kkm = 750;


/* ============================================================
   FILTER
============================================================ */

$batch_filter = isset($_GET['batch'])
    ? trim($_GET['batch'])
    : '';

$q_filter = isset($_GET['q'])
    ? trim($_GET['q'])
    : '';


/* ============================================================
   ESCAPE FILTER
============================================================ */

$batch_safe = $conn->real_escape_string(
    $batch_filter
);

$q_safe = $conn->real_escape_string(
    $q_filter
);


/* ============================================================
   NAMA FILE EXCEL
============================================================ */

$nama_file = 'Rekap_Nilai_CBT_REI';

if ($batch_filter !== '') {

    $nama_file .= '_' .
        preg_replace(
            '/[^A-Za-z0-9_\-]/',
            '_',
            $batch_filter
        );
}

$nama_file .= '_' .
    date('Ymd_His') .
    '.xls';


/* ============================================================
   FUNGSI FORMAT NILAI
============================================================ */

function excelNilai($nilai)
{
    return number_format(
        (float)$nilai,
        2,
        ',',
        '.'
    );
}


/* ============================================================
   FUNGSI HTML ESCAPE
============================================================ */

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* ============================================================
   QUERY UTAMA
============================================================

   PENTING:

   Jangan menggunakan:

       skor_final

   karena kolom tersebut tidak ada.

   Rekap menggunakan:

       jawaban_peserta.nilai

   ============================================================ */

$sql = "

    SELECT

        p.id,
        p.nip,
        p.nama_peserta,
        p.jabatan,
        p.batch,
        p.cabang,
        p.tgl_training,
        p.penempatan,
        p.catatan,

        /* ====================================================
           T1
        ==================================================== */

        COALESCE(
            t14.tes1,
            0
        ) AS tes1,


        /* ====================================================
           T2
        ==================================================== */

        COALESCE(
            t14.tes2,
            0
        ) AS tes2,


        /* ====================================================
           T3
        ==================================================== */

        COALESCE(
            t14.tes3,
            0
        ) AS tes3,


        /* ====================================================
           T4
        ==================================================== */

        COALESCE(
            t14.tes4,
            0
        ) AS tes4,


        /* ====================================================
           T5
        ==================================================== */

        COALESCE(
            pd5.nilai_akhir,
            0
        ) AS tes5,


        /* ====================================================
           T6
        ==================================================== */

        COALESCE(
            pd6.nilai_akhir,
            0
        ) AS tes6,


        /* ====================================================
           AADL
        ==================================================== */

        COALESCE(
            pmanual.total_manual,
            0
        ) AS aadl,


        /* ====================================================
           TOTAL
        ==================================================== */

        (
            COALESCE(t14.tes1, 0) +
            COALESCE(t14.tes2, 0) +
            COALESCE(t14.tes3, 0) +
            COALESCE(t14.tes4, 0) +
            COALESCE(pd5.nilai_akhir, 0) +
            COALESCE(pd6.nilai_akhir, 0) +
            COALESCE(pmanual.total_manual, 0)
        ) AS total_nilai


    FROM peserta p


    /* ========================================================
       T1-T4
    ======================================================== */

    LEFT JOIN (

        SELECT

            j.id_peserta,


            SUM(
                CASE

                    WHEN
                        TRIM(
                            UPPER(
                                s.day
                            )
                        )
                        REGEXP
                        'DAY[[:space:]]*1'

                    THEN COALESCE(
                        j.nilai,
                        0
                    )

                    ELSE 0

                END
            ) AS tes1,


            SUM(
                CASE

                    WHEN
                        TRIM(
                            UPPER(
                                s.day
                            )
                        )
                        REGEXP
                        'DAY[[:space:]]*2'

                    THEN COALESCE(
                        j.nilai,
                        0
                    )

                    ELSE 0

                END
            ) AS tes2,


            SUM(
                CASE

                    WHEN
                        TRIM(
                            UPPER(
                                s.day
                            )
                        )
                        REGEXP
                        'DAY[[:space:]]*3'

                    THEN COALESCE(
                        j.nilai,
                        0
                    )

                    ELSE 0

                END
            ) AS tes3,


            SUM(
                CASE

                    WHEN
                        TRIM(
                            UPPER(
                                s.day
                            )
                        )
                        REGEXP
                        'DAY[[:space:]]*4'

                    THEN COALESCE(
                        j.nilai,
                        0
                    )

                    ELSE 0

                END
            ) AS tes4


        FROM jawaban_peserta j


        LEFT JOIN soal s

            ON j.id_soal = s.id


        GROUP BY
            j.id_peserta

    ) t14

        ON p.id = t14.id_peserta


    /* ========================================================
       T5
    ======================================================== */

    LEFT JOIN (

        SELECT

            id_peserta,

            MAX(
                nilai_akhir
            ) AS nilai_akhir

        FROM penilaian_day5

        GROUP BY
            id_peserta

    ) pd5

        ON p.id = pd5.id_peserta


    /* ========================================================
       T6
    ======================================================== */

    LEFT JOIN (

        SELECT

            id_peserta,

            MAX(
                nilai_akhir
            ) AS nilai_akhir

        FROM penilaian_day6

        GROUP BY
            id_peserta

    ) pd6

        ON p.id = pd6.id_peserta


    /* ========================================================
       AADL
    ======================================================== */

    LEFT JOIN (

        SELECT

            id_peserta,

            MAX(
                total_manual
            ) AS total_manual

        FROM penilaian_manual

        GROUP BY
            id_peserta

    ) pmanual

        ON p.id = pmanual.id_peserta


    /* ========================================================
       FILTER
    ======================================================== */

    WHERE 1 = 1

";


/* ============================================================
   FILTER BATCH
============================================================ */

if ($batch_filter !== '') {

    $sql .= "

        AND p.batch = '$batch_safe'

    ";
}


/* ============================================================
   FILTER SEARCH
============================================================ */

if ($q_filter !== '') {

    $sql .= "

        AND (
            p.nama_peserta LIKE '%$q_safe%'
            OR
            p.nip LIKE '%$q_safe%'
        )

    ";
}


/* ============================================================
   SORT
============================================================ */

$sql .= "

    ORDER BY

        p.nama_peserta ASC

";


/* ============================================================
   EKSEKUSI QUERY
============================================================ */

$result = $conn->query(
    $sql
);


if (!$result) {

    die(
        'Gagal mengambil data: ' .
        e($conn->error)
    );
}


/* ============================================================
   AMBIL DATA
============================================================ */

$data = [];


while (
    $row = $result->fetch_assoc()
) {

    $tes1 =
        (float)(
            $row['tes1'] ?? 0
        );

    $tes2 =
        (float)(
            $row['tes2'] ?? 0
        );

    $tes3 =
        (float)(
            $row['tes3'] ?? 0
        );

    $tes4 =
        (float)(
            $row['tes4'] ?? 0
        );

    $tes5 =
        (float)(
            $row['tes5'] ?? 0
        );

    $tes6 =
        (float)(
            $row['tes6'] ?? 0
        );

    $aadl =
        (float)(
            $row['aadl'] ?? 0
        );


    /* ========================================================
       HITUNG ULANG TOTAL DI PHP

       Supaya benar-benar sama dengan tampilan rekap.
    ======================================================== */

    $total =
        $tes1 +
        $tes2 +
        $tes3 +
        $tes4 +
        $tes5 +
        $tes6 +
        $aadl;


    /* ========================================================
       STATUS
    ======================================================== */

    $status =
        $total >= $kkm
            ? 'LULUS'
            : 'TIDAK LULUS';


    /* ========================================================
       SELISIH KKM
    ======================================================== */

    $selisih =
        $total - $kkm;


    $row['tes1'] =
        $tes1;

    $row['tes2'] =
        $tes2;

    $row['tes3'] =
        $tes3;

    $row['tes4'] =
        $tes4;

    $row['tes5'] =
        $tes5;

    $row['tes6'] =
        $tes6;

    $row['aadl'] =
        $aadl;

    $row['total_nilai'] =
        $total;

    $row['status'] =
        $status;

    $row['selisih'] =
        $selisih;


    $data[] =
        $row;
}


/* ============================================================
   STATISTIK EXPORT
============================================================ */

$total_peserta =
    count($data);

$total_lulus = 0;

$total_tidak_lulus = 0;


foreach (
    $data
    as $item
) {

    if (
        $item['status'] === 'LULUS'
    ) {

        $total_lulus++;

    } else {

        $total_tidak_lulus++;

    }
}


/* ============================================================
   HEADER DOWNLOAD
============================================================ */

header(
    'Content-Type: application/vnd.ms-excel; charset=UTF-8'
);

header(
    'Content-Disposition: attachment; filename="' .
    $nama_file .
    '"'
);

header(
    'Pragma: no-cache'
);

header(
    'Expires: 0'
);


/* ============================================================
   OUTPUT EXCEL
============================================================ */

echo "\xEF\xBB\xBF";

?>

<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

<title>
    Rekap Nilai CBT REI
</title>

<style>

/* =========================================================
   PAGE
========================================================= */

body {

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    font-size:
        11pt;

    color:
        #222;

}


/* =========================================================
   TITLE
========================================================= */

.title {

    font-size:
        18pt;

    font-weight:
        bold;

    text-align:
        center;

    padding:
        12px;

}


.subtitle {

    font-size:
        11pt;

    text-align:
        center;

    padding:
        5px;

}


/* =========================================================
   INFO
========================================================= */

.info-table {

    width:
        100%;

    border-collapse:
        collapse;

    margin-bottom:
        15px;

}

.info-table td {

    border:
        1px solid #cccccc;

    padding:
        7px;

}

.info-label {

    font-weight:
        bold;

    width:
        140px;

}


/* =========================================================
   STATISTIK
========================================================= */

.stat-table {

    width:
        100%;

    border-collapse:
        collapse;

    margin-bottom:
        15px;

}

.stat-table th {

    background:
        #230b20;

    color:
        white;

    font-weight:
        bold;

    text-align:
        center;

    padding:
        8px;

    border:
        1px solid #230b20;

}

.stat-table td {

    text-align:
        center;

    padding:
        8px;

    border:
        1px solid #cccccc;

    font-weight:
        bold;

}


/* =========================================================
   MAIN TABLE
========================================================= */

.main-table {

    width:
        100%;

    border-collapse:
        collapse;

    table-layout:
        fixed;

}


/* =========================================================
   HEADER
========================================================= */

.main-table th {

    background:
        #230b20;

    color:
        #ffffff;

    border:
        1px solid #ffffff;

    padding:
        9px 6px;

    text-align:
        center;

    font-weight:
        bold;

    vertical-align:
        middle;

}


/* =========================================================
   BODY
========================================================= */

.main-table td {

    border:
        1px solid #bfbfbf;

    padding:
        7px 6px;

    vertical-align:
        middle;

}


/* =========================================================
   ALIGNMENT
========================================================= */

.center {

    text-align:
        center;

}

.right {

    text-align:
        right;

}

.left {

    text-align:
        left;

}


/* =========================================================
   STATUS
========================================================= */

.lulus {

    color:
        #008000;

    font-weight:
        bold;

}

.tidak-lulus {

    color:
        #cc0000;

    font-weight:
        bold;

}


/* =========================================================
   TOTAL
========================================================= */

.total {

    font-weight:
        bold;

}


/* =========================================================
   NOTE
========================================================= */

.catatan {

    white-space:
        normal;

}


/* =========================================================
   FOOTER
========================================================= */

.footer {

    margin-top:
        15px;

    font-size:
        9pt;

    color:
        #666666;

}

</style>

</head>

<body>

<!-- =======================================================
     TITLE
======================================================= -->

<table
    class="info-table"
    style="border:none;"
>


<tr>

    <td
        colspan="2"
        style="
            border:none;
            text-align:center;
        "
    >

        <div class="title">

            REKAPITULASI NILAI
            PESERTA CBT REI

        </div>


        <div class="subtitle">

            Monitoring dan Rekap
            Hasil Ujian Peserta

        </div>

    </td>

</tr>


</table>

<!-- =======================================================
     INFORMASI EXPORT
======================================================= -->

<table class="info-table">


<tr>

    <td class="info-label">
        Batch
    </td>

    <td>

        <?= e(
            $batch_filter !== ''
                ? $batch_filter
                : 'Semua Batch'
        ) ?>

    </td>

</tr>


<tr>

    <td class="info-label">
        Pencarian
    </td>

    <td>

        <?= e(
            $q_filter !== ''
                ? $q_filter
                : 'Semua Peserta'
        ) ?>

    </td>

</tr>


<tr>

    <td class="info-label">
        KKM
    </td>

    <td>

        <?= excelNilai(
            $kkm
        ) ?>

    </td>

</tr>


<tr>

    <td class="info-label">
        Waktu Export
    </td>

    <td>

        <?= date(
            'd-m-Y H:i:s'
        ) ?>

    </td>

</tr>


</table>

<!-- =======================================================
     STATISTIK
======================================================= -->

<table class="stat-table">


<thead>

    <tr>

        <th>
            Total Peserta
        </th>

        <th>
            Lulus
        </th>

        <th>
            Tidak Lulus
        </th>

        <th>
            KKM
        </th>

    </tr>

</thead>


<tbody>

    <tr>

        <td>
            <?= $total_peserta ?>
        </td>

        <td>
            <?= $total_lulus ?>
        </td>

        <td>
            <?= $total_tidak_lulus ?>
        </td>

        <td>
            <?= excelNilai($kkm) ?>
        </td>

    </tr>

</tbody>


</table>

<!-- =======================================================
     MAIN TABLE
======================================================= -->

<table class="main-table">


<thead>

    <tr>

        <th style="width:45px;">
            No
        </th>

        <th style="width:180px;">
            Nama Staff
        </th>

        <th style="width:110px;">
            NIP
        </th>

        <th style="width:120px;">
            Penempatan
        </th>

        <th style="width:75px;">
            T1
        </th>

        <th style="width:75px;">
            T2
        </th>

        <th style="width:75px;">
            T3
        </th>

        <th style="width:75px;">
            T4
        </th>

        <th style="width:75px;">
            T5
        </th>

        <th style="width:75px;">
            T6
        </th>

        <th style="width:90px;">
            Nilai AADL
        </th>

        <th style="width:95px;">
            Total
        </th>

        <th style="width:95px;">
            Status
        </th>

        <th style="width:220px;">
            Catatan
        </th>

    </tr>


    <tr>

        <th>
            #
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

        <th>
            Day 1
        </th>

        <th>
            Day 2
        </th>

        <th>
            Day 3
        </th>

        <th>
            Day 4
        </th>

        <th>
            Service Excellent
        </th>

        <th>
            Final Test
        </th>

        <th>
            Attitude /
            Antusiasme /
            Disiplin /
            Loyalitas
        </th>

        <th>
            T1+T2+T3+
            T4+T5+T6+
            AADL
        </th>

        <th>
            KKM <?= excelNilai($kkm) ?>
        </th>

        <th>
            Catatan Peserta
        </th>

    </tr>

</thead>


<tbody>


<?php

$no = 1;

foreach (
    $data
    as $r
):

    $status_class =
        $r['status'] === 'LULUS'
            ? 'lulus'
            : 'tidak-lulus';

?>


    <tr>


        <!-- =========================================
             NO
        ========================================== -->

        <td class="center">

            <?= $no++ ?>

        </td>


        <!-- =========================================
             NAMA
        ========================================== -->

        <td class="left">

            <strong>

                <?= e(
                    $r['nama_peserta']
                    ?? '-'
                ) ?>

            </strong>

        </td>


        <!-- =========================================
             NIP
        ========================================== -->

        <td class="center">

            <?= e(
                $r['nip']
                ?? '-'
            ) ?>

        </td>


        <!-- =========================================
             PENEMPATAN
        ========================================== -->

        <td class="left">

            <?= e(
                $r['penempatan']
                ?? (
                    $r['jabatan']
                    ?? '-'
                )
            ) ?>

        </td>


        <!-- =========================================
             T1
        ========================================== -->

        <td class="right">

            <?= excelNilai(
                $r['tes1']
            ) ?>

        </td>


        <!-- =========================================
             T2
        ========================================== -->

        <td class="right">

            <?= excelNilai(
                $r['tes2']
            ) ?>

        </td>


        <!-- =========================================
             T3
        ========================================== -->

        <td class="right">

            <?= excelNilai(
                $r['tes3']
            ) ?>

        </td>


        <!-- =========================================
             T4
        ========================================== -->

        <td class="right">

            <?= excelNilai(
                $r['tes4']
            ) ?>

        </td>


        <!-- =========================================
             T5
        ========================================== -->

        <td class="right">

            <?= excelNilai(
                $r['tes5']
            ) ?>

        </td>


        <!-- =========================================
             T6
        ========================================== -->

        <td class="right">

            <?= excelNilai(
                $r['tes6']
            ) ?>

        </td>


        <!-- =========================================
             AADL
        ========================================== -->

        <td class="right">

            <?= excelNilai(
                $r['aadl']
            ) ?>

        </td>


        <!-- =========================================
             TOTAL
        ========================================== -->

        <td class="right total">

            <?= excelNilai(
                $r['total_nilai']
            ) ?>

        </td>


        <!-- =========================================
             STATUS
        ========================================== -->

        <td
            class="center <?= $status_class ?>"
        >

            <?= e(
                $r['status']
            ) ?>

        </td>


        <!-- =========================================
             CATATAN
        ========================================== -->

        <td class="left catatan">

            <?php

            $catatan =
                trim(
                    (string)(
                        $r['catatan']
                        ?? ''
                    )
                );

            ?>

            <?= $catatan !== ''
                ? nl2br(
                    e($catatan)
                )
                : '-'
            ?>

        </td>


    </tr>


<?php

endforeach;

?>

<?php if (
    $total_peserta === 0
): ?>


    <tr>

        <td
            colspan="14"
            class="center"
            style="
                padding:20px;
                color:#777;
            "
        >

            Tidak ada data peserta
            sesuai filter.

        </td>

    </tr>


<?php endif; ?>


</tbody>


</table>

<!-- =======================================================
     KETERANGAN
======================================================= -->

<br>

<table class="info-table">


<tr>

    <td
        colspan="2"
        style="
            background:#230b20;
            color:#ffffff;
            font-weight:bold;
        "
    >

        Keterangan Singkatan

    </td>

</tr>


<tr>

    <td class="info-label">
        T1
    </td>

    <td>
        Tes Tulis Company & Gold
    </td>

</tr>


<tr>

    <td class="info-label">
        T2
    </td>

    <td>
        Tes Tulis Perhitungan dan Alat
    </td>

</tr>


<tr>

    <td class="info-label">
        T3
    </td>

    <td>
        Tes Tulis SOP dan Accurate
    </td>

</tr>


<tr>

    <td class="info-label">
        T4
    </td>

    <td>
        Tes Tulis Pembukuan
    </td>

</tr>


<tr>

    <td class="info-label">
        T5
    </td>

    <td>
        Tes Praktek Service Excellent
        & Alur Transaksi
    </td>

</tr>


<tr>

    <td class="info-label">
        T6
    </td>

    <td>
        Final Test
    </td>

</tr>


<tr>

    <td class="info-label">
        AADL
    </td>

    <td>
        Attitude, Antusiasme,
        Disiplin, Loyalitas
        (Penilaian Manual)
    </td>

</tr>


</table>

<div class="footer">


File dibuat otomatis oleh
Sistem CBT REI.


</div>

</body>

</html>

<?php

/* ============================================================
   SELESAI
============================================================ */

exit;
?>
