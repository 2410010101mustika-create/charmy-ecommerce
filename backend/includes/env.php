<?php
// =====================================================
// env.php - membaca konfigurasi dari environment variable atau file .env
// (file .env TIDAK ikut ke GitHub; contoh: .env.example di root proyek).
// Urutan: environment variable server (Render/Docker) > file .env > nilai default.
// =====================================================
function charmy_load_env_file(): void
{
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;
    foreach ([__DIR__ . '/../../.env', __DIR__ . '/../.env'] as $file) {
        if (!is_file($file) || !is_readable($file)) continue;
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v);
            if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) $v = substr($v, 1, -1);
            if ($k !== '' && getenv($k) === false) { putenv("$k=$v"); $_ENV[$k] = $v; }
        }
        break;
    }
}

function env(string $key, $default = null)
{
    charmy_load_env_file();
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

function env_bool(string $key, bool $default = false): bool
{
    $v = env($key);
    if ($v === null) return $default;
    return in_array(strtolower((string)$v), ['1', 'true', 'yes', 'on'], true);
}
