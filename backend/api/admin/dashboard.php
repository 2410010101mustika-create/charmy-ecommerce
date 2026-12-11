
<?php
// Dashboard Admin CHARMY

require_once __DIR__ . '/../../config/database.php';

require_method('GET');

// Hanya admin yang boleh mengakses
$adminId = require_admin($pdo);

try {
    // Total pelanggan
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM users 
        WHERE role = 'customer'
    ");
    $totalCustomers = (int) $stmt->fetchColumn();

    // Total produk aktif
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM products 
        WHERE is_active = 1
    ");
    $totalProducts = (int) $stmt->fetchColumn();

    // Total pesanan
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM orders
    ");
    $totalOrders = (int) $stmt->fetchColumn();

    // Pesanan menunggu pembayaran
    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM orders
        WHERE order_status = 'menunggu_pembayaran'
    ");
    $pendingOrders = (int) $stmt->fetchColumn();

    // Total pendapatan dari pesanan yang sudah dibayar
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(total_amount), 0)
        FROM orders
        WHERE payment_status = 'dibayar'
    ");
    $totalRevenue = (float) $stmt->fetchColumn();

    json_response([
        'success' => true,
        'message' => 'Data dashboard berhasil diambil',
        'data' => [
            'total_customers' => $totalCustomers,
            'total_products' => $totalProducts,
            'total_orders' => $totalOrders,
            'pending_orders' => $pendingOrders,
            'total_revenue' => $totalRevenue
        ]
    ]);
} catch (Throwable $e) {
    error_log('[CHARMY ADMIN DASHBOARD] ' . $e->getMessage());
    json_error('Gagal mengambil data dashboard', 500);
}
