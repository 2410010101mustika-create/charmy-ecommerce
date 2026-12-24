<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php'; admin_head('Pelanggan', 'pelanggan', 'pelanggan'); ?>
<div class="adm__top"><div><h1>Manajemen Pelanggan</h1><p class="muted">Data pelanggan CHARMY</p></div></div>
<div class="adm__filters"><div class="search" style="flex:0 1 380px;height:40px"><input id="q" placeholder="Cari nama atau kontak..." type="search"></div></div>
<div class="adm__cols"><div id="cus" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div><aside id="cusDetail" class="box" hidden></aside></div>
<?php admin_foot(); ?>
