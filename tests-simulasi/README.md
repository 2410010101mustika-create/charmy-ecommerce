# Uji simulasi (BUKAN uji PHP/MySQL asli)

`server3.py` adalah server Python tiruan yang meniru kontrak JSON backend; `e2e3.py` (Playwright) menjalankan alur
pelanggan + admin di browser terhadap server tiruan itu. Tujuannya hanya mengecek JavaScript frontend.
Hasil terakhir: 51/51 pemeriksaan lolos. Ini TIDAK membuktikan kode PHP/SQL benar - uji itu harus dijalankan di Laragon
(lihat docs/PENGUJIAN.md).
Jalankan: `python3 server3.py <folder_yang_berisi_frontend> 8203` lalu `python3 e2e3.py`.
