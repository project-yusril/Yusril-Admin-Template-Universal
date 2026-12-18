# Handoff pengembangan YATU

Repositori: [project-yusril/Yusril-Admin-Template-Universal](https://github.com/project-yusril/Yusril-Admin-Template-Universal), branch `main`. Dokumen ini mencakup **Task 14–15**, bukan rilis 1.0.0. Di chat baru, mulai dengan `git status --short --branch` dan `git rev-parse HEAD`. Gunakan SHA dari GitHub sebagai acuan; bila checkout sudah lebih baru atau berisi perubahan lokal, tinjau selisih tanpa reset atau menimpa pekerjaan. Baca [peta dokumentasi](README.md) dan [status teruji](progress.md) sebelum mengubah kode.

## Rujukan implementasi

| Yang dicari | Baca dahulu | File / bukti baseline |
|---|---|---|
| Apa yang bisa dipakai | [Panduan pengguna](user-guide.md), [registri aktif](dashboards.md#registri-runtime) | [Pencarian RAG 320 px](evidence/preview-task-13/rag-search-320x800.png), [editor Custom](evidence/preview-task-12/custom-editor-320x800.png) |
| Galeri, akses dan penyimpanan | [Galeri](gallery.md), [arsitektur](architecture.md), [keamanan](security.md) | `routes/web.php`, `config/dashboards.php`, `app/Http/Controllers/DashboardTemplateController.php`, `app/Modules/Dashboards/` |
| Unggahan dan riwayat RAG | [Rute dan batas](dashboards.md#rute-rag-runtime), [skema](database.md#unggahan-rag-runtime), [penyimpanan](configuration.md#disk-unggahan-rag-runtime) | `RagTextUploadController`, `RagTextUploads`, `RagUploadHistory`, `RagTextUploadTest`, `RagUploadHistoryTest` |
| Fixture dan hitungan | [Alur domain](domain-flows.md), [metrik](metrics.md), [database](database.md) | `app/Modules/Demo/`, `resources/views/admin/dashboard-preview.blade.php`, `database/migrations/` |
| Setup dan verifikasi | [Deployment](deployment.md), [Pengujian](testing.md) | `composer.lock`, `package-lock.json`, `tests/Feature/`, `tests/Browser/dashboard_flow.py`, `docs/check_contracts.py` |
| Sisa rilis | [Kebutuhan](requirements.md), [katalog](dashboards.md), [API target](api.yaml) | 12/37 dashboard, 14 halaman RAG, dan `/api/v1/*` belum menjadi kontrak runtime. |

Jangan samakan `yatu:demo:seed` dengan tindakan checkout/refund atau inferensi. Baseline menyimpan preferensi per akun, memakai owner scope untuk dokumen/chunk, dan menggunakan fixture toko bersama yang sintetis. Prototipe landing ID/EN di `docs/preview` bukan rute publik Laravel.

## Snapshot yang sudah teruji

[Task 10](progress.md#regresi-preview-dan-task-10-2026-12-18) menutup regresi RAG, AOV/unit retur dan CSS, lalu menambah Deep Learning. [Task 11](progress.md#task-11-preview-akademik-2026-12-18) menambah Akademik dengan simulasi baca-saja. [Task 12](progress.md#task-12-custom-dashboard-2026-12-18) menambah editor layout privat. [Task 13](progress.md#task-13-pencarian-sumber-rag-2026-12-18) menambah pencarian kata kunci dan detail sumber berizin. Baseline terbaru setelah Task 15: **92 tes Pest, 1.059 assertion**, dengan bukti Chromium per task. Jangan mengulang scaffold atau fitur ini tanpa regresi yang teridentifikasi.

## Task 14–15: unggah teks dan riwayat privat RAG

Lihat [hasil unggah Task 14](progress.md#task-14-unggah-teks-dan-pratinjau-chunk-rag-2026-12-18), [hasil riwayat Task 15](progress.md#task-15-riwayat-versi-unggahan-rag-2026-12-18), dan [alur RAG](domain-flows.md#1-rag-dari-unggahan-ke-sitasi). Pertahankan pemisahan unggah/riwayat dari Preview baca-saja serta pencarian khusus sumber siap. Batch ini tidak menambahkan indeks, worker, retry/cancel, embedding atau chat. Untuk verifikasi setempat, gunakan `--rag-upload` dan `--rag-history` di `yatu_test`.

Co-worker boleh memegang file terpisah. Tentukan kontrak input/output sebelum membagi pekerjaan; satu integrator memegang file registry/rute dan menjalankan migrasi serta suite PostgreSQL. Jangan menjalankan migrasi paralel pada database yang sama atau mengubah skema/izin global saat hanya menerapkan preferensi dashboard.

## Task 16 berikutnya: pemeriksaan integritas unggahan RAG

**Usulan batch berikutnya, belum tersedia.** Buat perintah Artisan lokal/uji **baca-saja** untuk mendeteksi file yang hilang, ukuran/checksum tidak cocok, dan file UUID yatim. [Skema dan batas konsistensi](database.md#unggahan-rag-runtime) menjelaskan mengapa pengecekan diperlukan sebelum mengerjakan indeks.

1. Verifikasi lingkungan `local`/`testing`, koneksi PostgreSQL, dan root disk aktif sebelum membaca. Gunakan target pengujian `yatu_test` dan disk uji terisolasi. Tolak production; jangan mengubah izin, membuka rute web atau menambah migrasi jika tidak diperlukan.
2. Batasi pemrosesan file dan metadata per batch. Laporkan status dan jumlah; jangan mencetak nama pengguna/berkas, isi teks, path absolut, atau secret. Jangan hapus, memindah, memperbaiki, mengindeks, atau mengirim file ke mana pun. Bedakan temuan dari kesalahan operasional; dokumenkan exit code.
3. Uji fixture sehat, file hilang, ukuran salah, isi berubah dengan ukuran sama, UUID yatim, kegagalan baca, dan guard lingkungan. Pastikan hasil tidak mengubah file/record atau perilaku Preview dan pencarian RAG. Jalankan [gate serah terima](#pemeriksaan-sebelum-serah-terima) dan catat hasil, termasuk batasan pemindaian ketika ada unggahan berjalan.

## Pemeriksaan sebelum serah terima

1. Bila memakai workstation yang sama, jalankan `scripts/yatu-local.ps1` sesuai [runbook](deployment.md). Pada clone baru di mesin lain, instal dari lockfile, buat `.env`/`.env.testing` dari contoh, sediakan kredensial sendiri, dan verifikasi target PostgreSQL dev/test sebelum migrasi. File DPAPI, `.env`, dependencies terpasang, dan cache **tidak ikut Git**.
2. Jalankan `php artisan test --fail-on-warning --compact`, `php vendor/bin/pint --test`, `npm run build`, dan `python docs/check_contracts.py`. Jalankan [smoke test Chromium](testing.md) terhadap server loopback dan database uji. Jangan menjalankan `migrate:fresh` terhadap database pengguna.
3. Catat hasil aktual di [progress](progress.md), sertakan screenshot baru dan keterbatasan. Audit nama/isi file sebelum commit. Jangan commit atau push batch berikutnya tanpa instruksi baru. Lima template teruji tidak sama dengan kelulusan rilis 1.0.0.
