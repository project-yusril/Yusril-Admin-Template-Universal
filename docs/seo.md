# SEO landing publik dan batas privat

**Keputusan:** hanya dua versi bahasa landing yang menjadi tujuan pencarian. Pratinjau antrean adalah bagian dari halaman, bukan salinan dashboard. Rute di bawah adalah kontrak yang diusulkan, bukan inventaris situs yang telah terbit.

| Permukaan | Respons dan kebijakan indeks | Sitemap |
| --- | --- | --- |
| `/id/`, `/en/` | `200` tanpa sesi. HTML awal memuat H1, isi contoh, tautan, metadata dan bahasa. Boleh dirayapi dan diindeks di produksi. | Masukkan keduanya. |
| `/` | Alihkan permanen (`308`) ke `/id/`. Pilihan eksplisit `/en/` tidak dialihkan berdasarkan IP atau bahasa browser. | Jangan masukkan. |
| Fragmen `#preview`, `#guide`, `#top` dan variasi parameter kampanye | Bagian atau variasi dari landing, bukan halaman tersendiri. Canonical mengabaikan fragmen dan parameter. | Jangan masukkan. |
| Halaman masuk, bila tersedia | Formulir publik tetapi bukan tujuan pencarian; kirim `noindex`, tanpa data akun. Biarkan perayap membaca instruksi ini. | Jangan masukkan. |
| Dashboard, API privat dan unduhan internal, bila tersedia | Server memeriksa sesi dan izin pada setiap permintaan. Tolak akses anonim (`401` atau pengalihan ke halaman masuk untuk HTML); izin tidak cukup: `403`. Jangan kirim isi privat sebelum pengalihan. `Cache-Control: private, no-store` untuk respons sensitif. | Jangan masukkan. |
| Staging | Batasi akses di server; tambahkan `X-Robots-Tag: noindex` sebagai lapisan tambahan. Jangan jadikan URL staging sebagai canonical. | Jangan terbitkan sitemap publik. |

`robots.txt` mengelola perayapan, bukan kerahasiaan. Di produksi izinkan kedua landing dan aset tampilannya, serta cantumkan URL absolut sitemap. Jangan memasangkan `Disallow` dengan harapan perayap akan melihat `noindex` pada halaman yang sama. Sitemap dibangun dari daftar dua URL publik, bukan dari daftar seluruh rute aplikasi.

## Metadata per bahasa

| Bidang | Indonesia | Inggris |
| --- | --- | --- |
| `lang` / `hreflang` | `id` | `en` |
| Judul | YATU &#124; Template admin Laravel modular | YATU &#124; Modular Laravel admin template |
| Deskripsi | Jelajahi rancangan YATU, template admin Laravel modular, dan telusuri satu ringkasan sampai ke data contohnya. | Explore the YATU modular Laravel admin design and trace a summary back to its sample records. |

Setiap halaman memiliki satu canonical absolut HTTPS ke **dirinya sendiri** pada domain produksi. Pada **keduanya**, sertakan satu set alternatif timbal balik: `id` ke `/id/`, `en` ke `/en/`, `x-default` ke `/id/`. Jangan menjadikan terjemahan Inggris sebagai duplikat Indonesia. Nama host belum ditetapkan; jangan menerbitkan URL contoh atau mengambil host dari masukan pengunjung.

Gunakan judul dan deskripsi di atas untuk Open Graph; `og:type` adalah `website` dan `og:url` sama dengan canonical. Bila memakai gambar berbagi, gunakan ilustrasi antrean fiktif, dimensi tetap dan teks alternatif sesuai bahasa. Data terstruktur opsional: `WebPage` dengan `name`, `url` dan `inLanguage` sesuai halaman. Jangan menambahkan harga, ulasan, atau peringkat yang tidak ditampilkan dan tidak terbukti.

## Bukti penerimaan SEO

| ID | Pemeriksaan pada implementasi | Syarat lulus dan bukti |
| --- | --- | --- |
| SEO-01 | Buka sumber HTML awal kedua landing tanpa sesi dan tanpa JavaScript. | Simpan cuplikan `head` dan H1: judul, bahasa, canonical, deskripsi dan ketiga alternatif sesuai matriks. URL canonical memberi `200` dan tidak memuat `noindex` di HTML atau header produksi. |
| SEO-02 | Ikuti `/`, periksa `robots.txt` dan sitemap produksi. | Catat status awal dan tujuan akhir; sitemap hanya berisi dua URL canonical, keduanya dapat dirayapi. Tidak ada parameter, fragmen atau rute privat. |
| SEO-03 | Dengan data uji, buka rute privat yang memang dikonfigurasi tanpa sesi, lalu sebagai peran uji tanpa izin. Periksa halaman masuk bila ada. | Simpan status dan header terpilih saja: tidak ada isi privat di respons yang ditolak, halaman masuk tidak untuk diindeks. Jika rute belum ada, tandai tidak berlaku, bukan lulus. |
| SEO-04 | Tinjau pemuatan awal di perangkat seluler. | Teks dan CTA tidak menunggu data privat atau font eksternal. Catat hasil lab beserta profil perangkat. Target lapangan ketika data cukup: persentil ke-75 LCP <= 2,5 detik, INP <= 200 ms, CLS <= 0,1; hasil lab bukan bukti target lapangan tercapai. |

Status saat penulisan: belum diuji pada situs. Hasil pemeriksaan di atas menunjukkan kelayakan teknis, bukan jaminan mesin pencari akan mengindeks atau memberi peringkat tertentu.
