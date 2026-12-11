<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid  = require_login($pdo);
$data = read_json();

$product_id = positive_int($data['product_id'] ?? 0);
$quantity   = positive_int($data['quantity'] ?? 0);   // jumlah BARU
if ($product_id <= 0 || $quantity < 1 || $quantity > 99) json_error('Product ID dan jumlah harus diisi dengan benar', 422);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT ci.id, p.stock
        FROM carts c
        JOIN cart_items ci ON ci.cart_id = c.id
        JOIN products p ON p.id = ci.product_id
        WHERE c.user_id = ? AND ci.product_id = ? FOR UPDATE");
    $stmt->execute([$uid, $product_id]);
    $row = $stmt->fetch();
    if (!$row) { $pdo->rollBack(); json_error('Produk tidak ditemukan di keranjang', 404); }

    if ($quantity > (int)$row['stock']) {
        $pdo->rollBack();
        json_error('Jumlah melebihi stok produk (stok tersedia: ' . (int)$row['stock'] . ')', 409);
    }

    $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?")->execute([$quantity, $row['id']]);
    $pdo->commit();

    json_response(['success' => true, 'message' => 'Jumlah produk berhasil diperbarui', 'data' => ['quantity' => $quantity]]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] cart update: ' . $e->getMessage());
    json_error('Gagal memperbarui keranjang', 500);
}
