<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$data = read_json();

$email    = strtolower(clean_str($data['email'] ?? ''));
$password = is_string($data['password'] ?? null) ? $data['password'] : '';
$remember = !empty($data['remember']);

if ($email === '' || $password === '') json_error('Email dan kata sandi wajib diisi', 422);

try {
    $stmt = $pdo->prepare("SELECT id, name, email, phone, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Pesan sama untuk email tidak ada / sandi salah (tidak membocorkan akun).
    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_error('Email atau kata sandi salah', 401);
    }
    if ((int)$user['is_active'] !== 1) json_error('Akun tidak aktif', 403);

    // Upgrade hash otomatis jika algoritma default PHP berubah.
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    login_user($user, $remember, $pdo);

    json_response([
        'success' => true,
        'message' => 'Login berhasil',
        'data' => ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email'], 'phone' => $user['phone'], 'role' => $user['role']],
    ]);
} catch (PDOException $e) {
    error_log('[CHARMY] login: ' . $e->getMessage());
    json_error('Login gagal. Silakan coba lagi.', 500);
}
