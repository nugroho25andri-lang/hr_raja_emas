<?php
// ==========================================================
// sidebar.php
// Sidebar Navigasi Admin CBT REI
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL project
$base_url = '/hr_raja_emas/cbt_rei';

// Ambil path URL saat ini
$current_path = trim(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
    '/'
);


// ==========================================================
// FUNCTION CEK MENU AKTIF
// ==========================================================
function isActive($page, $current_path)
{
    $page = trim($page, '/');

    return (
        substr($current_path, -strlen($page)) === $page
    ) ? 'active' : '';
}
?>

<!-- ==========================================================
     SIDEBAR NAVIGASI
========================================================== -->
<div class="sidebar">

    <!-- ======================================================
         NAVIGASI UTAMA
    ======================================================= -->
    <div class="sidebar-heading">
        Navigasi Utama
    </div>


    <!-- Dashboard -->
    <a href="<?= $base_url ?>/admin.php"
       class="nav-link-custom <?= isActive('admin.php', $current_path) ?>">

        <i class="fa-solid fa-border-all"></i>

        <span>Dashboard</span>
    </a>


    <!-- Jawaban Peserta -->
    <a href="<?= $base_url ?>/jawaban_peserta.php"
       class="nav-link-custom <?= isActive('jawaban_peserta.php', $current_path) ?>">

        <i class="fa-solid fa-comment-dots"></i>

        <span>Jawaban Peserta</span>
    </a>


    <!-- Kelola Soal -->
    <a href="<?= $base_url ?>/kelola_soal.php"
       class="nav-link-custom <?= isActive('kelola_soal.php', $current_path) ?>">

        <i class="fa-solid fa-list-check"></i>

        <span>Kelola Soal Ujian</span>
    </a>


    <!-- Tambah Peserta -->
    <a href="<?= $base_url ?>/tambah_peserta.php"
       class="nav-link-custom <?= isActive('tambah_peserta.php', $current_path) ?>">

        <i class="fa-solid fa-user-plus"></i>

        <span>Tambah Peserta</span>
    </a>
<a href="/hr_raja_emas/training_malam/admin.php"
   class="nav-link-custom <?= isActive('training_malam/admin.php', $current_path) ?>">

    <i class="fa-solid fa-moon"></i>

    <span>Training Malam</span>

</a>


    <!-- ======================================================
         REKAP
    ======================================================= -->
    <div class="sidebar-heading mt-3">
        Rekap
    </div>


    <!-- Rekapitulasi Nilai -->
    <a href="<?= $base_url ?>/rekapitulasi.php"
       class="nav-link-custom <?= isActive('rekapitulasi.php', $current_path) ?>">

        <i class="fa-solid fa-chart-line"></i>

        <span>Rekapitulasi Nilai</span>
    </a>


    <!-- Input Nilai AADL -->
    <a href="<?= $base_url ?>/input_nilai.php"
       class="nav-link-custom <?= isActive('input_nilai.php', $current_path) ?>">

        <i class="fa-solid fa-pen-to-square"></i>

        <span>Input Nilai AADL</span>
    </a>


    <!-- Input Nilai Day 6 -->
    <a href="<?= $base_url ?>/test_day6.php"
       class="nav-link-custom <?= isActive('test_day6.php', $current_path) ?>">

        <i class="fa-solid fa-file-pen"></i>

        <span>Input Nilai Day 6</span>
    </a>



    <!-- ======================================================
         NILAI ASSESSMENT
    ======================================================= -->
    <div class="sidebar-heading mt-3">
        Nilai Assessment
    </div>


    <!-- ======================================================
         PROBATION ASSESSMENT REVIEW
    ======================================================= -->
    <a href="<?= $base_url ?>/after_training.v1/admin_review.php"
       class="nav-link-custom <?= isActive('after_training.v1/admin_review.php', $current_path) ?>">

        <i class="fa-solid fa-clipboard-check"></i>

        <span>Probation Assessment Review (PAR)</span>
    </a>


    <!-- ======================================================
         3 MONTH REVIEW
    ======================================================= -->
    <a href="<?= $base_url ?>/after_training.v1/process_3month_review.php"
       class="nav-link-custom <?= isActive('after_training.v1/process_3month_review.php', $current_path) ?>">

        <i class="fa-solid fa-calendar-check"></i>

        <span>Input Nilai 3 Month Review</span>
    </a>


    <!-- ======================================================
         5 MONTH REVIEW
    ======================================================= -->
    <a href="<?= $base_url ?>/after_training.v1/5month_review.php"
       class="nav-link-custom <?= isActive('after_training.v1/5month_review.php', $current_path) ?>">

        <i class="fa-solid fa-calendar-check"></i>

        <span>Input Nilai 5 Month Review</span>
    </a>


    <!-- ======================================================
         REVIEW DASHBOARD
    ======================================================= -->
    <a href="<?= $base_url ?>/after_training.v1/review_dashboard.php"
       class="nav-link-custom <?= isActive('after_training.v1/review_dashboard.php', $current_path) ?>">

        <i class="fa-solid fa-chart-pie"></i>

        <span>Dashboard Assessment</span>
    </a>

</div>


<script>

</script>