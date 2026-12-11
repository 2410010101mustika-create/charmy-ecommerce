<?php
// Mengatur kata sandi baru memakai token sekali pakai dari forgot_password.php.
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$data     = read_json();
$token    = is_string($data['token'] ?? null) ? $data['token'] : '';
$password = is_string($data['password'] ?? null) ? $data['password'] : '';
$confirm  = $data['password_confirm'] ?? null;

if (!preg_match('/^[a-f0-9]{64}$/', $token)) json_error('Tautan reset tidak valid atau sudah kedaluwarsa', 400);
if (strlen($password) < 8) json_error('Kata sandi minimal 8 karakter', 422);
if (strlen($password) > 72) json_error('Kata sandi maksimal 72 karakter', 422);
if ($confirm !== null && $confirm !== $password) json_error('Konfirmasi kata sandi tidak sama', 422);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, user_id FROM password_resets
                           WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE");
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch();
    if (!$row) {
        $pdo->rollBack();
        json_error('Tautan reset tidak valid atau sudah kedaluwarsa', 400);
    }

    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
        ->execute([password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
    $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?")->execute([$row['id']]);
    // Semua token reset lain & sesi "ingat saya" lama dicabut.
    $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([$row['user_id']]);
    $pdo->prepare("DELETE FROM remember_tokens WHERE user_id = ?")->execute([$row['user_id']]);

    $pdo->commit();
    json_response(['success' => true, 'message' => 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] reset_password: ' . $e->getMessage());
    json_error('Gagal mengubah kata sandi. Silakan coba lagi.', 500);
}
