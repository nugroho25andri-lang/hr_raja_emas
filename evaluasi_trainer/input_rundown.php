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

$batchTerpilih = (int)($_GET['batch_id'] ?? 0);


/* ==========================================================
   HASIL IMPORT
========================================================== */

$importBerhasil = isset($_GET['imported'])
    ? (int)$_GET['imported']
    : 0;

$importGagal = isset($_GET['failed'])
    ? (int)$_GET['failed']
    : 0;

$importError = $_GET['import_error'] ?? '';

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
    Input Rundown Training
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

    --shadow-sm:
        0 2px 8px rgba(66, 26, 64, .06);

    --shadow-md:
        0 10px 28px rgba(66, 26, 64, .10);
}


* {
    font-family:
        'Inter',
        Arial,
        Helvetica,
        sans-serif;

    box-sizing: border-box;
}


html,
body {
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


/* ==========================================================
   APP SHELL
========================================================== */

.app-shell {

    display: flex;

    min-height: 100vh;
}


/* ==========================================================
   SIDEBAR
========================================================== */

.sidebar {

    width: var(--sidebar-w);

    flex-shrink: 0;

    background:
        linear-gradient(
            180deg,
            var(--utama),
            var(--gelap)
        );

    color: #fff;

    position: fixed;

    top: 0;
    left: 0;
    bottom: 0;

    z-index: 40;

    display: flex;

    flex-direction: column;

    transition:
        transform .25s ease;
}


.sidebar-brand {

    display: flex;

    align-items: center;

    gap: 10px;

    padding: 24px 22px;

    font-weight: 800;

    font-size: 1.05rem;

    letter-spacing: .2px;

    border-bottom:
        1px solid rgba(255,255,255,.1);
}


.sidebar-brand .logo-dot {

    width: 34px;
    height: 34px;

    border-radius: 10px;

    background:
        rgba(255,255,255,.14);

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

    color:
        rgba(255,255,255,.45);

    padding:
        14px 12px 6px;
}


.nav-item {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 11px 14px;

    border-radius: 10px;

    color:
        rgba(255,255,255,.78);

    font-weight: 500;

    font-size: .92rem;

    margin-bottom: 3px;

    transition:
        background .15s ease,
        color .15s ease;
}


.nav-item i {

    font-size: 1.05rem;

    width: 20px;

    text-align: center;
}


.nav-item:hover {

    background:
        rgba(255,255,255,.08);

    color: #fff;
}


.nav-item.active {

    background:
        rgba(255,255,255,.16);

    color: #fff;

    font-weight: 600;

    box-shadow:
        inset 3px 0 0 #fff;
}


.sidebar-footer {

    padding:
        16px 22px 22px;

    font-size: 11px;

    color:
        rgba(255,255,255,.4);

    border-top:
        1px solid rgba(255,255,255,.1);
}


/* ==========================================================
   MAIN
========================================================== */

.main-area {

    margin-left: var(--sidebar-w);

    flex: 1;

    min-width: 0;

    display: flex;

    flex-direction: column;
}


/* ==========================================================
   TOPBAR
========================================================== */

.topbar {

    position: sticky;

    top: 0;

    z-index: 30;

    background: #fff;

    border-bottom:
        1px solid var(--border-soft);

    padding: 14px 28px;

    display: flex;

    align-items: center;

    gap: 18px;

    box-shadow:
        0 1px 0 rgba(0,0,0,.02);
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


.admin-chip {

    display: flex;

    align-items: center;

    gap: 10px;

    padding:
        6px 14px 6px 6px;

    border-radius: 30px;

    background: var(--soft);

    margin-left: 8px;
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


/* ==========================================================
   CONTENT
========================================================== */

.content {

    padding:
        26px 28px 60px;

    max-width: 1100px;
}


/* ==========================================================
   CARD
========================================================== */

.card-box {

    border:
        1px solid var(--border-soft);

    border-radius:
        var(--radius-lg);

    box-shadow:
        var(--shadow-sm);

    background: #fff;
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


/* ==========================================================
   BUTTON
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

    box-shadow:
        0 4px 12px rgba(66,26,64,.18);
}


.btn-utama:hover {

    background: var(--gelap);

    color: #fff;

    transform: translateY(-1px);
}


.btn-outline-utama {

    background: #fff;

    color: var(--utama);

    border:
        1px solid var(--utama);
}


.btn-outline-utama:hover {

    background: var(--soft);

    color: var(--utama);
}


/* ==========================================================
   FORM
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

    border:
        1px solid #ddd3dc;

    padding:
        .6rem .8rem;

    font-size: .92rem;
}


.form-select:focus,
.form-control:focus {

    border-color: var(--utama);

    box-shadow:
        0 0 0 .2rem
        rgba(66,26,64,.12);
}


.form-hint {

    font-size: .78rem;

    color: var(--text-muted-2);

    margin-top: .3rem;
}


/* ==========================================================
   PAGE LEAD
========================================================== */

.page-lead {

    display: flex;

    align-items: flex-start;

    justify-content: space-between;

    gap: 16px;

    margin-bottom: 22px;

    flex-wrap: wrap;
}


.page-lead h2 {

    color: var(--utama);

    font-weight: 800;

    letter-spacing: -.3px;

    margin-bottom: 4px;
}


.page-lead p {

    color: var(--text-muted-2);

    font-size: .92rem;

    margin: 0;
}


.alert {

    border-radius: 12px;

    border: none;

    font-size: .9rem;
}


/* ==========================================================
   IMPORT BOX
========================================================== */

.import-box {

    background:
        linear-gradient(
            135deg,
            #faf5f9,
            #f7f0f6
        );

    border:
        1px solid #e8dce6;

    border-radius: 14px;

    padding: 18px;

    margin-bottom: 24px;
}


.import-title {

    color: var(--utama);

    font-weight: 700;

    font-size: .95rem;
}


.import-icon {

    width: 42px;
    height: 42px;

    border-radius: 11px;

    background: var(--utama);

    color: #fff;

    display: flex;

    align-items: center;
    justify-content: center;

    font-size: 1.2rem;
}


/* ==========================================================
   RESPONSIVE
========================================================== */

@media (max-width: 992px) {

    .sidebar {

        transform:
            translateX(-100%);
    }

    .sidebar.open {

        transform:
            translateX(0);
    }

    .main-area {

        margin-left: 0;
    }

    .burger-btn {

        display: flex;
    }
}


@media (max-width: 576px) {

    .content {

        padding:
            18px 14px 40px;
    }

    .topbar {

        padding:
            12px 16px;
    }
}

</style>

</head>


<body>


<div class="app-shell">


<!-- ==========================================================
     SIDEBAR
========================================================== -->

<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">

        <span class="logo-dot">
            <i class="bi bi-mortarboard-fill"></i>
        </span>

        <span>
            Evaluasi Trainer
        </span>

    </div>


    <nav class="sidebar-nav">

        <div class="sidebar-section-label">
            Menu
        </div>


        <a
            href="admin_evaluasi.php"
            class="nav-item"
        >
            <i class="bi bi-grid-1x2-fill"></i>
            Dashboard
        </a>


        <a
            href="input_rundown.php"
            class="nav-item active"
        >
            <i class="bi bi-calendar-plus"></i>
            Input Rundown
        </a>


        <a
            href="admin_evaluasi.php#rundown-view"
            class="nav-item"
        >
            <i class="bi bi-calendar-week"></i>
            Lihat Rundown
        </a>


        <a
            href="admin_evaluasi.php#filter-evaluasi"
            class="nav-item"
        >
            <i class="bi bi-funnel"></i>
            Filter Evaluasi
        </a>


        <a
            href="admin_evaluasi.php#tabel-evaluasi"
            class="nav-item"
        >
            <i class="bi bi-table"></i>
            Daftar Evaluasi
        </a>

    </nav>


    <div class="sidebar-footer">

        &copy; <?= date('Y') ?>
        &middot;
        Panel Admin

    </div>

</aside>


<!-- ==========================================================
     MAIN
========================================================== -->

<div class="main-area">


<header class="topbar">

    <button
        class="burger-btn"
        id="burgerBtn"
        type="button"
    >
        <i class="bi bi-list"></i>
    </button>


    <div class="topbar-title">

        Input Rundown Training

        <small>
            Tambahkan jadwal kegiatan untuk sebuah batch
        </small>

    </div>


    <div class="topbar-spacer"></div>


    <div class="topbar-actions">

        <div class="admin-chip">

            <span class="admin-avatar">
                A
            </span>

            <span>
                Admin
            </span>

        </div>

    </div>

</header>


<main class="content">


<div class="page-lead">

    <div>

        <h2>
            Tambah Rundown
        </h2>

        <p>
            Isi jadwal materi, sesi, atau kegiatan
            untuk batch training tertentu.
        </p>

    </div>

</div>


<div class="card card-box">

<div class="card-body">


<!-- ==========================================================
     NOTIFIKASI IMPORT
========================================================== -->

<?php if (isset($_GET['success_rundown'])): ?>

    <div class="alert alert-success">

        <i class="bi bi-check-circle-fill me-1"></i>

        <strong>
            Import berhasil.
        </strong>

        <?= $importBerhasil ?>
        data berhasil dimasukkan.

        <?php if ($importGagal > 0): ?>

            <span class="ms-1">
                <?= $importGagal ?>
                baris gagal.
            </span>

        <?php endif; ?>

    </div>

<?php endif; ?>


<?php if ($importError !== ''): ?>

    <div class="alert alert-danger">

        <i class="bi bi-exclamation-circle-fill me-1"></i>

        <?= e($importError) ?>

    </div>

<?php endif; ?>


<?php if (isset($_GET['error_rundown'])): ?>

    <div class="alert alert-danger">

        <i class="bi bi-exclamation-circle-fill me-1"></i>

        Gagal menyimpan atau membaca file.
        Silakan periksa kembali data yang diisi.

    </div>

<?php endif; ?>


<!-- ==========================================================
     IMPORT CSV
========================================================== -->

<div class="import-box">

    <div
        class="d-flex align-items-center justify-content-between gap-3 flex-wrap"
    >

        <div
            class="d-flex align-items-center gap-3"
        >

            <div class="import-icon">

                <i class="bi bi-filetype-csv"></i>

            </div>


            <div>

                <div class="import-title">

                    Import Rundown dari CSV

                </div>

                <div class="form-hint">

                    Isi template CSV menggunakan Excel,
                    lalu simpan sebagai
                    <strong>CSV UTF-8</strong>.

                </div>

            </div>

        </div>


        <div class="d-flex gap-2 flex-wrap">

            <a
                href="template_rundown.php"
                class="btn btn-outline-utama"
            >

                <i class="bi bi-download me-1"></i>

                Template CSV

            </a>


            <form
                action="import_rundown.php"
                method="POST"
                enctype="multipart/form-data"
                class="d-flex gap-2"
            >

                <input
                    type="file"
                    name="file_csv"
                    id="fileCsv"
                    accept=".csv"
                    required
                    class="d-none"
                >


                <label
                    for="fileCsv"
                    class="btn btn-outline-utama mb-0"
                    style="cursor:pointer;"
                >

                    <i class="bi bi-folder2-open me-1"></i>

                    Pilih CSV

                </label>


                <button
                    type="submit"
                    class="btn btn-utama"
                >

                    <i class="bi bi-upload me-1"></i>

                    Import

                </button>

            </form>

        </div>

    </div>


    <div class="mt-3 pt-3 border-top">

        <small class="text-muted">

            <i class="bi bi-info-circle me-1"></i>

            Format kolom:
            <strong>
                Batch, Day, Tanggal, Jenis,
                Jam Mulai, Jam Selesai,
                Materi / Kegiatan, Pemateri
            </strong>

        </small>

    </div>

</div>


<!-- ==========================================================
     FORM INPUT MANUAL
========================================================== -->

<form
    method="POST"
    action="simpan_rundown.php"
    class="row g-3"
>


<!-- BATCH -->

<div class="col-md-4">

<label class="form-label">
    Batch
</label>


<select
    name="batch_id"
    class="form-select"
    required
>

<option value="">
    -- Pilih Batch --
</option>


<?php foreach ($batchList as $b): ?>

<option
    value="<?= e($b['id']) ?>"
    <?= $batchTerpilih == $b['id']
        ? 'selected'
        : '' ?>
>

    <?= e($b['nama_batch']) ?>

</option>

<?php endforeach; ?>

</select>

</div>


<!-- DAY -->

<div class="col-md-2">

<label class="form-label">
    Day
</label>


<select
    name="day_ke"
    class="form-select"
    required
>

<?php for ($i = 1; $i <= 8; $i++): ?>

<option value="<?= $i ?>">
    Day <?= $i ?>
</option>

<?php endfor; ?>

</select>

</div>


<!-- TANGGAL -->

<div class="col-md-3">

<label class="form-label">
    Tanggal
</label>


<input
    type="date"
    name="tanggal"
    class="form-control"
    required
>

</div>


<!-- TIPE -->

<div class="col-md-3">

<label class="form-label">
    Jenis
</label>


<select
    name="tipe"
    class="form-select"
>

<option value="materi">
    Materi Training
</option>

<option value="opening">
    Opening
</option>

<option value="break">
    Istirahat
</option>

<option value="isoma">
    Isoma
</option>

<option value="test">
    Test
</option>

<option value="closing">
    Penutupan
</option>

<option value="lainnya">
    Lainnya
</option>

</select>

</div>


<!-- JAM MULAI -->

<div class="col-md-2">

<label class="form-label">
    Jam Mulai
</label>


<input
    type="time"
    name="jam_mulai"
    class="form-control"
    required
>

</div>


<!-- JAM SELESAI -->

<div class="col-md-2">

<label class="form-label">
    Jam Selesai
</label>


<input
    type="time"
    name="jam_selesai"
    class="form-control"
    required
>

</div>


<!-- MATERI -->

<div class="col-md-5">

<label class="form-label">
    Materi / Kegiatan
</label>


<input
    type="text"
    name="materi"
    class="form-control"
    required
    placeholder="Contoh: Dasar Emas"
>

</div>


<!-- TRAINER -->

<div class="col-md-3">

<label class="form-label">
    Pemateri
</label>


<input
    type="text"
    name="trainer"
    class="form-control"
    placeholder="Contoh: Hafiz, Kevin"
>


<div class="form-hint">

    Kosongkan jika kegiatan tidak memiliki
    pemateri.

</div>

</div>


<!-- BUTTON -->

<div class="col-md-12 d-flex gap-2 mt-2">

<button
    type="submit"
    class="btn btn-utama px-4"
>

    <i class="bi bi-save2 me-1"></i>

    Simpan Rundown

</button>


<a
    href="admin_evaluasi.php"
    class="btn btn-outline-utama px-4"
>

    Batal

</a>

</div>


</form>

</div>

</div>

</main>

</div>

</div>


<script>

(function () {

    var burger =
        document.getElementById('burgerBtn');

    var sidebar =
        document.getElementById('sidebar');


    if (burger && sidebar) {

        burger.addEventListener(
            'click',
            function () {

                sidebar.classList.toggle('open');

            }
        );

    }


    var fileInput =
        document.getElementById('fileCsv');


    if (fileInput) {

        fileInput.addEventListener(
            'change',
            function () {

                if (
                    this.files &&
                    this.files.length
                ) {

                    var label =
                        this.nextElementSibling;

                    if (label) {

                        label.innerHTML =
                            '<i class="bi bi-filetype-csv me-1"></i> '
                            +
                            this.files[0].name;

                    }

                }

            }
        );

    }

})();

</script>


</body>
</html>