<?php
require_once __DIR__ . '/../../config/database.php';

require_method('GET');
$uid = require_login($pdo);

try {
    $stmt = $pdo->prepare("
        SELECT w.product_id, w.created_at
        FROM wishlists w
        JOIN products p ON p.id = w.product_id AND p.status = 'aktif'
        WHERE w.user_id = ?
        ORDER BY w.id DESC");
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) $r['product_id'] = (int)$r['product_id'];

    json_response(['success' => true, 'message' => 'Wishlist berhasil diambil', 'total' => count($rows), 'data' => $rows]);
} catch (PDOException $e) {
    error_log('[CHARMY] wishlist index: ' . $e->getMessage());
    json_error('Gagal mengambil wishlist', 500);
}
