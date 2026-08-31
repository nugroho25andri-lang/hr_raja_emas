<?php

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
// FORMAT NILAI
// =========================================================

function formatNilai($value)
{
    if (
        $value === null ||
        $value === ''
    ) {
        return '';
    }

    $value = (float)$value;

    if ($value == floor($value)) {
        return (string)(int)$value;
    }

    return number_format(
        $value,
        2,
        '.',
        ''
    );
}


// =========================================================
// PARAMETER
// =========================================================

$nip = isset($_GET['nip'])
    ? trim((string)$_GET['nip'])
    : '';

$idPeserta = isset($_GET['id_peserta'])
    ? (int)$_GET['id_peserta']
    : 0;


// =========================================================
// VALIDASI IDENTITAS
// =========================================================

if (
    $nip === '' &&
    $idPeserta <= 0
) {
    echo "
    <div class='alert alert-danger'>
        <strong>Data tidak lengkap.</strong>
        <br>
        Parameter <strong>nip</strong> atau <strong>id_peserta</strong> tidak ditemukan.
    </div>
    ";
    exit;
}


// =========================================================
// AMBIL ID PESERTA BERDASARKAN NIP
// =========================================================

if (
    $idPeserta <= 0 &&
    $nip !== ''
) {
    $sqlPeserta = "
        SELECT
            id,
            nip,
            nama_peserta
        FROM peserta
        WHERE nip = ?
        LIMIT 1
    ";

    $stmtPeserta = $conn->prepare($sqlPeserta);

    if (!$stmtPeserta) {
        echo "
        <div class='alert alert-danger'>
            <strong>Query peserta gagal.</strong>
            <br>
            " . h($conn->error) . "
        </div>
        ";
        exit;
    }

    $stmtPeserta->bind_param("s", $nip);

    if (!$stmtPeserta->execute()) {
        echo "
        <div class='alert alert-danger'>
            <strong>Gagal mengambil data peserta.</strong>
            <br>
            " . h($stmtPeserta->error) . "
        </div>
        ";
        exit;
    }

    $resultPeserta = $stmtPeserta->get_result();
    $peserta = $resultPeserta->fetch_assoc();

    if (!$peserta) {
        echo "
        <div class='alert alert-warning'>
            Peserta dengan NIP <strong>" . h($nip) . "</strong> tidak ditemukan.
        </div>
        ";
        exit;
    }

    $idPeserta = (int)$peserta['id'];
}


// =========================================================
// JIKA ID PESERTA DIBERIKAN LANGSUNG
// =========================================================

if ($idPeserta > 0) {
    $sqlPesertaById = "
        SELECT
            id,
            nip,
            nama_peserta
        FROM peserta
        WHERE id = ?
        LIMIT 1
    ";

    $stmtPesertaId = $conn->prepare($sqlPesertaById);

    if (!$stmtPesertaId) {
        echo "
        <div class='alert alert-danger'>
            <strong>Query peserta gagal.</strong>
            <br>
            " . h($conn->error) . "
        </div>
        ";
        exit;
    }

    $stmtPesertaId->bind_param("i", $idPeserta);
    $stmtPesertaId->execute();
    $resultPesertaId = $stmtPesertaId->get_result();
    $peserta = $resultPesertaId->fetch_assoc();

    if (!$peserta) {
        echo "
        <div class='alert alert-warning'>
            Data peserta tidak ditemukan.
            <br>
            ID Peserta: <strong>" . h($idPeserta) . "</strong>
        </div>
        ";
        exit;
    }

    $nip = trim((string)($peserta['nip'] ?? ''));
}


// =========================================================
// DATABASE NAME
// =========================================================

$resultDb = $conn->query("SELECT DATABASE() AS db_name");

if (!$resultDb) {
    echo "
    <div class='alert alert-danger'>
        Tidak dapat mengetahui database aktif.
        <br>
        " . h($conn->error) . "
    </div>
    ";
    exit;
}

$dbRow = $resultDb->fetch_assoc();
$dbName = $dbRow['db_name'] ?? '';

if ($dbName === '') {
    echo "
    <div class='alert alert-danger'>
        Database aktif tidak ditemukan.
    </div>
    ";
    exit;
}


// =========================================================
// AMBIL ASPEK PENILAIAN DARI TABEL `soal_day6_aspek`
// =========================================================

$aspekDay6 = [];
$requiredColumns = ['id_peserta', 'total_nilai', 'nilai_akhir'];

$resultSoalDay6 = $conn->query("
    SELECT
        id,
        kategori,
        nomor,
        aspek_penilaian
    FROM soal_day6_aspek
    ORDER BY kategori ASC, nomor ASC
");

if ($resultSoalDay6 && $resultSoalDay6->num_rows > 0) {
    while ($row = $resultSoalDay6->fetch_assoc()) {
        $slug = preg_replace('/[^a-z0-9_]/', '_', strtolower($row['aspek_penilaian']));
        $fieldVal = 'aspek_' . $row['id'] . '_' . $slug;
        $fieldCat = $fieldVal . '_catatan';

        $aspekDay6[] = [
            'id'       => $row['id'],
            'kategori' => $row['kategori'],
            'nomor'    => $row['nomor'],
            'label'    => $row['aspek_penilaian'],
            'field'    => $fieldVal,
            'catatan'  => $fieldCat
        ];

        $requiredColumns[] = $fieldVal;
        $requiredColumns[] = $fieldCat;
    }
}


// =========================================================
// CARI TABEL DAY 6 OTOMATIS
// =========================================================

$sqlTables = "
    SELECT
        TABLE_NAME,
        COUNT(*) AS jumlah_kolom
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = ?
      AND COLUMN_NAME IN ('" . implode("','", $requiredColumns) . "')
    GROUP BY TABLE_NAME
    ORDER BY jumlah_kolom DESC
";

$stmtTables = $conn->prepare($sqlTables);

if (!$stmtTables) {
    echo "
    <div class='alert alert-danger'>
        <strong>Gagal mencari tabel Day 6.</strong>
        <br>
        " . h($conn->error) . "
    </div>
    ";
    exit;
}

$stmtTables->bind_param("s", $dbName);
$stmtTables->execute();
$resultTables = $stmtTables->get_result();

$tabelDay6 = '';

while ($tableRow = $resultTables->fetch_assoc()) {
    $jumlahKolom = (int)($tableRow['jumlah_kolom'] ?? 0);
    if ($jumlahKolom >= 3) {
        $tabelDay6 = $tableRow['TABLE_NAME'];
        break;
    }
}

if ($tabelDay6 === '') {
    $checkTabelUmum = $conn->query("SHOW TABLES LIKE 'penilaian_day6'");
    if ($checkTabelUmum && $checkTabelUmum->num_rows > 0) {
        $tabelDay6 = 'penilaian_day6';
    }
}


// =========================================================
// TABEL TIDAK DITEMUKAN
// =========================================================

if ($tabelDay6 === '') {
    echo "
    <div class='alert alert-danger'>
        <strong>Tabel penilaian Day 6 tidak ditemukan.</strong>
        <br><br>
        Pastikan tabel hasil penilaian Day 6 sudah dibuat di database <strong>" . h($dbName) . "</strong>.
    </div>
    ";
    exit;
}


// =========================================================
// ESCAPE TABLE NAME
// =========================================================

$tabelDay6Safe = '`' . str_replace('`', '``', $tabelDay6) . '`';


// =========================================================
// AMBIL PENILAIAN DAY 6
// =========================================================

$sqlDay6 = "
    SELECT *
    FROM {$tabelDay6Safe}
    WHERE id_peserta = ?
    ORDER BY id DESC
    LIMIT 1
";

$stmtDay6 = $conn->prepare($sqlDay6);

if (!$stmtDay6) {
    echo "
    <div class='alert alert-danger'>
        <strong>Query penilaian Day 6 gagal.</strong>
        <br>
        " . h($conn->error) . "
    </div>
    ";
    exit;
}

$stmtDay6->bind_param("i", $idPeserta);
$stmtDay6->execute();
$resultDay6Data = $stmtDay6->get_result();
$dataDay6 = $resultDay6Data->fetch_assoc();


// =========================================================
// DATA NILAI & CATATAN
// =========================================================

function nilaiDay6($data, $field)
{
    if (!is_array($data) || !array_key_exists($field, $data)) {
        return 0;
    }

    $value = $data[$field];

    if ($value === null || $value === '') {
        return 0;
    }

    $value = (float)$value;

    if ($value < 0) return 0;
    if ($value > 5) return 5;

    return $value;
}


function catatanDay6($data, $field)
{
    if (!is_array($data)) {
        return '';
    }

    return trim((string)($data[$field] ?? ''));
}


// =========================================================
// HITUNG NILAI (TARGET NILAI AKHIR: 180)
// =========================================================

$totalNilai = 0;

foreach ($aspekDay6 as $item) {
    $totalNilai += nilaiDay6($dataDay6, $item['field']);
}

$jumlahSoal = count($aspekDay6);
$nilaiMaksimal = $jumlahSoal > 0 ? $jumlahSoal * 5 : 90; // Default max dasar 90 jika 18 soal

// Pengali disesuaikan agar target Nilai Akhir maksimal menjadi 180
// (Rumus: Pengali = 180 / Nilai Maksimal Dasar)
$pengali = $nilaiMaksimal > 0 ? (180 / $nilaiMaksimal) : 2;

$nilaiAkhir = $totalNilai * $pengali;
$nilaiMaksimalAkhir = 180;


// =========================================================
// GUNAKAN NILAI DATABASE JIKA TERSEDIA
// =========================================================

if ($dataDay6 && isset($dataDay6['total_nilai']) && $dataDay6['total_nilai'] !== '') {
    $totalNilaiDb = (float)$dataDay6['total_nilai'];
    if ($totalNilaiDb >= 0) {
        $totalNilai = $totalNilaiDb;
    }
}

if ($dataDay6 && isset($dataDay6['nilai_akhir']) && $dataDay6['nilai_akhir'] !== '') {
    $nilaiAkhirDb = (float)$dataDay6['nilai_akhir'];
    if ($nilaiAkhirDb >= 0) {
        $nilaiAkhir = $nilaiAkhirDb;
    }
}


// =========================================================
// STATUS
// =========================================================

$adaPenilaian = is_array($dataDay6);


// =========================================================
// CSS
// =========================================================
?>

<style>
.day6-container {
    font-family: 'Segoe UI', Roboto, Arial, sans-serif;
    color: #2b2b38;
}
.day6-header {
    background: linear-gradient(135deg, #112b25, #1a4238);
    color: #fff;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 18px;
    border: 2px solid #37d4af;
    box-shadow: 0 4px 15px rgba(0, 0, 0, .15);
}
.day6-header h4 {
    margin: 0 0 8px 0;
    color: #37d4af;
    font-weight: 800;
}
.day6-header p {
    margin: 0;
    font-size: 13px;
}
.day6-info {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 18px;
}
.day6-info-box {
    background: #fff;
    border: 1px solid #e2e2ea;
    border-radius: 10px;
    padding: 14px;
    text-align: center;
}
.day6-info-box small {
    display: block;
    color: #7a7a8c;
    font-size: 11px;
    margin-bottom: 4px;
}
.day6-info-box strong {
    font-size: 20px;
    color: #1a4238;
}
.day6-info-box.highlight {
    background: #e6faf5;
    border-color: #37d4af;
}
.day6-info-box.highlight strong {
    color: #109b77;
}
.day6-empty {
    padding: 16px;
    background: #e6faf5;
    border: 1px solid #8cf0d5;
    border-radius: 8px;
    color: #007659;
    margin-bottom: 18px;
}
.day6-section {
    margin-bottom: 20px;
    border: 1px solid #e2e2ea;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
}
.day6-section-title {
    background: linear-gradient(135deg, #112b25, #1a4238);
    color: #37d4af;
    padding: 12px 15px;
    font-weight: 800;
    font-size: 15px;
}
.day6-table {
    width: 100%;
    border-collapse: collapse;
}
.day6-table th {
    background: #edfff9;
    color: #112b25;
    font-size: 12px;
    padding: 10px;
    border: 1px solid #ddd;
    text-align: center;
}
.day6-table td {
    padding: 10px;
    border: 1px solid #ddd;
    vertical-align: middle;
}
.day6-table td:first-child {
    width: 55px;
    text-align: center;
    font-weight: 700;
}
.day6-table td:nth-child(2) {
    font-weight: 600;
}
.nilai-day6 {
    width: 90px;
    height: 42px;
    text-align: center;
    font-size: 17px;
    font-weight: 800;
    border: 1.5px solid #37d4af;
    border-radius: 7px;
    background: #fff;
    color: #1a4238;
}
.catatan-day6 {
    width: 100%;
    min-height: 70px;
    resize: vertical;
    border: 1px solid #ddd;
    border-radius: 7px;
    padding: 8px;
    font-size: 13px;
    box-sizing: border-box;
}
.catatan-day6:focus {
    outline: none;
    border-color: #1a4238;
}
.day6-total-box {
    background: #fff;
    border: 2px solid #37d4af;
    border-radius: 12px;
    padding: 18px;
    margin-top: 20px;
}
.day6-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #eee;
}
.day6-total-row:last-child {
    border-bottom: none;
}
.day6-total-final {
    font-size: 26px !important;
    color: #1a4238;
}
.day6-note {
    margin-top: 15px;
    padding: 12px;
    background: #f0fdf9;
    border: 1px solid #ccefe4;
    border-radius: 8px;
    font-size: 12px;
    color: #0d6b51;
}
@media (max-width: 768px) {
    .day6-info {
        grid-template-columns: 1fr 1fr;
    }
    .day6-section {
        overflow-x: auto;
    }
    .day6-table {
        min-width: 700px;
    }
}
</style>

<div
    class="day6-container"
    id="formDay6"
    data-id-peserta="<?= h($idPeserta) ?>"
    data-nip="<?= h($nip) ?>"
    data-day="Day 6"
>
    <!-- HEADER -->
    <div class="day6-header">
        <h4>
            <i class="fa-solid fa-user-check"></i>
            PENILAIAN TRAINER - DAY 6
        </h4>
        <p>
            Penilaian dilakukan langsung oleh Trainer berdasarkan aspek observasi pada Day 6.
        </p>
    </div>

    <!-- INFO -->
    <div class="day6-info">
        <div class="day6-info-box">
            <small>Peserta</small>
            <strong style="font-size:15px;"><?= h($peserta['nama_peserta'] ?? '-') ?></strong>
        </div>
        <div class="day6-info-box">
            <small>NIP</small>
            <strong style="font-size:15px;"><?= h($nip) ?></strong>
        </div>
        <div class="day6-info-box">
            <small>Total Maksimal</small>
            <strong><?= h($nilaiMaksimal) ?></strong>
        </div>
        <div class="day6-info-box highlight">
            <small>Nilai Maksimal</small>
            <strong>180</strong>
        </div>
    </div>

    <?php if (!$adaPenilaian): ?>
        <div class="day6-empty">
            <strong>Penilaian Trainer belum tersedia.</strong>
            <br>Peserta ini belum memiliki data penilaian Day 6.
        </div>
    <?php endif; ?>

    <!-- TABEL ASPEK PENILAIAN DAY 6 -->
    <div class="day6-section">
        <div class="day6-section-title">
            ASPEK PENILAIAN DAY 6
        </div>

        <table class="day6-table">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th>Aspek Penilaian</th>
                    <th style="width:130px;">Nilai<br>(1-5)</th>
                    <th style="width:40%;">Catatan Trainer</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($aspekDay6)): ?>
                <tr>
                    <td colspan="4" class="text-center" style="padding: 20px;">Belum ada soal/aspek penilaian Day 6 di database.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($aspekDay6 as $index => $item): 
                    $nilai = nilaiDay6($dataDay6, $item['field']);
                    $catatan = catatanDay6($dataDay6, $item['catatan']);
                ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= h($item['label']) ?></td>
                        <td class="text-center">
                            <select
                                class="nilai-day6"
                                data-field="<?= h($item['field']) ?>"
                                disabled
                            >
                                <option value="">-</option>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <option
                                        value="<?= $i ?>"
                                        <?= ((int)$nilai === $i ? 'selected' : '') ?>
                                    >
                                        <?= $i ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </td>
                        <td>
                            <textarea
                                class="catatan-day6"
                                readonly
                            ><?= h($catatan) ?></textarea>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- TOTAL -->
    <div class="day6-total-box">
        <div class="day6-total-row">
            <span><strong>TOTAL NILAI</strong></span>
            <strong><?= formatNilai($totalNilai) ?> / <?= h($nilaiMaksimal) ?></strong>
        </div>
        <div class="day6-total-row">
            <span><strong>NILAI AKHIR</strong></span>
            <strong class="day6-total-final"><?= formatNilai($nilaiAkhir) ?> / 180</strong>
        </div>
    </div>

    <!-- CATATAN -->
    <div class="day6-note">
        <strong>Skala Penilaian:</strong> 1 = Sangat Buruk | 2 = Buruk | 3 = Cukup | 4 = Baik | 5 = Sangat Baik
        <br><br>
        <strong>Sumber Data:</strong> <?= h($tabelDay6) ?>
    </div>
</div>