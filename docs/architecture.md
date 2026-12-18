# Arsitektur & panduan ekstensi

**Runtime:** Laravel dan PostgreSQL, form Blade untuk mutasi, Alpine dari Livewire. Browser bukan sumber kebenaran hak akses, nominal, kepemilikan, atau default. `DashboardTemplateController` memakai `TemplateRegistry` dan `DashboardPreferences`; reader data adalah `DashboardPreview`, `DeepLearningPreview`, `AcademicPreview`, serta `RagSourceSearch` untuk pencarian dan sumber. `CustomDashboard`, `CustomWidgetCatalog`, dan `CustomLayoutStore` mengelola layout privat beserta izin widget dan revisi. Lihat [rute runtime](dashboards.md#registri-runtime), [data](database.md), [matriks aktual](progress.md), dan [handoff](handoff.md).

**Target:** diagram dan kontrak di bawah mencakup API v1, adapter domain, dan event yang lebih luas. Runtime hanya mengirim event layout Custom yang dijelaskan di [kontrak komponen](components.md); tidak ada worker indeks atau checkout.

## Alur RAG runtime

`RagSourceSearch` hanya membaca potongan dari `demo_document_chunks` untuk dokumen `ready` pada batch demo milik akun. Sementara itu, [rute unggahan](dashboards.md#rute-rag-runtime) dipisahkan dalam `RagTextUploadController`, yang memeriksa registry, izin unggah dan sesi. `RagTextUploads` memvalidasi dan menyimpan byte, mengalokasikan versi, serta menghitung potongan saat detail dibuka; `RagUploadHistory` hanya membaca metadata dengan paginasi. Kedua jalur tidak berbagi sumber data: file yang tersimpan dan dapat dipratinjau belum menjadi sumber siap dicari. Tidak ada worker atau panggilan provider pada alur ini.

Pemisahan membantu mempertahankan Preview tanpa aksi tulis dan menjaga kepemilikan di query, bukan hanya di Blade. Lihat [skema/runtime](database.md#unggahan-rag-runtime), [konfigurasi disk](configuration.md#disk-unggahan-rag-runtime) dan [kontrol akses](security.md#unggahan-dan-riwayat-rag-runtime).

## Arsitektur target

```text
Browser (HTML Blade + Alpine tunggal + Livewire + aset Vite lokal)
  | session/CSRF atau token Sanctum untuk API
  v
Route kanonik -> auth + throttle -> validasi -> policy + scope query
  |                                 |
  +-> query baca berizin             +-> action domain dalam transaksi
      |                                  |     |
      v                                  v     +-> audit tersaring
   DTO / resource                 PostgreSQL    +-> job/event setelah commit
      |                                         |
      +-> Blade / JSON                 worker -> adapter mock -> hasil privat
```

### Struktur dan tanggung jawab

| Lokasi target | Tanggung jawab | Batas yang dijaga |
|---|---|---|
| `app/Modules/{Domain}/{Models,Actions,Queries,Policies,Data,Providers}` | Aturan domain, pendaftaran route/migration/seeder/tes | Controller lain memakai action/query publik modul, bukan menulis tabel internal langsung. |
| `app/Contracts`, `app/Services`, `app/Jobs` | Kontrak integrasi, registry tervalidasi, eksekusi asinkron | Jangan memanggil provider jaringan dari Blade atau ketika resolve registry. |
| `app/Http/{Controllers,Requests,Resources}`, `app/Livewire` | Validasi input, cek policy, delegasi ke action yang sama untuk web/API | Tidak menyalin logika transaksi ke tiga entry point. Validasi ulang properti Livewire saat submit. |
| `app/View/Components`, `resources/views/{layouts,components/yatu,dashboards,modules,auth,errors}` | Markup, slot, aksesibilitas | Render data DTO; jangan memuat relasi per baris. |
| `resources/css/{tokens,themes,components,motion}`, `resources/js/{core,components,charts,motion}` | Token bersama, init/cleanup listener, import selektif | Satu sumber Alpine (misalnya yang dibundel Livewire); jangan juga `Alpine.start()` sendiri. |
| `config`, `lang/{en,id}`, `routes/{web,api,console}.php` | Registry dan defaults, label, rute publik/privat/CLI | Tidak resolve nama kelas dari slug; `env()` hanya di config. |
| `database/{migrations,factories,seeders}`, `tests/{Unit,Feature,Browser}` | Entitas bersama, fixture deterministik dan regresi | Migration domain hanya didaftarkan sekali. Pisah DB test dari dev. |

**Pilihan stack:** Blade SSR untuk shell, landing dan tautan langsung; Livewire untuk mutasi dan query server; Alpine untuk state singkat; Tailwind untuk utilitas yang dipetakan ke token; Vite untuk bundle lokal; Lucide untuk ikon; Chart.js hanya pada visualisasi; SortableJS dan FullCalendar pada halaman terkait. Editor, PDF dan kalender bukan bagian bundle galeri. Tidak menambahkan React/Vue/Angular, Bootstrap, jQuery, Flutter, CDN atau microservice untuk melengkapi demo.

### Siapa memiliki state?

| State | Pemilik | Pemulihan/lifecycle |
|---|---|---|
| `q`, category, sort, favorites, page, view, selected | URL tervalidasi; server memproyeksikan hasil berizin | Back/Forward memulihkan koleksi. Hilangnya `selected` dari hasil menutup panel, bukan otomatis apply. |
| Scroll, fokus pemicu, buka/tutup sidebar/palet/drawer, draft tema | Alpine per mount; seleksi lokal hanya proyeksi URL | Simpan pemicu sebelum modal, pulihkan ke hasil terdekat jika pemicu hilang. Cleanup observer, debounce, listener di tepi navigasi. |
| Default, tema tersimpan, favorit, filter, layout dan revision | PostgreSQL, key pengguna berasal dari sesi | Perubahan dikonfirmasi server; storage browser bukan otoritas. Cache privat bervariasi per user/izin/locale/preset. |
| Hasil query, error field, pagination, mutasi | Livewire/controller memanggil query/action | Abaikan response untuk request usang. Simpan error penting saat toast hilang. |
| Role, status akun, flag modul | Basis data dan policy; cek lagi pada setiap aksi | Invalidasi cache izin ketika akses berubah. Menyembunyikan tombol tidak mengamankan URL. |

### Transaksi pemilihan template

1. Galeri menyelesaikan `Showcase/Extended ∩ enabled ∩ authorized` sebelum mencari, menghitung kategori dan menampilkan Included Pages. Keadaan modul yang tidak bisa diakses hanya dijelaskan jika informasi prasyarat itu sendiri boleh terlihat; rute tersembunyi tidak memberi oracle.
2. Kartu dan panel memanggil satu `ApplyDefaultDashboard` dengan actor tersesi dan slug allowlist. Preview menjalankan query demo read-only terpisah; tidak memanggil action apply atau membuat job.
3. Dalam transaksi, baca/serialisasi preferensi pengguna (buat baris unik secara aman saat pertama kali), validasi modul dan policy terkini. Jika target sudah sama, kembalikan sukses tanpa audit kedua. Untuk perubahan nyata, tulis default dan audit yang menyimpan old/new serta request ID. Rollback keduanya jika gagal. Jangan mencegah double submit hanya dengan tombol disabled.
4. Sesudah commit, emit `yatu:template-applied`, arahkan ke `dashboards.show`. Pada login, resolver menguji akses lagi: default valid → dashboard; alias `gallery` atau belum dipilih → galeri; default yang dicabut → `general` bila diizinkan, selain itu galeri. Bila tidak ada template berizin tampilkan empty state, bukan redirect loop.
5. Penggantian dashboard tidak menulis tabel role, dokumen, modul, stok atau schema. Jika pengguna meminta modul tambahan, gunakan permintaan akses yang terpisah dan berizin; jangan otomatis mengaktifkannya.

### Query, integrasi dan job

- Buat satu objek filter immutable per permintaan (rentang UTC setengah terbuka, owner/scope, currency, sort allowlist). KPI, chart, tabel, CSV dan XLSX menerimanya. Batch besar dijalankan worker; cek hak saat enqueue, execute **dan download**. Beri tabel alternatif untuk seri chart.
- Kontrak `DocumentProcessor`, `EmbeddingProvider`, `VectorStore`, `Retriever`, `LlmProvider`, `Inference`, `TrainingJob` mengembalikan DTO typed dengan status, id, model/versi, units dan provenance. Adapter default deterministik: masukan/fixture/version sama memberi hasil sama. Status worker berhenti = queued, bukan ready buatan.
- Job hanya membawa ID yang diperlukan, membaca ulang record yang diizinkan, memeriksa versi dan cancellation. Gunakan kunci idempotensi/constraint serta transaksi untuk efek di DB. Retry terbatas dengan backoff untuk operasi aman; timeout, failed dan cancelled eksplisit. Event setelah commit mencegah worker membaca data belum tersimpan. Pengiriman webhook unik per endpoint/event, signature dan jendela waktu, redaksi saat gagal.
- Simpan thumbnail setelah render fixed viewport dari demo sintetis, bukan capture sesi pengguna. Key cache minimal slug, versi fixture, versi tampilan dan locale bila teks berbeda. Bila gagal, gunakan fallback dengan ukuran sama; invalidate saat fixture/tema dasar berubah.

### Notifikasi dan preferensi kanal

Simpan notifikasi database untuk penerima yang ditentukan server, dengan judul terlokalisasi, `created_at`, `read_at` nullable dan tujuan lokal yang diperiksa lagi saat dibuka. Angka di lonceng menghitung semua baris belum dibaca milik pengguna, bukan jumlah baris pada halaman pertama. Mark one/all memperbarui hanya baris pemanggil yang `read_at` masih null; pengulangan tidak membuat notifikasi tambahan. Jika tujuan tak lagi tersedia, jangan mempertahankan cuplikan privat pada daftar. Tampilkan feedback dalam shell tanpa memindahkan fokus.

Polling hanya ketika tab terlihat dan sesi aktif; hentikan pada logout, abort request lama saat unmount, hormati `Retry-After` dan perlambat setelah kegagalan. Preferensi kanal menentukan apakah pemberitahuan opsional masuk database/email; pemberitahuan keamanan wajib dijelaskan terpisah dan tidak bisa dimatikan melalui impor preferensi umum. Pada demo, email hanya simulasi lokal. Bukti minimal: mark one, mark all, dua akun, perubahan jumlah di tab lain saat kembali aktif, sesi habis dan worker belum berjalan.

### Resep: satu dashboard, submenu dan widget tanpa mengubah layout

Contoh menggunakan **RAG / LLM** yang memang termasuk rilis, bukan modul contoh tambahan:

1. Daftarkan modul `rag-llm` beserta provider eksplisit. Buat migration/seed dokumen dan retrieval sintetis dengan ownership. Tambah policy dan permission `dashboards.rag-llm.view`, `rag-llm.documents.view`, serta izin sumber widget `rag.retrieval.view` (bukan sinonim). Beri role fixture izin minimum secara eksplisit.
2. Tambah widget `rag.queries` di `config/widgets.php`: label key EN/ID, versi schema, komponen resmi `stat-card`, provider yang dipetakan ke kelas query tetap, 3 kolom/1 baris, min 2, refresh 0, resizable, batas grid. Query menghitung retrieval berizin dalam interval filter; tidak mengarang angka. Tes nol vs null dan kebijakan saat permission dicabut.
3. Tambah definisi `rag-llm` di `config/dashboards.php`: `ai-data`, ikon `brain`, module key, sort order 2, range `30d`, `rag.queries`, features, 14 page key serta thumbnail. Sync metadata melalui seeder/upsert terkontrol tanpa menimpa override akun. Gunakan rute bersama `dashboards.show` dengan parameter `slug`; jangan copy shell.
4. Daftarkan halaman `documents` sebagai handler allowlist milik modul. Rute `/modules/rag-llm/documents`, nama `modules.rag-llm.documents.index`, label `nav.rag-llm.documents`, izin `rag-llm.documents.view`. Tambahkan nav child, entry panel dan shortcut yang merujuk **route yang sama**. Cek policy item pada detail file; menu tidak memberi hak download.
5. Tambah kontrak provider, fixture, tes policy/404, deep link, hitungan setelah izin, locale, validasi ikon Lucide saat build dan screenshot halaman demo. Jalankan validator untuk duplicate ID/slug, parent cycle, handler/provider hilang, widget tak dikenal, halaman tanpa route/label/policy. Tidak mengekspos item sampai seed, aksi, terjemahan dan tesnya siap.

Gunakan [database](database.md), [konfigurasi](configuration.md) dan [OpenAPI](api.yaml) untuk detail skema. Perubahan besar pada batas modul atau otoritas state memerlukan catatan keputusan.
