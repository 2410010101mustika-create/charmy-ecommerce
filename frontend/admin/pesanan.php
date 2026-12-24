<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php'; admin_head('Pesanan', 'pesanan', 'pesanan'); ?>
<div class="adm__top"><div><h1>Manajemen Pesanan</h1><p class="muted">Pantau dan verifikasi pesanan pelanggan</p></div><div class="adm__actions"><a class="btn btn--outline" href="../../backend/api/admin/index.php?action=orders_export">Ekspor</a></div></div>
<div class="chips" id="stChips"></div>
<div id="ord" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div>
<?php admin_foot(); ?>
