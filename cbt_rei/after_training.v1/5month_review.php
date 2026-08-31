<?php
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