// =====================================================
// config.js  -  SATU-SATUNYA tempat pengaturan API.
// Mengikuti kontrak backend ASLI (folder backend/ tidak diubah).
// =====================================================

const CONFIG = {
  // Alamat server backend (PHP). Contoh jika pakai XAMPP:
  // "http://localhost/charmy-ecommerce"
  // Kosongkan ("") jika frontend & backend satu server/satu domain.
  API_BASE_URL: "",

  // Endpoint produk: backend/api/products/index.php
  // Path RELATIF dari frontend/*.html → ../backend/... (tidak tergantung nama folder di Laragon)
  PRODUCTS_ENDPOINT: "../backend/api/products/index.php",

  // Kolom image di database berisi path seperti "images/products/xxx.jpg"
  // (relatif terhadap folder frontend), jadi awalan dikosongkan.
  IMAGE_BASE_URL: "",

  // API produk TIDAK mengirim batas stok minimum, jadi batas "Sisa N" ditentukan di sini (Figma: <= 10)
  LOW_STOCK_THRESHOLD: 10,

  // Respons backend: { success, message, total, data: [ ... ] }  → daftar produk ada di "data".
  RESPONSE_LIST_KEY: "data",

  // ---------------------------------------------------
  // PEMETAAN FIELD - sesuai SELECT di backend/api/products/index.php
  // Field yang dikirim API asli: id, category_id, category_name, name, slug, description,
  //                              price, stock, image, status
  // Field yang TIDAK ada di API (rating, jumlah ulasan, tanggal dibuat) dikosongkan:
  // kartu otomatis menyembunyikan rating, dan "Terbaru" diurutkan berdasarkan id.
  // ---------------------------------------------------
  FIELD_MAP: {
    id: "id",
    name: "name",
    price: "price",
    category: "category_name",
    image: "image",
    rating: "",
    reviewCount: "",
    stock: "stock",
    createdAt: "",
    description: "description"
  }
};

// =====================================================
// Endpoint keranjang & pesanan (kontrak asli backend/api/cart dan backend/api/orders).
// =====================================================
Object.assign(CONFIG, {
  CART_LIST_ENDPOINT:   "../backend/api/cart/index.php",     // GET  ?user_id=
  CART_ADD_ENDPOINT:    "../backend/api/cart/add.php",       // POST JSON {user_id, product_id, quantity}
  CART_UPDATE_ENDPOINT: "../backend/api/cart/update.php",    // POST JSON {user_id, product_id, quantity}  (quantity = jumlah BARU)
  CART_DELETE_ENDPOINT: "../backend/api/cart/delete.php",    // POST JSON {user_id, product_id}
  CHECKOUT_ENDPOINT:    "../backend/api/orders/checkout.php",// POST JSON {user_id, address_id, payment_method, notes}
  ORDER_HISTORY_ENDPOINT: "../backend/api/orders/history.php", // GET ?user_id=
  ORDER_DETAIL_ENDPOINT:  "../backend/api/orders/detail.php",  // GET ?user_id=&order_id=
  ORDER_CANCEL_ENDPOINT:  "../backend/api/orders/cancel.php",  // POST JSON {user_id, order_id}

  // checkout.php menetapkan ongkos kirim = 0 dan diskon = 0, jadi tampilan mengikuti backend.
  SHIPPING_FEE: 0,
  DISCOUNT: 0,

  // Nama kategori di database (Keychain, Bag Charm, Phone Charm) TIDAK diubah.
  // Hanya label tampilan: Keychain ditampilkan sebagai "Ganci" (sesuai Figma).
  CATEGORY_LABELS: { Keychain: "Ganci" },

  // ---------------------------------------------------
  // AKUN UJI (pengganti login)
  // Backend asli TIDAK punya API login/profil/alamat, tetapi API keranjang & pesanan
  // mewajibkan user_id (dan checkout mewajibkan address_id). Karena itu frontend memakai
  // pelanggan yang SUDAH ADA di database: users.id = 2 dengan addresses.id = 1.
  // Ini bukan login: siapa pun yang membuka website bertindak sebagai pelanggan ini.
  // ---------------------------------------------------
  TEST_USER: { id: 2, addressId: 1 }
});
