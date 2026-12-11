<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$data = read_json();

$name     = clean_str($data['name'] ?? '');
$email    = strtolower(clean_str($data['email'] ?? ''));
$password = is_string($data['password'] ?? null) ? $data['password'] : '';
$confirm  = $data['password_confirm'] ?? null;
$phone    = normalize_phone(clean_str($data['phone'] ?? ''));

$errors = [];
if ($name === '' || str_len($name) > 100) $errors['name'] = 'Nama lengkap wajib diisi (maksimal 100 karakter)';
if ($email === '' || str_len($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid';
if (strlen($password) < 8) $errors['password'] = 'Kata sandi minimal 8 karakter';
if (strlen($password) > 72) $errors['password'] = 'Kata sandi maksimal 72 karakter';
if ($confirm !== null && $confirm !== $password) $errors['password_confirm'] = 'Konfirmasi kata sandi tidak sama';
if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Nomor WhatsApp tidak valid (8-15 digit)';
if ($errors) json_error(reset($errors), 422, ['errors' => $errors]);

try {
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->execute([$email]);
    if ($check->fetch()) json_error('Email sudah terdaftar', 409, ['errors' => ['email' => 'Email sudah terdaftar']]);

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, role, is_active) VALUES (?, ?, ?, ?, 'customer', 1)");
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone !== '' ? $phone : null]);
    $id = (int)$pdo->lastInsertId();

    // Setelah daftar, pengguna langsung masuk.
    login_user(['id' => $id, 'name' => $name, 'email' => $email, 'role' => 'customer'], false, $pdo);

    json_response([
        'success' => true,
        'message' => 'Registrasi berhasil',
        'data' => ['id' => $id, 'name' => $name, 'email' => $email, 'phone' => $phone !== '' ? $phone : null, 'role' => 'customer'],
    ], 201);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') json_error('Email sudah terdaftar', 409, ['errors' => ['email' => 'Email sudah terdaftar']]);
    error_log('[CHARMY] register: ' . $e->getMessage());
    json_error('Registrasi gagal. Silakan coba lagi.', 500);
}
