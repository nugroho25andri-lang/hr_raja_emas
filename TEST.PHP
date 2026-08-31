<?php
// =========================================================
// get_koreksi_data.php
// =========================================================
// SUPPORT:
// - Day 1-4 : Koreksi jawaban peserta
// - Day 4 No. 3 & 4 : Tabel Pembukuan
// - Day 5 : Penilaian Trainer
//
// DAY 5:
// Service Excellent : 5 aspek x maksimal 5 = 25
// Alur Transaksi    : 10 aspek x maksimal 5 = 50
// Total maksimal    = 75
// Nilai akhir       = Total x 2
// Nilai maksimal    = 150
// =========================================================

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
// NORMALISASI DAY
// =========================================================

function normalizeDay($value)
{
    $value = trim((string)($value ?? ''));

    $value = str_replace('+', ' ', $value);

    $value = preg_replace('/\s+/', ' ', $value);

    return strtolower(trim($value));
}


// =========================================================
// PETA KEYWORD & BOBOT DAY 1 (SOAL 1-10)
// =========================================================
function day1KeywordMap($noSoal)
{
    $map = [

        // SOAL 1 — total 15 (4 x 3.75)
        1 => [
            'max' => 15,
            'groups' => [
                ['value' => 3.75, 'alt' => ['lapisan', 'plate', 'plated']],
                ['value' => 3.75, 'alt' => ['gold filled']],
                ['value' => 3.75, 'alt' => ['99.9', 'emas murni', '99.99%', '99.99']],
                ['value' => 3.75, 'alt' => ['23']],
            ],
        ],

        // SOAL 2 — total 10
        2 => [
            'max' => 10,
            'groups' => [
                ['value' => 4, 'alt' => ['jual beli', 'menerima', 'membeli', 'perhiasan', 'pershiasan', 'logam mulia', 'emas', 'jual', 'beli']],
                ['value' => 2, 'alt' => ['rusak', 'tanpa surat', 'warisan', 'kondisi apapun']],
                ['value' => 1, 'alt' => ['perak', 'ag']],
                ['value' => 1, 'alt' => ['platinum', 'pt', 'platina']],
                ['value' => 1, 'alt' => ['rhodium', 'rh']],
                ['value' => 1, 'alt' => ['berlian']],
            ],
        ],

        // SOAL 3 — total 10, minimal 3 kelompok terpenuhi = nilai penuh
        3 => [
            'max' => 10,
            'groups' => [
                ['value' => 1.0, 'alt' => ['rusak']],
                ['value' => 1.0, 'alt' => ['patah']],
                ['value' => 1.0, 'alt' => ['segala kondisi']],
                ['value' => 1.0, 'alt' => ['xrf']],
                ['value' => 1.0, 'alt' => ['point', 'poin']],
                ['value' => 1.0, 'alt' => ['transparan']],
                ['value' => 1.0, 'alt' => ['harga tinggi']],
                ['value' => 1.0, 'alt' => ['harga global']],
                ['value' => 1.0, 'alt' => ['potongan']],
                ['value' => 1.0, 'alt' => ['jenis']],
            ],
            'min_full' => ['count' => 3, 'total' => 10],
        ],

        // SOAL 4 — total 10, tiap kata kunci yang cocok dapat poin
        // sendiri (urutan/susunan kalimat bebas, cukup kata yang sama ada)
        4 => [
            'max' => 10,
            'groups' => [
                ['value' => 4, 'alt' => ['pt emas murni asli', 'emas murni asli']],
                ['value' => 4, 'alt' => ['pt raja emas indonesia', 'raja emas indonesia']],
                ['value' => 2, 'alt' => ['15 sep 2020', '15 september 2020']],
            ],
        ],

        // SOAL 5 — total 15, minimal 3 kelompok terpenuhi = nilai penuh
        5 => [
            'max' => 15,
            'groups' => [
                ['value' => 1.25, 'alt' => ['tidak menempel', 'magnet']],
                ['value' => 1.25, 'alt' => ['lunak']],
                ['value' => 1.25, 'alt' => ['kuning']],
                ['value' => 1.25, 'alt' => ['19.32']],
                ['value' => 1.25, 'alt' => ['ulet']],
                ['value' => 1.25, 'alt' => ['konduktivitas']],
                ['value' => 1.25, 'alt' => ['tidak pudar']],
                ['value' => 1.25, 'alt' => ['nyaring']],
                ['value' => 1.25, 'alt' => ['tidak berkarat']],
                ['value' => 1.25, 'alt' => ['tidak korosi']],
                ['value' => 1.25, 'alt' => ['bermassa']],
                ['value' => 1.25, 'alt' => ['berat']],
            ],
            'min_full' => ['count' => 3, 'total' => 15],
        ],

        // SOAL 6 — total 15
        6 => [
            'max' => 15,
            'groups' => [
                ['value' => 5, 'alt' => ['satuan kemurnian', 'satuan emas']],
                ['value' => 5, 'alt' => ['berat emas', 'massa']],
                ['value' => 5, 'alt' => ['kurang', 'berkurang']],
            ],
        ],

        // SOAL 7 — total 15
        7 => [
            'max' => 15,
            'groups' => [
                ['value' => 3, 'alt' => ['emas', 'au', 'aurum']],
                ['value' => 3, 'alt' => ['perak', 'ag', 'silver', 'argentum']],
                ['value' => 3, 'alt' => ['platinum', 'pt', 'platina']],
                ['value' => 3, 'alt' => ['paladium', 'pd', 'palladium']],
                ['value' => 3, 'alt' => ['rhodium', 'rh']],
            ],
        ],

        // SOAL 8 — total 15, minimal 6 kelompok terpenuhi = nilai penuh
        8 => [
            'max' => 15,
            'groups' => [
                ['value' => 0.7, 'alt' => ['kuning soft']],
                ['value' => 0.7, 'alt' => ['tidak pudar']],
                ['value' => 0.7, 'alt' => ['tidak berbau']],
                ['value' => 0.7, 'alt' => ['bunyi nyaring']],
                ['value' => 0.7, 'alt' => ['bunyi panjang']],
                ['value' => 0.7, 'alt' => ['lunak']],
                ['value' => 0.7, 'alt' => ['tidak berkarat']],
                ['value' => 0.7, 'alt' => ['tidak korosi']],
                ['value' => 0.7, 'alt' => ['tidak menempel magnet']],
                ['value' => 0.7, 'alt' => ['lebih berat']],
                ['value' => 0.7, 'alt' => ['lebih bermassa']],
                ['value' => 0.7, 'alt' => ['kuning berlebihan']],
                ['value' => 0.7, 'alt' => ['memudar']],
                ['value' => 0.7, 'alt' => ['kehijauan', 'hitam']],
                ['value' => 0.7, 'alt' => ['berbau anyir']],
                ['value' => 0.7, 'alt' => ['berbau besi']],
                ['value' => 0.7, 'alt' => ['bunyi pendek']],
                ['value' => 0.7, 'alt' => ['keras']],
                ['value' => 0.7, 'alt' => ['kaku']],
                ['value' => 0.7, 'alt' => ['mudah berkarat']],
                ['value' => 0.7, 'alt' => ['mudah korosi']],
                ['value' => 0.7, 'alt' => ['menempel magnet']],
                ['value' => 0.7, 'alt' => ['lebih ringan']],
            ],
            'min_full' => ['count' => 6, 'total' => 15],
        ],

        // SOAL 9 — total 15, minimal 4 kelompok terpenuhi = nilai penuh
        9 => [
            'max' => 15,
            'groups' => [
                ['value' => 1, 'alt' => ['rei', 'raja emas indonesia']],
                ['value' => 1, 'alt' => ['kitkat gold']],
                ['value' => 1, 'alt' => ['antam']],
                ['value' => 1, 'alt' => ['ubs']],
                ['value' => 1, 'alt' => ['lotus archi']],
                ['value' => 1, 'alt' => ['king halim']],
                ['value' => 1, 'alt' => ['kinghalim']],
                ['value' => 1, 'alt' => ['emaskita']],
                ['value' => 1, 'alt' => ['emasku']],
                ['value' => 1, 'alt' => ['hartadinata']],
                ['value' => 1, 'alt' => ['wonderful wish']],
                ['value' => 1, 'alt' => ['emas mini']],
                ['value' => 1, 'alt' => ['minigold']],
                ['value' => 1, 'alt' => ['waris']],
                ['value' => 1, 'alt' => ['semar']],
            ],
            'min_full' => ['count' => 4, 'total' => 15],
        ],

        // SOAL 10 — total 15
        10 => [
            'max' => 15,
            'groups' => [
                ['value' => 5, 'alt' => ['tidak terima', 'tidak diterima']],
                ['value' => 3, 'alt' => ['kuningan', 'lazim']],
                ['value' => 4, 'alt' => ['emas palsu', 'penipuan']],
                ['value' => 3, 'alt' => ['la', 'leader area']],
            ],
        ],
    ];

    return $map[$noSoal] ?? null;
}


// =========================================================
// COCOKKAN JAWABAN DENGAN 1 KELOMPOK KEYWORD
// (kelompok berisi beberapa alternatif "atau")
// =========================================================
function matchDay1Keyword($jawaban, array $alternatives)
{
    foreach ($alternatives as $alt) {
        $alt = trim($alt);
        if ($alt === '') {
            continue;
        }

        $pattern = preg_quote($alt, '/');
        $pattern = preg_replace('/\\\s+/', '\\s+', $pattern);

        if (preg_match('/' . $pattern . '/ui', $jawaban)) {
            return true;
        }
    }

    return false;
}


// =========================================================
// AUTO NILAI DAY 1
// Sumber keyword  : peta tetap day1KeywordMap() untuk Soal 1-10
// Fallback        : soal.kata_kunci & soal.bobot (di luar Soal 1-10)
// =========================================================
function hitungNilaiAutoDay1($jawaban, $kataKunci, $bobot, $noSoal)
{
    $jawaban = trim((string)($jawaban ?? ''));
    $kataKunci = trim((string)($kataKunci ?? ''));
    $bobot = (float)($bobot ?? 0);

    if ($jawaban === '' || $bobot <= 0) {
        return 0;
    }

    $no = (int)preg_replace('/[^0-9]/', '', (string)$noSoal);

    $definisi = day1KeywordMap($no);

    // -----------------------------------------------------
    // SOAL 1-10: mengikuti ketentuan kata kunci tetap
    // -----------------------------------------------------
    if ($definisi !== null) {

        $terpenuhi = 0;
        $skor = 0;

        foreach ($definisi['groups'] as $group) {
            if (matchDay1Keyword($jawaban, $group['alt'])) {
                $terpenuhi++;
                $skor += $group['value'];
            }
        }

        // Aturan "minimal X kelompok = nilai penuh"
        if (
            isset($definisi['min_full']) &&
            $terpenuhi >= $definisi['min_full']['count']
        ) {
            $skor = $definisi['min_full']['total'];
        }

        // Aturan "semua kelompok wajib cocok" (mis. Soal 4:
        // nama PT 1 + nama PT 2 + tanggal harus ada semua).
        // Kalau ada satu saja yang tidak ditemukan, nilai jadi 0.
        if (!empty($definisi['require_all'])) {
            $jumlahKelompok = count($definisi['groups']);
            $skor = ($terpenuhi >= $jumlahKelompok)
                ? ($definisi['max'] ?? $skor)
                : 0;
        }

        // Cap ke nilai maksimal per soal (sesuai ketentuan tabel),
        // terlepas dari total penjumlahan kelompok kata kunci.
        if (isset($definisi['max'])) {
            $skor = min($skor, $definisi['max']);
        }

        $skor = round($skor, 2);

        return min($bobot, $skor);
    }

    // -----------------------------------------------------
    // SOAL DI LUAR 1-10 (FALLBACK):
    // keyword diambil langsung dari soal.kata_kunci.
    // Setiap kelompok keyword yang cocok mendapat bagian
    // yang sama dari bobot soal.
    // -----------------------------------------------------
    if ($kataKunci === '') {
        return 0;
    }

    // Pisahkan kelompok keyword berdasarkan koma, titik koma,
    // atau baris baru. Frasa di dalam satu kelompok tetap utuh.
    $groups = preg_split('/[,;\r\n]+/', $kataKunci);

    $groupsClean = [];
    foreach ($groups as $group) {
        $group = trim($group);
        if ($group !== '') {
            $groupsClean[] = $group;
        }
    }

    if (!$groupsClean) {
        return 0;
    }

    $terpenuhi = 0;
    $uniqueGroups = [];

    foreach ($groupsClean as $group) {
        $key = strtolower(preg_replace('/\s+/', ' ', $group));
        if (isset($uniqueGroups[$key])) {
            continue;
        }
        $uniqueGroups[$key] = true;

        // Kelompok dapat berisi alternatif dengan " / " atau " atau ".
        $alternatif = preg_split('/\s*(?:\/|\bor\b|\batau\b)\s*/iu', $group);
        $cocok = false;

        foreach ($alternatif as $alt) {
            $alt = trim($alt);
            if ($alt === '') {
                continue;
            }

            $pattern = preg_quote($alt, '/');
            $pattern = preg_replace('/\\\s+/', '\\s+', $pattern);

            if (preg_match('/' . $pattern . '/ui', $jawaban)) {
                $cocok = true;
                break;
            }
        }

        if ($cocok) {
            $terpenuhi++;
        }
    }

    $jumlahKelompok = count($uniqueGroups);

    if ($jumlahKelompok <= 0 || $terpenuhi <= 0) {
        return 0;
    }

    $nilai = ($terpenuhi / $jumlahKelompok) * $bobot;

    // Bulatkan ke 0.5 agar konsisten dengan input nilai yang sekarang.
    $nilai = round($nilai * 2) / 2;

    return min($bobot, $nilai);
}


// =========================================================
// FORMAT NOMINAL
// =========================================================

function formatNominal($value)
{
    if ($value === null || $value === '') {
        return '';
    }

    $value = trim((string)$value);

    $clean = preg_replace(
        '/[^0-9\-.,]/',
        '',
        $value
    );

    if (is_numeric($clean)) {

        return number_format(
            (float)$clean,
            0,
            ',',
            '.'
        );
    }

    return $value;
}


// =========================================================
// DECODE DATA PEMBUKUAN
// =========================================================

function decodeDataPembukuan($data)
{
    if (
        $data === null ||
        trim((string)$data) === ''
    ) {
        return [];
    }

    $data = trim((string)$data);


    // Percobaan 1
    $decoded = json_decode(
        $data,
        true
    );

    if (is_array($decoded)) {
        return $decoded;
    }


    // Percobaan 2
    $data2 = stripslashes($data);

    $decoded = json_decode(
        $data2,
        true
    );

    if (is_array($decoded)) {
        return $decoded;
    }


    // Percobaan 3
    $decoded1 = json_decode(
        $data,
        true
    );

    if (is_string($decoded1)) {

        $decoded2 = json_decode(
            $decoded1,
            true
        );

        if (is_array($decoded2)) {
            return $decoded2;
        }
    }


    // Percobaan 4
    $decoded1 = json_decode(
        $data2,
        true
    );

    if (is_string($decoded1)) {

        $decoded2 = json_decode(
            $decoded1,
            true
        );

        if (is_array($decoded2)) {
            return $decoded2;
        }
    }


    return [];
}


// =========================================================
// AMBIL VALUE PEMBUKUAN
// =========================================================

function pbValue($data, $key)
{
    if (!is_array($data)) {
        return '';
    }

    if (!array_key_exists($key, $data)) {
        return '';
    }

    return trim(
        (string)($data[$key] ?? '')
    );
}


// =========================================================
// PARAMETER
// =========================================================

$nip = isset($_GET['nip'])
    ? trim((string)$_GET['nip'])
    : '';

$day_raw = isset($_GET['day'])
    ? trim((string)$_GET['day'])
    : '';


// =========================================================
// NORMALISASI PARAMETER DAY
// =========================================================

$day = str_replace(
    '+',
    ' ',
    $day_raw
);

$day = preg_replace(
    '/\s+/',
    ' ',
    trim($day)
);


// =========================================================
// VALIDASI PARAMETER
// =========================================================

if ($nip === '' || $day === '') {

    echo "
    <div class='koreksi-alert koreksi-alert-danger'>
        <div class='alert-icon'>
            <i class='fa-solid fa-circle-exclamation'></i>
        </div>
        <div>
            <strong>Data tidak lengkap</strong>
            <p>Parameter NIP atau Day tidak ditemukan.</p>
        </div>
    </div>
    ";

    exit;
}


// =========================================================
// NORMALISASI DAY
// =========================================================

$dayNormalized = normalizeDay($day);


// =========================================================
// CEK DAY 5
// =========================================================

$isDay5 = (
    $dayNormalized === 'day 5'
);


// =========================================================
// FOLDER GAMBAR
// =========================================================

$folderGambarSoal = 'uploads/';


// =========================================================
// =========================================================
// MODE DAY 5
// =========================================================
// =========================================================

if ($isDay5) {

    // =====================================================
    // DATA ASPEK DAY 5
    // =====================================================

    $serviceExcellent = [

        'Smiling Voice',

        'Intonasi',

        'Artikulasi',

        'Senyum & Eye Contact',

        'Body Language'

    ];


    $alurTransaksi = [

        'Penyambutan Customer',

        'Menanyakan Kepemilikan',

        'Menanyakan identitas dan memastikan usia',

        'Memastikan memiliki rekening pribadi',

        'Pengecekan Barang',

        'Pembuatan Invoice',

        'Pembuatan surat pernyataan',

        'Penandatanganan Dokumen',

        'Payment',

        'Closing'

    ];


    // =====================================================
    // QUERY DAY 5
    // =====================================================

    $sqlDay5 = "

        SELECT

            s.id AS id_soal,

            s.no_soal,

            s.day,

            s.pertanyaan,

            s.kata_kunci,

            s.gambar,

            jp.id AS id_jawaban,

            jp.id_peserta,

            jp.jawaban,

            jp.skor_auto,

            jp.nilai,

            jp.file_path,

            jp.no_faktur,

            jp.data_pembukuan,

            jp.catatan_koreksi

        FROM soal s

        LEFT JOIN peserta p
            ON p.nip = ?

        LEFT JOIN jawaban_peserta jp
            ON jp.id_soal = s.id
            AND jp.id_peserta = p.id

        WHERE LOWER(TRIM(s.day)) = ?

        ORDER BY

            CAST(

                NULLIF(

                    REGEXP_REPLACE(
                        s.no_soal,
                        '[^0-9]',
                        ''
                    ),

                    ''

                ) AS UNSIGNED

            ) ASC,

            s.id ASC

    ";


    $stmtDay5 = $conn->prepare(
        $sqlDay5
    );


    if (!$stmtDay5) {

        echo "
        <div class='koreksi-alert koreksi-alert-danger'>
            <div class='alert-icon'>
                <i class='fa-solid fa-database'></i>
            </div>
            <div>
                <strong>Query Day 5 gagal diproses.</strong>
                <p>" . h($conn->error) . "</p>
            </div>
        </div>
        ";

        exit;
    }


    $stmtDay5->bind_param(
        "ss",
        $nip,
        $dayNormalized
    );


    if (!$stmtDay5->execute()) {

        echo "
        <div class='koreksi-alert koreksi-alert-danger'>
            <div class='alert-icon'>
                <i class='fa-solid fa-triangle-exclamation'></i>
            </div>
            <div>
                <strong>Gagal mengambil data Day 5.</strong>
                <p>" . h($stmtDay5->error) . "</p>
            </div>
        </div>
        ";

        exit;
    }


    $resultDay5 =
        $stmtDay5->get_result();


    // =====================================================
    // SIMPAN ROW DAY 5
    // =====================================================

    $day5Rows = [];


    while (
        $row =
        $resultDay5->fetch_assoc()
    ) {

        $day5Rows[] = $row;
    }


    // =====================================================
    // DATA NILAI
    // =====================================================

    $nilaiTersimpan = [];

    $catatanTersimpan = [];


    foreach (
        $day5Rows
        as $row
    ) {

        $idSoal =
            (int)(
                $row['id_soal']
                ?? 0
            );


        if ($idSoal <= 0) {
            continue;
        }


        $nilaiTersimpan[$idSoal] =
            (
                isset($row['nilai']) &&
                $row['nilai'] !== null
            )
            ? (float)$row['nilai']
            : 0;


        $catatanTersimpan[$idSoal] =
            $row['catatan_koreksi']
            ?? '';
    }


    // =====================================================
    // CSS DAY 5
    // =====================================================

    ?>

    <style>

    /* =====================================================
       GLOBAL KOREKSI
    ===================================================== */

    .koreksi-wrapper,
    #formDay5 {

        --rei-maroon: #2b1129;
        --rei-maroon-2: #421a40;
        --rei-gold: #d4af37;
        --rei-gold-dark: #a98218;
        --rei-gold-soft: #fff8df;

        --rei-bg: #f5f3f7;
        --rei-card: #ffffff;
        --rei-border: #e7e3ea;

        --rei-text: #242332;
        --rei-muted: #777384;

        font-family:
            'Segoe UI',
            Roboto,
            Arial,
            sans-serif;

        color: var(--rei-text);

        box-sizing: border-box;
    }


    .koreksi-wrapper *,
    #formDay5 * {
        box-sizing: border-box;
    }


    /* =====================================================
       DAY 5 HEADER
    ===================================================== */

    .day5-header {

        position: relative;

        background:
            linear-gradient(
                135deg,
                #241022 0%,
                #421a40 60%,
                #54204e 100%
            );

        color: #fff;

        padding: 24px;

        border-radius: 16px;

        margin-bottom: 18px;

        border:
            1px solid rgba(212,175,55,.75);

        box-shadow:
            0 10px 30px rgba(43,17,41,.15);

        overflow: hidden;
    }


    .day5-header::after {

        content: '';

        position: absolute;

        width: 180px;
        height: 180px;

        right: -70px;
        top: -80px;

        border-radius: 50%;

        border:
            25px solid rgba(212,175,55,.08);
    }


    .day5-header h4 {

        position: relative;

        margin:
            0 0 8px;

        color:
            var(--rei-gold);

        font-weight:
            800;

        font-size:
            20px;

        z-index: 2;
    }


    .day5-header p {

        position: relative;

        margin: 0;

        color:
            rgba(255,255,255,.82);

        font-size:
            13px;

        line-height:
            1.6;

        z-index: 2;
    }


    /* =====================================================
       INFO BOX
    ===================================================== */

    .day5-info {

        display:
            grid;

        grid-template-columns:
            repeat(3, 1fr);

        gap:
            14px;

        margin-bottom:
            20px;
    }


    .day5-info-box {

        background:
            #fff;

        border:
            1px solid var(--rei-border);

        border-radius:
            14px;

        padding:
            16px;

        text-align:
            center;

        box-shadow:
            0 4px 15px rgba(0,0,0,.04);
    }


    .day5-info-box small {

        display:
            block;

        color:
            var(--rei-muted);

        font-size:
            11px;

        font-weight:
            600;

        text-transform:
            uppercase;

        letter-spacing:
            .4px;

        margin-bottom:
            5px;
    }


    .day5-info-box strong {

        font-size:
            24px;

        color:
            var(--rei-maroon);
    }


    .day5-info-box.highlight {

        background:
            linear-gradient(
                135deg,
                #fffdf3,
                #fff7d9
            );

        border-color:
            rgba(212,175,55,.7);
    }


    .day5-info-box.highlight strong {

        color:
            var(--rei-gold-dark);
    }


    /* =====================================================
       SECTION
    ===================================================== */

    .day5-section {

        margin-bottom:
            20px;

        border:
            1px solid var(--rei-border);

        border-radius:
            14px;

        overflow:
            hidden;

        background:
            #fff;

        box-shadow:
            0 5px 18px rgba(0,0,0,.04);
    }


    .day5-section-title {

        background:
            linear-gradient(
                135deg,
                var(--rei-maroon),
                var(--rei-maroon-2)
            );

        color:
            var(--rei-gold);

        padding:
            14px 17px;

        font-weight:
            800;

        font-size:
            14px;

        letter-spacing:
            .3px;
    }


    /* =====================================================
       DAY 5 TABLE
    ===================================================== */

    .day5-table {

        width:
            100%;

        border-collapse:
            collapse;
    }


    .day5-table th {

        background:
            #f7f4f8;

        color:
            var(--rei-maroon);

        font-size:
            11px;

        font-weight:
            800;

        padding:
            11px;

        border:
            1px solid var(--rei-border);

        text-align:
            center;

        text-transform:
            uppercase;
    }


    .day5-table td {

        padding:
            11px;

        border:
            1px solid var(--rei-border);

        vertical-align:
            middle;

        font-size:
            13px;
    }


    .day5-table tbody tr:hover {

        background:
            #fffcf1;
    }


    .day5-table td:first-child {

        width:
            55px;

        text-align:
            center;

        font-weight:
            800;

        color:
            var(--rei-maroon);
    }


    .day5-table td:nth-child(2) {

        font-weight:
            600;
    }


    /* =====================================================
       SELECT NILAI
    ===================================================== */

    .nilai-day5 {

        width:
            80px;

        height:
            42px;

        text-align:
            center;

        font-size:
            16px;

        font-weight:
            800;

        border:
            1.5px solid var(--rei-gold);

        border-radius:
            9px;

        background:
            #fffdf5;

        color:
            var(--rei-maroon);

        cursor:
            pointer;
    }


    .nilai-day5:focus {

        outline:
            none;

        border-color:
            var(--rei-maroon);

        box-shadow:
            0 0 0 3px
            rgba(66,26,64,.10);
    }


    /* =====================================================
       CATATAN
    ===================================================== */

    .catatan-day5 {

        width:
            100%;

        min-height:
            70px;

        resize:
            vertical;

        border:
            1px solid var(--rei-border);

        border-radius:
            9px;

        padding:
            9px 10px;

        font-size:
            12px;

        line-height:
            1.5;

        box-sizing:
            border-box;
    }


    .catatan-day5:focus {

        outline:
            none;

        border-color:
            var(--rei-maroon);

        box-shadow:
            0 0 0 3px
            rgba(66,26,64,.08);
    }


    /* =====================================================
       TOTAL
    ===================================================== */

    .day5-total-box {

        background:
            #fff;

        border:
            1px solid var(--rei-border);

        border-radius:
            14px;

        padding:
            18px;

        margin-top:
            20px;

        box-shadow:
            0 5px 18px rgba(0,0,0,.04);
    }


    .day5-total-row {

        display:
            flex;

        justify-content:
            space-between;

        align-items:
            center;

        padding:
            11px 4px;

        border-bottom:
            1px solid #eee;
    }


    .day5-total-row:last-child {

        border-bottom:
            none;

        margin-top:
            5px;

        padding-top:
            15px;
    }


    .day5-total-row strong {

        font-size:
            15px;

        color:
            var(--rei-maroon);
    }


    .day5-total-final {

        font-size:
            30px !important;

        color:
            var(--rei-gold-dark) !important;
    }


    /* =====================================================
       NOTE
    ===================================================== */

    .day5-note {

        margin-top:
            15px;

        padding:
            13px 15px;

        background:
            #f8f7ff;

        border:
            1px solid #ddd6ff;

        border-radius:
            10px;

        font-size:
            12px;

        line-height:
            1.7;

        color:
            #5a38a5;
    }


    /* =====================================================
       RESPONSIVE DAY 5
    ===================================================== */

    @media (max-width: 768px) {

        .day5-info {

            grid-template-columns:
                1fr;
        }


        .day5-section {

            overflow-x:
                auto;
        }


        .day5-table {

            min-width:
                760px;
        }


        .day5-header {

            padding:
                18px;
        }
    }

    </style>

    <?php


    // =====================================================
    // HEADER HTML
    // =====================================================

    echo "

    <div id='formDay5'>

        <div class='day5-header'>

            <h4>
                <i class='fa-solid fa-user-check'></i>
                &nbsp; PENILAIAN TRAINER - DAY 5
            </h4>

            <p>
                Penilaian dilakukan langsung oleh Trainer
                berdasarkan observasi Service Excellent
                dan Alur Transaksi.
            </p>

        </div>


        <div class='day5-info'>

            <div class='day5-info-box'>

                <small>
                    Total Maksimal
                </small>

                <strong>
                    75
                </strong>

            </div>


            <div class='day5-info-box'>

                <small>
                    Pengali
                </small>

                <strong>
                    × 2
                </strong>

            </div>


            <div class='day5-info-box highlight'>

                <small>
                    Nilai Maksimal
                </small>

                <strong>
                    150
                </strong>

            </div>

        </div>


        <form
            id='formDay5'
            data-nip='" . h($nip) . "'
            data-day='Day 5'
        >
    ";


    // =====================================================
    // SERVICE EXCELLENT
    // =====================================================

    echo "

    <div class='day5-section'>

        <div class='day5-section-title'>

            <i class='fa-solid fa-headset'></i>

            &nbsp; A. SERVICE EXCELLENT

        </div>

        <table class='day5-table'>

            <thead>

                <tr>

                    <th style='width:60px;'>
                        No
                    </th>

                    <th>
                        Aspek Penilaian
                    </th>

                    <th style='width:120px;'>
                        Nilai<br>(1-5)
                    </th>

                    <th style='width:40%;'>
                        Catatan Trainer
                    </th>

                </tr>

            </thead>

            <tbody>
    ";


    foreach (
        $serviceExcellent
        as $index => $aspek
    ) {

        $nomor =
            $index + 1;


        $row =
            $day5Rows[$index]
            ?? null;


        $idSoal =
            $row
            ? (int)(
                $row['id_soal']
                ?? 0
            )
            : 0;


        $idJawaban =
            $row
            ? (int)(
                $row['id_jawaban']
                ?? 0
            )
            : 0;


        $nilai =
            $idSoal > 0
            ? (
                $nilaiTersimpan[$idSoal]
                ?? 0
            )
            : 0;


        $catatan =
            $idSoal > 0
            ? (
                $catatanTersimpan[$idSoal]
                ?? ''
            )
            : '';


        $nilai =
            (
                $nilai >= 1 &&
                $nilai <= 5
            )
            ? (int)$nilai
            : '';


        echo "

        <tr>

            <td>
                {$nomor}
            </td>


            <td>
                " . h($aspek) . "
            </td>


            <td class='text-center'>

                <select
                    class='nilai-day5'
                    name='nilai[{$idSoal}]'
                    data-soal-id='{$idSoal}'
                    data-jawaban-id='{$idJawaban}'
                    onchange='hitungDay5()'
                >

                    <option value=''>-</option>

                    <option value='1' " .
                        ($nilai == 1
                            ? 'selected'
                            : '') .
                    ">
                        1
                    </option>

                    <option value='2' " .
                        ($nilai == 2
                            ? 'selected'
                            : '') .
                    ">
                        2
                    </option>

                    <option value='3' " .
                        ($nilai == 3
                            ? 'selected'
                            : '') .
                    ">
                        3
                    </option>

                    <option value='4' " .
                        ($nilai == 4
                            ? 'selected'
                            : '') .
                    ">
                        4
                    </option>

                    <option value='5' " .
                        ($nilai == 5
                            ? 'selected'
                            : '') .
                    ">
                        5
                    </option>

                </select>

            </td>


            <td>

                <textarea
                    class='catatan-day5'
                    name='catatan[{$idSoal}]'
                    data-soal-id='{$idSoal}'
                    placeholder='Catatan Trainer...'
                >" .
                    h($catatan) .
                "</textarea>

            </td>

        </tr>

        ";
    }


    echo "

            </tbody>

        </table>

    </div>
    ";


    // =====================================================
    // ALUR TRANSAKSI
    // =====================================================

    echo "

    <div class='day5-section'>

        <div class='day5-section-title'>

            <i class='fa-solid fa-route'></i>

            &nbsp; B. ALUR TRANSAKSI

        </div>

        <table class='day5-table'>

            <thead>

                <tr>

                    <th style='width:60px;'>
                        No
                    </th>

                    <th>
                        Aspek Penilaian
                    </th>

                    <th style='width:120px;'>
                        Nilai<br>(1-5)
                    </th>

                    <th style='width:40%;'>
                        Catatan Trainer
                    </th>

                </tr>

            </thead>

            <tbody>
    ";


    foreach (
        $alurTransaksi
        as $index => $aspek
    ) {

        $arrayIndex =
            $index + 5;


        $nomor =
            $index + 1;


        $row =
            $day5Rows[$arrayIndex]
            ?? null;


        $idSoal =
            $row
            ? (int)(
                $row['id_soal']
                ?? 0
            )
            : 0;


        $idJawaban =
            $row
            ? (int)(
                $row['id_jawaban']
                ?? 0
            )
            : 0;


        $nilai =
            $idSoal > 0
            ? (
                $nilaiTersimpan[$idSoal]
                ?? 0
            )
            : 0;


        $catatan =
            $idSoal > 0
            ? (
                $catatanTersimpan[$idSoal]
                ?? ''
            )
            : '';


        $nilai =
            (
                $nilai >= 1 &&
                $nilai <= 5
            )
            ? (int)$nilai
            : '';


        echo "

        <tr>

            <td>
                {$nomor}
            </td>


            <td>
                " . h($aspek) . "
            </td>


            <td class='text-center'>

                <select
                    class='nilai-day5'
                    name='nilai[{$idSoal}]'
                    data-soal-id='{$idSoal}'
                    data-jawaban-id='{$idJawaban}'
                    onchange='hitungDay5()'
                >

                    <option value=''>-</option>

                    <option value='1' " .
                        ($nilai == 1
                            ? 'selected'
                            : '') .
                    ">
                        1
                    </option>

                    <option value='2' " .
                        ($nilai == 2
                            ? 'selected'
                            : '') .
                    ">
                        2
                    </option>

                    <option value='3' " .
                        ($nilai == 3
                            ? 'selected'
                            : '') .
                    ">
                        3
                    </option>

                    <option value='4' " .
                        ($nilai == 4
                            ? 'selected'
                            : '') .
                    ">
                        4
                    </option>

                    <option value='5' " .
                        ($nilai == 5
                            ? 'selected'
                            : '') .
                    ">
                        5
                    </option>

                </select>

            </td>


            <td>

                <textarea
                    class='catatan-day5'
                    name='catatan[{$idSoal}]'
                    data-soal-id='{$idSoal}'
                    placeholder='Catatan Trainer...'
                >" .
                    h($catatan) .
                "</textarea>

            </td>

        </tr>

        ";
    }


    echo "

            </tbody>

        </table>

    </div>


    <div class='day5-total-box'>

        <div class='day5-total-row'>

            <span>
                Total Service Excellent
            </span>

            <strong id='totalService'>
                0 / 25
            </strong>

        </div>


        <div class='day5-total-row'>

            <span>
                Total Alur Transaksi
            </span>

            <strong id='totalAlur'>
                0 / 50
            </strong>

        </div>


        <div class='day5-total-row'>

            <span>
                TOTAL NILAI
            </span>

            <strong id='totalNilai'>
                0 / 75
            </strong>

        </div>


        <div class='day5-total-row'>

            <span>
                <strong>
                    NILAI AKHIR
                </strong>
            </span>

            <strong
                id='nilaiAkhir'
                class='day5-total-final'
            >
                0
            </strong>

        </div>

    </div>


    <div class='day5-note'>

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

    </div>


        </form>

    </div>

    ";


    ?>

    <script>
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

    function hitungDay5()
    {
        const form =
            document.getElementById('formDay5');

        if (!form) {
            return;
        }


        const inputs =
            form.querySelectorAll(
                '.nilai-day5'
            );


        let totalService = 0;

        let totalAlur = 0;


        inputs.forEach(
            function(input, index)
            {

                const value =
                    parseInt(
                        input.value,
                        10
                    ) || 0;


                if (index < 5) {

                    totalService += value;

                } else {

                    totalAlur += value;

                }

            }
        );


        const totalNilai =
            totalService +
            totalAlur;


        const nilaiAkhir =
            totalNilai * 2;


        const elService =
            document.getElementById(
                'totalService'
            );


        const elAlur =
            document.getElementById(
                'totalAlur'
            );


        const elTotal =
            document.getElementById(
                'totalNilai'
            );


        const elAkhir =
            document.getElementById(
                'nilaiAkhir'
            );


        if (elService) {

            elService.textContent =
                totalService +
                ' / 25';

        }


        if (elAlur) {

            elAlur.textContent =
                totalAlur +
                ' / 50';

        }


        if (elTotal) {

            elTotal.textContent =
                totalNilai +
                ' / 75';

        }


        if (elAkhir) {

            elAkhir.textContent =
                nilaiAkhir;

        }
    }


    hitungDay5();

    </script>

    <?php

    exit;
}


// =========================================================
// =========================================================
// MODE DAY 1-4
// =========================================================
// =========================================================


// =========================================================
// QUERY DAY 1-4
// =========================================================

$sql = "

    SELECT

        jp.id,
        jp.id_peserta,
        jp.id_soal,

        jp.jawaban,
        jp.skor_auto,
        jp.nilai,
        jp.file_path,
        jp.no_faktur,
        jp.data_pembukuan,
        jp.catatan_koreksi,

        s.no_soal,
        s.day,
        s.pertanyaan,
        s.kata_kunci,
        s.bobot,
        s.gambar

    FROM jawaban_peserta jp

    INNER JOIN soal s
        ON jp.id_soal = s.id

    INNER JOIN peserta p
        ON jp.id_peserta = p.id

    WHERE p.nip = ?

      AND LOWER(TRIM(s.day)) = ?

    ORDER BY

        CAST(

            NULLIF(

                REGEXP_REPLACE(
                    s.no_soal,
                    '[^0-9]',
                    ''
                ),

                ''

            ) AS UNSIGNED

        ) ASC,

        s.id ASC

";


$stmt =
    $conn->prepare(
        $sql
    );


if (!$stmt) {

    echo "

    <div class='koreksi-alert koreksi-alert-danger'>

        <div class='alert-icon'>
            <i class='fa-solid fa-database'></i>
        </div>

        <div>

            <strong>
                Query gagal diproses.
            </strong>

            <p>
                " . h($conn->error) . "
            </p>

        </div>

    </div>

    ";

    exit;
}


$stmt->bind_param(
    "ss",
    $nip,
    $dayNormalized
);


if (!$stmt->execute()) {

    echo "

    <div class='koreksi-alert koreksi-alert-danger'>

        <div class='alert-icon'>
            <i class='fa-solid fa-triangle-exclamation'></i>
        </div>

        <div>

            <strong>
                Gagal mengambil data.
            </strong>

            <p>
                " . h($stmt->error) . "
            </p>

        </div>

    </div>

    ";

    exit;
}


$query =
    $stmt->get_result();


// =========================================================
// HITUNG TOTAL DATA
// =========================================================

$totalData =
    $query->num_rows;


// =========================================================
// CSS DAY 1-4
// =========================================================

?>

<style>

/* =========================================================
   ROOT
========================================================= */

.koreksi-wrapper {

    --rei-bg: #f5f3f7;

    --rei-card: #ffffff;

    --rei-maroon: #230b20;

    --rei-maroon-2: #421a40;

    --rei-gold: #d4af37;

    --rei-gold-dark: #9d7810;

    --rei-gold-soft: #fff8df;

    --rei-text: #242332;

    --rei-muted: #777384;

    --rei-border: #e5e1e8;

    --rei-success: #16805c;

    --rei-danger: #c0392b;

    --rei-warning: #b7791f;

    width: 100%;

    font-family:
        'Segoe UI',
        Roboto,
        Arial,
        sans-serif;

    color:
        var(--rei-text);

    box-sizing:
        border-box;
}


.koreksi-wrapper *,
.koreksi-wrapper *::before,
.koreksi-wrapper *::after {

    box-sizing:
        border-box;
}


/* =========================================================
   HEADER
========================================================= */

.koreksi-page-header {

    position: relative;

    display: flex;

    justify-content:
        space-between;

    align-items:
        center;

    gap:
        20px;

    background:
        linear-gradient(
            135deg,
            #230b20 0%,
            #35132f 55%,
            #4a1c45 100%
        );

    color:
        #fff;

    border:
        1px solid rgba(
            212,
            175,
            55,
            .7
        );

    border-radius:
        16px;

    padding:
        20px 22px;

    margin-bottom:
        18px;

    box-shadow:
        0 10px 30px rgba(
            35,
            11,
            32,
            .14
        );

    overflow:
        hidden;
}


.koreksi-page-header::after {

    content: '';

    position:
        absolute;

    width:
        210px;

    height:
        210px;

    right:
        -90px;

    top:
        -100px;

    border:
        28px solid rgba(
            212,
            175,
            55,
            .08
        );

    border-radius:
        50%;

    pointer-events:
        none;
}


.koreksi-header-left {

    position:
        relative;

    z-index:
        2;
}


.koreksi-header-title {

    margin:
        0 0 5px;

    color:
        var(--rei-gold);

    font-size:
        20px;

    font-weight:
        800;

    letter-spacing:
        .2px;
}


.koreksi-header-subtitle {

    margin:
        0;

    color:
        rgba(
            255,
            255,
            255,
            .75
        );

    font-size:
        12px;

    line-height:
        1.5;
}


.koreksi-header-right {

    position:
        relative;

    z-index:
        2;

    display:
        flex;

    align-items:
        center;

    gap:
        8px;

    flex-wrap:
        wrap;

    justify-content:
        flex-end;
}


.koreksi-header-badge {

    display:
        inline-flex;

    align-items:
        center;

    gap:
        7px;

    padding:
        9px 13px;

    background:
        rgba(
            255,
            255,
            255,
            .08
        );

    border:
        1px solid rgba(
            212,
            175,
            55,
            .45
        );

    border-radius:
        999px;

    color:
        #fff;

    font-size:
        12px;

    font-weight:
        700;
}


.koreksi-header-badge i {

    color:
        var(--rei-gold);
}


/* =========================================================
   INFO SUMMARY
========================================================= */

.koreksi-summary {

    display:
        grid;

    grid-template-columns:
        repeat(
            3,
            1fr
        );

    gap:
        12px;

    margin-bottom:
        18px;
}


.koreksi-summary-card {

    display:
        flex;

    align-items:
        center;

    gap:
        13px;

    background:
        #fff;

    border:
        1px solid var(--rei-border);

    border-radius:
        13px;

    padding:
        14px 16px;

    box-shadow:
        0 4px 16px rgba(
            0,
            0,
            0,
            .035
        );
}


.koreksi-summary-icon {

    width:
        42px;

    height:
        42px;

    min-width:
        42px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border-radius:
        11px;

    background:
        var(--rei-gold-soft);

    color:
        var(--rei-gold-dark);

    font-size:
        17px;
}


.koreksi-summary-content small {

    display:
        block;

    color:
        var(--rei-muted);

    font-size:
        10px;

    font-weight:
        700;

    text-transform:
        uppercase;

    letter-spacing:
        .4px;

    margin-bottom:
        3px;
}


.koreksi-summary-content strong {

    display:
        block;

    color:
        var(--rei-maroon);

    font-size:
        16px;

    font-weight:
        800;
}


/* =========================================================
   ALERT
========================================================= */

.koreksi-alert {

    display:
        flex;

    align-items:
        flex-start;

    gap:
        12px;

    padding:
        14px 16px;

    border-radius:
        12px;

    margin-bottom:
        15px;

    font-size:
        13px;
}


.koreksi-alert p {

    margin:
        4px 0 0;

    line-height:
        1.5;
}


.koreksi-alert-danger {

    background:
        #fff3f1;

    border:
        1px solid #f2c3bd;

    color:
        #8e2e24;
}


.alert-icon {

    font-size:
        18px;
}


/* =========================================================
   TABLE CONTAINER
========================================================= */

.koreksi-table-container {

    background:
        #fff;

    border:
        1px solid var(--rei-border);

    border-radius:
        15px;

    box-shadow:
        0 7px 25px rgba(
            0,
            0,
            0,
            .045
        );

    overflow:
        hidden;
}


.koreksi-table-scroll {

    width:
        100%;

    overflow-x:
        auto;
}


/* =========================================================
   TABLE
========================================================= */

.koreksi-table {

    width:
        100%;

    border-collapse:
        separate;

    border-spacing:
        0;

    min-width:
        1000px;
}


.koreksi-table thead th {

    position:
        sticky;

    top:
        0;

    z-index:
        5;

    background:
        linear-gradient(
            135deg,
            var(--rei-maroon),
            var(--rei-maroon-2)
        );

    color:
        var(--rei-gold);

    padding:
        13px 11px;

    border:
        none;

    border-right:
        1px solid rgba(
            255,
            255,
            255,
            .08
        );

    font-size:
        10px;

    font-weight:
        800;

    text-align:
        center;

    text-transform:
        uppercase;

    letter-spacing:
        .45px;
}


.koreksi-table thead th:last-child {

    border-right:
        none;
}


.koreksi-table tbody td {

    border-bottom:
        1px solid #eeeaf0;

    border-right:
        1px solid #eeeaf0;

    padding:
        13px 12px;

    vertical-align:
        top;

    background:
        #fff;
}


.koreksi-table tbody tr:last-child td {

    border-bottom:
        none;
}


.koreksi-table tbody td:last-child {

    border-right:
        none;
}


.koreksi-table tbody tr:hover td {

    background:
        #fffcf3;
}


/* =========================================================
   NOMOR
========================================================= */

.soal-number {

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    width:
        34px;

    height:
        34px;

    margin:
        auto;

    border-radius:
        10px;

    background:
        #f4edf4;

    color:
        var(--rei-maroon);

    font-weight:
        800;

    font-size:
        12px;
}


/* =========================================================
   PERTANYAAN
========================================================= */

.pertanyaan-box {

    min-width:
        260px;

    max-width:
        420px;
}


.pertanyaan-label {

    display:
        inline-flex;

    align-items:
        center;

    gap:
        5px;

    margin-bottom:
        7px;

    color:
        var(--rei-maroon);

    font-size:
        10px;

    font-weight:
        800;

    text-transform:
        uppercase;

    letter-spacing:
        .35px;
}


.pertanyaan-text {

    color:
        #292735;

    font-size:
        13px;

    line-height:
        1.65;

    font-weight:
        600;

    white-space:
        normal;
}


/* =========================================================
   GAMBAR SOAL
========================================================= */

.soal-image {

    display:
        block;

    max-width:
        145px;

    max-height:
        110px;

    object-fit:
        contain;

    margin-top:
        10px;

    padding:
        4px;

    background:
        #fff;

    border:
        1px solid #ddd7df;

    border-radius:
        9px;

    cursor:
        zoom-in;

    transition:
        .2s ease;
}


.soal-image:hover {

    transform:
        scale(1.03);

    box-shadow:
        0 5px 15px rgba(
            0,
            0,
            0,
            .1
        );
}


/* =========================================================
   KATA KUNCI
========================================================= */

.keyword-wrapper {

    min-width:
        130px;
}


.keyword-chip {

    display:
        inline-block;

    padding:
        6px 9px;

    margin:
        2px;

    border-radius:
        999px;

    background:
        #f7f0d8;

    border:
        1px solid #ead899;

    color:
        #7d6010;

    font-size:
        10px;

    line-height:
        1.4;

    font-weight:
        700;
}


.keyword-empty {

    color:
        #aaa4ae;

    font-size:
        11px;

    font-style:
        italic;
}


/* =========================================================
   JAWABAN
========================================================= */

.jawaban-wrapper {

    min-width:
        320px;

    max-width:
        650px;
}


.jawaban-label {

    display:
        flex;

    align-items:
        center;

    gap:
        6px;

    margin-bottom:
        7px;

    color:
        var(--rei-muted);

    font-size:
        10px;

    font-weight:
        800;

    text-transform:
        uppercase;

    letter-spacing:
        .35px;
}


.jawaban-textarea {

    width:
        100%;

    min-height:
        115px;

    resize:
        vertical;

    background:
        #f9f8fa !important;

    border:
        1px solid #e1dde4 !important;

    border-radius:
        10px !important;

    padding:
        11px 12px !important;

    color:
        #30303a !important;

    font-size:
        12px !important;

    line-height:
        1.6 !important;

    box-shadow:
        none !important;
}


.jawaban-textarea:focus {

    border-color:
        var(--rei-gold) !important;

    box-shadow:
        0 0 0 3px
        rgba(
            212,
            175,
            55,
            .12
        ) !important;
}


/* =========================================================
   FAKTUR
========================================================= */

.no-faktur-box {

    display:
        inline-flex;

    align-items:
        center;

    gap:
        6px;

    margin-top:
        8px;

    padding:
        7px 10px;

    background:
        #f5f1f6;

    border:
        1px solid #e1d9e2;

    border-radius:
        7px;

    color:
        var(--rei-maroon);

    font-size:
        11px;
}


.no-faktur-box strong {

    font-weight:
        800;
}


/* =========================================================
   FILE
========================================================= */

.file-action {

    display:
        inline-flex;

    align-items:
        center;

    gap:
        7px;

    margin-top:
        9px;

    padding:
        8px 11px;

    border-radius:
        8px;

    background:
        #fff;

    border:
        1px solid #cfc6d3;

    color:
        var(--rei-maroon);

    text-decoration:
        none;

    font-size:
        11px;

    font-weight:
        700;

    transition:
        .2s ease;
}


.file-action:hover {

    color:
        var(--rei-maroon);

    border-color:
        var(--rei-gold);

    background:
        var(--rei-gold-soft);

    text-decoration:
        none;
}


/* =========================================================
   NILAI
========================================================= */

.nilai-wrapper {

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    min-width:
        100px;
}


.nilai-input {

    width:
        82px !important;

    height:
        48px !important;

    border:
        2px solid var(--rei-gold) !important;

    border-radius:
        11px !important;

    background:
        #fffdf5 !important;

    color:
        var(--rei-maroon) !important;

    font-size:
        20px !important;

    font-weight:
        900 !important;

    text-align:
        center;

    padding:
        4px !important;

    box-shadow:
        0 3px 10px
        rgba(
            212,
            175,
            55,
            .10
        ) !important;

    transition:
        .2s ease;
}


.nilai-input:focus {

    outline:
        none !important;

    border-color:
        var(--rei-maroon) !important;

    background:
        #fff !important;

    box-shadow:
        0 0 0 4px
        rgba(
            66,
            26,
            64,
            .09
        ) !important;
}


/* =========================================================
   PEMBUKUAN
========================================================= */

.pembukuan-card {

    min-width:
        850px;

    padding:
        3px;
}


.wrapper-pembukuan {

    width:
        100%;

    overflow-x:
        auto;

    border:
        1px solid #e2dce5;

    border-radius:
        11px;

    background:
        #fff;
}


.table-pembukuan {

    width:
        100%;

    border-collapse:
        collapse;

    min-width:
        820px;
}


.table-pembukuan th,
.table-pembukuan td {

    border:
        1px solid #e3dfe4;

    padding:
        9px 8px;

    font-size:
        11px;

    vertical-align:
        middle;
}


.table-pembukuan .header-ungu th {

    background:
        linear-gradient(
            135deg,
            var(--rei-maroon),
            var(--rei-maroon-2)
        );

    color:
        var(--rei-gold);

    text-align:
        center;

    font-size:
        10px;

    font-weight:
        800;

    letter-spacing:
        .3px;
}


.table-pembukuan .header-sub th {

    background:
        #f5f1f6;

    color:
        var(--rei-maroon);

    text-align:
        center;

    font-size:
        9px;

    font-weight:
        800;

    text-transform:
        uppercase;
}


.table-pembukuan td {

    background:
        #fff;
}


.pb-data {

    min-height:
        34px;

    display:
        flex;

    align-items:
        center;

    padding:
        7px 8px;

    background:
        #faf9fb;

    border:
        1px solid #eee9ef;

    border-radius:
        6px;

    color:
        #38333c;

    line-height:
        1.4;
}


.pb-number {

    justify-content:
        flex-end;

    text-align:
        right;

    font-weight:
        700;

    color:
        var(--rei-maroon);
}


.pb-empty {

    color:
        #aaa4ae;

    font-style:
        italic;
}


.pembukuan-empty {

    display:
        flex;

    align-items:
        flex-start;

    gap:
        10px;

    padding:
        15px;

    background:
        #fffaf0;

    border:
        1px dashed #e5c96c;

    border-radius:
        10px;

    color:
        #765900;

    font-size:
        12px;

    line-height:
        1.6;
}


.pembukuan-empty::before {

    content:
        '⚠';

    font-size:
        18px;
}


/* =========================================================
   EMPTY DATA
========================================================= */

.koreksi-empty {

    text-align:
        center;

    padding:
        35px 20px;

    color:
        var(--rei-muted);
}


.koreksi-empty-icon {

    width:
        54px;

    height:
        54px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    margin:
        0 auto 12px;

    border-radius:
        50%;

    background:
        #f4edf4;

    color:
        var(--rei-maroon);

    font-size:
        22px;
}


.koreksi-empty strong {

    display:
        block;

    color:
        var(--rei-maroon);

    margin-bottom:
        4px;
}


.koreksi-empty span {

    font-size:
        12px;
}


/* =========================================================
   TABLE FOOTER
========================================================= */

.koreksi-table-footer {

    display:
        flex;

    justify-content:
        space-between;

    align-items:
        center;

    gap:
        15px;

    padding:
        12px 15px;

    background:
        #faf9fb;

    border-top:
        1px solid var(--rei-border);

    color:
        var(--rei-muted);

    font-size:
        11px;
}


.koreksi-table-footer strong {

    color:
        var(--rei-maroon);
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 900px) {

    .koreksi-summary {

        grid-template-columns:
            1fr;
    }


    .koreksi-page-header {

        align-items:
            flex-start;

        flex-direction:
            column;
    }


    .koreksi-header-right {

        justify-content:
            flex-start;
    }
}


@media (max-width: 600px) {

    .koreksi-page-header {

        padding:
            17px;
    }


    .koreksi-header-title {

        font-size:
            17px;
    }


    .koreksi-header-badge {

        font-size:
            10px;
    }


    .koreksi-table-footer {

        align-items:
            flex-start;

        flex-direction:
            column;
    }
}

</style>

<?php


// =========================================================
// HEADER
// =========================================================

echo "

<div class='koreksi-wrapper'>

    <div class='koreksi-page-header'>

        <div class='koreksi-header-left'>

            <h3 class='koreksi-header-title'>

                <i class='fa-solid fa-clipboard-check'></i>

                &nbsp; KOREKSI JAWABAN PESERTA

            </h3>

            <p class='koreksi-header-subtitle'>

                Periksa jawaban peserta dan tentukan nilai
                sesuai hasil koreksi trainer.

            </p>

        </div>


        <div class='koreksi-header-right'>

            <div class='koreksi-header-badge'>

                <i class='fa-solid fa-calendar-days'></i>

                " . h($day) . "

            </div>


            <div class='koreksi-header-badge'>

                <i class='fa-solid fa-id-card'></i>

                NIP: " . h($nip) . "

            </div>

        </div>

    </div>


    <div class='koreksi-summary'>

        <div class='koreksi-summary-card'>

            <div class='koreksi-summary-icon'>

                <i class='fa-solid fa-list-check'></i>

            </div>

            <div class='koreksi-summary-content'>

                <small>
                    Total Soal
                </small>

                <strong>
                    {$totalData} Soal
                </strong>

            </div>

        </div>


        <div class='koreksi-summary-card'>

            <div class='koreksi-summary-icon'>

                <i class='fa-solid fa-user-pen'></i>

            </div>

            <div class='koreksi-summary-content'>

                <small>
                    Peserta
                </small>

                <strong>
                    " . h($nip) . "
                </strong>

            </div>

        </div>


        <div class='koreksi-summary-card'>

            <div class='koreksi-summary-icon'>

                <i class='fa-solid fa-star'></i>

            </div>

            <div class='koreksi-summary-content'>

                <small>
                    Status
                </small>

                <strong>
                    Siap Dikoreksi
                </strong>

            </div>

        </div>

    </div>


    <form id='formKoreksi'>

        <div class='koreksi-table-container'>

            <div class='koreksi-table-scroll'>

                <table class='koreksi-table'>

                    <thead>

                        <tr>

                            <th style='width:70px;'>
                                No
                            </th>

                            <th style='width:28%;'>
                                Pertanyaan
                            </th>

                            <th style='width:14%;'>
                                Kata Kunci
                            </th>

                            <th style='width:40%;'>
                                Jawaban Peserta
                            </th>

                            <th style='width:110px;'>
                                Nilai
                            </th>

                        </tr>

                    </thead>

                    <tbody>

";


// =========================================================
// TIDAK ADA DATA
// =========================================================

if ($totalData === 0) {

    echo "

        <tr>

            <td colspan='5'>

                <div class='koreksi-empty'>

                    <div class='koreksi-empty-icon'>

                        <i class='fa-solid fa-inbox'></i>

                    </div>

                    <strong>
                        Belum Ada Jawaban
                    </strong>

                    <span>
                        Tidak ditemukan jawaban peserta untuk
                        " . h($day) . ".
                    </span>

                </div>

            </td>

        </tr>

    ";

}


// =========================================================
// LOOP DATA
// =========================================================

while (
    $row =
    $query->fetch_assoc()
) {

    // =====================================================
    // NORMALISASI DAY - HARUS DIBUAT SEBELUM DIPAKAI
    // =====================================================
    $day_soal = trim(
        (string)(
            $row['day']
            ?? ''
        )
    );

    $day_normalized = normalizeDay($day_soal);

    // =====================================================
    // ID
    // =====================================================

    $id =
        (int)(
            $row['id']
            ?? 0
        );


    // =====================================================
    // DATA DASAR
    // =====================================================

    $no_soal_raw =
        trim(
            (string)(
                $row['no_soal']
                ?? ''
            )
        );


    $day_soal =
        trim(
            (string)(
                $row['day']
                ?? ''
            )
        );


    $pertanyaan_raw =
        (string)(
            $row['pertanyaan']
            ?? ''
        );


    $kata_kunci_raw =
        (string)(
            $row['kata_kunci']
            ?? ''
        );


    $bobot_raw =
        $row['bobot']
        ?? 0;


    $jawaban_raw =
        (string)(
            $row['jawaban']
            ?? ''
        );


    $gambar_raw =
        trim(
            (string)(
                $row['gambar']
                ?? ''
            )
        );


    $file_path =
        trim(
            (string)(
                $row['file_path']
                ?? ''
            )
        );


    $no_faktur =
        trim(
            (string)(
                $row['no_faktur']
                ?? ''
            )
        );


    // =====================================================
    // NILAI AUTO DAY 1
    // =====================================================
    // Day 1 dihitung dari jawaban peserta, keyword dan bobot
    // yang semuanya berasal dari tabel soal.
    if ($day_normalized === 'day 1') {

        $nilai_raw = hitungNilaiAutoDay1(
            $jawaban_raw,
            $kata_kunci_raw,
            $bobot_raw,
            $no_soal_raw
        );

    } else {

        $nilai_raw =
            $row['nilai']
            ?? 0;
    }


    // =====================================================
    // ESCAPE
    // =====================================================

    $no_soal =
        h($no_soal_raw);


    $pertanyaan =
        h($pertanyaan_raw);


    $kata_kunci =
        h($kata_kunci_raw);


    $jawaban =
        h($jawaban_raw);


    // =====================================================
    // NILAI
    // =====================================================

    if (
        $nilai_raw === null ||
        $nilai_raw === ''
    ) {

        $nilai =
            '0';

    } else {

        $nilai =
            number_format(
                (float)$nilai_raw,
                2,
                '.',
                ''
            );


        $nilai =
            rtrim(
                rtrim(
                    $nilai,
                    '0'
                ),
                '.'
            );


        if ($nilai === '') {
            $nilai = '0';
        }
    }


    $nilai =
        h($nilai);


    // =====================================================
    // NOMOR SOAL
    // =====================================================

    $no_soal_normalized =
        preg_replace(
            '/[^0-9]/',
            '',
            $no_soal_raw
        );


    // =====================================================
    // DAY 4 SOAL 3 & 4
    // =====================================================

    $is_soal_pembukuan = (

        $day_normalized === 'day 4'

        &&

        in_array(
            $no_soal_normalized,
            ['3', '4'],
            true
        )

    );


    // =====================================================
    // DATA PEMBUKUAN
    // =====================================================

    $data_pb_raw =
        $row['data_pembukuan']
        ?? '';


    $d =
        decodeDataPembukuan(
            $data_pb_raw
        );


    // =====================================================
    // PEMBUKUAN
    // =====================================================

    if ($is_soal_pembukuan) {

        $ket_debit =
            h(
                pbValue(
                    $d,
                    'ket_debit'
                )
            );


        $no_debit =
            h(
                pbValue(
                    $d,
                    'no_debit'
                )
            );


        $nom_debit =
            h(
                formatNominal(
                    pbValue(
                        $d,
                        'nom_debit'
                    )
                )
            );


        $tot_debit =
            h(
                formatNominal(
                    pbValue(
                        $d,
                        'tot_debit'
                    )
                )
            );


        $ket_kredit =
            h(
                pbValue(
                    $d,
                    'ket_kredit'
                )
            );


        $no_kredit =
            h(
                pbValue(
                    $d,
                    'no_kredit'
                )
            );


        $nom_kredit =
            h(
                formatNominal(
                    pbValue(
                        $d,
                        'nom_kredit'
                    )
                )
            );


        $tot_kredit =
            h(
                formatNominal(
                    pbValue(
                        $d,
                        'tot_kredit'
                    )
                )
            );


        // =================================================
        // CEK ADA DATA
        // =================================================

        $adaDataPembukuan =
            false;


        foreach (

            [
                $ket_debit,
                $no_debit,
                $nom_debit,
                $tot_debit,
                $ket_kredit,
                $no_kredit,
                $nom_kredit,
                $tot_kredit
            ]

            as $item

        ) {

            if (
                trim(
                    strip_tags($item)
                ) !== ''
            ) {

                $adaDataPembukuan =
                    true;

                break;
            }
        }


        // =================================================
        // BELUM ADA DATA
        // =================================================

        if (!$adaDataPembukuan) {

            $tampilanJawaban = "

            <div class='pembukuan-empty'>

                <div>

                    <strong>
                        Data Pembukuan Belum Tersedia
                    </strong>

                    <br>

                    Peserta belum mengisi tabel pembukuan
                    atau data pembukuan belum tersimpan
                    pada database.

                </div>

            </div>

            ";

        } else {

            // =============================================
            // DEFAULT
            // =============================================

            $ket_debit =
                $ket_debit !== ''
                ? $ket_debit
                : "<span class='pb-empty'>-</span>";


            $no_debit =
                $no_debit !== ''
                ? $no_debit
                : "<span class='pb-empty'>-</span>";


            $nom_debit =
                $nom_debit !== ''
                ? $nom_debit
                : "<span class='pb-empty'>-</span>";


            $tot_debit =
                $tot_debit !== ''
                ? $tot_debit
                : "<span class='pb-empty'>-</span>";


            $ket_kredit =
                $ket_kredit !== ''
                ? $ket_kredit
                : "<span class='pb-empty'>-</span>";


            $no_kredit =
                $no_kredit !== ''
                ? $no_kredit
                : "<span class='pb-empty'>-</span>";


            $nom_kredit =
                $nom_kredit !== ''
                ? $nom_kredit
                : "<span class='pb-empty'>-</span>";


            $tot_kredit =
                $tot_kredit !== ''
                ? $tot_kredit
                : "<span class='pb-empty'>-</span>";


            // =============================================
            // TABLE PEMBUKUAN
            // =============================================

            $tampilanJawaban = "

            <div class='pembukuan-card'>

                <div class='wrapper-pembukuan'>

                    <table class='table-pembukuan'>

                        <thead>

                            <tr class='header-ungu'>

                                <th colspan='4'>

                                    <i class='fa-solid fa-arrow-down'></i>

                                    &nbsp; PEMASUKAN / DEBIT

                                </th>

                                <th colspan='4'>

                                    <i class='fa-solid fa-arrow-up'></i>

                                    &nbsp; PENGELUARAN / KREDIT

                                </th>

                            </tr>


                            <tr class='header-sub'>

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
                                    <div class='pb-data'>
                                        {$ket_debit}
                                    </div>
                                </td>


                                <td>
                                    <div class='pb-data'>
                                        {$no_debit}
                                    </div>
                                </td>


                                <td>
                                    <div class='pb-data pb-number'>
                                        {$nom_debit}
                                    </div>
                                </td>


                                <td>
                                    <div class='pb-data pb-number'>
                                        {$tot_debit}
                                    </div>
                                </td>


                                <td>
                                    <div class='pb-data'>
                                        {$ket_kredit}
                                    </div>
                                </td>


                                <td>
                                    <div class='pb-data'>
                                        {$no_kredit}
                                    </div>
                                </td>


                                <td>
                                    <div class='pb-data pb-number'>
                                        {$nom_kredit}
                                    </div>
                                </td>


                                <td>
                                    <div class='pb-data pb-number'>
                                        {$tot_kredit}
                                    </div>
                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

            ";
        }

    } else {

        // =================================================
        // JAWABAN NORMAL
        // =================================================

        $tampilanJawaban = "

        <div class='jawaban-wrapper'>

            <div class='jawaban-label'>

                <i class='fa-solid fa-user-pen'></i>

                Jawaban Peserta

            </div>


            <textarea
                class='form-control jawaban-textarea'
                name='jawaban[{$id}]'
                readonly
            >{$jawaban}</textarea>

        </div>

        ";


        // =================================================
        // NO FAKTUR
        // =================================================

        if ($no_faktur !== '') {

            $tampilanJawaban .= "

            <div class='no-faktur-box'>

                <i class='fa-solid fa-receipt'></i>

                <strong>
                    No Faktur:
                </strong>

                " .
                h($no_faktur)
                . "

            </div>

            ";
        }


        // =================================================
        // FILE
        // =================================================

        if ($file_path !== '') {

            $file_url =
                $file_path;


            if (
                !preg_match(
                    '/^(https?:\/\/|\/)/i',
                    $file_url
                )
            ) {

                if (

                    strpos(
                        $file_url,
                        'uploads/'
                    ) !== 0

                    &&

                    strpos(
                        $file_url,
                        'uploads_all/'
                    ) !== 0

                ) {

                    $file_url =
                        'uploads_all/' .
                        ltrim(
                            $file_url,
                            '/'
                        );
                }
            }


            $file_url =
                h($file_url);


            $ext =
                strtolower(
                    pathinfo(
                        $file_path,
                        PATHINFO_EXTENSION
                    )
                );


            $icon =
                'fa-solid fa-file';


            if ($ext === 'pdf') {

                $icon =
                    'fa-solid fa-file-pdf';

            } elseif (

                in_array(
                    $ext,
                    [
                        'xlsx',
                        'xls',
                        'csv'
                    ],
                    true
                )

            ) {

                $icon =
                    'fa-solid fa-file-excel';

            } elseif (

                in_array(
                    $ext,
                    [
                        'jpg',
                        'jpeg',
                        'png',
                        'gif',
                        'webp'
                    ],
                    true
                )

            ) {

                $icon =
                    'fa-solid fa-image';
            }


            $tampilanJawaban .= "

            <a
                href='{$file_url}'
                target='_blank'
                rel='noopener noreferrer'
                class='file-action'
            >

                <i class='{$icon}'></i>

                Lihat File Peserta

                <i class='fa-solid fa-arrow-up-right-from-square'></i>

            </a>

            ";
        }
    }


    // =====================================================
    // PERTANYAAN + GAMBAR
    // =====================================================

    $kontenPertanyaan = "

        <div class='pertanyaan-box'>

            <div class='pertanyaan-label'>

                <i class='fa-solid fa-circle-question'></i>

                Pertanyaan

            </div>

            <div class='pertanyaan-text'>

                {$pertanyaan}

            </div>

    ";


    if ($gambar_raw !== '') {

        if (

            preg_match(
                '/^(https?:\/\/|\/)/i',
                $gambar_raw
            )

        ) {

            $gambar_url =
                $gambar_raw;

        } elseif (

            strpos(
                $gambar_raw,
                'uploads/'
            ) === 0

        ) {

            $gambar_url =
                $gambar_raw;

        } else {

            $gambar_url =
                $folderGambarSoal .
                ltrim(
                    $gambar_raw,
                    '/'
                );
        }


        $gambar_url =
            h($gambar_url);


        $kontenPertanyaan .= "

            <img
                src='{$gambar_url}'
                alt='Gambar Soal'
                class='soal-image'
                onclick=\"window.open(this.src, '_blank')\"
                onerror=\"this.style.display='none'\"
            >

        ";
    }


    $kontenPertanyaan .= "

        </div>

    ";


    // =====================================================
    // KATA KUNCI
    // =====================================================

    $keywordHtml = '';


    if (
        trim(
            strip_tags($kata_kunci_raw)
        ) !== ''
    ) {

        /*
         * Pisahkan kata kunci berdasarkan:
         * koma
         * titik koma
         * enter
         */

        $keywords =
            preg_split(
                '/[,;\r\n]+/',
                $kata_kunci_raw
            );


        foreach (
            $keywords
            as $keyword
        ) {

            $keyword =
                trim($keyword);


            if ($keyword === '') {
                continue;
            }


            $keywordHtml .= "

                <span class='keyword-chip'>
                    " . h($keyword) . "
                </span>

            ";
        }

    }


    if ($keywordHtml === '') {

        $keywordHtml =
            "<span class='keyword-empty'>
                Tidak ada kata kunci
            </span>";
    }


    // =====================================================
    // OUTPUT ROW
    // =====================================================

    echo "

    <tr>

        <td data-label='No'>

            <div class='soal-number'>

                {$no_soal}

            </div>

        </td>


        <td data-label='Pertanyaan'>

            {$kontenPertanyaan}

        </td>


        <td data-label='Kata Kunci'>

            <div class='keyword-wrapper'>

                {$keywordHtml}

            </div>

        </td>


        <td data-label='Jawaban'>

            {$tampilanJawaban}

        </td>


        <td data-label='Nilai'>

            <div class='nilai-wrapper'>

                <input
                    type='number'
                    name='nilai[{$id}]'
                    class='nilai-input'
                    value='{$nilai}'
                    min='0'
                    step='0.5'
                    title='Nilai otomatis Day 1 berdasarkan kata kunci dan bobot soal'
                >

            </div>

        </td>

    </tr>

    ";
}


// =========================================================
// TUTUP TABLE
// =========================================================

echo "

                    </tbody>

                </table>

            </div>


            <div class='koreksi-table-footer'>

                <div>

                    <i class='fa-solid fa-circle-info'></i>

                    &nbsp;

                    Isi nilai sesuai hasil koreksi Trainer.

                </div>


                <div>

                    Total Data:

                    <strong>
                        {$totalData} soal
                    </strong>

                </div>

            </div>

        </div>

    </form>

</div>

";

?>