<?php
// =====================================================================
// storage.php - penyimpanan foto produk/banner.
//   * Lokal (Laragon): folder frontend/images/uploads/  -> disimpan path relatif "images/uploads/xxx.jpg"
//   * Online (Render): bucket S3-kompatibel (Cloudflare R2, Backblaze B2, AWS S3, dll.) -> disimpan URL publik.
//     Filesystem Render bersifat sementara, jadi upload produksi WAJIB memakai bucket.
// Dipilih otomatis: bila S3_BUCKET terisi -> bucket, jika tidak -> folder lokal.
// =====================================================================

function storage_uses_s3(): bool { return (string) env('S3_BUCKET', '') !== ''; }

// Menyimpan file hasil upload yang SUDAH divalidasi. Mengembalikan nilai untuk kolom image.
function storage_put(string $tmpPath, string $ext, string $mime): string
{
    $name = 'p_' . bin2hex(random_bytes(10)) . '.' . $ext;
    if (!storage_uses_s3()) {
        $dir = realpath(__DIR__ . '/../../frontend/images') ?: (__DIR__ . '/../../frontend/images');
        $dir .= '/uploads';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Folder upload tidak dapat dibuat');
        if (!move_uploaded_file($tmpPath, $dir . '/' . $name)) throw new RuntimeException('Gagal menyimpan file upload');
        return 'images/uploads/' . $name;
    }
    $key = 'products/' . $name;
    s3_put_object($key, file_get_contents($tmpPath), $mime);
    $public = rtrim((string) env('S3_PUBLIC_URL', ''), '/');
    if ($public === '') throw new RuntimeException('S3_PUBLIC_URL belum diisi');
    return $public . '/' . $key;
}

// PUT object ke S3-kompatibel dengan AWS Signature V4 (tanpa SDK).
function s3_put_object(string $key, string $body, string $contentType): void
{
    $bucket   = (string) env('S3_BUCKET');
    $endpoint = rtrim((string) env('S3_ENDPOINT', ''), '/');           // mis. https://<account>.r2.cloudflarestorage.com
    $region   = (string) env('S3_REGION', 'auto');
    $ak = (string) env('S3_ACCESS_KEY', '');
    $sk = (string) env('S3_SECRET_KEY', '');
    if ($endpoint === '' || $ak === '' || $sk === '') throw new RuntimeException('Konfigurasi S3 belum lengkap');

    $host = parse_url($endpoint, PHP_URL_HOST);
    $uri  = '/' . $bucket . '/' . str_replace('%2F', '/', rawurlencode($key));   // path-style
    $amz  = gmdate('Ymd\THis\Z');
    $date = gmdate('Ymd');
    $payloadHash = hash('sha256', $body);

    $canonicalHeaders = "content-type:$contentType\nhost:$host\nx-amz-content-sha256:$payloadHash\nx-amz-date:$amz\n";
    $signedHeaders = 'content-type;host;x-amz-content-sha256;x-amz-date';
    $canonical = "PUT\n$uri\n\n$canonicalHeaders\n$signedHeaders\n$payloadHash";
    $scope = "$date/$region/s3/aws4_request";
    $toSign = "AWS4-HMAC-SHA256\n$amz\n$scope\n" . hash('sha256', $canonical);
    $k = hash_hmac('sha256', 'aws4_request', hash_hmac('sha256', 's3', hash_hmac('sha256', $region, hash_hmac('sha256', $date, 'AWS4' . $sk, true), true), true), true);
    $sig = hash_hmac('sha256', $toSign, $k);
    $auth = "AWS4-HMAC-SHA256 Credential=$ak/$scope, SignedHeaders=$signedHeaders, Signature=$sig";

    $ch = curl_init($endpoint . $uri);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'PUT',
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => ["Content-Type: $contentType", "x-amz-content-sha256: $payloadHash", "x-amz-date: $amz", "Authorization: $auth"],
    ]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($code < 200 || $code >= 300) throw new RuntimeException("Upload ke bucket gagal (HTTP $code) $err");
}
