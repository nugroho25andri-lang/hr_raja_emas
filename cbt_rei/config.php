<?php
// config.php

// 1. Pengaturan Database
$host     = 'localhost';
$user     = 'root';       
$password = '26reijuara!';           
$dbname   = 'db_cbt_rei'; 

// 2. Membuat Koneksi Menggunakan MySQLi
$conn = new mysqli($host, $user, $password, $dbname);

// 3. Cek Koneksi Database
if ($conn->connect_error) {
    header('Content-Type: application/json');
    die(json_encode([
        'status'  => 'error',
        'message' => 'Koneksi Database Gagal: ' . $conn->connect_error
    ]));
}

// 4. Set Character Encoding ke UTF-8 (mencegah eror karakter khusus/simbol)
$conn->set_charset('utf8mb4');
?>

