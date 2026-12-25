<?php
// POST /backend/api/payments/sync.php   Body: { "order_id": 12 }
// Menanyakan status transaksi LANGSUNG ke Midtrans (Status API, memakai Server Key di backend)
// lalu memperbarui database. Berguna di localhost (webhook tidak bisa menjangkau komputer lokal)
// dan sebagai cadangan jika notifikasi terlambat. Status TIDAK dipercaya dari browser.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/orders_lib.php';
require_once __DIR__ . '/../../includes/midtrans.php';

require_method('POST');
$uid      = require_login($pdo);
$order_id = positive_int(read_json()['order_id'] ?? 0);
if ($order_id <= 0) json_error('Order ID wajib diisi', 422);
if (!midtrans_configured()) json_error('Midtrans belum dikonfigurasi', 503);

$stmt = $pdo->prepare("SELECT pay.midtrans_order_id FROM orders o JOIN payments pay ON pay.order_id = o.id WHERE o.id = ? AND o.user_id = ? LIMIT 1");
$stmt->execute([$order_id, $uid]);
$row = $stmt->fetch();
if (!$row) json_error('Pesanan tidak ditemukan', 404);
if (empty($row['midtrans_order_id'])) json_response(['success' => true, 'message' => 'Belum ada transaksi Midtrans', 'data' => ['result' => 'none']]);

try {
    $res = midtrans_request('GET', '/v2/' . rawurlencode($row['midtrans_order_id']) . '/status');
    if (!isset($res['transaction_status'])) {          // 404 = pelanggan belum memilih metode pembayaran
        json_response(['success' => true, 'message' => 'Belum ada pembayaran tercatat', 'data' => ['result' => 'pending']]);
    }
    // Status API tidak selalu menyertakan signature_key yang sama; nominal & order tetap divalidasi di database.
    $result = midtrans_apply_status($pdo, $res, false);
    json_response(['success' => true, 'message' => 'Status pembayaran diperbarui', 'data' => ['result' => $result]]);
} catch (RuntimeException $e) {
    error_log('[CHARMY] payments/sync: ' . $e->getMessage());
    json_error('Layanan pembayaran tidak dapat dihubungi', 502);
}
