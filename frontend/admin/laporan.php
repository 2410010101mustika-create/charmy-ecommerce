<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php'; admin_head('Laporan', 'laporan', 'laporan'); ?>
<div class="adm__top"><div><h1>Laporan Penjualan</h1><p class="muted" id="repSub">Periode</p></div><div class="adm__actions"><a class="btn" id="btnExport" href="#">Ekspor Laporan</a></div></div>
<div class="adm__filters"><label class="muted" style="font-size:13px">Dari <input type="date" id="rFrom" class="input" style="width:auto;height:38px"></label><label class="muted" style="font-size:13px">Sampai <input type="date" id="rTo" class="input" style="width:auto;height:38px"></label><button class="btn btn--outline btn--sm" id="rGo">Terapkan</button></div>
<div id="rep" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div>
<?php admin_foot(); ?>
