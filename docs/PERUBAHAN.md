# Catatan perubahan (dibanding repository baseline)

## Database (aman; tidak ada data dihapus, tidak ada kolom lama diubah)
Dijalankan lewat `php backend/tools/migrate.php` (idempoten) atau manual: `backend/sql/migrations/002_midtrans_vouchers.sql`.
**Backup dulu:** `mysqldump -u root charmy_db > backup_sebelum_002.sql`

| Perubahan | Alasan | Dampak |
|---|---|---|
| `payments` + kolom `midtrans_order_id` (unik), `snap_token`, `transaction_id`, `payment_type`, `gateway_status`, `fraud_status` | menyimpan data transaksi Midtrans | baris lama bernilai NULL, tidak terpengaruh |
| `orders` + kolom `voucher_code` | mencatat voucher yang dipakai (potongan tetap di kolom `discount` yang sudah ada) | NULL untuk pesanan lama |
| tabel baru `midtrans_events` | mencegah notifikasi Midtrans ganda diproses dua kali | tabel baru |
| tabel baru `vouchers` | voucher diskon dikelola admin | tabel baru |
| tabel baru `banners` | banner promo di beranda dikelola admin | tabel baru |
| tabel baru `schema_migrations` (oleh runner) | mencatat migrasi yang sudah jalan | tabel baru |

## Backend - berkas BARU
`includes/env.php`, `includes/orders_lib.php`, `includes/midtrans.php`, `includes/storage.php`,
`api/payments/create.php`, `notify.php`, `sync.php`, `api/vouchers/validate.php`, `api/banners/index.php`, `api/health.php`,
`api/admin/upload_image.php`, `tools/migrate.php`, `sql/migrations/002_midtrans_vouchers.sql`.

## Backend - berkas DIUBAH
| Berkas | Perubahan |
|---|---|
| `config/database.php` | konfigurasi dari `.env`/environment (host, port, nama, user, pass, SSL CA); `CHARMY_DEV_MODE` dari env, default **false** |
| `api/orders/checkout.php` | ongkir dari konfigurasi server (`CHARMY_SHIPPING_COST`), dukungan `voucher_code` (dihitung server, kuota dikunci `FOR UPDATE`); respons tetap kompatibel |
| `api/orders/cancel.php` | memakai `order_cancel_core` (stok & voucher dikembalikan, idempoten) + membatalkan transaksi Midtrans (best effort) |
| `api/orders/detail.php` | menambah objek `payment` pada respons |
| `api/cart/index.php` | menambah `shipping_cost`, `discount`, `total` pada respons |
| `api/products/index.php` | menambah `rating`, `review_count`, `created_at`, `low_stock_threshold` |
| `api/admin/index.php` | ditulis ulang dengan **semua aksi lama dipertahankan** (nama & bentuk respons sama); ditambah: aturan alur status pesanan, pengembalian stok saat batal, notifikasi ke pelanggan, kategori (simpan/hapus), voucher, banner, detail & aktivasi pelanggan, ekspor CSV |
| `api/admin/dashboard.php` | **dihapus**: berkas lama memakai kolom/status yang tidak ada di database (`is_active` pada products, `dibayar`) sehingga selalu gagal; digantikan `index.php?action=dashboard` |

## Frontend
Seluruh halaman pelanggan memakai API sesi (bukan `user_id` dari browser). Berkas baru: `js/pay.js`, `admin/*.php`, `admin/admin.js`, `admin/admin.css`, `reset-sandi.html`, `promo.php`. `tentang-kami.html` milik tim dipertahankan.

## Deployment
`Dockerfile`, `docker/apache.conf`, `docker/php.ini`, `docker/entrypoint.sh`, `.dockerignore`, `render.yaml`, `.env.example`, `.gitignore`.
