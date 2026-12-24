<?php
// Dipanggil di AWAL setiap halaman admin (server-side). Yang bukan admin tidak menerima HTML panel admin.
// Data tetap dilindungi lagi di API (backend/api/admin/*.php memakai require_admin()).
require_once __DIR__ . '/../../backend/config/database.php';
$ADMIN = null;
$uid = current_user_id($pdo);
if ($uid) {
    $q = $pdo->prepare("SELECT id, name, role FROM users WHERE id = ? AND is_active = 1 LIMIT 1");
    $q->execute([$uid]);
    $ADMIN = $q->fetch() ?: null;
}
if (!$ADMIN || $ADMIN['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
header('Cache-Control: no-store');
