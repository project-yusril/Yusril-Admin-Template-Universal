# Sistem desain YATU: dari acuan ke layar kerja

**Target desain web responsif 1.0.0.** Gunakan dokumen ini untuk menyusun shell, memilih token dan meninjau render; ukuran dan rasio di sini bukan hasil pengukuran aplikasi. [Galeri](gallery.md) menentukan transisi dan izin, [katalog komponen](components.md) menentukan API UI, dan [motion](motion.md) menentukan bagaimana perubahan ditampilkan.

## Cara memakai kedua referensi pengguna

| Acuan | Keputusan yang harus terlihat | Yang tidak disalin |
|---|---|---|
| **Universal Admin Dashboard Templates.png** | Tiga wilayah desktop: navigasi putih, kanvas galeri lavender pucat, detail putih. Pada demo awal RAG / LLM berada di tengah baris pertama dan terpilih. Thumbnail dashboard, garis cabang navigasi, susunan fitur dua kolom, dua baris tile halaman dan CTA bawah membentuk hierarki. | Jangan pakai screenshot sebagai latar UI, nama akun contoh, harga, paywall, iklan atau “Upgrade to Pro”. Tile yang terlihat bukan jumlah seluruh halaman. |
| **YATU Universal Admin Template Specification Poster.png** | Baca poster sebagai peta: tujuan/stack/batasan di kiri, galeri dan matriks menu di tengah, pohon modul di kanan, pustaka komponen, gerak, token, konfigurasi dan keluaran di bawah. Terjemahkan hierarki itu menjadi navigasi, registri dan playground yang konsisten. | Poster bukan layar kedua untuk dirender. Jangan menjejalkan semua modul, tabel dan token poster ke galeri atau mengecilkan huruf agar muat. |

Untuk konflik antara ilustrasi dan data, gunakan ukuran tertulis bagian 2, token awal bagian 9, serta registri dan izin aktual. Contoh: sepuluh tile terlihat pada acuan, tetapi RAG / LLM mempunyai 14 halaman bagi akun berizin penuh. Bedakan perubahan yang disengaja dari cacat saat membandingkan render.

## Anatomi shell dan komposisi

| Wilayah | Urutan dan perilaku yang perlu dibuat |
|---|---|
| Identitas | Logo kubus geometris orisinal, teks **YATU**, subjudul pendek; nama lengkap Yusril Admin Template Universal di About. Aset dan font lokal, ikon Lucide outline terverifikasi, profil milik pengguna sesi. Tidak ada banner promosi. |
| Sidebar | Pisahkan Dashboard, Dashboard Templates, Analytics, Reports, Activity Logs, Notifications, Modules, Components, System, Developer. Awal buka hanya grup Templates; saat masuk via tautan langsung buka leluhur rute aktif. Grup aktif ungu pucat, anak aktif tebal dengan titik ungu pada garis vertikal. Tepat satu `aria-current="page"`. Saring per izin dan preset; gunakan More untuk katalog panjang. Sidebar bergulir mandiri. Pada rel, setiap ikon bernama dan punya tooltip saat hover **dan fokus**. |
| Header | Tetap terlihat pada konfigurasi awal. Dari awal arah baca: menu, pencarian global, petunjuk Ctrl/Cmd+K, tema, layar penuh bila didukung, notifikasi dengan jumlah belum dibaca, bahasa EN/ID, profil. Menu profil: My Profile, Account, Security, Sessions, Preferences, Lock Screen, Sign Out. Pada ruang sempit pindah aksi sekunder ke overflow, jangan hilangkan jalan untuk mengaksesnya. |
| Utama | Breadcrumb `Dashboard / Dashboard Templates`, ikon lapisan, satu H1 **Dashboard Templates**, satu kalimat fungsi. Berikutnya kategori dengan hitungan, pencarian lokal, urutan, filter favorit, sakelar grid/list. Kategori bergulir horizontal di wadahnya sendiri bila perlu. Urutan baca DOM mengikuti urutan visual; tempatkan hasil dan status jumlah setelah kontrol. |
| Kartu | Permukaan putih, garis tipis, bayangan ringan. Thumbnail sekitar **2,45:1**, ikon domain, nama, deskripsi dua baris, maksimum tiga tag, Preview dan Use Template sejajar di dasar. Sisakan ruang border sejak awal; saat terpilih beri border ungu 2 px dan centang bulat kanan atas tanpa menggeser tetangga. Tombol thumbnail/judul, favorit, Preview, Use Template adalah saudara, bukan tombol bersarang. Beri status terpilih yang bisa dibaca dan bedakan dari “halaman awal”. |
| Detail | Di desktop, `aside` putih mulai **di bawah header**. Urutan: kembali, Template Details, preview besar, judul, kategori, deskripsi, Key Features dua kolom, Included Pages dengan jumlah aktual dan View All, grid ikon halaman, Tech Stack, CTA lebar penuh Use This Template. Gulir area isi, bukan tombol bawah; sisakan ruang bawah termasuk safe area agar item terakhir dan fokusnya tidak tertutup. |

Buat thumbnail dari screenshot **rute demo domain** pada viewport tetap, dengan data sintetis deterministik, tanpa identitas nyata; cache aset lokal dan perbarui bila versi template berubah. Jangan mount sekumpulan chart aktif di galeri. Saat gambar gagal, pertahankan kotak rasio yang sama dengan ikon dan nama domain; nama aksesibel tombol tetap ada. Tampilkan **Demo Data** pada preview; jangan menyiratkan transaksi, inferensi atau pelatihan sungguhan.

## Ukuran mengikuti ruang yang tersedia

Pada **1440 px**, mulai dari sidebar **224 px**, header **64 px**, detail **344 px**, padding konten **20 px**, gutter **16 px**, kartu minimum **248 px**. Sisa lebar grid adalah `1440 - 224 - 344 - 2×20 = 832 px` sebelum scrollbar; tiga kartu dengan dua gutter memerlukan `3×248 + 2×16 = 776 px`. Pada 1280 px panel masih sejajar tetapi dua kolom mungkin lebih tepat. Jangan menentukan tiga kolom hanya dari lebar viewport. Gunakan CSS Grid dan container queries pada **wadah hasil**, turunkan kolom sebelum teks, tag atau tombol terpotong. Maksimal tiga kolom saat detail sejajar.

| Lebar viewport CSS | Navigasi dan detail | Galeri dan fokus |
|---|---|---|
| ≥1600 px | Sidebar dapat tumbuh sampai 260 px, detail sampai 400 px. Rel pilihan pengguna tetap 72 px. | Pertahankan kepadatan dan proporsi thumbnail, bukan meregangkan huruf/ikon. |
| 1280–1599 px | Sidebar penuh atau rel 72 px, detail sejajar setelah dipilih. | Mengubah pilihan memperbarui panel tanpa menarik fokus dari kartu. |
| 1024–1279 px | Detail berubah menjadi drawer kanan; navigasi masih bisa penuh. | Grid memakai ruang utama; bila drawer modal terbuka, latar tidak bisa ditab. |
| 768–1023 px | Navigasi berupa rel atau drawer, detail berupa drawer. | Jangan tumpuk dua drawer modal aktif. Simpan posisi hasil sebelum masuk detail. |
| <768 px | Navigasi drawer, header ringkas, detail memenuhi area kerja. | Satu kolom; tampilkan daftar dahulu. Pilihan pengguna membuka detail. Kembali memulihkan kartu, posisi gulir dan fokus, bukan melompat ke atas. |

Kontrol boleh setinggi 32 atau 40 px secara visual, tetapi area target sentuh minimal **44×44 px** dan tidak saling menindih. Uji safe area, putar layar, keyboard layar, label ID lebih panjang, serta zoom 200%. Jika memakai RTL, gunakan `inline-start/end`, cerminkan navigasi dan arah kembali, bukan angka, logo atau ikon data. Untuk **Dashboard Builder**, grid widget berbeda dari grid kartu: 12 kolom desktop, 6 tablet, 1 ponsel. Sertakan tombol pindah/ubah ukuran, duplikasi dan hapus tanpa drag; simpan per akun/dashboard dengan versi dan deteksi konflik; reset hanya layout terpilih.

## Satu kamus token semantik

Definisikan custom properties `--yatu-` dari satu sumber di `resources/css/tokens`, lalu petakan ke utilitas Tailwind. Komponen memilih **peran**, bukan hex; contoh tombol utama memakai `--yatu-primary` dan `--yatu-on-primary`, fokus memakai `--yatu-focus`. Nilai berikut titik kalibrasi, bukan sertifikasi kontras untuk semua pasangan.

| Sufiks (sesuai urutan) | Terang | Gelap |
|---|---|---|
| `bg / surface / muted` | `#F8F8FF / #FFFFFF / #F1F5F9` | `#0F172A / #1E293B / #334155` |
| `sidebar / border` | `#FFFFFF / #E2E8F0` | `#111827 / #334155` |
| `text / secondary / subdued` | `#0F172A / #475569 / #64748B` | `#F8FAFC / #CBD5E1 / #94A3B8` |
| `primary / hover / active` | `#7C3AED / #6D28D9 / #5B21B6` | `#A78BFA / #C4B5FD / #DDD6FE` |
| `on-primary / selected / focus` | `#FFFFFF / #EDE9FE / #6D28D9` | `#0F172A / #34245C / #C4B5FD` |
| `success / warning / danger / info` | `#15803D / #92400E / #B91C1C / #1D4ED8` | `#86EFAC / #FCD34D / #FCA5A5 / #93C5FD` |

| Sistem | Skala dan pemakaian |
|---|---|
| Tipografi | Inter lokal, fallback `system-ui`, monospace untuk kode. xs/sm/base/lg/xl/2xl/3xl/4xl = 12/14/16/18/20/24/30/36 px. Body 14–16, H1 24–30. Bobot 400/500/600/700; `tabular-nums` pada data angka. Gunakan ukuran relatif saat implementasi agar zoom dan preferensi teks bekerja. |
| Spasi | `space-{0,1,2,3,4,5,6,8,10,12,16}` = indeks × 4 px; misalnya space-4 untuk gutter, space-5 untuk padding utama. |
| Bentuk | Radius sm/md/lg/xl/full = 4/8/12/16/9999 px. Radius awal 12 px; gunakan full untuk titik, centang dan pill, bukan semua permukaan. Tinggi kontrol sm/md/lg = 32/40/48 px. |
| Elevasi | Kartu `0 2px 8px rgb(15 23 42 / .04)`. Utamakan garis tipis di antara bidang, bukan gradien dekoratif. |
| Lapisan | `z-base/sticky/sidebar/header/dropdown/overlay/drawer/modal/popover/toast/command` = `0/10/20/30/40/50/60/70/80/90/100`. Periksa stacking context baru dan native top layer; angka besar tidak mengalahkan top layer. Tooltip/popover dialog harus tetap di lingkup dialog itu. |

## Customizer per akun

Urutan nilai efektif: **default sistem → override admin tervalidasi → preferensi pengguna → draft preview**. Izin dan preferensi pengurangan gerak tetap mengikat. Default desain: light, primary `#7C3AED`, sidebar terang tidak dilipat dan sticky, Inter, comfortable, header sticky, breadcrumb aktif, footer nonaktif, motion Balanced. Light/dark/system adalah preferensi tema; system mengikuti perubahan OS tanpa reload.

| Langkah | Kontrak editor |
|---|---|
| Buka | Ambil snapshot nilai efektif dan preferensi tersimpan. Sediakan tema, warna utama, tampilan/ukuran sidebar, lebar konten, font, radius, bayangan, kepadatan compact/comfortable, header sticky, footer, breadcrumb, RTL dan tingkat motion. Jelaskan mana yang berlaku hanya bagi akun ini. |
| Preview | Ubah draft lokal, tampilkan contoh nyata teks, tombol, fokus, tabel dan kartu pada tema terpilih. Beri tanda “Belum disimpan”. Preview bukan penulisan ke server. |
| Impor | Baca hanya kunci, enum, font lokal dan satuan dari allowlist; periksa format warna, rentang dimensi dan pasangan kontras dalam keadaan normal, hover, aktif, fokus, dan kedua tema. Tolak input tidak sah dengan pesan per field; jangan terapkan separuh paket. Jangan menerima CSS bebas, URL eksternal atau flag izin. |
| Cancel / Reset | Cancel memulihkan snapshot termasuk RTL dan gerak. Reset mengembalikan **draft** ke default yang berlaku tanpa override pribadi; tampilkan dampak dan minta Apply sebelum mengganti preferensi tersimpan. Keluar dengan draft kotor menawarkan buang atau kembali. |
| Apply | Validasi ulang di server, simpan preferensi ke PostgreSQL hanya untuk pengguna sesi. Baru tandai “Tersimpan” setelah berhasil. Saat gagal tetap tawarkan koreksi/Retry; preferensi lama masih berlaku setelah login ulang. |

## Pemeriksaan desain sebelum diterima

Target **WCAG 2.2 AA**. Uji kontras teks normal minimal **4,5:1**, teks besar **3:1**, kontrol penting dan indikator fokus **3:1** terhadap latar bersebelahan. Uji pasangan nyata, termasuk tema kustom, bukan swatch terpisah. Lengkapi warna dengan teks, bentuk atau ikon. Fokus keyboard harus terlihat dan tidak terhalang header/CTA sticky; sediakan skip link ke `main`, landmark bernama, satu H1, label pencarian global/lokal yang berbeda, dan urutan Tab logis. Sediakan ringkasan chart serta tabel alternatif dengan satuan yang sama.

**Pemeriksaan palet awal (18 Desember 2026):** rasio luminansi sRGB untuk teks tombol `#FFFFFF` di `#7C3AED` adalah **5,70:1**; `#0F172A` di `#A78BFA` adalah **6,56:1**. Untuk landing, tinta/kertas **14,34:1**, grafit/kertas **7,36:1**, putih/hijau arsip **9,06:1**, dan biru fokus/kertas **7,22:1**. Perhitungan menggunakan `(L_terang + 0,05) / (L_gelap + 0,05)` dengan kanal sRGB dilinearisasi. Ini memeriksa warna solid tertentu, bukan opacity, hover, gambar berlapis, warna impor atau kesesuaian WCAG keseluruhan.

Untuk serah-terima hasil implementasi, ambil render pada 320, 390, 768, 1024, 1280, 1440 dan 1920 px; periksa pula tepat di bawah batas drawer. Bandingkan urutan kartu, lebar kolom, panel terpilih dan tile dengan gambar pertama, lalu cocokkan kelengkapan kelompok dengan poster. Periksa teks Indonesia, tabel panjang dalam wadah gulir, halaman tanpa overflow horizontal, item terakhir panel, zoom 200%, terang/gelap, RTL, keyboard dan reduce. Catat viewport, akun/preset, kondisi data, gambar pembanding dan alasan perbedaan; jangan menyebut pemeriksaan ini lulus tanpa bukti render.
