// Beranda: "Pilihan Favorit" diambil dari API produk (3 produk terbaru).
(async () => {
  // Banner promo dari admin (tabel banners). Tidak ada banner aktif -> bagian tidak tampil.
  try {
    const b = (await apiGet(CONFIG.BANNERS_ENDPOINT)).data || [];
    const box = $("#promoBanners");
    if (box && b.length) {
      box.hidden = false;
      box.innerHTML = b.map((x) => {
        const inner = `<div class="promo__txt"><b>${esc(x.title)}</b>${x.subtitle ? `<span>${esc(x.subtitle)}</span>` : ""}</div>${x.image ? `<img src="${esc(/^https?:/.test(x.image) ? x.image : x.image)}" alt="">` : ""}`;
        return x.link_url ? `<a class="promo" href="${esc(x.link_url)}">${inner}</a>` : `<div class="promo">${inner}</div>`;
      }).join("");
    }
  } catch (e) { /* banner opsional */ }

  const grid = $("#favGrid");
  try {
    await WL_READY; const list = await getProducts();
    const fav = [...list].sort((a, b) => Number(b.id) - Number(a.id)).slice(0, 3);
    grid.innerHTML = fav.length ? fav.map(cardHtml).join("") : '<p class="muted">Belum ada produk.</p>';
  } catch (err) {
    grid.innerHTML = '<p class="muted">Gagal memuat produk. ' + esc(err.message) + "</p>";
  }
})();
