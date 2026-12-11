<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid = require_login($pdo);
$product_id = positive_int(read_json()['product_id'] ?? 0);
if ($product_id <= 0) json_error('product_id tidak valid', 422);

try {
    $p = $pdo->prepare("SELECT id FROM products WHERE id = ? AND status = 'aktif' LIMIT 1");
    $p->execute([$product_id]);
    if (!$p->fetch()) json_error('Produk tidak ditemukan', 404);

    // UNIQUE (user_id, product_id) -> menambah dua kali tidak membuat duplikat
    $pdo->prepare("INSERT INTO wishlists (user_id, product_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = id")->execute([$uid, $product_id]);
    json_response(['success' => true, 'message' => 'Produk disimpan ke wishlist']);
} catch (PDOException $e) {
    error_log('[CHARMY] wishlist add: ' . $e->getMessage());
    json_error('Gagal menyimpan ke wishlist', 500);
}
