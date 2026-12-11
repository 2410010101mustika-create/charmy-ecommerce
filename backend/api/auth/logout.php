<?php
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
start_session();
$uid = (int)($_SESSION['user_id'] ?? 0);
clear_remember($pdo, $uid ?: null);

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
        'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => 'Lax']);
}
session_destroy();

json_response(['success' => true, 'message' => 'Logout berhasil']);
