# Deploy ke Render

## Fakta penting (diverifikasi dari dokumentasi Render saat penulisan - cek ulang harga/fitur terbaru)
- Render menyediakan **PostgreSQL terkelola, bukan MySQL**. MySQL harus (A) dijalankan sendiri sebagai *private service* Docker dengan **persistent disk** (berbayar), atau (B) memakai **MySQL terkelola eksternal**.
- Instance **free** *spin down* saat tidak dipakai dan filesystem-nya sementara; persistent disk tidak tersedia di plan free. Jangan menyimpan database atau foto upload di filesystem container.
- Harga tidak dicantumkan di sini - lihat https://render.com/pricing dan harga penyedia database pilihan Anda.

## Perbandingan database
| Opsi | Kelebihan | Kekurangan |
|---|---|---|
| A. MySQL sendiri di Render (private service + disk) | satu penyedia, jaringan privat | berbayar, Anda mengelola backup/upgrade/keamanan sendiri |
| B. MySQL terkelola eksternal (mis. Aiven, TiDB Cloud, atau penyedia lain yang kompatibel MySQL) | backup & pemeliharaan oleh penyedia, ada yang punya paket gratis terbatas | latensi antar-penyedia, batas paket gratis, kadang wajib SSL (`CHARMY_DB_SSL_CA`) |
**Rekomendasi:** opsi B untuk memulai (operasional paling ringan); pilih penyedia yang menawarkan backup otomatis dan SSL. Verifikasi ketersediaan/harga paket saat ini sebelum memilih.

## Penyimpanan foto
Gunakan bucket S3-kompatibel (Cloudflare R2, Backblaze B2, AWS S3): isi `S3_*` di `.env.example`. Kode `includes/storage.php` menandatangani upload (SigV4) tanpa SDK dan menyimpan URL publik di database. Tanpa `S3_BUCKET` foto disimpan lokal (hanya untuk Laragon).

## Langkah
1. Siapkan database MySQL (opsi A/B) dan catat host/port/nama/user/sandi. Siapkan bucket + URL publik.
2. Push repository ke GitHub (branch `main`). Pastikan `.env` tidak ikut (ada di `.gitignore`).
3. Render → **New → Blueprint** → pilih repo (membaca `render.yaml`) atau **New → Web Service → Docker**.
4. Isi Environment Variables (yang bertanda `sync: false` di `render.yaml`): `CHARMY_DB_*`, `CHARMY_BASE_URL` (URL https layanan Render/domain Anda), `MIDTRANS_*`, `S3_*`.
5. Pertama kali: `CHARMY_AUTO_MIGRATE=true` dan `CHARMY_MIGRATE_ARGS=--import-base` (mengimpor `database/charmy_db.sql` hanya bila database KOSONG, lalu migrasi). Setelah database terisi, ganti `CHARMY_MIGRATE_ARGS` menjadi kosong. Jangan lupa backup sebelum migrasi pada database berisi.
6. Buat admin: Render → Shell → `php backend/tools/create_admin.php email "Nama" "Sandi"`.
7. Health check: `/backend/api/health.php` (Render memakainya); detail DB: `/backend/api/health.php?db=1`.
8. HTTPS disediakan Render (sertifikat otomatis). Daftarkan Notification URL Midtrans: `https://DOMAIN/backend/api/payments/notify.php`.
9. Auto-deploy: `autoDeploy: true` pada `branch: main`.

## Uji Docker lokal (sebelum Render)
`docker build -t charmy .` lalu `docker run --rm -p 8080:10000 --env-file .env charmy` → buka `http://localhost:8080`.
