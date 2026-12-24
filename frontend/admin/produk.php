<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php'; admin_head('Produk & Stok', 'produk', 'produk'); ?>
<div class="adm__top"><div><h1>Manajemen Produk</h1><p class="muted" id="prodSub">Kelola produk CHARMY</p></div>
  <div class="adm__actions"><a class="btn btn--outline" href="kategori.php">Kelola Kategori</a><a class="btn btn--outline" href="stok.php">Manajemen Stok</a><a class="btn" href="produk-form.php">+ Tambah Produk</a></div></div>
<div class="adm__filters"><div class="search" style="flex:0 1 380px;height:40px"><input id="q" placeholder="Cari nama produk..." type="search"></div><div class="chips" id="catChips" style="margin:0"></div></div>
<div id="prod" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div>
<?php admin_foot(); ?>
