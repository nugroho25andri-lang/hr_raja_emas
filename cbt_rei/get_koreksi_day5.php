<?php
require_once 'config.php';


// =========================================================
// HELPER
// =========================================================

function h($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// =========================================================
// FORMAT NILAI
// =========================================================

function formatNilai($value)
{
    if (
        $value === null ||
        $value === ''
    ) {
        return '';
    }

    $value = (float)$value;

    if ($value == floor($value)) {
        return (string)(int)$value;
    }

    return number_format(
        $value,
        2,
        '.',
        ''
    );
}


// =========================================================
// PARAMETER
// =========================================================
//
// Bisa dipanggil:
//
// get_koreksi_day5.php?nip=12345
//
// atau:
//
// get_koreksi_day5.php?id_peserta=66
//
// =========================================================

$nip = isset($_GET['nip'])
    ? trim((string)$_GET['nip'])
    : '';

$idPeserta = isset($_GET['id_peserta'])
    ? (int)$_GET['id_peserta']
    : 0;


// =========================================================
// VALIDASI IDENTITAS
// =========================================================

if (
    $nip === '' &&
    $idPeserta <= 0
) {

    echo "

    <div class='alert alert-danger'>

        <strong>Data tidak lengkap.</strong>

        <br>

        Parameter
        <strong>nip</strong>
        atau
        <strong>id_peserta</strong>
        tidak ditemukan.

    </div>

    ";

    exit;
}


// =========================================================
// AMBIL ID PESERTA BERDASARKAN NIP
// =========================================================

if (
    $idPeserta <= 0 &&
    $nip !== ''
) {

    $sqlPeserta = "

        SELECT
            id,
            nip,
            nama_peserta

        FROM peserta

        WHERE nip = ?

        LIMIT 1

    ";


    $stmtPeserta =
        $conn->prepare(
            $sqlPeserta
        );


    if (!$stmtPeserta) {

        echo "

        <div class='alert alert-danger'>

            <strong>
                Query peserta gagal.
            </strong>

            <br>

            " .
            h($conn->error) .
            "

        </div>

        ";

        exit;
    }


    $stmtPeserta->bind_param(
        "s",
        $nip
    );


    if (!$stmtPeserta->execute()) {

        echo "

        <div class='alert alert-danger'>

            <strong>
                Gagal mengambil data peserta.
            </strong>

            <br>

            " .
            h($stmtPeserta->error) .
            "

        </div>

        ";

        exit;
    }


    $resultPeserta =
        $stmtPeserta->get_result();


    $peserta =
        $resultPeserta->fetch_assoc();


    if (!$peserta) {

        echo "

        <div class='alert alert-warning'>

            Peserta dengan NIP

            <strong>
                " .
                h($nip) .
                "
            </strong>

            tidak ditemukan.

        </div>

        ";

        exit;
    }


    $idPeserta =
        (int)$peserta['id'];
}


// =========================================================
// JIKA ID PESERTA DIBERIKAN LANGSUNG
// =========================================================

if ($idPeserta > 0) {

    $sqlPesertaById = "

        SELECT
            id,
            nip,
            nama_peserta

        FROM peserta

        WHERE id = ?

        LIMIT 1

    ";


    $stmtPesertaId =
        $conn->prepare(
            $sqlPesertaById
        );


    if (!$stmtPesertaId) {

        echo "

        <div class='alert alert-danger'>

            <strong>
                Query peserta gagal.
            </strong>

            <br>

            " .
            h($conn->error) .
            "

        </div>

        ";

        exit;
    }


    $stmtPesertaId->bind_param(
        "i",
        $idPeserta
    );


    $stmtPesertaId->execute();


    $resultPesertaId =
        $stmtPesertaId->get_result();


    $peserta =
        $resultPesertaId->fetch_assoc();


    if (!$peserta) {

        echo "

        <div class='alert alert-warning'>

            Data peserta tidak ditemukan.

            <br>

            ID Peserta:
            <strong>
                " .
                h($idPeserta) .
                "
            </strong>

        </div>

        ";

        exit;
    }


    $nip =
        trim(
            (string)(
                $peserta['nip']
                ?? ''
            )
        );
}


// =========================================================
// DATABASE NAME
// =========================================================

$resultDb =
    $conn->query(
        "SELECT DATABASE() AS db_name"
    );


if (!$resultDb) {

    echo "

    <div class='alert alert-danger'>

        Tidak dapat mengetahui database aktif.

        <br>

        " .
        h($conn->error) .
        "

    </div>

    ";

    exit;
}


$dbRow =
    $resultDb->fetch_assoc();


$dbName =
    $dbRow['db_name']
    ?? '';


if ($dbName === '') {

    echo "

    <div class='alert alert-danger'>

        Database aktif tidak ditemukan.

    </div>

    ";

    exit;
}


// =========================================================
// KOLOM YANG WAJIB ADA PADA TABEL DAY 5
// =========================================================

$requiredColumns = [

    'id_peserta',

    'smiling_voice',
    'smiling_voice_catatan',

    'intonasi',
    'intonasi_catatan',

    'artikulasi',
    'artikulasi_catatan',

    'senyum_eye_contact',
    'senyum_eye_contact_catatan',

    'body_language',
    'body_language_catatan',

    'penyambutan_customer',
    'penyambutan_customer_catatan',

    'menanyakan_kepemilikan',
    'menanyakan_kepemilikan_catatan',

    'identitas_usia',
    'identitas_usia_catatan',

    'rekening_pribadi',
    'rekening_pribadi_catatan',

    'pengecekan_barang',
    'pengecekan_barang_catatan',

    'pembuatan_invoice',
    'pembuatan_invoice_catatan',

    'surat_pernyataan',
    'surat_pernyataan_catatan',

    'penandatanganan_dokumen',
    'penandatanganan_dokumen_catatan',

    'payment',
    'payment_catatan',

    'closing',
    'closing_catatan',

    'total_nilai',
    'nilai_akhir'

];


// =========================================================
// CARI TABEL DAY 5 OTOMATIS
// =========================================================
//
// Jadi tidak perlu:
// FROM penilaian_trainer
//
// Script akan mencari tabel yang memiliki
// kolom-kolom di atas.
//
// =========================================================

$sqlTables = "

    SELECT
        TABLE_NAME,
        COUNT(*) AS jumlah_kolom

    FROM information_schema.COLUMNS

    WHERE TABLE_SCHEMA = ?

      AND COLUMN_NAME IN (
        '" .
        implode(
            "','",
            $requiredColumns
        ) .
        "'
      )

    GROUP BY TABLE_NAME

    ORDER BY jumlah_kolom DESC

";


$stmtTables =
    $conn->prepare(
        $sqlTables
    );


if (!$stmtTables) {

    echo "

    <div class='alert alert-danger'>

        <strong>
            Gagal mencari tabel Day 5.
        </strong>

        <br>

        " .
        h($conn->error) .
        "

    </div>

    ";

    exit;
}


$stmtTables->bind_param(
    "s",
    $dbName
);


$stmtTables->execute();


$resultTables =
    $stmtTables->get_result();


$tabelDay5 =
    '';


while (
    $tableRow =
    $resultTables->fetch_assoc()
) {

    $jumlahKolom =
        (int)(
            $tableRow['jumlah_kolom']
            ?? 0
        );


    if (
        $jumlahKolom >= count($requiredColumns)
    ) {

        $tabelDay5 =
            $tableRow['TABLE_NAME'];

        break;
    }
}


// =========================================================
// TABEL TIDAK DITEMUKAN
// =========================================================

if ($tabelDay5 === '') {

    echo "

    <div class='alert alert-danger'>

        <strong>
            Tabel penilaian Day 5 tidak ditemukan.
        </strong>

        <br><br>

        Sistem mencari tabel yang memiliki
        struktur kolom Day 5 seperti:

        <br><br>

        <code>
            id_peserta,
            smiling_voice,
            intonasi,
            artikulasi,
            senyum_eye_contact,
            body_language,
            penyambutan_customer,
            menanyakan_kepemilikan,
            identitas_usia,
            rekening_pribadi,
            pengecekan_barang,
            pembuatan_invoice,
            surat_pernyataan,
            penandatanganan_dokumen,
            payment,
            closing,
            total_nilai,
            nilai_akhir
        </code>

        <br><br>

        <strong>
            Database:
        </strong>

        " .
        h($dbName) .
        "

    </div>

    ";

    exit;
}


// =========================================================
// ESCAPE TABLE NAME
// =========================================================

$tabelDay5Safe =
    '`' .
    str_replace(
        '`',
        '``',
        $tabelDay5
    ) .
    '`';


// =========================================================
// AMBIL PENILAIAN DAY 5
// =========================================================

$sqlDay5 = "

    SELECT *

    FROM {$tabelDay5Safe}

    WHERE id_peserta = ?

    ORDER BY id DESC

    LIMIT 1

";


$stmtDay5 =
    $conn->prepare(
        $sqlDay5
    );


if (!$stmtDay5) {

    echo "

    <div class='alert alert-danger'>

        <strong>
            Query penilaian Day 5 gagal.
        </strong>

        <br>

        Tabel:
        <strong>
            " .
            h($tabelDay5) .
            "
        </strong>

        <br><br>

        " .
        h($conn->error) .
        "

    </div>

    ";

    exit;
}


$stmtDay5->bind_param(
    "i",
    $idPeserta
);


if (!$stmtDay5->execute()) {

    echo "

    <div class='alert alert-danger'>

        <strong>
            Gagal mengambil penilaian Day 5.
        </strong>

        <br>

        " .
        h($stmtDay5->error) .
        "

    </div>

    ";

    exit;
}


$resultDay5 =
    $stmtDay5->get_result();


$dataDay5 =
    $resultDay5->fetch_assoc();



    
// =========================================================
// DATA NILAI
// =========================================================

function nilaiDay5($data, $field)
{
    if (
        !is_array($data) ||
        !array_key_exists(
            $field,
            $data
        )
    ) {
        return 0;
    }


    $value =
        $data[$field];


    if (
        $value === null ||
        $value === ''
    ) {
        return 0;
    }


    $value =
        (float)$value;


    if ($value < 0) {
        return 0;
    }


    if ($value > 5) {
        return 5;
    }


    return $value;
}


function catatanDay5($data, $field)
{
    if (
        !is_array($data)
    ) {
        return '';
    }


    return trim(
        (string)(
            $data[$field]
            ?? ''
        )
    );
}


// =========================================================
// SERVICE EXCELLENT
// =========================================================

$serviceExcellent = [

    [
        'field'   => 'smiling_voice',
        'catatan' => 'smiling_voice_catatan',
        'label'   => 'Smiling Voice'
    ],

    [
        'field'   => 'intonasi',
        'catatan' => 'intonasi_catatan',
        'label'   => 'Intonasi'
    ],

    [
        'field'   => 'artikulasi',
        'catatan' => 'artikulasi_catatan',
        'label'   => 'Artikulasi'
    ],

    [
        'field'   => 'senyum_eye_contact',
        'catatan' => 'senyum_eye_contact_catatan',
        'label'   => 'Senyum & Eye Contact'
    ],

    [
        'field'   => 'body_language',
        'catatan' => 'body_language_catatan',
        'label'   => 'Body Language'
    ]

];


// =========================================================
// ALUR TRANSAKSI
// =========================================================

$alurTransaksi = [

    [
        'field'   => 'penyambutan_customer',
        'catatan' => 'penyambutan_customer_catatan',
        'label'   => 'Penyambutan Customer'
    ],

    [
        'field'   => 'menanyakan_kepemilikan',
        'catatan' => 'menanyakan_kepemilikan_catatan',
        'label'   => 'Menanyakan Kepemilikan'
    ],

    [
        'field'   => 'identitas_usia',
        'catatan' => 'identitas_usia_catatan',
        'label'   => 'Menanyakan identitas dan memastikan usia'
    ],

    [
        'field'   => 'rekening_pribadi',
        'catatan' => 'rekening_pribadi_catatan',
        'label'   => 'Memastikan memiliki rekening pribadi'
    ],

    [
        'field'   => 'pengecekan_barang',
        'catatan' => 'pengecekan_barang_catatan',
        'label'   => 'Pengecekan Barang'
    ],

    [
        'field'   => 'pembuatan_invoice',
        'catatan' => 'pembuatan_invoice_catatan',
        'label'   => 'Pembuatan Invoice'
    ],

    [
        'field'   => 'surat_pernyataan',
        'catatan' => 'surat_pernyataan_catatan',
        'label'   => 'Pembuatan surat pernyataan'
    ],

    [
        'field'   => 'penandatanganan_dokumen',
        'catatan' => 'penandatanganan_dokumen_catatan',
        'label'   => 'Penandatanganan Dokumen'
    ],

    [
        'field'   => 'payment',
        'catatan' => 'payment_catatan',
        'label'   => 'Payment'
    ],

    [
        'field'   => 'closing',
        'catatan' => 'closing_catatan',
        'label'   => 'Closing'
    ]

];


// =========================================================
// HITUNG NILAI
// =========================================================

$totalService =
    0;


foreach (
    $serviceExcellent
    as $item
) {

    $totalService +=
        nilaiDay5(
            $dataDay5,
            $item['field']
        );
}


$totalAlur =
    0;


foreach (
    $alurTransaksi
    as $item
) {

    $totalAlur +=
        nilaiDay5(
            $dataDay5,
            $item['field']
        );
}


$totalNilai =
    $totalService +
    $totalAlur;


$nilaiAkhir =
    $totalNilai * 2;


// =========================================================
// GUNAKAN NILAI DATABASE JIKA TERSEDIA
// =========================================================

if (
    $dataDay5 &&
    isset($dataDay5['total_nilai']) &&
    $dataDay5['total_nilai'] !== ''
) {

    $totalNilaiDb =
        (float)$dataDay5['total_nilai'];

    if (
        $totalNilaiDb >= 0 &&
        $totalNilaiDb <= 75
    ) {

        $totalNilai =
            $totalNilaiDb;
    }
}


if (
    $dataDay5 &&
    isset($dataDay5['nilai_akhir']) &&
    $dataDay5['nilai_akhir'] !== ''
) {

    $nilaiAkhirDb =
        (float)$dataDay5['nilai_akhir'];

    if (
        $nilaiAkhirDb >= 0 &&
        $nilaiAkhirDb <= 150
    ) {

        $nilaiAkhir =
            $nilaiAkhirDb;
    }
}


// =========================================================
// STATUS
// =========================================================

$adaPenilaian =
    is_array($dataDay5);


// =========================================================
// CSS
// =========================================================
?>

<style>

.day5-container {

    font-family:
        'Segoe UI',
        Roboto,
        Arial,
        sans-serif;

    color:
        #2b2b38;

}


.day5-header {

    background:
        linear-gradient(
            135deg,
            #2b1129,
            #421a40
        );

    color:
        #fff;

    padding:
        20px;

    border-radius:
        12px;

    margin-bottom:
        18px;

    border:
        2px solid #d4af37;

    box-shadow:
        0 4px 15px
        rgba(
            0,
            0,
            0,
            .15
        );

}


.day5-header h4 {

    margin:
        0 0 8px 0;

    color:
        #d4af37;

    font-weight:
        800;

}


.day5-header p {

    margin:
        0;

    font-size:
        13px;

}


.day5-info {

    display:
        grid;

    grid-template-columns:
        repeat(
            4,
            1fr
        );

    gap:
        10px;

    margin-bottom:
        18px;

}


.day5-info-box {

    background:
        #fff;

    border:
        1px solid #e2e2ea;

    border-radius:
        10px;

    padding:
        14px;

    text-align:
        center;

}


.day5-info-box small {

    display:
        block;

    color:
        #7a7a8c;

    font-size:
        11px;

    margin-bottom:
        4px;

}


.day5-info-box strong {

    font-size:
        20px;

    color:
        #421a40;

}


.day5-info-box.highlight {

    background:
        #fff8df;

    border-color:
        #d4af37;

}


.day5-info-box.highlight strong {

    color:
        #9b7710;

}


.day5-empty {

    padding:
        16px;

    background:
        #fff9e6;

    border:
        1px solid #f0d58c;

    border-radius:
        8px;

    color:
        #765900;

    margin-bottom:
        18px;

}


.day5-section {

    margin-bottom:
        20px;

    border:
        1px solid #e2e2ea;

    border-radius:
        10px;

    overflow:
        hidden;

    background:
        #fff;

}


.day5-section-title {

    background:
        linear-gradient(
            135deg,
            #2b1129,
            #421a40
        );

    color:
        #d4af37;

    padding:
        12px 15px;

    font-weight:
        800;

    font-size:
        15px;

}


.day5-table {

    width:
        100%;

    border-collapse:
        collapse;

}


.day5-table th {

    background:
        #f1edff;

    color:
        #2b1129;

    font-size:
        12px;

    padding:
        10px;

    border:
        1px solid #ddd;

    text-align:
        center;

}


.day5-table td {

    padding:
        10px;

    border:
        1px solid #ddd;

    vertical-align:
        middle;

}


.day5-table td:first-child {

    width:
        55px;

    text-align:
        center;

    font-weight:
        700;

}


.day5-table td:nth-child(2) {

    font-weight:
        600;

}


.nilai-day5 {

    width:
        90px;

    height:
        42px;

    text-align:
        center;

    font-size:
        17px;

    font-weight:
        800;

    border:
        1.5px solid #d4af37;

    border-radius:
        7px;

    background:
        #fff;

    color:
        #421a40;

}


.catatan-day5 {

    width:
        100%;

    min-height:
        70px;

    resize:
        vertical;

    border:
        1px solid #ddd;

    border-radius:
        7px;

    padding:
        8px;

    font-size:
        13px;

    box-sizing:
        border-box;

}


.catatan-day5:focus {

    outline:
        none;

    border-color:
        #421a40;

}


.day5-total-box {

    background:
        #fff;

    border:
        2px solid #d4af37;

    border-radius:
        12px;

    padding:
        18px;

    margin-top:
        20px;

}


.day5-total-row {

    display:
        flex;

    justify-content:
        space-between;

    align-items:
        center;

    padding:
        8px 0;

    border-bottom:
        1px solid #eee;

}


.day5-total-row:last-child {

    border-bottom:
        none;

}


.day5-total-row strong {

    font-size:
        15px;

}


.day5-total-final {

    font-size:
        26px !important;

    color:
        #421a40;

}


.day5-note {

    margin-top:
        15px;

    padding:
        12px;

    background:
        #f8f7ff;

    border:
        1px solid #ddd6ff;

    border-radius:
        8px;

    font-size:
        12px;

    color:
        #5a38d6;

}


@media (
    max-width: 768px
) {

    .day5-info {

        grid-template-columns:
            1fr 1fr;

    }


    .day5-section {

        overflow-x:
            auto;

    }


    .day5-table {

        min-width:
            700px;

    }

}

</style>


<div
    class="day5-container"
    id="formDay5"
    data-id-peserta="<?= h($idPeserta) ?>"
    data-nip="<?= h($nip) ?>"
    data-day="Day 5"
>


    <!-- =====================================================
         HEADER
    ====================================================== -->

    <div class="day5-header">

        <h4>

            <i class="fa-solid fa-user-check"></i>

            PENILAIAN TRAINER - DAY 5

        </h4>


        <p>

            Penilaian dilakukan langsung oleh Trainer
            berdasarkan observasi Service Excellent
            dan Alur Transaksi.

        </p>

    </div>


    <!-- =====================================================
         INFO
    ====================================================== -->

    <div class="day5-info">

        <div class="day5-info-box">

            <small>
                Peserta
            </small>

            <strong style="font-size:15px;">

                <?= h(
                    $peserta['nama_peserta']
                    ?? '-'
                ) ?>

            </strong>

        </div>


        <div class="day5-info-box">

            <small>
                NIP
            </small>

            <strong style="font-size:15px;">

                <?= h($nip) ?>

            </strong>

        </div>


        <div class="day5-info-box">

            <small>
                Total Maksimal
            </small>

            <strong>
                75
            </strong>

        </div>


        <div class="day5-info-box highlight">

            <small>
                Nilai Maksimal
            </small>

            <strong>
                150
            </strong>

        </div>

    </div>


    <?php if (!$adaPenilaian): ?>

        <div class="day5-empty">

            <strong>
                Penilaian Trainer belum tersedia.
            </strong>

            <br>

            Peserta ini belum memiliki data penilaian
            Day 5.

            <br><br>

            <small>

                ID Peserta:
                <strong>
                    <?= h($idPeserta) ?>
                </strong>

                &nbsp; | &nbsp;

                NIP:
                <strong>
                    <?= h($nip) ?>
                </strong>

                &nbsp; | &nbsp;

                Tabel:
                <strong>
                    <?= h($tabelDay5) ?>
                </strong>

            </small>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         SERVICE EXCELLENT
    ====================================================== -->

    <div class="day5-section">

        <div class="day5-section-title">

            A. SERVICE EXCELLENT

        </div>


        <table class="day5-table">

            <thead>

                <tr>

                    <th style="width:60px;">
                        No
                    </th>

                    <th>
                        Aspek Penilaian
                    </th>

                    <th style="width:130px;">
                        Nilai<br>
                        (1-5)
                    </th>

                    <th style="width:40%;">
                        Catatan Trainer
                    </th>

                </tr>

            </thead>


            <tbody>

            <?php

            foreach (
                $serviceExcellent
                as $index => $item
            ):

                $nilai =
                    nilaiDay5(
                        $dataDay5,
                        $item['field']
                    );


                $catatan =
                    catatanDay5(
                        $dataDay5,
                        $item['catatan']
                    );

            ?>

                <tr>

                    <td>

                        <?= $index + 1 ?>

                    </td>


                    <td>

                        <?= h(
                            $item['label']
                        ) ?>

                    </td>


                    <td class="text-center">

                        <select
                            class="nilai-day5"
                            data-field="<?= h($item['field']) ?>"
                            disabled
                        >

                            <option value="">
                                -
                            </option>

                            <?php for (
                                $i = 1;
                                $i <= 5;
                                $i++
                            ): ?>

                                <option
                                    value="<?= $i ?>"
                                    <?= (
                                        (int)$nilai === $i
                                        ? 'selected'
                                        : ''
                                    ) ?>
                                >

                                    <?= $i ?>

                                </option>

                            <?php endfor; ?>

                        </select>

                    </td>


                    <td>

                        <textarea
                            class="catatan-day5"
                            readonly
                        ><?= h($catatan) ?></textarea>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>


    <!-- =====================================================
         ALUR TRANSAKSI
    ====================================================== -->

    <div class="day5-section">

        <div class="day5-section-title">

            B. ALUR TRANSAKSI

        </div>


        <table class="day5-table">

            <thead>

                <tr>

                    <th style="width:60px;">
                        No
                    </th>

                    <th>
                        Aspek Penilaian
                    </th>

                    <th style="width:130px;">
                        Nilai<br>
                        (1-5)
                    </th>

                    <th style="width:40%;">
                        Catatan Trainer
                    </th>

                </tr>

            </thead>


            <tbody>

            <?php

            foreach (
                $alurTransaksi
                as $index => $item
            ):

                $nilai =
                    nilaiDay5(
                        $dataDay5,
                        $item['field']
                    );


                $catatan =
                    catatanDay5(
                        $dataDay5,
                        $item['catatan']
                    );

            ?>

                <tr>

                    <td>

                        <?= $index + 1 ?>

                    </td>


                    <td>

                        <?= h(
                            $item['label']
                        ) ?>

                    </td>


                    <td class="text-center">

                        <select
                            class="nilai-day5"
                            data-field="<?= h($item['field']) ?>"
                            disabled
                        >

                            <option value="">
                                -
                            </option>

                            <?php for (
                                $i = 1;
                                $i <= 5;
                                $i++
                            ): ?>

                                <option
                                    value="<?= $i ?>"
                                    <?= (
                                        (int)$nilai === $i
                                        ? 'selected'
                                        : ''
                                    ) ?>
                                >

                                    <?= $i ?>

                                </option>

                            <?php endfor; ?>

                        </select>

                    </td>


                    <td>

                        <textarea
                            class="catatan-day5"
                            readonly
                        ><?= h($catatan) ?></textarea>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>


    <!-- =====================================================
         TOTAL
    ====================================================== -->

    <div class="day5-total-box">

        <div class="day5-total-row">

            <span>
                Total Service Excellent
            </span>

            <strong>

                <?= formatNilai(
                    $totalService
                ) ?>

                / 25

            </strong>

        </div>


        <div class="day5-total-row">

            <span>
                Total Alur Transaksi
            </span>

            <strong>

                <?= formatNilai(
                    $totalAlur
                ) ?>

                / 50

            </strong>

        </div>


        <div class="day5-total-row">

            <span>
                <strong>
                    TOTAL NILAI
                </strong>
            </span>

            <strong>

                <?= formatNilai(
                    $totalNilai
                ) ?>

                / 75

            </strong>

        </div>


        <div class="day5-total-row">

            <span>

                <strong>
                    NILAI AKHIR
                </strong>

            </span>


            <strong
                class="day5-total-final"
            >

                <?= formatNilai(
                    $nilaiAkhir
                ) ?>

                / 150

            </strong>

        </div>

    </div>


    <!-- =====================================================
         CATATAN
    ====================================================== -->

    <div class="day5-note">

        <strong>
            Skala Penilaian:
        </strong>

        1 = Sangat Buruk |
        2 = Buruk |
        3 = Cukup |
        4 = Baik |
        5 = Sangat Baik

        <br><br>

        <strong>
            Rumus:
        </strong>

        Total Nilai × 2 = Nilai Akhir

        <br><br>

        <strong>
            Sumber Data:
        </strong>

        <?= h($tabelDay5) ?>

    </div>

</div>