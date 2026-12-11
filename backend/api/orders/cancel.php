<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid      = require_login($pdo);
$order_id = positive_int(read_json()['order_id'] ?? 0);
if ($order_id <= 0) json_error('Order ID wajib diisi', 422);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, order_code, order_status FROM orders WHERE id = ? AND user_id = ? FOR UPDATE");
    $stmt->execute([$order_id, $uid]);
    $order = $stmt->fetch();
    if (!$order) { $pdo->rollBack(); json_error('Pesanan tidak ditemukan', 404); }

    // Hanya pesanan yang belum dibayar yang boleh dibatalkan pembeli.
    if ($order['order_status'] !== 'menunggu_pembayaran') {
        $pdo->rollBack();
        json_error('Pesanan dengan status ini tidak dapat dibatalkan', 409);
    }

    $pdo->prepare("UPDATE orders SET order_status = 'dibatalkan', payment_status = 'kedaluwarsa' WHERE id = ?")->execute([$order_id]);
    $pdo->prepare("UPDATE payments SET status = 'kedaluwarsa' WHERE order_id = ? AND status = 'menunggu_pembayaran'")->execute([$order_id]);

    // Kembalikan stok
    $items = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY product_id");
    $items->execute([$order_id]);
    $restock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
    foreach ($items->fetchAll() as $it) $restock->execute([$it['quantity'], $it['product_id']]);

    add_notification($pdo, $uid, $order_id, 'pesanan', 'Pesanan dibatalkan', 'Pesanan ' . $order['order_code'] . ' telah dibatalkan.');

    $pdo->commit();
    json_response(['success' => true, 'message' => 'Pesanan berhasil dibatalkan']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] cancel: ' . $e->getMessage());
    json_error('Gagal membatalkan pesanan', 500);
}
