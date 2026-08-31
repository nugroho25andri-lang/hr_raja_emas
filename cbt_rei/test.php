<?php
// navbar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================================
// KONEKSI DATABASE
// ==========================================================
require_once __DIR__ . '/config.php';

// Username yang tersimpan saat login
$admin_username = $_SESSION['admin_username'] ?? '';

// Default nama trainer
$admin_name = 'Admin';

// Ambil nama_trainer berdasarkan username
if ($admin_username !== '') {
    $stmt = $conn->prepare("
        SELECT nama_trainer
        FROM admins
        WHERE username = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $admin_username);
    $stmt->execute();

    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();

    if ($admin && !empty($admin['nama_trainer'])) {
        $admin_name = $admin['nama_trainer'];
    }

    $stmt->close();
}

$initial = strtoupper(substr($admin_name, 0, 1));

// Base URL absolut
$base_url = '/hr_raja_emas/cbt_rei';
?>

<!-- Topbar Navbar -->
<nav class="navbar navbar-custom d-flex justify-content-between align-items-center">

  <a class="navbar-brand m-0" href="<?= $base_url ?>/admin.php">
    <img
      src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png"
      alt="Raja Emas Indonesia"
    >
  </a>

  <div class="d-flex align-items-center gap-3">

    <div class="admin-profile">

      <div class="avatar-circle">
        <?= htmlspecialchars($initial) ?>
      </div>

      <div class="text-white text-end lh-1">

        <!-- SEKARANG YANG DITAMPILKAN NAMA TRAINER -->
        <div class="fw-bold">
          <?= htmlspecialchars($admin_name) ?>
        </div>

        <small style="font-size: 0.75rem; color: #d4af37;">
          Administrator CBT
        </small>

      </div>

    </div>

    <a
      href="<?= $base_url ?>/logout.php"
      class="btn btn-danger btn-sm rounded-pill px-3 fw-bold"
    >
      <i class="fa-solid fa-power-off me-1"></i> Logout
    </a>

  </div>

</nav>