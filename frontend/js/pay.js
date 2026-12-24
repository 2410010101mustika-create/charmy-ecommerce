// Pembayaran Midtrans Snap (dipakai halaman pesanan-berhasil & pesanan-detail).
// Browser hanya menerima Snap Token + Client Key (publik). Status pembayaran yang sah datang dari
// server Midtrans -> backend (webhook / Status API), BUKAN dari callback JavaScript di bawah.
async function loadSnap(snapJs, clientKey) {
  if (window.snap) return;
  await new Promise((resolve, reject) => {
    const s = document.createElement("script");
    s.src = snapJs; s.setAttribute("data-client-key", clientKey);
    s.onload = resolve; s.onerror = () => reject(new Error("Gagal memuat Midtrans Snap (cek koneksi internet)"));
    document.head.appendChild(s);
  });
}

// Buka popup pembayaran. onDone dipanggil setelah popup ditutup / selesai (untuk memuat ulang status).
async function startPayment(orderId, onDone) {
  const json = await apiPost(CONFIG.PAY_SNAP_ENDPOINT, { order_id: Number(orderId) });
  const { token, client_key, snap_js } = json.data;
  await loadSnap(snap_js, client_key);
  const done = async () => { await syncPayment(orderId); if (onDone) onDone(); };
  window.snap.pay(token, { onSuccess: done, onPending: done, onError: done, onClose: done });
}

// Minta backend memeriksa status ke Midtrans lalu memperbarui database
async function syncPayment(orderId) {
  try { await apiPost(CONFIG.PAY_SYNC_ENDPOINT, { order_id: Number(orderId) }); } catch (e) { /* diabaikan: webhook bisa menyusul */ }
}
