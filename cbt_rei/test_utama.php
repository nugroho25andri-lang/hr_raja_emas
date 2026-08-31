
<?php
// =========================================================
// CBT RAJA EMAS INDONESIA
// FILE UTAMA
// =========================================================

// Bypass Ngrok Free Warning Page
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
    die(json_encode([
        "status" => "error",
        "message" => "Database Connection Failed: " . $conn->connect_error
    ], JSON_UNESCAPED_UNICODE));
}

$conn->set_charset("utf8mb4");


// =========================================================
// 2. BASE URL
// =========================================================

$protocol = (
    !empty($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
)
    ? "https://"
    : "http://";

$base_url =
    rtrim(
        $protocol .
        $_SERVER['HTTP_HOST'] .
        dirname($_SERVER['PHP_SELF']),
        '/'
    ) . '/';


// =========================================================
// 3. HELPER JSON RESPONSE
// =========================================================

function jsonResponse($data)
{
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}
$data_soal_day5_aspek = [];

$resultDay5 = $conn->query(
    "
    SELECT
        id,
        kategori,
        nomor,
        aspek_penilaian
    FROM soal_day5_aspek
    ORDER BY kategori ASC, nomor ASC
    "
);

if ($resultDay5) {

    $data_soal_day5_aspek =
        $resultDay5->fetch_all(
            MYSQLI_ASSOC
        );

}


// =========================================================
// 5. SAVE PENILAIAN DAY 5
// =========================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $input =
        file_get_contents("php://input");

    $data =
        json_decode(
            $input,
            true
        );


    // =====================================================
    // ACTION SAVE DAY 5
    // =====================================================

    if (
        is_array($data) &&
        isset($data['action']) &&
        $data['action'] === 'save_day5'
    ) {

        // =================================================
        // ID PESERTA
        // =================================================

        $id_peserta =
            isset($data['id_peserta'])
                ? (int)$data['id_peserta']
                : 0;


        if ($id_peserta <= 0) {

            jsonResponse([
                "status" => "error",
                "message" => "ID peserta tidak valid."
            ]);

        }


        // =================================================
        // DAFTAR FIELD DAY 5
        // =================================================

        $fields = [

            // Service Excellent
            'smiling_voice',
            'intonasi',
            'artikulasi',
            'senyum_eye_contact',
            'body_language',

            // Alur Transaksi
            'penyambutan_customer',
            'menanyakan_kepemilikan',
            'identitas_usia',
            'rekening_pribadi',
            'pengecekan_barang',
            'pembuatan_invoice',
            'surat_pernyataan',
            'penandatanganan_dokumen',
            'payment',
            'closing'

        ];


        // =================================================
        // AMBIL NILAI
        // =================================================

        $nilai = [];

        $total_nilai = 0;


        foreach ($fields as $field) {

            $value =
                isset($data[$field])
                    ? (int)$data[$field]
                    : 0;


            // Nilai harus 1-5
            if (
                $value < 1 ||
                $value > 5
            ) {

                jsonResponse([
                    "status" => "error",
                    "message" =>
                        "Nilai untuk " .
                        $field .
                        " harus antara 1 sampai 5."
                ]);

            }


            $nilai[$field] =
                $value;

            $total_nilai +=
                $value;

        }


        // =================================================
        // CATATAN
        // =================================================

        $catatan = [];


        foreach ($fields as $field) {

            $catatanField =
                $field . '_catatan';


            $catatan[$catatanField] =
                trim(
                    $data[$catatanField] ?? ''
                );

        }


        // =================================================
        // HITUNG NILAI AKHIR
        //
        // 15 aspek x 5 = 75
        // Nilai akhir = total / 75 x 100
        // =================================================

        $nilai_akhir =
            round(
                ($total_nilai / 75) * 100,
                2
            );


        // =================================================
        // CEK DATA LAMA
        // =================================================

        $stmtCheck =
            $conn->prepare(
                "
                SELECT id
                FROM penilaian_day5
                WHERE id_peserta = ?
                LIMIT 1
                "
            );


        if (!$stmtCheck) {

            jsonResponse([
                "status" => "error",
                "message" =>
                    "Gagal mengecek data Day 5: " .
                    $conn->error
            ]);

        }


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
        // UPDATE JIKA SUDAH ADA
        // =================================================

        if ($dataLama) {

            $sql = "
                UPDATE penilaian_day5
                SET

                    smiling_voice = ?,
                    smiling_voice_catatan = ?,

                    intonasi = ?,
                    intonasi_catatan = ?,

                    artikulasi = ?,
                    artikulasi_catatan = ?,

                    senyum_eye_contact = ?,
                    senyum_eye_contact_catatan = ?,

                    body_language = ?,
                    body_language_catatan = ?,

                    penyambutan_customer = ?,
                    penyambutan_customer_catatan = ?,

                    menanyakan_kepemilikan = ?,
                    menanyakan_kepemilikan_catatan = ?,

                    identitas_usia = ?,
                    identitas_usia_catatan = ?,

                    rekening_pribadi = ?,
                    rekening_pribadi_catatan = ?,

                    pengecekan_barang = ?,
                    pengecekan_barang_catatan = ?,

                    pembuatan_invoice = ?,
                    pembuatan_invoice_catatan = ?,

                    surat_pernyataan = ?,
                    surat_pernyataan_catatan = ?,

                    penandatanganan_dokumen = ?,
                    penandatanganan_dokumen_catatan = ?,

                    payment = ?,
                    payment_catatan = ?,

                    closing = ?,
                    closing_catatan = ?,

                    total_nilai = ?,
                    nilai_akhir = ?,

                    updated_at = NOW()

                WHERE id_peserta = ?
            ";


            $stmt =
                $conn->prepare($sql);


            if (!$stmt) {

                jsonResponse([
                    "status" => "error",
                    "message" =>
                        "Prepare UPDATE Day 5 gagal: " .
                        $conn->error
                ]);

            }


            /*
             * 15 x pasangan:
             * i = nilai
             * s = catatan
             *
             * kemudian:
             * dd = total_nilai, nilai_akhir
             * i  = id_peserta
             *
             * Total parameter = 33
             */

            $stmt->bind_param(
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "dd" .
                "i",

                $nilai['smiling_voice'],
                $catatan['smiling_voice_catatan'],

                $nilai['intonasi'],
                $catatan['intonasi_catatan'],

                $nilai['artikulasi'],
                $catatan['artikulasi_catatan'],

                $nilai['senyum_eye_contact'],
                $catatan['senyum_eye_contact_catatan'],

                $nilai['body_language'],
                $catatan['body_language_catatan'],

                $nilai['penyambutan_customer'],
                $catatan['penyambutan_customer_catatan'],

                $nilai['menanyakan_kepemilikan'],
                $catatan['menanyakan_kepemilikan_catatan'],

                $nilai['identitas_usia'],
                $catatan['identitas_usia_catatan'],

                $nilai['rekening_pribadi'],
                $catatan['rekening_pribadi_catatan'],

                $nilai['pengecekan_barang'],
                $catatan['pengecekan_barang_catatan'],

                $nilai['pembuatan_invoice'],
                $catatan['pembuatan_invoice_catatan'],

                $nilai['surat_pernyataan'],
                $catatan['surat_pernyataan_catatan'],

                $nilai['penandatanganan_dokumen'],
                $catatan['penandatanganan_dokumen_catatan'],

                $nilai['payment'],
                $catatan['payment_catatan'],

                $nilai['closing'],
                $catatan['closing_catatan'],

                $total_nilai,
                $nilai_akhir,

                $id_peserta
            );


        // =================================================
        // INSERT JIKA BELUM ADA
        // =================================================

        } else {

            $sql = "
                INSERT INTO penilaian_day5 (

                    id_peserta,

                    smiling_voice,
                    smiling_voice_catatan,

                    intonasi,
                    intonasi_catatan,

                    artikulasi,
                    artikulasi_catatan,

                    senyum_eye_contact,
                    senyum_eye_contact_catatan,

                    body_language,
                    body_language_catatan,

                    penyambutan_customer,
                    penyambutan_customer_catatan,

                    menanyakan_kepemilikan,
                    menanyakan_kepemilikan_catatan,

                    identitas_usia,
                    identitas_usia_catatan,

                    rekening_pribadi,
                    rekening_pribadi_catatan,

                    pengecekan_barang,
                    pengecekan_barang_catatan,

                    pembuatan_invoice,
                    pembuatan_invoice_catatan,

                    surat_pernyataan,
                    surat_pernyataan_catatan,

                    penandatanganan_dokumen,
                    penandatanganan_dokumen_catatan,

                    payment,
                    payment_catatan,

                    closing,
                    closing_catatan,

                    total_nilai,
                    nilai_akhir,

                    created_at,
                    updated_at

                )
                VALUES (

                    ?,

                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,

                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?,

                    ?,
                    ?,

                    NOW(),
                    NOW()
                )
            ";


            $stmt =
                $conn->prepare($sql);


            if (!$stmt) {

                jsonResponse([
                    "status" => "error",
                    "message" =>
                        "Prepare INSERT Day 5 gagal: " .
                        $conn->error
                ]);

            }


            /*
             * 1 id_peserta
             * 15 x pasangan nilai + catatan
             * 2 nilai total
             *
             * Total = 33 parameter
             */

            $stmt->bind_param(
                "i" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "is" .
                "dd",

                $id_peserta,

                $nilai['smiling_voice'],
                $catatan['smiling_voice_catatan'],

                $nilai['intonasi'],
                $catatan['intonasi_catatan'],

                $nilai['artikulasi'],
                $catatan['artikulasi_catatan'],

                $nilai['senyum_eye_contact'],
                $catatan['senyum_eye_contact_catatan'],

                $nilai['body_language'],
                $catatan['body_language_catatan'],

                $nilai['penyambutan_customer'],
                $catatan['penyambutan_customer_catatan'],

                $nilai['menanyakan_kepemilikan'],
                $catatan['menanyakan_kepemilikan_catatan'],

                $nilai['identitas_usia'],
                $catatan['identitas_usia_catatan'],

                $nilai['rekening_pribadi'],
                $catatan['rekening_pribadi_catatan'],

                $nilai['pengecekan_barang'],
                $catatan['pengecekan_barang_catatan'],

                $nilai['pembuatan_invoice'],
                $catatan['pembuatan_invoice_catatan'],

                $nilai['surat_pernyataan'],
                $catatan['surat_pernyataan_catatan'],

                $nilai['penandatanganan_dokumen'],
                $catatan['penandatanganan_dokumen_catatan'],

                $nilai['payment'],
                $catatan['payment_catatan'],

                $nilai['closing'],
                $catatan['closing_catatan'],

                $total_nilai,
                $nilai_akhir
            );

        }


        // =================================================
        // EXECUTE
        // =================================================

        if (!$stmt->execute()) {

            $error =
                $stmt->error;

            $stmt->close();

            jsonResponse([
                "status" => "error",
                "message" =>
                    "Gagal menyimpan penilaian Day 5: " .
                    $error
            ]);

        }


        $stmt->close();


        // =================================================
        // RESPONSE
        // =================================================

        jsonResponse([
            "status" => "success",
            "message" =>
                "Penilaian Day 5 berhasil disimpan.",
            "id_peserta" =>
                $id_peserta,
            "total_nilai" =>
                $total_nilai,
            "nilai_akhir" =>
                $nilai_akhir
        ]);

    }
}


// =========================================================
// 6. UPLOAD FILE
// =========================================================

if (
    isset($_GET['action']) &&
    $_GET['action'] === 'upload'
) {

    header(
        'Content-Type: application/json; charset=utf-8'
    );


    // =====================================================
    // CEK FILE
    // =====================================================

    $fileKey = null;


    if (
        isset($_FILES['file_excel'])
    ) {

        $fileKey =
            'file_excel';

    }


    if (
        $fileKey === null &&
        isset($_FILES['file_upload'])
    ) {

        $fileKey =
            'file_upload';

    }


    if ($fileKey === null) {

        jsonResponse([
            "status" => "error",
            "message" =>
                "Tidak ada file diterima oleh server."
        ]);

    }


    // =====================================================
    // FOLDER UPLOAD
    // =====================================================

    $uploadDir =
        __DIR__ . '/uploads_all/';


    if (!is_dir($uploadDir)) {

        if (
            !mkdir(
                $uploadDir,
                0755,
                true
            )
        ) {

            jsonResponse([
                "status" => "error",
                "message" =>
                    "Folder upload tidak dapat dibuat."
            ]);

        }

    }


    // =====================================================
    // NAMA PESERTA
    // =====================================================

    $namaPesertaRaw =
        $_POST['nama'] ?? 'unknown';


    $namaAman =
        preg_replace(
            '/[^A-Za-z0-9_\-]/',
            '_',
            $namaPesertaRaw
        );


    // =====================================================
    // FILE
    // =====================================================

    $file =
        $_FILES[$fileKey];


    if (
        !isset($file['error']) ||
        $file['error'] !== UPLOAD_ERR_OK
    ) {

        jsonResponse([
            "status" => "error",
            "message" =>
                "File gagal diterima."
        ]);

    }


    // =====================================================
    // EXTENSION
    // =====================================================

    $ext =
        strtolower(
            pathinfo(
                $file['name'],
                PATHINFO_EXTENSION
            )
        );


    $allowedExt = [
        'xlsx',
        'xls',
        'csv',
        'pdf'
    ];


    if (
        !in_array(
            $ext,
            $allowedExt,
            true
        )
    ) {

        jsonResponse([
            "status" => "error",
            "message" =>
                "Format file tidak valid."
        ]);

    }


    // =====================================================
    // NAMA FILE BARU
    // =====================================================

    $namaFileBaru =
        'upload_' .
        $namaAman .
        '_' .
        date('Ymd_His') .
        '_' .
        uniqid() .
        '.' .
        $ext;


    $targetPath =
        $uploadDir .
        $namaFileBaru;


    // =====================================================
    // SIMPAN FILE
    // =====================================================

    if (
        move_uploaded_file(
            $file['tmp_name'],
            $targetPath
        )
    ) {

        jsonResponse([
            "status" => "success",
            "path" =>
                "uploads_all/" .
                $namaFileBaru
        ]);

    }


    jsonResponse([
        "status" => "error",
        "message" =>
            "Gagal menyimpan file ke server."
    ]);
}


// =========================================================
// 7. SAVE FINAL
// =========================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $input =
        file_get_contents(
            "php://input"
        );


    $data =
        json_decode(
            $input,
            true
        );


    if (
        !is_array($data)
    ) {

        jsonResponse([
            "status" => "error",
            "message" =>
                "Data JSON tidak valid."
        ]);

    }


    // =====================================================
    // ACTION SAVE FINAL
    // =====================================================

    if (
        isset($data['action']) &&
        $data['action'] === 'save_final'
    ) {

        // =================================================
        // DATA PESERTA
        // =================================================

        $id_peserta =
            isset($data['id_peserta'])
                ? (int)$data['id_peserta']
                : 0;


        $nama =
            trim(
                $data['nama'] ?? ''
            );


        // =================================================
        // CARI PESERTA BERDASARKAN ID
        // =================================================

        if (
            $id_peserta > 0
        ) {

            $stmt_peserta =
                $conn->prepare(
                    "
                    SELECT
                        id,
                        nama_peserta
                    FROM peserta
                    WHERE id = ?
                    LIMIT 1
                    "
                );


            if (!$stmt_peserta) {

                jsonResponse([
                    "status" => "error",
                    "message" =>
                        "Prepare peserta gagal: " .
                        $conn->error
                ]);

            }


            $stmt_peserta->bind_param(
                "i",
                $id_peserta
            );


        // =================================================
        // FALLBACK BERDASARKAN NAMA
        // =================================================

        } else {

            if (
                $nama === ''
            ) {

                jsonResponse([
                    "status" => "error",
                    "message" =>
                        "ID peserta atau nama peserta tidak ditemukan."
                ]);

            }


            $stmt_peserta =
                $conn->prepare(
                    "
                    SELECT
                        id,
                        nama_peserta
                    FROM peserta
                    WHERE nama_peserta = ?
                    ORDER BY id DESC
                    LIMIT 1
                    "
                );


            if (!$stmt_peserta) {

                jsonResponse([
                    "status" => "error",
                    "message" =>
                        "Prepare peserta gagal: " .
                        $conn->error
                ]);

            }


            $stmt_peserta->bind_param(
                "s",
                $nama
            );

        }


        // =================================================
        // EXECUTE PESERTA
        // =================================================

        $stmt_peserta->execute();


        $resultPeserta =
            $stmt_peserta->get_result();


        if (
            $resultPeserta->num_rows === 0
        ) {

            $stmt_peserta->close();

            jsonResponse([
                "status" => "error",
                "message" =>
                    "Peserta tidak ditemukan."
            ]);

        }


        $peserta =
            $resultPeserta->fetch_assoc();


        $id_peserta =
            (int)$peserta['id'];


        $stmt_peserta->close();


        // =================================================
        // ANSWERS
        // =================================================

        $answers =
            $data['answers'] ?? [];


        if (
            !is_array($answers)
        ) {

            $answers = [];

        }


        // =================================================
        // TRANSACTION
        // =================================================

        $conn->begin_transaction();


        try {

            // =================================================
            // PREPARE INSERT
            // =================================================

            $stmt =
                $conn->prepare(
                    "
                    INSERT INTO jawaban_peserta
                    (
                        id_peserta,
                        id_soal,
                        jawaban,
                        file_path,
                        no_faktur,
                        data_pembukuan,
                        skor_auto,
                        nilai,
                        is_koreksi
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        0,
                        0,
                        0
                    )
                    "
                );


            if (!$stmt) {

                throw new Exception(
                    "Prepare jawaban gagal: " .
                    $conn->error
                );

            }


            // =================================================
            // LOOP ANSWERS
            // =================================================

            foreach (
                $answers as $a
            ) {

                $id_soal =
                    isset($a['id'])
                        ? (int)$a['id']
                        : 0;


                if (
                    $id_soal <= 0
                ) {

                    continue;

                }


                $jawaban =
                    isset($a['text']) &&
                    $a['text'] !== ''
                        ? $a['text']
                        : null;


                $f_path =
                    isset($a['file_path']) &&
                    $a['file_path'] !== ''
                        ? $a['file_path']
                        : null;


                $no_faktur =
                    isset($a['no_faktur']) &&
                    $a['no_faktur'] !== ''
                        ? $a['no_faktur']
                        : null;


                // =================================================
                // DATA PEMBUKUAN
                // =================================================

                $data_pembukuan =
                    null;


                if (
                    isset(
                        $a['data_pembukuan']
                    )
                ) {

                    if (
                        is_string(
                            $a['data_pembukuan']
                        )
                    ) {

                        $data_pembukuan =
                            trim(
                                $a['data_pembukuan']
                            );

                    } elseif (
                        is_array(
                            $a['data_pembukuan']
                        )
                    ) {

                        $data_pembukuan =
                            json_encode(
                                $a['data_pembukuan'],
                                JSON_UNESCAPED_UNICODE
                            );

                    }


                    // =================================================
                    // VALIDASI JSON
                    // =================================================

                    if (
                        $data_pembukuan !== null &&
                        $data_pembukuan !== ''
                    ) {

                        $testJson =
                            json_decode(
                                $data_pembukuan,
                                true
                            );


                        if (
                            !is_array(
                                $testJson
                            )
                        ) {

                            $data_pembukuan =
                                null;

                        }

                    }

                }


                // =================================================
                // BIND
                // =================================================

                $stmt->bind_param(
                    "iissss",
                    $id_peserta,
                    $id_soal,
                    $jawaban,
                    $f_path,
                    $no_faktur,
                    $data_pembukuan
                );


                // =================================================
                // EXECUTE
                // =================================================

                if (
                    !$stmt->execute()
                ) {

                    throw new Exception(
                        "Gagal menyimpan soal ID " .
                        $id_soal .
                        ": " .
                        $stmt->error
                    );

                }

            }


            // =================================================
            // COMMIT
            // =================================================

            $conn->commit();


            $stmt->close();


            jsonResponse([
                "status" => "success",
                "message" =>
                    "Semua jawaban berhasil disimpan.",
                "id_peserta" =>
                    $id_peserta,
                "jumlah_jawaban" =>
                    count($answers)
            ]);


        } catch (
            Exception $e
        ) {

            // =================================================
            // ROLLBACK
            // =================================================

            $conn->rollback();


            jsonResponse([
                "status" => "error",
                "message" =>
                    "Gagal menyimpan data: " .
                    $e->getMessage()
            ]);

        }

    }
}


// =========================================================
// 8. AMBIL DATA PESERTA
// =========================================================

$data_peserta = [];


$resultPeserta =
    $conn->query(
        "
        SELECT *
        FROM peserta
        ORDER BY id ASC
        "
    );


if (
    $resultPeserta
) {

    $data_peserta =
        $resultPeserta->fetch_all(
            MYSQLI_ASSOC
        );

}


// =========================================================
// 9. AMBIL DATA SOAL UMUM
// =========================================================

$data_soal = [];


$resultSoal =
    $conn->query(
        "
        SELECT *
        FROM soal
        ORDER BY id ASC
        "
    );


if (
    $resultSoal
) {

    $data_soal =
        $resultSoal->fetch_all(
            MYSQLI_ASSOC
        );

}


// =========================================================
// 10. DEBUG
// =========================================================

error_log(
    "Total soal umum: " .
    count($data_soal)
);

error_log(
    "Total soal Day 5 aspek: " .
    count($data_soal_day5_aspek)
);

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
    CBT System - Raja Emas Indonesia
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<style>

:root {

    --primary-purple: #421a40;

    --gold-main: #d4af37;

    --bg-dark: #2b1129;

}


body {

    background-color: var(--bg-dark);

    font-family: sans-serif;

    padding: 10px;

    margin: 0;

}


.main-container {

    max-width: 500px;

    width: 100%;

    margin: 0 auto;

}


.header-box {

    background: var(--primary-purple);

    border: 2px solid var(--gold-main);

    border-radius: 12px;

    padding: 20px;

    text-align: center;

    color: white;

    margin-bottom: 15px;

}


.header-box img {

    max-width: 150px;

    height: auto;

}


.header-box h2 {

    color: var(--gold-main);

    font-weight: 800;

    font-size: 1.5rem;

    margin: 10px 0 0 0;

}


.card-custom {

    border-radius: 12px;

    background: white;

    padding: 0;

    box-shadow:
        0 4px 15px rgba(0,0,0,0.3);

    overflow: hidden;

}


.section-header {

    background: var(--primary-purple);

    color: var(--gold-main);

    padding: 12px;

    font-weight: 700;

    text-align: left;

}


.form-container {

    padding: 15px;

}


.form-label {

    font-weight: 600;

    color: #333;

    font-size: 0.85rem;

    margin-bottom: 5px;

}


.form-control,
.form-select {

    border: 1px solid #ddd;

    padding: 10px;

}


.btn-gold {

    background: var(--gold-main);

    border: none;

    font-weight: 800;

    width: 100%;

    padding: 12px;

    color: #2b1129;

    border-radius: 8px;

    margin-top: 10px;

}


.btn-gold:hover {

    background: #c29d2b;

    color: #fff;

}


.custom-combobox {

    position: relative;

}


.combobox-dropdown {

    position: absolute;

    width: 100%;

    background: #fff;

    border: 1px solid #ccc;

    z-index: 1000;

    display: none;

    list-style: none;

    max-height: 150px;

    overflow-y: auto;

    padding: 0;

    margin: 0;

    border-radius: 0 0 5px 5px;

}


.combobox-dropdown li {

    padding: 12px;

    cursor: pointer;

    border-bottom: 1px solid #eee;

    font-size: 0.9rem;

}


.combobox-dropdown li:hover {

    background: var(--primary-purple);

    color: white;

}


#examContainer {

    display: none;

}


#soalText img {

    max-width: 100%;

    height: auto;

    display: block;

    margin: 10px auto;

    cursor: zoom-in;

    border-radius: 6px;

    border: 1px solid #ddd;

}


.lightbox-overlay {

    display: none;

    position: fixed;

    top: 0;

    left: 0;

    width: 100%;

    height: 100%;

    background: rgba(0,0,0,0.85);

    z-index: 2000;

    justify-content: center;

    align-items: center;

    cursor: zoom-out;

    padding: 20px;

    box-sizing: border-box;

}


.lightbox-overlay.active {

    display: flex;

}


.lightbox-overlay img {

    max-width: 100%;

    max-height: 100%;

    border-radius: 8px;

}


input[readonly] {

    background-color: #8c8b8d;

    cursor: not-allowed;

    color: #495057;

}


/* =====================================================
   TABEL PEMBUKUAN PESERTA
===================================================== */

#pembukuanContainer {

    width: 100%;

    overflow-x: auto;

}


.table-pembukuan {

    width: 100%;

    min-width: 750px;

    border-collapse: collapse;

    border: 1px solid #aaa;

    font-size: 13px;

    background: #fff;

}


.table-pembukuan th,
.table-pembukuan td {

    border: 1px solid #aaa;

    padding: 8px;

    text-align: center;

    vertical-align: middle;

}


.table-pembukuan .header-ungu {

    background-color: #d1c4e9;

    font-weight: bold;

}


.table-pembukuan .header-sub {

    background-color: #f3e5f5;

    font-weight: bold;

}


.pb-input {

    width: 100%;

    border: none;

    background: transparent;

    text-align: center;

    outline: none;

    padding: 8px;

}


.pb-input:focus {

    background: #fff9c4;

}


.pb-input[type="number"] {

    text-align: right;

}

/* =====================================================
   DAY 5
===================================================== */

#day5Container {
    display: none;
}

.day5-title {
    background: #421a40;
    color: #d4af37;
    padding: 12px;
    border-radius: 8px;
    font-weight: 800;
    margin-bottom: 15px;
}

.day5-section-title {
    background: #421a40;
    color: #fff;
    padding: 10px;
    border-radius: 6px;
    margin-top: 20px;
    margin-bottom: 0;
    font-weight: 700;
}

.day5-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    background: #fff;
}

.day5-table th,
.day5-table td {
    border: 1px solid #aaa;
    padding: 8px;
    vertical-align: middle;
}

.day5-table th {
    background: #f1e8f0;
    text-align: center;
    font-weight: 700;
}

.day5-table .nomor {
    width: 45px;
    text-align: center;
}

.day5-table .nilai {
    width: 100px;
}

.day5-table .catatan {
    width: 45%;
}

.day5-score {
    width: 100%;
    padding: 7px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

.day5-catatan {
    width: 100%;
    min-height: 55px;
    resize: vertical;
    border: 1px solid #ccc;
    border-radius: 5px;
    padding: 7px;
}

.day5-total-box {
    background: #f8f9fa;
    border: 2px solid #d4af37;
    border-radius: 8px;
    padding: 15px;
    margin-top: 20px;
}

.day5-total-value {
    font-size: 22px;
    font-weight: 800;
    color: #421a40;
}

.day5-final-value {
    font-size: 28px;
    font-weight: 900;
    color: #d4af37;
}

@media (max-width: 600px) {

    .day5-table {
        min-width: 650px;
    }

    #day5Container {
        overflow-x: auto;
    }

}


@media (max-width: 400px) {

    .row .col-6 {

        flex: 0 0 100%;

        max-width: 100%;

        margin-bottom: 10px;

    }

}

</style>

</head>


<body>


<div class="main-container">


<!-- =====================================================
     HEADER
===================================================== -->

<div class="header-box">

    <img
        src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png"
        width="200"
        alt="Logo"
    >

    <h2>
        RAJA EMAS INDONESIA
    </h2>

    <p class="mb-0 small">
        Computer Based Test (CBT) System
    </p>

</div>


<!-- =====================================================
     LOGIN
===================================================== -->

<div
    class="card-custom"
    id="loginForm"
>

<div class="section-header">

    A. DATA PESERTA

</div>


<div class="form-container">


<label class="form-label">

    Nama Lengkap

</label>


<div class="custom-combobox mb-3">

<input
    type="text"
    id="namaPeserta"
    class="form-control"
    autocomplete="off"
    placeholder="Klik / Cari Nama Peserta..."
>


<ul
    class="combobox-dropdown"
    id="listNamaDropdown"
></ul>

</div>


<div class="row mb-3">


<div class="col-6">

<label class="form-label">
    NIP
</label>

<input
    type="text"
    id="nipPeserta"
    class="form-control"
    readonly
>

</div>


<div class="col-6">

<label class="form-label">
    Batch
</label>

<input
    type="text"
    id="batchPeserta"
    class="form-control"
    readonly
>

</div>

</div>


<label class="form-label">

    Jabatan / Posisi

</label>

<input
    type="text"
    id="jabatanPeserta"
    class="form-control mb-3"
    readonly
>


<div class="row mb-3">


<div class="col-6">

<label class="form-label">
    Cabang
</label>

<input
    type="text"
    id="cabangPeserta"
    class="form-control"
    readonly
>

</div>


<div class="col-6">

<label class="form-label">
    Tanggal Training
</label>

<input
    type="date"
    id="tglTraining"
    class="form-control"
    value="<?= date('Y-m-d') ?>"
    readonly
>

</div>

</div>


<label class="form-label">

    Pilih Hari Ujian

</label>


<select
    id="pilihDay"
    class="form-select mb-3"
>

    <option value="">
        -- Pilih Hari Ujian --
    </option>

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

    <option value="Day 5">
        Day 5 - Service Excellent & Alur Transaksi
    </option>

    <option value="Day 6">
        Day 6
    </option>

</select>


<label class="form-label">

    Kode Akses / Token Admin

</label>


<input
    type="password"
    id="kodeAkses"
    class="form-control mb-3"
    placeholder="Masukkan Token dari Trainer..."
>


<button
    class="btn btn-gold"
    onclick="mulaiUjian()"
>

    Buka Soal Ujian

</button>


</div>

</div>
<!-- =====================================================
     EXAM
===================================================== -->

<div
    class="card-custom"
    id="examContainer"
>


<!-- =================================================
     JUDUL UJIAN
================================================== -->

<div
    class="section-header"
    id="labelJudulUjian"
>
    B. SOAL UJIAN
</div>


<div class="form-container">


    <!-- =================================================
         DAY 5 - SERVICE EXCELLENT & ALUR TRANSAKSI
    ================================================== -->

    <div
        id="day5Container"
        class="form-container"
        style="display:none;"
    >

        <div class="day5-title">
            SERVICE EXCELLENT & ALUR TRANSAKSI
        </div>


        <!-- =================================================
             PETUNJUK
        ================================================== -->

        <div class="alert alert-info">

            <strong>Petunjuk Penilaian</strong><br>

            1 = Sangat Buruk |
            2 = Buruk |
            3 = Cukup |
            4 = Baik |
            5 = Sangat Baik

        </div>


        <!-- =================================================
             A. SERVICE EXCELLENT
        ================================================== -->

        <div class="day5-section-title">
            A. Service Excellent
        </div>


        <div style="overflow-x:auto;">

            <table class="day5-table">

                <thead>

                    <tr>

                        <th class="nomor">
                            No
                        </th>

                        <th>
                            Aspek Penilaian
                        </th>

                        <th class="nilai">
                            Nilai<br>(1-5)
                        </th>

                        <th class="catatan">
                            Catatan
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php

                    /*
                    |--------------------------------------------------------------------------
                    | SERVICE EXCELLENT
                    |--------------------------------------------------------------------------
                    */

                    $serviceExcellent =
                        array_filter(
                            $data_soal_day5_aspek,
                            function ($item) {

                                return strtolower(
                                    trim(
                                        $item['kategori'] ?? ''
                                    )
                                ) === 'service excellent';

                            }
                        );

                    foreach (
                        $serviceExcellent
                        as $item
                    ):

                        $nomor =
                            (int)$item['nomor'];

                        $aspek =
                            htmlspecialchars(
                                $item['aspek_penilaian'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            );

                        /*
                         * Buat ID field berdasarkan nomor.
                         */

                        $fieldMap = [

                            1 => 'smiling_voice',

                            2 => 'intonasi',

                            3 => 'artikulasi',

                            4 => 'senyum_eye_contact',

                            5 => 'body_language'

                        ];

                        $field =
                            $fieldMap[$nomor]
                            ?? 'day5_aspek_' . $nomor;

                    ?>

                    <tr>

                        <td class="nomor">
                            <?= $nomor ?>
                        </td>


                        <td>
                            <?= $aspek ?>
                        </td>


                        <td>

                            <select
                                class="day5-score"
                                id="<?= $field ?>"
                                data-field="<?= $field ?>"
                            >

                                <option value="">
                                    Pilih
                                </option>

                                <option value="1">
                                    1
                                </option>

                                <option value="2">
                                    2
                                </option>

                                <option value="3">
                                    3
                                </option>

                                <option value="4">
                                    4
                                </option>

                                <option value="5">
                                    5
                                </option>

                            </select>

                        </td>


                        <td>

                            <textarea
                                class="day5-catatan"
                                id="<?= $field ?>_catatan"
                                data-field="<?= $field ?>_catatan"
                                placeholder="Catatan..."
                            ></textarea>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>


        <!-- =================================================
             B. ALUR TRANSAKSI
        ================================================== -->

        <div class="day5-section-title">

            B. Alur Transaksi

        </div>


        <div style="overflow-x:auto;">

            <table class="day5-table">

                <thead>

                    <tr>

                        <th class="nomor">
                            No
                        </th>

                        <th>
                            Aspek Penilaian
                        </th>

                        <th class="nilai">
                            Nilai<br>(1-5)
                        </th>

                        <th class="catatan">
                            Catatan
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php

                    /*
                    |--------------------------------------------------------------------------
                    | ALUR TRANSAKSI
                    |--------------------------------------------------------------------------
                    */

                    $alurTransaksi =
                        array_filter(
                            $data_soal_day5_aspek,
                            function ($item) {

                                return strtolower(
                                    trim(
                                        $item['kategori'] ?? ''
                                    )
                                ) === 'alur transaksi';

                            }
                        );


                    foreach (
                        $alurTransaksi
                        as $item
                    ):

                        $nomor =
                            (int)$item['nomor'];

                        $aspek =
                            htmlspecialchars(
                                $item['aspek_penilaian'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            );


                        /*
                         * Mapping nomor database
                         * ke field penilaian_day5.
                         */

                        $fieldMap = [

                            1 =>
                                'penyambutan_customer',

                            2 =>
                                'menanyakan_kepemilikan',

                            3 =>
                                'identitas_usia',

                            4 =>
                                'rekening_pribadi',

                            5 =>
                                'pengecekan_barang',

                            6 =>
                                'pembuatan_invoice',

                            7 =>
                                'surat_pernyataan',

                            8 =>
                                'penandatanganan_dokumen',

                            9 =>
                                'payment',

                            10 =>
                                'closing'

                        ];


                        $field =
                            $fieldMap[$nomor]
                            ?? 'day5_aspek_alur_' . $nomor;

                    ?>

                    <tr>

                        <td class="nomor">
                            <?= $nomor ?>
                        </td>


                        <td>
                            <?= $aspek ?>
                        </td>


                        <td>

                            <select
                                class="day5-score"
                                id="<?= $field ?>"
                                data-field="<?= $field ?>"
                            >

                                <option value="">
                                    Pilih
                                </option>

                                <option value="1">
                                    1
                                </option>

                                <option value="2">
                                    2
                                </option>

                                <option value="3">
                                    3
                                </option>

                                <option value="4">
                                    4
                                </option>

                                <option value="5">
                                    5
                                </option>

                            </select>

                        </td>


                        <td>

                            <textarea
                                class="day5-catatan"
                                id="<?= $field ?>_catatan"
                                data-field="<?= $field ?>_catatan"
                                placeholder="Catatan..."
                            ></textarea>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>


        <!-- =================================================
             TOTAL DAY 5
        ================================================== -->

        <div class="day5-total-box">

            <div class="row">


                <div class="col-6">

                    <small>
                        Total Nilai
                    </small>

                    <div
                        class="day5-total-value"
                        id="day5TotalNilai"
                    >
                        0 / 75
                    </div>

                </div>


                <div class="col-6 text-end">

                    <small>
                        Nilai Akhir
                    </small>

                    <div
                        class="day5-final-value"
                        id="day5NilaiAkhir"
                    >
                        0
                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             TOMBOL SIMPAN DAY 5
        ================================================== -->

        <button
            type="button"
            class="btn btn-gold"
            id="btnSimpanDay5"
            onclick="simpanDay5()"
        >

            Simpan Penilaian Day 5

        </button>


    </div>


    <!-- =================================================
         SOAL BIASA
    ================================================== -->

    <div
        id="normalExamContainer"
    >


        <!-- =================================================
             INFO NOMOR + TIMER
        ================================================== -->

        <div
            class="d-flex justify-content-between align-items-center mb-2"
        >

            <span
                class="badge"
                style="background: var(--primary-purple);"
                id="infoNomorSoal"
            >
                Soal 1
            </span>


            <span
                class="text-danger fw-bold"
                id="timerDisplay"
            >
                Waktu: 20:00
            </span>

        </div>


        <!-- =================================================
             PERTANYAAN
        ================================================== -->

        <div
            id="soalText"
            class="mb-3 fw-bold"
        ></div>


        <!-- =================================================
             TEXT ANSWER
        ================================================== -->

        <div
            id="textInputContainer"
        >

            <label class="form-label">

                Jawaban Anda:

            </label>


            <textarea
                id="jawabanInput"
                class="form-control mb-3"
                rows="4"
                placeholder="Ketik jawaban di sini..."
            ></textarea>

        </div>


        <!-- =================================================
             EXCEL
        ================================================== -->

        <div
            id="uploadExcelContainer"
            class="mb-3"
            style="display:none;"
        >

            <label class="form-label">

                Upload File Jawaban
                (.xlsx / .xls / .csv)

            </label>


            <input
                type="file"
                id="fileExcelInput"
                class="form-control"
                accept=".xlsx,.xls,.csv"
            >


            <small class="text-muted">

                Kerjakan soal di Ms. Excel,
                simpan file, lalu upload di sini.

            </small>

        </div>


        <!-- =================================================
             DAY 3
        ================================================== -->

        <div
            id="day3InputContainer"
            style="
                display:none;
                margin-bottom:15px;
                padding:15px;
                background:#fdfdfd;
                border:1px solid #ddd;
                border-radius:8px;
            "
        >

            <label class="form-label fw-bold">

                No Faktur:

            </label>


            <input
                type="text"
                id="noFakturInput"
                class="form-control mb-3"
                placeholder="Masukkan Nomor Faktur..."
            >


            <label class="form-label fw-bold">

                Upload PDF:

            </label>


            <input
                type="file"
                id="pdfUploadInput"
                class="form-control"
                accept=".pdf"
            >

        </div>


        <!-- =================================================
             PEMBUKUAN DAY 4 NO 3 & 4
        ================================================== -->

        <div
            id="pembukuanContainer"
            style="
                display:none;
                margin-top:20px;
                overflow-x:auto;
            "
        >

            <div
                class="alert alert-info"
                style="font-size:13px;"
            >

                <strong>
                    Input Pembukuan
                </strong>

                <br>

                Silakan isi transaksi pada tabel
                Debit dan Kredit di bawah ini.

            </div>


            <table class="table-pembukuan">

                <thead>

                    <tr class="header-ungu">

                        <th colspan="4">
                            Pemasukan (Debit)
                        </th>

                        <th colspan="4">
                            Pengeluaran (Kredit)
                        </th>

                    </tr>


                    <tr class="header-sub">

                        <th>
                            Keterangan
                        </th>

                        <th>
                            No Nota
                        </th>

                        <th>
                            Nominal
                        </th>

                        <th>
                            Total
                        </th>


                        <th>
                            Keterangan
                        </th>

                        <th>
                            No Nota
                        </th>

                        <th>
                            Nominal
                        </th>

                        <th>
                            Total
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <tr>

                        <td>

                            <input
                                type="text"
                                class="pb-input"
                                data-col="ket_debit"
                            >

                        </td>


                        <td>

                            <input
                                type="text"
                                class="pb-input"
                                data-col="no_debit"
                            >

                        </td>


                        <td>

                            <input
                                type="number"
                                class="pb-input"
                                data-col="nom_debit"
                            >

                        </td>


                        <td>

                            <input
                                type="number"
                                class="pb-input"
                                data-col="tot_debit"
                            >

                        </td>


                        <td>

                            <input
                                type="text"
                                class="pb-input"
                                data-col="ket_kredit"
                            >

                        </td>


                        <td>

                            <input
                                type="text"
                                class="pb-input"
                                data-col="no_kredit"
                            >

                        </td>


                        <td>

                            <input
                                type="number"
                                class="pb-input"
                                data-col="nom_kredit"
                            >

                        </td>


                        <td>

                            <input
                                type="number"
                                class="pb-input"
                                data-col="tot_kredit"
                            >

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>


        <!-- =================================================
             TOMBOL LANJUT
        ================================================== -->

        <button
            type="button"
            class="btn btn-gold"
            id="btnLanjut"
            onclick="lanjutSoal()"
        >

            Simpan & Lanjut ➔

        </button>

    </div>

</div>


</div>

<!-- =====================================================
     FOOTER
===================================================== -->

<div
    class="text-center mt-3 text-white small"
    id="footerText"
>


Silakan lengkapi Data Peserta
dan Token untuk membuka soal ujian.


</div>

<!-- =====================================================
     LIGHTBOX
===================================================== -->

<div
    id="imageLightbox"
    class="lightbox-overlay"
    onclick="tutupLightbox()"
>


<img
    id="lightboxImg"
    src=""
    alt="Perbesar gambar soal"
>


</div>


<script>


/* =========================================================
   DATA DARI PHP
========================================================= */

const BASE_URL =
    "<?php echo $base_url; ?>";


let listDataPeserta =
    <?php
    echo json_encode(
        $data_peserta,
        JSON_UNESCAPED_UNICODE
    );
    ?>;


let semuaSoal =
    <?php
    echo json_encode(
        $data_soal,
        JSON_UNESCAPED_UNICODE
    );
    ?>;


/* =========================================================
   DATA DAY 5
========================================================= */

const dataSoalDay5Aspek =
    <?php
    echo isset($data_soal_day5_aspek)
        ? json_encode(
            $data_soal_day5_aspek,
            JSON_UNESCAPED_UNICODE
        )
        : '[]';
    ?>;


/* =========================================================
   VARIABLE GLOBAL
========================================================= */

let soalHariIni = [];

let indexSoal = 0;

let timerInterval = null;

let daftarJawaban = [];

let examActive = false;

let hariIniDipilih = "";

let selectedPesertaId = 0;


/* =========================================================
   KONFIGURASI
========================================================= */

const SOAL_UPLOAD_DAY = "Day 4";

const SOAL_UPLOAD_NOMOR = 1;


/* =========================================================
   HELPER ELEMENT
========================================================= */

function getEl(id)
{
    return document.getElementById(id);
}


/* =========================================================
   NORMALISASI HARI
========================================================= */

function normalisasiHari(str)
{
    return (
        str || ''
    )
    .toString()
    .trim()
    .toLowerCase()
    .replace(/\s+/g, ' ');
}


/* =========================================================
   CEK DAY 5
========================================================= */

function isDay5()
{
    return (
        normalisasiHari(hariIniDipilih) === 'day 5'
    );
}


/* =========================================================
   CEK SOAL UPLOAD EXCEL
========================================================= */

function isSoalUploadExcel()
{
    return (
        normalisasiHari(hariIniDipilih) ===
        normalisasiHari(SOAL_UPLOAD_DAY)
        &&
        Number(indexSoal + 1) ===
        SOAL_UPLOAD_NOMOR
    );
}


/* =========================================================
   ESCAPE HTML
========================================================= */

function escapeHtml(value)
{
    if (
        value === null ||
        value === undefined
    )
    {
        return '';
    }

    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}


/* =========================================================
   BUAT KEY DAY 5
========================================================= */

function buatKeyDay5(item)
{
    /*
     * Jika database sudah mempunyai key,
     * gunakan key tersebut.
     */

    if (
        item &&
        item.key &&
        String(item.key).trim() !== ''
    )
    {
        return String(item.key)
            .trim()
            .toLowerCase();
    }


    /*
     * Jika tidak ada key,
     * buat dari nama aspek.
     *
     * Contoh:
     * Smiling Voice
     * menjadi:
     * smiling_voice
     */

    return String(
        item && item.aspek_penilaian
            ? item.aspek_penilaian
            : ''
    )
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '_')
    .replace(/^_+|_+$/g, '');
}


/* =========================================================
   INPUT NAMA PESERTA
========================================================= */

const inputNama =
    getEl('namaPeserta');


const dropdown =
    getEl('listNamaDropdown');


if (
    inputNama &&
    dropdown
)
{

    inputNama.addEventListener(
        'input',
        function()
        {

            dropdown.innerHTML = '';

            const val =
                inputNama.value
                    .trim()
                    .toLowerCase();


            selectedPesertaId = 0;


            if (!val)
            {

                dropdown.style.display =
                    'none';

                return;

            }


            const filter =
                Array.isArray(listDataPeserta)
                    ? listDataPeserta.filter(
                        function(p)
                        {

                            return (
                                p.nama_peserta &&
                                String(
                                    p.nama_peserta
                                )
                                .toLowerCase()
                                .includes(val)
                            );

                        }
                    )
                    : [];


            filter.forEach(
                function(p)
                {

                    const li =
                        document.createElement(
                            'li'
                        );


                    li.textContent =
                        p.nama_peserta;


                    li.style.cursor =
                        'pointer';


                    li.onclick =
                        function()
                        {

                            inputNama.value =
                                p.nama_peserta;


                            selectedPesertaId =
                                Number(
                                    p.id || 0
                                );


                            isiDataOtomatis(p);


                            dropdown.style.display =
                                'none';

                        };


                    dropdown.appendChild(
                        li
                    );

                }
            );


            dropdown.style.display =
                filter.length > 0
                    ? 'block'
                    : 'none';

        }
    );


    document.addEventListener(
        'click',
        function(e)
        {

            if (
                !e.target.closest(
                    '.custom-combobox'
                )
            )
            {

                dropdown.style.display =
                    'none';

            }

        }
    );

}


/* =========================================================
   ISI DATA PESERTA
========================================================= */

function isiDataOtomatis(p)
{

    if (!p)
    {
        return;
    }


    selectedPesertaId =
        Number(
            p.id || 0
        );


    const nip =
        getEl('nipPeserta');


    if (nip)
    {
        nip.value =
            p.nip || '';
    }


    const batch =
        getEl('batchPeserta');


    if (batch)
    {
        batch.value =
            p.batch || '';
    }


    const jabatan =
        getEl('jabatanPeserta');


    if (jabatan)
    {
        jabatan.value =
            p.jabatan || '';
    }


    const cabang =
        getEl('cabangPeserta');


    if (cabang)
    {
        cabang.value =
            p.cabang || '';
    }


    const tglTraining =
        getEl('tglTraining');


    if (tglTraining)
    {
        tglTraining.value =
            p.tgl_training || '';
    }

}


/* =========================================================
   MODE SOAL NORMAL
========================================================= */

function setModeSoalNormal(tampil)
{

    const soalNormal =
        getEl('soalText');

    const textInput =
        getEl('textInputContainer');

    const uploadExcel =
        getEl('uploadExcelContainer');

    const day3 =
        getEl('day3InputContainer');

    const pembukuan =
        getEl('pembukuanContainer');

    const btnLanjut =
        getEl('btnLanjut');

    const nomorSoal =
        getEl('infoNomorSoal');

    const timer =
        getEl('timerDisplay');


    if (!tampil)
    {

        if (soalNormal)
            soalNormal.style.display = 'none';

        if (textInput)
            textInput.style.display = 'none';

        if (uploadExcel)
            uploadExcel.style.display = 'none';

        if (day3)
            day3.style.display = 'none';

        if (pembukuan)
            pembukuan.style.display = 'none';

        if (btnLanjut)
            btnLanjut.style.display = 'none';

        if (nomorSoal)
            nomorSoal.style.display = 'none';

        if (timer)
            timer.style.display = 'none';

    }
    else
    {

        if (soalNormal)
            soalNormal.style.display = 'block';

        if (btnLanjut)
            btnLanjut.style.display = 'inline-block';

        if (nomorSoal)
            nomorSoal.style.display = 'inline-block';

        if (timer)
            timer.style.display = 'inline';

    }

}


/* =========================================================
   TAMPILKAN DAY 5
========================================================= */

function tampilkanDay5()
{

    const container =
        getEl('day5Container');


    if (!container)
    {

        console.error(
            'day5Container tidak ditemukan.'
        );

        return;

    }


    container.innerHTML = '';


    if (
        !Array.isArray(
            dataSoalDay5Aspek
        )
        ||
        dataSoalDay5Aspek.length === 0
    )
    {

        container.innerHTML = `
            <div class="alert alert-danger">
                Data aspek penilaian Day 5 tidak ditemukan.
            </div>
        `;

        return;

    }


    /* =====================================================
       FILTER DATA
    ===================================================== */

    const serviceExcellent =
        dataSoalDay5Aspek.filter(
            function(item)
            {

                return (
                    normalisasiHari(
                        item.kategori
                    )
                    ===
                    normalisasiHari(
                        'Service Excellent'
                    )
                );

            }
        );


    const alurTransaksi =
        dataSoalDay5Aspek.filter(
            function(item)
            {

                return (
                    normalisasiHari(
                        item.kategori
                    )
                    ===
                    normalisasiHari(
                        'Alur Transaksi'
                    )
                );

            }
        );


    /* =====================================================
       TOTAL ASPEK
    ===================================================== */

    const jumlahAspek =
        dataSoalDay5Aspek.length;


    const nilaiMaksimal =
        jumlahAspek * 5;


    const nilaiMaksimalAkhir =
        nilaiMaksimal * 2;


    let html = '';


    /* =====================================================
       A. SERVICE EXCELLENT
    ===================================================== */

    html += `

        <div class="card mb-4 shadow-sm">

            <div class="card-header">

                <strong>
                    A. Service Excellent
                </strong>

            </div>

            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-bordered mb-0">

                        <thead>

                            <tr>

                                <th style="width:70px;">
                                    No
                                </th>

                                <th>
                                    Aspek Penilaian
                                </th>

                                <th style="width:160px;">
                                    Nilai<br>
                                    <small>(1-5)</small>
                                </th>

                                <th style="width:35%;">
                                    Catatan
                                </th>

                            </tr>

                        </thead>

                        <tbody>
    `;


    serviceExcellent.forEach(
        function(item, index)
        {

            const key =
                buatKeyDay5(item);


            html += `

                <tr>

                    <td class="text-center">
                        ${index + 1}
                    </td>

                    <td>
                        <strong>
                            ${escapeHtml(
                                item.aspek_penilaian
                            )}
                        </strong>
                    </td>

                    <td>

                        <select
                            class="form-select day5-nilai"
                            data-id="${escapeHtml(item.id)}"
                            data-key="${escapeHtml(key)}"
                        >

                            <option value="">
                                Pilih Nilai
                            </option>

                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="4">4</option>
                            <option value="5">5</option>

                        </select>

                    </td>

                    <td>

                        <textarea
                            class="form-control day5-catatan"
                            rows="2"
                            data-id="${escapeHtml(item.id)}"
                            data-key="${escapeHtml(key)}"
                            placeholder="Masukkan catatan..."
                        ></textarea>

                    </td>

                </tr>

            `;

        }
    );


    html += `

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    `;


    /* =====================================================
       B. ALUR TRANSAKSI
    ===================================================== */

    html += `

        <div class="card mb-4 shadow-sm">

            <div class="card-header">

                <strong>
                    B. Alur Transaksi
                </strong>

            </div>

            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-bordered mb-0">

                        <thead>

                            <tr>

                                <th style="width:70px;">
                                    No
                                </th>

                                <th>
                                    Aspek Penilaian
                                </th>

                                <th style="width:160px;">
                                    Nilai<br>
                                    <small>(1-5)</small>
                                </th>

                                <th style="width:35%;">
                                    Catatan
                                </th>

                            </tr>

                        </thead>

                        <tbody>
    `;


    alurTransaksi.forEach(
        function(item, index)
        {

            const key =
                buatKeyDay5(item);


            html += `

                <tr>

                    <td class="text-center">
                        ${index + 1}
                    </td>

                    <td>
                        <strong>
                            ${escapeHtml(
                                item.aspek_penilaian
                            )}
                        </strong>
                    </td>

                    <td>

                        <select
                            class="form-select day5-nilai"
                            data-id="${escapeHtml(item.id)}"
                            data-key="${escapeHtml(key)}"
                        >

                            <option value="">
                                Pilih Nilai
                            </option>

                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="4">4</option>
                            <option value="5">5</option>

                        </select>

                    </td>

                    <td>

                        <textarea
                            class="form-control day5-catatan"
                            rows="2"
                            data-id="${escapeHtml(item.id)}"
                            data-key="${escapeHtml(key)}"
                            placeholder="Masukkan catatan..."
                        ></textarea>

                    </td>

                </tr>

            `;

        }
    );


    html += `

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    `;


    /* =====================================================
       TOTAL NILAI
    ===================================================== */

    html += `

        <div class="card shadow-sm">

            <div class="card-body">

                <div class="row">

                    <div class="col-md-6">

                        <label class="form-label fw-bold">
                            Total Nilai
                        </label>

                        <input
                            type="text"
                            id="day5TotalNilai"
                            class="form-control"
                            readonly
                            value="0 / ${nilaiMaksimal}"
                        >

                        <small class="text-muted">
                            Nilai maksimal mentah:
                            ${nilaiMaksimal}
                        </small>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label fw-bold">
                            Nilai Akhir
                        </label>

                        <input
                            type="text"
                            id="day5NilaiAkhir"
                            class="form-control"
                            readonly
                            value="0 / ${nilaiMaksimalAkhir}"
                        >

                        <small class="text-muted">
                            Nilai maksimal akhir:
                            ${nilaiMaksimalAkhir}
                        </small>

                    </div>

                </div>

            </div>

        </div>


        <div class="mt-3">

            <button
                type="button"
                class="btn btn-gold"
                id="btnSimpanDay5"
                onclick="simpanDay5()"
            >

                Simpan Penilaian Day 5

            </button>

        </div>

    `;


    container.innerHTML =
        html;


    pasangEventDay5();

    hitungNilaiDay5();

}


/* =========================================================
   EVENT DAY 5
========================================================= */

function pasangEventDay5()
{

    document
        .querySelectorAll('.day5-nilai')
        .forEach(
            function(input)
            {

                input.addEventListener(
                    'change',
                    hitungNilaiDay5
                );

            }
        );

}


/* =========================================================
   HITUNG NILAI DAY 5
========================================================= */

function hitungNilaiDay5()
{

    const inputs =
        document.querySelectorAll(
            '.day5-nilai'
        );


    let total = 0;

    let jumlahDiisi = 0;


    inputs.forEach(
        function(input)
        {

            const nilai =
                Number(
                    input.value
                );


            if (
                Number.isInteger(nilai) &&
                nilai >= 1 &&
                nilai <= 5
            )
            {

                total += nilai;

                jumlahDiisi++;

            }

        }
    );


    const jumlahAspek =
        inputs.length;


    const nilaiMaksimal =
        jumlahAspek * 5;


    const nilaiAkhir =
        total * 2;


    const nilaiMaksimalAkhir =
        nilaiMaksimal * 2;


    const totalInput =
        getEl('day5TotalNilai');


    if (totalInput)
    {

        totalInput.value =
            total +
            ' / ' +
            nilaiMaksimal;

    }


    const nilaiAkhirInput =
        getEl('day5NilaiAkhir');


    if (nilaiAkhirInput)
    {

        nilaiAkhirInput.value =
            nilaiAkhir +
            ' / ' +
            nilaiMaksimalAkhir;

    }


    return {

        total:
            total,

        nilaiMaksimal:
            nilaiMaksimal,

        nilaiMaksimalAkhir:
            nilaiMaksimalAkhir,

        jumlahDiisi:
            jumlahDiisi,

        jumlahAspek:
            jumlahAspek,

        lengkap:
            jumlahDiisi === jumlahAspek,

        nilaiAkhir:
            nilaiAkhir

    };

}


/* =========================================================
   AMBIL DATA DAY 5
========================================================= */

function ambilDataDay5()
{
    const data = [];

    const nilaiInputs = document.querySelectorAll('.day5-nilai');

    nilaiInputs.forEach(function(nilaiInput)
    {
        const id = nilaiInput.dataset.id || '';
        const key = nilaiInput.dataset.key || '';

        const catatanInput = document.querySelector(
            `.day5-catatan[data-id="${CSS.escape(id)}"]`
        );

        const nilai = Number(nilaiInput.value);

        data.push({
            id: Number(id),
            key: key,
            nilai: nilai,
            catatan: catatanInput
                ? catatanInput.value.trim()
                : ''
        });
    });

    return data;
}


/* =========================================================
   KONVERSI DATA DAY 5 KE FIELD PHP
========================================================= */

function buatPayloadFieldDay5(dataPenilaian)
{
    const payload = {};

    dataPenilaian.forEach(function(item)
    {
        if (!item.key)
        {
            return;
        }

        /*
         * Contoh:
         *
         * key  = smiling_voice
         * nilai = 5
         *
         * menjadi:
         *
         * payload.smiling_voice = 5
         * payload.smiling_voice_catatan = "..."
         */

        payload[item.key] = Number(item.nilai);

        payload[item.key + '_catatan'] =
            item.catatan || '';
    });

    return payload;
}



/* =========================================================
   VALIDASI KEY DAY 5
========================================================= */



/* =========================================================
   SIMPAN DAY 5
========================================================= */


async function simpanDay5()
{
    /* =====================================================
       VALIDASI PESERTA
    ===================================================== */

    if (!selectedPesertaId)
    {
        alert(
            'ID peserta tidak ditemukan.\n' +
            'Silakan pilih nama peserta terlebih dahulu.'
        );

        return;
    }


    /* =====================================================
       HITUNG NILAI
    ===================================================== */

    const hasil = hitungNilaiDay5();


    /* =====================================================
       VALIDASI SEMUA NILAI
    ===================================================== */

    if (!hasil.lengkap)
    {
        alert(
            'Semua nilai Service Excellent dan Alur Transaksi wajib diisi.'
        );

        return;
    }


    /* =====================================================
       AMBIL DATA
    ===================================================== */

    const dataPenilaian = ambilDataDay5();


    if (
        !Array.isArray(dataPenilaian) ||
        dataPenilaian.length === 0
    )
    {
        alert(
            'Data penilaian Day 5 tidak ditemukan.'
        );

        return;
    }


    /* =====================================================
       VALIDASI NILAI FRONTEND
    ===================================================== */

    for (
        let i = 0;
        i < dataPenilaian.length;
        i++
    )
    {
        const item = dataPenilaian[i];

        const nilai = Number(item.nilai);

        if (
            !Number.isInteger(nilai) ||
            nilai < 1 ||
            nilai > 5
        )
        {
            alert(
                'Nilai untuk ' +
                item.key +
                ' harus antara 1 sampai 5.'
            );

            return;
        }
    }


    /* =====================================================
       BUAT FIELD SESUAI PHP
    ===================================================== */

    const fieldDay5 =
        buatPayloadFieldDay5(
            dataPenilaian
        );


    console.log(
        'FIELD DAY 5:',
        fieldDay5
    );


    /* =====================================================
       DEBUG KHUSUS
    ===================================================== */

    console.log(
        'smiling_voice:',
        fieldDay5.smiling_voice
    );

    console.log(
        'intonasi:',
        fieldDay5.intonasi
    );

    console.log(
        'artikulasi:',
        fieldDay5.artikulasi
    );

    console.log(
        'senyum_eye_contact:',
        fieldDay5.senyum_eye_contact
    );

    console.log(
        'body_language:',
        fieldDay5.body_language
    );


    /* =====================================================
       KONFIRMASI
    ===================================================== */

    const konfirmasi = confirm(

        'Apakah penilaian Day 5 sudah benar?\n\n' +

        'Total Nilai: ' +
        hasil.total +
        ' / ' +
        hasil.nilaiMaksimal +

        '\n' +

        'Nilai Akhir: ' +
        hasil.nilaiAkhir +
        ' / ' +
        hasil.nilaiMaksimalAkhir

    );


    if (!konfirmasi)
    {
        return;
    }


    /* =====================================================
       BUTTON
    ===================================================== */

    const btn =
        getEl('btnSimpanDay5');


    if (btn)
    {
        btn.disabled = true;

        btn.textContent =
            'Menyimpan...';
    }


    /* =====================================================
       PAYLOAD UTAMA
    ===================================================== */

    const payload = {

        action:
            'save_day5',

        id_peserta:
            Number(
                selectedPesertaId
            ),

        nama:
            inputNama
                ? inputNama.value.trim()
                : '',

        total_nilai:
            Number(
                hasil.total
            ),

        nilai_maksimal:
            Number(
                hasil.nilaiMaksimal
            ),

        nilai_maksimal_akhir:
            Number(
                hasil.nilaiMaksimalAkhir
            ),

        nilai_akhir:
            Number(
                hasil.nilaiAkhir
            ),

        /*
         * Tetap kirim array penilaian
         * untuk backup / kebutuhan frontend
         */

        penilaian:
            dataPenilaian,

        /*
         * FIELD YANG DIBUTUHKAN PHP
         */

        ...fieldDay5

    };


    /* =====================================================
       DEBUG PAYLOAD
    ===================================================== */

    console.log(
        '===================================='
    );

    console.log(
        'PAYLOAD DAY 5'
    );

    console.log(
        '===================================='
    );

    console.log(
        JSON.stringify(
            payload,
            null,
            2
        )
    );

    console.log(
        'smiling_voice =',
        payload.smiling_voice
    );

    console.log(
        '===================================='
    );


    /* =====================================================
       VALIDASI TERAKHIR SEBELUM FETCH
    ===================================================== */

    const fieldWajib = [

        'smiling_voice',
        'intonasi',
        'artikulasi',
        'senyum_eye_contact',
        'body_language',

        'penyambutan_customer',
        'menanyakan_kepemilikan',
        'identitas_usia',
        'rekening_pribadi',
        'pengecekan_barang',
        'pembuatan_invoice',
        'surat_pernyataan',
        'penandatanganan_dokumen',
        'payment',
        'closing'

    ];


    for (
        let i = 0;
        i < fieldWajib.length;
        i++
    )
    {
        const field =
            fieldWajib[i];

        const nilai =
            Number(
                payload[field]
            );


        if (
            !Number.isInteger(nilai) ||
            nilai < 1 ||
            nilai > 5
        )
        {
            alert(
                'Field "' +
                field +
                '" belum memiliki nilai 1-5.\n\n' +
                'Nilai sekarang: ' +
                payload[field]
            );

            console.error(
                'Field tidak valid:',
                field,
                payload[field]
            );


            if (btn)
            {
                btn.disabled = false;

                btn.textContent =
                    'Simpan Penilaian Day 5';
            }

            return;
        }
    }


    /* =====================================================
       KIRIM KE SERVER
    ===================================================== */

    try
    {
        const response =
            await fetch(
                window.location.href,
                {
                    method:
                        'POST',

                    headers:
                    {
                        'Content-Type':
                            'application/json',

                        'Accept':
                            'application/json'
                    },

                    body:
                        JSON.stringify(
                            payload
                        )
                }
            );


        /* =================================================
           AMBIL RAW RESPONSE
        ================================================= */

        const text =
            await response.text();


        console.log(
            'RAW RESPONSE DAY 5:',
            text
        );


        /* =================================================
           PARSE JSON
        ================================================= */

        let result;


        try
        {
            result =
                JSON.parse(
                    text
                );
        }
        catch(error)
        {
            console.error(
                'Response bukan JSON:',
                text
            );

            throw new Error(
                'Server mengirim response bukan JSON.'
            );
        }


        console.log(
            'RESPONSE DAY 5:',
            result
        );


        /* =================================================
           CEK STATUS
        ================================================= */

        if (
            result.status !==
            'success'
        )
        {
            throw new Error(
                result.message ||
                'Gagal menyimpan penilaian Day 5.'
            );
        }


        /* =================================================
           HASIL BERHASIL
        ================================================= */

        const totalServer =
            result.total_nilai ??
            hasil.total;


        const maksimalServer =
            result.nilai_maksimal ??
            hasil.nilaiMaksimal;


        const akhirServer =
            result.nilai_akhir ??
            hasil.nilaiAkhir;


        const maksimalAkhirServer =
            result.nilai_maksimal_akhir ??
            hasil.nilaiMaksimalAkhir;


        alert(

            'Penilaian Day 5 berhasil disimpan.\n\n' +

            'Total Nilai: ' +
            totalServer +
            ' / ' +
            maksimalServer +

            '\n' +

            'Nilai Akhir: ' +
            akhirServer +
            ' / ' +
            maksimalAkhirServer

        );


        /* =================================================
           RELOAD
        ================================================= */

        location.reload();

    }
    catch(error)
    {
        console.error(
            'Error simpan Day 5:',
            error
        );


        alert(

            'Gagal menyimpan penilaian Day 5:\n\n' +
            error.message

        );


        if (btn)
        {
            btn.disabled = false;

            btn.textContent =
                'Simpan Penilaian Day 5';
        }
    }
}


/* =========================================================
   TAMPILKAN MODE DAY 5
========================================================= */

function tampilkanModeDay5()
{

    const day5Container =
        getEl(
            'day5Container'
        );


    const examContainer =
        getEl(
            'examContainer'
        );


    const judul =
        getEl(
            'labelJudulUjian'
        );


    const timer =
        getEl(
            'timerDisplay'
        );


    const nomor =
        getEl(
            'infoNomorSoal'
        );


    clearInterval(
        timerInterval
    );


    timerInterval =
        null;


    if (day5Container)
    {

        day5Container.style.display =
            'block';

    }


    setModeSoalNormal(
        false
    );


    if (judul)
    {

        judul.textContent =
            'B. SERVICE EXCELLENT & ALUR TRANSAKSI';

    }


    if (timer)
    {

        timer.style.display =
            'none';

    }


    if (nomor)
    {

        nomor.style.display =
            'none';

    }


    tampilkanDay5();

}


/* =========================================================
   SEMBUNYIKAN MODE DAY 5
========================================================= */

function sembunyikanModeDay5()
{

    const day5Container =
        getEl(
            'day5Container'
        );


    if (day5Container)
    {

        day5Container.style.display =
            'none';

    }


    setModeSoalNormal(
        true
    );

}


/* =========================================================
   MULAI UJIAN
========================================================= */

function mulaiUjian()
{

    const pilihDay =
        getEl(
            'pilihDay'
        );


    const tokenInput =
        getEl(
            'kodeAkses'
        );


    const selectedDay =
        pilihDay
            ? pilihDay.value.trim()
            : '';


    const token =
        tokenInput
            ? tokenInput.value.trim()
            : '';


    if (
        !inputNama ||
        !inputNama.value.trim() ||
        !selectedDay ||
        !token
    )
    {

        alert(
            'Harap lengkapi Data Peserta, Hari Ujian, dan Token!'
        );

        return;

    }


    if (
        selectedPesertaId <= 0
    )
    {

        alert(
            'Silakan pilih nama peserta dari daftar.'
        );

        return;

    }


    hariIniDipilih =
        selectedDay;


    /* =====================================================
       DAY 5
    ===================================================== */

    if (
        normalisasiHari(
            selectedDay
        ) ===
        'day 5'
    )
    {

        const loginForm =
            getEl(
                'loginForm'
            );


        const footerText =
            getEl(
                'footerText'
            );


        const examContainer =
            getEl(
                'examContainer'
            );


        if (loginForm)
            loginForm.style.display = 'none';


        if (footerText)
            footerText.style.display = 'none';


        if (examContainer)
            examContainer.style.display = 'block';


        indexSoal =
            0;


        daftarJawaban =
            [];


        examActive =
            true;


        tampilkanModeDay5();


        return;

    }


    /* =====================================================
       SOAL NORMAL
    ===================================================== */

    const targetHari =
        normalisasiHari(
            selectedDay
        );


    soalHariIni =
        Array.isArray(
            semuaSoal
        )
            ? semuaSoal
                .filter(
                    function(s)
                    {

                        const dbDay =
                            normalisasiHari(
                                s.day ||
                                s.hari ||
                                ''
                            );


                        return (
                            dbDay ===
                            targetHari
                        );

                    }
                )
                .sort(
                    function(a, b)
                    {

                        return (
                            Number(a.id || 0)
                            -
                            Number(b.id || 0)
                        );

                    }
                )
            : [];


    if (
        soalHariIni.length === 0
    )
    {

        alert(
            'Soal tidak tersedia untuk ' +
            selectedDay
        );

        return;

    }


    const loginForm =
        getEl(
            'loginForm'
        );


    const footerText =
        getEl(
            'footerText'
        );


    const examContainer =
        getEl(
            'examContainer'
        );


    if (loginForm)
        loginForm.style.display = 'none';


    if (footerText)
        footerText.style.display = 'none';


    if (examContainer)
        examContainer.style.display = 'block';


    indexSoal =
        0;


    daftarJawaban =
        [];


    examActive =
        true;


    sembunyikanModeDay5();


    const judul =
        getEl(
            'labelJudulUjian'
        );


    if (judul)
    {

        judul.textContent =
            'B. SOAL UJIAN - ' +
            selectedDay.toUpperCase();

    }


    tampilkanSoalAktif();

}


/* =========================================================
   HANDLE GAMBAR ERROR
========================================================= */

function handleGambarError(
    imgEl,
    rawPath
)
{

    if (!imgEl)
    {
        return;
    }


    imgEl.onerror =
        null;


    imgEl.style.display =
        'none';

}


/* =========================================================
   KLIK GAMBAR SOAL
========================================================= */

function pasangKlikGambarSoal()
{

    document
        .querySelectorAll(
            '#soalText img'
        )
        .forEach(
            function(img)
            {

                img.onclick =
                    function(e)
                    {

                        e.stopPropagation();


                        if (img.src)
                        {

                            bukaLightbox(
                                img.src
                            );

                        }

                    };

            }
        );

}


/* =========================================================
   LIGHTBOX
========================================================= */

function bukaLightbox(src)
{

    const img =
        getEl(
            'lightboxImg'
        );


    const lightbox =
        getEl(
            'imageLightbox'
        );


    if (
        !img ||
        !lightbox
    )
    {
        return;
    }


    img.src =
        src;


    lightbox.classList.add(
        'active'
    );

}


function tutupLightbox()
{

    const img =
        getEl(
            'lightboxImg'
        );


    const lightbox =
        getEl(
            'imageLightbox'
        );


    if (lightbox)
    {

        lightbox.classList.remove(
            'active'
        );

    }


    if (img)
    {

        img.src =
            '';

    }

}


/* =========================================================
   UPLOAD FILE
========================================================= */

function uploadFileExcel(
    file,
    extraData = {}
)
{

    return new Promise(
        function(resolve, reject)
        {

            if (!file)
            {

                reject(
                    new Error(
                        'File tidak ditemukan.'
                    )
                );

                return;

            }


            const formData =
                new FormData();


            formData.append(
                'file_upload',
                file
            );


            if (inputNama)
            {

                formData.append(
                    'nama',
                    inputNama.value
                );

            }


            Object.keys(
                extraData
            )
            .forEach(
                function(key)
                {

                    formData.append(
                        key,
                        extraData[key]
                    );

                }
            );


            const url =
                window.location.pathname +
                '?action=upload';


            fetch(
                url,
                {

                    method:
                        'POST',

                    body:
                        formData

                }
            )
            .then(
                function(res)
                {

                    return res.text();

                }
            )
            .then(
                function(text)
                {

                    let data;


                    try
                    {

                        data =
                            JSON.parse(
                                text
                            );

                    }
                    catch(e)
                    {

                        console.error(
                            'Response upload:',
                            text
                        );

                        throw new Error(
                            'Server mengirim response bukan JSON.'
                        );

                    }


                    return data;

                }
            )
            .then(
                function(data)
                {

                    if (
                        data.status ===
                        'success'
                    )
                    {

                        resolve(
                            data.path
                        );

                    }
                    else
                    {

                        reject(
                            new Error(
                                data.message ||
                                'Upload gagal.'
                            )
                        );

                    }

                }
            )
            .catch(
                function(err)
                {

                    reject(
                        err
                    );

                }
            );

        }
    );

}


/* =========================================================
   TIMER
========================================================= */

function startTimer(
    detik
)
{

    let sisaWaktu =
        Number(
            detik
        );


    clearInterval(
        timerInterval
    );


    const timerDisplay =
        getEl(
            'timerDisplay'
        );


    function updateTimer()
    {

        if (!timerDisplay)
        {
            return;
        }


        const menit =
            Math.floor(
                sisaWaktu / 60
            );


        const detikSisa =
            sisaWaktu % 60;


        timerDisplay.textContent =
            `Waktu: ${menit}:${detikSisa < 10 ? '0' + detikSisa : detikSisa}`;

    }


    updateTimer();


    timerInterval =
        setInterval(
            function()
            {

                sisaWaktu--;


                updateTimer();


                if (
                    sisaWaktu <= 0
                )
                {

                    clearInterval(
                        timerInterval
                    );


                    timerInterval =
                        null;


                    lanjutSoal(
                        true
                    );

                }

            },
            1000
        );

}


/* =========================================================
   BERSIHKAN PEMBUKUAN
========================================================= */

function kosongkanPembukuan()
{

    document
        .querySelectorAll(
            '#pembukuanContainer .pb-input'
        )
        .forEach(
            function(input)
            {

                input.value =
                    '';

            }
        );

}


/* =========================================================
   TAMPILKAN SOAL AKTIF
========================================================= */

function tampilkanSoalAktif()
{

    if (isDay5())
    {

        tampilkanModeDay5();

        return;

    }


    if (
        !soalHariIni ||
        !soalHariIni[indexSoal]
    )
    {

        return;

    }


    const jawabanInput =
        getEl(
            'jawabanInput'
        );


    const noFakturInput =
        getEl(
            'noFakturInput'
        );


    const pdfUploadInput =
        getEl(
            'pdfUploadInput'
        );


    const fileExcelInput =
        getEl(
            'fileExcelInput'
        );


    if (jawabanInput)
        jawabanInput.value = '';


    if (noFakturInput)
        noFakturInput.value = '';


    if (pdfUploadInput)
        pdfUploadInput.value = '';


    if (fileExcelInput)
        fileExcelInput.value = '';


    kosongkanPembukuan();


    /* =====================================================
       TIMER
    ===================================================== */

    let waktuDetik =
        360;


    if (
        normalisasiHari(
            hariIniDipilih
        ) === 'day 3'
        &&
        indexSoal === 0
    )
    {

        waktuDetik =
            1200;

    }
    else if (
        normalisasiHari(
            hariIniDipilih
        ) === 'day 4'
        &&
        indexSoal === 0
    )
    {

        waktuDetik =
            600;

    }


    startTimer(
        waktuDetik
    );


    /* =====================================================
       DATA SOAL
    ===================================================== */

    const soal =
        soalHariIni[
            indexSoal
        ];


    /* =====================================================
       PEMBUKUAN
    ===================================================== */

    const isPembukuanSoal =
    (
        normalisasiHari(
            hariIniDipilih
        ) === 'day 4'
        &&
        (
            String(
                soal.no_soal
            ) === '3'
            ||
            String(
                soal.no_soal
            ) === '4'
            )
        );


    const pembukuan =
        getEl(
            'pembukuanContainer'
        );


    if (pembukuan)
    {

        pembukuan.style.display =
            isPembukuanSoal
                ? 'block'
                : 'none';

    }


    /* =====================================================
       NOMOR SOAL
    ===================================================== */

    const nomorSoal =
        getEl(
            'infoNomorSoal'
        );


    if (nomorSoal)
    {

        nomorSoal.textContent =
            `Soal ${indexSoal + 1} dari ${soalHariIni.length}`;

    }


    /* =====================================================
       PERTANYAAN
    ===================================================== */

    let kontenSoal =
        soal.pertanyaan ||
        'Pertanyaan tidak tersedia.';


    /* =====================================================
       GAMBAR / FILE
    ===================================================== */

    if (
        soal.gambar &&
        String(
            soal.gambar
        ).trim() !== ''
    )
    {

        let pathFile =
            String(
                soal.gambar
            ).trim();


        if (
            pathFile.includes(
                'uploads_all/'
            )
        )
        {

            kontenSoal += `

                <br><br>

                <div
                    style="
                        margin-top:10px;
                        padding:10px;
                        background:#f0f8ff;
                        border:1px solid #b3d7ff;
                        border-radius:6px;
                    "
                >

                    <strong>
                        Lampiran File:
                    </strong>

                    <br>

                    <a
                        href="${BASE_URL}${pathFile}"
                        target="_blank"
                    >
                        Klik untuk Download File
                    </a>

                </div>

            `;

        }
        else
        {

            let srcGambar;


            if (
                pathFile.includes(
                    'uploads/'
                )
            )
            {

                srcGambar =
                    BASE_URL +
                    pathFile;

            }
            else
            {

                srcGambar =
                    BASE_URL +
                    'uploads/' +
                    pathFile;

            }


            srcGambar +=
                '?v=' +
                Date.now();


            kontenSoal += `

                <br><br>

                <img
                    src="${srcGambar}"
                    alt="Gambar Soal"
                    style="
                        max-width:100%;
                        height:auto;
                        cursor:pointer;
                    "
                    onclick="bukaLightbox(this.src)"
                    onerror="handleGambarError(this, '${srcGambar}')"
                >

            `;

        }

    }


    const soalText =
        getEl(
            'soalText'
        );


    if (soalText)
    {

        soalText.innerHTML =
            kontenSoal;

    }


    /* =====================================================
       DAY 3
    ===================================================== */

    const isDay3Soal1 =
    (
        normalisasiHari(
            hariIniDipilih
        ) === 'day 3'
        &&
        indexSoal === 0
    );


    const day3Container =
        getEl(
            'day3InputContainer'
        );


    if (day3Container)
    {

        day3Container.style.display =
            isDay3Soal1
                ? 'block'
                : 'none';

    }


    /* =====================================================
       EXCEL
    ===================================================== */

    const isUploadSoal =
        isSoalUploadExcel();


    const uploadExcelContainer =
        getEl(
            'uploadExcelContainer'
        );


    if (uploadExcelContainer)
    {

        uploadExcelContainer.style.display =
            isUploadSoal
                ? 'block'
                : 'none';

    }


    /* =====================================================
       TEXT INPUT
    ===================================================== */

    const textInputContainer =
        getEl(
            'textInputContainer'
        );


    if (textInputContainer)
    {

        textInputContainer.style.display =
        (
            !isDay3Soal1 &&
            !isUploadSoal &&
            !isPembukuanSoal
        )
            ? 'block'
            : 'none';

    }


    /* =====================================================
       BUTTON
    ===================================================== */

    const btnLanjut =
        getEl(
            'btnLanjut'
        );


    if (btnLanjut)
    {

        btnLanjut.textContent =
        (
            indexSoal ===
            soalHariIni.length - 1
        )
            ? 'Selesaikan Ujian'
            : 'Simpan & Lanjut ➔';

    }


    pasangKlikGambarSoal();

}


/* =========================================================
   AMBIL DATA PEMBUKUAN
========================================================= */

function ambilDataPembukuan()
{

    const data = {};


    document
        .querySelectorAll(
            '#pembukuanContainer .pb-input'
        )
        .forEach(
            function(input)
            {

                const col =
                    input.getAttribute(
                        'data-col'
                    );


                if (col)
                {

                    data[col] =
                        input.value.trim();

                }

            }
        );


    return data;

}


/* =========================================================
   LANJUT SOAL
========================================================= */

async function lanjutSoal(
    isAuto = false
)
{

    if (!examActive)
    {
        return;
    }


    if (isDay5())
    {

        alert(
            'Silakan simpan penilaian Day 5 menggunakan tombol "Simpan Penilaian Day 5".'
        );

        return;

    }


    const soal =
        soalHariIni[
            indexSoal
        ];


    if (!soal)
    {

        alert(
            'Data soal tidak ditemukan.'
        );

        return;

    }


    const jawabanObj = {

        id:
            Number(
                soal.id
            ),

        text:
            null,

        file_path:
            null,

        no_faktur:
            null,

        data_pembukuan:
            null

    };


    /* =====================================================
       DAY 3
    ===================================================== */

    if (
        normalisasiHari(
            hariIniDipilih
        ) === 'day 3'
        &&
        indexSoal === 0
    )
    {

        const noFakturInput =
            getEl(
                'noFakturInput'
            );


        const pdfUploadInput =
            getEl(
                'pdfUploadInput'
            );


        const noFaktur =
            noFakturInput
                ? noFakturInput.value.trim()
                : '';


        const filePdf =
            pdfUploadInput &&
            pdfUploadInput.files.length > 0
                ? pdfUploadInput.files[0]
                : null;


        if (
            !isAuto &&
            (
                !noFaktur ||
                !filePdf
            )
        )
        {

            alert(
                'Harap isi No Faktur dan pilih file PDF!'
            );

            return;

        }


        if (filePdf)
        {

            try
            {

                jawabanObj.file_path =
                    await uploadFileExcel(
                        filePdf,
                        {
                            no_faktur:
                                noFaktur
                        }
                    );


                jawabanObj.no_faktur =
                    noFaktur;

            }
            catch(err)
            {

                alert(
                    err.message
                );

                return;

            }

        }

    }


    /* =====================================================
       DAY 4 PEMBUKUAN
    ===================================================== */

    else if (
        normalisasiHari(
            hariIniDipilih
        ) === 'day 4'
        &&
        (
            String(
                soal.no_soal
            ) === '3'
            ||
            String(
                soal.no_soal
            ) === '4'
        )
    )
    {

        const dataPembukuan =
            ambilDataPembukuan();


        jawabanObj.data_pembukuan =
            JSON.stringify(
                dataPembukuan
            );

    }


    /* =====================================================
       UPLOAD EXCEL
    ===================================================== */

    else if (
        isSoalUploadExcel()
    )
    {

        const fileInput =
            getEl(
                'fileExcelInput'
            );


        const file =
            fileInput &&
            fileInput.files.length > 0
                ? fileInput.files[0]
                : null;


        if (
            !file &&
            !isAuto
        )
        {

            alert(
                'Silakan upload file Excel terlebih dahulu.'
            );

            return;

        }


        if (file)
        {

            try
            {

                jawabanObj.file_path =
                    await uploadFileExcel(
                        file
                    );

            }
            catch(err)
            {

                alert(
                    err.message
                );

                return;

            }

        }

    }


    /* =====================================================
       TEXT
    ===================================================== */

    else
    {

        const jawabanInput =
            getEl(
                'jawabanInput'
            );


        jawabanObj.text =
            jawabanInput
                ? jawabanInput.value
                : '';

    }


    daftarJawaban.push(
        jawabanObj
    );


    console.log(
        'Jawaban sementara:',
        jawabanObj
    );


    clearInterval(
        timerInterval
    );


    timerInterval =
        null;


    /* =====================================================
       SOAL BERIKUTNYA
    ===================================================== */

    if (
        indexSoal <
        soalHariIni.length - 1
    )
    {

        indexSoal++;


        tampilkanSoalAktif();


        return;

    }


    /* =====================================================
       SELESAI
    ===================================================== */

    examActive =
        false;


    try
    {

        const response =
            await kirimJawabanKeServer(
                false
            );


        const text =
            await response.text();


        let result;


        try
        {

            result =
                JSON.parse(
                    text
                );

        }
        catch(error)
        {

            console.error(
                'Response server:',
                text
            );

            throw new Error(
                'Server mengirim response bukan JSON.'
            );

        }


        console.log(
            'Response server:',
            result
        );


        if (
            result.status !==
            'success'
        )
        {

            throw new Error(
                result.message ||
                'Gagal menyimpan jawaban.'
            );

        }


        alert(
            'Ujian selesai dan semua jawaban berhasil disimpan.'
        );


        location.reload();

    }
    catch(err)
    {

        console.error(
            err
        );


        alert(
            'Terjadi kesalahan saat menyimpan jawaban ke server.\n\n' +
            err.message
        );


        examActive =
            true;

    }

}


/* =========================================================
   KIRIM JAWABAN SERVER
========================================================= */

function kirimJawabanKeServer(
    useKeepalive = false
)
{

    return fetch(
        window.location.href,
        {

            method:
                'POST',

            keepalive:
                !!useKeepalive,

            headers:
            {
                'Content-Type':
                    'application/json'
            },

            body:
                JSON.stringify({

                    action:
                        'save_final',

                    id_peserta:
                        Number(
                            selectedPesertaId
                        ),

                    nama:
                        inputNama
                            ? inputNama.value
                            : '',

                    answers:
                        daftarJawaban

                })

        }
    );

}


/* =========================================================
   TUTUP LIGHTBOX DENGAN ESC
========================================================= */

document.addEventListener(
    'keydown',
    function(e)
    {

        if (
            e.key === 'Escape'
        )
        {

            tutupLightbox();

        }

    }
);


/* =========================================================
   DEBUG
========================================================= */

console.log(
    '================================='
);

console.log(
    'CBT loaded.'
);

console.log(
    'Jumlah peserta:',
    Array.isArray(listDataPeserta)
        ? listDataPeserta.length
        : 0
);

console.log(
    'Jumlah soal:',
    Array.isArray(semuaSoal)
        ? semuaSoal.length
        : 0
);

console.log(
    'Jumlah aspek Day 5:',
    Array.isArray(dataSoalDay5Aspek)
        ? dataSoalDay5Aspek.length
        : 0
);

console.log(
    'Data aspek Day 5:',
    dataSoalDay5Aspek
);

console.log(
    '================================='
);

</script>
</body>

</html>