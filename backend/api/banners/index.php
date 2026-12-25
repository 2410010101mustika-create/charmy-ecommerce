<?php
// GET /backend/api/banners/index.php -> banner promo yang aktif (publik)
require_once __DIR__ . '/../../config/database.php';

require_method('GET');
try {
    $rows = $pdo->query("SELECT id, title, subtitle, image, link_url FROM banners
                         WHERE is_active = 1 AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at >= NOW())
                         ORDER BY sort_order ASC, id DESC")->fetchAll();
    json_response(['success' => true, 'message' => 'OK', 'data' => $rows]);
} catch (PDOException $e) {
    // Tabel belum dimigrasi: tampilkan daftar kosong, bukan error.
    json_response(['success' => true, 'message' => 'OK', 'data' => []]);
}
