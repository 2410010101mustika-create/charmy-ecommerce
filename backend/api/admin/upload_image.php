<?php
// POST /backend/api/admin/upload_image.php   (multipart/form-data, field "image")
// Admin mengunggah foto produk/banner. Jenis (finfo), isi (getimagesize), dan ukuran (maks 2 MB) divalidasi.
// Hasil: { data: { image: "images/uploads/p_xxx.jpg" | "https://bucket/..." } } -> dikirim ke product_save / banner_save.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/storage.php';

require_method('POST');
require_admin($pdo);
// Perlindungan CSRF untuk multipart: header kustom tidak bisa dikirim lintas-situs tanpa izin CORS
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') json_error('Permintaan tidak valid', 403);

if (empty($_FILES['image']) || !is_array($_FILES['image'])) json_error('File gambar wajib dipilih', 422);
$f = $_FILES['image'];
if ($f['error'] !== UPLOAD_ERR_OK) json_error('Upload gagal (kode ' . (int)$f['error'] . '). Pastikan ukuran file maksimal 2 MB.', 422);
if ($f['size'] > 2 * 1024 * 1024) json_error('Ukuran gambar maksimal 2 MB', 422);

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
if ($ext === null || @getimagesize($f['tmp_name']) === false) json_error('File harus berupa gambar JPG, PNG, atau WEBP', 422);

try {
    $value = storage_put($f['tmp_name'], $ext, $mime);
    json_response(['success' => true, 'message' => 'Gambar berhasil diunggah', 'data' => ['image' => $value]], 201);
} catch (Throwable $e) {
    error_log('[CHARMY] upload: ' . $e->getMessage());
    json_error('Gagal menyimpan gambar di server', 500);
}
