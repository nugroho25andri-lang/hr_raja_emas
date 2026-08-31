<?php
// ==========================================================
// input_nilai.php
// FORM PENILAIAN AADL
// FILTER BATCH + CARI NAMA LANGSUNG DI PILIH PESERTA
// ==========================================================

$current_page = 'input_nilai.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// ==========================================================
// FUNGSI CEK KOLOM DATABASE
// ==========================================================
function columnExists($conn, $table, $column)
{
    $table  = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);

    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");

    return ($result && $result->num_rows > 0);
}

// ==========================================================
// DETEKSI KOLOM TABEL PESERTA
// ==========================================================
$kolom_nama  = 'nama_peserta';
$kolom_nip   = 'nip';
$kolom_batch = null;

// Deteksi kolom nama
if (!columnExists($conn, 'peserta', 'nama_peserta')) {
    if (columnExists($conn, 'peserta', 'nama')) {
        $kolom_nama = 'nama';
    } elseif (columnExists($conn, 'peserta', 'nama_lengkap')) {
        $kolom_nama = 'nama_lengkap';
    }
}

// Deteksi kolom NIP
if (!columnExists($conn, 'peserta', 'nip')) {
    if (columnExists($conn, 'peserta', 'nomor_ujian')) {
        $kolom_nip = 'nomor_ujian';
    } elseif (columnExists($conn, 'peserta', 'username')) {
        $kolom_nip = 'username';
    }
}

// Deteksi kolom batch
$batch_candidates = [
    'batch',
    'batch_training',
    'batch_id'
];

foreach ($batch_candidates as $candidate) {
    if (columnExists($conn, 'peserta', $candidate)) {
        $kolom_batch = $candidate;
        break;
    }
}

// ==========================================================
// AMBIL FILTER BATCH
// ==========================================================
$filter_batch = isset($_GET['batch'])
    ? trim($_GET['batch'])
    : '';

// ==========================================================
// PROSES SIMPAN DATA
// ==========================================================
$pesan = '';

if (isset($_POST['simpan'])) {

    $id_peserta = isset($_POST['id_peserta'])
        ? intval($_POST['id_peserta'])
        : 0;

    $catatan = isset($_POST['catatan'])
        ? trim($_POST['catatan'])
        : '';

    $grand_total = isset($_POST['grand_total'])
        ? floatval($_POST['grand_total'])
        : 0;

    if (empty($id_peserta)) {

        $pesan = "
            <div class='alert alert-danger mt-3'>
                Pilih peserta terlebih dahulu!
            </div>
        ";

    } else {

        $stmt = $conn->prepare("
            INSERT INTO penilaian_manual
            (
                id_peserta,
                total_manual,
                catatan
            )
            VALUES
            (
                ?,
                ?,
                ?
            )
            ON DUPLICATE KEY UPDATE
                total_manual = ?,
                catatan = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "idsds",
                $id_peserta,
                $grand_total,
                $catatan,
                $grand_total,
                $catatan
            );

            if ($stmt->execute()) {

                $pesan = "
                    <div class='alert alert-success mt-3'>
                        Nilai berhasil disimpan!
                        Grand Total: " . number_format($grand_total, 2) . "
                    </div>
                ";

            } else {

                $pesan = "
                    <div class='alert alert-danger mt-3'>
                        Gagal menyimpan ke DB:
                        " . htmlspecialchars($stmt->error) . "
                    </div>
                ";
            }

            $stmt->close();

        } else {

            $pesan = "
                <div class='alert alert-danger mt-3'>
                    Error Query:
                    " . htmlspecialchars($conn->error) . "
                </div>
            ";
        }
    }
}

// ==========================================================
// AMBIL LIST BATCH
// ==========================================================
$batch_list = [];

if ($kolom_batch !== null) {

    $sql_batch = "
        SELECT DISTINCT `$kolom_batch` AS batch
        FROM peserta
        WHERE `$kolom_batch` IS NOT NULL
        AND TRIM(`$kolom_batch`) != ''
        ORDER BY `$kolom_batch` ASC
    ";

    $result_batch = $conn->query($sql_batch);

    if ($result_batch) {

        while ($row_batch = $result_batch->fetch_assoc()) {
            $batch_list[] = $row_batch['batch'];
        }
    }
}

// ==========================================================
// AMBIL PESERTA SESUAI BATCH
// ==========================================================
$peserta_data = [];

if ($kolom_batch !== null && $filter_batch !== '') {

    $sql_peserta = "
        SELECT
            id,
            `$kolom_nama` AS nama_peserta,
            `$kolom_nip` AS nip,
            `$kolom_batch` AS batch
        FROM peserta
        WHERE `$kolom_batch` = ?
        ORDER BY `$kolom_nama` ASC
    ";

    $stmt_peserta = $conn->prepare($sql_peserta);

    if ($stmt_peserta) {

        $stmt_peserta->bind_param("s", $filter_batch);
        $stmt_peserta->execute();

        $result_peserta = $stmt_peserta->get_result();

        while ($row_peserta = $result_peserta->fetch_assoc()) {
            $peserta_data[] = $row_peserta;
        }

        $stmt_peserta->close();
    }

} else {

    // Jika belum memilih batch, tampilkan semua peserta
    if ($kolom_batch !== null) {

        $sql_peserta = "
            SELECT
                id,
                `$kolom_nama` AS nama_peserta,
                `$kolom_nip` AS nip,
                `$kolom_batch` AS batch
            FROM peserta
            ORDER BY `$kolom_nama` ASC
        ";

    } else {

        $sql_peserta = "
            SELECT
                id,
                `$kolom_nama` AS nama_peserta,
                `$kolom_nip` AS nip
            FROM peserta
            ORDER BY `$kolom_nama` ASC
        ";
    }

    $result_peserta = $conn->query($sql_peserta);

    if ($result_peserta) {

        while ($row_peserta = $result_peserta->fetch_assoc()) {
            $peserta_data[] = $row_peserta;
        }
    }
}

// ==========================================================
// DATA INDIKATOR
// ==========================================================
$kategori_data = [

    'A' => [
        'title' => 'ATTITUDE (SIKAP)',
        'items' => [
            'Sopan santun saat training',
            'Sikap terhadap trainer & peserta lain',
            'Kemampuan menerima feedback',
            'Tanggung jawab selama training',
            'Cara Komunikasi'
        ]
    ],

    'B' => [
        'title' => 'ANTUSIASME',
        'items' => [
            'Semangat mengikuti training',
            'Keaktifan bertanya/berdiskusi',
            'Inisiatif dalam praktik',
            'Motivasi belajar',
            'Respons Terhadap Trainer'
        ]
    ],

    'C' => [
        'title' => 'DISIPLIN',
        'items' => [
            'Kehadiran tepat waktu',
            'Kepatuhan terhadap aturan training',
            'Menyelesaikan tugas tepat waktu',
            'Konsistensi selama training',
            'Kerapihan dan Kesiapan'
        ]
    ],

    'D' => [
        'title' => 'LOYALITAS',
        'items' => [
            'Komitmen terhadap perusahaan',
            'Menjaga nama baik perusahaan',
            'Kerja sama tim',
            'Kesediaan berkontribusi setelah training',
            'Kepatuhan Terhadap Nilai & Budaya'
        ]
    ]

];

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Input Nilai Trainer - CBT REI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

    <style>

        :root {
            --bg-dark: #230b20;
            --bg-sidebar: #1d091a;
            --gold: #d4af37;
            --gold-hover: #b89628;
            --red-logout: #dc3545;
            --text: #172033;
            --bg-page: #f4f6f9;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-page);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            color: var(--text);
        }

        /* =====================================================
           NAVBAR
        ===================================================== */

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
            padding: 3px 13px;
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
            font-size: 1.1rem;
        }

        /* =====================================================
           WRAPPER
        ===================================================== */

        .wrapper {
            display: flex;
            min-height: calc(100vh - 66px);
        }

        /* =====================================================
           SIDEBAR
        ===================================================== */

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

        /* =====================================================
           CONTENT
        ===================================================== */

        .content {
            flex-grow: 1;
            min-width: 0;
            padding: 30px;
        }

        /* =====================================================
           FORM CARD
        ===================================================== */

        .card-form {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        /* =====================================================
           FILTER BATCH
        ===================================================== */

        .filter-box {
            background: #f8fafc;
            border: 1px solid #e0e5eb;
            border-radius: 14px;
            padding: 17px 20px;
            margin-bottom: 22px;
        }

        .filter-label {
            display: block;
            margin-bottom: 7px;
            font-size: 14px;
            font-weight: 700;
            color: #4b5563;
        }

        .filter-label i {
            margin-right: 6px;
            color: #475569;
        }

        .filter-select {
            width: 100%;
            height: 48px;
            border: 1px solid #d6dce4;
            border-radius: 10px;
            background: #fff;
            padding: 0 14px;
            font-size: 16px;
            color: #374151;
            outline: none;
        }

        .filter-select:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212,175,55,.12);
        }

        .filter-box .btn {
            height: 48px;
            border-radius: 10px;
            font-weight: 600;
            padding: 0 18px;
        }

        .filter-box .btn-dark {
            background: #252b33;
            border-color: #252b33;
        }

        .filter-box .btn-dark:hover {
            background: #171b20;
            border-color: #171b20;
        }

        /* =====================================================
           SELECT2
        ===================================================== */

        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--single {
            height: 48px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            padding: 8px 10px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 30px;
            color: #212529;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 46px;
            right: 8px;
        }

        .select2-search--dropdown .select2-search__field {
            padding: 8px 10px;
            border-radius: 6px;
            border: 1px solid #ced4da;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 1200px) {

            .content {
                padding: 20px;
            }

        }

        @media (max-width: 768px) {

            .content {
                padding: 12px;
            }

            .card-form {
                padding: 20px;
            }

            .filter-box {
                padding: 14px;
            }

        }

        @media (max-width: 480px) {

            .content {
                padding: 8px;
            }

            .card-form {
                padding: 15px;
            }

            .filter-box {
                padding: 12px;
            }

        }

    </style>

</head>

<body>

<?php include 'navbar.php'; ?>

<div class="wrapper">

    <?php include 'sidebar.php'; ?>

    <div class="content">

        <div class="card-form">

            <h4 class="fw-bold text-dark mb-4">
                <i class="fa-solid fa-pen-to-square text-warning me-2"></i>
                Form Penilaian AADL
            </h4>

            <?= $pesan ?>


            <!-- ==================================================
                 FILTER BATCH
            =================================================== -->

            <?php if ($kolom_batch !== null): ?>

                <form method="GET" class="filter-box">

                    <div class="row g-3">

                        <div class="col-md-9">

                            <label class="filter-label">
                                <i class="fa-solid fa-layer-group"></i>
                                Filter Batch
                            </label>

                            <select
                                name="batch"
                                id="filter_batch"
                                class="filter-select"
                            >

                                <option value="">
                                    Semua Batch
                                </option>

                                <?php foreach ($batch_list as $batch): ?>

                                    <option
                                        value="<?= htmlspecialchars($batch) ?>"
                                        <?= ($filter_batch == $batch) ? 'selected' : '' ?>
                                    >
                                        Batch <?= htmlspecialchars($batch) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-3 d-flex align-items-end">

                            <button
                                type="submit"
                                class="btn btn-dark w-100"
                            >
                                <i class="fa-solid fa-filter me-1"></i>
                                Filter
                            </button>

                        </div>

                    </div>

                </form>

            <?php endif; ?>


            <!-- ==================================================
                 FORM PENILAIAN
            =================================================== -->

            <form method="POST" id="formPenilaian">

                <!-- PILIH PESERTA -->

                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Pilih Peserta
                    </label>

                    <select
                        name="id_peserta"
                        id="id_peserta"
                        class="form-select"
                        required
                    >

                        <option value="">
                            -- Ketik Nama Peserta --
                        </option>

                        <?php foreach ($peserta_data as $p): ?>

                            <option value="<?= $p['id'] ?>">

                                <?= htmlspecialchars($p['nama_peserta']) ?>

                                <?php if (!empty($p['nip'])): ?>
                                    (NIP: <?= htmlspecialchars($p['nip']) ?>)
                                <?php endif; ?>

                                <?php if (
                                    $kolom_batch !== null &&
                                    isset($p['batch']) &&
                                    $p['batch'] !== ''
                                ): ?>

                                    - Batch <?= htmlspecialchars($p['batch']) ?>

                                <?php endif; ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if (empty($peserta_data)): ?>

                        <div class="alert alert-warning mt-3 mb-0">
                            <i class="fa-solid fa-circle-exclamation me-1"></i>
                            Tidak ada peserta pada batch yang dipilih.
                        </div>

                    <?php endif; ?>

                    <div class="form-text">
                        Klik kolom peserta, lalu ketik nama peserta untuk mencari.
                    </div>

                </div>


                <!-- ==================================================
                     KATEGORI NILAI
                =================================================== -->

                <div class="row">

                    <?php foreach ($kategori_data as $kode => $data): ?>

                        <div class="col-md-6 mb-4">

                            <div class="p-3 border rounded">

                                <h6 class="fw-bold text-primary mb-3">
                                    <?= $kode ?>. <?= $data['title'] ?>
                                </h6>

                                <?php foreach ($data['items'] as $i => $item): ?>

                                    <div class="mb-2">

                                        <label class="small text-muted">
                                            <?= ($i + 1) ?>. <?= $item ?>
                                        </label>

                                        <input
                                            type="number"
                                            name="n_<?= $kode ?>[]"
                                            class="form-control form-control-sm score-input cat-<?= $kode ?>"
                                            min="1"
                                            max="5"
                                            value="5"
                                            required
                                        >

                                    </div>

                                <?php endforeach; ?>

                                <div class="mt-2 text-end fw-bold">

                                    Total Nilai:
                                    <span id="total_<?= $kode ?>">
                                        50.00
                                    </span>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>


                <!-- ==================================================
                     GRAND TOTAL
                =================================================== -->

                <div class="bg-dark text-white p-3 rounded mb-4 text-center">

                    <h5 class="mb-0">

                        Grand Total:

                        <span id="grand_total_display">
                            200.00
                        </span>

                    </h5>

                    <input
                        type="hidden"
                        name="grand_total"
                        id="grand_total"
                        value="200.00"
                    >

                </div>


                <!-- ==================================================
                     CATATAN
                =================================================== -->

                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Catatan / Keterangan
                    </label>

                    <textarea
                        name="catatan"
                        class="form-control"
                        rows="3"
                    ></textarea>

                </div>


                <!-- ==================================================
                     BUTTON SIMPAN
                =================================================== -->

                <button
                    type="submit"
                    name="simpan"
                    class="btn btn-warning px-4"
                >
                    <i class="fa-solid fa-floppy-disk me-1"></i>
                    Simpan Penilaian
                </button>

            </form>

        </div>

    </div>

</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<script>

$(document).ready(function() {

    // ==========================================================
    // FILTER BATCH SELECT2
    // ==========================================================

    $('#filter_batch').select2({
        width: '100%'
    });


    // ==========================================================
    // PILIH PESERTA
    // BISA LANGSUNG KETIK NAMA
    // ==========================================================

    $('#id_peserta').select2({

        width: '100%',

        placeholder: '-- Ketik Nama Peserta --',

        allowClear: true,

        minimumResultsForSearch: 0

    });


    // ==========================================================
    // HITUNG NILAI
    // LOGIC ASLI TETAP
    // ==========================================================

    function hitungNilai() {

        let grandTotal = 0;

        ['A', 'B', 'C', 'D'].forEach(function(kode) {

            let sum = 0;

            $('.cat-' + kode).each(function() {

                sum += parseFloat($(this).val()) || 0;

            });

            // Logic asli tidak diubah
            let totalCat = (sum / 5) * 10;

            $('#total_' + kode).text(
                totalCat.toFixed(2)
            );

            grandTotal += totalCat;

        });

        $('#grand_total_display').text(
            grandTotal.toFixed(2)
        );

        $('#grand_total').val(
            grandTotal.toFixed(2)
        );

    }


    // ==========================================================
    // PERUBAHAN NILAI
    // ==========================================================

    $('.score-input').on('input change', function() {

        let nilai = parseFloat($(this).val());

        if (nilai < 1) {
            $(this).val(1);
        }

        if (nilai > 5) {
            $(this).val(5);
        }

        hitungNilai();

    });


    // ==========================================================
    // HITUNG NILAI AWAL
    // ==========================================================

    hitungNilai();

});

</script>

</body>
</html>