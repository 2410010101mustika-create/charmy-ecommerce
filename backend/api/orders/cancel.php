<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/orders_lib.php';
require_once __DIR__ . '/../../includes/midtrans.php';

require_method('POST');
$uid      = require_login($pdo);
$order_id = positive_int(read_json()['order_id'] ?? 0);
if ($order_id <= 0) json_error('Order ID wajib diisi', 422);

try {
    $stmt = $pdo->prepare("SELECT o.id, o.order_code, o.order_status, o.payment_status, pay.midtrans_order_id
                           FROM orders o LEFT JOIN payments pay ON pay.order_id = o.id
                           WHERE o.id = ? AND o.user_id = ? LIMIT 1");
    $stmt->execute([$order_id, $uid]);
    $order = $stmt->fetch();
    if (!$order) json_error('Pesanan tidak ditemukan', 404);

    // Hanya pesanan yang belum dibayar yang boleh dibatalkan pembeli.
    if ($order['order_status'] !== 'menunggu_pembayaran' || $order['payment_status'] === 'lunas') {
        json_error('Pesanan dengan status ini tidak dapat dibatalkan', 409);
    }

    // Batalkan transaksi di Midtrans (jika ada) agar tidak bisa dibayar setelah dibatalkan. Gagal = tidak menghalangi.
    if (!empty($order['midtrans_order_id']) && midtrans_configured()) {
        try { midtrans_request('POST', '/v2/' . rawurlencode($order['midtrans_order_id']) . '/cancel'); }
        catch (Throwable $e) { error_log('[CHARMY] midtrans cancel: ' . $e->getMessage()); }
    }

    $pdo->beginTransaction();
    order_cancel_core($pdo, $order_id, 'kedaluwarsa', 'Pesanan dibatalkan', 'Pesanan ' . $order['order_code'] . ' telah dibatalkan.');
    $pdo->commit();
    json_response(['success' => true, 'message' => 'Pesanan berhasil dibatalkan']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] cancel: ' . $e->getMessage());
    json_error('Gagal membatalkan pesanan', 500);
}
