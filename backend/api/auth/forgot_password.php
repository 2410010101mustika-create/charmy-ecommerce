<?php
// Meminta tautan reset password. Respons SELALU sama (tidak membocorkan apakah email terdaftar).
require_once __DIR__ . '/../../config/database.php';

require_method('POST');
$data  = read_json();
$email = strtolower(clean_str($data['email'] ?? ''));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Format email tidak valid', 422);

$response = [
    'success' => true,
    'message' => 'Jika email terdaftar, instruksi reset kata sandi telah dikirim. Periksa kotak masuk Anda.',
];

try {
    $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Batasi: maksimal 3 permintaan aktif per jam per akun.
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        $cnt->execute([$user['id']]);
        if ((int)$cnt->fetchColumn() < 3) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")
                ->execute([$user['id'], hash('sha256', $token)]);

            // Tautan menuju halaman frontend reset-sandi.html (satu folder dengan login.html).
            $scheme = is_https() ? 'https' : 'http';
            $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $dir    = rtrim(dirname(dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/\\');
            $link   = $scheme . '://' . $host . $dir . '/frontend/reset-sandi.html?token=' . $token;

            $subject = 'Atur ulang kata sandi CHARMY';
            $body = "Halo {$user['name']},\n\nKami menerima permintaan untuk mengatur ulang kata sandi akun CHARMY Anda.\n"
                  . "Buka tautan berikut (berlaku 1 jam):\n$link\n\nJika Anda tidak memintanya, abaikan email ini.\n";
            $headers = "From: CHARMY <no-reply@charmy.local>\r\nContent-Type: text/plain; charset=UTF-8";

            $sent = false;
            if (!CHARMY_DEV_MODE) $sent = @mail($user['email'], $subject, $body, $headers);
            if (!$sent && !CHARMY_DEV_MODE) error_log('[CHARMY] Gagal mengirim email reset ke akun #' . $user['id']);

            if (CHARMY_DEV_MODE) {
                @file_put_contents(__DIR__ . '/../../storage/mail.log',
                    '[' . date('Y-m-d H:i:s') . "] To: {$user['email']}\n$body\n-----\n", FILE_APPEND | LOCK_EX);
                $response['dev_reset_link'] = $link; // HANYA di CHARMY_DEV_MODE
            }
        }
    }
} catch (Throwable $e) {
    error_log('[CHARMY] forgot_password: ' . $e->getMessage());
    json_error('Permintaan gagal diproses. Silakan coba lagi.', 500);
}

json_response($response);
