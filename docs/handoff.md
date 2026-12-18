# Handoff pengembangan YATU

Repositori: [project-yusril/Yusril-Admin-Template-Universal](https://github.com/project-yusril/Yusril-Admin-Template-Universal), branch `main`. Dokumen ini menyertai **snapshot Task 13**, bukan rilis 1.0.0. Di chat baru, mulai dengan `git status --short --branch` dan `git rev-parse HEAD`. Gunakan SHA dari GitHub sebagai acuan; bila checkout sudah lebih baru atau berisi perubahan lokal, tinjau selisih tanpa reset atau menimpa pekerjaan. Baca [peta dokumentasi](README.md) dan [status teruji](progress.md) sebelum mengubah kode.

## Rujukan implementasi

| Yang dicari | Baca dahulu | File / bukti baseline |
|---|---|---|
| Apa yang bisa dipakai | [Panduan pengguna](user-guide.md), [registri aktif](dashboards.md#registri-runtime) | [Pencarian RAG 320 px](evidence/preview-task-13/rag-search-320x800.png), [editor Custom](evidence/preview-task-12/custom-editor-320x800.png) |
| Galeri, akses dan penyimpanan | [Galeri](gallery.md), [arsitektur](architecture.md), [keamanan](security.md) | `routes/web.php`, `config/dashboards.php`, `app/Http/Controllers/DashboardTemplateController.php`, `app/Modules/Dashboards/` |
| Fixture dan hitungan | [Alur domain](domain-flows.md), [metrik](metrics.md), [database](database.md) | `app/Modules/Demo/`, `resources/views/admin/dashboard-preview.blade.php`, `database/migrations/` |
| Setup dan verifikasi | [Deployment](deployment.md), [Pengujian](testing.md) | `composer.lock`, `package-lock.json`, `tests/Feature/`, `tests/Browser/dashboard_flow.py`, `docs/check_contracts.py` |
| Sisa rilis | [Kebutuhan](requirements.md), [katalog](dashboards.md), [API target](api.yaml) | 12/37 dashboard, 14 halaman RAG, dan `/api/v1/*` belum menjadi kontrak runtime. |

Jangan samakan `yatu:demo:seed` dengan tindakan checkout/refund atau inferensi. Baseline menyimpan preferensi per akun, memakai owner scope untuk dokumen/chunk, dan menggunakan fixture toko bersama yang sintetis. Prototipe landing ID/EN di `docs/preview` bukan rute publik Laravel.

## Snapshot yang sudah teruji

[Task 10](progress.md#regresi-preview-dan-task-10-2026-12-18) menutup regresi RAG, AOV/unit retur dan CSS, lalu menambah Deep Learning. [Task 11](progress.md#task-11-preview-akademik-2026-12-18) menambah Akademik dengan simulasi baca-saja. [Task 12](progress.md#task-12-custom-dashboard-2026-12-18) menambah editor layout privat. [Task 13](progress.md#task-13-pencarian-sumber-rag-2026-12-18) menambah pencarian kata kunci dan detail sumber berizin. Hasil pembanding: **62 tes Pest, 677 assertion**, dengan bukti Chromium yang ditautkan per task. Jangan mengulang pekerjaan ini tanpa regresi yang teridentifikasi.

## Task 14 berikutnya: unggah teks dan pratinjau chunk RAG

1. Mulai dari fase unggah pada [alur RAG](domain-flows.md#1-rag-dari-unggahan-ke-sitasi). Tetapkan aksi unggah lokal untuk akun berizin, dengan owner dari sesi dan kontrol mutasi eksplisit. Jangan menambahkan aksi tulis ke Preview baca-saja.
2. Terima hanya `.txt` UTF-8, dengan batas ukuran byte yang terdokumentasi, penolakan input kosong/biner, dan penyimpanan privat. Simpan metadata versi/checksum; jangan menimpa fixture `yatu-demo-v1`, membuka URL file publik, atau mencampurkan hasil antar akun.
3. Tampilkan pratinjau potongan dengan ukuran 5 kata, overlap 1 kata, dan rentang 1–5, 5–9, 9–10 pada fixture penerimaan. Jangan tampilkan nomor halaman rekaan. Bedakan pratinjau dari indeks siap; jangan mengubah pencarian Task 13 agar membaca dokumen belum siap. Jangan mengklaim ada job worker sebelum benar-benar terhubung. Retry, cancel, chat dan embedding bukan bagian irisan ini.
4. Uji dua akun, file invalid, versi/checksum, tidak adanya mutasi parsial, dan teks yang di-escape. Uji alur keyboard dan 320 px. Catat cakupan nyata di [progress](progress.md) dan sisakan migrasi hanya untuk target uji yang diverifikasi selama pengembangan.

Co-worker boleh memegang file terpisah. Tentukan kontrak input/output sebelum membagi pekerjaan; satu integrator memegang file registry/rute dan menjalankan migrasi serta suite PostgreSQL. Jangan menjalankan migrasi paralel pada database yang sama atau mengubah skema/izin global saat hanya menerapkan preferensi dashboard.

## Pemeriksaan sebelum serah terima

1. Bila memakai workstation yang sama, jalankan `scripts/yatu-local.ps1` sesuai [runbook](deployment.md). Pada clone baru di mesin lain, instal dari lockfile, buat `.env`/`.env.testing` dari contoh, sediakan kredensial sendiri, dan verifikasi target PostgreSQL dev/test sebelum migrasi. File DPAPI, `.env`, dependencies terpasang, dan cache **tidak ikut Git**.
2. Jalankan `php artisan test --fail-on-warning --compact`, `php vendor/bin/pint --test`, `npm run build`, dan `python docs/check_contracts.py`. Jalankan [smoke test Chromium](testing.md) terhadap server loopback dan database uji. Jangan menjalankan `migrate:fresh` terhadap database pengguna.
3. Catat hasil aktual di [progress](progress.md), sertakan screenshot baru dan keterbatasan. Audit nama/isi file sebelum commit. Jangan commit atau push batch berikutnya tanpa instruksi baru. Lima template teruji tidak sama dengan kelulusan rilis 1.0.0.
