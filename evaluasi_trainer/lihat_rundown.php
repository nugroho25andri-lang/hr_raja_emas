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


/* ==========================================================
   FILTER
========================================================== */

$batch_id = (int)($_GET['batch_id'] ?? 0);
$day_ke   = (int)($_GET['day_ke'] ?? 0);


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
   QUERY RUNDOWN
   TRAINER DIAMBIL DARI evaluasi_rundown_trainer
========================================================== */

$sql = "
    SELECT

        r.id,
        r.batch_id,
        r.day_ke,
        r.tanggal,
        r.tipe,
        r.jam_mulai,
        r.jam_selesai,
        r.materi,

        b.nama_batch,

        GROUP_CONCAT(
            DISTINCT rt.trainer
            ORDER BY rt.id
            SEPARATOR ', '
        ) AS daftar_trainer

    FROM evaluasi_rundown r

    INNER JOIN evaluasi_batch b
        ON b.id = r.batch_id

    LEFT JOIN evaluasi_rundown_trainer rt
        ON rt.rundown_id = r.id

    WHERE 1=1
";


$params = [];


/* ==========================================================
   FILTER BATCH
========================================================== */

if ($batch_id > 0) {

    $sql .= "
        AND r.batch_id = ?
    ";

    $params[] = $batch_id;
}


/* ==========================================================
   FILTER DAY
========================================================== */

if ($day_ke > 0) {

    $sql .= "
        AND r.day_ke = ?
    ";

    $params[] = $day_ke;
}


/* ==========================================================
   GROUP
========================================================== */

$sql .= "

    GROUP BY

        r.id,
        r.batch_id,
        r.day_ke,
        r.tanggal,
        r.tipe,
        r.jam_mulai,
        r.jam_selesai,
        r.materi,
        b.nama_batch

    ORDER BY

        r.day_ke ASC,
        r.tanggal ASC,
        r.jam_mulai ASC,
        r.id ASC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$rundownList = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ==========================================================
   LABEL TIPE
========================================================== */

$tipeLabel = [

    'materi'  => 'Materi Training',

    'opening' => 'Opening',

    'break'   => 'Istirahat',

    'isoma'    => 'Isoma',

    'test'    => 'Test',

    'closing' => 'Penutupan',

    'lainnya' => 'Lainnya'

];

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
    Lihat Rundown Training
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
    rel="stylesheet"
>


<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>


<style>

:root {

    --utama: #421a40;

    --gelap: #30132e;

    --soft: #f7f0f6;

    --border: #ece3ea;

}


* {

    box-sizing: border-box;

    font-family:
        'Inter',
        Arial,
        sans-serif;

}


body {

    margin: 0;

    background: #f5f3f6;

    color: #2c2130;

}


.app {

    min-height: 100vh;

}


/* ==========================================================
   SIDEBAR
========================================================== */

.sidebar {

    position: fixed;

    left: 0;

    top: 0;

    bottom: 0;

    width: 250px;

    background:
        linear-gradient(
            180deg,
            var(--utama),
            var(--gelap)
        );

    color: #fff;

    padding: 20px 12px;

}


.brand {

    padding: 10px;

    font-size: 18px;

    font-weight: 800;

    margin-bottom: 25px;

}


.menu-title {

    color:
        rgba(255,255,255,.45);

    font-size: 10px;

    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 1px;

    padding: 10px 12px;

}


.nav-link-custom {

    display: flex;

    align-items: center;

    gap: 10px;

    color:
        rgba(255,255,255,.75);

    padding: 11px 14px;

    border-radius: 10px;

    margin-bottom: 4px;

    text-decoration: none;

}


.nav-link-custom:hover,
.nav-link-custom.active {

    color: #fff;

    background:
        rgba(255,255,255,.14);

}


/* ==========================================================
   MAIN
========================================================== */

.main {

    margin-left: 250px;

}


.topbar {

    background: #fff;

    border-bottom:
        1px solid var(--border);

    padding: 18px 28px;

}


.content {

    padding: 28px;

}


/* ==========================================================
   CARD
========================================================== */

.card-box {

    background: #fff;

    border:
        1px solid var(--border);

    border-radius: 16px;

    box-shadow:
        0 4px 15px
        rgba(66,26,64,.06);

}


/* ==========================================================
   FILTER
========================================================== */

.filter-box {

    padding: 20px;

}


/* ==========================================================
   TABLE
========================================================== */

.table thead th {

    background: var(--soft);

    color: var(--utama);

    font-size: 12px;

    text-transform: uppercase;

    letter-spacing: .4px;

    white-space: nowrap;

}


.table td {

    vertical-align: middle;

}


/* ==========================================================
   BADGE DAY
========================================================== */

.day-badge {

    display: inline-block;

    background: var(--soft);

    color: var(--utama);

    padding: 5px 9px;

    border-radius: 8px;

    font-weight: 700;

    font-size: 12px;

    white-space: nowrap;

}


/* ==========================================================
   BADGE TYPE
========================================================== */

.type-badge {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    background: #f3eef3;

    color: var(--utama);

    font-size: 11px;

    font-weight: 600;

    white-space: nowrap;

}


/* ==========================================================
   TIME
========================================================== */

.time {

    font-weight: 700;

    color: var(--utama);

    white-space: nowrap;

}


/* ==========================================================
   TRAINER
========================================================== */

.trainer-list {

    display: flex;

    flex-wrap: wrap;

    gap: 5px;

}


.trainer-badge {

    display: inline-flex;

    align-items: center;

    gap: 5px;

    padding: 6px 9px;

    border-radius: 8px;

    background: #f7f0f6;

    color: var(--utama);

    border: 1px solid #eaddea;

    font-size: 12px;

    font-weight: 600;

    white-space: nowrap;

}


.trainer-badge i {

    font-size: 11px;

}


/* ==========================================================
   EMPTY
========================================================== */

.empty {

    padding: 50px;

    text-align: center;

    color: #8b7d89;

}


/* ==========================================================
   MOBILE
========================================================== */

@media(max-width: 992px) {

    .sidebar {

        display: none;

    }


    .main {

        margin-left: 0;

    }


    .content {

        padding: 16px;

    }

}

</style>

</head>


<body>


<div class="app">


<!-- ========================================================
     SIDEBAR
========================================================= -->

<aside class="sidebar">


    <div class="brand">

        <i class="bi bi-mortarboard-fill me-2"></i>

        Evaluasi Trainer

    </div>


    <div class="menu-title">

        Menu

    </div>


    <a
        href="admin_evaluasi.php"
        class="nav-link-custom"
    >

        <i class="bi bi-grid-1x2-fill"></i>

        Dashboard

    </a>


    <a
        href="input_rundown.php"
        class="nav-link-custom"
    >

        <i class="bi bi-calendar-plus"></i>

        Input Rundown

    </a>


    <a
        href="lihat_rundown.php"
        class="nav-link-custom active"
    >

        <i class="bi bi-calendar-week"></i>

        Lihat Rundown

    </a>


    <a
        href="admin_evaluasi.php#filter-evaluasi"
        class="nav-link-custom"
    >

        <i class="bi bi-funnel"></i>

        Filter Evaluasi

    </a>


    <a
        href="admin_evaluasi.php#tabel-evaluasi"
        class="nav-link-custom"
    >

        <i class="bi bi-table"></i>

        Daftar Evaluasi

    </a>


</aside>



<!-- ========================================================
     MAIN
========================================================= -->

<div class="main">


<header class="topbar">

    <strong>

        <i class="bi bi-calendar-week me-2"></i>

        Lihat Rundown Training

    </strong>

</header>



<main class="content">


<!-- ========================================================
     HEADER
========================================================= -->

<div
    class="d-flex
           justify-content-between
           align-items-center
           mb-4"
>


    <div>

        <h3
            class="fw-bold mb-1"
            style="color:#421a40"
        >

            Rundown Training

        </h3>


        <div class="text-muted">

            Daftar jadwal kegiatan training

        </div>

    </div>



    <a
        href="input_rundown.php"
        class="btn"
        style="
            background:#421a40;
            color:#fff;
        "
    >

        <i class="bi bi-plus-lg me-1"></i>

        Tambah Rundown

    </a>


</div>



<!-- ========================================================
     FILTER
========================================================= -->

<div class="card-box filter-box mb-4">


<form
    method="GET"
    class="row g-3"
>


<div class="col-md-5">


<label class="form-label fw-semibold">

    Batch

</label>


<select
    name="batch_id"
    class="form-select"
>


<option value="0">

    Semua Batch

</option>


<?php foreach (
    $batchList
    as $batch
): ?>


<option
    value="<?= (int)$batch['id'] ?>"
    <?= $batch_id == $batch['id']
        ? 'selected'
        : '' ?>
>


    <?= e(
        $batch['nama_batch']
    ) ?>


</option>


<?php endforeach; ?>


</select>


</div>



<div class="col-md-3">


<label class="form-label fw-semibold">

    Day

</label>


<select
    name="day_ke"
    class="form-select"
>


<option value="0">

    Semua Day

</option>


<?php for (
    $i = 1;
    $i <= 8;
    $i++
): ?>


<option
    value="<?= $i ?>"
    <?= $day_ke == $i
        ? 'selected'
        : '' ?>
>


    Day <?= $i ?>


</option>


<?php endfor; ?>


</select>


</div>



<div
    class="col-md-4
           d-flex
           align-items-end
           gap-2"
>


<button
    type="submit"
    class="btn"
    style="
        background:#421a40;
        color:#fff;
    "
>


    <i class="bi bi-search me-1"></i>

    Tampilkan


</button>



<a
    href="lihat_rundown.php"
    class="btn btn-outline-secondary"
>


    Reset


</a>


</div>


</form>


</div>



<!-- ========================================================
     TABLE
========================================================= -->

<div class="card-box">


<div class="table-responsive">


<table
    class="table
           table-hover
           mb-0
           align-middle"
>


<thead>


<tr>

    <th>No</th>

    <th>Batch</th>

    <th>Day</th>

    <th>Tanggal</th>

    <th>Waktu</th>

    <th>Jenis</th>

    <th>Materi / Kegiatan</th>

    <th>Pemateri</th>

</tr>


</thead>



<tbody>


<?php if (
    empty($rundownList)
): ?>


<tr>


<td
    colspan="8"
    class="empty"
>


    <i
        class="bi bi-calendar-x"
        style="font-size:35px"
    ></i>


    <div class="mt-2">

        Belum ada data rundown.

    </div>


</td>


</tr>


<?php else: ?>



<?php foreach (
    $rundownList
    as $index => $r
): ?>


<tr>


<!-- NO -->

<td>

    <?= $index + 1 ?>

</td>



<!-- BATCH -->

<td>

    <strong>

        <?= e(
            $r['nama_batch']
        ) ?>

    </strong>

</td>



<!-- DAY -->

<td>

    <span class="day-badge">

        Day <?= (int)$r['day_ke'] ?>

    </span>

</td>



<!-- TANGGAL -->

<td>

    <?= date(
        'd/m/Y',
        strtotime(
            $r['tanggal']
        )
    ) ?>

</td>



<!-- WAKTU -->

<td class="time">

    <?= e(
        substr(
            $r['jam_mulai'],
            0,
            5
        )
    ) ?>

    -

    <?= e(
        substr(
            $r['jam_selesai'],
            0,
            5
        )
    ) ?>

</td>



<!-- TIPE -->

<td>

    <span class="type-badge">

        <?= e(
            $tipeLabel[
                $r['tipe']
            ]
            ??
            ucfirst(
                $r['tipe']
            )
        ) ?>

    </span>

</td>



<!-- MATERI -->

<td>

    <?= e(
        $r['materi']
    ) ?>

</td>



<!-- TRAINER -->

<td>


<?php

$trainerString =
    trim(
        (string)(
            $r['daftar_trainer']
            ?? ''
        )
    );

?>


<?php if (
    $trainerString === ''
): ?>


    <span class="text-muted">

        -

    </span>


<?php else: ?>


    <div class="trainer-list">


        <?php

        $trainers =
            array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        $trainerString
                    )
                )
            );

        ?>


        <?php foreach (
            $trainers
            as $trainer
        ): ?>


            <span
                class="trainer-badge"
            >

                <i
                    class="bi bi-person-fill"
                ></i>

                <?= e(
                    $trainer
                ) ?>

            </span>


        <?php endforeach; ?>


    </div>


<?php endif; ?>


</td>


</tr>


<?php endforeach; ?>


<?php endif; ?>


</tbody>


</table>


</div>


</div>



</main>


</div>


</div>


</body>

</html>