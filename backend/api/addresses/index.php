<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/addresses.php';

require_method('GET');
$uid = require_login($pdo);
json_response(['success' => true, 'message' => 'Daftar alamat berhasil diambil', 'data' => fetch_addresses($pdo, $uid)]);
