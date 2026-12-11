<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/addresses.php';

require_method('POST');
$uid  = require_login($pdo);
$data = read_json();
$id   = positive_int($data['id'] ?? 0);
if ($id <= 0) json_error('ID alamat tidak valid', 422);
$a = validate_address_input($data);

try {
    $pdo->beginTransaction();

    $own = $pdo->prepare("SELECT id, is_default FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE");
    $own->execute([$id, $uid]);
    $cur = $own->fetch();
    if (!$cur) { $pdo->rollBack(); json_error('Alamat tidak ditemukan', 404); }

    // Alamat utama tidak bisa "dilepas" dari sini; pilih alamat lain sebagai utama.
    $isDefault = ((int)$cur['is_default'] === 1) ? 1 : $a['is_default'];
    if ($isDefault) $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ? AND id <> ?")->execute([$uid, $id]);

    $pdo->prepare("UPDATE addresses SET label=?, recipient_name=?, phone=?, address_line=?, city=?, province=?, postal_code=?, is_default=?
                   WHERE id = ? AND user_id = ?")
        ->execute([$a['label'], $a['recipient_name'], $a['phone'], $a['address_line'], $a['city'], $a['province'], $a['postal_code'], $isDefault, $id, $uid]);
    $pdo->commit();

    json_response(['success' => true, 'message' => 'Alamat berhasil diperbarui']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] address update: ' . $e->getMessage());
    json_error('Gagal memperbarui alamat', 500);
}
