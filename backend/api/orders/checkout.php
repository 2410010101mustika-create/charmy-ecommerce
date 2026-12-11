<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid  = require_login($pdo);
$data = read_json();

$allowed_methods = ['transfer_bank', 'e_wallet', 'qris'];
$payment_method  = $data['payment_method'] ?? null;
$address_id      = positive_int($data['address_id'] ?? 0);
$notes           = clean_str($data['notes'] ?? '');

if (!is_string($payment_method) || !in_array($payment_method, $allowed_methods, true)) json_error('Metode pembayaran tidak valid', 422);
if (str_len($notes) > 255) json_error('Catatan maksimal 255 karakter', 422);
$notes = $notes !== '' ? $notes : null;

try {
    $pdo->beginTransaction();

    // 1. Alamat milik pengguna ini (jika tidak dikirim, pakai alamat utama)
    if ($address_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM addresses WHERE id = ? AND user_id = ? LIMIT 1");
        $stmt->execute([$address_id, $uid]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC LIMIT 1");
        $stmt->execute([$uid]);
    }
    $address = $stmt->fetch();
    if (!$address) { $pdo->rollBack(); json_error('Alamat pengiriman belum dipilih atau belum ada. Tambahkan alamat di halaman Profil.', 422, ['code' => 'no_address']); }

    // 2. Isi keranjang + kunci baris produk agar stok konsisten
    $stmt = $pdo->prepare("
        SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock, p.status
        FROM carts c
        JOIN cart_items ci ON ci.cart_id = c.id
        JOIN products p ON p.id = ci.product_id
        WHERE c.user_id = ?
        ORDER BY p.id ASC
        FOR UPDATE");
    $stmt->execute([$uid]);
    $items = $stmt->fetchAll();
    if (!$items) { $pdo->rollBack(); json_error('Keranjang masih kosong', 422); }

    // 3. Validasi stok & hitung subtotal dari HARGA DATABASE (bukan dari klien)
    $subtotal = 0.0;
    foreach ($items as $it) {
        if ($it['status'] !== 'aktif') { $pdo->rollBack(); json_error('Produk "' . $it['name'] . '" sudah tidak tersedia', 409); }
        if ((int)$it['quantity'] > (int)$it['stock']) {
            $pdo->rollBack();
            json_error('Stok "' . $it['name'] . '" tidak mencukupi (tersisa ' . (int)$it['stock'] . ')', 409);
        }
        $subtotal += (float)$it['price'] * (int)$it['quantity'];
    }
    $shipping_cost = 0.0;   // belum ada tabel tarif/voucher di database
    $discount      = 0.0;
    $total_amount  = $subtotal + $shipping_cost - $discount;

    $shipping_address = implode(', ', array_filter([
        $address['address_line'], $address['city'], $address['province'], $address['postal_code'],
    ], fn($v) => $v !== null && $v !== ''));

    // 4. Simpan pesanan dengan kode unik (ulangi jika bentrok)
    $order_id = 0; $order_code = '';
    $ins = $pdo->prepare("
        INSERT INTO orders (order_code, user_id, address_id, shipping_name, shipping_phone, shipping_address,
                            subtotal, shipping_cost, discount, payment_method, payment_status, order_status, notes)
        VALUES (:code, :uid, :aid, :sname, :sphone, :saddr, :sub, :ship, :disc, :method,
                'menunggu_pembayaran', 'menunggu_pembayaran', :notes)");
    for ($try = 0; $try < 10 && $order_id === 0; $try++) {
        $order_code = 'CHM-' . date('YmdHis') . '-' . random_int(100, 999);
        try {
            $ins->execute([
                ':code' => $order_code, ':uid' => $uid, ':aid' => $address['id'],
                ':sname' => $address['recipient_name'], ':sphone' => $address['phone'], ':saddr' => $shipping_address,
                ':sub' => $subtotal, ':ship' => $shipping_cost, ':disc' => $discount,
                ':method' => $payment_method, ':notes' => $notes,
            ]);
            $order_id = (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;   // hanya bentrok kode yang diulang
        }
    }
    if ($order_id === 0) throw new RuntimeException('Gagal membuat nomor pesanan unik');

    // 5. Detail item + kurangi stok (kondisi stock >= qty mencegah stok minus)
    $insItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)");
    $decStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
    foreach ($items as $it) {
        $insItem->execute([$order_id, $it['product_id'], $it['name'], $it['price'], $it['quantity']]);
        $decStock->execute([$it['quantity'], $it['product_id'], $it['quantity']]);
        if ($decStock->rowCount() !== 1) throw new RuntimeException('Stok "' . $it['name'] . '" tidak mencukupi');
    }

    // 6. Pembayaran
    $pdo->prepare("INSERT INTO payments (order_id, method, amount, status) VALUES (?, ?, ?, 'menunggu_pembayaran')")
        ->execute([$order_id, $payment_method, $total_amount]);

    // 7. Kosongkan keranjang
    $pdo->prepare("DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ?")->execute([$uid]);

    // 8. Notifikasi pesanan
    add_notification($pdo, $uid, $order_id, 'pesanan', 'Pesanan berhasil dibuat',
        "Pesanan $order_code senilai " . rupiah_fmt($total_amount) . ' menunggu pembayaran.');

    $pdo->commit();

    json_response([
        'success' => true,
        'message' => 'Checkout berhasil',
        'data' => [
            'order_id' => $order_id, 'order_code' => $order_code,
            'subtotal' => $subtotal, 'shipping_cost' => $shipping_cost, 'discount' => $discount,
            'total_amount' => $total_amount, 'payment_method' => $payment_method,
            'payment_status' => 'menunggu_pembayaran',
        ],
    ], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY] checkout: ' . $e->getMessage());
    json_error('Checkout gagal diproses. Silakan coba lagi.', 500);
}
