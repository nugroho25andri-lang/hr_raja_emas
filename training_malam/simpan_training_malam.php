<?php

require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {

    // =========================================================
    // INPUT
    // =========================================================

    $peserta_id = (int)($_POST['peserta_id'] ?? 0);
    $materi_id  = (int)($_POST['materi_id'] ?? 0);


    // =========================================================
    // VALIDASI PESERTA
    // =========================================================

    if ($peserta_id <= 0) {

        throw new Exception(
            'Peserta belum dipilih.'
        );

    }


    // =========================================================
    // VALIDASI MATERI
    // =========================================================

    if ($materi_id <= 0) {

        throw new Exception(
            'Silakan pilih materi yang ingin dipelajari.'
        );

    }


    // =========================================================
    // AMBIL DATA PESERTA
    // =========================================================

    $stmt = $pdo->prepare("
        SELECT
            id,
            nip,
            nama_peserta,
            jabatan,
            batch,
            cabang
        FROM peserta
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $peserta_id
    ]);

    $peserta = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$peserta) {

        throw new Exception(
            'Data peserta tidak ditemukan.'
        );

    }


    // =========================================================
    // AMBIL MATERI DARI DATABASE
    // =========================================================

    $stmtMateri = $pdo->prepare("
        SELECT
            id,
            nama_materi,
            deskripsi
        FROM materi_training
        WHERE id = ?
          AND status = 'Aktif'
        LIMIT 1
    ");

    $stmtMateri->execute([
        $materi_id
    ]);

    $materiData =
        $stmtMateri->fetch(PDO::FETCH_ASSOC);


    if (!$materiData) {

        throw new Exception(
            'Materi tidak ditemukan atau sudah tidak aktif.'
        );

    }


    $materi =
        trim($materiData['nama_materi']);


    if ($materi === '') {

        throw new Exception(
            'Nama materi tidak valid.'
        );

    }


    // =========================================================
    // TANGGAL
    // =========================================================

    $tanggal =
        date('Y-m-d');


    // =========================================================
    // CEK DUPLIKAT HARI INI
    // =========================================================

    $cek = $pdo->prepare("
        SELECT
            id
        FROM training_malam
        WHERE peserta_id = ?
          AND materi = ?
          AND tanggal_daftar = ?
        LIMIT 1
    ");

    $cek->execute([
        $peserta_id,
        $materi,
        $tanggal
    ]);


    if ($cek->fetch(PDO::FETCH_ASSOC)) {

        throw new Exception(
            'Peserta sudah terdaftar pada materi tersebut hari ini.'
        );

    }


    // =========================================================
    // SIMPAN
    // =========================================================

    $insert = $pdo->prepare("
        INSERT INTO training_malam (
            peserta_id,
            nip,
            nama_peserta,
            jabatan,
            cabang,
            materi,
            tanggal_daftar
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");


    $insert->execute([
        $peserta['id'],
        $peserta['nip'],
        $peserta['nama_peserta'],
        $peserta['jabatan'],
        $peserta['cabang'],
        $materi,
        $tanggal
    ]);


    // =========================================================
    // RESPONSE
    // =========================================================

    echo json_encode([
        'success' => true,

        'message' =>
            'Pendaftaran Training Malam berhasil.',

        'data' => [

            'id' =>
                $pdo->lastInsertId(),

            'nama' =>
                $peserta['nama_peserta'],

            'nip' =>
                $peserta['nip'],

            'jabatan' =>
                $peserta['jabatan'],

            'batch' =>
                $peserta['batch'] ?? '',

            'cabang' =>
                $peserta['cabang'],

            'materi_id' =>
                $materiData['id'],

            'materi' =>
                $materi,

            'tanggal' =>
                $tanggal

        ]

    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([

        'success' => false,

        'message' =>
            $e->getMessage()

    ], JSON_UNESCAPED_UNICODE);

}