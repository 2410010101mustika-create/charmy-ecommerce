<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid = require_login($pdo);
$id  = positive_int(read_json()['id'] ?? 0);
if ($id <= 0) json_error('ID alamat tidak valid', 422);

try {
    $pdo->beginTransaction();
    $own = $pdo->prepare("SELECT id FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE");
    $own->execute([$id, $uid]);
    if (!$own->fetch()) { $pdo->rollBack(); json_error('Alamat tidak ditemukan', 404); }

    $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$uid]);
    $pdo->prepare("UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?")->execute([$id, $uid]);
    $pdo->commit();
    json_response(['success' => true, 'message' => 'Alamat utama berhasil diubah']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] address default: ' . $e->getMessage());
    json_error('Gagal mengubah alamat utama', 500);
}
