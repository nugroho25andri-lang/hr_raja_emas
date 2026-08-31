<?php
// ==========================================================
// admin.php
// DASHBOARD ADMIN CBT
// RAJA EMAS INDONESIA
// ==========================================================

declare(strict_types=1);

session_start();

require_once 'config.php';
require_once 'kode_akses.php';


// ==========================================================
// CEK LOGIN ADMIN
// ==========================================================

if (
    !isset($_SESSION['admin_logged_in']) ||
    $_SESSION['admin_logged_in'] !== true
) {

    header(
        "Location: login.php"
    );

    exit;

}


// ==========================================================
// CEK DATABASE
// ==========================================================

if (
    !isset($conn) ||
    $conn->connect_error
) {

    die(
        "Database connection failed: " .
        ($conn->connect_error ?? 'Unknown error')
    );

}


// ==========================================================
// HELPER QUERY
// ==========================================================

function executeQuery(
    mysqli $conn,
    string $sql
) {

    $result = $conn->query($sql);

    if (!$result) {

        error_log(
            "Database query failed: " .
            $conn->error .
            " SQL: " .
            $sql
        );

        return false;

    }

    return $result;
}


// ==========================================================
// TOTAL SOAL
// ==========================================================

$query_soal = executeQuery(
    $conn,
    "SELECT COUNT(*) AS total FROM soal"
);

$total_soal = 0;

if ($query_soal) {

    $row =
        $query_soal->fetch_assoc();

    $total_soal =
        (int) ($row['total'] ?? 0);

}


// ==========================================================
// JAWABAN MASUK
// ==========================================================

$query_jawaban = executeQuery(
    $conn,
    "SELECT COUNT(*) AS total FROM jawaban_peserta"
);

$jawaban_masuk = 0;

if ($query_jawaban) {

    $row =
        $query_jawaban->fetch_assoc();

    $jawaban_masuk =
        (int) ($row['total'] ?? 0);

}


// ==========================================================
// STANDAR KKM
// ==========================================================

$query_kkm = executeQuery(
    $conn,
    "SELECT nilai_kkm FROM kkm LIMIT 1"
);

$standar_kkm = 0;

if (
    $query_kkm &&
    $query_kkm->num_rows > 0
) {

    $row =
        $query_kkm->fetch_assoc();

    $standar_kkm =
        (int) ($row['nilai_kkm'] ?? 0);

}


// ==========================================================
// AMBIL KODE AKTIF
// ==========================================================

$kodeData =
    pastikanKodeAktif();


// ==========================================================
// GENERATE MANUAL
// ==========================================================

$pesan = '';
$pesanType = '';


if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['generate_kode'])
) {

    $kodeDataBaru =
        buatPeriodeBaru();

    if (
        simpanKodeAkses(
            $kodeDataBaru
        )
    ) {

        $kodeData =
            $kodeDataBaru;

        $pesan =
            'Kode akses berhasil diganti.';

        $pesanType =
            'success';

    }
    else {

        $pesan =
            'Gagal menyimpan kode akses. Pastikan file kode_akses.json dapat ditulis oleh PHP.';

        $pesanType =
            'danger';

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
        Dashboard Admin CBT - Raja Emas Indonesia
    </title>


    <!-- BOOTSTRAP -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- FONT AWESOME -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >


    <!-- ADMIN CSS -->

    <link
        rel="stylesheet"
        href="view/admin.css"
    >


    <style>

        /* ==================================================
           KODE AKSES
        ================================================== */

        .kode-access-card {

            margin-top: 30px;

            background: #ffffff;

            border-radius: 18px;

            padding: 28px;

            box-shadow:
                0 8px 30px rgba(0,0,0,.07);

            border:
                1px solid #eee;

        }


        .kode-header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            flex-wrap: wrap;

            margin-bottom: 25px;

        }


        .kode-header-title {

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .kode-icon {

            width: 50px;

            height: 50px;

            border-radius: 14px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #421a40;

            color: #fff;

            font-size: 20px;

        }


        .kode-title {

            margin: 0;

            font-weight: 700;

            color: #212529;

        }


        .kode-subtitle {

            margin: 4px 0 0;

            color: #777;

            font-size: 14px;

        }


        .periode-box {

            background: #f8f5f8;

            border-left:
                4px solid #421a40;

            padding: 15px 18px;

            border-radius: 10px;

            margin-bottom: 22px;

        }


        .periode-label {

            font-size: 12px;

            color: #777;

            text-transform: uppercase;

            letter-spacing: .5px;

        }


        .periode-value {

            font-size: 17px;

            font-weight: 700;

            color: #421a40;

        }


        .kode-grid {

            display: grid;

            grid-template-columns:
                repeat(5, 1fr);

            gap: 15px;

        }


        .kode-item {

            border:
                1px solid #e9e9e9;

            border-radius: 14px;

            padding: 18px;

            background: #fff;

            transition:
                .2s ease;

        }


        .kode-item:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 8px 20px rgba(0,0,0,.06);

        }


        .kode-day {

            font-size: 13px;

            font-weight: 700;

            color: #777;

            margin-bottom: 10px;

        }


        .kode-value {

            font-size: 22px;

            font-weight: 800;

            color: #421a40;

            letter-spacing: 2px;

            word-break: break-all;

        }


        .kode-status {

            margin-top: 10px;

            font-size: 12px;

            color: #198754;

            font-weight: 600;

        }


        .kode-footer {

            margin-top: 25px;

            padding-top: 20px;

            border-top:
                1px solid #eee;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            flex-wrap: wrap;

        }


        .next-info {

            font-size: 13px;

            color: #777;

        }


        .btn-generate {

            background: #421a40;

            border: none;

            color: #fff;

            padding:
                11px 18px;

            border-radius: 10px;

            font-weight: 600;

        }


        .btn-generate:hover {

            background: #321431;

            color: #fff;

        }


        @media (
            max-width: 1100px
        ) {

            .kode-grid {

                grid-template-columns:
                    repeat(3, 1fr);

            }

        }


        @media (
            max-width: 700px
        ) {

            .kode-grid {

                grid-template-columns:
                    repeat(2, 1fr);

            }

        }


        @media (
            max-width: 450px
        ) {

            .kode-grid {

                grid-template-columns:
                    1fr;

            }

        }

    </style>

</head>


<body>


<!-- ======================================================
     NAVBAR
====================================================== -->

<?php include 'navbar.php'; ?>


<!-- ======================================================
     WRAPPER
====================================================== -->

<div class="wrapper">


    <!-- ==================================================
         SIDEBAR
    ================================================== -->

    <?php include 'sidebar.php'; ?>


    <!-- ==================================================
         CONTENT
    ================================================== -->

    <div class="content">


        <!-- ==================================================
             ALERT
        ================================================== -->

        <?php if ($pesan !== ''): ?>

            <div
                class="alert alert-<?= htmlspecialchars($pesanType) ?> alert-dismissible fade show"
                role="alert"
            >

                <?= htmlspecialchars($pesan) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <!-- ==================================================
             STAT CARDS
        ================================================== -->

        <div class="row g-4">


            <!-- TOTAL SOAL -->

            <div class="col-md-4">

                <div class="card-stat border-gold">

                    <div>

                        <div class="stat-title">
                            Total Soal
                        </div>

                        <h2 class="stat-value">

                            <?= htmlspecialchars(
                                (string) $total_soal
                            ) ?>

                        </h2>

                    </div>

                    <div class="stat-icon icon-gold">

                        <i
                            class="fa-solid fa-file-lines"
                        ></i>

                    </div>

                </div>

            </div>


            <!-- JAWABAN -->

            <div class="col-md-4">

                <div class="card-stat border-blue">

                    <div>

                        <div class="stat-title">
                            Jawaban Masuk
                        </div>

                        <h2 class="stat-value stat-value-blue">

                            <?= htmlspecialchars(
                                (string) $jawaban_masuk
                            ) ?>

                        </h2>

                    </div>

                    <div class="stat-icon icon-blue">

                        <i
                            class="fa-solid fa-list-check"
                        ></i>

                    </div>

                </div>

            </div>


            <!-- KKM -->

            <div class="col-md-4">

                <div class="card-stat border-purple">

                    <div>

                        <div class="stat-title">
                            Standar KKM
                        </div>

                        <h2 class="stat-value stat-value-purple">

                            <?= htmlspecialchars(
                                (string) $standar_kkm
                            ) ?>

                        </h2>

                    </div>

                    <div class="stat-icon icon-purple">

                        <i
                            class="fa-solid fa-award"
                        ></i>

                    </div>

                </div>

            </div>

        </div>


        <!-- ==================================================
             KODE AKSES
        ================================================== -->

        <div class="kode-access-card">


            <div class="kode-header">


                <div class="kode-header-title">

                    <div class="kode-icon">

                        <i
                            class="fa-solid fa-key"
                        ></i>

                    </div>


                    <div>

                        <h4 class="kode-title">

                            Kode Akses Ujian

                        </h4>

                        <p class="kode-subtitle">

                            Kode akses otomatis berganti
                            setiap 14 hari.

                        </p>

                    </div>

                </div>


                <div>

                    <span
                        class="badge text-bg-success px-3 py-2"
                    >

                        <i
                            class="fa-solid fa-circle-check me-1"
                        ></i>

                        PERIODE AKTIF

                    </span>

                </div>


            </div>


            <!-- ==================================================
                 PERIODE
            ================================================== -->

            <div class="periode-box">

                <div class="periode-label">

                    Periode Kode Aktif

                </div>


                <div class="periode-value">

                    <?= htmlspecialchars(
                        formatTanggalIndonesia(
                            $kodeData['periode_mulai']
                        )
                    ) ?>

                    &nbsp; — &nbsp;

                    <?= htmlspecialchars(
                        formatTanggalIndonesia(
                            $kodeData['periode_selesai']
                        )
                    ) ?>

                </div>

            </div>


            <!-- ==================================================
                 KODE
            ================================================== -->

            <div class="kode-grid">


                <?php foreach (
                    DAFTAR_HARI
                    as $day
                ): ?>

                    <div class="kode-item">


                        <div class="kode-day">

                            <?= htmlspecialchars(
                                strtoupper($day)
                            ) ?>

                        </div>


                        <div class="kode-value">

                            <?= htmlspecialchars(
                                $kodeData['kode'][$day]
                            ) ?>

                        </div>


                        <div class="kode-status">

                            <i
                                class="fa-solid fa-circle"
                            ></i>

                            Aktif

                        </div>


                    </div>

                <?php endforeach; ?>


            </div>


            <!-- ==================================================
                 FOOTER
            ================================================== -->

            <div class="kode-footer">


                <div class="next-info">

                    <i
                        class="fa-regular fa-calendar me-1"
                    ></i>

                    Kode berikutnya otomatis dibuat
                    setelah periode berakhir.

                </div>


                <form
                    method="POST"
                    onsubmit="
                        return confirm(
                            'Yakin ingin mengganti semua kode akses sekarang? Kode lama langsung tidak berlaku.'
                        );
                    "
                >

                    <button
                        type="submit"
                        name="generate_kode"
                        value="1"
                        class="btn btn-generate"
                    >

                        <i
                            class="fa-solid fa-rotate me-2"
                        ></i>

                        Generate Kode Baru

                    </button>

                </form>


            </div>


        </div>


        <!-- ==================================================
             WELCOME CARD
        ================================================== -->

        <div class="card-welcome">

            <div class="welcome-icon">

                <i
                    class="fa-solid fa-display"
                ></i>

            </div>


            <h3
                class="fw-bold text-dark mb-2"
            >

                Selamat Datang di System CBT Admin

            </h3>


            <p
                class="text-muted mx-auto"
                style="
                    max-width:550px;
                    font-size:0.95rem;
                "
            >

                Kelola soal, pantau & koreksi
                jawaban peserta, atur nilai KKM,
                serta daftarkan peserta baru
                secara langsung dari panel ini.

            </p>

        </div>


    </div>

</div>


<!-- ======================================================
     BOOTSTRAP JS
====================================================== -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>