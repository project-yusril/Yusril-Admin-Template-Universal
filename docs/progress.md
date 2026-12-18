# Status implementasi dan serah terima

**Snapshot Task 15, 18 Desember 2026.** Irisan Laravel memiliki [lima template aktif](dashboards.md#registri-runtime), Preview baca-saja, halaman awal per akun, editor Custom dengan layout privat, pencarian sumber RAG lokal, dan unggah teks privat dengan riwayat versi terpisah. Ini bukan rilis 1.0.0. [Peta dokumen](README.md) mengarahkan ke kontrak desain; [handoff](handoff.md) memuat reproduksi dan [usulan Task 16](handoff.md#task-16-berikutnya-pemeriksaan-integritas-unggahan-rag).

**Arti status:** `SPEK` = ada kontrak tertulis, belum ada kode aplikasi; `PROTOTIPE` = contoh lokal, bukan endpoint rilis; `TERUJI` hanya boleh diberikan untuk kombinasi fitur/revisi/peran/lingkungan yang ada bukti. Hasil task 1 membuktikan infrastruktur lokal saja, bukan kelulusan checklist rilis Laravel.

| ID | Route/permukaan target | Permission / batas | Sumber data target | Status, bukti yang diperlukan, kekurangan kini |
|---|---|---|---|---|
| BASE | CLI, `/`, `/up`, komponen Livewire | Pemeriksaan lokal tanpa akun; tidak menampilkan data privat | PostgreSQL dev/test dan lockfile | DB lokal, scaffold, provisioning admin dan seed ulang **TERUJI**. AT-12 rilis belum lulus; verifikasi instalasi lengkap, cache konfigurasi, dan siklus worker masih dibutuhkan. |
| AUTH | `/login`, `POST /logout`, `/dashboard`, `/admin/access` | Fortify `web`, `users.all-users.view` untuk akses Admin | users, sessions, roles, audit_logs | Login/logout dan pemisahan izin **TERUJI** (Task 3). MFA, pemulihan sandi, verifikasi email dan pencabutan sesi lain belum diimplementasikan; AT-01 rilis belum lengkap. |
| FIXTURE | `yatu:demo:seed --owner=<ID>` | CLI local/testing dengan flag aktif dan owner yang sudah ada | `demo_*` PostgreSQL | **TERUJI** (Task 4, 10–11): seeding idempoten untuk dokumen privat, toko, Deep Learning dan Akademik sintetis. Digunakan Preview serta widget; bukan upload, checkout, atau pembuatan jadwal. |
| SHELL | `/dashboard/overview`, galeri, Preview | akun login | Blade, Tailwind, Alpine dari Livewire | Kerangka awal **TERUJI** (Task 5). Galeri memiliki panel detail; pencarian global, customizer dan pemilih locale belum tersedia. |
| GAL | `/dashboard/templates` | auth, `dashboards.{slug}.view` + entri aktif | registry dan favorites | **TERUJI** pada 5 kartu (Task 6, 10–12). Pencarian, kategori, sort, grid/list dan favorit per akun lulus. Thumbnail SVG lokal; galeri 12/37, search asinkron dan pagination belum siap. |
| APPLY | `POST /dashboard/templates/{slug}/apply`, `/dashboards/{slug}` | pemilik preferensi + izin target terkini | preferences, audit_logs | **TERUJI** (Task 8): Review/Cancel, perubahan idempoten, penolakan tab basi, audit gagal rollback, login ulang lintas akun dan fallback Overview. API v1 belum tersedia. |
| RAG / LLM | [Rute RAG runtime](dashboards.md#rute-rag-runtime) | `dashboards.rag-llm.view`, `dashboards.rag-llm.upload` untuk unggah/riwayat/pratinjau potongan, dan owner scope server | `demo_documents`, `demo_document_chunks`, `rag_text_uploads` dan disk privat | **TERUJI:** filter nama/status, pencarian keyword top-k, detail sumber siap, unggah teks privat, riwayat versi, dan pratinjau potongan yang belum dapat dicari. 14 halaman, retrieval semantik, chat, stream dan job masih target. |
| SHOP | `/dashboards/ecommerce` | `dashboards.ecommerce.view`; fixture toko bersama yang sintetis | `demo_products`, `demo_orders`, item, pembayaran, refund | Preview **TERUJI**: invoice/refund/stok, omzet, kas, AOV dan unit retur. Checkout/refund tulis belum ada. |
| DL | `/dashboards/deep-learning` | `dashboards.deep-learning.view`; fixture sintetis bersama | `demo_learning_datasets`, `demo_learning_runs`, `demo_learning_epochs` | Preview **TERUJI** (Task 10): `bentuk-v1`, dua run, grafik loss dan tabel epoch, detail checkpoint. Tidak ada training, unduhan model atau telemetri GPU. |
| ACAD | `/dashboards/academic` | `dashboards.academic.view`; fixture jadwal bersama | `demo_academic_classes`, `demo_academic_enrollments` | Preview **TERUJI**: filter semester/prodi, ringkasan dan simulasi bentrok. Belum ada penyimpanan jadwal, izin per semester atau ekspor. |
| CUSTOM | `/dashboards/custom` dan `POST /dashboards/custom/layout` | `dashboards.custom.view`, layout milik akun aktif, izin dashboard sumber widget | `custom_dashboard_layouts` | **TERUJI** (Task 12): editor keyboard, satu layout privat, konflik revisi, impor JSON dan reset. Preview tidak menyimpan perubahan. |
| SHOW / EXT | `/dashboards/{slug}`, `/modules/{module}/{page}` | dashboard & module permission, record policy | registry + tabel domain terkait | Katalog target: 12 Showcase dari total 37 dashboard; 40 grup dan 378 halaman kerja. Registry runtime baru 5 dashboard; route modul kerja belum ada. |
| UI / CFG | `/ui/{group}/{component}`, appearance, motion | akses katalog/playground; preferensi sendiri | komponen produksi, tokens, preferences | SPEK. AT-08/09/10; 193 nama dalam 13 grup, belum ada 193 demo. |
| API / OPS | `/api/v1/*`, health/audit, backup | token ability + permission + owner | API resources, audit, jobs, storage | SPEK. AT-11/13/15; kontrak bukan server; belum ada restore, perf baseline atau deployment. |
| LAND | `/id/`, `/en/` publik kelak | tanpa sesi, hanya data fiktif | HTML lokal, tiga fixture antrean | PROTOTIPE. Buka [ID](preview/index.html) / [EN](preview/en.html). Login Laravel lokal ada, tetapi belum merupakan CTA prototipe atau situs publik dengan SEO/sitemap. |

## Apa yang sudah dan belum diperiksa

- Pemeriksaan sesi dokumentasi: `Get-Location`, `git rev-parse --show-toplevel`, `Get-Command` untuk CLI, `composer --version`, `node --version`, `npm.cmd --version`, `php -r "echo implode(', ', PDO::getAvailableDrivers());"`. Sesi dokumentasi belum terhubung ke database. Hasil koneksi baru dicatat pada task 1 di bawah.
- [Referensi](references.md) mencatat pembacaan tujuh README, keputusan yang dipakai dan yang ditolak. Pustaka eksternal tidak menjadi dependency produksi; konten README bukan audit paket.
- Katalog dashboard/modul/UI dicocokkan dengan daftar masukan; enam fixture domain dan lima event dibedakan dari hasil eksekusi. Manual penerimaan lengkap ada di [testing](testing.md).
- Instalasi, build, migrasi dan uji browser aplikasi dicatat pada Task 2–15 di bawah. Belum ada benchmark performa rilis atau audit WCAG penuh.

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

## Regresi Preview dan Task 10 (2026-12-18)

| Pemeriksaan | Hasil aktual |
|---|---|
| PostgreSQL `127.0.0.1:55432/yatu_test` sebagai `yatu_test_user`, schema `public` | Satu integrator memverifikasi migrasi `2026_12_18_110000_create_demo_learning_tables`, rollback khusus tabel sintetis Task 10, lalu `php artisan migrate --no-interaction` dengan constraint final. Tidak ada reset atau migrasi `yatu_db`. |
| `php artisan test --fail-on-warning --compact` | Regresi sebelum Task 10: **40 tes, 306 assertion**. Suite final: **44 tes, 375 assertion**. Dua akun memiliki hasil dan kutipan RAG yang berbeda; AOV Rp90.000, 1 unit retur, omzet barang Rp90.000, kas bersih Rp109.000; kohor kosong menampilkan tanda pisah untuk AOV. Pembayaran/refund di cutoff tidak ikut laporan. |
| `php vendor/bin/pint --test`, `npm run build`, `python docs/check_contracts.py` | Lulus. Build memuat stylesheet Preview; tidak ada dependency baru. |
| `python -B tests/Browser/dashboard_flow.py` | Chromium headless **158.0.8127.18**, dua akun sintetis, server loopback `8014`. Viewport 320×800, 390×844 dan 1440×900 tanpa overflow horizontal pada keadaan yang diperiksa. Tab/Enter, kontrol 44 px yang diuji, fragmen, sumber panjang, hasil kosong, kembali ke galeri tersaring, dan halaman awal tersimpan lulus. Grafik mempertahankan titik nol sekaligus menghilangkan nilai yang belum tercatat; klik titik dan tautan keyboard membuka `DL-A` epoch 2 (`A-2`, F1 0,80). Tidak tercatat warning/error konsol, HTTP error atau permintaan lain origin. |

Bukti: [galeri tiga kartu](evidence/preview-task-10/gallery-1440x900.png), [filter RAG 320 px](evidence/preview-task-10/rag-filter-320x800.png), [hasil RAG kosong](evidence/preview-task-10/rag-empty-320x800.png), [E-Commerce 320 px](evidence/preview-task-10/ecommerce-320x800.png), [grafik dua run](evidence/preview-task-10/learning-comparison-1440x900.png), dan [checkpoint 320 px](evidence/preview-task-10/learning-checkpoint-320x800.png).

**Batasan:** Deep Learning memakai satu versi dataset dan rentang tiga epoch tetap. Learning rate memakai skala terpisah dari loss. Status gagal `DL-B` adalah fixture, bukan hasil eksekusi job. Tidak ada GPU, artifact model, AI eksternal, atau pembayaran sungguhan. Smoke test hanya mencakup Chromium; audit WCAG, pembaca layar, zoom, browser lain, deployment, dan matriks rilis penuh belum dijalankan.

## Task 11: Preview Akademik (2026-12-18)

Tiga co-worker membagi migrasi/seed, tampilan/thumbnail, dan regresi fitur. Integrator menyambungkan registry, filter, simulasi dan pengujian PostgreSQL. Kartu keempat tampil hanya untuk akun dengan `dashboards.academic.view` ketika entri aktif. Default `2026-Ganjil` / Teknik Informatika menampilkan `TI-A` dan `TI-B`: **2 kelas, 2 mahasiswa aktif unik, 2 dosen, 5 SKS ditawarkan**.

| Pemeriksaan | Hasil aktual |
|---|---|
| `php artisan migrate --no-interaction` dan `migrate:status` | Migrasi `2026_12_18_111500_create_demo_academic_tables` berhasil di `yatu_test` sebagai `yatu_test_user` pada port 55432. Database development tidak dimigrasikan atau direset. |
| `php artisan test --fail-on-warning --compact` | **49 tes, 470 assertion.** Seed berulang stabil. Filter memisahkan semester/prodi. Simulasi mendeteksi bentrok ruang dan dosen secara terpisah maupun sekaligus pada tanggal yang sama, lintas prodi. Batas waktu yang bersentuhan bukan bentrok. Izin, input invalid, keadaan tanpa seed, tidak adanya SQL tulis, dan preferensi awal tetap juga diuji. |
| `php vendor/bin/pint --test`, `npm run build`, `python docs/check_contracts.py` | Lulus; tidak ada dependency baru. |
| `python -B tests/Browser/dashboard_flow.py --academic` | Chromium **158.0.8127.18**, 320×800. Filter, hasil kosong, Tab/Enter, hasil simulasi, umpan balik waktu invalid, dan kembali ke galeri tersaring lulus tanpa overflow horizontal atau error browser. Smoke tanpa flag juga lulus untuk tiga Preview sebelumnya. |

Bukti: [bentrok ruang dan dosen](evidence/preview-task-11/academic-conflicts-320x800.png) dan [slot bersebelahan tanpa bentrok](evidence/preview-task-11/academic-adjacent-320x800.png).

**Batasan:** Fixture bersama terdiri dari empat kelas sintetis. Pemeriksaan hanya menilai jadwal demo yang tersimpan; hasil tanpa bentrok bukan jaminan ketersediaan jadwal nyata. Penyimpanan jadwal, izin per semester, dan ekspor belum tersedia.

## Task 12: Custom Dashboard (2026-12-18)

Empat co-worker menangani migrasi/penyimpanan, katalog widget, editor/thumbnail, dan tes. Integrator menangani rute, izin, validasi, dan verifikasi. Tiga tipe widget demo tersedia sesuai izin sumber: jumlah dokumen RAG akun aktif, omzet barang bersih, dan jumlah kelas Akademik. Preview tidak memiliki form edit. Editor menyediakan tambah, duplikat, pindah, ubah lebar, hapus, impor JSON, dan reset dengan konfirmasi. Simpan layout tidak mengganti halaman awal.

| Pemeriksaan | Hasil aktual |
|---|---|
| Migrasi `2026_12_18_114100_create_custom_dashboard_layouts_table` | Berhasil hanya di `yatu_test` pada port 55432. Satu layout per akun, revisi bertambah saat simpan/reset. |
| `php artisan test --fail-on-warning --compact` | **56 tes, 583 assertion**. Termasuk isolasi akun, izin sumber yang dicabut, data RAG milik akun aktif, Preview tanpa penulisan, validasi impor, reset, dan konflik revisi. |
| Pint, build Vite, pemeriksaan dokumen | Lulus. Tidak ada dependency baru. |
| `python -B tests/Browser/dashboard_flow.py --custom` | Chromium **158.0.8127.18**, editor 320 px. Keyboard, susun widget, simpan, tab basi `409` dengan draf tetap tersedia, impor invalid dan valid, reset, akun kedua, serta kembali ke galeri lulus. Tidak ada error browser yang tidak diharapkan. Smoke untuk empat Preview sebelumnya juga lulus. |

Bukti: [editor 320 px](evidence/preview-task-12/custom-editor-320x800.png) dan [draf tab basi](evidence/preview-task-12/custom-conflict-320x800.png).

**Batasan:** Satu layout per akun, maksimal 12 widget, dan grid berurutan 12/6/1 kolom. Belum ada drag-and-drop, koordinat bebas, riwayat layout, atau API layout rilis. Konflik menawarkan menyalin draf lalu memuat revisi terbaru; tidak melakukan penggabungan otomatis.

## Task 13: Pencarian sumber RAG (2026-12-18)

Tiga co-worker menangani query, tampilan dan tes fitur secara paralel. Integrator menyambungkan rute detail, konteks filter dan smoke test. Pencarian memakai PostgreSQL `simple`, maksimal 20 istilah unik, peringkat `ts_rank` dengan pengurutan stabil saat seri, dan 1–5 hasil (default 3). Hanya potongan pada dokumen `ready` milik akun aktif dan batch demo yang ikut. Detail sumber mengulangi pemeriksaan izin, kepemilikan, batch, status, versi dan ordinal. Fixture `kapan loket buka?` dengan top-k 1 mengembalikan potongan pertama `jadwal.txt`, versi 1, kata 1–5.

| Pemeriksaan | Hasil aktual |
|---|---|
| `php artisan migrate:status --no-interaction` | Semua migrasi terdahulu sudah tercatat di `yatu_test`. Tidak ada migrasi atau dependency baru untuk pencarian. |
| `php artisan test --fail-on-warning --compact` | **62 tes, 677 assertion**. Termasuk pemeringkatan, batas hasil, input tidak valid, isolasi akun, penolakan sumber tidak siap / salah versi, escaping HTML, dan tidak ada penulisan atau perubahan halaman awal. |
| Pint, build Vite, pengecekan dokumentasi | Lulus. |
| `python -B tests/Browser/dashboard_flow.py --rag-sources` | Chromium **158.0.8127.18**, 320×800. Tab/Enter, hasil, buka sumber, pemulihan filter, hasil kosong dan galeri lulus. Tidak ada overflow horizontal atau error browser pada alur tersebut. Smoke lima dashboard sebelumnya juga lulus. |

Bukti: [hasil pencarian](evidence/preview-task-13/rag-search-320x800.png) dan [detail sumber](evidence/preview-task-13/rag-source-320x800.png).

**Batasan pada Task 13:** Pencarian leksikal, bukan embedding; hanya sumber siap milik akun yang diperiksa, terpisah dari filter nama/status untuk daftar dokumen. Didesain untuk fixture sintetis kecil; saat itu belum ada indeks FTS, unggah, indeks asinkron, chat atau jawaban buatan model. Query GET dapat tersimpan dalam riwayat browser; jangan masukkan data sensitif ke demo.

## Task 14: Unggah teks dan pratinjau chunk RAG (2026-12-18)

Tiga co-worker menangani layanan penyimpanan, Blade, dan tes fitur. Satu integrator menyambungkan rute, izin, disk, migrasi dan verifikasi. Form hanya ditautkan dari dashboard RAG aktif bagi akun berizin, bukan dari Preview baca-saja. Server mengambil pemilik dari sesi, menerima `.txt` UTF-8 hingga **4096 byte** inklusif dan menolak berkas kosong, whitespace saja, UTF-8 rusak, atau biner. Setiap unggahan memakai UUID baru dan versi bertambah per nama file persis dalam akun. SHA-256 dan ukuran dihitung dari byte asli (termasuk BOM, bila ada); detail memeriksa ulang keduanya. Tidak ada URL unduh publik atau perubahan pada `yatu-demo-v1`.

| Pemeriksaan | Hasil aktual |
|---|---|
| `php artisan migrate --no-interaction` | Migrasi `2026_12_18_120000_create_rag_text_uploads_table` berhasil hanya di `127.0.0.1:55432/yatu_test`, role `yatu_test_user`, schema `public`. Tidak ada reset atau migrasi database development. |
| `php artisan test --fail-on-warning --compact` | **76 tes, 863 assertion.** Termasuk dua pemilik, penolakan tanpa izin, versi/checksum, batas byte, input invalid tanpa mutasi, kompensasi file yang ditulis parsial, markup literal, dan regresi sumber siap. |
| `php vendor/bin/pint --test`, `npm run build`, `python docs/check_contracts.py` | Lulus, termasuk 199 tautan dan anchor Markdown lokal. Tidak ada dependensi baru. |
| `python -B tests/Browser/dashboard_flow.py --rag-upload` | Chrome Chromium headless **159.0.8154.108**, 320×800, dua akun sintetis di `yatu_test` dan server loopback `8014`. Tab/Enter dan pemilih berkas via Space, penolakan teks kosong, rentang 1–5 / 5–9 / 9–10, isolasi akun, serta pencarian hanya untuk sumber siap lulus. Tidak ada overflow horizontal, permintaan keluar, atau error browser tak terduga. Mode default, `--academic`, `--custom`, dan `--rag-sources` juga lulus. |

Bukti: [form unggah 320 px](evidence/preview-task-14/rag-upload-320x800.png) dan [tiga potongan 320 px, tangkapan halaman penuh](evidence/preview-task-14/rag-chunks-320x800.png); screenshot diperbarui saat regresi navigasi Task 15. Sesudah uji, jumlah unggahan dan akun browser sintetis di `yatu_test` kembali nol; direktori unggahan uji kosong.

**Batasan:** Pratinjau menghitung ulang potongan saat dibuka; unggahan tidak menjadi sumber pencarian dan tidak berstatus antre. Belum ada worker indeks, embedding, retry/cancel, chat, unduh, atau hapus. Kegagalan tulis biasa dikompensasi, tetapi penghentian proses mendadak atau kegagalan penghapusan dapat meninggalkan file yatim karena disk dan database tidak berbagi transaksi. Retensi/rekonsiliasi belum diotomatisasi. Smoke Chromium bukan audit aksesibilitas penuh atau bukti kesiapan produksi.

## Task 15: Riwayat versi unggahan RAG (2026-12-18)

Empat co-worker membagi query/controller, Blade, regresi Pest, dan smoke Chromium. Integrator menyambungkan rute dan terjemahan, memperbarui panduan, serta menjalankan gate uji. `GET /dashboards/rag-llm/uploads` hanya membaca metadata unggahan milik akun aktif yang memiliki kedua izin RAG. Filter `q` maksimal 100 karakter mencari sebagian nama berkas tanpa membedakan kapitalisasi; `%`, `_`, dan backslash diperlakukan literal. Paginasi menampilkan hingga 10 versi, terbaru dahulu dengan urutan stabil saat seri. History tidak membaca file, tidak mengubah record, dan tidak tersedia dari Preview baca-saja. Detail versi tetap memeriksa ulang pemilik, ukuran, dan checksum ketika dibuka.

| Pemeriksaan | Hasil aktual |
|---|---|
| `php artisan migrate:status --no-interaction` | Skema Task 14 sudah ada di `127.0.0.1:55432/yatu_test` sebagai `yatu_test_user`, schema `public`. Task 15 tidak menjalankan migrasi atau reset. |
| `php artisan test --fail-on-warning --compact` | **92 tes, 1059 assertion.** Termasuk 16 kasus tambahan (196 assertion): dua akun, izin, metadata tanpa akses disk, parameter invalid, filter literal, urutan dan paginasi, serta file hilang/berubah dengan ukuran sama ditolak pada detail. |
| `php vendor/bin/pint --test`, `npm run build`, `python docs/check_contracts.py` | Lulus. Tidak ada dependensi baru. |
| Chromium `159.0.8154.108` | `--rag-history` lulus: dua akun, Tab/Enter, filter literal dan resetnya, versi pertama dapat dibuka kembali, akun lain mendapat 404, tidak ada overflow pada 320×800 atau error browser tak terduga. Mode default dan `--rag-upload` juga lulus. |

Bukti: [riwayat versi pada viewport 320 px, tangkapan halaman penuh](evidence/preview-task-15/rag-history-320x800.png). Riwayat metadata tidak menjamin file masih ada; file hilang atau berubah tetap tercantum, tetapi tidak dapat dipratinjau. Filter nama bukan pencarian isi, dan unggahan tetap tidak diindeks. Belum ada pengukuran performa untuk riwayat besar, unduh, atau penghapusan.
