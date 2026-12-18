# Strategi pengujian dan bukti penerimaan

**Definisi lulus:** ada hasil aktual pada revisi tertentu, kondisi uji dapat diulang, selisih tercatat dan tidak ada masalah pemblokir. Screenshot hanya membuktikan satu keadaan visual, bukan transaksi, otorisasi atau persistensi. Hasil runtime fondasi Laravel ada di [progress](progress.md); gate rilis yang belum diuji tetap berupa spesifikasi.

**Pemeriksaan yang dapat dijalankan sekarang:** dari root proyek, `python docs/check_contracts.py` (Python 3.9+ dan PyYAML). Pemeriksa ini menguji tujuan file dan anchor heading Markdown lokal, aset/anchor HTML, bahasa dan satu H1 per landing, jumlah inventaris, keunikan slug dashboard, kombinasi method/path, ID operasi dan referensi internal di kontrak API. Ia tidak mengirim request API, tidak menguji tautan eksternal atau semua bentuk anchor Markdown, dan bukan validator formal keseluruhan OpenAPI.

**Smoke test runtime:** gunakan Vite yang sudah dibangun, Python Playwright/Chromium, skema terbaru di PostgreSQL `yatu_test` (`yatu_test_user`, loopback port `55432`), dan `APP_ENV=testing`. Mode unggah/riwayat memerlukan migrasi Task 14 dan [disk unggahan uji](configuration.md#disk-unggahan-rag-runtime) yang dapat ditulis. Mulai server di terminal PowerShell terpisah:

```powershell
& .\scripts\yatu-local.ps1 testing { $env:APP_URL = 'http://127.0.0.1:8014'; & $Php artisan serve --host=127.0.0.1 --port=8014 --tries=1 --no-reload }
```

Jalankan `& .\scripts\yatu-local.ps1 testing { python -B tests/Browser/dashboard_flow.py }` dari terminal kedua untuk regresi alur Task 6–10. Mode terpisah: `--academic` untuk Akademik, `--custom` untuk editor, `--rag-sources` untuk pencarian sumber, `--rag-upload` untuk unggah dan pratinjau potongan, serta `--rag-history` untuk riwayat versi privat pada 320 px. Mode ini menulis screenshot task terkait. Gunakan `--capture-baseline` hanya bila ingin memperbarui screenshot Task 10. Jika Chromium lokal dipasang di lokasi nonstandar, set `YATU_CHROMIUM_EXECUTABLE` ke binary browser uji. Skrip hanya memakai target loopback dan menolak database yang bukan `yatu_test`; akun dan unggahan sintetis dibersihkan setelah tes. Hentikan server saat selesai. Ini bukan `npm run test:e2e` rilis.

## Lingkungan dan data uji

Gunakan database PostgreSQL **khusus uji** dengan role yang tidak memiliki akses dev/prod. Periksa nama DB, host, user dan `APP_ENV=testing` sebelum runner yang mereset fixture dimulai; hentikan bila salah atau konfigurasi ter-cache mengarah ke DB lain. Buat DB terpisah per worker paralel atau serialkan pengujian yang berbagi DB. Jangan mengandalkan SQLite untuk indeks parsial, JSONB, row locks atau validasi jadwal. Seed memakai ID bisnis stabil, jam beku dan waktu UTC. Gunakan storage privat sementara, mail fake dan transport mock yang menolak koneksi keluar.

Fixture minimal: akun A admin penuh, B viewer terbatas, C operator terikat penugasan; role admin kedua untuk uji kelangsungan admin; dua dokumen beda pemilik, satu modul nonaktif, satu layout dengan dua revision, dua transaksi dan refund barang, dua semester, epoch tercatat dan belum tercatat. Akun tes dibuat oleh factory, bukan akun produksi. Credential dan browser storage tidak masuk screenshot/trace publik.

## Matriks keputusan rilis

| ID / cakupan | Tindakan | Oracle atau alasan gagal |
|---|---|---|
| AT-01 / FR-01 | Login A, logout, login B pada browser sama; cabut sesi B; reset sandi/MFA di sandbox | ID sesi berganti, URL privat meminta login kembali, default A tidak diwariskan ke B. |
| AT-02 / FR-02 | Periksa Showcase, Extended, kategori dan deep link pada A & B; cabut permission salah satu included page | 12/37 hanya untuk A penuh; RAG menampilkan 14 dengan semua hak, lebih sedikit setelah pencabutan; tak ada nama terlarang di saran, hasil atau count. |
| AT-03 / FR-03 | Klik judul, favorit, Preview, Back, Batal, lalu konfirmasi bersamaan dari dua pemicu | Seleksi/preview/batal tidak menulis default; favorit unik; tepat satu perubahan default & audit; setelah login muncul dashboard yang tepat. |
| AT-04 / FR-03/04 | Ganti RAG ke E-Commerce, lalu nonaktifkan modul/default di sesi admin terpisah | Checksum/jumlah dokumen, chunk, role, inventory, status modul sebelum dan sesudah **apply** identik. Tidak ada migrasi/provider call. Sesudah disable, URL langsung ditolak dan login fallback aman. |
| AT-05 / FR-02 | Ketik cepat dengan latency terbalik; filter hapus seleksi; Back/Forward, nol hasil, offline dan retry | Hasil terbaru menang; page kembali 1; URL dan tampilan sinkron; Clear filters bekerja; retry tidak menggandakan mutasi atau me-reload shell. |
| AT-06 / FR-05 | Jalankan keenam fixture di [alur domain](domain-flows.md) | Cocokkan ekspektasi numerik, status, ownership, idempotensi dan konflik pada **setiap** alur; satu alur hijau bukan kelulusan domain lain. |
| AT-07 / FR-06 | Iterasi seluruh registry, ikuti nav dan shortcut dengan dua locale/peran | Ikon dan key label valid; slug unik; tidak ada parent cycle; tepat satu `aria-current=page`; breadcrumb/alias sepakat; halaman memiliki interaksi khas. |
| AT-08 / FR-07 | Operasikan dialog, tabs, combobox, table, drawer, chart, calendar dan builder tanpa mouse | Fokus awal/pulang benar, alternatif drag/chart bekerja; daftar besar terserver, kontrol touch tidak bertumpuk; error jelas di dekat field. |
| AT-09 / NFR-01 | Zoom 200%, reduced motion sejak awal dan ketika animasi berjalan, ganti layout/tab 20 kali | Konten dan angka final benar, tak ada listener ganda atau instance chart tersisa setelah unmount; tak ada loop shimmer, fokus hilang atau halaman overflow. |
| AT-10 / FR-04 | Preview tema, Cancel, Apply, Reset; impor JSON salah; buka layout dua tab | Cancel memulihkan; Apply tetap setelah login; invalid tidak menyimpan; revision lama mendapat 409 dan pilihan reload/rapikan ulang. |
| AT-11 / FR-08 | API policy per ID, preferensi, notification read, revoked token, limit, error validasi, job tertunda | Bandingkan dengan [OpenAPI](api.yaml); bedakan 401/403/404/409/422/429; 500 disimulasikan via fixture, UI menyimpan input, hanya request ID dan pesan aman tampil. |
| AT-12 / NFR-02 | Clean install dari lockfile, migrasi dan seed dua kali; cache config; worker dimatikan lalu dinyalakan | Jumlah data stabil; startup tanpa extension opsional dan tanpa jaringan layanan; job queued jelas lalu diproses sekali. |
| AT-13 / NFR-03 | Ukur daftar 25, 100 dan data besar, galeri vs chart, export dengan filter | Tidak ada N+1 per record, pagination stabil, tidak mount puluhan chart, CSV/XLSX konsisten dengan query dan aman untuk teks formula. |
| AT-14 / FR-09 | Jalankan LP-01..05 dan SEO-01..04 dari [landing](landing-page.md) dan [SEO](seo.md) | Landing bilingual, noindex staging, canonical domain produksi valid, SSR publik tidak membaca data sesi privat. |
| AT-15 / FR-08/NFR-04 | Restore backup ke DB lain; periksa timestamp, relasi, file dan policy | Ada bukti restore, integritas record dan waktu pulih aktual; tidak ada penulisan ke sumber. |

## Lapisan dan urutan CI target

1. **Lint/kontrak:** Composer validate, Pint, ESLint, Prettier, validator registry/translation/icon, validasi OpenAPI + resolusi `$ref`, build Vite dan perbandingan package lock. Pisahkan format PHP, JS, CSS dan YAML. Tahan merge bila lint gagal, bukan skip hook.
2. **Pest unit:** izin dan registry, resolusi default, format null/zero, interval tanggal lintas midnight/timezone, perhitungan uang/refund, overlap chunk, skor evidence kosong, adjacency interval kelas dan schema widget.
3. **Pest feature/DB:** Fortify/Sanctum, session, policies, status HTTP, validasi input, ownership, constraint unik, transaction rollback dan after-commit. Tes race memakai dua koneksi terpisah; transaction wrapper per test saja tidak cukup untuk membuktikan commit/concurrency.
4. **Playwright Test (`npm run test:e2e`):** jalankan server uji khusus dengan health/readiness dan DB terisolasi, browser context terpisah tiap akun. Gunakan locator role/nama, bukan selector posisi kartu. Rekam console error, page error dan request gagal tak terduga; trace/video hanya ketika gagal dan hanya setelah disanitasi. Playwright CLI cocok untuk inspeksi manual terarah; bukan pengganti suite CI.
5. **Visual dan manual:** capture lebar **320, 390, 768, 1024, 1280, 1440, 1920 CSS px** dengan viewport height/DPR/browser/locale/seed dicatat. Bandingkan selected RAG desktop dengan [acuan desain](design-system.md) dan screenshot sebelumnya; di seluler verifikasi panel detail tidak terbuka saat awal, tombol kembali dan fokus pulih. Ulang light/dark, Indonesia, teks panjang, zoom dan keyboard. Minimal satu pembaca layar sungguhan; audit otomatis tidak membuktikan seluruh WCAG.
6. **Performa:** catat ukuran DB dan jumlah row/izin, dataset/query, hardware/versi, warm vs cold, concurrency, ukuran unduhan dan hitung query. Usulan baseline: 5 warm-up lalu ≥100 sampel untuk tiap route/keadaan; laporkan median dan p95 nearest-rank beserta error dan tanggal. Tentukan anggaran setelah baseline disetujui; jangan menampilkan angka contoh sebagai hasil ukur.

**Penyimpanan bukti usulan:** `artifacts/<build>/<case>/<locale>-<viewport>-<theme>.png`, JUnit/JSON/HTML test reports, potongan log request ID yang disamarkan, versi browser, header terpilih, catatan inspeksi manual. Pisahkan capture landing lokal dari capture aplikasi. Untuk perbedaan visual yang disengaja catat kebutuhan → beda piksel/komposisi → alasan → pemeriksa (mis. 2 kolom saat area kartu terlalu sempit untuk 3). Jangan meluluskan visual diff hanya dengan mengganti semua baseline.

## Triage dan gate serah terima

Satu laporan bug memuat ID, build, peran sintetis, fixture, rute, kondisi awal, langkah tugas pengguna, hasil aktual vs harapan, bukti aman, dampak, owner dan tes regresi. **P0** kebocoran data/korupsi/penulisan silang akun: hentikan rilis; **P1** perjalanan utama gagal atau tindakan inti tidak bisa dipakai dengan keyboard: tahan fitur; **P2** gangguan dengan workaround aman: jadwalkan dan dokumentasikan; **P3** kosmetik: backlog. Jangan pakai scanner ofensif/otomatis terhadap sistem lain; adaptasi sumber eksternal hanya untuk review defensif dan format bukti. Setelah perbaikan jalankan kembali kasus gagal, kasus tetangga dan suite. Status “tidak diuji” tidak sama dengan “tidak ada bug”.

**Format laporan rilis:** versi/revisi; command persis dan exit status; jumlah pass/fail/skip beserta alasan; DB test dan fixture (tanpa URL kredensial); halaman selesai per matriks; screenshot dan hasil perbandingan; simulasi dan integrasi opsional; masalah terbuka, mitigasi, rollback dan penanggung jawab persetujuan.
