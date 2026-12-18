# Runbook lingkungan, deployment dan pemulihan

**Status:** fondasi Laravel, database lokal, sesi login, galeri lima template dengan Preview baca-saja, dan alur RAG lokal sudah diuji pada workstation Windows Yusril. Migrasi Task 10–12 dan Task 14 diuji hanya di `yatu_test`; Task 13 dan 15 tidak menambah migrasi. Compose dan deployment produksi belum tersedia. Untuk preview publik, buka [landing statis](preview/index.html).

## Matriks kompatibilitas dan preflight

| Komponen | Hasil audit workspace 2026-12-18 | Gate sebelum memilih/pin versi |
|---|---|---|
| PHP CLI / Composer | PHP Laragon 8.3.35 dan Composer portabel 2.11.4. Herd Lite 8.5.12 tetap default pada PATH. | Gunakan runtime proyek yang memuat `pdo_pgsql`; `composer check-platform-reqs` lulus. Cek juga PHP web/worker pada lingkungan baru. |
| PDO | PHP Laragon memuat `pdo_pgsql`; PHP Herd Lite yang ada pada PATH tidak memuatnya. | Panggil binary yang sama secara eksplisit untuk Composer/Artisan/worker. Bila berganti runtime, periksa ulang `php --ini` dan `php --ri pdo_pgsql`; jangan menyalin DLL lintas versi PHP atau mengganti DB ke SQLite. |
| Node/npm | Node 24.24.0 LTS portabel dan npm 11.21.3; Node global tidak berubah. | `engines` dan `.npmrc` menolak major lain; `npm ci` memakai lockfile dan menonaktifkan install scripts pihak ketiga. |
| PostgreSQL / Docker | PostgreSQL Laragon 14.5 ditemukan di luar PATH; cluster YATU terpisah dilayani pada port 55432, bukan 5432. Docker tidak ditemukan pada PATH. | 14.5 hanya untuk provisioning awal di loopback dengan data sintetis. Gunakan minor terbaru dari major yang masih didukung untuk fondasi berkelanjutan/CI; jangan gunakan 14.5 untuk data riil atau produksi. |
| Paket backend/frontend | Laravel 13.48.0, Livewire 4.4.13, Fortify 1.45.0, Spatie Permission 8.6.5, Pest 4.7.8, Pint 1.33.0, Tailwind 4.3.5, Vite 8.4.4 dan `laravel-vite-plugin` 3.2.1. | Gunakan rujukan [Fortify 13](https://github.com/laravel/docs/blob/13.x/fortify.md), [bundling Livewire](https://livewire.laravel.com/docs/4.x/installation#manually-bundling-livewire-and-alpine) dan [Tailwind dengan Vite](https://tailwindcss.com/docs/installation/using-vite). Sanctum belum dipasang. |

Simpan `composer.lock` dan `package-lock.json`; production menginstal dari lockfile, tidak melakukan major upgrade saat deploy. Periksa `composer check-platform-reqs`, `php -m`, `node --version`, `npm --version`, `psql --version`, route registry dan build chart/ikon sebelum mengunci matriks. Jangan memasang skill pihak ketiga sebagai runtime dependency.

## PostgreSQL lokal di workstation Yusril

| Lingkungan | Host dan port | Database | Role | Schema / waktu sesi |
|---|---|---|---|---|
| Development | `127.0.0.1:55432` | `yatu_db` | `yatu_user` | `public` / UTC |
| Testing | `127.0.0.1:55432` | `yatu_test` | `yatu_test_user` | `public` / UTC |

Cluster memakai direktori `%LOCALAPPDATA%\YATU\pgdata`, di luar repo dan OneDrive. Hanya dengarkan pada loopback. Autentikasi SCRAM; role aplikasi hanya dapat terhubung dan membuat objek di schema database masing-masing, bukan membuat role/database atau menyentuh database sebelah. Admin bootstrap `yatu_local_admin` **bukan** user aplikasi. Password lokal berada di file `*.credential.xml` terenkripsi DPAPI, terikat akun Windows dan mesin asal, dalam direktori dengan ACL privat. DPAPI ini khusus workstation, bukan mekanisme penyimpanan secret CI/production.

Server yang dijalankan dari sesi Kilo dapat berhenti saat sesi ditutup. Data tetap ada. Jika `pg_isready` pada **55432** melaporkan tidak ada respons, jalankan `postgres.exe` di terminal tersendiri; **jangan jalankan `initdb` lagi**. Gunakan terminal kedua untuk PHP dan cek kesiapan. Konfirmasi cluster sasaran sebelum menghentikan proses.

```powershell
$PgBin = 'C:\laragon\bin\postgresql\postgresql-14.5-1\bin'
$YatuLocal = Join-Path $env:LOCALAPPDATA 'YATU'
& "$PgBin\pg_isready.exe" -h 127.0.0.1 -p 55432 -t 3

# Jalankan hanya bila cluster YATU belum berjalan (terminal terpisah).
& "$PgBin\postgres.exe" -D (Join-Path $YatuLocal 'pgdata') -h 127.0.0.1 -p 55432 -c timezone=UTC -c log_timezone=UTC

# Untuk shutdown teratur, dari terminal lain dengan variabel yang sama.
& "$PgBin\pg_ctl.exe" -D (Join-Path $YatuLocal 'pgdata') stop -m fast -w
```

Pada workstation ini, gunakan `scripts/yatu-local.ps1` dari root proyek. Pilih target secara eksplisit. Skrip memuat kredensial DPAPI ke proses saja, memisahkan file config cache dev/test di `%LOCALAPPDATA%\YATU`, menonaktifkan OPcache CLI lokal untuk mencegah pembacaan kode usang, dan memulihkan environment setelah command selesai. Jangan menjalankan `key:generate` dengan wrapper lokal: kunci dev sudah tersedia via DPAPI, dan kunci testing dibuat sementara oleh wrapper. Runner CI tidak mengandalkan DPAPI lokal.

Wrapper memisahkan [disk unggahan](configuration.md#disk-unggahan-rag-runtime) per target di `%LOCALAPPDATA%\YATU`, di luar OneDrive. Jangan memakai root dev sebagai root test. Untuk upgrade, jalankan migrasi dan seeder role pada target yang telah disetujui; hanya Admin menerima izin unggah baru secara default. Untuk memverifikasi tanpa mengubah development, gunakan `testing` dan smoke `--rag-upload` serta `--rag-history` sesuai [panduan tes](testing.md).

```powershell
& .\scripts\yatu-local.ps1 development { & $Php $Composer install }
& .\scripts\yatu-local.ps1 development { npm.cmd ci }
& .\scripts\yatu-local.ps1 development { npm.cmd run build }
& .\scripts\yatu-local.ps1 testing { & $Php artisan migrate --no-interaction }
& .\scripts\yatu-local.ps1 testing { & $Php artisan test }
& .\scripts\yatu-local.ps1 development { & $Php artisan serve --host=127.0.0.1 --port=8000 --no-reload }
```

## Inisialisasi pada mesin lain

1. Pastikan direktori adalah clone yang benar, tidak ada perubahan pengguna yang tertimpa. Sediakan **database kosong khusus YATU** dan role terbatas untuk dev; database dan role lain untuk test. DBA membuat schema/privilege secara eksplisit, bukan menjalankan migrasi sebagai superuser PostgreSQL. Konfirmasi target sebelum setiap migrasi.
2. Salin `.env.example` menjadi `.env` dan `.env.testing.example` menjadi `.env.testing` **hanya bila belum ada**. Isi koneksi secara lokal, bukan di Git; untuk folder sinkronisasi, injeksikan secret melalui environment dan letakkan config cache di luar folder sinkronisasi. PostgreSQL memakai schema `public` dan sesi UTC secara default. Uji `SELECT current_database(), current_user, current_schema()` sebelum migrasi. Runner memerlukan `yatu_test` dan `yatu_test_user`, tanpa `DB_URL` atau cache konfigurasi.
3. Dari root aplikasi jalankan urutan berikut satu per satu. Jika PowerShell memblokir shim npm, gunakan `npm.cmd`. `php artisan key:generate` **hanya untuk instalasi baru jika `APP_KEY` kosong**; jangan menimpa key yang sedang dipakai.

```sh
composer install
npm ci
# Jalankan hanya jika APP_KEY belum tersedia:
php artisan key:generate
php artisan migrate
php artisan route:list
php artisan config:cache
php artisan config:clear
php vendor/bin/pint --test
npm run build
php artisan test
```

Jika `APP_KEY` pada `.env.testing` masih kosong, buat kunci terpisah dengan `php artisan key:generate --env=testing` pada mesin yang tidak memakai wrapper lokal. Bersihkan override `DB_*` development sebelum menjalankan tes dengan `.env.testing`. Siapkan skema DB test terpisah melalui `php artisan migrate --env=testing` setelah target diverifikasi. `npm run lint` dan `npm run test:e2e` adalah tahap selanjutnya; E2E kelak wajib memakai server dan database uji terisolasi.

### Buat akun dan isi fixture lokal

1. Jalankan `php artisan yatu:admin:create` di terminal interaktif pada target yang sudah dimigrasikan. Di workstation Yusril gunakan wrapper `development` seperti pada [README](../README.md). Masukkan nama, email, sandi dan konfirmasi. Sistem tidak mempromosikan akun yang sudah ada, tidak mencetak sandi, dan mencatat pemberian role Admin tanpa data sensitif. Simpan ID akun dari hasil perintah bila ingin mengisi fixture.
2. Opsional: setelah memilih akun pemilik, isi database development dengan `& .\scripts\yatu-local.ps1 development { $env:YATU_DEMO_SEED_ENABLED = 'true'; try { & $Php artisan yatu:demo:seed --owner=<ID-AKUN> } finally { Remove-Item Env:YATU_DEMO_SEED_ENABLED -ErrorAction SilentlyContinue } }`. Ganti `<ID-AKUN>` dengan ID numerik. Pada mesin lain terapkan flag hanya pada proses lokal (contoh POSIX: `YATU_DEMO_SEED_ENABLED=true php artisan yatu:demo:seed --owner=123`). Jangan cache konfigurasi dengan flag aktif. Seed tidak membuat akun, tidak mengganti autentikasi/role dan tidak memanggil layanan eksternal. Flag mati secara default dan perintah menolak production.
3. Buka `/login`; setelah masuk workspace, `/admin/access` hanya dapat dibuka oleh akun dengan `users.all-users.view`. Ini pemeriksaan izin, bukan pengelolaan pengguna. Logout tersedia sebagai submit POST pada header.

Untuk upgrade instalasi lokal yang sudah memiliki role, jalankan migrasi biasa dan ulangi `php artisan db:seed --class=YatuRolesSeeder` pada database development yang sudah diverifikasi. Seeder memberi Admin/Viewer izin melihat lima template dan memberi Admin izin unggah RAG, tanpa membuat akun atau mencabut izin yang diberikan terpisah. Untuk mengisi fixture Deep Learning, Akademik dan sumber widget Custom, jalankan ulang seed demo dengan owner yang sudah ada menggunakan prosedur di atas. Jangan gunakan ini sebagai prosedur produksi bila perubahan izin belum disetujui.

### Menjalankan layanan di Windows atau Linux

Jalankan tiap perintah di terminal sendiri dari root aplikasi; Ctrl+C untuk menghentikan proses lokal. Vite hanya diperlukan selama development (alternatif build statis dengan manifest). Gunakan loopback dan jangan menonaktifkan pemeriksaan host untuk mempermudah akses publik.

| Terminal | Perintah target | Pemeriksaan sehat |
|---|---|---|
| Web | `php artisan serve --host=127.0.0.1 --port=8000` | `/` menampilkan halaman fondasi Laravel, bukan landing rilis. Rute privat tanpa sesi menuju `/login`. Bukan server produksi. |
| Aset | `npm run dev -- --host 127.0.0.1` | Aset lokal termuat, tidak ada CDN/fallback eksternal. |
| Worker (target) | `php artisan queue:work --tries=3 --timeout=60` | Setelah job tersedia: status queued → processing → ready/failed; timeout harus **lebih pendek** dari `retry_after` dengan margin terminasi. |
| Scheduler (target) | `php artisan schedule:work` | Setelah jadwal tersedia: setiap tugas dieksekusi sekali; di produksi gunakan satu scheduler/leader yang ditetapkan. |

**Opsi Docker Compose (rancangan, manifest belum ada).** Sediakan services `web` (PHP + `pdo_pgsql`), `db` (PostgreSQL dengan named volume), `worker`, `scheduler`, dan profile `assets`; image/version dipin. Internal `DB_HOST=db`; publish hanya port web loopback untuk dev. Healthcheck `pg_isready` dan readiness aplikasi; database tidak perlu port publik. `web/worker/scheduler` memakai image/config/secret yang sama. Setelah manifest tersedia dan target volume dikonfirmasi: `docker compose config --quiet`, `docker compose up -d db web`, `docker compose exec web php artisan migrate`, lalu `docker compose up -d worker scheduler`. Jangan memakai `down -v` sebagai prosedur pemulihan. Windows membutuhkan Docker Desktop/WSL2 yang tersedia; Linux membutuhkan Compose plugin dan akses daemon yang sesuai. Redis hanya sebagai profil tambahan.

## Rilis produksi

- Gunakan artifact immutable yang dibangun oleh CI: PHP deps tanpa dev, aset Vite terkompilasi, document root **hanya `public/`**, storage privat terpisah dan hak tulis minimum. Jangan publikasikan root repo, `docs`, `.env`, file pengguna, trace, backup atau log. PHP-FPM/reverse proxy HTTPS, `APP_DEBUG=false`, cookie secure/HttpOnly dan SameSite sesuai arsitektur, trusted proxies/hosts eksplisit. PostgreSQL gunakan `verify-full` dengan CA/hostname benar. Simulasi/reset/seed nonaktif dan tidak diganti diam-diam dengan provider berbayar.
- Sebelum traffic: pastikan secret via secret manager, staging noindex + auth, config tervalidasi lalu cache, backup dan latihan restore terakhir tersedia. Migration dengan pola expand → backfill → cutover → contract pada rilis berikut; review locking/index/table besar. Jangan menjalankan migrasi otomatis dari login/pilih template.
- Deploy aplikasi, jalankan migrasi terotorisasi sekali, warm cache aman, restart worker agar memuat kode baru, aktifkan scheduler tunggal, cek smoke test publik/login/galeri/preview/apply dengan akun fixture berizin. Jika gagal, hentikan rollout, isolasi job inkompatibel, kembalikan artifact sebelumnya yang kompatibel dengan schema; jangan otomatis menjalankan `migrate:rollback` atau memulihkan DB penuh.
- Pantau status HTTP/latensi p50/p95, error login, query lambat, ukuran/umur antrean, failed jobs, heartbeat scheduler, storage bebas dan umur backup. Untuk alert tetapkan owner, jendela evaluasi, ambang berdasar baseline, runbook, request ID dan waktu UTC. Halaman health publik hanya status sederhana, detail DB/versi internal terbatas. Tetapkan retensi log/bukti dan eskalasi sebelum go-live.

## Backup & latihan restore

1. Catat scope: PostgreSQL, file upload privat dan metadata checksum, konfigurasi non-secret, referensi secret dan **pemulihan APP_KEY yang sama secara aman**. Pastikan konsistensi snapshot DB dan objek; backup DB saja tidak mengembalikan file. Putuskan RPO (kehilangan data maksimum) dan RTO (waktu pemulihan maksimum) bersama pemilik.
2. Backup terjadwal via tool yang disetujui (contoh `pg_dump` format custom), enkripsi saat transit/tersimpan, checksum, akses terbatas dan retensi terdokumentasi. Jangan taruh hasil dump di document root/sinkronisasi publik atau memakai password pada command line.
3. Dalam latihan, buat DB **baru terisolasi** dan storage tujuan terpisah. Verifikasi host/nama target, daftar isi arsip, checksum dan versi client/server. Restore dengan tool PostgreSQL yang kompatibel ke target baru, bukan `--clean` ke sumber. Nonaktifkan email keluar, webhook, worker dan scheduler sampai integritas terbukti.
4. Validasi jumlah entitas penting, FK, satu default, role/policy, checksum/akses file, login akun uji dan alur read-only. Catat snapshot time, recovery point, durasi aktual dan selisih dari RPO/RTO. Dua pihak meninjau sebelum pergantian traffic; jangan hapus sumber atau backup lama sebagai bagian smoke test.

**Jika gagal:** catat gejala/request ID; hentikan mutasi yang terdampak. `could not find driver` → periksa PDO pada SAPI yang menjalankan proses. `manifest not found` → verifikasi `npm ci` + build artifact sesuai lockfile. Job tetap queued → cek koneksi queue, worker dan retries, jangan mengulang efek transaksi. Default tidak tampil → cek active module/permission/owner sebelum menyentuh preferensi. Simpan bukti aman dan perbaiki kondisi penyebab, bukan melemahkan policy.
