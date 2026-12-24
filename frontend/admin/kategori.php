<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php'; admin_head('Kategori', 'produk', 'kategori'); ?>
<div class="adm__top"><div><h1>Kategori Produk</h1><p class="muted">Tambah, ubah, atau hapus kategori</p></div><div class="adm__actions"><a class="btn btn--outline" href="produk.php">Kembali ke Produk</a></div></div>
<div id="cat" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div>
<?php admin_foot(); ?>
