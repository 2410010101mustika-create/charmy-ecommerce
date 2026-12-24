<?php
// Kerangka halaman admin: sidebar + area isi.
function admin_icon($n)
{
    $i = [
        'dash'  => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
        'box'   => '<path d="M21 8 12 3 3 8v8l9 5 9-5zM3 8l9 5 9-5M12 13v8"/>',
        'order' => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM9 8h6M9 12h6"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c2.4.6 4 2.2 4 5.2"/>',
        'chart' => '<path d="M5 21V10M12 21V4M19 21v-8"/>',
        'bell'  => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $i[$n] . '</svg>';
}

function admin_head($title, $active, $page)
{
    global $ADMIN;
    $menu = [
        'dashboard' => ['dashboard.php', 'dash', 'Dashboard'],
        'produk'    => ['produk.php', 'box', 'Produk & Stok'],
        'pesanan'   => ['pesanan.php', 'order', 'Pesanan'],
        'pelanggan' => ['pelanggan.php', 'users', 'Pelanggan'],
        'laporan'   => ['laporan.php', 'chart', 'Laporan'],
        'promo'     => ['promo.php', 'chart', 'Promo & Voucher'],
    ];
    $heart = '<span class="logo__icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="#fff" stroke="#3f3338" stroke-width="2"><path d="M12 21s-7-4.6-9.3-9A5.3 5.3 0 0 1 12 6a5.3 5.3 0 0 1 9.3 6c-2.3 4.4-9.3 9-9.3 9z"/></svg></span>';
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . htmlspecialchars($title) . ' - Admin CHARMY</title>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/pages.css"><link rel="stylesheet" href="admin.css"></head>';
    echo '<body class="adm" data-page="' . $page . '"><div class="adm__shell"><aside class="adm__side"><div class="adm__brand">' . $heart . '<div><b>CHARMY</b><small>Panel Admin</small></div></div>';
    echo '<div class="adm__label">MENU</div><nav>';
    foreach ($menu as $key => $m) {
        echo '<a href="' . $m[0] . '"' . ($active === $key ? ' class="active"' : '') . '>' . admin_icon($m[1]) . $m[2] . '</a>';
    }
    echo '</nav><div class="adm__me"><span class="avatar">' . admin_icon('user') . '</span><div><b>' . htmlspecialchars($ADMIN['name']) . '</b><small>Pengelola Toko</small></div>';
    echo '<button id="admLogout" title="Keluar">&#x238B;</button></div></aside><main class="adm__main">';
}

function admin_foot()
{
    echo '</main></div><script src="admin.js"></script></body></html>';
}
