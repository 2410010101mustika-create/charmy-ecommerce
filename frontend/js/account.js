// Wishlist (disimpan di browser) dan Edit Profil (tampilan; backend belum ada).
const PAGE = document.body.dataset.page;
const main = $("#main");

async function renderWishlist() {
  let prods;
  try { prods = await getProducts(); } catch (err) { main.innerHTML = `<div class="status status--error"><p>Gagal memuat produk. ${esc(err.message)}</p></div>`; return; }
  const list = getWishlist().map((id) => productById(prods, id)).filter(Boolean);
  const head = `<h1 class="page__title">Wishlist</h1><p class="page__sub">${list.length ? list.length + " produk tersimpan" : "Belum ada produk tersimpan"}</p>
    <div class="alert" style="margin-top:14px">Wishlist hanya disimpan di browser ini (localStorage). Backend belum punya API wishlist, jadi daftar ini tidak masuk database dan tidak ikut ke perangkat lain.</div>`;
  if (!list.length) { main.innerHTML = head + `<div class="empty"><div class="empty__icon">${ICON.heart}</div><h2>Wishlist kamu masih kosong</h2><p>Simpan produk favoritmu dengan menekan ikon hati.</p><a class="btn" href="katalog.html">Jelajahi Katalog</a></div>`; return; }
  main.innerHTML = head + `<div class="acc-grid">${list.map((p) => `<article class="card" data-id="${esc(p.id)}">
      <div class="card__img"><a href="produk.html?id=${encodeURIComponent(p.id)}" class="card__link"><img src="${esc(imgOf(p))}" alt="${esc(p.name)}" onerror="this.onerror=null;this.src='assets/img/placeholder.svg'"></a><button class="fav on" data-id="${esc(p.id)}" aria-label="Hapus dari wishlist">${ICON.heart}</button></div>
      <h3 class="card__name"><a href="produk.html?id=${encodeURIComponent(p.id)}">${esc(p.name)}</a></h3>
      <div class="card__meta">${ratingHtml(p)}${stockBadge(p)}</div>
      <div class="card__bottom" style="min-height:30px"><span class="price">${rupiah(p.price)}</span></div>
      <div class="wl-actions"><button class="btn btn--pink cart" data-id="${esc(p.id)}" style="border-radius:999px;width:auto;height:38px;margin:0">Tambah ke Keranjang</button><button class="icon-del wl-remove" data-id="${esc(p.id)}" aria-label="Hapus">${ICON.trash}</button></div></article>`).join("")}</div>`;
}

if (PAGE === "wishlist") renderWishlist();

if (PAGE === "edit-profil") {
  main.innerHTML = `<h1 class="page__title">Edit Profil</h1>
    <div class="box" style="margin-top:22px;max-width:640px"><div class="alert">Belum bisa disimpan: backend asli tidak punya API profil/akun. Formulir ini hanya tampilan.</div>
      <div class="field"><label>Nama lengkap</label><input class="input" disabled placeholder="Belum tersedia dari API"></div>
      <div class="field"><label>Email</label><input class="input" disabled placeholder="Belum tersedia dari API"></div>
      <div class="field"><label>No. WhatsApp</label><input class="input" disabled placeholder="Belum tersedia dari API"><p class="note">Pastikan nomor WhatsApp aktif agar kami dapat menghubungimu terkait pesanan.</p></div>
      <div class="btn-row"><button class="btn" disabled title="Backend belum punya API profil">Simpan Perubahan</button><a class="btn btn--outline" href="profil.html">Kembali</a></div></div>`;
}
