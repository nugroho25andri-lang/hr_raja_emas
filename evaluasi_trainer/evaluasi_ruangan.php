<?php

require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| WAJIB LOGIN KODE AKSES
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
| BATCH DARI SESSION
|--------------------------------------------------------------------------
*/

$batch_id = (int) ($_SESSION['evaluasi_batch_id'] ?? 0);


if ($batch_id <= 0) {

    session_destroy();

    header('Location: akses.php');

    exit;
}


/*
|--------------------------------------------------------------------------
| VALIDASI BATCH
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        nama_batch
    FROM evaluasi_batch
    WHERE id = ?
      AND aktif = 1
    LIMIT 1
");

$stmt->execute([
    $batch_id
]);

$batch = $stmt->fetch();


if (!$batch) {

    session_destroy();

    header('Location: akses.php');

    exit;
}


$nama_batch = $batch['nama_batch'];

?>

<!DOCTYPE html>

<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<title>
    Penilaian Ruangan - <?= htmlspecialchars($nama_batch) ?>
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<style>

:root {

    --rei: #421a40;

    --rei-dark: #30132e;

    --rei-light: #f7f0f6;

}


body {

    background: #f5f5f7;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

}


.container-evaluasi {

    max-width: 900px;

    margin: 30px auto;

    padding:
        0 15px 50px;

}


.card-main {

    border: none;

    border-radius: 18px;

    overflow: hidden;

    box-shadow:
        0 8px 30px
        rgba(0,0,0,.08);

}


.header {

    background:
        linear-gradient(
            135deg,
            #421a40,
            #5c2857
        );

    padding: 30px;

    color: white;

    text-align: center;

}


.logo {

    width: 280px;

    max-width: 90%;

    margin-bottom: 20px;

}


.form-section {

    padding: 30px;

}


.section-title {

    color: var(--rei);

    font-size: 20px;

    font-weight: 700;

    border-left:
        5px solid var(--rei);

    padding-left: 12px;

    margin-bottom: 25px;

}


.form-label {

    font-weight: 600;

}


.form-control {

    border-radius: 10px;

    min-height: 48px;

}


.info-box {

    background: var(--rei-light);

    border-left:
        5px solid var(--rei);

    padding: 16px;

    border-radius: 10px;

    margin-bottom: 25px;

}


.scale-box {

    background: #f8f9fa;

    border:
        1px solid #e5e5e5;

    border-radius: 10px;

    padding: 15px;

    margin-bottom: 20px;

}


.scale-item {

    display: inline-block;

    margin-right: 15px;

    margin-bottom: 8px;

}


.scale-number {

    display: inline-flex;

    width: 25px;

    height: 25px;

    align-items: center;

    justify-content: center;

    background: var(--rei);

    color: white;

    border-radius: 50%;

    font-size: 12px;

    font-weight: bold;

}


.indicator {

    padding: 20px 0;

    border-bottom:
        1px solid #e7e7e7;

}


.indicator-title {

    font-weight: 600;

    margin-bottom: 15px;

}


.required {

    color: #dc3545;

}


.rating-box {

    display: flex;

    gap: 8px;

    flex-wrap: wrap;

}


.rating-box label {

    cursor: pointer;

}


.rating-box input {

    display: none;

}


.rating-box span {

    width: 58px;

    height: 46px;

    display: flex;

    align-items: center;

    justify-content: center;

    border:
        2px solid #ddd;

    border-radius: 9px;

    font-weight: 700;

    transition: .15s;

}


.rating-box span:hover {

    border-color: var(--rei);

    color: var(--rei);

}


.rating-box input:checked + span {

    background: var(--rei);

    border-color: var(--rei);

    color: white;

}


.btn-submit {

    width: 100%;

    height: 52px;

    border: none;

    border-radius: 10px;

    background: var(--rei);

    color: white;

    font-size: 16px;

    font-weight: 700;

}


.btn-submit:hover {

    background: var(--rei-dark);

}

</style>

</head>


<body>


<div class="container-evaluasi">

<div class="card card-main">


<div class="header">

<img
    src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png"
    alt="Raja Emas Indonesia"
    class="logo"
>

<h2>
    Penilaian Ruangan Training
</h2>

<p>
    <?= htmlspecialchars($nama_batch) ?>
</p>

</div>


<div class="form-section">


<div class="info-box">

<strong>
    🔒 Penilaian Bersifat Anonim
</strong>

<br><br>

Penilaian ini digunakan untuk mengevaluasi kondisi
ruangan dan fasilitas selama kegiatan training.

Silakan memberikan penilaian secara jujur dan objektif.

</div>


<form
    action="submit_evaluasi_ruangan.php"
    method="POST"
    id="formRuangan"
>


<input
    type="hidden"
    name="batch_id"
    value="<?= $batch_id ?>"
>


<h5 class="section-title">

Informasi Penilaian

</h5>


<div class="mb-4">

<label class="form-label">

Batch Training

</label>


<input
    type="text"
    class="form-control"
    value="<?= htmlspecialchars($nama_batch) ?>"
    readonly
>

</div>


<div class="scale-box">

<strong>

Skala Penilaian

</strong>


<div class="mt-2">

<span class="scale-item">
<span class="scale-number">1</span>
Tidak Baik
</span>


<span class="scale-item">
<span class="scale-number">2</span>
Kurang Baik
</span>


<span class="scale-item">
<span class="scale-number">3</span>
Cukup Baik
</span>


<span class="scale-item">
<span class="scale-number">4</span>
Baik
</span>


<span class="scale-item">
<span class="scale-number">5</span>
Sangat Baik
</span>

</div>

</div>


<h5 class="section-title">

Penilaian Ruangan

</h5>


<?php

$pertanyaan = [

    1 => 'Kebersihan ruangan training.',

    2 => 'Kenyamanan ruangan.',

    3 => 'Suhu / AC ruangan.',

    4 => 'Pencahayaan ruangan.',

    5 => 'Kondisi kursi dan meja.',

    6 => 'Ketenangan ruangan.',

    7 => 'Ketersediaan fasilitas training.',

    8 => 'Kualitas perangkat presentasi.',

    9 => 'Kualitas audio / speaker.',

    10 => 'Secara keseluruhan, bagaimana kenyamanan ruang training?'

];


foreach ($pertanyaan as $no => $pertanyaan_text):

?>


<div class="indicator">


<div class="indicator-title">

<?= $no ?>.

<?= htmlspecialchars($pertanyaan_text) ?>

<span class="required">

*

</span>

</div>


<div class="rating-box">


<?php for ($nilai = 1; $nilai <= 5; $nilai++): ?>


<label>

<input
    type="radio"
    name="ruangan_<?= $no ?>"
    value="<?= $nilai ?>"
    required
>

<span>

<?= $nilai ?>

</span>

</label>


<?php endfor; ?>


</div>


</div>


<?php endforeach; ?>


<div class="mt-4">

<label class="form-label">

Catatan / Saran untuk Ruangan

</label>


<textarea
    name="catatan"
    class="form-control"
    rows="5"
    maxlength="2000"
    placeholder="Tuliskan kritik, saran, atau fasilitas yang perlu diperbaiki..."
></textarea>

</div>


<div class="mt-5">

<button
    type="submit"
    class="btn-submit"
    id="btnSubmit"
>

Kirim Penilaian Ruangan

</button>

</div>


</form>


</div>

</div>

</div>


<script>

document
    .getElementById('formRuangan')
    .addEventListener(
        'submit',
        function(e)
        {

            for (
                let i = 1;
                i <= 10;
                i++
            ) {

                const checked =
                    document.querySelector(
                        `input[name="ruangan_${i}"]:checked`
                    );


                if (!checked) {

                    e.preventDefault();

                    alert(
                        'Penilaian nomor '
                        + i
                        + ' belum diisi.'
                    );

                    return;

                }

            }


            const button =
                document.getElementById(
                    'btnSubmit'
                );


            button.disabled = true;


            button.innerHTML =
                'Mengirim Penilaian...';

        }
    );

</script>


</body>

</html>