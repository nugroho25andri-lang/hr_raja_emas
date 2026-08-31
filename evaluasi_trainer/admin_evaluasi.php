<?php

require_once 'config.php';


/* ==========================================================
   HELPER
========================================================== */

function e($text)
{
    return htmlspecialchars(
        (string)$text,
        ENT_QUOTES,
        'UTF-8'
    );
}


function statusNilai($nilai)
{
    $nilai = (float)$nilai;

    if ($nilai >= 4.50) {
        return [
            'label' => 'Sangat Baik',
            'class' => 'success'
        ];
    }

    if ($nilai >= 4.00) {
        return [
            'label' => 'Baik',
            'class' => 'primary'
        ];
    }

    if ($nilai >= 3.00) {
        return [
            'label' => 'Cukup',
            'class' => 'warning'
        ];
    }

    return [
        'label' => 'Perlu Perbaikan',
        'class' => 'danger'
    ];
}


function namaTipe($tipe)
{
    $data = [

        'materi' => [
            'label' => 'Materi',
            'class' => 'primary'
        ],

        'opening' => [
            'label' => 'Opening',
            'class' => 'success'
        ],

        'break' => [
            'label' => 'Istirahat',
            'class' => 'warning'
        ],

        'isoma' => [
            'label' => 'Isoma',
            'class' => 'secondary'
        ],

        'test' => [
            'label' => 'Test',
            'class' => 'danger'
        ],

        'closing' => [
            'label' => 'Penutupan',
            'class' => 'dark'
        ],

        'lainnya' => [
            'label' => 'Lainnya',
            'class' => 'info'
        ]

    ];

    return $data[$tipe] ?? [
        'label' => ucfirst($tipe),
        'class' => 'secondary'
    ];
}


/* ==========================================================
   FILTER DASHBOARD
========================================================== */

$batch   = (int)($_GET['batch'] ?? 0);
$day     = $_GET['day'] ?? '';
$trainer = trim($_GET['trainer'] ?? '');


/* ==========================================================
   PARAMETER DETAIL
========================================================== */

$detailTrainer = trim($_GET['detail_trainer'] ?? '');

$detailBatch = (int)(
    $_GET['detail_batch'] ?? 0
);

$detailDay = $_GET['detail_day'] ?? '';

$detailMateri = trim(
    $_GET['detail_materi'] ?? ''
);


/* ==========================================================
   FILTER RUNDOWN
========================================================== */

$rundownBatch = (int)(
    $_GET['rundown_batch'] ?? 0
);


/* ==========================================================
   DAFTAR BATCH
========================================================== */

$batchList = $pdo->query("
    SELECT
        id,
        nama_batch,
        aktif
    FROM evaluasi_batch
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);


/* ==========================================================
   DAFTAR TRAINER
========================================================== */

$trainerList = $pdo->query("
    SELECT DISTINCT trainer
    FROM evaluasi_trainer
    WHERE trainer IS NOT NULL
      AND trainer <> ''
    ORDER BY trainer ASC
")->fetchAll(PDO::FETCH_ASSOC);


/* ==========================================================
   DATA DASHBOARD
========================================================== */

$where = [];
$params = [];


if ($batch > 0) {

    $where[] = "et.batch_id = ?";
    $params[] = $batch;

}


if ($day !== '') {

    $where[] = "et.day_ke = ?";
    $params[] = $day;

}


if ($trainer !== '') {

    $where[] = "et.trainer = ?";
    $params[] = $trainer;

}


$sqlWhere = '';

if (!empty($where)) {

    $sqlWhere =
        "WHERE " .
        implode(
            " AND ",
            $where
        );

}


$sql = "
SELECT

    et.trainer,
    et.batch_id,
    et.day_ke,
    et.materi,

    MAX(eb.nama_batch)
        AS nama_batch,

    COUNT(et.id)
        AS total_responden,

    SUM(et.nilai_keseluruhan)
        AS total_nilai,

    ROUND(
        AVG(et.nilai_keseluruhan),
        2
    )
        AS rata_nilai,

    MAX(et.created_at)
        AS terakhir

FROM evaluasi_trainer et

LEFT JOIN evaluasi_batch eb
    ON eb.id = et.batch_id

$sqlWhere

GROUP BY

    et.trainer,
    et.batch_id,
    et.day_ke,
    et.materi

ORDER BY

    rata_nilai DESC,
    et.trainer ASC,
    et.day_ke ASC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$data = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);


/* ==========================================================
   STATISTIK
========================================================== */

$totalTrainer = count(
    array_unique(
        array_column(
            $data,
            'trainer'
        )
    )
);


$totalEvaluasi = 0;

$rataSemua = 0;

$totalResponden = 0;

foreach ($data as $row) {

    $totalEvaluasi +=
        (int)$row['total_responden'];

    $totalResponden +=
        (int)$row['total_responden'];

}


if ($totalResponden > 0) {

    $totalNilaiSemua = 0;

    foreach ($data as $row) {

        $totalNilaiSemua +=
            (float)$row['total_nilai'];

    }

    $rataSemua =
        round(
            $totalNilaiSemua
            /
            $totalResponden,
            2
        );

}


/* ==========================================================
   RANKING TRAINER (agregasi dari $data, tanpa query baru)
========================================================== */

$trainerAgg = [];

foreach ($data as $row) {

    $t = $row['trainer'];

    if (!isset($trainerAgg[$t])) {
        $trainerAgg[$t] = [
            'nilai'     => 0,
            'responden' => 0
        ];
    }

    $trainerAgg[$t]['nilai'] +=
        (float)$row['total_nilai'];

    $trainerAgg[$t]['responden'] +=
        (int)$row['total_responden'];

}


$trainerRanking = [];

foreach ($trainerAgg as $t => $agg) {

    if ($agg['responden'] > 0) {

        $trainerRanking[] = [
            'trainer'   => $t,
            'rata'      => round($agg['nilai'] / $agg['responden'], 2),
            'responden' => $agg['responden']
        ];

    }

}


usort(
    $trainerRanking,
    function ($a, $b) {
        return $b['rata'] <=> $a['rata'];
    }
);


$skorPersen =
    $rataSemua > 0
        ? round(($rataSemua / 5) * 100)
        : 0;


/* ==========================================================
   NAMA INDIKATOR
========================================================== */

$namaIndikator = [

    1 => 'Penguasaan trainer terhadap materi',

    2 => 'Kemampuan trainer menjelaskan materi',

    3 => 'Materi mudah dipahami peserta',

    4 => 'Contoh yang diberikan relevan dengan pekerjaan',

    5 => 'Kesempatan peserta untuk bertanya',

    6 => 'Kemampuan trainer menjawab pertanyaan',

    7 => 'Kemampuan trainer mengelola kelas',

    8 => 'Komunikasi trainer dengan peserta',

    9 => 'Penggunaan dan pengelolaan waktu',

    10 => 'Profesionalisme dan sikap trainer'

];


/* ==========================================================
   DETAIL EVALUASI TRAINER
========================================================== */

$detailData = [];

$detailJumlahResponden = 0;

$detailTotalNilai = 0;

$detailRataOverall = 0;

$detailRataIndikator = [];


if ($detailTrainer !== '') {

    $whereDetail = [];

    $paramsDetail = [];


    $whereDetail[] = "et.trainer = ?";

    $paramsDetail[] = $detailTrainer;


    if ($detailBatch > 0) {

        $whereDetail[] = "et.batch_id = ?";

        $paramsDetail[] = $detailBatch;

    }


    if ($detailDay !== '') {

        $whereDetail[] = "et.day_ke = ?";

        $paramsDetail[] = $detailDay;

    }


    if ($detailMateri !== '') {

        $whereDetail[] = "et.materi = ?";

        $paramsDetail[] = $detailMateri;

    }


    $sqlWhereDetail =
        "WHERE " .
        implode(
            " AND ",
            $whereDetail
        );


    $sqlDetail = "

        SELECT

            et.*,

            eb.nama_batch

        FROM evaluasi_trainer et

        LEFT JOIN evaluasi_batch eb
            ON eb.id = et.batch_id

        $sqlWhereDetail

        ORDER BY
            et.created_at DESC

    ";


    $stmtDetail =
        $pdo->prepare(
            $sqlDetail
        );


    $stmtDetail->execute(
        $paramsDetail
    );


    $detailData =
        $stmtDetail->fetchAll(
            PDO::FETCH_ASSOC
        );


    $detailJumlahResponden =
        count($detailData);


    foreach ($detailData as $row) {

        $detailTotalNilai +=
            (float)(
                $row['nilai_keseluruhan']
                ?? 0
            );

    }


    if ($detailJumlahResponden > 0) {

        $detailRataOverall =
            round(
                $detailTotalNilai
                /
                $detailJumlahResponden,
                2
            );

    }


    for (
        $i = 1;
        $i <= 10;
        $i++
    ) {

        $jumlahNilai = 0;

        $jumlahData = 0;


        foreach (
            $detailData
            as
            $row
        ) {

            if (
                isset(
                    $row["nilai_$i"]
                )
                &&
                is_numeric(
                    $row["nilai_$i"]
                )
            ) {

                $jumlahNilai +=
                    (float)
                    $row["nilai_$i"];

                $jumlahData++;

            }

        }


        if ($jumlahData > 0) {

            $detailRataIndikator[$i] =
                round(
                    $jumlahNilai
                    /
                    $jumlahData,
                    2
                );

        } else {

            $detailRataIndikator[$i] = 0;

        }

    }

}


/* ==========================================================
   ANALISIS TRAINER
========================================================== */

$kekuatan = [];

$perluPerbaikan = [];

$prioritasPerbaikan = [];


if ($detailTrainer !== '') {

    foreach (
        $detailRataIndikator
        as
        $no => $nilai
    ) {

        if ($nilai >= 4.50) {

            $kekuatan[] = [

                'indikator' =>
                    $namaIndikator[$no],

                'nilai' =>
                    $nilai

            ];

        }


        if ($nilai < 4.00) {

            $perluPerbaikan[] = [

                'indikator' =>
                    $namaIndikator[$no],

                'nilai' =>
                    $nilai

            ];

        }


        if ($nilai < 3.50) {

            $prioritasPerbaikan[] = [

                'indikator' =>
                    $namaIndikator[$no],

                'nilai' =>
                    $nilai

            ];

        }

    }


    usort(
        $kekuatan,
        function ($a, $b) {

            return
                $b['nilai']
                <=>
                $a['nilai'];

        }
    );


    usort(
        $perluPerbaikan,
        function ($a, $b) {

            return
                $a['nilai']
                <=>
                $b['nilai'];

        }
    );


    usort(
        $prioritasPerbaikan,
        function ($a, $b) {

            return
                $a['nilai']
                <=>
                $b['nilai'];

        }
    );

}


/* ==========================================================
   DATA RUNDOWN
========================================================== */

$rundownData = [];

$rundownNamaBatch = '';


if ($rundownBatch > 0) {

    $stmtBatch = $pdo->prepare("
        SELECT
            nama_batch
        FROM evaluasi_batch
        WHERE id = ?
        LIMIT 1
    ");

    $stmtBatch->execute([
        $rundownBatch
    ]);

    $batchInfo =
        $stmtBatch->fetch(
            PDO::FETCH_ASSOC
        );


    if ($batchInfo) {

        $rundownNamaBatch =
            $batchInfo['nama_batch'];

    }


    $stmtRundown =
        $pdo->prepare("

            SELECT
                *
            FROM evaluasi_materi

            WHERE batch_id = ?
              AND aktif = 1

            ORDER BY

                day_ke ASC,

                tanggal ASC,

                jam_mulai ASC,

                id ASC

        ");


    $stmtRundown->execute([
        $rundownBatch
    ]);


    $rundownData =
        $stmtRundown->fetchAll(
            PDO::FETCH_ASSOC
        );

}

?>

<!DOCTYPE html>

<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<title>
Dashboard Evaluasi Trainer
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
    rel="stylesheet"
>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>


<style>

:root {

    --utama: #421a40;

    --gelap: #30132e;

    --soft: #f7f0f6;

    --border-soft: #ece3ea;
    --text-muted-2: #8b7d89;
    --sidebar-w: 250px;
    --radius-lg: 16px;
    --radius-md: 12px;
    --shadow-sm: 0 2px 8px rgba(66, 26, 64, .06);
    --shadow-md: 0 10px 28px rgba(66, 26, 64, .10);

}


* {

    font-family: 'Inter', Arial, Helvetica, sans-serif;
    box-sizing: border-box;

}


html, body {

    height: 100%;

}


body {

    background: #f2f0f4;
    color: #2c2130;
    -webkit-font-smoothing: antialiased;
    margin: 0;

}


a {

    text-decoration: none;

}


/* =========================================================
   APP SHELL
========================================================== */

.app-shell {

    display: flex;
    min-height: 100vh;

}


/* =========================================================
   SIDEBAR
========================================================== */

.sidebar {

    width: var(--sidebar-w);
    flex-shrink: 0;
    background: linear-gradient(180deg, var(--utama), var(--gelap));
    color: #fff;
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    z-index: 40;
    display: flex;
    flex-direction: column;
    transition: transform .25s ease;

}


.sidebar-brand {

    display: flex;
    align-items: center;
    gap: 10px;
    padding: 24px 22px;
    font-weight: 800;
    font-size: 1.05rem;
    letter-spacing: .2px;
    border-bottom: 1px solid rgba(255,255,255,.1);

}


.sidebar-brand .logo-dot {

    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: rgba(255,255,255,.14);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;

}


.sidebar-nav {

    padding: 18px 12px;
    flex: 1;
    overflow-y: auto;

}


.sidebar-section-label {

    text-transform: uppercase;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 1px;
    color: rgba(255,255,255,.45);
    padding: 14px 12px 6px;

}


.nav-item {

    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border-radius: 10px;
    color: rgba(255,255,255,.78);
    font-weight: 500;
    font-size: .92rem;
    margin-bottom: 3px;
    transition: background .15s ease, color .15s ease;

}


.nav-item i {

    font-size: 1.05rem;
    width: 20px;
    text-align: center;

}


.nav-item:hover {

    background: rgba(255,255,255,.08);
    color: #fff;

}


.nav-item.active {

    background: rgba(255,255,255,.16);
    color: #fff;
    font-weight: 600;
    box-shadow: inset 3px 0 0 #fff;

}


.sidebar-footer {

    padding: 16px 22px 22px;
    font-size: 11px;
    color: rgba(255,255,255,.4);
    border-top: 1px solid rgba(255,255,255,.1);

}


/* =========================================================
   MAIN AREA
========================================================== */

.main-area {

    margin-left: var(--sidebar-w);
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;

}


/* =========================================================
   TOPBAR
========================================================== */

.topbar {

    position: sticky;
    top: 0;
    z-index: 30;
    background: #fff;
    border-bottom: 1px solid var(--border-soft);
    padding: 14px 28px;
    display: flex;
    align-items: center;
    gap: 18px;
    box-shadow: 0 1px 0 rgba(0,0,0,.02);

}


.burger-btn {

    display: none;
    border: none;
    background: var(--soft);
    color: var(--utama);
    width: 38px;
    height: 38px;
    border-radius: 10px;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;

}


.topbar-title {

    font-weight: 700;
    font-size: 1.05rem;
    color: #2c2130;

}


.topbar-title small {

    display: block;
    font-weight: 500;
    font-size: .75rem;
    color: var(--text-muted-2);
    margin-top: 1px;

}


.topbar-spacer {

    flex: 1;

}


.topbar-actions {

    display: flex;
    align-items: center;
    gap: 6px;

}


.topbar-icon-btn {

    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6b5f68;
    font-size: 1.05rem;
    position: relative;
    transition: background .15s ease;

}


.topbar-icon-btn:hover {

    background: var(--soft);
    color: var(--utama);

}


.topbar-badge {

    position: absolute;
    top: 4px;
    right: 4px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #dc3545;
    border: 2px solid #fff;

}


.admin-chip {

    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 14px 6px 6px;
    border-radius: 30px;
    background: var(--soft);
    margin-left: 8px;
    cursor: default;

}


.admin-avatar {

    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: var(--utama);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: .85rem;

}


.admin-chip span {

    font-weight: 600;
    font-size: .87rem;
    color: #2c2130;

}


/* =========================================================
   CONTENT
========================================================== */

.content {

    padding: 26px 28px 60px;

}


/* =========================================================
   CARD
========================================================== */

.card-box {

    border: 1px solid var(--border-soft);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    background: #fff;
    transition: box-shadow .2s ease;

}


.card-box:hover {

    box-shadow: var(--shadow-md);

}


.card-box .card-body {

    padding: 1.75rem;

}


.title {

    color: var(--utama);
    font-weight: 700;
    letter-spacing: -.2px;

}


.section-eyebrow {

    text-transform: uppercase;
    letter-spacing: 1px;
    font-size: 11px;
    font-weight: 700;
    color: var(--text-muted-2);
    margin-bottom: 2px;

}


/* =========================================================
   BUTTONS
========================================================== */

.btn {

    border-radius: 10px;
    font-weight: 600;
    font-size: .9rem;

}


.btn-utama {

    background: var(--utama);
    color: #fff;
    border: none;
    box-shadow: 0 4px 12px rgba(66, 26, 64, .18);

}


.btn-utama:hover {

    background: var(--gelap);
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(66, 26, 64, .24);

}


.btn-utama:active {

    transform: translateY(0);

}


.btn-sm {

    border-radius: 8px;

}


/* =========================================================
   FORM CONTROLS
========================================================== */

.form-label {

    font-weight: 600;
    font-size: .82rem;
    color: #574054;
    margin-bottom: .35rem;

}


.form-select,
.form-control {

    border-radius: 10px;
    border: 1px solid #ddd3dc;
    padding: .55rem .8rem;
    font-size: .92rem;

}


.form-select:focus,
.form-control:focus {

    border-color: var(--utama);
    box-shadow: 0 0 0 .2rem rgba(66, 26, 64, .12);

}


/* =========================================================
   TABLE
========================================================== */

.table {

    font-size: .92rem;
    margin-bottom: 0;

}


.table thead {

    background: var(--utama);
    color: #fff;

}


.table thead th {

    font-weight: 600;
    font-size: .8rem;
    text-transform: uppercase;
    letter-spacing: .4px;
    border: none;
    padding: .9rem .75rem;
    vertical-align: middle;

}


.table tbody td {

    padding: .85rem .75rem;
    vertical-align: middle;
    border-color: var(--border-soft);

}


.table tbody tr {

    transition: background .15s ease;

}


.table-hover tbody tr:hover {

    background-color: var(--soft);

}


.badge-day {

    background: var(--utama);
    color: #fff;
    font-weight: 600;
    padding: .4em .75em;
    border-radius: 20px;

}


.badge-nilai {

    font-size: 13px;

}


.badge {

    font-weight: 600;
    padding: .45em .8em;
    border-radius: 20px;
    letter-spacing: .2px;

}


/* =========================================================
   STAT CARDS (KPI ROW)
========================================================== */

.kpi-row {

    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 22px;

}


.kpi-card {

    background: #fff;
    border: 1px solid var(--border-soft);
    border-radius: var(--radius-lg);
    padding: 20px 22px;
    box-shadow: var(--shadow-sm);
    transition: transform .2s ease, box-shadow .2s ease;
    position: relative;
    overflow: hidden;

}


.kpi-card:hover {

    transform: translateY(-3px);
    box-shadow: var(--shadow-md);

}


.kpi-card-head {

    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;

}


.kpi-label {

    font-size: .78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .6px;
    color: var(--text-muted-2);

}


.kpi-icon {

    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: var(--soft);
    color: var(--utama);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;

}


.kpi-value {

    font-size: 2rem;
    font-weight: 800;
    color: #241a22;
    letter-spacing: -.5px;
    line-height: 1;

}


.kpi-sub {

    margin-top: 10px;
    font-size: .82rem;
    color: var(--text-muted-2);
    font-weight: 500;

}


.kpi-sub strong {

    color: #2c2130;

}


.kpi-card.kpi-accent {

    background: linear-gradient(135deg, var(--utama), var(--gelap));
    color: #fff;

}


.kpi-card.kpi-accent .kpi-label {

    color: rgba(255,255,255,.7);

}


.kpi-card.kpi-accent .kpi-value {

    color: #fff;

}


.kpi-card.kpi-accent .kpi-sub {

    color: rgba(255,255,255,.75);

}


.kpi-card.kpi-accent .kpi-icon {

    background: rgba(255,255,255,.16);
    color: #fff;

}


.kpi-ring {

    width: 54px;
    height: 54px;

}


/* =========================================================
   MAIN GRID (chart + ranking)
========================================================== */

.main-grid {

    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 18px;
    margin-bottom: 22px;
    align-items: stretch;

}


.ranking-list {

    list-style: none;
    margin: 0;
    padding: 0;

}


.ranking-list li {

    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 4px;
    border-bottom: 1px solid var(--border-soft);

}


.ranking-list li:last-child {

    border-bottom: none;

}


.rank-badge {

    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: var(--soft);
    color: var(--utama);
    font-weight: 700;
    font-size: .78rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;

}


.ranking-list li:nth-child(1) .rank-badge {

    background: var(--utama);
    color: #fff;

}


.ranking-list li:nth-child(2) .rank-badge {

    background: #6d3569;
    color: #fff;

}


.ranking-list li:nth-child(3) .rank-badge {

    background: #8a5187;
    color: #fff;

}


.ranking-name {

    flex: 1;
    min-width: 0;

}


.ranking-name .rn-trainer {

    font-weight: 600;
    font-size: .88rem;
    color: #2c2130;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: block;

}


.ranking-name .rn-sub {

    font-size: .74rem;
    color: var(--text-muted-2);

}


.ranking-score {

    font-weight: 700;
    font-size: .88rem;
    color: var(--utama);
    flex-shrink: 0;

}


/* =========================================================
   DETAIL HEADER
========================================================== */

.detail-header {

    background: linear-gradient(135deg, #421a40, #6d3569);
    color: #fff;
    padding: 28px 30px;
    border-radius: var(--radius-lg);
    margin-bottom: 25px;
    box-shadow: var(--shadow-md);

}


.detail-header h3 {

    font-weight: 800;
    letter-spacing: -.3px;

}


.detail-header strong {

    font-weight: 700;
    opacity: .85;
    margin-right: 4px;

}


.detail-header .btn-light {

    font-weight: 600;
    border-radius: 10px;

}


/* =========================================================
   INDIKATOR
========================================================== */

.indikator-number {

    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: var(--utama);
    color: #fff;
    font-weight: 700;
    font-size: .85rem;

}


/* =========================================================
   ANALYSIS PANELS
========================================================== */

.analysis-good,
.analysis-warning,
.analysis-danger {

    padding: 20px;
    border-radius: var(--radius-md);
    height: 100%;

}


.analysis-good {

    border-left: 5px solid #198754;
    background: #f0fff5;

}


.analysis-warning {

    border-left: 5px solid #ffc107;
    background: #fffaf0;

}


.analysis-danger {

    border-left: 5px solid #dc3545;
    background: #fff5f5;

}


.analysis-good h5,
.analysis-warning h5,
.analysis-danger h5 {

    font-weight: 700;
    font-size: 1rem;
    margin-bottom: 14px;

}


.analysis-good ul,
.analysis-warning ul,
.analysis-danger ol {

    padding-left: 1.1rem;

}


.analysis-good li,
.analysis-warning li,
.analysis-danger li {

    font-size: .9rem;
    line-height: 1.45;

}


/* =========================================================
   COMMENT
========================================================== */

.comment-box {

    background: #fff;
    border: 1px solid var(--border-soft);
    border-left: 5px solid var(--utama);
    border-radius: var(--radius-md);
    padding: 18px 20px;
    margin-bottom: 14px;
    box-shadow: var(--shadow-sm);
    font-size: .92rem;
    line-height: 1.55;

}


/* =========================================================
   RUNDOWN
========================================================== */

.rundown-day {

    background: linear-gradient(135deg, #421a40, #6d3569);
    color: #fff;
    padding: 18px 22px;
    border-radius: 14px 14px 0 0;
    margin-top: 25px;
    box-shadow: var(--shadow-sm);

}


.rundown-day h4 {

    font-weight: 700;
    letter-spacing: -.2px;

}


.rundown-card {

    border-radius: 0 0 14px 14px;
    overflow: hidden;
    border: 1px solid var(--border-soft);
    border-top: none;
    box-shadow: var(--shadow-sm);

}


.rundown-time {

    white-space: nowrap;
    font-weight: 700;
    color: var(--utama);

}


/* =========================================================
   MISC
========================================================== */

.divider-label {

    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--text-muted-2);
    font-size: .75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin: 24px 0 18px;

}


.divider-label::after {

    content: '';
    flex: 1;
    height: 1px;
    background: var(--border-soft);

}


.alert {

    border-radius: 12px;
    border: none;
    font-size: .9rem;

}


/* =========================================================
   RESPONSIVE
========================================================== */

@media (max-width: 1200px) {

    .kpi-row {
        grid-template-columns: repeat(2, 1fr);
    }

    .main-grid {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 992px) {

    .sidebar {
        transform: translateX(-100%);
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .main-area {
        margin-left: 0;
    }

    .burger-btn {
        display: flex;
    }

}


@media (max-width: 576px) {

    .kpi-row {
        grid-template-columns: 1fr;
    }

    .content {
        padding: 18px 14px 40px;
    }

    .topbar {
        padding: 12px 16px;
    }

}


</style>

</head>


<body>


<div class="app-shell">


<!-- =========================================================
     SIDEBAR
========================================================== -->

<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">
        <span class="logo-dot"><i class="bi bi-mortarboard-fill"></i></span>
        <span>Evaluasi Trainer</span>
    </div>

    <nav class="sidebar-nav">

        <div class="sidebar-section-label">Menu</div>

        <a href="#top" class="nav-item active">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>

        <a href="input_rundown.php" class="nav-item">
            <i class="bi bi-calendar-plus"></i> Input Rundown
        </a>

        <a href="lihat_rundown.php" class="nav-item">
            <i class="bi bi-calendar-week"></i> Lihat Rundown
        </a>

        <a href="#filter-evaluasi" class="nav-item">
            <i class="bi bi-funnel"></i> Filter Evaluasi
        </a>

        <a href="#tabel-evaluasi" class="nav-item">
            <i class="bi bi-table"></i> Daftar Evaluasi
        </a>

        <?php if ($detailTrainer !== ''): ?>
        <a href="#detail-evaluasi" class="nav-item">
            <i class="bi bi-person-lines-fill"></i> Detail Trainer
        </a>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        &copy; <?= date('Y') ?> &middot; Panel Admin
    </div>

</aside>


<!-- =========================================================
     MAIN AREA
========================================================== -->

<div class="main-area">

<header class="topbar">

    <button class="burger-btn" id="burgerBtn" type="button">
        <i class="bi bi-list"></i>
    </button>

    <div class="topbar-title">
        Dashboard Evaluasi Trainer
        <small>Ringkasan performa trainer &amp; jadwal training</small>
    </div>

    <div class="topbar-spacer"></div>

    <div class="topbar-actions">

        <span class="topbar-icon-btn"><i class="bi bi-search"></i></span>
        <span class="topbar-icon-btn"><i class="bi bi-question-circle"></i></span>

        <span class="topbar-icon-btn">
            <i class="bi bi-bell"></i>
            <?php if ($totalResponden > 0): ?>
            <span class="topbar-badge"></span>
            <?php endif; ?>
        </span>

        <div class="admin-chip">
            <span class="admin-avatar">A</span>
            <span>Admin</span>
        </div>

    </div>

</header>

<main class="content" id="top">


<!-- =========================================================
     KPI ROW
========================================================== -->

<div class="kpi-row">

    <div class="kpi-card">
        <div class="kpi-card-head">
            <span class="kpi-label">Total Trainer</span>
            <span class="kpi-icon"><i class="bi bi-people-fill"></i></span>
        </div>
        <div class="kpi-value"><?= $totalTrainer ?></div>
        <div class="kpi-sub">Trainer aktif pada data saat ini</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-card-head">
            <span class="kpi-label">Total Responden</span>
            <span class="kpi-icon"><i class="bi bi-clipboard-data-fill"></i></span>
        </div>
        <div class="kpi-value"><?= $totalEvaluasi ?></div>
        <div class="kpi-sub">Evaluasi yang telah masuk</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-card-head">
            <span class="kpi-label">Rata-rata Nilai</span>
            <span class="kpi-icon"><i class="bi bi-star-fill"></i></span>
        </div>
        <div class="kpi-value"><?= number_format($rataSemua, 2) ?><span style="font-size:1rem;font-weight:600;color:var(--text-muted-2);">/5</span></div>
        <?php $statusSemua = statusNilai($rataSemua); ?>
        <div class="kpi-sub">
            Status:
            <strong class="text-<?= $statusSemua['class'] ?>">
                <?= $statusSemua['label'] ?>
            </strong>
        </div>
    </div>

    <div class="kpi-card kpi-accent">
        <div class="kpi-card-head">
            <span class="kpi-label">Skor Keseluruhan</span>
            <span class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></span>
        </div>
        <div class="kpi-value"><?= $skorPersen ?>%</div>
        <div class="kpi-sub">Berdasarkan rata-rata seluruh evaluasi</div>
    </div>

</div>


<!-- =========================================================
     CHART + RANKING TRAINER
========================================================== -->

<div class="main-grid">

    <div class="card-box">
        <div class="card-body">

            <div class="section-eyebrow">Performa</div>
            <h5 class="title mb-4">Rata-rata Nilai per Trainer</h5>

            <?php if (empty($trainerRanking)): ?>

                <div class="text-center text-muted py-5">
                    Belum ada data evaluasi untuk ditampilkan.
                </div>

            <?php else: ?>

                <canvas id="chartTrainer" height="110"></canvas>

            <?php endif; ?>

        </div>
    </div>

    <div class="card-box">
        <div class="card-body">

            <div class="section-eyebrow">Peringkat</div>
            <h5 class="title mb-3">Ranking Trainer</h5>

            <?php if (empty($trainerRanking)): ?>

                <div class="text-center text-muted py-5">
                    Belum ada data.
                </div>

            <?php else: ?>

            <ul class="ranking-list">

                <?php foreach (array_slice($trainerRanking, 0, 7) as $idx => $tr): ?>

                <li>
                    <span class="rank-badge"><?= $idx + 1 ?></span>
                    <span class="ranking-name">
                        <span class="rn-trainer"><?= e($tr['trainer']) ?></span>
                        <span class="rn-sub"><?= $tr['responden'] ?> responden</span>
                    </span>
                    <span class="ranking-score"><?= number_format($tr['rata'], 2) ?></span>
                </li>

                <?php endforeach; ?>

            </ul>

            <?php endif; ?>

        </div>
    </div>

</div>


<!-- =========================================================
     PILIH RUNDOWN BATCH
========================================================== -->

<div class="card card-box mb-4" id="rundown-view">

<div class="card-body">

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">




</div>


<div class="col-md-2">


</div>

</form>

</div>

</div>


<!-- =========================================================
     TAMPILAN RUNDOWN
========================================================== -->

<?php if($rundownBatch > 0): ?>


<div class="card card-box mb-4">

<div class="card-body">

<div class="section-eyebrow">Jadwal Kegiatan</div>
<h3 class="title mb-2">

    Rundown Training

</h3>

<h6 class="text-muted mb-4">

    <?= e($rundownNamaBatch) ?>

</h6>


<?php if(empty($rundownData)): ?>

<div class="alert alert-warning">

    Belum ada rundown untuk batch ini.

</div>

<?php else: ?>


<?php

$currentDay = null;

$nomor = 0;

?>


<?php foreach($rundownData as $r): ?>


<?php if($currentDay !== $r['day_ke']): ?>


<?php if($currentDay !== null): ?>

                </tbody>

            </table>

        </div>

    </div>

<?php endif; ?>


<?php

$currentDay = $r['day_ke'];

$nomor = 0;

?>


<div class="rundown-day">

    <h4 class="mb-1">

        Day <?= e($r['day_ke']) ?>

    </h4>

    <?php if(!empty($r['tanggal'])): ?>

    <div>

        <i class="bi bi-calendar-event me-1"></i><?= date(
            'd F Y',
            strtotime($r['tanggal'])
        ) ?>

    </div>

    <?php endif; ?>

</div>


<div class="rundown-card card mb-3">

<div class="table-responsive">

<table class="table table-bordered table-hover mb-0 align-middle">

<thead>

<tr>

<th width="60">

    No

</th>

<th width="150">

    Waktu

</th>

<th>

    Materi / Kegiatan

</th>

<th width="230">

    Pemateri

</th>

<th width="120">

    Jenis

</th>

<th width="130">

    Aksi

</th>

</tr>

</thead>

<tbody>


<?php endif; ?>


<?php

$nomor++;

$tipeInfo =
    namaTipe(
        $r['tipe']
    );

?>


<tr>

<td class="text-center">

    <?= $nomor ?>

</td>


<td class="rundown-time text-center">

<?php if(
    !empty($r['jam_mulai'])
    &&
    !empty($r['jam_selesai'])
): ?>

<?= date(
    'H:i',
    strtotime($r['jam_mulai'])
) ?>

&ndash;

<?= date(
    'H:i',
    strtotime($r['jam_selesai'])
) ?>

<?php else: ?>

-

<?php endif; ?>

</td>


<td>

    <strong>

        <?= e($r['materi']) ?>

    </strong>

</td>


<td>

    <?= $r['trainer'] !== ''
        ? e($r['trainer'])
        : '-'
    ?>

</td>


<td class="text-center">

<span class="badge text-bg-<?= e($tipeInfo['class']) ?>">

    <?= e($tipeInfo['label']) ?>

</span>

</td>


<td class="text-center">

<a
    href="hapus_rundown.php?id=<?= $r['id'] ?>&batch=<?= $rundownBatch ?>"
    class="btn btn-sm btn-danger"
    onclick="return confirm('Yakin ingin menghapus rundown ini?')"
>

    Hapus

</a>

</td>

</tr>


<?php endforeach; ?>


<?php if($currentDay !== null): ?>

        </tbody>

    </table>

</div>

</div>

<?php endif; ?>


<?php endif; ?>


</div>

</div>

<?php endif; ?>


<!-- =========================================================
     FILTER EVALUASI
========================================================== -->

<div class="card card-box mb-4" id="filter-evaluasi">

<div class="card-body">

<div class="section-eyebrow">Pencarian</div>
<h5 class="title mb-3">

    Filter Data Evaluasi

</h5>


<form
    method="GET"
    class="row g-3"
>


<div class="col-md-4">

<label class="form-label">

    Batch

</label>

<select
    name="batch"
    class="form-select"
>

<option value="">

    Semua Batch

</option>

<?php foreach($batchList as $b): ?>

<option
    value="<?= $b['id'] ?>"
    <?= $batch == $b['id'] ? 'selected' : '' ?>
>

    <?= e($b['nama_batch']) ?>

</option>

<?php endforeach; ?>

</select>

</div>


<div class="col-md-2">

<label class="form-label">

    Day

</label>

<select
    name="day"
    class="form-select"
>

<option value="">

    Semua

</option>

<?php for($i = 1; $i <= 8; $i++): ?>

<option
    value="<?= $i ?>"
    <?= $day == $i ? 'selected' : '' ?>
>

    Day <?= $i ?>

</option>

<?php endfor; ?>

</select>

</div>


<div class="col-md-4">

<label class="form-label">

    Trainer

</label>

<select
    name="trainer"
    class="form-select"
>

<option value="">

    Semua Trainer

</option>

<?php foreach($trainerList as $t): ?>

<option
    value="<?= e($t['trainer']) ?>"
    <?= $trainer == $t['trainer'] ? 'selected' : '' ?>
>

    <?= e($t['trainer']) ?>

</option>

<?php endforeach; ?>

</select>

</div>


<div class="col-md-2 d-grid">

<label class="form-label">

    &nbsp;

</label>

<button
    class="btn btn-utama"
>

    <i class="bi bi-funnel me-1"></i> Filter

</button>

</div>

</form>

</div>

</div>


<!-- =========================================================
     TABEL EVALUASI
========================================================== -->

<div class="card card-box" id="tabel-evaluasi">

<div class="card-body">


<div class="d-flex justify-content-between align-items-center mb-3">

<div>
<div class="section-eyebrow">Rekapitulasi</div>
<h5 class="title m-0">

    Daftar Evaluasi Trainer

</h5>
</div>


<span class="badge text-bg-secondary">

    <?= count($data) ?> Data

</span>

</div>


<div class="table-responsive">

<table class="table table-bordered table-hover align-middle">

<thead>

<tr>

<th>No</th>

<th>Trainer</th>

<th>Batch</th>

<th>Hari</th>

<th>Materi</th>

<th>Responden</th>

<th>Total Nilai</th>

<th>Rata-rata</th>

<th>Update</th>

<th>Aksi</th>

</tr>

</thead>

<tbody>


<?php if(empty($data)): ?>

<tr>

<td
    colspan="10"
    class="text-center py-4"
>

    Belum ada data evaluasi.

</td>

</tr>

<?php endif; ?>


<?php foreach($data as $i => $d): ?>

<tr>

<td class="text-center">

    <?= $i + 1 ?>

</td>


<td>

<strong>

    <?= e($d['trainer']) ?>

</strong>

</td>


<td>

    <?= e(
        $d['nama_batch']
        ?? '-'
    ) ?>

</td>


<td class="text-center">

<span class="badge badge-day">

    Day <?= e($d['day_ke']) ?>

</span>

</td>


<td>

    <?= e(
        $d['materi']
        ?? '-'
    ) ?>

</td>


<td class="text-center">

    <?= $d['total_responden'] ?>

</td>


<td class="text-center">

    <?= number_format(
        $d['total_nilai'],
        2
    ) ?>

</td>


<td class="text-center">

<?php

$status =
    statusNilai(
        $d['rata_nilai']
    );

?>

<span class="badge text-bg-<?= $status['class'] ?>">

<?= number_format(
    $d['rata_nilai'],
    2
) ?>/5

</span>

</td>


<td>

<?= !empty($d['terakhir'])

? date(
    'd/m/Y H:i',
    strtotime($d['terakhir'])
)

: '-'

?>

</td>


<td class="text-center">

<a
href="admin_evaluasi.php?batch=<?= urlencode($batch) ?>&day=<?= urlencode($day) ?>&trainer=<?= urlencode($trainer) ?>&detail_trainer=<?= urlencode($d['trainer']) ?>&detail_batch=<?= urlencode($d['batch_id']) ?>&detail_day=<?= urlencode($d['day_ke']) ?>&detail_materi=<?= urlencode($d['materi']) ?>#detail-evaluasi"

class="btn btn-sm btn-utama"
>

Detail

</a>

</td>

</tr>

<?php endforeach; ?>


</tbody>

</table>

</div>

</div>

</div>


<!-- =========================================================
     DETAIL EVALUASI
========================================================== -->

<?php if($detailTrainer !== ''): ?>


<div
    id="detail-evaluasi"
    class="mt-4"
>


<div class="detail-header">

<div
class="
d-flex
justify-content-between
align-items-center
flex-wrap
gap-3
"
>

<div>

<h3 class="mb-2">

    Detail Evaluasi Trainer

</h3>

<div>

<strong>Trainer:</strong>

<?= e($detailTrainer) ?>

</div>


<?php if($detailDay !== ''): ?>

<div>

<strong>Hari:</strong>

Day <?= e($detailDay) ?>

</div>

<?php endif; ?>


<?php if($detailMateri !== ''): ?>

<div>

<strong>Materi:</strong>

<?= e($detailMateri) ?>

</div>

<?php endif; ?>

</div>


<a
href="admin_evaluasi.php"
class="btn btn-light"
>

    <i class="bi bi-x-lg me-1"></i> Tutup Detail

</a>

</div>

</div>


<!-- STATISTIK DETAIL -->

<div class="row g-3 mb-4">


<div class="col-md-4">

<div class="stat">

<small>

    Jumlah Responden

</small>

<h3>

    <?= $detailJumlahResponden ?>

</h3>

</div>

</div>


<div class="col-md-4">

<div class="stat">

<small>

    Total Nilai

</small>

<h3>

<?= number_format(
    $detailTotalNilai,
    2
) ?>

</h3>

</div>

</div>


<div class="col-md-4">

<div class="stat">

<small>

    Rata-rata Penilaian

</small>

<h3>

<?= number_format(
    $detailRataOverall,
    2
) ?>/5

</h3>

</div>

</div>

</div>


<!-- NILAI INDIKATOR -->

<div class="card card-box mb-4">

<div class="card-body">

<div class="section-eyebrow">Skor Terperinci</div>
<h5 class="title mb-4">

    Rata-rata Penilaian per Indikator

</h5>


<div class="table-responsive">

<table class="table table-bordered align-middle">

<thead>

<tr>

<th width="80">

    No

</th>

<th>

    Indikator Penilaian

</th>

<th width="150">

    Nilai

</th>

<th width="180">

    Status

</th>

</tr>

</thead>

<tbody>


<?php foreach(
    $namaIndikator
    as
    $no => $nama
): ?>


<?php

$status =
    statusNilai(
        $detailRataIndikator[$no]
        ?? 0
    );

?>


<tr>

<td class="text-center">

<span class="indikator-number">

    <?= $no ?>

</span>

</td>


<td>

<?= e($nama) ?>

</td>


<td class="text-center">

<strong>

<?= number_format(
    $detailRataIndikator[$no]
    ?? 0,
    2
) ?>/5

</strong>

</td>


<td class="text-center">

<span
class="
badge
text-bg-<?= $status['class'] ?>
"
>

<?= $status['label'] ?>

</span>

</td>

</tr>

<?php endforeach; ?>


<tr class="table-light">

<td colspan="2">

<strong>

    TOTAL RATA-RATA KESELURUHAN

</strong>

</td>


<td class="text-center">

<strong>

<?= number_format(
    $detailRataOverall,
    2
) ?>/5

</strong>

</td>


<td>

<?php

$statusOverall =
    statusNilai(
        $detailRataOverall
    );

?>

<span
class="
badge
text-bg-<?= $statusOverall['class'] ?>
"
>

<?= $statusOverall['label'] ?>

</span>

</td>

</tr>

</tbody>

</table>

</div>

</div>

</div>


<!-- ANALISIS -->

<div class="card card-box mb-4">

<div class="card-body">

<div class="section-eyebrow">Insight</div>
<h4 class="title mb-4">

    Analisis Kinerja Trainer

</h4>


<div class="row g-4">


<div class="col-md-4">

<div class="analysis-good">

<h5>

    <i class="bi bi-hand-thumbs-up-fill me-1"></i> Kekuatan Trainer

</h5>


<?php if(count($kekuatan) > 0): ?>

<ul class="mb-0">

<?php foreach($kekuatan as $item): ?>

<li class="mb-2">

<?= e(
    $item['indikator']
) ?>

<br>

<strong>

Nilai:

<?= number_format(
    $item['nilai'],
    2
) ?>/5

</strong>

</li>

<?php endforeach; ?>

</ul>

<?php else: ?>

<div class="text-muted">

Belum ada indikator dengan nilai ≥ 4.50.

</div>

<?php endif; ?>

</div>

</div>


<div class="col-md-4">

<div class="analysis-warning">

<h5>

    <i class="bi bi-exclamation-triangle-fill me-1"></i> Perlu Ditingkatkan

</h5>


<?php if(count($perluPerbaikan) > 0): ?>

<ul class="mb-0">

<?php foreach($perluPerbaikan as $item): ?>

<li class="mb-2">

<?= e(
    $item['indikator']
) ?>

<br>

<strong>

Nilai:

<?= number_format(
    $item['nilai'],
    2
) ?>/5

</strong>

</li>

<?php endforeach; ?>

</ul>

<?php else: ?>

<div class="text-muted">

Tidak ada indikator di bawah 4.00.

</div>

<?php endif; ?>

</div>

</div>


<div class="col-md-4">

<div class="analysis-danger">

<h5>

    <i class="bi bi-exclamation-octagon-fill me-1"></i> Prioritas Perbaikan

</h5>


<?php if(count($prioritasPerbaikan) > 0): ?>

<ol class="mb-0">

<?php foreach($prioritasPerbaikan as $item): ?>

<li class="mb-2">

<?= e(
    $item['indikator']
) ?>

<br>

<strong>

Nilai:

<?= number_format(
    $item['nilai'],
    2
) ?>/5

</strong>

</li>

<?php endforeach; ?>

</ol>

<?php else: ?>

<div class="text-muted">

Tidak ada indikator di bawah 3.50.

</div>

<?php endif; ?>

</div>

</div>

</div>

</div>

</div>


<!-- KOMENTAR -->

<div class="card card-box mb-4">

<div class="card-body">

<div class="section-eyebrow">Umpan Balik</div>
<h4 class="title mb-4">

    Komentar & Saran Peserta

</h4>


<?php $adaKomentar = false; ?>


<?php foreach($detailData as $row): ?>


<?php

/*
 * Mendukung struktur lama:
 * catatan
 *
 * Dan struktur baru:
 * catatan_trainer
 */

$catatanTrainer =
    trim(
        $row['catatan_trainer']
        ??
        $row['catatan']
        ??
        ''
    );

?>


<?php if($catatanTrainer === ''): ?>

<?php continue; ?>

<?php endif; ?>


<?php $adaKomentar = true; ?>


<div class="comment-box">

<div
class="
d-flex
justify-content-between
align-items-center
mb-2
"
>

<span class="badge badge-day">

Day <?= e($row['day_ke']) ?>

</span>


<small class="text-muted">

<?= !empty($row['created_at'])

? date(
    'd/m/Y H:i',
    strtotime($row['created_at'])
)

: '-'

?>

</small>

</div>


<?= nl2br(
    e($catatanTrainer)
) ?>

</div>


<?php endforeach; ?>


<?php if(!$adaKomentar): ?>

<div class="text-center text-muted py-4">

    Belum ada komentar atau saran dari peserta.

</div>

<?php endif; ?>


</div>

</div>


</div>

<?php endif; ?>


</main>

</div>

</div>


<script>

    // Toggle sidebar on mobile
    (function () {
        var burger = document.getElementById('burgerBtn');
        var sidebar = document.getElementById('sidebar');

        if (burger && sidebar) {
            burger.addEventListener('click', function () {
                sidebar.classList.toggle('open');
            });
        }
    })();

    // Highlight active sidebar item based on scroll position
    (function () {
        var sections = ['top', 'rundown-view', 'filter-evaluasi', 'tabel-evaluasi', 'detail-evaluasi'];
        var navItems = document.querySelectorAll('.sidebar .nav-item');

        window.addEventListener('scroll', function () {
            var current = 'top';

            sections.forEach(function (id) {
                var el = document.getElementById(id);
                if (el && window.scrollY + 120 >= el.offsetTop) {
                    current = id;
                }
            });

            navItems.forEach(function (item) {
                item.classList.remove('active');
                if (item.getAttribute('href') === '#' + current) {
                    item.classList.add('active');
                }
            });
        });
    })();

    // Chart: rata-rata nilai per trainer
    <?php if (!empty($trainerRanking)): ?>
    (function () {
        var ctx = document.getElementById('chartTrainer');
        if (!ctx) return;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column(array_slice($trainerRanking, 0, 10), 'trainer')) ?>,
                datasets: [{
                    label: 'Rata-rata Nilai',
                    data: <?= json_encode(array_column(array_slice($trainerRanking, 0, 10), 'rata')) ?>,
                    backgroundColor: '#421a40',
                    borderRadius: 6,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5,
                        grid: { color: '#ece3ea' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    })();
    <?php endif; ?>

</script>


</body>

</html>