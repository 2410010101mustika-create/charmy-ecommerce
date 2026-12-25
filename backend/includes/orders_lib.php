<?php
// =====================================================
// orders_lib.php - logika pesanan yang dipakai bersama (pembatalan, voucher, ongkir).
// =====================================================

function shipping_cost_value(): float
{
    return max(0.0, (float) env('CHARMY_SHIPPING_COST', 10000));
}

// Membatalkan pesanan + mengembalikan stok + voucher. Panggil DI DALAM transaksi yang sudah berjalan.
// $payStatus: 'ditolak' | 'kedaluwarsa' | null (null = pesanan sudah dibayar, status bayar dibiarkan, refund manual)
// Idempoten: pesanan yang sudah dibatalkan tidak diproses lagi. Mengembalikan true bila benar-benar dibatalkan.
function order_cancel_core(PDO $pdo, int $orderId, ?string $payStatus, string $title, string $message): bool
{
    $s = $pdo->prepare('SELECT user_id, order_code, order_status, voucher_code FROM orders WHERE id = ? FOR UPDATE');
    $s->execute([$orderId]);
    $o = $s->fetch();
    if (!$o || $o['order_status'] === 'dibatalkan') return false;

    if ($payStatus === null) {
        $pdo->prepare("UPDATE orders SET order_status = 'dibatalkan' WHERE id = ?")->execute([$orderId]);
    } else {
        $pdo->prepare("UPDATE orders SET order_status = 'dibatalkan', payment_status = ? WHERE id = ?")->execute([$payStatus, $orderId]);
        $pdo->prepare("UPDATE payments SET status = ? WHERE order_id = ?")->execute([$payStatus, $orderId]);
    }
    $pdo->prepare('UPDATE products p JOIN order_items oi ON oi.product_id = p.id SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?')->execute([$orderId]);
    if (!empty($o['voucher_code'])) {
        $pdo->prepare('UPDATE vouchers SET used_count = GREATEST(used_count - 1, 0) WHERE code = ?')->execute([$o['voucher_code']]);
    }
    add_notification($pdo, (int)$o['user_id'], $orderId, 'pembayaran', $title, $message);
    return true;
}

// Menghitung potongan voucher dari data DATABASE. $lock = true -> kunci baris voucher (dalam transaksi checkout).
// Mengembalikan ['voucher' => row, 'discount' => float] atau melempar InvalidArgumentException (pesan siap tampil).
function voucher_discount(PDO $pdo, string $code, float $subtotal, bool $lock = false): array
{
    $code = strtoupper(trim($code));
    $q = $pdo->prepare('SELECT * FROM vouchers WHERE code = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''));
    $q->execute([$code]);
    $v = $q->fetch();
    if (!$v || (int)$v['is_active'] !== 1) throw new InvalidArgumentException('Kode voucher tidak valid');
    $now = date('Y-m-d H:i:s');
    if (!empty($v['starts_at']) && $now < $v['starts_at']) throw new InvalidArgumentException('Voucher belum berlaku');
    if (!empty($v['ends_at']) && $now > $v['ends_at']) throw new InvalidArgumentException('Voucher sudah berakhir');
    if ($v['quota'] !== null && (int)$v['used_count'] >= (int)$v['quota']) throw new InvalidArgumentException('Kuota voucher sudah habis');
    if ($subtotal < (float)$v['min_purchase']) throw new InvalidArgumentException('Minimal belanja ' . rupiah_fmt($v['min_purchase']) . ' untuk voucher ini');

    $disc = $v['type'] === 'percent' ? $subtotal * (float)$v['value'] / 100.0 : (float)$v['value'];
    if ($v['type'] === 'percent' && $v['max_discount'] !== null) $disc = min($disc, (float)$v['max_discount']);
    $disc = floor(min($disc, $subtotal));
    return ['voucher' => $v, 'discount' => max(0.0, $disc)];
}
