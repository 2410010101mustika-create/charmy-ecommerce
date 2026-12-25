# Panduan admin

**Membuat/reset admin** (hanya dari terminal, bukan dari web):
`php backend/tools/create_admin.php admin@toko.com "Nama Admin" "KataSandiKuat123"` (Terminal Laragon / `docker exec`). Panduan lama tim: `ADMIN_SETUP.md`.
Login: `frontend/admin/login.php` (akun pelanggan biasa ditolak).

Menu: Dashboard (statistik nyata dari database), Produk & Stok (tambah/ubah/nonaktifkan, unggah foto ≤ 2 MB JPG/PNG/WEBP), Kategori, Pesanan (verifikasi manual, kirim + resi, selesai, batal), Pelanggan, Laporan (periode + ekspor CSV), Promo & Voucher (voucher dan banner beranda).
Aturan status pesanan: menunggu_pembayaran/verifikasi → diproses (setelah lunas) → dikirim (wajib kurir + resi) → selesai; pembatalan mengembalikan stok & voucher. Pesanan yang sudah dibayar lalu dibatalkan **tidak** otomatis direfund (lakukan refund di dashboard Midtrans).
"Hapus" produk = nonaktif (riwayat pesanan harus tetap utuh).
Keamanan: setiap aksi admin diperiksa `require_admin()` di backend; halaman `admin/*.php` juga memeriksa peran di server.
