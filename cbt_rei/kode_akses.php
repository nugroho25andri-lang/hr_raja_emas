<?php
// ==========================================================
// kode_akses.php
// SISTEM KODE AKSES OTOMATIS 14 HARI
// RAJA EMAS INDONESIA
// TANPA DATABASE
// ==========================================================

declare(strict_types=1);

// ==========================================================
// CONFIG
// ==========================================================

const KODE_AKSES_FILE = __DIR__ . '/kode_akses.json';

const DURASI_KODE_HARI = 14;


// ==========================================================
// DAFTAR HARI
// ==========================================================

const DAFTAR_HARI = [
    'day 1',
    'day 2',
    'day 3',
    'day 4',
    'day 5'
];


// ==========================================================
// GENERATE KODE RANDOM
// ==========================================================

function generateKode(int $length = 8): string
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    $result = '';

    $max = strlen($characters) - 1;

    for ($i = 0; $i < $length; $i++) {

        $result .= $characters[random_int(0, $max)];

    }

    return $result;
}


// ==========================================================
// GENERATE SEMUA KODE
// ==========================================================

function generateSemuaKode(): array
{
    $kode = [];

    foreach (DAFTAR_HARI as $day) {

        $kode[$day] = generateKode(8);

    }

    return $kode;
}


// ==========================================================
// HITUNG PERIODE
// ==========================================================

function buatPeriodeBaru(?DateTime $mulai = null): array
{
    $timezone = new DateTimeZone('Asia/Jakarta');

    if (!$mulai) {

        $mulai = new DateTime('today', $timezone);

    }

    $selesai = clone $mulai;

    // 14 hari berarti tanggal mulai + 13 hari
    $selesai->modify('+' . (DURASI_KODE_HARI - 1) . ' days');


    return [

        'periode_mulai' =>
            $mulai->format('Y-m-d'),

        'periode_selesai' =>
            $selesai->format('Y-m-d'),

        'kode' =>
            generateSemuaKode()

    ];
}


// ==========================================================
// SIMPAN JSON
// ==========================================================

function simpanKodeAkses(array $data): bool
{
    $json = json_encode(
        $data,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_SLASHES
    );

    if ($json === false) {

        return false;

    }

    $fp = @fopen(KODE_AKSES_FILE, 'c+');

    if (!$fp) {

        return false;

    }

    try {

        if (!flock($fp, LOCK_EX)) {

            fclose($fp);

            return false;

        }

        ftruncate($fp, 0);

        rewind($fp);

        fwrite($fp, $json);

        fflush($fp);

        flock($fp, LOCK_UN);

        fclose($fp);

        return true;

    }
    catch (Throwable $e) {

        @flock($fp, LOCK_UN);

        fclose($fp);

        error_log(
            'Gagal menyimpan kode akses: ' .
            $e->getMessage()
        );

        return false;

    }
}


// ==========================================================
// BACA JSON
// ==========================================================

function bacaKodeAkses(): ?array
{
    if (!file_exists(KODE_AKSES_FILE)) {

        return null;

    }

    $json = @file_get_contents(KODE_AKSES_FILE);

    if ($json === false || trim($json) === '') {

        return null;

    }

    $data = json_decode(
        $json,
        true
    );

    if (!is_array($data)) {

        return null;

    }

    return $data;
}


// ==========================================================
// CEK APAKAH DATA VALID
// ==========================================================

function kodeAksesValid(array $data): bool
{
    if (
        empty($data['periode_mulai']) ||
        empty($data['periode_selesai']) ||
        empty($data['kode']) ||
        !is_array($data['kode'])
    ) {

        return false;

    }


    foreach (DAFTAR_HARI as $day) {

        if (
            empty($data['kode'][$day]) ||
            !is_string($data['kode'][$day])
        ) {

            return false;

        }

    }

    return true;
}


// ==========================================================
// CEK PERIODE
// ==========================================================

function periodeMasihAktif(array $data): bool
{
    if (!kodeAksesValid($data)) {

        return false;

    }

    $timezone = new DateTimeZone('Asia/Jakarta');

    $today = new DateTime(
        'today',
        $timezone
    );


    try {

        $mulai = new DateTime(
            $data['periode_mulai'],
            $timezone
        );

        $selesai = new DateTime(
            $data['periode_selesai'],
            $timezone
        );

    }
    catch (Throwable $e) {

        return false;

    }


    return (
        $today >= $mulai &&
        $today <= $selesai
    );
}


// ==========================================================
// PASTIKAN KODE AKTIF
//
// Jika file belum ada atau periode sudah habis,
// otomatis generate periode baru.
// ==========================================================

function pastikanKodeAktif(): array
{
    $data = bacaKodeAkses();


    // ------------------------------------------------------
    // FILE BELUM ADA / RUSAK
    // ------------------------------------------------------

    if (
        !$data ||
        !kodeAksesValid($data)
    ) {

        $data = buatPeriodeBaru();

        simpanKodeAkses($data);

        return $data;

    }


    // ------------------------------------------------------
    // MASIH AKTIF
    // ------------------------------------------------------

    if (
        periodeMasihAktif($data)
    ) {

        return $data;

    }


    // ------------------------------------------------------
    // PERIODE HABIS
    // ------------------------------------------------------

    $timezone = new DateTimeZone(
        'Asia/Jakarta'
    );

    $mulaiBaru = new DateTime(
        'today',
        $timezone
    );

    $dataBaru = buatPeriodeBaru(
        $mulaiBaru
    );

    simpanKodeAkses(
        $dataBaru
    );

    return $dataBaru;
}


// ==========================================================
// FORMAT TANGGAL INDONESIA
// ==========================================================

function formatTanggalIndonesia(
    string $tanggal
): string {

    $bulan = [

        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'

    ];


    try {

        $date = new DateTime(
            $tanggal,
            new DateTimeZone('Asia/Jakarta')
        );

    }
    catch (Throwable $e) {

        return $tanggal;

    }


    $hari = $date->format('d');

    $bulanNomor = (int)
        $date->format('n');

    $tahun = $date->format('Y');


    return $hari .
        ' ' .
        $bulan[$bulanNomor] .
        ' ' .
        $tahun;
}


// ==========================================================
// CEK KODE UNTUK HARI TERTENTU
// ==========================================================

function cekKodeHari(
    string $hari,
    string $kode
): bool {

    $data = pastikanKodeAktif();


    $hari = strtolower(
        trim($hari)
    );

    $kode = trim($kode);


    if (
        !isset($data['kode'][$hari])
    ) {

        return false;

    }


    return hash_equals(
        (string) $data['kode'][$hari],
        (string) $kode
    );
}