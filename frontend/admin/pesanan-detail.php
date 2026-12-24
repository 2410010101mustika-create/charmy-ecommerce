<?php require __DIR__ . '/_guard.php'; require __DIR__ . '/_layout.php'; admin_head('Detail Pesanan', 'pesanan', 'pesanan-detail'); ?>
<div id="od" data-id="<?= (int) ($_GET['id'] ?? 0) ?>" class="status status--loading"><div class="spinner"></div><p>Memuat...</p></div>
<?php admin_foot(); ?>
