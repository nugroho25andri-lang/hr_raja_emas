<?php

require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| Jika sudah punya akses
|--------------------------------------------------------------------------
*/

if (
    isset($_SESSION['evaluasi_access']) &&
    $_SESSION['evaluasi_access'] === true
) {
    header('Location: evaluasi.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $kode = strtoupper(
        trim($_POST['kode_akses'] ?? '')
    );

    if ($kode === '') {

        $error = 'Silakan masukkan kode akses.';

    } else {

        $stmt = $pdo->prepare("
            SELECT
                eka.id,
                eka.batch_id,
                eka.kode_akses,
                eb.nama_batch
            FROM evaluasi_kode_akses eka
            INNER JOIN evaluasi_batch eb
                ON eb.id = eka.batch_id
            WHERE eka.kode_akses = ?
              AND eka.aktif = 1
              AND eb.aktif = 1
            LIMIT 1
        ");

        $stmt->execute([
            $kode
        ]);

        $akses = $stmt->fetch();

        if ($akses) {

            /*
            |--------------------------------------------------------------------------
            | SIMPAN SESSION
            |--------------------------------------------------------------------------
            | Tidak menyimpan nama peserta / NIP.
            | Hanya menyimpan hak akses ke form.
            */

            session_regenerate_id(true);

            $_SESSION['evaluasi_access'] = true;
            $_SESSION['evaluasi_access_id'] =
                (int) $akses['id'];

            $_SESSION['evaluasi_batch_id'] =
                (int) $akses['batch_id'];

            $_SESSION['evaluasi_batch_name'] =
                $akses['nama_batch'];

            header('Location: evaluasi.php');
            exit;

        } else {

            $error =
                'Kode akses tidak valid atau sudah tidak aktif.';

        }
    }
}

?>
<!DOCTYPE html>

<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>
Akses Evaluasi Trainer - Raja Emas Indonesia
</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet">

<style>

:root {
    --rei: #421a40;
    --rei-dark: #30132e;
    --rei-light: #f7f0f6;
}

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    min-height: 100vh;

    display: flex;

    align-items: center;

    justify-content: center;

    background:
        linear-gradient(
            135deg,
            #421a40 0%,
            #5d2859 50%,
            #421a40 100%
        );

    font-family:
        Arial,
        Helvetica,
        sans-serif;
}

.access-container {

    width: 100%;

    max-width: 480px;

    padding: 20px;
}

.access-card {

    background: white;

    border-radius: 22px;

    overflow: hidden;

    box-shadow:
        0 20px 60px rgba(0,0,0,.25);
}

.access-header {

    background: var(--rei);

    padding: 35px 30px 30px;

    text-align: center;

    color: white;
}

.logo {

    width: 280px;

    max-width: 90%;

    height: auto;

    margin-bottom: 20px;
}

.access-header h2 {

    font-size: 24px;

    font-weight: 700;

    margin-bottom: 8px;
}

.access-header p {

    margin: 0;

    opacity: .85;

    font-size: 14px;
}

.access-body {

    padding: 30px;
}

.form-label {

    font-weight: 600;

    color: #333;
}

.form-control {

    height: 52px;

    border-radius: 10px;

    border: 1px solid #ddd;

    font-size: 17px;

    text-align: center;

    letter-spacing: 2px;

    text-transform: uppercase;
}

.form-control:focus {

    border-color: var(--rei);

    box-shadow:
        0 0 0 .2rem rgba(66,26,64,.15);
}

.btn-rei {

    width: 100%;

    height: 52px;

    border: none;

    border-radius: 10px;

    background: var(--rei);

    color: white;

    font-size: 16px;

    font-weight: 700;

    transition: .2s;
}

.btn-rei:hover {

    background: var(--rei-dark);

    color: white;

    transform: translateY(-1px);
}

.info-box {

    background: var(--rei-light);

    border-left: 4px solid var(--rei);

    padding: 15px;

    border-radius: 8px;

    font-size: 13px;

    color: #555;
}

.footer {

    text-align: center;

    font-size: 12px;

    color: #999;

    margin-top: 18px;
}

</style>

</head>

<body>

<div class="access-container">

<div class="access-card">

<div class="access-header">

<img
    src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png"
    class="logo"
    alt="Raja Emas Indonesia"
>

<h2>
Evaluasi Trainer
</h2>

<p>
Training Customer Service Raja Emas.ID
</p>

</div>


<div class="access-body">

<?php if ($error): ?>

<div class="alert alert-danger">

<?= htmlspecialchars($error) ?>

</div>

<?php endif; ?>


<div class="info-box mb-4">

<strong>🔒 Penilaian Bersifat Anonim</strong>

<br><br>

Silakan masukkan kode akses yang diberikan
oleh Trainer / Admin untuk masuk ke form
evaluasi.

<br><br>

Identitas peserta tidak ditampilkan
dalam hasil evaluasi.

</div>


<form method="POST">

<div class="mb-4">

<label class="form-label">

Kode Akses

</label>

<input
    type="text"
    name="kode_akses"
    class="form-control"
    placeholder="MASUKKAN KODE"
    autocomplete="off"
    required
    autofocus
>

</div>


<button
    type="submit"
    class="btn btn-rei"
>

Masuk ke Form Evaluasi

</button>

</form>

<div class="footer">

Raja Emas Indonesia

</div>

</div>

</div>

</div>

<script>

const input =
    document.querySelector(
        'input[name="kode_akses"]'
    );

input.addEventListener(
    'input',
    function() {

        this.value =
            this.value
                .toUpperCase()
                .replace(/\s/g, '');

    }
);

</script>

</body>

</html>