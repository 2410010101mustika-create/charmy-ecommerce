// =====================================================
// app.js  -  Logika halaman: tampil, cari, filter, urut.
// =====================================================

const state = { products: [], category: "all", query: "", sort: "newest" };

const $grid = document.getElementById("productGrid");
const $status = document.getElementById("status");
const $search = document.getElementById("searchInput");
const $headerSearch = document.getElementById("headerSearch");
const $sort = document.getElementById("sortSelect");
const $chips = document.getElementById("categoryChips");
const $info = document.getElementById("resultInfo");
const $infoText = document.getElementById("resultText");
const $clearCat = document.getElementById("clearCategory");
const $more = document.getElementById("moreSection");
const $moreGrid = document.getElementById("moreGrid");

// ---------- Helper ----------
// (rupiah, norm, esc ada di common.js)

// ---------- Tampilan status ----------
function showStatus(type, message, withRetry) {
  $grid.innerHTML = "";
  $info.hidden = true;
  $more.hidden = true;
  $status.hidden = false;
  $status.className = "status status--" + type;
  $status.innerHTML = (type === "loading" ? '<div class="spinner"></div>' : "") +
    "<p>" + esc(message) + "</p>" +
    (withRetry ? '<button class="btn" id="retryBtn">Coba Lagi</button>' : "");
  if (withRetry) document.getElementById("retryBtn").onclick = loadProducts;
}

// (stockBadge, ratingHtml, cardHtml dipindah ke common.js agar dipakai semua halaman)

// ---------- Filter + cari + urut (semua pada data dari API) ----------
function getVisibleProducts() {
  const q = norm(state.query);
  let list = state.products.filter((p) => {
    const okCat = state.category === "all" || norm(p.category) === norm(state.category);
    const okQ = !q || norm(p.name).includes(q) || norm(p.category).includes(q);
    return okCat && okQ;
  });

  const by = {
    "price-asc": (a, b) => a.price - b.price,
    "price-desc": (a, b) => b.price - a.price,
    rating: (a, b) => (b.rating ?? 0) - (a.rating ?? 0),
    name: (a, b) => a.name.localeCompare(b.name, "id"),
    newest: (a, b) => {
      if (a.createdAt && b.createdAt) return new Date(b.createdAt) - new Date(a.createdAt);
      return Number(b.id) - Number(a.id); // cadangan: id terbesar = terbaru
    }
  };
  return list.sort(by[state.sort]);
}

function render() {
  const list = getVisibleProducts();
  const filtering = state.query.trim() || state.category !== "all";

  // Info hasil (sesuai Figma halaman 4)
  $info.hidden = !filtering;
  if (filtering) {
    $infoText.textContent = "Menampilkan " + list.length + " produk" +
      (state.query.trim() ? ' untuk “' + state.query.trim() + '”' : "");
    $clearCat.hidden = state.category === "all";
    // Tampilkan label tombol yang aktif (mis. "Ganci"), bukan nilai kategori di database ("Keychain")
    $clearCat.textContent = "Kategori: " + $chips.querySelector(".chip.active").textContent + " ×";
  }

  if (state.products.length === 0) return showStatus("empty", "Belum ada produk yang tersedia.");
  if (list.length === 0) {
    showStatus("empty", "Produk tidak ditemukan. Coba kata kunci atau kategori lain.");
    $info.hidden = !filtering;
    renderMore(list, filtering);
    return;
  }
  $status.hidden = true;
  $grid.innerHTML = list.map(cardHtml).join("");
  renderMore(list, filtering);
}

// ---------- "Produk Lainnya" (Figma halaman 4) ----------
// Saat pencarian/filter aktif, tampilkan produk lain yang tidak termasuk hasil.
function renderMore(list, filtering) {
  const others = filtering ? state.products.filter((p) => !list.includes(p)).slice(0, 3) : [];
  $more.hidden = others.length === 0;
  $moreGrid.innerHTML = others.map(cardHtml).join("");
}

// ---------- Ambil data ----------
async function loadProducts() {
  showStatus("loading", "Memuat produk...");
  try {
    await WL_READY;
    state.products = await fetchProducts();
    render();
  } catch (err) {
    console.error(err);
    showStatus("error", "Gagal memuat produk. " + err.message, true);
  }
}

// ---------- Event ----------
$search.addEventListener("input", () => {
  state.query = $search.value; $headerSearch.value = $search.value; render();
});
$headerSearch.addEventListener("input", () => {
  state.query = $headerSearch.value; $search.value = $headerSearch.value; render();
});
$sort.addEventListener("change", () => { state.sort = $sort.value; render(); });
$chips.addEventListener("click", (e) => {
  const btn = e.target.closest(".chip");
  if (!btn) return;
  state.category = btn.dataset.category;
  $chips.querySelectorAll(".chip").forEach((c) => c.classList.toggle("active", c === btn));
  render();
});
$clearCat.addEventListener("click", () => {
  state.category = "all";
  $chips.querySelectorAll(".chip").forEach((c) => c.classList.toggle("active", c.dataset.category === "all"));
  render();
});
// (menu HP ditangani common.js)

// Kata kunci dari URL, mis. katalog.html?q=bag
const urlQ = getParam("q");
if (urlQ) { state.query = urlQ; $search.value = urlQ; $headerSearch.value = urlQ; }

loadProducts();
