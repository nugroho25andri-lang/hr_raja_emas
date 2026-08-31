<?php
/**
 * dashboard_assessment_detail.php
 *
 * Endpoint detail assessment untuk dashboard.
 * Saat ini mendukung:
 *   - type=3month&id=ID_REVIEW
 *   - type=5month&id=ID_REVIEW (bonus, mengikuti struktur 5 Month pada project)
 *
 * Endpoint dibuat fleksibel agar tetap bisa membaca beberapa variasi
 * nama tabel/kolom 3 Month yang umum dipakai di project ini.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

mysqli_report(MYSQLI_REPORT_OFF);

$host   = 'localhost';
$user   = 'root';
$pass   = '26reijuara!';
$dbname = 'db_cbt_rei';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal: ' . $conn->connect_error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$conn->set_charset('utf8mb4');

$type = strtolower(trim($_GET['type'] ?? '3month'));
$id   = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'ID review tidak valid.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function tableExists(mysqli $conn, string $table): bool
{
    $table = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$table}'");
    return $result && $result->num_rows > 0;
}

function getColumns(mysqli $conn, string $table): array
{
    if (!tableExists($conn, $table)) {
        return [];
    }

    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW COLUMNS FROM `{$safe}`");

    $columns = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
    }
    return $columns;
}

function pickColumn(array $columns, array $candidates): ?string
{
    $map = [];
    foreach ($columns as $column) {
        $map[strtolower($column)] = $column;
    }

    foreach ($candidates as $candidate) {
        $key = strtolower($candidate);
        if (isset($map[$key])) {
            return $map[$key];
        }
    }

    return null;
}

function tableByCandidates(mysqli $conn, array $candidates): ?string
{
    foreach ($candidates as $table) {
        if (tableExists($conn, $table)) {
            return $table;
        }
    }
    return null;
}

function q(string $identifier): string
{
    return '`' . str_replace('`', '``', $identifier) . '`';
}

function jsonError(string $message, int $status = 500): void
{
    http_response_code($status);
    echo json_encode([
        'success' => false,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ==========================================================
   TENTUKAN STRUKTUR SESUAI TYPE
========================================================== */
if ($type === '5month') {
    $reviewTable = 'review_5month';
    $answerTable = 'jawaban_5month_review';
    $questionTable = 'pertanyaan_5month_review';
} elseif ($type === '3month') {
    $reviewTable = tableByCandidates($conn, [
        'review_3month',
        'review_3_month'
    ]);

    $answerTable = tableByCandidates($conn, [
        'jawaban_3month',
        'jawaban_3month_review',
        'review_3month_jawaban',
        'jawaban_review_3month',
        'penilaian_3month',
        'detail_review_3month'
    ]);

    $questionTable = tableByCandidates($conn, [
        'pertanyaan_3month',
        'pertanyaan_3month_review',
        'pertanyaan_review_3month',
        'soal_3month',
        'soal_3month_review',
        'indikator_3month',
        'indikator_3month_review'
    ]);

    /*
     * Fallback: bila nama tabel 3 Month berbeda, cari otomatis
     * tabel yang namanya mengandung 3month/3_month.
     */
    if (!$answerTable || !$questionTable) {
        $allTables = [];
        $tableResult = $conn->query('SHOW TABLES');

        if ($tableResult) {
            while ($tableRow = $tableResult->fetch_row()) {
                $allTables[] = $tableRow[0];
            }
        }

        foreach ($allTables as $candidateTable) {
            $lower = strtolower($candidateTable);
            if (strpos($lower, '3month') === false && strpos($lower, '3_month') === false) {
                continue;
            }

            $cols = getColumns($conn, $candidateTable);
            $hasReview = pickColumn($cols, [
                'review_id', 'id_review', 'review_3month_id',
                'id_review_3month', 'penilaian_id'
            ]);
            $hasQuestion = pickColumn($cols, [
                'pertanyaan_id', 'id_pertanyaan', 'soal_id',
                'id_soal', 'indikator_id', 'id_indikator'
            ]);

            if (!$answerTable && $hasReview) {
                $answerTable = $candidateTable;
            }

            if (!$questionTable && !$hasReview &&
                pickColumn($cols, ['id']) &&
                pickColumn($cols, [
                    'bagian', 'bagian_penilaian', 'indikator',
                    'pertanyaan', 'soal', 'nama_pertanyaan'
                ])
            ) {
                $questionTable = $candidateTable;
            }
        }
    }
} else {
    jsonError('Tipe assessment tidak didukung.', 400);
}

if (!$reviewTable || !tableExists($conn, $reviewTable)) {
    jsonError("Tabel review untuk {$type} tidak ditemukan.", 404);
}

/* ==========================================================
   PASTIKAN REVIEW ADA
========================================================== */
$reviewColumns = getColumns($conn, $reviewTable);
$reviewIdColumn = pickColumn($reviewColumns, ['id']);

if (!$reviewIdColumn) {
    jsonError("Kolom id pada {$reviewTable} tidak ditemukan.");
}

$stmtReview = $conn->prepare(
    'SELECT * FROM ' . q($reviewTable) . ' WHERE ' . q($reviewIdColumn) . ' = ? LIMIT 1'
);

if (!$stmtReview) {
    jsonError('Gagal menyiapkan query review: ' . $conn->error);
}

$stmtReview->bind_param('i', $id);
$stmtReview->execute();
$resultReview = $stmtReview->get_result();
$review = $resultReview ? $resultReview->fetch_assoc() : null;
$stmtReview->close();

if (!$review) {
    jsonError('Data review tidak ditemukan.', 404);
}

/* ==========================================================
   5 MONTH: STRUKTUR SUDAH PASTI DARI PROJECT
========================================================== */
if ($type === '5month') {
    if (!tableExists($conn, $answerTable) || !tableExists($conn, $questionTable)) {
        echo json_encode([
            'success' => true,
            'data' => [],
            'message' => 'Data indikator 5 Month belum tersedia.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $aCols = getColumns($conn, $answerTable);
    $pCols = getColumns($conn, $questionTable);

    $aReview = pickColumn($aCols, ['review_id']);
    $aQuestion = pickColumn($aCols, ['pertanyaan_id']);
    $pId = pickColumn($pCols, ['id']);

    if (!$aReview || !$aQuestion || !$pId) {
        jsonError('Struktur tabel jawaban/pertanyaan 5 Month tidak lengkap.');
    }

    $sql = 'SELECT '
        . 'p.*, '
        . 'a.checklist AS checklist, '
        . 'a.nilai AS nilai, '
        . 'a.catatan AS catatan '
        . 'FROM ' . q($answerTable) . ' a '
        . 'INNER JOIN ' . q($questionTable) . ' p '
        . 'ON p.' . q($pId) . ' = a.' . q($aQuestion) . ' '
        . 'WHERE a.' . q($aReview) . ' = ? '
        . 'ORDER BY COALESCE(p.urutan, p.nomor, p.id) ASC';

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        jsonError('Gagal mengambil detail 5 Month: ' . $conn->error);
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'nama_kategori'    => $row['nama_kategori'] ?? $row['kategori'] ?? '-',
                'indeks_penilaian' => $row['indeks'] ?? $row['indeks_penilaian'] ?? '-',
                'bagian_penilaian' => $row['bagian'] ?? $row['bagian_penilaian'] ?? $row['pertanyaan'] ?? '-',
                'checklist'        => $row['checklist'] ?? '-',
                'nilai'            => $row['nilai'] ?? '-',
                'catatan'          => $row['catatan'] ?? '-'
            ];
        }
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ==========================================================
   3 MONTH: DETEKSI TABEL JAWABAN SECARA FLEKSIBEL
========================================================== */
if (!$answerTable) {
    echo json_encode([
        'success' => true,
        'data' => [],
        'message' => 'Tabel jawaban 3 Month belum ditemukan.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$aCols = getColumns($conn, $answerTable);

$aReview = pickColumn($aCols, [
    'review_id',
    'id_review',
    'review_3month_id',
    'id_review_3month',
    'penilaian_id'
]);

$aQuestion = pickColumn($aCols, [
    'pertanyaan_id',
    'id_pertanyaan',
    'soal_id',
    'id_soal',
    'indikator_id',
    'id_indikator'
]);

if (!$aReview) {
    echo json_encode([
        'success' => true,
        'data' => [],
        'message' => "Kolom penghubung review pada {$answerTable} tidak ditemukan."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
 * Helper SQL untuk mengambil sebuah kolom jika memang tersedia.
 */
$directChecklist = pickColumn($aCols, ['checklist', 'status', 'hasil', 'jawaban']);
$directNilai     = pickColumn($aCols, ['nilai', 'score', 'skor']);
$directCatatan   = pickColumn($aCols, ['catatan', 'keterangan', 'komentar', 'note']);
$directKategori  = pickColumn($aCols, ['nama_kategori', 'kategori', 'category']);
$directIndeks    = pickColumn($aCols, ['indeks_penilaian', 'indeks', 'index_penilaian']);
$directBagian    = pickColumn($aCols, ['bagian_penilaian', 'bagian', 'indikator', 'pertanyaan', 'soal']);

$data = [];

/* ----------------------------------------------------------
   KASUS A: tabel jawaban sudah menyimpan informasi indikator
---------------------------------------------------------- */
if (!$aQuestion || ($directKategori || $directIndeks || $directBagian)) {
    $selects = [];

    $selects[] = $directKategori
        ? q($directKategori) . ' AS nama_kategori'
        : "'' AS nama_kategori";

    $selects[] = $directIndeks
        ? q($directIndeks) . ' AS indeks_penilaian'
        : "'' AS indeks_penilaian";

    $selects[] = $directBagian
        ? q($directBagian) . ' AS bagian_penilaian'
        : "'' AS bagian_penilaian";

    $selects[] = $directChecklist
        ? q($directChecklist) . ' AS checklist'
        : "'' AS checklist";

    $selects[] = $directNilai
        ? q($directNilai) . ' AS nilai'
        : "'' AS nilai";

    $selects[] = $directCatatan
        ? q($directCatatan) . ' AS catatan'
        : "'' AS catatan";

    $orderColumn = pickColumn($aCols, ['urutan', 'nomor', 'id']);

    $sql = 'SELECT ' . implode(', ', $selects)
        . ' FROM ' . q($answerTable)
        . ' WHERE ' . q($aReview) . ' = ?';

    if ($orderColumn) {
        $sql .= ' ORDER BY ' . q($orderColumn) . ' ASC';
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        jsonError('Gagal mengambil detail 3 Month: ' . $conn->error);
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    $stmt->close();
}

/* ----------------------------------------------------------
   KASUS B: tabel jawaban hanya menyimpan pertanyaan_id.
   Cari tabel pertanyaan/indikator yang cocok.
---------------------------------------------------------- */
if (count($data) === 0 && $aQuestion && $questionTable) {
    $pCols = getColumns($conn, $questionTable);
    $pId = pickColumn($pCols, ['id']);

    if ($pId) {
        $pKategori = pickColumn($pCols, ['nama_kategori', 'kategori', 'category']);
        $pIndeks   = pickColumn($pCols, ['indeks_penilaian', 'indeks', 'index_penilaian']);
        $pBagian   = pickColumn($pCols, ['bagian_penilaian', 'bagian', 'indikator', 'pertanyaan', 'soal', 'nama_pertanyaan']);
        $pUrutan   = pickColumn($pCols, ['urutan', 'nomor', 'no']);

        $selects = [];
        $selects[] = $pKategori ? 'p.' . q($pKategori) . ' AS nama_kategori' : "'' AS nama_kategori";
        $selects[] = $pIndeks   ? 'p.' . q($pIndeks) . ' AS indeks_penilaian' : "'' AS indeks_penilaian";
        $selects[] = $pBagian   ? 'p.' . q($pBagian) . ' AS bagian_penilaian' : "'' AS bagian_penilaian";
        $selects[] = $directChecklist ? 'a.' . q($directChecklist) . ' AS checklist' : "'' AS checklist";
        $selects[] = $directNilai     ? 'a.' . q($directNilai) . ' AS nilai' : "'' AS nilai";
        $selects[] = $directCatatan   ? 'a.' . q($directCatatan) . ' AS catatan' : "'' AS catatan";

        $sql = 'SELECT ' . implode(', ', $selects)
            . ' FROM ' . q($answerTable) . ' a'
            . ' INNER JOIN ' . q($questionTable) . ' p'
            . ' ON p.' . q($pId) . ' = a.' . q($aQuestion)
            . ' WHERE a.' . q($aReview) . ' = ?';

        if ($pUrutan) {
            $sql .= ' ORDER BY p.' . q($pUrutan) . ' ASC';
        } else {
            $sql .= ' ORDER BY p.' . q($pId) . ' ASC';
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            jsonError('Gagal join detail 3 Month: ' . $conn->error);
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        $stmt->close();
    }
}

echo json_encode([
    'success' => true,
    'data' => $data,
    'message' => count($data) > 0
        ? 'Detail berhasil diambil.'
        : 'Data indikator 3 Month tidak ditemukan pada struktur tabel yang tersedia.'
], JSON_UNESCAPED_UNICODE);
