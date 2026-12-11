<?php
// =====================================================
// database.php - Konfigurasi database CHARMY (mudah disesuaikan).
// Ubah nilai di bagian PENGATURAN, atau set environment variable
// CHARMY_DB_HOST / CHARMY_DB_NAME / CHARMY_DB_USER / CHARMY_DB_PASS.
// File ini membuat variabel $pdo (PDO) dan memuat helper API.
// =====================================================

// ---------- PENGATURAN ----------
$host     = getenv('CHARMY_DB_HOST') ?: 'localhost';
$dbname   = getenv('CHARMY_DB_NAME') ?: 'charmy_db';
$username = getenv('CHARMY_DB_USER') ?: 'root';
$password = getenv('CHARMY_DB_PASS') !== false ? getenv('CHARMY_DB_PASS') : '';

// true  = (HANYA saat development/XAMPP) tautan reset password ikut dikirim pada respons API
//         dan ditulis ke backend/storage/mail.log karena XAMPP biasanya tidak punya mail server.
// false = (PRODUKSI) tautan hanya dikirim lewat email.
if (!defined('CHARMY_DEV_MODE')) {
    define('CHARMY_DEV_MODE', true);
}
// ---------------------------

require_once __DIR__ . '/../includes/helpers.php';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('[CHARMY] Koneksi database gagal: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Tidak dapat terhubung ke database. Periksa konfigurasi di backend/config/database.php'], 500);
}
