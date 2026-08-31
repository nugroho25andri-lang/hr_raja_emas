<?php

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| TEMPLATE CBT REI
|--------------------------------------------------------------------------
*/

$navbarPath  = __DIR__ . '/../cbt_rei/navbar.php';
$sidebarPath = __DIR__ . '/../cbt_rei/sidebar.php';


/*
|--------------------------------------------------------------------------
| CEK TEMPLATE
|--------------------------------------------------------------------------
*/

if (!file_exists($navbarPath)) {

    die(
        '<div style="
            font-family:Arial;
            padding:30px;
            color:#842029;
            background:#f8d7da;
        ">
            <strong>navbar.php tidak ditemukan.</strong>
            <br><br>
            ' .
            htmlspecialchars(
                $navbarPath,
                ENT_QUOTES,
                'UTF-8'
            ) .
            '
        </div>'
    );

}


if (!file_exists($sidebarPath)) {

    die(
        '<div style="
            font-family:Arial;
            padding:30px;
            color:#842029;
            background:#f8d7da;
        ">
            <strong>sidebar.php tidak ditemukan.</strong>
            <br><br>
            ' .
            htmlspecialchars(
                $sidebarPath,
                ENT_QUOTES,
                'UTF-8'
            ) .
            '
        </div>'
    );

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

    <title>Admin Training Malam</title>


    <!-- =====================================================
         BOOTSTRAP
    ====================================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- =====================================================
         FONT AWESOME
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >


    <style>

        /* =====================================================
           VARIABLES
        ====================================================== */

        :root {

            --primary:
                #230b20;

            --primary-dark:
                #1d091a;

            --primary-light:
                #f5edf4;

            --gold:
                #d4af37;

            --gold-dark:
                #b89628;

            --gold-soft:
                #fff8df;

            --border:
                #e3e7ed;

            --bg-page:
                #f4f6f9;

            --text:
                #172033;

            --muted:
                #718096;

            --success:
                #198754;

            --success-soft:
                #e1f4e8;

            --warning:
                #b7791f;

            --warning-soft:
                #fff5d8;

            --danger:
                #dc3545;

            --danger-soft:
                #f8d7da;

        }


        /* =====================================================
           RESET
        ====================================================== */

        * {
            box-sizing: border-box;
        }


        html,
        body {

            margin: 0;
            padding: 0;

            width: 100%;
            min-height: 100%;

        }


        body {

            background:
                var(--bg-page);

            color:
                var(--text);

            font-family:
                Arial,
                Helvetica,
                sans-serif;

        }


        /* =====================================================
           NAVBAR
        ====================================================== */

        .navbar-custom {

            height:
                66px;

            background:
                var(--primary);

            padding:
                12px 30px;

            border-bottom:
                2px solid var(--gold);

            position:
                sticky;

            top:
                0;

            z-index:
                1000;

        }


        .navbar-brand img {

            height:
                38px;

        }


        .admin-profile {

            background:
                rgba(255,255,255,.10);

            padding:
                6px 16px;

            border-radius:
                30px;

            display:
                flex;

            align-items:
                center;

            gap:
                12px;

        }


        .avatar-circle {

            width:
                38px;

            height:
                38px;

            background:
                #e2c044;

            color:
                var(--primary);

            border-radius:
                50%;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            font-weight:
                700;

        }


        /* =====================================================
           LAYOUT
        ====================================================== */

        .admin-layout {

            display:
                flex;

            min-height:
                calc(100vh - 66px);

        }


        /* =====================================================
           SIDEBAR
        ====================================================== */

        .sidebar {

            width:
                250px;

            min-width:
                250px;

            background:
                var(--primary);

            color:
                #bfaabf;

            min-height:
                calc(100vh - 66px);

            position:
                sticky;

            top:
                66px;

            height:
                calc(100vh - 66px);

            overflow-y:
                auto;

            flex-shrink:
                0;

        }


        .sidebar-heading {

            font-size:
                11px;

            text-transform:
                uppercase;

            letter-spacing:
                1px;

            color:
                var(--gold);

            padding:
                10px 24px;

            font-weight:
                700;

        }


        .nav-link-custom {

            display:
                flex;

            align-items:
                center;

            gap:
                12px;

            padding:
                12px 24px;

            color:
                #d8c5d8;

            text-decoration:
                none;

            font-weight:
                600;

            font-size:
                14px;

            transition:
                .2s;

        }


        .nav-link-custom:hover {

            background:
                rgba(255,255,255,.05);

            color:
                #fff;

        }


        .nav-link-custom.active {

            background:
                rgba(255,255,255,.12);

            color:
                #fff;

            border-left:
                4px solid var(--gold);

        }


        /* =====================================================
           MAIN CONTENT
        ====================================================== */

        .main-content {

            flex:
                1;

            min-width:
                0;

            padding:
                24px 28px 35px;

            overflow-x:
                hidden;

        }


        /* =====================================================
           PAGE HEADER
        ====================================================== */

        .page-header {

            display:
                flex;

            align-items:
                center;

            justify-content:
                space-between;

            gap:
                15px;

            margin-bottom:
                20px;

        }


        .page-title {

            color:
                var(--primary);

            font-size:
                23px;

            font-weight:
                800;

            margin:
                0;

        }


        .page-subtitle {

            margin:
                5px 0 0;

            color:
                #777;

            font-size:
                11px;

        }


        .btn-refresh {

            border:
                0;

            background:
                var(--primary);

            color:
                #ffffff;

            padding:
                9px 15px;

            border-radius:
                8px;

            font-size:
                10px;

            font-weight:
                800;

            cursor:
                pointer;

            transition:
                .2s;

        }


        .btn-refresh:hover {

            background:
                var(--primary-dark);

        }


        /* =====================================================
           STATISTICS
        ====================================================== */

        .stats-grid {

            display:
                grid;

            grid-template-columns:
                repeat(5, 1fr);

            gap:
                13px;

            margin-bottom:
                20px;

        }


        .stat-card {

            background:
                #ffffff;

            border:
                1px solid var(--border);

            border-radius:
                13px;

            padding:
                16px;

            box-shadow:
                0 4px 15px rgba(0,0,0,.035);

        }


        .stat-label {

            color:
                #888;

            font-size:
                9px;

            font-weight:
                800;

            letter-spacing:
                .4px;

            margin-bottom:
                7px;

        }


        .stat-number {

            color:
                var(--primary);

            font-size:
                26px;

            font-weight:
                800;

            line-height:
                1;

        }


        .stat-warning .stat-number {

            color:
                var(--warning);

        }


        .stat-success .stat-number {

            color:
                var(--success);

        }


        .stat-danger .stat-number {

            color:
                var(--danger);

        }


        /* =====================================================
           CARD
        ====================================================== */

        .content-card {

            background:
                #ffffff;

            border:
                1px solid var(--border);

            border-radius:
                14px;

            box-shadow:
                0 4px 15px rgba(0,0,0,.035);

            margin-bottom:
                20px;

            overflow:
                hidden;

        }


        .card-header-custom {

            padding:
                16px 18px;

            border-bottom:
                1px solid #eeeeee;

            display:
                flex;

            align-items:
                center;

            justify-content:
                space-between;

            gap:
                10px;

        }


        .card-title {

            color:
                var(--primary);

            font-size:
                14px;

            font-weight:
                800;

            margin:
                0;

        }


        .card-body-custom {

            padding:
                18px;

        }


        /* =====================================================
           FILTER
        ====================================================== */

        .form-label {

            font-size:
                10px;

            font-weight:
                800;

            color:
                #555555;

            margin-bottom:
                6px;

        }


        .form-control,
        .form-select {

            height:
                40px;

            border-radius:
                8px;

            border:
                1px solid #ddd6dd;

            font-size:
                11px;

        }


        .form-control:focus,
        .form-select:focus {

            border-color:
                var(--primary);

            box-shadow:
                0 0 0 3px
                rgba(35,11,32,.10);

        }


        .btn-reset {

            height:
                40px;

            width:
                100%;

            border:
                0;

            background:
                #ededed;

            color:
                #555555;

            border-radius:
                8px;

            font-size:
                10px;

            font-weight:
                800;

            cursor:
                pointer;

            transition:
                .2s;

        }


        .btn-reset:hover {

            background:
                #dddddd;

        }


        /* =====================================================
           TABLE
        ====================================================== */

        .table-container {

            width:
                100%;

            overflow-x:
                auto;

        }


        .training-table {

            width:
                100%;

            min-width:
                1100px;

            border-collapse:
                collapse;

        }


        .training-table thead th {

            background:
                var(--primary);

            color:
                #ffffff;

            padding:
                11px 10px;

            font-size:
                9px;

            font-weight:
                800;

            white-space:
                nowrap;

        }


        .training-table tbody td {

            padding:
                11px 10px;

            border-bottom:
                1px solid #eeeeee;

            font-size:
                10px;

            vertical-align:
                middle;

        }


        .training-table tbody tr:hover {

            background:
                var(--primary-light);

        }


        .nama-peserta {

            color:
                var(--primary);

            font-size:
                11px;

            font-weight:
                800;

        }


        .nip {

            color:
                #999999;

            font-size:
                9px;

            margin-top:
                3px;

        }


        .materi {

            font-weight:
                700;

            color:
                #333333;

        }


        /* =====================================================
           STATUS
        ====================================================== */

        .status-select {

            min-width:
                120px;

            border:
                0;

            border-radius:
                20px;

            padding:
                7px 10px;

            font-size:
                9px;

            font-weight:
                800;

            cursor:
                pointer;

            outline:
                none;

        }


        .status-select.status-menunggu {

            background:
                #fff3cd;

            color:
                #856404;

        }


        .status-select.status-disetujui {

            background:
                #d1e7dd;

            color:
                #146c43;

        }


        .status-select.status-ditolak {

            background:
                #f8d7da;

            color:
                #b02a37;

        }


        .status-select:focus {

            box-shadow:
                0 0 0 3px
                rgba(35,11,32,.12);

        }


        .status-select:disabled {

            opacity:
                .6;

            cursor:
                wait;

        }


        /* =====================================================
           BATCH
        ====================================================== */

        .batch-badge {

            display:
                inline-block;

            background:
                #f2edf2;

            color:
                var(--primary);

            padding:
                5px 8px;

            border-radius:
                6px;

            font-size:
                9px;

            font-weight:
                800;

        }


        /* =====================================================
           LOADING / EMPTY
        ====================================================== */

        .loading-box,
        .empty-box {

            padding:
                55px 20px;

            text-align:
                center;

            color:
                #999999;

            font-size:
                11px;

        }


        .loading-spinner {

            width:
                25px;

            height:
                25px;

            border:
                3px solid #dddddd;

            border-top-color:
                var(--primary);

            border-radius:
                50%;

            animation:
                spin .7s linear infinite;

            margin:
                0 auto 10px;

        }


        @keyframes spin {

            to {
                transform:
                    rotate(360deg);
            }

        }


        .empty-icon {

            font-size:
                30px;

            color:
                #bbbbbb;

            margin-bottom:
                8px;

        }


        /* =====================================================
           TOAST
        ====================================================== */

        #toastBox {

            position:
                fixed;

            right:
                20px;

            bottom:
                20px;

            z-index:
                99999;

            display:
                none;

            min-width:
                280px;

            max-width:
                450px;

            padding:
                13px 16px;

            border-radius:
                9px;

            color:
                #ffffff;

            background:
                var(--primary);

            box-shadow:
                0 8px 25px rgba(0,0,0,.2);

            font-size:
                11px;

            font-weight:
                700;

            word-break:
                break-word;

        }


        #toastBox.show {

            display:
                block;

        }


        #toastBox.success {

            background:
                var(--success);

        }


        #toastBox.error {

            background:
                var(--danger);

        }


        /* =====================================================
           RESPONSIVE
        ====================================================== */

        @media (max-width:1100px) {

            .stats-grid {

                grid-template-columns:
                    repeat(3,1fr);

            }

        }


        @media (max-width:850px) {

            .admin-layout {

                display:
                    block;

            }


            .sidebar {

                width:
                    100%;

                min-width:
                    100%;

                min-height:
                    auto;

                position:
                    relative;

                top:
                    auto;

            }


            .main-content {

                padding:
                    15px;

            }

        }


        @media (max-width:600px) {

            .navbar-custom {

                padding:
                    8px 10px;

            }


            .navbar-custom .navbar-brand img {

                height:
                    35px;

            }


            .admin-profile .text-white {

                display:
                    none !important;

            }


            .avatar-circle {

                width:
                    34px;

                height:
                    34px;

            }


            .page-header {

                flex-direction:
                    column;

                align-items:
                    flex-start;

            }


            .page-title {

                font-size:
                    19px;

            }


            .stats-grid {

                grid-template-columns:
                    repeat(2,1fr);

                gap:
                    9px;

            }


            .stat-card {

                padding:
                    13px;

            }


            .stat-number {

                font-size:
                    22px;

            }


            .card-body-custom {

                padding:
                    12px;

            }


            .card-header-custom {

                padding:
                    13px;

            }

        }

    </style>

</head>


<body>


<?php include $navbarPath; ?>


<div class="admin-layout">


    <?php include $sidebarPath; ?>


    <main class="main-content">


        <!-- =====================================================
             HEADER
        ====================================================== -->

        <div class="page-header">

            <div>

                <h1 class="page-title">

                    <i class="fa-solid fa-moon"></i>

                    Training Malam

                </h1>


                <p class="page-subtitle">

                    Kelola request peserta untuk mengikuti
                    training pada malam hari.

                </p>

            </div>


            <button
                type="button"
                class="btn-refresh"
                onclick="loadTrainingData()"
            >

                <i class="fa-solid fa-rotate"></i>

                Refresh

            </button>

        </div>


        <!-- =====================================================
             STATISTIK
        ====================================================== -->

        <div class="stats-grid">


            <div class="stat-card">

                <div class="stat-label">
                    TOTAL REQUEST
                </div>

                <div
                    class="stat-number"
                    id="statTotal"
                >
                    0
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-label">
                    HARI INI
                </div>

                <div
                    class="stat-number"
                    id="statHariIni"
                >
                    0
                </div>

            </div>


            <div class="stat-card stat-warning">

                <div class="stat-label">
                    MENUNGGU
                </div>

                <div
                    class="stat-number"
                    id="statMenunggu"
                >
                    0
                </div>

            </div>


            <div class="stat-card stat-success">

                <div class="stat-label">
                    DISETUJUI
                </div>

                <div
                    class="stat-number"
                    id="statDisetujui"
                >
                    0
                </div>

            </div>


            <div class="stat-card stat-danger">

                <div class="stat-label">
                    DITOLAK
                </div>

                <div
                    class="stat-number"
                    id="statDitolak"
                >
                    0
                </div>

            </div>


        </div>


        <!-- =====================================================
             FILTER
        ====================================================== -->

        <div class="content-card">


            <div class="card-header-custom">

                <h2 class="card-title">

                    <i class="fa-solid fa-filter me-2"></i>

                    Filter Request

                </h2>

            </div>


            <div class="card-body-custom">


                <div class="row g-2">


                    <div class="col-12 col-md-4">

                        <label
                            class="form-label"
                            for="filterSearch"
                        >
                            Nama / NIP
                        </label>


                        <input
                            type="text"
                            id="filterSearch"
                            class="form-control"
                            placeholder="Cari nama atau NIP..."
                            autocomplete="off"
                        >

                    </div>


                    <div class="col-6 col-md-2">

                        <label
                            class="form-label"
                            for="filterTanggal"
                        >
                            Tanggal
                        </label>


                        <input
                            type="date"
                            id="filterTanggal"
                            class="form-control"
                        >

                    </div>


                    <div class="col-6 col-md-3">

                        <label
                            class="form-label"
                            for="filterMateri"
                        >
                            Materi
                        </label>


                        <input
                            type="text"
                            id="filterMateri"
                            class="form-control"
                            placeholder="Cari materi..."
                            autocomplete="off"
                        >

                    </div>


                    <div class="col-6 col-md-2">

                        <label
                            class="form-label"
                            for="filterStatus"
                        >
                            Status
                        </label>


                        <select
                            id="filterStatus"
                            class="form-select"
                        >

                            <option value="">
                                Semua Status
                            </option>

                            <option value="Menunggu">
                                Menunggu
                            </option>

                            <option value="Disetujui">
                                Disetujui
                            </option>

                            <option value="Ditolak">
                                Ditolak
                            </option>

                        </select>

                    </div>


                    <div
                        class="col-6 col-md-1 d-flex align-items-end"
                    >

                        <button
                            type="button"
                            class="btn-reset"
                            onclick="resetFilter()"
                        >
                            Reset
                        </button>

                    </div>


                </div>

            </div>

        </div>


        <!-- =====================================================
             REQUEST TABLE
        ====================================================== -->

        <div class="content-card">


            <div class="card-header-custom">


                <h2 class="card-title">

                    <i class="fa-solid fa-users me-2"></i>

                    Request Kelas Malam

                </h2>


                <span
                    id="resultCount"
                    style="
                        font-size:10px;
                        color:#888;
                    "
                >
                    0 data
                </span>


            </div>


            <div class="table-container">


                <table class="training-table">


                    <thead>

                        <tr>

                            <th>
                                #
                            </th>

                            <th>
                                PESERTA
                            </th>

                            <th>
                                JABATAN
                            </th>

                            <th>
                                BATCH
                            </th>

                            <th>
                                CABANG
                            </th>

                            <th>
                                MATERI
                            </th>

                            <th>
                                TANGGAL
                            </th>

                            <th>
                                STATUS
                            </th>

                        </tr>

                    </thead>


                    <tbody id="trainingTableBody">


                        <tr>

                            <td colspan="8">


                                <div class="loading-box">


                                    <div class="loading-spinner"></div>


                                    Memuat data...


                                </div>


                            </td>

                        </tr>


                    </tbody>


                </table>


            </div>


        </div>


    </main>


</div>


<!-- =========================================================
     TOAST
========================================================== -->

<div id="toastBox"></div>


<script>


/* ==========================================================
   GLOBAL
========================================================== */

let searchTimer = null;


/* ==========================================================
   ESCAPE HTML
========================================================== */

function escapeHtml(value) {

    const div =
        document.createElement('div');

    div.textContent =
        value === null ||
        value === undefined
            ? ''
            : String(value);

    return div.innerHTML;

}


/* ==========================================================
   FORMAT TANGGAL
========================================================== */

function formatDate(value) {

    if (!value) {

        return '-';

    }


    const parts =
        String(value).split('-');


    if (parts.length !== 3) {

        return escapeHtml(value);

    }


    return (
        parts[2] +
        '-' +
        parts[1] +
        '-' +
        parts[0]
    );

}


/* ==========================================================
   TOAST
========================================================== */

function showToast(
    message,
    type = ''
) {

    const box =
        document.getElementById(
            'toastBox'
        );


    box.textContent =
        message;


    box.className =
        'show ' + type;


    clearTimeout(
        showToast.timer
    );


    showToast.timer =
        setTimeout(
            function () {

                box.className = '';

            },
            4000
        );

}


/* ==========================================================
   STATUS CLASS
========================================================== */

function getStatusClass(status) {

    if (status === 'Disetujui') {

        return 'status-disetujui';

    }


    if (status === 'Ditolak') {

        return 'status-ditolak';

    }


    return 'status-menunggu';

}


/* ==========================================================
   UPDATE STATISTICS
========================================================== */

function updateStatistics(stats) {

    document.getElementById(
        'statTotal'
    ).textContent =
        stats.total ?? 0;


    document.getElementById(
        'statHariIni'
    ).textContent =
        stats.hari_ini ?? 0;


    document.getElementById(
        'statMenunggu'
    ).textContent =
        stats.menunggu ?? 0;


    document.getElementById(
        'statDisetujui'
    ).textContent =
        stats.disetujui ?? 0;


    document.getElementById(
        'statDitolak'
    ).textContent =
        stats.ditolak ?? 0;

}


/* ==========================================================
   RENDER TABLE
========================================================== */

function renderTrainingData(data) {

    const tbody =
        document.getElementById(
            'trainingTableBody'
        );


    const resultCount =
        document.getElementById(
            'resultCount'
        );


    resultCount.textContent =
        data.length + ' data';


    if (!data.length) {

        tbody.innerHTML = `

            <tr>

                <td colspan="8">

                    <div class="empty-box">

                        <div class="empty-icon">

                            <i
                                class="fa-solid fa-inbox"
                            ></i>

                        </div>

                        Belum ada request
                        training malam.

                    </div>

                </td>

            </tr>

        `;

        return;

    }


    let html = '';


    data.forEach(
        function (row, index) {


            const status =
                row.status ||
                'Menunggu';


            const statusClass =
                getStatusClass(
                    status
                );


            const id =
                Number(row.id);


            html += `

                <tr>

                    <td>
                        ${index + 1}
                    </td>


                    <td>

                        <div
                            class="nama-peserta"
                        >
                            ${escapeHtml(
                                row.nama_peserta ||
                                '-'
                            )}
                        </div>


                        <div class="nip">

                            ${escapeHtml(
                                row.nip ||
                                '-'
                            )}

                        </div>

                    </td>


                    <td>

                        ${escapeHtml(
                            row.jabatan ||
                            '-'
                        )}

                    </td>


                    <td>

                        <span
                            class="batch-badge"
                        >

                            ${escapeHtml(
                                row.batch ||
                                '-'
                            )}

                        </span>

                    </td>


                    <td>

                        ${escapeHtml(
                            row.cabang ||
                            '-'
                        )}

                    </td>


                    <td>

                        <div
                            class="materi"
                        >

                            ${escapeHtml(
                                row.materi ||
                                '-'
                            )}

                        </div>

                    </td>


                    <td>

                        ${formatDate(
                            row.tanggal_daftar
                        )}

                    </td>


                    <td>


                        <select

                            class="
                                status-select
                                ${statusClass}
                            "

                            data-id="${id}"

                            data-old-value="${escapeHtml(
                                status
                            )}"

                            onchange="
                                updateStatus(this)
                            "
                        >


                            <option
                                value="Menunggu"
                                ${
                                    status ===
                                    'Menunggu'
                                        ? 'selected'
                                        : ''
                                }
                            >
                                Menunggu
                            </option>


                            <option
                                value="Disetujui"
                                ${
                                    status ===
                                    'Disetujui'
                                        ? 'selected'
                                        : ''
                                }
                            >
                                Disetujui
                            </option>


                            <option
                                value="Ditolak"
                                ${
                                    status ===
                                    'Ditolak'
                                        ? 'selected'
                                        : ''
                                }
                            >
                                Ditolak
                            </option>


                        </select>


                    </td>


                </tr>

            `;

        }
    );


    tbody.innerHTML =
        html;

}


/* ==========================================================
   LOAD DATA
========================================================== */

async function loadTrainingData() {

    const search =
        document
            .getElementById(
                'filterSearch'
            )
            .value
            .trim();


    const tanggal =
        document
            .getElementById(
                'filterTanggal'
            )
            .value;


    const materi =
        document
            .getElementById(
                'filterMateri'
            )
            .value
            .trim();


    const status =
        document
            .getElementById(
                'filterStatus'
            )
            .value;


    const params =
        new URLSearchParams();


    params.append(
        'search',
        search
    );


    params.append(
        'tanggal',
        tanggal
    );


    params.append(
        'materi',
        materi
    );


    params.append(
        'status',
        status
    );


    params.append(
        '_',
        Date.now()
    );


    const tbody =
        document.getElementById(
            'trainingTableBody'
        );


    tbody.innerHTML = `

        <tr>

            <td colspan="8">

                <div class="loading-box">

                    <div
                        class="loading-spinner"
                    ></div>

                    Memuat data...

                </div>

            </td>

        </tr>

    `;


    try {


        const response =
            await fetch(
                'admin_data.php?' +
                params.toString(),
                {

                    method:
                        'GET',

                    cache:
                        'no-store',

                    headers: {

                        'Accept':
                            'application/json'

                    }

                }
            );


        if (!response.ok) {

            throw new Error(
                'HTTP Error ' +
                response.status
            );

        }


        const data =
            await response.json();


        if (!data.success) {

            throw new Error(
                data.message ||
                'Gagal mengambil data.'
            );

        }


        updateStatistics(
            data.stats || {}
        );


        renderTrainingData(
            data.data || []
        );


    } catch (error) {


        console.error(
            'LOAD DATA ERROR:',
            error
        );


        tbody.innerHTML = `

            <tr>

                <td colspan="8">

                    <div class="empty-box">

                        <div
                            class="empty-icon"
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-triangle-exclamation
                                "
                            ></i>

                        </div>


                        Gagal mengambil data.


                        <br><br>


                        ${escapeHtml(
                            error.message ||
                            'Terjadi kesalahan.'
                        )}

                    </div>

                </td>

            </tr>

        `;


        showToast(
            error.message ||
            'Gagal mengambil data.',
            'error'
        );

    }

}


/* ==========================================================
   UPDATE STATUS
========================================================== */

async function updateStatus(
    selectElement
) {


    const id =
        selectElement.dataset.id;


    const status =
        selectElement.value;


    const oldValue =
        selectElement.dataset.oldValue ||
        'Menunggu';


    /* ======================================================
       VALIDASI ID
    ====================================================== */

    if (
        !id ||
        id === '0' ||
        id === 'NaN'
    ) {


        showToast(
            'ID request tidak ditemukan.',
            'error'
        );


        selectElement.value =
            oldValue;


        return;

    }


    /* ======================================================
       PESAN KONFIRMASI
    ====================================================== */

    let message =
        'Ubah status request ini?';


    if (
        status ===
        'Menunggu'
    ) {

        message =
            'Ubah status menjadi Menunggu?';

    }


    else if (
        status ===
        'Disetujui'
    ) {

        message =
            'Setujui request training ini?';

    }


    else if (
        status ===
        'Ditolak'
    ) {

        message =
            'Tolak request training ini?';

    }


    /* ======================================================
       KONFIRMASI
    ====================================================== */

    if (
        !confirm(message)
    ) {

        selectElement.value =
            oldValue;


        return;

    }


    /* ======================================================
       DISABLE
    ====================================================== */

    selectElement.disabled =
        true;


    /* ======================================================
       FORM DATA
    ====================================================== */

    const formData =
        new FormData();


    formData.append(
        'id',
        String(id)
    );


    formData.append(
        'status',
        status
    );


    console.log(
        'UPDATE STATUS:',
        {
            id: id,
            status: status
        }
    );


    try {


        /* ==================================================
           PENTING:
           FILE YANG DIPANGGIL ADALAH update_status.php
        ================================================== */

        const response =
            await fetch(
                'update_status.php',
                {

                    method:
                        'POST',

                    body:
                        formData,

                    cache:
                        'no-store',

                    headers: {

                        'Accept':
                            'application/json'

                    }

                }
            );


        /* ==================================================
           BACA RESPONSE SEBAGAI TEXT DULU
        ================================================== */

        const responseText =
            await response.text();


        console.log(
            'STATUS HTTP:',
            response.status
        );


        console.log(
            'RESPONSE SERVER:',
            responseText
        );


        /* ==================================================
           PARSE JSON
        ================================================== */

        let data;


        try {

            data =
                JSON.parse(
                    responseText
                );

        } catch (
            jsonError
        ) {

            throw new Error(
                'Response server bukan JSON. ' +
                'HTTP ' +
                response.status +
                '. ' +
                responseText.substring(
                    0,
                    500
                )
            );

        }


        /* ==================================================
           CEK HTTP
        ================================================== */

        if (!response.ok) {

            throw new Error(
                data.message ||
                data.error ||
                'HTTP Error ' +
                response.status
            );

        }


        /* ==================================================
           CEK SUCCESS
        ================================================== */

        if (
            !data.success
        ) {

            throw new Error(
                data.message ||
                data.error ||
                'Gagal memperbarui status.'
            );

        }


        /* ==================================================
           UPDATE UI
        ================================================== */

        selectElement.dataset.oldValue =
            status;


        selectElement.classList.remove(

            'status-menunggu',

            'status-disetujui',

            'status-ditolak'

        );


        selectElement.classList.add(
            getStatusClass(
                status
            )
        );


        /* ==================================================
           TOAST SUCCESS
        ================================================== */

        showToast(
            data.message ||
            'Status berhasil diperbarui.',
            'success'
        );


        /* ==================================================
           REFRESH DATA
        ================================================== */

        await loadTrainingData();


    } catch (
        error
    ) {


        console.error(
            'UPDATE STATUS ERROR:',
            error
        );


        /* ==================================================
           KEMBALIKAN STATUS
        ================================================== */

        selectElement.value =
            oldValue;


        selectElement.classList.remove(

            'status-menunggu',

            'status-disetujui',

            'status-ditolak'

        );


        selectElement.classList.add(
            getStatusClass(
                oldValue
            )
        );


        /* ==================================================
           TAMPILKAN ERROR ASLI
        ================================================== */

        showToast(
            error.message ||
            'Gagal memperbarui status.',
            'error'
        );


    } finally {


        selectElement.disabled =
            false;

    }

}


/* ==========================================================
   RESET FILTER
========================================================== */

function resetFilter() {


    document.getElementById(
        'filterSearch'
    ).value = '';


    document.getElementById(
        'filterTanggal'
    ).value = '';


    document.getElementById(
        'filterMateri'
    ).value = '';


    document.getElementById(
        'filterStatus'
    ).value = '';


    loadTrainingData();

}


/* ==========================================================
   EVENT SEARCH
========================================================== */

document
    .getElementById(
        'filterSearch'
    )
    .addEventListener(
        'input',
        function () {


            clearTimeout(
                searchTimer
            );


            searchTimer =
                setTimeout(
                    loadTrainingData,
                    300
                );

        }
    );


/* ==========================================================
   EVENT TANGGAL
========================================================== */

document
    .getElementById(
        'filterTanggal'
    )
    .addEventListener(
        'change',
        loadTrainingData
    );


/* ==========================================================
   EVENT MATERI
========================================================== */

document
    .getElementById(
        'filterMateri'
    )
    .addEventListener(
        'input',
        function () {


            clearTimeout(
                searchTimer
            );


            searchTimer =
                setTimeout(
                    loadTrainingData,
                    300
                );

        }
    );


/* ==========================================================
   EVENT STATUS FILTER
========================================================== */

document
    .getElementById(
        'filterStatus'
    )
    .addEventListener(
        'change',
        loadTrainingData
    );




/* ==========================================================
   LOAD AWAL
========================================================== */

document.addEventListener(
    'DOMContentLoaded',
    function () {

        loadTrainingData();

    }
);

</script>


</body>

</html>