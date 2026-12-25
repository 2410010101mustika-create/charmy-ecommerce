<?php
// POST /backend/api/vouchers/validate.php   Body: { "code": "HEMAT10" }
// Pratinjau potongan voucher untuk isi keranjang pengguna. TIDAK memakai kuota; nilai final dihitung saat checkout.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/orders_lib.php';

require_method('POST');
$uid  = require_login($pdo);
$code = clean_str(read_json()['code'] ?? '', 40);
if ($code === '') json_error('Kode voucher wajib diisi', 422);

$stmt = $pdo->prepare("SELECT COALESCE(SUM(p.price * ci.quantity), 0) FROM carts c JOIN cart_items ci ON ci.cart_id = c.id
                       JOIN products p ON p.id = ci.product_id WHERE c.user_id = ? AND p.status = 'aktif'");
$stmt->execute([$uid]);
$subtotal = (float) $stmt->fetchColumn();
if ($subtotal <= 0) json_error('Keranjang masih kosong', 422);
try {
    $r = voucher_discount($pdo, $code, $subtotal, false);
} catch (InvalidArgumentException $e) {
    json_error($e->getMessage(), 422, ['code' => 'invalid_voucher']);
}
$ship = shipping_cost_value();
json_response(['success' => true, 'message' => 'Voucher dapat dipakai', 'data' => [
    'code' => $r['voucher']['code'], 'description' => $r['voucher']['description'],
    'discount' => $r['discount'], 'subtotal' => $subtotal, 'shipping_cost' => $ship, 'total' => $subtotal + $ship - $r['discount'],
]]);
