<?php

require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| CEK AKSES
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION['evaluasi_access']) ||
    $_SESSION['evaluasi_access'] !== true
) {
    header('Location: akses.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| JENIS PENILAIAN
|--------------------------------------------------------------------------
*/

$type = $_GET['type'] ?? 'trainer';


if ($type === 'ruangan') {

    $judul = 'Penilaian Ruangan Berhasil Dikirim';

    $pesan = 'Terima kasih. Penilaian Anda terhadap ruangan dan fasilitas training telah berhasil disimpan.';

} else {

    $judul = 'Penilaian Trainer Berhasil Dikirim';

    $pesan = 'Terima kasih. Penilaian Anda terhadap trainer telah berhasil disimpan.';

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<title>Penilaian Berhasil</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<style>

:root {
    --rei: #421a40;
    --rei-dark: #30132e;
}

body {
    background: #f5f5f7;
    font-family: Arial, Helvetica, sans-serif;
}

.container-selesai {
    max-width: 650px;
    margin: 70px auto;
    padding: 0 15px;
}

.card-selesai {
    border: none;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 10px 35px rgba(0,0,0,.10);
}

.header-selesai {
    background: linear-gradient(
        135deg,
        #421a40,
        #5c2857
    );

    color: white;
    text-align: center;
    padding: 35px 20px;
}

.logo {
    width: 260px;
    max-width: 90%;
    margin-bottom: 20px;
}

.content-selesai {
    text-align: center;
    padding: 40px 30px;
}

.icon-success {
    width: 90px;
    height: 90px;

    display: flex;
    align-items: center;
    justify-content: center;

    margin: 0 auto 25px;

    background: #d1e7dd;
    color: #198754;

    border-radius: 50%;

    font-size: 45px;
    font-weight: bold;
}

.content-selesai h2 {
    color: var(--rei);
    font-weight: 700;
    margin-bottom: 20px;
}

.btn-kembali {
    display: inline-block;

    background: var(--rei);
    color: white;

    padding: 13px 30px;

    border-radius: 10px;

    text-decoration: none;

    font-weight: 600;
}

.btn-kembali:hover {
    background: var(--rei-dark);
    color: white;
}

</style>

</head>

<body>

<div class="container-selesai">

    <div class="card card-selesai">

        <div class="header-selesai">

            <img
                src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png"
                alt="Raja Emas Indonesia"
                class="logo"
            >

            <h4 class="mb-0">
                Evaluasi Training
            </h4>

        </div>


        <div class="content-selesai">

            <div class="icon-success">
                ✓
            </div>

            <h2>
                <?= htmlspecialchars($judul) ?>
            </h2>

            <p class="text-muted mb-4">
                <?= htmlspecialchars($pesan) ?>
            </p>

            <a
                href="evaluasi.php"
                class="btn-kembali"
            >
                Kembali ke Evaluasi
            </a>

        </div>

    </div>

</div>

</body>

</html>