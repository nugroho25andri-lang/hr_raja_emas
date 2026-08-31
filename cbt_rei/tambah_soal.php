<?php
// kelola_soal.php
session_start();
require_once 'config.php';

// Cek autentikasi admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// 1. Process SIMPAN SOAL BARU (dari Pop-up Modal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_soal') {
    $day        = trim($_POST['day'] ?? 'Day 1');
    $no_soal    = (int)($_POST['no_soal'] ?? 1);
    $pertanyaan = trim($_POST['pertanyaan'] ?? '');
    $kata_kunci = trim($_POST['kata_kunci'] ?? '');
    $bobot      = (int)($_POST['bobot'] ?? 1);

    if (!empty($pertanyaan)) {
        // Cek nama kolom pertanyaan (pertanyaan / pertanyaaan)
        $kolom_soal = 'pertanyaan';
        $res = $conn->query("SHOW COLUMNS FROM soal LIKE 'pertanyaaan'");
        if ($res && $res->num_rows > 0) {
            $kolom_soal = 'pertanyaaan';
        }

        $stmt = $conn->prepare("INSERT INTO soal (day, no_soal, `{$kolom_soal}`, kata_kunci, bobot) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sissi", $day, $no_soal, $pertanyaan, $kata_kunci, $bobot);

        if ($stmt->execute()) {
            header("Location: kelola_soal.php?msg=added");
            exit;
        } else {
            $error_msg = "Gagal menyimpan soal: " . $conn->error;
        }
    }
}

// 2. Process HAPUS SOAL jika ada request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_hapus = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM soal WHERE id = ?");
    $stmt->bind_param("i", $id_hapus);
    if ($stmt->execute()) {
        header("Location: kelola_soal.php?msg=deleted");
        exit;
    }
}

// 3. Ambil Statistik Top Card
$total_soal = 0;
if ($q = $conn->query("SELECT COUNT(*) as total FROM soal")) {
    $total_soal = $q->fetch_assoc()['total'];
}

$jawaban_masuk = 0;
if ($q = $conn->query("SELECT COUNT(*) as total FROM jawaban_peserta")) {
    $jawaban_masuk = $q->fetch_assoc()['total'];
}

$standar_kkm = 675;
if ($q = $conn->query("SELECT nilai_kkm FROM kkm LIMIT 1")) {
    if ($row = $q->fetch_assoc()) {
        $standar_kkm = $row['nilai_kkm'];
    }
}

// 4. Fitur Pencarian
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$where_clause = "";
if (!empty($search)) {
    $search_clean = $conn->real_escape_string($search);
    $where_clause = " WHERE pertanyaaan LIKE '%{$search_clean}%' 
                       OR kata_kunci LIKE '%{$search_clean}%' 
                       OR day LIKE '%{$search_clean}%' ";
}

// 5. Query Ambil Data Bank Soal
$sql = "SELECT * FROM soal {$where_clause} ORDER BY id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Soal Ujian - CBT REI</title>
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome Icons -->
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
    
    /* Sticky Navigation & Sidebar */
    .navbar-custom { 
      background-color: var(--bg-dark); 
      padding: 12px 30px; 
      border-bottom: 2px solid var(--gold); 
      position: sticky;
      top: 0;
      z-index: 1000;
      height: 66px;
    }
    .navbar-brand img { height: 38px; }
    .admin-profile { background-color: rgba(255, 255, 255, 0.1); padding: 6px 16px; border-radius: 30px; display: flex; align-items: center; gap: 12px; }
    .avatar-circle { width: 38px; height: 38px; background-color: #e2c044; color: #230b20; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
    
    .wrapper { display: flex; min-height: calc(100vh - 66px); }
    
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
    .sidebar-heading { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: #d4af37; padding: 10px 24px; font-weight: 700; }
    .nav-link-custom { display: flex; align-items: center; gap: 12px; padding: 12px 24px; color: #d8c5d8; text-decoration: none; font-weight: 600; font-size: 0.95rem; transition: all 0.2s; }
    .nav-link-custom:hover { background-color: rgba(255, 255, 255, 0.05); color: #ffffff; }
    .nav-link-custom.active { background-color: rgba(255, 255, 255, 0.12); color: #ffffff; border-left: 4px solid var(--gold); }
    
    /* Main Content Area */
    .content { flex-grow: 1; padding: 30px; }

    /* Top Stats Cards */
    .stat-card {
      background: #ffffff;
      border-radius: 12px;
      padding: 20px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 4px 15px rgba(0,0,0,0.03);
      border-left: 5px solid transparent;
      height: 100%;
    }
    .stat-card.card-soal { border-left-color: #d4af37; }
    .stat-card.card-jawaban { border-left-color: #007bff; }
    .stat-card.card-kkm { border-left-color: #4a154b; }
    
    .stat-title { font-size: 0.8rem; font-weight: 700; color: #777; text-transform: uppercase; letter-spacing: 0.5px; }
    .stat-value { font-size: 2rem; font-weight: 800; line-height: 1.2; margin-top: 4px; }
    
    .icon-box {
      width: 50px;
      height: 50px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
    }
    .icon-box.yellow { background-color: #fef5d1; color: #d4af37; }
    .icon-box.blue { background-color: #dbeafe; color: #2563eb; }
    .icon-box.purple { background-color: #f3e8ff; color: #6b21a8; }

    /* Table Card */
    .card-table { border: none; border-radius: 12px; background: #ffffff; box-shadow: 0 4px 15px rgba(0,0,0,0.03); padding: 24px; }
    
    .badge-day { background-color: #2b1129; color: #fff; border-radius: 12px; padding: 4px 12px; font-weight: 600; font-size: 0.8rem; }
    
    /* Action Buttons */
    .btn-action-edit {
      border: 1px solid #ffc107;
      color: #b58100;
      background: #fff;
      border-radius: 6px;
      width: 32px;
      height: 32px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
    }
    .btn-action-edit:hover { background: #ffc107; color: #fff; }
    
    .btn-action-delete {
      border: 1px solid #dc3545;
      color: #dc3545;
      background: #fff;
      border-radius: 6px;
      width: 32px;
      height: 32px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
    }
    .btn-action-delete:hover { background: #dc3545; color: #fff; }

    .search-box { width: 220px; border-radius: 6px; border: 1px solid #ced4da; }
    .btn-tambah { background-color: #d4af37; border: none; color: #000; font-weight: 600; }
    .btn-tambah:hover { background-color: #c09d2e; color: #000; }
    .btn-import { border: 1px solid #198754; color: #198754; font-weight: 600; background: transparent; }
    .btn-import:hover { background: #198754; color: #fff; }
    
    .text-keywords { color: #6c757d; font-size: 0.9rem; line-height: 1.3; max-width: 250px; }
  </style>
</head>
<body>

  <!-- Include Navbar -->
  <?php include 'navbar.php'; ?>

  <div class="wrapper">
    <!-- Include Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="content">
      
      <!-- 3 Card Statistik Atas -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="stat-card card-soal">
            <div>
              <div class="stat-title">TOTAL SOAL</div>
              <div class="stat-value text-dark"><?= $total_soal ?></div>
            </div>
            <div class="icon-box yellow">
              <i class="fa-regular fa-file-lines"></i>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card card-jawaban">
            <div>
              <div class="stat-title">JAWABAN MASUK</div>
              <div class="stat-value text-primary"><?= $jawaban_masuk ?></div>
            </div>
            <div class="icon-box blue">
              <i class="fa-regular fa-rectangle-list"></i>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card card-kkm">
            <div>
              <div class="stat-title">STANDAR KKM</div>
              <div class="stat-value text-dark"><?= $standar_kkm ?></div>
            </div>
            <div class="icon-box purple">
              <i class="fa-solid fa-award"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- Card Table Daftar Bank Soal -->
      <div class="card-table">
        
        <!-- Baris Header Tabel & Action Buttons -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
          <h5 class="fw-bold m-0 text-dark">
            <i class="fa-solid fa-table-cells text-dark me-2"></i>Daftar Bank Soal
          </h5>
          <div class="d-flex align-items-center gap-2">
            <form method="GET" class="m-0">
              <input type="text" name="q" class="form-control form-control-sm search-box" placeholder="Cari soal..." value="<?= htmlspecialchars($search) ?>">
            </form>
          </div>
            <!-- TOMBOL DIUBAH MENJADI TRIGGER POP-UP MODAL -->
            <button type="button" class="btn btn-tambah btn-sm px-3 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahSoal">
              <i class="fa-solid fa-plus"></i> Tambah Soal
            </button>

            <a href="import_soal.php" class="btn btn-import btn-sm px-3 d-flex align-items-center gap-1">
              <i class="fa-regular fa-file-excel"></i> Import Excel
            </a>
          </div>
        </div>

        <!-- Notification Message -->
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'added'): ?>
          <div class="alert alert-success alert-dismissible fade show py-2 fs-7" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i> Soal baru berhasil ditambahkan!
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
          <div class="alert alert-danger alert-dismissible fade show py-2 fs-7" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i> Soal berhasil dihapus!
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

        <?php if (isset($error_msg)): ?>
          <div class="alert alert-warning alert-dismissible fade show py-2 fs-7" role="alert">
            <?= htmlspecialchars($error_msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

        <!-- Table Data Soal -->
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr class="text-dark border-bottom fw-bold fs-7">
                <th style="width: 10%;">Hari</th>
                <th style="width: 50%;">Pertanyaan</th>
                <th style="width: 25%;">Kata Kunci</th>
                <th style="width: 7%; text-align: center;">Bobot</th>
                <th style="width: 8%; text-align: center;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                  <tr>
                    <td>
                      <span class="badge badge-day"><?= htmlspecialchars($row['day'] ?? 'Day 1') ?></span>
                    </td>
                    <td class="fw-semibold text-dark fs-6" style="line-height: 1.4;">
                      <?= htmlspecialchars($row['pertanyaan'] ?? $row['pertanyaaan'] ?? '') ?>
                    </td>
                    <td>
                      <div class="text-keywords">
                        <?= htmlspecialchars($row['kata_kunci'] ?? '-') ?>
                      </div>
                    </td>
                    <td class="text-center fw-bold fs-6">
                      <?= htmlspecialchars($row['bobot'] ?? '1') ?>
                    </td>
                    <td class="text-center">
                      <div class="d-flex justify-content-center gap-1">
                        <a href="edit_soal.php?id=<?= $row['id'] ?>" class="btn-action-edit" title="Edit Soal">
                          <i class="fa-regular fa-pen-to-square"></i>
                        </a>
                        <a href="kelola_soal.php?action=delete&id=<?= $row['id'] ?>" class="btn-action-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus soal ini?');" title="Hapus Soal">
                          <i class="fa-regular fa-trash-can"></i>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">Belum ada data bank soal.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

      </div>
    </div>
  </div>

  <!-- ================= POP-UP MODAL TAMBAH SOAL ================= -->
  <div class="modal fade" id="modalTambahSoal" tabindex="-1" aria-labelledby="modalTambahSoalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow">
        
        <!-- Header Modal -->
        <div class="modal-header text-white" style="background-color: var(--bg-dark); border-bottom: 2px solid var(--gold);">
          <h5 class="modal-header-title modal-title fw-bold fs-6" id="modalTambahSoalLabel">
            <i class="fa-solid fa-plus-circle text-warning me-2"></i>Tambah Soal Ujian Baru
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <!-- Form Tambah Soal -->
        <form action="kelola_soal.php" method="POST">
          <input type="hidden" name="action" value="add_soal">
          
          <div class="modal-body p-4">
            <div class="row g-3">
              
              <!-- Pilihan Hari / Day -->
              <div class="col-md-4">
                <label class="form-label fw-bold text-dark fs-7">Hari (Day)</label>
                <select name="day" class="form-select form-select-sm" required>
                  <option value="Day 1">Day 1</option>
                  <option value="Day 2">Day 2</option>
                  <option value="Day 3">Day 3</option>
                  <option value="Day 4">Day 4</option>
                  <option value="Day 5">Day 5</option>
                  <option value="Ia day 1"> Ia Day 1</option>
                </select>
              </div> 

              <!-- Nomor Soal -->
              <div class="col-md-4">
                <label class="form-label fw-bold text-dark fs-7">Nomor Soal</label>
                <input type="number" name="no_soal" class="form-control form-control-sm" value="1" min="1" required>
              </div>

              <!-- Bobot Nilai -->
              <div class="col-md-4">
                <label class="form-label fw-bold text-dark fs-7">Bobot Soal</label>
                <input type="number" name="bobot" class="form-control form-control-sm" value="1" min="1" required>
              </div>

              <!-- Teks Pertanyaan -->
              <div class="col-12">
                <label class="form-label fw-bold text-dark fs-7">Pertanyaan Soal</label>
                <textarea name="pertanyaan" class="form-control form-control-sm" rows="4" placeholder="Ketikkan teks pertanyaan soal..." required></textarea>
              </div>

              <!-- Kata Kunci Auto-Grading -->
              <div class="col-12">
                <label class="form-label fw-bold text-dark fs-7">Kata Kunci (Kunci Jawaban Auto-Grading)</label>
                <input type="text" name="kata_kunci" class="form-control form-control-sm" placeholder="Contoh: emas, murni, 24 karat (Pisahkan dengan koma)">
                <small class="text-muted fs-7">Kata kunci ini dipakai oleh sistem koreksi otomatis.</small>
              </div>

            </div>
          </div>

          <!-- Footer Modal -->
          <div class="modal-footer bg-light">
            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-tambah btn-sm px-4">
              <i class="fa-solid fa-save me-1"></i> Simpan Soal
            </button>
          </div>

        </form>
      </div>
    </div>
  </div>
  <!-- ================= END POP-UP MODAL ================= -->

  <!-- Bootstrap 5 JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>