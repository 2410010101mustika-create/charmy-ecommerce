// =====================================================
// config.js  -  SATU-SATUNYA tempat pengaturan API.
// Ubah file ini saja saat backend teman sudah jadi.
// =====================================================

const CONFIG = {
  // Alamat server backend (PHP). Contoh jika pakai XAMPP:
  // "http://localhost/charmy-ecommerce"
  // Kosongkan ("") jika frontend & backend satu server/satu domain.
  API_BASE_URL: "",

  // Endpoint dari tim backend (sesuai instruksi dosen)
  // Endpoint produk dari backend teman: backend/api/products/index.php
  // Path RELATIF dari frontend/katalog.html → ../backend/... (tidak tergantung nama folder di htdocs)
  PRODUCTS_ENDPOINT: "../backend/api/products/index.php",

  // Awalan untuk gambar jika field "image" hanya berisi nama file / path relatif.
  // Isi sesuai lokasi gambar sebenarnya, contoh: "../uploads/products/"
  // (isi field image di database belum terlihat di kode backend)
  IMAGE_BASE_URL: "",

  // Produk dengan stok <= angka ini ditampilkan "Sisa N" (sesuai Figma admin: <= 10)
  LOW_STOCK_THRESHOLD: 10,

  // Respons backend: { success, message, total, data: [ ... ] }  → daftar produk ada di "data".
  RESPONSE_LIST_KEY: "data",

  // ---------------------------------------------------
  // PEMETAAN FIELD - sesuai SELECT di backend/api/products/index.php
  // Field API (backend/api/products/index.php): id, category_id, category_name, name, slug,
  //            description, material, color, suitable_for, price, stock, low_stock_threshold,
  //            image, status, created_at, rating, review_count
  // Field yang TIDAK ada di API diisi "" (rating, jumlah ulasan, tanggal dibuat);
  // kartu otomatis menyembunyikan rating, dan "Terbaru" diurutkan berdasarkan id.
  // ---------------------------------------------------
  FIELD_MAP: {
    id: "id",
    name: "name",
    price: "price",
    category: "category_name",
    image: "image",
    rating: "rating",
    reviewCount: "review_count",
    stock: "stock",
    createdAt: "created_at",
    description: "description",
    material: "material",
    color: "color",
    suitableFor: "suitable_for",
    lowStock: "low_stock_threshold"
  }
};

// =====================================================
// Tambahan untuk halaman lain (keranjang, checkout, pesanan).
// Endpoint sesuai file di folder backend/api/.
// =====================================================
Object.assign(CONFIG, {
  // Autentikasi & akun (session PHP lewat cookie; browser TIDAK mengirim user_id)
  ME_ENDPOINT:       "../backend/api/auth/check.php",
  LOGIN_ENDPOINT:    "../backend/api/auth/login.php",
  REGISTER_ENDPOINT: "../backend/api/auth/register.php",
  LOGOUT_ENDPOINT:   "../backend/api/auth/logout.php",
  FORGOT_ENDPOINT:   "../backend/api/auth/forgot_password.php",
  RESET_ENDPOINT:    "../backend/api/auth/reset_password.php",
  PROFILE_ENDPOINT:        "../backend/api/user/profile.php",          // GET (baca) / POST (ubah)
  ADDRESS_LIST_ENDPOINT:   "../backend/api/addresses/index.php",
  ADDRESS_CREATE_ENDPOINT: "../backend/api/addresses/create.php",
  ADDRESS_UPDATE_ENDPOINT: "../backend/api/addresses/update.php",
  ADDRESS_DELETE_ENDPOINT: "../backend/api/addresses/delete.php",
  ADDRESS_DEFAULT_ENDPOINT:"../backend/api/addresses/set_default.php",
  WISHLIST_ENDPOINT:        "../backend/api/wishlist/index.php",
  WISHLIST_ADD_ENDPOINT:    "../backend/api/wishlist/add.php",
  WISHLIST_REMOVE_ENDPOINT: "../backend/api/wishlist/remove.php",
  NOTIF_ENDPOINT:      "../backend/api/notifications/index.php",
  NOTIF_READ_ENDPOINT: "../backend/api/notifications/mark_read.php",

  // Keranjang, pesanan, voucher, banner
  CART_LIST_ENDPOINT:   "../backend/api/cart/index.php",
  CART_ADD_ENDPOINT:    "../backend/api/cart/add.php",
  CART_UPDATE_ENDPOINT: "../backend/api/cart/update.php",
  CART_DELETE_ENDPOINT: "../backend/api/cart/delete.php",
  CHECKOUT_ENDPOINT:      "../backend/api/orders/checkout.php",
  ORDER_HISTORY_ENDPOINT: "../backend/api/orders/history.php",
  ORDER_DETAIL_ENDPOINT:  "../backend/api/orders/detail.php",
  ORDER_CANCEL_ENDPOINT:  "../backend/api/orders/cancel.php",
  VOUCHER_VALIDATE_ENDPOINT: "../backend/api/vouchers/validate.php",
  BANNERS_ENDPOINT:          "../backend/api/banners/index.php",

  // Pembayaran Midtrans (Server Key hanya ada di backend)
  PAY_SNAP_ENDPOINT: "../backend/api/payments/create.php",
  PAY_SYNC_ENDPOINT: "../backend/api/payments/sync.php"
});
