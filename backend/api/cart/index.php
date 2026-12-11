<?php
require_once __DIR__ . '/../../config/database.php';

require_method('GET');
$uid = require_login($pdo);

try {
    $stmt = $pdo->prepare("
        SELECT ci.id, ci.product_id, p.name, p.price, p.stock, p.image, ci.quantity,
               (p.price * ci.quantity) AS subtotal
        FROM carts c
        JOIN cart_items ci ON c.id = ci.cart_id
        JOIN products p ON ci.product_id = p.id
        WHERE c.user_id = ? AND p.status = 'aktif'
        ORDER BY ci.id ASC");
    $stmt->execute([$uid]);
    $items = $stmt->fetchAll();

    $total = 0;
    foreach ($items as &$i) {
        $i['id'] = (int)$i['id']; $i['product_id'] = (int)$i['product_id'];
        $i['quantity'] = (int)$i['quantity']; $i['stock'] = (int)$i['stock'];
        $total += (float)$i['subtotal'];
    }

    json_response(['success' => true, 'message' => 'Data keranjang berhasil diambil', 'data' => $items, 'subtotal' => $total]);
} catch (PDOException $e) {
    error_log('[CHARMY] cart index: ' . $e->getMessage());
    json_error('Gagal mengambil data keranjang', 500);
}
