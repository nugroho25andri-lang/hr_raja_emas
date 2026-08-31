<?php
session_start();
$conn = new mysqli("localhost", "root", "26reijuara!", "db_cbt_rei");

if (empty($_SESSION['temp_no_wa']) || empty($_SESSION['temp_cabang'])) {
    header("Location: login.php");
    exit();
}

$no_wa = $_SESSION['temp_no_wa'];
$cabang = $_SESSION['temp_cabang'];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_otp = trim($_POST['otp_code']);

    // Cek OTP di Database (Musti Cocok, Belum Dipakai, dan Belum Expired)
    $stmt = $conn->prepare("
        SELECT id FROM wa_otp_sessions 
        WHERE no_wa = ? AND cabang = ? AND otp_code = ? AND is_used = 0 AND expired_at >= NOW() 
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->bind_param("sss", $no_wa, $cabang, $input_otp);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Tandai OTP sudah terpakai
        $conn->query("UPDATE wa_otp_sessions SET is_used = 1 WHERE id = " . $row['id']);

        // Set Session Login Resmi
        $_SESSION['logged_in'] = true;
        $_SESSION['auth_cabang'] = $cabang;
        $_SESSION['auth_wa'] = $no_wa;

        unset($_SESSION['temp_no_wa']);
        unset($_SESSION['temp_cabang']);

        header("Location: 2week.php");
        exit();
    } else {
        $error = "Kode OTP Salah atau Sudah Kadaluarsa (Lebih dari 3 menit)!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP - Raja Emas Indonesia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f1f5; }
        .bg-brand { background-color: #421a40; color: #fff; }
        .btn-brand { background-color: #421a40; color: #fff; }
        .card-otp { max-width: 450px; margin: 60px auto; }
        .otp-input { letter-spacing: 8px; font-size: 1.5rem; text-align: center; }
    </style>
</head>
<body>

<div class="container px-3">
    <div class="card card-otp shadow-lg">
        <div class="card-header bg-brand text-center py-3">
            <h5 class="mb-0 fw-bold">MASUKKAN KODE OTP</h5>
        </div>
        <div class="card-body p-4 text-center">
            <p class="small text-muted mb-1">Kode OTP telah dikirimkan ke WhatsApp Cabang:</p>
            <h6 class="fw-bold mb-3"><?= htmlspecialchars($no_wa); ?> (<?= htmlspecialchars($cabang); ?>)</h6>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger small"><?= $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <input type="text" name="otp_code" maxlength="6" class="form-control otp-input fw-bold" placeholder="000000" required autofocus>
                </div>

                <div class="alert alert-warning py-2 small mb-3">
                    Waktu tersisa: <span id="timer" class="fw-bold text-danger">03:00</span>
                </div>

                <button type="submit" class="btn btn-brand w-100 btn-lg shadow mb-2">Verifikasi OTP</button>
                <a href="login.php" class="text-muted small text-decoration-none">Kirim Ulang / Ganti Nomor</a>
            </form>
        </div>
    </div>
</div>

<!-- COUNTDOWN TIMER 3 MENIT -->
<script>
let timeLeft = 180; // 3 menit dalam detik
const timerElement = document.getElementById('timer');

const countdown = setInterval(() => {
    let minutes = Math.floor(timeLeft / 60);
    let seconds = timeLeft % 60;

    minutes = minutes < 10 ? '0' + minutes : minutes;
    seconds = seconds < 10 ? '0' + seconds : seconds;

    timerElement.textContent = `${minutes}:${seconds}`;

    if (timeLeft <= 0) {
        clearInterval(countdown);
        timerElement.textContent = "EXPIRED";
    }
    timeLeft--;
}, 1000);
</script>

</body>
</html>