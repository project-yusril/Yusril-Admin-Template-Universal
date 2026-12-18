# Landing publik: Yusril Admin Template Universal

**Tujuan:** membantu pengembang dan tim operasional menilai apakah susunan halaman admin cocok untuk antrean kerja mereka. Pengunjung harus bisa menjawab satu pertanyaan tanpa masuk: dari tiga permintaan contoh, mana yang masih perlu ditinjau?

Ini spesifikasi, bukan dokumentasi fitur yang sudah dirilis. Sediakan halaman setara di `/id/` dan `/en/`. Contoh berupa teks statis, bukan akun demo, tangkapan layar produksi, atau formulir. Keputusan visual ada di [DESIGN.md](DESIGN.md); aturan URL dan indeks ada di [seo.md](seo.md).

**Buka prototipe lokal:** [Bahasa Indonesia](preview/index.html) atau [English](preview/en.html). Keduanya adalah HTML/CSS tanpa CDN atau JavaScript. Prototipe sengaja memakai `noindex`, tidak mengarang domain canonical, dan tidak menyediakan tautan Masuk sebelum Fortify tersedia. Ringkasan antrean adalah contoh cara YATU menghubungkan KPI dengan baris sumber, bukan pengganti galeri dashboard. Warna hijau-kertas hanya untuk contoh editorial publik; **shell aplikasi tetap lavender/ungu**. Salin pola ini ke Blade publik setelah domain dan endpoint login disepakati, bukan menayangkan folder `docs` sebagai web root.

## Wireframe dan alur

```text
Header       Nama produk                    Bahasa Indonesia | English | Masuk
Main         H1 + pengantar + [Lihat contoh antrean]   |   01 / 03 + keterangan
#preview     Judul antrean dan keterangan data fiktif
             Tiga permintaan dengan status tertulis, tanpa tombol edit
#guide       Cara membaca contoh: cocokkan ringkasan dengan baris antrean
Footer       Nama produk                                    Kembali ke atas
```

Urutan di ponsel: header, judul, pengantar, CTA, ringkasan, antrean, panduan, footer. CTA utama adalah tautan ke `#preview` dalam bahasa aktif; arahkan fokus baca ke judul antrean. Tautan sekunder “Masuk” menuju halaman login aplikasi (`/login`), bukan ke dashboard atau pendaftaran. Verifikasi tujuan ini sebelum rilis. Tautan footer menuju `#top` pada judul utama. Tautan lewati navigasi menuju `#main`. Pemilih bahasa memakai nama bahasa asli dan menuju halaman padanan. Tandai bahasa aktif dengan teks dan `aria-current`, bukan bendera. Semua tujuan dapat dibuka tanpa JavaScript.

## Naskah siap pakai

Tampilkan hanya kolom bahasa aktif. Nama produk serta kode permintaan sama pada kedua halaman.

| Posisi | Indonesia (`/id/`) | Inggris (`/en/`) |
| --- | --- | --- |
| Lewati navigasi | Langsung ke isi | Skip to content |
| Tautan akun | Masuk | Sign in |
| H1 | Satu aplikasi. Halaman awal pilihan Anda. | One application. Your choice of start page. |
| Pengantar | YATU dirancang untuk menyatukan dashboard toko, dokumen RAG, dan pekerjaan tim dalam satu aplikasi Laravel. Setiap akun memilih tampilan awalnya sendiri. Setiap angka bisa ditelusuri ke sumbernya, seperti pada antrean contoh ini. | YATU is designed to bring store dashboards, RAG documents, and team workflows into one Laravel application. Each account chooses its own start page. Every number can be traced to its source, as this sample queue shows. |
| CTA utama | Lihat contoh antrean | View the sample queue |
| Ringkasan hero | 1 dari 3 permintaan perlu ditinjau. | 1 of 3 requests needs review. |
| H2 antrean | Contoh antrean permintaan | Sample request queue |
| Keterangan | Data demo. Semua permintaan ini fiktif dan hanya dapat dibaca. | Demo Data. These requests are fictional and read-only. |
| Judul kolom | Kode / Permintaan / Status | ID / Request / Status |
| A-01 | Akses kalender tim / Perlu ditinjau | Team calendar access / Needs review |
| A-02 | Perubahan jadwal piket / Diproses | Duty roster change / In progress |
| A-03 | Pembaruan nama ruang / Selesai | Room name update / Complete |
| H2 panduan | Cara membaca antrean | How to read the queue |
| Panduan | Ringkasan menghitung permintaan berstatus “Perlu ditinjau”. Di antrean ini, hanya A-01 yang menunggu tinjauan; A-02 sudah diproses dan A-03 sudah selesai. | The summary counts requests marked “Needs review”. Only A-01 is waiting for review; A-02 is in progress and A-03 is complete. |
| Tautan footer | Kembali ke atas | Back to top |

## Penerimaan setelah implementasi

Prototipe lokal sudah punya [bukti Chromium](preview/verification.md); itu bukan hasil uji rute publik `/id/` dan `/en/`, SEO terpasang atau tautan login produksi. Catat ID uji, revisi, tanggal, URL tanpa parameter sensitif, bahasa, browser, ukuran layar, hasil aktual dan bukti. Jangan lampirkan kuki, token, profil browser atau data pengguna.

| ID | Langkah dan syarat lulus | Bukti yang disimpan saat uji |
| --- | --- | --- |
| LP-01 | Buka kedua URL tanpa sesi; ikuti CTA. Judul antrean terlihat, fragmen `#preview` benar, ketiga kode terbaca dan hanya A-01 perlu ditinjau. | Pasangan tangkapan layar ID/EN dan URL akhir. |
| LP-02 | Dari `#preview`, ganti bahasa tanpa skrip. Isi dan label sesuai URL baru. Gunakan tombol Kembali untuk kembali ke `#preview` semula. Tautan Masuk membuka formulir login tanpa menampilkan data admin. | Urutan URL dan teks judul sebelum/sesudah. |
| LP-03 | Gunakan Tab, Shift+Tab dan Enter dari awal hingga footer. Tautan lewati navigasi berfungsi, fokus tidak terpotong atau terjebak; pembaca layar menyebut judul, bahasa, kode, permintaan dan status yang sesuai. | Urutan fokus, catatan pembaca layar dan tangkapan fokus CTA. |
| LP-04 | Periksa kedua bahasa pada lebar 320 dan 1280 piksel CSS, lalu pada pembesaran teks 200%. Judul dan status membungkus tanpa kehilangan isi atau gulir mendatar halaman. Uji kontras dan preferensi gerak sesuai [brief desain](DESIGN.md). | Tangkapan layar berlabel ukuran, hasil ukur kontras, catatan gerak. |
| LP-05 | Cocokkan metadata dan respons anonim dengan [matriks SEO](seo.md). Landing tidak meminta API privat untuk membentuk antrean. | Cuplikan HTML awal, status HTTP dan daftar jalur permintaan yang sudah disanitasi. |

Tahan rilis jika contoh memuat data nyata, CTA tidak mencapai antrean, atau salah satu bahasa tidak bisa digunakan dengan papan ketik. Ulangi kasus yang gagal pada revisi perbaikan; spesifikasi saja bukan bukti kelulusan.
