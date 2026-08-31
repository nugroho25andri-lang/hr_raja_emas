<?php

session_start();
require_once 'config.php';

// ============================================================
// CEK LOGIN ADMIN
// ============================================================
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// ============================================================
// HELPER
// ============================================================
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect_msg($msg)
{
    header("Location: kelola_soal.php?msg=" . urlencode($msg));
    exit;
}

// ============================================================
// PASTIKAN FOLDER UPLOAD ADA
// ============================================================
$upload_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';

if (!is_dir($upload_dir)) {
    @mkdir($upload_dir, 0777, true);
}

// ============================================================
// CEK KOLOM SOAL
// Bisa "pertanyaan" atau typo lama "pertanyaaan"
// ============================================================
$kolom_soal = 'pertanyaan';

$check_pertanyaaan = $conn->query("
    SHOW COLUMNS FROM soal LIKE 'pertanyaaan'
");

if ($check_pertanyaaan && $check_pertanyaaan->num_rows > 0) {
    $check_pertanyaan = $conn->query("
        SHOW COLUMNS FROM soal LIKE 'pertanyaan'
    ");

    if (!$check_pertanyaan || $check_pertanyaan->num_rows === 0) {
        $kolom_soal = 'pertanyaaan';
    }
}

// ============================================================
// CEK KOLOM GAMBAR
// ============================================================
$has_gambar_column = false;

$check_gambar = $conn->query("
    SHOW COLUMNS FROM soal LIKE 'gambar'
");

if ($check_gambar && $check_gambar->num_rows > 0) {
    $has_gambar_column = true;
}

// ============================================================
// BUAT TABEL MASTER ASPEK DAY 5
//
// Tabel ini khusus menyimpan:
// - Service Excellent
// - Alur Transaksi
//
// Tidak memakai kolom "bagian".
// Menggunakan "kategori".
// ============================================================
$conn->query("
    CREATE TABLE IF NOT EXISTS soal_day5_aspek (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kategori VARCHAR(100) NOT NULL,
        nomor INT NOT NULL,
        aspek_penilaian VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_kategori_nomor (kategori, nomor)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// ============================================================
// ISI DATA DEFAULT DAY 5 JIKA MASIH KOSONG
// ============================================================
$check_day5 = $conn->query("
    SELECT COUNT(*) AS total
    FROM soal_day5_aspek
");

$total_day5_master = 0;

if ($check_day5) {
    $total_day5_master = (int)$check_day5->fetch_assoc()['total'];
}

if ($total_day5_master === 0) {

    $service = [
        1 => 'Smiling Voice',
        2 => 'Intonasi',
        3 => 'Artikulasi',
        4 => 'Senyum & Eye Contact',
        5 => 'Body Language'
    ];

    $transaksi = [
        1  => 'Penyambutan Customer',
        2  => 'Menanyakan Kepemilikan',
        3  => 'Menanyakan identitas dan memastikan usia',
        4  => 'Memastikan memiliki rekening pribadi',
        5  => 'Pengecekan Barang',
        6  => 'Pembuatan Invoice',
        7  => 'Pembuatan surat pernyataan',
        8  => 'Penandatanganan Dokumen',
        9  => 'Payment',
        10 => 'Closing'
    ];

    $stmt_day5 = $conn->prepare("
        INSERT INTO soal_day5_aspek
        (kategori, nomor, aspek_penilaian)
        VALUES (?, ?, ?)
    ");

    if ($stmt_day5) {

        foreach ($service as $nomor => $aspek) {
            $kategori = 'Service Excellent';

            $stmt_day5->bind_param(
                "sis",
                $kategori,
                $nomor,
                $aspek
            );

            $stmt_day5->execute();
        }

        foreach ($transaksi as $nomor => $aspek) {
            $kategori = 'Alur Transaksi';

            $stmt_day5->bind_param(
                "sis",
                $kategori,
                $nomor,
                $aspek
            );

            $stmt_day5->execute();
        }

        $stmt_day5->close();
    }
}

// ============================================================
// 1. UPDATE KKM
// ============================================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'update_kkm'
) {

    $nilai_kkm = (int)($_POST['nilai_kkm'] ?? 675);

    if ($nilai_kkm < 0) {
        $nilai_kkm = 0;
    }

    if ($nilai_kkm > 1000) {
        $nilai_kkm = 1000;
    }

    $check_table = $conn->query("
        SHOW TABLES LIKE 'kkm'
    ");

    if (!$check_table || $check_table->num_rows === 0) {

        $conn->query("
            CREATE TABLE kkm (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nilai_kkm INT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $stmt = $conn->prepare("
            INSERT INTO kkm (nilai_kkm)
            VALUES (?)
        ");

        if ($stmt) {
            $stmt->bind_param("i", $nilai_kkm);
            $stmt->execute();
            $stmt->close();
        }

    } else {

        $check_data = $conn->query("
            SELECT id
            FROM kkm
            ORDER BY id ASC
            LIMIT 1
        ");

        if ($check_data && $check_data->num_rows > 0) {

            $row_kkm = $check_data->fetch_assoc();

            $stmt = $conn->prepare("
                UPDATE kkm
                SET nilai_kkm = ?
                WHERE id = ?
            ");

            if ($stmt) {
                $stmt->bind_param(
                    "ii",
                    $nilai_kkm,
                    $row_kkm['id']
                );

                $stmt->execute();
                $stmt->close();
            }

        } else {

            $stmt = $conn->prepare("
                INSERT INTO kkm (nilai_kkm)
                VALUES (?)
            ");

            if ($stmt) {
                $stmt->bind_param("i", $nilai_kkm);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    redirect_msg('kkm_updated');
}

// ============================================================
// 2. TAMBAH SOAL DAY 1-4 / SOAL BIASA
// ============================================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'add_soal'
) {

    $day = trim($_POST['day'] ?? 'Day 1');
    $no_soal = (int)($_POST['no_soal'] ?? 1);
    $pertanyaan = trim($_POST['pertanyaan'] ?? '');
    $kata_kunci = trim($_POST['kata_kunci'] ?? '');
    $bobot = (int)($_POST['bobot'] ?? 1);

    if ($no_soal < 1) {
        $no_soal = 1;
    }

    if ($bobot < 1) {
        $bobot = 1;
    }

    if ($day === 'Day 5') {
        redirect_msg('day5_use_special');
    }

    if ($day === 'Day 6') {
        redirect_msg('day6_use_special');
    }

    $nama_gambar = null;

    // --------------------------------------------------------
    // UPLOAD GAMBAR
    // --------------------------------------------------------
    if (
        isset($_FILES['gambar']) &&
        $_FILES['gambar']['error'] === UPLOAD_ERR_OK
    ) {

        $file_tmp = $_FILES['gambar']['tmp_name'];
        $file_name = $_FILES['gambar']['name'];

        $ext = strtolower(
            pathinfo($file_name, PATHINFO_EXTENSION)
        );

        $allowed_ext = [
            'jpg',
            'jpeg',
            'png',
            'gif',
            'webp'
        ];

        if (in_array($ext, $allowed_ext, true)) {

            $nama_gambar =
                date('YmdHis') .
                '_' .
                bin2hex(random_bytes(5)) .
                '.' .
                $ext;

            move_uploaded_file(
                $file_tmp,
                $upload_dir . DIRECTORY_SEPARATOR . $nama_gambar
            );
        }
    }

    if ($pertanyaan !== '') {

        if ($has_gambar_column) {

            $stmt = $conn->prepare("
                INSERT INTO soal
                (
                    day,
                    no_soal,
                    `{$kolom_soal}`,
                    kata_kunci,
                    bobot,
                    gambar
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            if ($stmt) {

                $stmt->bind_param(
                    "sissis",
                    $day,
                    $no_soal,
                    $pertanyaan,
                    $kata_kunci,
                    $bobot,
                    $nama_gambar
                );

                if ($stmt->execute()) {
                    $stmt->close();
                    redirect_msg('added');
                }

                $stmt->close();
            }

        } else {

            $stmt = $conn->prepare("
                INSERT INTO soal
                (
                    day,
                    no_soal,
                    `{$kolom_soal}`,
                    kata_kunci,
                    bobot
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            if ($stmt) {

                $stmt->bind_param(
                    "sissi",
                    $day,
                    $no_soal,
                    $pertanyaan,
                    $kata_kunci,
                    $bobot
                );

                if ($stmt->execute()) {
                    $stmt->close();
                    redirect_msg('added');
                }

                $stmt->close();
            }
        }
    }

    redirect_msg('error');
}

// ============================================================
// 3. EDIT SOAL DAY 1-4
// ============================================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'edit_soal'
) {

    $id_soal = (int)($_POST['id_soal'] ?? 0);
    $day = trim($_POST['day'] ?? 'Day 1');
    $no_soal = (int)($_POST['no_soal'] ?? 1);
    $pertanyaan = trim($_POST['pertanyaan'] ?? '');
    $kata_kunci = trim($_POST['kata_kunci'] ?? '');
    $bobot = (int)($_POST['bobot'] ?? 1);

    if (
        $id_soal <= 0 ||
        $pertanyaan === ''
    ) {
        redirect_msg('error');
    }

    if ($day === 'Day 5') {
        redirect_msg('day5_use_special');
    }

    if ($day === 'Day 6') {
        redirect_msg('day6_use_special');
    }

    // --------------------------------------------------------
    // AMBIL GAMBAR LAMA
    // --------------------------------------------------------
    $gambar_lama = '';

    if ($has_gambar_column) {

        $stmt_old = $conn->prepare("
            SELECT gambar
            FROM soal
            WHERE id = ?
            LIMIT 1
        ");

        if ($stmt_old) {

            $stmt_old->bind_param(
                "i",
                $id_soal
            );

            $stmt_old->execute();

            $res_old = $stmt_old->get_result();

            if ($res_old && $row_old = $res_old->fetch_assoc()) {
                $gambar_lama = $row_old['gambar'] ?? '';
            }

            $stmt_old->close();
        }
    }

    // --------------------------------------------------------
    // CEK GAMBAR BARU
    // --------------------------------------------------------
    $gambar_baru = '';

    if (
        isset($_FILES['gambar']) &&
        $_FILES['gambar']['error'] === UPLOAD_ERR_OK
    ) {

        $file_tmp = $_FILES['gambar']['tmp_name'];
        $file_name = $_FILES['gambar']['name'];

        $ext = strtolower(
            pathinfo($file_name, PATHINFO_EXTENSION)
        );

        $allowed_ext = [
            'jpg',
            'jpeg',
            'png',
            'gif',
            'webp'
        ];

        if (in_array($ext, $allowed_ext, true)) {

            $gambar_baru =
                date('YmdHis') .
                '_' .
                bin2hex(random_bytes(5)) .
                '.' .
                $ext;

            if (
                move_uploaded_file(
                    $file_tmp,
                    $upload_dir . DIRECTORY_SEPARATOR . $gambar_baru
                )
            ) {

                if (
                    !empty($gambar_lama) &&
                    file_exists(
                        $upload_dir .
                        DIRECTORY_SEPARATOR .
                        $gambar_lama
                    )
                ) {
                    @unlink(
                        $upload_dir .
                        DIRECTORY_SEPARATOR .
                        $gambar_lama
                    );
                }
            } else {
                $gambar_baru = '';
            }
        }
    }

    // --------------------------------------------------------
    // UPDATE
    // --------------------------------------------------------
    if ($has_gambar_column && $gambar_baru !== '') {

        $stmt = $conn->prepare("
            UPDATE soal
            SET
                day = ?,
                no_soal = ?,
                `{$kolom_soal}` = ?,
                kata_kunci = ?,
                bobot = ?,
                gambar = ?
            WHERE id = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "sissisi",
                $day,
                $no_soal,
                $pertanyaan,
                $kata_kunci,
                $bobot,
                $gambar_baru,
                $id_soal
            );

            $stmt->execute();
            $stmt->close();
        }

    } else {

        $stmt = $conn->prepare("
            UPDATE soal
            SET
                day = ?,
                no_soal = ?,
                `{$kolom_soal}` = ?,
                kata_kunci = ?,
                bobot = ?
            WHERE id = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "sissii",
                $day,
                $no_soal,
                $pertanyaan,
                $kata_kunci,
                $bobot,
                $id_soal
            );

            $stmt->execute();
            $stmt->close();
        }
    }

    redirect_msg('updated');
}

// ============================================================
// 4. SIMPAN / UPDATE ASPEK DAY 5
//
// Hanya:
// kategori
// nomor
// aspek_penilaian
//
// TIDAK ADA "bagian"
// ============================================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'save_day5_aspek'
) {

    $id = (int)($_POST['id'] ?? 0);
    $kategori = trim($_POST['kategori'] ?? '');
    $nomor = (int)($_POST['nomor'] ?? 0);
    $aspek = trim($_POST['aspek_penilaian'] ?? '');

    $kategori_valid = [
        'Service Excellent',
        'Alur Transaksi'
    ];

    if (
        !in_array($kategori, $kategori_valid, true) ||
        $nomor < 1 ||
        $aspek === ''
    ) {
        redirect_msg('day5_invalid');
    }

    // --------------------------------------------------------
    // UPDATE
    // --------------------------------------------------------
    if ($id > 0) {

        $stmt = $conn->prepare("
            UPDATE soal_day5_aspek
            SET
                kategori = ?,
                nomor = ?,
                aspek_penilaian = ?
            WHERE id = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "sisi",
                $kategori,
                $nomor,
                $aspek,
                $id
            );

            $stmt->execute();
            $stmt->close();
        }

        redirect_msg('day5_updated');
    }

    // --------------------------------------------------------
    // INSERT
    // --------------------------------------------------------
    $stmt = $conn->prepare("
        INSERT INTO soal_day5_aspek
        (
            kategori,
            nomor,
            aspek_penilaian
        )
        VALUES (?, ?, ?)
    ");

    if ($stmt) {

        $stmt->bind_param(
            "sis",
            $kategori,
            $nomor,
            $aspek
        );

        $stmt->execute();
        $stmt->close();
    }

    redirect_msg('day5_added');
}

// ============================================================
// 5. HAPUS ASPEK DAY 5
// ============================================================
if (
    isset($_GET['action']) &&
    $_GET['action'] === 'delete_day5' &&
    isset($_GET['id'])
) {

    $id = (int)$_GET['id'];

    if ($id > 0) {

        $stmt = $conn->prepare("
            DELETE FROM soal_day5_aspek
            WHERE id = ?
        ");

        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }
    }

    redirect_msg('day5_deleted');
}

// ============================================================
// 6. TAMBAH DATA DAY 6
//
// Karena format Day 6 belum ditentukan,
// kita siapkan master aspek Day 6 yang fleksibel.
//
// Tabel:
// soal_day6_aspek
//
// Kolom:
// id
// nomor
// aspek_penilaian
// ============================================================
$conn->query("
    CREATE TABLE IF NOT EXISTS soal_day6_aspek (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nomor INT NOT NULL,
        aspek_penilaian VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// ============================================================
// 7. SIMPAN ASPEK DAY 6
// ============================================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'save_day6_aspek'
) {

    $id = (int)($_POST['id'] ?? 0);
    $nomor = (int)($_POST['nomor'] ?? 0);
    $aspek = trim($_POST['aspek_penilaian'] ?? '');

    if (
        $nomor < 1 ||
        $aspek === ''
    ) {
        redirect_msg('day6_invalid');
    }

    if ($id > 0) {

        $stmt = $conn->prepare("
            UPDATE soal_day6_aspek
            SET
                nomor = ?,
                aspek_penilaian = ?
            WHERE id = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "isi",
                $nomor,
                $aspek,
                $id
            );

            $stmt->execute();
            $stmt->close();
        }

        redirect_msg('day6_updated');
    }

    $stmt = $conn->prepare("
        INSERT INTO soal_day6_aspek
        (
            nomor,
            aspek_penilaian
        )
        VALUES (?, ?)
    ");

    if ($stmt) {

        $stmt->bind_param(
            "is",
            $nomor,
            $aspek
        );

        $stmt->execute();
        $stmt->close();
    }

    redirect_msg('day6_added');
}

// ============================================================
// 8. HAPUS DAY 6
// ============================================================
if (
    isset($_GET['action']) &&
    $_GET['action'] === 'delete_day6' &&
    isset($_GET['id'])
) {

    $id = (int)$_GET['id'];

    if ($id > 0) {

        $stmt = $conn->prepare("
            DELETE FROM soal_day6_aspek
            WHERE id = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "i",
                $id
            );

            $stmt->execute();
            $stmt->close();
        }
    }

    redirect_msg('day6_deleted');
}

// ============================================================
// 9. IMPORT CSV
// KHUSUS DAY 1-4
// ============================================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'import_soal'
) {

    if (
        isset($_FILES['file_excel']) &&
        $_FILES['file_excel']['error'] === UPLOAD_ERR_OK
    ) {

        $file_tmp = $_FILES['file_excel']['tmp_name'];

        $file_ext = strtolower(
            pathinfo(
                $_FILES['file_excel']['name'],
                PATHINFO_EXTENSION
            )
        );

        if ($file_ext !== 'csv') {
            redirect_msg('invalid_file');
        }

        $handle = fopen($file_tmp, 'r');

        if (!$handle) {
            redirect_msg('error');
        }

        $first_row = true;
        $berhasil = 0;

        while (
            ($data = fgetcsv($handle, 5000, ",")) !== false
        ) {

            if ($first_row) {
                $first_row = false;
                continue;
            }

            $day = trim($data[0] ?? 'Day 1');
            $no_soal = (int)($data[1] ?? 1);
            $pertanyaan = trim($data[2] ?? '');
            $kata_kunci = trim($data[3] ?? '');
            $bobot = (int)($data[4] ?? 1);

            if ($pertanyaan === '') {
                continue;
            }

            // Jangan masukkan Day 5/6 lewat CSV biasa.
            if (
                $day === 'Day 5' ||
                $day === 'Day 6'
            ) {
                continue;
            }

            if ($no_soal < 1) {
                $no_soal = 1;
            }

            if ($bobot < 1) {
                $bobot = 1;
            }

            $stmt = $conn->prepare("
                INSERT INTO soal
                (
                    day,
                    no_soal,
                    `{$kolom_soal}`,
                    kata_kunci,
                    bobot
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            if ($stmt) {

                $stmt->bind_param(
                    "sissi",
                    $day,
                    $no_soal,
                    $pertanyaan,
                    $kata_kunci,
                    $bobot
                );

                if ($stmt->execute()) {
                    $berhasil++;
                }

                $stmt->close();
            }
        }

        fclose($handle);

        redirect_msg('imported');
    }

    redirect_msg('invalid_file');
}

// ============================================================
// 10. HAPUS SOAL BIASA
// ============================================================
if (
    isset($_GET['action']) &&
    $_GET['action'] === 'delete' &&
    isset($_GET['id'])
) {

    $id_hapus = (int)$_GET['id'];

    if ($id_hapus > 0) {

        // ----------------------------------------------------
        // Ambil gambar lama
        // ----------------------------------------------------
        if ($has_gambar_column) {

            $stmt_img = $conn->prepare("
                SELECT gambar
                FROM soal
                WHERE id = ?
                LIMIT 1
            ");

            if ($stmt_img) {

                $stmt_img->bind_param(
                    "i",
                    $id_hapus
                );

                $stmt_img->execute();

                $res_img = $stmt_img->get_result();

                if (
                    $res_img &&
                    $row_img = $res_img->fetch_assoc()
                ) {

                    $gambar = $row_img['gambar'] ?? '';

                    if (
                        $gambar !== '' &&
                        file_exists(
                            $upload_dir .
                            DIRECTORY_SEPARATOR .
                            $gambar
                        )
                    ) {
                        @unlink(
                            $upload_dir .
                            DIRECTORY_SEPARATOR .
                            $gambar
                        );
                    }
                }

                $stmt_img->close();
            }
        }

        // ----------------------------------------------------
        // DELETE
        // ----------------------------------------------------
        $stmt = $conn->prepare("
            DELETE FROM soal
            WHERE id = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "i",
                $id_hapus
            );

            if ($stmt->execute()) {
                $stmt->close();
                redirect_msg('deleted');
            }

            $stmt->close();
        }
    }

    redirect_msg('error');
}

// ============================================================
// 11. AJAX DATA DAY 5
// ============================================================
if (
    isset($_GET['ajax']) &&
    $_GET['ajax'] === 'day5'
) {

    header('Content-Type: application/json; charset=utf-8');

    $data = [
        'service' => [],
        'transaksi' => []
    ];

    $query = $conn->query("
        SELECT
            id,
            kategori,
            nomor,
            aspek_penilaian
        FROM soal_day5_aspek
        ORDER BY
            kategori ASC,
            nomor ASC
    ");

    if ($query) {

        while ($row = $query->fetch_assoc()) {

            if ($row['kategori'] === 'Service Excellent') {

                $data['service'][] = $row;

            } elseif ($row['kategori'] === 'Alur Transaksi') {

                $data['transaksi'][] = $row;
            }
        }
    }

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// ============================================================
// 12. AJAX DATA DAY 6
// ============================================================
if (
    isset($_GET['ajax']) &&
    $_GET['ajax'] === 'day6'
) {

    header('Content-Type: application/json; charset=utf-8');

    $data = [];

    $query = $conn->query("
        SELECT
            id,
            nomor,
            aspek_penilaian
        FROM soal_day6_aspek
        ORDER BY nomor ASC
    ");

    if ($query) {

        while ($row = $query->fetch_assoc()) {
            $data[] = $row;
        }
    }

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// ============================================================
// 13. DATA STATISTIK
// ============================================================
$total_soal = 0;

$q = $conn->query("
    SELECT COUNT(*) AS total
    FROM soal
");

if ($q) {
    $total_soal = (int)$q->fetch_assoc()['total'];
}

// ------------------------------------------------------------
// Jawaban masuk
// ------------------------------------------------------------
$jawaban_masuk = 0;

$check_jawaban = $conn->query("
    SHOW TABLES LIKE 'jawaban_peserta'
");

if (
    $check_jawaban &&
    $check_jawaban->num_rows > 0
) {

    $q = $conn->query("
        SELECT COUNT(*) AS total
        FROM jawaban_peserta
    ");

    if ($q) {
        $jawaban_masuk = (int)$q->fetch_assoc()['total'];
    }
}

// ------------------------------------------------------------
// KKM
// ------------------------------------------------------------
$standar_kkm = 675;

$check_kkm = $conn->query("
    SHOW TABLES LIKE 'kkm'
");

if (
    $check_kkm &&
    $check_kkm->num_rows > 0
) {

    $q = $conn->query("
        SELECT nilai_kkm
        FROM kkm
        ORDER BY id ASC
        LIMIT 1
    ");

    if ($q && $row = $q->fetch_assoc()) {
        $standar_kkm = (int)$row['nilai_kkm'];
    }
}

// ============================================================
// 14. DATA SOAL DAY 1-4
// ============================================================
$search = trim($_GET['q'] ?? '');

$where_clause = "
    WHERE day IN ('Day 1','Day 2','Day 3','Day 4')
";

$params = [];
$types = '';

if ($search !== '') {

    $where_clause .= "
        AND (
            `{$kolom_soal}` LIKE ?
            OR kata_kunci LIKE ?
            OR day LIKE ?
        )
    ";

    $search_like = '%' . $search . '%';

    $params = [
        $search_like,
        $search_like,
        $search_like
    ];

    $types = 'sss';
}

$sql_soal = "
    SELECT *
    FROM soal
    {$where_clause}
    ORDER BY
        day ASC,
        no_soal ASC,
        id ASC
";

$result = null;

$stmt_list = $conn->prepare($sql_soal);

if ($stmt_list) {

    if (!empty($params)) {
        $stmt_list->bind_param(
            $types,
            ...$params
        );
    }

    $stmt_list->execute();

    $result = $stmt_list->get_result();
}

// ============================================================
// 15. DATA DAY 5
// ============================================================
$day5_service = [];
$day5_transaksi = [];

$q_day5 = $conn->query("
    SELECT
        id,
        kategori,
        nomor,
        aspek_penilaian
    FROM soal_day5_aspek
    ORDER BY kategori ASC, nomor ASC
");

if ($q_day5) {

    while ($row = $q_day5->fetch_assoc()) {

        if ($row['kategori'] === 'Service Excellent') {
            $day5_service[] = $row;
        }

        if ($row['kategori'] === 'Alur Transaksi') {
            $day5_transaksi[] = $row;
        }
    }
}

// ============================================================
// 16. DATA DAY 6
// ============================================================
$day6_aspek = [];

$q_day6 = $conn->query("
    SELECT
        id,
        nomor,
        aspek_penilaian
    FROM soal_day6_aspek
    ORDER BY nomor ASC
");

if ($q_day6) {

    while ($row = $q_day6->fetch_assoc()) {
        $day6_aspek[] = $row;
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

<title>Kelola Soal - CBT REI</title>

<!-- Bootstrap -->
<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<!-- Font Awesome -->
<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
>

<style>

    :root {
        --bg-dark: #230b20;
        --bg-sidebar: #1d091a;
        --gold: #d4af37;
        --gold-hover: #b89628;
    }

    body {
        background-color: #f4f5f8;
        font-family:
            'Segoe UI',
            Tahoma,
            Geneva,
            Verdana,
            sans-serif;
        margin: 0;
        padding: 0;
    }

    .navbar-custom {
        background-color: var(--bg-dark);
        border-bottom: 2px solid var(--gold);
    }

    .wrapper {
        display: flex;
        min-height: calc(100vh - 66px);
    }

    .content {
        flex-grow: 1;
        padding: 30px;
    }

    .stat-card {
        background: #fff;
        border-radius: 12px;
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow:
            0 4px 15px rgba(0,0,0,.03);
        border-left: 5px solid transparent;
        height: 100%;
    }

    .card-soal {
        border-left-color: var(--gold);
    }

    .card-jawaban {
        border-left-color: #007bff;
    }

    .card-kkm {
        border-left-color: #6b21a8;
        position: relative;
    }

    .stat-title {
        font-size: .8rem;
        font-weight: 700;
        color: #777;
        text-transform: uppercase;
        letter-spacing: .5px;
    }

    .stat-value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.2;
        margin-top: 4px;
    }

    .icon-box {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }

    .icon-box.yellow {
        background: #fef5d1;
        color: #d4af37;
    }

    .icon-box.blue {
        background: #dbeafe;
        color: #2563eb;
    }

    .icon-box.purple {
        background: #f3e8ff;
        color: #6b21a8;
    }

    .btn-edit-kkm {
        position: absolute;
        top: 12px;
        right: 12px;
        border: none;
        background: #f0e6f5;
        color: #6b21a8;
        border-radius: 50%;
        width: 26px;
        height: 26px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: .75rem;
        cursor: pointer;
    }

    .card-table {
        border-radius: 12px;
        background: #fff;
        box-shadow:
            0 4px 15px rgba(0,0,0,.03);
        padding: 24px;
    }

    .badge-day {
        background: #2b1129;
        color: #fff;
        border-radius: 12px;
        padding: 4px 12px;
        font-weight: 600;
        font-size: .8rem;
    }

    .btn-tambah {
        background: var(--gold);
        border: none;
        color: #000;
        font-weight: 600;
    }

    .btn-tambah:hover {
        background: var(--gold-hover);
        color: #000;
    }

    .btn-import {
        border: 1px solid #198754;
        color: #198754;
        font-weight: 600;
        background: transparent;
    }

    .btn-import:hover {
        background: #198754;
        color: #fff;
    }

    .btn-action-edit {
        border: 1px solid #ffc107;
        color: #b58100;
        background: #fff;
        border-radius: 6px;
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    .btn-action-edit:hover {
        background: #ffc107;
        color: #fff;
    }

    .btn-action-delete {
        border: 1px solid #dc3545;
        color: #dc3545;
        background: #fff;
        border-radius: 6px;
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    .btn-action-delete:hover {
        background: #dc3545;
        color: #fff;
    }

    .img-soal-thumb {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #ddd;
    }

    .day-selector-card {
        border: 2px solid #eee;
        border-radius: 12px;
        padding: 18px;
        cursor: pointer;
        transition: .2s;
        background: #fff;
    }

    .day-selector-card:hover {
        border-color: var(--gold);
        transform: translateY(-2px);
    }

    .day-selector-card.active {
        border-color: var(--gold);
        background: #fffaf0;
    }

    .day-number {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: var(--bg-dark);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 18px;
    }

    .special-section {
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #ddd;
        margin-bottom: 20px;
    }

    .special-section-header {
        background: var(--bg-dark);
        color: #fff;
        padding: 14px 18px;
        font-weight: 700;
        border-bottom: 2px solid var(--gold);
    }

    .special-section-body {
        padding: 18px;
        background: #fff;
    }

    .aspect-row {
        border-bottom: 1px solid #eee;
        padding: 10px 0;
    }

    .aspect-row:last-child {
        border-bottom: none;
    }

    .aspect-number {
        width: 36px;
        height: 36px;
        background: #f4f5f8;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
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


    min-height: calc(100vh - 66px);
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


    height: calc(100vh - 66px);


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
    background: rgba(255,255,255,.05);


    color: #fff;
}


.nav-link-custom.active {
    background: rgba(255,255,255,.12);


    color: #fff;


    border-left: 4px solid var(--gold);
}



    .empty-day {
        padding: 30px;
        text-align: center;
        color: #777;
        background: #fafafa;
        border-radius: 10px;
    }

</style>


</head>

<body>

<!-- =========================================================
     NAVBAR
========================================================= -->

<?php include 'navbar.php'; ?>

<div class="wrapper">


<!-- =====================================================
     SIDEBAR
====================================================== -->
<?php include 'sidebar.php'; ?>


<!-- =====================================================
     CONTENT
====================================================== -->
<div class="content">

    <!-- =================================================
         STAT CARD
    ================================================== -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="stat-card card-soal">

                <div>
                    <div class="stat-title">
                        TOTAL SOAL
                    </div>

                    <div class="stat-value text-dark">
                        <?= e($total_soal) ?>
                    </div>
                </div>

                <div class="icon-box yellow">
                    <i class="fa-regular fa-file-lines"></i>
                </div>

            </div>

        </div>


        <div class="col-md-4">

            <div class="stat-card card-jawaban">

                <div>
                    <div class="stat-title">
                        JAWABAN MASUK
                    </div>

                    <div class="stat-value text-primary">
                        <?= e($jawaban_masuk) ?>
                    </div>
                </div>

                <div class="icon-box blue">
                    <i class="fa-regular fa-rectangle-list"></i>
                </div>

            </div>

        </div>


        <div class="col-md-4">

            <div class="stat-card card-kkm">

                <button
                    type="button"
                    class="btn-edit-kkm"
                    data-bs-toggle="modal"
                    data-bs-target="#modalEditKKM"
                >
                    <i class="fa-solid fa-pen"></i>
                </button>

                <div>

                    <div class="stat-title">
                        STANDAR KKM
                    </div>

                    <div class="stat-value text-dark">
                        <?= e($standar_kkm) ?>
                    </div>

                </div>

                <div class="icon-box purple">
                    <i class="fa-solid fa-award"></i>
                </div>

            </div>

        </div>

    </div>


    <!-- =================================================
         NOTIFICATION
    ================================================== -->
    <?php if (isset($_GET['msg'])): ?>

        <?php
        $messages = [

            'added' => [
                'success',
                'Soal berhasil ditambahkan!'
            ],

            'updated' => [
                'success',
                'Data soal berhasil diperbarui!'
            ],

            'deleted' => [
                'success',
                'Soal berhasil dihapus!'
            ],

            'kkm_updated' => [
                'success',
                'Standar KKM berhasil diperbarui!'
            ],

            'imported' => [
                'success',
                'Data soal berhasil di-import!'
            ],

            'invalid_file' => [
                'danger',
                'Format file harus CSV!'
            ],

            'day5_added' => [
                'success',
                'Aspek Day 5 berhasil ditambahkan!'
            ],

            'day5_updated' => [
                'success',
                'Aspek Day 5 berhasil diperbarui!'
            ],

            'day5_deleted' => [
                'success',
                'Aspek Day 5 berhasil dihapus!'
            ],

            'day6_added' => [
                'success',
                'Aspek Day 6 berhasil ditambahkan!'
            ],

            'day6_updated' => [
                'success',
                'Aspek Day 6 berhasil diperbarui!'
            ],

            'day6_deleted' => [
                'success',
                'Aspek Day 6 berhasil dihapus!'
            ],

            'day5_use_special' => [
                'warning',
                'Day 5 menggunakan form khusus.'
            ],

            'day6_use_special' => [
                'warning',
                'Day 6 menggunakan form khusus.'
            ],

            'error' => [
                'danger',
                'Terjadi kesalahan saat memproses data.'
            ]
        ];

        $msg_key = $_GET['msg'];

        if (isset($messages[$msg_key])):

            $type = $messages[$msg_key][0];
            $text = $messages[$msg_key][1];
        ?>

            <div class="alert alert-<?= e($type) ?> alert-dismissible fade show">

                <i class="fa-solid fa-circle-info me-1"></i>

                <?= e($text) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>

    <?php endif; ?>


    <!-- =================================================
         CARD UTAMA
    ================================================== -->
    <div class="card-table">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

            <h5 class="fw-bold m-0">

                <i class="fa-solid fa-table-cells me-2"></i>

                Kelola Soal

            </h5>


            <div class="d-flex gap-2">

                <button
                    type="button"
                    class="btn btn-tambah btn-sm px-3"
                    data-bs-toggle="modal"
                    data-bs-target="#modalPilihDay"
                >
                    <i class="fa-solid fa-plus me-1"></i>
                    Tambah Soal
                </button>


                <button
                    type="button"
                    class="btn btn-import btn-sm px-3"
                    data-bs-toggle="modal"
                    data-bs-target="#modalImportSoal"
                >
                    <i class="fa-solid fa-file-csv me-1"></i>
                    Import CSV
                </button>

            </div>

        </div>


        <!-- =================================================
             TABS
        ================================================== -->
        <ul
            class="nav nav-tabs mb-4"
            id="dayTabs"
            role="tablist"
        >

            <?php for ($d = 1; $d <= 6; $d++): ?>

                <li class="nav-item">

                    <button
                        class="nav-link <?= $d === 1 ? 'active' : '' ?>"
                        data-bs-toggle="tab"
                        data-bs-target="#day<?= $d ?>"
                        type="button"
                    >
                        Day <?= $d ?>
                    </button>

                </li>

            <?php endfor; ?>

        </ul>


        <div class="tab-content">


            <!-- =============================================
                 DAY 1-4
            ============================================== -->
            <?php for ($d = 1; $d <= 4; $d++): ?>

                <div
                    class="tab-pane fade <?= $d === 1 ? 'show active' : '' ?>"
                    id="day<?= $d ?>"
                >

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead>

                                <tr class="fw-bold">

                                    <th style="width:8%">
                                        No
                                    </th>

                                    <th style="width:52%">
                                        Pertanyaan
                                    </th>

                                    <th style="width:20%">
                                        Kata Kunci
                                    </th>

                                    <th style="width:10%">
                                        Bobot
                                    </th>

                                    <th style="width:10%"
                                        class="text-center">
                                        Aksi
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php

                            if ($result) {

                                $result->data_seek(0);

                                $ada = false;

                                while ($row = $result->fetch_assoc()) {

                                    if (($row['day'] ?? '') !== 'Day ' . $d) {
                                        continue;
                                    }

                                    $ada = true;

                                    $pertanyaan_val =
                                        $row['pertanyaan']
                                        ??
                                        $row['pertanyaaan']
                                        ??
                                        '';

                                    $gambar_val =
                                        $row['gambar']
                                        ??
                                        '';

                                    ?>

                                    <tr>

                                        <td>
                                            <?= e($row['no_soal'] ?? '-') ?>
                                        </td>

                                        <td class="fw-semibold">

                                            <?= e($pertanyaan_val) ?>

                                        </td>

                                        <td class="text-muted">

                                            <?= e(
                                                $row['kata_kunci']
                                                ?? '-'
                                            ) ?>

                                        </td>

                                        <td class="fw-bold">

                                            <?= e(
                                                $row['bobot']
                                                ?? 1
                                            ) ?>

                                        </td>

                                        <td>

                                            <div class="d-flex gap-1 justify-content-center">

                                                <button
                                                    type="button"
                                                    class="btn-action-edit btn-edit-soal"
                                                    data-id="<?= e($row['id']) ?>"
                                                    data-day="<?= e($row['day']) ?>"
                                                    data-no="<?= e($row['no_soal']) ?>"
                                                    data-pertanyaan="<?= e($pertanyaan_val) ?>"
                                                    data-katakunci="<?= e($row['kata_kunci'] ?? '') ?>"
                                                    data-bobot="<?= e($row['bobot'] ?? 1) ?>"
                                                    data-gambar="<?= e($gambar_val) ?>"
                                                >
                                                    <i class="fa-regular fa-pen-to-square"></i>
                                                </button>


                                                <a
                                                    href="kelola_soal.php?action=delete&id=<?= e($row['id']) ?>"
                                                    class="btn-action-delete"
                                                    onclick="return confirm('Yakin ingin menghapus soal ini?')"
                                                >
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                    <?php
                                }

                                if (!$ada):
                                ?>

                                    <tr>

                                        <td
                                            colspan="5"
                                            class="text-center text-muted py-4"
                                        >
                                            Belum ada soal Day <?= $d ?>.
                                        </td>

                                    </tr>

                                <?php
                                endif;

                            }
                            ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            <?php endfor; ?>


            <!-- =============================================
                 DAY 5
            ============================================== -->
            <div
                class="tab-pane fade"
                id="day5"
            >

                <div class="alert alert-info">

                    <i class="fa-solid fa-circle-info me-2"></i>

                    <strong>Day 5 - Service Excellent & Alur Transaksi</strong>

                    <br>

                    Pada menu ini admin hanya menginput
                    <strong>Aspek Penilaian</strong>.
                    Nilai 1-5 dan catatan diisi pada proses penilaian peserta.

                </div>


                <!-- SERVICE EXCELLENT -->
                <div class="special-section">

                    <div class="special-section-header">

                        <i class="fa-solid fa-star me-2"></i>

                        A. Service Excellent

                    </div>


                    <div class="special-section-body">

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>

                                        <th style="width:10%">
                                            No
                                        </th>

                                        <th>
                                            Aspek Penilaian
                                        </th>

                                        <th style="width:120px"
                                            class="text-center">
                                            Aksi
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>

                                <?php foreach ($day5_service as $row): ?>

                                    <tr>

                                        <td>
                                            <span class="aspect-number">
                                                <?= e($row['nomor']) ?>
                                            </span>
                                        </td>

                                        <td class="fw-semibold">
                                            <?= e($row['aspek_penilaian']) ?>
                                        </td>

                                        <td>

                                            <div class="d-flex justify-content-center gap-1">

                                                <button
                                                    type="button"
                                                    class="btn-action-edit btn-edit-day5"
                                                    data-id="<?= e($row['id']) ?>"
                                                    data-kategori="Service Excellent"
                                                    data-nomor="<?= e($row['nomor']) ?>"
                                                    data-aspek="<?= e($row['aspek_penilaian']) ?>"
                                                >
                                                    <i class="fa-regular fa-pen-to-square"></i>
                                                </button>


                                                <a
                                                    href="kelola_soal.php?action=delete_day5&id=<?= e($row['id']) ?>"
                                                    class="btn-action-delete"
                                                    onclick="return confirm('Hapus aspek ini?')"
                                                >
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>


                        <button
                            type="button"
                            class="btn btn-tambah btn-sm"
                            onclick="openDay5Form('Service Excellent')"
                        >

                            <i class="fa-solid fa-plus me-1"></i>

                            Tambah Aspek Service Excellent

                        </button>

                    </div>

                </div>


                <!-- ALUR TRANSAKSI -->
                <div class="special-section">

                    <div class="special-section-header">

                        <i class="fa-solid fa-arrow-right-arrow-left me-2"></i>

                        B. Alur Transaksi

                    </div>


                    <div class="special-section-body">

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>

                                        <th style="width:10%">
                                            No
                                        </th>

                                        <th>
                                            Aspek Penilaian
                                        </th>

                                        <th style="width:120px"
                                            class="text-center">
                                            Aksi
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>

                                <?php foreach ($day5_transaksi as $row): ?>

                                    <tr>

                                        <td>

                                            <span class="aspect-number">
                                                <?= e($row['nomor']) ?>
                                            </span>

                                        </td>

                                        <td class="fw-semibold">

                                            <?= e(
                                                $row['aspek_penilaian']
                                            ) ?>

                                        </td>

                                        <td>

                                            <div class="d-flex justify-content-center gap-1">

                                                <button
                                                    type="button"
                                                    class="btn-action-edit btn-edit-day5"
                                                    data-id="<?= e($row['id']) ?>"
                                                    data-kategori="Alur Transaksi"
                                                    data-nomor="<?= e($row['nomor']) ?>"
                                                    data-aspek="<?= e($row['aspek_penilaian']) ?>"
                                                >
                                                    <i class="fa-regular fa-pen-to-square"></i>
                                                </button>


                                                <a
                                                    href="kelola_soal.php?action=delete_day5&id=<?= e($row['id']) ?>"
                                                    class="btn-action-delete"
                                                    onclick="return confirm('Hapus aspek ini?')"
                                                >
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>


                        <button
                            type="button"
                            class="btn btn-tambah btn-sm"
                            onclick="openDay5Form('Alur Transaksi')"
                        >

                            <i class="fa-solid fa-plus me-1"></i>

                            Tambah Aspek Alur Transaksi

                        </button>

                    </div>

                </div>

            </div>


            <!-- =============================================
                 DAY 6
            ============================================== -->
            <div
                class="tab-pane fade"
                id="day6"
            >

                <div class="alert alert-warning">

                    <i class="fa-solid fa-triangle-exclamation me-2"></i>

                    <strong>Day 6</strong>

                    <br>

                    Format Day 6 dibuat fleksibel.
                    Silakan masukkan daftar aspek penilaian
                    yang dibutuhkan.

                </div>


                <div class="special-section">

                    <div class="special-section-header">

                        <i class="fa-solid fa-list-check me-2"></i>

                        Aspek Penilaian Day 6

                    </div>


                    <div class="special-section-body">

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>

                                        <th style="width:10%">
                                            No
                                        </th>

                                        <th>
                                            Aspek Penilaian
                                        </th>

                                        <th style="width:120px"
                                            class="text-center">
                                            Aksi
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>

                                <?php if (count($day6_aspek) > 0): ?>

                                    <?php foreach ($day6_aspek as $row): ?>

                                        <tr>

                                            <td>

                                                <span class="aspect-number">
                                                    <?= e($row['nomor']) ?>
                                                </span>

                                            </td>

                                            <td class="fw-semibold">

                                                <?= e(
                                                    $row['aspek_penilaian']
                                                ) ?>

                                            </td>

                                            <td>

                                                <div class="d-flex justify-content-center gap-1">

                                                    <button
                                                        type="button"
                                                        class="btn-action-edit btn-edit-day6"
                                                        data-id="<?= e($row['id']) ?>"
                                                        data-nomor="<?= e($row['nomor']) ?>"
                                                        data-aspek="<?= e($row['aspek_penilaian']) ?>"
                                                    >
                                                        <i class="fa-regular fa-pen-to-square"></i>
                                                    </button>


                                                    <a
                                                        href="kelola_soal.php?action=delete_day6&id=<?= e($row['id']) ?>"
                                                        class="btn-action-delete"
                                                        onclick="return confirm('Hapus aspek Day 6?')"
                                                    >
                                                        <i class="fa-regular fa-trash-can"></i>
                                                    </a>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>

                                        <td
                                            colspan="3"
                                            class="text-center text-muted py-4"
                                        >
                                            Belum ada aspek Day 6.

                                        </td>

                                    </tr>

                                <?php endif; ?>

                                </tbody>

                            </table>

                        </div>


                        <button
                            type="button"
                            class="btn btn-tambah btn-sm"
                            onclick="openDay6Form()"
                        >

                            <i class="fa-solid fa-plus me-1"></i>

                            Tambah Aspek Day 6

                        </button>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


</div>

<!-- =========================================================
     MODAL PILIH DAY
========================================================= -->

<div
    class="modal fade"
    id="modalPilihDay"
    tabindex="-1"
>


<div class="modal-dialog modal-lg modal-dialog-centered">

    <div class="modal-content border-0 shadow">

        <div class="modal-header text-white"
             style="
                background-color:var(--bg-dark);
                border-bottom:2px solid var(--gold);
             "
        >

            <h5 class="modal-title fw-bold">

                <i class="fa-solid fa-plus-circle text-warning me-2"></i>

                Pilih Day

            </h5>


            <button
                type="button"
                class="btn-close btn-close-white"
                data-bs-dismiss="modal"
            ></button>

        </div>


        <div class="modal-body p-4">

            <div class="row g-3">

                <?php for ($d = 1; $d <= 6; $d++): ?>

                    <div class="col-md-4">

                        <div
                            class="day-selector-card"
                            onclick="selectDay(<?= $d ?>)"
                        >

                            <div class="d-flex align-items-center gap-3">

                                <div class="day-number">

                                    <?= $d ?>

                                </div>


                                <div>

                                    <div class="fw-bold">

                                        Day <?= $d ?>

                                    </div>


                                    <small class="text-muted">

                                        <?php if ($d <= 4): ?>

                                            Soal & Pertanyaan

                                        <?php elseif ($d === 5): ?>

                                            Service Excellent & Alur Transaksi

                                        <?php else: ?>

                                            Form Khusus

                                        <?php endif; ?>

                                    </small>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endfor; ?>

            </div>

        </div>

    </div>

</div>


</div>

<!-- =========================================================
     MODAL SOAL DAY 1-4
========================================================= -->

<div
    class="modal fade"
    id="modalSoalBiasa"
    tabindex="-1"
>


<div class="modal-dialog modal-lg modal-dialog-centered">

    <div class="modal-content border-0 shadow">

        <div class="modal-header text-white"
             style="
                background-color:var(--bg-dark);
                border-bottom:2px solid var(--gold);
             "
        >

            <h5 class="modal-title fw-bold">

                <i class="fa-solid fa-file-circle-plus text-warning me-2"></i>

                Input Soal

            </h5>


            <button
                type="button"
                class="btn-close btn-close-white"
                data-bs-dismiss="modal"
            ></button>

        </div>


        <form
            action="kelola_soal.php"
            method="POST"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="action"
                value="add_soal"
            >


            <div class="modal-body p-4">

                <div class="row g-3">

                    <div class="col-md-4">

                        <label class="form-label fw-bold">

                            Hari

                        </label>

                        <select
                            name="day"
                            id="input_day"
                            class="form-select"
                            required
                        >

                            <option value="Day 1">
                                Day 1
                            </option>

                            <option value="Day 2">
                                Day 2
                            </option>

                            <option value="Day 3">
                                Day 3
                            </option>

                            <option value="Day 4">
                                Day 4
                            </option>

                        </select>

                    </div>


                    <div class="col-md-4">

                        <label class="form-label fw-bold">

                            Nomor Soal

                        </label>

                        <input
                            type="number"
                            name="no_soal"
                            class="form-control"
                            min="1"
                            value="1"
                            required
                        >

                    </div>


                    <div class="col-md-4">

                        <label class="form-label fw-bold">

                            Bobot

                        </label>

                        <input
                            type="number"
                            name="bobot"
                            class="form-control"
                            min="1"
                            value="1"
                            required
                        >

                    </div>


                    <div class="col-12">

                        <label class="form-label fw-bold">

                            Pertanyaan

                        </label>

                        <textarea
                            name="pertanyaan"
                            class="form-control"
                            rows="4"
                            required
                        ></textarea>

                    </div>


                    <div class="col-12">

                        <label class="form-label fw-bold">

                            Gambar / Foto Soal

                        </label>

                        <input
                            type="file"
                            name="gambar"
                            class="form-control"
                            accept="image/*"
                        >

                    </div>


                    <div class="col-12">

                        <label class="form-label fw-bold">

                            Kata Kunci Auto-Grading

                        </label>

                        <input
                            type="text"
                            name="kata_kunci"
                            class="form-control"
                            placeholder="Contoh: emas, murni, 24 karat"
                        >

                    </div>

                </div>

            </div>


            <div class="modal-footer bg-light">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Batal
                </button>


                <button
                    type="submit"
                    class="btn btn-tambah"
                >

                    <i class="fa-solid fa-save me-1"></i>

                    Simpan Soal

                </button>

            </div>

        </form>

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


<div class="modal-dialog modal-lg modal-dialog-centered">

    <div class="modal-content border-0 shadow">

        <div class="modal-header text-white"
             style="
                background-color:var(--bg-dark);
                border-bottom:2px solid var(--gold);
             "
        >

            <h5 class="modal-title fw-bold">

                <i class="fa-solid fa-star text-warning me-2"></i>

                Input Aspek Day 5

            </h5>


            <button
                type="button"
                class="btn-close btn-close-white"
                data-bs-dismiss="modal"
            ></button>

        </div>


        <form
            action="kelola_soal.php"
            method="POST"
        >

            <input
                type="hidden"
                name="action"
                value="save_day5_aspek"
            >

            <input
                type="hidden"
                name="id"
                id="day5_id"
                value="0"
            >


            <div class="modal-body p-4">

                <div class="alert alert-info">

                    Day 5 hanya menginput:

                    <strong>
                        No
                    </strong>

                    dan

                    <strong>
                        Aspek Penilaian
                    </strong>.

                </div>


                <div class="mb-3">

                    <label class="form-label fw-bold">

                        Bagian

                    </label>

                    <select
                        name="kategori"
                        id="day5_kategori"
                        class="form-select"
                        required
                    >

                        <option value="Service Excellent">
                            A. Service Excellent
                        </option>

                        <option value="Alur Transaksi">
                            B. Alur Transaksi
                        </option>

                    </select>

                </div>


                <div class="row g-3">

                    <div class="col-md-3">

                        <label class="form-label fw-bold">

                            No

                        </label>

                        <input
                            type="number"
                            name="nomor"
                            id="day5_nomor"
                            class="form-control"
                            min="1"
                            required
                        >

                    </div>


                    <div class="col-md-9">

                        <label class="form-label fw-bold">

                            Aspek Penilaian

                        </label>

                        <input
                            type="text"
                            name="aspek_penilaian"
                            id="day5_aspek"
                            class="form-control"
                            placeholder="Contoh: Smiling Voice"
                            required
                        >

                    </div>

                </div>

            </div>


            <div class="modal-footer bg-light">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Batal
                </button>


                <button
                    type="submit"
                    class="btn btn-tambah"
                >

                    <i class="fa-solid fa-save me-1"></i>

                    Simpan Aspek

                </button>

            </div>

        </form>

    </div>

</div>


</div>

<!-- =========================================================
     MODAL DAY 6
========================================================= -->

<div
    class="modal fade"
    id="modalDay6"
    tabindex="-1"
>


<div class="modal-dialog modal-lg modal-dialog-centered">

    <div class="modal-content border-0 shadow">

        <div class="modal-header text-white"
             style="
                background-color:var(--bg-dark);
                border-bottom:2px solid var(--gold);
             "
        >

            <h5 class="modal-title fw-bold">

                <i class="fa-solid fa-list-check text-warning me-2"></i>

                Input Aspek Day 6

            </h5>


            <button
                type="button"
                class="btn-close btn-close-white"
                data-bs-dismiss="modal"
            ></button>

        </div>


        <form
            action="kelola_soal.php"
            method="POST"
        >

            <input
                type="hidden"
                name="action"
                value="save_day6_aspek"
            >

            <input
                type="hidden"
                name="id"
                id="day6_id"
                value="0"
            >


            <div class="modal-body p-4">

                <div class="alert alert-warning">

                    Format Day 6 masih fleksibel.
                    Masukkan nomor dan aspek penilaiannya.

                </div>


                <div class="row g-3">

                    <div class="col-md-3">

                        <label class="form-label fw-bold">

                            No

                        </label>

                        <input
                            type="number"
                            name="nomor"
                            id="day6_nomor"
                            class="form-control"
                            min="1"
                            required
                        >

                    </div>


                    <div class="col-md-9">

                        <label class="form-label fw-bold">

                            Aspek Penilaian

                        </label>

                        <input
                            type="text"
                            name="aspek_penilaian"
                            id="day6_aspek"
                            class="form-control"
                            required
                        >

                    </div>

                </div>

            </div>


            <div class="modal-footer bg-light">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Batal
                </button>


                <button
                    type="submit"
                    class="btn btn-tambah"
                >

                    <i class="fa-solid fa-save me-1"></i>

                    Simpan Aspek

                </button>

            </div>

        </form>

    </div>

</div>


</div>

<!-- =========================================================
     MODAL EDIT SOAL BIASA
========================================================= -->

<div
    class="modal fade"
    id="modalEditSoal"
    tabindex="-1"
>


<div class="modal-dialog modal-lg modal-dialog-centered">

    <div class="modal-content border-0 shadow">

        <div class="modal-header text-white"
             style="
                background-color:var(--bg-dark);
                border-bottom:2px solid var(--gold);
             "
        >

            <h5 class="modal-title fw-bold">

                <i class="fa-regular fa-pen-to-square text-warning me-2"></i>

                Edit Soal

            </h5>


            <button
                type="button"
                class="btn-close btn-close-white"
                data-bs-dismiss="modal"
            ></button>

        </div>


        <form
            action="kelola_soal.php"
            method="POST"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="action"
                value="edit_soal"
            >

            <input
                type="hidden"
                name="id_soal"
                id="edit_id"
            >


            <div class="modal-body p-4">

                <div class="row g-3">

                    <div class="col-md-4">

                        <label class="form-label fw-bold">

                            Hari

                        </label>

                        <select
                            name="day"
                            id="edit_day"
                            class="form-select"
                            required
                        >

                            <option value="Day 1">
                                Day 1
                            </option>

                            <option value="Day 2">
                                Day 2
                            </option>

                            <option value="Day 3">
                                Day 3
                            </option>

                            <option value="Day 4">
                                Day 4
                            </option>

                        </select>

                    </div>


                    <div class="col-md-4">

                        <label class="form-label fw-bold">

                            No Soal

                        </label>

                        <input
                            type="number"
                            name="no_soal"
                            id="edit_no"
                            class="form-control"
                            min="1"
                            required
                        >

                    </div>


                    <div class="col-md-4">

                        <label class="form-label fw-bold">

                            Bobot

                        </label>

                        <input
                            type="number"
                            name="bobot"
                            id="edit_bobot"
                            class="form-control"
                            min="1"
                            required
                        >

                    </div>


                    <div class="col-12">

                        <label class="form-label fw-bold">

                            Pertanyaan

                        </label>

                        <textarea
                            name="pertanyaan"
                            id="edit_pertanyaan"
                            class="form-control"
                            rows="4"
                            required
                        ></textarea>

                    </div>


                    <div class="col-12">

                        <label class="form-label fw-bold">

                            Gambar Baru

                        </label>

                        <input
                            type="file"
                            name="gambar"
                            class="form-control"
                            accept="image/*"
                        >

                        <div
                            id="edit_gambar_preview"
                            class="mt-2"
                        ></div>

                    </div>


                    <div class="col-12">

                        <label class="form-label fw-bold">

                            Kata Kunci

                        </label>

                        <input
                            type="text"
                            name="kata_kunci"
                            id="edit_katakunci"
                            class="form-control"
                        >

                    </div>

                </div>

            </div>


            <div class="modal-footer bg-light">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Batal
                </button>


                <button
                    type="submit"
                    class="btn btn-tambah"
                >

                    <i class="fa-solid fa-save me-1"></i>

                    Update Soal

                </button>

            </div>

        </form>

    </div>

</div>


</div>

<!-- =========================================================
     MODAL IMPORT CSV
========================================================= -->

<div
    class="modal fade"
    id="modalImportSoal"
    tabindex="-1"
>


<div class="modal-dialog modal-dialog-centered">

    <div class="modal-content border-0 shadow">

        <div class="modal-header text-white"
             style="
                background-color:var(--bg-dark);
                border-bottom:2px solid var(--gold);
             "
        >

            <h5 class="modal-title fw-bold">

                <i class="fa-solid fa-file-csv text-success me-2"></i>

                Import CSV

            </h5>


            <button
                type="button"
                class="btn-close btn-close-white"
                data-bs-dismiss="modal"
            ></button>

        </div>


        <form
            action="kelola_soal.php"
            method="POST"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="action"
                value="import_soal"
            >


            <div class="modal-body p-4">

                <label class="form-label fw-bold">

                    File CSV

                </label>

                <input
                    type="file"
                    name="file_excel"
                    class="form-control"
                    accept=".csv"
                    required
                >


                <div class="alert alert-info mt-3 mb-0">

                    <strong>Format CSV:</strong>

                    <br>

                    Hari, No Soal, Pertanyaan, Kata Kunci, Bobot

                    <br><br>

                    Import CSV hanya untuk
                    <strong>Day 1–4</strong>.

                </div>

            </div>


            <div class="modal-footer bg-light">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Batal
                </button>


                <button
                    type="submit"
                    class="btn btn-success"
                >

                    <i class="fa-solid fa-upload me-1"></i>

                    Upload & Import

                </button>

            </div>

        </form>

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

// ============================================================
// GLOBAL MODAL
// ============================================================
let modalPilihDay;
let modalSoalBiasa;
let modalDay5;
let modalDay6;
let modalEditSoal;


// ============================================================
// DOM READY
// ============================================================
document.addEventListener(
    'DOMContentLoaded',
    function () {

        modalPilihDay =
            new bootstrap.Modal(
                document.getElementById('modalPilihDay')
            );

        modalSoalBiasa =
            new bootstrap.Modal(
                document.getElementById('modalSoalBiasa')
            );

        modalDay5 =
            new bootstrap.Modal(
                document.getElementById('modalDay5')
            );

        modalDay6 =
            new bootstrap.Modal(
                document.getElementById('modalDay6')
            );

        modalEditSoal =
            new bootstrap.Modal(
                document.getElementById('modalEditSoal')
            );


        // ====================================================
        // EDIT SOAL BIASA
        // ====================================================
        document
            .querySelectorAll('.btn-edit-soal')
            .forEach(
                function (button) {

                    button.addEventListener(
                        'click',
                        function () {

                            document
                                .getElementById('edit_id')
                                .value =
                                this.dataset.id || '';

                            document
                                .getElementById('edit_day')
                                .value =
                                this.dataset.day || 'Day 1';

                            document
                                .getElementById('edit_no')
                                .value =
                                this.dataset.no || 1;

                            document
                                .getElementById('edit_pertanyaan')
                                .value =
                                this.dataset.pertanyaan || '';

                            document
                                .getElementById('edit_katakunci')
                                .value =
                                this.dataset.katakunci || '';

                            document
                                .getElementById('edit_bobot')
                                .value =
                                this.dataset.bobot || 1;


                            const preview =
                                document.getElementById(
                                    'edit_gambar_preview'
                                );


                            if (
                                this.dataset.gambar &&
                                this.dataset.gambar.trim() !== ''
                            ) {

                                preview.innerHTML = `

                                    <div class="d-flex align-items-center gap-2">

                                        <span class="text-muted">
                                            Gambar Saat Ini:
                                        </span>

                                        <img
                                            src="uploads/${encodeURIComponent(this.dataset.gambar)}"
                                            class="img-soal-thumb"
                                            alt="Preview"
                                        >

                                    </div>

                                `;

                            } else {

                                preview.innerHTML = '';

                            }


                            modalEditSoal.show();

                        }
                    );

                }
            );


        // ====================================================
        // EDIT DAY 5
        // ====================================================
        document
            .querySelectorAll('.btn-edit-day5')
            .forEach(
                function (button) {

                    button.addEventListener(
                        'click',
                        function () {

                            document
                                .getElementById('day5_id')
                                .value =
                                this.dataset.id || 0;

                            document
                                .getElementById('day5_kategori')
                                .value =
                                this.dataset.kategori || 'Service Excellent';

                            document
                                .getElementById('day5_nomor')
                                .value =
                                this.dataset.nomor || 1;

                            document
                                .getElementById('day5_aspek')
                                .value =
                                this.dataset.aspek || '';

                            modalDay5.show();

                        }
                    );

                }
            );


        // ====================================================
        // EDIT DAY 6
        // ====================================================
        document
            .querySelectorAll('.btn-edit-day6')
            .forEach(
                function (button) {

                    button.addEventListener(
                        'click',
                        function () {

                            document
                                .getElementById('day6_id')
                                .value =
                                this.dataset.id || 0;

                            document
                                .getElementById('day6_nomor')
                                .value =
                                this.dataset.nomor || 1;

                            document
                                .getElementById('day6_aspek')
                                .value =
                                this.dataset.aspek || '';

                            modalDay6.show();

                        }
                    );

                }
            );

    }
);


// ============================================================
// PILIH DAY
// ============================================================
function selectDay(day)
{

    // Tutup modal pilih day
    if (modalPilihDay) {
        modalPilihDay.hide();
    }


    // --------------------------------------------------------
    // DAY 1-4
    // --------------------------------------------------------
    if (day >= 1 && day <= 4) {

        document
            .getElementById('input_day')
            .value =
            'Day ' + day;

        document
            .querySelector('#modalSoalBiasa .modal-title')
            .innerHTML = `

                <i class="fa-solid fa-file-circle-plus text-warning me-2"></i>

                Input Soal Day ${day}

            `;

        setTimeout(
            function () {

                modalSoalBiasa.show();

            },
            250
        );

        return;
    }


    // --------------------------------------------------------
    // DAY 5
    // --------------------------------------------------------
    if (day === 5) {

        setTimeout(
            function () {

                openDay5Form(
                    'Service Excellent'
                );

            },
            250
        );

        return;
    }


    // --------------------------------------------------------
    // DAY 6
    // --------------------------------------------------------
    if (day === 6) {

        setTimeout(
            function () {

                openDay6Form();

            },
            250
        );

        return;
    }

}


// ============================================================
// OPEN DAY 5
// ============================================================
function openDay5Form(kategori)
{

    document
        .getElementById('day5_id')
        .value = 0;

    document
        .getElementById('day5_kategori')
        .value = kategori;

    document
        .getElementById('day5_nomor')
        .value = '';

    document
        .getElementById('day5_aspek')
        .value = '';


    document
        .querySelector('#modalDay5 .modal-title')
        .innerHTML = `

            <i class="fa-solid fa-star text-warning me-2"></i>

            Input Aspek Day 5

        `;


    modalDay5.show();

}


// ============================================================
// OPEN DAY 6
// ============================================================
function openDay6Form()
{

    document
        .getElementById('day6_id')
        .value = 0;

    document
        .getElementById('day6_nomor')
        .value = '';

    document
        .getElementById('day6_aspek')
        .value = '';


    modalDay6.show();

}


// ============================================================
// KETIKA TAB DAY 5 DIBUKA
// ============================================================
document
    .querySelector('[data-bs-target="#day5"]')
    ?.addEventListener(
        'shown.bs.tab',
        function () {

            console.log(
                'Day 5 aktif'
            );

        }
    );


// ============================================================
// KETIKA TAB DAY 6 DIBUKA
// ============================================================
document
    .querySelector('[data-bs-target="#day6"]')
    ?.addEventListener(
        'shown.bs.tab',
        function () {

            console.log(
                'Day 6 aktif'
            );

        }
    );

</script>

</body>

</html>
