<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php';
$editId = (int) ($_GET['id'] ?? 0);
admin_head($editId ? 'Edit Produk' : 'Tambah Produk', 'produk', 'produk-form'); ?>
<div class="adm__top"><div><h1><?= $editId ? 'Edit Produk' : 'Tambah Produk' ?></h1><p class="muted" id="pfSub">Lengkapi informasi produk</p></div></div>
<div id="pf" data-id="<?= $editId ?>" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div>
<?php admin_foot(); ?>
