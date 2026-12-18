# Status implementasi dan serah terima

**Baseline 18 Desember 2026.** Proyek tumbuh dari folder dokumentasi menjadi irisan Laravel dengan dua dashboard, Preview baca-saja, dan halaman awal per akun. Ini snapshot pengembangan, bukan rilis 1.0.0. [Peta dokumen](README.md) mengarahkan ke kontrak desain; [handoff](handoff.md) memuat prioritas dan langkah reproduksi untuk chat baru.

**Arti status:** `SPEK` = ada kontrak tertulis, belum ada kode aplikasi; `PROTOTIPE` = contoh lokal, bukan endpoint rilis; `TERUJI` hanya boleh diberikan untuk kombinasi fitur/revisi/peran/lingkungan yang ada bukti. Hasil task 1 membuktikan infrastruktur lokal saja, bukan kelulusan checklist rilis Laravel.

| ID | Route/permukaan target | Permission / batas | Sumber data target | Status, bukti yang diperlukan, kekurangan kini |
|---|---|---|---|---|
| BASE | CLI, `/`, `/up`, komponen Livewire | Pemeriksaan lokal tanpa akun; tidak menampilkan data privat | PostgreSQL dev/test dan lockfile | DB lokal dan scaffold **TERUJI** (Task 1–2). AT-12 rilis belum lulus; masih perlu perintah admin/seed, uji seed idempoten dan verifikasi instalasi lengkap. |
| AUTH | `/login`, `POST /logout`, `/dashboard`, `/admin/access` | Fortify `web`, `users.all-users.view` untuk akses Admin | users, sessions, roles, audit_logs | Login/logout dan pemisahan izin **TERUJI** (Task 3). MFA, pemulihan sandi, verifikasi email dan pencabutan sesi lain belum diimplementasikan; AT-01 rilis belum lengkap. |
| FIXTURE | `yatu:demo:seed --owner=<ID>` | CLI local/testing dengan flag aktif dan owner yang sudah ada | `demo_*` PostgreSQL | **TERUJI** (Task 4): seed idempoten, owner scope, refund dan stok konsisten; dipakai Preview baca-saja. Belum ada aksi tulis domain. |
| SHELL | `/dashboard/overview`, galeri, Preview | akun login | Blade, Tailwind, Alpine dari Livewire | Kerangka awal **TERUJI** (Task 5). Galeri memiliki panel detail; pencarian global, customizer dan pemilih locale belum tersedia. |
| GAL | `/dashboard/templates` | auth, `dashboards.{slug}.view` + entri aktif | registry dan favorites | **TERUJI** pada 2 kartu (Task 6). Pencarian, kategori, sort, grid/list dan favorit per akun lulus. Thumbnail ilustrasi SVG; galeri 12/37, search asinkron dan pagination belum siap. |
| APPLY | `POST /dashboard/templates/{slug}/apply`, `/dashboards/{slug}` | pemilik preferensi + izin target terkini | preferences, audit_logs | **TERUJI** (Task 8): Review/Cancel, perubahan idempoten, penolakan tab basi, audit gagal rollback, login ulang lintas akun dan fallback Overview. API v1 belum tersedia. |
| RAG / LLM | `/dashboards/rag-llm` | `dashboards.rag-llm.view` dan owner scope server | `demo_documents`, `demo_document_chunks` | Preview **TERUJI SEBAGIAN**: Overview dan Documents, isi sumber berizin. Filter belum ada; 14 halaman, top-k, upload, chat, stream dan job masih target. |
| SHOP | `/dashboards/ecommerce` | `dashboards.ecommerce.view`; fixture toko bersama yang sintetis | `demo_products`, `demo_orders`, item, pembayaran, refund | Preview **TERUJI SEBAGIAN**: invoice/refund/stok, omzet dan kas. AOV dan unit retur belum tampil; checkout/refund tulis belum ada. |
| DL | `/dashboards/deep-learning` (target) | `dashboards.deep-learning.view` (target) | dataset, run, metric dan checkpoint demo | **SPEK**, Task 10. Belum terdaftar di galeri. |
| ACAD / CUSTOM | `/dashboards/academic`, `/dashboards/custom` | izin semester/ekspor, owner layout & widget | kelas, enrollment, layouts/widgets | SPEK. AT-06/10; belum ada deteksi bentrok, import atau version conflict. |
| SHOW / EXT | `/dashboards/{slug}`, `/modules/{module}/{page}` | dashboard & module permission, record policy | registry + tabel domain terkait | Katalog target: 12 Showcase dari total 37 dashboard; 40 grup dan 378 halaman kerja. Registry runtime baru 2 dashboard; route modul kerja belum ada. |
| UI / CFG | `/ui/{group}/{component}`, appearance, motion | akses katalog/playground; preferensi sendiri | komponen produksi, tokens, preferences | SPEK. AT-08/09/10; 193 nama dalam 13 grup, belum ada 193 demo. |
| API / OPS | `/api/v1/*`, health/audit, backup | token ability + permission + owner | API resources, audit, jobs, storage | SPEK. AT-11/13/15; kontrak bukan server; belum ada restore, perf baseline atau deployment. |
| LAND | `/id/`, `/en/` publik kelak | tanpa sesi, hanya data fiktif | HTML lokal, tiga fixture antrean | PROTOTIPE. Buka [ID](preview/index.html) / [EN](preview/en.html). Login Laravel lokal ada, tetapi belum merupakan CTA prototipe atau situs publik dengan SEO/sitemap. |

## Apa yang sudah dan belum diperiksa

- Pemeriksaan sesi dokumentasi: `Get-Location`, `git rev-parse --show-toplevel`, `Get-Command` untuk CLI, `composer --version`, `node --version`, `npm.cmd --version`, `php -r "echo implode(', ', PDO::getAvailableDrivers());"`. Sesi dokumentasi belum terhubung ke database. Hasil koneksi baru dicatat pada task 1 di bawah.
- [Referensi](references.md) mencatat pembacaan tujuh README, keputusan yang dipakai dan yang ditolak. Pustaka eksternal tidak menjadi dependency produksi; konten README bukan audit paket.
- Katalog dashboard/modul/UI dicocokkan dengan daftar masukan; enam fixture domain dan lima event dibedakan dari hasil eksekusi. Manual penerimaan lengkap ada di [testing](testing.md).
- Instalasi, build, migrasi dan uji browser aplikasi dicatat pada Task 2–9 di bawah. Belum ada benchmark performa rilis atau audit WCAG penuh.

### Bukti yang tersedia untuk paket dokumentasi

- `python docs/check_contracts.py`: lulus setelah perbaikan string YAML. Memeriksa tautan Markdown lokal, 2 landing, jumlah katalog dan 13 operasi pada 11 path OpenAPI; seluruh `$ref` internal terurai. Ini bukan tes HTTP backend atau sertifikasi OpenAPI penuh.
- Playwright Python + Chromium headless 158.0.8127.18 menjalankan [uji browser lokal](preview/verification.md) dengan H1 final ID/EN. Dua bahasa × empat viewport (320, 390, 768, 1440): lebar scroll sama dengan lebar viewport; tiga record tampil; CTA keyboard menuju `#preview`, tautan kembali menuju `#top`, bahasa berpindah sesuai target. Tidak tercatat warning/error konsol, request gagal atau tujuan eksternal pada sampel ini. Delapan PNG tersedia di [folder bukti](preview/evidence/), misalnya [desktop ID](preview/evidence/id-1440x900.png) dan [ponsel ID](preview/evidence/id-390x844.png). Pengujian memakai file lokal yang disajikan oleh intersep Playwright, bukan pengukuran latensi server. Belum menguji SEO domain publik, browser lain, pembaca layar atau zoom 200%.

## Task 1: PostgreSQL lokal (2026-12-18)

**Lulus untuk workstation ini.** PHP Laragon 8.3.35 dengan `pdo_pgsql` aktif berhasil digunakan bersama Composer 2.8.12. PostgreSQL 14.5 khusus YATU berjalan pada `127.0.0.1:55432`, dengan autentikasi SCRAM dan data di luar repo. Cluster Laragon di port 5432 tidak diubah.

| Bukti | Hasil |
|---|---|
| `php --ini` dan `--ri pdo_pgsql` pada binary Laragon | `pdo_pgsql` aktif; PHP default Herd Lite tidak diubah. |
| `pg_isready` port 5432 dan cek listener; `initdb` + `postgres` untuk 55432 | Cluster baru hanya bind pada `127.0.0.1:55432`; proses yang sudah ada pada 5432 tetap berjalan. `psql` memverifikasi `data_directory` sebelum provisioning. |
| `psql` bootstrap dengan `ON_ERROR_STOP=1` | Dua database dan dua role terbatas dibuat, `CONNECT` untuk PUBLIC dicabut, izin schema diberikan hanya pada role yang sesuai. |
| Probe PHP PDO pada kedua database | Nama DB, role, schema `public`, port dan zona `UTC` sesuai. Masing-masing role bisa membuat tabel dan menulis di DB sendiri dalam transaksi; rollback mengembalikan kedua database kosong. Kedua koneksi lintas role/database ditolak oleh PostgreSQL karena izin `CONNECT`. |
| Composer melalui PHP Laragon; ACL direktori dan file password bootstrap | Composer melaporkan PHP 8.3.35. ACL direktori lokal tidak diwariskan. File password sementara `initdb` sudah tidak ada. |

Tidak ada migrasi Laravel atau paket baru. Versi PostgreSQL yang ditemukan cukup untuk probe lokal tanpa data riil, tetapi patch 14.5 bukan target untuk CI/produksi. Cara menjalankan ulang cluster dan memuat koneksi tanpa mencetak password ada di [runbook](deployment.md#postgresql-lokal-di-workstation-yusril).

## Task 2: Fondasi Laravel (2026-12-18)

Laravel 13.48.0, Livewire 4.4.13, Tailwind 4.3.5 dan Vite 8.4.4 berjalan di workstation lokal. Scaffold resmi diambil ke staging dahulu; `docs/` dan README tidak ditimpa scaffold. Livewire memulai Alpine dari satu bundle tanpa CDN. `/` hanya halaman pemeriksaan fondasi, bukan dashboard atau landing produksi.

| Pemeriksaan | Hasil aktual |
|---|---|
| Composer 2.11.4: `validate --strict`, `install`, `check-platform-reqs`, `audit --locked` | Manifest/lockfile dan runtime sesuai; tidak ada advisory yang dilaporkan. Instalasi diulang ke direktori vendor kosong dengan `--no-scripts --no-plugins`: autoloader tersedia dan hash lockfile tidak berubah. |
| Node 24.24.0 / npm 11.21.3: `npm ci --ignore-scripts --no-fund` dan `npm run build` | Instalasi dan build lulus; npm melaporkan 0 kerentanan. Vite menghasilkan manifest serta CSS/JS lokal. |
| `php artisan migrate --no-interaction` dan `migrate:status` | Tiga migration bawaan sukses pada `127.0.0.1:55432/yatu_db` dan `yatu_test` setelah masing-masing identitas database dan role diverifikasi. Migrasi ulang pada `yatu_test`: tidak ada migration tertunda. Tidak menjalankan seed, reset, atau migrasi di port 5432. |
| `php artisan config:cache`, `route:list --except-vendor`, `config:clear` | Cache berhasil dibuat dan dihapus di direktori privat di luar repo setelah normalisasi drive Windows dan penonaktifan OPcache CLI lokal. Halaman home terdaftar. |
| `php vendor/bin/pint --test` dan `php artisan test --display-warnings --fail-on-warning` | Pint lulus. Pest 3 tes, 10 assertion: render Blade, perubahan state Livewire, PostgreSQL testing. Uji negatif memakai konfigurasi development: Artisan berhenti dengan kode 2 sebelum query fixture. |
| Playwright Python, Chromium 158.0.8127.18 | [Desktop 1440×900](evidence/foundation/foundation-1440x900.png) dan [ponsel 390×844](evidence/foundation/foundation-390x844.png). Tombol fokus via Tab, Enter menampilkan hasil, klik kedua menyembunyikannya; tepat dua POST Livewire berstatus 200 per viewport. Tidak terjadi overflow horizontal, error/warning konsol, atau permintaan eksternal dalam sampel ini. |

## Task 3–5: Login, fixture dan kerangka admin (2026-12-18)

Tiga co-worker mengerjakan form login EN/ID, Blade/CSS shell admin dan fixture RAG/E-Commerce. Integrasi memasang Fortify 1.45.0 dan Spatie Permission 8.6.5, membatasi akses langsung ke `/admin/access`, dan mencatat provisioning melalui `yatu:admin:create`. Tidak dibuat akun development otomatis. Terjemahan form EN/ID tersedia; pemilih bahasa belum tersedia.

| Bukti | Hasil aktual |
|---|---|
| `php artisan migrate --no-interaction` pada DB khusus `yatu_test` dan `yatu_db` | Tabel izin, audit dan fixture demo berhasil dimigrasikan. Cluster port 5432 tidak digunakan; tidak ada data produksi atau reset. |
| `php artisan test --fail-on-warning` | **23 tes, 130 assertion.** Sesi dirotasi saat login, logout membatalkan akses, Viewer mendapat 403 pada URL Admin, throttle membatasi upaya, form menolak input tak valid, dan registrasi publik tidak tersedia. CLI menolak promosi akun yang sudah ada. |
| Integrasi fixture dalam Pest/PostgreSQL | Uji seed dua kali mempertahankan record. Dokumen dan chunk tidak terbaca oleh akun lain pada query owner-scoped. `ORD-1`: tagihan Rp158.500, refund Rp49.500, kas Rp109.000, omzet barang Rp90.000, stok A/B 4/3. |
| `php vendor/bin/pint --test`, `npm run build`, `composer validate --strict`, `composer audit --locked`, `php artisan config:cache` / `config:clear` | Lulus. Audit paket tidak melaporkan advisory saat pemeriksaan. |
| Playwright Python dengan Chromium di server loopback dan DB `yatu_test` | [Login desktop](evidence/auth-shell/login-1440x900.png), [login ponsel](evidence/auth-shell/login-390x844.png), [Overview desktop](evidence/auth-shell/overview-1440x900.png), [Overview ponsel](evidence/auth-shell/overview-390x844.png), [drawer ponsel](evidence/auth-shell/navigation-390x844.png). Admin mendapat HTTP 200 dan Viewer HTTP 403 pada URL yang sama. Drawer: Enter membuka, Escape menutup, fokus kembali. Tidak ada overflow horizontal, page error atau permintaan eksternal pada dua viewport. Akun sintetis sementara dihapus seusai uji. |

## Task 6–9: Dua template, Preview dan halaman awal (2026-12-18)

Galeri dan cakupan tes dibagi dengan co-worker; integrasi mencakup Preview dan transaksi default. Untuk akun yang memiliki izin template dan belum memilih default, login mengarah ke galeri. Desktop membuka detail RAG sementara; ponsel membuka daftar terlebih dahulu. RAG menampilkan dokumen dan potongan sumber berdasarkan pemilik; E-Commerce memakai kohor pembayaran 1 Juni 2026 (Asia/Jakarta), IDR. Kedua dashboard hanya membaca fixture, tanpa jaringan eksternal, upload, AI, bayar, refund atau perubahan stok nyata.

| Pemeriksaan | Hasil aktual |
|---|---|
| `artisan migrate --no-interaction`, `db:seed --class=YatuRolesSeeder` | Tabel preferensi/favorit tersedia pada PostgreSQL `yatu_test` dan `yatu_db`; izin dashboard disinkronkan pada dev. Tidak ada reset, pembuatan akun dev atau perubahan port 5432. |
| `php artisan test --fail-on-warning --compact` | **38 tes, 262 assertion.** Pemeriksaan mencakup filter URL, favorit terisolasi, dokumen milik akun, permission hilang/entri mati, ulang submit, konflik default dan audit rollback pada constraint database yang disimulasikan. |
| `php vendor/bin/pint --test`, `npm run build` | Lulus. Thumbnail lokal memakai SVG ilustratif; tidak ada chart aktif per kartu. |
| `python -B tests/Browser/dashboard_flow.py` dengan Chromium 158.0.8127.18 | Dua akun sintetis pada server loopback `8014` dan database `yatu_test`. Preview, Cancel, Apply, login ulang, fallback awal akun lain, detail ponsel dan pergantian RAG ke E-Commerce lulus. Dokumen RAG masih tersedia sesudah pergantian. Tidak ada warning/error konsol, permintaan eksternal atau overflow horizontal pada sampel. |

Bukti browser: [galeri desktop](evidence/dashboard-flow/gallery-1440x900.png), [detail ponsel](evidence/dashboard-flow/gallery-detail-390x844.png), [Preview RAG](evidence/dashboard-flow/preview-rag-1440x900.png), [Preview E-Commerce](evidence/dashboard-flow/preview-ecommerce-390x844.png). Bukti ini bukan kelulusan E2E seluruh rilis: pencarian memakai submit GET, belum mencakup race debounce/offline, katalog dan halaman RAG belum lengkap, serta matriks viewport dan aksesibilitas rilis masih perlu dijalankan pada data final.

## Berikutnya: tuntaskan Preview, lalu Task 10

Tuntaskan tiga kekurangan dari review co-worker: filter RAG berbasis owner, AOV dan unit retur E-Commerce, serta integrasi stylesheet Preview (file ada, belum terhubung ke layout). Jalankan regresi Task 6–9 sebelum menambah Deep Learning. Daftarkan kartu ketiga hanya setelah fixture dataset, dua run, grafik loss dan detail checkpoint siap. [Handoff](handoff.md#urutan-implementasi) menetapkan urutan, ukuran penerimaan dan perintah.
