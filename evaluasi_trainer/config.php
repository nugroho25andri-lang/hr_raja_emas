<?php
// ==========================================================
// DATABASE CONFIGURATION
// Raja Emas Indonesia - CBT REI
// ==========================================================

$host = '127.0.0.1';
$db   = 'db_cbt_rei';
$user = 'root';
$pass = '26reijuara!';
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die(
        'Koneksi database gagal: ' .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
    );
}