<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid = require_login($pdo);
$product_id = positive_int(read_json()['product_id'] ?? 0);
if ($product_id <= 0) json_error('product_id tidak valid', 422);

try {
    $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?")->execute([$uid, $product_id]);
    json_response(['success' => true, 'message' => 'Produk dihapus dari wishlist']);
} catch (PDOException $e) {
    error_log('[CHARMY] wishlist remove: ' . $e->getMessage());
    json_error('Gagal menghapus dari wishlist', 500);
}
