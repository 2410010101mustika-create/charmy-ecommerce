# CHARMY Admin API - Panduan pemasangan

Paket ini mempertahankan database `charmy_db` dan tampilan CSS/layout utama. API admin berada di `backend/api/admin/index.php` dan seluruh aksi memeriksa sesi serta role `admin` melalui `require_admin()`.

## Cara menjalankan
1. Ekstrak folder `charmy-ecommerce` ke `C:\laragon\www\` (backup folder lama terlebih dahulu).
2. Pastikan database MySQL `charmy_db` yang sudah ada tetap digunakan. Jangan import ulang dump data.
3. Periksa `backend/config/database.php`: default Laragon adalah host `localhost`, database `charmy_db`, user `root`, password kosong. Sesuaikan jika konfigurasi lokal berbeda.
4. Jalankan Laragon (Apache dan MySQL).
5. Buka `http://localhost/charmy-ecommerce/frontend/admin/login.html`.
6. Login dengan email dan kata sandi akun yang memiliki `users.role = 'admin'`.

## Fitur API
- Dashboard: ringkasan, tren penjualan, produk terlaris, pesanan terbaru.
- Produk: daftar, tambah, edit, nonaktifkan produk. Penghapusan dibuat soft-delete (`status='nonaktif'`) agar riwayat transaksi tetap aman.
- Stok: ubah stok dan batas minimum.
- Pesanan: daftar semua pelanggan, detail, ubah status pembayaran/pesanan, kurir dan resi.
- Pelanggan: daftar pelanggan, jumlah pesanan, total belanja lunas.
- Laporan: ringkasan periode berjalan, tren harian, produk terlaris, ekspor CSV.

## Catatan
- Form produk menerima path gambar yang sudah tersedia di folder frontend; unggah file gambar belum disediakan.
- Update status pesanan tidak otomatis mengembalikan stok saat pembatalan. Proses pembatalan/retur stok perlu kebijakan bisnis tersendiri agar stok tidak terhitung dua kali.
- Status pembayaran yang dianggap pendapatan adalah `lunas`, sesuai enum pada database.
- Paket tidak menyertakan `backend/storage/mail.log` karena file tersebut dapat memuat tautan reset akun. File konfigurasi database tidak diubah.
- Jalankan pengujian di salinan/backup database terlebih dahulu sebelum dipakai untuk transaksi nyata.
