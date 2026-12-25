<?php
// =====================================================================
// API terpadu Admin CHARMY:  /backend/api/admin/index.php?action=NAMA
// SEMUA aksi dilindungi require_admin() di BACKEND (session + role admin dibaca ulang dari database).
// Aksi lama dipertahankan (bentuk respons tetap); aksi baru ditandai [baru].
//   GET : dashboard, products, product, categories, orders, order, customers, customer[baru], report,
//         vouchers[baru], banners[baru], orders_export[baru, CSV], report_export[baru, CSV]
//   POST: product_save, product_delete, stock_update, order_update, category_save[baru], category_delete[baru],
//         customer_toggle[baru], voucher_save[baru], voucher_delete[baru], banner_save[baru], banner_delete[baru]
// =====================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/orders_lib.php';

$adminId = require_admin($pdo);
$action  = strtolower(trim($_GET['action'] ?? ''));

function admin_out($data, string $message = 'Berhasil'): void { json_response(['success' => true, 'message' => $message, 'data' => $data]); }
function admin_slug(string $s): string { $s = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($s))); return trim($s, '-') ?: ('item-' . time()); }
function admin_row(PDO $pdo, string $sql, array $p = []) { $q = $pdo->prepare($sql); $q->execute($p); return $q->fetch(); }
function admin_rows(PDO $pdo, string $sql, array $p = []): array { $q = $pdo->prepare($sql); $q->execute($p); return $q->fetchAll(); }
function admin_date($v): ?string
{
    $v = trim((string)$v);
    if ($v === '') return null;
    $t = strtotime($v);
    if ($t === false) json_error('Format tanggal tidak valid', 422);
    return date('Y-m-d H:i:s', $t);
}
// Gambar hanya boleh berupa path relatif (images/...) atau URL https; mencegah nilai berbahaya
function admin_image($v): ?string
{
    $v = trim((string)$v);
    if ($v === '') return null;
    if (preg_match('#^(images/[A-Za-z0-9._/\-]+|https://[^\s"\'<>]+)$#', $v) && strpos($v, '..') === false) return mb_substr($v, 0, 255);
    json_error('Path/URL gambar tidak valid', 422);
}
function admin_csv(string $name, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
    fputcsv($out, $header);
    foreach ($rows as $r) fputcsv($out, array_values($r));
    exit;
}

try {
    switch ($action) {

    case 'dashboard':
        $one = fn(string $sql, array $p = []) => admin_row($pdo, $sql, $p) ? array_values(admin_row($pdo, $sql, $p))[0] : 0;
        $customers = (int) $one("SELECT COUNT(*) FROM users WHERE role='customer'");
        $products  = (int) $one("SELECT COUNT(*) FROM products WHERE status='aktif'");
        $orders    = (int) $one("SELECT COUNT(*) FROM orders");
        $verify    = (int) $one("SELECT COUNT(*) FROM orders WHERE payment_status='menunggu_verifikasi'");
        $lowStock  = (int) $one("SELECT COUNT(*) FROM products WHERE status='aktif' AND stock <= low_stock_threshold");
        // Pendapatan = pesanan yang sudah dibayar (lunas) dan tidak dibatalkan/di-refund
        $revenue   = (float) $one("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='lunas' AND order_status<>'dibatalkan'");
        $daily  = admin_rows($pdo, "SELECT DATE(ordered_at) day, SUM(total_amount) revenue FROM orders
                                    WHERE payment_status='lunas' AND order_status<>'dibatalkan' AND ordered_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                                    GROUP BY DATE(ordered_at) ORDER BY day");
        $best   = admin_rows($pdo, "SELECT oi.product_name name, SUM(oi.quantity) sold, SUM(oi.subtotal) revenue FROM order_items oi
                                    JOIN orders o ON o.id=oi.order_id WHERE o.payment_status='lunas' AND o.order_status<>'dibatalkan'
                                    GROUP BY oi.product_id, oi.product_name ORDER BY sold DESC LIMIT 5");
        $latest = admin_rows($pdo, "SELECT o.id,o.order_code,o.ordered_at,o.total_amount,o.order_status,o.payment_status,u.name customer
                                    FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.ordered_at DESC LIMIT 8");
        admin_out(compact('customers', 'products', 'orders', 'verify', 'lowStock', 'revenue', 'daily', 'best', 'latest')); break;

    case 'products':
        admin_out(admin_rows($pdo, "SELECT p.*, c.name category_name FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC, p.id DESC")); break;

    case 'product':
        $r = admin_row($pdo, "SELECT * FROM products WHERE id=?", [positive_int($_GET['id'] ?? 0)]);
        if (!$r) json_error('Produk tidak ditemukan', 404);
        admin_out($r); break;

    case 'product_save':
        require_method('POST'); $d = read_json();
        $id = positive_int($d['id'] ?? 0); $name = clean_str($d['name'] ?? '', 120); $cat = positive_int($d['category_id'] ?? 0);
        $price = $d['price'] ?? null; $stock = $d['stock'] ?? 0; $thr = $d['low_stock_threshold'] ?? 10;
        $status = $d['status'] ?? 'aktif'; $desc = clean_str($d['description'] ?? '', 5000); $img = admin_image($d['image'] ?? '');
        if ($name === '' || !$cat || !is_numeric($price) || (float)$price < 0 || !is_numeric($stock) || (int)$stock < 0 || !in_array($status, ['aktif', 'nonaktif'], true))
            json_error('Periksa nama, kategori, harga, stok, dan status produk', 422);
        if (!admin_row($pdo, "SELECT id FROM categories WHERE id=?", [$cat])) json_error('Kategori tidak ditemukan', 422);
        $slug = admin_slug($name);
        if (admin_row($pdo, "SELECT id FROM products WHERE slug=? AND id<>?", [$slug, $id])) $slug .= '-' . substr((string)time(), -5);
        if ($id) {
            $pdo->prepare("UPDATE products SET category_id=?,name=?,slug=?,description=?,price=?,stock=?,low_stock_threshold=?,image=?,status=? WHERE id=?")
                ->execute([$cat, $name, $slug, $desc, (float)$price, (int)$stock, max(0, (int)$thr), $img, $status, $id]);
        } else {
            $pdo->prepare("INSERT INTO products(category_id,name,slug,description,price,stock,low_stock_threshold,image,status) VALUES(?,?,?,?,?,?,?,?,?)")
                ->execute([$cat, $name, $slug, $desc, (float)$price, (int)$stock, max(0, (int)$thr), $img, $status]);
            $id = (int)$pdo->lastInsertId();
        }
        admin_out(['id' => $id], 'Produk berhasil disimpan'); break;

    case 'product_delete':
        // Produk tidak dihapus permanen (riwayat pesanan harus utuh) -> dinonaktifkan.
        require_method('POST'); $id = positive_int(read_json()['id'] ?? 0);
        if (!$id) json_error('ID produk tidak valid', 422);
        $q = $pdo->prepare("UPDATE products SET status='nonaktif' WHERE id=? AND status='aktif'"); $q->execute([$id]);
        if (!$q->rowCount()) json_error('Produk tidak ditemukan atau sudah nonaktif', 404);
        admin_out(null, 'Produk dinonaktifkan'); break;

    case 'stock_update':
        require_method('POST'); $d = read_json(); $id = positive_int($d['id'] ?? 0);
        $stock = $d['stock'] ?? null; $thr = $d['low_stock_threshold'] ?? null;
        if (!$id || !is_numeric($stock) || (int)$stock < 0 || !is_numeric($thr) || (int)$thr < 0) json_error('Data stok tidak valid', 422);
        $pdo->prepare("UPDATE products SET stock=?, low_stock_threshold=? WHERE id=?")->execute([(int)$stock, (int)$thr, $id]);
        admin_out(null, 'Stok berhasil diperbarui'); break;

    // ---------- Kategori ----------
    case 'categories':
        admin_out(admin_rows($pdo, "SELECT c.id, c.name, c.slug, c.description, COUNT(p.id) product_count
                                    FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id, c.name, c.slug, c.description ORDER BY c.name")); break;

    case 'category_save': // [baru]
        require_method('POST'); $d = read_json(); $id = positive_int($d['id'] ?? 0);
        $name = clean_str($d['name'] ?? '', 80); $desc = clean_str($d['description'] ?? '', 255);
        if (str_len($name) < 2) json_error('Nama kategori minimal 2 karakter', 422);
        $slug = admin_slug($name);
        if (admin_row($pdo, "SELECT id FROM categories WHERE (name=? OR slug=?) AND id<>?", [$name, $slug, $id])) json_error('Nama kategori sudah ada', 409);
        if ($id) {
            if (!admin_row($pdo, "SELECT id FROM categories WHERE id=?", [$id])) json_error('Kategori tidak ditemukan', 404);
            $pdo->prepare("UPDATE categories SET name=?, slug=?, description=? WHERE id=?")->execute([$name, $slug, $desc ?: null, $id]);
        } else {
            $pdo->prepare("INSERT INTO categories(name,slug,description) VALUES(?,?,?)")->execute([$name, $slug, $desc ?: null]);
            $id = (int)$pdo->lastInsertId();
        }
        admin_out(['id' => $id], 'Kategori disimpan'); break;

    case 'category_delete': // [baru] hanya kategori tanpa produk
        require_method('POST'); $id = positive_int(read_json()['id'] ?? 0);
        if (admin_row($pdo, "SELECT COUNT(*) c FROM products WHERE category_id=?", [$id])['c'] > 0) json_error('Kategori masih dipakai produk, tidak bisa dihapus', 409);
        $q = $pdo->prepare("DELETE FROM categories WHERE id=?"); $q->execute([$id]);
        if (!$q->rowCount()) json_error('Kategori tidak ditemukan', 404);
        admin_out(null, 'Kategori dihapus'); break;

    // ---------- Pesanan ----------
    case 'orders':
        admin_out(admin_rows($pdo, "SELECT o.id,o.order_code,o.ordered_at,o.total_amount,o.payment_method,o.payment_status,o.order_status,
                                           u.name customer,u.email,u.phone, pay.payment_type
                                    FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN payments pay ON pay.order_id=o.id
                                    ORDER BY o.ordered_at DESC, o.id DESC")); break;

    case 'order':
        $id = positive_int($_GET['id'] ?? 0);
        $order = admin_row($pdo, "SELECT o.*, u.name customer, u.email, u.phone customer_phone, p.status payment_record_status, p.proof_image, p.payer_note,
                                         p.payment_type, p.gateway_status, p.paid_at, s.courier, s.tracking_number, s.status shipping_status
                                  FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN payments p ON p.order_id=o.id LEFT JOIN shipping s ON s.order_id=o.id WHERE o.id=?", [$id]);
        if (!$order) json_error('Pesanan tidak ditemukan', 404);
        $order['items'] = admin_rows($pdo, "SELECT product_name,unit_price,quantity,subtotal FROM order_items WHERE order_id=?", [$id]);
        admin_out($order); break;

    case 'order_update':
        // Body: { id, order_status?, payment_status?, courier?, tracking_number? }
        // Aturan alur status ditegakkan di server (tidak bisa loncat/mundur sembarangan).
        require_method('POST'); $d = read_json();
        $id = positive_int($d['id'] ?? 0);
        $newStatus = $d['order_status'] ?? null; $newPay = $d['payment_status'] ?? null;
        $courier = clean_str($d['courier'] ?? '', 50); $tracking = clean_str($d['tracking_number'] ?? '', 50);
        $okStatus = ['menunggu_pembayaran', 'menunggu_verifikasi', 'diproses', 'dikirim', 'selesai', 'dibatalkan'];
        $okPay = ['menunggu_pembayaran', 'menunggu_verifikasi', 'lunas', 'ditolak', 'kedaluwarsa'];
        if (!$id || ($newStatus !== null && !in_array($newStatus, $okStatus, true)) || ($newPay !== null && !in_array($newPay, $okPay, true))) json_error('Status pesanan tidak valid', 422);

        $pdo->beginTransaction();
        $o = admin_row($pdo, "SELECT id, order_code, user_id, order_status, payment_status FROM orders WHERE id=? FOR UPDATE", [$id]);
        if (!$o) { $pdo->rollBack(); json_error('Pesanan tidak ditemukan', 404); }
        $code = $o['order_code']; $uid = (int)$o['user_id']; $cur = $o['order_status']; $payNow = $o['payment_status'];
        if (in_array($cur, ['selesai', 'dibatalkan'], true)) { $pdo->rollBack(); json_error('Pesanan sudah berstatus akhir dan tidak dapat diubah', 409); }

        // (a) Pembayaran: verifikasi manual / penolakan
        if ($newPay === 'lunas' && $payNow !== 'lunas') {
            $pdo->prepare("UPDATE payments SET status='lunas', paid_at=COALESCE(paid_at,NOW()), verified_by=?, verified_at=NOW() WHERE order_id=?")->execute([$adminId, $id]);
            $pdo->prepare("UPDATE orders SET payment_status='lunas' WHERE id=?")->execute([$id]);
            $payNow = 'lunas';
            add_notification($pdo, $uid, $id, 'pembayaran', 'Pembayaran terverifikasi', "Pembayaran $code terverifikasi. Pesanan sedang diproses.");
            if ($newStatus === null && in_array($cur, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) { $newStatus = 'diproses'; }
        } elseif (in_array($newPay, ['ditolak', 'kedaluwarsa'], true) && $payNow !== 'lunas') {
            order_cancel_core($pdo, $id, $newPay, 'Pembayaran ditolak', "Pembayaran $code ditolak oleh admin. Pesanan dibatalkan.");
            $pdo->commit(); admin_out(null, 'Pesanan berhasil diperbarui');
        } elseif ($newPay !== null && $newPay !== $payNow && $newPay !== 'lunas') {
            $pdo->prepare("UPDATE payments SET status=? WHERE order_id=?")->execute([$newPay, $id]);
            $pdo->prepare("UPDATE orders SET payment_status=? WHERE id=?")->execute([$newPay, $id]);
            $payNow = $newPay;
        }

        // (b) Status pesanan
        if ($newStatus !== null && $newStatus !== $cur) {
            $flow = ['menunggu_pembayaran' => ['diproses', 'dibatalkan'], 'menunggu_verifikasi' => ['diproses', 'dibatalkan'],
                     'diproses' => ['dikirim', 'dibatalkan'], 'dikirim' => ['selesai']];
            if (!in_array($newStatus, $flow[$cur] ?? [], true)) { $pdo->rollBack(); json_error("Status tidak dapat diubah dari '$cur' ke '$newStatus'", 422); }
            if ($newStatus === 'diproses' && $payNow !== 'lunas') { $pdo->rollBack(); json_error('Pesanan baru bisa diproses setelah pembayaran lunas', 422); }
            if ($newStatus === 'dikirim' && ($courier === '' || $tracking === '')) { $pdo->rollBack(); json_error('Kurir dan nomor resi wajib diisi untuk status Dikirim', 422); }

            if ($newStatus === 'dibatalkan') {
                order_cancel_core($pdo, $id, $payNow === 'lunas' ? null : 'ditolak', 'Pesanan dibatalkan', "Pesanan $code dibatalkan oleh admin.");
            } else {
                $pdo->prepare("UPDATE orders SET order_status=? WHERE id=?")->execute([$newStatus, $id]);
                if ($newStatus === 'dikirim') {
                    $pdo->prepare("INSERT INTO shipping(order_id,courier,tracking_number,status,shipped_at,estimated_arrival) VALUES(?,?,?,'dikirim',NOW(),DATE_ADD(CURDATE(), INTERVAL 4 DAY))
                                   ON DUPLICATE KEY UPDATE courier=VALUES(courier), tracking_number=VALUES(tracking_number), status='dikirim', shipped_at=COALESCE(shipped_at,NOW()), estimated_arrival=VALUES(estimated_arrival)")
                        ->execute([$id, $courier, $tracking]);
                    add_notification($pdo, $uid, $id, 'pengiriman', 'Pesanan dikirim', "Pesanan $code dikirim. No. resi $tracking ($courier).");
                } elseif ($newStatus === 'selesai') {
                    $pdo->prepare("UPDATE shipping SET status='diterima', delivered_at=NOW() WHERE order_id=?")->execute([$id]);
                    add_notification($pdo, $uid, $id, 'pesanan', 'Pesanan selesai', "Pesanan $code selesai. Terima kasih sudah berbelanja!");
                }
            }
        } elseif ($cur === 'dikirim' && ($courier !== '' || $tracking !== '')) {   // koreksi data resi
            $pdo->prepare("UPDATE shipping SET courier=COALESCE(NULLIF(?,''),courier), tracking_number=COALESCE(NULLIF(?,''),tracking_number) WHERE order_id=?")->execute([$courier, $tracking, $id]);
        }
        $pdo->commit();
        admin_out(null, 'Pesanan berhasil diperbarui'); break;

    case 'orders_export': // [baru]
        admin_csv('pesanan-' . date('Ymd') . '.csv', ['Kode', 'Pelanggan', 'Tanggal', 'Total (Rp)', 'Pembayaran', 'Status bayar', 'Status pesanan'],
            admin_rows($pdo, "SELECT o.order_code, u.name, o.ordered_at, o.total_amount, COALESCE(pay.payment_type, o.payment_method), o.payment_status, o.order_status
                              FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN payments pay ON pay.order_id=o.id ORDER BY o.ordered_at DESC"));

    // ---------- Pelanggan ----------
    case 'customers':
        admin_out(admin_rows($pdo, "SELECT u.id,u.name,u.email,u.phone,u.is_active,u.created_at,COUNT(o.id) orders_count,
                                           COALESCE(SUM(CASE WHEN o.payment_status='lunas' AND o.order_status<>'dibatalkan' THEN o.total_amount ELSE 0 END),0) total_spent
                                    FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.role='customer' GROUP BY u.id ORDER BY u.created_at DESC")); break;

    case 'customer': // [baru]
        $id = positive_int($_GET['id'] ?? 0);
        $u = admin_row($pdo, "SELECT id,name,email,phone,is_active,created_at FROM users WHERE id=? AND role='customer'", [$id]);
        if (!$u) json_error('Pelanggan tidak ditemukan', 404);
        admin_out(['user' => $u,
                   'addresses' => admin_rows($pdo, "SELECT label,recipient_name,phone,address_line,city,province,postal_code,is_default FROM addresses WHERE user_id=?", [$id]),
                   'orders' => admin_rows($pdo, "SELECT id,order_code,ordered_at,total_amount,order_status,payment_status FROM orders WHERE user_id=? ORDER BY ordered_at DESC", [$id])]); break;

    case 'customer_toggle': // [baru]
        require_method('POST'); $id = positive_int(read_json()['id'] ?? 0);
        $u = admin_row($pdo, "SELECT is_active FROM users WHERE id=? AND role='customer'", [$id]);
        if (!$u) json_error('Pelanggan tidak ditemukan', 404);
        $new = (int)$u['is_active'] === 1 ? 0 : 1;
        $pdo->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$new, $id]);
        admin_out(['is_active' => $new], $new ? 'Akun diaktifkan' : 'Akun dinonaktifkan'); break;

    // ---------- Laporan ----------
    case 'report':
    case 'report_export':
        $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) json_error('Rentang tanggal tidak valid', 422);
        $paid = "o.payment_status='lunas' AND o.order_status<>'dibatalkan' AND DATE(o.ordered_at) BETWEEN ? AND ?";
        $summary = admin_row($pdo, "SELECT COALESCE(SUM(o.total_amount),0) revenue, COUNT(*) orders_count FROM orders o WHERE $paid", [$from, $to]);
        $summary['products_sold'] = (int) admin_row($pdo, "SELECT COALESCE(SUM(oi.quantity),0) qty FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE $paid", [$from, $to])['qty'];
        $summary['average_order'] = $summary['orders_count'] ? (float)$summary['revenue'] / (int)$summary['orders_count'] : 0;
        $summary['all_orders'] = (int) admin_row($pdo, "SELECT COUNT(*) c FROM orders WHERE DATE(ordered_at) BETWEEN ? AND ?", [$from, $to])['c'];
        $daily = admin_rows($pdo, "SELECT DATE(o.ordered_at) day, SUM(o.total_amount) revenue FROM orders o WHERE $paid GROUP BY DATE(o.ordered_at) ORDER BY day", [$from, $to]);
        $best  = admin_rows($pdo, "SELECT oi.product_name name, SUM(oi.quantity) sold, SUM(oi.subtotal) revenue FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE $paid
                                   GROUP BY oi.product_id, oi.product_name ORDER BY sold DESC", [$from, $to]);
        $byStatus = admin_rows($pdo, "SELECT order_status, COUNT(*) n FROM orders WHERE DATE(ordered_at) BETWEEN ? AND ? GROUP BY order_status", [$from, $to]);
        if ($action === 'report_export') {
            admin_csv("laporan-$from-$to.csv", ['Produk', 'Terjual', 'Pendapatan (Rp)'], $best);
        }
        admin_out(['from' => $from, 'to' => $to, 'summary' => $summary, 'daily' => $daily, 'best_sellers' => $best, 'by_status' => $byStatus]); break;

    // ---------- Voucher & banner promo [baru] ----------
    case 'vouchers':
        admin_out(admin_rows($pdo, "SELECT * FROM vouchers ORDER BY id DESC")); break;

    case 'voucher_save':
        require_method('POST'); $d = read_json(); $id = positive_int($d['id'] ?? 0);
        $code = strtoupper(clean_str($d['code'] ?? '', 40)); $type = $d['type'] ?? 'percent';
        $value = $d['value'] ?? null; $min = $d['min_purchase'] ?? 0; $max = $d['max_discount'] ?? null; $quota = $d['quota'] ?? null;
        if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) json_error('Kode voucher 3-40 karakter (huruf besar, angka, - atau _)', 422);
        if (!in_array($type, ['percent', 'fixed'], true) || !is_numeric($value) || (float)$value <= 0 || ($type === 'percent' && (float)$value > 100)) json_error('Jenis/nilai voucher tidak valid', 422);
        if (!is_numeric($min) || (float)$min < 0 || ($max !== null && $max !== '' && (!is_numeric($max) || (float)$max < 0)) || ($quota !== null && $quota !== '' && (!is_numeric($quota) || (int)$quota < 0))) json_error('Minimal belanja/batas/kuota tidak valid', 422);
        if (admin_row($pdo, "SELECT id FROM vouchers WHERE code=? AND id<>?", [$code, $id])) json_error('Kode voucher sudah ada', 409);
        $vals = [$code, clean_str($d['description'] ?? '', 150) ?: null, $type, (float)$value, (float)$min, ($max === null || $max === '') ? null : (float)$max,
                 ($quota === null || $quota === '') ? null : (int)$quota, admin_date($d['starts_at'] ?? ''), admin_date($d['ends_at'] ?? ''), !empty($d['is_active']) ? 1 : 0];
        if ($id) { $pdo->prepare("UPDATE vouchers SET code=?,description=?,type=?,value=?,min_purchase=?,max_discount=?,quota=?,starts_at=?,ends_at=?,is_active=? WHERE id=?")->execute(array_merge($vals, [$id])); }
        else { $pdo->prepare("INSERT INTO vouchers(code,description,type,value,min_purchase,max_discount,quota,starts_at,ends_at,is_active) VALUES(?,?,?,?,?,?,?,?,?,?)")->execute($vals); $id = (int)$pdo->lastInsertId(); }
        admin_out(['id' => $id], 'Voucher disimpan'); break;

    case 'voucher_delete':
        require_method('POST'); $id = positive_int(read_json()['id'] ?? 0);
        // Voucher yang sudah dipakai pesanan hanya dinonaktifkan agar riwayat tetap konsisten
        $pdo->prepare("UPDATE vouchers SET is_active=0 WHERE id=?")->execute([$id]);
        admin_out(null, 'Voucher dinonaktifkan'); break;

    case 'banners':
        admin_out(admin_rows($pdo, "SELECT * FROM banners ORDER BY sort_order ASC, id DESC")); break;

    case 'banner_save':
        require_method('POST'); $d = read_json(); $id = positive_int($d['id'] ?? 0);
        $title = clean_str($d['title'] ?? '', 120);
        if ($title === '') json_error('Judul banner wajib diisi', 422);
        $link = clean_str($d['link_url'] ?? '', 255);
        if ($link !== '' && !preg_match('#^(https://|[A-Za-z0-9._/\-]+\.html(\?[^\s]*)?$)#', $link)) json_error('Tautan banner harus https:// atau halaman .html', 422);
        $vals = [$title, clean_str($d['subtitle'] ?? '', 200) ?: null, admin_image($d['image'] ?? ''), $link ?: null, (int)($d['sort_order'] ?? 0),
                 admin_date($d['starts_at'] ?? ''), admin_date($d['ends_at'] ?? ''), !empty($d['is_active']) ? 1 : 0];
        if ($id) { $pdo->prepare("UPDATE banners SET title=?,subtitle=?,image=?,link_url=?,sort_order=?,starts_at=?,ends_at=?,is_active=? WHERE id=?")->execute(array_merge($vals, [$id])); }
        else { $pdo->prepare("INSERT INTO banners(title,subtitle,image,link_url,sort_order,starts_at,ends_at,is_active) VALUES(?,?,?,?,?,?,?,?)")->execute($vals); $id = (int)$pdo->lastInsertId(); }
        admin_out(['id' => $id], 'Banner disimpan'); break;

    case 'banner_delete':
        require_method('POST'); $id = positive_int(read_json()['id'] ?? 0);
        $q = $pdo->prepare("DELETE FROM banners WHERE id=?"); $q->execute([$id]);
        if (!$q->rowCount()) json_error('Banner tidak ditemukan', 404);
        admin_out(null, 'Banner dihapus'); break;

    default:
        json_error('Aksi admin tidak dikenal', 404);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[CHARMY ADMIN] ' . $e->getMessage());
    json_error('Operasi admin gagal. Periksa log server.', 500);
}
