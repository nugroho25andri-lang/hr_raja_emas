```php
<?php
session_start();

/*
|--------------------------------------------------------------------------
| 1. SET ZONA WAKTU
|--------------------------------------------------------------------------
*/
date_default_timezone_set('Asia/Jakarta');

/*
|--------------------------------------------------------------------------
| 2. AKTIFKAN MYSQLI EXCEPTION
|--------------------------------------------------------------------------
| Supaya error seperti:
| "Field 'id' doesn't have a default value"
| bisa ditangkap oleh try/catch.
*/
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/*
|--------------------------------------------------------------------------
| 3. CEK SESI LOGIN CABANG
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['logged_in']) || empty($_SESSION['auth_cabang'])) {
    header("Location: login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| 4. KONEKSI DATABASE
|--------------------------------------------------------------------------
*/
$host   = "localhost";
$user   = "root";
$pass   = "26reijuara!";
$dbname = "db_cbt_rei";

try {

    $conn = new mysqli($host, $user, $pass, $dbname);

    // Set charset
    $conn->set_charset("utf8mb4");

    // Set timezone database
    $conn->query("SET time_zone = '+07:00'");

} catch (Exception $e) {

    die("Koneksi database gagal: " . htmlspecialchars($e->getMessage()));
}

/*
|--------------------------------------------------------------------------
| 5. VALIDASI METHOD POST
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: 2week.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| 6. AMBIL DATA FORM
|--------------------------------------------------------------------------
*/
$auth_cabang = $_SESSION['auth_cabang'];

$id_peserta = isset($_POST['id_peserta'])
    ? intval($_POST['id_peserta'])
    : 0;

$id_checkpoint = isset($_POST['id_checkpoint'])
    ? intval($_POST['id_checkpoint'])
    : 0;

$id_template = isset($_POST['id_template'])
    ? intval($_POST['id_template'])
    : 0;

$assessment_date = !empty($_POST['assessment_date'])
    ? $_POST['assessment_date']
    : date('Y-m-d');

/*
|--------------------------------------------------------------------------
| 7. VALIDASI DATA UTAMA
|--------------------------------------------------------------------------
*/
if ($id_peserta <= 0) {

    echo "<script>
        alert('ID Peserta tidak valid!');
        window.history.back();
    </script>";
    exit();
}

if ($id_checkpoint <= 0) {

    echo "<script>
        alert('ID Checkpoint tidak valid!');
        window.history.back();
    </script>";
    exit();
}

/*
|--------------------------------------------------------------------------
| 8. FOLDER UPLOAD
|--------------------------------------------------------------------------
*/
$upload_dir = __DIR__ . "/uploads/ojt_evidence/";

// Path untuk database
$upload_db_dir = "uploads/ojt_evidence/";

if (!is_dir($upload_dir)) {

    if (!mkdir($upload_dir, 0777, true)) {

        echo "<script>
            alert('Folder upload tidak dapat dibuat.');
            window.history.back();
        </script>";
        exit();
    }
}

/*
|--------------------------------------------------------------------------
| 9. EXTENSION FILE YANG DIPERBOLEHKAN
|--------------------------------------------------------------------------
*/
$allowed_extensions = [
    'jpg',
    'jpeg',
    'png',
    'pdf',
    'doc',
    'docx',
    'mp4',
    'avi',
    'mov'
];

/*
|--------------------------------------------------------------------------
| 10. BATAS UKURAN FILE
|--------------------------------------------------------------------------
| 100 MB per file
*/
$max_file_size = 100 * 1024 * 1024;

/*
|--------------------------------------------------------------------------
| 11. ARRAY FILE YANG BERHASIL DIUPLOAD
|--------------------------------------------------------------------------
*/
$uploaded_files_per_indikator = [];

/*
|--------------------------------------------------------------------------
| 12. PROSES FILE UPLOAD
|--------------------------------------------------------------------------
*/
foreach ($_FILES as $key => $file_info) {

    /*
    | Hanya proses input dengan nama:
    | evidence_123
    */
    if (strpos($key, 'evidence_') !== 0) {
        continue;
    }

    /*
    | Jika tidak ada file
    */
    if (
        !isset($file_info['name']) ||
        empty($file_info['name'])
    ) {
        continue;
    }

    /*
    | Ambil ID indikator
    */
    $id_indikator = intval(
        str_replace('evidence_', '', $key)
    );

    if ($id_indikator <= 0) {
        continue;
    }

    /*
    | Cek error upload
    */
    if (
        !isset($file_info['error']) ||
        $file_info['error'] !== UPLOAD_ERR_OK
    ) {

        $upload_error = isset($file_info['error'])
            ? $file_info['error']
            : -1;

        throw new Exception(
            "Upload file untuk indikator {$id_indikator} gagal. Kode error: {$upload_error}"
        );
    }

    /*
    | Data file
    */
    $original_name = $file_info['name'];
    $tmp_name      = $file_info['tmp_name'];
    $file_size     = $file_info['size'];

    /*
    | Ambil extension
    */
    $file_ext = strtolower(
        pathinfo($original_name, PATHINFO_EXTENSION)
    );

    /*
    | Validasi extension
    */
    if (!in_array($file_ext, $allowed_extensions, true)) {

        throw new Exception(
            "Format file '{$original_name}' tidak diperbolehkan."
        );
    }

    /*
    | Validasi ukuran
    */
    if ($file_size > $max_file_size) {

        throw new Exception(
            "File '{$original_name}' terlalu besar. Maksimal 100 MB."
        );
    }

    /*
    | Pastikan file benar-benar hasil upload PHP
    */
    if (!is_uploaded_file($tmp_name)) {

        throw new Exception(
            "File '{$original_name}' tidak valid."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Buat nama file unik
    |--------------------------------------------------------------------------
    */
    $unique_id = uniqid('', true);

    $new_file_name =
        "OJT_IND_" .
        $id_indikator .
        "_P" .
        $id_peserta .
        "_" .
        date('YmdHis') .
        "_" .
        $unique_id .
        "." .
        $file_ext;

    /*
    | Path fisik
    */
    $target_path = $upload_dir . $new_file_name;

    /*
    | Path yang disimpan ke database
    */
    $db_file_path = $upload_db_dir . $new_file_name;

    /*
    |--------------------------------------------------------------------------
    | Pindahkan file
    |--------------------------------------------------------------------------
    */
    if (!move_uploaded_file($tmp_name, $target_path)) {

        throw new Exception(
            "Gagal memindahkan file '{$original_name}'."
        );
    }

    /*
    | Simpan ke array
    */
    $uploaded_files_per_indikator[$id_indikator] = [
        'file_path' => $db_file_path,
        'physical_path' => $target_path,
        'original_name' => $original_name
    ];
}

/*
|--------------------------------------------------------------------------
| 13. VALIDASI
|--------------------------------------------------------------------------
| Kalau tidak ada file sama sekali, tetap boleh membuat submission
| jika memang dibutuhkan.
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| 14. MULAI TRANSACTION
|--------------------------------------------------------------------------
*/
$conn->begin_transaction();

$created_files = [];

try {

    /*
    |--------------------------------------------------------------------------
    | A. CEK MASTER SUBMISSION
    |--------------------------------------------------------------------------
    |
    | Satu peserta + satu checkpoint = satu submission.
    |
    */
    $stmt_cek = $conn->prepare("
        SELECT id
        FROM ojt_submissions
        WHERE peserta_id = ?
          AND checkpoint_id = ?
        LIMIT 1
    ");

    $stmt_cek->bind_param(
        "ii",
        $id_peserta,
        $id_checkpoint
    );

    $stmt_cek->execute();

    $res_cek = $stmt_cek->get_result();

    /*
    | Waktu sekarang
    */
    $now = date("Y-m-d H:i:s");

    /*
    |--------------------------------------------------------------------------
    | B. JIKA SUBMISSION SUDAH ADA
    |--------------------------------------------------------------------------
    */
    if ($res_cek->num_rows > 0) {

        $row_sub = $res_cek->fetch_assoc();

        $submission_id = intval($row_sub['id']);

        /*
        | Update status
        */
        $stmt_u = $conn->prepare("
            UPDATE ojt_submissions
            SET
                status_hr = 'Pending',
                updated_at = ?
            WHERE id = ?
        ");

        $stmt_u->bind_param(
            "si",
            $now,
            $submission_id
        );

        $stmt_u->execute();

        $stmt_u->close();

    }

    /*
    |--------------------------------------------------------------------------
    | C. JIKA SUBMISSION BELUM ADA
    |--------------------------------------------------------------------------
    */
    else {

        /*
        | PENTING:
        | Kolom id TIDAK dimasukkan karena harus AUTO_INCREMENT.
        */
        $stmt_i = $conn->prepare("
            INSERT INTO ojt_submissions
            (
                peserta_id,
                checkpoint_id,
                cabang,
                status_hr,
                created_at
            )
            VALUES
            (
                ?,
                ?,
                ?,
                'Pending',
                ?
            )
        ");

        $stmt_i->bind_param(
            "iiss",
            $id_peserta,
            $id_checkpoint,
            $auth_cabang,
            $now
        );

        $stmt_i->execute();

        /*
        | Ambil ID hasil AUTO_INCREMENT
        */
        $submission_id = $conn->insert_id;

        $stmt_i->close();

        /*
        | Pastikan ID berhasil didapat
        */
        if ($submission_id <= 0) {

            throw new Exception(
                "Submission berhasil dibuat tetapi ID submission tidak ditemukan."
            );
        }
    }

    $stmt_cek->close();

    /*
    |--------------------------------------------------------------------------
    | D. PROSES DETAIL FILE PER INDIKATOR
    |--------------------------------------------------------------------------
    */
    foreach (
        $uploaded_files_per_indikator
        as $ind_id => $file_data
    ) {

        $file_path = $file_data['file_path'];

        /*
        |--------------------------------------------------------------------------
        | Cek apakah detail sudah ada
        |--------------------------------------------------------------------------
        */
        $stmt_d_cek = $conn->prepare("
            SELECT id, file_path
            FROM ojt_submission_details
            WHERE submission_id = ?
              AND indikator_id = ?
            LIMIT 1
        ");

        $stmt_d_cek->bind_param(
            "ii",
            $submission_id,
            $ind_id
        );

        $stmt_d_cek->execute();

        $res_d_cek = $stmt_d_cek->get_result();

        /*
        |--------------------------------------------------------------------------
        | E. UPDATE DETAIL YANG SUDAH ADA
        |--------------------------------------------------------------------------
        */
        if ($res_d_cek->num_rows > 0) {

            $row_detail = $res_d_cek->fetch_assoc();

            /*
            | File lama
            */
            $old_file_path = $row_detail['file_path'];

            /*
            | Update database
            */
            $stmt_d_u = $conn->prepare("
                UPDATE ojt_submission_details
                SET file_path = ?
                WHERE submission_id = ?
                  AND indikator_id = ?
            ");

            $stmt_d_u->bind_param(
                "sii",
                $file_path,
                $submission_id,
                $ind_id
            );

            $stmt_d_u->execute();

            $stmt_d_u->close();

            /*
            |--------------------------------------------------------------------------
            | Hapus file lama setelah database berhasil diupdate
            |--------------------------------------------------------------------------
            */
            if (!empty($old_file_path)) {

                $old_physical_path =
                    __DIR__ . "/" . $old_file_path;

                if (
                    file_exists($old_physical_path) &&
                    $old_physical_path !== $file_data['physical_path']
                ) {

                    @unlink($old_physical_path);
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | F. INSERT DETAIL BARU
        |--------------------------------------------------------------------------
        */
        else {

            /*
            | PENTING:
            | Kolom id tidak dimasukkan karena harus AUTO_INCREMENT.
            */
            $stmt_d_i = $conn->prepare("
                INSERT INTO ojt_submission_details
                (
                    submission_id,
                    indikator_id,
                    file_path
                )
                VALUES
                (
                    ?,
                    ?,
                    ?
                )
            ");

            $stmt_d_i->bind_param(
                "iis",
                $submission_id,
                $ind_id,
                $file_path
            );

            $stmt_d_i->execute();

            $stmt_d_i->close();
        }

        $stmt_d_cek->close();

        /*
        | Simpan file yang berhasil diproses
        */
        $created_files[] =
            $file_data['physical_path'];
    }

    /*
    |--------------------------------------------------------------------------
    | G. COMMIT TRANSACTION
    |--------------------------------------------------------------------------
    */
    $conn->commit();

    /*
    |--------------------------------------------------------------------------
    | H. TUTUP KONEKSI
    |--------------------------------------------------------------------------
    */
    $conn->close();

    /*
    |--------------------------------------------------------------------------
    | I. BERHASIL
    |--------------------------------------------------------------------------
    */
    echo "<script>
        alert('Berhasil! Seluruh file evidence OJT berhasil disimpan.');
        window.location.href = '2week.php';
    </script>";

    exit();

}

/*
|--------------------------------------------------------------------------
| 15. ERROR
|--------------------------------------------------------------------------
*/
catch (Throwable $e) {

    /*
    | Rollback database
    */
    try {
        $conn->rollback();
    } catch (Throwable $rollback_error) {
        // Abaikan error rollback
    }

    /*
    |--------------------------------------------------------------------------
    | Hapus file yang sudah ter-upload jika database gagal
    |--------------------------------------------------------------------------
    */
    foreach ($created_files as $created_file) {

        if (
            !empty($created_file) &&
            file_exists($created_file)
        ) {

            @unlink($created_file);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Ambil pesan error
    |--------------------------------------------------------------------------
    */
    $error_message = $e->getMessage();

    /*
    | Escape agar aman dimasukkan ke JavaScript
    */
    $error_message_js = json_encode(
        "Gagal menyimpan file:\n" . $error_message,
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
    );

    /*
    |--------------------------------------------------------------------------
    | Tampilkan error
    |--------------------------------------------------------------------------
    */
    echo "<script>
        alert($error_message_js);
        window.history.back();
    </script>";

    exit();
}
?>
```
