<?php
// ==========================================================
// FORM PENILAIAN / UPLOAD EVIDENCE
// AFTER OJT - 2 MINGGU
// RAJA EMAS INDONESIA
// ==========================================================

// ==========================================================
// 1. SESSION & PROTEKSI LOGIN
// ==========================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['logged_in']) || empty($_SESSION['auth_cabang'])) {
    header("Location: login.php");
    exit();
}

$user_cabang = $_SESSION['auth_cabang'];


// ==========================================================
// 2. KONEKSI DATABASE
// ==========================================================
$host   = "localhost";
$user   = "root";
$pass   = "26reijuara!";
$dbname = "db_cbt_rei";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// ==========================================================
// 3. AMBIL PESERTA SESUAI CABANG
// ==========================================================
$peserta_stmt = $conn->prepare("
    SELECT
        id,
        nip,
        nama_peserta,
        jabatan,
        cabang,
        batch
    FROM peserta
    WHERE cabang = ?
    ORDER BY nama_peserta ASC
");

if (!$peserta_stmt) {
    die("Prepare peserta gagal: " . $conn->error);
}

$peserta_stmt->bind_param("s", $user_cabang);
$peserta_stmt->execute();

$all_peserta_result = $peserta_stmt->get_result();


// ==========================================================
// 4. AMBIL CHECKPOINT 2 MINGGU
// ==========================================================
$cp_query = "
    SELECT
        id,
        nama_checkpoint
    FROM ojt_checkpoint
    WHERE kode_checkpoint = '2_MINGGU'
    LIMIT 1
";

$cp_result = $conn->query($cp_query);

$id_checkpoint   = 1;
$nama_checkpoint = "2 Minggu - After OJT";

if ($cp_result && $cp_result->num_rows > 0) {

    $cp_row = $cp_result->fetch_assoc();

    $id_checkpoint   = (int)$cp_row['id'];
    $nama_checkpoint = $cp_row['nama_checkpoint'];
}


// ==========================================================
// 5. AMBIL TEMPLATE AKTIF
// ==========================================================
$id_template = 0;

$template_stmt = $conn->prepare("
    SELECT
        id,
        nama_template,
        versi
    FROM ojt_template
    WHERE id_checkpoint = ?
      AND status = 'ACTIVE'
    ORDER BY id DESC
    LIMIT 1
");

if ($template_stmt) {

    $template_stmt->bind_param("i", $id_checkpoint);
    $template_stmt->execute();

    $template_result = $template_stmt->get_result();

    if ($template_result && $template_result->num_rows > 0) {

        $template_row = $template_result->fetch_assoc();

        $id_template = (int)$template_row['id'];
    }
}


// ==========================================================
// 6. AMBIL INDIKATOR DARI DATABASE
// ==========================================================
$indikator_per_kategori = [];

if ($id_template > 0) {

    $indikator_query = "
        SELECT
            i.id AS id_indikator,
            i.id_template,
            i.id_kategori,
            i.kode_indikator,
            i.index_name,
            i.assessment_part,
            i.method,
            i.evidence_description,
            i.evidence_required,
            i.checklist_required,
            i.score_required,
            i.notes_required,
            i.allowed_file_types,
            i.max_file_size_mb,
            i.weight,
            i.sequence_no,

            k.nama_kategori,
            k.sequence_no AS kategori_sequence

        FROM ojt_indikator i

        INNER JOIN ojt_kategori k
            ON i.id_kategori = k.id

        WHERE i.id_template = ?
          AND i.is_active = 1

        ORDER BY
            k.sequence_no ASC,
            i.sequence_no ASC,
            i.id ASC
    ";

    $stmt_ind = $conn->prepare($indikator_query);

    if (!$stmt_ind) {
        die("Prepare indikator gagal: " . $conn->error);
    }

    $stmt_ind->bind_param("i", $id_template);
    $stmt_ind->execute();

    $indikator_result = $stmt_ind->get_result();

    while ($row = $indikator_result->fetch_assoc()) {

        $indikator_per_kategori[
            $row['nama_kategori']
        ][] = $row;
    }
}


// ==========================================================
// 7. FALLBACK
// ==========================================================
// Hanya digunakan jika database belum memiliki indikator.
// ==========================================================
if (empty($indikator_per_kategori)) {

    $indikator_per_kategori = [

        'PENAMPILAN' => [

            [
                'id_indikator'       => 1,
                'index_name'         => 'Penggunaan Seragam/Atribut Kerja',
                'assessment_part'    => 'PENAMPILAN',
                'method'             => 'Observation',
                'evidence_description' => 'Foto Wajah,Foto Full Body',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'jpg,jpeg,png',
                'max_file_size_mb'   => 5
            ]

        ],

        'PELAYANAN' => [

            [
                'id_indikator'       => 2,
                'index_name'         => 'Pelayanan kepada Customer',
                'assessment_part'    => 'PELAYANAN',
                'method'             => 'Observation',
                'evidence_description' => 'Video Pelayanan',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'mp4,mov,avi',
                'max_file_size_mb'   => 50
            ],

            [
                'id_indikator'       => 3,
                'index_name'         => 'Pembuatan Nota',
                'assessment_part'    => 'PELAYANAN',
                'method'             => 'Observation',
                'evidence_description' => 'Foto Nota,No Nota pada Accurate',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'jpg,jpeg,png,pdf',
                'max_file_size_mb'   => 5
            ],

            [
                'id_indikator'       => 4,
                'index_name'         => 'Pelaksanaan Pengisian Data CRM',
                'assessment_part'    => 'PELAYANAN',
                'method'             => 'Observation',
                'evidence_description' => 'Screenshot CRM',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'jpg,jpeg,png',
                'max_file_size_mb'   => 5
            ],

            [
                'id_indikator'       => 5,
                'index_name'         => 'Payment',
                'assessment_part'    => 'PELAYANAN',
                'method'             => 'Observation',
                'evidence_description' => 'Foto Nota,Bukti Transfer/Cash',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'jpg,jpeg,png,pdf',
                'max_file_size_mb'   => 5
            ]

        ],

        'PENGOPERASIAN ALAT' => [

            [
                'id_indikator'       => 6,
                'index_name'         => 'Penggunaan XRF',
                'assessment_part'    => 'PENGOPERASIAN ALAT',
                'method'             => 'Observation',
                'evidence_description' => 'Video Pengoperasian XRF',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'mp4,mov,avi',
                'max_file_size_mb'   => 50
            ],

            [
                'id_indikator'       => 7,
                'index_name'         => 'Pelaksanaan System Check',
                'assessment_part'    => 'PENGOPERASIAN ALAT',
                'method'             => 'Observation',
                'evidence_description' => 'Video System Check',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'mp4,mov,avi',
                'max_file_size_mb'   => 50
            ],

            [
                'id_indikator'       => 8,
                'index_name'         => 'Penggunaan Timbangan Digital',
                'assessment_part'    => 'PENGOPERASIAN ALAT',
                'method'             => 'Observation',
                'evidence_description' => 'Video Timbangan Digital',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'mp4,mov,avi',
                'max_file_size_mb'   => 50
            ],

            [
                'id_indikator'       => 9,
                'index_name'         => 'Penggunaan Timbangan Air',
                'assessment_part'    => 'PENGOPERASIAN ALAT',
                'method'             => 'Observation',
                'evidence_description' => 'Video Timbangan Air',
                'evidence_required'  => 1,
                'checklist_required' => 1,
                'score_required'     => 1,
                'notes_required'     => 1,
                'allowed_file_types' => 'mp4,mov,avi',
                'max_file_size_mb'   => 50
            ]

        ]

    ];
}

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0"
    >

    <title>
        Penilaian Staff After OJT - Raja Emas Indonesia
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        :root {

            --brand-color: #421a40;
            --brand-hover: #2f122d;
            --brand-light: #f1e9f2;

        }

        html {
            scroll-behavior: smooth;
        }

        body {

            background: #f4f1f5;
            min-height: 100vh;

        }

        .bg-brand {

            background-color: var(--brand-color) !important;
            color: #fff;

        }

        .text-brand {

            color: var(--brand-color) !important;

        }

        .border-brand {

            border-color: var(--brand-color) !important;

        }

        .btn-brand {

            background-color: var(--brand-color);
            border-color: var(--brand-color);
            color: #fff;

        }

        .btn-brand:hover {

            background-color: var(--brand-hover);
            border-color: var(--brand-hover);
            color: #fff;

        }

        .alert-brand {

            background-color: var(--brand-light);
            border-color: #d1bdd3;
            color: var(--brand-color);

        }

        .logo-header {

            max-height: 48px;
            width: auto;

        }

        .header-title {

            line-height: 1.25;

        }

        .category-title {

            letter-spacing: .3px;

        }

        .table-custom th,
        .table-custom td {

            vertical-align: middle;

        }

        .evidence-upload-item {

            background: #fafafa;
            border: 1px solid #e4e4e4;
            border-radius: 8px;
            padding: 10px;

        }

        .evidence-upload-item + .evidence-upload-item {

            margin-top: 10px;

        }

        .upload-number {

            display: inline-flex;
            align-items: center;
            justify-content: center;

            width: 24px;
            height: 24px;

            border-radius: 50%;

            background: var(--brand-color);
            color: white;

            font-size: 12px;
            font-weight: bold;

            margin-right: 5px;

        }

        .required-label {

            color: #dc3545;

        }

        .sticky-submit {

            position: sticky;
            bottom: 10px;
            z-index: 1000;

            background: rgba(255,255,255,.95);

            border: 1px solid #ddd;
            border-radius: 12px;

            padding: 12px;

            box-shadow: 0 4px 18px rgba(0,0,0,.12);

        }

        @media (max-width: 768px) {

            .container {

                padding-left: 8px;
                padding-right: 8px;

            }

            .header-content {

                flex-direction: column;
                align-items: flex-start !important;

            }

            .header-title {

                font-size: .95rem;

            }

            .logo-header {

                max-height: 40px;

            }

            .table-responsive-mobile {

                overflow-x: visible;

            }

            .table-responsive-mobile table,
            .table-responsive-mobile thead,
            .table-responsive-mobile tbody,
            .table-responsive-mobile th,
            .table-responsive-mobile td,
            .table-responsive-mobile tr {

                display: block;

            }

            .table-responsive-mobile thead {

                display: none;

            }

            .table-responsive-mobile tr {

                background: #fff;

                border: 1px solid #ddd;
                border-radius: 10px;

                padding: 10px;
                margin-bottom: 12px;

            }

            .table-responsive-mobile td {

                border: 0 !important;

                padding: 5px 0;

            }

            .btn-mobile-full {

                width: 100%;

            }

        }

    </style>

</head>

<body>

<div class="container my-2 my-md-4">

    <div class="card shadow border-0">

        <!-- ==================================================
             HEADER
        =================================================== -->

        <div class="card-header bg-brand p-3">

            <div class="d-flex justify-content-between align-items-center header-content gap-3">

                <div class="d-flex align-items-center gap-2">

                    <img
                        src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png"
                        alt="Raja Emas Indonesia"
                        class="logo-header bg-white p-1 rounded"
                    >

                    <div>

                        <div class="fw-bold header-title">
                            PENILAIAN STAFF AFTER OJT
                        </div>

                        <small>
                            <?= htmlspecialchars($nama_checkpoint); ?>
                        </small>

                    </div>

                </div>

                <div class="d-flex align-items-center gap-2">

                    <span class="badge bg-light text-brand">
                        Training
                    </span>

                    <a
                        href="logout.php"
                        class="btn btn-sm btn-outline-light"
                        onclick="return confirm('Apakah Anda yakin ingin logout?')"
                    >
                        Logout
                    </a>

                </div>

            </div>

        </div>


        <!-- ==================================================
             BODY
        =================================================== -->

        <div class="card-body p-3 p-md-4">

            <form
                action="process_self_assessment.php"
                method="POST"
                enctype="multipart/form-data"
                id="assessmentForm"
            >

                <input
                    type="hidden"
                    name="id_checkpoint"
                    value="<?= (int)$id_checkpoint; ?>"
                >

                <input
                    type="hidden"
                    name="id_template"
                    value="<?= (int)$id_template; ?>"
                >


                <!-- ==================================================
                     PESERTA
                =================================================== -->

                <div class="alert alert-brand mb-4">

                    <div class="row g-3">

                        <div class="col-12 col-lg-5">

                            <label class="form-label fw-bold">

                                Pilih Nama Peserta / Staff

                                <span class="required-label">
                                    *
                                </span>

                            </label>

                            <select
                                name="id_peserta"
                                id="select_peserta"
                                class="form-select border-brand"
                                required
                                onchange="updatePesertaInfo()"
                            >

                                <option value="">
                                    -- Pilih Nama Peserta --
                                </option>

                                <?php

                                if (
                                    $all_peserta_result &&
                                    $all_peserta_result->num_rows > 0
                                ):

                                    while (
                                        $p = $all_peserta_result->fetch_assoc()
                                    ):

                                ?>

                                    <option
                                        value="<?= (int)$p['id']; ?>"
                                        data-nip="<?= htmlspecialchars($p['nip'] ?? ''); ?>"
                                        data-jabatan="<?= htmlspecialchars($p['jabatan'] ?? ''); ?>"
                                        data-cabang="<?= htmlspecialchars($p['cabang'] ?? ''); ?>"
                                        data-batch="<?= htmlspecialchars($p['batch'] ?? ''); ?>"
                                    >

                                        <?= htmlspecialchars($p['nama_peserta']); ?>

                                        -
                                        NIP:
                                        <?= htmlspecialchars($p['nip'] ?? '-'); ?>

                                    </option>

                                <?php

                                    endwhile;

                                else:

                                ?>

                                    <option value="" disabled>
                                        Tidak ada peserta pada cabang ini
                                    </option>

                                <?php endif; ?>

                            </select>

                        </div>


                        <div class="col-12 col-lg-7">

                            <div class="row g-2 small">

                                <div class="col-6 col-md-3">

                                    <strong>NIP</strong><br>

                                    <span id="info_nip">
                                        -
                                    </span>

                                </div>

                                <div class="col-6 col-md-3">

                                    <strong>Jabatan</strong><br>

                                    <span id="info_jabatan">
                                        -
                                    </span>

                                </div>

                                <div class="col-6 col-md-3">

                                    <strong>Cabang</strong><br>

                                    <span id="info_cabang">
                                        -
                                    </span>

                                </div>

                                <div class="col-6 col-md-3">

                                    <strong>Batch</strong><br>

                                    <span id="info_batch">
                                        -
                                    </span>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- ==================================================
                     TANGGAL
                =================================================== -->

                <div class="row mb-4">

                    <div class="col-12 col-md-4">

                        <label class="form-label fw-bold">
                            Tanggal Penilaian
                        </label>

                        <input
                            type="date"
                            name="assessment_date"
                            class="form-control"
                            value="<?= date('Y-m-d'); ?>"
                            readonly
                        >

                    </div>

                </div>


                <!-- ==================================================
                     INDIKATOR
                =================================================== -->

                <?php foreach (
                    $indikator_per_kategori
                    as $kategori => $indikator_list
                ): ?>

                    <div class="card border shadow-sm mb-4">

                        <div class="card-header bg-brand category-title">

                            <strong>
                                <?= htmlspecialchars(
                                    strtoupper($kategori)
                                ); ?>
                            </strong>

                        </div>


                        <div class="card-body p-2 p-md-0">

                            <div class="table-responsive-mobile">

                                <table
                                    class="table table-bordered table-striped table-custom mb-0"
                                >

                                    <thead class="table-light text-center">

                                        <tr>

                                            <th style="width:5%">
                                                #
                                            </th>

                                            <th style="width:30%">
                                                Indeks Penilaian
                                            </th>

                                            <th style="width:65%">
                                                Attachment Wajib
                                            </th>

                                        </tr>

                                    </thead>


                                    <tbody>

                                    <?php

                                    $nomor = 1;

                                    foreach (
                                        $indikator_list
                                        as $item
                                    ):

                                        $id_indikator =
                                            (int)$item['id_indikator'];

                                        $evidence_text =
                                            trim(
                                                $item['evidence_description']
                                                ?? ''
                                            );


                                        /*
                                         * ==================================================
                                         * PECAH ATTACHMENT
                                         *
                                         * Bisa menggunakan:
                                         *
                                         * Foto Wajah,Foto Full Body
                                         *
                                         * atau:
                                         *
                                         * Foto Wajah
                                         * Foto Full Body
                                         * ==================================================
                                         */

                                        $attachments = preg_split(
                                            '/\s*(?:,|\r\n|\r|\n)\s*/',
                                            $evidence_text,
                                            -1,
                                            PREG_SPLIT_NO_EMPTY
                                        );


                                        if (
                                            empty($attachments)
                                        ) {

                                            $attachments = [
                                                'Evidence'
                                            ];

                                        }


                                        /*
                                         * Hapus spasi berlebihan
                                         */

                                        $attachments = array_map(
                                            'trim',
                                            $attachments
                                        );

                                    ?>

                                        <tr>

                                            <!-- NOMOR -->

                                            <td class="text-center fw-bold">

                                                <?= $nomor++; ?>

                                            </td>


                                            <!-- INDIKATOR -->

                                            <td>

                                                <div class="fw-semibold">

                                                    <?= htmlspecialchars(
                                                        $item['index_name'] ?? ''
                                                    ); ?>

                                                </div>


                                                <?php if (
                                                    !empty(
                                                        $item['method']
                                                    )
                                                ): ?>

                                                    <small class="text-muted">

                                                        Metode:
                                                        <?= htmlspecialchars(
                                                            $item['method']
                                                        ); ?>

                                                    </small>

                                                <?php endif; ?>


                                                <?php if (
                                                    !empty(
                                                        $item['assessment_part']
                                                    )
                                                ): ?>

                                                    <div class="mt-1">

                                                        <span class="badge bg-secondary">

                                                            <?= htmlspecialchars(
                                                                $item['assessment_part']
                                                            ); ?>

                                                        </span>

                                                    </div>

                                                <?php endif; ?>

                                            </td>


                                            <!-- UPLOAD -->

                                            <td>

                                                <?php foreach (
                                                    $attachments
                                                    as $upload_index => $attachment
                                                ): ?>

                                                    <?php

                                                    $upload_index++;

                                                    $attachment_lower =
                                                        strtolower(
                                                            $attachment
                                                        );


                                                    /*
                                                     * Tentukan tipe file
                                                     */

                                                    if (
                                                        strpos(
                                                            $attachment_lower,
                                                            'video'
                                                        ) !== false
                                                    ) {

                                                        $accept =
                                                            'video/*';

                                                        $file_info =
                                                            'Format video';

                                                    }

                                                    elseif (
                                                        strpos(
                                                            $attachment_lower,
                                                            'foto'
                                                        ) !== false ||
                                                        strpos(
                                                            $attachment_lower,
                                                            'screenshot'
                                                        ) !== false ||
                                                        strpos(
                                                            $attachment_lower,
                                                            'gambar'
                                                        ) !== false
                                                    ) {

                                                        $accept =
                                                            'image/jpeg,image/png,image/jpg';

                                                        $file_info =
                                                            'JPG, JPEG atau PNG';

                                                    }

                                                    else {

                                                        $accept =
                                                            'image/*,.pdf';

                                                        $file_info =
                                                            'Gambar atau PDF';

                                                    }


                                                    /*
                                                     * Ukuran maksimum
                                                     */

                                                    $max_mb =
                                                        !empty(
                                                            $item['max_file_size_mb']
                                                        )
                                                        ? (float)$item['max_file_size_mb']
                                                        : (
                                                            strpos(
                                                                $attachment_lower,
                                                                'video'
                                                            ) !== false
                                                            ? 50
                                                            : 5
                                                        );

                                                    ?>

                                                    <div class="evidence-upload-item">

                                                        <label
                                                            class="form-label fw-semibold mb-2"
                                                        >

                                                            <span class="upload-number">
                                                                <?= $upload_index; ?>
                                                            </span>

                                                            <?= htmlspecialchars(
                                                                $attachment
                                                            ); ?>

                                                            <span class="required-label">
                                                                *
                                                            </span>

                                                        </label>


                                                        <input
                                                            type="file"
                                                            name="evidence_<?= $id_indikator; ?>[]"
                                                            class="form-control"
                                                            accept="<?= htmlspecialchars($accept); ?>"
                                                            data-max-mb="<?= htmlspecialchars($max_mb); ?>"
                                                            required
                                                        >


                                                        <div class="form-text">

                                                            <?= htmlspecialchars(
                                                                $file_info
                                                            ); ?>

                                                            —
                                                            Maks.
                                                            <?= rtrim(
                                                                rtrim(
                                                                    number_format(
                                                                        $max_mb,
                                                                        2,
                                                                        '.',
                                                                        ''
                                                                    ),
                                                                    '0'
                                                                ),
                                                                '.'
                                                            ); ?>
                                                            MB

                                                        </div>


                                                        <div
                                                            class="text-danger small mt-1 file-error d-none"
                                                        ></div>

                                                    </div>

                                                <?php endforeach; ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>


                <!-- ==================================================
                     SUBMIT
                =================================================== -->

                <div class="sticky-submit">

                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">

                        <div class="small text-muted">

                            <strong>
                                Perhatian:
                            </strong>

                            Semua attachment yang bertanda
                            <span class="text-danger">*</span>
                            wajib diupload.

                        </div>


                        <button
                            type="submit"
                            name="action_type"
                            value="SUBMITTED"
                            class="btn btn-brand px-5 py-2 btn-mobile-full shadow"
                            id="btnSubmit"
                        >

                            Upload Semua Evidence

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

</div>


<script>

/*
|--------------------------------------------------------------------------
| UPDATE INFORMASI PESERTA
|--------------------------------------------------------------------------
*/

function updatePesertaInfo() {

    const select =
        document.getElementById('select_peserta');

    const selectedOption =
        select.options[select.selectedIndex];


    if (
        selectedOption &&
        selectedOption.value !== ''
    ) {

        document.getElementById('info_nip').innerText =
            selectedOption.getAttribute('data-nip') || '-';

        document.getElementById('info_jabatan').innerText =
            selectedOption.getAttribute('data-jabatan') || '-';

        document.getElementById('info_cabang').innerText =
            selectedOption.getAttribute('data-cabang') || '-';

        document.getElementById('info_batch').innerText =
            selectedOption.getAttribute('data-batch') || '-';

    } else {

        document.getElementById('info_nip').innerText = '-';
        document.getElementById('info_jabatan').innerText = '-';
        document.getElementById('info_cabang').innerText = '-';
        document.getElementById('info_batch').innerText = '-';

    }

}


/*
|--------------------------------------------------------------------------
| VALIDASI UKURAN FILE
|--------------------------------------------------------------------------
*/

document
    .querySelectorAll('input[type="file"]')
    .forEach(function(input) {

        input.addEventListener('change', function() {

            const maxMb =
                parseFloat(
                    this.dataset.maxMb || '5'
                );

            const maxBytes =
                maxMb * 1024 * 1024;

            const errorElement =
                this
                    .closest('.evidence-upload-item')
                    ?.querySelector('.file-error');


            if (
                errorElement
            ) {

                errorElement.classList.add(
                    'd-none'
                );

                errorElement.innerText = '';

            }


            if (
                this.files &&
                this.files.length > 0
            ) {

                const file =
                    this.files[0];


                if (
                    file.size > maxBytes
                ) {

                    const message =
                        'Ukuran file terlalu besar. Maksimal ' +
                        maxMb +
                        ' MB.';


                    if (
                        errorElement
                    ) {

                        errorElement.innerText =
                            message;

                        errorElement.classList.remove(
                            'd-none'
                        );

                    }


                    this.value = '';

                    alert(message);

                }

            }

        });

    });


/*
|--------------------------------------------------------------------------
| VALIDASI FORM SEBELUM SUBMIT
|--------------------------------------------------------------------------
*/

document
    .getElementById('assessmentForm')
    .addEventListener('submit', function(event) {

        const files =
            this.querySelectorAll(
                'input[type="file"][required]'
            );

        let valid = true;

        let firstEmpty = null;


        files.forEach(function(input) {

            if (
                !input.files ||
                input.files.length === 0
            ) {

                valid = false;

                if (
                    !firstEmpty
                ) {

                    firstEmpty = input;

                }

            }

        });


        if (!valid) {

            event.preventDefault();

            alert(
                'Masih ada attachment wajib yang belum diupload. Silakan lengkapi semua file terlebih dahulu.'
            );


            if (
                firstEmpty
            ) {

                firstEmpty.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

            }

            return false;

        }


        const confirmation =
            confirm(
                'Pastikan seluruh attachment sudah benar.\n\n' +
                'Apakah Anda yakin ingin mengirim seluruh evidence?'
            );


        if (!confirmation) {

            event.preventDefault();

            return false;

        }


        const button =
            document.getElementById(
                'btnSubmit'
            );


        button.disabled = true;

        button.innerHTML =
            'Mengupload...';

    });

</script>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>