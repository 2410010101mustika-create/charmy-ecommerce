<?php
// =====================================================
// database.php - Konfigurasi database CHARMY (mudah disesuaikan).
// Ubah nilai di bagian PENGATURAN, atau set environment variable
// CHARMY_DB_HOST / CHARMY_DB_NAME / CHARMY_DB_USER / CHARMY_DB_PASS.
// File ini membuat variabel $pdo (PDO) dan memuat helper API.
// =====================================================

require_once __DIR__ . '/../includes/env.php';

// ---------- PENGATURAN (dibaca dari .env / environment variable; lihat .env.example) ----------
$host     = env('CHARMY_DB_HOST', 'localhost');
$port     = (int) env('CHARMY_DB_PORT', 3306);
$dbname   = env('CHARMY_DB_NAME', 'charmy_db');
$username = env('CHARMY_DB_USER', 'root');
$password = env('CHARMY_DB_PASS', '');
$sslCa    = env('CHARMY_DB_SSL_CA');          // path file CA (mis. untuk MySQL cloud yang mewajibkan SSL)

// true  = (HANYA saat development) tautan reset password ikut dikirim pada respons API
//         dan ditulis ke backend/storage/mail.log karena Laragon biasanya tidak punya mail server.
// false = (PRODUKSI) tautan hanya dikirim lewat email.
if (!defined('CHARMY_DEV_MODE')) {
    define('CHARMY_DEV_MODE', env_bool('CHARMY_DEV_MODE', false));
}
// ---------------------------

require_once __DIR__ . '/../includes/helpers.php';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        array_filter([
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 10,
            PDO::MYSQL_ATTR_SSL_CA       => $sslCa ?: null,
        ], fn($v) => $v !== null)
    );
} catch (PDOException $e) {
    error_log('[CHARMY] Koneksi database gagal: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Tidak dapat terhubung ke database. Periksa konfigurasi database (.env / environment variable)'], 500);
}
