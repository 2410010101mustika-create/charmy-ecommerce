<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php'; admin_head('Manajemen Stok', 'produk', 'stok'); ?>
<div class="adm__top"><div><h1>Manajemen Stok</h1><p class="muted">Pantau ketersediaan stok setiap produk</p></div></div>
<div id="stk" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div>
<?php admin_foot(); ?>
