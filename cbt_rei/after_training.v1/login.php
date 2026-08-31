<?php
session_start();

// 1. SET ZONA WAKTU LOKAL (WIB)
date_default_timezone_set('Asia/Jakarta');

// 2. KONEKSI DATABASE
$host = "localhost";
$user = "root";
$pass = "26reijuara!";
$dbname = "db_cbt_rei";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Set Timezone MySQL ke WIB (+07:00)
$conn->query("SET time_zone = '+07:00'");

// 3. AMBIL DAFTAR CABANG UNIK DARI TABEL `peserta`
$cabang_query = $conn->query("SELECT DISTINCT cabang FROM peserta WHERE cabang IS NOT NULL AND cabang != '' ORDER BY cabang ASC");

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cabang = trim($_POST['cabang']);
    $no_wa_raw = trim($_POST['no_wa']);

    if (!empty($cabang) && !empty($no_wa_raw)) {
        
        // Formating nomor WA untuk pencocokan (Hanya Ambil Angka)
        $no_wa_clean = preg_replace('/[^0-9]/', '', $no_wa_raw);

        // Buat variasi awalan nomor (08... dan 628...) agar cocok meski format di DB berbeda
        $no_wa_08 = $no_wa_clean;
        $no_wa_62 = $no_wa_clean;

        if (strpos($no_wa_clean, '0') === 0) {
            $no_wa_62 = '62' . substr($no_wa_clean, 1);
        } else if (strpos($no_wa_clean, '62') === 0) {
            $no_wa_08 = '0' . substr($no_wa_clean, 2);
        }

        // =========================================================================
        // 4. VALIDASI: CEK NOMOR WA DENGAN CABANG TERKAIT DI TABEL `cabang_wa`
        // =========================================================================
        $stmt_cek = $conn->prepare("
            SELECT id FROM cabang_wa 
            WHERE nama_cabang = ? AND (no_wa = ? OR no_wa = ?) 
            LIMIT 1
        ");
        $stmt_cek->bind_param("sss", $cabang, $no_wa_08, $no_wa_62);
        $stmt_cek->execute();
        $res_cek = $stmt_cek->get_result();

        if ($res_cek->num_rows === 0) {
            // JIKA TIDAK DITEMUKAN / TIDAK COCOK: TOLAK & JANGAN KIRIM OTP
            $error = "Nomor WhatsApp tidak terdaftar atau tidak sesuai dengan Cabang <strong>" . htmlspecialchars($cabang) . "</strong>!";
        } else {
            // =========================================================================
            // JIKA COCOK: PROSES GENERATE & PENGIRIMAN OTP
            // =========================================================================
            
            // Format 628... untuk pengiriman WhatsApp Web API
            $no_wa_formatted = $no_wa_62;

            // GENERATE KODE OTP 6 DIGIT & EXPIRED TIME (3 MENIT)
            $otp_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $expired_at = date("Y-m-d H:i:s", strtotime("+3 minutes"));

            // SIMPAN DATA OTP KE TABEL `wa_otp_sessions`
            $stmt_ins = $conn->prepare("INSERT INTO wa_otp_sessions (no_wa, cabang, otp_code, expired_at) VALUES (?, ?, ?, ?)");
            $stmt_ins->bind_param("ssss", $no_wa_raw, $cabang, $otp_code, $expired_at);
            $stmt_ins->execute();

            // SUSUN PESAN TEKS
            $pesan_teks = "Halo Cabang *{$cabang}*,\n\nBerikut adalah kode OTP Anda dari Trainer *Raja Emas Indonesia*:\n\n🔑 *{$otp_code}*\n\n⚠️ *PENTING:*\nKode OTP ini berlaku selama *3 MENIT*. Silakan masukkan kode sebelum waktu habis dan *JANGAN BAGIKAN KODE INI KEPADA SIAPAPUN!*\n\nTerima kasih.";

            // PAYLOAD UNTUK WA SERVER
            $payload = json_encode([
                'phone' => $no_wa_formatted,
                'cabang' => $cabang,
                'otp_code' => $otp_code,
                'message' => $pesan_teks
            ]);

            // TEMBEK API NODE.JS WA SERVER
            $ch = curl_init('http://localhost:3000/send-otp');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $curl_error = curl_error($ch);
            curl_close($ch);

            if ($curl_error) {
                $error = "Server WA tidak merespon! Pastikan terminal 'node server.js' sedang aktif.";
            } else {
                $resData = json_decode($response, true);
                if (isset($resData['status']) && $resData['status'] === true) {
                    // Simpan Session Sementara untuk Verifikasi
                    $_SESSION['temp_no_wa'] = $no_wa_raw;
                    $_SESSION['temp_cabang'] = $cabang;

                    header("Location: verify_otp.php");
                    exit();
                } else {
                    $error = "Gagal Kirim WA: " . ($resData['message'] ?? 'Terjadi kesalahan sistem WA.');
                }
            }
        }
    } else {
        $error = "Cabang dan No WA wajib diisi!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login WA Cabang - Raja Emas Indonesia</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        :root {
            --brand-color: #421a40;
            --brand-hover: #2f122d;
        }

        body { 
            background-color: #f4f1f5; 
        }

        .bg-brand { 
            background-color: var(--brand-color) !important; 
            color: #ffffff; 
        }

        .btn-brand { 
            background-color: var(--brand-color); 
            color: #ffffff; 
            border: none;
        }

        .btn-brand:hover { 
            background-color: var(--brand-hover); 
            color: #ffffff; 
        }

        .card-login { 
            max-width: 450px; 
            margin: 50px auto; 
            border-color: var(--brand-color); 
        }

        .border-brand {
            border-color: var(--brand-color) !important;
        }
    </style>
</head>
<body>

<div class="container px-3">
    <div class="card card-login shadow-lg">
        <div class="card-header bg-brand text-center py-3">
            <img src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png" alt="Raja Emas Indonesia" height="45">
            <h5 class="mb-0 fw-bold">LOGIN FORM OJT</h5>
        </div>
        <div class="card-body p-4">

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger mb-3 py-2 small"><?= $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">Pilih Cabang <span class="text-danger">*</span></label>
                    <select name="cabang" class="form-select border-brand" required>
                        <option value="">-- Pilih Cabang --</option>
                        <?php if ($cabang_query && $cabang_query->num_rows > 0): ?>
                            <?php while ($c = $cabang_query->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($c['cabang']); ?>" <?= (isset($_POST['cabang']) && $_POST['cabang'] === $c['cabang']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($c['cabang']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Nomor WA Cabang <span class="text-danger">*</span></label>
                    <input type="number" name="no_wa" class="form-control border-brand" placeholder="Masukkan Nomor WA Cabang" value="<?= htmlspecialchars($_POST['no_wa'] ?? ''); ?>" required>
                </div>

                <button type="submit" class="btn btn-brand w-100 btn-lg shadow">Kirim Kode OTP</button>
            </form>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>