<?php
session_start();
require_once 'config.php';

// =========================================================
// CEK AUTENTIKASI ADMIN
// =========================================================
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// =========================================================
// DETEKSI KOLOM TABEL PESERTA
// =========================================================
$kolom_nama  = 'nama_peserta';
$kolom_nip   = 'nomor_ujian';
$kolom_batch = 'batch';

$res = $conn->query("SHOW COLUMNS FROM peserta");

if ($res) {

    $columns = [];

    while ($row = $res->fetch_assoc()) {
        $columns[] = $row['Field'];
    }

    // -----------------------------------------------------
    // KOLOM NAMA
    // -----------------------------------------------------
    if (in_array('nama_peserta', $columns)) {
        $kolom_nama = 'nama_peserta';
    } elseif (in_array('nama', $columns)) {
        $kolom_nama = 'nama';
    } elseif (in_array('nama_lengkap', $columns)) {
        $kolom_nama = 'nama_lengkap';
    }

    // -----------------------------------------------------
    // KOLOM NIP / NOMOR UJIAN
    // -----------------------------------------------------
    if (in_array('nomor_ujian', $columns)) {
        $kolom_nip = 'nomor_ujian';
    } elseif (in_array('nip', $columns)) {
        $kolom_nip = 'nip';
    } elseif (in_array('username', $columns)) {
        $kolom_nip = 'username';
    }

    // -----------------------------------------------------
    // KOLOM BATCH
    // -----------------------------------------------------
    if (in_array('batch', $columns)) {
        $kolom_batch = 'batch';
    } elseif (in_array('batch_training', $columns)) {
        $kolom_batch = 'batch_training';
    } elseif (in_array('batch_id', $columns)) {
        $kolom_batch = 'batch_id';
    }
}

// =========================================================
// FILTER PENCARIAN
// =========================================================
$search = isset($_GET['q'])
    ? trim($_GET['q'])
    : '';

// =========================================================
// FILTER BATCH
// =========================================================
$filter_batch = isset($_GET['batch'])
    ? trim($_GET['batch'])
    : '';

$filter_day = isset($_GET['day'])
    ? trim($_GET['day'])
    : '';

// =========================================================
// AMBIL DAFTAR BATCH
// =========================================================
$batch_list = [];

$sql_batch = "
    SELECT DISTINCT
        `$kolom_batch` AS batch
    FROM peserta
    WHERE `$kolom_batch` IS NOT NULL
      AND TRIM(`$kolom_batch`) <> ''
    ORDER BY `$kolom_batch` ASC
";

$res_batch = $conn->query($sql_batch);

if ($res_batch) {

    while ($row_batch = $res_batch->fetch_assoc()) {

        $batch_value = trim(
            (string)($row_batch['batch'] ?? '')
        );

        if ($batch_value !== '') {
            $batch_list[] = $batch_value;
        }
    }
}

// =========================================================
// AMBIL DAFTAR DAY DARI TABEL SOAL
// =========================================================
$day_list = [];

$sql_day_list = "
    SELECT DISTINCT day
    FROM soal
    WHERE day IS NOT NULL
      AND TRIM(day) <> ''
    ORDER BY
        CAST(REGEXP_SUBSTR(day, '[0-9]+') AS UNSIGNED) ASC,
        day ASC
";

$res_day_list = $conn->query($sql_day_list);

if ($res_day_list) {
    while ($row_day_list = $res_day_list->fetch_assoc()) {
        $day_value = trim((string)($row_day_list['day'] ?? ''));

        if ($day_value !== '') {
            $day_list[] = $day_value;
        }
    }
}

// =========================================================
// ANALISIS PESERTA BELUM MENGERJAKAN TEST
// =========================================================
$belum_data = [];
$belum_total = 0;
$belum_peserta_total = 0;

$missing_where = [];
$missing_params = [];
$missing_types = '';

if ($filter_batch !== '') {
    $missing_where[] = "p.`{$kolom_batch}` = ?";
    $missing_params[] = $filter_batch;
    $missing_types .= "s";
}

if ($search !== '') {
    $missing_where[] = "
        (
            p.`{$kolom_nama}` LIKE ?
            OR p.`{$kolom_nip}` LIKE ?
            OR d.day LIKE ?
        )
    ";

    $missing_like = "%{$search}%";
    $missing_params[] = $missing_like;
    $missing_params[] = $missing_like;
    $missing_params[] = $missing_like;
    $missing_types .= "sss";
}

if ($filter_day !== '') {
    $missing_where[] = "LOWER(TRIM(d.day)) = LOWER(TRIM(?))";
    $missing_params[] = $filter_day;
    $missing_types .= "s";
}

$missing_where_clause = '';

if (!empty($missing_where)) {
    $missing_where_clause = ' AND ' . implode(' AND ', $missing_where);
}

$sql_belum = "
    SELECT
        p.id AS id_peserta,
        p.`{$kolom_nama}` AS nama_peserta,
        p.`{$kolom_nip}` AS nip,
        p.`{$kolom_batch}` AS batch,
        d.day
    FROM peserta p
    CROSS JOIN (
        SELECT DISTINCT TRIM(day) AS day
        FROM soal
        WHERE day IS NOT NULL
          AND TRIM(day) <> ''
    ) d
    WHERE 1=1
        {$missing_where_clause}
        AND (
            (
                LOWER(TRIM(d.day)) = 'day 5'
                AND NOT EXISTS (
                    SELECT 1
                    FROM penilaian_day5 d5
                    WHERE d5.id_peserta = p.id
                )
            )
            OR
            (
                LOWER(TRIM(d.day)) <> 'day 5'
                AND NOT EXISTS (
                    SELECT 1
                    FROM jawaban_peserta jp
                    INNER JOIN soal s2
                        ON s2.id = jp.id_soal
                    WHERE jp.id_peserta = p.id
                      AND LOWER(TRIM(s2.day)) = LOWER(TRIM(d.day))
                )
            )
        )
    ORDER BY
        p.`{$kolom_nama}` ASC,
        CAST(REGEXP_SUBSTR(d.day, '[0-9]+') AS UNSIGNED) ASC,
        d.day ASC
";

$stmt_belum = $conn->prepare($sql_belum);

if ($stmt_belum) {
    if (!empty($missing_params)) {
        $stmt_belum->bind_param($missing_types, ...$missing_params);
    }

    if ($stmt_belum->execute()) {
        $result_belum = $stmt_belum->get_result();

        if ($result_belum) {
            while ($row_belum = $result_belum->fetch_assoc()) {
                $belum_data[] = $row_belum;
            }
        }
    }

    $stmt_belum->close();
}

$belum_total = count($belum_data);
$belum_peserta_ids = [];

foreach ($belum_data as $item_belum) {
    $id_belum = (int)($item_belum['id_peserta'] ?? 0);

    if ($id_belum > 0) {
        $belum_peserta_ids[$id_belum] = true;
    }
}

$belum_peserta_total = count($belum_peserta_ids);

// =========================================================
// =========================================================
// QUERY PENILAIAN DAY 5
// =========================================================
// =========================================================

$sql_day5 = "
    SELECT
        p.id AS id_peserta,

        p.`{$kolom_nama}` AS nama_peserta,

        p.`{$kolom_nip}` AS nip,

        p.`{$kolom_batch}` AS batch,

        d5.id AS id_penilaian,

        d5.smiling_voice,
        d5.intonasi,
        d5.artikulasi,
        d5.senyum_eye_contact,
        d5.body_language,

        d5.penyambutan_customer,
        d5.menanyakan_kepemilikan,
        d5.identitas_usia,
        d5.rekening_pribadi,
        d5.pengecekan_barang,
        d5.pembuatan_invoice,
        d5.surat_pernyataan,
        d5.penandatanganan_dokumen,
        d5.payment,
        d5.closing,

        d5.total_nilai,
        d5.nilai_akhir,

        d5.created_at,
        d5.updated_at

    FROM peserta p

    INNER JOIN penilaian_day5 d5
        ON d5.id_peserta = p.id

    WHERE 1=1
";

// =========================================================
// PARAMETER DAY 5
// =========================================================
$day5_params = [];
$day5_types  = '';

// =========================================================
// SEARCH DAY 5
// =========================================================
if ($search !== '') {

    $sql_day5 .= "
        AND (
            p.`{$kolom_nama}` LIKE ?
            OR p.`{$kolom_nip}` LIKE ?
            OR 'Day 5' LIKE ?
        )
    ";

    $day5_like = "%{$search}%";

    $day5_params[] = $day5_like;
    $day5_params[] = $day5_like;
    $day5_params[] = $day5_like;

    $day5_types .= "sss";
}

// =========================================================
// FILTER DAY DAY 5
// =========================================================
if (
    $filter_day !== ''
    && strtolower(trim($filter_day)) !== 'day 5'
) {
    $sql_day5 .= " AND 1=0 ";
}

// =========================================================
// FILTER BATCH DAY 5
// =========================================================
if ($filter_batch !== '') {

    $sql_day5 .= "
        AND p.`{$kolom_batch}` = ?
    ";

    $day5_params[] = $filter_batch;
    $day5_types .= "s";
}

// =========================================================
// ORDER DAY 5
// =========================================================
$sql_day5 .= "
    ORDER BY d5.id DESC
";

// =========================================================
// EXECUTE DAY 5
// =========================================================
$day5_data = [];

$stmt_day5 = $conn->prepare($sql_day5);

if ($stmt_day5) {

    if (!empty($day5_params)) {

        $stmt_day5->bind_param(
            $day5_types,
            ...$day5_params
        );
    }

    if ($stmt_day5->execute()) {

        $result_day5 = $stmt_day5->get_result();

        if ($result_day5) {

            while ($row_day5 = $result_day5->fetch_assoc()) {

                $day5_data[] = $row_day5;
            }
        }
    }

    $stmt_day5->close();
}

// =========================================================
// =========================================================
// QUERY JAWABAN PESERTA
// =========================================================
// =========================================================

$where_conditions = [];

$params = [];

$types = '';

// =========================================================
// FILTER SEARCH
// =========================================================
if ($search !== '') {

    $where_conditions[] = "
        (
            p.`{$kolom_nama}` LIKE ?
            OR p.`{$kolom_nip}` LIKE ?
            OR s.day LIKE ?
        )
    ";

    $like = "%{$search}%";

    $params[] = $like;
    $params[] = $like;
    $params[] = $like;

    $types .= "sss";
}

// =========================================================
// FILTER DAY
// =========================================================
if ($filter_day !== '') {
    $where_conditions[] = "
        LOWER(TRIM(s.day)) = LOWER(TRIM(?))
    ";

    $params[] = $filter_day;
    $types .= "s";
}

// =========================================================
// FILTER BATCH
// =========================================================
if ($filter_batch !== '') {

    $where_conditions[] = "
        p.`{$kolom_batch}` = ?
    ";

    $params[] = $filter_batch;

    $types .= "s";
}

// =========================================================
// WHERE FINAL
// =========================================================
$where_clause = '';

if (!empty($where_conditions)) {

    $where_clause =
        ' WHERE '
        . implode(
            ' AND ',
            $where_conditions
        );
}

// =========================================================
// QUERY DATA JAWABAN
// =========================================================
$sql = "
    SELECT

        p.id AS id_peserta,

        p.`{$kolom_nama}` AS nama_peserta,

        p.`{$kolom_nip}` AS nip,

        p.`{$kolom_batch}` AS batch,

        s.day,

        MIN(s.no_soal) AS min_soal,

        MAX(s.no_soal) AS max_soal,

        GROUP_CONCAT(
            CONCAT(
                'No. ',
                s.no_soal,
                ': ',
                IFNULL(jp.jawaban, '-')
            )
            ORDER BY s.no_soal ASC
            SEPARATOR ' | '
        ) AS pratinjau_jawaban,

        SUM(
            IFNULL(jp.skor_auto, 0)
        ) AS total_skor_auto,

        SUM(
            IFNULL(jp.nilai, 0)
        ) AS total_skor_final,

        CASE

            WHEN COUNT(jp.id) > 0

            AND COUNT(
                CASE
                    WHEN jp.is_koreksi = 1
                    THEN 1
                END
            ) = COUNT(jp.id)

            THEN 'Sudah Dikoreksi'

            ELSE 'Menunggu'

        END AS status_koreksi,

        MAX(jp.id) AS max_id

    FROM peserta p

    INNER JOIN jawaban_peserta jp
        ON p.id = jp.id_peserta

    INNER JOIN soal s
        ON jp.id_soal = s.id

    {$where_clause}

    GROUP BY
        p.id,
        p.`{$kolom_nama}`,
        p.`{$kolom_nip}`,
        p.`{$kolom_batch}`,
        s.day

    ORDER BY
        max_id DESC
";

// =========================================================
// EXECUTE QUERY JAWABAN
// =========================================================
$stmt = $conn->prepare($sql);

$result = false;

if ($stmt) {

    if (!empty($params)) {

        $stmt->bind_param(
            $types,
            ...$params
        );
    }

    if ($stmt->execute()) {

        $result = $stmt->get_result();
    }
}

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
        Daftar Jawaban Peserta - CBT REI
    </title>

    <!-- =====================================================
         BOOTSTRAP
    ====================================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- =====================================================
         FONT AWESOME
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

<style>

/* =========================================================
   ROOT
========================================================= */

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

    overflow: hidden;

    box-shadow:
        0 20px 50px
        rgba(0,0,0,.15);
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

/* =========================================================
   ANALISIS BELUM MENGERJAKAN
========================================================= */

.analytics-card {
    border: 1px solid #eadfba;
    background: linear-gradient(135deg, #fffdf5, #fff8df);
    border-radius: 14px;
    padding: 18px 20px;
    cursor: pointer;
    transition: .2s ease;
    height: 100%;
}

.analytics-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0,0,0,.07);
    border-color: var(--gold);
}

.analytics-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: #32132f;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.analytics-number {
    font-size: 28px;
    line-height: 1;
    font-weight: 800;
    color: #230b20;
}

.analytics-label {
    color: #6b7280;
    font-size: 13px;
    margin-top: 5px;
}

.analytics-filter {
    font-size: 12px;
    color: #8a6d1d;
    margin-top: 8px;
}

.missing-table th {
    background: #f8fafc !important;
    white-space: nowrap;
}

.missing-table td,
.missing-table th {
    padding: 12px 14px;
    vertical-align: middle;
}

.badge-belum {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border-radius: 20px;
    background: #fff1f2;
    color: #b42318;
    border: 1px solid #fecdd3;
    font-size: 12px;
    font-weight: 700;
}

</style>

</head>

<body>

<?php include 'navbar.php'; ?>

<div class="wrapper">

    <?php include 'sidebar.php'; ?>

    <!-- =====================================================
         MAIN CONTENT
    ====================================================== -->

    <div class="content">

        <div class="card-table">

            <!-- =================================================
                 HEADER
            ================================================== -->

            <div
                class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2"
            >

                <h5 class="fw-bold m-0 text-dark">

                    <i
                        class="fa-solid fa-comment-dots text-warning me-2"
                    ></i>

                    Daftar Jawaban Peserta

                </h5>

            </div>

            <!-- =================================================
                 FILTER
            ================================================== -->

            <div class="filter-box">

                <form
                    method="GET"
                    id="filterForm"
                >

                    <div class="row align-items-end g-3">

                        <!-- DAY -->

                        <div class="col-md-3">

                            <label class="filter-label">
                                <i class="fa-solid fa-calendar-day me-1"></i>
                                Filter Day
                            </label>

                            <select
                                name="day"
                                class="form-select filter-select"
                                onchange="this.form.submit()"
                            >
                                <option value="">Semua Day</option>

                                <?php foreach ($day_list as $day): ?>
                                    <option
                                        value="<?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= (strcasecmp($filter_day, $day) === 0) ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- BATCH -->

                        <div class="col-md-3">

                            <label class="filter-label">

                                <i
                                    class="fa-solid fa-layer-group me-1"
                                ></i>

                                Filter Batch

                            </label>

                            <select
                                name="batch"
                                class="form-select filter-select"
                                onchange="this.form.submit()"
                            >

                                <option value="">
                                    Semua Batch
                                </option>

                                <?php foreach ($batch_list as $batch): ?>

                                    <option
                                        value="<?= htmlspecialchars($batch, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= ($filter_batch === $batch)
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        <?= htmlspecialchars(
                                            $batch,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- SEARCH -->

                        <div class="col-md-4">

                            <label class="filter-label">

                                <i
                                    class="fa-solid fa-magnifying-glass me-1"
                                ></i>

                                Cari Peserta

                            </label>

                            <div class="search-wrapper">

                                <i
                                    class="fa-solid fa-magnifying-glass"
                                ></i>

                                <input
                                    type="text"
                                    name="q"
                                    class="form-control search-box"
                                    placeholder="Cari nama, NIP, atau day..."
                                    value="<?= htmlspecialchars(
                                        $search,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                >

                            </div>

                        </div>

                        <!-- BUTTON -->

                        <div class="col-md-2 d-flex gap-2">

                            <button
                                type="submit"
                                class="btn btn-dark"
                            >

                                <i
                                    class="fa-solid fa-filter me-1"
                                ></i>

                                Cari

                            </button>

                            <a
                                href="jawaban_peserta.php"
                                class="btn btn-outline-secondary"
                            >

                                <i
                                    class="fa-solid fa-rotate-left"
                                ></i>

                                Reset

                            </a>

                        </div>

                    </div>

                </form>

            </div>

            <!-- =================================================
                 FILTER AKTIF
            ================================================== -->

            <?php if (
                $filter_batch !== ''
                ||
                $filter_day !== ''
                ||
                $search !== ''
            ): ?>

                <div class="mb-3">

                    <small class="text-muted">

                        Filter aktif:

                    </small>

                    <?php if ($filter_day !== ''): ?>

                        <span class="badge-day me-1" style="height:34px; min-width:auto; font-size:13px;">
                            <i class="fa-solid fa-calendar-day"></i>
                            <?= htmlspecialchars($filter_day, ENT_QUOTES, 'UTF-8') ?>
                        </span>

                    <?php endif; ?>

                    <?php if ($filter_batch !== ''): ?>

                        <span class="badge-batch">

                            <i
                                class="fa-solid fa-layer-group"
                            ></i>

                            <?= htmlspecialchars(
                                $filter_batch,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </span>

                    <?php endif; ?>

                    <?php if ($search !== ''): ?>

                        <span class="badge bg-secondary">

                            <i
                                class="fa-solid fa-magnifying-glass"
                            ></i>

                            <?= htmlspecialchars(
                                $search,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </span>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

            <!-- =================================================
                 ANALISIS PESERTA BELUM MENGERJAKAN
            ================================================== -->

            <div class="row g-3 mb-4">

                <div class="col-lg-4 col-md-6">

                    <div
                        class="analytics-card"
                        onclick="bukaAnalisisBelum()"
                        title="Klik untuk melihat peserta yang belum mengerjakan"
                    >

                        <div class="d-flex align-items-center gap-3">

                            <div class="analytics-icon">
                                <i class="fa-solid fa-user-clock"></i>
                            </div>

                            <div>
                                <div class="analytics-number">
                                    <?= (int)$belum_total ?>
                                </div>

                                <div class="analytics-label">
                                    Test belum dikerjakan
                                </div>
                            </div>

                        </div>

                        <div class="analytics-filter">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            Klik untuk melihat nama peserta & Day
                        </div>

                    </div>

                </div>

                <div class="col-lg-4 col-md-6">

                    <div
                        class="analytics-card"
                        onclick="bukaAnalisisBelum()"
                        title="Klik untuk melihat peserta"
                    >

                        <div class="d-flex align-items-center gap-3">

                            <div class="analytics-icon">
                                <i class="fa-solid fa-users"></i>
                            </div>

                            <div>
                                <div class="analytics-number">
                                    <?= (int)$belum_peserta_total ?>
                                </div>

                                <div class="analytics-label">
                                    Peserta belum mengerjakan
                                </div>
                            </div>

                        </div>

                        <div class="analytics-filter">
                            <?= $filter_day !== ''
                                ? 'Filter: ' . htmlspecialchars($filter_day, ENT_QUOTES, 'UTF-8')
                                : 'Semua Day' ?>

                            <?php if ($filter_batch !== ''): ?>
                                &nbsp;·&nbsp;
                                <?= htmlspecialchars($filter_batch, ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </div>

                    </div>

                </div>

            </div>

            <!-- =================================================
                 TABEL JAWABAN PESERTA
            ================================================== -->

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>

                            <th>
                                Nama & NIP
                            </th>

                            <th>
                                Batch
                            </th>

                            <th>
                                Day / No
                            </th>

                            <th>
                                Jawaban Peserta
                            </th>

                            <th class="text-center">
                                Skor Auto
                            </th>

                            <th class="text-center">
                                Skor Final
                            </th>

                            <th class="text-center">
                                Status
                            </th>

                            <th class="text-center">
                                Aksi
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (
                        $result
                        &&
                        $result->num_rows > 0
                    ): ?>

                        <?php while (
                            $row = $result->fetch_assoc()
                        ): ?>

                            <tr>

                                <!-- NAMA -->

                                <td>

                                    <div
                                        class="fw-bold text-dark mb-0"
                                    >

                                        <?= htmlspecialchars(
                                            $row['nama_peserta'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                    <small class="text-muted">

                                        NIP:

                                        <?= htmlspecialchars(
                                            $row['nip'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </small>

                                </td>

                                <!-- BATCH -->

                                <td>

                                    <span class="badge-batch">

                                        <i
                                            class="fa-solid fa-layer-group me-1"
                                        ></i>

                                        <?= htmlspecialchars(
                                            $row['batch'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </span>

                                </td>

                                <!-- DAY -->

                                <td>

                                    <span class="badge-day">

                                        <?= htmlspecialchars(
                                            $row['day'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </span>

                                    <div
                                        class="text-muted fs-7 mt-1"
                                    >

                                        Soal #

                                        <?= (int)(
                                            $row['min_soal'] ?? 0
                                        ) ?>

                                        -

                                        <?= (int)(
                                            $row['max_soal'] ?? 0
                                        ) ?>

                                    </div>

                                </td>

                                <!-- JAWABAN -->

                                <td>

                                    <div
                                        class="text-preview"
                                        title="<?= htmlspecialchars(
                                            $row['pratinjau_jawaban'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >

                                        <?= htmlspecialchars(
                                            $row['pratinjau_jawaban'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                </td>

                                <!-- SKOR AUTO -->

                                <td
                                    class="text-center text-secondary fw-semibold"
                                >

                                    <?= (float)(
                                        $row['total_skor_auto'] ?? 0
                                    ) ?>

                                </td>

                                <!-- SKOR FINAL -->

                                <td
                                    class="text-center fw-bold text-success"
                                >

                                    <?= (float)(
                                        $row['total_skor_final'] ?? 0
                                    ) ?>

                                </td>

                                <!-- STATUS -->

                                <td class="text-center">

                                    <?php if (
                                        ($row['status_koreksi'] ?? '')
                                        ===
                                        'Sudah Dikoreksi'
                                    ): ?>

                                        <span
                                            class="badge-dikoreksi"
                                        >

                                            <i
                                                class="fa-solid fa-circle-check me-1"
                                            ></i>

                                            Sudah Dikoreksi

                                        </span>

                                    <?php else: ?>

                                        <span
                                            class="badge-menunggu"
                                        >

                                            <i
                                                class="fa-solid fa-clock me-1"
                                            ></i>

                                            Menunggu

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- AKSI -->

                                <td class="text-center">

                                    <div
                                        class="d-flex justify-content-center gap-1"
                                    >

                                        <!-- DELETE -->

                                        <button
                                            type="button"
                                            class="btn btn-action-delete"
                                            onclick="hapusJawaban(
                                                '<?= rawurlencode(
                                                    $row['nip'] ?? ''
                                                ) ?>',
                                                '<?= rawurlencode(
                                                    $row['day'] ?? ''
                                                ) ?>',
                                                '<?= rawurlencode(
                                                    $row['batch'] ?? ''
                                                ) ?>'
                                            )"
                                            title="Hapus"
                                        >

                                            <i
                                                class="fa-regular fa-trash-can"
                                            ></i>

                                        </button>

                                        <!-- KOREKSI -->

                                        <button
                                            type="button"
                                            class="btn btn-action-edit"
                                            onclick="bukaKoreksi(
                                                '<?= rawurlencode(
                                                    $row['nip'] ?? ''
                                                ) ?>',
                                                '<?= rawurlencode(
                                                    $row['day'] ?? ''
                                                ) ?>',
                                                '<?= rawurlencode(
                                                    $row['batch'] ?? ''
                                                ) ?>'
                                            )"
                                            title="Koreksi"
                                        >

                                            <i
                                                class="fa-regular fa-pen-to-square"
                                            ></i>

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="8"
                                class="text-center text-muted py-5"
                            >

                                <i
                                    class="fa-solid fa-inbox fa-2x mb-2"
                                ></i>

                                <br>

                                Tidak ada data jawaban peserta
                                untuk filter yang dipilih.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- =========================================================
                 PENILAIAN DAY 5
            ========================================================== -->

            <div class="day5-wrapper">

                <div
                    class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2"
                >

                    <div>

                        <h5 class="day5-title m-0">

                            <i
                                class="fa-solid fa-star text-warning me-2"
                            ></i>

                            Penilaian Day 5

                        </h5>

                        <div class="day5-subtitle mt-1">

                            Service Excellent & Alur Transaksi

                        </div>

                    </div>

                    <span class="badge bg-dark">

                        Service Excellent & Alur Transaksi

                    </span>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>
                                    Nama & NIP
                                </th>

                                <th>
                                    Batch
                                </th>

                                <th>
                                    Day
                                </th>

                                <th class="text-center">
                                    Total Nilai
                                </th>

                                <th class="text-center">
                                    Nilai Akhir
                                </th>

                                <th class="text-center">
                                    Status
                                </th>

                                <th class="text-center">
                                    Aksi
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php if (
                            !empty($day5_data)
                        ): ?>

                            <?php foreach (
                                $day5_data as $d5
                            ): ?>

                                <tr>

                                    <!-- NAMA -->

                                    <td>

                                        <div
                                            class="fw-bold text-dark"
                                        >

                                            <?= htmlspecialchars(
                                                $d5['nama_peserta'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </div>

                                        <small
                                            class="text-muted"
                                        >

                                            NIP:

                                            <?= htmlspecialchars(
                                                $d5['nip'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </small>

                                    </td>

                                    <!-- BATCH -->

                                    <td>

                                        <span
                                            class="badge-batch"
                                        >

                                            <i
                                                class="fa-solid fa-layer-group me-1"
                                            ></i>

                                            <?= htmlspecialchars(
                                                $d5['batch'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </span>

                                    </td>

                                    <!-- DAY -->

                                    <td>

                                        <span
                                            class="badge-day"
                                        >

                                            Day 5

                                        </span>

                                        <div
                                            class="text-muted mt-1"
                                        >

                                            15 Aspek Penilaian

                                        </div>

                                    </td>

                                    <!-- TOTAL NILAI -->

                                    <td
                                        class="text-center"
                                    >

                                        <strong>

                                            <?= (float)(
                                                $d5['total_nilai']
                                                ?? 0
                                            ) ?>

                                        </strong>

                                        <span
                                            class="text-muted"
                                        >

                                            / 75

                                        </span>

                                    </td>

                                    <!-- NILAI AKHIR -->

                                    <td
                                        class="text-center"
                                    >

                                        <strong
                                            class="text-success"
                                            style="font-size:18px;"
                                        >

                                            <?= (float)(
                                                $d5['nilai_akhir']
                                                ?? 0
                                            ) ?>

                                        </strong>

                                        <span
                                            class="text-muted"
                                        >

                                            / 150

                                        </span>

                                    </td>

                                    <!-- STATUS -->

                                    <td
                                        class="text-center"
                                    >

                                        <span
                                            class="badge-dikoreksi"
                                        >

                                            <i
                                                class="fa-solid fa-circle-check me-1"
                                            ></i>

                                            Sudah Dinilai

                                        </span>

                                    </td>

                                    <!-- AKSI -->

                                    <td
                                        class="text-center"
                                    >

                                        <div
                                            class="d-flex justify-content-center gap-1"
                                        >

                                            <button
                                                type="button"
                                                class="btn btn-action-edit"
                                                onclick="bukaKoreksiDay5(
                                                    <?= (int)(
                                                        $d5['id_peserta']
                                                        ?? 0
                                                    ) ?>
                                                )"
                                                title="Koreksi Day 5"
                                            >

                                                <i
                                                    class="fa-regular fa-pen-to-square"
                                                ></i>

                                            </button>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center text-muted py-5"
                                >

                                    <i
                                        class="fa-solid fa-inbox fa-2x mb-2"
                                    ></i>

                                    <br>

                                    Belum ada penilaian Day 5
                                    untuk filter yang dipilih.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- =========================================================
     MODAL KOREKSI JAWABAN
========================================================= -->

<div
    class="modal fade"
    id="modalKoreksi"
    tabindex="-1"
>

    <div class="modal-dialog modal-xl">

        <div class="modal-content">

            <div
                class="modal-header bg-dark text-white"
            >

                <h5 class="modal-title">

                    <i
                        class="fa-solid fa-pen-to-square me-2"
                    ></i>

                    Koreksi Jawaban

                </h5>

                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal"
                ></button>

            </div>

            <div
                class="modal-body"
                id="modalContent"
            >

                <div
                    class="text-center p-4"
                >

                    <i
                        class="fa fa-spinner fa-spin"
                    ></i>

                    Memuat data...

                </div>

            </div>

            <div class="modal-footer">
<!-- 
                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >

                    Tutup

                </button>

                <button
                    type="button"
                    class="btn btn-primary"
                    id="btnSimpanKoreksi"
                    onclick="simpanKoreksi()"
                >

                    <i
                        class="fa-solid fa-floppy-disk me-1"
                    ></i>

                    Simpan Perubahan

                </button> -->

            </div>

        </div>

    </div>

</div>

<!-- =========================================================
     MODAL SUKSES
========================================================= -->

<div
    class="modal fade"
    id="modalSukses"
    tabindex="-1"
    data-bs-backdrop="static"
>

    <div
        class="modal-dialog modal-dialog-centered"
    >

        <div
            class="modal-content text-center"
        >

            <div
                class="modal-body p-4"
            >

                <i
                    class="fa-solid fa-circle-check text-success"
                    style="font-size:3.5rem;"
                ></i>

                <h5
                    class="fw-bold mt-3 mb-1"
                >

                    Berhasil!

                </h5>

                <p
                    class="text-muted mb-0"
                >

                    Data jawaban peserta
                    berhasil diupdate.

                </p>

            </div>

            <div
                class="modal-footer justify-content-center border-0 pt-0 pb-4"
            >

                <button
                    type="button"
                    class="btn btn-success px-4"
                    data-bs-dismiss="modal"
                >

                    OK

                </button>

            </div>

        </div>

    </div>

</div>

<!-- =========================================================
     MODAL DAY 5
========================================================= -->

<div
    class="modal fade"
    id="modalDay5"
    tabindex="-1"
>

    <div
        class="modal-dialog modal-xl modal-dialog-scrollable"
    >

        <div class="modal-content">

            <div
                class="modal-header bg-dark text-white"
            >

                <h5 class="modal-title">

                    <i
                        class="fa-solid fa-star text-warning me-2"
                    ></i>

                    Koreksi Penilaian Day 5

                </h5>

                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal"
                ></button>

            </div>

            <div
                class="modal-body"
                id="modalDay5Content"
            >

                <div
                    class="text-center p-4"
                >

                    <i
                        class="fa fa-spinner fa-spin"
                    ></i>

                    Memuat data...

                </div>

            </div>

        </div>

    </div>

</div>

<!-- =========================================================
     MODAL ANALISIS BELUM MENGERJAKAN
========================================================== -->

<div class="modal fade" id="modalAnalisisBelum" tabindex="-1">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header bg-dark text-white">

                <h5 class="modal-title">
                    <i class="fa-solid fa-user-clock text-warning me-2"></i>
                    Peserta Belum Mengerjakan Test
                </h5>

                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal"
                ></button>

            </div>

            <div class="modal-body">

                <div class="mb-3">

                    <strong>
                        <?= (int)$belum_total ?> test belum dikerjakan
                    </strong>

                    <div class="text-muted small mt-1">

                        <?php if ($filter_day !== ''): ?>
                            Filter:
                            <?= htmlspecialchars($filter_day, ENT_QUOTES, 'UTF-8') ?>
                        <?php else: ?>
                            Semua Day
                        <?php endif; ?>

                        <?php if ($filter_batch !== ''): ?>
                            &nbsp;· Batch:
                            <?= htmlspecialchars($filter_batch, ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>

                    </div>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover missing-table">

                        <thead>
                            <tr>
                                <th style="width:6%;">No</th>
                                <th>Nama Peserta</th>
                                <th>NIP</th>
                                <th>Batch</th>
                                <th>Test</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($belum_data)): ?>

                                <?php foreach ($belum_data as $idx_belum => $item_belum): ?>

                                    <tr>

                                        <td><?= $idx_belum + 1 ?></td>

                                        <td>
                                            <strong>
                                                <?= htmlspecialchars(
                                                    $item_belum['nama_peserta'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item_belum['nip'] ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="badge-batch">
                                                <i class="fa-solid fa-layer-group"></i>
                                                <?= htmlspecialchars(
                                                    $item_belum['batch'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="badge-day">
                                                <?= htmlspecialchars(
                                                    $item_belum['day'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="badge-belum">
                                                <i class="fa-solid fa-circle-xmark"></i>
                                                Belum Mengerjakan
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-circle-check text-success fa-2x mb-2"></i>
                                        <br>
                                        Semua peserta sudah mengerjakan test pada filter ini.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <div class="modal-footer">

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

<!-- =========================================================
     BOOTSTRAP JS
========================================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>

<script>

// =========================================================
// HAPUS JAWABAN
// =========================================================

function hapusJawaban(
    nip,
    day,
    batch
) {

    nip = decodeURIComponent(nip);
    day = decodeURIComponent(day);
    batch = decodeURIComponent(batch);

    const konfirmasi = confirm(
        'PERINGATAN!\n\n'
        + 'Anda yakin ingin menghapus SEMUA jawaban peserta ini untuk '
        + day
        + ' pada '
        + batch
        + '?\n\n'
        + 'Tindakan ini tidak dapat dibatalkan.'
    );

    if (!konfirmasi) {
        return;
    }

    const formData = new FormData();

    formData.append(
        'nip',
        nip
    );

    formData.append(
        'day',
        day
    );

    formData.append(
        'batch',
        batch
    );

    fetch(
        'delete_jawaban.php',
        {
            method: 'POST',
            body: formData
        }
    )

    .then(function(res) {

        if (!res.ok) {

            throw new Error(
                'HTTP ' + res.status
            );
        }

        return res.json();

    })

    .then(function(data) {

        if (
            data.status === 'success'
        ) {

            alert(
                'Data berhasil dihapus.'
            );

            location.reload();

        } else {

            alert(
                'Gagal menghapus: '
                + (
                    data.message
                    || 'Tidak diketahui'
                )
            );
        }

    })

    .catch(function(err) {

        alert(
            'Terjadi kesalahan sistem: '
            + err.message
        );

    });
}

// =========================================================
// BUKA KOREKSI JAWABAN
// =========================================================

function bukaKoreksi(
    nip,
    day,
    batch
) {

    nip = decodeURIComponent(nip);
    day = decodeURIComponent(day);
    batch = decodeURIComponent(batch);

    const modalElement =
        document.getElementById(
            'modalKoreksi'
        );

    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );

    modal.show();

    const content =
        document.getElementById(
            'modalContent'
        );

    content.innerHTML = `

        <div class="text-center p-5">

            <div
                class="spinner-border text-primary mb-3"
                role="status"
            ></div>

            <div>
                Memuat data koreksi...
            </div>

        </div>

    `;

    const url =
        'get_koreksi_data.php'
        + '?nip='
        + encodeURIComponent(nip)
        + '&day='
        + encodeURIComponent(day)
        + '&batch='
        + encodeURIComponent(batch);

    fetch(url)

    .then(function(res) {

        if (!res.ok) {

            throw new Error(
                'HTTP ' + res.status
            );
        }

        return res.text();

    })

    .then(function(html) {

        content.innerHTML = html;

    })

    .catch(function(err) {

        content.innerHTML = `

            <div
                class="alert alert-danger m-3"
            >

                <i
                    class="fa-solid fa-triangle-exclamation me-2"
                ></i>

                <strong>
                    Gagal memuat data
                </strong>

                <br>

                ${escapeHtml(
                    err.message
                )}

            </div>

        `;

    });
}

// =========================================================
// SIMPAN KOREKSI
// =========================================================

function simpanKoreksi() {

    const form =
        document.getElementById(
            'formKoreksi'
        );

    if (!form) {

        alert(
            'Form koreksi tidak ditemukan!'
        );

        return;
    }

    const formData =
        new FormData(form);

    const btnSimpan =
        document.getElementById(
            'btnSimpanKoreksi'
        );

    btnSimpan.disabled = true;

    btnSimpan.innerHTML = `

        <span
            class="spinner-border spinner-border-sm me-1"
        ></span>

        Menyimpan...

    `;

    fetch(
        'save_koreksi.php',
        {
            method: 'POST',
            body: formData
        }
    )

    .then(function(res) {

        if (!res.ok) {

            throw new Error(
                'HTTP ' + res.status
            );
        }

        return res.json();

    })

    .then(function(data) {

        if (
            data.status === 'success'
        ) {

            const modalKoreksiEl =
                document.getElementById(
                    'modalKoreksi'
                );

            const modalKoreksi =
                bootstrap.Modal.getInstance(
                    modalKoreksiEl
                );

            if (modalKoreksi) {

                modalKoreksi.hide();
            }

            const modalSukses =
                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById(
                        'modalSukses'
                    )
                );

            modalSukses.show();

            document
                .getElementById(
                    'modalSukses'
                )
                .addEventListener(
                    'hidden.bs.modal',
                    function() {

                        location.reload();

                    },
                    {
                        once: true
                    }
                );

        } else {

            alert(
                'Gagal menyimpan: '
                + (
                    data.message
                    || 'Tidak diketahui'
                )
            );

        }

    })

    .catch(function(err) {

        alert(
            'Terjadi kesalahan sistem: '
            + err.message
        );

    })

    .finally(function() {

        btnSimpan.disabled = false;

        btnSimpan.innerHTML = `

            <i
                class="fa-solid fa-floppy-disk me-1"
            ></i>

            Simpan Perubahan

        `;

    });
}

// =========================================================
// BUKA KOREKSI DAY 5
// =========================================================

function bukaKoreksiDay5(
    idPeserta
) {

    if (!idPeserta) {

        alert(
            'ID peserta tidak ditemukan.'
        );

        return;
    }

    const modalElement =
        document.getElementById(
            'modalDay5'
        );

    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );

    modal.show();

    const content =
        document.getElementById(
            'modalDay5Content'
        );

    content.innerHTML = `

        <div class="text-center p-5">

            <div
                class="spinner-border text-warning mb-3"
                role="status"
            ></div>

            <div>
                Memuat penilaian Day 5...
            </div>

        </div>

    `;

    const url =
        'get_koreksi_day5.php'
        + '?id_peserta='
        + encodeURIComponent(
            idPeserta
        );

    fetch(url)

    .then(function(res) {

        if (!res.ok) {

            throw new Error(
                'HTTP ' + res.status
            );
        }

        return res.text();

    })

    .then(function(html) {

        content.innerHTML = html;

    })

    .catch(function(err) {

        content.innerHTML = `

            <div
                class="alert alert-danger"
            >

                <i
                    class="fa-solid fa-triangle-exclamation me-2"
                ></i>

                <strong>
                    Gagal memuat penilaian Day 5
                </strong>

                <br>

                ${escapeHtml(
                    err.message
                )}

            </div>

        `;

    });
}

// =========================================================
// BUKA ANALISIS PESERTA BELUM MENGERJAKAN
// =========================================================

function bukaAnalisisBelum() {

    const modalElement =
        document.getElementById(
            'modalAnalisisBelum'
        );

    if (!modalElement) {
        return;
    }

    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );

    modal.show();
}

// =========================================================
// ESCAPE HTML
// =========================================================

function escapeHtml(
    text
) {

    const div =
        document.createElement(
            'div'
        );

    div.textContent =
        text ?? '';

    return div.innerHTML;
}
// =========================================================
// MUAT HTML + JALANKAN SCRIPT DI DALAMNYA
// =========================================================

function muatHtmlDenganScript(container, html) {

    container.innerHTML = html;

    const scripts = container.querySelectorAll('script');

    scripts.forEach(function (oldScript) {

        const newScript = document.createElement('script');

        Array.from(oldScript.attributes).forEach(function (attr) {
            newScript.setAttribute(attr.name, attr.value);
        });

        newScript.textContent = oldScript.textContent;

        oldScript.parentNode.replaceChild(newScript, oldScript);
    });
}
</script>

</body>

</html>