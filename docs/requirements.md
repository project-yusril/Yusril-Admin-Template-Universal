# Kebutuhan produk dan batas rilis

**Snapshot Task 15:** login/logout, lima template yang disaring izin, Preview/Cancel/Apply, favorit, halaman awal dan layout Custom per akun tersedia dalam [registri runtime](dashboards.md#registri-runtime). RAG memiliki [rute web terbatas](dashboards.md#rute-rag-runtime) untuk pencarian sumber demo siap, unggah teks privat, dan riwayat versi. Ketika default tersimpan tidak tersedia, aplikasi memilih galeri berizin atau Overview; belum ada UI untuk menonaktifkan modul. Preferensi tema/bahasa, enam alur domain penuh, dan operasi rilis masih target. Lihat [bukti implementasi](progress.md) dan [batch berikutnya](handoff.md#task-16-berikutnya-pemeriksaan-integritas-unggahan-rag).

## Masalah yang dipecahkan

Pengembang perlu satu fondasi admin untuk beberapa jenis aplikasi tanpa merakit ulang autentikasi, navigasi, tabel dan aksesibilitas. Yusril perlu membandingkan dashboard sebelum menjadikannya halaman awal, bukan memasang aplikasi atau mengubah konfigurasi organisasi setiap kali memilih kartu. Operator perlu bisa menelusuri angka ringkasan ke record yang menyusunnya.

**Unit kemandirian:** template = tampilan awal dan komposisi widget; modul = kapabilitas kerja; izin = hak melakukan tindakan pada sumber tertentu; preset = subset katalog. Memiliki template favorit tidak berarti berhak melihat modulnya. Extended bukan paket premium dan bukan role yang lebih tinggi.

| Pengguna | Tugas bernilai | Tanda berhasil |
|---|---|---|
| Pengunjung publik | Memahami YATU sebelum masuk | Membuka contoh visual lokal berlabel Demo Data tanpa melihat identitas atau record privat. |
| Viewer/Yusril | Memilih tampilan awal sendiri | Bisa membatalkan dan masuk kembali tanpa kehilangan konteks; tidak mengubah akun lain. |
| Analyst | Memahami perubahan KPI | Memilih periode sama panjang, membuka record dan mengekspor himpunan berizin yang sama. |
| Operator/Manager | Mengerjakan atau menyetujui tugas | Aksi sesuai penugasan dan tahap; ada catatan siapa mengubah apa. |
| Developer/desainer | Menambah modul tanpa menyalin shell | Satu definisi registry, komponen dan token bersama; label ID/EN, policy dan tes masuk dalam revisi yang sama. |
| Administrator/Super Admin | Menata akun/modul atau kebijakan sistem | Perubahan global eksplisit, terpisah dari preferensi, disertai otorisasi dan audit. |

## Kontrak hasil (ID stabil)

| ID | Wajib untuk rilis | Kriteria lulus yang bisa diamati |
|---|---|---|
| FR-01 Akses | Login Fortify, MFA/pemulihan sesuai kebijakan, logout, kelola sesi | Login mengganti ID sesi; sesi yang dicabut tidak bisa melanjutkan aksi; registrasi aktual tertutup secara default. |
| FR-02 Penemuan | Galeri dan pencarian global berizin; kategori, favorit, grid/list, urutan dan URL | Admin penuh melihat 12 pada Showcase, 37 pada Extended. Untuk akun terbatas, kartu, halaman, hitungan dan saran konsisten. |
| FR-03 Keputusan | Pilih, periksa, preview baca-saja, konfirmasi default | Preview/Batal tidak menulis default. Dua submit untuk target sama menghasilkan satu transisi dan satu audit perubahan. |
| FR-04 Personalisasi | Default, tema, bahasa, navigasi, favorit, filter dan layout per pengguna | Logout/login mempertahankan pilihan; dua tab dengan versi layout berbeda tidak saling menimpa diam-diam. |
| FR-05 Domain | Enam alur wajib, data sintetis PostgreSQL konsisten | Aksi punya hasil yang dapat dilacak, misalnya refund sebagian mengikuti baris barang dan sitasi menunjuk chunk yang diizinkan. |
| FR-06 Tempat kerja | Seluruh submenu dan halaman karakteristiknya | Tabel/resource, laporan, log, builder, playground dan pengaturan memenuhi kontrak masing-masing; tidak ada halaman identik yang hanya berganti judul. |
| FR-07 Pustaka | Komponen produksi + katalog interaktif, motion dan customizer | Membandingkan contoh dengan halaman produksi memperlihatkan state, props, keyboard dan perilaku yang sama. |
| FR-08 Operasi | API, notifikasi, audit, monitoring, backup dan ekspor privat | API mengembalikan error terstruktur; dapat menelusuri request tanpa membaca isi dokumen/secret; restore diuji terpisah. |
| FR-09 Publik | Landing orisinal dengan jalur masuk dan SEO yang akurat | Pengunjung mengenali fungsi template; konten ID dan EN sepadan; tidak ada URL privat di sitemap. |
| NFR-01 Inklusif | WCAG 2.2 AA, keyboard, dark/light, motion OS dan zoom | Fokus kembali ke pemicu, status tidak hanya warna, tersedia alternatif chart/drag dan layout tidak memotong tindakan. |
| NFR-02 Portabel | Instalasi tanpa Redis, GPU, pgvector, CDN atau API key | Instal dan seed ulang di PostgreSQL khusus memberi fixture setara tanpa duplikasi. |
| NFR-03 Efisien | Thumbnail lokal, lazy bundle dan query berhalaman | Jejak jaringan galeri tanpa chart per kartu; p50/p95 dilaporkan beserta volume data, mesin dan kondisi cache. |
| NFR-04 Aman | Tolak secara default, pemeriksaan server hingga record | Mencabut hak setelah membuka konfirmasi membuat commit ditolak; transaksi gagal tidak meninggalkan audit keberhasilan. |

## Cerita penerimaan utama

**Diberikan** akun A dan B, dashboard E-Commerce dan RAG aktif, dokumen demo A sudah diindeks, dan A belum memiliki default. **Ketika** A login, memilih RAG, melihat 14 halaman (bila seluruh izin tersedia), masuk ke Preview dan kembali, **maka** nilai default dan jumlah audit apply tetap sama. **Ketika** A mengonfirmasi dan login ulang, **maka** halaman awalnya RAG. **Ketika** A mengganti ke E-Commerce, **maka** dokumen, chunk, status indeks, role/permission, status modul dan saldo stok sebelum/sesudah sama; tidak ada job migrasi, transaksi pembayaran, ataupun request provider. B tetap mendapat default miliknya. Jika RAG dimatikan admin, default yang tidak valid tidak membuka dashboard terlarang.

## Batas produk dan prioritas

| Tahap | Masuk | Bukan jalan pintas yang diterima |
|---|---|---|
| P0 Fondasi | Autentikasi, policy, PostgreSQL, locale, shell, seed terisolasi | Akun admin hardcoded, fallback SQLite atau menjadikan semua user Super Admin. |
| P1 Irisan pertama | Seluruh perjalanan pilih template; mulai RAG/LLM, E-Commerce, Deep Learning | Kartu kosong untuk mengejar angka 12, atau demo preview yang diam-diam menyimpan default. |
| P2 Showcase | 12 dashboard, operasi demo, komponen, builder, tema, akses dan tabel | Menganggap screenshot dashboard sebagai dashboard interaktif. |
| P3 Extended dan publik | Seluruh registry, batch modul beserta interaksi dan tesnya; landing siap publik setelah fitur yang dipromosikan benar | Memakai hasil simulasi sebagai transaksi riil, klaim inferensi atau data kesehatan nyata. |
| P4 Rilis | Clean install, CI, inspeksi visual, review akses, restore, dokumentasi aktual | Mengubah status menjadi lulus tanpa artefak, memindahkan pekerjaan wajib ke label “opsional”. |

Tidak termasuk sebagai default: penjualan lisensi di UI, checkout riil, microservices, registrasi publik, provider eksternal aktif, pemrosesan data pasien nyata, surveilans pengguna atau multi-tenancy organisasi. Isolasi dua akun wajib, **bukan** janji isolasi multi-tenant. Python, Go, pgvector, Redis dan AI eksternal hanya opsi dengan prasyarat serta verifikasi tersendiri. Tidak perlu telemetri pihak ketiga untuk menilai sukses: gunakan skenario tugas teramati dan hasil tes lokal.

## Keputusan yang memerlukan pemilik sebelum produksi

| Topik | Sikap awal aman | Yang mengesahkan |
|---|---|---|
| Domain publik, merek, legal dan kontak | Jangan menerbitkan link, klaim lisensi atau kontak fiktif | Yusril |
| Pengiriman email, storage, lokasi data, masa retensi | Mail lokal dan data sintetis di dev; tidak menggunakan data pribadi riil | Ops + pemilik data |
| Target trafik, biaya infrastruktur, RPO/RTO | Ukur data awal dan lakukan restore; jangan menjanjikan SLA sebelum disepakati | Ops + Yusril |
| Peran pertama dan daftar kemampuan default | Least privilege; admin pertama dibuat interaktif, tidak otomatis dari seed domain | Pemilik sistem |
| Versi dependency dan lisensi aset | Pilih yang masih didukung pada hari implementasi, pin lockfile, simpan sumber/lisensi | Lead engineering |
