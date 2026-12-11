<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid  = require_login($pdo);
$data = read_json();

$product_id = positive_int($data['product_id'] ?? 0);
$quantity   = positive_int($data['quantity'] ?? 1);
if ($product_id <= 0 || $quantity <= 0 || $quantity > 99) json_error('Data tidak lengkap atau tidak valid', 422);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, stock FROM products WHERE id = ? AND status = 'aktif' FOR UPDATE");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    if (!$product) { $pdo->rollBack(); json_error('Produk tidak ditemukan', 404); }
    if ((int)$product['stock'] <= 0) { $pdo->rollBack(); json_error('Stok produk habis', 409); }

    $pdo->prepare("INSERT INTO carts (user_id) VALUES (?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)")->execute([$uid]);
    $cart_id = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare("SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ? FOR UPDATE");
    $stmt->execute([$cart_id, $product_id]);
    $item = $stmt->fetch();
    $new_quantity = ($item ? (int)$item['quantity'] : 0) + $quantity;

    if ($new_quantity > (int)$product['stock']) {
        $pdo->rollBack();
        json_error('Jumlah melebihi stok produk (stok tersedia: ' . (int)$product['stock'] . ')', 409);
    }

    $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
                   ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)")
        ->execute([$cart_id, $product_id, $new_quantity]);

    $pdo->commit();
    json_response(['success' => true, 'message' => 'Produk berhasil ditambahkan ke keranjang', 'data' => ['quantity' => $new_quantity]]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] cart add: ' . $e->getMessage());
    json_error('Gagal menambahkan produk ke keranjang', 500);
}
