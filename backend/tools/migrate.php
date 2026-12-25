<?php
// =====================================================================
// migrate.php - menjalankan migrasi database (hanya dari command line).
//   php backend/tools/migrate.php                 -> tabel tambahan + migrasi bernomor (idempoten)
//   php backend/tools/migrate.php --import-base   -> JUGA mengimpor database/charmy_db.sql bila database KOSONG
//                                                    (untuk database baru, mis. di hosting). Database yang sudah
//                                                    berisi data tidak pernah disentuh oleh --import-base.
// Aman dijalankan berulang: kolom/kunci/tabel yang sudah ada dilewati; riwayat di tabel schema_migrations.
// =====================================================================
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('Hanya untuk command line.'); }
require_once __DIR__ . '/../config/database.php';

function split_sql(string $sql): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $sql = preg_replace('#/\*(?!\!).*?\*/#s', '', $sql);
    $out = []; $buf = ''; $inStr = false; $q = '';
    for ($i = 0, $n = strlen($sql); $i < $n; $i++) {
        $c = $sql[$i];
        if ($inStr) {
            $buf .= $c;
            if ($c === '\\') { $buf .= $sql[++$i] ?? ''; continue; }
            if ($c === $q) $inStr = false;
            continue;
        }
        if ($c === "'" || $c === '"' || $c === '`') { $inStr = true; $q = $c; $buf .= $c; continue; }
        if ($c === ';') { if (trim($buf) !== '') $out[] = trim($buf); $buf = ''; continue; }
        $buf .= $c;
    }
    if (trim($buf) !== '') $out[] = trim($buf);
    return $out;
}

function run_file(PDO $pdo, string $file): void
{
    $ok = 0; $skip = 0;
    foreach (split_sql(file_get_contents($file)) as $stmt) {
        try { $pdo->exec($stmt); $ok++; }
        catch (PDOException $e) {
            $code = (int)($e->errorInfo[1] ?? 0);
            if (in_array($code, [1060, 1061, 1050, 1068], true)) { $skip++; continue; } // sudah ada
            throw new RuntimeException(basename($file) . ': ' . $e->getMessage() . "\n  SQL: " . substr($stmt, 0, 120));
        }
    }
    echo "  " . basename($file) . ": $ok dijalankan, $skip dilewati (sudah ada)\n";
}

$importBase = in_array('--import-base', $argv ?? [], true);
$base = __DIR__ . '/../../database/charmy_db.sql';

$hasUsers = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn();
if (!$hasUsers) {
    if (!$importBase) exit("Database masih kosong. Jalankan: php backend/tools/migrate.php --import-base\n");
    echo "Database kosong -> mengimpor database/charmy_db.sql\n";
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    run_file($pdo, $base);
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
}

$pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (name varchar(120) NOT NULL PRIMARY KEY, applied_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
$files = array_merge([__DIR__ . '/../sql/charmy_additional_tables.sql'], glob(__DIR__ . '/../sql/migrations/*.sql') ?: []);
foreach ($files as $f) {
    $name = basename($f);
    $done = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE name = ?');
    $done->execute([$name]);
    if ($done->fetchColumn()) { echo "  $name: sudah tercatat, dilewati\n"; continue; }
    run_file($pdo, $f);
    $pdo->prepare('INSERT INTO schema_migrations (name) VALUES (?)')->execute([$name]);
}
echo "Migrasi selesai.\n";
