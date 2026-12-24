// Pesanan: riwayat, detail, lacak, sukses, notifikasi. Semua data dari API (akun yang login).
const PAGE = document.body.dataset.page;
const main = $("#main");
const loading = (t = "Memuat...") => `<div class="status status--loading"><div class="spinner"></div><p>${t}</p></div>`;
const failBox = (err) => `<div class="status status--error"><p>Gagal memuat data. ${esc(err.message)}</p><button class="btn" onclick="location.reload()">Coba Lagi</button></div>`;
const fetchOrders = async () => (await apiGet(CONFIG.ORDER_HISTORY_ENDPOINT)).data || [];
const fetchDetail = async (id) => (await apiGet(CONFIG.ORDER_DETAIL_ENDPOINT, { order_id: id })).data;
const orderTotal = (o) => Number(o.total_amount);
const itemsText = (items) => items.map((i) => `${i.product_name} ×${i.quantity}`).join(", ");
const itemCount = (items) => items.reduce((a, i) => a + Number(i.quantity), 0);
const fmtDateTime = (str) => { if (!str) return "-"; const d = new Date(String(str).replace(" ", "T")); return isNaN(d) ? str : d.toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" }) + ", " + d.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" }).replace(":", "."); };

const EMPTY_ORDERS = `<div class="empty"><div class="empty__icon">${ICON.receipt}</div><h2>Belum ada pesanan</h2><p>Pesanan yang kamu buat akan muncul di sini.</p><a class="btn" href="katalog.html">Lihat Katalog</a></div>`;

// Tombol bayar + cek status (untuk pesanan yang belum dibayar)
const payButtons = (o) => (o.order_status === "menunggu_pembayaran" && o.payment_status !== "lunas")
  ? `<button class="btn" id="btnPayNow">Bayar Sekarang</button><button class="btn btn--outline" id="btnSync">Cek Status Pembayaran</button>` : "";
function bindPay(orderId, reload) {
  const b = $("#btnPayNow"), c = $("#btnSync");
  if (b) b.onclick = async () => {
    b.disabled = true;
    try { await startPayment(orderId, reload); } catch (err) { toast(err.message, "err"); }
    b.disabled = false;
  };
  if (c) c.onclick = async () => { c.disabled = true; await syncPayment(orderId); toast("Status diperbarui"); reload(); };
}

// ---------- Riwayat pesanan ----------
async function pagePesanan() {
  const FILTERS = [["all", "Semua", null], ["wait", "Menunggu Pembayaran", ["menunggu_pembayaran", "menunggu_verifikasi"]], ["proc", "Diproses", ["diproses"]], ["ship", "Dikirim", ["dikirim"]], ["done", "Selesai", ["selesai"]]];
  main.innerHTML = loading("Memuat pesanan...");
  let rows, prods;
  try {
    const orders = await fetchOrders(); prods = await getProducts();
    const details = await Promise.allSettled(orders.map((o) => fetchDetail(o.id)));
    rows = orders.map((o, i) => ({ o, items: details[i].status === "fulfilled" ? details[i].value.items : [] }));
  } catch (err) { main.innerHTML = failBox(err); return; }
  let active = "all";
  const draw = () => {
    const f = FILTERS.find((x) => x[0] === active);
    const list = rows.filter((r) => !f[2] || f[2].includes(r.o.order_status));
    $("#orderList").innerHTML = list.length ? list.map(({ o, items }) => {
      const p = items[0] ? productById(prods, items[0].product_id) : null;
      return `<div class="order"><div class="order__img"><img src="${esc(imgOf(p))}" alt=""></div>
        <div class="order__info"><b>${esc(o.order_code)}</b><small>${fmtDate(o.ordered_at)}</small><p>${esc(itemsText(items))}</p><small>${itemCount(items)} item</small></div>
        <div class="order__right">${statusBadge(o.order_status)}<strong>${rupiah(orderTotal(o))}</strong><a class="btn btn--outline btn--sm" href="pesanan-detail.html?order_id=${o.id}">Lihat Detail</a></div></div>`;
    }).join("") : `<p class="muted" style="padding:30px 0">Tidak ada pesanan pada status ini.</p>`;
    $$(".filters .chip").forEach((c) => c.classList.toggle("active", c.dataset.f === active));
  };
  if (!rows.length) { main.innerHTML = `<h1 class="page__title">Riwayat Pesanan</h1>` + EMPTY_ORDERS; return; }
  main.innerHTML = `<h1 class="page__title">Riwayat Pesanan</h1>
    <div class="filters">${FILTERS.map((f) => `<button class="chip" data-f="${f[0]}">${f[1]}</button>`).join("")}</div><div id="orderList"></div>`;
  $(".filters").addEventListener("click", (e) => { const c = e.target.closest(".chip"); if (c) { active = c.dataset.f; draw(); } });
  draw();
}

// ---------- Detail pesanan ----------
async function pageDetail() {
  const id = getParam("order_id");
  main.innerHTML = loading("Memuat detail pesanan...");
  let d, prods;
  try { d = await fetchDetail(id); prods = await getProducts(); } catch (err) { main.innerHTML = failBox(err); return; }
  const o = d.order, items = d.items, pay = d.payment || {};
  const cancellable = o.order_status === "menunggu_pembayaran" && o.payment_status !== "lunas";
  main.innerHTML = `<div class="acc-head"><div><h1 class="page__title">Detail Pesanan</h1><p class="page__sub">${esc(o.order_code)} · ${fmtDate(o.ordered_at)}</p></div>${statusBadge(o.order_status)}</div>
    <div class="box" style="margin-top:22px"><h3>Daftar Produk</h3>
      ${items.map((i) => { const p = productById(prods, i.product_id); return `<div class="od-item"><img src="${esc(imgOf(p))}" alt=""><div><b>${esc(i.product_name)}</b><small>${i.quantity} × ${rupiah(i.unit_price)}</small></div><b>${rupiah(i.subtotal)}</b></div>`; }).join("")}</div>
    <div class="two-col">
      <div class="box"><h3>Alamat Penerima</h3><b>${esc(o.shipping_name)}</b><p class="muted" style="font-size:13px;margin:4px 0 10px">${esc(o.shipping_phone)}</p><p style="font-size:14px;line-height:21px">${esc(o.shipping_address)}</p></div>
      <div class="box"><div class="acc-head"><h3>Rincian Pembayaran</h3>${statusBadge(o.payment_status)}</div>
        <div class="kv"><span>Metode pembayaran</span><b>${esc(pay.payment_type ? pay.payment_type.replace(/_/g, " ") : (PAY_LABEL[o.payment_method] || o.payment_method))}</b></div>
        <div class="kv"><span>Subtotal (${itemCount(items)} item)</span><b>${rupiah(o.subtotal)}</b></div>
        <div class="kv"><span>Ongkos kirim</span><b>${rupiah(o.shipping_cost)}</b></div>
        ${Number(o.discount) ? `<div class="kv"><span>Diskon</span><b>– ${rupiah(o.discount)}</b></div>` : ""}
        <div class="sum-total"><span>Total</span><strong>${rupiah(orderTotal(o))}</strong></div></div></div>
    <div class="btn-row">${payButtons(o)}<a class="btn${payButtons(o) ? " btn--outline" : ""}" href="pesanan-lacak.html?order_id=${o.id}">${ICON.truck} Lacak Pesanan</a><a class="btn btn--outline" href="pesanan.html">Kembali ke Riwayat</a>
      ${cancellable ? `<button class="btn btn--outline" id="btnCancel" style="color:#b3322f;border-color:#f0c6c6">Batalkan Pesanan</button>` : ""}</div>`;
  bindPay(id, pageDetail);
  const bc = $("#btnCancel");
  if (bc) bc.onclick = async () => {
    if (!confirm("Batalkan pesanan ini?")) return;
    bc.disabled = true;
    try { await apiPost(CONFIG.ORDER_CANCEL_ENDPOINT, { order_id: Number(id) }); toast("Pesanan dibatalkan"); pageDetail(); }
    catch (err) { toast(err.message, "err"); bc.disabled = false; }
  };
  // Kembali dari halaman Midtrans: sinkronkan status sekali
  if (getParam("transaction_status") || getParam("status_code")) { await syncPayment(id); }
}

// ---------- Lacak pesanan (status + data pengiriman dari database) ----------
async function pageLacak() {
  const id = getParam("order_id");
  main.innerHTML = loading("Memuat status pesanan...");
  let d, prods;
  try { d = await fetchDetail(id); prods = await getProducts(); } catch (err) { main.innerHTML = failBox(err); return; }
  const o = d.order, items = d.items, sh = d.shipping || {}, pay = d.payment || {};
  const STEPS = [["Menunggu Pembayaran", "Pesanan dibuat dan menunggu pembayaran.", o.ordered_at], ["Diproses", "Pembayaran terverifikasi. Pesanan sedang disiapkan.", pay.paid_at], ["Dikirim", "Paket dalam perjalanan ke alamat penerima.", sh.shipped_at], ["Selesai", "Pesanan selesai setelah paket diterima.", sh.delivered_at]];
  const cur = { menunggu_pembayaran: 0, menunggu_verifikasi: 0, diproses: 1, dikirim: 2, selesai: 3, dibatalkan: -1 }[o.order_status];
  const stepHtml = STEPS.map((s, i) => {
    const cls = cur < 0 ? (i === 0 ? "" : "todo") : i < cur ? "" : i === cur ? "now" : "todo";
    const ic = i === 2 ? ICON.truck : ICON.check;
    return `<div class="step ${cls}"><span class="step__dot">${cls === "todo" ? "" : ic}</span><div><b>${s[0]}</b><small>${cls === "todo" ? "Menunggu" : fmtDateTime(s[2])}</small><p>${s[1]}</p></div></div>`;
  }).join("") + (cur < 0 ? `<div class="step now"><span class="step__dot">✕</span><div><b>Dibatalkan</b><small>${fmtDateTime(o.updated_at)}</small><p>Pesanan dibatalkan.</p></div></div>` : "");
  const resi = sh.tracking_number;
  main.innerHTML = `<h1 class="page__title">Lacak Pesanan</h1><p class="page__sub">${esc(o.order_code)}</p>
    <div class="track"><div class="box"><h3 style="margin-bottom:24px">Status Pesanan</h3><div class="timeline">${stepHtml}</div></div>
      <div class="stack"><div class="resi"><small>Nomor Resi${sh.courier ? " · " + esc(sh.courier) : ""}</small><b>${resi ? esc(resi) : "Belum tersedia"}</b>${resi ? '<button class="btn btn--outline btn--sm" id="btnCopy">Salin resi</button>' : "<small>Nomor resi muncul setelah pesanan dikirim.</small>"}</div>
        <div class="box"><h3 style="font-size:17px">Ringkasan Produk</h3>${items.map((i) => { const p = productById(prods, i.product_id); return `<div class="co-item"><img src="${esc(imgOf(p))}" alt=""><div><b>${esc(i.product_name)}</b><small>${i.quantity} × ${rupiah(i.unit_price)}</small></div></div>`; }).join("")}<div class="sum-total" style="margin-top:6px"><span style="font-size:13px">Total</span><strong style="font-size:20px">${rupiah(orderTotal(o))}</strong></div></div>
        <div class="box"><h3 style="font-size:17px">Penerima</h3><b style="font-size:14px">${esc(o.shipping_name)} · ${esc(o.shipping_phone)}</b><p class="muted" style="font-size:13px;margin-top:6px">${esc(o.shipping_address)}</p></div></div></div>
    <div class="btn-row"><a class="btn btn--outline" href="pesanan-detail.html?order_id=${o.id}">Kembali ke Detail</a></div>`;
  const bc = $("#btnCopy"); if (bc) bc.onclick = () => { navigator.clipboard?.writeText(resi); toast("Nomor resi disalin"); };
}

// ---------- Pesanan berhasil ----------
async function pageSukses() {
  const id = getParam("order_id");
  main.innerHTML = loading("Memuat pesanan...");
  let d; try { d = await fetchDetail(id); } catch (err) { main.innerHTML = failBox(err); return; }
  const o = d.order, items = d.items;
  const unpaid = o.order_status === "menunggu_pembayaran" && o.payment_status !== "lunas";
  main.innerHTML = `<div class="success"><div class="success__icon">${ICON.check}</div><h1>Pesanan berhasil dibuat!</h1>
    <p>Terima kasih, ${esc(o.shipping_name.split(" ")[0])}! ${unpaid ? "Pesananmu sedang menunggu pembayaran." : "Pembayaranmu sudah kami terima."}</p>
    <div class="box">
      <div class="kv"><span>Nomor pesanan</span><b>${esc(o.order_code)}</b></div>
      <div class="kv"><span>Tanggal</span><b>${fmtDate(o.ordered_at)}</b></div>
      <div class="kv"><span>Produk</span><b>${esc(itemsText(items))}</b></div>
      <div class="kv"><span>Status pembayaran</span><b>${statusBadge(o.payment_status)}</b></div>
      <div class="kv"><span>Total bayar</span><b class="accent">${rupiah(orderTotal(o))}</b></div></div>
    <div class="btns">${payButtons(o)}<a class="btn btn--outline" href="pesanan-detail.html?order_id=${o.id}">Lihat Pesanan</a><a class="btn btn--outline" href="katalog.html">Kembali Belanja</a></div></div>`;
  bindPay(id, pageSukses);
  // Buka Snap otomatis sekali setelah checkout
  if (unpaid && getParam("pay") === "1") {
    history.replaceState(null, "", "pesanan-berhasil.html?order_id=" + encodeURIComponent(id));
    startPayment(id, pageSukses).catch((err) => toast(err.message, "err"));
  }
}

// ---------- Notifikasi (tabel notifications) ----------
async function pageNotif() {
  main.innerHTML = loading("Memuat notifikasi...");
  let json; try { json = await apiGet(CONFIG.NOTIF_ENDPOINT); } catch (err) { main.innerHTML = failBox(err); return; }
  const list = json.data, KIND = { pesanan: "Pesanan", pembayaran: "Pembayaran", pengiriman: "Pengiriman", promosi: "Promosi" };
  main.innerHTML = `<div class="acc-head"><div><h1 class="page__title">Notifikasi</h1><p class="page__sub">${json.unread_count} belum dibaca</p></div>${json.unread_count ? '<button class="btn btn--outline btn--sm" id="readAll">Tandai Semua Dibaca</button>' : ""}</div>
    <div style="margin-top:22px">${list.length ? list.map((n) => `<div class="notif${Number(n.is_read) ? "" : " unread"}" data-id="${n.id}"><div><b>${esc(n.message)}</b><small>${fmtDateTime(n.created_at)}</small></div><span class="pill st-proc kind">${KIND[n.type] || n.type}</span></div>`).join("") : `<div class="empty"><div class="empty__icon">${ICON.bell}</div><h2>Belum ada notifikasi</h2><p>Notifikasi pesananmu akan muncul di sini.</p></div>`}</div>`;
  const b = $("#readAll");
  if (b) b.onclick = async () => { await apiPost(CONFIG.NOTIF_READ_ENDPOINT, { all: true }); pageNotif(); refreshNotifCount(); };
  $$(".notif.unread").forEach((el) => el.addEventListener("click", async () => { await apiPost(CONFIG.NOTIF_READ_ENDPOINT, { id: Number(el.dataset.id) }); el.classList.remove("unread"); refreshNotifCount(); }));
}

requireAuth().then(() => ({ pesanan: pagePesanan, "pesanan-detail": pageDetail, "pesanan-lacak": pageLacak, "pesanan-berhasil": pageSukses, notifikasi: pageNotif })[PAGE]()).catch(() => {});
