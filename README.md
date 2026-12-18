# Yusril Admin Template Universal (YATU)

Spesifikasi produk dan panduan pembangunan template admin Laravel milik Yusril. Target rilis **1.0.0**, web responsif, antarmuka Inggris dan Indonesia. Slogan: *One Template, Unlimited Possibilities*.

**Snapshot Task 15, 18 Desember 2026 (bukan rilis 1.0.0):** login/logout, akses Admin/Viewer, galeri lima dashboard (RAG / LLM, E-Commerce, Deep Learning, Akademik dan Custom), Preview baca-saja, favorit, serta halaman awal per akun sudah tersedia. Editor Custom menyimpan layout widget privat. RAG menyediakan pencarian sumber demo `ready` dan alur terpisah untuk [unggah teks privat dan riwayat versi](docs/user-guide.md#unggah-dan-buka-kembali-versi-rag); unggahan baru tidak masuk pencarian. Tidak ada kredensial bawaan. [Status dan bukti](docs/progress.md) membedakan fitur teruji dari target rilis.

| Saya ingin… | Mulai dari |
|---|---|
| Memahami apa yang dipesan dan memutuskan prioritas | [Kebutuhan produk](docs/requirements.md) |
| Menelusuri seluruh dokumen | [Peta dokumentasi](docs/README.md) |
| Memahami alur sebagai pengguna | [Panduan dashboard dan RAG](docs/user-guide.md) |
| Merancang layar referensi atau situs publik | [Galeri](docs/gallery.md) · [Landing page](docs/landing-page.md) |
| Mulai mengimplementasikan | [Status dan bukti](docs/progress.md) · [Arsitektur](docs/architecture.md) |
| Melanjutkan dari clone atau chat baru | [Handoff pengembangan](docs/handoff.md) · [Task 16](docs/handoff.md#task-16-berikutnya-pemeriksaan-integritas-unggahan-rag) |
| Menyiapkan lingkungan dan menilai kelayakan rilis | [Runbook](docs/deployment.md) · [Uji penerimaan](docs/testing.md) |

Uji penentu: A memilih RAG / LLM, masuk kembali ke dashboard itu, lalu berganti ke E-Commerce. B tetap memakai dashboard pilihannya; dokumen RAG, stok, peran, modul global dan layanan eksternal tidak berubah karena pergantian tersebut.

## Jalankan di workstation Yusril

Jika cluster PostgreSQL khusus YATU aktif, jalankan dari root proyek di PowerShell. Untuk instalasi atau upgrade, verifikasi target, jalankan migrasi dan sinkronkan izin sesuai [runbook](docs/deployment.md) sebelum mulai. Migrasi Task 14 hanya diuji di `yatu_test`; Task 15 tidak menambah migrasi. Buat akun bila belum ada, lalu jalankan server dan buka `http://127.0.0.1:8000/login`. Bila server YATU sudah aktif, tidak perlu menyalakan server kedua.

```powershell
& .\scripts\yatu-local.ps1 development { & $Php artisan yatu:admin:create }
& .\scripts\yatu-local.ps1 development { & $Php artisan serve --host=127.0.0.1 --port=8000 --no-reload }
```

Setelah login, buka **Dashboard Templates → RAG / LLM → Preview** untuk data sintetis; isi fixture lewat [runbook](docs/deployment.md#buat-akun-dan-isi-fixture-lokal) bila perlu. Untuk membuka dashboard biasa, gunakan **Use Template → Apply** atau buka `/dashboards/rag-llm` langsung. Jika akun punya izin unggah, pilih **Upload RAG text** atau **Upload history**. [Landing statis ID](docs/preview/index.html) dan [EN](docs/preview/en.html) tetap bisa dibuka tanpa instalasi.
