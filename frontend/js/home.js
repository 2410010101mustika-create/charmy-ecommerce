// Beranda: "Pilihan Favorit" diambil dari API produk (3 produk terbaru).
(async () => {
  const grid = $("#favGrid");
  try {
    const list = await getProducts();
    const fav = [...list].sort((a, b) => Number(b.id) - Number(a.id)).slice(0, 3);
    grid.innerHTML = fav.length ? fav.map(cardHtml).join("") : '<p class="muted">Belum ada produk.</p>';
  } catch (err) {
    grid.innerHTML = '<p class="muted">Gagal memuat produk. ' + esc(err.message) + "</p>";
  }
})();
