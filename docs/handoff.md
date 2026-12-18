# Handoff pengembangan YATU

Repositori: `project-yusril/Yusril-Admin-Template-Universal`. Baseline ini adalah **irisan pengembangan**, bukan rilis 1.0.0. Di chat baru, cocokkan commit yang diberikan dengan `git rev-parse HEAD`, lihat perubahan lokal, dan baca [progress](progress.md). Jangan mulai ulang scaffold atau menganggap bahwa semua requirement telah selesai.

## Rujukan implementasi

| Yang dicari | Baca dahulu | File / bukti baseline |
|---|---|---|
| Apa yang bisa dipakai | [Panduan pengguna](user-guide.md) | [Galeri desktop](evidence/dashboard-flow/gallery-1440x900.png), [Preview RAG](evidence/dashboard-flow/preview-rag-1440x900.png) |
| Galeri, akses dan penyimpanan | [Galeri](gallery.md), [arsitektur](architecture.md), [keamanan](security.md) | `routes/web.php`, `config/dashboards.php`, `app/Http/Controllers/DashboardTemplateController.php`, `app/Modules/Dashboards/` |
| Fixture dan hitungan | [Alur domain](domain-flows.md), [metrik](metrics.md), [database](database.md) | `app/Modules/Demo/`, `resources/views/admin/dashboard-preview.blade.php`, `database/migrations/` |
| Setup dan verifikasi | [Deployment](deployment.md), [Pengujian](testing.md) | `composer.lock`, `package-lock.json`, `tests/Feature/`, `tests/Browser/dashboard_flow.py`, `docs/check_contracts.py` |
| Sisa rilis | [Kebutuhan](requirements.md), [katalog](dashboards.md), [API target](api.yaml) | 12/37 dashboard, 14 halaman RAG, dan `/api/v1/*` belum menjadi kontrak runtime. |

Jangan samakan `yatu:demo:seed` dengan tindakan checkout/refund atau inferensi. Baseline menyimpan preferensi per akun, memakai owner scope untuk dokumen/chunk, dan menggunakan fixture toko bersama yang sintetis. Prototipe landing ID/EN di `docs/preview` bukan rute publik Laravel.

## Urutan implementasi

1. **Tutup sisa Preview RAG.** Tambahkan filter GET yang tervalidasi (misalnya pencarian nama dokumen dan status allowlist) tanpa mengubah default, konteks Preview, atau tautan kembali. Terapkan owner scope sebelum pencarian, hitungan dan join chunk. Hanya tampilkan chunk dari dokumen `ready` pada versi yang sama. Lulus bila dua akun dengan fixture pembeda tidak saling melihat judul, hasil, jumlah atau potongan, termasuk saat hasil kosong. Ini filter dokumen, bukan retrieval/chat baru.
2. **Lengkapi metrik E-Commerce.** AOV = omzet bersih barang ÷ jumlah pesanan dibayar pada kohor yang sama; pada fixture 1 Juni 2026 Asia/Jakarta nilainya **Rp90.000**. Penyebut nol tampil sebagai tanda pisah, bukan nol. Unit retur dihitung dari kuantitas refund barang kohor yang sama (**1** di fixture), dan dibedakan dari jumlah pesanan maupun uang refund. Pertahankan omzet barang **Rp90.000** dan kas **Rp109.000**. PHP baseline meng-cast rupiah fixture ke integer; jangan memperluasnya ke nominal pecahan tanpa aritmetika exact sesuai [metrik](metrics.md).
3. **Hubungkan dan uji CSS Preview.** `resources/css/components/dashboard-preview.css` tersedia, tetapi belum diimpor. Cocokkan hook/selector dengan Blade sebelum menambahkan import. Periksa fokus Enter/Tab, target kontrol, fragmen, kutipan panjang, kondisi kosong, dan tidak adanya overflow dari 320 px. Tambahkan regresi bahwa Preview tidak mengganti default yang sudah tersimpan; pembukaan dari hasil tersaring tetap mempertahankan konteks.
4. **Setelah regresi hijau, kerjakan Task 10: Deep Learning.** Siapkan satu dataset berversi, dua run sintetis, seri train/validation loss, rentang epoch, dan checkpoint yang dapat dibuka dari run/epoch yang benar. Sediakan ringkasan/tabel alternatif dan bedakan titik hilang dari nol. Tambah izin registry, thumbnail lokal, fixture dan tes sebelum mengaktifkan kartu. Tidak ada klaim training GPU nyata. Ikuti [alur Deep Learning](domain-flows.md) sebelum menambah dashboard lain.

Co-worker boleh memegang file terpisah. Tentukan kontrak input/output sebelum membagi pekerjaan; satu integrator memegang file registry/rute dan menjalankan migrasi serta suite PostgreSQL. Jangan menjalankan migrasi paralel pada database yang sama atau mengubah skema/izin global saat hanya menerapkan preferensi dashboard.

## Pemeriksaan sebelum serah terima

1. Bila memakai workstation yang sama, jalankan `scripts/yatu-local.ps1` sesuai [runbook](deployment.md). Pada clone baru di mesin lain, instal dari lockfile, buat `.env`/`.env.testing` dari contoh, sediakan kredensial sendiri, dan verifikasi target PostgreSQL dev/test sebelum migrasi. File DPAPI, `.env`, dependencies terpasang, dan cache **tidak ikut Git**.
2. Jalankan `php artisan test --fail-on-warning`, `php vendor/bin/pint --test`, `npm run build`, dan `python docs/check_contracts.py`. Jalankan [smoke test Chromium](testing.md) terhadap server loopback dan database uji. Jangan menjalankan `migrate:fresh` terhadap database pengguna.
3. Catat hasil aktual di [progress](progress.md), sertakan screenshot baru dan keterbatasan. Audit nama/isi file sebelum commit. Jangan menulis status “lulus rilis” hanya karena Preview dan pilihan awal sudah berjalan.
