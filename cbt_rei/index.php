<?php

// =========================================================
// SECURITY HEADERS
// =========================================================

header('X-Content-Type-Options: nosniff');

header('X-Frame-Options: SAMEORIGIN');

header('Referrer-Policy: strict-origin-when-cross-origin');

// =========================================================
// CONTENT SECURITY POLICY (CSP)
// =========================================================
// CSP memakai nonce untuk script inline.
// Jangan gunakan 'unsafe-inline' pada script-src.

$cspNonce = base64_encode(random_bytes(16));

header(
    "Content-Security-Policy: " .
    "default-src 'self'; " .
    "script-src 'self' 'nonce-" . $cspNonce . "'; " .
    "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
    "img-src 'self' data: blob:; " .
    "font-src 'self' data: https://cdn.jsdelivr.net; " .
    "connect-src 'self'; " .
    "media-src 'self' blob:; " .
    "object-src 'none'; " .
    "base-uri 'self'; " .
    "form-action 'self'; " .
    "frame-ancestors 'self'; " .
    "upgrade-insecure-requests"
);

// =========================================================
// HTTP STRICT TRANSPORT SECURITY (HSTS)
// =========================================================
// Mendukung HTTPS langsung maupun reverse proxy yang meneruskan
// X-Forwarded-Proto: https.

$isHttpsRequest =
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

if ($isHttpsRequest) {
    header(
        'Strict-Transport-Security: max-age=31536000; includeSubDomains'
    );
}

// =========================================================
// SESSION SECURITY
// =========================================================

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);


// Session diperlukan untuk validasi token ujian.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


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
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        "status" => "error",
        "message" => "Database Connection Failed: " . $conn->connect_error
    ], JSON_UNESCAPED_UNICODE);

    exit;
}
$conn->set_charset("utf8mb4");

// =========================================================
// UPLOAD FOTO VERIFIKASI DAY 1
// PC 1 -> PC 2, DATABASE TETAP DI PC 1
// =========================================================
if (isset($_GET['action']) && $_GET['action'] === 'upload_foto_day1') {

    header('Content-Type: application/json; charset=utf-8');

    try {

        $rawInput = file_get_contents("php://input");
        $inputFoto = json_decode($rawInput, true);

        if (!is_array($inputFoto)) {
            jsonResponse([
                "status" => "error",
                "message" => "Data JSON tidak valid."
            ]);
        }

        $id_peserta = isset($inputFoto['id_peserta'])
            ? (int)$inputFoto['id_peserta']
            : 0;

        if ($id_peserta <= 0) {
            jsonResponse([
                "status" => "error",
                "message" => "ID peserta tidak valid atau tidak dikirim."
            ]);
        }

        $fotoData = isset($inputFoto['foto'])
            ? trim((string)$inputFoto['foto'])
            : '';

        if ($fotoData === '') {
            jsonResponse([
                "status" => "error",
                "message" => "Data foto tidak diterima."
            ]);
        }

        // Cek peserta di DB PC 1
        $stmtPeserta = $conn->prepare("\n            SELECT id, nama_peserta\n            FROM peserta\n            WHERE id = ?\n            LIMIT 1\n        ");

        if (!$stmtPeserta) {
            jsonResponse([
                "status" => "error",
                "message" => "Gagal mengecek peserta: " . $conn->error
            ]);
        }

        $stmtPeserta->bind_param("i", $id_peserta);
        $stmtPeserta->execute();
        $resultPeserta = $stmtPeserta->get_result();
        $pesertaFoto = $resultPeserta->fetch_assoc();
        $stmtPeserta->close();

        if (!$pesertaFoto) {
            jsonResponse([
                "status" => "error",
                "message" => "Peserta dengan ID " . $id_peserta . " tidak ditemukan."
            ]);
        }

        $namaPesertaRaw = $pesertaFoto['nama_peserta'] ?? 'peserta';

        // Validasi Data URL / Base64
        if (preg_match(
            '/^data:image\/(jpeg|jpg|png|webp);base64,/i',
            $fotoData,
            $matches
        )) {
            $fotoData = substr(
                $fotoData,
                strpos($fotoData, ',') + 1
            );
        } else {
            $fotoData = preg_replace('/\s+/', '', $fotoData);
        }

        $fotoData = str_replace(' ', '+', $fotoData);

        $decoded = base64_decode($fotoData, true);

        if ($decoded === false || strlen($decoded) < 100) {
            jsonResponse([
                "status" => "error",
                "message" => "Data foto Base64 tidak valid."
            ]);
        }

        // Validasi benar-benar gambar
        $imageInfo = @getimagesizefromstring($decoded);

        if ($imageInfo === false) {
            jsonResponse([
                "status" => "error",
                "message" => "File yang dikirim bukan gambar yang valid."
            ]);
        }

        $mime = strtolower($imageInfo['mime'] ?? '');

        $allowedMime = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedMime[$mime])) {
            jsonResponse([
                "status" => "error",
                "message" => "Format foto tidak didukung. Gunakan JPG, PNG, atau WEBP."
            ]);
        }

        if (strlen($decoded) > (5 * 1024 * 1024)) {
            jsonResponse([
                "status" => "error",
                "message" => "Ukuran foto terlalu besar. Maksimal 5 MB."
            ]);
        }

        // =====================================================
        // KIRIM FILE KE PC 2
        // =====================================================
        $pc2Url = 'http://100.78.43.70/storage/upload.php';

        $tmpFoto = tempnam(sys_get_temp_dir(), 'rei_day1_');

        if ($tmpFoto === false) {
            jsonResponse([
                "status" => "error",
                "message" => "Gagal membuat file temporary foto."
            ]);
        }

        if (file_put_contents($tmpFoto, $decoded, LOCK_EX) === false) {
            @unlink($tmpFoto);
            jsonResponse([
                "status" => "error",
                "message" => "Gagal menyiapkan foto untuk PC 2."
            ]);
        }

        $namaFileUntukPC2 = 'foto_day1_' . $id_peserta . '.jpg';
        $ext = $allowedMime[$mime];
        $namaFileUntukPC2 = 'foto_day1_' . $id_peserta . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;

        $curl = curl_init();

        $postData = [
            'type' => 'foto_day1',
            'id_peserta' => $id_peserta,
            'nama' => $namaPesertaRaw,
            'file' => new CURLFile(
                $tmpFoto,
                $mime,
                $namaFileUntukPC2
            )
        ];

        curl_setopt_array($curl, [
            CURLOPT_URL => $pc2Url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60
        ]);

        $pc2Response = curl_exec($curl);
        $pc2Error = curl_error($curl);
        $pc2HttpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        @unlink($tmpFoto);

        if ($pc2Response === false || $pc2Error !== '') {
            jsonResponse([
                "status" => "error",
                "message" => "PC 1 gagal terhubung ke PC 2.",
                "detail" => $pc2Error
            ]);
        }

        if ($pc2HttpCode < 200 || $pc2HttpCode >= 300) {
            jsonResponse([
                "status" => "error",
                "message" => "PC 2 mengembalikan HTTP " . $pc2HttpCode,
                "response" => $pc2Response
            ]);
        }

        $pc2Data = json_decode($pc2Response, true);

        if (!is_array($pc2Data) || ($pc2Data['status'] ?? '') !== 'success') {
            jsonResponse([
                "status" => "error",
                "message" => $pc2Data['message'] ?? 'PC 2 gagal menyimpan foto.',
                "response" => $pc2Response
            ]);
        }

        $relativePath = $pc2Data['path'] ?? '';

        if ($relativePath === '') {
            jsonResponse([
                "status" => "error",
                "message" => "PC 2 tidak mengembalikan path foto."
            ]);
        }

        // =====================================================
        // SIMPAN PATH KE DATABASE PC 1
        // =====================================================
        $stmtFoto = $conn->prepare("\n            UPDATE peserta\n            SET foto_verifikasi = ?\n            WHERE id = ?\n            LIMIT 1\n        ");

        if (!$stmtFoto) {
            jsonResponse([
                "status" => "error",
                "message" => "Foto sudah masuk PC 2, tetapi database gagal disiapkan: " . $conn->error
            ]);
        }

        $stmtFoto->bind_param(
            "si",
            $relativePath,
            $id_peserta
        );

        if (!$stmtFoto->execute()) {
            $errorDb = $stmtFoto->error;
            $stmtFoto->close();

            jsonResponse([
                "status" => "error",
                "message" => "Foto sudah masuk PC 2 tetapi database gagal diupdate: " . $errorDb
            ]);
        }

        $affectedRows = $stmtFoto->affected_rows;
        $stmtFoto->close();

        jsonResponse([
            "status" => "success",
            "message" => "Foto berhasil disimpan ke PC 2 dan database PC 1.",
            "id_peserta" => $id_peserta,
            "nama_peserta" => $namaPesertaRaw,
            "path" => $relativePath,
            "foto_verifikasi" => $relativePath,
            "database_updated" => true,
            "pc2" => true
        ]);

    } catch (Throwable $e) {

        jsonResponse([
            "status" => "error",
            "message" => "Terjadi kesalahan server saat mengirim foto ke PC 2.",
            "detail" => $e->getMessage()
        ]);
    }

    exit;
}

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


// =========================================================
// 4. AMBIL SOAL DAY 5
// =========================================================

$data_soal_day5_aspek = [];

$resultDay5 = $conn->query("
    SELECT
        id,
        kategori,
        nomor,
        aspek_penilaian
    FROM soal_day5_aspek
    ORDER BY kategori ASC, nomor ASC
");

if ($resultDay5) {

    $data_soal_day5_aspek =
        $resultDay5->fetch_all(
            MYSQLI_ASSOC
        );
}


// =========================================================
// 5. SAVE DAY 5
// =========================================================
// HANYA proses request JSON.
// Jangan membaca php://input untuk multipart/form-data
// (upload file) atau application/x-www-form-urlencoded
// (check token), karena itu akan menghasilkan "Data JSON tidak valid".

$isJsonRequest = (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    stripos(
        $_SERVER['CONTENT_TYPE'] ?? '',
        'application/json'
    ) !== false
);

if ($isJsonRequest) {

    $input =
        file_get_contents("php://input");

    $data =
        json_decode(
            $input,
            true
        );


    // =====================================================
    // VALIDASI JSON
    // =====================================================

    if (!is_array($data)) {

        $jsonError = json_last_error_msg();

        jsonResponse([
            "status" => "error",
            "message" => "Data JSON tidak valid.",
            "detail" => $jsonError
        ]);

    }


    // =====================================================
    // ACTION SAVE DAY 5
    // =====================================================

    if (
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
        // DAFTAR 15 FIELD DAY 5
        // =================================================

        $fields = [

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


        // =================================================
        // AMBIL NILAI
        // =================================================

        $nilai = [];
        $catatan = [];

        $total_nilai = 0;


        foreach ($fields as $field) {

            // ---------------------------------------------
            // CEK NILAI ADA
            // ---------------------------------------------

            if (
                !array_key_exists($field, $data) ||
                $data[$field] === '' ||
                $data[$field] === null
            ) {

                jsonResponse([
                    "status" => "error",
                    "message" =>
                        "Nilai untuk " .
                        $field .
                        " wajib diisi."
                ]);

            }


            // ---------------------------------------------
            // CEK NUMERIC
            // ---------------------------------------------

            if (
                !is_numeric($data[$field])
            ) {

                jsonResponse([
                    "status" => "error",
                    "message" =>
                        "Nilai untuk " .
                        $field .
                        " harus berupa angka."
                ]);

            }


            $value =
                (int)$data[$field];


            // ---------------------------------------------
            // NILAI HARUS 1 - 5
            // ---------------------------------------------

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


            // ---------------------------------------------
            // CATATAN
            // ---------------------------------------------

            $catatanField =
                $field . '_catatan';


            $catatan[$catatanField] =
                isset($data[$catatanField])
                    ? trim((string)$data[$catatanField])
                    : '';

        }


        // =================================================
        // MAKSIMAL
        // =================================================

        $nilai_maksimal =
            count($fields) * 5;


        // 15 x 5 = 75


        // =================================================
        // NILAI AKHIR
        // =================================================

        $nilai_akhir =
            $total_nilai * 2;


        $nilai_maksimal_akhir =
            $nilai_maksimal * 2;


        // =================================================
        // DEBUG SERVER
        // =================================================

        error_log(
            "SAVE DAY 5 | ID PESERTA: " .
            $id_peserta .
            " | TOTAL: " .
            $total_nilai .
            " | MAKS: " .
            $nilai_maksimal
        );


        // =================================================
        // CEK DATA SUDAH ADA
        // =================================================

        $stmtCheck =
            $conn->prepare("
                SELECT id
                FROM penilaian_day5
                WHERE id_peserta = ?
                LIMIT 1
            ");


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
        // UPDATE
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


            // =================================================
            // UPDATE = 33 PARAMETER
            // =================================================
            //
            // 15 nilai       = 15 i
            // 15 catatan     = 15 s
            // total_nilai    = i
            // nilai_akhir    = i
            // id_peserta     = i
            //
            // TOTAL = 33
            // =================================================

            $types =
                "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "iii";


            $stmt->bind_param(

                $types,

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

        }


        // =================================================
        // INSERT
        // =================================================

        else {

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


            // =================================================
            // INSERT = 33 PARAMETER
            // =================================================
            //
            // id_peserta    = 1
            // 15 nilai      = 15
            // 15 catatan    = 15
            // total_nilai   = 1
            // nilai_akhir   = 1
            //
            // TOTAL = 33
            //
            // created_at & updated_at memakai NOW()
            // jadi tidak termasuk parameter.
            // =================================================

            $types =
                "i"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "is"
                . "ii";


            $stmt->bind_param(

                $types,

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
                    "Gagal menyimpan Penilaian Day 5: " .
                    $error
            ]);

        }


        $stmt->close();


        // =================================================
        // RESPONSE
        // =================================================

        jsonResponse([

            "status" =>
                "success",

            "message" =>
                "Penilaian Day 5 berhasil disimpan.",

            "id_peserta" =>
                $id_peserta,

            "total_nilai" =>
                $total_nilai,

            "nilai_maksimal" =>
                $nilai_maksimal,

            "nilai_akhir" =>
                $nilai_akhir,

            "nilai_maksimal_akhir" =>
                $nilai_maksimal_akhir

        ]);

    }
}


// =========================================================
// 6. UPLOAD FILE
// PC 1 -> PC 2, DATABASE TETAP DI PC 1
// =========================================================
if (
    isset($_GET['action']) &&
    $_GET['action'] === 'upload'
) {
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse([
            "status" => "error",
            "message" => "Metode upload tidak valid."
        ]);
    }

    $fileKey = null;

    if (isset($_FILES['file_excel'])) {
        $fileKey = 'file_excel';
    } elseif (isset($_FILES['file_upload'])) {
        $fileKey = 'file_upload';
    } elseif (isset($_FILES['file'])) {
        $fileKey = 'file';
    }

    if ($fileKey === null) {
        jsonResponse([
            "status" => "error",
            "message" => "Tidak ada file diterima oleh server."
        ]);
    }

    $file = $_FILES[$fileKey];

    $uploadError = isset($file['error'])
        ? (int)$file['error']
        : UPLOAD_ERR_NO_FILE;

    if ($uploadError !== UPLOAD_ERR_OK) {
        $uploadErrorMessage = [
            UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas upload_max_filesize server.',
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas yang diizinkan formulir.',
            UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary PHP tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file ke penyimpanan.',
            UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP.'
        ];

        jsonResponse([
            "status" => "error",
            "message" => $uploadErrorMessage[$uploadError] ?? ('Upload gagal dengan kode error: ' . $uploadError)
        ]);
    }

    if (
        empty($file['tmp_name']) ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        jsonResponse([
            "status" => "error",
            "message" => "File temporary upload tidak valid."
        ]);
    }

    $maxUploadSize = 20 * 1024 * 1024;

    if (!isset($file['size']) || (int)$file['size'] <= 0) {
        jsonResponse([
            "status" => "error",
            "message" => "File kosong atau ukuran file tidak valid."
        ]);
    }

    if ((int)$file['size'] > $maxUploadSize) {
        jsonResponse([
            "status" => "error",
            "message" => "Ukuran file terlalu besar. Maksimal 20 MB."
        ]);
    }

    $originalName = (string)($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $allowedExt = [
        'xlsx',
        'xls',
        'csv',
        'pdf'
    ];

    if (!in_array($ext, $allowedExt, true)) {
        jsonResponse([
            "status" => "error",
            "message" => "Format file tidak valid. Gunakan XLSX, XLS, CSV, atau PDF."
        ]);
    }

    $namaPesertaRaw = trim((string)($_POST['nama'] ?? 'unknown'));

    $idPeserta = (int)($_POST['id_peserta'] ?? 0);

    // =====================================================
    // KIRIM FILE KE PC 2
    // =====================================================
    $pc2Url = 'http://100.78.43.70/storage/upload.php';

    $curl = curl_init();

    $postData = [
        'type' => 'file',
        'id_peserta' => $idPeserta,
        'nama' => $namaPesertaRaw,
        'file' => new CURLFile(
            $file['tmp_name'],
            $file['type'] ?? 'application/octet-stream',
            $originalName
        )
    ];

    curl_setopt_array($curl, [
        CURLOPT_URL => $pc2Url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 120
    ]);

    $pc2Response = curl_exec($curl);
    $pc2Error = curl_error($curl);
    $pc2HttpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($pc2Response === false || $pc2Error !== '') {
        jsonResponse([
            "status" => "error",
            "message" => "PC 1 gagal terhubung ke PC 2.",
            "detail" => $pc2Error
        ]);
    }

    if ($pc2HttpCode < 200 || $pc2HttpCode >= 300) {
        jsonResponse([
            "status" => "error",
            "message" => "PC 2 mengembalikan HTTP " . $pc2HttpCode,
            "response" => $pc2Response
        ]);
    }

    $pc2Data = json_decode($pc2Response, true);

    if (!is_array($pc2Data) || ($pc2Data['status'] ?? '') !== 'success') {
        jsonResponse([
            "status" => "error",
            "message" => $pc2Data['message'] ?? 'PC 2 gagal menyimpan file.',
            "response" => $pc2Response
        ]);
    }

    jsonResponse([
        "status" => "success",
        "path" => $pc2Data['path'] ?? '',
        "filename" => $pc2Data['filename'] ?? '',
        "message" => "File berhasil disimpan di PC 2.",
        "pc2" => true
    ]);
}

// =========================================================
// 7. SAVE FINAL
// =========================================================
// SAVE FINAL juga hanya menerima application/json.
// Request upload/check_token tidak boleh masuk ke blok ini.

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    stripos(
        $_SERVER['CONTENT_TYPE'] ?? '',
        'application/json'
    ) !== false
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

        $jsonError = json_last_error_msg();

        jsonResponse([
            "status" => "error",
            "message" =>
                "Data JSON tidak valid.",
            "detail" =>
                $jsonError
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
        // CARI PESERTA
        // =================================================

        if (
            $id_peserta > 0
        ) {

            $stmt_peserta =
                $conn->prepare("
                    SELECT
                        id,
                        nama_peserta
                    FROM peserta
                    WHERE id = ?
                    LIMIT 1
                ");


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
                $conn->prepare("
                    SELECT
                        id,
                        nama_peserta
                    FROM peserta
                    WHERE nama_peserta = ?
                    ORDER BY id DESC
                    LIMIT 1
                ");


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
                $conn->prepare("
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
                ");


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
    $conn->query("
        SELECT *
        FROM peserta
        ORDER BY id ASC
    ");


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
    $conn->query("
        SELECT *
        FROM soal
        ORDER BY id ASC
    ");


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

$conn->set_charset("utf8mb4");

// =========================================================
// CEK TOKEN UJIAN
// =========================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['action']) &&
    $_POST['action'] === 'check_token'
) {

    header('Content-Type: application/json; charset=utf-8');

    // ---------------------------------------------
    // AMBIL DATA
    // ---------------------------------------------

    $day = trim($_POST['day'] ?? '');
    $token = trim($_POST['token'] ?? '');

    // ---------------------------------------------
    // VALIDASI
    // ---------------------------------------------

    if ($day === '') {

        echo json_encode([
            "status" => "error",
            "message" => "Hari ujian belum dipilih."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    if ($token === '') {

        echo json_encode([
            "status" => "error",
            "message" => "Kode akses / token wajib diisi."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // ---------------------------------------------
    // CARI TOKEN SESUAI DAY
    // ---------------------------------------------

    $stmtToken = $conn->prepare("
        SELECT
            id,
            day,
            token_code
        FROM tokens
        WHERE day = ?
        LIMIT 1
    ");

    if (!$stmtToken) {

        echo json_encode([
            "status" => "error",
            "message" => "Gagal memproses token: " . $conn->error
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $stmtToken->bind_param(
        "s",
        $day
    );

    $stmtToken->execute();

    $resultToken =
        $stmtToken->get_result();

    $tokenData =
        $resultToken->fetch_assoc();

    $stmtToken->close();

    // ---------------------------------------------
    // TOKEN DAY BELUM ADA
    // ---------------------------------------------

    if (!$tokenData) {

        echo json_encode([
            "status" => "error",
            "message" => "Token untuk " . $day . " belum tersedia."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // ---------------------------------------------
    // BANDINGKAN TOKEN
    // ---------------------------------------------

    if (
        !hash_equals(
            (string)$tokenData['token_code'],
            (string)$token
        )
    ) {

        echo json_encode([
            "status" => "error",
            "message" => "Kode akses / token salah untuk " . $day . "."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // ---------------------------------------------
    // TOKEN VALID
    // ---------------------------------------------

    $_SESSION['token_valid'] = true;
    $_SESSION['token_id'] = (int)$tokenData['id'];
    $_SESSION['token_day'] = $tokenData['day'];

    echo json_encode([
        "status" => "success",
        "message" => "Token valid.",
        "day" => $tokenData['day']
    ], JSON_UNESCAPED_UNICODE);

    exit;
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

#cameraDay1Box {
    display: none;
    margin-bottom: 15px;
    padding: 15px;
    background: #fdfdfd;
    border: 1px solid #ddd;
    border-radius: 8px;
}

#cameraWrapper {
    position: relative;
    width: 100%;
    max-width: 320px;
    margin: 0 auto;
    background: #000;
    border-radius: 8px;
    overflow: hidden;
}

#videoCamera,
#previewFoto {
    width: 100%;
    display: block;
    border-radius: 8px;
}

#previewFoto {
    display: none;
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

 
#watermarkOverlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 500;
    overflow: hidden;
    opacity: 0.14;
}
 
#watermarkOverlay .watermark-row {
    white-space: nowrap;
    font-size: 13px;
    font-weight: 700;
    color: #421a40;
    transform: rotate(-25deg);
    line-height: 70px;
}
 
#examContainer {
    position: relative;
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
        src="https://reitraining.click/hr_raja_emas/lgo.png"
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

    <!-- <option value="Day 5">
        Day 5 - Service Excellent & Alur Transaksi 
    </option> -->



</select>


<label class="form-label">

    Kode Akses / Token Admin

</label>


<input
    type="password"
    id="kodeAkses"
    class="form-control mb-3"
    placeholder="Masukkan Token dari Trainer..." required
>

<div id="cameraDay1Box">

    <label class="form-label fw-bold">
        Foto Verifikasi Peserta (WAJAH WAJIB TERLIHAT JELAS!)
    </label>

    <div id="cameraWrapper">
        <video id="videoCamera" autoplay playsinline muted></video>
        <img id="previewFoto" alt="Foto Peserta">
    </div>

    <canvas id="canvasFoto" style="display:none;"></canvas>

    <div class="d-flex gap-2 mt-2 flex-wrap">

        <button type="button" class="btn btn-gold" id="btnAmbilFoto" >
            📷 Ambil Foto
        </button>

        <label class="btn btn-outline-secondary mb-0" for="inputGaleriFoto" style="cursor:pointer;">
            🖼️ Pilih dari Galeri
        </label>

        <input
            type="file"
            id="inputGaleriFoto"
            accept="image/*"
            style="display:none;"
            
        >

        <button type="button" class="btn btn-outline-secondary" id="btnUlangFoto" style="display:none;" >
            Ulangi
        </button>

    </div>

    <small class="text-muted d-block mt-1" id="statusFotoDay1">
        Kamera belum aktif.
    </small>

</div>
<button
    class="btn btn-gold"
    id="btnMulaiUjian"
    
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

<div
    id="imageLightbox"
    class="lightbox-overlay"
    
>


<img
    id="lightboxImg"
    src=""
    alt="Perbesar gambar soal"
>


</div>

<script nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8'); ?>">

/* =========================================================
   CSP-SAFE EVENT HANDLERS
   Menggantikan inline onclick/onchange/onerror.
========================================================= */

document.addEventListener('click', function (event) {
    const target = event.target;

    const btnAmbil = target.closest('#btnAmbilFoto');
    if (btnAmbil) {
        event.preventDefault();
        ambilFotoDay1();
        return;
    }

    const btnUlang = target.closest('#btnUlangFoto');
    if (btnUlang) {
        event.preventDefault();
        ulangFotoDay1();
        return;
    }

    const btnMulai = target.closest('#btnMulaiUjian');
    if (btnMulai) {
        event.preventDefault();
        mulaiUjian();
        return;
    }

    const btnSimpanDay5 = target.closest('#btnSimpanDay5');
    if (btnSimpanDay5) {
        event.preventDefault();
        simpanDay5();
        return;
    }

    const btnLanjut = target.closest('#btnLanjut');
    if (btnLanjut) {
        event.preventDefault();
        lanjutSoal();
        return;
    }

    const gambarLightbox = target.closest('img[data-lightbox="1"]');
    if (gambarLightbox) {
        event.preventDefault();
        bukaLightbox(gambarLightbox.src);
        return;
    }

    const lightbox = target.closest('#imageLightbox');
    if (lightbox) {
        event.preventDefault();
        tutupLightbox();
    }
});

document.addEventListener('change', function (event) {
    if (event.target && event.target.id === 'inputGaleriFoto') {
        pilihFotoGaleri(event);
    }
});

/* Event error tidak bubble, sehingga gunakan capture=true. */
document.addEventListener('error', function (event) {
    const img = event.target;
    if (!img || img.tagName !== 'IMG') {
        return;
    }

    const srcGambar = img.getAttribute('data-gambar-src');
    if (srcGambar) {
        handleGambarError(img, srcGambar);
    }
}, true);


    /* =========================================================
   FOTO DAY 1 - STATE
========================================================= */

let fotoDay1DataURL = null;
let fotoDay1Path = null;
let cameraStream = null;

async function aktifkanKameraDay1() {

    const video = getEl('videoCamera');
    const status = getEl('statusFotoDay1');

    try {

        cameraStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user' },
            audio: false
        });

        video.srcObject = cameraStream;
        video.style.display = 'block';

        getEl('previewFoto').style.display = 'none';
        getEl('btnAmbilFoto').style.display = 'inline-block';
        getEl('btnUlangFoto').style.display = 'none';

        if (status) status.textContent = 'Kamera aktif. Posisikan wajah lalu klik Ambil Foto.';

        fotoDay1DataURL = null;
        fotoDay1Path = null;

    } catch (err) {

        console.error('Gagal akses kamera:', err);

        if (status) status.textContent = 'Gagal mengakses kamera. Izinkan akses kamera pada browser Anda.';

        alert('Kamera tidak dapat diakses. Pastikan browser mendapat izin kamera (dan situs diakses via HTTPS).');
    }
}

function hentikanKameraDay1() {

    if (cameraStream) {
        cameraStream.getTracks().forEach(t => t.stop());
        cameraStream = null;
    }
}

function ambilFotoDay1() {

    const video = getEl('videoCamera');
    const canvas = getEl('canvasFoto');
    const preview = getEl('previewFoto');
    const status = getEl('statusFotoDay1');

    if (!video || !video.videoWidth) {
        alert('Kamera belum siap, coba lagi.');
        return;
    }

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

    fotoDay1DataURL = canvas.toDataURL('image/jpeg', 0.85);

    preview.src = fotoDay1DataURL;
    preview.style.display = 'block';
    video.style.display = 'none';

    hentikanKameraDay1();

    getEl('btnAmbilFoto').style.display = 'none';
    getEl('btnUlangFoto').style.display = 'inline-block';

    if (status) status.textContent = 'Foto berhasil diambil. Klik "Ulangi" jika ingin mengambil ulang.';
}

function ulangFotoDay1() {

    fotoDay1DataURL = null;
    fotoDay1Path = null;

    getEl('previewFoto').style.display = 'none';

    const galeriInput = getEl('inputGaleriFoto');
    if (galeriInput) galeriInput.value = '';

    aktifkanKameraDay1();

}

/* =========================================================
   PILIH FOTO DARI GALERI
========================================================= */

function pilihFotoGaleri(event) {

    const file = event.target.files && event.target.files[0];
    const status = getEl('statusFotoDay1');

    if (!file) {
        return;
    }

    if (!file.type.startsWith('image/')) {
        alert('File yang dipilih bukan gambar. Silakan pilih file JPG, PNG, atau WEBP.');
        event.target.value = '';
        return;
    }

    const maxSize = 5 * 1024 * 1024; // 5 MB, sesuai batas di server

    if (file.size > maxSize) {
        alert('Ukuran foto terlalu besar. Maksimal 5 MB.');
        event.target.value = '';
        return;
    }

    // Matikan kamera kalau sedang aktif
    hentikanKameraDay1();

    const reader = new FileReader();

    reader.onload = function(e) {

        fotoDay1DataURL = e.target.result;

        const video = getEl('videoCamera');
        const preview = getEl('previewFoto');

        if (video) video.style.display = 'none';

        if (preview) {
            preview.src = fotoDay1DataURL;
            preview.style.display = 'block';
        }

        getEl('btnAmbilFoto').style.display = 'none';
        getEl('btnUlangFoto').style.display = 'inline-block';

        if (status) {
            status.textContent = 'Foto dari galeri berhasil dipilih. Klik "Ulangi" jika ingin mengganti foto.';
        }

    };

    reader.onerror = function() {
        alert('Gagal membaca file foto. Silakan coba lagi.');
    };

    reader.readAsDataURL(file);

}

function tampilkanKameraDay1(tampil) {

    const box = getEl('cameraDay1Box');

    if (!box) return;

    if (tampil) {

        box.style.display = 'block';
        aktifkanKameraDay1();

    } else {

        box.style.display = 'none';
        hentikanKameraDay1();

        fotoDay1DataURL = null;
        fotoDay1Path = null;
    }
}

/* ✅ FIX: sekarang mengirim id_peserta juga */
function uploadFotoDay1Base64(dataURL, nama, idPeserta) {

    return fetch(window.location.pathname + '?action=upload_foto_day1', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            foto: dataURL,
            nama: nama,
            id_peserta: idPeserta
        })
    })
    .then(async res => {

        const text = await res.text();

        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error(
                'Server mengirim response bukan JSON saat upload foto.'
            );
        }
    })
    .then(data => {

        if (data.status === 'success') {
            return data.path;
        }

        throw new Error(
            data.message || 'Upload foto gagal.'
        );
    });
}


/* =========================================================
   MULAI UJIAN (DENGAN VALIDASI FOTO DAY 1)
========================================================= */

async function mulaiUjian()
{


 if (!kodeAksesSudahDimuat) {

        const berhasil =
            await ambilKodeAkses();

        if (!berhasil) {
            return;
        }
    }
    const pilihDay   = getEl('pilihDay');
    const tokenInput = getEl('kodeAkses');

    const selectedDay = pilihDay ? pilihDay.value.trim() : '';
    const token        = tokenInput ? tokenInput.value.trim() : '';

    if (!inputNama || !inputNama.value.trim() || !selectedDay || !token) {
        alert('Harap lengkapi Data Peserta, Hari Ujian, dan Kode Akses!');
        return;
    }

    if (selectedPesertaId <= 0) {
        alert('Silakan pilih nama peserta dari daftar.');
        return;
    }

    function jumlahSoalUntukHari(hari)
{
    const h = normalisasiHari(hari);

    if (h === 'day 3') {
        return 5;
    }

    if (h === 'day 4') {
        return 5;
    }

    return 10;
}
    const targetHari = normalisasiHari(selectedDay);
    const kodeBenar = KODE_AKSES_HARI[targetHari];

    if (!kodeBenar) {
        alert('Kode akses untuk ' + selectedDay + ' belum dikonfigurasi.');
        return;
    }

    if (token !== kodeBenar) {
        alert('KODE AKSES TIDAK VALID');
        return;
    }

    console.log('KODE AKSES VALID | Hari:', selectedDay);

    hariIniDipilih = selectedDay;

    /* =====================================================
       ✅ WAJIB FOTO UNTUK DAY 1 (SEBELUM LANJUT)
    ===================================================== */

    if (normalisasiHari(selectedDay) === 'day 1') {

        if (!fotoDay1DataURL) {
            alert('Silakan ambil foto verifikasi terlebih dahulu sebelum memulai ujian Day 1.');
            return;
        }

        const btnMulai = document.querySelector('button[]');

        if (btnMulai) {
            btnMulai.disabled = true;
            btnMulai.textContent = 'Mengunggah foto...';
        }

        try {

            fotoDay1Path = await uploadFotoDay1Base64(
                fotoDay1DataURL,
                inputNama.value.trim(),
                selectedPesertaId
            );

            console.log('Foto Day 1 tersimpan di:', fotoDay1Path);

        } catch (err) {

            alert('Gagal mengunggah foto verifikasi: ' + err.message);

            if (btnMulai) {
                btnMulai.disabled = false;
                btnMulai.textContent = 'Buka Soal Ujian';
            }

            return;
        }

        if (btnMulai) {
            btnMulai.disabled = false;
            btnMulai.textContent = 'Buka Soal Ujian';
        }
    }

    /* =====================================================
       DAY 5
    ===================================================== */

    if (normalisasiHari(selectedDay) === 'day 5') {

        const loginForm = getEl('loginForm');
        const footerText = getEl('footerText');
        const examContainer = getEl('examContainer');

        if (loginForm) loginForm.style.display = 'none';
        if (footerText) footerText.style.display = 'none';
        if (examContainer) examContainer.style.display = 'block';

        indexSoal = 0;
        daftarJawaban = [];
        examActive = true;

        tampilkanModeDay5();

        return;
    }

    /* =====================================================
       SOAL NORMAL
    ===================================================== */

    /* =====================================================
       SOAL NORMAL
       - HANYA SOAL NOMOR 1 s/d 10
       - SETIAP PESERTA MENDAPAT 10 SOAL
       - URUTAN SOAL DIACAK BERDASARKAN ID PESERTA + DAY
       - TAMPILAN NOMOR TETAP: SOAL 1 s/d SOAL 10
       - URUTAN PESERTA YANG SAMA AKAN TETAP SAMA SAAT REFRESH
    ===================================================== */

   const jumlahSoal = jumlahSoalUntukHari(targetHari);

    let bankSoalHariIni = Array.isArray(semuaSoal)
        ? semuaSoal.filter(function(s) {
            const dbDay = normalisasiHari(s.day || s.hari || '');
            const nomor = Number(s.no_soal || 0);

            return dbDay === targetHari && nomor >= 1 && nomor <= jumlahSoal;
        })
        : [];

    /* =====================================================
       VALIDASI SOAL 1 s/d N (SESUAI HARI)
    ===================================================== */

    const nomorTersedia = bankSoalHariIni
        .map(function(s) { return Number(s.no_soal || 0); })
        .sort(function(a, b) { return a - b; });

    const nomorUnik = [];

    nomorTersedia.forEach(function(nomor) {
        if (nomorUnik.indexOf(nomor) === -1) {
            nomorUnik.push(nomor);
        }
    });

    const nomorKurang = [];

    for (let nomor = 1; nomor <= jumlahSoal; nomor++) {
        if (nomorUnik.indexOf(nomor) === -1) {
            nomorKurang.push(nomor);
        }
    }

    if (nomorKurang.length > 0) {
        alert(
            'Soal untuk ' + selectedDay +
            ' belum lengkap. Nomor soal yang belum tersedia: ' +
            nomorKurang.join(', ')
        );
        return;
    }

    const soalNomorMap = {};

    bankSoalHariIni.forEach(function(soal) {
        const nomor = Number(soal.no_soal || 0);

        if (nomor >= 1 && nomor <= jumlahSoal) {
            if (!soalNomorMap[nomor]) {
                soalNomorMap[nomor] = soal;
            } else {
                const idLama = Number(soalNomorMap[nomor].id || 0);
                const idBaru = Number(soal.id || 0);

                if (idBaru < idLama) {
                    soalNomorMap[nomor] = soal;
                }
            }
        }
    });

    bankSoalHariIni = [];

    for (let nomor = 1; nomor <= jumlahSoal; nomor++) {
        bankSoalHariIni.push(soalNomorMap[nomor]);
    }

    /* =====================================================
       SHUFFLE DETERMINISTIK PER PESERTA
       Day 3 dan Day 4 TIDAK DIACAK: urutan tetap sesuai nomor soal.
       Day lainnya tetap menggunakan urutan acak seperti semula.
    ===================================================== */
    if (targetHari !== 'day 3' && targetHari !== 'day 4') {

        const seedText =
            String(selectedPesertaId) + '|' + targetHari;

        let seed = 2166136261;

        for (let i = 0; i < seedText.length; i++) {
            seed ^= seedText.charCodeAt(i);
            seed = Math.imul(seed, 16777619);
        }

        

        seed >>>= 0;

        function randomSeeded() {
            seed += 0x6D2B79F5;

            let t = seed;
            t = Math.imul(t ^ (t >>> 15), t | 1);
            t ^= t + Math.imul(t ^ (t >>> 7), t | 61);

            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        }

        /* Fisher-Yates Shuffle */
        for (let i = bankSoalHariIni.length - 1; i > 0; i--) {
            const j = Math.floor(randomSeeded() * (i + 1));

            const temp = bankSoalHariIni[i];
            bankSoalHariIni[i] = bankSoalHariIni[j];
            bankSoalHariIni[j] = temp;
        }
    }

    /* =====================================================
       HASIL AKHIR = TEPAT 10 SOAL
    ===================================================== */

    soalHariIni = bankSoalHariIni.slice(0, 10);

    console.log('========================================');
    console.log(
        (targetHari === 'day 3' || targetHari === 'day 4')
            ? 'URUTAN SOAL ' + targetHari.toUpperCase() + ' TETAP'
            : 'ACAK SOAL PER PESERTA'
    );
    console.log('Peserta ID :', selectedPesertaId);
    console.log('Hari       :', targetHari);
    console.log(
        'Urutan no_soal:',
        soalHariIni.map(function(s) {
            return Number(s.no_soal || 0);
        })
    );
    console.log(
        'Urutan id soal:',
        soalHariIni.map(function(s) {
            return Number(s.id || 0);
        })
    );
    console.log('========================================');

 soalHariIni = bankSoalHariIni.slice(0, jumlahSoal);
    if (soalHariIni.length === 0) {
        alert('Soal tidak tersedia untuk ' + selectedDay);
        return;
    }

    const loginForm = getEl('loginForm');
    const footerText = getEl('footerText');
    const examContainer = getEl('examContainer');

    if (loginForm) loginForm.style.display = 'none';
    if (footerText) footerText.style.display = 'none';
    if (examContainer) examContainer.style.display = 'block';

    indexSoal = 0;
    daftarJawaban = [];
    examActive = true;

    sembunyikanModeDay5();

    const judul = getEl('labelJudulUjian');
    if (judul) judul.textContent = 'B. SOAL UJIAN - ' + selectedDay.toUpperCase();

    tampilkanSoalAktif();
}
    /* =========================================================
   DATA DARI PHP
========================================================= */

const BASE_URL = "<?php echo $base_url; ?>";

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
   ELEMENT HELPER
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
    return String(str || '')
        .trim()
        .toLowerCase()
        .replace(/\s+/g, ' ');
}


/* =========================================================
   NORMALISASI ASPEK DAY 5
========================================================= */

function normalisasiAspekDay5(text)
{
    return String(text || '')
        .trim()
        .toLowerCase()
        .replace(/&/g, ' dan ')
        .replace(/\+/g, ' dan ')
        .replace(/[()]/g, ' ')
        .replace(/[-_]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}


/* =========================================================
   MAPPING FIELD DAY 5
========================================================= */

const mappingFieldDay5 = {

    /* ==============================
       SERVICE EXCELLENT
    ============================== */

    'smiling voice':
        'smiling_voice',

    'smilingvoice':
        'smiling_voice',

    'intonasi':
        'intonasi',

    'intonation':
        'intonasi',

    'artikulasi':
        'artikulasi',

    'articulation':
        'artikulasi',

    'senyum dan eye contact':
        'senyum_eye_contact',

    'senyum eye contact':
        'senyum_eye_contact',

    'senyum dan kontak mata':
        'senyum_eye_contact',

    'eye contact':
        'senyum_eye_contact',

    'body language':
        'body_language',

    'bahasa tubuh':
        'body_language',


    /* ==============================
       ALUR TRANSAKSI
    ============================== */

    'penyambutan customer':
        'penyambutan_customer',

    'penyambutan pelanggan':
        'penyambutan_customer',

    'greeting':
        'penyambutan_customer',

    'menanyakan kepemilikan':
        'menanyakan_kepemilikan',

    'menanyakan kepemilikan barang':
        'menanyakan_kepemilikan',

    'menanyakan identitas dan memastikan usia':
        'identitas_usia',

    'menanyakan identitas dan memastikan usia customer':
        'identitas_usia',

    'menanyakan identitas':
        'identitas_usia',

    'memastikan usia':
        'identitas_usia',

    'memastikan usia customer':
        'identitas_usia',

    'memastikan memiliki rekening pribadi':
        'rekening_pribadi',

    'memastikan memiliki rekening pribadi customer':
        'rekening_pribadi',

    'memastikan rekening pribadi':
        'rekening_pribadi',

    'rekening pribadi':
        'rekening_pribadi',

    'pengecekan barang':
        'pengecekan_barang',

    'pemeriksaan barang':
        'pengecekan_barang',

    'cek barang':
        'pengecekan_barang',

    'pembuatan invoice':
        'pembuatan_invoice',

    'invoice':
        'pembuatan_invoice',

    'pembuatan surat pernyataan':
        'surat_pernyataan',

    'surat pernyataan':
        'surat_pernyataan',

    'penandatanganan dokumen':
        'penandatanganan_dokumen',

    'penandatanganan':
        'penandatanganan_dokumen',

    'payment':
        'payment',

    'pembayaran':
        'payment',

    'closing':
        'closing',

    'penutupan':
        'closing'
};


/* =========================================================
   CARI FIELD DATABASE DAY 5
========================================================= */

function cariFieldDay5(aspek)
{
    const normal =
        normalisasiAspekDay5(aspek);

    /* -----------------------------------------
       1. CARI EXACT MATCH
    ----------------------------------------- */

    if (
        mappingFieldDay5[
            normal
        ]
    )
    {
        return mappingFieldDay5[
            normal
        ];
    }


    /* -----------------------------------------
       2. CARI CONTAINS
    ----------------------------------------- */

    const daftarKey =
        Object.keys(
            mappingFieldDay5
        );


    for (
        let i = 0;
        i < daftarKey.length;
        i++
    )
    {

        const key =
            daftarKey[i];


        if (
            normal.includes(key)
            ||
            key.includes(normal)
        )
        {

            return mappingFieldDay5[key];

        }

    }


    /* -----------------------------------------
       3. SPECIAL CASE
    ----------------------------------------- */

    if (
        normal.includes('smiling')
        &&
        normal.includes('voice')
    )
    {
        return 'smiling_voice';
    }


    if (
        normal.includes('eye')
        &&
        normal.includes('contact')
    )
    {
        return 'senyum_eye_contact';
    }


    if (
        normal.includes('body')
        &&
        normal.includes('language')
    )
    {
        return 'body_language';
    }


    if (
        normal.includes('identitas')
        ||
        normal.includes('usia')
    )
    {
        return 'identitas_usia';
    }


    if (
        normal.includes('rekening')
    )
    {
        return 'rekening_pribadi';
    }


    if (
        normal.includes('kepemilikan')
    )
    {
        return 'menanyakan_kepemilikan';
    }


    if (
        normal.includes('penyambutan')
        ||
        normal.includes('greeting')
    )
    {
        return 'penyambutan_customer';
    }


    if (
        normal.includes('pengecekan')
        ||
        normal.includes('pemeriksaan')
    )
    {
        return 'pengecekan_barang';
    }


    if (
        normal.includes('invoice')
    )
    {
        return 'pembuatan_invoice';
    }


    if (
        normal.includes('surat')
    )
    {
        return 'surat_pernyataan';
    }


    if (
        normal.includes('tanda tangan')
        ||
        normal.includes('penandatangan')
    )
    {
        return 'penandatanganan_dokumen';
    }


    if (
        normal.includes('payment')
        ||
        normal.includes('pembayaran')
    )
    {
        return 'payment';
    }


    if (
        normal.includes('closing')
    )
    {
        return 'closing';
    }


    return null;
}


/* =========================================================
   BUAT KEY DAY 5
========================================================= */

function buatKeyDay5(item)
{
    const aspek =
        item &&
        item.aspek_penilaian
            ? item.aspek_penilaian
            : '';


    const field =
        cariFieldDay5(
            aspek
        );


    if (field)
    {
        return field;
    }


    return String(aspek)
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '');
}


/* =========================================================
   CEK DAY 5
========================================================= */

function isDay5()
{
    return (
        normalisasiHari(
            hariIniDipilih
        ) === 'day 5'
    );
}


/* =========================================================
   CEK SOAL UPLOAD EXCEL
========================================================= */

function isSoalUploadExcel()
{
    return (
        normalisasiHari(
            hariIniDipilih
        ) ===
        normalisasiHari(
            SOAL_UPLOAD_DAY
        )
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
   INPUT PESERTA
========================================================= */
const pilihDayEl = getEl('pilihDay');

if (pilihDayEl) {

    pilihDayEl.addEventListener('change', function() {

        tampilkanKameraDay1(
            normalisasiHari(this.value) === 'day 1'
        );

    });
}
const inputNama =
    getEl(
        'namaPeserta'
    );

const dropdown =
    getEl(
        'listNamaDropdown'
    );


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
                Array.isArray(
                    listDataPeserta
                )
                    ? listDataPeserta.filter(
                        function(p)
                        {

                            return (
                                p.nama_peserta &&
                                String(
                                    p.nama_peserta
                                )
                                .toLowerCase()
                                .includes(
                                    val
                                )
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


                            isiDataOtomatis(
                                p
                            );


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
        getEl(
            'nipPeserta'
        );


    if (nip)
    {
        nip.value =
            p.nip || '';
    }


    const batch =
        getEl(
            'batchPeserta'
        );


    if (batch)
    {
        batch.value =
            p.batch || '';
    }


    const jabatan =
        getEl(
            'jabatanPeserta'
        );


    if (jabatan)
    {
        jabatan.value =
            p.jabatan || '';
    }


    const cabang =
        getEl(
            'cabangPeserta'
        );


    if (cabang)
    {
        cabang.value =
            p.cabang || '';
    }


    const tglTraining =
        getEl(
            'tglTraining'
        );


    if (tglTraining)
    {
        tglTraining.value =
            p.tgl_training || '';
    }

}


/* =========================================================
   SET MODE SOAL NORMAL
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
   RENDER DAY 5
========================================================= */

function tampilkanDay5()
{

    const container =
        getEl(
            'day5Container'
        );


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
        ) ||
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
       DEBUG DATA ASPEK
    ===================================================== */

    console.group(
        'DEBUG ASPEK DAY 5'
    );


    dataSoalDay5Aspek.forEach(
        function(item)
        {

            console.log({
                id:
                    item.id,

                kategori:
                    item.kategori,

                aspek:
                    item.aspek_penilaian,

                field:
                    cariFieldDay5(
                        item.aspek_penilaian
                    )
            });

        }
    );


    console.groupEnd();


    /* =====================================================
       FILTER
    ===================================================== */

    const serviceExcellent =
        dataSoalDay5Aspek.filter(
            function(item)
            {

                return (
                    normalisasiHari(
                        item.kategori
                    ) ===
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
                    ) ===
                    normalisasiHari(
                        'Alur Transaksi'
                    )
                );

            }
        );


    const jumlahAspek =
        dataSoalDay5Aspek.length;


    const nilaiMaksimal =
        jumlahAspek * 5;


    const nilaiMaksimalAkhir =
        nilaiMaksimal * 2;


    let html = '';


    /* =====================================================
       FUNCTION BARIS
    ===================================================== */

    function buatBarisAspek(
        item,
        index
    )
    {

        const key =
            buatKeyDay5(
                item
            );


        const field =
            cariFieldDay5(
                item.aspek_penilaian
            );


        return `

            <tr>

                <td
                    class="text-center"
                >
                    ${index + 1}
                </td>

                <td>

                    <strong>
                        ${escapeHtml(
                            item.aspek_penilaian
                        )}
                    </strong>

                    <input
                        type="hidden"
                        class="day5-field"
                        data-id="${escapeHtml(item.id)}"
                        value="${escapeHtml(field || '')}"
                    >

                </td>

                <td>

                    <select
                        class="form-select day5-nilai"
                        data-id="${escapeHtml(item.id)}"
                        data-key="${escapeHtml(key)}"
                        data-field="${escapeHtml(field || '')}"
                    >

                        <option value="">
                            Pilih Nilai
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


    /* =====================================================
       SERVICE EXCELLENT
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

            html +=
                buatBarisAspek(
                    item,
                    index
                );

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
       ALUR TRANSAKSI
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

            html +=
                buatBarisAspek(
                    item,
                    index
                );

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
       TOTAL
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

                    </div>

                </div>

            </div>

        </div>


        <div class="mt-3 mb-4">

            <button
                type="button"
                class="btn btn-gold"
                id="btnSimpanDay5"
                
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
        .querySelectorAll(
            '.day5-nilai'
        )
        .forEach(
            function(input)
            {

                input.addEventListener(
                    'change',
                    function()
                    {

                        hitungNilaiDay5();

                    }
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

    let jumlahInvalid = 0;


    inputs.forEach(
        function(input)
        {

            const value =
                String(
                    input.value || ''
                ).trim();


            if (
                value === ''
            )
            {
                return;
            }


            const nilai =
                Number(
                    value
                );


            if (
                Number.isInteger(nilai)
                &&
                nilai >= 1
                &&
                nilai <= 5
            )
            {

                total += nilai;

                jumlahDiisi++;

            }
            else
            {

                jumlahInvalid++;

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
        getEl(
            'day5TotalNilai'
        );


    if (totalInput)
    {

        totalInput.value =
            total +
            ' / ' +
            nilaiMaksimal;

    }


    const nilaiAkhirInput =
        getEl(
            'day5NilaiAkhir'
        );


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

        jumlahInvalid:
            jumlahInvalid,

        jumlahAspek:
            jumlahAspek,

        lengkap:
            jumlahDiisi === jumlahAspek
            &&
            jumlahInvalid === 0,

        nilaiAkhir:
            nilaiAkhir

    };

}


/* =========================================================
   VALIDASI DAY 5
========================================================= */

function validasiDay5()
{

    const inputs =
        document.querySelectorAll(
            '.day5-nilai'
        );


    if (
        inputs.length === 0
    )
    {

        return {

            valid:
                false,

            message:
                'Input penilaian Day 5 tidak ditemukan.'

        };

    }


    const errorList = [];


    inputs.forEach(
        function(input, index)
        {

            const value =
                String(
                    input.value || ''
                ).trim();


            const id =
                input.dataset.id || '';


            const item =
                dataSoalDay5Aspek.find(
                    function(row)
                    {

                        return (
                            String(
                                row.id
                            ) ===
                            String(
                                id
                            )
                        );

                    }
                );


            const namaAspek =
                item &&
                item.aspek_penilaian
                    ? item.aspek_penilaian
                    : 'Aspek #' +
                      (index + 1);


            const field =
                item
                    ? cariFieldDay5(
                        item.aspek_penilaian
                    )
                    : null;


            if (
                value === ''
            )
            {

                errorList.push(
                    namaAspek +
                    ' belum diisi.'
                );

                return;

            }


            const nilai =
                Number(
                    value
                );


            if (
                !Number.isInteger(nilai)
                ||
                nilai < 1
                ||
                nilai > 5
            )
            {

                errorList.push(
                    namaAspek +
                    ' harus bernilai 1 sampai 5.'
                );

                return;

            }


            if (!field)
            {

                errorList.push(
                    namaAspek +
                    ' belum memiliki mapping field database.'
                );

            }

        }
    );


    if (
        errorList.length > 0
    )
    {

        console.error(
            'VALIDASI DAY 5 GAGAL:',
            errorList
        );


        return {

            valid:
                false,

            message:
                errorList.join(
                    '\n'
                )

        };

    }


    return {

        valid:
            true,

        message:
            ''

    };

}


/* =========================================================
   AMBIL DATA DAY 5
=========================================================

   FORMAT:

   {
       smiling_voice: 5,
       smiling_voice_catatan: "...",
       intonasi: 4,
       ...
   }

========================================================= */

function ambilDataDay5()
{

    const data = {};


    const penilaian = [];


    const nilaiInputs =
        document.querySelectorAll(
            '.day5-nilai'
        );


    nilaiInputs.forEach(
        function(nilaiInput)
        {

            const id =
                String(
                    nilaiInput.dataset.id || ''
                );


            const item =
                dataSoalDay5Aspek.find(
                    function(row)
                    {

                        return (
                            String(
                                row.id
                            ) === id
                        );

                    }
                );


            if (!item)
            {

                console.error(
                    'Aspek Day 5 tidak ditemukan untuk ID:',
                    id
                );

                return;

            }


            const aspek =
                String(
                    item.aspek_penilaian || ''
                ).trim();


            const field =
                cariFieldDay5(
                    aspek
                );


            const catatanInput =
                document.querySelector(
                    `.day5-catatan[data-id="${CSS.escape(id)}"]`
                );


            const nilai =
                Number(
                    nilaiInput.value
                );


            const catatan =
                catatanInput
                    ? catatanInput.value.trim()
                    : '';


            /* -----------------------------------------
               ARRAY PENILAIAN
            ----------------------------------------- */

            penilaian.push({

                id:
                    Number(id),

                aspek_penilaian:
                    aspek,

                field:
                    field,

                key:
                    field,

                nilai:
                    nilai,

                catatan:
                    catatan

            });


            /* -----------------------------------------
               FIELD DATABASE
            ----------------------------------------- */

            if (field)
            {

                data[field] =
                    nilai;


                data[field + '_catatan'] =
                    catatan;

            }

        }
    );


    /* -----------------------------------------
       SIMPAN ARRAY JUGA
    ----------------------------------------- */

    data.penilaian =
        penilaian;


    return data;

}


/* =========================================================
   DEBUG DATA DAY 5
========================================================= */

function debugDataDay5()
{

    console.group(
        'DEBUG DATA DAY 5'
    );


    const inputs =
        document.querySelectorAll(
            '.day5-nilai'
        );


    inputs.forEach(
        function(input)
        {

            const id =
                input.dataset.id;


            const item =
                dataSoalDay5Aspek.find(
                    function(row)
                    {

                        return (
                            String(row.id) ===
                            String(id)
                        );

                    }
                );


            console.log({

                id:
                    id,

                aspek:
                    item
                        ? item.aspek_penilaian
                        : 'TIDAK ADA',

                field:
                    item
                        ? cariFieldDay5(
                            item.aspek_penilaian
                        )
                        : null,

                nilai:
                    input.value

            });

        }
    );


    console.groupEnd();

}


/* =========================================================
   SIMPAN DAY 5
========================================================= */

async function simpanDay5()
{

    console.log(
        '======================================'
    );

    console.log(
        'MULAI SIMPAN DAY 5'
    );

    console.log(
        '======================================'
    );


    /* =====================================================
       VALIDASI PESERTA
    ===================================================== */

    if (
        !selectedPesertaId
    )
    {

        alert(
            'ID peserta tidak ditemukan.\nSilakan pilih nama peserta terlebih dahulu.'
        );

        return;

    }


    /* =====================================================
       VALIDASI NILAI
    ===================================================== */

    const validasi =
        validasiDay5();


    if (
        !validasi.valid
    )
    {

        console.error(
            'VALIDASI ERROR:',
            validasi.message
        );


        alert(
            'Semua nilai Service Excellent dan Alur Transaksi wajib diisi dengan nilai 1 sampai 5.\n\n' +
            validasi.message
        );


        return;

    }


    /* =====================================================
       HITUNG
    ===================================================== */

    const hasil =
        hitungNilaiDay5();


    if (
        !hasil.lengkap
    )
    {

        alert(
            'Semua nilai Service Excellent dan Alur Transaksi wajib diisi dengan nilai 1 sampai 5.'
        );

        return;

    }


    /* =====================================================
       AMBIL DATA
    ===================================================== */

    const dataDay5 =
        ambilDataDay5();


    console.log(
        'DATA DAY 5:',
        dataDay5
    );


    /* =====================================================
       KONFIRMASI
    ===================================================== */

    const konfirmasi =
        confirm(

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
        getEl(
            'btnSimpanDay5'
        );


    if (btn)
    {

        btn.disabled =
            true;

        btn.textContent =
            'Menyimpan...';

    }


    /* =====================================================
       PAYLOAD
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


        /* -----------------------------------------------
           NILAI TOTAL
        ----------------------------------------------- */

        total_nilai:
            hasil.total,

        nilai_maksimal:
            hasil.nilaiMaksimal,

        nilai_maksimal_akhir:
            hasil.nilaiMaksimalAkhir,

        nilai_akhir:
            hasil.nilaiAkhir,


        /* -----------------------------------------------
           ARRAY PENILAIAN
        ----------------------------------------------- */

        penilaian:
            dataDay5.penilaian,


        /* -----------------------------------------------
           FIELD DATABASE LANGSUNG
        ----------------------------------------------- */

        smiling_voice:
            dataDay5.smiling_voice ?? null,

        smiling_voice_catatan:
            dataDay5.smiling_voice_catatan ?? '',


        intonasi:
            dataDay5.intonasi ?? null,

        intonasi_catatan:
            dataDay5.intonasi_catatan ?? '',


        artikulasi:
            dataDay5.artikulasi ?? null,

        artikulasi_catatan:
            dataDay5.artikulasi_catatan ?? '',


        senyum_eye_contact:
            dataDay5.senyum_eye_contact ?? null,

        senyum_eye_contact_catatan:
            dataDay5.senyum_eye_contact_catatan ?? '',


        body_language:
            dataDay5.body_language ?? null,

        body_language_catatan:
            dataDay5.body_language_catatan ?? '',


        penyambutan_customer:
            dataDay5.penyambutan_customer ?? null,

        penyambutan_customer_catatan:
            dataDay5.penyambutan_customer_catatan ?? '',


        menanyakan_kepemilikan:
            dataDay5.menanyakan_kepemilikan ?? null,

        menanyakan_kepemilikan_catatan:
            dataDay5.menanyakan_kepemilikan_catatan ?? '',


        identitas_usia:
            dataDay5.identitas_usia ?? null,

        identitas_usia_catatan:
            dataDay5.identitas_usia_catatan ?? '',


        rekening_pribadi:
            dataDay5.rekening_pribadi ?? null,

        rekening_pribadi_catatan:
            dataDay5.rekening_pribadi_catatan ?? '',


        pengecekan_barang:
            dataDay5.pengecekan_barang ?? null,

        pengecekan_barang_catatan:
            dataDay5.pengecekan_barang_catatan ?? '',


        pembuatan_invoice:
            dataDay5.pembuatan_invoice ?? null,

        pembuatan_invoice_catatan:
            dataDay5.pembuatan_invoice_catatan ?? '',


        surat_pernyataan:
            dataDay5.surat_pernyataan ?? null,

        surat_pernyataan_catatan:
            dataDay5.surat_pernyataan_catatan ?? '',


        penandatanganan_dokumen:
            dataDay5.penandatanganan_dokumen ?? null,

        penandatanganan_dokumen_catatan:
            dataDay5.penandatanganan_dokumen_catatan ?? '',


        payment:
            dataDay5.payment ?? null,

        payment_catatan:
            dataDay5.payment_catatan ?? '',


        closing:
            dataDay5.closing ?? null,

        closing_catatan:
            dataDay5.closing_catatan ?? ''

    };


    /* =====================================================
       DEBUG PAYLOAD
    ===================================================== */

    console.log(
        '======================================'
    );

    console.log(
        'PAYLOAD DAY 5:'
    );

    console.log(
        payload
    );

    console.table(
        dataDay5.penilaian
    );

    console.log(
        'smiling_voice:',
        payload.smiling_voice
    );

    console.log(
        'identitas_usia:',
        payload.identitas_usia
    );

    console.log(
        '======================================'
    );


    /* =====================================================
       KIRIM SERVER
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


        const text =
            await response.text();


        console.log(
            'RAW RESPONSE DAY 5:',
            text
        );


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
           SERVER ERROR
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
           SUKSES
        ================================================= */

        alert(

            'Penilaian Day 5 berhasil disimpan.\n\n' +

            'Total Nilai: ' +

            (
                result.total_nilai ??
                hasil.total
            ) +

            ' / ' +

            (
                result.nilai_maksimal ??
                hasil.nilaiMaksimal
            ) +

            '\n' +

            'Nilai Akhir: ' +

            (
                result.nilai_akhir ??
                hasil.nilaiAkhir
            ) +

            ' / ' +

            (
                result.nilai_maksimal_akhir ??
                hasil.nilaiMaksimalAkhir
            )

        );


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

            btn.disabled =
                false;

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
   KOSONGKAN PEMBUKUAN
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
   LIGHTBOX
========================================================= */

function bukaLightbox(
    src
)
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
   UPLOAD FILE
========================================================= */

   function uploadFileExcel(file, extraData = {}) {

    return new Promise((resolve, reject) => {

        const formData = new FormData();

        formData.append(
            'file_upload',
            file
        );

        const namaEl = document.getElementById('namaPeserta');

        formData.append(
            'nama',
            namaEl ? namaEl.value : 'peserta'
        );

        // Kirim ID peserta jika tersedia
        if (typeof selectedPesertaId !== 'undefined') {
            formData.append(
                'id_peserta',
                selectedPesertaId
            );
        }

        for (let key in extraData) {
            formData.append(
                key,
                extraData[key]
            );
        }

        // Tetap ke PC 1 terlebih dahulu.
        // PC 1 yang meneruskan file ke PC 2.
        const url =
            window.location.pathname +
            '?action=upload';

        fetch(url, {
            method: 'POST',
            body: formData
        })
        .then(async res => {

            const text = await res.text();

            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error(
                    'Server mengirim HTML/Error, bukan JSON.'
                );
            }
        })
        .then(data => {

            if (data.status === 'success') {
                resolve(data.path);
                return;
            }

            reject(
                new Error(
                    data.message || 'Upload gagal'
                )
            );
        })
        .catch(err => {
            reject(err);
        });
    });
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
           1200;

    }


    startTimer(
        waktuDetik
    );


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
       NOMOR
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
                    data-lightbox="1"
                    data-gambar-src="${escapeHtml(srcGambar)}"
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


        console.log(
            'RAW RESPONSE:',
            text
        );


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

            throw new Error(
                'Server mengirim response bukan JSON.'
            );

        }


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
   ESC LIGHTBOX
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
let KODE_AKSES_HARI = {};
let kodeAksesSudahDimuat = false;

async function ambilKodeAkses()
{
    try {

        const response = await fetch(
            'kode_akses_api.php',
            {
                method: 'GET',
                cache: 'no-store'
            }
        );

        if (!response.ok) {
            throw new Error('Gagal mengambil kode akses.');
        }

        const data = await response.json();

        if (
            data.status !== 'success' ||
            !data.kode
        ) {
            throw new Error(
                data.message || 'Kode akses tidak tersedia.'
            );
        }

        KODE_AKSES_HARI = data.kode;

        kodeAksesSudahDimuat = true;

        console.log(
            'Kode akses aktif berhasil dimuat.'
        );

        return true;

    } catch (error) {

        console.error(
            'Error kode akses:',
            error
        );

        alert(
            'Kode akses tidak dapat dimuat dari server.'
        );

        return false;
    }
}

/* =========================================================
   SECURITY - BLOKIR AKSES DEVTOOLS DASAR
========================================================= */

/* ---------------------------------------------------------
   BLOK KLIK KANAN
--------------------------------------------------------- */

document.addEventListener('contextmenu', function(e) {

    e.preventDefault();

    return false;

});


/* ---------------------------------------------------------
   BLOK SHORTCUT KEYBOARD
--------------------------------------------------------- */

document.addEventListener('keydown', function(e) {

    /*
     * F12
     */
    if (e.key === 'F12') {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }


    /*
     * CTRL + SHIFT + I
     * Developer Tools
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        (
            e.key === 'I' ||
            e.key === 'i'
        )
    ) {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }


    /*
     * CTRL + SHIFT + J
     * Console
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        (
            e.key === 'J' ||
            e.key === 'j'
        )
    ) {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }


    /*
     * CTRL + SHIFT + C
     * Inspect Element
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        (
            e.key === 'C' ||
            e.key === 'c'
        )
    ) {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }


    /*
     * CTRL + U
     * View Source
     */
    if (
        e.ctrlKey &&
        (
            e.key === 'U' ||
            e.key === 'u'
        )
    ) {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }

}, true);


/* =========================================================
   BLOK DRAG SOURCE
========================================================= */

document.addEventListener('dragstart', function(e) {

    e.preventDefault();

}, true);


/* =========================================================
   BLOK COPY
========================================================= */

document.addEventListener('copy', function(e) {

    e.preventDefault();

}, true);


/* =========================================================
   BLOK CUT
========================================================= */

document.addEventListener('cut', function(e) {

    e.preventDefault();

}, true);


/* =========================================================
   BLOK SELECT
========================================================= */

document.addEventListener('selectstart', function(e) {

    /*
     * Jangan blok select pada input,
     * textarea, dan select.
     */

    const tag =
        e.target.tagName
            ? e.target.tagName.toLowerCase()
            : '';

    if (
        tag === 'input' ||
        tag === 'textarea' ||
        tag === 'select'
    ) {

        return;

    }

    e.preventDefault();

}, true);
/* =========================================================
   DEBUG AWAL
========================================================= */

console.log(
    '================================='
);

console.log(
    'CBT loaded.'
);

console.log(
    'Jumlah peserta:',
    Array.isArray(
        listDataPeserta
    )
        ? listDataPeserta.length
        : 0
);

console.log(
    'Jumlah soal:',
    Array.isArray(
        semuaSoal
    )
        ? semuaSoal.length
        : 0
);

console.log(
    'Jumlah aspek Day 5:',
    Array.isArray(
        dataSoalDay5Aspek
    )
        ? dataSoalDay5Aspek.length
        : 0
);

console.log(
    'Mapping Day 5:',
    mappingFieldDay5
);

console.log(
    '================================='
);

</script>


</body>

</html>