<?php
// GET  : data profil pengguna yang login.
// POST : ubah profil {name, email, phone}.
require_once __DIR__ . '/../../config/database.php';

$uid = require_login($pdo);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

if ($method === 'GET') {
    $stmt = $pdo->prepare("SELECT id, name, email, phone, role, created_at FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    $u['id'] = (int)$u['id'];
    json_response(['success' => true, 'message' => 'Profil berhasil diambil', 'data' => $u]);
}

if ($method !== 'POST') { header('Allow: GET, POST'); json_error('Metode tidak didukung', 405); }

$data  = read_json();
$name  = clean_str($data['name'] ?? '');
$email = strtolower(clean_str($data['email'] ?? ''));
$phone = normalize_phone(clean_str($data['phone'] ?? ''));

$errors = [];
if ($name === '' || str_len($name) > 100) $errors['name'] = 'Nama lengkap wajib diisi (maksimal 100 karakter)';
if ($email === '' || str_len($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid';
if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Nomor WhatsApp tidak valid (8-15 digit)';
if ($errors) json_error(reset($errors), 422, ['errors' => $errors]);

try {
    $dup = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
    $dup->execute([$email, $uid]);
    if ($dup->fetch()) json_error('Email sudah dipakai akun lain', 409, ['errors' => ['email' => 'Email sudah dipakai akun lain']]);

    $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?")
        ->execute([$name, $email, $phone !== '' ? $phone : null, $uid]);

    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;

    json_response(['success' => true, 'message' => 'Profil berhasil diperbarui',
        'data' => ['id' => $uid, 'name' => $name, 'email' => $email, 'phone' => $phone !== '' ? $phone : null]]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') json_error('Email sudah dipakai akun lain', 409);
    error_log('[CHARMY] profile: ' . $e->getMessage());
    json_error('Gagal menyimpan profil', 500);
}
