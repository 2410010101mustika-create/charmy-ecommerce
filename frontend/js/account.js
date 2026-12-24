// Profil (+ alamat), Edit Profil, Wishlist - semua dari API untuk akun yang login.
const PAGE = document.body.dataset.page;
const main = $("#main");
const loadingBox = (t = "Memuat...") => `<div class="status status--loading"><div class="spinner"></div><p>${t}</p></div>`;
const errBox = (err) => `<div class="status status--error"><p>Gagal memuat data. ${esc(err.message)}</p><button class="btn" onclick="location.reload()">Coba Lagi</button></div>`;
const addrLine = (a) => `${a.address_line}, ${a.city}, ${a.province}${a.postal_code ? " " + a.postal_code : ""}`;
const fieldErr = (errs, k) => (errs && errs[k] ? `<p class="note" style="color:#b3322f">${esc(errs[k])}</p>` : "");

// ---------- Wishlist ----------
async function renderWishlist() {
  let prods;
  try { prods = await getProducts(); await WL_READY; } catch (err) { main.innerHTML = errBox(err); return; }
  const list = getWishlist().map((id) => productById(prods, id)).filter(Boolean);
  const head = `<h1 class="page__title">Wishlist</h1><p class="page__sub">${list.length ? list.length + " produk tersimpan" : "Belum ada produk tersimpan"}</p>`;
  if (!list.length) { main.innerHTML = head + `<div class="empty"><div class="empty__icon">${ICON.heart}</div><h2>Wishlist kamu masih kosong</h2><p>Simpan produk favoritmu dengan menekan ikon hati.</p><a class="btn" href="katalog.html">Jelajahi Katalog</a></div>`; return; }
  main.innerHTML = head + `<div class="acc-grid">${list.map((p) => `<article class="card" data-id="${esc(p.id)}">
      <div class="card__img"><a href="produk.html?id=${encodeURIComponent(p.id)}" class="card__link"><img src="${esc(imgOf(p))}" alt="${esc(p.name)}" onerror="this.onerror=null;this.src='assets/img/placeholder.svg'"></a><button class="fav on" data-id="${esc(p.id)}" aria-label="Hapus dari wishlist">${ICON.heart}</button></div>
      <h3 class="card__name"><a href="produk.html?id=${encodeURIComponent(p.id)}">${esc(p.name)}</a></h3>
      <div class="card__meta">${ratingHtml(p)}${stockBadge(p)}</div>
      <div class="card__bottom" style="min-height:30px"><span class="price">${rupiah(p.price)}</span></div>
      <div class="wl-actions"><button class="btn btn--pink cart" data-id="${esc(p.id)}">Tambah ke Keranjang</button><button class="icon-del wl-remove" data-id="${esc(p.id)}" aria-label="Hapus">${ICON.trash}</button></div></article>`).join("")}</div>`;
}

// ---------- Profil ----------
async function pageProfil() {
  main.innerHTML = loadingBox();
  let data, orders = [];
  try {
    const [pr, ad, oh] = await Promise.all([apiGet(CONFIG.PROFILE_ENDPOINT), apiGet(CONFIG.ADDRESS_LIST_ENDPOINT), apiGet(CONFIG.ORDER_HISTORY_ENDPOINT)]);
    data = { user: pr.data, addresses: ad.data }; orders = oh.data.slice(0, 3);
  }
  catch (err) { main.innerHTML = errBox(err); return; }
  const u = data.user;
  main.innerHTML = `<div class="acc-head"><div><h1 class="page__title">Profil Saya</h1></div><a class="btn btn--outline btn--sm" href="edit-profil.html">Edit Profil</a></div>
    <div class="profile-grid">
      <div class="box"><h3>Informasi Profil</h3><div class="info-row" style="margin-top:14px"><div><small>Nama lengkap</small><b>${esc(u.name)}</b></div><div><small>Email</small><b>${esc(u.email)}</b></div><div><small>No. WhatsApp</small><b>${esc(u.phone || "-")}</b></div></div></div>
      <div class="box" id="alamat"><div class="acc-head"><h3>Alamat Tersimpan</h3><button class="btn btn--outline btn--sm" id="btnAddr">Tambah Alamat</button></div>
        <div id="addrList">${data.addresses.length ? data.addresses.map((a) => `<div class="addr" style="margin-top:12px"><div><b>${esc(a.label)} ${esc(a.recipient_name)} · ${esc(a.phone)}${Number(a.is_default) ? ' <span class="pill st-done">Utama</span>' : ""}</b>${esc(addrLine(a))}</div>
          <div style="display:flex;gap:8px"><button class="btn btn--outline btn--sm" data-edit="${a.id}">Ubah</button><button class="btn btn--outline btn--sm" data-del="${a.id}" style="color:#b3322f;border-color:#f0c6c6">Hapus</button></div></div>`).join("") : '<p class="muted" style="margin-top:10px">Belum ada alamat tersimpan.</p>'}</div>
        <div id="addrForm"></div></div>
      <div class="box"><div class="acc-head"><h3>Riwayat Pesanan</h3><a class="accent" style="font-weight:700;font-size:13px" href="pesanan.html">Lihat semua</a></div>
        ${orders.length ? orders.map((o) => `<div class="mini-order"><div><b>${esc(o.order_code)}</b><small class="muted">${fmtDate(o.ordered_at)}</small></div><div style="text-align:right">${statusBadge(o.order_status)}<div class="accent" style="font-weight:700;margin-top:4px">${rupiah(o.total_amount)}</div></div></div>`).join("") : '<p class="muted" style="margin-top:10px">Belum ada pesanan.</p>'}</div></div>`;

  const form = (a = {}, errs = null) => `<div class="panel" style="margin-top:16px;padding:22px"><h3 style="font-size:17px">${a.id ? "Ubah Alamat" : "Tambah Alamat"}</h3>
    <div class="row-2"><div class="field"><label>Label</label><input class="input" id="f_label" value="${esc(a.label || "Rumah")}"></div><div class="field"><label>Nama penerima</label><input class="input" id="f_rec" value="${esc(a.recipient_name || u.name)}">${fieldErr(errs, "recipient_name")}</div></div>
    <div class="field"><label>Nomor telepon</label><input class="input" id="f_phone" value="${esc(a.phone || u.phone || "")}">${fieldErr(errs, "phone")}</div>
    <div class="field"><label>Alamat lengkap</label><input class="input" id="f_line" value="${esc(a.address_line || "")}">${fieldErr(errs, "address_line")}</div>
    <div class="row-2"><div class="field"><label>Kota</label><input class="input" id="f_city" value="${esc(a.city || "")}">${fieldErr(errs, "city")}</div><div class="field"><label>Provinsi</label><input class="input" id="f_prov" value="${esc(a.province || "")}">${fieldErr(errs, "province")}</div></div>
    <div class="row-2"><div class="field"><label>Kode pos</label><input class="input" id="f_postal" value="${esc(a.postal_code || "")}">${fieldErr(errs, "postal_code")}</div><div class="field" style="align-self:end"><label><input type="checkbox" id="f_def"${Number(a.is_default) ? " checked" : ""}> Jadikan alamat utama</label></div></div>
    <div class="btn-row" style="margin-top:6px"><button class="btn" id="f_save">Simpan</button><button class="btn btn--outline" id="f_cancel">Batal</button></div></div>`;
  const openForm = (a = {}, errs = null) => {
    $("#addrForm").innerHTML = form(a, errs);
    $("#f_cancel").onclick = () => ($("#addrForm").innerHTML = "");
    $("#f_save").onclick = async () => {
      const body = { id: a.id || 0, label: $("#f_label").value, recipient_name: $("#f_rec").value, phone: $("#f_phone").value, address_line: $("#f_line").value, city: $("#f_city").value, province: $("#f_prov").value, postal_code: $("#f_postal").value, is_default: $("#f_def").checked ? 1 : 0 };
      try { await apiPost(a.id ? CONFIG.ADDRESS_UPDATE_ENDPOINT : CONFIG.ADDRESS_CREATE_ENDPOINT, body); toast("Alamat disimpan"); pageProfil(); }
      catch (err) { if (err.errors) openForm({ ...a, ...body }, err.errors); else toast(err.message, "err"); }
    };
  };
  $("#btnAddr").onclick = () => openForm();
  $$("[data-edit]").forEach((b) => (b.onclick = () => openForm(data.addresses.find((x) => x.id == b.dataset.edit))));
  $$("[data-del]").forEach((b) => (b.onclick = async () => {
    if (!confirm("Hapus alamat ini?")) return;
    try { await apiPost(CONFIG.ADDRESS_DELETE_ENDPOINT, { id: Number(b.dataset.del) }); toast("Alamat dihapus"); pageProfil(); } catch (err) { toast(err.message, "err"); }
  }));
  if (location.hash === "#alamat") openForm();
}

// ---------- Edit profil ----------
async function pageEdit() {
  const u = USER;
  main.innerHTML = `<h1 class="page__title">Edit Profil</h1>
    <div class="box" style="margin-top:22px;max-width:640px">
      <div class="field"><label>Nama lengkap</label><input class="input" id="e_name" value="${esc(u.name)}"><div data-e="name"></div></div>
      <div class="field"><label>Email</label><input class="input" id="e_email" value="${esc(u.email)}"><div data-e="email"></div></div>
      <div class="field"><label>No. WhatsApp</label><input class="input" id="e_phone" value="${esc(u.phone || "")}"><div data-e="phone"></div><p class="note">Pastikan nomor WhatsApp aktif agar kami dapat menghubungimu terkait pesanan.</p></div>
      <p class="note">Ganti kata sandi: gunakan menu "Lupa kata sandi" di halaman login.</p>
      <div class="btn-row"><button class="btn" id="btnSave">Simpan Perubahan</button><a class="btn btn--outline" href="profil.html">Batal</a></div></div>`;
  $("#btnSave").onclick = async () => {
    $$("[data-e]").forEach((e) => (e.innerHTML = ""));
    try {
      await apiPost(CONFIG.PROFILE_ENDPOINT, { name: $("#e_name").value, email: $("#e_email").value, phone: $("#e_phone").value });
      toast("Profil diperbarui"); setTimeout(() => (location.href = "profil.html"), 700);
    } catch (err) {
      if (err.errors) Object.keys(err.errors).forEach((k) => { const el = $(`[data-e="${k}"]`); if (el) el.innerHTML = fieldErr(err.errors, k); });
      else toast(err.message, "err");
    }
  };
}

requireAuth().then(() => {
  if (PAGE === "wishlist") renderWishlist();
  if (PAGE === "profil") pageProfil();
  if (PAGE === "edit-profil") pageEdit();
}).catch(() => {});
