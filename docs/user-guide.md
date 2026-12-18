# Panduan pengguna: dashboard dan RAG

Panduan ini menjelaskan perjalanan YATU. Lima kartu bisa dicoba: RAG / LLM, E-Commerce, Deep Learning, Akademik dan Custom. RAG saat ini memiliki bagian Overview, Documents dan Source Search, belum 14 halaman pada target rilis. Preview baca-saja menampilkan data sintetis dari seed. Untuk membuat akun lokal lihat [runbook](deployment.md). [Landing Indonesia](preview/index.html) dan [English](preview/en.html) bisa dibuka tanpa instalasi.

## Skenario Yusril: mulai dari RAG / LLM

1. **Masuk.** Gunakan akun pribadi yang telah dibuat. Akun dengan halaman awal `gallery` dan minimal satu izin template menuju **Dashboard Templates**. English adalah bahasa awal; pemilih bahasa belum tersedia.
2. **Cari template.** Pilih **AI & Data**, atau isi pencarian di atas kartu lalu tekan **Filter**. Daftar hanya berisi template aktif yang diizinkan untuk akun Anda. Pencarian global belum tersedia.
3. **Periksa detailnya.** Pilih judul atau gambar kartu RAG / LLM. Detail muncul di samping pada desktop dan memenuhi area konten pada ponsel. Centang berarti “sedang dilihat”, **bukan** “halaman awal sudah berubah”. **Included Pages** saat ini menampilkan bagian yang tersedia, bukan seluruh katalog rilis.
4. **Coba tanpa menyimpan.** Pilih **Preview**. Di RAG, filter nama atau status lalu buka dokumen untuk melihat potongan sumber. Di E-Commerce, periksa AOV, unit retur, rincian pesanan dan inventaris. Di Deep Learning, pilih rentang epoch dan buka checkpoint dari titik grafik atau tautan tabel. Label **Demo Data** berarti sumber sintetis. Jika data belum tersedia, isi fixture sesuai [runbook](deployment.md#buat-akun-dan-isi-fixture-lokal). **Back to templates** memulihkan konteks galeri. Preview tidak mengubah default.
5. **Jadikan halaman awal.** Pilih **Use Template** pada kartu atau **Use This Template** pada panel. Periksa halaman lama dan baru. **Cancel** tidak menyimpan; **Apply** menyimpan untuk akun Anda dan membuka dashboard tujuan.
6. **Buktikan persistensi.** Klik **Sign out** di header dan masuk lagi. RAG / LLM harus terbuka langsung. Pada browser bersama, keluar sebelum berganti akun. Akun kedua tidak mewarisi template, favorit atau dokumen Anda.
7. **Ganti ke E-Commerce.** Buka kembali galeri dan ulangi konfirmasi untuk E-Commerce. Dokumen dan indeks RAG tetap tersimpan. Tidak ada aktivasi modul, pembayaran, migrasi atau pengiriman prompt yang terjadi hanya karena Anda mengganti halaman awal.

| Bila ingin… | Pilih | Yang tersimpan |
|---|---|---|
| Menandai template agar mudah ditemukan | Favorit pada kartu | Relasi favorit akun sendiri; tidak mengganti default. |
| Membagikan tampilan daftar | Salin URL galeri berisi kategori/seleksi | Tidak memberi hak baru kepada penerima. Jangan membagikan URL download privat. |
| Memeriksa bentrok jadwal demo | Preview **Academic Dashboard**, pilih semester dan prodi, lalu **Check conflicts** | Tidak ada kelas yang dibuat. Pemeriksaan ruang dan dosen mencakup seluruh prodi dalam semester yang dipilih pada tanggal yang diisi. |
| Menyusun widget sendiri | Preview **Custom Dashboard**, lalu **Open layout editor** | **Save layout** menyimpan layout akun Anda saja. Preview tidak mengubah layout atau halaman awal. Jika tab sudah basi, salin draf sebelum memuat revisi terakhir. |
| Menemukan potongan sumber RAG | Preview **RAG / LLM**, lalu **Jump to source search**; masukkan kata kunci dan pilih 1–5 hasil | Pencarian hanya membaca potongan siap milik akun Anda. Filter Documents terpisah. **Open source** membuka potongan dan versi yang sama; **Back to source results** memulihkan pilihan. |

Customizer tema, Recently Viewed, dan Chat dengan sitasi masih [target rilis](requirements.md). Editor Custom saat ini mendukung satu layout per akun tanpa drag-and-drop.

## Unggah dan buka kembali versi RAG

1. Buka `/dashboards/rag-llm` atau gunakan **Use Template → Apply** dari galeri. Jangan gunakan **Preview** untuk unggah. **Upload RAG text** dan **Upload history** hanya muncul jika akun memiliki [izin unggah](security.md#unggahan-dan-riwayat-rag-runtime).
2. Pilih **Upload RAG text**, pilih `.txt` UTF-8 yang tidak kosong dan maksimal **4.096 byte**, lalu tekan **Upload and preview chunks**. Jika validasi gagal, perbaiki berkas dan pilih ulang. Setiap unggahan menambah versi untuk nama berkas yang sama dalam akun Anda. Tidak ada tautan unduh publik.
3. Baca potongan hingga 5 kata dengan 1 kata tumpang tindih. **Not searchable** berarti unggahan tidak masuk pencarian sumber; tidak ada job indeks yang dijalankan.
4. Pilih **Upload history** untuk melihat metadata hingga 10 versi per halaman. **Filter by file name** mencocokkan nama, bukan isi. Pilih **View chunks** pada versi yang ingin dibuka. Jika data sudah hilang atau rusak, detail tidak akan ditampilkan, meski metadata versinya masih tercantum.

Lihat [alur RAG](domain-flows.md#1-rag-dari-unggahan-ke-sitasi) dan [screenshot riwayat 320 px](evidence/preview-task-15/rag-history-320x800.png).

## Jika yang terlihat berbeda

| Gejala | Yang dilakukan | Jangan dilakukan |
|---|---|---|
| Daftar kosong | Pilih **Clear filters**. Bila tetap kosong, minta administrator memeriksa izin. | Jangan menganggap semua 37 dashboard sudah tersedia. |
| Template tidak terlihat | Minta administrator memeriksa izin dan status template. | Jangan menganggap tautan langsung memberi akses. |
| Penyimpanan terputus atau pilihan berubah di tab lain | Buka lagi review, periksa halaman awal saat ini, lalu gunakan **Apply** bila perubahan belum tercatat. | Jangan mengirim konfirmasi berulang sebelum memeriksa hasilnya. |
| Setelah login dashboard lama tak tersedia | Akses mungkin dicabut atau modul dinonaktifkan. Overview atau galeri adalah tujuan cadangan. | Jangan menafsirkan fallback sebagai hilangnya dokumen. |
| Versi tercantum di riwayat tetapi potongannya tidak dapat dibuka | Jika izin masih aktif, laporkan nama versi ke pengelola. Metadata riwayat tidak memastikan file masih tersedia dan cocok dengan checksum. | Jangan bagikan isi berkas privat untuk membantu diagnosis. |

Untuk melaporkan masalah, bagikan bahasa, ukuran layar, peran uji, tindakan terakhir, waktu, request ID dan screenshot yang disamarkan. Jangan sertakan password, kode pemulihan, token, cookie, atau isi dokumen privat. Tim pengembang dapat menelusuri kasus ke [matriks pengujian](testing.md).
