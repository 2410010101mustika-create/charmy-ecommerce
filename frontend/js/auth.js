// Login / Daftar / Lupa sandi: hanya tampilan (backend asli belum punya endpoint autentikasi).
// Formulir TIDAK mengirim data ke mana pun.
$$(".eye").forEach((b) => b.addEventListener("click", () => { const i = b.parentElement.querySelector("input"); i.type = i.type === "password" ? "text" : "password"; }));
$("#authForm").addEventListener("submit", (e) => {
  e.preventDefault();
  const n = $("#authNote");
  n.classList.remove("flash"); void n.offsetWidth; n.classList.add("flash"); // sorot ulang pesan
});
