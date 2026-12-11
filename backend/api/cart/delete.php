<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid = require_login($pdo);
$product_id = positive_int(read_json()['product_id'] ?? 0);
if ($product_id <= 0) json_error('product_id wajib diisi', 422);

try {
    $stmt = $pdo->prepare("DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ? AND ci.product_id = ?");
    $stmt->execute([$uid, $product_id]);

    if ($stmt->rowCount() === 0) json_error('Produk tidak ditemukan di keranjang', 404);
    json_response(['success' => true, 'message' => 'Produk berhasil dihapus dari keranjang']);
} catch (PDOException $e) {
    error_log('[CHARMY] cart delete: ' . $e->getMessage());
    json_error('Gagal menghapus produk dari keranjang', 500);
}
