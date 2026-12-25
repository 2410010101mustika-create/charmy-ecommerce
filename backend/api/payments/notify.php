<?php
// POST /backend/api/payments/notify.php
// URL ini didaftarkan di dashboard Midtrans (Settings > Payment > Notification URL).
// Dipanggil OLEH MIDTRANS (tanpa sesi login). Keaslian dibuktikan dengan signature_key:
//   SHA512(order_id + status_code + gross_amount + ServerKey)
// Pembayaran TIDAK PERNAH dianggap berhasil hanya karena browser kembali ke halaman sukses.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/orders_lib.php';
require_once __DIR__ . '/../../includes/midtrans.php';

require_method('POST');
if (!midtrans_configured()) json_error('Midtrans belum dikonfigurasi', 503);

$n = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($n) || !midtrans_valid_signature($n)) {
    error_log('[CHARMY] notify: signature tidak valid dari ' . ($_SERVER['REMOTE_ADDR'] ?? '?'));
    json_error('Signature tidak valid', 403);
}
try {
    $result = midtrans_apply_status($pdo, $n);
    // Balas 200 agar Midtrans tidak mengulang terus (juga untuk order yang tidak dikenal / duplikat).
    json_response(['success' => true, 'message' => 'OK', 'result' => $result]);
} catch (Throwable $e) {
    error_log('[CHARMY] notify: ' . $e->getMessage());
    json_error('Gagal memproses notifikasi', 500);   // 5xx = Midtrans akan mencoba lagi
}
