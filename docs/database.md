# PostgreSQL: skema target dan integritas data

Rancangan ini **bukan migration terpasang**. Development, CI dan produksi memakai PostgreSQL. Gunakan PK bigint identity untuk domain dan FK bertipe sama; pertahankan tipe framework ketika diperlukan (misalnya UUID notifikasi, string ID sesi). Untuk API, kirim bigint ID sebagai string agar presisi JavaScript terjaga. Pisahkan role migrator dari runtime dan role pembaca backup. `DB_SCHEMA` dipetakan ke `search_path` tervalidasi. Simpan waktu absolut sebagai `timestamptz` UTC; zona akun hanya untuk input/presentasi.

**Skema runtime:** migrasi Laravel untuk user/sesi/cache/job, tabel Spatie, `audit_logs`, `user_preferences` (default), `user_favorites`, serta tabel `demo_*` untuk dokumen/chunk privat, toko, learning dan akademik sintetis. `custom_dashboard_layouts` menyimpan satu baris per akun dengan JSONB widget, versi skema, dan revisi. Pencarian Task 13 memakai tabel demo tanpa indeks FTS baru. Unggahan dan riwayat Task 14–15 memakai `rag_text_uploads`. Registry ada di konfigurasi, bukan tabel `dashboard_templates`. Verifikasi target lewat [runbook](deployment.md) dan [bukti migrasi](progress.md#task-14-unggah-teks-dan-pratinjau-chunk-rag-2026-12-18).

## Unggahan RAG runtime

`rag_text_uploads` memakai PK UUID `id`, FK `user_id` ke `users.id` dengan penghapusan dibatasi, serta `filename`, `version`, `checksum` (SHA-256 hex), `size_bytes`, `created_at` dan `updated_at`. Kombinasi `(user_id, filename, version)` unik. Penulis mengunci baris pemilik saat mengambil versi maksimum untuk nama yang sama. UUID menentukan `<uuid>.txt` pada [disk privat](configuration.md#disk-unggahan-rag-runtime), bukan nama asli; tidak ada teks atau isi potongan dalam tabel ini. Paginasi riwayat membaca metadata terbaru (`created_at DESC`, `filename ASC`, `version DESC`, `id DESC`) tanpa memeriksa file.

Rollback database dan penghapusan file baru mengompensasi kegagalan unggah biasa. Disk dan database tidak berbagi transaksi atomik: interupsi mendadak atau kegagalan cleanup dapat meninggalkan file yatim. Detail memeriksa ulang ukuran dan checksum; riwayat bukan bukti integritas. Tidak ada penghapusan/upload lifecycle otomatis; [`demo_documents` dan potongannya](architecture.md#alur-rag-runtime) tidak ditimpa atau digabung dengan unggahan ini.

## ERD inti

Diagram ini menggambarkan **target rilis**, bukan tabel `rag_text_uploads` di atas.

```mermaid
erDiagram
    USERS ||--o| USER_PREFERENCES : memilih
    USERS ||--o{ USER_FAVORITES : menandai
    USERS ||--o{ DASHBOARD_LAYOUTS : menyimpan
    DASHBOARD_TEMPLATES ||--o{ DASHBOARD_LAYOUTS : menyediakan
    DASHBOARD_LAYOUTS ||--o{ DASHBOARD_WIDGETS : berisi
    USERS ||--o{ KNOWLEDGE_BASES : memiliki
    KNOWLEDGE_BASES ||--o{ DOCUMENTS : berisi
    DOCUMENTS ||--o{ DOCUMENT_CHUNKS : dipecah
    DOCUMENTS ||--o{ EMBEDDING_JOBS : diindeks
    RETRIEVAL_QUERIES ||--o{ RETRIEVAL_RESULTS : menemukan
    DOCUMENT_CHUNKS ||--o{ RETRIEVAL_RESULTS : dirujuk
    ORDERS ||--|{ ORDER_ITEMS : berisi
    PRODUCTS ||--o{ ORDER_ITEMS : dipesan
    ORDERS ||--o{ PAYMENTS : dibayar
    ORDER_ITEMS ||--o{ REFUNDS : dikembalikan
    PRODUCTS ||--o{ STOCK_MOVEMENTS : bergerak
    DATASETS ||--o{ DATASET_VERSIONS : diversi
    DATASET_VERSIONS ||--o{ EXPERIMENTS : dipakai
    EXPERIMENTS ||--o{ TRAINING_RUNS : dijalankan
    TRAINING_RUNS ||--o{ TRAINING_METRICS : menghasilkan
```

## Kamus entitas

| Tabel | Atribut, relasi dan pemeriksaan utama |
|---|---|
| `users`, `sessions`, `password_reset_tokens`, `personal_access_tokens`, `notifications` | Migration framework/package satu kali. Email unik terkanonisasi, status pengguna, verifikasi, MFA terproteksi; sesi dan token dapat dicabut. Notifikasi polimorfik framework dengan `read_at` nullable dan payload tersaring. Indeks penerima/waktu untuk unread count. |
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Gunakan migration Spatie dan guard konsisten; unique name+guard, key pivot paket. Cek admin terakhir dan larangan eskalasi sendiri dalam transaksi yang diserialisasi. |
| `user_preferences` | `user_id` FK unik; theme/locale/timezone/currency/motion_level/reduced_motion/default_dashboard, opsi terbatas `preferences jsonb`. Override kosong mewarisi sistem. `gallery` alias bukan FK template fiktif; validasi slug pada tulis dan resolve ulang ketika login. |
| `user_favorites`, `user_recent_pages`, `saved_filters` | Unik `(user_id, resource_key)` pada favorit/recent. Recent `visited_at`, indeks `(user_id, visited_at DESC)`. Filter: owner, resource, name, filters JSONB tervalidasi; cek hak atas record kembali saat membuka. |
| `modules`, `feature_flags`, `settings`, `menu_items`, `dashboard_templates` | Key/slug unik, enabled, `updated_by` nullable, sort order; settings menyimpan value JSONB. Menu memiliki parent nullable; larang siklus di registry. Template: `name_key, category, module_key, version, config, sort_order, enabled`; FK ke modul lewat key unik. Indeks kategori/urutan aktif. Jangan simpan kelas PHP bebas dari input. |
| `dashboard_layouts`, `dashboard_widgets` | Layout: FK `user_id, template_id`, name, integer `version` untuk edit, `schema_version`, is_default. Index unik **parsial** `(user_id,template_id) WHERE is_default`. Widget: FK layout, `instance_key,type,position,options`; unik `(layout_id,instance_key)`. Validasi tipe/izin/ukuran/overlap sebelum ganti semua widget. Hapus layout boleh cascade ke instansnya saja. |
| `media_files` | Owner, disk privat, path unik acak, MIME tervalidasi, bytes ≥ 0, checksum, created_at. Hapus objek fisik **sesudah commit** dengan job yang bisa diulang, bukan sebelum transaksi DB selesai. |
| `audit_logs`, `activity_logs` | Actor FK nullable, action, subject type/id terkontrol, request ID, changes JSONB allowlist, created_at. Indeks actor/waktu, subject/waktu, request ID. Hapus/anonymize akun sesuai kebijakan tanpa menghapus bukti audit secara cascade. |
| `integration_connections`, `webhook_endpoints`, `webhook_deliveries` | Provider dan referensi secret saja; endpoint menyimpan tujuan tervalidasi, status; delivery FK endpoint, event ID, attempts, status, next_retry_at. Unik `(endpoint_id,event_id)`; indeks jadwal retry tertunda. |
| `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks` | Migration driver Laravel; jangan duplikasi tabel di modul. Tabel job domain terpisah dari queue transport agar status queued/failed tetap bisa dibaca saat worker mati. |
| `products`, `orders`, `order_items` | SKU unik, status produk, order kohor dan `paid_at`, currency. Item FK order/product, snapshot SKU, harga unit, diskon/pajak per baris, `quantity > 0`; record lama tetap konsisten saat harga katalog berubah. Indeks order/status/waktu; FK order dan product diberi indeks sesuai drill-down. |
| `payments`, `refunds`, `stock_movements` | FK order/payment dan item refund; jumlah `numeric(20,4)` + currency, key idempotensi unik untuk jenis aksi. Mutasi stok menyebut produk, lokasi, sumber item, jumlah bertanda, alasan. Maks refund kumulatif ≤ kuantitas/nilai barang terbayar; simpan komponen barang/pajak/ongkir terpisah. |
| `knowledge_bases`, `documents`, `document_chunks`, `embedding_jobs` | Basis pengetahuan punya owner; dokumen FK koleksi dan media, versi, checksum, status. Chunk FK dokumen, versi, urutan, teks dan metadata halaman/offset/satuan; unik `(document_id,version,ordinal)`. Job mencatat model/dimensi, versi, status, attempts, key unik; retry tidak menggandakan chunk. |
| `retrieval_queries`, `retrieval_results`, `evaluation_runs` | Query FK actor/koleksi, query input privat, waktu, durasi ms; hasil FK query/chunk, rank ≥1, score, unik `(query_id,rank)`. Run evaluasi punya dataset version, metrik, jumlah contoh, hasil; jangan menyimpulkan skor dari latensi. |
| `ai_providers`, `ai_models`, `ai_requests` | Model unik per provider/version; request FK model dan actor, `tokens_in/out bigint CHECK >=0`, `latency_ms` nonnegatif, status, tarif snapshot per unit + currency nullable. Tarif tidak diketahui = null, bukan nol. Label mock terpisah dari nama model. |
| `conversations`, `messages`, `prompt_templates`, `prompt_versions` | Conversation dan template punya owner. Message FK conversation dan request opsional, role allowlist, teks, status/usage/timestamp. Versi prompt unik `(prompt_template_id,version)`, simpan parameter tervalidasi yang didukung model. |
| `datasets`, `dataset_versions`, `experiments`, `training_runs` | Versi dataset unik, split konsisten; eksperimen menunjuk versi immutable; run menyimpan parameter snapshot, status dan waktu mulai/akhir. Pisahkan kegagalan run dari tidak adanya sampel epoch. |
| `training_metrics`, `model_versions`, `artifacts`, `predictions` | Metric FK run, split, epoch, metric dan value; unik `(run_id,split,epoch,metric)`. Tidak adanya row bukan value 0. Artifact/checkpoint tertaut run/epoch dan checksum file privat, model version menunjuk run, prediction mengikat versi data/model serta status demo. |
| Akademik (tambahan) | `study_programs`, `semesters`, `students`, `lecturers`, `courses`, `classes`, `enrollments`, `class_meetings`, `rooms`: FK eksplisit; unik `(class_id,student_id)`. Jadwal `ends_at > starts_at`. Cegah bentrok ruang dan dosen pada `[start,end)` dalam transaksi; gunakan lock resource ruang/dosen terurut dan cek ulang overlap, bukan hanya validasi form. |

## Invarian transaksi

- Apply template: lock preferensi owner, cek izin/modul, update default dan insert audit dalam satu commit. Tindakan no-op tidak menambah audit perubahan. Jangan membuat FK cascade dari pilihan template ke data domain. Layout: cek versi saat lock dipegang; perbarui widget/versi/audit bersama; gagal 409 tidak menulis sebagian.
- Bayar/refund demo: kunci order dan stok yang relevan dalam urutan stabil, cek idempotency key dan stok/kuantitas tersedia, buat movement dan record keuangan bersama. Simpan signature input agar key sama dengan input berbeda tidak diam-diam diterima. Uji dengan dua koneksi. Produk/order yang sudah direferensikan diarsipkan atau dilindungi `RESTRICT`, bukan dihapus beserta riwayat.
- Dokumen: hitung FTS/embedding hanya untuk versi yang dipilih. Query SQL menyaring status ready, koleksi dan izin sebelum ranking/top-k; cek lagi ketika membuka sitasi. Bila sumber hilang/redacted tampilkan tidak tersedia. Bangun indeks GIN `tsvector` dengan konfigurasi bahasa konsisten dan uji `EXPLAIN` di DB khusus. Instalasi standar tidak memerlukan ekstensi vector.
- pgvector opsional: verifikasi ekstensi tersedia melalui migrator berizin, model embedding, dimensi dan kesesuaian tiap koleksi. Jangan mencampur vector lintas model; re-index ke versi/index baru, validasi recall/latensi/akses terhadap fixture, baru tukar versi aktif secara atomik. Simpan index lama selama masa rollback yang disetujui. Pilih exact/IVFFlat/HNSW berdasarkan pengukuran, bukan default semua koleksi.

## Migrasi, seed dan pemulihan

Urutkan dependency: skema framework → pengguna/akses → registry/preferensi → layout/audit → tabel domain → index dan constraint lintas tabel. Gunakan JSONB untuk konfigurasi fleksibel, bukan menggantikan FK/angka uang atau pencarian utama. Migration yang telah dirilis tidak diedit; tambah migration korektif dan uji upgrade dari versi sebelumnya. Jangan migrasi/reset di boot, login atau saat apply.

Seed lokal/test menggunakan key bisnis stabil, jam tetap dan tanda batch demo eksplisit; upsert hanya kolom yang menjadi milik fixture. Seed dua kali harus memberi jumlah dan checksum domain identik, tidak mereset default/role/password pengguna. Reset hanya subset bertanda pada lingkungan yang lolos allowlist; verifikasi semua FK agar tidak menghapus data bukan demo. DB test dan media uji terpisah dari dev/production. Prosedur recovery lengkap di [deployment](deployment.md); validasi di target restore baru dengan login, rekonsiliasi refund, buka sitasi berizin, hitung checksum dan cek revision layout. Tidak ada migration, seed atau restore yang dijalankan untuk menyusun spesifikasi ini.
