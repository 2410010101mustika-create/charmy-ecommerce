<?php
// GET /backend/api/health.php -> pemeriksaan kesehatan (dipakai Render). Tidak membuka detail rahasia.
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../includes/env.php';
$ok = true; $db = 'skip';
if (isset($_GET['db'])) {                                  // ?db=1 -> sekaligus cek koneksi database
    try {
        require_once __DIR__ . '/../config/database.php';
        $pdo->query('SELECT 1');
        $db = 'ok';
        try { $pdo->query('SELECT voucher_code FROM orders LIMIT 0'); $pdo->query('SELECT midtrans_order_id FROM payments LIMIT 0'); $migrated = true; }
        catch (Throwable $e) { $migrated = false; $ok = false; }
    } catch (Throwable $e) { $ok = false; $db = 'error'; }
}
http_response_code($ok ? 200 : 503);
echo json_encode(['status' => $ok ? 'ok' : 'error', 'database' => $db, 'migrations' => isset($migrated) ? ($migrated ? 'ok' : 'belum dijalankan') : 'skip', 'time' => gmdate('c')]);
