<?php
// ==========================================================
// kode_akses_api.php
// API KODE AKSES UJIAN
// RAJA EMAS INDONESIA
// TANPA DATABASE
// ==========================================================

declare(strict_types=1);


// ==========================================================
// HEADER JSON
// ==========================================================

header('Content-Type: application/json; charset=utf-8');

header(
    'Cache-Control: no-store, no-cache, must-revalidate, max-age=0'
);

header('Pragma: no-cache');


// ==========================================================
// LOAD SISTEM KODE AKSES
// ==========================================================

try {

    require_once __DIR__ . '/kode_akses.php';

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode(
        [
            'status' => 'error',
            'message' => 'File kode_akses.php tidak dapat dimuat.',
            'detail' => $e->getMessage()
        ],
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


// ==========================================================
// AMBIL KODE AKSES AKTIF
// ==========================================================

try {

    $data = pastikanKodeAktif();


    // ------------------------------------------------------
    // VALIDASI DATA
    // ------------------------------------------------------

    if (
        !is_array($data) ||
        empty($data['kode']) ||
        !is_array($data['kode'])
    ) {

        throw new Exception(
            'Data kode akses tidak valid.'
        );
    }


    // ------------------------------------------------------
    // PASTIKAN SEMUA DAY ADA
    // ------------------------------------------------------

    $daftarHari = [
        'day 1',
        'day 2',
        'day 3',
        'day 4',
        'day 5'
    ];


    foreach ($daftarHari as $day) {

        if (
            !isset($data['kode'][$day]) ||
            trim((string) $data['kode'][$day]) === ''
        ) {

            throw new Exception(
                'Kode untuk ' . $day . ' tidak tersedia.'
            );
        }
    }


    // ------------------------------------------------------
    // RESPONSE
    // ------------------------------------------------------

    echo json_encode(
        [
            'status' => 'success',

            'kode' => [
                'day 1' =>
                    (string) $data['kode']['day 1'],

                'day 2' =>
                    (string) $data['kode']['day 2'],

                'day 3' =>
                    (string) $data['kode']['day 3'],

                'day 4' =>
                    (string) $data['kode']['day 4'],

                'day 5' =>
                    (string) $data['kode']['day 5']
            ],

            'periode_mulai' =>
                (string) $data['periode_mulai'],

            'periode_selesai' =>
                (string) $data['periode_selesai']
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

} catch (Throwable $e) {

    // ------------------------------------------------------
    // ERROR
    // ------------------------------------------------------

    http_response_code(500);

    echo json_encode(
        [
            'status' => 'error',

            'message' =>
                'Gagal mengambil kode akses dari server.',

            'detail' =>
                $e->getMessage()
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

    exit;
}