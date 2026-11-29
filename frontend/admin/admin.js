// Panel admin (tampilan). Satu-satunya data nyata: daftar produk dari API produk (hanya baca).
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = (s) => { const d = document.createElement("div"); d.textContent = s ?? ""; return d.innerHTML; };
const rupiah = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");
const catLabel = (n) => (CONFIG.CATEGORY_LABELS && CONFIG.CATEGORY_LABELS[n]) || n || "";
const PAGE = document.body.dataset.page;

async function loadProducts() {
  const res = await fetch("../" + CONFIG.PRODUCTS_ENDPOINT, { headers: { Accept: "application/json" } });
  const json = await res.json();
  if (json.success === false) throw new Error(json.message);
  return json.data.map((p) => ({ ...p, price: Number(p.price), stock: Number(p.stock) }));
}
const imgSrc = (p) => (p.image ? "../" + p.image : "../assets/img/placeholder.svg");
const failBox = (el, err) => { el.className = ""; el.innerHTML = `<div class="status status--error"><p>Gagal memuat produk. ${esc(err.message)}</p></div>`; };

if (PAGE === "login") $("#loginForm").addEventListener("submit", (e) => { e.preventDefault(); const n = $("#note"); n.classList.remove("flash"); void n.offsetWidth; n.classList.add("flash"); });

if (PAGE === "dashboard") loadProducts().then((l) => ($("#cntProducts").textContent = l.length)).catch(() => ($("#cntProducts").textContent = "—"));

if (PAGE === "produk") (async () => {
  const el = $("#prod"); let rows = [], cat = "";
  const draw = () => {
    const q = $("#q").value.trim().toLowerCase();
    const list = rows.filter((p) => (!cat || p.category_name === cat) && (!q || p.name.toLowerCase().includes(q)));
    $("#prodSub").textContent = `${rows.length} produk aktif (hanya baca)`;
    el.innerHTML = `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Nama Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead><tbody>
      ${list.map((p) => `<tr><td><div class="pname"><img src="${esc(imgSrc(p))}" alt="">${esc(p.name)}</div></td><td>${esc(catLabel(p.category_name))}</td><td class="accent" style="font-weight:700">${rupiah(p.price)}</td><td><b>${p.stock} unit</b></td>
      <td><div class="acts"><a class="btn btn--outline btn--sm" href="produk-form.html?id=${p.id}">Lihat</a><button class="btn btn--danger btn--sm" disabled title="Backend belum punya API hapus produk">Hapus</button></div></td></tr>`).join("") || '<tr><td colspan="5" class="muted">Tidak ada produk.</td></tr>'}</tbody></table></div>
      <p class="muted" style="font-size:12px;margin-top:10px">Menampilkan ${list.length} dari ${rows.length} produk</p>`;
  };
  try {
    rows = await loadProducts(); el.className = "";
    const names = [...new Set(rows.map((p) => p.category_name))];
    $("#catChips").innerHTML = `<button class="chip active" data-c="">Semua</button>` + names.map((n) => `<button class="chip" data-c="${esc(n)}">${esc(catLabel(n))}</button>`).join("");
    $("#catChips").addEventListener("click", (e) => { const c = e.target.closest(".chip"); if (!c) return; cat = c.dataset.c; $$("#catChips .chip").forEach((x) => x.classList.toggle("active", x === c)); draw(); });
    $("#q").addEventListener("input", draw); draw();
  } catch (err) { failBox(el, err); }
})();

if (PAGE === "produk-form") (async () => {
  const id = new URLSearchParams(location.search).get("id"); if (!id) return;
  try {
    const p = (await loadProducts()).find((x) => String(x.id) === id);
    if (!p) { $("#pfSub").textContent = "Produk tidak ditemukan (atau tidak aktif)"; return; }
    $("#pfTitle").textContent = "Detail Produk (hanya baca)"; $("#pfSub").textContent = p.name;
    $("#f_name").value = p.name; $("#f_cat").value = catLabel(p.category_name); $("#f_price").value = rupiah(p.price); $("#f_stock").value = p.stock; $("#f_status").value = p.status; $("#f_desc").value = p.description || "";
    if (p.image) $("#preview").innerHTML = `<img src="${esc(imgSrc(p))}" alt="">`;
  } catch (err) { $("#pfSub").textContent = "Gagal memuat produk: " + err.message; }
})();

if (PAGE === "stok") (async () => {
  const el = $("#stk");
  try {
    const rows = await loadProducts(); el.className = "";
    const total = rows.reduce((a, p) => a + p.stock, 0);
    el.innerHTML = `<div class="stats" style="grid-template-columns:repeat(3,1fr)"><div class="stat hi"><small>Total stok</small><b>${total} unit</b><span>${rows.length} produk aktif</span></div><div class="stat"><small>Stok aman</small><b>—</b><span>Batas minimum tidak ada di API</span></div><div class="stat"><small>Stok menipis</small><b>—</b><span>Batas minimum tidak ada di API</span></div></div>
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Produk</th><th>Kategori</th><th>Stok Saat Ini</th><th>Batas Minimum</th><th>Aksi</th></tr></thead><tbody>
      ${rows.map((p) => `<tr><td><div class="pname"><img src="${esc(imgSrc(p))}" alt="">${esc(p.name)}</div></td><td>${esc(catLabel(p.category_name))}</td><td><b>${p.stock} unit</b></td><td class="muted">Tidak tersedia</td><td><button class="btn btn--pink btn--sm" disabled title="Backend belum punya API ubah stok">Perbarui Stok</button></td></tr>`).join("")}</tbody></table></div>`;
  } catch (err) { failBox(el, err); }
})();
