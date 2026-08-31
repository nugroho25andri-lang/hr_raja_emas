<?php
require_once 'config.php';

/*
|--------------------------------------------------------------------------
| Ambil materi aktif dari database
|--------------------------------------------------------------------------
| Tabel yang digunakan:
| materi_training
| - id
| - nama_materi
| - deskripsi
| - status
| - urutan
*/
try {
    $stmtMateri = $pdo->query("
        SELECT
            id,
            nama_materi,
            deskripsi
        FROM materi_training
        WHERE status = 'Aktif'
        ORDER BY urutan ASC, nama_materi ASC
    ");

    $materiList = $stmtMateri->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    $materiList = [];
    $materiError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"
    >

    <meta name="theme-color" content="#421a40">

    <title>Training Malam | Raja Emas Indonesia</title>

    <link
        rel="preconnect"
        href="https://cdn.jsdelivr.net"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        :root {
            --rei-purple: #421a40;
            --rei-purple-dark: #321331;
            --rei-purple-light: #f5eef5;
            --rei-purple-soft: #faf7fa;
            --rei-gold: #c9a227;
            --text-dark: #292329;
            --text-muted: #77727a;
            --border: #e4dfe4;
            --success: #198754;
        }


        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }


        html,
        body {
            margin: 0;
            padding: 0;
            min-height: 100%;
        }


        body {
            min-height: 100vh;

            background:
                linear-gradient(
                    135deg,
                    #f8f5f8 0%,
                    #ffffff 50%,
                    #f5eef4 100%
                );

            font-family:
                -apple-system,
                BlinkMacSystemFont,
                "Segoe UI",
                Roboto,
                Arial,
                sans-serif;

            color: var(--text-dark);

            padding: 20px 15px;
        }


        /* ==================================================
           MAIN
        ================================================== */

        .page-wrapper {
            width: 100%;
            max-width: 620px;
            margin: 0 auto;
        }


        .training-card {
            width: 100%;

            background: #ffffff;

            border-radius: 22px;

            overflow: hidden;

            border: 1px solid rgba(66, 26, 64, .08);

            box-shadow:
                0 15px 45px rgba(66, 26, 64, .12);
        }


        /* ==================================================
           HEADER
        ================================================== */

        .header {
            position: relative;

            text-align: center;

            background: var(--rei-purple);

            padding: 28px 22px 30px;
        }


        .header::after {
            content: "";

            position: absolute;

            bottom: 0;
            left: 50%;

            transform: translateX(-50%);

            width: 80px;
            height: 3px;

            background: var(--rei-gold);

            border-radius: 20px;
        }


        .logo {
            display: block;

            width: 120px;
            height: 80px;

            object-fit: contain;

            background: transparent;

            border: 0;

            border-radius: 0;

            padding: 0;

            margin: 0 auto 13px;

            box-shadow: none;
        }


        .header h1 {
            margin: 0 0 5px;

            color: #ffffff;

            font-size: 23px;

            line-height: 1.25;

            font-weight: 700;

            letter-spacing: .2px;
        }


        .header p {
            margin: 0;

            color: rgba(255,255,255,.78);

            font-size: 13px;

            line-height: 1.4;
        }


        /* ==================================================
           CONTENT
        ================================================== */

        .content {
            padding: 28px;
        }


        .section-title {
            margin-bottom: 9px;

            color: var(--rei-purple);

            font-size: 14px;

            line-height: 1.4;

            font-weight: 700;
        }


        .required {
            color: #b42318;
        }


        /* ==================================================
           SEARCH
        ================================================== */

        .search-wrapper {
            position: relative;
        }


        .form-control,
        .form-select {
            width: 100%;

            min-height: 52px;

            border: 1px solid var(--border);

            border-radius: 12px;

            background: #ffffff;

            color: var(--text-dark);

            font-size: 15px;

            box-shadow: none;

            outline: none;

            transition:
                border-color .2s ease,
                box-shadow .2s ease;
        }


        .form-control {
            padding:
                13px 16px;
        }


        .form-select {
            padding:
                10px 42px 10px 16px;
        }


        .form-control::placeholder {
            color: #aaa4ab;
        }


        .form-control:focus,
        .form-select:focus {
            border-color: var(--rei-purple);

            box-shadow:
                0 0 0 3px rgba(66,26,64,.10);
        }


        /* ==================================================
           SEARCH RESULT
        ================================================== */

        #hasilPencarian {
            position: absolute;

            top: calc(100% + 6px);

            left: 0;
            right: 0;

            z-index: 9999;

            display: none;

            max-height: 290px;

            overflow-y: auto;

            background: #ffffff;

            border: 1px solid var(--border);

            border-radius: 13px;

            box-shadow:
                0 12px 30px rgba(0,0,0,.14);
        }


        .hasil-item {
            padding: 13px 15px;

            border-bottom:
                1px solid #f0edf0;

            cursor: pointer;

            transition:
                background .15s ease;
        }


        .hasil-item:last-child {
            border-bottom: 0;
        }


        .hasil-item:hover,
        .hasil-item:active {
            background: var(--rei-purple-light);
        }


        .hasil-item strong {
            display: block;

            margin-bottom: 3px;

            color: var(--rei-purple);

            font-size: 14px;

            line-height: 1.4;
        }


        .hasil-item small {
            display: block;

            color: var(--text-muted);

            font-size: 11px;

            line-height: 1.5;
        }


        .loading,
        .empty {
            padding: 16px;

            text-align: center;

            color: var(--text-muted);

            font-size: 13px;
        }


        /* ==================================================
           DATA PESERTA
        ================================================== */

        .data-peserta {
            display: none;

            margin-top: 16px;

            padding: 17px;

            background: var(--rei-purple-light);

            border: 1px solid rgba(66,26,64,.08);

            border-radius: 14px;
        }


        .data-header {
            display: flex;

            align-items: center;

            gap: 8px;

            margin-bottom: 10px;

            color: var(--rei-purple);

            font-size: 13px;

            font-weight: 700;
        }


        .data-header-dot {
            width: 8px;
            height: 8px;

            flex: 0 0 8px;

            border-radius: 50%;

            background: var(--rei-gold);
        }


        .data-row {
            display: flex;

            justify-content: space-between;

            align-items: flex-start;

            gap: 15px;

            padding: 7px 0;

            border-bottom:
                1px solid rgba(66,26,64,.08);
        }


        .data-row:first-of-type {
            padding-top: 0;
        }


        .data-row:last-child {
            padding-bottom: 0;

            border-bottom: 0;
        }


        .data-label {
            flex-shrink: 0;

            color: var(--text-muted);

            font-size: 12px;

            line-height: 1.5;
        }


        .data-value {
            max-width: 68%;

            color: var(--rei-purple);

            font-size: 12px;

            line-height: 1.5;

            font-weight: 600;

            text-align: right;

            word-break: break-word;
        }


        /* ==================================================
           MATERI
        ================================================== */

        #formMateri {
            display: none;

            margin-top: 25px;
        }


        .materi-info {
            margin-top: 9px;

            color: var(--text-muted);

            font-size: 11px;

            line-height: 1.5;
        }


        .materi-loading {
            color: var(--text-muted);
        }


        .materi-error {
            margin-top: 10px;

            padding: 11px 13px;

            color: #842029;

            background: #f8d7da;

            border: 1px solid #f1aeb5;

            border-radius: 10px;

            font-size: 12px;
        }


        /* ==================================================
           BUTTON
        ================================================== */

        .btn-daftar {
            width: 100%;

            min-height: 54px;

            margin-top: 18px;

            padding: 12px 18px;

            border: 0;

            border-radius: 12px;

            background: var(--rei-purple);

            color: #ffffff;

            font-size: 13px;

            font-weight: 700;

            letter-spacing: .25px;

            transition:
                background .2s ease,
                transform .2s ease,
                box-shadow .2s ease;
        }


        .btn-daftar:hover {
            background: var(--rei-purple-dark);

            color: #ffffff;

            transform: translateY(-1px);

            box-shadow:
                0 8px 20px rgba(66,26,64,.20);
        }


        .btn-daftar:active {
            transform: translateY(0);
        }


        .btn-daftar:disabled {
            opacity: .65;

            cursor: not-allowed;

            transform: none;

            box-shadow: none;
        }


        /* ==================================================
           MESSAGE
        ================================================== */

        #pesan {
            margin-top: 14px;
        }


        .alert {
            margin-bottom: 0;

            padding: 12px 14px;

            border-radius: 12px;

            font-size: 12px;

            line-height: 1.6;
        }


        /* ==================================================
           FOOTER
        ================================================== */

        .footer {
            padding:
                0 20px 24px;

            color: #999;

            font-size: 10px;

            line-height: 1.6;

            text-align: center;
        }


        /* ==================================================
           MOBILE
        ================================================== */

        @media (max-width: 576px) {

            body {
                padding: 10px;

                background:
                    #f7f4f7;
            }


            .training-card {
                border-radius: 18px;

                box-shadow:
                    0 8px 25px rgba(66,26,64,.10);
            }


            .header {
                padding:
                    24px 18px 27px;
            }


            .logo {
                width: 110px;
                height: 70px;

                margin-bottom: 10px;
            }


            .header h1 {
                font-size: 20px;
            }


            .header p {
                font-size: 12px;
            }


            .content {
                padding:
                    22px 18px;
            }


            .form-control,
            .form-select {
                min-height: 50px;

                font-size: 14px;
            }


            .data-peserta {
                padding: 15px;
            }


            .data-row {
                gap: 10px;
            }


            .data-label,
            .data-value {
                font-size: 12px;
            }


            .data-value {
                max-width: 65%;
            }


            .btn-daftar {
                min-height: 52px;
            }

        }


        /* ==================================================
           SMALL PHONE
        ================================================== */

        @media (max-width: 360px) {

            body {
                padding: 7px;
            }


            .header {
                padding:
                    22px 14px 25px;
            }


            .logo {
                width: 100px;
                height: 64px;
            }


            .header h1 {
                font-size: 18px;
            }


            .content {
                padding:
                    18px 14px;
            }


            .data-peserta {
                padding: 13px;
            }

        }

    </style>

</head>


<body>

<div class="page-wrapper">

    <div class="training-card">


        <!-- ==================================================
             HEADER
        ================================================== -->

        <div class="header">

            <img
                src="https://reitraining.click/lgo-tra.png"
                alt="Raja Emas Indonesia"
                class="logo"
            >

            <h1>
                TRAINING MALAM
            </h1>

            <p>
                Raja Emas Indonesia
            </p>

        </div>


        <!-- ==================================================
             CONTENT
        ================================================== -->

        <div class="content">


            <!-- ==================================================
                 CARI PESERTA
            ================================================== -->

            <div class="section-title">
                Cari Nama Peserta
                <span class="required">*</span>
            </div>


            <div class="search-wrapper">

                <input
                    type="text"
                    id="inputNama"
                    class="form-control"
                    placeholder="Ketik nama peserta..."
                    autocomplete="off"
                    inputmode="text"
                >

                <div id="hasilPencarian"></div>

            </div>


            <!-- ==================================================
                 DATA PESERTA
            ================================================== -->

            <div
                id="dataPeserta"
                class="data-peserta"
            >

                <div class="data-header">

                    <span class="data-header-dot"></span>

                    Data Peserta

                </div>


                <div class="data-row">

                    <span class="data-label">
                        Nama
                    </span>

                    <span
                        class="data-value"
                        id="namaPeserta"
                    >-</span>

                </div>


                <div class="data-row">

                    <span class="data-label">
                        NIP
                    </span>

                    <span
                        class="data-value"
                        id="nipPeserta"
                    >-</span>

                </div>


                <div class="data-row">

                    <span class="data-label">
                        Jabatan
                    </span>

                    <span
                        class="data-value"
                        id="jabatanPeserta"
                    >-</span>

                </div>


                <div class="data-row">

                    <span class="data-label">
                        Batch
                    </span>

                    <span
                        class="data-value"
                        id="batchPeserta"
                    >-</span>

                </div>


                <div class="data-row">

                    <span class="data-label">
                        Cabang
                    </span>

                    <span
                        class="data-value"
                        id="cabangPeserta"
                    >-</span>

                </div>

            </div>


            <!-- ==================================================
                 PILIH MATERI
            ================================================== -->

            <div id="formMateri">

                <div class="section-title">

                    Materi yang Ingin Dipelajari
                    <span class="required">*</span>

                </div>


                <select
                    id="materi"
                    class="form-select"
                >

                    <option value="">
                        Pilih materi...
                    </option>

                    <?php if (!empty($materiList)): ?>

                        <?php foreach ($materiList as $materi): ?>

                            <option
                                value="<?= htmlspecialchars((string)$materi['id'], ENT_QUOTES, 'UTF-8') ?>"
                                data-deskripsi="<?= htmlspecialchars((string)($materi['deskripsi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <?= htmlspecialchars($materi['nama_materi'], ENT_QUOTES, 'UTF-8') ?>
                            </option>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </select>


                <?php if (empty($materiList)): ?>

                    <div class="materi-error">

                        Materi training belum tersedia.
                        Silakan tambahkan materi terlebih dahulu
                        pada tabel <strong>materi_training</strong>.

                    </div>

                <?php else: ?>

                    <div
                        id="deskripsiMateri"
                        class="materi-info"
                    ></div>

                <?php endif; ?>


                <button
                    type="button"
                    id="btnDaftar"
                    class="btn btn-daftar"
                    <?= empty($materiList) ? 'disabled' : '' ?>
                >
                    DAFTAR TRAINING MALAM
                </button>

            </div>


            <!-- ==================================================
                 MESSAGE
            ================================================== -->

            <div id="pesan"></div>


        </div>


        <!-- ==================================================
             FOOTER
        ================================================== -->

        <div class="footer">

            Training &amp; Development
            <br>

            Raja Emas Indonesia

        </div>


    </div>

</div>


<script>

'use strict';


/* ==========================================================
   STATE
========================================================== */

let pesertaTerpilih = null;

let timerPencarian = null;

let controllerPencarian = null;


/* ==========================================================
   ELEMENT
========================================================== */

const inputNama =
    document.getElementById('inputNama');

const hasilPencarian =
    document.getElementById('hasilPencarian');

const dataPeserta =
    document.getElementById('dataPeserta');

const formMateri =
    document.getElementById('formMateri');

const materiSelect =
    document.getElementById('materi');

const deskripsiMateri =
    document.getElementById('deskripsiMateri');

const btnDaftar =
    document.getElementById('btnDaftar');

const pesan =
    document.getElementById('pesan');


/* ==========================================================
   SEARCH PESERTA
========================================================== */

if (inputNama) {

    inputNama.addEventListener(
        'input',
        function () {

            clearTimeout(timerPencarian);


            if (controllerPencarian) {
                controllerPencarian.abort();
            }


            const keyword =
                this.value.trim();


            /*
             * Jika user mengetik ulang,
             * peserta sebelumnya harus dibatalkan.
             */

            pesertaTerpilih = null;

            hideDataPeserta();

            hideFormMateri();

            clearMessage();


            if (keyword.length < 2) {

                hideSearchResult();

                return;
            }


            showSearchResult(
                '<div class="loading">Mencari peserta...</div>'
            );


            timerPencarian =
                setTimeout(
                    function () {

                        cariPeserta(keyword);

                    },
                    250
                );

        }
    );

}


/* ==========================================================
   CARI PESERTA AJAX
========================================================== */

function cariPeserta(keyword) {

    controllerPencarian =
        new AbortController();


    const url =
        'cari_peserta.php?q=' +
        encodeURIComponent(keyword) +
        '&_=' +
        Date.now();


    fetch(
        url,
        {
            method: 'GET',
            cache: 'no-store',
            signal: controllerPencarian.signal
        }
    )

    .then(function (response) {

        if (!response.ok) {
            throw new Error(
                'HTTP ' + response.status
            );
        }

        return response.json();

    })

    .then(function (data) {

        /*
         * Endpoint cari_peserta.php saat ini
         * mengembalikan array peserta.
         */

        if (!Array.isArray(data)) {

            /*
             * Antisipasi jika endpoint mengembalikan:
             * {success:true,data:[...]}
             */

            if (
                data &&
                Array.isArray(data.data)
            ) {

                data = data.data;

            } else {

                throw new Error(
                    'Format data peserta tidak sesuai.'
                );

            }

        }


        hasilPencarian.innerHTML = '';


        if (data.length === 0) {

            showSearchResult(
                '<div class="empty">' +
                'Peserta tidak ditemukan' +
                '</div>'
            );

            return;
        }


        data.forEach(
            function (peserta) {

                const item =
                    document.createElement('div');


                item.className =
                    'hasil-item';


                const nama =
                    escapeHtml(
                        peserta.nama_peserta || '-'
                    );


                const nip =
                    escapeHtml(
                        peserta.nip || '-'
                    );


                const jabatan =
                    escapeHtml(
                        peserta.jabatan || ''
                    );


                const batch =
                    escapeHtml(
                        peserta.batch || ''
                    );


                let detail =
                    nip;


                if (jabatan) {

                    detail +=
                        ' • ' + jabatan;

                }


                if (batch) {

                    detail +=
                        ' • Batch ' + batch;

                }


                item.innerHTML = `

                    <strong>
                        ${nama}
                    </strong>

                    <small>
                        ${detail}
                    </small>

                `;


                item.addEventListener(
                    'click',
                    function () {

                        pilihPeserta(
                            peserta
                        );

                    }
                );


                hasilPencarian.appendChild(
                    item
                );

            }
        );


        hasilPencarian.style.display =
            'block';

    })

    .catch(function (error) {

        if (
            error.name ===
            'AbortError'
        ) {

            return;
        }


        console.error(
            'Pencarian peserta:',
            error
        );


        showSearchResult(
            '<div class="empty">' +
            'Gagal mengambil data peserta.' +
            '</div>'
        );

    });

}


/* ==========================================================
   PILIH PESERTA
========================================================== */

function pilihPeserta(peserta) {

    pesertaTerpilih =
        peserta;


    inputNama.value =
        peserta.nama_peserta || '';


    hideSearchResult();


    setText(
        'namaPeserta',
        peserta.nama_peserta || '-'
    );


    setText(
        'nipPeserta',
        peserta.nip || '-'
    );


    setText(
        'jabatanPeserta',
        peserta.jabatan || '-'
    );


    setText(
        'batchPeserta',
        peserta.batch || '-'
    );


    setText(
        'cabangPeserta',
        peserta.cabang || '-'
    );


    showDataPeserta();

    showFormMateri();

    clearMessage();


    if (materiSelect) {

        materiSelect.value = '';

    }


    if (deskripsiMateri) {

        deskripsiMateri.textContent = '';

    }


    /*
     * Scroll sedikit ke data peserta
     * jika dibuka dari HP.
     */

    if (
        window.innerWidth <= 576
    ) {

        setTimeout(
            function () {

                dataPeserta.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });

            },
            100
        );

    }

}


/* ==========================================================
   DESKRIPSI MATERI
========================================================== */

if (materiSelect) {

    materiSelect.addEventListener(
        'change',
        function () {

            const selected =
                this.options[
                    this.selectedIndex
                ];


            if (!deskripsiMateri) {
                return;
            }


            const deskripsi =
                selected.dataset.deskripsi || '';


            deskripsiMateri.textContent =
                deskripsi;

        }
    );

}


/* ==========================================================
   SIMPAN PENDAFTARAN
========================================================== */

if (btnDaftar) {

    btnDaftar.addEventListener(
        'click',
        function () {

            if (!pesertaTerpilih) {

                tampilPesan(
                    'Silakan pilih nama peserta terlebih dahulu.',
                    'danger'
                );

                return;
            }


            const materiId =
                materiSelect
                    ? materiSelect.value
                    : '';


            if (!materiId) {

                tampilPesan(
                    'Silakan pilih materi yang ingin dipelajari.',
                    'warning'
                );

                return;
            }


            const tombol =
                this;


            tombol.disabled =
                true;


            tombol.textContent =
                'MENYIMPAN...';


            const formData =
                new FormData();


            /*
             * Yang dikirim adalah ID materi,
             * bukan nama materi.
             */

            formData.append(
                'peserta_id',
                pesertaTerpilih.id
            );


            formData.append(
                'materi_id',
                materiId
            );


            fetch(
                'simpan_training_malam.php',
                {
                    method: 'POST',
                    body: formData,
                    cache: 'no-store'
                }
            )

            .then(function (response) {

                if (!response.ok) {

                    throw new Error(
                        'HTTP ' + response.status
                    );

                }

                return response.json();

            })

            .then(function (data) {

                if (data.success) {

                    const nama =
                        data.data &&
                        data.data.nama
                            ? data.data.nama
                            : pesertaTerpilih.nama_peserta;


                    const namaMateri =
                        data.data &&
                        data.data.materi
                            ? data.data.materi
                            : materiSelect.options[
                                materiSelect.selectedIndex
                              ].text;


                    tampilPesan(
                        `
                        <strong>
                            Pendaftaran berhasil.
                        </strong>
                        <br>
                        ${escapeHtml(nama)}
                        <br>
                        Materi:
                        ${escapeHtml(namaMateri)}
                        `,
                        'success'
                    );


                    materiSelect.value =
                        '';


                    if (deskripsiMateri) {

                        deskripsiMateri.textContent =
                            '';

                    }

                } else {

                    tampilPesan(
                        data.message ||
                        'Pendaftaran gagal.',
                        'danger'
                    );

                }

            })

            .catch(function (error) {

                console.error(
                    'Simpan training malam:',
                    error
                );


                tampilPesan(
                    'Terjadi kesalahan saat menyimpan data.',
                    'danger'
                );

            })

            .finally(function () {

                tombol.disabled =
                    false;


                tombol.textContent =
                    'DAFTAR TRAINING MALAM';

            });

        }
    );

}


/* ==========================================================
   HELPER
========================================================== */

function setText(
    id,
    value
) {

    const element =
        document.getElementById(id);


    if (element) {

        element.textContent =
            value;

    }

}


function showDataPeserta() {

    if (dataPeserta) {

        dataPeserta.style.display =
            'block';

    }

}


function hideDataPeserta() {

    if (dataPeserta) {

        dataPeserta.style.display =
            'none';

    }

}


function showFormMateri() {

    if (formMateri) {

        formMateri.style.display =
            'block';

    }

}


function hideFormMateri() {

    if (formMateri) {

        formMateri.style.display =
            'none';

    }

}


function showSearchResult(
    html
) {

    if (!hasilPencarian) {
        return;
    }


    hasilPencarian.innerHTML =
        html;


    hasilPencarian.style.display =
        'block';

}


function hideSearchResult() {

    if (hasilPencarian) {

        hasilPencarian.style.display =
            'none';

    }

}


function tampilPesan(
    text,
    type
) {

    if (!pesan) {
        return;
    }


    pesan.innerHTML = `

        <div
            class="alert alert-${type}"
            role="alert"
        >
            ${text}
        </div>

    `;

}


function clearMessage() {

    if (pesan) {

        pesan.innerHTML =
            '';

    }

}


function escapeHtml(text) {

    const div =
        document.createElement('div');


    div.textContent =
        text ?? '';


    return div.innerHTML;

}


/* ==========================================================
   KLIK DI LUAR HASIL PENCARIAN
========================================================== */

document.addEventListener(
    'click',
    function (event) {

        if (
            !event.target.closest(
                '.search-wrapper'
            )
        ) {

            hideSearchResult();

        }

    }
);


/* ==========================================================
   ESCAPE UNTUK TUTUP HASIL PENCARIAN
========================================================== */

document.addEventListener(
    'keydown',
    function (event) {

        if (
            event.key === 'Escape'
        ) {

            hideSearchResult();

        }

    }
);

</script>

</body>

</html>
