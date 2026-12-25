# Panduan instalasi Laragon

1. Letakkan proyek di `C:\laragon\www\charmy-ecommerce`. Start **Apache** dan **MySQL**.
2. Buat database `charmy_db` (HeidiSQL). **Backup** bila database sudah berisi data: `mysqldump -u root charmy_db > backup.sql`.
3. Salin `.env.example` → `.env` (di root proyek). Untuk Laragon biasanya cukup: `CHARMY_DB_HOST=localhost`, `CHARMY_DB_USER=root`, `CHARMY_DB_PASS=` (kosong), `CHARMY_DEV_MODE=true`.
4. Impor & migrasi lewat Terminal Laragon di folder proyek:
   - Database **kosong**: `php backend/tools/migrate.php --import-base`
   - Database **sudah ada** (data tugas sebelumnya): `php backend/tools/migrate.php` (hanya menambah; tidak menghapus data).
5. Buat admin: lihat `docs/ADMIN.md`.
6. Buka `http://localhost/charmy-ecommerce/frontend/beranda.html` (atau `http://charmy-ecommerce.test/frontend/beranda.html`).
7. Cek kesehatan: `http://localhost/charmy-ecommerce/backend/api/health.php?db=1` → harus `"status":"ok"` dan `"migrations":"ok"`.
8. Foto produk yang diunggah admin tersimpan di `frontend/images/uploads/` (lokal). Untuk online gunakan bucket (docs/DEPLOY_RENDER.md).
9. Tes Midtrans Sandbox: `docs/MIDTRANS.md`. Di Windows bila muncul error SSL cURL, perbarui `curl.cainfo` di `php.ini` Laragon (bukan mematikan verifikasi).
