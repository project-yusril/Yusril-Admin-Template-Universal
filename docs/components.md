# Katalog dan kontrak komponen YATU

**Handoff rilis 1.0.0, bagian 6 dan 8 spesifikasi.** Daftar ini menentukan apa yang perlu dapat dibuka, dicoba dan diuji; bukan daftar komponen yang sudah tersedia. Nama tampilan di bawah sengaja mempertahankan label Inggris dari spesifikasi. Sediakan padanan ID dan EN tanpa mengubah alamat, ID, atau nama event. Lihat juga [token dan aksesibilitas](design-system.md), [perilaku galeri](gallery.md) dan [gerak](motion.md).

## Inventaris Components

Setiap nama setelah kolom grup adalah satu submenu atau tab dengan tautan langsung `GET /ui/{group}/{component}`. Gunakan kunci grup di bawah dan slug kebab-case yang terdaftar, bukan hasil menerjemahkan label saat render. Misalnya `/ui/inputs/date-range`, `/ui/charts/precision-recall` dan `/ui/errors/419`. `Modal` pada Feedback mendemokan dialog; `Modal` pada Form layouts mendemokan susunan formulir di dalamnya. Keduanya memakai primitif dialog yang sama.

| Grup | Kunci URL | Ikon Lucide | Nama contoh wajib |
|---|---|---|---|
| UI Components | `ui-components` | `blocks` | Typography, Colors, Icons, Avatar, Avatar Group, Badge, Chip, Button, Icon Button, Button Group, Link, Card, Divider, List, Tooltip, Popover |
| Navigation | `navigation` | `compass` | Sidebar, Topbar, Breadcrumb, Tabs, Segmented Control, Pagination, Stepper, Accordion, Dropdown, Context Menu, Tree, Command Palette |
| Feedback | `feedback` | `bell` | Alert, Toast, Notification, Dialog, Confirm, Modal, Drawer, Progress, Spinner, Skeleton, Empty, Error, Success, Offline |
| Forms & Tables | `forms-tables` | `table` | Basic, Advanced, Editable, Expandable, Tree Table, Virtual Table, Form Examples, Validation |
| Inputs | `inputs` | `text-cursor-input` | Text, Textarea, Number, Password, Email, Search, Phone, URL, Currency, Percentage, Select, Multi Select, Combobox, Autocomplete, Checkbox, Radio, Switch, Slider, Range, Date, Date Range, Time, DateTime, Color, OTP, Tags, Rating, Upload, Dropzone |
| Form layouts | `form-layouts` | `panels-top-left` | Vertical, Horizontal, Inline, Grid, Multi-column, Modal, Drawer, Wizard, Dynamic, Repeater, Conditional, Nested, Async Validation, Error Summary |
| Data display | `data-display` | `panels-top-left` | KPI, Timeline, Activity Feed, Calendar, Kanban, Gantt, File Tree, JSON, Code, Diff, Log Viewer |
| Advanced | `advanced` | `layers` | Carousel, Gallery, Image Viewer, Document Viewer, PDF, File Manager, Sortable Grid, Resizable Panels, Split View, Dashboard Builder, Rich Text, Markdown, Workflow Canvas, Chat, Streaming Text, Citations, Annotation |
| Charts | `charts` | `chart-column` | Line, Area, Bar, Horizontal Bar, Stacked, Pie, Doughnut, Radar, Polar Area, Scatter, Bubble, Mixed, Sparkline, Heatmap, Gauge, Funnel, Waterfall, Treemap, Histogram, Box Plot, Correlation, Confusion Matrix, ROC, Precision-Recall, Loss, Learning Rate, Embedding Projection, Resource Monitor, Time Series |
| Pages | `pages` | `files` | Profile, Account, Search Results, FAQ, Help, Contact, Terms, Privacy, Blank, Coming Soon, Maintenance, Offline, Print |
| Auth | `auth` | `lock` | Login, Register, Forgot Password, Reset Password, Verify Email, Two Factor, Recovery Codes, Lock Screen, Session Expired |
| Errors | `errors` | `triangle-alert` | 400, 401, 403, 404, 419, 422, 429, 500, 503 |
| Layouts | `layouts` | `layout-grid` | Vertical, Horizontal, Collapsed, Compact, Boxed, Full Width, Two Columns, Three Columns, Split, Fullscreen, Auth, RTL |

## Apa yang harus bisa dicoba di setiap URL

1. Buka URL langsung atau muat ulang: tampilkan judul contoh, grup aktif, kegunaan dan demo interaktif memakai **komponen produksi**, bukan tiruan khusus katalog. Tunjukkan dampak nyata satu interaksi, misalnya memilih baris atau memperluas detail.
2. Dekatkan demo dengan tabel `prop | tipe | nilai awal | batas/nilai sah`, nama slot dan isi yang diterima, serta event, payload dan waktu pengiriman. Jika tidak ada event, tulis “Tidak ada”. Bedakan masukan wajib, opsional, kosong dan nol.
3. Sertakan contoh Blade minimal yang dapat dipakai, dengan data contoh atau penjelasan variabelnya. Tombol **Copy** menyalin kode, bukan hasil render. Umumkan “Kode disalin” hanya setelah berhasil; jika clipboard ditolak, pertahankan kode yang bisa diseleksi dan tawarkan salin manual.
4. Sediakan contoh terang/gelap, cara pakai papan ketik dan, bila relevan, kondisi memuat, kosong, gagal dengan pemulihan, dan dinonaktifkan. Perlihatkan perbedaan `readonly` (nilai masih dapat dibaca/disalin) dan `disabled` (tidak menerima aksi). Chart besar, editor, kalender dan PDF dimuat saat diperlukan.
5. Contoh Errors berada di sandbox yang menampilkan desain tanpa membuat katalog rusak. Rute error asli tetap mengembalikan status HTTP sebenarnya. Contoh Register tidak mengirim pendaftaran dan tidak mengaktifkan registrasi publik.

## Antarmuka Blade `x-yatu.*`

Gunakan props bertipe, slot bernama, dan atribut HTML aman. Escape teks, validasi ikon/varian/URL terhadap daftar yang diizinkan; jangan mengubah string pengguna menjadi atribut handler, nama kelas PHP, atau markup mentah. Atribut seperti `aria-*`, `id` dan binding Livewire dari template tepercaya harus mencapai elemen interaktif yang tepat. Tabel berikut memberi kontrak minimum; nilai awal tambahan yang diusulkan untuk handoff tidak menggantikan konfigurasi tema atau kebijakan server.

| Keluarga | Props dan tipe | Batas, slot, dan perilaku |
|---|---|---|
| `layout.app`, `sidebar`, `topbar`, `footer` | `title: string`, `breadcrumbs: list`, `navigation: list`, `activeRoute: string`, `collapsed: bool`, `density: enum` | Baca konfigurasi shell, awal comfortable/tidak dilipat. Slot `actions`, `content`, `aside`; satu `main`, satu rute aktif. Navigasi hanya yang berizin. |
| `button`, `icon-button` | `variant: enum`, `size: enum`, `icon: string?`, `iconPosition: start/end`, `loading, disabled: bool`, `type: enum` | Varian primary/secondary/outline/ghost/link/success/danger; ukuran xs/sm/md/lg/xl. `type=button` kecuali submit/reset eksplisit. Slot isi untuk label; ikon saja wajib nama aksesibel. Loading mempertahankan ukuran dan menahan aktivasi ulang. |
| `card`, `template-card` | `title, subtitle: string`, `thumbnail: URL lokal?`, `tags: list`, `selected, favorite, collapsible: bool`, `padding: token` | Slot `header/body/footer/actions`. Sinyal lokal `select`, `preview`, `apply`, `favorite` membawa ID kartu; `apply` baru permintaan membuka konfirmasi. `favorite` menyatakan keadaan tujuan. Tombol bersaudara, bukan bertumpuk. |
| `stat-card` | `title: string`, `icon: string?`, `value, previous: number?`, `unit: string?`, `precision: int`, `format: enum`, `trendDirection: enum`, `lowerIsBetter: bool`, `sparkline: list?`, `duration: ms`, `animated: bool` | `format` misalnya number/percent/currency; format sesuai locale. Jangan simpulkan arah baik dari tanda delta saja. `null` berarti belum ada data, `0` nilai sah; pembanding nol tidak menghasilkan persentase tak hingga. Counter tunduk pada preferensi gerak. |
| `field`, `input`, `select`, `upload` | `id, name, label: string`, `value: sesuai jenis`, `required, disabled, readonly, multiple: bool`, `hint, error: string?`, `options: list`, `accept: list/string`, `maxBytes: int` | Hubungkan `label` dan kontrol; gabungkan ID hint/error pada `aria-describedby`, tandai input salah dengan `aria-invalid`. `multiple` mengubah nilai tunggal menjadi daftar. `accept` untuk pemilih berkas, bukan pengganti validasi server atas tipe dan ukuran. |
| `data-table` | `columns, rows: list`, `rowKey: string`, `sort, filters: map`, `page, perPage, total: int`, `selectedIds: list`, `density: enum`, `sticky: bool`, `rowActions, bulkActions, exportFormats: list` | `rowKey` unik dan stabil, bukan indeks halaman. Awal `page=1`, `perPage=25`, `selectedIds=[]`. Header urut mengungkap `aria-sort`; nama aksi menyebut barisnya. Kontrak data besar di bawah. |
| `modal`, `drawer` | `open: bool`, `title, description: string`, `size, placement: enum`, `closeOnEscape, dismissible: bool`, `initialFocus, returnFocus: referensi elemen?` | Awal tertutup. Nama dialog dari judul; Escape sesuai kebijakan, selalu ada jalan keluar yang dapat dipakai. Simpan pemicu sebelum buka. Trap fokus dan buat latar inert **hanya** saat dialog modal; panel desktop tidak mengunci Tab. |
| `tabs`, `accordion` | `items: list`, `activeId: id?`, `orientation: horizontal/vertical`, `disabledIds: list`, `lazy, multiple: bool` | ID stabil. Tabs: panah sesuai sumbu, Home/End ke ujung; Enter/Space mengaktifkan dalam mode manual. Accordion: Tab antar-header, Enter/Space buka/tutup, panah/Home/End untuk pindah header bila didukung. `multiple` untuk beberapa panel accordion, bukan beberapa tab aktif. |
| `chart` | `type: enum`, `labels, datasets: list`, `units: string/list`, `options: map`, `height: dimensi positif`, `legend, tooltip, loading: bool`, `accessibleSummary: string`, `tableAlternative: data/slot` | Gunakan seri dan satuan yang sama untuk chart, ringkasan dan tabel. Jangan bedakan seri dengan warna saja. Tawarkan alternatif untuk detail yang muncul saat hover. Hancurkan instance saat unmount. |
| `toast`, `alert` | `id: string`, `type: enum`, `title, message: string`, `duration: ms`, `action: aksi?`, `persistent: bool` | Awal 4000 ms; jeda saat hover/fokus. Error penting tetap tersedia sampai ditutup/ditangani; jangan hilangkan satu-satunya cara Retry bersama timer. Umumkan hasil biasa tanpa memindahkan fokus. |
| `chat`, `citation` | `messageId: id`, `role, status: enum`, `content: string`, `sources: list`, `model: id?`, `usage: map?`, `timestamp: waktu` | Markdown disanitasi; izinkan skema URL aman, periksa izin saat membuka sumber. Stream dapat dihentikan, bukan pengumuman setiap token. Bila tidak ada sumber, nyatakan itu tanpa membuat sitasi. |
| `progress`, `skeleton`, `empty-state` | `value: number?`, `max: number`, `label: string`, `shape: enum`, `rows: int`, `retry, action: aksi?` | `max>0`, nilai diketahui 0..max. `value=null` berarti progres tak diketahui, jangan isi 0%. Skeleton mengisi dimensi hasil, bukan isi aksesibel palsu. Empty menjelaskan alasan dan satu tindakan yang relevan. |

Contoh kontrak pemanggilan di tampilan Livewire: `$total` dan `$previous` adalah angka mentah atau null; `confirmTemplate` harus memvalidasi izin dan transaksi di server, bukan mengandalkan tombol nonaktif.

```blade
<x-yatu.stat-card title="Total queries" :value="$total" :previous="$previous"
    format="number" icon="database" :animated="true" />
<x-yatu.button variant="primary" icon="check" wire:click="confirmTemplate"
    wire:loading.attr="disabled" wire:target="confirmTemplate">
    {{ __('actions.use_template') }}
</x-yatu.button>
```

### Tabel besar dan ekspor

Jalankan pagination, sorting dan filtering di server. Ukuran halaman **10/25/50/100**, awal **25**. Dukung pencarian, rentang tanggal, simpan filter per pengguna, pemilihan/penyusunan kolom, detail baris, edit inline dengan batal/simpan, dan aksi massal. Bedakan “Pilih 25 baris di halaman ini” dari “Pilih semua N hasil sesuai filter”; tampilkan jumlah sasaran dan kosongkan atau minta konfirmasi ulang saat filter berubah. Validasi ulang izin tiap record ketika menjalankan aksi, bukan hanya ketika merender tombol.

CSV, XLSX dan cetak memakai filter, urutan serta kolom berizin yang sama. Perlakukan isi sel pengguna sebagai data, bukan rumus spreadsheet (lindungi dari formula injection). Antrekan ekspor besar, beri status antre/gagal/siap dan Retry; saat worker belum aktif, jangan mengaku unduhan siap. Periksa izin lagi ketika mengunduh; batasi masa berlaku tautan.

## Event lintas komponen

Bedakan niat lokal dari pemberitahuan hasil. Usulan bentuk minimal `detail: {id, status}` berikut cukup untuk memperbarui UI; jangan sebarkan model penuh, token, nama pribadi, isi sumber, atau menjadikannya bukti izin.

| Nama persis | Saat diterbitkan | Contoh `detail` dan penerima |
|---|---|---|
| `yatu:template-selected` | Setelah pilihan sementara yang sah berubah; bukan perubahan default | `{id:'rag-llm', status:'selected'}`; panel membaca registri berizin. |
| `yatu:template-applied` | **Sesudah commit** default pribadi dan audit. Tidak pada klik, batal atau rollback | `{id:'rag-llm', status:'applied'}`; shell mengarahkan ke dashboard. |
| `yatu:theme-changed` | Tema efektif berubah (preview, pembatalan, Apply atau perubahan sistem); preview tidak menulis preferensi | `{id:'dark', status:'preview'}`; chart membaca ulang token efektif. |
| `yatu:toast` | Ada pesan lokal untuk diumumkan | `{id:'template-save-failed', status:'error'}`; host memetakan ID ke pesan lokal dan aksi. |
| `yatu:layout-saved` | **Sesudah commit** versi layout; jangan kirim saat konflik | Runtime Custom mengirim `{revision}` setelah redirect sukses. Bentuk `{id:'layout-42', status:'saved'}` tetap target API/event rilis. Lihat [hasil Task 12](progress.md#task-12-custom-dashboard-2026-12-18). |

Pasang listener hanya sekali per pemilik, simpan fungsi pelepas, lepas saat navigasi/unmount. Saat meninjau hasil implementasi, ulang navigasi 20 kali: satu klik harus memicu tepat satu handler, satu notifikasi yang dimaksud, dan tidak meninggalkan instance chart. Periksa seluruh pasangan grup/nama untuk rute langsung, label EN/ID, ikon, fokus keyboard, light/dark, zoom 200%, keadaan gagal, serta Copy berhasil **dan** ditolak.
