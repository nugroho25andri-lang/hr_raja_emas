<?php
session_start();

date_default_timezone_set('Asia/Jakarta');

/* =========================================================
   1. CEK LOGIN
   ========================================================= */
$base_url = '/hr_raja_emas/cbt_rei';

if (empty($_SESSION['admin_logged_in'])) {
    header("Location: " . $base_url . "/login.php");
    exit();
}

/* =========================================================
   2. KONEKSI DATABASE
   ========================================================= */
$host   = "localhost";
$user   = "root";
$pass   = "26reijuara!";
$dbname = "db_cbt_rei";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
$conn->query("SET time_zone = '+07:00'");

/* =========================================================
   3. DATA SESSION
   ========================================================= */
$auth_cabang = trim($_SESSION['auth_cabang'] ?? '');
/* =========================================================
   4. HELPER
   ========================================================= */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function statusBadge($status)
{
    $status = trim((string)$status);

    if ($status === 'Approved') {
        return '<span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Approved</span>';
    }

    if ($status === 'Revision') {
        return '<span class="badge bg-warning text-dark"><i class="fa-solid fa-triangle-exclamation me-1"></i>Revision</span>';
    }

    return '<span class="badge bg-secondary"><i class="fa-solid fa-clock me-1"></i>Pending</span>';
}

function scoreBadge($score)
{
    if ($score === null || $score === '') {
        return '<span class="text-muted">-</span>';
    }

    $score = (float)$score;

    if ($score >= 4.5) {
        $class = 'bg-success';
    } elseif ($score >= 3.5) {
        $class = 'bg-primary';
    } elseif ($score >= 2.5) {
        $class = 'bg-info text-dark';
    } elseif ($score >= 1.5) {
        $class = 'bg-warning text-dark';
    } else {
        $class = 'bg-danger';
    }

    return '<span class="badge ' . $class . ' fs-6">' . number_format($score, 2) . '</span>';
}

/* =========================================================
   5. FILTER CABANG
   ========================================================= */
/*
|--------------------------------------------------------------------------
| PENTING:
| auth_cabang TIDAK digunakan untuk membatasi tampilan.
| Admin/Trainer bisa melihat semua cabang.
|--------------------------------------------------------------------------
*/
$filter_cabang = trim($_GET['cabang'] ?? '');

/* =========================================================
   6. PROSES PENILAIAN
   ========================================================= */
$flash_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assessment'])) {

    $participant_id  = intval($_POST['participant_id'] ?? 0);
    $status_peserta   = trim($_POST['status_peserta'] ?? 'Pending');
    $catatan_peserta  = trim($_POST['catatan_peserta'] ?? '');
    $details          = $_POST['detail'] ?? [];

    if ($participant_id <= 0) {

        $flash_msg = '
        <div class="alert alert-danger alert-dismissible fade show">
            Peserta tidak valid.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';

    } else {

        /* =====================================================
           CEK PESERTA
        ===================================================== */
        $stmtPesertaCheck = $conn->prepare("
            SELECT id, nama_peserta
            FROM peserta
            WHERE id = ?
            LIMIT 1
        ");
        $stmtPesertaCheck->bind_param("i", $participant_id);
        $stmtPesertaCheck->execute();
        $resultPesertaCheck = $stmtPesertaCheck->get_result();

        if ($resultPesertaCheck->num_rows === 0) {

            $flash_msg = '
            <div class="alert alert-danger alert-dismissible fade show">
                Data peserta tidak ditemukan.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';

        } else {

            $conn->begin_transaction();

            try {

                /*
                |--------------------------------------------------------------------------
                | 1. UPDATE DETAIL PENILAIAN
                |--------------------------------------------------------------------------
                */
                foreach ($details as $detail_id => $data) {

                    $detail_id_int = intval($detail_id);

                    if ($detail_id_int <= 0) {
                        continue;
                    }

                    $checklist = trim($data['checklist'] ?? 'Undone');
                    $skala     = intval($data['skala'] ?? 1);

                    if ($skala < 1) {
                        $skala = 1;
                    }
                    if ($skala > 5) {
                        $skala = 5;
                    }

                    $catatan_ind = trim($data['catatan_ind'] ?? '');

                    /*
                    |--------------------------------------------------------------------------
                    | Pastikan detail benar-benar milik peserta.
                    |--------------------------------------------------------------------------
                    */
                    $stmtValidDetail = $conn->prepare("
                        SELECT d.id, d.submission_id
                        FROM ojt_submission_details d
                        INNER JOIN ojt_submissions s ON s.id = d.submission_id
                        WHERE d.id = ?
                          AND s.peserta_id = ?
                        LIMIT 1
                    ");
                    $stmtValidDetail->bind_param("ii", $detail_id_int, $participant_id);
                    $stmtValidDetail->execute();
                    $resultValidDetail = $stmtValidDetail->get_result();

                    if ($resultValidDetail->num_rows === 0) {
                        $stmtValidDetail->close();
                        continue;
                    }
                    $stmtValidDetail->close();

                    /*
                    |--------------------------------------------------------------------------
                    | UPDATE DETAIL
                    |--------------------------------------------------------------------------
                    */
                    $stmtUpdateDetail = $conn->prepare("
                        UPDATE ojt_submission_details
                        SET checklist_status = ?,
                            nilai_skala = ?,
                            catatan_assessor = ?
                        WHERE id = ?
                    ");
                    $stmtUpdateDetail->bind_param("sisi", $checklist, $skala, $catatan_ind, $detail_id_int);
                    $stmtUpdateDetail->execute();
                    $stmtUpdateDetail->close();
                }

                /*
                |--------------------------------------------------------------------------
                | 2. AMBIL SEMUA SUBMISSION PESERTA
                |--------------------------------------------------------------------------
                */
                $stmtSubmission = $conn->prepare("
                    SELECT id
                    FROM ojt_submissions
                    WHERE peserta_id = ?
                ");
                $stmtSubmission->bind_param("i", $participant_id);
                $stmtSubmission->execute();
                $resultSubmission = $stmtSubmission->get_result();

                /*
                |--------------------------------------------------------------------------
                | 3. UPDATE SETIAP SUBMISSION
                |--------------------------------------------------------------------------
                */
                while ($submission = $resultSubmission->fetch_assoc()) {

                    $submission_id = (int)$submission['id'];

                    /*
                    |--------------------------------------------------------------------------
                    | Hitung rata-rata indikator submission
                    |--------------------------------------------------------------------------
                    */
                    $stmtAvg = $conn->prepare("
                        SELECT AVG(nilai_skala) AS rata_rata
                        FROM ojt_submission_details
                        WHERE submission_id = ?
                    ");
                    $stmtAvg->bind_param("i", $submission_id);
                    $stmtAvg->execute();
                    $resultAvg = $stmtAvg->get_result();
                    $avgRow = $resultAvg->fetch_assoc();
                    $scoreSubmission = (float)($avgRow['rata_rata'] ?? 0);
                    $stmtAvg->close();

                    /*
                    |--------------------------------------------------------------------------
                    | UPDATE SUBMISSION
                    |--------------------------------------------------------------------------
                    */
                    $stmtUpdateSubmission = $conn->prepare("
                        UPDATE ojt_submissions
                        SET status_hr = ?,
                            catatan_hr = ?,
                            total_skor = ?,
                            reviewed_at = NOW()
                        WHERE id = ?
                    ");
                    $stmtUpdateSubmission->bind_param(
                        "ssdi",
                        $status_peserta,
                        $catatan_peserta,
                        $scoreSubmission,
                        $submission_id
                    );
                    $stmtUpdateSubmission->execute();
                    $stmtUpdateSubmission->close();
                }

                $stmtSubmission->close();

                $conn->commit();

                $flash_msg = '
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fa-solid fa-circle-check me-2"></i>
                    Penilaian peserta <strong>berhasil disimpan</strong>.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';

            } catch (Throwable $e) {

                $conn->rollback();

                $flash_msg = '
                <div class="alert alert-danger alert-dismissible fade show">
                    <strong>Gagal menyimpan penilaian:</strong> ' . e($e->getMessage()) . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
            }
        }

        $stmtPesertaCheck->close();
    }
}

/* =========================================================
   7. DAFTAR SEMUA CABANG
   ========================================================= */
$cabang_list = [];

$qCabang = $conn->query("
    SELECT DISTINCT cabang
    FROM ojt_submissions
    WHERE cabang IS NOT NULL
      AND cabang <> ''
    ORDER BY cabang ASC
");

if ($qCabang) {
    while ($cb = $qCabang->fetch_assoc()) {
        $cabang_list[] = $cb['cabang'];
    }
}

/* =========================================================
   8. QUERY PESERTA
   ========================================================= */
/*
|--------------------------------------------------------------------------
| KONSEP:
|
| 1 peserta = 1 baris.
|
| Jika filter cabang kosong: tampilkan SEMUA CABANG.
| Jika filter cabang dipilih: hanya cabang tersebut.
|--------------------------------------------------------------------------
*/
$participants = [];

if ($filter_cabang !== '') {

    $stmtParticipants = $conn->prepare("
        SELECT
            p.id AS peserta_id,
            p.nama_peserta,
            p.nip,
            p.jabatan,
            s.cabang,
            COUNT(DISTINCT s.id) AS jumlah_submission,
            COUNT(DISTINCT d.id) AS jumlah_detail,
            AVG(d.nilai_skala) AS rata_rata,
            MAX(s.created_at) AS submit_terakhir,
            CASE
                WHEN SUM(CASE WHEN s.status_hr = 'Revision' THEN 1 ELSE 0 END) > 0
                    THEN 'Revision'
                WHEN SUM(CASE WHEN s.status_hr = 'Pending' OR s.status_hr IS NULL OR s.status_hr = '' THEN 1 ELSE 0 END) > 0
                    THEN 'Pending'
                ELSE 'Approved'
            END AS status_peserta
        FROM ojt_submissions s
        LEFT JOIN peserta p ON s.peserta_id = p.id
        LEFT JOIN ojt_submission_details d ON d.submission_id = s.id
        WHERE s.cabang = ?
        GROUP BY p.id, p.nama_peserta, p.nip, p.jabatan, s.cabang
        ORDER BY p.nama_peserta ASC
    ");
    $stmtParticipants->bind_param("s", $filter_cabang);
    $stmtParticipants->execute();
    $resultParticipants = $stmtParticipants->get_result();

    while ($row = $resultParticipants->fetch_assoc()) {
        $participants[] = $row;
    }

    $stmtParticipants->close();

} else {

    /*
    |--------------------------------------------------------------------------
    | SEMUA CABANG
    |--------------------------------------------------------------------------
    */
    $qParticipants = $conn->query("
        SELECT
            p.id AS peserta_id,
            p.nama_peserta,
            p.nip,
            p.jabatan,
            s.cabang,
            COUNT(DISTINCT s.id) AS jumlah_submission,
            COUNT(DISTINCT d.id) AS jumlah_detail,
            AVG(d.nilai_skala) AS rata_rata,
            MAX(s.created_at) AS submit_terakhir,
            CASE
                WHEN SUM(CASE WHEN s.status_hr = 'Revision' THEN 1 ELSE 0 END) > 0
                    THEN 'Revision'
                WHEN SUM(CASE WHEN s.status_hr = 'Pending' OR s.status_hr IS NULL OR s.status_hr = '' THEN 1 ELSE 0 END) > 0
                    THEN 'Pending'
                ELSE 'Approved'
            END AS status_peserta
        FROM ojt_submissions s
        LEFT JOIN peserta p ON s.peserta_id = p.id
        LEFT JOIN ojt_submission_details d ON d.submission_id = s.id
        GROUP BY p.id, p.nama_peserta, p.nip, p.jabatan, s.cabang
        ORDER BY s.cabang ASC, p.nama_peserta ASC
    ");

    if ($qParticipants) {
        while ($row = $qParticipants->fetch_assoc()) {
            $participants[] = $row;
        }
    }
}

/* =========================================================
   9. AMBIL SUBMISSION + DETAIL SETIAP PESERTA
   ========================================================= */
$participantSubmissions = [];

foreach ($participants as $participant) {

    $peserta_id = (int)$participant['peserta_id'];
    $participantSubmissions[$peserta_id] = [];

    /*
    |--------------------------------------------------------------------------
    | Jika filter cabang aktif
    |--------------------------------------------------------------------------
    */
    if ($filter_cabang !== '') {

        $stmtSub = $conn->prepare("
            SELECT
                s.id AS submission_id,
                s.peserta_id,
                s.cabang,
                s.status_hr,
                s.catatan_hr,
                s.total_skor,
                s.created_at,
                s.reviewed_at,
                c.nama_checkpoint
            FROM ojt_submissions s
            LEFT JOIN ojt_checkpoint c ON s.checkpoint_id = c.id
            WHERE s.peserta_id = ?
              AND s.cabang = ?
            ORDER BY s.id DESC
        ");
        $stmtSub->bind_param("is", $peserta_id, $filter_cabang);

    } else {

        /*
        |--------------------------------------------------------------------------
        | Semua cabang
        |--------------------------------------------------------------------------
        */
        $stmtSub = $conn->prepare("
            SELECT
                s.id AS submission_id,
                s.peserta_id,
                s.cabang,
                s.status_hr,
                s.catatan_hr,
                s.total_skor,
                s.created_at,
                s.reviewed_at,
                c.nama_checkpoint
            FROM ojt_submissions s
            LEFT JOIN ojt_checkpoint c ON s.checkpoint_id = c.id
            WHERE s.peserta_id = ?
            ORDER BY s.id DESC
        ");
        $stmtSub->bind_param("i", $peserta_id);
    }

    $stmtSub->execute();
    $resultSub = $stmtSub->get_result();

    while ($sub = $resultSub->fetch_assoc()) {

        $submission_id = (int)$sub['submission_id'];

        /*
        |--------------------------------------------------------------------------
        | DETAIL INDIKATOR
        |--------------------------------------------------------------------------
        */
        $stmtDetails = $conn->prepare("
            SELECT
                d.id AS detail_id,
                d.indikator_id,
                d.file_path,
                d.checklist_status,
                d.nilai_skala,
                d.catatan_assessor,
                i.kode_indikator,
                i.index_name,
                i.assessment_part,
                i.evidence_description,
                i.sequence_no,
                k.nama_kategori
            FROM ojt_submission_details d
            LEFT JOIN ojt_indikator i
                ON i.id = d.indikator_id
            LEFT JOIN ojt_kategori k
                ON k.id = i.id_kategori
            WHERE d.submission_id = ?
            ORDER BY
                COALESCE(i.sequence_no, d.id) ASC,
                d.id ASC
        ");
        $stmtDetails->bind_param("i", $submission_id);
        $stmtDetails->execute();
        $resultDetails = $stmtDetails->get_result();

        $sub['details'] = [];

        while ($det = $resultDetails->fetch_assoc()) {
            $sub['details'][] = $det;
        }

        $stmtDetails->close();

        $participantSubmissions[$peserta_id][] = $sub;
    }

    $stmtSub->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Peserta OJT</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --brand-color: #421a40;
            --brand-hover: #2f122d;
        }

        body {
            background-color: #f4f1f5;
            font-size: 0.9rem;
        }

        .bg-brand {
            background-color: var(--brand-color) !important;
            color: #fff !important;
        }

        .btn-brand {
            background-color: var(--brand-color);
            color: #fff;
            border: none;
        }

        .btn-brand:hover {
            background-color: var(--brand-hover);
            color: #fff;
        }

        .border-brand {
            border-color: var(--brand-color) !important;
        }

        .text-brand {
            color: var(--brand-color) !important;
        }

        .card-custom {
            border: none;
            border-radius: 12px;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            white-space: nowrap;
            font-size: 0.8rem;
            vertical-align: middle;
        }

        .table tbody td {
            vertical-align: middle;
        }

        .participant-name {
            font-weight: 700;
            color: #2d2230;
        }

        .action-btn {
            min-width: 80px;
        }

        .checkpoint-card {
            border-left: 4px solid var(--brand-color);
        }

        .file-btn {
            white-space: nowrap;
        }

        .modal-xl-custom {
            max-width: 1400px;
        }

        .detail-table th {
            font-size: 0.78rem;
        }

        .detail-table td {
            font-size: 0.82rem;
        }

        .indicator-main {
            font-weight: 600;
            color: #172033;
            line-height: 1.35;
        }

        .indicator-part {
            margin-top: 3px;
            color: #718096;
            line-height: 1.35;
        }

        .stat-box {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 12px;
            background: #fff;
        }

        @media (max-width: 768px) {
            .action-btn {
                width: 100%;
                margin-bottom: 4px;
            }
        }

        :root {

    --bg-dark: #230b20;

    --bg-sidebar: #1d091a;

    --gold: #d4af37;

    --gold-dark: #b89628;

    --gold-soft: #fff8df;

    --text: #172033;

    --muted: #718096;

    --border: #e3e7ed;

    --bg-page: #f4f6f9;

    --bg-header: #f8fafc;

    --green: #198754;

    --green-soft: #e1f4e8;

    --yellow: #9a701e;

    --yellow-soft: #fff5d8;

    --red: #dc3545;
}

/* =========================================================
   RESET
========================================================= */

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    padding: 0;

    background: var(--bg-page);

    font-family:
        "Segoe UI",
        Roboto,
        Arial,
        sans-serif;

    color: var(--text);
}

/* =========================================================
   NAVBAR
========================================================= */

.navbar-custom {

    height: 66px;

    background: var(--bg-dark);

    padding: 12px 30px;

    border-bottom: 2px solid var(--gold);

    position: sticky;

    top: 0;

    z-index: 1000;
}

.navbar-brand img {
    height: 38px;
}

.admin-profile {

    background: rgba(255,255,255,.1);

    padding: 6px 16px;

    border-radius: 30px;

    display: flex;

    align-items: center;

    gap: 12px;
}

.avatar-circle {

    width: 38px;

    height: 38px;

    background: #e2c044;

    color: var(--bg-dark);

    border-radius: 50%;

    display: flex;

    align-items: center;

    justify-content: center;

    font-weight: 700;
}

/* =========================================================
   WRAPPER
========================================================= */

.wrapper {

    display: flex;

    min-height:
        calc(100vh - 66px);
}

/* =========================================================
   SIDEBAR
========================================================= */

.sidebar {

    width: 250px;

    flex-shrink: 0;

    background: var(--bg-dark);

    color: #bfaabf;

    padding-top: 20px;

    position: sticky;

    top: 66px;

    height:
        calc(100vh - 66px);

    overflow-y: auto;
}

.sidebar-heading {

    font-size: 11px;

    text-transform: uppercase;

    letter-spacing: 1px;

    color: var(--gold);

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

    font-size: 14px;

    transition: .2s;
}

.nav-link-custom:hover {

    background:
        rgba(255,255,255,.05);

    color: #fff;
}

.nav-link-custom.active {

    background:
        rgba(255,255,255,.12);

    color: #fff;

    border-left:
        4px solid var(--gold);
}

/* =========================================================
   CONTENT
========================================================= */

.content {

    flex: 1;

    min-width: 0;

    padding:
        24px 28px 35px;
}

/* =========================================================
   CARD
========================================================= */

.card-table {

    width: 100%;

    background: #fff;

    border:
        1px solid #e8ebef;

    border-radius: 16px;

    box-shadow:
        0 5px 20px rgba(0,0,0,.035);

    padding: 22px;
}

/* =========================================================
   TITLE
========================================================= */

.card-table > div:first-child h5 {

    margin: 0;

    font-size: 23px;

    font-weight: 700;

    color: #172033 !important;
}

.card-table > div:first-child h5 i {

    color: #f5b800 !important;

    font-size: 22px;

    margin-right: 7px;
}

/* =========================================================
   FILTER
========================================================= */

.filter-box {

    width: 100%;

    background: #f8fafc;

    border:
        1px solid #e0e5eb;

    border-radius: 14px;

    padding:
        17px 20px;

    margin-top: 18px;

    margin-bottom: 14px;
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

/* =========================================================
   SELECT
========================================================= */

.filter-select {

    width: 100%;

    height: 48px;

    border:
        1px solid #d6dce4;

    border-radius: 10px;

    background: #fff;

    padding: 0 14px;

    font-size: 16px;

    color: #374151;

    outline: none;
}

.filter-select:focus {

    border-color:
        var(--gold);

    box-shadow:
        0 0 0 3px
        rgba(212,175,55,.12);
}

/* =========================================================
   SEARCH
========================================================= */

.search-wrapper {

    width: 100%;

    position: relative;
}

.search-wrapper i {

    position: absolute;

    left: 15px;

    top: 50%;

    transform:
        translateY(-50%);

    color: #9ca3af;

    font-size: 18px;

    z-index: 2;
}

.search-box {

    width: 100% !important;

    max-width: none !important;

    height: 48px;

    border-radius:
        10px !important;

    border:
        1px solid #d6dce4 !important;

    background:
        #fff !important;

    padding-left:
        44px !important;

    padding-right: 14px;

    font-size: 16px;

    color: #374151;
}

.search-box:focus {

    border-color:
        var(--gold) !important;

    box-shadow:
        0 0 0 3px
        rgba(212,175,55,.12)
        !important;
}

/* =========================================================
   BUTTON FILTER
========================================================= */

.filter-box .btn {

    height: 48px;

    border-radius: 10px;

    font-weight: 600;

    white-space: nowrap;

    padding:
        0 18px;
}

.filter-box .btn-dark {

    background: #252b33;

    border-color: #252b33;
}

.filter-box .btn-dark:hover {

    background: #171b20;

    border-color: #171b20;
}

/* =========================================================
   BATCH
========================================================= */

.badge-batch {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    gap: 6px;

    min-width: 65px;

    height: 34px;

    padding:
        0 12px;

    background:
        var(--gold-soft);

    border:
        1px solid #f1d778;

    color: #8a6d1d;

    border-radius: 20px;

    font-size: 13px;

    font-weight: 700;

    white-space: nowrap;
}

/* =========================================================
   TABLE
========================================================= */

.table-responsive {

    width: 100%;

    overflow-x: auto;

    border-radius: 12px;
}

.table {

    width: 100%;

    margin: 0;

    table-layout: fixed;

    border-collapse:
        separate;

    border-spacing: 0;
}

.table thead th {

    background:
        var(--bg-header) !important;

    color: #111827 !important;

    font-size: 14px;

    font-weight: 700;

    padding:
        14px 16px;

    border-bottom:
        1px solid #dfe4ea;

    vertical-align: middle;

    white-space: nowrap;
}

/* =========================================================
   COLUMN
========================================================= */

.table thead th:nth-child(1) {
    width: 18%;
}

.table thead th:nth-child(2) {
    width: 10%;
}

.table thead th:nth-child(3) {
    width: 10%;
}

.table thead th:nth-child(4) {
    width: 25%;
}

.table thead th:nth-child(5) {
    width: 7%;
}

.table thead th:nth-child(6) {
    width: 8%;
}

.table thead th:nth-child(7) {
    width: 13%;
}

.table thead th:nth-child(8) {
    width: 9%;
}

/* =========================================================
   BODY
========================================================= */

.table tbody td {

    padding:
        18px 16px;

    border-bottom:
        1px solid #e3e7ed;

    vertical-align: middle;

    color: #374151;

    font-size: 14px;
}

.table tbody tr {

    background: #fff;

    transition:
        background .15s ease;
}

.table tbody tr:hover {

    background: #fafbfc;
}

.table tbody tr:last-child td {

    border-bottom: none;
}

/* =========================================================
   NAME
========================================================= */

.table tbody td:first-child {

    overflow: hidden;
}

.table tbody td:first-child .fw-bold {

    display: block;

    color: #172033 !important;

    font-size: 15px;

    font-weight: 700;

    line-height: 1.45;

    white-space: normal;

    overflow-wrap: anywhere;
}

.table tbody td:first-child small {

    display: block;

    margin-top: 5px;

    color: #7b8492 !important;

    font-size: 13px;
}

/* =========================================================
   BATCH
========================================================= */

.table tbody td:nth-child(2) {

    text-align: center;
}

.table .badge-batch {

    min-width: 72px;

    height: 46px;

    padding: 0 10px;

    border-radius: 23px;

    font-size: 14px;
}

/* =========================================================
   DAY
========================================================= */

.table tbody td:nth-child(3) {

    white-space: nowrap;
}

.badge-day {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    min-width: 88px;

    height: 38px;

    padding: 0 14px;

    background: #32132f;

    color: #fff;

    border-radius: 20px;

    font-size: 14px;

    font-weight: 700;

    white-space: nowrap;
}

/* =========================================================
   ANSWER
========================================================= */

.text-preview {

    width: 100%;

    max-width: 100%;

    padding-right: 5px;

    color: #596273;

    font-size: 14px;

    white-space: nowrap;

    overflow: hidden;

    text-overflow: ellipsis;
}

/* =========================================================
   SCORE
========================================================= */

.table tbody td:nth-child(5),
.table tbody td:nth-child(6) {

    text-align: center;

    font-size: 15px;

    font-weight: 600;

    white-space: nowrap;
}

.table td.text-success {

    color: #168344 !important;

    font-size: 16px !important;

    font-weight: 700 !important;
}

/* =========================================================
   STATUS
========================================================= */

.table tbody td:nth-child(7) {

    text-align: center;
}

.badge-menunggu,
.badge-dikoreksi {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    min-width: 125px;

    height: 44px;

    padding: 0 12px;

    border-radius: 9px;

    font-size: 13px;

    font-weight: 700;

    white-space: nowrap;
}

.badge-menunggu {

    background:
        var(--yellow-soft);

    color: #956c19;

    border:
        1px solid #f1d98e;
}

.badge-dikoreksi {

    background:
        var(--green-soft);

    color: #19733b;

    border:
        1px solid #bde5ca;
}

/* =========================================================
   ACTION
========================================================= */

.table tbody td:last-child {

    text-align: center;

    white-space: nowrap;
}

.table tbody td:last-child .d-flex {

    display: flex !important;

    align-items: center;

    justify-content: center;

    gap: 8px !important;

    flex-wrap: nowrap !important;
}

.btn-action-delete,
.btn-action-edit {

    width: 44px;

    height: 44px;

    padding: 0 !important;

    display: inline-flex !important;

    align-items: center;

    justify-content: center;

    border-radius:
        9px !important;

    background: #fff;

    font-size: 15px;

    transition: .15s ease;
}

/* DELETE */

.btn-action-delete {

    border:
        1.5px solid #ef3340 !important;

    color:
        #ef3340 !important;
}

.btn-action-delete:hover {

    background:
        #ef3340 !important;

    color: #fff !important;
}

/* EDIT */

.btn-action-edit {

    border:
        1.5px solid #eab308 !important;

    color:
        #a86f00 !important;
}

.btn-action-edit:hover {

    background:
        #eab308 !important;

    color: #fff !important;
}

/* =========================================================
   MODAL
========================================================= */

.modal-content {

    border: none;

    border-radius: 14px;

    /* Jangan mematikan scroll modal */
    overflow: hidden;

    box-shadow:
        0 20px 50px
        rgba(0,0,0,.15);
}

/* =========================================================
   FIX SCROLL MODAL PENILAIAN OJT
   ========================================================= */
.modal-dialog-scrollable {
    height: calc(100vh - 2rem);
    max-height: calc(100vh - 2rem);
}

.modal-dialog-scrollable .modal-content {
    height: 100%;
    max-height: 100%;
    display: flex;
    flex-direction: column;
}

.modal-dialog-scrollable form {
    min-height: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.modal-dialog-scrollable .modal-header,
.modal-dialog-scrollable .modal-footer {
    flex: 0 0 auto;
}

.modal-dialog-scrollable .modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto !important;
    overflow-x: hidden;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
}

/* Tabel boleh scroll horizontal tanpa mengganggu scroll modal */
.modal-dialog-scrollable .table-responsive {
    overflow-x: auto;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
}

@media (max-width: 768px) {
    .modal-dialog-scrollable {
        height: calc(100vh - 0.5rem);
        max-height: calc(100vh - 0.5rem);
        margin: 0.25rem;
    }

    .modal-dialog-scrollable .modal-body {
        padding: 12px !important;
    }

    .modal-dialog-scrollable .table {
        min-width: 950px;
    }
}

.modal-header {

    padding:
        16px 20px;
}

.modal-title {

    font-size: 18px;

    font-weight: 700;
}

.modal-body {

    padding: 20px;
}

.modal-footer {

    padding:
        14px 20px;
}

/* =========================================================
   DAY 5
========================================================= */

.day5-wrapper {

    margin-top: 35px;

    padding-top: 25px;

    border-top:
        2px solid #f0f0f0;
}

.day5-title {

    font-size: 20px;

    font-weight: 700;

    color: #172033;
}

.day5-subtitle {

    font-size: 13px;

    color: #6b7280;
}

/* =========================================================
   SCROLLBAR
========================================================= */

.table-responsive::-webkit-scrollbar {

    height: 7px;
}

.table-responsive::-webkit-scrollbar-track {

    background: #f1f3f5;
}

.table-responsive::-webkit-scrollbar-thumb {

    background: #cbd5e1;

    border-radius: 10px;
}

/* =========================================================
   TABLET
========================================================= */

@media (max-width: 1200px) {

    .content {

        padding: 20px;
    }

    .card-table {

        padding: 18px;
    }

    .table {

        min-width: 1050px;
    }
}

/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 768px) {

    .content {

        padding: 12px;
    }

    .card-table {

        padding: 14px;

        border-radius: 12px;
    }

    .card-table > div:first-child h5 {

        font-size: 19px;
    }

    .filter-box {

        padding: 14px;
    }

    .filter-box .row > div {

        width: 100%;
    }

    .filter-box .d-flex {

        width: 100%;
    }

    .filter-box .d-flex .btn {

        flex: 1;
    }

    .table {

        min-width: 1050px;
    }
}

/* =========================================================
   SMALL MOBILE
========================================================= */

@media (max-width: 480px) {

    .content {

        padding: 8px;
    }

    .card-table {

        padding: 10px;
    }

    .filter-box {

        padding: 12px;
    }
}

    </style>
</head>
<body>

<!-- =====================================================
     NAVBAR
===================================================== -->
<?php include __DIR__ . '/../navbar.php'; ?>

<div class="wrapper">

    <?php include __DIR__ . '/../sidebar.php'; ?>

<div class="container-fluid px-4 pb-5">

    <!-- =================================================
         FLASH MESSAGE
    ================================================== -->
    <?= $flash_msg ?>

    <!-- =================================================
         HEADER
    ================================================== -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <!-- <h5 class="fw-bold mb-1">
                <i class="fa-solid fa-users me-2 text-brand"></i>
                Daftar Peserta
            </h5> -->
            <!-- <div class="text-muted small">
                Satu baris untuk satu peserta.
            </div> -->
        </div>
        <div>
            <span class="badge bg-brand fs-6">
                <i class="fa-solid fa-user-group me-1"></i>
                <?= count($participants) ?> Peserta
            </span>
        </div>
    </div>

    <!-- =================================================
         FILTER CABANG
    ================================================== -->
    <div class="card card-custom shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">

                <div class="col-md-5">
                    <label class="form-label fw-bold small">
                        <i class="fa-solid fa-building me-1"></i>
                        Filter Cabang
                    </label>

                    <select name="cabang" class="form-select border-brand">
                        <option value="">-- Semua Cabang --</option>
                        <?php foreach ($cabang_list as $cb): ?>
                            <option value="<?= e($cb) ?>" <?= ($filter_cabang === $cb) ? 'selected' : '' ?>>
                                <?= e($cb) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="form-text">
                        Anda dapat melihat peserta dari semua cabang.
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="stat-box">
                        <div class="small text-muted">Peserta Ditampilkan</div>
                        <div class="fw-bold fs-5 text-brand"><?= count($participants) ?></div>
                    </div>
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-brand flex-fill">
                        <i class="fa-solid fa-filter me-1"></i>
                        Filter
                    </button>
                    <a href="<?= e($_SERVER['PHP_SELF']) ?>" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-rotate"></i>
                    </a>
                </div>

            </form>
        </div>
    </div>

    <!-- =================================================
         TABEL PESERTA
    ================================================== -->
    <div class="card card-custom shadow-sm">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="fw-bold mb-0">
                <i class="fa-solid fa-table-list me-2 text-brand"></i>
                Daftar Peserta
                <?php if ($filter_cabang !== ''): ?>
                    <span class="text-brand">- <?= e($filter_cabang) ?></span>
                <?php else: ?>
                    <span class="badge bg-secondary ms-2">Semua Cabang</span>
                <?php endif; ?>
            </h6>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width:50px">No</th>
                            <th>Peserta</th>
                            <th>NIP</th>
                            <th>Jabatan</th>
                            <th>Cabang</th>
                            <th class="text-center">Checkpoint</th>
                            <th class="text-center">Rata-rata</th>
                            <th class="text-center">Status</th>
                            <th class="text-center pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($participants)): ?>
                            <?php foreach ($participants as $index => $participant): ?>
                                <?php $peserta_id = (int)$participant['peserta_id']; ?>
                                <tr>
                                    <td class="ps-3 fw-bold text-muted"><?= $index + 1 ?></td>
                                    <td>
                                        <div class="participant-name">
                                            <i class="fa-solid fa-user me-1 text-brand"></i>
                                            <?= e($participant['nama_peserta'] ?? '-') ?>
                                        </div>
                                    </td>
                                    <td><?= e($participant['nip'] ?? '-') ?></td>
                                    <td><?= e($participant['jabatan'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge bg-secondary"><?= e($participant['cabang'] ?? '-') ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?= (int)$participant['jumlah_submission'] ?></span>
                                    </td>
                                    <td class="text-center"><?= scoreBadge($participant['rata_rata']) ?></td>
                                    <td class="text-center"><?= statusBadge($participant['status_peserta']) ?></td>
                                    <td class="text-center pe-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <!-- LIHAT -->
                                            <button type="button" class="btn btn-sm btn-outline-primary action-btn"
                                                    data-bs-toggle="modal" data-bs-target="#modalLihat<?= $peserta_id ?>">
                                                <i class="fa-solid fa-eye me-1"></i>
                                                Lihat
                                            </button>
                                            <!-- NILAI -->
                                            <button type="button" class="btn btn-sm btn-brand action-btn"
                                                    data-bs-toggle="modal" data-bs-target="#modalNilai<?= $peserta_id ?>">
                                                <i class="fa-solid fa-pen-to-square me-1"></i>
                                                Nilai
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-user-slash fa-2x mb-3"></i>
                                    <div class="fw-bold">Belum ada peserta</div>
                                    <div class="small">Tidak ada data peserta pada filter yang dipilih.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

</div><!-- /.wrapper -->

<!-- =====================================================
     SEMUA MODAL PESERTA
===================================================== -->
<?php foreach ($participants as $participant): ?>
    <?php
    $peserta_id = (int)$participant['peserta_id'];
    $subs = $participantSubmissions[$peserta_id] ?? [];
    ?>

    <!-- =================================================
         MODAL LIHAT PESERTA
    ================================================== -->
    <div class="modal fade" id="modalLihat<?= $peserta_id ?>" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-xl-custom">
            <div class="modal-content">

                <div class="modal-header bg-brand">
                    <div>
                        <h5 class="modal-title fw-bold">
                            <i class="fa-solid fa-user me-2"></i>
                            <?= e($participant['nama_peserta'] ?? '-') ?>
                        </h5>
                        <div class="small opacity-75">
                            NIP: <?= e($participant['nip'] ?? '-') ?>
                            &nbsp;|&nbsp;
                            Jabatan: <?= e($participant['jabatan'] ?? '-') ?>
                            &nbsp;|&nbsp;
                            Cabang: <?= e($participant['cabang'] ?? '-') ?>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <?php if (empty($subs)): ?>
                        <div class="alert alert-info">
                            Peserta belum memiliki submission/evidence.
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <h6 class="fw-bold">
                                <i class="fa-solid fa-folder-open me-2 text-brand"></i>
                                Evidence / Checkpoint Peserta
                            </h6>
                        </div>

                        <?php foreach ($subs as $sub): ?>
                            <div class="card shadow-sm mb-4 checkpoint-card">
                                <div class="card-header bg-light">
                                    <div class="row align-items-center">
                                        <div class="col-md-7">
                                            <div class="fw-bold text-brand">
                                                <?= e($sub['nama_checkpoint'] ?? 'OJT Checkpoint') ?>
                                            </div>
                                            <div class="small text-muted">
                                                Cabang: <?= e($sub['cabang'] ?? '-') ?>
                                                <br>
                                                Submit:
                                                <?php
                                                echo !empty($sub['created_at'])
                                                    ? date('d M Y H:i', strtotime($sub['created_at']))
                                                    : '-';
                                                ?>
                                            </div>
                                        </div>
                                        <div class="col-md-5 text-md-end mt-2 mt-md-0">
                                            <?= statusBadge($sub['status_hr']) ?>
                                            <span class="ms-1"><?= scoreBadge($sub['total_skor']) ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm detail-table">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Indikator</th>
                                                    <th class="text-center">File Evidence</th>
                                                    <th class="text-center">Checklist</th>
                                                    <th class="text-center">Nilai</th>
                                                    <th>Catatan Assessor</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($sub['details'])): ?>
                                                    <?php foreach ($sub['details'] as $dIndex => $det): ?>
                                                        <tr>
                                                            <td><?= $dIndex + 1 ?></td>
                                                            <td>
                                                                <?php
                                                                $indikatorIndex = trim((string)($det['index_name'] ?? ''));
                                                                $indikatorPart  = trim((string)($det['assessment_part'] ?? ''));
                                                                $indikatorKode  = trim((string)($det['kode_indikator'] ?? ''));
                                                                ?>

                                                                <?php if ($indikatorIndex !== '' || $indikatorPart !== ''): ?>
                                                                    <?php if ($indikatorIndex !== ''): ?>
                                                                        <div class="indicator-main">
                                                                            <?= e($indikatorIndex) ?>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                    <?php if ($indikatorPart !== ''): ?>
                                                                        <div class="indicator-part">
                                                                            <?= e($indikatorPart) ?>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                <?php elseif ($indikatorKode !== ''): ?>
                                                                    <div class="indicator-main">
                                                                        <?= e($indikatorKode) ?>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <span class="text-danger small">Indikator belum terhubung</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-center">
                                                                <?php $filePath = trim($det['file_path'] ?? ''); ?>
                                                                <?php if ($filePath !== ''): ?>
                                                                    <a href="<?= e($filePath) ?>" target="_blank" class="btn btn-sm btn-outline-primary file-btn">
                                                                        <i class="fa-solid fa-file-arrow-up me-1"></i>
                                                                        Lihat File
                                                                    </a>
                                                                <?php else: ?>
                                                                    <span class="badge bg-danger">Tidak Ada File</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-center">
                                                                <?php if (($det['checklist_status'] ?? '') === 'Done'): ?>
                                                                    <span class="badge bg-success">Done</span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-secondary">Undone</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-center"><?= scoreBadge($det['nilai_skala']) ?></td>
                                                            <td><?= e($det['catatan_assessor'] ?? '-') ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted py-3">
                                                            Tidak ada indikator.
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <?php if (!empty($sub['catatan_hr'])): ?>
                                        <div class="p-3 bg-light border-top">
                                            <div class="fw-bold small mb-1">Catatan Assessment Team:</div>
                                            <?= nl2br(e($sub['catatan_hr'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <?php if (!empty($subs)): ?>
                        <button type="button" class="btn btn-brand" data-bs-dismiss="modal"
                                data-bs-toggle="modal" data-bs-target="#modalNilai<?= $peserta_id ?>">
                            <i class="fa-solid fa-pen-to-square me-1"></i>
                            Nilai Peserta
                        </button>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <!-- =================================================
         MODAL NILAI PESERTA
    ================================================== -->
    <div class="modal fade" id="modalNilai<?= $peserta_id ?>" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-xl-custom">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="participant_id" value="<?= $peserta_id ?>">

                    <div class="modal-header bg-brand">
                        <div>
                            <h5 class="modal-title fw-bold">
                                <i class="fa-solid fa-clipboard-check me-2"></i>
                                Penilaian Peserta
                            </h5>
                            <div class="small opacity-75">
                                <?= e($participant['nama_peserta'] ?? '-') ?>
                                &nbsp;|&nbsp;
                                NIP: <?= e($participant['nip'] ?? '-') ?>
                                &nbsp;|&nbsp;
                                Cabang: <?= e($participant['cabang'] ?? '-') ?>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body p-4">
                        <?php if (empty($subs)): ?>
                            <div class="alert alert-warning">
                                Peserta belum memiliki evidence yang dapat dinilai.
                            </div>
                        <?php else: ?>

                            <!-- =================================
                                 INFORMASI PESERTA
                            ================================== -->
                            <div class="row g-3 mb-4">
                                <div class="col-md-3">
                                    <div class="stat-box">
                                        <div class="small text-muted">Nama Peserta</div>
                                        <div class="fw-bold"><?= e($participant['nama_peserta']) ?></div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="stat-box">
                                        <div class="small text-muted">NIP</div>
                                        <div class="fw-bold"><?= e($participant['nip']) ?></div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="stat-box">
                                        <div class="small text-muted">Jabatan</div>
                                        <div class="fw-bold"><?= e($participant['jabatan']) ?></div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="stat-box">
                                        <div class="small text-muted">Jumlah Checkpoint</div>
                                        <div class="fw-bold text-brand fs-5"><?= count($subs) ?></div>
                                    </div>
                                </div>
                            </div>

                            <!-- =================================
                                 SEMUA CHECKPOINT
                            ================================== -->
                            <?php foreach ($subs as $subIndex => $sub): ?>
                                <div class="card border shadow-sm mb-4">
                                    <div class="card-header bg-light">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <span class="badge bg-brand me-2">Checkpoint <?= $subIndex + 1 ?></span>
                                                <strong><?= e($sub['nama_checkpoint'] ?? 'OJT Checkpoint') ?></strong>
                                                <div class="small text-muted mt-1">
                                                    Cabang: <?= e($sub['cabang'] ?? '-') ?>
                                                </div>
                                            </div>
                                            <div><?= statusBadge($sub['status_hr']) ?></div>
                                        </div>
                                    </div>

                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped align-middle mb-0">
                                                <thead class="table-light text-center">
                                                    <tr>
                                                        <th style="width:40px">#</th>
                                                        <th style="width:25%">Indikator Penilaian</th>
                                                        <th style="width:14%">Evidence</th>
                                                        <th style="width:15%">Checklist</th>
                                                        <th style="width:18%">Skala 1-5</th>
                                                        <th style="width:25%">Catatan Assessor</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (!empty($sub['details'])): ?>
                                                        <?php foreach ($sub['details'] as $dIndex => $det): ?>
                                                            <tr>
                                                                <td class="text-center"><?= $dIndex + 1 ?></td>
                                                                <td>
                                                                    <?php
                                                                    $indikatorIndex = trim((string)($det['index_name'] ?? ''));
                                                                    $indikatorPart  = trim((string)($det['assessment_part'] ?? ''));
                                                                    $indikatorKode  = trim((string)($det['kode_indikator'] ?? ''));
                                                                    ?>

                                                                    <?php if ($indikatorIndex !== '' || $indikatorPart !== ''): ?>
                                                                        <?php if ($indikatorIndex !== ''): ?>
                                                                            <div class="indicator-main">
                                                                                <?= e($indikatorIndex) ?>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                        <?php if ($indikatorPart !== ''): ?>
                                                                            <div class="indicator-part">
                                                                                <?= e($indikatorPart) ?>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                    <?php elseif ($indikatorKode !== ''): ?>
                                                                        <div class="indicator-main">
                                                                            <?= e($indikatorKode) ?>
                                                                        </div>
                                                                    <?php else: ?>
                                                                        <span class="text-danger small">Indikator belum terhubung</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="text-center">
                                                                    <?php $filePath = trim($det['file_path'] ?? ''); ?>
                                                                    <?php if ($filePath !== ''): ?>
                                                                        <a href="<?= e($filePath) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                                            <i class="fa-solid fa-eye me-1"></i>
                                                                            Lihat
                                                                        </a>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-danger">Tidak Ada File</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <select name="detail[<?= (int)$det['detail_id'] ?>][checklist]" class="form-select form-select-sm border-brand">
                                                                        <option value="Done" <?= ($det['checklist_status'] === 'Done') ? 'selected' : '' ?>>
                                                                            Done - Sudah Melakukan
                                                                        </option>
                                                                        <option value="Undone" <?= ($det['checklist_status'] !== 'Done') ? 'selected' : '' ?>>
                                                                            Undone - Tidak Melakukan
                                                                        </option>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select name="detail[<?= (int)$det['detail_id'] ?>][skala]" class="form-select form-select-sm border-brand">
                                                                        <option value="1" <?= ((int)$det['nilai_skala'] === 1) ? 'selected' : '' ?>>1 - Sangat Kurang</option>
                                                                        <option value="2" <?= ((int)$det['nilai_skala'] === 2) ? 'selected' : '' ?>>2 - Kurang</option>
                                                                        <option value="3" <?= ((int)$det['nilai_skala'] === 3) ? 'selected' : '' ?>>3 - Cukup</option>
                                                                        <option value="4" <?= ((int)$det['nilai_skala'] === 4) ? 'selected' : '' ?>>4 - Baik</option>
                                                                        <option value="5" <?= ((int)$det['nilai_skala'] === 5) ? 'selected' : '' ?>>5 - Sangat Baik</option>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <input type="text"
                                                                           name="detail[<?= (int)$det['detail_id'] ?>][catatan_ind]"
                                                                           class="form-control form-control-sm border-brand"
                                                                           placeholder="Catatan indikator..."
                                                                           value="<?= e($det['catatan_assessor'] ?? '') ?>">
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td colspan="6" class="text-center text-muted py-3">
                                                                Tidak ada indikator untuk submission ini.
                                                            </td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <!-- =================================
                                 KESIMPULAN
                            ================================== -->
                            <?php
                            $catatanDefault = '';
                            foreach ($subs as $tmpSub) {
                                if (!empty($tmpSub['catatan_hr'])) {
                                    $catatanDefault = $tmpSub['catatan_hr'];
                                    break;
                                }
                            }
                            ?>

                            <div class="card border-brand">
                                <div class="card-header bg-brand text-white">
                                    <strong>
                                        <i class="fa-solid fa-clipboard-check me-2"></i>
                                        Kesimpulan Penilaian Peserta
                                    </strong>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">
                                                Status Evaluasi <span class="text-danger">*</span>
                                            </label>
                                            <select name="status_peserta" class="form-select border-brand" required>
                                                <option value="Approved" <?= ($participant['status_peserta'] === 'Approved') ? 'selected' : '' ?>>
                                                    Approved - Lulus
                                                </option>
                                                <option value="Revision" <?= ($participant['status_peserta'] === 'Revision') ? 'selected' : '' ?>>
                                                    Revision - Perlu Perbaikan
                                                </option>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label fw-bold">Catatan Keseluruhan</label>
                                            <textarea name="catatan_peserta" class="form-control border-brand" rows="3"
                                                      placeholder="Tuliskan hasil evaluasi keseluruhan peserta..."><?= e($catatanDefault) ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        <?php endif; ?>
                    </div>

                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <?php if (!empty($subs)): ?>
                            <button type="submit" name="submit_assessment" class="btn btn-brand shadow">
                                <i class="fa-solid fa-floppy-disk me-1"></i>
                                Simpan Penilaian Peserta
                            </button>
                        <?php endif; ?>
                    </div>

                </form>
            </div>
        </div>
    </div>

<?php endforeach; ?>

<!-- =====================================================
     JAVASCRIPT
===================================================== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.modal').forEach(function (modal) {
        modal.addEventListener('shown.bs.modal', function () {
            const body = modal.querySelector('.modal-body');
            if (body) {
                body.scrollTop = 0;
                body.style.overflowY = 'auto';
            }

            // Pastikan modal penilaian mengambil tinggi viewport.
            const dialog = modal.querySelector('.modal-dialog-scrollable');
            if (dialog) {
                dialog.style.height = window.innerWidth <= 768
                    ? 'calc(100vh - 0.5rem)'
                    : 'calc(100vh - 2rem)';
            }
        });
    });
});

window.addEventListener('resize', function () {
    document.querySelectorAll('.modal.show .modal-dialog-scrollable').forEach(function (dialog) {
        dialog.style.height = window.innerWidth <= 768
            ? 'calc(100vh - 0.5rem)'
            : 'calc(100vh - 2rem)';
    });
});
</script>

</body>
</html>