<?php
require_once 'config.php';

$trainer  = trim($_GET['trainer'] ?? '');
$batch_id = (int)($_GET['batch_id'] ?? 0);

if ($trainer === '') {
    die('Trainer tidak ditemukan.');
}

/* =========================
   QUERY
========================= */
$sql = "
SELECT
    et.*,
    eb.nama_batch
FROM evaluasi_trainer et
INNER JOIN evaluasi_batch eb
    ON eb.id = et.batch_id
WHERE et.trainer = ?
";

$params = [$trainer];

if ($batch_id > 0) {
    $sql .= " AND et.batch_id = ? ";
    $params[] = $batch_id;
}

$sql .= " ORDER BY et.created_at DESC ";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

/* =========================
   RATA-RATA
========================= */
$rataIndikator = [];

for ($i = 1; $i <= 10; $i++) {
    $nilai = array_filter(array_column($data, "nilai_$i"), 'is_numeric');

    $rataIndikator[$i] = count($nilai)
        ? round(array_sum($nilai) / count($nilai), 2)
        : 0;
}

$overall = array_filter(array_column($data, 'nilai_keseluruhan'), 'is_numeric');

$rataOverall = count($overall)
    ? round(array_sum($overall) / count($overall), 2)
    : 0;

$namaIndikator = [
    1  => 'Penguasaan trainer terhadap materi',
    2  => 'Kemampuan menjelaskan materi',
    3  => 'Materi mudah dipahami',
    4  => 'Contoh relevan dengan pekerjaan',
    5  => 'Kesempatan bertanya',
    6  => 'Kemampuan menjawab pertanyaan',
    7  => 'Kemampuan mengelola kelas',
    8  => 'Komunikasi trainer',
    9  => 'Penggunaan waktu',
    10 => 'Profesionalisme trainer'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Detail Evaluasi <?= htmlspecialchars($trainer) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root{
    --utama:#421a40;
    --gelap:#2f1230;
    --soft:#f7f0f6;
}

body{
    background:#f4f4f6;
    font-family:Arial,Helvetica,sans-serif;
}

.header{
    background:linear-gradient(135deg,#421a40,#5b2858);
    color:#fff;
    border-radius:18px;
    padding:30px;
    margin-bottom:25px;
}

.card-custom{
    border:none;
    border-radius:16px;
    box-shadow:0 8px 24px rgba(0,0,0,.08);
}

.stat{
    text-align:center;
    padding:18px;
}

.stat h2{
    color:var(--utama);
    font-weight:bold;
    margin:8px 0 0;
}

.table thead{
    background:var(--utama);
    color:#fff;
}

.badge-day{
    background:var(--utama);
}

.btn-utama{
    background:var(--utama);
    color:#fff;
}

.btn-utama:hover{
    background:var(--gelap);
    color:#fff;
}

.comment-box{
    background:#fff;
    border-left:5px solid var(--utama);
    border-radius:10px;
    padding:15px;
    margin-bottom:15px;
}
</style>
</head>

<body>

<div class="container py-4">

<div class="header d-flex justify-content-between align-items-center flex-wrap gap-3">

<div>
    <h2 class="mb-1"><?= htmlspecialchars($trainer) ?></h2>
    <div>Detail Hasil Evaluasi Trainer</div>
</div>

<a href="admin_evaluasi.php?batch_id=<?= $batch_id ?>" class="btn btn-light">
    ← Kembali
</a>

</div>

<!-- Statistik -->
<div class="row g-3 mb-4">

<div class="col-md-4">
<div class="card card-custom stat">
<small class="text-muted">Jumlah Responden</small>
<h2><?= count($data) ?></h2>
</div>
</div>

<div class="col-md-4">
<div class="card card-custom stat">
<small class="text-muted">Rata-rata Overall</small>
<h2><?= number_format($rataOverall,2) ?>/5</h2>
</div>
</div>

<div class="col-md-4">
<div class="card card-custom stat">
<small class="text-muted">Trainer</small>
<h2 style="font-size:22px"><?= htmlspecialchars($trainer) ?></h2>
</div>
</div>

</div>

<!-- Indikator -->
<div class="card card-custom mb-4">

<div class="card-body">

<h5 class="mb-3" style="color:#421a40;">Rata-rata Nilai Setiap Indikator</h5>

<div class="table-responsive">

<table class="table table-bordered align-middle">

<thead>
<tr>
<th width="60">No</th>
<th>Indikator</th>
<th width="120">Nilai</th>
</tr>
</thead>

<tbody>

<?php foreach($namaIndikator as $no=>$nama): ?>

<tr>
<td class="text-center"><?= $no ?></td>
<td><?= htmlspecialchars($nama) ?></td>
<td class="text-center">
<strong><?= number_format($rataIndikator[$no],2) ?></strong>
</td>
</tr>

<?php endforeach; ?>

<tr class="table-light">
<td colspan="2"><strong>Nilai Keseluruhan</strong></td>
<td class="text-center">
<strong><?= number_format($rataOverall,2) ?></strong>
</td>
</tr>

</tbody>

</table>

</div>
</div>
</div>

<!-- Semua Respon -->
<div class="card card-custom">

<div class="card-body">

<h5 class="mb-4" style="color:#421a40;">Komentar & Saran Peserta</h5>

<?php
$ada=false;

foreach($data as $row):

$catTrainer = trim($row['catatan_trainer'] ?? '');
$catRuangan = trim($row['catatan_ruangan'] ?? '');

if($catTrainer==='' && $catRuangan===''){
    continue;
}

$ada=true;
?>

<div class="comment-box">

<div class="d-flex justify-content-between flex-wrap mb-2">

<div>
<strong><?= htmlspecialchars($row['nama_batch']) ?></strong>
<span class="badge badge-day ms-2">
Day <?= $row['day_ke'] ?>
</span>
</div>

<small class="text-muted">
<?= date('d M Y H:i',strtotime($row['created_at'])) ?>
</small>

</div>

<div class="mb-2">
<strong>Materi :</strong>
<?= htmlspecialchars($row['materi']) ?>
</div>

<?php if($catTrainer!=''): ?>
<div class="mb-3">
<div class="fw-semibold text-dark">Catatan untuk Trainer</div>
<div><?= nl2br(htmlspecialchars($catTrainer)) ?></div>
</div>
<?php endif; ?>

<?php if($catRuangan!=''): ?>
<div>
<div class="fw-semibold text-dark">Catatan Ruangan</div>
<div><?= nl2br(htmlspecialchars($catRuangan)) ?></div>
</div>
<?php endif; ?>

</div>

<?php endforeach; ?>

<?php if(!$ada): ?>

<div class="text-center text-muted py-4">
Belum ada komentar dari peserta.
</div>

<?php endif; ?>

</div>
</div>

</div>

</body>
</html>