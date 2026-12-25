<?php
// =====================================================================
// Membuat / mereset akun ADMIN dari command line (Laragon: menu > Terminal).
//   php backend/tools/create_admin.php email@toko.com "Nama Admin" "KataSandiKuat123"
// Hanya bisa dijalankan dari CLI (bukan lewat browser).
// =====================================================================
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('Hanya untuk command line.'); }
require_once __DIR__ . '/../config/database.php';

$email = strtolower($argv[1] ?? '');
$name  = $argv[2] ?? 'Admin CHARMY';
$pass  = $argv[3] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
    exit("Pemakaian: php create_admin.php email \"Nama\" \"KataSandi (min 8 karakter)\"\n");
}
$hash = password_hash($pass, PASSWORD_DEFAULT);
$s = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$s->execute([$email]);
if ($id = $s->fetchColumn()) {
    $pdo->prepare("UPDATE users SET name = ?, password_hash = ?, role = 'admin', is_active = 1 WHERE id = ?")->execute([$name, $hash, $id]);
    echo "Akun $email diperbarui menjadi admin dengan kata sandi baru.\n";
} else {
    $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?, 'admin')")->execute([$name, $email, $hash]);
    echo "Admin baru dibuat: $email\n";
}
