// Checkout: alamat tersimpan, metode bayar, ringkasan dari keranjang akun, lalu pembayaran Midtrans Snap.
const root = $("#coRoot");
let method = "transfer_bank", addresses = [], addrId = null;
const PAYS = [["transfer_bank", "Transfer Bank", "Virtual account bank lewat Midtrans"], ["e_wallet", "E-Wallet", "Bayar dengan dompet digital"], ["qris", "QRIS", "Scan kode QR untuk membayar"]];
const addrText = (a) => `${a.address_line}, ${a.city}, ${a.province}${a.postal_code ? " " + a.postal_code : ""}`;

(async () => {
  const me = await requireAuth();
  let full, prods;
  try {
    [full, prods] = await Promise.all([getCartFull(), getProducts()]);
    addresses = (await apiGet(CONFIG.ADDRESS_LIST_ENDPOINT)).data;
  } catch (err) { root.innerHTML = `<div class="status status--error"><p>Gagal memuat data. ${esc(err.message)}</p></div>`; return; }
  const cart = full.items, S = full.summary;
  if (!cart.length) { root.innerHTML = `<div class="empty"><div class="empty__icon">${ICON.bag}</div><h2>Keranjang kamu masih kosong</h2><p>Tambahkan produk dulu sebelum checkout.</p><a class="btn" href="katalog.html">Lihat Katalog</a></div>`; return; }
  addrId = (addresses.find((a) => Number(a.is_default)) || addresses[0] || {}).id || null;

  root.innerHTML = `<div class="checkout">
    <div class="panel"><h3>Informasi Pembeli</h3>
      <div class="field"><label>Nama lengkap</label><input class="input" readonly value="${esc(me.name)}"></div>
      <div class="field"><label>Nomor WhatsApp</label><input class="input" readonly value="${esc(me.phone || "")}"></div>
      <div class="field"><label>Alamat pengiriman</label>
        ${addresses.length ? `<select class="input" id="addrSel">${addresses.map((a) => `<option value="${a.id}"${a.id == addrId ? " selected" : ""}>${esc(a.label)} · ${esc(a.recipient_name)}</option>`).join("")}</select>
        <textarea class="input" id="addrText" readonly style="margin-top:10px"></textarea>`
        : `<div class="alert">Kamu belum punya alamat tersimpan. <a class="accent" style="font-weight:700" href="profil.html#alamat">Tambah alamat di profil</a>.</div>`}
      </div>
      <div class="field"><label>Catatan untuk penjual (opsional)</label><input class="input" id="notes" maxlength="255" placeholder="Contoh: tolong dikemas dengan aman"></div>
      <h3 class="mt">Metode Pembayaran</h3>
      ${PAYS.map(([v, t, d]) => `<label class="pay${v === method ? " on" : ""}" data-m="${v}"><input type="radio" name="pay" value="${v}"${v === method ? " checked" : ""}><span class="dot"></span><span><b>${t}</b><small>${d}</small></span></label>`).join("")}
      <p class="note" style="margin-bottom:14px">Pembayaran diproses lewat Midtrans (mode Sandbox untuk uji coba).</p>
    </div>
    <aside class="panel panel--cream"><h3>Ringkasan</h3>
      ${cart.map((i) => { const p = productById(prods, i.productId); return `<div class="co-item"><img src="${esc(imgOf(p))}" alt=""><div><b>${esc(i.name)}</b><small>${i.quantity} × ${rupiah(i.price)}</small></div><strong>${rupiah(i.subtotal)}</strong></div>`; }).join("")}
      <div class="voucher"><input class="input" id="vCode" placeholder="Masukkan kode" maxlength="40"><button class="btn btn--outline btn--sm" id="btnVoucher">Terapkan</button></div><p class="note" id="vNote" style="margin:0 0 8px"></p>
      <div class="sum-row"><span>Subtotal (${S.count} item)</span><b>${rupiah(S.subtotal)}</b></div>
      <div class="sum-row"><span>Ongkos kirim</span><b>${rupiah(S.shipping)}</b></div>
      <div class="sum-row"><span>Diskon</span><b id="sumDisc">– ${rupiah(S.discount)}</b></div>
      <div class="sum-total"><span>Total Bayar</span><strong id="sumTotal">${rupiah(S.total)}</strong></div>
      <button class="btn btn--block" id="btnPay"${addrId ? "" : " disabled"}>Bayar Sekarang</button>
      <p class="note">Stok dan total dihitung ulang oleh server saat pesanan dibuat.</p>
    </aside></div>`;

  const showAddr = () => { const a = addresses.find((x) => x.id == addrId); const t = $("#addrText"); if (a && t) t.value = `${a.recipient_name} (${a.phone})\n${addrText(a)}`; };
  showAddr();
  const sel = $("#addrSel"); if (sel) sel.onchange = () => { addrId = Number(sel.value); showAddr(); };
  $$(".pay").forEach((el) => el.addEventListener("click", () => { method = el.dataset.m; $$(".pay").forEach((x) => x.classList.toggle("on", x === el)); }));
  let voucher = "";
  $("#btnVoucher").onclick = async () => {
    const code = $("#vCode").value.trim();
    if (!code) { voucher = ""; $("#vNote").textContent = ""; $("#sumDisc").textContent = "– " + rupiah(0); $("#sumTotal").textContent = rupiah(S.total); return; }
    try {
      const v = (await apiPost(CONFIG.VOUCHER_VALIDATE_ENDPOINT, { code })).data;
      voucher = v.code; $("#vNote").style.color = "var(--green)"; $("#vNote").textContent = "Voucher " + v.code + " dipakai" + (v.description ? " - " + v.description : "");
      $("#sumDisc").textContent = "– " + rupiah(v.discount); $("#sumTotal").textContent = rupiah(v.total);
    } catch (err) { voucher = ""; $("#vNote").style.color = "#b3322f"; $("#vNote").textContent = err.message; $("#sumDisc").textContent = "– " + rupiah(0); $("#sumTotal").textContent = rupiah(S.total); }
  };
  $("#btnPay").onclick = async () => {
    const b = $("#btnPay"); b.disabled = true; b.textContent = "Memproses...";
    try {
      const json = await apiPost(CONFIG.CHECKOUT_ENDPOINT, { address_id: addrId, payment_method: method, notes: $("#notes").value.trim() || null, voucher_code: voucher || undefined });
      // Pesanan sudah dibuat; lanjut ke halaman pesanan berhasil, di sana pembayaran Midtrans dibuka.
      location.href = "pesanan-berhasil.html?order_id=" + encodeURIComponent(json.data.order_id) + "&pay=1";
    } catch (err) { toast(err.message, "err"); b.disabled = false; b.textContent = "Bayar Sekarang"; }
  };
})().catch(() => {});
