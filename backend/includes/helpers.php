<?php
// =====================================================
// helpers.php - Fungsi bersama untuk semua API CHARMY:
// session, JSON, validasi, autentikasi (session + "ingat saya").
// =====================================================

// Jangan pernah menampilkan error PHP mentah ke pengguna.
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (!defined('CHARMY_REMEMBER_DAYS')) define('CHARMY_REMEMBER_DAYS', 30);
const CHARMY_REMEMBER_COOKIE = 'charmy_remember';

function json_response(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, array $extra = []): void
{
    json_response(array_merge(['success' => false, 'message' => $message], $extra), $status);
}

// Error / exception yang tidak tertangani -> JSON generik (detail hanya ke error_log).
set_exception_handler(function ($e) {
    error_log('[CHARMY] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    json_error('Terjadi kesalahan pada server. Silakan coba lagi.', 500);
});
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log('[CHARMY] Fatal: ' . $err['message'] . ' @ ' . $err['file'] . ':' . $err['line']);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.']);
    }
});

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function start_session(): void
{
    if (session_status() !== PHP_SESSION_NONE) return;
    session_name('CHARMYSESS');
    session_set_cookie_params([
        'lifetime' => 0,          // cookie session (hilang saat browser ditutup)
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function require_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($method)) {
        header('Allow: ' . $method);
        json_error('Gunakan metode ' . strtoupper($method), 405);
    }
}

// Body JSON (wajib Content-Type: application/json -> juga menjadi pertahanan CSRF lintas-situs).
function read_json(): array
{
    $type = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (strpos($type, 'application/json') === false) {
        json_error('Content-Type harus application/json', 415);
    }
    $raw = file_get_contents('php://input');
    $data = json_decode($raw === false ? '' : $raw, true);
    if (!is_array($data)) json_error('Format JSON tidak valid', 400);
    return $data;
}

// ---------- Validasi ----------
function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function clean_str($v, int $max = 255): string
{
    if (!is_scalar($v)) return '';
    $s = trim((string)$v);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    return $s;
}

function valid_phone(string $p): bool
{
    // 8-15 digit; boleh diawali + ; spasi/strip diabaikan
    $d = preg_replace('/[\s\-]/', '', $p);
    return (bool)preg_match('/^\+?[0-9]{8,15}$/', $d);
}
function normalize_phone(string $p): string
{
    return preg_replace('/[\s\-]/', '', $p);
}

function positive_int($v): int
{
    if (is_int($v)) return $v > 0 ? $v : 0;
    if (is_string($v) && ctype_digit($v)) return (int)$v;
    return 0;
}

// ---------- Autentikasi ----------
function remember_cookie_params(int $expires): array
{
    return ['expires' => $expires, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax'];
}

function login_user(array $user, bool $remember, PDO $pdo): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int)$user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role']  = $user['role'];
    if ($remember) {
        try {
            issue_remember_token($pdo, (int)$user['id']);
        } catch (Throwable $e) {
            error_log('[CHARMY] remember token (jalankan sql/charmy_additional_tables.sql?): ' . $e->getMessage());
        }
    }
}

function issue_remember_token(PDO $pdo, int $userId): void
{
    $selector  = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare("INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
                           VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL " . (int)CHARMY_REMEMBER_DAYS . " DAY))");
    $stmt->execute([$userId, $selector, hash('sha256', $validator)]);
    setcookie(
        CHARMY_REMEMBER_COOKIE,
        $selector . ':' . $validator,
        remember_cookie_params(time() + 86400 * CHARMY_REMEMBER_DAYS)
    );
}

function clear_remember(PDO $pdo, ?int $userId = null): void
{
    try {
        $c = $_COOKIE[CHARMY_REMEMBER_COOKIE] ?? '';
        if ($c !== '' && strpos($c, ':') !== false) {
            [$sel] = explode(':', $c, 2);
            $pdo->prepare("DELETE FROM remember_tokens WHERE selector = ?")->execute([$sel]);
        }
        if ($userId) $pdo->prepare("DELETE FROM remember_tokens WHERE user_id = ?")->execute([$userId]);
    } catch (Throwable $e) {
        error_log('[CHARMY] clear_remember: ' . $e->getMessage());
    }
    setcookie(CHARMY_REMEMBER_COOKIE, '', remember_cookie_params(time() - 3600));
}

// Memulihkan login dari cookie "ingat saya" (token berputar setiap dipakai).
function restore_from_remember(PDO $pdo): bool
{
    $c = $_COOKIE[CHARMY_REMEMBER_COOKIE] ?? '';
    if ($c === '' || strpos($c, ':') === false) return false;
    [$sel, $val] = explode(':', $c, 2);
    if (!preg_match('/^[a-f0-9]{18}$/', $sel) || !preg_match('/^[a-f0-9]{64}$/', $val)) return false;
    try {
        $stmt = $pdo->prepare("SELECT rt.id, rt.token_hash, u.id AS uid, u.name, u.email, u.role, u.is_active
                               FROM remember_tokens rt JOIN users u ON u.id = rt.user_id
                               WHERE rt.selector = ? AND rt.expires_at > NOW() LIMIT 1");
        $stmt->execute([$sel]);
        $row = $stmt->fetch();
        if (!$row || !hash_equals($row['token_hash'], hash('sha256', $val)) || (int)$row['is_active'] !== 1) {
            if ($row) $pdo->prepare("DELETE FROM remember_tokens WHERE id = ?")->execute([$row['id']]);
            setcookie(CHARMY_REMEMBER_COOKIE, '', remember_cookie_params(time() - 3600));
            return false;
        }
        $pdo->prepare("DELETE FROM remember_tokens WHERE id = ?")->execute([$row['id']]);
        login_user(['id' => $row['uid'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']], true, $pdo);
        return true;
    } catch (Throwable $e) {
        error_log('[CHARMY] restore_from_remember: ' . $e->getMessage());
        return false;
    }
}

// Mengembalikan user_id yang sedang login atau 0.
function current_user_id(PDO $pdo): int
{
    start_session();
    if (empty($_SESSION['user_id']) && !restore_from_remember($pdo)) return 0;
    return (int)($_SESSION['user_id'] ?? 0);
}

// Wajib login: user_id SELALU dari session, tidak pernah dari input klien.
function require_login(PDO $pdo): int
{
    $uid = current_user_id($pdo);
    if ($uid <= 0) json_error('Silakan masuk terlebih dahulu', 401, ['code' => 'unauthenticated']);

    $stmt = $pdo->prepare("SELECT is_active, role FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    if (!$u || (int)$u['is_active'] !== 1) {
        $_SESSION = [];
        session_destroy();
        json_error('Sesi tidak valid atau akun tidak aktif', 401, ['code' => 'unauthenticated']);
    }
    return $uid;
}

function add_notification(PDO $pdo, int $userId, ?int $orderId, string $type, string $title, string $message): void
{
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, order_id, type, title, message) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $orderId, $type, $title, $message]);
}

function rupiah_fmt($n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

// ---------- Khusus Admin ----------
function require_admin(PDO $pdo): int
{
    $uid = require_login($pdo);

    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$uid]);
    $user = $stmt->fetch();

    if (!$user || $user['role'] !== 'admin') {
        json_error('Akses khusus admin', 403, ['code' => 'forbidden']);
    }

    return $uid;
}
