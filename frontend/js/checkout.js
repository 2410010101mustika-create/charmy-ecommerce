// Checkout: ringkasan dari keranjang (cart/index.php) lalu membuat pesanan (orders/checkout.php).
// Backend asli: butuh user_id, address_id, payment_method (transfer_bank | e_wallet | qris), notes (opsional).
// Tidak ada API daftar alamat/profil, jadi alamat yang dipakai = address_id dari config.js (TEST_USER).
const root = $("#coRoot");
let method = "transfer_bank";
const PAYS = [["transfer_bank", "Transfer Bank", "Metode dicatat pada pesanan"], ["e_wallet", "E-Wallet", "Metode dicatat pada pesanan"], ["qris", "QRIS", "Metode dicatat pada pesanan"]];

(async () => {
  let cart, prods;
  try { [cart, prods] = await Promise.all([getCart(), getProducts()]); }
  catch (err) { root.innerHTML = `<div class="status status--error"><p>Gagal memuat keranjang. ${esc(err.message)}</p></div>`; return; }
  if (!cart.length) { root.innerHTML = `<div class="empty"><div class="empty__icon">${ICON.bag}</div><h2>Keranjang kamu masih kosong</h2><p>Tambahkan produk dulu sebelum checkout.</p><a class="btn" href="katalog.html">Lihat Katalog</a></div>`; return; }
  const n = cart.reduce((s, i) => s + i.quantity, 0);
  const sub = cart.reduce((s, i) => s + i.subtotal, 0), total = sub + CONFIG.SHIPPING_FEE - CONFIG.DISCOUNT;
  root.innerHTML = `<div class="checkout">
    <div class="panel"><h3>Informasi Pembeli</h3>
      <div class="alert">Backend belum punya API login, profil, dan daftar alamat. Pesanan dibuat untuk <b>user_id ${USER.id}</b> dengan <b>alamat tersimpan #${USER.addressId}</b> (diatur di <code>js/config.js</code>). Nama, nomor, dan alamat penerima diambil server dari alamat tersebut dan terlihat di halaman detail pesanan.</div>
      <div class="field"><label>Nama lengkap</label><input class="input" disabled placeholder="Diambil server dari alamat #${USER.addressId}"></div>
      <div class="field"><label>Nomor WhatsApp</label><input class="input" disabled placeholder="Diambil server dari alamat #${USER.addressId}"></div>
      <div class="field"><label>Alamat lengkap</label><textarea class="input" disabled placeholder="Diambil server dari alamat #${USER.addressId}"></textarea></div>
      <div class="field"><label>Catatan untuk penjual (opsional)</label><input class="input" id="notes" maxlength="255" placeholder="Contoh: tolong dikemas dengan aman"></div>
      <h3 class="mt">Metode Pembayaran</h3>
      ${PAYS.map(([v, t, d]) => `<label class="pay${v === method ? " on" : ""}" data-m="${v}"><input type="radio" name="pay" value="${v}"${v === method ? " checked" : ""}><span class="dot"></span><span><b>${t}</b><small>${d}</small></span></label>`).join("")}
    </div>
    <aside class="panel panel--cream"><h3>Ringkasan</h3>
      ${cart.map((i) => { const p = productById(prods, i.productId); return `<div class="co-item"><img src="${esc(imgOf(p))}" alt=""><div><b>${esc(i.name)}</b><small>${i.quantity} × ${rupiah(i.price)}</small></div><strong>${rupiah(i.subtotal)}</strong></div>`; }).join("")}
      <div class="voucher"><input class="input" placeholder="Voucher belum tersedia" disabled><button class="btn btn--outline btn--sm" disabled title="Backend belum mendukung voucher">Terapkan</button></div>
      <div class="sum-row"><span>Subtotal (${n} item)</span><b>${rupiah(sub)}</b></div>
      <div class="sum-row"><span>Ongkos kirim</span><b>${rupiah(CONFIG.SHIPPING_FEE)}</b></div>
      <div class="sum-row"><span>Diskon</span><b>– ${rupiah(CONFIG.DISCOUNT)}</b></div>
      <div class="sum-total"><span>Total</span><strong>${rupiah(total)}</strong></div>
      <button class="btn btn--block" id="btnPay">Buat Pesanan</button>
      <p class="note">Pembayaran online belum tersedia di backend. Pesanan disimpan dengan status <b>menunggu pembayaran</b>.</p>
    </aside></div>`;
  $$(".pay").forEach((el) => el.addEventListener("click", () => { method = el.dataset.m; $$(".pay").forEach((x) => x.classList.toggle("on", x === el)); }));
  $("#btnPay").onclick = async () => {
    const b = $("#btnPay"); b.disabled = true; b.textContent = "Memproses...";
    try {
      const json = await apiPost(CONFIG.CHECKOUT_ENDPOINT, { user_id: USER.id, address_id: USER.addressId, payment_method: method, notes: $("#notes").value.trim() || null });
      location.href = "pesanan-berhasil.html?order_id=" + encodeURIComponent(json.data.order_id);
    } catch (err) { toast(err.message, "err"); b.disabled = false; b.textContent = "Buat Pesanan"; }
  };
})().catch((e) => console.error(e));
