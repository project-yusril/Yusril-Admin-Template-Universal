# Menu kerja YATU

**Status: spesifikasi target 1.0.0, bukan implementasi atau bukti akses.** Inventaris ini mengikuti bagian 5 spesifikasi pengguna. Label bahasa Inggris dipertahankan agar nama menu dapat dicocokkan dengan registri dan terjemahan EN/ID. Setiap nama yang dipisahkan koma di kolom Submenu adalah satu halaman atau tab beralamat tetap, bukan sekadar judul kartu.

## Menemukan halaman

Navigasi memuat **Dashboard**, **Dashboard Templates**, **Analytics**, **Reports**, **Activity Logs**, **Notifications**, **Modules**, **Components**, **System** dan **Developer**. Pada instalasi awal hanya grup Templates yang terbuka. Setelah navigasi, buka leluhur rute aktif dan tandai satu halaman dengan `aria-current="page"`. Saring berdasarkan preset, modul aktif dan izin; gunakan **More** untuk katalog panjang. Extended mengungkap grup yang diizinkan, bukan menambahkan hak akses. Daftar [dashboard](dashboards.md) berbeda dari daftar halaman kerja: misalnya `erp-inventory` merangkum data dari modul `erp` dan `inventory`.

## Inventaris grup kerja Extended

| Grup / ikon Lucide | Kunci modul | Submenu | Interaksi yang membedakan |
|---|---|---|---|
| Home / house | home | Welcome, Quick Start, Favorites, Recently Viewed | sematkan dan hapus riwayat sendiri |
| Reports / files | reports | Library, Builder, Schedules, Export History | pilih kolom, pratinjau, antrekan ekspor |
| E-Commerce / shopping-bag | ecommerce | Products, Categories, Attributes, Variants, Brands, Orders, Customers, Carts, Payments, Invoices, Refunds, Coupons, Promotions, Shipping, Reviews, Inventory, Sales Reports | SKU unik, rincian order, transisi status tervalidasi |
| POS / store | pos | Terminal, Registers, Transactions, Receipts, Sessions, Payment Methods, Returns, Daily Closing, Reports | keranjang, diskon, bayar simulasi dan cetak |
| CRM / contact | crm | Contacts, Companies, Leads, Opportunities, Pipeline, Activities, Follow-ups, Segments, Reports | seret peluang atau ubah dengan keyboard |
| ERP / building-2 | erp | Departments, Vendors, Purchase Orders, Sales Orders, Approvals, Costs | persetujuan pesanan contoh |
| Finance / wallet | finance | Accounts, Transactions, Income, Expenses, Budgets, Invoices, Bills, Payments, Cash Flow, Reports, Journal, Ledger | jumlahkan per mata uang, cek jurnal seimbang |
| Inventory / boxes | inventory | Items, Categories, Suppliers, Purchases, Stock In, Stock Out, Transfers, Adjustments, Alerts, Warehouses, Locations, Reports | mutasi atomik dan cegah stok negatif |
| HR / users-round | hris | Employees, Departments, Positions, Attendance, Leave, Payroll, Recruitment, Performance, Reports | filter departemen dan persetujuan cuti |
| Academic / graduation-cap | academic | Faculties, Study Programs, Students, Lecturers, Courses, Curriculum, Semesters, Classes, Schedules, Attendance, Grades, Reports | filter Informatika dan deteksi bentrok jadwal |
| LMS / book-open | lms | Courses, Lessons, Materials, Assignments, Quizzes, Question Bank, Enrollments, Progress, Certificates, Reports | simpan kemajuan dan hasil kuis |
| Research / microscope | research | Projects, Teams, Grants, Publications, Milestones | kaitkan luaran ke proyek |
| Healthcare / heart-pulse | healthcare | Services, Appointments, Queue, Visits, Reports | panggil antrean fiktif |
| Projects / kanban | projects | Projects, Tasks, Subtasks, Board, Gantt, Milestones, Members, Time Tracking, Calendar, Reports | ubah assignee dan deadline |
| Communication / messages-square | communication | Chat, Inbox, Email Demo, Contacts, Announcements, Notifications | baca, tandai, balas lokal |
| CMS / file-text | cms | Pages, Posts, Categories, Tags, Comments, Media, Navigation, SEO, Revisions | bandingkan dan pulihkan revisi demo |
| Helpdesk / headset | helpdesk | Tickets, Categories, Priorities, Statuses, Agents, Knowledge Base, SLA, Feedback, Reports | balas dan tutup tiket |
| Logistics / truck | logistics | Shipments, Carriers, Tracking, Exceptions, Delivery History | timeline status pengiriman |
| AI / LLM / brain | rag-llm | Overview, Chat, Knowledge, Documents, Models, Training, Evaluation, Datasets, Playground, Settings, Embeddings, Retrieval, Usage, Logs | 14 halaman panel referensi, gunakan ulang halaman terkait di bawah |
| RAG / database | rag | Knowledge Bases, Documents, Upload, Extraction, Chunking, Embeddings, Index Jobs, Vector Collections, Search, Retrieval, Reranking, Pipeline, Playground, Sessions, Citations, Evaluation, Logs | telusuri jawaban hingga sumber dan halaman |
| LLM / bot | llm | Providers, Credentials, Models, Parameters, Prompts, Versions, Playground, Conversations, Tokens, Costs, Comparison, Evaluation, Fine Tuning, Inference Logs | bandingkan prompt pada input sama |
| Generative AI / sparkles | generative-ai | Studio, Templates, Generations, Gallery, Usage | simpan variasi hasil demo |
| Agents / workflow | agents | Registry, Builder, Tools, Permissions, Memory, Workflows, Runs, Approvals, Evaluation | jeda di langkah yang butuh persetujuan |
| ML / brain | ml | Datasets, Versions, Preprocessing, Features, Experiments, Hyperparameters, Training, Models, Evaluation, Deployment, Predictions, Drift, Reports | bandingkan eksperimen dengan split sama |
| Deep Learning / network | deep-learning | Datasets, Architecture, Experiments, Jobs, Epochs, Loss, Accuracy, Learning Rate, GPU, Checkpoints, Artifacts, Evaluation, Inference, Deployments | inspeksi epoch dan checkpoint |
| Vision / scan-eye | vision | Images, Annotation, Detection, Classification, Segmentation, OCR, Predictions, Evaluation | sesuaikan overlay saat zoom |
| NLP / languages | nlp | Corpora, Classification, Sentiment, Entities, Summary, Translation, Similarity, Evaluation | sorot entitas pada teks contoh |
| Data / chart-line | analytics | Sources, Explorer, Preview, Quality, Query Builder, Visualization, Reports, Schedules, Exports | builder dengan operator yang diizinkan |
| Data Science / flask-conical | data-science | Experiments, Notebooks, Statistics, Features, Correlation, Comparison | bandingkan distribusi, notebook hanya metadata |
| Automation / zap | automation | Workflows, Builder, Triggers, Actions, Conditions, Schedules, History, Failures, Retry Queue | validasi alur, dry run dan jejak langkah |
| Bots / bot | bots | Registry, Configuration, Commands, Conversations, Channels, Webhooks, Activity, Analytics | pengujian lokal tanpa pengiriman keluar |
| API / cable | api | Endpoints, Keys, Tokens, Playground, Requests, Rate Limits, Webhooks, Deliveries, Documentation, Logs | revoke token dan kirim request sandbox |
| Integrations / plug | integrations | Registry, AI Providers, Python, Go, Storage, Email, Notifications, Connection Tests | status koneksi dan kegagalan tersamarkan |
| IoT / radio | iot | Devices, Sensors, Telemetry, Rules, Alerts | pilih perangkat dan satuan |
| User Management / users | users | All Users, Create User, Profiles, Groups, Roles, Permissions, Permission Matrix, Invitations, Sessions, Login History | cari, undang, ubah peran dan cabut sesi |
| System & Settings / settings | settings | General, Branding, Appearance, Navigation, Dashboards, Modules, Feature Flags, Localization, Timezone, Currency, Email, Notifications, Storage, Security, Integrations | preview, apply, reset, impor dan ekspor konfigurasi aman |
| Monitoring / activity | monitoring | Health, CPU, Memory, Disk, GPU, Database, Queue, Cache, Scheduler, API, Services | durasi, sumber data dan last seen |
| Logs / scroll-text | logs | Activity, Audit, Authentication, Security, Incidents, Application, Errors, API, Jobs, Exports | baca saja, filter waktu dan request ID |
| Maintenance / wrench | maintenance | Cache, Queues, Failed Jobs, Backup History, Restore Guide, Maintenance Mode, System Info | hanya tindakan berizin yang didukung, panduan restore baca saja |
| Developer / code-2 | developer | Playground, Tokens, Colors, Typography, Spacing, Icons, Motion, API Explorer, JSON Formatter, Config, Modules, Widgets, Routes, Changelog, Documentation | salin contoh, tampilkan konfigurasi yang sudah disaring |

## Kontrak alamat dan izin

| Unsur | Pola kanonik | Contoh: Export History di Reports |
|---|---|---|
| URL halaman | `/modules/{module}/{page}` | `/modules/reports/export-history` |
| Nama rute daftar/tab | `modules.{module}.{page}.index` | `modules.reports.export-history.index` |
| Kunci terjemahan | `nav.{module}.{page}` | `nav.reports.export-history` |
| Izin baca | `{module}.{page}.view` | `reports.export-history.view` |

`{module}` adalah kunci stabil di tabel, `{page}` adalah slug label anak dalam kebab-case: `AI Providers` menjadi `ai-providers`, `Follow-ups` menjadi `follow-ups`, `SLA` menjadi `sla`. Jangan membentuk slug dari terjemahan aktif. Untuk aksi, ganti akhiran `view` dengan `create`, `update`, `delete`, `export`, `approve` atau `run` **hanya jika aksi tersebut tersedia**. Misalnya `academic.reports.view` tidak cukup untuk `academic.reports.export`.

Tolak akses secara default. Periksa autentikasi, izin aksi, status modul serta lingkup record pada setiap permintaan server, termasuk URL langsung, aksi Livewire, unduhan dan ekspor. Menyembunyikan tombol tidak menggantikan pemeriksaan ini. Viewer membaca sumber berizin dan menyimpan preferensi sendiri; Analyst mengolah laporan dan mengekspor bila diizinkan; Operator mengubah record penugasannya; Manager menyetujui dalam lingkupnya. Developer mengelola playground sandbox; Administrator mengelola akun dan modul sesuai kewenangan; Super Admin mengelola konfigurasi global. Cegah eskalasi peran sendiri dan penghapusan admin terakhir.

## Kontrak menurut jenis halaman

| Jenis | Perilaku penerimaan |
|---|---|
| Resource | Sediakan daftar berfilter, detail, formulir dan aksi sesuai izin. Kaitkan detail dan perubahan dengan record yang dipilih. |
| Laporan | Parameter yang sama membatasi ringkasan, rincian saat drill-down dan ekspor. Periksa izin unduh dan setiap record lagi. |
| Log | Cari dan buka detail dalam lingkup waktu dan request ID; tidak ada aksi edit. Rahasia dan token harus disamarkan. |
| Builder | Edit draf, pratinjau, simpan atau batal. Batal tidak mengubah versi tersimpan. |
| Playground | Sediakan input, contoh, run, hasil dan reset. Operasi demo memakai adapter lokal berlabel **Demo Data**. |
| Pengaturan | Validasi sebelum menyimpan, tandai perubahan belum disimpan, dan minta konfirmasi sebelum reset. |

## Menambah submenu tanpa menggandakan halaman

Daftarkan induk, kunci modul, slug, terjemahan EN/ID, ikon, izin dan handler dalam registri yang diizinkan. Petakan secara eksplisit ke controller atau Livewire; jangan membentuk nama kelas dari input. Pakai ikon anak bersama sesuai fungsi: `list`, `plus`, `settings`, `history`, `chart-column`, `file-text`. Pintasan seperti **Activity Logs** harus menunjuk rute halaman yang sama (`modules.logs.activity.index`), bukan salinan dengan judul baru. Gunakan ulang handler dan kebijakan halaman terkait di panel AI / LLM.

Sebelum entri diterbitkan, cek keunikan pasangan modul/slug dan ID menu, resolusi rute dan ikon, kedua terjemahan, dependensi, serta ketiadaan siklus induk. Uji tautan langsung sebagai pengguna berizin dan tanpa izin; menu, pencarian, status aktif dan akses server harus konsisten. Untuk perilaku rinci di enam domain, lihat [alur domain](domain-flows.md).

## Menutup celah antara daftar dashboard dan menu kerja

Tidak setiap slug dashboard ada sebagai kunci grup kerja. **Jangan mengarang** `/modules/sales/targets` atau `/modules/security/alerts` dari nama kartu. Berikut usulan pengaitan pada rilis pertama; sahkan aksi domain yang belum punya handler sebelum menerbitkan kartunya. Akses dashboard tetap `dashboards.{slug}.view`, tidak pernah menyiratkan akses aksi di kolom ketiga.

| Dashboard | Halaman yang digunakan kembali | Batas dan keputusan implementasi |
|---|---|---|
| `sales` | `ecommerce.sales-reports` dan detail target pada dashboard Sales | Target adalah record versi/periode Sales. Perubahan target demo memerlukan izin update tersendiri; jangan mengubah harga produk atau order. |
| `accounting` | `finance.journal`, `finance.ledger` | Drill-down ke entri jurnal berizin; saldo debit/kredit diperiksa per mata uang. |
| `warehouse` | `inventory.warehouses`, `inventory.locations`, `inventory.transfers` | Kapasitas lokasi dan transfer harus berasal dari gudang yang sama dengan filter. |
| `bi` | `analytics.reports`, `analytics.quality`, `analytics.schedules` | Link drill-down membawa rentang dan sumber berizin, bukan ekspor tanpa pemeriksaan. |
| `infrastructure` | `monitoring.cpu`, `monitoring.memory`, `monitoring.services`, `logs.incidents` | Labeli sumber sintetis; akses monitoring tidak otomatis memberi hak membaca detail insiden. |
| `security` | `logs.security`, `logs.authentication`, `logs.incidents` | Tinjauan alarm menyimpan keputusan terpisah saat diizinkan; riwayat log tetap baca-saja. |
| `erp-inventory` | `erp.purchase-orders`, `inventory.items`, `inventory.stock-in`, `inventory.stock-out` | Deklarasikan dependensi widget per modul; mutasi persediaan harus lewat action atomik Inventory. |
| `general`, `custom` | `home.welcome`, `home.recently-viewed`; editor pada dashboard Custom | Overview menyaring modul milik akun. Custom hanya merender widget registry yang diizinkan, bukan membuka seluruh katalog modul. |

Tentang izin dan tautan: shorthand `inventory.items` di tabel berarti nama halaman `modules.inventory.items.index` (izin baca `inventory.items.view`), **bukan** permission wildcard. Dependensi dashboard yang wajib ditentukan eksplisit; widget atau tautan opsional dapat disembunyikan bila sumbernya tidak diizinkan, tanpa mengubah konfigurasi sistem.
