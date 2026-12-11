<?php
// Validasi alamat bersama (create.php & update.php).
function validate_address_input(array $d): array
{
    $label    = clean_str($d['label'] ?? 'Rumah');
    $name     = clean_str($d['recipient_name'] ?? '');
    $phone    = normalize_phone(clean_str($d['phone'] ?? ''));
    $line     = clean_str($d['address_line'] ?? '');
    $city     = clean_str($d['city'] ?? '');
    $province = clean_str($d['province'] ?? '');
    $postal   = clean_str($d['postal_code'] ?? '');

    $errors = [];
    if ($label === '') $label = 'Rumah';
    if (str_len($label) > 50) $errors['label'] = 'Label maksimal 50 karakter';
    if ($name === '' || str_len($name) > 100) $errors['recipient_name'] = 'Nama penerima wajib diisi (maksimal 100 karakter)';
    if (!valid_phone($phone) || strlen($phone) > 20) $errors['phone'] = 'Nomor telepon/WhatsApp tidak valid (8-15 digit)';
    if ($line === '' || str_len($line) > 255) $errors['address_line'] = 'Alamat lengkap wajib diisi (maksimal 255 karakter)';
    if ($city === '' || str_len($city) > 80) $errors['city'] = 'Kota wajib diisi';
    if ($province === '' || str_len($province) > 80) $errors['province'] = 'Provinsi wajib diisi';
    if ($postal !== '' && !preg_match('/^[0-9]{4,10}$/', $postal)) $errors['postal_code'] = 'Kode pos tidak valid';

    if ($errors) json_error(reset($errors), 422, ['errors' => $errors]);

    return [
        'label' => $label, 'recipient_name' => $name, 'phone' => $phone, 'address_line' => $line,
        'city' => $city, 'province' => $province, 'postal_code' => $postal !== '' ? $postal : null,
        'is_default' => !empty($d['is_default']) ? 1 : 0,
    ];
}

function fetch_addresses(PDO $pdo, int $uid): array
{
    $stmt = $pdo->prepare("SELECT id, label, recipient_name, phone, address_line, city, province, postal_code, is_default
                           FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['is_default'] = (int)$r['is_default']; }
    return $rows;
}
