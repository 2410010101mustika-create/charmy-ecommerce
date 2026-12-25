# Midtrans: Sandbox dan Production

Alur (semua nominal dihitung di server; browser tidak dipercaya):
1. Checkout membuat pesanan (`orders/checkout.php`): stok & harga divalidasi ulang, ongkir/voucher dihitung server, kode pesanan unik.
2. Halaman "Pesanan berhasil" memanggil `payments/create.php` → backend meminta **Snap Token** ke Midtrans (item & total dari database; harus sama dengan tagihan) → popup Snap dibuka.
3. Midtrans memanggil `payments/notify.php` (HTTP Notification). Backend memverifikasi **signature** `SHA512(order_id+status_code+gross_amount+ServerKey)` dan nominal, lalu memperbarui `payments` & `orders` dalam transaksi database. Notifikasi ganda diabaikan (`midtrans_events`).
4. `payments/sync.php` (tombol "Cek Status Pembayaran" / saat popup ditutup) bertanya ke Midtrans Status API - berguna di localhost.
Pemetaan status: `settlement`/`capture(accept)` → lunas + pesanan diproses; `capture(challenge)` → menunggu_verifikasi; `pending` → tetap menunggu; `deny/cancel/failure` → ditolak + pesanan dibatalkan + stok kembali; `expire` → kedaluwarsa + dibatalkan + stok kembali; `refund/chargeback` → pesanan dibatalkan, stok kembali, status bayar dibiarkan (refund dicatat).

## Sandbox
1. Daftar https://dashboard.sandbox.midtrans.com → Settings → Access Keys → salin Server Key & Client Key ke `.env` (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`; `MIDTRANS_IS_PRODUCTION=false`).
2. Notification URL (menu Settings → Configuration; nama menu dapat berubah): `https://DOMAIN-ANDA/backend/api/payments/notify.php`. Di localhost, Midtrans tidak bisa menjangkau komputer Anda - pakai tunnel (mis. ngrok) atau andalkan tombol "Cek Status Pembayaran".
3. Uji: checkout → Bayar → pilih metode → gunakan simulator Sandbox (https://docs.midtrans.com/docs/testing-payment-on-sandbox ; kartu uji 4811 1111 1111 1114 pada dokumentasi Midtrans). Periksa status berubah ke Lunas/Diproses dan notifikasi muncul.
4. Uji skenario gagal (deny), kedaluwarsa (expire), dan callback ganda; pastikan stok kembali.

## Production (HANYA setelah akun merchant disetujui)
1. Lengkapi pendaftaran merchant dan tunggu persetujuan Midtrans. Salin kunci **Production** (`Mid-server-…`, `Mid-client-…`).
2. Set di server: `MIDTRANS_IS_PRODUCTION=true`, kunci produksi. (Kode otomatis memakai host `app.midtrans.com` / `api.midtrans.com`.)
3. Isi Notification URL di dashboard **Production** dengan domain HTTPS publik Anda.
4. Lakukan satu transaksi kecil sungguhan dan verifikasi: status berubah, dana tercatat di dashboard, refund dapat dilakukan.
5. Sebelum itu jangan menyebut pembayaran sungguhan "aktif". Server Key tidak boleh di Git/JavaScript.
