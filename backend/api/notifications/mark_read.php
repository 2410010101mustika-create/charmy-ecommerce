<?php
// POST {id: 5}  -> tandai satu notifikasi | POST {all: true} -> tandai semua
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$uid  = require_login($pdo);
$data = read_json();

try {
    if (!empty($data['all'])) {
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$uid]);
    } else {
        $id = positive_int($data['id'] ?? 0);
        if ($id <= 0) json_error('ID notifikasi tidak valid', 422);
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $uid]);
        $chk = $pdo->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
        $chk->execute([$id, $uid]);
        if (!$chk->fetch()) json_error('Notifikasi tidak ditemukan', 404);
    }
    $c = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $c->execute([$uid]);
    json_response(['success' => true, 'message' => 'Notifikasi ditandai sudah dibaca', 'unread_count' => (int)$c->fetchColumn()]);
} catch (PDOException $e) {
    error_log('[CHARMY] mark_read: ' . $e->getMessage());
    json_error('Gagal memperbarui notifikasi', 500);
}
