<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid = require_login($pdo);
$id  = positive_int(read_json()['id'] ?? 0);
if ($id <= 0) json_error('ID alamat tidak valid', 422);

try {
    $pdo->beginTransaction();

    $own = $pdo->prepare("SELECT id, is_default FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE");
    $own->execute([$id, $uid]);
    $cur = $own->fetch();
    if (!$cur) { $pdo->rollBack(); json_error('Alamat tidak ditemukan', 404); }

    // Pesanan lama menyimpan salinan alamat sendiri (orders.shipping_*), jadi aman dihapus.
    $pdo->prepare("DELETE FROM addresses WHERE id = ? AND user_id = ?")->execute([$id, $uid]);

    if ((int)$cur['is_default'] === 1) {   // jadikan alamat terbaru yang tersisa sebagai utama
        $pdo->prepare("UPDATE addresses SET is_default = 1 WHERE user_id = ? ORDER BY id DESC LIMIT 1")->execute([$uid]);
    }
    $pdo->commit();
    json_response(['success' => true, 'message' => 'Alamat berhasil dihapus']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] address delete: ' . $e->getMessage());
    json_error('Gagal menghapus alamat', 500);
}
