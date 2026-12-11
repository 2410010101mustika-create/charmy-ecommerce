<?php
// =====================================================================
// api_test.php - Uji otomatis seluruh alur CHARMY lewat HTTP (cURL) + cek langsung ke MySQL.
// Jalankan dari terminal (XAMPP Shell / CMD):
//     php backend/tests/api_test.php http://localhost/charmy-ecommerce
// Skrip membuat 2 akun uji baru (email acak @charmy.test), memesan 1 produk, lalu membatalkannya.
// Data uji tetap ada di database (hapus manual bila perlu: DELETE FROM users WHERE email LIKE '%@charmy.test').
// =====================================================================
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Jalankan lewat terminal (CLI).'); }

require_once __DIR__ . '/../config/database.php';   // untuk verifikasi langsung ke MySQL ($pdo)

$base = rtrim($argv[1] ?? 'http://localhost/charmy-ecommerce', '/');
$api  = $base . '/backend/api';
$pass = 0; $fail = 0;

function check(string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  [PASS] $name\n"; } else { $fail++; echo "  [FAIL] $name" . ($detail ? " -> $detail" : '') . "\n"; }
}
function call(string $jar, string $method, string $url, ?array $body = null, array $headers = ['Content-Type: application/json']): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'json' => json_decode((string)$raw, true), 'raw' => (string)$raw];
}
$A = tempnam(sys_get_temp_dir(), 'chA'); $B = tempnam(sys_get_temp_dir(), 'chB'); $ANON = tempnam(sys_get_temp_dir(), 'chN');
$email  = 'uji_' . time() . '_' . random_int(100, 999) . '@charmy.test';
$email2 = 'uji2_' . time() . '_' . random_int(100, 999) . '@charmy.test';
$pw = 'Sandi-Uji-123';

echo "\n== 0. Koneksi & akses tanpa login ==\n";
$r = call($ANON, 'GET', "$api/products/index.php");
check('API produk dapat diakses publik', $r['code'] === 200 && !empty($r['json']['data']));
$product = $r['json']['data'][0] ?? null;
foreach (['cart/index.php', 'orders/history.php', 'user/profile.php', 'addresses/index.php', 'wishlist/index.php', 'notifications/index.php'] as $ep) {
    $r = call($ANON, 'GET', "$api/$ep");
    check("Tanpa login ditolak (401): $ep", $r['code'] === 401);
}
$r = call($ANON, 'POST', "$api/auth/login.php", 'email=a&password=b', ['Content-Type: application/x-www-form-urlencoded']);
check('POST non-JSON ditolak (415)', $r['code'] === 415);

echo "\n== 1. Registrasi ==\n";
$r = call($A, 'POST', "$api/auth/register.php", ['name' => 'Penguji Charmy', 'email' => $email, 'phone' => '081234567890', 'password' => $pw, 'password_confirm' => $pw]);
check('Registrasi berhasil (201)', $r['code'] === 201 && ($r['json']['success'] ?? false), $r['raw']);
$row = $pdo->prepare("SELECT password_hash FROM users WHERE email = ?"); $row->execute([$email]); $hash = (string)$row->fetchColumn();
check('Data user masuk ke MySQL', $hash !== '');
check('Password tersimpan sebagai hash (bukan teks biasa)', $hash !== $pw && password_verify($pw, $hash));
$r = call($ANON, 'POST', "$api/auth/register.php", ['name' => 'X', 'email' => $email, 'password' => $pw]);
check('Email duplikat ditolak (409)', $r['code'] === 409);
$r = call($ANON, 'POST', "$api/auth/register.php", ['name' => 'X', 'email' => 'x@y.test', 'password' => '123']);
check('Password pendek ditolak (422)', $r['code'] === 422);

echo "\n== 2. Login / logout ==\n";
call($A, 'POST', "$api/auth/logout.php", []);
$r = call($A, 'GET', "$api/auth/check.php");
check('Setelah logout session berakhir (401)', $r['code'] === 401);
$r = call($A, 'POST', "$api/auth/login.php", ['email' => $email, 'password' => 'salah-salah']);
check('Login sandi salah ditolak (401)', $r['code'] === 401);
$r = call($A, 'POST', "$api/auth/login.php", ['email' => $email, 'password' => $pw, 'remember' => true]);
check('Login benar berhasil', $r['code'] === 200 && ($r['json']['data']['email'] ?? '') === $email, $r['raw']);
$r = call($A, 'GET', "$api/auth/check.php");
check('Session aktif setelah login', $r['code'] === 200);

echo "\n== 3-4. Profil ==\n";
$r = call($A, 'GET', "$api/user/profile.php");
check('Profil menampilkan nama, email, WhatsApp', ($r['json']['data']['name'] ?? '') === 'Penguji Charmy' && ($r['json']['data']['phone'] ?? '') === '081234567890');
$r = call($A, 'POST', "$api/user/profile.php", ['name' => 'Penguji Baru', 'email' => $email, 'phone' => '089876543210']);
check('Edit profil berhasil', $r['code'] === 200, $r['raw']);
$q = $pdo->prepare("SELECT name, phone FROM users WHERE email = ?"); $q->execute([$email]); $u = $q->fetch();
check('Perubahan profil tersimpan di MySQL', $u && $u['name'] === 'Penguji Baru' && $u['phone'] === '089876543210');

echo "\n== 5-6. Alamat ==\n";
$addr = ['label' => 'Rumah', 'recipient_name' => 'Penguji Baru', 'phone' => '089876543210', 'address_line' => 'Jl. Uji No. 1', 'city' => 'Banjarmasin', 'province' => 'Kalimantan Selatan', 'postal_code' => '70111'];
$r = call($A, 'POST', "$api/addresses/create.php", $addr);
check('Tambah alamat #1', $r['code'] === 201, $r['raw']); $a1 = $r['json']['data']['id'] ?? 0;
$r = call($A, 'POST', "$api/addresses/create.php", array_merge($addr, ['label' => 'Kantor', 'address_line' => 'Jl. Kantor No. 2']));
$a2 = $r['json']['data']['id'] ?? 0; check('Tambah alamat #2', $a2 > 0);
$r = call($A, 'GET', "$api/addresses/index.php");
check('Daftar alamat: alamat pertama otomatis utama', count($r['json']['data']) === 2 && (int)$r['json']['data'][0]['is_default'] === 1 && (int)$r['json']['data'][0]['id'] === $a1);
$r = call($A, 'POST', "$api/addresses/update.php", array_merge($addr, ['id' => $a2, 'label' => 'Kantor Baru']));
check('Edit alamat', $r['code'] === 200, $r['raw']);
$r = call($A, 'POST', "$api/addresses/set_default.php", ['id' => $a2]);
$q = $pdo->prepare("SELECT id FROM addresses WHERE user_id = (SELECT id FROM users WHERE email = ?) AND is_default = 1"); $q->execute([$email]);
check('Pilih alamat utama (hanya satu utama di MySQL)', $r['code'] === 200 && $q->rowCount() === 1 && (int)$q->fetchColumn() === $a2);
$r = call($A, 'POST', "$api/addresses/create.php", array_merge($addr, ['label' => 'Hapus Saya']));
$a3 = $r['json']['data']['id'] ?? 0;
$r = call($A, 'POST', "$api/addresses/delete.php", ['id' => $a3]);
check('Hapus alamat', $r['code'] === 200);

echo "\n== 7-8. Keranjang ==\n";
$pid = (int)$product['id']; $stock0 = (int)$product['stock'];
check('Ada produk dengan stok untuk diuji', $pid > 0 && $stock0 >= 2, 'stok produk pertama: ' . $stock0);
$r = call($A, 'POST', "$api/cart/add.php", ['product_id' => $pid, 'quantity' => 1]);
check('Tambah produk ke keranjang', $r['code'] === 200, $r['raw']);
$r = call($A, 'POST', "$api/cart/update.php", ['product_id' => $pid, 'quantity' => 2]);
check('Ubah jumlah menjadi 2', $r['code'] === 200, $r['raw']);
$r = call($A, 'POST', "$api/cart/update.php", ['product_id' => $pid, 'quantity' => $stock0 + 1]);
check('Jumlah melebihi stok ditolak (409)', $r['code'] === 409);
$r = call($A, 'GET', "$api/cart/index.php");
check('Keranjang tersimpan & subtotal benar', count($r['json']['data']) === 1 && (int)$r['json']['data'][0]['quantity'] === 2
    && abs((float)$r['json']['data'][0]['subtotal'] - 2 * (float)$product['price']) < 0.01);

echo "\n== 9. Checkout ==\n";
$r = call($A, 'POST', "$api/orders/checkout.php", ['address_id' => 99999999, 'payment_method' => 'qris']);
check('Alamat milik orang lain / tidak ada ditolak', $r['code'] === 422);
$r = call($A, 'POST', "$api/orders/checkout.php", ['address_id' => $a2, 'payment_method' => 'qris', 'notes' => 'Uji otomatis']);
check('Checkout berhasil (201) + nomor pesanan', $r['code'] === 201 && preg_match('/^CHM-\d{14}-\d{3}$/', $r['json']['data']['order_code'] ?? ''), $r['raw']);
$oid = (int)($r['json']['data']['order_id'] ?? 0);
$q = $pdo->prepare("SELECT stock FROM products WHERE id = ?"); $q->execute([$pid]);
check('Stok berkurang sesuai jumlah (2)', (int)$q->fetchColumn() === $stock0 - 2);
$r = call($A, 'GET', "$api/cart/index.php");
check('Keranjang kosong setelah checkout', count($r['json']['data']) === 0);

echo "\n== 10-11. Riwayat & detail pesanan ==\n";
$r = call($A, 'GET', "$api/orders/history.php");
check('Riwayat memuat pesanan baru + item', count($r['json']['data']) === 1 && count($r['json']['data'][0]['items']) === 1);
$r = call($A, 'GET', "$api/orders/detail.php?order_id=$oid");
check('Detail: produk, total, alamat, status', ($r['json']['data']['order']['order_status'] ?? '') === 'menunggu_pembayaran'
    && strpos($r['json']['data']['order']['shipping_address'] ?? '', 'Jl. Kantor No. 2') !== false
    && abs((float)$r['json']['data']['order']['total_amount'] - 2 * (float)$product['price']) < 0.01);

echo "\n== Isolasi data antar pengguna ==\n";
call($B, 'POST', "$api/auth/register.php", ['name' => 'Pengguna Dua', 'email' => $email2, 'password' => $pw]);
$r = call($B, 'GET', "$api/orders/detail.php?order_id=$oid");
check('Pengguna lain TIDAK bisa melihat pesanan (404)', $r['code'] === 404);
$r = call($B, 'POST', "$api/orders/cancel.php", ['order_id' => $oid]);
check('Pengguna lain TIDAK bisa membatalkan pesanan (404)', $r['code'] === 404);
$r = call($B, 'GET', "$api/orders/history.php");
check('Riwayat pengguna lain kosong', count($r['json']['data']) === 0);

echo "\n== 12. Pembatalan ==\n";
$r = call($A, 'POST', "$api/orders/cancel.php", ['order_id' => $oid]);
check('Batalkan pesanan menunggu pembayaran', $r['code'] === 200, $r['raw']);
$q->execute([$pid]);
check('Stok dikembalikan setelah batal', (int)$q->fetchColumn() === $stock0);
$r = call($A, 'POST', "$api/orders/cancel.php", ['order_id' => $oid]);
check('Batal kedua ditolak (409)', $r['code'] === 409);

echo "\n== 13. Wishlist ==\n";
$r = call($A, 'POST', "$api/wishlist/add.php", ['product_id' => $pid]);
check('Tambah wishlist', $r['code'] === 200, $r['raw']);
call($A, 'POST', "$api/wishlist/add.php", ['product_id' => $pid]);
$r = call($A, 'GET', "$api/wishlist/index.php");
check('Wishlist tersimpan tanpa duplikat', count($r['json']['data']) === 1);
$r = call($B, 'GET', "$api/wishlist/index.php");
check('Wishlist pengguna lain terpisah', count($r['json']['data']) === 0);
call($A, 'POST', "$api/wishlist/remove.php", ['product_id' => $pid]);
$r = call($A, 'GET', "$api/wishlist/index.php");
check('Hapus wishlist', count($r['json']['data']) === 0);

echo "\n== 14. Notifikasi ==\n";
$r = call($A, 'GET', "$api/notifications/index.php");
check('Notifikasi pesanan (dibuat & dibatalkan) muncul', count($r['json']['data']) >= 2 && ($r['json']['unread_count'] ?? 0) >= 2, $r['raw']);
$nid = (int)$r['json']['data'][0]['id'];
$r = call($A, 'POST', "$api/notifications/mark_read.php", ['id' => $nid]);
check('Tandai satu notifikasi dibaca', $r['code'] === 200);
$r = call($B, 'POST', "$api/notifications/mark_read.php", ['id' => $nid]);
check('Tidak bisa menandai notifikasi milik orang lain (404)', $r['code'] === 404);
$r = call($A, 'POST', "$api/notifications/mark_read.php", ['all' => true]);
check('Tandai semua dibaca (unread = 0)', ($r['json']['unread_count'] ?? -1) === 0);

echo "\n== 15. Logout & login kembali ==\n";
call($A, 'POST', "$api/auth/logout.php", []);
$r = call($A, 'GET', "$api/orders/history.php");
check('Setelah logout data akun tidak dapat diakses', $r['code'] === 401);
$r = call($A, 'POST', "$api/auth/login.php", ['email' => $email, 'password' => $pw]);
$r2 = call($A, 'GET', "$api/orders/history.php");
check('Login kembali & riwayat pesanan masih ada', $r['code'] === 200 && count($r2['json']['data']) === 1);

echo "\n== Lupa password ==\n";
$r = call($ANON, 'POST', "$api/auth/forgot_password.php", ['email' => 'tidak-ada@charmy.test']);
check('Email tak terdaftar: respons sama (tidak membocorkan akun)', $r['code'] === 200 && !isset($r['json']['dev_reset_link']));
$r = call($ANON, 'POST', "$api/auth/forgot_password.php", ['email' => $email]);
$link = $r['json']['dev_reset_link'] ?? '';
check('Permintaan reset menghasilkan tautan (mode dev)', $r['code'] === 200 && $link !== '', $r['raw']);
parse_str((string)parse_url($link, PHP_URL_QUERY), $qs); $token = $qs['token'] ?? '';
$r = call($ANON, 'POST', "$api/auth/reset_password.php", ['token' => str_repeat('a', 64), 'password' => 'SandiBaru-456']);
check('Token palsu ditolak (400)', $r['code'] === 400);
$r = call($ANON, 'POST', "$api/auth/reset_password.php", ['token' => $token, 'password' => 'SandiBaru-456', 'password_confirm' => 'SandiBaru-456']);
check('Reset dengan token valid berhasil', $r['code'] === 200, $r['raw']);
$r = call($ANON, 'POST', "$api/auth/reset_password.php", ['token' => $token, 'password' => 'LainLagi-789']);
check('Token sekali pakai (pemakaian kedua ditolak)', $r['code'] === 400);
$r = call($ANON, 'POST', "$api/auth/login.php", ['email' => $email, 'password' => 'SandiBaru-456']);
check('Login dengan sandi baru berhasil', $r['code'] === 200);
$r = call($ANON, 'POST', "$api/auth/login.php", ['email' => $email, 'password' => $pw]);
check('Sandi lama tidak berlaku lagi', $r['code'] === 401);

foreach ([$A, $B, $ANON] as $j) @unlink($j);
echo "\n=====================================\nHASIL: $pass lulus, $fail gagal\n";
exit($fail ? 1 : 0);
