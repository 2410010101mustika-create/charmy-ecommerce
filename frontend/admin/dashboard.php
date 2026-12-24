<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php'; admin_head('Dashboard', 'dashboard', 'dashboard'); ?>
<div class="adm__top"><div><h1>Dashboard</h1><p class="muted" id="dashSub">Ringkasan toko CHARMY</p></div></div>
<div id="dash" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div>
<?php admin_foot(); ?>
