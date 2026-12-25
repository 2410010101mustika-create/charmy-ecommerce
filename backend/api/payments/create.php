<?php
// POST /backend/api/payments/create.php   Body: { "order_id": 12 }
// Membuat (atau memakai ulang) Snap Token Midtrans untuk pesanan MILIK SENDIRI yang belum dibayar.
// Nominal & item selalu dibaca dari DATABASE; Server Key tidak pernah dikirim ke browser.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/orders_lib.php';
require_once __DIR__ . '/../../includes/midtrans.php';

require_method('POST');
$uid      = require_login($pdo);
$order_id = positive_int(read_json()['order_id'] ?? 0);
if ($order_id <= 0) json_error('Order ID wajib diisi', 422);
if (!midtrans_configured()) json_error('Pembayaran online belum dikonfigurasi di server (kunci Midtrans kosong).', 503, ['code' => 'midtrans_not_configured']);

try {
    $stmt = $pdo->prepare("SELECT o.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone,
                                  pay.id AS pay_id, pay.amount AS pay_amount, pay.midtrans_order_id, pay.snap_token,
                                  pay.gateway_status, pay.created_at AS pay_created
                           FROM orders o JOIN users u ON u.id = o.user_id
                           LEFT JOIN payments pay ON pay.order_id = o.id
                           WHERE o.id = ? AND o.user_id = ? LIMIT 1");
    $stmt->execute([$order_id, $uid]);
    $o = $stmt->fetch();
    if (!$o) json_error('Pesanan tidak ditemukan', 404);
    if ($o['order_status'] !== 'menunggu_pembayaran' || $o['payment_status'] === 'lunas') {
        json_error('Pesanan ini tidak sedang menunggu pembayaran', 409);
    }
    $hosts = midtrans_hosts();
    $reply = fn(string $token) => json_response(['success' => true, 'message' => 'Snap token tersedia',
        'data' => ['token' => $token, 'client_key' => midtrans_client_key(), 'snap_js' => $hosts['snap_js']]]);

    // Pakai ulang token yang masih berlaku (< 23 jam dan belum gagal/kedaluwarsa)
    $fresh = $o['pay_created'] && (time() - strtotime($o['pay_created'])) < 23 * 3600;
    if ($o['snap_token'] && $fresh && !in_array($o['gateway_status'], ['expire', 'cancel', 'deny', 'failure'], true)) {
        $reply($o['snap_token']);
    }

    // Item dari database; total HARUS sama dengan nominal tagihan di tabel orders
    $stmt = $pdo->prepare("SELECT product_id, product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id");
    $stmt->execute([$order_id]);
    $items = [];
    $sum = 0;
    foreach ($stmt->fetchAll() as $it) {
        $price = (int) round((float)$it['unit_price']);
        $items[] = ['id' => (string)$it['product_id'], 'price' => $price, 'quantity' => (int)$it['quantity'], 'name' => mb_substr($it['product_name'], 0, 50)];
        $sum += $price * (int)$it['quantity'];
    }
    $ship = (int) round((float)$o['shipping_cost']);
    if ($ship > 0) { $items[] = ['id' => 'ONGKIR', 'price' => $ship, 'quantity' => 1, 'name' => 'Ongkos kirim']; $sum += $ship; }
    $disc = (int) round((float)$o['discount']);
    if ($disc > 0) { $items[] = ['id' => 'DISKON', 'price' => -$disc, 'quantity' => 1, 'name' => 'Diskon']; $sum -= $disc; }
    $gross = (int) round((float)$o['total_amount']);
    if ($sum !== $gross) json_error('Total pesanan tidak konsisten, hubungi admin', 500);

    // order_id Midtrans harus unik; tambah akhiran bila sebelumnya pernah dipakai (mis. setelah kedaluwarsa)
    $midId = $o['order_code'];
    if (!empty($o['midtrans_order_id'])) $midId = $o['order_code'] . '-' . time();

    $scheme = is_https() ? 'https' : 'http';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'], 4)), '/');
    $base = rtrim((string) env('CHARMY_BASE_URL', $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir), '/');

    $body = [
        'transaction_details' => ['order_id' => $midId, 'gross_amount' => $gross],
        'item_details'        => $items,
        'customer_details'    => [
            'first_name' => mb_substr($o['user_name'], 0, 50), 'email' => $o['user_email'], 'phone' => (string)$o['user_phone'],
            'shipping_address' => ['first_name' => mb_substr($o['shipping_name'], 0, 50), 'phone' => $o['shipping_phone'],
                                   'address' => mb_substr($o['shipping_address'], 0, 200), 'country_code' => 'IDN'],
        ],
        'expiry'    => ['unit' => 'hours', 'duration' => 24],
        'callbacks' => ['finish' => $base . '/frontend/pesanan-detail.html?order_id=' . $order_id],
    ];

    $res = midtrans_request('POST', '/snap/v1/transactions', $body, true);
    if (empty($res['token'])) {
        error_log('[CHARMY] snap error: ' . json_encode($res));
        json_error('Gagal membuat transaksi pembayaran di Midtrans.', 502);
    }
    $pdo->prepare("UPDATE payments SET midtrans_order_id = ?, snap_token = ?, gateway_status = NULL, created_at = NOW() WHERE id = ?")
        ->execute([$midId, $res['token'], $o['pay_id']]);
    $reply($res['token']);
} catch (RuntimeException $e) {
    error_log('[CHARMY] payments/create: ' . $e->getMessage());
    json_error('Layanan pembayaran tidak dapat dihubungi. Coba lagi sebentar.', 502);
} catch (PDOException $e) {
    error_log('[CHARMY] payments/create: ' . $e->getMessage());
    json_error('Gagal menyiapkan pembayaran', 500);
}
