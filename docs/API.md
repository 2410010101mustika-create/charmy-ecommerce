# Daftar Endpoint API CHARMY

Basis URL: `http://localhost/charmy-ecommerce/backend/api`

**Format umum**
- Semua respons berupa JSON: `{ "success": true|false, "message": "...", "data": ... }`.
- Permintaan `POST` wajib berisi body JSON dengan header `Content-Type: application/json` (selain itu → `415`).
- Autentikasi memakai cookie session `CHARMYSESS` (di `fetch`: `credentials: "same-origin"`; di cURL: gunakan cookie jar).
- Endpoint bertanda 🔒 wajib login → tanpa login membalas `401`. `user_id` **tidak** dikirim klien.
- Kode status: `200/201` sukses, `400/422` input tidak valid, `401` belum login, `404` tidak ditemukan / bukan milik pengguna, `409` konflik (stok, duplikat, status), `405` metode salah, `500` kesalahan server.

## Autentikasi — `/auth`
| Method | Endpoint | Body / Query | Keterangan |
|---|---|---|---|
| POST | `/auth/register.php` | `name, email, phone?, password (min 8), password_confirm?` | Buat akun (password di-hash) dan langsung login. `409` bila email sudah terdaftar |
| POST | `/auth/login.php` | `email, password, remember?` | Login; `401` bila salah. `remember:true` → cookie 30 hari |
| POST | `/auth/logout.php` | `{}` | Mengakhiri session & token "ingat saya" |
| GET | `/auth/check.php` 🔒 | – | Data pengguna yang sedang login (`id, name, email, phone, role`) |
| POST | `/auth/forgot_password.php` | `email` | Respons selalu sama. Mode dev menambahkan `dev_reset_link` |
| POST | `/auth/reset_password.php` | `token, password (min 8), password_confirm?` | Token sekali pakai, berlaku 1 jam |

## Profil — `/user`
| Method | Endpoint | Body | Keterangan |
|---|---|---|---|
| GET | `/user/profile.php` 🔒 | – | Nama, email, nomor WhatsApp |
| POST | `/user/profile.php` 🔒 | `name, email, phone?` | Ubah profil (`409` bila email dipakai akun lain) |

## Alamat — `/addresses`
| Method | Endpoint | Body | Keterangan |
|---|---|---|---|
| GET | `/addresses/index.php` 🔒 | – | Daftar alamat (utama di urutan pertama) |
| POST | `/addresses/create.php` 🔒 | `label?, recipient_name, phone, address_line, city, province, postal_code?, is_default?` | Alamat pertama otomatis menjadi utama; maksimal 10 |
| POST | `/addresses/update.php` 🔒 | `id` + field di atas | Ubah alamat milik sendiri |
| POST | `/addresses/delete.php` 🔒 | `id` | Hapus; jika yang utama, alamat terbaru menjadi utama |
| POST | `/addresses/set_default.php` 🔒 | `id` | Pilih alamat utama |

## Produk — `/products`
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/products/index.php` | Produk aktif (publik) |

## Keranjang — `/cart`
| Method | Endpoint | Body | Keterangan |
|---|---|---|---|
| GET | `/cart/index.php` 🔒 | – | Item + `subtotal` per item + `subtotal` total |
| POST | `/cart/add.php` 🔒 | `product_id, quantity?` | Tambah; `409` bila melebihi stok |
| POST | `/cart/update.php` 🔒 | `product_id, quantity` | `quantity` = jumlah baru (1–99, tidak melebihi stok) |
| POST | `/cart/delete.php` 🔒 | `product_id` | Hapus item |

## Pesanan — `/orders`
| Method | Endpoint | Body / Query | Keterangan |
|---|---|---|---|
| POST | `/orders/checkout.php` 🔒 | `address_id?, payment_method (transfer_bank/e_wallet/qris), notes?` | Transaksi: simpan pesanan, kurangi stok, kosongkan keranjang, buat notifikasi. Tanpa `address_id` dipakai alamat utama |
| GET | `/orders/history.php` 🔒 | – | Riwayat pesanan + ringkasan `items` |
| GET | `/orders/detail.php?order_id=` 🔒 | – | `order`, `items`, `shipping` (resi bila ada) |
| POST | `/orders/cancel.php` 🔒 | `order_id` | Hanya status `menunggu_pembayaran`; stok dikembalikan |

## Wishlist — `/wishlist`
| Method | Endpoint | Body | Keterangan |
|---|---|---|---|
| GET | `/wishlist/index.php` 🔒 | – | `product_id` yang disimpan pengguna |
| POST | `/wishlist/add.php` 🔒 | `product_id` | Tidak membuat duplikat |
| POST | `/wishlist/remove.php` 🔒 | `product_id` | Hapus |

## Notifikasi — `/notifications`
| Method | Endpoint | Body | Keterangan |
|---|---|---|---|
| GET | `/notifications/index.php` 🔒 | – | Daftar (100 terbaru) + `unread_count` |
| POST | `/notifications/mark_read.php` 🔒 | `id` atau `all:true` | Tandai dibaca; mengembalikan `unread_count` |

## Tabel database yang dipakai
Tabel yang sudah ada: `users`, `addresses`, `carts`, `cart_items`, `products`, `categories`, `orders`, `order_items`, `payments`, `notifications`, `shipping`.
Tabel tambahan (`backend/sql/charmy_additional_tables.sql`): `wishlists`, `password_resets`, `remember_tokens`.


---
# Tambahan endpoint (tahap Midtrans, admin, promo)
Semua POST berformat JSON (Content-Type: application/json) dan memakai session cookie `CHARMYSESS`.

| Endpoint | Metode | Auth | Body / Keterangan |
|---|---|---|---|
| `payments/create.php` | POST | login | `{order_id}` → `{token, client_key, snap_js}` (Snap Token; total dari database) |
| `payments/notify.php` | POST | signature Midtrans | webhook Midtrans; balas 200 `{result}`; signature salah → 403 |
| `payments/sync.php` | POST | login | `{order_id}` → memeriksa status ke Midtrans lalu memperbarui database |
| `vouchers/validate.php` | POST | login | `{code}` → `{discount, subtotal, shipping_cost, total}` (pratinjau) |
| `banners/index.php` | GET | publik | banner promo aktif |
| `health.php` | GET | publik | `?db=1` juga memeriksa database & migrasi |
| `orders/checkout.php` | POST | login | sekarang menerima `voucher_code` (opsional); ongkir dari `CHARMY_SHIPPING_COST` |
| `orders/detail.php` | GET | login | respons ditambah `payment` |
| `cart/index.php` | GET | login | respons ditambah `shipping_cost`, `discount`, `total` |
| `admin/upload_image.php` | POST multipart | admin | field `image` (JPG/PNG/WEBP ≤ 2 MB), header `X-Requested-With: fetch` → `{image}` |
| `admin/index.php?action=` | GET/POST | admin | dashboard, products, product, product_save, product_delete, stock_update, categories, category_save, category_delete, orders, order, order_update, orders_export, customers, customer, customer_toggle, report, report_export, vouchers, voucher_save, voucher_delete, banners, banner_save, banner_delete |
