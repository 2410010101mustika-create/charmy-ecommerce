<?php
// =====================================================================
// midtrans.php - integrasi Midtrans Snap tanpa Composer (cURL langsung).
// Server Key HANYA dibaca dari environment/.env di backend; tidak pernah dikirim ke browser.
// =====================================================================

function midtrans_server_key(): string { return (string) env('MIDTRANS_SERVER_KEY', ''); }
function midtrans_client_key(): string { return (string) env('MIDTRANS_CLIENT_KEY', ''); }
function midtrans_is_production(): bool { return env_bool('MIDTRANS_IS_PRODUCTION', false); }

function midtrans_configured(): bool
{
    $k = midtrans_server_key();
    return $k !== '' && stripos($k, 'ISI_') === false && midtrans_client_key() !== '';
}

function midtrans_hosts(): array
{
    return midtrans_is_production()
        ? ['api' => 'https://api.midtrans.com', 'snap' => 'https://app.midtrans.com', 'snap_js' => 'https://app.midtrans.com/snap/snap.js']
        : ['api' => 'https://api.sandbox.midtrans.com', 'snap' => 'https://app.sandbox.midtrans.com', 'snap_js' => 'https://app.sandbox.midtrans.com/snap/snap.js'];
}

// Panggil API Midtrans. $snap=true -> host Snap. Melempar RuntimeException jika koneksi gagal.
function midtrans_request(string $method, string $path, ?array $body = null, bool $snap = false): array
{
    $h = midtrans_hosts();
    $ch = curl_init(($snap ? $h['snap'] : $h['api']) . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Content-Type: application/json',
                                   'Authorization: Basic ' . base64_encode(midtrans_server_key() . ':')],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => env_bool('MIDTRANS_SSL_VERIFY', true),
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res = curl_exec($ch);
    if ($res === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Tidak dapat menghubungi Midtrans: ' . $err);
    }
    curl_close($ch);
    $json = json_decode($res, true);
    return is_array($json) ? $json : [];
}

// signature_key = SHA512(order_id + status_code + gross_amount + ServerKey)
function midtrans_valid_signature(array $n): bool
{
    foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $k) {
        if (!isset($n[$k]) || !is_string($n[$k])) return false;
    }
    $expected = hash('sha512', $n['order_id'] . $n['status_code'] . $n['gross_amount'] . midtrans_server_key());
    return hash_equals($expected, $n['signature_key']);
}

// Terapkan status dari Midtrans (notifikasi webhook ATAU Status API) ke database. Idempoten.
// Hasil: paid | challenge | pending | failed | expired | refunded | unknown | amount_mismatch | duplicate
function midtrans_apply_status(PDO $pdo, array $n, bool $dedupe = true): string
{
    $midId = (string)($n['order_id'] ?? '');
    $trx   = (string)($n['transaction_status'] ?? '');
    $fraud = (string)($n['fraud_status'] ?? '');

    if ($dedupe) {
        // Callback ganda: kombinasi yang sama hanya diproses sekali.
        $hash = hash('sha256', implode('|', [$midId, $n['transaction_id'] ?? '', $trx, $n['status_code'] ?? '', $n['gross_amount'] ?? '']));
        $ins = $pdo->prepare('INSERT IGNORE INTO midtrans_events (event_hash, midtrans_order_id, transaction_status, status_code) VALUES (?,?,?,?)');
        $ins->execute([$hash, $midId, $trx ?: null, $n['status_code'] ?? null]);
        if ($ins->rowCount() === 0) return 'duplicate';
    }

    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT pay.id AS pay_id, pay.order_id, pay.amount, pay.status AS pay_status,
                                   o.user_id, o.order_code, o.order_status
                            FROM payments pay JOIN orders o ON o.id = pay.order_id
                            WHERE pay.midtrans_order_id = ? FOR UPDATE');
        $s->execute([$midId]);
        $p = $s->fetch();
        if (!$p) { $pdo->rollBack(); return 'unknown'; }

        // Nominal dari Midtrans harus sama dengan tagihan di database (bukan dari frontend).
        if (abs((float)($n['gross_amount'] ?? 0) - (float)$p['amount']) > 0.5) { $pdo->rollBack(); return 'amount_mismatch'; }

        if ($trx === 'settlement' || ($trx === 'capture' && $fraud !== 'challenge')) $result = 'paid';
        elseif ($trx === 'capture' && $fraud === 'challenge') $result = 'challenge';
        elseif ($trx === 'expire') $result = 'expired';
        elseif (in_array($trx, ['deny', 'cancel', 'failure'], true)) $result = 'failed';
        elseif (in_array($trx, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) $result = 'refunded';
        else $result = 'pending';

        $pdo->prepare('UPDATE payments SET transaction_id = COALESCE(?, transaction_id), payment_type = COALESCE(?, payment_type),
                       gateway_status = ?, fraud_status = ? WHERE id = ?')
            ->execute([$n['transaction_id'] ?? null, $n['payment_type'] ?? null, $trx ?: null, $fraud ?: null, $p['pay_id']]);

        $orderId = (int)$p['order_id'];
        $code = $p['order_code'];
        $alreadyPaid = $p['pay_status'] === 'lunas';

        if ($result === 'paid') {
            if (!$alreadyPaid) {
                $pdo->prepare("UPDATE payments SET status = 'lunas', paid_at = NOW() WHERE id = ?")->execute([$p['pay_id']]);
                $pdo->prepare("UPDATE orders SET payment_status = 'lunas' WHERE id = ?")->execute([$orderId]);
                // Pesanan yang sudah dibatalkan tidak dihidupkan lagi (perlu refund manual oleh admin).
                if (in_array($p['order_status'], ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
                    $pdo->prepare("UPDATE orders SET order_status = 'diproses' WHERE id = ?")->execute([$orderId]);
                }
                add_notification($pdo, (int)$p['user_id'], $orderId, 'pembayaran', 'Pembayaran berhasil', "Pembayaran $code diterima. Pesanan sedang diproses.");
            }
        } elseif ($result === 'challenge') {
            if (!$alreadyPaid) {
                $pdo->prepare("UPDATE payments SET status = 'menunggu_verifikasi' WHERE id = ?")->execute([$p['pay_id']]);
                $pdo->prepare("UPDATE orders SET payment_status = 'menunggu_verifikasi' WHERE id = ?")->execute([$orderId]);
            }
        } elseif ($result === 'failed' && !$alreadyPaid) {
            order_cancel_core($pdo, $orderId, 'ditolak', 'Pembayaran gagal', "Pembayaran $code ditolak/dibatalkan. Pesanan dibatalkan.");
        } elseif ($result === 'expired' && !$alreadyPaid) {
            order_cancel_core($pdo, $orderId, 'kedaluwarsa', 'Pembayaran kedaluwarsa', "Batas pembayaran $code habis. Pesanan dibatalkan.");
        } elseif ($result === 'refunded') {
            // Dana dikembalikan lewat Midtrans: pesanan dibatalkan, status bayar dibiarkan "lunas" sebagai catatan.
            order_cancel_core($pdo, $orderId, null, 'Pembayaran dikembalikan', "Pembayaran $code dikembalikan (refund).");
        }
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
