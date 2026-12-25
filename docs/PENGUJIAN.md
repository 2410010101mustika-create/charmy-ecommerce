# Pengujian

## Status jujur
| Pengujian | Hasil |
|---|---|
| Uji lokal dengan PHP + MySQL asli (Laragon) | **BELUM dijalankan** (lingkungan pengembangan tidak memiliki PHP/MySQL) |
| Uji Midtrans Sandbox | **BELUM** (belum ada kunci Sandbox) |
| Uji Docker | **BELUM** |
| Uji Render | **BELUM** |
| Uji Production | **BELUM** |
| Uji simulasi JavaScript frontend vs server tiruan | 51/51 lolos (`tests-simulasi/`) - bukan bukti PHP benar |
| Pemeriksaan sintaks statis PHP/JS | kurung/kutip PHP seimbang, JS lolos parser; bukan pengganti `php -l` |

## Yang harus dijalankan di Laragon (urutan)
0. `php -l` semua berkas: `for /r backend %f in (*.php) do php -l "%f"` (Windows) atau `find backend frontend -name "*.php" -exec php -l {} \;`.
1. `php backend/tools/migrate.php` → "Migrasi selesai". `health.php?db=1` → ok.
2. (Tim) `php backend/tests/api_test.php` bila tersedia, sesuai `docs/API.md`.
3. Pelanggan: daftar → login → cari/filter/urut → detail → keranjang (ubah/hapus) → tambah alamat → checkout dengan & tanpa voucher → bayar Sandbox → status Lunas → riwayat/detail/lacak → batalkan pesanan lain (pastikan stok kembali).
4. Keamanan: pelanggan B tidak bisa membuka `pesanan-detail.html?order_id=` milik A (harus 404); pelanggan tidak bisa memanggil `api/admin/index.php` (403); `notify.php` dengan signature salah → 403; kirim notifikasi yang sama 2× → hanya diproses sekali.
5. Admin: login admin → dashboard (angka cocok dengan data) → tambah produk + foto → edit → nonaktifkan → ubah stok → verifikasi/kirim/selesaikan pesanan → pelanggan → laporan (+CSV) → voucher & banner.
6. Setelah lulus: `docker build`, uji lokal, deploy Render, ulangi alur inti + Notification URL Midtrans.
