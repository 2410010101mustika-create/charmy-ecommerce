// Detail produk: ?id=  (data dari API produk; keranjang lewat API cart/add.php)
(async () => {
  const root = $("#detail");
  const id = getParam("id");
  let products;
  try { await WL_READY; products = await getProducts(); }
  catch (err) { root.innerHTML = `<div class="empty"><h2>Gagal memuat produk</h2><p>${esc(err.message)}</p></div>`; return; }
  const p = productById(products, id);
  if (!p) { root.innerHTML = '<div class="empty"><h2>Produk tidak ditemukan</h2><p>Produk mungkin sudah tidak aktif.</p><a class="btn" href="katalog.html">Lihat Katalog</a></div>'; return; }

  document.title = p.name + " - CHARMY";
  let qty = 1;
  const out = p.stock != null && p.stock <= 0;
  const max = p.stock != null ? p.stock : 99;
  const reco = [...products.filter((x) => x.id !== p.id && x.category === p.category), ...products.filter((x) => x.id !== p.id && x.category !== p.category)].slice(0, 2);

  root.innerHTML = `
    <div class="crumbs"><a href="beranda.html">Beranda</a><i>/</i><a href="katalog.html">Katalog</a><i>/</i><b>${esc(p.name)}</b></div>
    <div class="detail">
      <div>
        <div class="gallery__main"><img src="${esc(imgOf(p))}" alt="${esc(p.name)}" onerror="this.onerror=null;this.src='assets/img/placeholder.svg'">
          <button class="fav${inWishlist(p.id) ? " on" : ""}" data-id="${esc(p.id)}" aria-label="Wishlist">${ICON.heart}</button></div>
        <div class="thumbs"><img class="on" src="${esc(imgOf(p))}" alt=""></div>
      </div>
      <div class="info">
        ${p.category ? `<span class="tag-cat">${esc(p.category)}</span>` : ""}
        <h1>${esc(p.name)}</h1>
        ${p.rating != null ? `<div class="info__rating">${ratingHtml(p)}${p.reviewCount != null ? " ulasan" : ""}</div>` : ""}
        <div class="info__price"><strong>${rupiah(p.price)}</strong>${stockBadge(p)}</div>
        <hr>
        <h4>Deskripsi Produk</h4>
        <p class="desc">${esc(p.description || "Belum ada deskripsi.")}</p>
        <hr style="border:0;margin:14px 0">
        <h4>Jumlah</h4>
        <div class="qty-row">
          <div class="qty"><button id="qMin" aria-label="Kurangi">${ICON.minus}</button><span id="qVal">1</span><button id="qPlus" aria-label="Tambah">${ICON.plus}</button></div>
          ${p.stock != null ? `<span>Stok tersedia: ${p.stock} unit</span>` : ""}
        </div>
        <div class="ship-box"><span class="ic">${ICON.truck}</span><div><b>Pengiriman</b>Dikirim dari Banjarmasin · estimasi tiba 2–4 hari kerja<br>Ongkos kirim tetap Rp 10.000</div></div>
        <div class="actions">
          <button class="btn btn--pink" id="btnAdd"${out ? " disabled" : ""}>${ICON.cart} Tambah ke Keranjang</button>
          <button class="btn" id="btnBuy"${out ? " disabled" : ""}>Beli Sekarang</button>
          <button class="heart${inWishlist(p.id) ? " on" : ""}" id="btnHeart" aria-label="Wishlist">${ICON.heart}</button>
        </div>
      </div>
    </div>
    <div class="detail-bottom">
      <div class="box"><h3>Detail Produk</h3>
        <div class="kv"><span>Kategori</span><b>${esc(p.category || "-")}</b></div>
        ${p.material ? `<div class="kv"><span>Bahan</span><b>${esc(p.material)}</b></div>` : ""}
        ${p.color ? `<div class="kv"><span>Warna</span><b>${esc(p.color)}</b></div>` : ""}
        ${p.suitableFor ? `<div class="kv"><span>Cocok untuk</span><b>${esc(p.suitableFor)}</b></div>` : ""}
        <div class="kv"><span>Stok</span><b>${p.stock != null ? p.stock + " unit" : "-"}</b></div>
      </div>
      <div><h3 class="h2" style="font-size:20px">Rekomendasi Produk</h3>
        ${reco.map((r) => `<div class="reco"><img src="${esc(imgOf(r))}" alt=""><div class="reco__body"><b>${esc(r.name)}</b><em>${rupiah(r.price)}</em></div><a class="btn btn--outline btn--sm" href="produk.html?id=${encodeURIComponent(r.id)}">Lihat</a></div>`).join("")}
      </div>
    </div>`;

  const upd = () => { $("#qVal").textContent = qty; $("#qMin").disabled = qty <= 1; $("#qPlus").disabled = qty >= max; };
  upd();
  $("#qMin").onclick = () => { if (qty > 1) { qty--; upd(); } };
  $("#qPlus").onclick = () => { if (qty < max) { qty++; upd(); } };
  $("#btnHeart").onclick = async () => { try { const on = await toggleWishlist(p.id); $("#btnHeart").classList.toggle("on", on); toast(on ? "Disimpan ke wishlist" : "Dihapus dari wishlist"); } catch (err) { if (err.message !== "redirect-login") toast(err.message, "err"); } };
  async function add(go) {
    const btns = [$("#btnAdd"), $("#btnBuy")]; btns.forEach((b) => (b.disabled = true));
    try { await addToCart(p.id, qty); if (go) location.href = "checkout.html"; else toast("Produk ditambahkan ke keranjang"); }
    catch (err) { if (err.message !== "redirect-login") toast(err.message, "err"); }
    btns.forEach((b) => (b.disabled = false));
  }
  $("#btnAdd").onclick = () => add(false);
  $("#btnBuy").onclick = () => add(true);
})();
