<?php
// Mencegah output karakter yang tidak diinginkan
ob_start();
header('Content-Type: application/json');

try {
    session_start();
    require_once 'config.php';

    // 1. Autentikasi
    if (!isset($_SESSION['admin_logged_in'])) {
        throw new Exception("Unauthorized");
    }

    // 2. Ambil Input (Gunakan trim untuk menghapus spasi yang tidak disengaja)
    $nip = trim($_POST['nip'] ?? '');
    $day = trim($_POST['day'] ?? '');

    if (empty($nip) || empty($day)) {
        throw new Exception("Data NIP atau Day tidak lengkap.");
    }

    // 3. Ambil ID Peserta berdasarkan NIP (Mencegah kesalahan ID)
    $stmt_peserta = $conn->prepare("SELECT id FROM peserta WHERE nip = ?");
    $stmt_peserta->bind_param("s", $nip);
    $stmt_peserta->execute();
    $result_peserta = $stmt_peserta->get_result();
    
    if ($result_peserta->num_rows === 0) {
        throw new Exception("Peserta dengan NIP '$nip' tidak ditemukan di database.");
    }
    
    $row = $result_peserta->fetch_assoc();
    $id_peserta = $row['id'];

    // 4. Proses Hapus
    // Kita hapus jawaban berdasarkan ID Peserta dan Nama Hari (Day)
    // Pastikan $day yang dikirim dari frontend adalah 'Day 1', 'Day 2', dll.
    $sql = "DELETE jp FROM jawaban_peserta jp
            JOIN soal s ON jp.id_soal = s.id
            WHERE jp.id_peserta = ? AND s.day = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $id_peserta, $day);
    $stmt->execute();

    // 5. Cek Hasil
    if ($stmt->affected_rows > 0) {
        ob_clean();
        echo json_encode(['status' => 'success', 'message' => 'Data berhasil dihapus']);
    } else {
        // Jika affected_rows 0, artinya NIP ada, tapi tidak ada data untuk hari tersebut
        throw new Exception("Tidak ada data jawaban ditemukan untuk NIP '$nip' pada '$day'. Pastikan input 'Day' sama persis (contoh: 'Day 1' atau 'Day 2').");
    }

} catch (Exception $e) {
    ob_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>