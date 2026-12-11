<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/addresses.php';

require_method('POST');
$uid = require_login($pdo);
$a = validate_address_input(read_json());

try {
    $pdo->beginTransaction();

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM addresses WHERE user_id = ? FOR UPDATE");
    $cnt->execute([$uid]);
    $total = (int)$cnt->fetchColumn();
    if ($total >= 10) { $pdo->rollBack(); json_error('Maksimal 10 alamat tersimpan', 422); }

    if ($total === 0) $a['is_default'] = 1;              // alamat pertama otomatis menjadi utama
    if ($a['is_default']) $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$uid]);

    $pdo->prepare("INSERT INTO addresses (user_id, label, recipient_name, phone, address_line, city, province, postal_code, is_default)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$uid, $a['label'], $a['recipient_name'], $a['phone'], $a['address_line'], $a['city'], $a['province'], $a['postal_code'], $a['is_default']]);
    $id = (int)$pdo->lastInsertId();
    $pdo->commit();

    json_response(['success' => true, 'message' => 'Alamat berhasil ditambahkan', 'data' => ['id' => $id]], 201);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] address create: ' . $e->getMessage());
    json_error('Gagal menyimpan alamat', 500);
}
