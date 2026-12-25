<?php
require_once __DIR__ . '/../../config/database.php';

require_method('GET');
$uid      = require_login($pdo);
$order_id = positive_int($_GET['order_id'] ?? 0);
if ($order_id <= 0) json_error('Order ID harus diisi', 422);

try {
    // Selalu dibatasi user_id dari session: pesanan orang lain = "tidak ditemukan".
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$order_id, $uid]);
    $order = $stmt->fetch();
    if (!$order) json_error('Pesanan tidak ditemukan', 404);

    $stmt = $pdo->prepare("SELECT product_id, product_name, unit_price, quantity, subtotal FROM order_items WHERE order_id = ? ORDER BY id");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT courier, tracking_number, status, shipped_at, estimated_arrival, delivered_at FROM shipping WHERE order_id = ? LIMIT 1");
    $stmt->execute([$order_id]);
    $shipping = $stmt->fetch() ?: null;

    $stmt = $pdo->prepare("SELECT method, amount, status, payment_type, gateway_status, paid_at FROM payments WHERE order_id = ? LIMIT 1");
    $stmt->execute([$order_id]);
    $payment = $stmt->fetch() ?: null;

    json_response(['success' => true, 'message' => 'Detail pesanan berhasil diambil',
        'data' => ['order' => $order, 'items' => $items, 'shipping' => $shipping, 'payment' => $payment]]);
} catch (PDOException $e) {
    error_log('[CHARMY] order detail: ' . $e->getMessage());
    json_error('Gagal mengambil detail pesanan', 500);
}
