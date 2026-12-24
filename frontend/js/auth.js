// Login / Daftar / Lupa sandi / Reset sandi - terhubung ke backend/api/auth/*.php
const PAGE = document.body.dataset.page;
const form = $("#authForm");
const note = $("#authNote");
const nextUrl = () => { const n = getParam("next"); return n && /^[a-z0-9\-]+\.html(\?.*)?$/i.test(n) ? n : "beranda.html"; };
const show = (msg, type = "err") => { note.hidden = false; note.className = "alert" + (type === "ok" ? " alert--ok" : ""); note.innerHTML = msg; };
const val = (id) => $("#" + id).value.trim();
function showFieldErrors(errs) {
  $$("[data-e]").forEach((e) => (e.textContent = ""));
  Object.keys(errs || {}).forEach((k) => { const el = $(`[data-e="${k}"]`); if (el) el.textContent = errs[k]; });
}
$$(".eye").forEach((b) => b.addEventListener("click", () => { const i = b.parentElement.querySelector("input"); i.type = i.type === "password" ? "text" : "password"; }));

// Jika sudah login, tidak perlu melihat halaman login/daftar
AUTH_READY.then((u) => { if (u && (PAGE === "login" || PAGE === "daftar")) location.href = u.role === "admin" ? "admin/dashboard.php" : nextUrl(); });

form.addEventListener("submit", async (e) => {
  e.preventDefault(); note.hidden = true; showFieldErrors({});
  const btn = form.querySelector("button[type=submit]"); btn.disabled = true;
  try {
    if (PAGE === "login") {
      const j = await apiPost(CONFIG.LOGIN_ENDPOINT, { email: val("f_email"), password: $("#f_pass").value, remember: !!($("#f_remember") && $("#f_remember").checked) });
      location.href = j.data.role === "admin" ? "admin/dashboard.php" : nextUrl();
    } else if (PAGE === "daftar") {
      await apiPost(CONFIG.REGISTER_ENDPOINT, { name: val("f_name"), email: val("f_email"), phone: val("f_phone"), password: $("#f_pass").value, password_confirm: $("#f_pass2").value });
      location.href = nextUrl();
    } else if (PAGE === "lupa") {
      const j = await apiPost(CONFIG.FORGOT_ENDPOINT, { email: val("f_email") });
      let html = esc(j.message);
      if (j.dev_reset_link) html += `<br><br><b>Mode lokal (belum ada email):</b> <a class="accent" href="${esc(j.dev_reset_link)}">buka tautan reset</a>`;
      show(html, "ok");
    } else if (PAGE === "reset") {
      await apiPost(CONFIG.RESET_ENDPOINT, { token: getParam("token") || "", password: $("#f_pass").value, password_confirm: $("#f_pass2").value });
      show('Kata sandi berhasil diubah. <a class="accent" href="login.html">Masuk sekarang</a>', "ok");
    }
  } catch (err) {
    showFieldErrors(err.errors);
    show(esc(err.message));
  }
  btn.disabled = false;
});
