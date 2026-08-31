
<?php
// =========================================================
// PENILAIAN DAY 6 - ADMIN
// CBT RAJA EMAS INDONESIA
// =========================================================

session_start();

header('ngrok-skip-browser-warning: true');

// =========================================================
// 1. KONEKSI DATABASE
// =========================================================

$conn = new mysqli(
    "localhost",
    "root",
    "26reijuara!",
    "db_cbt_rei"
);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// =========================================================
// 2. HELPER
// =========================================================

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// =========================================================
// 3. LOGOUT
// =========================================================

if (isset($_GET['logout'])) {

    session_unset();
    session_destroy();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}


// =========================================================
// 4. PROSES LOGIN ADMIN
// =========================================================

$login_error = "";

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['action'])
    &&
    $_POST['action'] === 'login'
) {

    $username =
        trim($_POST['username'] ?? '');

    $password =
        $_POST['password'] ?? '';


    if (
        $username === ''
        ||
        $password === ''
    ) {

        $login_error =
            "Username dan password wajib diisi.";

    } else {

        // =================================================
        // CARI ADMIN
        // =================================================

        $stmt = $conn->prepare("
            SELECT
                id,
                username,
                password,
                nama_trainer
            FROM admins
            WHERE username = ?
            LIMIT 1
        ");

        if (!$stmt) {

            $login_error =
                "Query login gagal: " .
                $conn->error;

        } else {

            $stmt->bind_param(
                "s",
                $username
            );

            $stmt->execute();

            $result =
                $stmt->get_result();

            $admin =
                $result->fetch_assoc();

            $stmt->close();


            if (!$admin) {

                $login_error =
                    "Username atau password salah.";

            } else {

                $password_db =
                    $admin['password'];

                $password_valid = false;


                // =================================================
                // SUPPORT PASSWORD HASH
                // =================================================

                if (
                    password_verify(
                        $password,
                        $password_db
                    )
                ) {

                    $password_valid = true;

                }


                // =================================================
                // SUPPORT PASSWORD TEXT BIASA
                // =================================================
                //
                // Jika database lama masih menyimpan password
                // dalam bentuk plain text.
                //
                // Setelah berhasil login, password otomatis
                // bisa di-upgrade ke password_hash().
                // =================================================

                elseif (
                    hash_equals(
                        (string)$password_db,
                        (string)$password
                    )
                ) {

                    $password_valid = true;

                    // Upgrade ke password hash
                    $password_hash =
                        password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                    $stmtUpdate =
                        $conn->prepare("
                            UPDATE admins
                            SET password = ?
                            WHERE id = ?
                        ");

                    if ($stmtUpdate) {

                        $stmtUpdate->bind_param(
                            "si",
                            $password_hash,
                            $admin['id']
                        );

                        $stmtUpdate->execute();

                        $stmtUpdate->close();

                    }

                }


                if ($password_valid) {

                    // =================================================
                    // LOGIN BERHASIL
                    // =================================================

                    session_regenerate_id(true);


                    $_SESSION['admin_logged_in'] =
                        true;

                    $_SESSION['admin_id'] =
                        (int)$admin['id'];

                    $_SESSION['admin_username'] =
                        $admin['username'];

                    $_SESSION['nama_trainer'] =
                        $admin['nama_trainer'];


                    header(
                        "Location: " .
                        $_SERVER['PHP_SELF']
                    );

                    exit;

                } else {

                    $login_error =
                        "Username atau password salah.";

                }

            }

        }

    }
}


// =========================================================
// 5. CEK LOGIN
// =========================================================

$is_logged_in =
    isset($_SESSION['admin_logged_in'])
    &&
    $_SESSION['admin_logged_in'] === true;


// =========================================================
// 6. JIKA BELUM LOGIN
// TAMPILKAN LOGIN
// =========================================================

if (!$is_logged_in):

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <style>

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            min-height: 100vh;

            display: flex;

            align-items: center;

            justify-content: center;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #230b20,
                    #3b1238,
                    #5c1b58
                );

        }


        .login-wrapper {

            width: 100%;

            max-width: 430px;

            padding: 20px;

        }


        .login-card {

            background: #ffffff;

            border-radius: 22px;

            padding: 40px 35px;

            box-shadow:
                0 25px 60px
                rgba(0,0,0,.35);

        }


        .logo {

            width: 75px;

            height: 75px;

            margin: 0 auto 20px;

            border-radius: 20px;

            display: flex;

            align-items: center;

            justify-content: center;

            background:
                linear-gradient(
                    135deg,
                    #230b20,
                    #7a2875
                );

            color: #fff;

            font-size: 30px;

            font-weight: bold;

        }


        .login-title {

            text-align: center;

            color: #230b20;

            font-size: 25px;

            font-weight: 800;

            margin-bottom: 5px;

        }


        .login-subtitle {

            text-align: center;

            color: #777;

            font-size: 14px;

            margin-bottom: 30px;

        }


        .form-group {

            margin-bottom: 20px;

        }


        .form-label {

            display: block;

            margin-bottom: 8px;

            color: #230b20;

            font-weight: 700;

            font-size: 14px;

        }


        .form-control {

            width: 100%;

            height: 50px;

            border: 2px solid #eaddea;

            border-radius: 12px;

            padding: 0 15px;

            font-size: 15px;

            outline: none;

            transition: .2s;

        }


        .form-control:focus {

            border-color: #7a2875;

            box-shadow:
                0 0 0 4px
                rgba(122,40,117,.10);

        }


        .btn-login {

            width: 100%;

            height: 52px;

            border: none;

            border-radius: 12px;

            background:
                linear-gradient(
                    135deg,
                    #230b20,
                    #6d2467
                );

            color: white;

            font-size: 16px;

            font-weight: 700;

            cursor: pointer;

            transition: .2s;

        }


        .btn-login:hover {

            transform:
                translateY(-1px);

            box-shadow:
                0 8px 20px
                rgba(35,11,32,.30);

        }


        .alert {

            background: #fbe8ec;

            border: 1px solid #efb8c5;

            color: #8d1f3d;

            padding: 12px 15px;

            border-radius: 10px;

            margin-bottom: 20px;

            font-size: 14px;

        }


        .footer {

            text-align: center;

            margin-top: 25px;

            font-size: 12px;

            color: #999;

        }

    </style>

</head>

<body>

<div class="login-wrapper">

    <div class="login-card">

        <div class="logo">
            REI
        </div>

        <div class="login-title">
            Admin Login
        </div>

        <div class="login-subtitle">
            Penilaian Training Day 6
        </div>


        <?php if ($login_error !== ""): ?>

            <div class="alert">

                <?= e($login_error) ?>

            </div>

        <?php endif; ?>


        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="login"
            >


            <div class="form-group">

                <label class="form-label">
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    class="form-control"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    required
                >

            </div>


            <div class="form-group">

                <label class="form-label">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >

            </div>


            <button
                type="submit"
                class="btn-login"
            >

                Masuk sebagai Admin

            </button>

        </form>


        <div class="footer">

            CBT Raja Emas Indonesia

        </div>

    </div>

</div>

</body>

</html>

<?php

exit;

endif;


// =========================================================
// 7. USER SUDAH LOGIN
// =========================================================


// =========================================================
// PESAN
// =========================================================

$message = "";

$messageType = "";


// =========================================================
// 8. PROSES SIMPAN NILAI
// =========================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['action'])
    &&
    $_POST['action'] === 'save'
) {

    $id_peserta =
        (int)($_POST['id_peserta'] ?? 0);


    $nilai =
        isset($_POST['nilai'])
            ? (int)$_POST['nilai']
            : -1;


    $catatan =
        trim(
            $_POST['catatan'] ?? ''
        );


    // =====================================================
    // VALIDASI
    // =====================================================

    if ($id_peserta <= 0) {

        $message =
            "Peserta wajib dipilih.";

        $messageType =
            "danger";

    }

    elseif (
        $nilai < 0 ||
        $nilai > 180
    ) {

        $message =
            "Nilai harus antara 0 sampai 180.";

        $messageType =
            "danger";

    }

    else {


        // =================================================
        // PASTIKAN PESERTA ADA
        // =================================================

        $stmtPeserta =
            $conn->prepare("
                SELECT id, nama_peserta
                FROM peserta
                WHERE id = ?
                LIMIT 1
            ");

        $stmtPeserta->bind_param(
            "i",
            $id_peserta
        );

        $stmtPeserta->execute();

        $resultPeserta =
            $stmtPeserta->get_result();

        $pesertaCheck =
            $resultPeserta->fetch_assoc();

        $stmtPeserta->close();


        if (!$pesertaCheck) {

            $message =
                "Peserta tidak ditemukan.";

            $messageType =
                "danger";

        } else {


            // =================================================
            // NILAI AKHIR
            // =================================================

            $nilai_akhir =
                $nilai;


            // =================================================
            // CEK DATA
            // =================================================

            $stmtCheck =
                $conn->prepare("
                    SELECT id
                    FROM penilaian_day6
                    WHERE id_peserta = ?
                    LIMIT 1
                ");

            $stmtCheck->bind_param(
                "i",
                $id_peserta
            );

            $stmtCheck->execute();

            $resultCheck =
                $stmtCheck->get_result();

            $dataLama =
                $resultCheck->fetch_assoc();

            $stmtCheck->close();


            // =================================================
            // UPDATE
            // =================================================

            if ($dataLama) {

                $stmt =
                    $conn->prepare("
                        UPDATE penilaian_day6

                        SET
                            nilai = ?,
                            catatan = ?,
                            nilai_akhir = ?,
                            updated_at = NOW()

                        WHERE id_peserta = ?
                    ");

                $stmt->bind_param(
                    "isii",
                    $nilai,
                    $catatan,
                    $nilai_akhir,
                    $id_peserta
                );


                if ($stmt->execute()) {

                    $message =
                        "Nilai Day 6 berhasil diperbarui untuk " .
                        $pesertaCheck['nama_peserta'] .
                        ".";

                    $messageType =
                        "success";

                } else {

                    $message =
                        "Gagal memperbarui nilai: " .
                        $stmt->error;

                    $messageType =
                        "danger";

                }


                $stmt->close();

            }


            // =================================================
            // INSERT
            // =================================================

            else {

                $stmt =
                    $conn->prepare("
                        INSERT INTO penilaian_day6
                        (
                            id_peserta,
                            nilai,
                            catatan,
                            nilai_akhir,
                            created_at,
                            updated_at
                        )

                        VALUES
                        (
                            ?,
                            ?,
                            ?,
                            ?,
                            NOW(),
                            NOW()
                        )
                    ");

                $stmt->bind_param(
                    "iisi",
                    $id_peserta,
                    $nilai,
                    $catatan,
                    $nilai_akhir
                );


                if ($stmt->execute()) {

                    $message =
                        "Nilai Day 6 berhasil disimpan untuk " .
                        $pesertaCheck['nama_peserta'] .
                        ".";

                    $messageType =
                        "success";

                } else {

                    $message =
                        "Gagal menyimpan nilai: " .
                        $stmt->error;

                    $messageType =
                        "danger";

                }


                $stmt->close();

            }

        }

    }

}


// =========================================================
// 9. AMBIL PESERTA
// =========================================================

$peserta = [];

$resultPeserta =
    $conn->query("
        SELECT
            id,
            nama_peserta,
            nip,
            batch
        FROM peserta
        ORDER BY nama_peserta ASC
    ");

if ($resultPeserta) {

    $peserta =
        $resultPeserta->fetch_all(
            MYSQLI_ASSOC
        );

}


// =========================================================
// 10. AMBIL SOAL / ASPEK DAY 6
// =========================================================

$soalDay6 = [];

$resultSoal =
    $conn->query("
        SELECT
            id,
            nomor,
            aspek_penilaian
        FROM soal_day6_aspek
        ORDER BY nomor ASC, id ASC
    ");

if ($resultSoal) {

    $soalDay6 =
        $resultSoal->fetch_all(
            MYSQLI_ASSOC
        );

}


// =========================================================
// 11. AMBIL DATA PENILAIAN
// =========================================================

$dataPenilaian = [];

$resultPenilaian =
    $conn->query("
        SELECT

            d.id,
            d.id_peserta,
            d.nilai,
            d.catatan,
            d.nilai_akhir,
            d.created_at,
            d.updated_at,

            p.nama_peserta,
            p.nip,
            p.batch

        FROM penilaian_day6 d

        LEFT JOIN peserta p
            ON p.id = d.id_peserta

        ORDER BY d.updated_at DESC
    ");

if ($resultPenilaian) {

    $dataPenilaian =
        $resultPenilaian->fetch_all(
            MYSQLI_ASSOC
        );

}


// =========================================================
// 12. TRAINER LOGIN
// =========================================================

$namaTrainer =
    $_SESSION['nama_trainer']
    ??
    $_SESSION['admin_username']
    ??
    'Admin';

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin CBT - Raja Emas Indonesia</title>
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
   GLOBAL
========================================================= */

* {
    box-sizing: border-box;
}


body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background:
        #f5f2f6;

    color:
        #230b20;

}




/* =========================================================
   CONTAINER
========================================================= */

.container {

    max-width: 1200px;

    margin:
        auto;

    padding:
        35px 20px 60px;

}


/* =========================================================
   HEADER
========================================================= */

.page-header {

    margin-bottom: 25px;

}


.page-header h1 {

    margin: 0;

    font-size: 30px;

    color:
        #230b20;

}


.page-header p {

    margin:
        7px 0 0;

    color:
        #777;

}


/* =========================================================
   GRID
========================================================= */

.grid {

    display: grid;

    grid-template-columns:
        1fr 1fr;

    gap: 22px;

}


.card {

    background: white;

    border-radius: 18px;

    box-shadow:
        0 8px 30px
        rgba(35,11,32,.08);

    overflow: hidden;

    margin-bottom: 22px;

}


.card-header {

    padding:
        18px 22px;

    background:
        #230b20;

    color: white;

    font-weight: 800;

}


.card-body {

    padding: 25px;

}


/* =========================================================
   ALERT
========================================================= */

.alert {

    padding:
        14px 18px;

    border-radius: 12px;

    margin-bottom: 22px;

    font-size: 14px;

}


.alert-success {

    background:
        #e9f8ef;

    color:
        #176b38;

    border:
        1px solid #b8e5c7;

}


.alert-danger {

    background:
        #fcebec;

    color:
        #9c243b;

    border:
        1px solid #efbbc5;

}


/* =========================================================
   FORM
========================================================= */

.form-group {

    margin-bottom: 20px;

}


label {

    display: block;

    font-weight: 700;

    font-size: 14px;

    margin-bottom: 8px;

    color:
        #230b20;

}


select,
input[type="number"],
textarea {

    width: 100%;

    border:
        2px solid #eadfea;

    border-radius: 11px;

    padding:
        12px 14px;

    font-size: 15px;

    outline: none;

    transition: .2s;

}


select {

    height: 50px;

}


input[type="number"] {

    height: 75px;

    text-align: center;

    font-size: 32px;

    font-weight: 800;

    color:
        #230b20;

}


select:focus,
input:focus,
textarea:focus {

    border-color:
        #7a2875;

    box-shadow:
        0 0 0 4px
        rgba(122,40,117,.10);

}


textarea {

    resize: vertical;

}


.help {

    color:
        #888;

    font-size: 12px;

    margin-top: 7px;

}


/* =========================================================
   BUTTON
========================================================= */

.btn {

    width: 100%;

    border: none;

    padding:
        15px;

    border-radius: 11px;

    font-size: 15px;

    font-weight: 800;

    cursor: pointer;

}


.btn-primary {

    background:
        linear-gradient(
            135deg,
            #230b20,
            #71296b
        );

    color: white;

}


.btn-primary:hover {

    box-shadow:
        0 8px 20px
        rgba(35,11,32,.25);

}


/* =========================================================
   ASPEK
========================================================= */

.aspek {

    padding:
        16px;

    background:
        #faf7fb;

    border-left:
        5px solid #6d2467;

    border-radius:
        10px;

    margin-bottom:
        12px;

}


.aspek-number {

    font-size:
        12px;

    font-weight:
        800;

    color:
        #7a2875;

    margin-bottom:
        5px;

}


.aspek-text {

    font-weight:
        600;

    line-height:
        1.5;

}


/* =========================================================
   TABLE
========================================================= */

.table-wrapper {

    overflow-x:
        auto;

}


table {

    width:
        100%;

    border-collapse:
        collapse;

}


th {

    background:
        #230b20;

    color:
        white;

    padding:
        13px;

    font-size:
        13px;

    text-align:
        left;

}


td {

    padding:
        13px;

    border-bottom:
        1px solid #eee;

    font-size:
        13px;

}


tr:hover td {

    background:
        #faf7fb;

}


.badge {

    display:
        inline-block;

    padding:
        6px 12px;

    border-radius:
        20px;

    font-weight:
        800;

}


.badge-purple {

    background:
        #eee1ed;

    color:
        #5d2058;

}


.badge-dark {

    background:
        #230b20;

    color:
        white;

}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (
    max-width: 800px
) {

    .topbar {

        padding:
            0 15px;

    }

    .brand-subtitle {

        display:
            none;

    }

    .trainer {

        display:
            none;

    }

    .grid {

        grid-template-columns:
            1fr;

    }

    .container {

        padding:
            25px 12px 50px;

    }

    .page-header h1 {

        font-size:
            24px;

    }

}

</style>

</head>


<body>


<?php include 'navbar.php'; ?>


<div class="wrapper">


<?php include 'sidebar.php'; ?>


<!-- =======================================================
     MAIN
======================================================= -->

<div class="container">


    <div class="page-header">

        <h1>
            Penilaian Day 6
        </h1>

        <p>
            Input dan pengelolaan nilai peserta Training Raja Emas Indonesia.
        </p>

    </div>


    <?php if ($message !== ""): ?>

        <div
            class="alert alert-<?= e($messageType) ?>"
        >

            <?= e($message) ?>

        </div>

    <?php endif; ?>


    <!-- ===================================================
         FORM + ASPEK
    =================================================== -->

    <div class="grid">


        <!-- =================================================
             FORM
        ================================================= -->

        <div class="card">

            <div class="card-header">

                Input Nilai Day 6

            </div>


            <div class="card-body">

                <form
                    method="POST"
                    autocomplete="off"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="save"
                    >


                    <!-- PESERTA -->

                    <div class="form-group">

                        <label>
                            Peserta
                        </label>

                        <select
                            name="id_peserta"
                            required
                        >

                            <option value="">
                                -- Pilih Peserta --
                            </option>

                            <?php foreach (
                                $peserta
                                as $p
                            ): ?>

                                <option
                                    value="<?= (int)$p['id'] ?>"
                                >

                                    <?= e(
                                        $p['nama_peserta']
                                    ) ?>

                                    <?php if (
                                        !empty(
                                            $p['nip']
                                        )
                                    ): ?>

                                        -
                                        <?= e(
                                            $p['nip']
                                        ) ?>

                                    <?php endif; ?>

                                    <?php if (
                                        !empty(
                                            $p['batch']
                                        )
                                    ): ?>

                                        | Batch
                                        <?= e(
                                            $p['batch']
                                        ) ?>

                                    <?php endif; ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- NILAI -->

                    <div class="form-group">

                        <label>
                            Nilai Day 6
                        </label>

                        <input
                            type="number"
                            name="nilai"
                            min="0"
                            max="180"
                            step="1"
                            placeholder="0"
                            required
                        >

                        <div class="help">

                            Masukkan nilai
                            <strong>0 - 180</strong>.

                            Nilai ini akan disimpan ke
                            <strong>
                                nilai_akhir
                            </strong>.

                        </div>

                    </div>


                    <!-- CATATAN -->

                    <div class="form-group">

                        <label>
                            Catatan
                        </label>

                        <textarea
                            name="catatan"
                            rows="5"
                            placeholder="Masukkan catatan penilaian..."
                        ></textarea>

                    </div>


                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        Simpan Nilai Day 6

                    </button>

                </form>

            </div>

        </div>


        <!-- =================================================
             ASPEK
        ================================================= -->

        <div class="card">

            <div class="card-header">

                Aspek Penilaian Day 6

            </div>


            <div class="card-body">

                <?php if (
                    !empty($soalDay6)
                ): ?>

                    <?php foreach (
                        $soalDay6
                        as $soal
                    ): ?>

                        <div class="aspek">

                            <div class="aspek-number">

                                ASPEK
                                <?= e(
                                    $soal['nomor']
                                ) ?>

                            </div>

                            <div class="aspek-text">

                                <?= e(
                                    $soal['aspek_penilaian']
                                ) ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="alert alert-danger">

                        Belum ada aspek Day 6.

                        <br><br>

                        Pastikan tabel:

                        <strong>
                            soal_day6_aspek
                        </strong>

                        memiliki data.

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>


    <!-- ===================================================
         DATA PENILAIAN
    =================================================== -->

    <div class="card">

        <div class="card-header">

            Data Penilaian Day 6

        </div>


        <div class="card-body">

            <?php if (
                !empty($dataPenilaian)
            ): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>
                                    No
                                </th>

                                <th>
                                    Peserta
                                </th>

                                <th>
                                    NIP
                                </th>

                                <th>
                                    Batch
                                </th>

                                <th>
                                    Nilai
                                </th>

                                <th>
                                    Nilai Akhir
                                </th>

                                <th>
                                    Catatan
                                </th>

                                <th>
                                    Update
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php
                        $no = 1;

                        foreach (
                            $dataPenilaian
                            as $row
                        ):
                        ?>

                            <tr>

                                <td>
                                    <?= $no++ ?>
                                </td>


                                <td>

                                    <strong>

                                        <?= e(
                                            $row['nama_peserta']
                                            ?? '-'
                                        ) ?>

                                    </strong>

                                </td>


                                <td>

                                    <?= e(
                                        $row['nip']
                                        ?? '-'
                                    ) ?>

                                </td>


                                <td>

                                    <?= e(
                                        $row['batch']
                                        ?? '-'
                                    ) ?>

                                </td>


                                <td>

                                    <span
                                        class="badge badge-purple"
                                    >

                                        <?= (int)$row['nilai'] ?>

                                        / 180

                                    </span>

                                </td>


                                <td>

                                    <span
                                        class="badge badge-dark"
                                    >

                                        <?= (int)$row['nilai_akhir'] ?>

                                    </span>

                                </td>


                                <td>

                                    <?= nl2br(
                                        e(
                                            $row['catatan']
                                            ?? ''
                                        )
                                    ) ?>

                                </td>


                                <td>

                                    <?= e(
                                        $row['updated_at']
                                    ) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div
                    style="
                        text-align:center;
                        padding:40px;
                        color:#999;
                    "
                >

                    Belum ada penilaian Day 6.

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>

</html>
