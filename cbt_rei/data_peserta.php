<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// 1. PROSES SIMPAN/EDIT/IMPORT/HAPUS (Backend Logic)
// --- Tambah Peserta ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_peserta') {
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_peserta']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $batch = (int)$_POST['batch'];
    $cabang = mysqli_real_escape_string($conn, $_POST['cabang']);
    $penempatan = mysqli_real_escape_string($conn, $_POST['penempatan']);

    $conn->query("INSERT INTO peserta (nip, nama_peserta, jabatan, batch, cabang, penempatan) VALUES ('$nip', '$nama', '$jabatan', '$batch', '$cabang', '$penempatan')");
    header("Location: data_peserta.php?msg=added"); exit;
}

// --- Edit Peserta ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_peserta') {
    $id = (int)$_POST['id'];
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_peserta']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $batch = (int)$_POST['batch'];
    $cabang = mysqli_real_escape_string($conn, $_POST['cabang']);
    $penempatan = mysqli_real_escape_string($conn, $_POST['penempatan']);

    $conn->query("UPDATE peserta SET nip='$nip', nama_peserta='$nama', jabatan='$jabatan', batch='$batch', cabang='$cabang', penempatan='$penempatan' WHERE id=$id");
    header("Location: data_peserta.php?msg=updated"); exit;
}

// --- Import CSV ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_peserta') {
    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] === UPLOAD_ERR_OK) {
        $handle = fopen($_FILES['file_excel']['tmp_name'], "r");
        fgetcsv($handle); // skip header
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (count($data) < 6) {
                continue; // lewati baris yang kolomnya tidak lengkap
            }
            $conn->query("INSERT INTO peserta (nip, nama_peserta, jabatan, batch, cabang, penempatan) VALUES ('".addslashes($data[0])."','".addslashes($data[1])."','".addslashes($data[2])."','".addslashes($data[3])."','".addslashes($data[4])."','".addslashes($data[5])."')");
        }
        fclose($handle);
        header("Location: data_peserta.php?msg=imported"); exit;
    }
}

// --- Hapus ---
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $conn->query("DELETE FROM peserta WHERE id=".(int)$_GET['id']);
    header("Location: data_peserta.php?msg=deleted"); exit;
}

// 2. DATA STATISTIK
$total_peserta = $conn->query("SELECT COUNT(*) as total FROM peserta")->fetch_assoc()['total'];
$total_batch = $conn->query("SELECT COUNT(DISTINCT batch) as total FROM peserta")->fetch_assoc()['total'];
// Asumsi ada tabel KKM untuk hitung lulus
$kkm = $conn->query("SELECT nilai_kkm FROM kkm LIMIT 1")->fetch_assoc()['nilai_kkm'] ?? 75;
$total_lulus = $conn->query("SELECT COUNT(DISTINCT id_peserta) as total FROM jawaban_peserta WHERE nilai >= $kkm")->fetch_assoc()['total'];

// Pesan popup sesuai parameter ?msg=
$pesan_sukses = [
    'added'    => 'Peserta baru berhasil ditambahkan.',
    'updated'  => 'Data peserta berhasil diupdate.',
    'imported' => 'Data peserta berhasil diimport.',
    'deleted'  => 'Peserta berhasil dihapus.',
];
$msg_key = $_GET['msg'] ?? '';
$show_success_modal = array_key_exists($msg_key, $pesan_sukses);
$pesan_modal = $show_success_modal ? $pesan_sukses[$msg_key] : '';

// 3. Fitur Pencarian (prepared statement, aman dari SQL Injection)
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

$sql = "SELECT * FROM peserta WHERE nama_peserta LIKE ? OR nip LIKE ? ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$like = "%{$search}%";
$stmt->bind_param("ss", $like, $like);
$stmt->execute();
$result = $stmt->get_result();

// --- Export CSV ---
if (isset($_GET['action']) && $_GET['action'] === 'export') {
    $search_export = isset($_GET['q']) ? trim($_GET['q']) : '';
    $like_export = "%{$search_export}%";

    $sql_export = "SELECT nip, nama_peserta, jabatan, batch, cabang, penempatan FROM peserta WHERE nama_peserta LIKE ? OR nip LIKE ? ORDER BY id DESC";
    $stmt_export = $conn->prepare($sql_export);
    $stmt_export->bind_param("ss", $like_export, $like_export);
    $stmt_export->execute();
    $result_export = $stmt_export->get_result();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=data_peserta_' . date('Y-m-d_His') . '.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['NIP', 'Nama', 'Jabatan', 'Batch', 'Cabang', 'Penempatan']);
    while ($row = $result_export->fetch_assoc()) {
        fputcsv($output, [
            $row['nip'],
            $row['nama_peserta'],
            $row['jabatan'],
            $row['batch'],
            $row['cabang'],
            $row['penempatan'],
        ]);
    }
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Peserta - CBT REI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
      --bg-dark: #230b20;
      --bg-sidebar: #1d091a;
      --gold: #d4af37;
      --gold-hover: #b89628;
      --red-logout: #dc3545;
    }

    body {
      background-color: #f4f5f8;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 0;
    }

    /* Top Navigation Bar Sticky */
    .navbar-custom {
      background-color: var(--bg-dark);
      padding: 12px 30px;
      border-bottom: 2px solid var(--gold);
      position: sticky;
      top: 0;
      z-index: 1000;
      height: 66px;
    }
    .navbar-brand img {
      height: 38px;
    }
    .admin-profile {
      background-color: rgba(255, 255, 255, 0.1);
      padding: 3px 13px;
      border-radius: 30px;
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .avatar-circle {
      width: 38px;
      height: 38px;
      background-color: #e2c044;
      color: #230b20;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      font-size: 1.1rem;
    }

    /* Layout Main Wrapper */
    .wrapper {
      display: flex;
      min-height: calc(100vh - 66px);
    }

    /* Sidebar Styling Sticky */
    .sidebar {
      width: 250px;
      background-color: var(--bg-dark);
      color: #bfaabf;
      flex-shrink: 0;
      padding-top: 20px;
      position: sticky;
      top: 66px;
      height: calc(100vh - 66px);
      overflow-y: auto;
    }
    .sidebar-heading {
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #d4af37;
      padding: 10px 24px;
      font-weight: 700;
    }
    .nav-link-custom {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 24px;
      color: #d8c5d8;
      text-decoration: none;
      font-weight: 600;
      font-size: 0.95rem;
      transition: all 0.2s;
    }
    .nav-link-custom:hover {
      background-color: rgba(255, 255, 255, 0.05);
      color: #ffffff;
    }
    .nav-link-custom.active {
      background-color: rgba(255, 255, 255, 0.12);
      color: #ffffff;
      border-left: 4px solid var(--gold);
    }

    /* Content Area */
    .content {
      flex-grow: 1;
      padding: 30px;
    }

    /* Stat Cards (dipakai di dashboard peserta) */
    .stat-card {
      background: #fff;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.03);
      border-left: 5px solid var(--gold);
    }
    .stat-title {
      font-size: 0.85rem;
      text-transform: uppercase;
      font-weight: 700;
      color: #7f8c8d;
      margin-bottom: 5px;
    }
    .stat-value {
      font-size: 2.2rem;
      font-weight: 800;
      color: #2c3e50;
      margin: 0;
    }

    /* Stat Cards versi alternatif (border warna beda per kartu, siap dipakai bila diperlukan) */
    .card-stat {
      border: none;
      border-radius: 12px;
      background: #ffffff;
      box-shadow: 0 4px 15px rgba(0,0,0,0.03);
      padding: 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: relative;
      overflow: hidden;
    }
    .card-stat::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      bottom: 0;
      width: 5px;
    }
    .card-stat.border-gold::before { background-color: #f1c40f; }
    .card-stat.border-blue::before { background-color: #3498db; }
    .card-stat.border-purple::before { background-color: #8e44ad; }

    .stat-icon {
      width: 54px;
      height: 54px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
    }

    /* Table Card */
    .card-table {
      background: #fff;
      padding: 24px;
      border-radius: 12px;
    }

    /* Search Box */
    .search-wrapper {
      max-width: 400px;
      margin-bottom: 16px;
    }
    .search-wrapper .position-relative i {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: #999;
      font-size: 0.85rem;
    }
    .search-box {
      padding-left: 32px !important;
      border-radius: 20px;
    }

    /* Welcome Card */
    .card-welcome {
      background: #ffffff;
      border-radius: 16px;
      border: none;
      box-shadow: 0 4px 15px rgba(0,0,0,0.03);
      padding: 60px 20px;
      text-align: center;
      margin-top: 30px;
    }
    .welcome-icon {
      font-size: 3rem;
      color: #f1c40f;
      margin-bottom: 15px;
    }
    </style>
</head>
<body>
 <!-- Panggil Component Navbar -->
  <?php include 'navbar.php'; ?>

  <div class="wrapper">
    <!-- Panggil Component Sidebar -->
    <?php include 'sidebar.php'; ?>
    <div class="content">
        <!-- Statistik -->
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="stat-card"><div class="stat-title">TOTAL PESERTA</div><div class="stat-value"><?= $total_peserta ?></div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-title">TOTAL BATCH</div><div class="stat-value"><?= $total_batch ?></div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-title">LULUS</div><div class="stat-value text-success"><?= $total_lulus ?></div></div></div>
        </div>

        <div>
            <form method="GET" class="d-flex search-wrapper" style="gap: 8px;">
                <div class="position-relative flex-grow-1">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" class="form-control form-control-sm search-box" placeholder="Cari nama atau NIP..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-magnifying-glass"></i> Cari
                </button>
                <?php if ($search !== ''): ?>
                <a href="data_peserta.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </div>
        <!-- Tabel -->
        <div class="card-table">
            <div class="d-flex justify-content-between mb-3">
                <h5 class="fw-bold">Daftar Peserta</h5>
                <div>
                        <a href="?action=export<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="btn btn-sm btn-outline-primary">
                         <i class="fa-solid fa-file-export"></i> Export
                        </a>
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalImport">Import</button>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">Tambah</button>
                </div>
            </div>
            <table class="table align-middle">
                <thead><tr><th>NIP</th><th>Nama</th><th>Jabatan</th><th>Batch</th><th>Cabang</th><th>Penempatan</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nip']) ?></td>
                        <td><?= htmlspecialchars($row['nama_peserta']) ?></td>
                        <td><?= htmlspecialchars($row['jabatan']) ?></td>
                        <td><?= htmlspecialchars($row['batch']) ?></td>
                        <td><?= htmlspecialchars($row['cabang']) ?></td>
                        <td><?= htmlspecialchars($row['penempatan']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning btn-edit"
                                data-id="<?= htmlspecialchars($row['id']) ?>"
                                data-nip="<?= htmlspecialchars($row['nip']) ?>"
                                data-nama="<?= htmlspecialchars($row['nama_peserta']) ?>"
                                data-jabatan="<?= htmlspecialchars($row['jabatan']) ?>"
                                data-batch="<?= htmlspecialchars($row['batch']) ?>"
                                data-cabang="<?= htmlspecialchars($row['cabang']) ?>"
                                data-penempatan="<?= htmlspecialchars($row['penempatan']) ?>">Edit</button>
                            <a href="?action=delete&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')">Del</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH PESERTA -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="add_peserta">
            <div class="modal-header"><h5 class="modal-title">Tambah Peserta</h5></div>
            <div class="modal-body">
                <input type="text" name="nip" class="form-control mb-2" placeholder="NIP" required>
                <input type="text" name="nama_peserta" class="form-control mb-2" placeholder="Nama Lengkap" required>
                <input type="text" name="jabatan" class="form-control mb-2" placeholder="Jabatan">
                <input type="number" name="batch" class="form-control mb-2" placeholder="Batch" required>
                <input type="text" name="cabang" class="form-control mb-2" placeholder="Cabang">
                <input type="text" name="penempatan" class="form-control mb-2" placeholder="Penempatan">
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<!-- MODAL EDIT PESERTA -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="edit_peserta">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header"><h5 class="modal-title">Edit Peserta</h5></div>
            <div class="modal-body">
                <input type="text" name="nip" id="edit_nip" class="form-control mb-2" required>
                <input type="text" name="nama_peserta" id="edit_nama" class="form-control mb-2" required>
                <input type="text" name="jabatan" id="edit_jabatan" class="form-control mb-2">
                <input type="number" name="batch" id="edit_batch" class="form-control mb-2">
                <input type="text" name="cabang" id="edit_cabang" class="form-control mb-2">
                <input type="text" name="penempatan" id="edit_penempatan" class="form-control mb-2">
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-warning">Update</button></div>
        </form>
    </div>
</div>

<!-- MODAL IMPORT -->
<div class="modal fade" id="modalImport" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <input type="hidden" name="action" value="import_peserta">
            <div class="modal-header"><h5 class="modal-title">Import CSV</h5></div>
            <div class="modal-body">
                <input type="file" name="file_excel" class="form-control" accept=".csv" required>
                <small class="text-muted">Format: NIP, Nama, Jabatan, Batch, Cabang, Penempatan</small>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-success">Upload</button></div>
        </form>
    </div>
</div>

<!-- MODAL SUKSES (muncul otomatis setelah tambah/update/import/hapus) -->
<div class="modal fade" id="modalSukses" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-body p-4">
                <i class="fa-solid fa-circle-check text-success" style="font-size: 3.5rem;"></i>
                <h5 class="fw-bold mt-3 mb-1">Berhasil!</h5>
                <p class="text-muted mb-0"><?= htmlspecialchars($pesan_modal ?? '') ?></p>
            </div>
            <div class="modal-footer justify-content-center border-0 pt-0 pb-4">
                <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('edit_id').value = btn.dataset.id;
            document.getElementById('edit_nip').value = btn.dataset.nip;
            document.getElementById('edit_nama').value = btn.dataset.nama;
            document.getElementById('edit_jabatan').value = btn.dataset.jabatan;
            document.getElementById('edit_batch').value = btn.dataset.batch;
            document.getElementById('edit_cabang').value = btn.dataset.cabang;
            document.getElementById('edit_penempatan').value = btn.dataset.penempatan;

            new bootstrap.Modal(document.getElementById('modalEdit')).show();
        });
    });

    <?php if ($show_success_modal): ?>
    // Tampilkan modal sukses setelah redirect dari proses tambah/update/import/hapus
    document.addEventListener('DOMContentLoaded', () => {
        new bootstrap.Modal(document.getElementById('modalSukses')).show();
        window.history.replaceState({}, document.title, window.location.pathname);
    });
    <?php endif; ?>
</script>
</body>
</html>