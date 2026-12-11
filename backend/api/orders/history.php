<?php
require_once __DIR__ . '/../../config/database.php';

require_method('GET');
$uid = require_login($pdo);

try {
    $stmt = $pdo->prepare("
        SELECT id, order_code, subtotal, shipping_cost, discount, total_amount,
               payment_method, payment_status, order_status, ordered_at
        FROM orders WHERE user_id = ? ORDER BY ordered_at DESC, id DESC");
    $stmt->execute([$uid]);
    $orders = $stmt->fetchAll();

    // Ringkasan item tiap pesanan dalam satu query (menghindari N+1 di frontend)
    $byOrder = [];
    if ($orders) {
        $ids = array_map(fn($o) => (int)$o['id'], $orders);
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $q = $pdo->prepare("SELECT order_id, product_id, product_name, unit_price, quantity, subtotal
                            FROM order_items WHERE order_id IN ($in) ORDER BY id");
        $q->execute($ids);
        foreach ($q->fetchAll() as $it) $byOrder[(int)$it['order_id']][] = $it;
    }
    foreach ($orders as &$o) { $o['id'] = (int)$o['id']; $o['items'] = $byOrder[$o['id']] ?? []; }

    json_response(['success' => true, 'message' => 'Riwayat pesanan berhasil diambil', 'data' => $orders]);
} catch (PDOException $e) {
    error_log('[CHARMY] history: ' . $e->getMessage());
    json_error('Gagal mengambil riwayat pesanan', 500);
}
