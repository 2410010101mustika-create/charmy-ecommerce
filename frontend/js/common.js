// =====================================================
// common.js - dipakai SEMUA halaman:
// header, footer, helper API, keranjang, wishlist, notifikasi toast.
// =====================================================

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
const catLabel = (name) => (CONFIG.CATEGORY_LABELS && CONFIG.CATEGORY_LABELS[name]) || name || "";
const rupiah = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");
const norm = (s) => String(s ?? "").trim().toLowerCase();
const esc = (s) => { const d = document.createElement("div"); d.textContent = s ?? ""; return d.innerHTML; };
const getParam = (name) => new URLSearchParams(location.search).get(name);

// ---------- Ikon (SVG) ----------
const ICON = {
  heart: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.6-9.3-9A5.3 5.3 0 0 1 12 6a5.3 5.3 0 0 1 9.3 6c-2.3 4.4-9.3 9-9.3 9z"/></svg>',
  bell: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>',
  bag: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l1 14H5zM9 7a3 3 0 0 1 6 0"/></svg>',
  search: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
  cart: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.5 11h10l2-8H6.5"/><circle cx="9" cy="19.5" r="1"/><circle cx="17" cy="19.5" r="1"/></svg>',
  trash: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"/></svg>',
  user: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>',
  receipt: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM9 8h6M9 12h6"/></svg>',
  logout: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5V3h4M16 17l5-5-5-5M21 12H9"/></svg>',
  gift: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4"/><path d="M12 8v13M5 12v9h14v-9M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>',
  box: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5zM3 8l9 5 9-5M12 13v8"/></svg>',
  truck: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>',
  check: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>',
  arrow: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
  eye: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>',
  minus: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M5 12h14"/></svg>',
  plus: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
  bellDot: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>'
};
const LOGO = '<span class="logo__icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="#fff" stroke="#3f3338" stroke-width="2"><path d="M12 21s-7-4.6-9.3-9A5.3 5.3 0 0 1 12 6a5.3 5.3 0 0 1 9.3 6c-2.3 4.4-9.3 9-9.3 9z"/></svg></span>';

// ---------- Header & Footer ----------
function renderHeader() {
  const el = document.getElementById("site-header");
  if (!el) return;
  const nav = document.body.dataset.nav || "";
  const link = (key, href, label) => `<a href="${href}"${nav === key ? ' class="active"' : ""}>${label}</a>`;
  el.outerHTML = `
  <header class="header">
    <div class="container header__inner">
      <a href="beranda.html" class="logo">${LOGO}<span class="logo__text">CHARMY</span></a>
      <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button>
      <nav class="nav" id="nav">
        ${link("beranda", "beranda.html", "Beranda")}
        ${link("katalog", "katalog.html", "Katalog")}
        ${link("tentang", "tentang-kami.html", "Tentang Kami")}
        ${link("keranjang", "keranjang.html", "Keranjang")}
        ${link("pesanan", "pesanan.html", "Pesanan")}
        ${link("akun", "profil.html", "Akun")}
      </nav>
      <div class="header__search">${ICON.search}<input type="search" id="headerSearch" placeholder="Cari produk..."></div>
      <div class="header__icons">
        <a href="wishlist.html" class="icon-btn" aria-label="Wishlist">${ICON.heart}</a>
        <a href="notifikasi.html" class="icon-btn" aria-label="Notifikasi">${ICON.bell}</a>
        <a href="keranjang.html" class="icon-btn" aria-label="Keranjang">${ICON.bag}<span class="count" id="cartCount" hidden>0</span></a>
      </div>
    </div>
  </header>`;
  $("#menuToggle").addEventListener("click", () => $("#nav").classList.toggle("open"));
  // Di halaman selain katalog, Enter pada kolom cari → buka katalog dengan kata kunci
  if (!document.querySelector("#searchInput")) {
    $("#headerSearch").addEventListener("keydown", (e) => {
      if (e.key === "Enter") location.href = "katalog.html?q=" + encodeURIComponent(e.target.value.trim());
    });
  }
}

function renderFooter() {
  const el = document.getElementById("site-footer");
  if (!el) return;
  el.outerHTML = `
  <footer class="footer">
    <div class="container">
      <div class="footer__top">
        <div class="footer__brand">
          <a href="beranda.html" class="logo">${LOGO}<span class="logo__text">CHARMY</span></a>
          <p>Toko online ganci, boneka mini,<br>dan bag charm.</p>
        </div>
        <div class="footer__col"><h4>Belanja</h4><a href="katalog.html">Katalog</a><a href="wishlist.html">Wishlist</a><a href="keranjang.html">Keranjang</a></div>
        <div class="footer__col"><h4>Bantuan</h4><a href="#">Cara Pesan</a><a href="#">Pengiriman</a><a href="#">Hubungi Kami</a><a href="tentang-kami.html">Tentang Kami</a></div>
        <div class="footer__col"><h4>Akun</h4><a href="profil.html">Profil Saya</a><a href="pesanan.html">Pesanan Saya</a><a href="notifikasi.html">Notifikasi</a></div>
      </div>
      <div class="footer__bottom">© 2026 CHARMY · Aksesori kecil untuk tas yang lebih cute</div>
    </div>
  </footer>`;
}

// ---------- Panggilan API ----------
// Cookie session PHP dikirim otomatis (credentials). user_id TIDAK dikirim: backend memakai session.
const FETCH_CREDS = CONFIG.API_BASE_URL ? "include" : "same-origin";
function redirectToLogin() {
  const here = location.pathname.split("/").pop() + location.search;
  location.href = "login.html?next=" + encodeURIComponent(here);
}
// opts.redirect = false -> jangan arahkan ke login saat 401 (mis. pengecekan diam-diam)
async function apiGet(url, params = {}, opts = {}) {
  const q = new URLSearchParams(params).toString();
  const res = await fetch(url + (q ? "?" + q : ""), { credentials: FETCH_CREDS, headers: { Accept: "application/json" } });
  return handleJson(res, opts);
}
async function apiPost(url, body = {}, opts = {}) {
  const res = await fetch(url, { method: "POST", credentials: FETCH_CREDS, headers: { "Content-Type": "application/json", Accept: "application/json" }, body: JSON.stringify(body) });
  return handleJson(res, opts);
}
async function handleJson(res, opts = {}) {
  let json;
  try { json = await res.json(); } catch { throw new Error("Respons server bukan JSON (status " + res.status + ")"); }
  if (res.status === 401 && opts.redirect !== false) { redirectToLogin(); const e401 = new Error(json.message || "Silakan masuk terlebih dahulu"); e401.status = 401; throw e401; }
  if (json.success === false || !res.ok) {
    const err = new Error(json.message || "Permintaan gagal");
    err.status = res.status; err.errors = json.errors || null;
    throw err;
  }
  return json;
}

// ---------- Pengguna yang login ----------
let _mePromise = null;
function getMe(force = false) {
  if (!_mePromise || force) _mePromise = apiGet(CONFIG.AUTH_CHECK_ENDPOINT, {}, { redirect: false }).then((j) => j.data).catch(() => null);
  return _mePromise;
}
async function doLogout() {
  try { await apiPost(CONFIG.AUTH_LOGOUT_ENDPOINT, {}, { redirect: false }); } catch {}
  location.href = "login.html";
}

// ---------- Produk (untuk gambar/kategori di keranjang, pesanan, dll.) ----------
let _productsCache = null;
async function getProducts() {
  if (!_productsCache) { const [list] = await Promise.all([fetchProducts(), loadWishlist()]); _productsCache = list; }   // fetchProducts: api.js
  return _productsCache;
}
const productById = (list, id) => list.find((p) => String(p.id) === String(id));
const imgOf = (p) => (p && p.image) || "assets/img/placeholder.svg";

// ---------- Keranjang ----------
async function getCart() {
  const json = await apiGet(CONFIG.CART_LIST_ENDPOINT);
  return (json.data || []).map((i) => ({
    id: i.id, productId: i.product_id, name: i.name, stock: i.stock != null ? Number(i.stock) : null,
    price: Number(i.price), quantity: Number(i.quantity), subtotal: Number(i.subtotal)
  }));
}
async function addToCart(productId, quantity = 1) {
  await apiPost(CONFIG.CART_ADD_ENDPOINT, { product_id: Number(productId), quantity: Number(quantity) });
  refreshCartCount();
}
async function refreshCartCount() {
  const badge = $("#cartCount");
  if (!badge) return;
  try {
    const j = await apiGet(CONFIG.CART_LIST_ENDPOINT, {}, { redirect: false });
    const items = j.data || [];
    const n = items.reduce((a, i) => a + i.quantity, 0);
    badge.textContent = n; badge.hidden = n === 0;
  } catch { badge.hidden = true; }
}

// ---------- Wishlist (disimpan di database per pengguna) ----------
let _wish = null;   // Set berisi id produk (string)
async function loadWishlist(force = false) {
  if (_wish && !force) return _wish;
  try {
    const j = await apiGet(CONFIG.WISHLIST_LIST_ENDPOINT, {}, { redirect: false });
    _wish = new Set((j.data || []).map((r) => String(r.product_id)));
  } catch { _wish = new Set(); }   // belum login / gagal -> wishlist kosong
  return _wish;
}
const getWishlist = () => (_wish ? [..._wish] : []);
const inWishlist = (id) => !!_wish && _wish.has(String(id));
// Mengembalikan true jika produk SEKARANG ada di wishlist. Belum login -> diarahkan ke halaman login.
async function toggleWishlist(id) {
  id = String(id); await loadWishlist();
  const turnOn = !_wish.has(id);
  await apiPost(turnOn ? CONFIG.WISHLIST_ADD_ENDPOINT : CONFIG.WISHLIST_REMOVE_ENDPOINT, { product_id: Number(id) });
  if (turnOn) _wish.add(id); else _wish.delete(id);
  return turnOn;
}

// ---------- Badge notifikasi pada lonceng (opsional, lihat CONFIG.SHOW_BELL_BADGE) ----------
async function refreshNotifCount(n) {
  if (!CONFIG.SHOW_BELL_BADGE) return;
  const bell = document.querySelector('.header__icons a[href="notifikasi.html"]'); if (!bell) return;
  if (n == null) { try { n = (await apiGet(CONFIG.NOTIF_LIST_ENDPOINT, {}, { redirect: false })).unread_count; } catch { n = 0; } }
  let badge = bell.querySelector(".count");
  if (!badge) { badge = document.createElement("span"); badge.className = "count"; bell.appendChild(badge); }
  badge.textContent = n; badge.hidden = !n;
}

// ---------- Toast ----------
function toast(msg, type = "ok") {
  let box = $("#toastBox");
  if (!box) { box = document.createElement("div"); box.id = "toastBox"; document.body.appendChild(box); }
  const t = document.createElement("div"); t.className = "toast toast--" + type; t.textContent = msg;
  box.appendChild(t); setTimeout(() => t.remove(), 3200);
}

// ---------- Label status pesanan ----------
const STATUS = {
  menunggu_pembayaran: ["Menunggu Pembayaran", "st-wait"],
  menunggu_verifikasi: ["Menunggu Verifikasi", "st-verify"],
  diproses: ["Diproses", "st-proc"],
  dikirim: ["Dikirim", "st-ship"],
  selesai: ["Selesai", "st-done"],
  dibatalkan: ["Dibatalkan", "st-cancel"],
  lunas: ["Lunas", "st-done"], ditolak: ["Ditolak", "st-cancel"], kedaluwarsa: ["Kedaluwarsa", "st-cancel"]
};
const statusBadge = (s) => { const [t, c] = STATUS[s] || [s, "st-wait"]; return `<span class="pill ${c}">${esc(t)}</span>`; };
const PAY_LABEL = { transfer_bank: "Transfer Bank", e_wallet: "E-Wallet", qris: "QRIS" };
function fmtDate(str) {
  if (!str) return "-";
  const d = new Date(String(str).replace(" ", "T"));
  if (isNaN(d)) return str;
  return d.toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
}

// ---------- Tombol kartu produk (wishlist, keranjang) - berlaku di semua halaman ----------
document.addEventListener("click", async (e) => {
  const out = e.target.closest("#btnLogout");
  if (out) { e.preventDefault(); doLogout(); return; }
  const fav = e.target.closest(".fav, .wl-remove");
  if (fav) {
    const id = fav.dataset.id || (fav.closest("[data-id]") || {}).dataset?.id;
    if (!id) return;
    try {
      const on = await toggleWishlist(id);
      if (fav.classList.contains("fav")) fav.classList.toggle("on", on);
      const hb = $("#btnHeart"); if (hb) hb.classList.toggle("on", on);
      toast(on ? "Disimpan ke wishlist" : "Dihapus dari wishlist");
      if (document.body.dataset.page === "wishlist" && typeof renderWishlist === "function") renderWishlist();
    } catch (err) { if (err.status !== 401) toast(err.message, "err"); }
    return;
  }
  const cart = e.target.closest(".cart");
  if (cart && cart.dataset.id) {
    cart.disabled = true;
    try { await addToCart(cart.dataset.id, 1); toast("Produk ditambahkan ke keranjang"); }
    catch (err) { if (err.status !== 401) toast(err.message, "err"); }
    cart.disabled = false;
  }
});

// ---------- Kartu produk ----------
function stockBadge(p) {
  if (p.stock == null) return "";
  if (p.stock <= 0) return '<span class="badge badge--out">Habis</span>';
  if (p.stock <= CONFIG.LOW_STOCK_THRESHOLD) return '<span class="badge badge--low">Sisa ' + p.stock + "</span>";
  return '<span class="badge badge--ready">Ready stock</span>';
}

function ratingHtml(p) {
  if (p.rating == null || isNaN(p.rating)) return "<span></span>";
  const pct = Math.max(0, Math.min(100, (p.rating / 5) * 100));
  const count = p.reviewCount != null ? " (" + esc(p.reviewCount) + ")" : "";
  return '<span class="rating"><span class="stars" style="--pct:' + pct + '%">★★★★★</span> ' +
    p.rating.toFixed(1) + count + "</span>";
}

function cardHtml(p) {
  const img = p.image || "assets/img/placeholder.svg";
  const href = "produk.html?id=" + encodeURIComponent(p.id);
  return '<article class="card" data-id="' + esc(p.id) + '">' +
    '<div class="card__img"><a href="' + href + '" class="card__link"><img src="' + esc(img) + '" alt="' + esc(p.name) + '" loading="lazy" ' +
    'onerror="this.onerror=null;this.src=\'assets/img/placeholder.svg\'"></a>' +
    '<button class="fav' + (inWishlist(p.id) ? " on" : "") + '" data-id="' + esc(p.id) + '" aria-label="Wishlist"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-4.6-9.3-9A5.3 5.3 0 0 1 12 6a5.3 5.3 0 0 1 9.3 6c-2.3 4.4-9.3 9-9.3 9z"/></svg></button></div>' +
    '<h3 class="card__name"><a href="' + href + '">' + esc(p.name) + "</a></h3>" +
    '<div class="card__meta">' + ratingHtml(p) + stockBadge(p) + "</div>" +
    '<div class="card__bottom"><span class="price">' + (isNaN(p.price) ? "-" : rupiah(p.price)) + "</span>" +
    '<button class="cart" data-id="' + esc(p.id) + '" aria-label="Tambah ke keranjang"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 4h2l2.5 11h10l2-8H6.5"/><circle cx="9" cy="19.5" r="1"/><circle cx="17" cy="19.5" r="1"/></svg></button></div>' +
    "</article>";
}


// ---------- Sidebar akun ----------
function sideHtml(active) {
  const m = (key, href, ic, label) => `<a href="${href}"${active === key ? ' class="active"' : ""}>${ICON[ic]}${label}</a>`;
  getMe().then((me) => {
    const n = $("#sideName"), e = $("#sideEmail");
    if (me && n && e) { n.textContent = me.name; e.textContent = me.email; }
  });
  return `<aside class="side">
    <div class="side__me"><div class="avatar">${ICON.user}</div><b id="sideName">&nbsp;</b><small id="sideEmail">&nbsp;</small></div>
    ${m("profil", "profil.html", "user", "Profil Saya")}
    ${m("pesanan", "pesanan.html", "receipt", "Pesanan Saya")}
    ${m("wishlist", "wishlist.html", "heart", "Wishlist")}
    ${m("notifikasi", "notifikasi.html", "bell", "Notifikasi")}
    <a href="login.html" id="btnLogout">${ICON.logout}Keluar</a>
  </aside>`;
}

// ---------- Halaman wajib login: belum login -> login.html ----------
if ((CONFIG.AUTH_REQUIRED_PAGES || []).includes(document.body.dataset.page)) {
  getMe().then((me) => { if (!me) redirectToLogin(); });
}

renderHeader();
renderFooter();
refreshCartCount();
refreshNotifCount();
