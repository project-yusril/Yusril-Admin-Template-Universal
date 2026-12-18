# Galeri Dashboard Templates: pilihan, pratinjau, dan halaman awal

**Runtime:** lima kartu dan thumbnail SVG ilustratif mengikuti [registri runtime](dashboards.md#registri-runtime). Filter dan review memakai GET (`confirm=1` tidak menulis); favorit dan Apply memakai POST terpisah. Semua Preview baca-saja, termasuk Custom yang memiliki editor terpisah. Lihat [panduan pengguna](user-guide.md) dan [bukti galeri awal](progress.md#task-69-dua-template-preview-dan-halaman-awal-2026-12-18). Bagian berikut adalah **target rilis**; debounce asinkron, pagination dan thumbnail berupa capture dashboard belum tersedia.

**Handoff alur rilis 1.0.0.** Seleksi menjawab “template mana yang sedang saya lihat?”, Preview menjawab “seperti apa dashboard-nya?”, dan Use Template menjawab “di mana saya mulai setelah login?”. Hanya konfirmasi aksi terakhir yang boleh mengganti halaman awal. Favorit adalah preferensi terpisah. Rujuk [komposisi layar](design-system.md), [kontrak kartu dan event](components.md), serta [pengurangan gerak](motion.md).

## Pintu masuk, data dan jumlah

- Menu **Dashboard → Dashboard Templates**, `GET /dashboard/templates`, nama `dashboard.templates.index`. Alias default `gallery` menunjuk ke sini. Submenu template, entri galeri dan widget harus merujuk entri registri yang sama. Dashboard: `GET /dashboards/{slug}`, nama `dashboards.show`, izin `dashboards.{slug}.view`.
- Default **Showcase** memuat 12 kandidat. Urutan: **E-Commerce**, **RAG / LLM**, **Deep Learning**, **Analytics**, **Project Management**, **Education (LMS)**, **CRM**, **ERP / Inventory**, **Healthcare**, lalu **Finance**, **Overview**, **Custom**. Slug berturut-turut: `ecommerce`, `rag-llm`, `deep-learning`, `analytics`, `projects`, `lms`, `crm`, `erp-inventory`, `healthcare`, `finance`, `general`, `custom`. Extended memuat seluruh 37 entri registri bagian 4; tidak menjanjikan 37 hasil kepada setiap akun.
- Mulai dari entri tersedia dalam preset dan izin akun. Hitung kategori dari himpunan ini, dengan pencarian/favorit aktif, sebelum membatasi ke tab kategori yang dipilih. Setelah kategori, hitung total hasil, urutkan stabil lalu lakukan pagination. Untuk Showcase tanpa filter dan izin penuh: Business 4, AI & Data 3, Operations 2, Education 1, Others 2. Jangan gunakan total sebelum pemeriksaan izin, termasuk di pencarian, riwayat, ikon halaman atau URL langsung.
- Pada RAG / LLM, gunakan delapan fitur dari registri: chat, retrieval, documents, embeddings, models, playground, evaluation, usage. Included Pages bagi akun berizin penuh berisi **14**: Overview, Chat, Knowledge, Documents, Models, Training, Evaluation, Datasets, Playground, Settings, Embeddings, Retrieval, Usage, Logs. Bila ruang cukup, contoh panel menampilkan sepuluh tile pertama dan **View All** menuju daftar lengkap. Angka judul dan daftar lengkap berasal dari himpunan halaman berizin yang sama, bukan konstanta 14. Tech Stack berasal dari metadata, bukan daftar logo dekoratif.

## URL dan pemilik state

Contoh tautan yang dapat dibagikan: `/dashboard/templates?category=ai-data&selected=rag-llm&view=grid`. URL menggambarkan **hasil dan pilihan sementara**, tidak pernah persetujuan untuk menulis. Membuka tautan orang lain selalu menghitung ulang akses akun penerima.

| Kunci | Bentuk dan aturan pemulihan |
|---|---|
| `category` | Slug kategori registri; tanpa nilai berarti semua kategori dalam preset. |
| `q` | Pencarian **lokal** kartu. Pangkas spasi, batasi panjang di server, enkode sebagai teks, jangan jadikan markup. Terapkan setelah jeda 250 ms. |
| `sort` | Kunci urutan dari allowlist server. Awal urutan registri; nilai tanpa padanan kembali ke urutan awal. Gunakan slug sebagai pemecah seri. |
| `favorites` | Filter boolean; `1` hanya favorit pengguna sesi, kosong/`0` semua hasil berizin. Bukan daftar ID dari klien. |
| `page` | Bilangan bulat positif, awal 1; kembalikan ke 1 jika kategori, q, sort atau favorit berubah. Bila halaman tidak lagi ada, gunakan halaman sah terakhir atau 1 untuk hasil kosong. |
| `view` | `grid` atau `list`, awal `grid`. Kedua mode menyediakan aksi, nama dan status seleksi yang sama. |
| `selected` | Slug stabil yang sah untuk hasil pada konteks saat ini. Jika terfilter, tidak tersedia atau tidak berizin, buang parameter dan tutup detail tanpa mengungkap identitasnya. |

Alpine mengelola panel, `selectedTemplate` sebagai proyeksi URL, pemicu terakhir, posisi gulir dan drawer; bukan salinan permanen preferensi. Livewire memvalidasi mutasi dan hasil query; PostgreSQL menyimpan favorit unik `(user_id, resource_key)`, preferensi dan audit. Detail berizin ditentukan server. URL tidak memuat token, isi record, status konfirmasi atau aksi otomatis.

Untuk filter, seleksi atau perpindahan halaman yang disengaja, simpan entri riwayat yang bermakna; untuk normalisasi URL dan draf ketikan satu pencarian, gunakan penggantian entri agar Back tidak menelusuri setiap huruf. Saat Back/Forward (`popstate`), parse ulang URL dan cek izin tanpa mendorong entri baru; pulihkan view, filter, detail yang masih sah, posisi gulir serta fokus dari entri terkait. Simpan konteks asal Preview sebagai rute internal terverifikasi, bukan redirect URL bebas.

## Transisi interaksi dan fokus

| Dari → ke | Pemicu dan data | Fokus, navigasi, efek samping |
|---|---|---|
| Masuk → daftar/detail | Pada kunjungan demo desktop awal tanpa pilihan URL, pilih RAG / LLM **hanya bila tersedia dan diizinkan**, buka panel berdampingan. Jika ada deep link, hormati pilihan sah. Pada ponsel awal biasa tampilkan daftar dahulu. | Jangan mulai dengan dialog atau mencuri fokus saat halaman dimuat. Seleksi demo tidak menulis default. Bila RAG hilang, tampilkan daftar yang tersedia. |
| Daftar → pilihan | Klik atau Enter/Space pada tombol thumbnail/judul. Perbarui `selected`, border, centang dan status aksesibel; terbitkan `yatu:template-selected`. | Pada panel sejajar fokus tetap pada tombol kartu dan Tab dapat masuk/keluar panel. Pada drawer modal/detail penuh simpan pemicu dan gulir, fokuskan judul atau tombol kembali. Trap Tab/Shift+Tab hanya untuk dialog modal, buat latar inert. Deep link seluler eksplisit boleh membuka detail langsung. |
| Detail → daftar | Kembali/Escape pada drawer, tombol kembali pada panel, atau Back dari detail. Hilangkan `selected` saat menutup pilihan. | Lepas trap/inert, pulihkan posisi lalu fokuskan tombol kartu asal tanpa menggulir ulang. Jika kartu hilang, fokus ke hasil terdekat, atau ke judul hasil/Clear filters. Kembali dari deep link langsung menuju daftar, bukan meninggalkan situs secara tak terduga. |
| Daftar → hasil tersaring | Kategori, urutan, favorit atau pencarian lokal berubah. Tandai area hasil `aria-busy`; kaitkan setiap request dengan generasi/kunci query, abaikan respons lama meski selesai paling akhir. | Pertahankan fokus pada input saat mengetik. Bila pilihan hilang, tutup detail, hapus `selected`, umumkan jumlah hasil. Jika fokus sebelumnya di detail yang terhapus, pulihkan ke kontrol filter atau judul hasil. Nol hasil: tampilkan **Clear filters**, bukan “gagal”. |
| Kartu → favorit | Tombol bernama “Tambahkan/Hapus [nama] dari favorit” dengan `aria-pressed`; kirim keadaan tujuan, bukan toggle buta (`PUT` / `DELETE /api/v1/me/favorites/{slug}`). | Favorit tidak memilih kartu, membuka detail, atau mengganti default. Bila gagal, pulihkan ikon, hitungan dan state filter. Jika menghapus hasil terakhir saat filter favorit aktif, pindah fokus ke keadaan kosong. |
| Kartu/detail → Preview → kembali | Buka dashboard demo baca-saja dengan **Demo Data** dan tautan kembali ke konteks asal. Saring data sintetis, periode dan detail sesuai izin; jangan jalankan mutasi atau memanggil provider eksternal. | Judul dashboard menerima fokus pada navigasi; kembali memulihkan URL galeri, hasil, scroll, pemicu Preview. Tampilan, klik KPI dan pergantian rentang tidak menyimpan default. |
| Detail → View All | Tampilkan semua halaman terdaftar **yang diizinkan**. Arahkan tiap tile ke halaman kanonik, cek lagi saat membuka URL tersebut. | Fokus ke judul daftar, kembali ke View All; jangan tampilkan nama atau placeholder halaman yang dilarang. |
| Kartu/panel → konfirmasi | **Use Template** dan **Use This Template** memanggil aksi yang sama. Tampilkan nama template, halaman awal lama → baru, dependensi, serta Apply dan Cancel. Saat prasyarat belum aktif tetapi boleh diketahui, jelaskan cara meminta akses; jangan menawarkan aktivasi global. | Simpan pemicu dan fokuskan aksi aman (Cancel). Trap fokus dan beri nama dialog. Cancel/Escape sebelum submit: tidak menulis apa pun dan kembali ke pemicu asli. |
| Konfirmasi → menyimpan → tujuan | Periksa ulang autentikasi, izin, template aktif dan dependensi; update default **akun sesi** dan audit perubahan dalam satu transaksi. Tahan submit ganda di UI dan buat operasi server idempoten, termasuk ketika respons sukses tidak diterima. | Selama proses, status “Menyimpan…” terbaca; jangan menawarkan batal seolah dapat membatalkan commit. Baru setelah commit berhasil terbitkan `yatu:template-applied` dan pindah ke dashboard baru. Login berikutnya memakai pilihan itu; akun lain tidak berubah. |

Gunakan aksi personal untuk `PUT /api/v1/me/default-dashboard` dan padanan aksi Livewire. Mengganti dari RAG / LLM ke E-Commerce tidak menghapus dokumen, mengubah izin/modul, memicu migrasi, transaksi penjualan atau API berbayar. Saat default kelak nonaktif atau akses dicabut, alihkan ke Overview (`general`) **jika berizin**, jika tidak kembali ke galeri. Jangan membuat redirect loop atau mengaktifkan kembali modul.

**Pencarian global bukan filter lokal.** Ctrl/Cmd+K membuka command palette dari shell: rute, halaman baru dilihat, komponen, tindakan dan record yang boleh diakses. Pindah item dengan panah, Enter membuka, Escape menutup dan mengembalikan fokus ke pemicu. Jangan menulis `q` galeri dari palette, dan jangan mengungkap hasil terlarang melalui saran maupun hitungan.

## Kegagalan dan pemulihan

Bedakan hasil kosong, state memuat, error dan akses ditolak. Tampilkan kerangka proporsional setelah 200 ms; jangan mengganti data sah dengan nol palsu. Tombol Retry bekerja tanpa reload penuh. Pada rollback preferensi **dan** audit tetap pada keadaan lama. Jika jaringan putus setelah submit, statusnya belum diketahui: baca ulang preferensi akun sebelum menawarkan pengiriman ulang; jangan menyatakan berhasil maupun gagal permanen tanpa konfirmasi.

| Kondisi | Respons yang diharapkan |
|---|---|
| Gambar gagal / hasil kosong | Pertahankan rasio dan semua aksi dengan placeholder domain. Untuk nol hasil beri penyebab berbasis filter, Clear filters menghapus filter termasuk q/favorit dan mengembalikan halaman 1. |
| Offline, timeout atau respons terbalik | Pertahankan daftar sah terakhir **untuk akun yang sama** dengan label belum diperbarui; jangan mengirim mutasi otomatis saat kembali online. Retry membaca query terkini. Respons usang tidak boleh menimpa hasil, panel atau fokus. |
| 401 / 419 | Jelaskan sesi kedaluwarsa, minta login/pemulihan sesi; setelah kembali validasi ulang konteks. Jangan replay Apply otomatis atau menampilkan cache akun lama. |
| 403 / sumber tak tersedia (404) | Jangan ungkap judul atau rincian yang tidak diizinkan. Bersihkan kartu/detail tak sah, muat ulang himpunan berizin dan pulihkan fokus. Untuk modul nonaktif, tolak pula URL langsung. Retry hanya bila akses sudah berubah. |
| 422 | Tampilkan kesalahan per field/parameter dengan teks yang bisa diperbaiki; pertahankan input sah dan fokuskan kesalahan pertama pada submit. Jangan mengubah default. |
| 409 / perubahan bersamaan | Muat ulang preferensi dan dependensi. Jika halaman awal lama berubah di tab lain, tunjukkan perbandingan terbaru dan minta konfirmasi baru. |
| 429 | Sampaikan batas sementara dan waktu boleh mencoba lagi (`Retry-After` bila tersedia), tahan Retry selama interval itu; tanpa loop permintaan otomatis. |
| 500 / penulisan audit gagal | Batalkan transaksi bila belum commit, buka kembali kontrol, beri pesan singkat dan Retry beserta ID permintaan bila tersedia. Jangan bocorkan exception, buat notifikasi sukses atau pindah halaman. |

## Skenario penerimaan setelah implementasi

1. Admin penuh, Showcase desktop 1440 px: 12 kartu, RAG urutan dua, panel terbuka dan 14 halaman. Kurangi izin akun kedua; cek jumlah kategori, View All, pencarian global/lokal, tautan langsung dan pagination tidak membocorkan hasil pertama.
2. Dari 390 px, gulir ke kartu, pilih dengan keyboard, buka detail lalu Preview, kembali dua kali. URL, judul, posisi gulir dan fokus harus sesuai pada setiap langkah; ulang melalui Back/Forward dan deep link di tab baru.
3. Mulai dua pencarian berurutan yang terpisah lebih dari 250 ms; selesaikan request lama terakhir. Hanya hasil query terakhir boleh muncul. Filter hingga seleksi hilang, lanjut hingga kosong, pulihkan dengan Clear filters.
4. Tandai favorit, coba Preview, batalkan Apply: hanya favorit berubah. Lalu konfirmasi dua kali, cek tepat satu perubahan dan satu audit. Login ulang akun A lalu akun B: hanya A menuju default baru. Ubah ke E-Commerce dan periksa dokumen RAG serta izin tetap sama.
5. Tahan transaksi, gagalkan audit atau putuskan jaringan setelah commit; uji pula 403, 422, 429 dan 500. Periksa pesan, fokus, retry, rollback atau rekonsiliasi dan tidak ada perubahan ganda. Nonaktifkan default dan verifikasi fallback aman.

Rekam bukti dengan URL sebelum/sesudah, akun dan preset sintetis, fokus aktif, jumlah hasil, nilai default dan jumlah audit yang relevan, tanpa identitas atau token sesi. Kriteria di atas menilai hasil implementasi kelak; tidak mengklaim pengujian browser sudah dijalankan.
