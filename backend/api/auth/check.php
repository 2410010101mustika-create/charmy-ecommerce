<?php
require_once __DIR__ . '/../../config/database.php';

$uid = require_login($pdo);

$stmt = $pdo->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$uid]);
$u = $stmt->fetch();

json_response([
    'success' => true,
    'message' => 'Session aktif',
    'data' => ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'phone' => $u['phone'], 'role' => $u['role']],
]);
