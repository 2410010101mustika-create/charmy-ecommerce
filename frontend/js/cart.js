// Keranjang: data dari cart/index.php; ubah jumlah = cart/update.php; hapus = cart/delete.php
let CART = [], PRODS = [], SUMMARY = null;
const root = $("#cartRoot");

async function loadCart() {
  await requireAuth();
  root.innerHTML = '<div class="status status--loading"><div class="spinner"></div><p>Memuat keranjang...</p></div>';
  try {
    const [full, prods] = await Promise.all([getCartFull(), getProducts()]);
    CART = full.items; SUMMARY = full.summary; PRODS = prods;
    drawCart();
  } catch (err) {
    root.innerHTML = `<div class="status status--error"><p>Gagal memuat keranjang. ${esc(err.message)}</p><button class="btn" id="retry">Coba Lagi</button></div>`;
    $("#retry").onclick = loadCart;
  }
}

function drawCart() {
  const n = CART.reduce((a, i) => a + i.quantity, 0);
  $("#cartSub").textContent = n ? n + " item dalam keranjangmu" : "";
  if (!CART.length) {
    root.innerHTML = `<div class="empty"><div class="empty__icon">${ICON.bag}</div><h2>Keranjang kamu masih kosong</h2><p>Yuk, pilih aksesori lucu favoritmu dulu.</p><a class="btn" href="katalog.html">Lihat Katalog</a></div>`;
    refreshCartCount(); return;
  }
  const sub = SUMMARY.subtotal, total = SUMMARY.total;
  root.innerHTML = `<div class="cart-layout">
    <div>${CART.map((i) => {
      const p = productById(PRODS, i.productId); const max = p && p.stock != null ? p.stock : 99;
      return `<div class="cart-item" data-pid="${i.productId}">
        <div class="cart-item__img"><img src="${esc(imgOf(p))}" alt=""></div>
        <div class="cart-item__info"><b>${esc(i.name)}</b><small>${esc((p && p.category) || "")}</small><em>${rupiah(i.price)}</em></div>
        <div class="qty"><button data-act="min" aria-label="Kurangi"${i.quantity <= 1 ? " disabled" : ""}>${ICON.minus}</button><span>${i.quantity}</span><button data-act="plus" aria-label="Tambah"${i.quantity >= max ? " disabled" : ""}>${ICON.plus}</button></div>
        <div class="cart-item__total">${rupiah(i.subtotal)}</div>
        <button class="icon-del" data-act="del" aria-label="Hapus">${ICON.trash}</button></div>`;
    }).join("")}</div>
    <aside class="summary"><h3>Ringkasan Pesanan</h3>
      <div class="sum-row"><span>Subtotal (${n} item)</span><b>${rupiah(sub)}</b></div>
      <div class="sum-row"><span>Ongkos kirim</span><b>${rupiah(SUMMARY.shipping)}</b></div>
      <div class="sum-row"><span>Diskon</span><b>– ${rupiah(SUMMARY.discount)}</b></div>
      <div class="sum-total"><span>Total</span><strong>${rupiah(total)}</strong></div>
      <a class="btn btn--block" href="checkout.html">${ICON.arrow} Checkout</a>
      <a class="link" href="katalog.html">Lanjut Belanja</a></aside></div>`;
  refreshCartCount();
}

root.addEventListener("click", async (e) => {
  const btn = e.target.closest("[data-act]"); if (!btn) return;
  const row = btn.closest(".cart-item"); const pid = row.dataset.pid;
  const item = CART.find((i) => String(i.productId) === String(pid));
  $$("button", row).forEach((b) => (b.disabled = true));
  try {
    if (btn.dataset.act === "del") await apiPost(CONFIG.CART_DELETE_ENDPOINT, { product_id: Number(pid) });
    else await apiPost(CONFIG.CART_UPDATE_ENDPOINT, { product_id: Number(pid), quantity: item.quantity + (btn.dataset.act === "plus" ? 1 : -1) });
    const full = await getCartFull(); CART = full.items; SUMMARY = full.summary; drawCart();
  } catch (err) { toast(err.message, "err"); drawCart(); }
});

loadCart().catch(() => {});
