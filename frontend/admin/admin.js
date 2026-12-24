// =====================================================
// admin.js - Panel admin CHARMY. Semua data dari backend/api/admin/index.php?action=...
// (backend menolak akses bila sesi bukan admin; halaman *.php juga dijaga di server).
// =====================================================
const API = "../../backend/api/";
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = (s) => { const d = document.createElement("div"); d.textContent = s ?? ""; return d.innerHTML; };
const rupiah = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");
const PAGE = document.body.dataset.page;

async function request(url, opt = {}) {
  const isForm = opt.body instanceof FormData;
  const headers = { Accept: "application/json", "X-Requested-With": "fetch" };
  if (opt.body && !isForm) headers["Content-Type"] = "application/json";
  const res = await fetch(url, { method: opt.body ? "POST" : "GET", headers, credentials: "same-origin", body: opt.body ? (isForm ? opt.body : JSON.stringify(opt.body)) : undefined });
  let json; try { json = await res.json(); } catch { throw new Error("Respons server bukan JSON (status " + res.status + ")"); }
  if ((res.status === 401 || res.status === 403) && PAGE !== "login") { location.href = "login.php"; throw new Error("Sesi admin berakhir"); }
  if (json.success === false || !res.ok) { const e = new Error(json.message || "Permintaan gagal"); e.errors = json.errors; throw e; }
  return json;
}
const get = (action, params = {}) => request(API + "admin/index.php?" + new URLSearchParams({ action, ...params })).then((j) => j.data);
const post = (action, body) => request(API + "admin/index.php?action=" + action, { body });
function toast(msg, type = "ok") {
  let box = $("#toastBox"); if (!box) { box = document.createElement("div"); box.id = "toastBox"; document.body.appendChild(box); }
  const t = document.createElement("div"); t.className = "toast toast--" + type; t.textContent = msg; box.appendChild(t); setTimeout(() => t.remove(), 3200);
}
const fail = (el, err) => { el.className = ""; el.innerHTML = `<div class="status status--error"><p>Gagal memuat data. ${esc(err.message)}</p></div>`; };
const done = (el) => { el.className = ""; };
const ST = { menunggu_pembayaran: ["Menunggu Pembayaran", "st-wait"], menunggu_verifikasi: ["Menunggu Verifikasi", "st-verify"], diproses: ["Diproses", "st-proc"], dikirim: ["Dikirim", "st-ship"], selesai: ["Selesai", "st-done"], dibatalkan: ["Dibatalkan", "st-cancel"], lunas: ["Lunas", "st-done"], ditolak: ["Ditolak", "st-cancel"], kedaluwarsa: ["Kedaluwarsa", "st-cancel"] };
const badge = (s) => { const [t, c] = ST[s] || [s, "st-wait"]; return `<span class="pill ${c}">${esc(t)}</span>`; };
const fmtD = (s) => { if (!s) return "-"; const d = new Date(String(s).replace(" ", "T")); return isNaN(d) ? s : d.toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" }); };
const DAY = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];
const imgSrc = (p) => (!p ? "../assets/img/placeholder.svg" : /^https?:/.test(p) ? p : "../" + p);
const ymd = (d) => d.toISOString().slice(0, 10);

// grafik batang; data = [{label, value}]
function barChart(list) {
  const max = Math.max(...list.map((d) => d.value), 1), top = Math.max(...list.map((d) => d.value), 0);
  return `<div class="chart">${list.map((d) => `<div class="bar${d.value === top && top > 0 ? " max" : ""}" style="height:${Math.max((d.value / max) * 100, 2)}%" title="${esc(d.label)}: ${rupiah(d.value)}">${d.value === top && top > 0 ? `<em>${rupiah(d.value)}</em>` : ""}</div>`).join("")}</div>
    <div class="chart-x">${list.map((d) => `<span>${esc(d.label)}</span>`).join("")}</div>`;
}
// isi hari kosong dengan 0. from/to = Date
function fillDays(rows, from, to) {
  const map = {}; rows.forEach((r) => (map[r.day] = Number(r.revenue)));
  const out = [];
  for (let d = new Date(from); d <= to; d = new Date(d.getTime() + 86400000)) { const k = ymd(d); out.push({ key: k, label: (to - from) / 86400000 <= 7 ? DAY[d.getDay()] : k.slice(5), value: map[k] || 0 }); }
  return out;
}
async function uploadImage(file) {
  const fd = new FormData(); fd.append("image", file);
  const j = await request(API + "admin/upload_image.php", { body: fd });
  return j.data.image;
}

const lo = $("#admLogout");
if (lo) lo.onclick = async () => { try { await request(API + "auth/logout.php", { body: {} }); } catch {} location.href = "login.php"; };

// ---------- Login admin ----------
if (PAGE === "login") {
  $("#loginForm").addEventListener("submit", async (e) => {
    e.preventDefault(); const note = $("#note"); note.hidden = true;
    try {
      const j = await request(API + "auth/login.php", { body: { email: $("#email").value.trim(), password: $("#pass").value } });
      if (j.data.role !== "admin") { await request(API + "auth/logout.php", { body: {} }); throw new Error("Akun ini bukan admin"); }
      location.href = "dashboard.php";
    } catch (err) { note.hidden = false; note.textContent = err.message; }
  });
}

// ---------- Dashboard ----------
if (PAGE === "dashboard") (async () => {
  const el = $("#dash");
  try {
    const d = await get("dashboard"); done(el);
    const to = new Date(); const from = new Date(to.getTime() - 6 * 86400000);
    const days = fillDays(d.daily, from, to), rev7 = days.reduce((a, x) => a + x.value, 0);
    $("#dashSub").textContent = `Ringkasan toko CHARMY · ${fmtD(ymd(from))} – ${fmtD(ymd(to))}`;
    el.innerHTML = `<div class="stats">
        <div class="stat hi"><small>Pendapatan terbayar</small><b>${rupiah(rev7)}</b><span>7 hari terakhir</span></div>
        <div class="stat"><small>Total pesanan</small><b>${d.orders}</b><span>Semua status</span></div>
        <div class="stat"><small>Perlu verifikasi</small><b>${d.verify}</b><span>Menunggu dicek admin</span></div>
        <div class="stat"><small>Stok menipis</small><b>${d.lowStock}</b><span>Di bawah batas minimum</span></div>
        <div class="stat"><small>Produk aktif</small><b>${d.products}</b><span>Di katalog</span></div>
        <div class="stat"><small>Pelanggan</small><b>${d.customers}</b><span>Akun terdaftar</span></div>
        <div class="stat"><small>Pendapatan keseluruhan</small><b>${rupiah(d.revenue)}</b><span>Semua pesanan lunas</span></div></div>
      <div class="grid-2"><div class="box"><h3>Grafik Penjualan</h3><p class="muted" style="font-size:12px;margin-bottom:26px">Pendapatan per hari (7 hari terakhir)</p>${barChart(days)}</div>
        <div class="box"><h3>Produk Terlaris</h3><p class="muted" style="font-size:12px;margin-bottom:8px">Berdasarkan jumlah terjual</p>
          ${d.best.length ? d.best.map((p) => `<div class="kv"><span style="color:var(--dark);font-weight:700">${esc(p.name)}</span><b>${p.sold} terjual</b></div>`).join("") : '<p class="muted">Belum ada penjualan.</p>'}</div></div>
      <h3 class="h2" style="font-size:20px;margin-bottom:12px">Pesanan Terbaru</h3>
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Nomor Pesanan</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        ${d.latest.map((o) => `<tr><td><b>${esc(o.order_code)}</b></td><td>${esc(o.customer)}</td><td>${fmtD(o.ordered_at)}</td><td>${rupiah(o.total_amount)}</td><td>${badge(o.order_status)}</td><td><a class="btn btn--outline btn--sm" href="pesanan-detail.php?id=${o.id}">Lihat Detail</a></td></tr>`).join("") || '<tr><td colspan="6" class="muted">Belum ada pesanan.</td></tr>'}</tbody></table></div>
      <p style="margin-top:12px"><a class="accent" style="font-weight:700;font-size:13px" href="pesanan.php">Lihat semua →</a></p>`;
  } catch (err) { fail(el, err); }
})();

// ---------- Produk ----------
if (PAGE === "produk") (async () => {
  const el = $("#prod"); let rows = [], cats = [], cat = "";
  const draw = () => {
    const q = $("#q").value.trim().toLowerCase();
    const list = rows.filter((p) => (!cat || String(p.category_id) === cat) && (!q || p.name.toLowerCase().includes(q)));
    $("#prodSub").textContent = `Kelola ${rows.length} produk CHARMY`;
    el.innerHTML = `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Nama Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      ${list.map((p) => `<tr><td><div class="pname"><img src="${esc(imgSrc(p.image))}" alt="">${esc(p.name)}</div></td><td>${esc(p.category_name)}</td><td class="accent" style="font-weight:700">${rupiah(p.price)}</td>
        <td><b>${p.stock} unit</b> ${Number(p.stock) <= Number(p.low_stock_threshold) ? '<span class="pill st-wait">Menipis</span>' : ""}</td><td>${p.status === "aktif" ? '<span class="pill st-done">Aktif</span>' : '<span class="pill st-cancel">Nonaktif</span>'}</td>
        <td><div class="acts"><a class="btn btn--outline btn--sm" href="produk-form.php?id=${p.id}">Ubah</a>${p.status === "aktif" ? `<button class="btn btn--danger btn--sm" data-del="${p.id}">Hapus</button>` : ""}</div></td></tr>`).join("") || '<tr><td colspan="6" class="muted">Tidak ada produk.</td></tr>'}</tbody></table></div>
      <p class="muted" style="font-size:12px;margin-top:10px">Menampilkan ${list.length} dari ${rows.length} produk. "Hapus" menonaktifkan produk (riwayat pesanan tetap utuh).</p>`;
    $$("[data-del]").forEach((b) => (b.onclick = async () => {
      if (!confirm("Hapus (nonaktifkan) produk ini dari katalog?")) return;
      try { await post("product_delete", { id: Number(b.dataset.del) }); toast("Produk dinonaktifkan"); load(); } catch (err) { toast(err.message, "err"); }
    }));
  };
  async function load() {
    try {
      [rows, cats] = await Promise.all([get("products"), get("categories")]); done(el);
      $("#catChips").innerHTML = `<button class="chip active" data-c="">Semua</button>` + cats.map((c) => `<button class="chip" data-c="${c.id}">${esc(c.name)}</button>`).join("");
      draw();
    } catch (err) { fail(el, err); }
  }
  $("#catChips").addEventListener("click", (e) => { const c = e.target.closest(".chip"); if (!c) return; cat = c.dataset.c; $$("#catChips .chip").forEach((x) => x.classList.toggle("active", x === c)); draw(); });
  $("#q").addEventListener("input", draw);
  load();
})();

// ---------- Tambah / Edit produk ----------
if (PAGE === "produk-form") (async () => {
  const el = $("#pf"), id = Number(el.dataset.id);
  try {
    const cats = await get("categories");
    let p = { name: "", category_id: "", price: "", stock: 0, low_stock_threshold: 10, status: "aktif", description: "", image: "" };
    if (id) { p = await get("product", { id }); $("#pfSub").textContent = p.name; }
    done(el); el.classList.add("pform");
    el.innerHTML = `<div><h3>Informasi Produk</h3>
      <div class="field"><label>Nama produk</label><input class="input" id="name" value="${esc(p.name)}" placeholder="Contoh: Ganci Boneka Kucing"></div>
      <div class="row-2"><div class="field"><label>Kategori</label><select class="input" id="category_id"><option value="">Pilih kategori</option>${cats.map((c) => `<option value="${c.id}"${c.id == p.category_id ? " selected" : ""}>${esc(c.name)}</option>`).join("")}</select></div>
        <div class="field"><label>Harga (Rp)</label><input class="input" id="price" type="number" min="0" step="1" value="${esc(String(parseInt(p.price) || ""))}"></div></div>
      <div class="row-2"><div class="field"><label>Stok</label><input class="input" id="stock" type="number" min="0" value="${esc(String(p.stock))}"></div>
        <div class="field"><label>Status</label><select class="input" id="status"><option value="aktif"${p.status === "aktif" ? " selected" : ""}>Aktif</option><option value="nonaktif"${p.status === "nonaktif" ? " selected" : ""}>Nonaktif</option></select></div></div>
      <div class="field"><label>Batas stok minimum</label><input class="input" id="low_stock_threshold" type="number" min="0" value="${esc(String(p.low_stock_threshold))}"></div>
      <div class="field"><label>Deskripsi</label><textarea class="input" id="description" style="height:120px" placeholder="Tulis deskripsi produk...">${esc(p.description || "")}</textarea></div>
      <div class="btn-row"><button class="btn" id="save">${id ? "Simpan Perubahan" : "Simpan"}</button><a class="btn btn--outline" href="produk.php">Batal</a></div></div>
      <div><h3>Foto produk</h3><div class="preview" id="preview">${p.image ? `<img src="${esc(imgSrc(p.image))}" alt="">` : "Unggah foto produk<br>PNG/JPG/WEBP, maks. 2 MB"}</div>
        <input type="file" id="image" accept="image/jpeg,image/png,image/webp" style="margin-top:14px;font-size:12px"></div>`;
    $("#image").onchange = (e) => { const f = e.target.files[0]; if (f) $("#preview").innerHTML = `<img src="${URL.createObjectURL(f)}" alt="">`; };
    $("#save").onclick = async () => {
      $("#save").disabled = true;
      try {
        let image = p.image || "";
        const f = $("#image").files[0]; if (f) image = await uploadImage(f);
        await post("product_save", { id, name: $("#name").value, category_id: Number($("#category_id").value), price: $("#price").value, stock: $("#stock").value, status: $("#status").value, low_stock_threshold: $("#low_stock_threshold").value, description: $("#description").value, image });
        toast("Produk disimpan"); setTimeout(() => (location.href = "produk.php"), 600);
      } catch (err) { $("#save").disabled = false; toast(err.message, "err"); }
    };
  } catch (err) { fail(el, err); }
})();

// ---------- Pesanan ----------
if (PAGE === "pesanan") (async () => {
  const el = $("#ord"); let st = "", rows = [];
  const FIL = [["", "Semua"], ["menunggu_verifikasi", "Menunggu Verifikasi"], ["menunggu_pembayaran", "Menunggu Pembayaran"], ["diproses", "Diproses"], ["dikirim", "Dikirim"], ["selesai", "Selesai"], ["dibatalkan", "Dibatalkan"]];
  $("#stChips").innerHTML = FIL.map((f) => `<button class="chip${f[0] === st ? " active" : ""}" data-s="${f[0]}">${f[1]}</button>`).join("");
  const draw = () => {
    const list = rows.filter((o) => !st || o.order_status === st);
    el.innerHTML = `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Nomor Pesanan</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      ${list.map((o) => `<tr><td><b>${esc(o.order_code)}</b></td><td>${esc(o.customer)}</td><td>${fmtD(o.ordered_at)}</td><td>${rupiah(o.total_amount)}</td><td>${esc((o.payment_type || o.payment_method || "").replace(/_/g, " "))}<br>${badge(o.payment_status)}</td><td>${badge(o.order_status)}</td>
        <td><div class="acts"><a class="btn btn--outline btn--sm" href="pesanan-detail.php?id=${o.id}">Lihat Detail</a>${["menunggu_pembayaran", "menunggu_verifikasi"].includes(o.order_status) && o.payment_status !== "lunas" ? `<button class="btn btn--pink btn--sm" data-v="${o.id}">Verifikasi</button>` : ""}</div></td></tr>`).join("") || '<tr><td colspan="7" class="muted">Tidak ada pesanan.</td></tr>'}</tbody></table></div>`;
    $$("[data-v]").forEach((b) => (b.onclick = async () => { if (!confirm("Verifikasi pembayaran pesanan ini secara manual?")) return; try { await post("order_update", { id: Number(b.dataset.v), payment_status: "lunas" }); toast("Pembayaran diverifikasi"); load(); } catch (err) { toast(err.message, "err"); } }));
  };
  async function load() { try { rows = await get("orders"); done(el); draw(); } catch (err) { fail(el, err); } }
  $("#stChips").addEventListener("click", (e) => { const c = e.target.closest(".chip"); if (!c) return; st = c.dataset.s; $$("#stChips .chip").forEach((x) => x.classList.toggle("active", x === c)); draw(); });
  load();
})();

// ---------- Detail pesanan ----------
if (PAGE === "pesanan-detail") (async function render() {
  const el = $("#od"), id = Number(el.dataset.id);
  try {
    const o = await get("order", { id }); done(el);
    const NEXT = { menunggu_pembayaran: ["dibatalkan"], menunggu_verifikasi: ["dibatalkan"], diproses: ["dikirim", "dibatalkan"], dikirim: ["selesai"] }[o.order_status] || [];
    const canVerify = ["menunggu_pembayaran", "menunggu_verifikasi"].includes(o.order_status) && o.payment_status !== "lunas";
    el.innerHTML = `<div class="adm__top"><div><h1>Detail Pesanan</h1><p class="muted">${esc(o.order_code)} · ${fmtD(o.ordered_at)}</p></div><a class="btn btn--outline" href="pesanan.php">← Kembali</a></div>
      <div class="adm__cols" style="grid-template-columns:1fr 360px"><div>
        <div class="box"><h3>Daftar Produk & Kuantitas</h3>${o.items.map((i) => `<div class="kv"><span style="color:var(--dark);font-weight:700">${esc(i.product_name)}<br><small class="muted" style="font-weight:400">${rupiah(i.unit_price)} × ${i.quantity}</small></span><b>${rupiah(i.subtotal)}</b></div>`).join("")}</div>
        <div class="box" style="margin-top:18px"><div class="acc-head"><h3>Rincian Pembayaran</h3>${badge(o.payment_status)}</div>
          <div class="kv"><span>Metode pembayaran</span><b>${esc((o.payment_type || o.payment_method || "").replace(/_/g, " "))}</b></div>
          <div class="kv"><span>Status Midtrans</span><b>${esc(o.gateway_status || "-")}</b></div>
          <div class="kv"><span>Subtotal</span><b>${rupiah(o.subtotal)}</b></div><div class="kv"><span>Ongkos kirim</span><b>${rupiah(o.shipping_cost)}</b></div>${Number(o.discount) ? `<div class="kv"><span>Diskon${o.voucher_code ? " (" + esc(o.voucher_code) + ")" : ""}</span><b>– ${rupiah(o.discount)}</b></div>` : ""}
          <div class="sum-total"><span>Total</span><strong>${rupiah(o.total_amount)}</strong></div></div></div>
        <div><div class="box"><h3>Informasi Pelanggan</h3><b>${esc(o.customer)}</b><p class="muted" style="font-size:13px">${esc(o.email)} · ${esc(o.customer_phone || "")}</p><hr style="border:0;border-top:1px solid var(--line);margin:14px 0"><small class="muted">Alamat pengiriman</small><p style="font-size:14px;margin-top:4px">${esc(o.shipping_name)} (${esc(o.shipping_phone)})<br>${esc(o.shipping_address)}</p></div>
          <div class="box" style="margin-top:18px"><h3>Perbarui Pesanan</h3><p style="margin-bottom:12px">Status saat ini: ${badge(o.order_status)}</p>
            ${NEXT.length ? `<div class="field"><label>Ubah status menjadi</label><select class="input" id="newSt">${NEXT.map((s) => `<option value="${s}">${ST[s][0]}</option>`).join("")}</select></div>
              <div id="shipFields"><div class="field"><label>Kurir</label><input class="input" id="courier" value="${esc(o.courier || "")}" placeholder="JNE / J&T / SiCepat"></div><div class="field"><label>Nomor resi</label><input class="input" id="resi" value="${esc(o.tracking_number || "")}" placeholder="Masukkan nomor resi"></div></div>
              <button class="btn btn--block" id="btnSt" style="height:46px">Perbarui Status</button>` : '<p class="muted" style="font-size:13px">Tidak ada perubahan status yang tersedia.</p>'}
            ${canVerify ? '<button class="btn btn--pink btn--block" id="btnVer" style="height:46px;margin-top:12px">✓ Verifikasi Pembayaran</button>' : ""}
            ${o.tracking_number ? `<p class="note" style="margin-top:12px">Resi: <b>${esc(o.tracking_number)}</b> (${esc(o.courier || "")})</p>` : ""}</div></div></div>`;
    const ns = $("#newSt"), sf = $("#shipFields");
    if (ns) { const upd = () => (sf.hidden = ns.value !== "dikirim"); ns.onchange = upd; upd(); }
    const run = async (body) => { try { await post("order_update", { id, ...body }); toast("Pesanan diperbarui"); render(); } catch (err) { toast(err.message, "err"); } };
    if ($("#btnSt")) $("#btnSt").onclick = () => run({ order_status: ns.value, courier: $("#courier").value, tracking_number: $("#resi").value });
    if ($("#btnVer")) $("#btnVer").onclick = () => { if (confirm("Verifikasi pembayaran secara manual?")) run({ payment_status: "lunas" }); };
  } catch (err) { fail(el, err); }
})();

// ---------- Stok ----------
if (PAGE === "stok") (async function render() {
  const el = $("#stk");
  try {
    const rows = (await get("products")).filter((p) => p.status === "aktif"); done(el);
    const low = rows.filter((p) => Number(p.stock) <= Number(p.low_stock_threshold)), total = rows.reduce((a, p) => a + Number(p.stock), 0);
    el.innerHTML = `<div class="stats" style="grid-template-columns:repeat(3,1fr)"><div class="stat hi"><small>Total stok</small><b>${total} unit</b><span>${rows.length} produk aktif</span></div><div class="stat"><small>Stok aman</small><b>${rows.length - low.length}</b><span>Di atas batas minimum</span></div><div class="stat"><small>Stok menipis</small><b>${low.length}</b><span>Di bawah / sama dengan batas</span></div></div>
      ${low.length ? `<div class="warn">⚠ ${low.map((p) => `${esc(p.name)} tersisa ${p.stock} unit`).join("; ")}. Segera perbarui stok.</div>` : ""}
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Produk</th><th>Kategori</th><th>Stok Saat Ini</th><th>Batas Minimum</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      ${rows.map((p) => `<tr><td><div class="pname"><img src="${esc(imgSrc(p.image))}" alt="">${esc(p.name)}</div></td><td>${esc(p.category_name)}</td><td><b>${p.stock} unit</b></td><td class="muted">${p.low_stock_threshold} unit</td><td>${Number(p.stock) <= Number(p.low_stock_threshold) ? '<span class="pill st-wait">Menipis</span>' : '<span class="pill st-done">Aman</span>'}</td><td><button class="btn btn--pink btn--sm" data-u="${p.id}">Perbarui Stok</button></td></tr>`).join("")}</tbody></table></div>`;
    $$("[data-u]").forEach((b) => (b.onclick = () => {
      const p = rows.find((x) => x.id == b.dataset.u);
      const m = document.createElement("div"); m.className = "modal";
      m.innerHTML = `<div class="modal__box"><h3>Perbarui Stok</h3><p class="muted" style="margin-bottom:14px">${esc(p.name)}</p><div class="field"><label>Stok baru</label><input class="input" type="number" min="0" id="ns" value="${p.stock}"></div><div class="field"><label>Batas minimum</label><input class="input" type="number" min="0" id="nl" value="${p.low_stock_threshold}"></div><div class="btn-row"><button class="btn" id="ok">Simpan</button><button class="btn btn--outline" id="no">Batal</button></div></div>`;
      document.body.appendChild(m); $("#no", m).onclick = () => m.remove();
      $("#ok", m).onclick = async () => { try { await post("stock_update", { id: Number(p.id), stock: $("#ns", m).value, low_stock_threshold: $("#nl", m).value }); m.remove(); toast("Stok diperbarui"); render(); } catch (err) { toast(err.message, "err"); } };
    }));
  } catch (err) { fail(el, err); }
})();

// ---------- Kategori ----------
if (PAGE === "kategori") (async function render() {
  const el = $("#cat");
  try {
    const rows = await get("categories"); done(el);
    el.innerHTML = `<div class="box" style="margin-bottom:18px"><h3 style="font-size:17px">Tambah / Ubah Kategori</h3><input type="hidden" id="cid" value="0"><div class="row-2"><div class="field"><label>Nama kategori</label><input class="input" id="cname"></div><div class="field"><label>Deskripsi (opsional)</label><input class="input" id="cdesc"></div></div><button class="btn" id="csave">Simpan</button></div>
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Nama</th><th>Slug</th><th>Jumlah Produk</th><th>Aksi</th></tr></thead><tbody>${rows.map((c) => `<tr><td><b>${esc(c.name)}</b></td><td class="muted">${esc(c.slug)}</td><td>${c.product_count}</td><td><div class="acts"><button class="btn btn--outline btn--sm" data-e="${c.id}">Ubah</button><button class="btn btn--danger btn--sm" data-d="${c.id}">Hapus</button></div></td></tr>`).join("")}</tbody></table></div>`;
    $("#csave").onclick = async () => { try { await post("category_save", { id: Number($("#cid").value), name: $("#cname").value, description: $("#cdesc").value }); toast("Kategori disimpan"); render(); } catch (err) { toast(err.message, "err"); } };
    $$("[data-e]").forEach((b) => (b.onclick = () => { const c = rows.find((x) => x.id == b.dataset.e); $("#cid").value = c.id; $("#cname").value = c.name; $("#cdesc").value = c.description || ""; $("#cname").focus(); }));
    $$("[data-d]").forEach((b) => (b.onclick = async () => { if (!confirm("Hapus kategori ini?")) return; try { await post("category_delete", { id: Number(b.dataset.d) }); toast("Kategori dihapus"); render(); } catch (err) { toast(err.message, "err"); } }));
  } catch (err) { fail(el, err); }
})();

// ---------- Pelanggan ----------
if (PAGE === "pelanggan") (async function init() {
  const el = $("#cus"), side = $("#cusDetail"); let rows = [];
  const draw = () => {
    const q = $("#q").value.trim().toLowerCase();
    const list = rows.filter((c) => !q || [c.name, c.email, c.phone].join(" ").toLowerCase().includes(q));
    el.innerHTML = `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Nama Pelanggan</th><th>Kontak</th><th>Pesanan</th><th>Total Belanja</th><th>Status</th></tr></thead><tbody>${list.map((c) => `<tr class="click" data-id="${c.id}"><td><b>${esc(c.name)}</b></td><td>${esc(c.email)}<br><small class="muted">${esc(c.phone || "")}</small></td><td>${c.orders_count} pesanan</td><td>${rupiah(c.total_spent)}</td><td>${Number(c.is_active) ? '<span class="pill st-done">Aktif</span>' : '<span class="pill st-cancel">Nonaktif</span>'}</td></tr>`).join("") || '<tr><td colspan="5" class="muted">Belum ada pelanggan.</td></tr>'}</tbody></table></div>`;
    $$("tr.click", el).forEach((r) => (r.onclick = () => detail(r.dataset.id)));
  };
  async function detail(id) {
    try {
      const d = await get("customer", { id }), u = d.user; side.hidden = false;
      side.innerHTML = `<h3>Detail Pelanggan</h3><b>${esc(u.name)}</b><p class="muted" style="font-size:13px">${esc(u.email)}<br>${esc(u.phone || "")}</p>
        <h4 style="margin-top:14px;font-size:13px">Alamat tersimpan</h4>${d.addresses.map((a) => `<p style="font-size:13px;margin-top:6px">${esc(a.label)}: ${esc(a.address_line)}, ${esc(a.city)}, ${esc(a.province)}</p>`).join("") || '<p class="muted" style="font-size:13px">Belum ada.</p>'}
        <h4 style="margin-top:14px;font-size:13px">Pesanan</h4>${d.orders.map((o) => `<div class="kv" style="padding:8px 0"><a href="pesanan-detail.php?id=${o.id}"><b>${esc(o.order_code)}</b></a><span>${rupiah(o.total_amount)}</span></div>`).join("") || '<p class="muted" style="font-size:13px">Belum ada.</p>'}
        <button class="btn btn--outline btn--sm" id="tgl" style="margin-top:14px">${Number(u.is_active) ? "Nonaktifkan akun" : "Aktifkan akun"}</button>`;
      $("#tgl").onclick = async () => { try { await post("customer_toggle", { id: Number(id) }); toast("Status akun diubah"); side.hidden = true; init(); } catch (err) { toast(err.message, "err"); } };
    } catch (err) { toast(err.message, "err"); }
  }
  try { rows = await get("customers"); done(el); draw(); $("#q").oninput = draw; } catch (err) { fail(el, err); }
})();

// ---------- Laporan ----------
if (PAGE === "laporan") (async function load() {
  const el = $("#rep");
  if (!$("#rFrom").value) { const t = new Date(); $("#rTo").value = ymd(t); $("#rFrom").value = ymd(new Date(t.getTime() - 6 * 86400000)); }
  const from = $("#rFrom").value, to = $("#rTo").value;
  try {
    const d = await get("report", { from, to }); done(el);
    $("#repSub").textContent = `Periode ${fmtD(from)} – ${fmtD(to)}`;
    $("#btnExport").href = API + "admin/index.php?" + new URLSearchParams({ action: "report_export", from, to });
    const days = fillDays(d.daily, new Date(from + "T00:00:00Z"), new Date(to + "T00:00:00Z"));
    const best = [...days].sort((a, b) => b.value - a.value)[0], S = {}; d.by_status.forEach((r) => (S[r.order_status] = r.n));
    const sum = d.summary, totalRev = d.best_sellers.reduce((a, x) => a + Number(x.revenue), 0);
    el.innerHTML = `<div class="stats"><div class="stat hi"><small>Total penjualan</small><b>${rupiah(sum.revenue)}</b><span>Pesanan lunas</span></div><div class="stat"><small>Jumlah pesanan</small><b>${sum.all_orders}</b><span>Semua status</span></div><div class="stat"><small>Produk terjual</small><b>${sum.products_sold} unit</b><span>Pesanan lunas</span></div><div class="stat"><small>Rata-rata pesanan</small><b>${rupiah(sum.average_order)}</b><span>Per pesanan lunas</span></div></div>
      <div class="grid-2"><div class="box"><h3>Grafik Penjualan Harian</h3><p class="muted" style="font-size:12px;margin-bottom:26px">Pendapatan per hari</p>${barChart(days)}</div>
        <div class="box"><h3>Ringkasan Periode</h3>${["selesai", "dikirim", "diproses", "menunggu_verifikasi", "menunggu_pembayaran", "dibatalkan"].map((k) => `<div class="kv"><span>${ST[k][0]}</span><b>${S[k] || 0}</b></div>`).join("")}
          <div class="kv"><span>Hari terbaik</span><b class="accent">${best && best.value > 0 ? fmtD(best.key) + " · " + rupiah(best.value) : "-"}</b></div></div></div>
      <h3 class="h2" style="font-size:20px;margin-bottom:12px">Produk Terlaris</h3>
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Produk</th><th>Terjual</th><th>Pendapatan</th><th>Kontribusi</th></tr></thead><tbody>${d.best_sellers.map((t) => `<tr><td><b>${esc(t.name)}</b></td><td>${t.sold} unit</td><td class="accent" style="font-weight:700">${rupiah(t.revenue)}</td><td>${totalRev ? (Number(t.revenue) / totalRev * 100).toFixed(1).replace(".", ",") : 0}% dari total</td></tr>`).join("") || '<tr><td colspan="4" class="muted">Belum ada penjualan pada periode ini.</td></tr>'}</tbody></table></div>`;
  } catch (err) { fail(el, err); }
  $("#rGo").onclick = load;
})();

// ---------- Promo: voucher & banner ----------
if (PAGE === "promo") (async function render() {
  const el = $("#promo");
  try {
    const [vs, bs] = await Promise.all([get("vouchers"), get("banners")]); done(el);
    const dt = (s) => (s ? String(s).replace(" ", "T").slice(0, 16) : "");
    el.innerHTML = `<div class="box" style="margin-bottom:18px"><h3 style="font-size:17px">Voucher</h3>
      <div class="row-2"><div class="field"><label>Kode</label><input class="input" id="v_code" placeholder="HEMAT10"></div><div class="field"><label>Deskripsi</label><input class="input" id="v_desc"></div></div>
      <div class="row-2"><div class="field"><label>Jenis</label><select class="input" id="v_type"><option value="percent">Persen (%)</option><option value="fixed">Nominal (Rp)</option></select></div><div class="field"><label>Nilai</label><input class="input" type="number" id="v_val" min="0"></div></div>
      <div class="row-2"><div class="field"><label>Minimal belanja (Rp)</label><input class="input" type="number" id="v_min" min="0" value="0"></div><div class="field"><label>Maks. potongan (Rp, opsional)</label><input class="input" type="number" id="v_max" min="0"></div></div>
      <div class="row-2"><div class="field"><label>Kuota (kosong = tanpa batas)</label><input class="input" type="number" id="v_quota" min="0"></div><div class="field"><label>Aktif</label><select class="input" id="v_act"><option value="1">Ya</option><option value="0">Tidak</option></select></div></div>
      <div class="row-2"><div class="field"><label>Mulai</label><input class="input" type="datetime-local" id="v_start"></div><div class="field"><label>Berakhir</label><input class="input" type="datetime-local" id="v_end"></div></div>
      <input type="hidden" id="v_id" value="0"><button class="btn" id="v_save">Simpan Voucher</button></div>
      <div class="tbl-wrap" style="margin-bottom:30px"><table class="tbl"><thead><tr><th>Kode</th><th>Potongan</th><th>Min. belanja</th><th>Terpakai</th><th>Masa berlaku</th><th>Status</th><th>Aksi</th></tr></thead><tbody>${vs.map((v) => `<tr><td><b>${esc(v.code)}</b><br><small class="muted">${esc(v.description || "")}</small></td><td>${v.type === "percent" ? Number(v.value) + "%" : rupiah(v.value)}${v.max_discount ? "<br><small class='muted'>maks " + rupiah(v.max_discount) + "</small>" : ""}</td><td>${rupiah(v.min_purchase)}</td><td>${v.used_count}${v.quota !== null ? " / " + v.quota : ""}</td><td>${v.starts_at ? fmtD(v.starts_at) : "-"} – ${v.ends_at ? fmtD(v.ends_at) : "-"}</td><td>${Number(v.is_active) ? '<span class="pill st-done">Aktif</span>' : '<span class="pill st-cancel">Nonaktif</span>'}</td><td><div class="acts"><button class="btn btn--outline btn--sm" data-ve="${v.id}">Ubah</button>${Number(v.is_active) ? `<button class="btn btn--danger btn--sm" data-vd="${v.id}">Nonaktifkan</button>` : ""}</div></td></tr>`).join("") || '<tr><td colspan="7" class="muted">Belum ada voucher.</td></tr>'}</tbody></table></div>
      <div class="box" style="margin-bottom:18px"><h3 style="font-size:17px">Banner Promo (tampil di Beranda)</h3>
      <div class="row-2"><div class="field"><label>Judul</label><input class="input" id="b_title"></div><div class="field"><label>Teks tambahan</label><input class="input" id="b_sub"></div></div>
      <div class="row-2"><div class="field"><label>Tautan (https:// atau katalog.html)</label><input class="input" id="b_link"></div><div class="field"><label>Urutan</label><input class="input" type="number" id="b_order" value="0"></div></div>
      <div class="row-2"><div class="field"><label>Mulai</label><input class="input" type="datetime-local" id="b_start"></div><div class="field"><label>Berakhir</label><input class="input" type="datetime-local" id="b_end"></div></div>
      <div class="row-2"><div class="field"><label>Gambar (opsional)</label><input type="file" id="b_img" accept="image/jpeg,image/png,image/webp" style="font-size:12px"></div><div class="field"><label>Aktif</label><select class="input" id="b_act"><option value="1">Ya</option><option value="0">Tidak</option></select></div></div>
      <input type="hidden" id="b_id" value="0"><input type="hidden" id="b_cur" value=""><button class="btn" id="b_save">Simpan Banner</button></div>
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Banner</th><th>Tautan</th><th>Masa tayang</th><th>Status</th><th>Aksi</th></tr></thead><tbody>${bs.map((b) => `<tr><td><b>${esc(b.title)}</b><br><small class="muted">${esc(b.subtitle || "")}</small></td><td>${esc(b.link_url || "-")}</td><td>${b.starts_at ? fmtD(b.starts_at) : "-"} – ${b.ends_at ? fmtD(b.ends_at) : "-"}</td><td>${Number(b.is_active) ? '<span class="pill st-done">Aktif</span>' : '<span class="pill st-cancel">Nonaktif</span>'}</td><td><div class="acts"><button class="btn btn--outline btn--sm" data-be="${b.id}">Ubah</button><button class="btn btn--danger btn--sm" data-bd="${b.id}">Hapus</button></div></td></tr>`).join("") || '<tr><td colspan="5" class="muted">Belum ada banner.</td></tr>'}</tbody></table></div>`;
    $("#v_save").onclick = async () => { try { await post("voucher_save", { id: Number($("#v_id").value), code: $("#v_code").value, description: $("#v_desc").value, type: $("#v_type").value, value: $("#v_val").value, min_purchase: $("#v_min").value, max_discount: $("#v_max").value, quota: $("#v_quota").value, is_active: $("#v_act").value === "1", starts_at: $("#v_start").value, ends_at: $("#v_end").value }); toast("Voucher disimpan"); render(); } catch (err) { toast(err.message, "err"); } };
    $$("[data-ve]").forEach((b) => (b.onclick = () => { const v = vs.find((x) => x.id == b.dataset.ve); $("#v_id").value = v.id; $("#v_code").value = v.code; $("#v_desc").value = v.description || ""; $("#v_type").value = v.type; $("#v_val").value = Number(v.value); $("#v_min").value = Number(v.min_purchase); $("#v_max").value = v.max_discount ?? ""; $("#v_quota").value = v.quota ?? ""; $("#v_act").value = String(Number(v.is_active)); $("#v_start").value = dt(v.starts_at); $("#v_end").value = dt(v.ends_at); window.scrollTo(0, 0); }));
    $$("[data-vd]").forEach((b) => (b.onclick = async () => { if (!confirm("Nonaktifkan voucher ini?")) return; try { await post("voucher_delete", { id: Number(b.dataset.vd) }); toast("Voucher dinonaktifkan"); render(); } catch (err) { toast(err.message, "err"); } }));
    $("#b_save").onclick = async () => {
      try {
        let image = $("#b_cur").value; const f = $("#b_img").files[0]; if (f) image = await uploadImage(f);
        await post("banner_save", { id: Number($("#b_id").value), title: $("#b_title").value, subtitle: $("#b_sub").value, link_url: $("#b_link").value, sort_order: $("#b_order").value, starts_at: $("#b_start").value, ends_at: $("#b_end").value, is_active: $("#b_act").value === "1", image });
        toast("Banner disimpan"); render();
      } catch (err) { toast(err.message, "err"); }
    };
    $$("[data-be]").forEach((b) => (b.onclick = () => { const x = bs.find((y) => y.id == b.dataset.be); $("#b_id").value = x.id; $("#b_title").value = x.title; $("#b_sub").value = x.subtitle || ""; $("#b_link").value = x.link_url || ""; $("#b_order").value = x.sort_order; $("#b_start").value = dt(x.starts_at); $("#b_end").value = dt(x.ends_at); $("#b_act").value = String(Number(x.is_active)); $("#b_cur").value = x.image || ""; window.scrollTo(0, document.body.scrollHeight / 2); }));
    $$("[data-bd]").forEach((b) => (b.onclick = async () => { if (!confirm("Hapus banner ini?")) return; try { await post("banner_delete", { id: Number(b.dataset.bd) }); toast("Banner dihapus"); render(); } catch (err) { toast(err.message, "err"); } }));
  } catch (err) { fail(el, err); }
})();
