# PROJECT_STATUS - CHARMY E-Commerce

Diperbarui pada tahap pengembangan ini. Baseline = repository GitHub terbaru (backend sesi/auth buatan tim, SQL `charmy_db.sql`).

## Cara membaca status
- **Kode selesai** = fitur sudah ditulis di repository.
- **Uji simulasi** = JavaScript frontend lulus uji terhadap server tiruan (`tests-simulasi/`).
- **Belum diuji nyata** = belum dijalankan dengan PHP + MySQL asli / Midtrans / Render / Docker.

| Area | Kode selesai | Uji simulasi | Diuji PHP+MySQL asli | Midtrans Sandbox | Render/Docker |
|---|---|---|---|---|---|
| Registrasi, login, logout, session (backend tim) | ya (milik tim) | ya (FE) | belum | - | belum |
| Lupa/reset password (backend tim) | ya | ya (FE) | belum | - | belum |
| Profil, alamat, wishlist, notifikasi | ya | ya | belum | - | belum |
| Produk + rating/ulasan, pencarian, filter, urut | ya | ya | belum | - | belum |
| Keranjang, ongkir server, voucher | ya | ya | belum | - | belum |
| Checkout transaksional + validasi stok/harga di server | ya (tim) + voucher/ongkir | ya (FE) | belum | - | belum |
| Midtrans Snap (create/notify/sync, signature, anti-ganda) | ya | ya (Snap disimulasikan) | belum | **belum** | belum |
| Panel admin: dashboard, produk, upload foto, kategori, stok, pesanan, pelanggan, laporan | ya | ya | belum | - | belum |
| Promo: voucher + banner (dikelola admin) | ya | ya | belum | - | belum |
| Dockerfile, Apache, health check, render.yaml, .env.example | ya | - | - | - | **belum** |
| Migrasi database 002 + runner `tools/migrate.php` | ya | - | belum | - | belum |
| Penyimpanan foto S3-kompatibel (R2/B2/S3) | ya | - | belum | - | belum |

## Belum dikerjakan / keputusan terbuka
1. **Seluruh pengujian PHP+MySQL (Laragon) dan Docker** - belum bisa dijalankan di lingkungan pengembangan ini (tidak ada PHP/MySQL/Docker). WAJIB dijalankan sebelum dipakai (docs/PENGUJIAN.md).
2. **Production Midtrans**: belum diaktifkan (menunggu akun merchant disetujui). Lihat docs/MIDTRANS.md.
3. **Email nyata** untuk reset password: belum ada (produksi butuh SMTP/layanan email). Saat ini produksi tidak menampilkan tautan; wajib disambungkan ke email sebelum go-live.
4. **Google AdSense / iklan pihak ketiga**: sengaja tidak dipasang (opsional, butuh persetujuan akun; tidak boleh di checkout/login/admin).
5. Foto atribut produk (bahan/warna) dan "Boneka Mini" sebagai kategori: ditentukan admin lewat panel (kategori dapat ditambah).
6. Refund Midtrans: status `refund` diterima & dicatat (pesanan dibatalkan, stok kembali) tetapi belum diuji; proses refund di dashboard Midtrans dilakukan manual.
7. Batas laju (rate limit) login & CAPTCHA belum ada.

## Cara melanjutkan jika proses terhenti
1. Baca `docs/PERUBAHAN.md` (daftar berkas yang ditambah/diubah) dan tabel di atas.
2. Jalankan migrasi: `php backend/tools/migrate.php` (aman diulang).
3. Kerjakan butir "Belum dikerjakan", mulai dari pengujian Laragon (docs/PENGUJIAN.md), jangan menulis ulang yang sudah ada.
