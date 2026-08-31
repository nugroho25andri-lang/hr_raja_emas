<?php
// ==========================================================
// UNIFIED ASSESSMENT
// Dashboard + 5 Month Review dalam satu file
// ==========================================================
if (isset($_GET['page']) && $_GET['page'] === '5month') {


// ==========================================================
// 5month_review.php
// FORM PENILAIAN STAFF SETELAH 5 BULAN (ASSESSMENT PROBATION)
// INPUT LANGSUNG OLEH TRAINER
// TANPA OTP
// PERTANYAAN DARI DATABASE
// JAWABAN MASUK KE DATABASE
// ==========================================================


// ==========================================================
// SESSION
// ==========================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ==========================================================
// HEADER
// ==========================================================
header('ngrok-skip-browser-warning: true');


// ==========================================================
// KONEKSI DATABASE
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
// BASE URL
// ==========================================================
$base_url = '/hr_raja_emas/cbt_rei';


// ==========================================================
// FUNGSI CEK KOLOM
// ==========================================================
function tableHasColumn($conn, $table, $column)
{
    $tableSafe  = $conn->real_escape_string($table);
    $columnSafe = $conn->real_escape_string($column);

    $sql = "
        SHOW COLUMNS
        FROM `$tableSafe`
        LIKE '$columnSafe'
    ";

    $result = $conn->query($sql);

    return $result && $result->num_rows > 0;
}


// ==========================================================
// FUNGSI AMBIL KOLOM PESERTA
// ==========================================================
function getPesertaColumn($conn, $possibleColumns)
{
    foreach ($possibleColumns as $column) {

        if (tableHasColumn($conn, 'peserta', $column)) {
            return $column;
        }

    }

    return null;
}


// ==========================================================
// DETEKSI KOLOM TABEL PESERTA
// ==========================================================
$kolom_id = getPesertaColumn(
    $conn,
    ['id']
);

$kolom_nama = getPesertaColumn(
    $conn,
    ['nama_peserta', 'nama_lengkap', 'nama']
);

$kolom_nip = getPesertaColumn(
    $conn,
    ['nip', 'nomor_ujian', 'username']
);

$kolom_jabatan = getPesertaColumn(
    $conn,
    ['jabatan', 'posisi']
);

$kolom_cabang = getPesertaColumn(
    $conn,
    ['cabang', 'nama_cabang', 'store']
);

$kolom_batch = getPesertaColumn(
    $conn,
    ['batch', 'batch_training', 'batch_id']
);


// ==========================================================
// VALIDASI KOLOM PESERTA
// ==========================================================
if (!$kolom_id || !$kolom_nama) {

    die("
        <div style='
            font-family:Arial;
            padding:30px;
            color:#721c24;
            background:#f8d7da;
            border:1px solid #f5c6cb;
            margin:30px;
            border-radius:8px;
        '>
            <h3>Struktur tabel peserta tidak ditemukan</h3>
            <p>
                Minimal tabel peserta harus mempunyai kolom
                <b>id</b> dan kolom nama seperti
                <b>nama_peserta</b>,
                <b>nama_lengkap</b>, atau
                <b>nama</b>.
            </p>
        </div>
    ");

}


// ==========================================================
// BUAT TABEL KATEGORI
// ==========================================================
$sqlCreateKategori = "
    CREATE TABLE IF NOT EXISTS kategori_5month_review (

        id INT NOT NULL AUTO_INCREMENT,

        nama_kategori VARCHAR(150) NOT NULL,

        urutan INT NOT NULL DEFAULT 0,

        status TINYINT(1) NOT NULL DEFAULT 1,

        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP,

        PRIMARY KEY (id),

        UNIQUE KEY unique_nama_kategori (nama_kategori)

    ) ENGINE=InnoDB
    DEFAULT CHARSET=utf8mb4
";

if (!$conn->query($sqlCreateKategori)) {
    die("Gagal membuat tabel kategori: " . $conn->error);
}


// ==========================================================
// BUAT TABEL PERTANYAAN
// ==========================================================
$sqlCreatePertanyaan = "
    CREATE TABLE IF NOT EXISTS pertanyaan_5month_review (

        id INT NOT NULL AUTO_INCREMENT,

        kategori_id INT NOT NULL,

        nomor INT NOT NULL DEFAULT 0,

        indeks_penilaian VARCHAR(255) NOT NULL,

        bagian_penilaian TEXT NOT NULL,

        metode_penilaian VARCHAR(255)
            NOT NULL DEFAULT 'Penilaian Langsung',

        urutan INT NOT NULL DEFAULT 0,

        status TINYINT(1) NOT NULL DEFAULT 1,

        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP,

        PRIMARY KEY (id),

        KEY idx_kategori_id (kategori_id),

        CONSTRAINT fk_5month_pertanyaan_kategori
            FOREIGN KEY (kategori_id)
            REFERENCES kategori_5month_review(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE

    ) ENGINE=InnoDB
    DEFAULT CHARSET=utf8mb4
";

if (!$conn->query($sqlCreatePertanyaan)) {
    die("Gagal membuat tabel pertanyaan: " . $conn->error);
}


// ==========================================================
// BUAT TABEL REVIEW UTAMA
// ==========================================================
$sqlCreateReview = "
    CREATE TABLE IF NOT EXISTS review_5month (

        id INT NOT NULL AUTO_INCREMENT,

        id_peserta INT NOT NULL,

        tanggal_penilaian DATE NOT NULL,

        trainer_id INT NULL DEFAULT NULL,

        trainer_nama VARCHAR(255) NULL DEFAULT NULL,

        catatan_umum TEXT NOT NULL,

        total_indikator INT NOT NULL DEFAULT 0,

        total_nilai DECIMAL(10,2) NOT NULL DEFAULT 0,

        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP,

        PRIMARY KEY (id),

        KEY idx_id_peserta (id_peserta),

        KEY idx_tanggal_penilaian (tanggal_penilaian)

    ) ENGINE=InnoDB
    DEFAULT CHARSET=utf8mb4
";

if (!$conn->query($sqlCreateReview)) {
    die("Gagal membuat tabel review: " . $conn->error);
}


// ==========================================================
// BUAT TABEL JAWABAN
// ==========================================================
$sqlCreateJawaban = "
    CREATE TABLE IF NOT EXISTS jawaban_5month_review (

        id INT NOT NULL AUTO_INCREMENT,

        review_id INT NOT NULL,

        pertanyaan_id INT NOT NULL,

        checklist ENUM('DONE', 'UNDONE')
            NOT NULL,

        nilai TINYINT NOT NULL,

        catatan TEXT NOT NULL,

        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP,

        PRIMARY KEY (id),

        KEY idx_review_id (review_id),

        KEY idx_pertanyaan_id (pertanyaan_id),

        UNIQUE KEY unique_review_pertanyaan
            (review_id, pertanyaan_id),

        CONSTRAINT fk_5month_jawaban_review
            FOREIGN KEY (review_id)
            REFERENCES review_5month(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE,

        CONSTRAINT fk_5month_jawaban_pertanyaan
            FOREIGN KEY (pertanyaan_id)
            REFERENCES pertanyaan_5month_review(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE

    ) ENGINE=InnoDB
    DEFAULT CHARSET=utf8mb4
";

if (!$conn->query($sqlCreateJawaban)) {
    die("Gagal membuat tabel jawaban: " . $conn->error);
}


// ==========================================================
// DATA KATEGORI AWAL
// ==========================================================
$kategoriAwal = [

    [
        'nama'   => 'PENAMPILAN',
        'urutan' => 1
    ],

    [
        'nama'   => 'PELAYANAN',
        'urutan' => 2
    ],

    [
        'nama'   => 'ALAT SPEK',
        'urutan' => 3
    ],

    [
        'nama'   => 'STOCK OPNAME',
        'urutan' => 4
    ],

    [
        'nama'   => 'RISK AWARENESS',
        'urutan' => 5
    ]

];


// ==========================================================
// INSERT KATEGORI
// ==========================================================
$stmtKategori = $conn->prepare("
    INSERT IGNORE INTO kategori_5month_review
    (
        nama_kategori,
        urutan,
        status
    )
    VALUES
    (
        ?,
        ?,
        1
    )
");

if (!$stmtKategori) {
    die("Gagal prepare kategori: " . $conn->error);
}

foreach ($kategoriAwal as $kategori) {

    $namaKategori   = $kategori['nama'];
    $urutanKategori = (int)$kategori['urutan'];

    $stmtKategori->bind_param(
        "si",
        $namaKategori,
        $urutanKategori
    );

    $stmtKategori->execute();
}

$stmtKategori->close();


// ==========================================================
// AMBIL ID KATEGORI
// ==========================================================
$kategoriMap = [];

$resultKategori = $conn->query("
    SELECT
        id,
        nama_kategori
    FROM kategori_5month_review
");

while ($rowKategori = $resultKategori->fetch_assoc()) {

    $kategoriMap[
        $rowKategori['nama_kategori']
    ] = (int)$rowKategori['id'];

}


// ==========================================================
// DATA PERTANYAAN AWAL
// ==========================================================
$pertanyaanAwal = [

    // ------------------------------------------------------
    // PENAMPILAN
    // ------------------------------------------------------
    [
        'kategori' => 'PENAMPILAN',
        'nomor' => 1,
        'indeks' => 'Personal dan Professional Appearance',
        'bagian' => 'Penggunaan Seragam sesuai Standar Perusahaan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 1
    ],

    [
        'kategori' => 'PENAMPILAN',
        'nomor' => 1,
        'indeks' => 'Personal dan Professional Appearance',
        'bagian' => 'Gromming sesuai Ketentuan Perusahan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 2
    ],

    [
        'kategori' => 'PENAMPILAN',
        'nomor' => 1,
        'indeks' => 'Personal dan Professional Appearance',
        'bagian' => 'Menjaga Kebersihan Area Kerja',
        'metode' => 'Penilaian Langsung',
        'urutan' => 3
    ],

    [
        'kategori' => 'PENAMPILAN',
        'nomor' => 1,
        'indeks' => 'Personal dan Professional Appearance',
        'bagian' => 'Menunjukan Bahasa Tubuh yang Profesional',
        'metode' => 'Penilaian Langsung',
        'urutan' => 4
    ],

    // ------------------------------------------------------
    // PELAYANAN
    // ------------------------------------------------------
    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Menyambut Customer dengan Senyum',
        'metode' => 'Penilaian Langsung',
        'urutan' => 1
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Memberikan Salam Sesuai dengan Standar Perusahaan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 2
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Melakukan Kontak Mata dan Sikap Ramah',
        'metode' => 'Penilaian Langsung',
        'urutan' => 3
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Menggunakan Bahasa yang Sopan dan Profesional',
        'metode' => 'Penilaian Langsung',
        'urutan' => 4
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Menjelaskan Informasi dengan jelas dan mudah dipahami',
        'metode' => 'Penilaian Langsung',
        'urutan' => 5
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Mampu melayani customer dari awal hingga akhir secara mandiri',
        'metode' => 'Penilaian Langsung',
        'urutan' => 6
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Melakukan Konfirmasi Data atau Transaksi dengan Benar',
        'metode' => 'Penilaian Langsung',
        'urutan' => 7
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Menangani pertanyaan dengan percaya diri',
        'metode' => 'Penilaian Langsung',
        'urutan' => 8
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Menutup Pelayanan dengan salam yang sopan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 9
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 1,
        'indeks' => 'Pelayanan kepada Customer',
        'bagian' => 'Menunjukan Konsistensi kualitas Pelayanan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 10
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 2,
        'indeks' => 'Penentuan Harga',
        'bagian' => 'Mampu Menentukan dan Menjelaskan Harga kepada Customer',
        'metode' => 'Penilaian Langsung',
        'urutan' => 11
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 3,
        'indeks' => 'Administrasi',
        'bagian' => 'Pengoperasikan sistem Accurate tanpa Bantuan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 12
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 3,
        'indeks' => 'Administrasi',
        'bagian' => 'Pelaksanan pengisian data CRM',
        'metode' => 'Penilaian Langsung',
        'urutan' => 13
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 3,
        'indeks' => 'Administrasi',
        'bagian' => 'Melakukan verifikasi data Customer',
        'metode' => 'Penilaian Langsung',
        'urutan' => 14
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 3,
        'indeks' => 'Administrasi',
        'bagian' => 'Melakukan dokumensi transaksi sesuai dengan SOP',
        'metode' => 'Penilaian Langsung',
        'urutan' => 15
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 3,
        'indeks' => 'Administrasi',
        'bagian' => 'Memastikan kelengkapan administrasi',
        'metode' => 'Penilaian Langsung',
        'urutan' => 16
    ],

    [
        'kategori' => 'PELAYANAN',
        'nomor' => 4,
        'indeks' => 'Payment',
        'bagian' => 'Pemberian Uang Cash / Transfer',
        'metode' => 'Penilaian Langsung',
        'urutan' => 17
    ],

    // ------------------------------------------------------
    // ALAT SPEK
    // ------------------------------------------------------
    [
        'kategori' => 'ALAT SPEK',
        'nomor' => 1,
        'indeks' => 'Penggunakan XRF',
        'bagian' => 'Memahami penggunakan XRF',
        'metode' => 'Penilaian Langsung',
        'urutan' => 1
    ],

    [
        'kategori' => 'ALAT SPEK',
        'nomor' => 1,
        'indeks' => 'Penggunakan XRF',
        'bagian' => 'Pelaksanan System Check dan penghapusan data pembacaan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 2
    ],

    [
        'kategori' => 'ALAT SPEK',
        'nomor' => 2,
        'indeks' => 'Penggunaan Timbangan Digital',
        'bagian' => 'Pelaksanan Kalibrasi dan Perawatan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 3
    ],

    [
        'kategori' => 'ALAT SPEK',
        'nomor' => 3,
        'indeks' => 'Penggunaan Timbangan Air',
        'bagian' => 'Pelaksanan Kalibrasi, Perawatan, dan Pergantian Air',
        'metode' => 'Penilaian Langsung',
        'urutan' => 4
    ],

    [
        'kategori' => 'ALAT SPEK',
        'nomor' => 4,
        'indeks' => 'Pengecekan Lebih Lanjut',
        'bagian' => 'Penyampaikan Pengecekan Lebih Lanjut',
        'metode' => 'Penilaian Langsung',
        'urutan' => 5
    ],

    [
        'kategori' => 'ALAT SPEK',
        'nomor' => 4,
        'indeks' => 'Pengecekan Lebih Lanjut',
        'bagian' => 'Pemahaman Proses Pembongkaran',
        'metode' => 'Penilaian Langsung',
        'urutan' => 6
    ],

    // ------------------------------------------------------
    // STOCK OPNAME
    // ------------------------------------------------------
    [
        'kategori' => 'STOCK OPNAME',
        'nomor' => 1,
        'indeks' => 'SO Perhiasan',
        'bagian' => 'Pengkategorian jenis Perhiasan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 1
    ],

    [
        'kategori' => 'STOCK OPNAME',
        'nomor' => 1,
        'indeks' => 'SO Perhiasan',
        'bagian' => 'Perhitungan Perhiasan untuk Mutasi',
        'metode' => 'Penilaian Langsung',
        'urutan' => 2
    ],

    [
        'kategori' => 'STOCK OPNAME',
        'nomor' => 1,
        'indeks' => 'SO Perhiasan',
        'bagian' => 'Pemahaman Proses dan Pembuatan dokumen Mutasi',
        'metode' => 'Penilaian Langsung',
        'urutan' => 3
    ],

    [
        'kategori' => 'STOCK OPNAME',
        'nomor' => 2,
        'indeks' => 'SO Logam Mulia',
        'bagian' => 'Perhitungan SO Logam Mulia',
        'metode' => 'Penilaian Langsung',
        'urutan' => 4
    ],

    [
        'kategori' => 'STOCK OPNAME',
        'nomor' => 2,
        'indeks' => 'SO Logam Mulia',
        'bagian' => 'Pemahaman Proses, Penerimaan, Pembuatan dokumen Mutasi LM',
        'metode' => 'Penilaian Langsung',
        'urutan' => 5
    ],

    // ------------------------------------------------------
    // RISK AWARENESS
    // ------------------------------------------------------
    [
        'kategori' => 'RISK AWARENESS',
        'nomor' => 1,
        'indeks' => 'Keamanan Pelayanan',
        'bagian' => 'Mengenali transaksi yang mencurigakan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 1
    ],

    [
        'kategori' => 'RISK AWARENESS',
        'nomor' => 1,
        'indeks' => 'Keamanan Pelayanan',
        'bagian' => 'Tidak mengambil keputusan diluar kewenangan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 2
    ],

    [
        'kategori' => 'RISK AWARENESS',
        'nomor' => 1,
        'indeks' => 'Keamanan Pelayanan',
        'bagian' => 'Menjaga keamanan Aset Perusahaan',
        'metode' => 'Penilaian Langsung',
        'urutan' => 3
    ]

];


// ==========================================================
// SEED PERTANYAAN JIKA DATABASE MASIH KOSONG
// ==========================================================
$cekPertanyaan = $conn->query("
    SELECT COUNT(*) AS total
    FROM pertanyaan_5month_review
");

$rowCekPertanyaan = $cekPertanyaan->fetch_assoc();

$totalPertanyaanDatabase =
    (int)$rowCekPertanyaan['total'];

if ($totalPertanyaanDatabase === 0) {

    $stmtPertanyaan = $conn->prepare("
        INSERT INTO pertanyaan_5month_review
        (
            kategori_id,
            nomor,
            indeks_penilaian,
            bagian_penilaian,
            metode_penilaian,
            urutan,
            status
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            1
        )
    ");

    if (!$stmtPertanyaan) {
        die("Gagal prepare pertanyaan: " . $conn->error);
    }

    foreach ($pertanyaanAwal as $pertanyaan) {

        if (!isset($kategoriMap[$pertanyaan['kategori']])) {
            continue;
        }

        $kategoriId =
            $kategoriMap[$pertanyaan['kategori']];

        $nomor   = (int)$pertanyaan['nomor'];
        $indeks  = $pertanyaan['indeks'];
        $bagian  = $pertanyaan['bagian'];
        $metode  = $pertanyaan['metode'];
        $urutan  = (int)$pertanyaan['urutan'];

        $stmtPertanyaan->bind_param(
            "iisssi",
            $kategoriId,
            $nomor,
            $indeks,
            $bagian,
            $metode,
            $urutan
        );

        if (!$stmtPertanyaan->execute()) {
            die("Gagal memasukkan pertanyaan: " . $stmtPertanyaan->error);
        }
    }

    $stmtPertanyaan->close();
}


// ==========================================================
// PESAN
// ==========================================================
$successMessage = '';
$errorMessage   = '';


// ==========================================================
// PROSES SUBMIT
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_peserta = isset($_POST['id_peserta'])
        ? (int)$_POST['id_peserta']
        : 0;

    $tanggal_penilaian =
        trim($_POST['tanggal_penilaian'] ?? '');

    $catatan_umum =
        trim($_POST['catatan_umum'] ?? '');

    $jawaban =
        isset($_POST['jawaban'])
        && is_array($_POST['jawaban'])
        ? $_POST['jawaban']
        : [];


    if ($id_peserta <= 0) {

        $errorMessage =
            'Silakan pilih Nama Staff terlebih dahulu.';

    } elseif ($tanggal_penilaian === '') {

        $errorMessage =
            'Tanggal penilaian wajib diisi.';

    } elseif ($catatan_umum === '') {

        $errorMessage =
            'Catatan Assessment Team wajib diisi.';

    } elseif (count($jawaban) === 0) {

        $errorMessage =
            'Data jawaban penilaian tidak ditemukan.';
    }


    // ======================================================
    // VALIDASI PESERTA
    // ======================================================
    if ($errorMessage === '') {

        $sqlCekPeserta = "
            SELECT `$kolom_id`
            FROM peserta
            WHERE `$kolom_id` = ?
            LIMIT 1
        ";

        $stmtCekPeserta =
            $conn->prepare($sqlCekPeserta);

        if (!$stmtCekPeserta) {

            $errorMessage =
                'Gagal memvalidasi peserta: ' . $conn->error;

        } else {

            $stmtCekPeserta->bind_param(
                "i",
                $id_peserta
            );

            $stmtCekPeserta->execute();

            $resultCekPeserta =
                $stmtCekPeserta->get_result();

            if ($resultCekPeserta->num_rows === 0) {

                $errorMessage =
                    'Peserta / Staff tidak ditemukan.';
            }

            $stmtCekPeserta->close();
        }
    }


    // ======================================================
    // AMBIL DATA TRAINER SESSION
    // ======================================================
    $trainer_id = null;

    if (isset($_SESSION['id'])) {
        $trainer_id = (int)$_SESSION['id'];
    } elseif (isset($_SESSION['user_id'])) {
        $trainer_id = (int)$_SESSION['user_id'];
    }

    $trainer_nama =
        $_SESSION['nama']
        ?? $_SESSION['nama_user']
        ?? $_SESSION['username']
        ?? 'Trainer';


    // ======================================================
    // SIMPAN DATABASE
    // ======================================================
    if ($errorMessage === '') {

        try {

            $conn->begin_transaction();


            // ==================================================
            // AMBIL SELURUH PERTANYAAN AKTIF
            // ==================================================
            $resultPertanyaanAktif = $conn->query("
                SELECT id
                FROM pertanyaan_5month_review
                WHERE status = 1
            ");

            if (!$resultPertanyaanAktif) {
                throw new Exception(
                    'Gagal mengambil pertanyaan aktif.'
                );
            }

            $pertanyaanValid = [];

            while (
                $rowPertanyaanAktif =
                $resultPertanyaanAktif->fetch_assoc()
            ) {

                $pertanyaanValid[
                    (int)$rowPertanyaanAktif['id']
                ] = true;
            }


            $total_indikator = 0;
            $total_nilai     = 0;


            foreach (
                $jawaban as $pertanyaan_id => $dataJawaban
            ) {

                $pertanyaan_id = (int)$pertanyaan_id;

                if (!isset($pertanyaanValid[$pertanyaan_id])) {
                    throw new Exception(
                        'Terdapat pertanyaan yang tidak valid.'
                    );
                }

                $checklist = strtoupper(
                    trim($dataJawaban['checklist'] ?? '')
                );

                $nilai =
                    isset($dataJawaban['nilai'])
                    ? (int)$dataJawaban['nilai']
                    : 0;

                $catatan =
                    trim($dataJawaban['catatan'] ?? '');


                if (
                    $checklist !== 'DONE'
                    &&
                    $checklist !== 'UNDONE'
                ) {

                    throw new Exception(
                        'Checklist harus DONE atau UNDONE.'
                    );
                }


                if ($nilai < 1 || $nilai > 5) {

                    throw new Exception(
                        'Nilai harus antara 1 sampai 5.'
                    );
                }


                if ($catatan === '') {

                    throw new Exception(
                        'Semua catatan indikator wajib diisi.'
                    );
                }


                $total_indikator++;
                $total_nilai += $nilai;
            }


            // ==================================================
            // PASTIKAN SEMUA PERTANYAAN TERISI
            // ==================================================
            if (
                $total_indikator
                !== count($pertanyaanValid)
            ) {

                throw new Exception(
                    'Semua indikator penilaian wajib diisi.'
                );
            }


            // ==================================================
            // SIMPAN REVIEW UTAMA
            // ==================================================
            $sqlInsertReview = "
                INSERT INTO review_5month
                (
                    id_peserta,
                    tanggal_penilaian,
                    trainer_id,
                    trainer_nama,
                    catatan_umum,
                    total_indikator,
                    total_nilai
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )
            ";

            $stmtInsertReview =
                $conn->prepare($sqlInsertReview);

            if (!$stmtInsertReview) {
                throw new Exception(
                    'Gagal prepare review: ' . $conn->error
                );
            }

            $stmtInsertReview->bind_param(
                "isissid",
                $id_peserta,
                $tanggal_penilaian,
                $trainer_id,
                $trainer_nama,
                $catatan_umum,
                $total_indikator,
                $total_nilai
            );

            if (!$stmtInsertReview->execute()) {

                throw new Exception(
                    'Gagal menyimpan review utama: '
                    . $stmtInsertReview->error
                );
            }


            $review_id =
                (int)$conn->insert_id;

            $stmtInsertReview->close();


            // ==================================================
            // SIMPAN JAWABAN
            // ==================================================
            $sqlInsertJawaban = "
                INSERT INTO jawaban_5month_review
                (
                    review_id,
                    pertanyaan_id,
                    checklist,
                    nilai,
                    catatan
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )
            ";

            $stmtInsertJawaban =
                $conn->prepare($sqlInsertJawaban);

            if (!$stmtInsertJawaban) {
                throw new Exception(
                    'Gagal prepare jawaban: ' . $conn->error
                );
            }


            foreach (
                $jawaban as $pertanyaan_id => $dataJawaban
            ) {

                $pertanyaan_id = (int)$pertanyaan_id;

                $checklist = strtoupper(
                    trim($dataJawaban['checklist'])
                );

                $nilai =
                    (int)$dataJawaban['nilai'];

                $catatan =
                    trim($dataJawaban['catatan']);


                $stmtInsertJawaban->bind_param(
                    "iisis",
                    $review_id,
                    $pertanyaan_id,
                    $checklist,
                    $nilai,
                    $catatan
                );


                if (!$stmtInsertJawaban->execute()) {

                    throw new Exception(
                        'Gagal menyimpan jawaban: '
                        . $stmtInsertJawaban->error
                    );
                }
            }

            $stmtInsertJawaban->close();


            // ==================================================
            // COMMIT
            // ==================================================
            $conn->commit();

            $successMessage =
                'Penilaian Staff Setelah 5 Bulan berhasil disimpan.';

            $_POST = [];


        } catch (Throwable $e) {

            $conn->rollback();

            $errorMessage =
                'Gagal menyimpan penilaian: '
                . $e->getMessage();
        }
    }
}


// ==========================================================
// AMBIL PESERTA
// ==========================================================
$selectPeserta = "
    SELECT
        `$kolom_id` AS id,
        `$kolom_nama` AS nama_peserta
";

if ($kolom_nip) {
    $selectPeserta .= ",
        `$kolom_nip` AS nip";
} else {
    $selectPeserta .= ",
        '' AS nip";
}

if ($kolom_jabatan) {
    $selectPeserta .= ",
        `$kolom_jabatan` AS jabatan";
} else {
    $selectPeserta .= ",
        '' AS jabatan";
}

if ($kolom_cabang) {
    $selectPeserta .= ",
        `$kolom_cabang` AS cabang";
} else {
    $selectPeserta .= ",
        '' AS cabang";
}

if ($kolom_batch) {
    $selectPeserta .= ",
        `$kolom_batch` AS batch";
} else {
    $selectPeserta .= ",
        '' AS batch";
}

$selectPeserta .= "
    FROM peserta
    ORDER BY
        cabang ASC,
        nama_peserta ASC
";

$resultPeserta =
    $conn->query($selectPeserta);

$pesertaList = [];

if ($resultPeserta) {

    while (
        $rowPeserta =
        $resultPeserta->fetch_assoc()
    ) {

        $pesertaList[] = $rowPeserta;
    }
}

// ==========================================================
// DAFTAR CABANG UNTUK FILTER
// ==========================================================
$cabangList = [];

foreach ($pesertaList as $peserta) {

    $cabang = trim($peserta['cabang'] ?? '');

    if ($cabang !== '') {
        $cabangList[$cabang] = $cabang;
    }
}

ksort($cabangList, SORT_NATURAL | SORT_FLAG_CASE);
// ==========================================================
// AMBIL PERTANYAAN DATABASE
// ==========================================================
$sqlPertanyaan = "
    SELECT
        p.id,
        p.nomor,
        p.indeks_penilaian,
        p.bagian_penilaian,
        p.metode_penilaian,
        p.urutan,

        k.id AS kategori_id,
        k.nama_kategori,
        k.urutan AS urutan_kategori

    FROM pertanyaan_5month_review p

    INNER JOIN kategori_5month_review k
        ON k.id = p.kategori_id

    WHERE
        p.status = 1
        AND k.status = 1

    ORDER BY
        k.urutan ASC,
        p.nomor ASC,
        p.urutan ASC,
        p.id ASC
";

$resultPertanyaan =
    $conn->query($sqlPertanyaan);


// ==========================================================
// KELOMPOKKAN PERTANYAAN
// ==========================================================
$form_penilaian = [];

if ($resultPertanyaan) {

    while (
        $rowPertanyaan =
        $resultPertanyaan->fetch_assoc()
    ) {

        $namaKategori =
            $rowPertanyaan['nama_kategori'];

        if (!isset($form_penilaian[$namaKategori])) {

            $form_penilaian[$namaKategori] = [];
        }


        $keyKelompok =
            $rowPertanyaan['nomor']
            . '|'
            . $rowPertanyaan['indeks_penilaian']
            . '|'
            . $rowPertanyaan['metode_penilaian'];


        if (
            !isset(
                $form_penilaian[$namaKategori][$keyKelompok]
            )
        ) {

            $form_penilaian[$namaKategori][$keyKelompok] = [
                'nomor'  => $rowPertanyaan['nomor'],
                'indeks' => $rowPertanyaan['indeks_penilaian'],
                'metode' => $rowPertanyaan['metode_penilaian'],
                'items'  => []
            ];
        }


        $form_penilaian[
            $namaKategori
        ][$keyKelompok]['items'][] =
            $rowPertanyaan;
    }
}


// ==========================================================
// INTERPRETASI NILAI
// ==========================================================
$interpretasi_nilai = [
    1 => 'Sangat Kurang',
    2 => 'Kurang',
    3 => 'Cukup',
    4 => 'Baik',
    5 => 'Sangat Baik'
];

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
        PENILAIAN STAFF SETELAH 5 BULAN - CBT REI
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >


    <style>

        /* =====================================================
           WARNA ASLI NAVBAR DAN SIDEBAR TETAP
        ====================================================== */
        :root {

            --bg-dark: #230b20;
            --bg-sidebar: #1d091a;

            --gold: #d4af37;
            --gold-dark: #b89628;

            --brand-color: #421a40;
            --brand-hover: #2f122d;

            --bg-page: #f4f6f9;
            --border: #e3e7ed;

            --text: #172033;
            --muted: #718096;

            --green: #198754;
            --red: #dc3545;
        }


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


        /* =====================================================
           JANGAN UBAH NAVBAR
        ====================================================== */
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


        /* =====================================================
           WRAPPER
        ====================================================== */
        .wrapper {

            display: flex;

            min-height:
                calc(100vh - 66px);
        }


        /* =====================================================
           JANGAN UBAH SIDEBAR
        ====================================================== */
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


        /* =====================================================
           CONTENT
        ====================================================== */
        .content {

            flex: 1;

            min-width: 0;

            padding: 24px 28px 35px;
        }


        /* =====================================================
           BRAND
        ====================================================== */
        .bg-brand {

            background-color:
                var(--brand-color) !important;

            color: #fff !important;
        }


        .btn-brand {

            background-color:
                var(--brand-color);

            color: #fff;

            border: none;
        }


        .btn-brand:hover {

            background-color:
                var(--brand-hover);

            color: #fff;
        }


        .border-brand {

            border-color:
                var(--brand-color) !important;
        }


        .text-brand {

            color:
                var(--brand-color) !important;
        }


        .alert-brand {

            background: #f1e9f2;

            border: 1px solid #d1bdd3;

            color: var(--brand-color);

            border-radius: 10px;
        }


        /* =====================================================
           CARD UTAMA
        ====================================================== */
        .review-main-card {

            border: none;

            border-radius: 16px;

            overflow: hidden;

            box-shadow:
                0 5px 20px rgba(0,0,0,.06);
        }


        .review-main-card .card-header {

            padding: 18px 22px;
        }


        .review-main-card .card-body {

            padding: 24px;
        }


        /* =====================================================
           FORM
        ====================================================== */
        .form-label {

            color: #374151;

            margin-bottom: 8px;
        }


        .form-select,
        .form-control {

            min-height: 42px;

            border-color: #d8dee7;

            border-radius: 8px;
        }


        textarea.form-control {

            min-height: auto;
        }


        .form-select:focus,
        .form-control:focus {

            border-color:
                var(--brand-color);

            box-shadow:
                0 0 0 .2rem rgba(66,26,64,.10);
        }


        /* =====================================================
           INFO STAFF
        ====================================================== */
        .staff-info-box {

            background: #f8f9fb;

            border: 1px solid #e7eaf0;

            border-radius: 10px;

            padding: 14px;
        }


        .staff-info-label {

            display: block;

            font-size: 12px;

            color: #6b7280;

            margin-bottom: 4px;
        }


        .staff-info-value {

            font-size: 15px;

            font-weight: 700;

            color: #172033;

            word-break: break-word;
        }


        /* =====================================================
           KATEGORI
        ====================================================== */
        .section-card {

            border: 1px solid #dee2e6;

            border-radius: 12px;

            overflow: hidden;

            box-shadow:
                0 2px 8px rgba(0,0,0,.03);
        }


        .section-card .card-header {

            padding: 14px 18px;
        }


        .category-title {

            letter-spacing: .4px;

            font-size: 15px;
        }


        /* =====================================================
           TABLE FORM
        ====================================================== */
        .table-responsive {

            width: 100%;

            overflow-x: auto;
        }


        .table-custom {

            margin-bottom: 0;

            min-width: 1050px;
        }


        .table-custom th,
        .table-custom td {

            vertical-align: middle;

            font-size: .9rem;

            padding: 12px;
        }


        .table-custom thead th {

            background: #f8fafc;

            color: #374151;

            font-weight: 700;

            text-align: center;

            white-space: normal;
        }


        .table-custom tbody tr {

            transition:
                background .2s ease,
                opacity .2s ease;
        }


        /* =====================================================
           TAMPILAN SAAT DONE
        ====================================================== */
        .row-done {

            background: #f3fbf6 !important;
        }


        .row-done td {

            border-color: #d7eee0 !important;
        }


        /* =====================================================
           TAMPILAN SAAT UNDONE
        ====================================================== */
        .row-undone {

            background: #fff7f7 !important;
        }


        .row-undone td {

            border-color: #f1d5d5 !important;
        }


        .row-undone .catatan-input {

            border-color: #dc3545;
        }


        /* =====================================================
           CATATAN
        ====================================================== */
        .catatan-input {

            width: 100%;

            min-width: 220px;

            min-height: 78px;

            resize: vertical;
        }


        .score-box {

            min-width: 180px;
        }


        /* =====================================================
           TOTAL
        ====================================================== */
        .total-card {

            border: none;

            border-radius: 12px;

            box-shadow:
                0 3px 12px rgba(0,0,0,.05);

            overflow: hidden;
        }


        .total-card .card-body {

            padding: 20px;
        }


        .total-value {

            font-size: 2.2rem;

            font-weight: 800;

            color: var(--brand-color);
        }


        /* =====================================================
           BUTTON
        ====================================================== */
        .btn {

            border-radius: 8px;
        }


        .btn-brand {

            min-height: 42px;

            font-weight: 600;
        }


        /* =====================================================
           RESPONSIVE
        ====================================================== */
        @media (max-width: 991px) {

            .wrapper {
                display: block;
            }

            .sidebar {

                position: relative;

                top: 0;

                width: 100%;

                height: auto;
            }

            .content {

                padding: 14px;
            }

            .review-main-card .card-body {

                padding: 16px;
            }
        }


        @media (max-width: 768px) {

            .navbar-custom {

                padding: 10px 15px;
            }

            .content {

                padding: 10px;
            }

            .table-custom {

                min-width: 1000px;
            }

            .review-main-card .card-header {

                padding: 14px;
            }
        }

    
/* Responsive: tetap tema asli, lebih nyaman semua layar */
.table-responsive{overflow-x:auto;-webkit-overflow-scrolling:touch;}
#tableSummary{min-width:1080px;}
@media(max-width:768px){.content{padding:14px 10px 25px}.dashboard-header{padding:18px}.dashboard-header .btn,.dashboard-header .badge{width:100%;text-align:center}.filter-card{padding:14px}.filter-card .row>[class*=col-]{width:100%}.nav-tabs{flex-wrap:nowrap;overflow-x:auto}.nav-tabs .nav-link{white-space:nowrap}.result-card-header{align-items:flex-start}}
</style>

</head>

<body>

<?php

// Navbar setelah semua proses session/database selesai
$navbarPath = __DIR__ . '/../navbar.php';

if (file_exists($navbarPath)) {
    include $navbarPath;
}

?>


<div class="wrapper">

    <?php

    $sidebarPath = __DIR__ . '/../sidebar.php';

    if (file_exists($sidebarPath)) {
        include $sidebarPath;
    }

    ?>


    <main class="content">

        <div class="container-fluid">


            <div class="card review-main-card border-brand">


                <div
                    class="card-header bg-brand d-flex justify-content-between align-items-center flex-wrap gap-2"
                >

                    <div>

                        <h5 class="mb-1 fw-bold">

                            <i class="fa-solid fa-clipboard-check me-2"></i>

                            PENILAIAN STAFF SETELAH 5 BULAN (ASSESSMENT PROBATION)

                        </h5>

                        <small>
                            5 MONTH REVIEW
                        </small>

                    </div>

                    <a href="?" class="btn btn-light btn-sm fw-bold">
                        <i class="fa-solid fa-arrow-left me-1"></i>
                        Dashboard Assessment
                    </a>

                </div>


                <div class="card-body">


                    <?php if ($successMessage !== ''): ?>

                        <div
                            class="alert alert-success alert-dismissible fade show"
                            role="alert"
                        >

                            <i class="fa-solid fa-circle-check me-2"></i>

                            <?= htmlspecialchars($successMessage); ?>

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                            ></button>

                        </div>

                    <?php endif; ?>


                    <?php if ($errorMessage !== ''): ?>

                        <div
                            class="alert alert-danger alert-dismissible fade show"
                            role="alert"
                        >

                            <i class="fa-solid fa-triangle-exclamation me-2"></i>

                            <?= htmlspecialchars($errorMessage); ?>

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                            ></button>

                        </div>

                    <?php endif; ?>


                    <form
                        method="POST"
                        id="formReview"
                        onsubmit="return confirmSubmit()"
                    >


                        <!-- ==================================================
                             DATA STAFF
                        =================================================== -->
                        <div class="card mb-4 section-card">

                            <div class="card-header bg-white">

                                <strong class="text-brand">

                                    <i class="fa-solid fa-user me-2"></i>

                                    DATA STAFF

                                </strong>

                            </div>


                            <div class="card-body">


                                <div class="row g-3">


                                    <div class="col-md-4">

                                        <label class="form-label fw-bold">

                                            Filter Cabang

                                        </label>

                                        <select
                                            id="filter_cabang"
                                            class="form-select"
                                            onchange="filterPesertaByCabang()"
                                        >

                                            <option value="">
                                                -- Semua Cabang --
                                            </option>

                                            <?php foreach ($cabangList as $cabang): ?>

                                                <option value="<?= htmlspecialchars($cabang); ?>">
                                                    <?= htmlspecialchars($cabang); ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>


                                    <div class="col-md-4">

                                        <label class="form-label fw-bold">

                                            Nama Staff

                                            <span class="text-danger">*</span>

                                        </label>


                                        <select
                                            name="id_peserta"
                                            id="select_peserta"
                                            class="form-select"
                                            required
                                            onchange="updatePesertaInfo()"
                                        >

                                            <option value="">
                                                -- Pilih Nama Staff --
                                            </option>


                                            <?php foreach (
                                                $pesertaList as $peserta
                                            ): ?>

                                                <option
                                                    value="<?= (int)$peserta['id']; ?>"

                                                    data-cabang="<?= htmlspecialchars(
                                                        $peserta['cabang'] ?? ''
                                                    ); ?>"

                                                    data-nip="<?= htmlspecialchars(
                                                        $peserta['nip'] ?? ''
                                                    ); ?>"

                                                    data-jabatan="<?= htmlspecialchars(
                                                        $peserta['jabatan'] ?? ''
                                                    ); ?>"

                                                    data-batch="<?= htmlspecialchars(
                                                        $peserta['batch'] ?? ''
                                                    ); ?>"
                                                >

                                                    <?= htmlspecialchars(
                                                        $peserta['nama_peserta']
                                                    ); ?>

                                                    <?php if (
                                                        !empty($peserta['cabang'])
                                                    ): ?>

                                                        -
                                                        <?= htmlspecialchars(
                                                            $peserta['cabang']
                                                        ); ?>

                                                    <?php endif; ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>


                                    <div class="col-md-4">

                                        <label class="form-label fw-bold">

                                            Tanggal Penilaian

                                            <span class="text-danger">*</span>

                                        </label>


                                        <input
                                            type="date"
                                            name="tanggal_penilaian"
                                            class="form-control"
                                            value="<?= htmlspecialchars(
                                                $_POST['tanggal_penilaian']
                                                ?? date('Y-m-d')
                                            ); ?>"
                                            required
                                        >

                                    </div>


                                </div>


                                <div class="row mt-3 g-3">


                                    <div class="col-md-3">

                                        <div class="staff-info-box">

                                            <span class="staff-info-label">
                                                NIP / Nomor Ujian
                                            </span>

                                            <div
                                                id="info_nip"
                                                class="staff-info-value"
                                            >
                                                -
                                            </div>

                                        </div>

                                    </div>


                                    <div class="col-md-3">

                                        <div class="staff-info-box">

                                            <span class="staff-info-label">
                                                Jabatan
                                            </span>

                                            <div
                                                id="info_jabatan"
                                                class="staff-info-value"
                                            >
                                                -
                                            </div>

                                        </div>

                                    </div>


                                    <div class="col-md-3">

                                        <div class="staff-info-box">

                                            <span class="staff-info-label">
                                                Cabang
                                            </span>

                                            <div
                                                id="info_cabang"
                                                class="staff-info-value"
                                            >
                                                -
                                            </div>

                                        </div>

                                    </div>


                                    <div class="col-md-3">

                                        <div class="staff-info-box">

                                            <span class="staff-info-label">
                                                Batch
                                            </span>

                                            <div
                                                id="info_batch"
                                                class="staff-info-value"
                                            >
                                                -
                                            </div>

                                        </div>

                                    </div>


                                </div>


                            </div>

                        </div>


                        <!-- ==================================================
                             KETERANGAN
                        =================================================== -->
                        <div class="alert alert-brand mb-4">


                            <div class="row">


                                <div class="col-md-5 mb-3 mb-md-0">

                                    <strong>
                                        Checklist
                                    </strong>


                                    <div class="mt-2">

                                        <span class="badge bg-success">
                                            DONE
                                        </span>

                                        Sudah Melakukan

                                    </div>


                                    <div class="mt-2">

                                        <span class="badge bg-secondary">
                                            UNDONE
                                        </span>

                                        Tidak Melakukan

                                    </div>

                                </div>


                                <div class="col-md-7">

                                    <strong>
                                        Interpretasi Nilai
                                    </strong>


                                    <div class="row mt-2">

                                        <?php foreach (
                                            $interpretasi_nilai
                                            as $nilai => $interpretasi
                                        ): ?>

                                            <div
                                                class="col-6 col-md-4 mb-2"
                                            >

                                                <strong>
                                                    <?= $nilai; ?>
                                                </strong>

                                                -
                                                <?= htmlspecialchars(
                                                    $interpretasi
                                                ); ?>

                                            </div>

                                        <?php endforeach; ?>

                                    </div>

                                </div>


                            </div>


                            <hr>


                            <strong>
                                Catatan:
                            </strong>

                            Berupa Penilaian atau Catatan Peserta Training
                            dari Assessment Team.

                            <strong class="text-danger">
                                Wajib diisi.
                            </strong>

                        </div>


                        <!-- ==================================================
                             FORM PERTANYAAN
                        =================================================== -->
                        <?php if (empty($form_penilaian)): ?>

                            <div class="alert alert-warning">

                                Belum ada pertanyaan aktif pada database.

                            </div>

                        <?php else: ?>


                            <?php foreach (
                                $form_penilaian
                                as $namaKategori => $kelompokList
                            ): ?>


                                <div class="card section-card mb-4">


                                    <div class="card-header bg-brand">

                                        <strong class="category-title">

                                            <?= htmlspecialchars(
                                                $namaKategori
                                            ); ?>

                                        </strong>

                                    </div>


                                    <div class="card-body p-0">


                                        <div class="table-responsive">


                                            <table
                                                class="table table-bordered table-custom"
                                            >


                                                <thead>

                                                    <tr>

                                                        <th style="width:70px;">
                                                            No
                                                        </th>

                                                        <th style="min-width:180px;">
                                                            Indeks Penilaian
                                                        </th>

                                                        <th style="min-width:280px;">
                                                            Bagian Penilaian
                                                        </th>

                                                        <th style="min-width:170px;">
                                                            Metode Penilaian
                                                        </th>

                                                        <th style="min-width:190px;">
                                                            Checklist
                                                        </th>

                                                        <th style="min-width:190px;">
                                                            Interpretasi
                                                        </th>

                                                        <th style="min-width:250px;">
                                                            Catatan
                                                            <span class="text-danger">*</span>
                                                        </th>

                                                    </tr>

                                                </thead>


                                                <tbody>


                                                    <?php foreach (
                                                        $kelompokList
                                                        as $kelompok
                                                    ): ?>


                                                        <?php

                                                        $jumlahItem =
                                                            count(
                                                                $kelompok['items']
                                                            );

                                                        ?>


                                                        <?php foreach (
                                                            $kelompok['items']
                                                            as $indexItem => $item
                                                        ): ?>


                                                            <?php

                                                            $itemId =
                                                                (int)$item['id'];

                                                            $oldChecklist =
                                                                $_POST['jawaban'][$itemId]['checklist']
                                                                ?? '';

                                                            $oldNilai =
                                                                $_POST['jawaban'][$itemId]['nilai']
                                                                ?? '';

                                                            $oldCatatan =
                                                                $_POST['jawaban'][$itemId]['catatan']
                                                                ?? '';

                                                            ?>


                                                            <tr
                                                                class="<?= $oldChecklist === 'DONE'
                                                                    ? 'row-done'
                                                                    : (
                                                                        $oldChecklist === 'UNDONE'
                                                                        ? 'row-undone'
                                                                        : ''
                                                                    );
                                                                ?>"
                                                            >


                                                                <?php if (
                                                                    $indexItem === 0
                                                                ): ?>

                                                                    <td
                                                                        rowspan="<?= $jumlahItem; ?>"
                                                                        class="text-center fw-bold"
                                                                    >

                                                                        <?= htmlspecialchars(
                                                                            $kelompok['nomor']
                                                                        ); ?>

                                                                    </td>


                                                                    <td
                                                                        rowspan="<?= $jumlahItem; ?>"
                                                                    >

                                                                        <strong>

                                                                            <?= htmlspecialchars(
                                                                                $kelompok['indeks']
                                                                            ); ?>

                                                                        </strong>

                                                                    </td>

                                                                <?php endif; ?>


                                                                <td>

                                                                    <?= htmlspecialchars(
                                                                        $item['bagian_penilaian']
                                                                    ); ?>

                                                                </td>


                                                                <td>

                                                                    <?= htmlspecialchars(
                                                                        $kelompok['metode']
                                                                    ); ?>

                                                                </td>


                                                                <td>

                                                                    <select
                                                                        name="jawaban[<?= $itemId; ?>][checklist]"
                                                                        class="form-select form-select-sm"
                                                                        required
                                                                        onchange="updateStatusRow(this)"
                                                                    >

                                                                        <option value="">
                                                                            -- Pilih --
                                                                        </option>

                                                                        <option
                                                                            value="DONE"
                                                                            <?= $oldChecklist === 'DONE'
                                                                                ? 'selected'
                                                                                : '';
                                                                            ?>
                                                                        >
                                                                            DONE - Sudah Melakukan
                                                                        </option>

                                                                        <option
                                                                            value="UNDONE"
                                                                            <?= $oldChecklist === 'UNDONE'
                                                                                ? 'selected'
                                                                                : '';
                                                                            ?>
                                                                        >
                                                                            UNDONE - Tidak Melakukan
                                                                        </option>

                                                                    </select>

                                                                </td>


                                                                <td>

                                                                    <select
                                                                        name="jawaban[<?= $itemId; ?>][nilai]"
                                                                        class="form-select form-select-sm score-box"
                                                                        required
                                                                        onchange="hitungTotalNilai()"
                                                                    >

                                                                        <option value="">
                                                                            Pilih Nilai
                                                                        </option>


                                                                        <?php foreach (
                                                                            $interpretasi_nilai
                                                                            as $nilai => $interpretasi
                                                                        ): ?>

                                                                            <option
                                                                                value="<?= $nilai; ?>"
                                                                                <?= (string)$oldNilai === (string)$nilai
                                                                                    ? 'selected'
                                                                                    : '';
                                                                                ?>
                                                                            >

                                                                                <?= $nilai; ?>

                                                                                -

                                                                                <?= htmlspecialchars(
                                                                                    $interpretasi
                                                                                ); ?>

                                                                            </option>

                                                                        <?php endforeach; ?>

                                                                    </select>

                                                                </td>


                                                                <td>

                                                                    <textarea
                                                                        name="jawaban[<?= $itemId; ?>][catatan]"
                                                                        class="form-control form-control-sm catatan-input"
                                                                        placeholder="Wajib isi catatan..."
                                                                        required
                                                                    ><?= htmlspecialchars($oldCatatan); ?></textarea>

                                                                </td>


                                                            </tr>


                                                        <?php endforeach; ?>


                                                    <?php endforeach; ?>


                                                </tbody>


                                            </table>


                                        </div>


                                    </div>


                                </div>


                            <?php endforeach; ?>


                        <?php endif; ?>


                        <!-- ==================================================
                             CATATAN UMUM
                        =================================================== -->
                        <div class="card section-card mb-4">


                            <div class="card-header bg-white">

                                <strong class="text-brand">

                                    <i class="fa-solid fa-note-sticky me-2"></i>

                                    CATATAN PENILAIAN UMUM

                                </strong>

                            </div>


                            <div class="card-body">


                                <label class="form-label fw-bold">

                                    Catatan Assessment Team

                                    <span class="text-danger">*</span>

                                </label>


                                <textarea
                                    name="catatan_umum"
                                    id="catatan_umum"
                                    class="form-control"
                                    rows="5"
                                    placeholder="Tuliskan hasil penilaian, evaluasi, kelebihan, kekurangan, dan rekomendasi..."
                                    required
                                ><?= htmlspecialchars(
                                    $_POST['catatan_umum'] ?? ''
                                ); ?></textarea>


                            </div>


                        </div>


                        <!-- ==================================================
                             TOTAL
                        =================================================== -->
                        <div class="row mb-4">


                            <div class="col-md-6 mb-3">

                                <div class="card total-card text-center h-100">

                                    <div class="card-body">

                                        <div class="text-muted mb-2">
                                            Total Indikator
                                        </div>

                                        <div
                                            class="total-value"
                                            id="total_indikator"
                                        >
                                            0
                                        </div>

                                    </div>

                                </div>

                            </div>


                            <div class="col-md-6 mb-3">

                                <div class="card total-card text-center h-100">

                                    <div class="card-body">

                                        <div class="text-muted mb-2">
                                            Total Nilai
                                        </div>

                                        <div
                                            class="total-value"
                                            id="total_nilai"
                                        >
                                            0
                                        </div>

                                    </div>

                                </div>

                            </div>


                        </div>


                        <!-- ==================================================
                             BUTTON
                        =================================================== -->
                        <div
                            class="d-flex justify-content-end gap-2 flex-wrap"
                        >


                            <button
                                type="reset"
                                class="btn btn-secondary"
                                id="btnReset"
                            >

                                <i class="fa-solid fa-rotate-left me-2"></i>

                                Reset

                            </button>


                            <button
                                type="submit"
                                class="btn btn-brand px-4"
                            >

                                <i class="fa-solid fa-floppy-disk me-2"></i>

                                Simpan Penilaian

                            </button>


                        </div>


                    </form>


                </div>

            </div>

        </div>

    </main>

</div>


<script>

    // ==========================================================
// FILTER PESERTA BERDASARKAN CABANG
// ==========================================================
function filterPesertaByCabang()
{
    const filterCabang =
        document.getElementById('filter_cabang');

    const selectPeserta =
        document.getElementById('select_peserta');


    const cabangDipilih =
        filterCabang.value.trim();


    // Reset pilihan staff
    selectPeserta.value = '';


    // Reset informasi staff
    resetInfoPeserta();


    // Ambil semua option peserta
    const semuaOption =
        selectPeserta.querySelectorAll(
            'option[data-cabang]'
        );


    semuaOption.forEach(function(option) {

        const cabangPeserta =
            (option.dataset.cabang || '').trim();


        // Jika semua cabang
        if (cabangDipilih === '') {

            option.hidden = false;

            return;
        }


        // Jika cabang cocok
        if (
            cabangPeserta.toLowerCase()
            === cabangDipilih.toLowerCase()
        ) {

            option.hidden = false;

        } else {

            option.hidden = true;
        }

    });


    // Kembali ke placeholder
    selectPeserta.value = '';
}


function updatePesertaInfo()
{
    const select =
        document.getElementById('select_peserta');

    const option =
        select.options[select.selectedIndex];


    if (!option || option.value === '') {

        resetInfoPeserta();

        return;
    }


    document.getElementById('info_nip').textContent =
        option.dataset.nip || '-';


    document.getElementById('info_jabatan').textContent =
        option.dataset.jabatan || '-';


    document.getElementById('info_cabang').textContent =
        option.dataset.cabang || '-';


    document.getElementById('info_batch').textContent =
        option.dataset.batch || '-';
}


// ==========================================================
// RESET INFO PESERTA
// ==========================================================
function resetInfoPeserta()
{
    document.getElementById('info_nip').textContent = '-';

    document.getElementById('info_jabatan').textContent = '-';

    document.getElementById('info_cabang').textContent = '-';

    document.getElementById('info_batch').textContent = '-';
}


// ==========================================================
// HITUNG TOTAL NILAI
// ==========================================================
function hitungTotalNilai()
{
    const semuaNilai =
        document.querySelectorAll(
            'select[name$="[nilai]"]'
        );

    let total = 0;

    let jumlahTerisi = 0;


    semuaNilai.forEach(function(select) {

        const nilai =
            parseInt(select.value || '0', 10);

        if (select.value !== '') {
            jumlahTerisi++;
        }

        total += nilai;
    });


    document.getElementById('total_indikator').textContent =
        semuaNilai.length;

    document.getElementById('total_nilai').textContent =
        total;
}


// ==========================================================
// UBAH TAMPILAN BARIS DONE / UNDONE
// ==========================================================
function updateStatusRow(select)
{
    const row =
        select.closest('tr');

    if (!row) {
        return;
    }


    row.classList.remove(
        'row-done',
        'row-undone'
    );


    if (select.value === 'DONE') {

        row.classList.add('row-done');

    } else if (select.value === 'UNDONE') {

        row.classList.add('row-undone');
    }
}


// ==========================================================
// VALIDASI SEBELUM SUBMIT
// ==========================================================
function confirmSubmit()
{
    const peserta =
        document.getElementById('select_peserta');


    if (peserta.value === '') {

        alert(
            'Silakan pilih Nama Staff terlebih dahulu.'
        );

        peserta.focus();

        return false;
    }


    const checklist =
        document.querySelectorAll(
            'select[name$="[checklist]"]'
        );


    for (
        let i = 0;
        i < checklist.length;
        i++
    ) {

        if (checklist[i].value === '') {

            alert(
                'Masih ada Checklist yang belum dipilih.'
            );

            checklist[i].focus();

            checklist[i]
                .closest('tr')
                ?.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

            return false;
        }
    }


    const nilai =
        document.querySelectorAll(
            'select[name$="[nilai]"]'
        );


    for (
        let i = 0;
        i < nilai.length;
        i++
    ) {

        if (nilai[i].value === '') {

            alert(
                'Masih ada Nilai yang belum dipilih.'
            );

            nilai[i].focus();

            nilai[i]
                .closest('tr')
                ?.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

            return false;
        }
    }


    const catatan =
        document.querySelectorAll(
            'textarea[name$="[catatan]"]'
        );


    for (
        let i = 0;
        i < catatan.length;
        i++
    ) {

        if (catatan[i].value.trim() === '') {

            alert(
                'Semua Catatan Penilaian wajib diisi.'
            );

            catatan[i].focus();

            catatan[i]
                .closest('tr')
                ?.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

            return false;
        }
    }


    const catatanUmum =
        document.getElementById('catatan_umum');


    if (catatanUmum.value.trim() === '') {

        alert(
            'Catatan Assessment Team wajib diisi.'
        );

        catatanUmum.focus();

        catatanUmum.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        return false;
    }


    return confirm(
        'Apakah Anda yakin ingin menyimpan seluruh Penilaian Staff Setelah 5 Bulan?'
    );
}


// ==========================================================
// RESET FORM
// ==========================================================
function handleReset()
{
    setTimeout(function() {

        resetInfoPeserta();

        document
            .querySelectorAll(
                'tr.row-done, tr.row-undone'
            )
            .forEach(function(row) {

                row.classList.remove(
                    'row-done',
                    'row-undone'
                );
            });


        hitungTotalNilai();

    }, 50);
}


// ==========================================================
// SAAT HALAMAN DIMUAT
// ==========================================================
document.addEventListener(
    'DOMContentLoaded',
    function() {

        hitungTotalNilai();

        updatePesertaInfo();


        const semuaChecklist =
            document.querySelectorAll(
                'select[name$="[checklist]"]'
            );


        semuaChecklist.forEach(function(select) {

            updateStatusRow(select);
        });


        const btnReset =
            document.getElementById('btnReset');


        if (btnReset) {

            btnReset.addEventListener(
                'click',
                handleReset
            );
        }

    }
);

</script>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>

</body>
</html>
<?php
exit;
}
?>
<?php
// ==========================================================
// DASHBOARD ASSESSMENT
// 3 MONTH REVIEW + AFTER OJT 2 MINGGU
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================================
// PROTEKSI LOGIN
// ==========================================================
if (empty($_SESSION['logged_in']) && empty($_SESSION['admin_username'])) {

    header("Location: ../login.php");
    exit;
}


// ==========================================================
// DATABASE
// ==========================================================
$host   = "localhost";
$user   = "root";
$pass   = "26reijuara!";
$dbname = "db_cbt_rei";

$conn = new mysqli(
    $host,
    $user,
    $pass,
    $dbname
);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// ==========================================================
// BASE URL
// ==========================================================
$base_url = '/hr_raja_emas/cbt_rei';


// ==========================================================
// HELPER
// ==========================================================
function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function tableExists($conn, $table)
{
    $table = $conn->real_escape_string($table);

    $result = $conn->query("
        SHOW TABLES LIKE '{$table}'
    ");

    return $result && $result->num_rows > 0;
}


function columnExists($conn, $table, $column)
{
    $table  = $conn->real_escape_string($table);
    $column = $conn->real_escape_string($column);

    $result = $conn->query("
        SHOW COLUMNS
        FROM `{$table}`
        LIKE '{$column}'
    ");

    return $result && $result->num_rows > 0;
}


function findColumn(
    $conn,
    $table,
    $possibleColumns
) {

    foreach ($possibleColumns as $column) {

        if (
            columnExists(
                $conn,
                $table,
                $column
            )
        ) {

            return $column;
        }
    }

    return null;
}


// ==========================================================
// DETEKSI TABEL PESERTA
// ==========================================================
if (!tableExists($conn, 'peserta')) {
    die("Tabel peserta tidak ditemukan.");
}


$kolomPesertaId = findColumn(
    $conn,
    'peserta',
    [
        'id'
    ]
);


$kolomNama = findColumn(
    $conn,
    'peserta',
    [
        'nama_peserta',
        'nama_lengkap',
        'nama'
    ]
);


$kolomNip = findColumn(
    $conn,
    'peserta',
    [
        'nip',
        'nomor_ujian',
        'username'
    ]
);


$kolomJabatan = findColumn(
    $conn,
    'peserta',
    [
        'jabatan',
        'posisi'
    ]
);


$kolomCabang = findColumn(
    $conn,
    'peserta',
    [
        'cabang',
        'nama_cabang',
        'store'
    ]
);


$kolomBatch = findColumn(
    $conn,
    'peserta',
    [
        'batch',
        'batch_training',
        'batch_id'
    ]
);


if (!$kolomPesertaId || !$kolomNama) {

    die("
        <div style='
            font-family:Arial;
            padding:30px;
            background:#f8d7da;
            color:#721c24;
        '>
            Struktur tabel peserta tidak sesuai.
            Minimal harus mempunyai id dan nama peserta.
        </div>
    ");
}


// ==========================================================
// AMBIL DATA PESERTA
// ==========================================================
$sqlPeserta = "
    SELECT
        `$kolomPesertaId` AS id,
        `$kolomNama` AS nama
";


if ($kolomNip) {

    $sqlPeserta .= ",
        `$kolomNip` AS nip";

} else {

    $sqlPeserta .= ",
        '' AS nip";
}


if ($kolomJabatan) {

    $sqlPeserta .= ",
        `$kolomJabatan` AS jabatan";

} else {

    $sqlPeserta .= ",
        '' AS jabatan";
}


if ($kolomCabang) {

    $sqlPeserta .= ",
        `$kolomCabang` AS cabang";

} else {

    $sqlPeserta .= ",
        '' AS cabang";
}


if ($kolomBatch) {

    $sqlPeserta .= ",
        `$kolomBatch` AS batch";

} else {

    $sqlPeserta .= ",
        '' AS batch";
}


$sqlPeserta .= "
    FROM peserta
    ORDER BY
        cabang ASC,
        nama ASC
";


$resultPeserta =
    $conn->query($sqlPeserta);


$pesertaList = [];

$cabangList = [];


if ($resultPeserta) {

    while (
        $row = $resultPeserta->fetch_assoc()
    ) {

        $pesertaList[] = $row;

        $cabang = trim(
            $row['cabang'] ?? ''
        );

        if ($cabang !== '') {

            $cabangList[$cabang] = $cabang;
        }
    }
}


ksort(
    $cabangList,
    SORT_NATURAL | SORT_FLAG_CASE
);


// ==========================================================
// DETEKSI TABEL 3 MONTH REVIEW
// ==========================================================
$has3Month =
    tableExists(
        $conn,
        'review_3month'
    );


// ==========================================================
// QUERY DATA 3 MONTH REVIEW
// ==========================================================
$reviewList = [];

$reviewMap = [];

if ($has3Month) {

    $sqlReview = "
        SELECT

            r.id,

            r.id_peserta,

            r.tanggal_penilaian,

            r.trainer_id,

            r.trainer_nama,

            r.catatan_umum,

            r.total_indikator,

            r.total_nilai,

            r.created_at,

            p.nama_peserta,

            p.nip,

            p.jabatan,

            p.cabang,

            p.batch

        FROM review_3month r

        INNER JOIN peserta p
            ON p.`$kolomPesertaId`
            = r.id_peserta

        ORDER BY
            r.tanggal_penilaian DESC,
            r.id DESC
    ";


    $resultReview =
        $conn->query($sqlReview);


    if ($resultReview) {

        while (
            $row = $resultReview->fetch_assoc()
        ) {

            $maxNilai =
                ((int)$row['total_indikator']) * 5;

            $persentase = 0;

            if ($maxNilai > 0) {

                $persentase =
                    (
                        (float)$row['total_nilai']
                        /
                        $maxNilai
                    ) * 100;
            }


            $row['persentase'] =
                round(
                    $persentase,
                    2
                );


            $reviewList[] = $row;


            /*
             * Jika peserta mempunyai beberapa review,
             * yang terbaru akan digunakan untuk status utama.
             */
            if (
                !isset(
                    $reviewMap[
                        $row['id_peserta']
                    ]
                )
            ) {

                $reviewMap[
                    $row['id_peserta']
                ] = $row;
            }
        }
    }
}


// ==========================================================
// DETEKSI TABEL CHECKPOINT OJT
// ==========================================================
$hasCheckpoint =
    tableExists(
        $conn,
        'ojt_checkpoint'
    );


// ==========================================================
// CARI CHECKPOINT 2 MINGGU
// ==========================================================
$idCheckpoint2Minggu = null;

$namaCheckpoint2Minggu =
    '2 Minggu - After OJT';


if ($hasCheckpoint) {

    $stmtCP =
        $conn->prepare("
            SELECT
                id,
                nama_checkpoint
            FROM ojt_checkpoint
            WHERE kode_checkpoint = ?
            LIMIT 1
        ");

    if ($stmtCP) {

        $kodeCP = '2_MINGGU';

        $stmtCP->bind_param(
            "s",
            $kodeCP
        );

        $stmtCP->execute();

        $resultCP =
            $stmtCP->get_result();

        if (
            $resultCP
            &&
            $resultCP->num_rows > 0
        ) {

            $cp = $resultCP->fetch_assoc();

            $idCheckpoint2Minggu =
                (int)$cp['id'];

            $namaCheckpoint2Minggu =
                $cp['nama_checkpoint'];
        }

        $stmtCP->close();
    }
}


// ==========================================================
// DETEKSI STRUKTUR OJT
// ==========================================================
$ojtTable = null;
$ojtColumns = [];


// ==========================================================
// DAFTAR KANDIDAT TABEL HASIL OJT
// ==========================================================
$candidateTables = [

    'ojt_self_assessment',
    'ojt_assessment',
    'ojt_penilaian',
    'ojt_evidence',
    'ojt_hasil',
    'ojt_submission',
    'ojt_submissions',
    'self_assessment',
    'self_assessments',
    'assessment_ojt',
    'hasil_ojt'
];


foreach ($candidateTables as $candidate) {

    if (!tableExists($conn, $candidate)) {
        continue;
    }


    $resultColumns =
        $conn->query("
            SHOW COLUMNS
            FROM `$candidate`
        ");


    if (!$resultColumns) {
        continue;
    }


    $cols = [];

    while (
        $c = $resultColumns->fetch_assoc()
    ) {

        $cols[] =
            $c['Field'];
    }


    $hasPesertaColumn = false;

    foreach (
        [
            'id_peserta',
            'peserta_id'
        ]
        as $possible
    ) {

        if (
            in_array(
                $possible,
                $cols,
                true
            )
        ) {

            $hasPesertaColumn = true;
            break;
        }
    }


    if ($hasPesertaColumn) {

        $ojtTable = $candidate;
        $ojtColumns = $cols;

        break;
    }
}


// ==========================================================
// DETEKSI KOLOM OJT
// ==========================================================
$ojtIdColumn = null;
$ojtPesertaColumn = null;
$ojtIndikatorColumn = null;
$ojtCheckpointColumn = null;
$ojtTemplateColumn = null;
$ojtFileColumn = null;
$ojtEvidenceColumn = null;
$ojtDateColumn = null;
$ojtStatusColumn = null;


if ($ojtTable) {

    $ojtIdColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'id'
            ]
        );


    $ojtPesertaColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'id_peserta',
                'peserta_id'
            ]
        );


    $ojtIndikatorColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'id_indikator',
                'indikator_id'
            ]
        );


    $ojtCheckpointColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'id_checkpoint',
                'checkpoint_id'
            ]
        );


    $ojtTemplateColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'id_template',
                'template_id'
            ]
        );


    $ojtFileColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'file_path',
                'filepath',
                'file',
                'filename',
                'file_name',
                'evidence_file',
                'path_file',
                'attachment'
            ]
        );


    $ojtEvidenceColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'evidence',
                'evidence_url',
                'url_evidence',
                'file_url'
            ]
        );


    $ojtDateColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'assessment_date',
                'tanggal_penilaian',
                'tanggal',
                'created_at'
            ]
        );


    $ojtStatusColumn =
        findColumn(
            $conn,
            $ojtTable,
            [
                'status',
                'status_submission',
                'submission_status'
            ]
        );
}


// ==========================================================
// AMBIL DATA OJT
// ==========================================================
$ojtList = [];

$ojtMap = [];

$ojtTotalSubmission = 0;


if (
    $ojtTable
    &&
    $ojtPesertaColumn
) {

    $selectOjt = "
        SELECT
            o.*
        FROM
            `$ojtTable` o
    ";


    $where = [];

    if ($ojtCheckpointColumn) {

        if ($idCheckpoint2Minggu !== null) {

            $where[] =
                "o.`$ojtCheckpointColumn` = "
                .
                (int)$idCheckpoint2Minggu;
        }
    }


    if (!empty($where)) {

        $selectOjt .=
            " WHERE "
            .
            implode(
                " AND ",
                $where
            );
    }


    $selectOjt .= "
        ORDER BY
            o."
        .
        (
            $ojtDateColumn
            ?: (
                $ojtIdColumn
                ?: $ojtPesertaColumn
            )
        )
        .
        " DESC
    ";


    $resultOjt =
        $conn->query($selectOjt);


    if ($resultOjt) {

        while (
            $row = $resultOjt->fetch_assoc()
        ) {

            $idPesertaOjt =
                (int)(
                    $row[
                        $ojtPesertaColumn
                    ]
                    ?? 0
                );


            $fileValue = '';

            if (
                $ojtFileColumn
                &&
                isset(
                    $row[$ojtFileColumn]
                )
            ) {

                $fileValue =
                    trim(
                        (string)
                        $row[$ojtFileColumn]
                    );
            }


            if (
                $fileValue === ''
                &&
                $ojtEvidenceColumn
                &&
                isset(
                    $row[$ojtEvidenceColumn]
                )
            ) {

                $fileValue =
                    trim(
                        (string)
                        $row[$ojtEvidenceColumn]
                    );
            }


            $tanggalOjt = '';

            if (
                $ojtDateColumn
                &&
                isset(
                    $row[$ojtDateColumn]
                )
            ) {

                $tanggalOjt =
                    $row[$ojtDateColumn];
            }


            $statusOjt = '';

            if (
                $ojtStatusColumn
                &&
                isset(
                    $row[$ojtStatusColumn]
                )
            ) {

                $statusOjt =
                    $row[$ojtStatusColumn];
            }


            $row['_id_peserta'] =
                $idPesertaOjt;

            $row['_file'] =
                $fileValue;

            $row['_tanggal'] =
                $tanggalOjt;

            $row['_status'] =
                $statusOjt;


            $ojtList[] =
                $row;


            /*
             * Tandai peserta sudah submit OJT.
             */
            if (
                $idPesertaOjt > 0
            ) {

                if (
                    !isset(
                        $ojtMap[
                            $idPesertaOjt
                        ]
                    )
                ) {

                    $ojtMap[
                        $idPesertaOjt
                    ] = [];
                }


                $ojtMap[
                    $idPesertaOjt
                ][] = $row;
            }


            $ojtTotalSubmission++;
        }
    }
}


// ==========================================================
// AMBIL DETAIL INDIKATOR OJT
// ==========================================================
$ojtIndikatorMap = [];

if (
    tableExists(
        $conn,
        'ojt_indikator'
    )
) {

    $resultInd =
        $conn->query("
            SELECT
                id,
                index_name,
                evidence_description,
                id_template,
                id_kategori
            FROM ojt_indikator
            ORDER BY
                id ASC
        ");


    if ($resultInd) {

        while (
            $row = $resultInd->fetch_assoc()
        ) {

            $ojtIndikatorMap[
                (int)$row['id']
            ] = $row;
        }
    }
}


// ==========================================================
// HITUNG TOTAL INDIKATOR 2 MINGGU
// ==========================================================
$totalIndikatorOjt = 0;


if (
    $idCheckpoint2Minggu !== null
    &&
    tableExists(
        $conn,
        'ojt_indikator'
    )
    &&
    tableExists(
        $conn,
        'ojt_template'
    )
) {

    $stmtTotalInd =
        $conn->prepare("
            SELECT
                COUNT(i.id) AS total
            FROM ojt_indikator i
            INNER JOIN ojt_template t
                ON t.id = i.id_template
            WHERE
                t.id_checkpoint = ?
                AND i.is_active = 1
        ");


    if ($stmtTotalInd) {

        $stmtTotalInd->bind_param(
            "i",
            $idCheckpoint2Minggu
        );

        $stmtTotalInd->execute();

        $rTotalInd =
            $stmtTotalInd->get_result();

        if (
            $rTotalInd
            &&
            $rTotalInd->num_rows > 0
        ) {

            $totalIndikatorOjt =
                (int)
                $rTotalInd
                    ->fetch_assoc()['total'];
        }

        $stmtTotalInd->close();
    }
}


// ==========================================================
// HASIL 5 MONTH REVIEW - DATA TERBARU PER PESERTA
$has5Month = tableExists($conn, 'review_5month');
$review5List = [];
$review5Map = [];
if ($has5Month) {
    $sqlReview5 = "SELECT r.id,r.id_peserta,r.tanggal_penilaian,r.trainer_id,r.trainer_nama,r.catatan_umum,r.total_indikator,r.total_nilai,r.created_at,p.`$kolomNama` AS nama_peserta," . ($kolomNip ? "p.`$kolomNip`" : "''") . " AS nip," . ($kolomJabatan ? "p.`$kolomJabatan`" : "''") . " AS jabatan," . ($kolomCabang ? "p.`$kolomCabang`" : "''") . " AS cabang," . ($kolomBatch ? "p.`$kolomBatch`" : "''") . " AS batch FROM review_5month r INNER JOIN peserta p ON p.`$kolomPesertaId`=r.id_peserta ORDER BY r.tanggal_penilaian DESC,r.id DESC";
    $resultReview5=$conn->query($sqlReview5);
    if($resultReview5){while($row=$resultReview5->fetch_assoc()){ $maxNilai5=((int)$row['total_indikator'])*5; $row['persentase']=$maxNilai5>0?round(((float)$row['total_nilai']/$maxNilai5)*100,2):0; $review5List[]=$row; if(!isset($review5Map[$row['id_peserta']])) $review5Map[$row['id_peserta']]=$row; }}
}
$total5Month=count($review5List);
$totalBelum5Month=max(0,count($pesertaList)-count($review5Map));

// BUAT SUMMARY PER PESERTA
// ==========================================================
$summary = [];


foreach ($pesertaList as $peserta) {

    $id =
        (int)$peserta['id'];


    $review =
        $reviewMap[$id]
        ?? null;

    $review5 =
        $review5Map[$id]
        ?? null;


    $ojtRows =
        $ojtMap[$id]
        ?? [];


    /*
     * OJT dianggap selesai apabila jumlah
     * submission >= jumlah indikator.
     */
    $jumlahOjt =
        count($ojtRows);


    if (
        $totalIndikatorOjt > 0
    ) {

        $ojtStatus =
            $jumlahOjt >=
            $totalIndikatorOjt
            ? 'LENGKAP'
            : (
                $jumlahOjt > 0
                ? 'SEBAGIAN'
                : 'BELUM'
            );

    } else {

        $ojtStatus =
            $jumlahOjt > 0
            ? 'SUDAH'
            : 'BELUM';
    }


    $summary[] = [

        'id' =>
            $id,

        'nama' =>
            $peserta['nama'],

        'nip' =>
            $peserta['nip'],

        'jabatan' =>
            $peserta['jabatan'],

        'cabang' =>
            $peserta['cabang'],

        'batch' =>
            $peserta['batch'],

        'review' =>
            $review,

        'review5' =>
            $review5,

        'ojt_count' =>
            $jumlahOjt,

        'ojt_status' =>
            $ojtStatus
    ];
}


// ==========================================================
// STATISTIK
// ==========================================================
$totalPeserta =
    count($pesertaList);


$total3Month =
    count($reviewList);


$totalOjtPeserta =
    count($ojtMap);


$totalOjtLengkap = 0;

$totalOjtSebagian = 0;

$totalOjtBelum = 0;


foreach ($summary as $s) {

    if ($s['ojt_status'] === 'LENGKAP') {

        $totalOjtLengkap++;

    } elseif (
        $s['ojt_status'] === 'SEBAGIAN'
    ) {

        $totalOjtSebagian++;

    } else {

        $totalOjtBelum++;
    }
}


$totalBelum3Month =
    max(
        0,
        $totalPeserta
        -
        count($reviewMap)
    );


// ==========================================================
// AMBIL DATA KATEGORI 3 MONTH
// ==========================================================
$kategori3Month = [];

if (
    tableExists(
        $conn,
        'kategori_3month_review'
    )
) {

    $resultKategori =
        $conn->query("
            SELECT
                id,
                nama_kategori,
                urutan
            FROM kategori_3month_review
            WHERE status = 1
            ORDER BY urutan ASC
        ");


    if ($resultKategori) {

        while (
            $row = $resultKategori->fetch_assoc()
        ) {

            $kategori3Month[] =
                $row;
        }
    }
}


// ==========================================================
// HASIL 5 MONTH REVIEW
// ==========================================================
$has5Month = tableExists($conn, 'review_5month');
$review5List = [];
$review5Map = [];

if ($has5Month) {
    $sqlReview5 = "
        SELECT r.id, r.id_peserta, r.tanggal_penilaian,
               r.trainer_id, r.trainer_nama, r.catatan_umum,
               r.total_indikator, r.total_nilai, r.created_at,
               p.nama_peserta,
               " . ($kolomNip ? "p.`$kolomNip`" : "''") . " AS nip,
               " . ($kolomJabatan ? "p.`$kolomJabatan`" : "''") . " AS jabatan,
               " . ($kolomCabang ? "p.`$kolomCabang`" : "''") . " AS cabang,
               " . ($kolomBatch ? "p.`$kolomBatch`" : "''") . " AS batch
        FROM review_5month r
        INNER JOIN peserta p ON p.`$kolomPesertaId` = r.id_peserta
        ORDER BY r.tanggal_penilaian DESC, r.id DESC
    ";

    $resultReview5 = $conn->query($sqlReview5);
    if ($resultReview5) {
        while ($row = $resultReview5->fetch_assoc()) {
            $maxNilai5 = ((int)$row['total_indikator']) * 5;
            $row['persentase'] = $maxNilai5 > 0
                ? round(((float)$row['total_nilai'] / $maxNilai5) * 100, 2)
                : 0;
            $review5List[] = $row;
            if (!isset($review5Map[$row['id_peserta']])) {
                $review5Map[$row['id_peserta']] = $row;
            }
        }
    }
}

$total5Month = count($review5List);
$totalBelum5Month = max(0, $totalPeserta - count($review5Map));

// ==========================================================
// URL DETAIL EVIDENCE
// ==========================================================
// File yang disimpan relatif terhadap document root
function buildEvidenceUrl($file)
{
    $file = trim((string)$file);

    if ($file === '') {
        return '';
    }


    // Jika sudah URL lengkap
    if (
        preg_match(
            '#^https?://#i',
            $file
        )
    ) {

        return $file;
    }


    // Normalisasi slash
    $file =
        str_replace(
            '\\',
            '/',
            $file
        );


    /*
     * Jika sudah dimulai slash
     */
    if (
        substr(
            $file,
            0,
            1
        ) === '/'
    ) {

        return $file;
    }


    /*
     * Jika tersimpan uploads...
     */
    if (
        strpos(
            $file,
            'uploads/'
        ) === 0
        ||
        strpos(
            $file,
            'upload/'
        ) === 0
        ||
        strpos(
            $file,
            'uploads_all/'
        ) === 0
    ) {

        return $file;
    }


    /*
     * Default.
     */
    return $file;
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
    Dashboard Assessment - CBT REI
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
>


<style>

:root {

    --bg-dark: #230b20;

    --brand: #421a40;

    --brand-hover: #2f122d;

    --gold: #d4af37;

    --page: #f4f6f9;

    --green: #198754;

    --red: #dc3545;

    --orange: #fd7e14;

    --blue: #0d6efd;
}


* {
    box-sizing: border-box;
}


body {

    margin: 0;

    background:
        var(--page);

    color: #172033;

    font-family:
        "Segoe UI",
        Roboto,
        Arial,
        sans-serif;
}


.content {

    padding:
        25px 28px 40px;
}


.dashboard-header {

    background:
        var(--brand);

    color:
        white;

    border-radius:
        16px;

    padding:
        22px 25px;

    margin-bottom:
        22px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,.08);
}


.dashboard-title {

    font-size:
        22px;

    font-weight:
        800;

    margin:
        0;
}


.dashboard-subtitle {

    opacity:
        .8;

    font-size:
        13px;
}


.stat-card {

    border:
        none;

    border-radius:
        14px;

    overflow:
        hidden;

    box-shadow:
        0 4px 15px
        rgba(0,0,0,.06);

    transition:
        .2s;
}


.stat-card:hover {

    transform:
        translateY(-2px);
}


.stat-card .card-body {

    padding:
        20px;
}


.stat-icon {

    width:
        48px;

    height:
        48px;

    border-radius:
        12px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    font-size:
        20px;
}


.icon-purple {
    background:#f1e9f2;
    color:var(--brand);
}


.icon-green {
    background:#e8f7ee;
    color:var(--green);
}


.icon-orange {
    background:#fff1e6;
    color:var(--orange);
}


.icon-blue {
    background:#e8f1ff;
    color:var(--blue);
}


.stat-number {

    font-size:
        28px;

    font-weight:
        800;

    line-height:
        1;
}


.stat-label {

    color:
        #6b7280;

    font-size:
        13px;

    margin-top:
        6px;
}


.filter-card {

    background:
        white;

    border:
        none;

    border-radius:
        14px;

    box-shadow:
        0 4px 15px
        rgba(0,0,0,.05);

    padding:
        20px;

    margin-bottom:
        20px;
}


.filter-title {

    font-weight:
        800;

    color:
        var(--brand);

    margin-bottom:
        15px;
}


.form-control,
.form-select {

    min-height:
        42px;

    border-radius:
        8px;

    border-color:
        #d8dee7;
}


.form-control:focus,
.form-select:focus {

    border-color:
        var(--brand);

    box-shadow:
        0 0 0 .2rem
        rgba(66,26,64,.1);
}


.result-card {

    background:
        white;

    border:
        none;

    border-radius:
        14px;

    box-shadow:
        0 4px 15px
        rgba(0,0,0,.05);

    overflow:
        hidden;

    margin-bottom:
        20px;
}


.result-card-header {

    padding:
        16px 20px;

    border-bottom:
        1px solid #edf0f4;

    display:
        flex;

    justify-content:
        space-between;

    align-items:
        center;

    flex-wrap:
        wrap;

    gap:
        10px;
}


.badge-status {

    padding:
        7px 10px;

    border-radius:
        20px;

    font-size:
        11px;

    font-weight:
        700;
}


.status-sudah {

    background:
        #d1e7dd;

    color:
        #0f5132;
}


.status-belum {

    background:
        #f8d7da;

    color:
        #842029;
}


.status-sebagian {

    background:
        #fff3cd;

    color:
        #664d03;
}


.status-lengkap {

    background:
        #d1e7dd;

    color:
        #0f5132;
}


.btn-brand {

    background:
        var(--brand);

    color:
        white;

    border:
        none;
}


.btn-brand:hover {

    background:
        var(--brand-hover);

    color:
        white;
}


.detail-label {

    color:
        #6b7280;

    font-size:
        12px;

    margin-bottom:
        2px;
}


.detail-value {

    font-weight:
        700;

    font-size:
        14px;
}


.info-box {

    background:
        #f8fafc;

    border:
        1px solid #e8ebf0;

    border-radius:
        10px;

    padding:
        12px;
}


.score-big {

    font-size:
        32px;

    font-weight:
        800;

    color:
        var(--brand);
}


.category-header {

    background:
        var(--brand);

    color:
        white;

    padding:
        10px 14px;

    font-weight:
        700;
}


.progress {

    height:
        8px;

    border-radius:
        20px;
}


.empty-state {

    padding:
        50px 20px;

    text-align:
        center;

    color:
        #6b7280;
}


.nav-tabs .nav-link {

    color:
        var(--brand);

    font-weight:
        700;
}


.nav-tabs .nav-link.active {

    color:
        white;

    background:
        var(--brand);

    border-color:
        var(--brand);
}


.evidence-link {

    word-break:
        break-all;

    font-size:
        12px;
}


@media(max-width:991px) {

    .content {

        padding:
            15px;
    }

}


@media(max-width:768px) {

    .dashboard-title {

        font-size:
            18px;
    }

    .stat-number {

        font-size:
            24px;
    }

    .table-responsive {

        overflow-x:
            auto;
    }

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
        var(--gold-soft, #fdf3d5);

    border:
        1px solid #f1d778;

    color: #8a6d1d;

    border-radius: 20px;

    font-size: 13px;

    font-weight: 700;

    white-space: nowrap;
}

/* =========================================================
   TABLE (RESPONSIVE, AUTO LAYOUT)
   Diperbaiki: table-layout auto + tanpa persentase lebar
   kolom fix per-index (sumber tabrakan kolom saat tabel
   punya jumlah kolom lebih dari 8, mis. tab Semua Assessment
   & 5 Month Review yang lebih dari 8 kolom).
========================================================= */

.table-responsive {

    width: 100%;

    overflow-x: auto;

    -webkit-overflow-scrolling: touch;

    border-radius: 12px;
}

.table {

    width: 100%;

    margin: 0;

    table-layout: auto;

    border-collapse:
        separate;

    border-spacing: 0;
}

.table thead th {

    background:
        var(--bg-header, #f8fafc) !important;

    color: #111827 !important;

    font-size: 13px;

    font-weight: 700;

    padding:
        14px 14px;

    border-bottom:
        1px solid #dfe4ea;

    vertical-align: middle;

    white-space: nowrap;

    text-align: left;
}

/* =========================================================
   BODY
========================================================= */

.table tbody td {

    padding:
        14px 14px;

    border-bottom:
        1px solid #e3e7ed;

    vertical-align: middle;

    color: #374151;

    font-size: 13.5px;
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
   NAME (kolom nama boleh wrap, tidak dipotong)
========================================================= */

.table tbody td:first-child .fw-bold,
.table tbody td:nth-child(2) strong {

    display: block;

    color: #172033 !important;

    font-size: 14px;

    font-weight: 700;

    line-height: 1.45;

    white-space: normal;

    overflow-wrap: anywhere;
}

.table tbody td small,
.table tbody td .small {

    display: block;

    margin-top: 4px;

    color: #7b8492 !important;

    font-size: 12.5px;

    white-space: normal;
}

/* =========================================================
   ANSWER / PREVIEW TEXT
========================================================= */

.text-preview {

    max-width: 260px;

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

.table td.text-success {

    color: #168344 !important;

    font-size: 15px !important;

    font-weight: 700 !important;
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

/* =========================================================
   LEBAR MINIMUM PER TABEL
   (memicu scroll horizontal di layar sempit alih-alih
   membuat kolom saling tabrakan / menumpuk)
========================================================= */

#tableSummary  { min-width: 1150px; }
#table3Month   { min-width: 1250px; }
#tableOjt      { min-width: 950px;  }
#table5Month   { min-width: 1150px; }

</style>

</head>


<body>


<?php

$navbarPath =
    __DIR__ . '/../navbar.php';

if (
    file_exists(
        $navbarPath
    )
) {

    include $navbarPath;
}

?>


<div class="wrapper d-flex">


<?php

$sidebarPath =
    __DIR__ . '/../sidebar.php';

if (
    file_exists(
        $sidebarPath
    )
) {

    include $sidebarPath;
}

?>


<main class="content flex-grow-1">


<!-- ======================================================
     HEADER
====================================================== -->

<div class="dashboard-header">

    <div
        class="d-flex justify-content-between
        align-items-center flex-wrap gap-3"
    >

        <div>

            <h1 class="dashboard-title">

                <i class="fa-solid fa-chart-line me-2"></i>

                DASHBOARD HASIL ASSESSMENT

            </h1>

            <div class="dashboard-subtitle mt-1">

                3 Month Review & After OJT 2 Minggu & 5 Month Review

            </div>

        </div>


        <div class="d-flex align-items-center gap-2">

            <a href="?page=5month" class="btn btn-light btn-sm fw-bold">
                <i class="fa-solid fa-clipboard-check me-1"></i>
                Input 5 Month Review
            </a>

            <span class="badge bg-light text-dark p-2">

                <i class="fa-solid fa-users me-1"></i>

                <?= number_format($totalPeserta); ?>
                Peserta

            </span>

        </div>

    </div>

</div>


<!-- ======================================================
     STATISTIK
====================================================== -->

<div class="row g-3 mb-4">


    <div class="col-6 col-xl-3">

        <div class="card stat-card h-100">

            <div class="card-body">

                <div
                    class="d-flex
                    justify-content-between
                    align-items-center"
                >

                    <div>

                        <div class="stat-number">

                            <?= number_format(
                                $totalPeserta
                            ); ?>

                        </div>

                        <div class="stat-label">

                            Total Staff

                        </div>

                    </div>


                    <div class="stat-icon icon-purple">

                        <i class="fa-solid fa-users"></i>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <div class="col-6 col-xl-3">

        <div class="card stat-card h-100">

            <div class="card-body">

                <div
                    class="d-flex
                    justify-content-between
                    align-items-center"
                >

                    <div>

                        <div class="stat-number">

                            <?= number_format(
                                $total3Month
                            ); ?>

                        </div>

                        <div class="stat-label">

                            3 Month Review

                        </div>

                    </div>


                    <div class="stat-icon icon-green">

                        <i class="fa-solid fa-clipboard-check"></i>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <div class="col-6 col-xl-3">

        <div class="card stat-card h-100">

            <div class="card-body">

                <div
                    class="d-flex
                    justify-content-between
                    align-items-center"
                >

                    <div>

                        <div class="stat-number">

                            <?= number_format(
                                $totalOjtPeserta
                            ); ?>

                        </div>

                        <div class="stat-label">

                            OJT 2 Minggu

                        </div>

                    </div>


                    <div class="stat-icon icon-orange">

                        <i class="fa-solid fa-cloud-arrow-up"></i>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <div class="col-6 col-xl-3">

        <div class="card stat-card h-100">

            <div class="card-body">

                <div
                    class="d-flex
                    justify-content-between
                    align-items-center"
                >

                    <div>

                        <div class="stat-number">

                            <?= number_format(
                                $totalBelum3Month
                            ); ?>

                        </div>

                        <div class="stat-label">

                            Belum 3 Month Review

                        </div>

                    </div>


                    <div class="stat-icon icon-blue">

                        <i class="fa-solid fa-clock"></i>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- ======================================================
     FILTER
====================================================== -->

<div class="filter-card">

    <div class="filter-title">

        <i class="fa-solid fa-filter me-2"></i>

        FILTER DATA

    </div>


    <div class="row g-3">


        <div class="col-md-3">

            <label class="form-label fw-bold">

                Cabang

            </label>

            <select
                id="filterCabang"
                class="form-select"
            >

                <option value="">
                    Semua Cabang
                </option>

                <?php foreach (
                    $cabangList
                    as $cabang
                ): ?>

                    <option
                        value="<?= e($cabang); ?>"
                    >

                        <?= e($cabang); ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="col-md-3">

            <label class="form-label fw-bold">

                Staff

            </label>

            <select
                id="filterStaff"
                class="form-select"
            >

                <option value="">
                    Semua Staff
                </option>

                <?php foreach (
                    $pesertaList
                    as $p
                ): ?>

                    <option
                        value="<?= (int)$p['id']; ?>"
                        data-cabang="<?= e($p['cabang']); ?>"
                    >

                        <?= e($p['nama']); ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="col-md-2">

            <label class="form-label fw-bold">

                Assessment

            </label>

            <select
                id="filterAssessment"
                class="form-select"
            >

                <option value="">
                    Semua
                </option>

                <option value="3month">
                    3 Month Review
                </option>

                <option value="ojt">
                    OJT 2 Minggu
                </option>

                <option value="5month">
                    5 Month Review
                </option>

            </select>

        </div>


        <div class="col-md-2">

            <label class="form-label fw-bold">

                Dari Tanggal

            </label>

            <input
                type="date"
                id="filterDari"
                class="form-control"
            >

        </div>


        <div class="col-md-2">

            <label class="form-label fw-bold">

                Sampai Tanggal

            </label>

            <input
                type="date"
                id="filterSampai"
                class="form-control"
            >

        </div>


        <div class="col-md-8">

            <label class="form-label fw-bold">

                Pencarian

            </label>

            <div class="input-group">

                <span class="input-group-text">

                    <i class="fa-solid fa-magnifying-glass"></i>

                </span>

                <input
                    type="text"
                    id="searchData"
                    class="form-control"
                    placeholder="Cari nama, NIP, jabatan, cabang, batch..."
                >

            </div>

        </div>


        <div class="col-md-4 d-flex align-items-end">

            <button
                type="button"
                class="btn btn-secondary w-100"
                onclick="resetFilter()"
            >

                <i class="fa-solid fa-rotate-left me-2"></i>

                Reset Filter

            </button>

        </div>


    </div>

</div>


<!-- ======================================================
     TABS
====================================================== -->

<ul
    class="nav nav-tabs mb-3"
    id="assessmentTabs"
>


    <li class="nav-item">

        <button
            class="nav-link active"
            data-bs-toggle="tab"
            data-bs-target="#tabSemua"
        >

            <i class="fa-solid fa-table me-1"></i>

            Semua Assessment

        </button>

    </li>


    <li class="nav-item">

        <button
            class="nav-link"
            data-bs-toggle="tab"
            data-bs-target="#tab3Month"
        >

            <i class="fa-solid fa-clipboard-check me-1"></i>

            3 Month Review

        </button>

    </li>


    <li class="nav-item">

        <button
            class="nav-link"
            data-bs-toggle="tab"
            data-bs-target="#tabOjt"
        >

            <i class="fa-solid fa-cloud-arrow-up me-1"></i>

            After OJT 2 Minggu

        </button>

    </li>

    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab5Month">
            <i class="fa-solid fa-clipboard-check me-1"></i>
            5 Month Review
        </button>
    </li>

</ul>


<div class="tab-content">


<!-- ======================================================
     TAB SEMUA
====================================================== -->

<div
    class="tab-pane fade show active"
    id="tabSemua"
>


<div class="result-card">


    <div class="result-card-header">

        <div>

            <strong>

                Rekap Assessment Staff

            </strong>

            <div class="small text-muted">

                Menampilkan status 3 Month Review
                dan OJT 2 Minggu.

            </div>

        </div>


        <span
            class="badge bg-secondary"
            id="jumlahData"
        >

            <?= count($summary); ?> Data

        </span>

    </div>


    <div class="table-responsive">

        <table
            class="table table-hover"
            id="tableSummary"
        >

            <thead>

                <tr>

                    <th>No</th>

                    <th>Staff</th>

                    <th>NIP</th>

                    <th>Jabatan</th>

                    <th>Cabang</th>

                    <th>Batch</th>

                    <th>3 Month Review</th>
                    <th>5 Month Review</th>

                    <th>OJT 2 Minggu</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>

            <?php

            $no = 1;

            foreach (
                $summary
                as $s
            ):

                $review =
                    $s['review'];

                $review5 =
                    $s['review5'];

            ?>

                <tr
                    class="summary-row"
                    data-id="<?= (int)$s['id']; ?>"
                    data-cabang="<?= e($s['cabang']); ?>"
                    data-search="<?= e(
                        strtolower(
                            $s['nama']
                            . ' '
                            . $s['nip']
                            . ' '
                            . $s['jabatan']
                            . ' '
                            . $s['cabang']
                            . ' '
                            . $s['batch']
                        )
                    ); ?>"
                    data-review-date="<?= e(
                        $review['tanggal_penilaian']
                        ?? ''
                    ); ?>"
                    data-review5-date="<?= e(
                        $review5['tanggal_penilaian']
                        ?? ''
                    ); ?>"
                >

                    <td>
                        <?= $no++; ?>
                    </td>


                    <td>

                        <strong>

                            <?= e($s['nama']); ?>

                        </strong>

                    </td>


                    <td>

                        <?= e(
                            $s['nip']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?= e(
                            $s['jabatan']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?= e(
                            $s['cabang']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?= e(
                            $s['batch']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?php if ($review): ?>

                            <span
                                class="badge-status status-sudah"
                            >

                                <i class="fa-solid fa-check me-1"></i>

                                SUDAH

                            </span>


                            <div class="small mt-1">

                                <?= e(
                                    $review[
                                        'tanggal_penilaian'
                                    ]
                                ); ?>

                                <br>

                                <strong>

                                    <?= e(
                                        $review[
                                            'persentase'
                                        ]
                                    ); ?>%

                                </strong>

                            </div>

                        <?php else: ?>

                            <span
                                class="badge-status status-belum"
                            >

                                <i class="fa-solid fa-xmark me-1"></i>

                                BELUM

                            </span>

                        <?php endif; ?>

                    </td>


                    <td>
                        <?php if ($review5): ?>
                            <span class="badge-status status-sudah"><i class="fa-solid fa-check me-1"></i> SUDAH</span>
                            <div class="small mt-1"><?= e($review5['tanggal_penilaian']); ?><br><strong><?= e($review5['persentase']); ?>%</strong></div>
                        <?php else: ?>
                            <span class="badge-status status-belum"><i class="fa-solid fa-xmark me-1"></i> BELUM</span>
                        <?php endif; ?>
                    </td>

                    <td>

                        <?php if (
                            $s['ojt_status']
                            === 'LENGKAP'
                        ): ?>

                            <span
                                class="badge-status status-lengkap"
                            >

                                <i class="fa-solid fa-check me-1"></i>

                                LENGKAP

                            </span>

                        <?php elseif (
                            $s['ojt_status']
                            === 'SEBAGIAN'
                        ): ?>

                            <span
                                class="badge-status status-sebagian"
                            >

                                <i class="fa-solid fa-hourglass-half me-1"></i>

                                SEBAGIAN

                            </span>

                        <?php else: ?>

                            <span
                                class="badge-status status-belum"
                            >

                                <i class="fa-solid fa-xmark me-1"></i>

                                BELUM

                            </span>

                        <?php endif; ?>


                        <div class="small mt-1">

                            <?= $s['ojt_count']; ?>

                            evidence

                        </div>

                    </td>


                    <td>

                        <div class="d-flex gap-1">

                            <?php if ($review): ?>

                                <button
                                    type="button"
                                    class="btn btn-sm btn-brand"
                                    onclick="lihat3Month(
                                        <?= (int)$review['id']; ?>
                                    )"
                                >

                                    <i class="fa-solid fa-eye"></i>

                                </button>

                            <?php endif; ?>


                            <?php if (
                                !empty(
                                    $s['ojt_count']
                                )
                            ): ?>

                                <button
                                    type="button"
                                    class="btn btn-sm btn-success"
                                    onclick="lihatOjt(
                                        <?= (int)$s['id']; ?>
                                    )"
                                >

                                    <i class="fa-solid fa-file"></i>

                                </button>

                            <?php endif; ?>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>


            </tbody>

        </table>

    </div>

</div>

</div>


<!-- ======================================================
     TAB 3 MONTH
====================================================== -->

<div
    class="tab-pane fade"
    id="tab3Month"
>


<div class="result-card">


    <div class="result-card-header">

        <strong>

            Hasil Penilaian Staff Setelah 3 Bulan

        </strong>

        <span class="badge bg-success">

            <?= count($reviewList); ?> Penilaian

        </span>

    </div>


    <div class="table-responsive">

        <table
            class="table table-hover"
            id="table3Month"
        >

            <thead>

                <tr>

                    <th>No</th>

                    <th>Nama Staff</th>

                    <th>NIP</th>

                    <th>Cabang</th>

                    <th>Batch</th>

                    <th>Tanggal</th>

                    <th>Indikator</th>

                    <th>Total Nilai</th>

                    <th>Persentase</th>

                    <th>Trainer</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>

            <?php

            $no3 = 1;

            foreach (
                $reviewList
                as $r
            ):

            ?>

                <tr
                    class="review-row"
                    data-id-peserta="<?= (int)$r['id_peserta']; ?>"
                    data-cabang="<?= e($r['cabang']); ?>"
                    data-date="<?= e($r['tanggal_penilaian']); ?>"
                    data-search="<?= e(
                        strtolower(
                            $r['nama_peserta']
                            . ' '
                            . $r['nip']
                            . ' '
                            . $r['jabatan']
                            . ' '
                            . $r['cabang']
                            . ' '
                            . $r['batch']
                        )
                    ); ?>"
                >

                    <td>
                        <?= $no3++; ?>
                    </td>


                    <td>

                        <strong>

                            <?= e(
                                $r['nama_peserta']
                            ); ?>

                        </strong>

                        <div class="small text-muted">

                            <?= e(
                                $r['jabatan']
                            ); ?>

                        </div>

                    </td>


                    <td>

                        <?= e(
                            $r['nip']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?= e(
                            $r['cabang']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?= e(
                            $r['batch']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?= e(
                            $r['tanggal_penilaian']
                        ); ?>

                    </td>


                    <td>

                        <?= number_format(
                            $r['total_indikator']
                        ); ?>

                    </td>


                    <td>

                        <strong>

                            <?= number_format(
                                $r['total_nilai'],
                                2
                            ); ?>

                        </strong>

                        /

                        <?= number_format(
                            $r['total_indikator']
                            * 5,
                            2
                        ); ?>

                    </td>


                    <td>

                        <strong
                            class="text-brand"
                        >

                            <?= e(
                                $r['persentase']
                            ); ?>%

                        </strong>


                        <div
                            class="progress mt-1"
                            style="width:100px;"
                        >

                            <div
                                class="progress-bar"
                                style="width:<?= min(
                                    100,
                                    (float)$r['persentase']
                                ); ?>%"
                            ></div>

                        </div>

                    </td>


                    <td>

                        <?= e(
                            $r['trainer_nama']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <button
                            type="button"
                            class="btn btn-sm btn-brand"
                            onclick="lihat3Month(
                                <?= (int)$r['id']; ?>
                            )"
                        >

                            <i class="fa-solid fa-eye me-1"></i>

                            Detail

                        </button>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

</div>


<!-- ======================================================
     TAB OJT
====================================================== -->

<div
    class="tab-pane fade"
    id="tabOjt"
>


<div class="result-card">


    <div class="result-card-header">

        <div>

            <strong>

                After OJT - 2 Minggu

            </strong>

            <div class="small text-muted">

                <?= e(
                    $namaCheckpoint2Minggu
                ); ?>

            </div>

        </div>


        <div>

            <span class="badge bg-success me-1">

                Lengkap:
                <?= $totalOjtLengkap; ?>

            </span>

            <span class="badge bg-warning text-dark me-1">

                Sebagian:
                <?= $totalOjtSebagian; ?>

            </span>

            <span class="badge bg-danger">

                Belum:
                <?= $totalOjtBelum; ?>

            </span>

        </div>

    </div>


    <div class="table-responsive">

        <table
            class="table table-hover"
            id="tableOjt"
        >

            <thead>

                <tr>

                    <th>No</th>

                    <th>Nama Staff</th>

                    <th>NIP</th>

                    <th>Cabang</th>

                    <th>Batch</th>

                    <th>Evidence</th>

                    <th>Status</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>

            <?php

            $noOjt = 1;

            foreach (
                $summary
                as $s
            ):

            ?>

                <tr
                    class="ojt-row"
                    data-id-peserta="<?= (int)$s['id']; ?>"
                    data-cabang="<?= e($s['cabang']); ?>"
                    data-search="<?= e(
                        strtolower(
                            $s['nama']
                            . ' '
                            . $s['nip']
                            . ' '
                            . $s['jabatan']
                            . ' '
                            . $s['cabang']
                            . ' '
                            . $s['batch']
                        )
                    ); ?>"
                >

                    <td>
                        <?= $noOjt++; ?>
                    </td>


                    <td>

                        <strong>

                            <?= e(
                                $s['nama']
                            ); ?>

                        </strong>

                        <div class="small text-muted">

                            <?= e(
                                $s['jabatan']
                            ); ?>

                        </div>

                    </td>


                    <td>

                        <?= e(
                            $s['nip']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?= e(
                            $s['cabang']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <?= e(
                            $s['batch']
                            ?: '-'
                        ); ?>

                    </td>


                    <td>

                        <strong>

                            <?= $s['ojt_count']; ?>

                        </strong>

                        <?php if (
                            $totalIndikatorOjt > 0
                        ): ?>

                            /
                            <?= $totalIndikatorOjt; ?>

                        <?php endif; ?>

                    </td>


                    <td>

                        <?php if (
                            $s['ojt_status']
                            === 'LENGKAP'
                        ): ?>

                            <span
                                class="badge-status status-lengkap"
                            >
                                LENGKAP
                            </span>

                        <?php elseif (
                            $s['ojt_status']
                            === 'SEBAGIAN'
                        ): ?>

                            <span
                                class="badge-status status-sebagian"
                            >
                                SEBAGIAN
                            </span>

                        <?php else: ?>

                            <span
                                class="badge-status status-belum"
                            >
                                BELUM UPLOAD
                            </span>

                        <?php endif; ?>

                    </td>


                    <td>

                        <?php if (
                            $s['ojt_count'] > 0
                        ): ?>

                            <button
                                type="button"
                                class="btn btn-sm btn-success"
                                onclick="lihatOjt(
                                    <?= (int)$s['id']; ?>
                                )"
                            >

                                <i class="fa-solid fa-eye me-1"></i>

                                Evidence

                            </button>

                        <?php else: ?>

                            <span class="text-muted small">

                                Belum ada data

                            </span>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

</div>


</div>


<!-- ======================================================
     TAB 5 MONTH
====================================================== -->

<div class="tab-pane fade" id="tab5Month">
    <div class="result-card">
        <div class="result-card-header">
            <strong>Hasil Penilaian Staff Setelah 5 Bulan</strong>
            <span class="badge bg-success"><?= count($review5List); ?> Penilaian</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" id="table5Month">
                <thead><tr>
                    <th>No</th><th>Nama Staff</th><th>NIP</th><th>Cabang</th><th>Batch</th>
                    <th>Tanggal</th><th>Indikator</th><th>Total Nilai</th><th>Persentase</th><th>Trainer</th>
                </tr></thead>
                <tbody>
                <?php $no5 = 1; ?>
                <?php foreach ($review5List as $r5): ?>
                    <tr class="review5-row"
                        data-id-peserta="<?= (int)$r5['id_peserta']; ?>"
                        data-cabang="<?= e($r5['cabang']); ?>"
                        data-date="<?= e($r5['tanggal_penilaian']); ?>"
                        data-search="<?= e(strtolower($r5['nama_peserta'].' '.$r5['nip'].' '.$r5['jabatan'].' '.$r5['cabang'].' '.$r5['batch'])); ?>">
                        <td><?= $no5++; ?></td>
                        <td><strong><?= e($r5['nama_peserta']); ?></strong><div class="small text-muted"><?= e($r5['jabatan'] ?: '-'); ?></div></td>
                        <td><?= e($r5['nip'] ?: '-'); ?></td>
                        <td><?= e($r5['cabang'] ?: '-'); ?></td>
                        <td><?= e($r5['batch'] ?: '-'); ?></td>
                        <td><?= e($r5['tanggal_penilaian']); ?></td>
                        <td><?= number_format((int)$r5['total_indikator']); ?></td>
                        <td><strong><?= number_format((float)$r5['total_nilai'],2); ?></strong> / <?= number_format((int)$r5['total_indikator']*5,2); ?></td>
                        <td><strong class="text-brand"><?= e($r5['persentase']); ?>%</strong>
                            <div class="progress mt-1" style="width:100px;"><div class="progress-bar" style="width:<?= min(100,(float)$r5['persentase']); ?>%"></div></div>
                        </td>
                        <td><?= e($r5['trainer_nama'] ?: '-'); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($review5List)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada hasil 5 Month Review.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ======================================================
     MODAL 3 MONTH
====================================================== -->

<div
    class="modal fade"
    id="modal3Month"
    tabindex="-1"
>

<div
    class="modal-dialog modal-xl modal-dialog-scrollable"
>

<div class="modal-content">


<div class="modal-header bg-brand text-white">

    <div>

        <h5 class="modal-title">

            <i class="fa-solid fa-clipboard-check me-2"></i>

            Detail 3 Month Review

        </h5>

    </div>


    <button
        type="button"
        class="btn-close btn-close-white"
        data-bs-dismiss="modal"
    ></button>

</div>


<div
    class="modal-body"
    id="detail3Month"
>

    <div class="text-center py-5">

        <div
            class="spinner-border text-brand"
        ></div>

        <div class="mt-2">

            Memuat data...

        </div>

    </div>

</div>


</div>

</div>

</div>


<!-- ======================================================
     MODAL OJT
====================================================== -->

<div
    class="modal fade"
    id="modalOjt"
    tabindex="-1"
>

<div
    class="modal-dialog modal-xl modal-dialog-scrollable"
>

<div class="modal-content">


<div class="modal-header bg-brand text-white">

    <h5 class="modal-title">

        <i class="fa-solid fa-cloud-arrow-up me-2"></i>

        Detail Evidence After OJT - 2 Minggu

    </h5>


    <button
        type="button"
        class="btn-close btn-close-white"
        data-bs-dismiss="modal"
    ></button>

</div>


<div
    class="modal-body"
    id="detailOjt"
>

    <div class="text-center py-5">

        <div
            class="spinner-border"
        ></div>

        <div class="mt-2">

            Memuat evidence...

        </div>

    </div>

</div>


</div>

</div>

</div>


</main>

</div>


<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>


<script>

/* ==========================================================
   DATA PHP KE JAVASCRIPT
========================================================== */

const reviewData =
<?= json_encode(
    $reviewList,
    JSON_UNESCAPED_UNICODE
); ?>;


const ojtData =
<?= json_encode(
    $ojtList,
    JSON_UNESCAPED_UNICODE
); ?>;

const review5Data =
<?= json_encode($review5List, JSON_UNESCAPED_UNICODE); ?>;


const pesertaData =
<?= json_encode(
    $pesertaList,
    JSON_UNESCAPED_UNICODE
); ?>;


const ojtIndicators =
<?= json_encode(
    $ojtIndikatorMap,
    JSON_UNESCAPED_UNICODE
); ?>;


const ojtTable =
<?= json_encode(
    $ojtTable
); ?>;


const ojtIndikatorColumn =
<?= json_encode(
    $ojtIndikatorColumn
); ?>;


/* ==========================================================
   FILTER
========================================================== */

const filterCabang =
document.getElementById(
    'filterCabang'
);


const filterStaff =
document.getElementById(
    'filterStaff'
);


const filterAssessment =
document.getElementById(
    'filterAssessment'
);


const filterDari =
document.getElementById(
    'filterDari'
);


const filterSampai =
document.getElementById(
    'filterSampai'
);


const searchData =
document.getElementById(
    'searchData'
);


function tanggalDalamRange(
    tanggal,
    dari,
    sampai
) {

    if (!tanggal) {
        return true;
    }


    if (dari && tanggal < dari) {
        return false;
    }


    if (sampai && tanggal > sampai) {
        return false;
    }


    return true;
}


function applyFilters()
{

    const cabang =
        filterCabang.value
        .trim()
        .toLowerCase();


    const staff =
        filterStaff.value;


    const assessment =
        filterAssessment.value;


    const dari =
        filterDari.value;


    const sampai =
        filterSampai.value;


    const search =
        searchData.value
        .trim()
        .toLowerCase();


    /*
     * Semua table
     */

    document
        .querySelectorAll(
            '.summary-row'
        )
        .forEach(function(row) {

            const rowCabang =
                (
                    row.dataset.cabang
                    || ''
                )
                .toLowerCase();


            const rowId =
                row.dataset.id;


            const rowSearch =
                row.dataset.search
                || '';


            const rowDate =
                row.dataset.reviewDate
                || '';


            let tampil =
                true;


            if (
                cabang
                &&
                rowCabang !== cabang
            ) {

                tampil = false;
            }


            if (
                staff
                &&
                rowId !== staff
            ) {

                tampil = false;
            }


            if (
                search
                &&
                !rowSearch.includes(
                    search
                )
            ) {

                tampil = false;
            }


            if (
                !tanggalDalamRange(
                    (assessment === '5month' ? (row.dataset.review5Date || '') : rowDate),
                    dari,
                    sampai
                )
            ) {

                tampil = false;
            }


            if (
                assessment === '3month'
            ) {

                const cell =
                    row.children[6];

                if (
                    !cell
                    ||
                    !cell.innerText
                        .toLowerCase()
                        .includes(
                            'sudah'
                        )
                ) {

                    tampil = false;
                }

            } else if (assessment === '5month') {
                const cell = row.children[7];
                if (!cell || !cell.innerText.toLowerCase().includes('sudah')) tampil = false;
            } else if (
                assessment === 'ojt'
            ) {

                const cell =
                    row.children[8];

                if (
                    !cell
                    ||
                    cell.innerText
                        .toLowerCase()
                        .includes(
                            'belum'
                        )
                ) {

                    tampil = false;
                }
            }


            row.style.display =
                tampil
                ? ''
                : 'none';
        });


    /*
     * 3 Month
     */

    document
        .querySelectorAll(
            '.review-row'
        )
        .forEach(function(row) {

            const rowCabang =
                (
                    row.dataset.cabang
                    || ''
                )
                .toLowerCase();


            const rowId =
                row.dataset.idPeserta;


            const rowSearch =
                row.dataset.search
                || '';


            const rowDate =
                row.dataset.date
                || '';


            let tampil =
                true;

            if (assessment && assessment !== '3month') {
                tampil = false;
            }


            if (
                cabang
                &&
                rowCabang !== cabang
            ) {

                tampil = false;
            }


            if (
                staff
                &&
                rowId !== staff
            ) {

                tampil = false;
            }


            if (
                search
                &&
                !rowSearch.includes(
                    search
                )
            ) {

                tampil = false;
            }


            if (
                !tanggalDalamRange(
                    rowDate,
                    dari,
                    sampai
                )
            ) {

                tampil = false;
            }


            row.style.display =
                tampil
                ? ''
                : 'none';
        });


    /*
     * OJT
     */

    document
        .querySelectorAll(
            '.ojt-row'
        )
        .forEach(function(row) {

            const rowCabang =
                (
                    row.dataset.cabang
                    || ''
                )
                .toLowerCase();


            const rowId =
                row.dataset.idPeserta;


            const rowSearch =
                row.dataset.search
                || '';


            let tampil =
                true;

            if (assessment && assessment !== 'ojt') {
                tampil = false;
            }


            if (
                cabang
                &&
                rowCabang !== cabang
            ) {

                tampil = false;
            }


            if (
                staff
                &&
                rowId !== staff
            ) {

                tampil = false;
            }


            if (
                search
                &&
                !rowSearch.includes(
                    search
                )
            ) {

                tampil = false;
            }


            row.style.display =
                tampil
                ? ''
                : 'none';
        });


    /*
     * 5 Month
     */

    document
        .querySelectorAll(
            '.review5-row'
        )
        .forEach(function(row) {

            const rowCabang =
                (row.dataset.cabang || '')
                .toLowerCase();

            const rowId =
                row.dataset.idPeserta;

            const rowSearch =
                row.dataset.search || '';

            const rowDate =
                row.dataset.date || '';

            let tampil = true;

            if (assessment && assessment !== '5month') {
                tampil = false;
            }

            if (cabang && rowCabang !== cabang) {
                tampil = false;
            }

            if (staff && rowId !== staff) {
                tampil = false;
            }

            if (search && !rowSearch.includes(search)) {
                tampil = false;
            }

            if (!tanggalDalamRange(rowDate, dari, sampai)) {
                tampil = false;
            }

            row.style.display = tampil ? '' : 'none';
        });


    /*
     * Assessment dropdown
     */

    document
        .querySelectorAll(
            '#filterStaff option'
        )
        .forEach(function(option) {

            if (
                option.value === ''
            ) {

                option.hidden = false;

                return;
            }


            if (
                !cabang
            ) {

                option.hidden = false;

                return;
            }


            const optionCabang =
                (
                    option.dataset.cabang
                    || ''
                )
                .toLowerCase();


            option.hidden =
                optionCabang !==
                cabang;
        });
}


function resetFilter()
{

    filterCabang.value = '';

    filterStaff.value = '';

    filterAssessment.value = '';

    filterDari.value = '';

    filterSampai.value = '';

    searchData.value = '';

    applyFilters();
}


[
    filterCabang,
    filterStaff,
    filterAssessment,
    filterDari,
    filterSampai
].forEach(function(el) {

    el.addEventListener(
        'change',
        applyFilters
    );
});


searchData.addEventListener(
    'input',
    applyFilters
);


/* ==========================================================
   DETAIL 3 MONTH
========================================================== */

function lihat3Month(
    reviewId
) {

    const modalElement =
        document.getElementById(
            'modal3Month'
        );


    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );


    modal.show();


    const container =
        document.getElementById(
            'detail3Month'
        );


    container.innerHTML = `

        <div class="text-center py-5">

            <div
                class="spinner-border"
            ></div>

            <div class="mt-2">

                Memuat detail penilaian...

            </div>

        </div>
    `;


    const review =
        reviewData.find(
            function(item) {

                return parseInt(
                    item.id
                ) === parseInt(
                    reviewId
                );
            }
        );


    if (!review) {

        container.innerHTML = `

            <div class="alert alert-danger">

                Data review tidak ditemukan.

            </div>

        `;

        return;
    }


    /*
     * Ambil jawaban dari endpoint
     */
    fetch(
        'dashboard_assessment_detail.php?type=3month&id='
        +
        encodeURIComponent(
            reviewId
        )
    )

    .then(function(response) {

        return response.json();
    })

    .then(function(data) {

        if (
            !data.success
        ) {

            throw new Error(
                data.message
                ||
                'Gagal mengambil detail.'
            );
        }


        renderDetail3Month(
            review,
            data.data
        );

    })

    .catch(function(error) {

        /*
         * Jika endpoint detail belum dibuat,
         * tetap tampilkan informasi utama.
         */

        renderDetail3Month(
            review,
            []
        );

    });
}


/* ==========================================================
   RENDER DETAIL 3 MONTH
========================================================== */

function renderDetail3Month(
    review,
    answers
) {

    let html = `

        <div class="row g-3 mb-4">

            <div class="col-md-4">

                <div class="info-box">

                    <div class="detail-label">
                        Nama Staff
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            review.nama_peserta
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-2">

                <div class="info-box">

                    <div class="detail-label">
                        NIP
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            review.nip || '-'
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="info-box">

                    <div class="detail-label">
                        Jabatan
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            review.jabatan || '-'
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="info-box">

                    <div class="detail-label">
                        Cabang
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            review.cabang || '-'
                        )}
                    </div>

                </div>

            </div>

        </div>


        <div class="row g-3 mb-4">

            <div class="col-md-3">

                <div class="info-box">

                    <div class="detail-label">
                        Batch
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            review.batch || '-'
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="info-box">

                    <div class="detail-label">
                        Tanggal Penilaian
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            review.tanggal_penilaian
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="info-box">

                    <div class="detail-label">
                        Trainer
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            review.trainer_nama || '-'
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="info-box text-center">

                    <div class="detail-label">
                        Nilai Akhir
                    </div>

                    <div class="score-big">
                        ${escapeHtml(
                            review.persentase
                        )}%
                    </div>

                </div>

            </div>

        </div>


        <div class="row g-3 mb-4">

            <div class="col-md-6">

                <div class="info-box text-center">

                    <div class="detail-label">
                        Total Indikator
                    </div>

                    <div class="score-big">
                        ${escapeHtml(
                            review.total_indikator
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="info-box text-center">

                    <div class="detail-label">
                        Total Nilai
                    </div>

                    <div class="score-big">
                        ${escapeHtml(
                            review.total_nilai
                        )}
                    </div>

                </div>

            </div>

        </div>
    `;


    if (
        Array.isArray(answers)
        &&
        answers.length > 0
    ) {

        html += `

            <h6 class="fw-bold text-brand mb-3">

                <i class="fa-solid fa-list-check me-2"></i>

                DETAIL INDIKATOR

            </h6>


            <div class="table-responsive">

                <table class="table table-bordered">

                    <thead>

                        <tr>

                            <th>No</th>

                            <th>Kategori</th>

                            <th>Indeks</th>

                            <th>Bagian Penilaian</th>

                            <th>Checklist</th>

                            <th>Nilai</th>

                            <th>Catatan</th>

                        </tr>

                    </thead>

                    <tbody>
        `;


        answers.forEach(
            function(item, index) {

                const checklist =
                    (
                        item.checklist
                        || ''
                    ).toUpperCase();


                const badge =
                    checklist === 'DONE'
                    ?
                    `<span class="badge bg-success">
                        DONE
                    </span>`
                    :
                    `<span class="badge bg-danger">
                        UNDONE
                    </span>`;


                html += `

                    <tr>

                        <td>
                            ${index + 1}
                        </td>

                        <td>
                            ${escapeHtml(
                                item.nama_kategori
                                || '-'
                            )}
                        </td>

                        <td>
                            ${escapeHtml(
                                item.indeks_penilaian
                                || '-'
                            )}
                        </td>

                        <td>
                            ${escapeHtml(
                                item.bagian_penilaian
                                || '-'
                            )}
                        </td>

                        <td>
                            ${badge}
                        </td>

                        <td>

                            <strong>
                                ${escapeHtml(
                                    item.nilai
                                    || '-'
                                )}
                            </strong>

                        </td>

                        <td>
                            ${escapeHtml(
                                item.catatan
                                || '-'
                            )}
                        </td>

                    </tr>
                `;
            }
        );


        html += `

                    </tbody>

                </table>

            </div>
        `;

    } else {

        html += `

            <div class="alert alert-info">

                Detail indikator belum dimuat.

                Pastikan file
                <b>
                    dashboard_assessment_detail.php
                </b>
                tersedia.

            </div>
        `;
    }


    html += `

        <div class="card border-0 bg-light mt-4">

            <div class="card-body">

                <h6 class="fw-bold">

                    <i class="fa-solid fa-note-sticky me-2"></i>

                    CATATAN ASSESSMENT TEAM

                </h6>

                <div class="mt-2">

                    ${nl2br(
                        escapeHtml(
                            review.catatan_umum
                            || '-'
                        )
                    )}

                </div>

            </div>

        </div>

    `;


    document.getElementById(
        'detail3Month'
    ).innerHTML = html;
}


/* ==========================================================
   DETAIL OJT
========================================================== */

function lihatOjt(
    pesertaId
) {

    const modalElement =
        document.getElementById(
            'modalOjt'
        );


    const modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );


    modal.show();


    const container =
        document.getElementById(
            'detailOjt'
        );


    const peserta =
        pesertaData.find(
            function(item) {

                return parseInt(
                    item.id
                )
                ===
                parseInt(
                    pesertaId
                );
            }
        );


    if (!peserta) {

        container.innerHTML = `

            <div class="alert alert-danger">

                Peserta tidak ditemukan.

            </div>

        `;

        return;
    }


    const rows =
        ojtData.filter(
            function(item) {

                return parseInt(
                    item._id_peserta
                )
                ===
                parseInt(
                    pesertaId
                );
            }
        );


    let html = `

        <div class="row g-3 mb-4">

            <div class="col-md-4">

                <div class="info-box">

                    <div class="detail-label">
                        Nama Staff
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            peserta.nama
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-2">

                <div class="info-box">

                    <div class="detail-label">
                        NIP
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            peserta.nip || '-'
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="info-box">

                    <div class="detail-label">
                        Cabang
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            peserta.cabang || '-'
                        )}
                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="info-box">

                    <div class="detail-label">
                        Batch
                    </div>

                    <div class="detail-value">
                        ${escapeHtml(
                            peserta.batch || '-'
                        )}
                    </div>

                </div>

            </div>

        </div>


        <div class="alert alert-brand">

            <strong>
                Checkpoint:
            </strong>

            <?= e($namaCheckpoint2Minggu); ?>

        </div>
    `;


    if (
        rows.length === 0
    ) {

        html += `

            <div class="empty-state">

                <i
                    class="fa-solid fa-cloud-arrow-up
                    fa-3x mb-3"
                ></i>

                <h5>
                    Belum ada evidence
                </h5>

                <p>
                    Staff belum melakukan upload
                    evidence After OJT 2 Minggu.
                </p>

            </div>

        `;

    } else {

        html += `

            <div class="table-responsive">

                <table class="table table-bordered">

                    <thead>

                        <tr>

                            <th>No</th>

                            <th>Indikator</th>

                            <th>Evidence</th>

                            <th>Tanggal</th>

                            <th>Status</th>

                        </tr>

                    </thead>

                    <tbody>
        `;


        rows.forEach(
            function(row, index) {

                let indicator =
                    null;


                if (
                    row.id_indikator
                ) {

                    indicator =
                        ojtIndicators[
                            parseInt(
                                row.id_indikator
                            )
                        ];
                }


                let namaIndikator =
                    indicator
                    ?
                    indicator.index_name
                    :
                    (
                        row.index_name
                        ||
                        row.indicator_name
                        ||
                        row.nama_indikator
                        ||
                        '-'
                    );


                let description =
                    indicator
                    ?
                    indicator.evidence_description
                    :
                    '';


                let file =
                    row._file
                    || '';


                let url =
                    buildEvidenceUrl(
                        file
                    );


                let fileHtml =
                    '';


                if (url !== '') {

                    fileHtml = `

                        <a
                            href="${escapeAttribute(
                                url
                            )}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-sm btn-success"
                        >

                            <i
                                class="fa-solid fa-eye
                                me-1"
                            ></i>

                            Lihat Evidence

                        </a>

                    `;

                } else {

                    fileHtml = `

                        <span class="text-danger">

                            Tidak ada file

                        </span>

                    `;
                }


                let status =
                    row._status
                    || 'SUBMITTED';


                html += `

                    <tr>

                        <td>
                            ${index + 1}
                        </td>

                        <td>

                            <strong>

                                ${escapeHtml(
                                    namaIndikator
                                )}

                            </strong>

                            ${
                                description
                                ?
                                `<small
                                    class="d-block
                                    text-muted mt-1"
                                >
                                    ${escapeHtml(
                                        description
                                    )}
                                </small>`
                                :
                                ''
                            }

                        </td>

                        <td>

                            ${fileHtml}

                        </td>

                        <td>

                            ${escapeHtml(
                                row._tanggal
                                || '-'
                            )}

                        </td>

                        <td>

                            <span
                                class="badge bg-success"
                            >

                                ${escapeHtml(
                                    status
                                )}

                            </span>

                        </td>

                    </tr>

                `;
            }
        );


        html += `

                    </tbody>

                </table>

            </div>
        `;
    }


    container.innerHTML =
        html;
}


/* ==========================================================
   HELPER HTML
========================================================== */

function escapeHtml(
    value
) {

    return String(
        value ?? ''
    )
    .replace(
        /&/g,
        '&amp;'
    )
    .replace(
        /</g,
        '&lt;'
    )
    .replace(
        />/g,
        '&gt;'
    )
    .replace(
        /"/g,
        '&quot;'
    )
    .replace(
        /'/g,
        '&#039;'
    );
}


function escapeAttribute(
    value
) {

    return escapeHtml(
        value
    );
}


function nl2br(
    value
) {

    return String(
        value ?? ''
    ).replace(
        /\n/g,
        '<br>'
    );
}


/* ==========================================================
   INIT
========================================================== */

document.addEventListener(
    'DOMContentLoaded',
    function() {

        applyFilters();

    }
);

</script>

</body>
</html>