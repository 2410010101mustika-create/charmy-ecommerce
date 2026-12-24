<?php
// Halaman login admin (publik). Memakai endpoint login yang sama; peran admin diperiksa di sini dan di server.
require_once __DIR__ . '/../../backend/config/database.php';
$uid = current_user_id($pdo);
if ($uid) {
    $q = $pdo->prepare("SELECT role FROM users WHERE id = ? AND is_active = 1");
    $q->execute([$uid]);
    if ($q->fetchColumn() === 'admin') { header('Location: dashboard.php'); exit; }
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login Admin - CHARMY</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/pages.css"><link rel="stylesheet" href="admin.css"></head>
<body class="adm-login" data-page="login">
<span class="d1"></span><span class="d2"></span><span class="d3">✦</span>
<div class="adm-login__card">
  <div class="logo" style="justify-content:center"><span class="logo__icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="#fff" stroke="#3f3338" stroke-width="2"><path d="M12 21s-7-4.6-9.3-9A5.3 5.3 0 0 1 12 6a5.3 5.3 0 0 1 9.3 6c-2.3 4.4-9.3 9-9.3 9z"/></svg></span><span class="logo__text">CHARMY</span></div>
  <div style="text-align:center;margin:10px 0 14px"><span class="hero__tag" style="background:var(--pink-soft)">Panel Admin</span></div>
  <h1>Login Admin</h1><p class="muted" style="text-align:center;font-size:13px;margin:6px 0 24px">Masuk untuk mengelola produk, stok, dan pesanan.</p>
  <form id="loginForm">
    <div class="alert" id="note" hidden></div>
    <div class="field"><label>Email</label><input class="input" type="email" id="email" placeholder="admin@charmy.id" autocomplete="username" required></div>
    <div class="field"><label>Kata sandi</label><input class="input" type="password" id="pass" placeholder="Masukkan kata sandi" autocomplete="current-password" required></div>
    <button class="btn btn--block" type="submit">Masuk</button>
  </form>
  <p class="muted" style="text-align:center;font-size:12px;margin-top:20px">Khusus pengelola toko CHARMY</p>
</div>
<script src="admin.js"></script>
</body></html>
