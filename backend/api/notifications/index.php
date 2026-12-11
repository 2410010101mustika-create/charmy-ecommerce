<?php
require_once __DIR__ . '/../../config/database.php';

require_method('GET');
$uid = require_login($pdo);

try {
    $stmt = $pdo->prepare("SELECT id, order_id, type, title, message, is_read, created_at
                           FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100");
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['order_id'] = $r['order_id'] !== null ? (int)$r['order_id'] : null; $r['is_read'] = (int)$r['is_read']; }

    $c = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $c->execute([$uid]);

    json_response(['success' => true, 'message' => 'Notifikasi berhasil diambil', 'unread_count' => (int)$c->fetchColumn(), 'data' => $rows]);
} catch (PDOException $e) {
    error_log('[CHARMY] notifications: ' . $e->getMessage());
    json_error('Gagal mengambil notifikasi', 500);
}
