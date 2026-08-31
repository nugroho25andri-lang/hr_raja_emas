<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Logika Update Nilai (Kode Asli Anda)
    if (isset($_POST['nilai']) && is_array($_POST['nilai'])) {
        $sql = "UPDATE jawaban_peserta SET nilai = ?, is_koreksi = 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            echo json_encode(["status" => "error", "message" => "Query Nilai Error: " . $conn->error]);
            exit;
        }

        $stmt->bind_param("di", $n, $id);

        foreach ($_POST['nilai'] as $id_raw => $nilai_raw) {
            $n  = (float) $nilai_raw;
            $id = (int) $id_raw;
            $stmt->execute();
        }
        $stmt->close();
    }

    // 2. Tambahan: Logika Update Tabel (data_pembukuan)
    if (isset($_POST['pb']) && is_array($_POST['pb'])) {
        $sql_pb = "UPDATE jawaban_peserta SET data_pembukuan = ? WHERE id = ?";
        $stmt_pb = $conn->prepare($sql_pb);
        
        $stmt_pb->bind_param("si", $json_data, $id);

        foreach ($_POST['pb'] as $id_raw => $data_array) {
            $json_data = json_encode($data_array);
            $id = (int) $id_raw;
            $stmt_pb->execute();
        }
        $stmt_pb->close();
    }

    // 3. Tambahan: Logika Update Jawaban Teks Biasa
    if (isset($_POST['jawaban']) && is_array($_POST['jawaban'])) {
        $sql_txt = "UPDATE jawaban_peserta SET jawaban = ? WHERE id = ?";
        $stmt_txt = $conn->prepare($sql_txt);
        
        $stmt_txt->bind_param("si", $txt_val, $id);

        foreach ($_POST['jawaban'] as $id_raw => $txt_val) {
            $id = (int) $id_raw;
            $stmt_txt->execute();
        }
        $stmt_txt->close();
    }

    echo json_encode(["status" => "success", "message" => "Data berhasil disimpan"]);

} else {
    echo json_encode(["status" => "error", "message" => "Data tidak ditemukan."]);
}
?>