<?php
// login.php
session_start();
require_once 'config.php';

$error = '';

if (isset($_SESSION['admin_logged_in'])) {
    header("Location: admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            
            // Pengecekan tanpa hash (Plain Text)
            if ($password === $admin['password']) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username']  = $admin['username'];
                $_SESSION['admin_nama']      = $admin['nama_trainer'];
                header("Location: admin.php");
                exit;
            } else {
                $error = 'Kode Akses / Password salah!';
            }
        } else {
            $error = 'Username tidak ditemukan!';
        }
    } else {
        $error = 'Mohon lengkapi username dan kode akses.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin CBT - Raja Emas Indonesia</title>
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome untuk Ikon User & Kunci -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <style>
    body { 
      background-color: #2b1129; 
      min-height: 100vh; 
      display: flex; 
      align-items: center; 
      justify-content: center;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .card-login { 
      width: 100%; 
      max-width: 420px; 
      border-radius: 20px; 
      border: 2px solid #d4af37; 
      background: #ffffff; 
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }
    .card-header-custom {
      background-color: #2b1129;
      color: #ffffff;
      text-align: center;
      padding: 25px 20px 20px;
    }
    .card-header-custom img {
      max-height: 45px;
      margin-bottom: 12px;
    }
    .card-header-custom h4 {
      font-weight: 800;
      font-size: 1.25rem;
      letter-spacing: 0.5px;
      margin: 0;
    }
    .btn-gold { 
      background-color: #e0b135; 
      color: #2b1129; 
      font-weight: 700;
      font-size: 1rem;
      border-radius: 10px;
      padding: 10px;
      border: none;
      transition: all 0.2s ease;
    }
    .btn-gold:hover { 
      background-color: #c79a29; 
      color: #2b1129; 
    }
    .input-group-text {
      background-color: #f8f9fa;
      border-right: none;
      color: #333;
    }
    .form-control {
      border-left: none;
      background-color: #f8f9fa;
    }
    .form-control:focus {
      background-color: #ffffff;
      box-shadow: none;
      border-color: #ced4da;
    }
    .input-group:focus-within .input-group-text {
      background-color: #ffffff;
    }
  </style>
</head>
<body>

  <div class="card card-login">
    <!-- Header Ungu dengan Logo & Judul -->
    <div class="card-header-custom">
      <img src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png" alt="Raja Emas Indonesia">
      <h4>DASHBOARD ADMIN CBT</h4>
    </div>

    <!-- Form Body -->
    <div class="card-body p-4">
      <?php if($error): ?>
        <div class="alert alert-danger py-2 fs-7 text-center"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <!-- Input Username -->
        <div class="mb-3">
          <label class="form-label fw-bold text-secondary fs-7 mb-1">Username Admin</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
            <input type="text" name="username" class="form-control" placeholder="Masukkan Username..." required autofocus>
          </div>
        </div>

        <!-- Input Password / Kode Akses -->
        <div class="mb-4">
          <label class="form-label fw-bold text-secondary fs-7 mb-1">Kode Akses / Token</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-key"></i></span>
            <input type="password" name="password" class="form-control" placeholder="Masukkan Kode Akses..." required>
          </div>
        </div>

        <!-- Tombol Submit -->
        <button type="submit" class="btn btn-gold w-100">
          <i class="fa-solid fa-right-to-bracket me-2"></i>Masuk Panel Admin
        </button>
      </form>
    </div>
  </div>
<script>
  /* ---------------------------------------------------------
   BLOK SHORTCUT KEYBOARD
--------------------------------------------------------- */

document.addEventListener('keydown', function(e) {

    /*
     * F12
     */
    if (e.key === 'F12') {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }


    /*
     * CTRL + SHIFT + I
     * Developer Tools
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        (
            e.key === 'I' ||
            e.key === 'i'
        )
    ) {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }


    /*
     * CTRL + SHIFT + J
     * Console
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        (
            e.key === 'J' ||
            e.key === 'j'
        )
    ) {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }


    /*
     * CTRL + SHIFT + C
     * Inspect Element
     */
    if (
        e.ctrlKey &&
        e.shiftKey &&
        (
            e.key === 'C' ||
            e.key === 'c'
        )
    ) {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }


    /*
     * CTRL + U
     * View Source
     */
    if (
        e.ctrlKey &&
        (
            e.key === 'U' ||
            e.key === 'u'
        )
    ) {

        e.preventDefault();
        e.stopPropagation();

        return false;

    }

}, true);


/* =========================================================
   BLOK DRAG SOURCE
========================================================= */

document.addEventListener('dragstart', function(e) {

    e.preventDefault();

}, true);


/* =========================================================
   BLOK COPY
========================================================= */

document.addEventListener('copy', function(e) {

    e.preventDefault();

}, true);


/* =========================================================
   BLOK CUT
========================================================= */

document.addEventListener('cut', function(e) {

    e.preventDefault();

}, true);


/* =========================================================
   BLOK SELECT
========================================================= */

document.addEventListener('selectstart', function(e) {

    /*
     * Jangan blok select pada input,
     * textarea, dan select.
     */

    const tag =
        e.target.tagName
            ? e.target.tagName.toLowerCase()
            : '';

    if (
        tag === 'input' ||
        tag === 'textarea' ||
        tag === 'select'
    ) {

        return;

    }

    e.preventDefault();

}, true);
</script>
</body>
</html>