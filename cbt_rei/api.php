<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once 'config.php';

if (!isset($conn)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.']);
    exit;
}

$action = $_GET['action'] ?? '';

// --- API 1: Get Semua Peserta ---
if ($action === 'get_peserta') {
    $result = $conn->query("SELECT id, nama, nip, jabatan, batch, cabang FROM peserta ORDER BY nama ASC");
    $data = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) { 
            $data[] = $row; 
        }
    }
    echo json_encode(['status' => 'success', 'data' => $data]);
    exit;
}

// --- API 2: Verifikasi Token ---
if ($action === 'verifikasi_token') {
    $token = trim($_POST['token'] ?? '');
    $day = trim($_POST['day'] ?? '');
    if ($token !== '') {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Token tidak boleh kosong!']);
    }
    exit;
}

// --- API 3: Get Soal (DIREVISI AGAR SESUAI DB) ---
if ($action === 'get_soal') {
    $day = trim($_GET['day'] ?? '');
    if (empty($day)) {
        echo json_encode(['status' => 'error', 'message' => 'Parameter day kosong']);
        exit;
    }

    $sql = "SELECT no_soal, pertanyaan, gambar, bobot 
            FROM bank_soal 
            WHERE TRIM(day) = ? 
            ORDER BY no_soal ASC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $day);
    $stmt->execute();
    $result = $stmt->get_result();

    $soal = [];
    while ($row = $result->fetch_assoc()) {
        $soal[] = $row;
    }

    if (count($soal) > 0) {
        echo json_encode(['status' => 'success', 'data' => $soal]);
    } else {
        echo json_encode(['status' => 'error', 'message' => "Tidak ada soal untuk: '$day'"]);
    }
    $stmt->close();
    exit;
}

// --- API 4: Submit Jawaban (DIREVISI BUG VARIABEL & BASE64) ---
if ($action === 'submit_jawaban') {
    $json = file_get_contents('php://input');
    $payload = json_decode($json, true);

    if (!$payload) {
        echo json_encode(['status' => 'error', 'message' => 'Payload tidak valid.']);
        exit;
    }

    $nama    = $payload['namaPeserta'] ?? '';
    $nip     = $payload['nip'] ?? '';
    $jabatan = $payload['jabatan'] ?? '';
    $batch   = $payload['batch'] ?? '';
    $cabang  = $payload['cabang'] ?? '';
    $day     = $payload['day'] ?? '';
    $answers = $payload['listJawaban'] ?? [];

    $stmtP = $conn->prepare("SELECT id FROM peserta WHERE nip = ? LIMIT 1");
    $stmtP->bind_param("s", $nip);
    $stmtP->execute();
    $resP = $stmtP->get_result();
    $pesertaId = ($resP->num_rows > 0) ? $resP->fetch_assoc()['id'] : NULL;
    $stmtP->close();

    $totalSkor = 0;
    foreach ($answers as $ans) { $totalSkor += floatval($ans['skorAuto'] ?? 0); }

    $stmtU = $conn->prepare("INSERT INTO ujian_peserta (peserta_id, nama_peserta, nip, jabatan, batch, cabang, day, total_skor) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtU->bind_param("issssssd", $pesertaId, $nama, $nip, $jabatan, $batch, $cabang, $day, $totalSkor);
    
    if ($stmtU->execute()) {
        $ujianId = $conn->insert_id;
        $stmtU->close();
        
        $stmtD = $conn->prepare("INSERT INTO rincian_jawaban (ujian_id, no_soal, jenis_soal, bobot, jawaban_text, file_excel_path, skor) VALUES (?, ?, ?, ?, ?, ?, ?)");

        foreach ($answers as $ans) {
            $noSoal = $ans['noSoal'] ?? 0;
            $jenisSoal = $ans['jenisSoal'] ?? '';
            $bobot = $ans['bobot'] ?? 0;
            $skorAuto = $ans['skorAuto'] ?? 0;
            $jawabanPeserta = $ans['jawabanPeserta'] ?? '';
            $fileNameOriginal = $ans['fileName'] ?? '';
            
            $filePath = NULL;
            $jawabanTxt = $jawabanPeserta;
            
            // Logika konversi base64 ke file excel fisik
            if (strpos($jawabanPeserta, 'data:') === 0) {
                @list($type, $data) = explode(';', $jawabanPeserta);
                @list(, $data)      = explode(',', $data);
                
                if ($data) {
                    $decodedData = base64_decode($data);
                    if (!is_dir('uploads')) {
                        mkdir('uploads', 0777, true);
                    }
                    $ext = pathinfo($fileNameOriginal, PATHINFO_EXTENSION);
                    if (empty($ext)) { $ext = 'xlsx'; }
                    
                    $serverFileName = 'excel_' . $ujianId . '_' . $noSoal . '_' . time() . '.' . $ext;
                    $targetPath = 'uploads/' . $serverFileName;
                    
                    if (file_put_contents($targetPath, $decodedData)) {
                        $filePath = $targetPath;
                        $jawabanTxt = "[File Excel Berhasil Diunggah: " . $fileNameOriginal . "]";
                    }
                }
            }
            
            $stmtD->bind_param("iisdssd", $ujianId, $noSoal, $jenisSoal, $bobot, $jawabanTxt, $filePath, $skorAuto);
            $stmtD->execute();
        }
        $stmtD->close();
        echo json_encode(['status' => 'success', 'message' => 'Berhasil.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal: ' . $stmtU->error]);
    }
    exit;
}
?>