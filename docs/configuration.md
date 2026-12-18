# Konfigurasi YATU 1.0.0

**Status: spesifikasi target bagian 12.** Nama berkas dan kunci di bawah adalah kontrak implementasi, bukan hasil inspeksi instalasi. Default adalah profil contoh **lokal**, bukan rekomendasi production. [Kontrak API](api.yaml) menentukan bentuk data publik; [model PostgreSQL](database.md) menentukan tempat penyimpanan override. Frontend tidak menerima salinan konfigurasi server.

**Runtime:** `config/yatu.php` memakai `YATU_LOGIN_RATE_LIMIT` (awal `5`, rentang 1–60) dan `YATU_DEMO_SEED_ENABLED` (awal `false`, aktif eksplisit saat seed). Default dan rentang berbeda di tabel target tidak berlaku pada snapshot ini. `config/dashboards.php` mendefinisikan [lima entri](dashboards.md#registri-runtime) dengan flag `enabled`; preset Showcase/Extended belum dibaca runtime. Lihat [deployment](deployment.md) untuk port lokal dan konfigurasi pengujian nyata.

## Disk unggahan RAG runtime

`YATU_RAG_UPLOAD_ROOT` opsional, dibaca dari `config/filesystems.php` untuk root disk lokal `rag_uploads`. Jika tidak diatur, dipakai `storage/app/rag-uploads`. Wrapper workstation menetapkan `%LOCALAPPDATA%\YATU\rag-uploads-development` atau `rag-uploads-testing` sesuai target. Pada CI/mesin lain gunakan direktori yang terisolasi per lingkungan, tidak di web root, tidak disinkronkan, dan hanya dapat ditulis runtime yang berwenang. Disk memakai visibilitas privat dan `serve=false`; jangan menambahnya ke symlink web. Batas 4.096 byte ditetapkan oleh aplikasi, bukan variabel lingkungan. Lihat [runbook](deployment.md#postgresql-lokal-di-workstation-yusril) dan [kontrol akses](security.md#unggahan-dan-riwayat-rag-runtime).

## Cara membaca kontrak

Setiap baris memuat satu variabel, default `.env.example`, tujuan `config('…')` dan pemeriksaan pada saat boot/deploy. `kosong` berarti contoh tidak menyediakan nilai; bukan kata sandi atau model bawaan. `null` tanpa kutip pada dotenv berarti tanpa kredensial. `bool` hanya menerima literal `true`/`false`, bukan truthiness string. Rentang inklusif, dimensi dalam px, timeout dalam detik. Tolak nilai yang tidak valid dengan **nama kunci**, tanpa nilainya; jangan diam-diam mengganti input salah dengan default. Variabel bawaan lain dari Laravel versi yang dipilih tetap dipertahankan.

## Aplikasi, koneksi dan driver

| Env | Default lokal | Kunci konfigurasi | Validasi dan pemakai |
|---|---|---|---|
| `APP_NAME` | `Yusril Admin Template Universal` | `app.name` | Teks 1–120; judul/About, escape saat render. |
| `APP_ENV` | `local` | `app.env` | local/testing/staging/production; deployment menetapkan, bukan request. |
| `APP_KEY` | kosong | `app.key` | **Rahasia**; hasil key generation sesuai cipher, wajib sebelum menjalankan aplikasi. Stabil untuk data terenkripsi. |
| `APP_DEBUG` | `true` | `app.debug` | bool; wajib false di production. |
| `APP_URL` | `http://localhost:8000` | `app.url` | Origin absolut tanpa userinfo/query/fragmen; HTTPS di production. |
| `APP_LOCALE` | `en` | `app.locale` | en/id; bahasa awal. |
| `APP_FALLBACK_LOCALE` | `en` | `app.fallback_locale` | en/id; fallback terjemahan bukan pengganti key registri yang hilang. |
| `APP_TIMEZONE` | `Asia/Jakarta` | `yatu.display_timezone` | Zona IANA; hanya tampilan. `app.timezone` dan sesi PostgreSQL tetap UTC. |
| `DB_CONNECTION` | `pgsql` | `database.default` | Wajib pgsql, termasuk tes integrasi. |
| `DB_HOST` | `127.0.0.1` | `database.connections.pgsql.host` | Host/IP tunggal deployment, bukan URL. |
| `DB_PORT` | `5432` | `database.connections.pgsql.port` | Integer 1–65535. |
| `DB_DATABASE` | `yatu_db` | `database.connections.pgsql.database` | Nama DB disetujui, tes memakai database lain. |
| `DB_USERNAME` | `yatu_user` | `database.connections.pgsql.username` | Role aplikasi bukan superuser/installer. |
| `DB_PASSWORD` | kosong | `database.connections.pgsql.password` | **Rahasia**; metode auth infra wajib sah, tidak ada password fallback. |
| `DB_SCHEMA` | `public` | `database.connections.pgsql.search_path` | Satu identifier `^[a-z_][a-z0-9_]{0,62}$`, skema ada, role tak tepercaya tidak boleh CREATE di situ. |
| `DB_SSLMODE` | `prefer` | `database.connections.pgsql.sslmode` | disable/prefer/require/verify-ca/verify-full; production TCP wajib verify-full dengan CA tepercaya dan hostname cocok. |
| `CACHE_STORE` | `database` | `cache.default` | database/redis; limiter lintas proses, tabel cache dan lock jika database. |
| `QUEUE_CONNECTION` | `database` | `queue.default` | database/redis; job tertunda sampai worker hidup, bukan sukses semu. |
| `SESSION_DRIVER` | `database` | `session.driver` | database/redis; simpan sesi server-side. |
| `SESSION_LIFETIME` | `120` | `session.lifetime` | Integer 1–1440 menit idle. |
| `REDIS_HOST` | `127.0.0.1` | `database.redis.default.host`, `database.redis.cache.host` | Host/IP; cek koneksi hanya bila driver membutuhkannya. |
| `REDIS_PORT` | `6379` | `database.redis.default.port`, `database.redis.cache.port` | Integer 1–65535. |
| `REDIS_PASSWORD` | `null` | `database.redis.default.password`, `database.redis.cache.password` | **Rahasia** opsional; bukan string `"null"`. |

## Identitas, layout dan galeri

| Env | Default lokal | Kunci konfigurasi | Validasi dan pemakai |
|---|---|---|---|
| `YATU_SHORT_NAME` | `YATU` | `branding.short_name` | Teks 1–24; shell ringkas. |
| `YATU_AUTHOR` | `Yusril` | `branding.author` | Teks 1–100; About. |
| `YATU_VERSION` | `1.0.0` | `yatu.version` | SemVer rilis, terpisah dari versi layout/widget. |
| `YATU_LOGO` | `images/yatu.svg` | `branding.logo` | Aset lokal terdaftar, ada dalam build, bukan URL, traversal atau SVG unggahan. |
| `YATU_FAVICON` | `images/favicon.svg` | `branding.favicon` | Aturan aset lokal yang sama. |
| `YATU_TAGLINE` | `One Template, Unlimited Possibilities` | `branding.tagline` | Teks biasa maksimal 120; bukan HTML. |
| `YATU_CURRENCY` | `IDR` | `yatu.currency` | Kode ISO 4217 aktif, tiga huruf besar; tampilan, bukan konversi transaksi. |
| `YATU_THEME` | `light` | `ui.theme` | light/dark/system. |
| `YATU_PRIMARY_COLOR` | `#7C3AED` | `ui.primary_color` | `^#[0-9A-Fa-f]{6}$`; kutip di dotenv; uji kontras pasangan foreground/background. |
| `YATU_SIDEBAR_THEME` | `light` | `ui.sidebar_theme` | light/dark/system. |
| `YATU_SIDEBAR_WIDTH` | `224` | `ui.sidebar_width` | Integer 180–320, lebih lebar dari rel. |
| `YATU_SIDEBAR_COLLAPSED_WIDTH` | `72` | `ui.sidebar_collapsed_width` | Integer 56–96. |
| `YATU_SIDEBAR_COLLAPSED` | `false` | `ui.sidebar_collapsed` | bool; kondisi awal desktop, bukan pembuka drawer mobile. |
| `YATU_HEADER_HEIGHT` | `64` | `ui.header_height` | Integer 48–96. |
| `YATU_RIGHT_PANEL_WIDTH` | `344` | `ui.right_panel_width` | Integer 280–400. |
| `YATU_BORDER_RADIUS` | `12` | `ui.border_radius` | Integer 0–24. |
| `YATU_FONT_FAMILY` | `Inter` | `ui.font_family` | Inter/system-ui; Inter lokal dengan fallback, bukan URL font. |
| `YATU_DENSITY` | `comfortable` | `ui.density` | comfortable/compact. |
| `YATU_STICKY_HEADER` | `true` | `ui.sticky_header` | bool; header. |
| `YATU_STICKY_SIDEBAR` | `true` | `ui.sticky_sidebar` | bool; navigasi. |
| `YATU_BREADCRUMB_ENABLED` | `true` | `ui.breadcrumb_enabled` | bool; landmark breadcrumb. |
| `YATU_FOOTER_ENABLED` | `false` | `ui.footer_enabled` | bool; footer shell. |
| `YATU_DEFAULT_DASHBOARD` | `gallery` | `dashboards.default` | Alias khusus `dashboard.templates.index` atau slug registri; cek policy saat resolusi. |
| `YATU_GALLERY_PRESET` | `showcase` | `dashboards.preset` | showcase (12 awal)/extended (seluruh katalog); hitung sesudah izin dan ketersediaan. |

## Gerak, fitur dan keamanan

| Env | Default lokal | Kunci konfigurasi | Validasi dan pemakai |
|---|---|---|---|
| `YATU_MOTION_ENABLED` | `true` | `motion.enabled` | bool; sakelar utama, false memaksa off. |
| `YATU_MOTION_LEVEL` | `balanced` | `motion.level` | full/balanced/minimal/off. |
| `YATU_MOTION_SHARED_ELEMENT` | `true` | `motion.shared_element` | bool; pasangan thumbnail-preview, hanya full. |
| `YATU_MOTION_SPRING` | `true` | `motion.spring` | bool; indikator kecil, hanya full. |
| `YATU_MOTION_MORPH` | `true` | `motion.morph` | bool; ikon kompatibel, hanya full. |
| `YATU_MOTION_STAGGER` | `true` | `motion.stagger` | bool; masuk galeri sekali, batas jeda total. |
| `YATU_MOTION_LAYOUT` | `true` | `motion.layout` | bool; indikator tab/FLIP. |
| `YATU_MOTION_ROLLING_NUMBERS` | `true` | `motion.rolling_numbers` | bool; KPI numerik yang berubah, bukan render pertama. |
| `YATU_MOTION_EXIT` | `true` | `motion.exit` | bool; cleanup tidak bergantung akhir transisi. |
| `YATU_MOTION_CHARTS` | `true` | `motion.charts` | bool; Chart.js, durasi nol bila reduce. |
| `YATU_MOTION_SKELETON` | `true` | `motion.skeleton` | bool; shimmer hanya saat menunggu. |
| `YATU_MOTION_PAGE_TRANSITION` | `true` | `motion.page_transition` | bool; jangan tumpuk dengan shared element. |
| `YATU_DEMO_MODE` | `true` | `demo.mode` | bool; hanya adapter lokal, label Demo Data. Production wajib false. |
| `YATU_DEMO_SEED_ENABLED` | `true` | `demo.seed_enabled` | bool; izin seed/reset tambahan, tidak pernah memicu saat request/boot. |
| `YATU_FEATURE_DASHBOARD_BUILDER` | `true` | `features.dashboard_builder` | bool; gate edit layout, bukan hak baca. |
| `YATU_FEATURE_THEME_CUSTOMIZER` | `true` | `features.theme_customizer` | bool; gate editor tema. |
| `YATU_FEATURE_COMPONENT_PLAYGROUND` | `true` | `features.component_playground` | bool; gate demo komponen. |
| `YATU_FEATURE_ANIMATION_PLAYGROUND` | `true` | `features.animation_playground` | bool; simulator tetap tunduk pada reduce OS. |
| `YATU_FEATURE_API_PLAYGROUND` | `true` | `features.api_playground` | bool; sandbox Developer saja. |
| `YATU_FEATURE_AI_INTEGRATION` | `false` | `features.ai_integration` | bool; adapter luar hanya bila non-demo, konfigurasi valid dan diizinkan. |
| `YATU_FEATURE_PGVECTOR` | `false` | `features.pgvector` | bool; false tidak boleh memerlukan tipe/ekstensi vector. |
| `YATU_REGISTRATION_ENABLED` | `false` | `yatu.registration_enabled` | bool; mengatur Fortify, bukan halaman contoh Register. |
| `YATU_TWO_FACTOR_ENABLED` | `true` | `yatu.two_factor_enabled` | bool; Fortify dan recovery; bukan tanda pengguna sudah mendaftar MFA. |
| `YATU_AUDIT_ENABLED` | `true` | `yatu.audit_enabled` | bool; production wajib true. Perubahan sensitif wajib bukti audit pada semua mode atau ditolak. |
| `YATU_LOGIN_RATE_LIMIT` | `5` | `yatu.login_rate_limit` | Integer 1–1000/menit per identitas ternormalisasi dan IP; Fortify. |
| `YATU_API_RATE_LIMIT` | `60` | `yatu.api_rate_limit` | Integer 1–10000/menit per akun, per IP sebelum autentikasi; 429 + Retry-After. |

## Adapter server

| Env | Default lokal | Kunci konfigurasi | Validasi dan pemakai |
|---|---|---|---|
| `AI_PROVIDER` | `mock` | `integrations.ai.provider` | ID adapter terdaftar; mock deterministik tanpa jaringan. |
| `AI_API_KEY` | kosong | `integrations.ai.api_key` | **Rahasia** server, wajib bila adapter aktif mensyaratkannya. |
| `AI_BASE_URL` | kosong | `integrations.ai.base_url` | URL origin provider yang diizinkan; wajib untuk adapter HTTP aktif. |
| `AI_DEFAULT_MODEL` | kosong | `integrations.ai.default_model` | ID model teks milik provider; kosong memilih model simulasi bila mock, wajib bila adapter teks aktif. |
| `AI_EMBEDDING_MODEL` | kosong | `integrations.ai.embedding_model` | Model embedding terdaftar; wajib untuk vector, termasuk ID mock eksplisit jika demo vector. |
| `AI_REQUEST_TIMEOUT` | `60` | `integrations.ai.request_timeout` | Integer 1–120 detik; batalkan stream saat pemanggil berhenti. |
| `PYTHON_SERVICE_ENABLED` | `false` | `integrations.python.enabled` | bool; jika false tidak ada health call. |
| `PYTHON_SERVICE_URL` | kosong | `integrations.python.url` | URL FastAPI wajib bila aktif. |
| `GO_SERVICE_ENABLED` | `false` | `integrations.go.enabled` | bool; jika false jangan membuka koneksi. |
| `GO_SERVICE_URL` | kosong | `integrations.go.url` | URL service Go wajib bila aktif. |

Untuk URL adapter: cocokkan skema, host dan port dengan allowlist deployment; HTTP loopback hanya pada local/testing yang sengaja diizinkan, selain itu HTTPS dengan verifikasi sertifikat. Tolak userinfo, fragmen, alamat metadata, resolusi ke jaringan di luar allowlist dan redirect lintas tujuan. Tidak menerima tujuan dari request/import UI. Mode demo mengalahkan seluruh flag integrasi: jangan kontak DNS, provider, Python atau Go, sekalipun kredensial tersedia. Instalasi dasar memakai PostgreSQL, mock dan FTS tanpa key, Redis, GPU atau pgvector. Di luar demo, kesalahan konfigurasi adapter yang dinyalakan menggagalkan aktivasi, bukan fallback diam-diam ke layanan lain.

## Definisi registri dan resolusi nilai

| Berkas target di `config/` | Isi resmi (bukan salinan tabel) |
|---|---|
| `yatu.php` | Versi, mata uang, zona tampilan, gerbang auth/audit dan limiter. |
| `branding.php` | Identitas publik dan referensi aset lokal. |
| `ui.php` | Token dan batas layout, tema, kepadatan, kontras. |
| `motion.php` | Mode, teknik, durasi/easing dan matriks teknik per mode. |
| `navigation.php` | Menu: id, parent, group, labelKey, icon, route, params, permission, module, order, enabled, children. Parent dan children harus konsisten. |
| `dashboards.php` | Preset, default, slug unik, kategori, thumbnail, daftar features/pages/widgets berurutan, dependensi dan defaultRange. |
| `widgets.php` | ID bertitik, label, versi, component/provider resmi, skema/default options, grid awal/min/maks, refreshSeconds, resizable/removable dan permission. |
| `modules.php` | Kunci modul, halaman/rute, izin per aksi, dependensi dan status bawaan. |
| `features.php` | Sakelar fitur di atas; tidak memberikan permission. |
| `integrations.php` | Factory adapter yang diizinkan, model, batas waktu dan referensi secret server. |
| `demo.php` | Mode, izin seeding dan identitas dataset sintetis yang dapat diulang. |

Contoh lintas registri: `templates.rag-llm` menunjuk `dashboards.show` dengan `slug=rag-llm`, ikon `brain`, izin `dashboards.rag-llm.view` dan modul `rag-llm`. Dashboard kategori `ai-data` mendeklarasikan 14 halaman, dari `overview` sampai `logs`, serta widget `rag.queries`, `rag.indexing`, `llm.usage`. `rag.queries` memakai `stat-card`, provider `rag.query-count`, izin `rag.retrieval.view`, grid awal 3×1, minimum 2 kolom desktop, refresh 0 (manual). API memproyeksikan metadata publik menjadi snake_case, misalnya `refreshSeconds` → `refresh_seconds`; provider tidak dipublikasikan. Resolusi kelas, ikon dan rute **tidak** berasal dari input bebas.

1. **Default sistem:** hanya berkas `config/*.php` memanggil `env()`. Environment proses deployment mendahului `.env`; default lokal berlaku jika key tak disuplai. Gunakan `config()` di service, job dan view.
2. **Override admin:** baca `settings`, `modules`, `feature_flags`, `menu_items` dan metadata `dashboard_templates` setelah konfigurasi tersedia. Validasi skema, izin dan dependensi. Registry kode adalah batas maksimum, tidak boleh menambahkan class/provider/URL. Batalkan transaksi dan cache hanya setelah validasi; invalidasi cache efektif **setelah commit**. Jangan menyimpan hasil query DB dalam `config:cache`.
3. **Preferensi pribadi:** gabungkan hanya field tampilan/navigasi yang diizinkan dari `user_preferences`. Nilai NULL/tidak ada mewarisi sistem; reset menghapus override, bukan menyalin default yang bisa berubah. Preferensi tidak mengaktifkan modul, mengubah peran, adapter, secret atau flag deployment.
4. **Preview sementara:** paling atas untuk render tab itu saja. Cancel membuang draft; Apply memvalidasi kembali sebelum simpan. URL filter/seleksi bukan default dashboard. Bila default tersimpan tidak lagi boleh dibuka, gunakan `general` yang diizinkan, jika tidak `gallery`.

Izin, batas keamanan dan reduced motion bukan lapisan yang dapat ditimpa: `prefers-reduced-motion: reduce` **atau** `reduced_motion=true` memaksa hasil akhir langsung. Mode off mematikan semuanya; minimal hanya feedback pendek; balanced tidak mengaktifkan spring/morph/shared element meski flag teknik true. Gunakan listener media query untuk membatalkan CSS, JS dan chart menuju nilai final. Waktu tampil mengikuti zona pengguna lalu default Asia/Jakarta. Untuk tanggal 1 Januari lokal, konversi **dua tengah malam lokal** ke UTC dan gunakan `>= awal AND < akhir`; jangan menambah 24 jam pada timestamp UTC di zona dengan DST.

## Rahasia, cache dan penerimaan

Produksi: debug off, HTTPS, cookie sesi Secure/HttpOnly dengan SameSite sesuai alur first-party, CSRF untuk mutasi sesi, audit on, demo/seed/reset off. Pisahkan role migrator dari role runtime. Simpan kunci dalam pengelola rahasia deployment; `integration_connections` menyimpan referensi, bukan nilai. Jangan taruh secret pada `VITE_*`, properti Livewire publik, bundle, respons `/me`, halaman Config, file contoh, ekspor, exception, telemetry atau audit diff. Tampilan allowlist boleh menyatakan **terkonfigurasi/tidak**, bukan prefix/suffix nilai. Cache konfigurasi Laravel dapat berisi secret: hak baca terbatas, tidak masuk VCS, web root, artefak publik atau log. Rotasi memerlukan rebuild cache dan restart worker; untuk APP_KEY rencanakan dekripsi/migrasi data lama terlebih dahulu.

**Matriks tes target, belum dinyatakan lulus.** Jalankan pada PostgreSQL uji terpisah. Tabel env di atas adalah dataset parameterized: *setiap baris* diuji untuk default persis, nilai alternatif sah (atau satu-satunya nilai sah), nilai salah, tipe hasil dan pemakai yang disebut. Untuk field opsional uji absen, kosong, aktif/tidak aktif secara terpisah.

| Skenario | Masukan / prosedur | Bukti penerimaan yang diharapkan |
|---|---|---|
| Cache dingin/panas | Boot konfigurasi contoh dengan key uji terbangkitkan; `php artisan config:clear`, tes matriks, `php artisan config:cache`, jalankan ulang pada proses baru. | Exit 0; kunci dan tipe sama. Ganti env tanpa rebuild: cache lama tetap; rebuild + restart worker: nilai baru berlaku. Tidak ada closure/nonserializable di config. Jangan dump seluruh config. |
| Koneksi dan driver | pgsql dengan skema uji non-public; cek `current_schema()`, `SHOW TimeZone`; uji port, schema multi-identifier dan driver salah. Coba masing-masing driver database lalu redis opsional. | Hanya skema sasaran dipakai, waktu UTC, DB uji berbeda, input salah gagal boot. Tanpa Redis tidak ada koneksi Redis pada default. |
| Identitas/UI | Rendering dengan setiap branding dan ukuran alternatif; coba warna tak sah, kontras rendah, dimensi di kedua batas dan satu di luarnya. | HTML ter-escape, URL aset lokal, nilai dipakai token/shell; batas sah diterima, pelanggaran ditolak tanpa menerapkan draft. |
| Prioritas | Dua akun berbeda, override admin dark, akun A light, preview system lalu Cancel/Apply; nonaktifkan template terpilih. | B mewarisi dark; Cancel tak menulis DB; Apply hanya A. GET me sesuai [API](api.yaml); fallback tidak mengubah data domain. |
| Waktu dan mata uang | en/id, zona Jakarta dan zona DST, perubahan hari lokal, dua mata uang pada laporan. | Interval UTC setengah terbuka tidak menghitung batas akhir dua kali; tampil lokal; agregasi terpisah per currency. |
| Motion | Untuk setiap flag, hidup/mati pada keempat mode; aktifkan reduce OS saat chart/counter berjalan. | Teknik hanya berjalan bila semua gerbang mengizinkan; reduce pribadi/OS mengakhiri animasi tanpa reload atau DOM tersangkut. |
| Registri | Masukkan ID/slug ganda, siklus, parent hilang, dependensi hilang, ikon/provider/rute tidak dikenal, label en/id hilang, default widget melanggar skema. | Validasi CI gagal menyebut ID, bukan membangun kelas dari string. Uji registry valid, hitungan Showcase dan halaman terfilter oleh policy. |
| Fitur dan auth | Balik tiap flag dan uji URL langsung termasuk builder, playground, Register, 2FA; matikan audit sebelum mutasi sensitif. | Flag menutup aksi walau UI dilewati; enable tidak menaikkan role; preview Register tetap bukan pendaftaran. Mutasi yang wajib audit tidak commit tanpa bukti. |
| Throttle | 5 login gagal dan 60 request API dalam bucket masing-masing lalu satu tambahan; ulang sesudah satu menit. | Permintaan tambahan 429, API memberi `Retry-After`; reset jendela benar, akun lain punya bucket sendiri. |
| AI dan service | Mock tanpa key; aktifkan flag eksternal di demo dengan transport perekam; non-demo uji model salah, URL hilang/terlarang, timeout dan cancel. | Nol panggilan keluar saat demo. Non-demo menolak konfigurasi salah; retry terbatas hanya operasi aman, bukan duplikasi efek. |
| Vector, seed, worker | Clean DB tanpa extension; aktifkan vector dengan model/dimensi salah; tanpa worker lalu jalankan worker pada DB uji. Seed dua kali. | FTS dasar berfungsi; aktivasi vector salah gagal eksplisit; queued bukan ready; seed tidak mengganda. Reset di production selalu ditolak. |
| Secret dan impor | Suntik sentinel unik buatan untuk `APP_KEY` valid, `DB_PASSWORD`, `REDIS_PASSWORD`, `AI_API_KEY`, token, MFA dan webhook; picu error validasi/adapter, render Config, ekspor, build Vite, periksa log/audit/respons dan source map. Impor kunci rahasia/unknown. | Nol kemunculan sentinel (juga bentuk URL/base64) di keluaran yang dapat dibaca pengguna/operator log. Nilai tersedia hanya pada pemakai server yang sah; impor ditolak tanpa echo dan tanpa perubahan DB. |
| Profil production | Coba debug on, demo on, seed on, TLS tidak terverifikasi, cookie tidak aman atau audit off; rotasi key adapter dengan cache aktif. | Deploy gagal sebelum menerima trafik untuk profil tak aman. Sesudah rotasi dan restart hanya kredensial baru dipakai; riwayat mencatat aksi tanpa nilai. |
