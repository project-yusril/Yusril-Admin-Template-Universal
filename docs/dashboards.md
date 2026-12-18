# Registri dashboard YATU

**Status: spesifikasi target 1.0.0, bukan daftar fitur yang sudah berjalan.** Setiap baris adalah satu submenu Dashboard Templates, satu kartu galeri, satu tujuan navigasi, dan satu konfigurasi widget. Nama, slug, ikon Lucide dan kategori di bawah adalah identitas registri; terjemahan label tidak mengubah slug.

## Registri runtime

`config/dashboards.php` menyediakan lima template. Entri harus `enabled` dan akun perlu `dashboards.{slug}.view`. Kelimanya memiliki Preview baca-saja. Bagian Preview bukan halaman modul rilis. Gunakan [panduan pengguna](user-guide.md) dan [bukti per fitur](progress.md); katalog 12 Showcase dan 37 Extended di bawah tetap target.

| Slug | Rute web atau bagian yang tersedia |
|---|---|
| `ecommerce` | `GET /dashboards/ecommerce`: Overview, Orders, Inventory. |
| `rag-llm` | Overview, Documents, Source Search, serta unggah dan riwayat versi privat di luar Preview. Lihat [rute RAG runtime](#rute-rag-runtime). |
| `deep-learning` | `GET /dashboards/deep-learning`: ringkasan dataset, run sintetis, grafik dan checkpoint. |
| `academic` | `GET /dashboards/academic`: filter jadwal dan simulasi bentrok tanpa simpan. |
| `custom` | `GET /dashboards/custom`: layout privat. Tanpa `preview=1`, editor tersedia; `POST /dashboards/custom/layout` memakai sesi, CSRF, `expected_revision`, dan aksi `save`, `import`, atau `reset`. Revisi basi mendapat `409`. |

Galeri ada di `GET /dashboard/templates`; `/dashboard` menyelesaikan halaman awal tersimpan. Parameter `preview=1` tidak menulis preferensi atau layout. Ini rute Blade, bukan [API v1](api.yaml).

### Rute RAG runtime

Semua rute memerlukan sesi login, entri `rag-llm` aktif dan `dashboards.rag-llm.view`. Rute form, simpan, riwayat, dan detail unggahan juga memerlukan `dashboards.rag-llm.upload` dan bukan bagian Preview galeri. Lihat [aturan akses](security.md#unggahan-dan-riwayat-rag-runtime) dan [cara pakai](user-guide.md#unggah-dan-buka-kembali-versi-rag).

| Method dan rute web | Nama rute | Perilaku |
|---|---|---|
| `GET /dashboards/rag-llm` | `dashboards.show` dengan `slug=rag-llm` | Filter `document_q` dan `document_status`; pencarian terpisah memakai `source_q` maksimal 160 karakter dan `top_k` 1–5 (default 3), hanya untuk sumber demo `ready` milik akun. |
| `GET /dashboards/rag-llm/sources/{document}/{version}/{ordinal}` | `dashboards.rag.source` | Detail potongan demo berizin; mempertahankan konteks filter saat kembali. |
| `GET /dashboards/rag-llm/upload` | `dashboards.rag.upload` | Form unggah terpisah. |
| `POST /dashboards/rag-llm/upload` | `dashboards.rag.upload.store` | Multipart `file` dan CSRF; hanya `.txt` UTF-8 hingga 4.096 byte. Sukses mengarahkan ke detail versi baru (`303`). |
| `GET /dashboards/rag-llm/uploads` | `dashboards.rag.upload.history` | Metadata versi milik sesi aktif, 10 per halaman; `q` maksimal 100 karakter untuk nama berkas, `page` bilangan bulat positif hingga sembilan digit tanpa nol di depan. |
| `GET /dashboards/rag-llm/uploads/{upload}` | `dashboards.rag.upload.preview` | Detail versi ber-UUID, memeriksa kepemilikan dan integritas file. Menghitung potongan untuk pratinjau, bukan mengindeks; tidak menyediakan unduhan. |

## Katalog menurut urutan tampilan

**Showcase** mencakup nomor 1 sampai 12. **Extended** mencakup nomor 1 sampai 37, bukan 37 kartu tambahan. Jumlah ini berlaku untuk akun dengan akses penuh dan semua dependensi aktif; hitungan kategori, hasil pencarian dan jumlah halaman yang ditampilkan harus dihitung dari entri yang tersedia setelah preset dan izin diterapkan.

| No. | Nama / slug | Ikon | Kategori | KPI | Grafik dan tabel | Aksi utama |
|---:|---|---|---|---|---|---|
| 1 | E-Commerce / ecommerce | shopping-cart | Business | omzet bersih, pesanan, AOV, retur | tren omzet, kategori, pesanan terbaru | buka pesanan |
| 2 | RAG / LLM / rag-llm | brain | AI & Data | dokumen siap, kueri, p95, cakupan sitasi | pipeline indeks, token per model, riwayat kueri | coba chat bersitasi |
| 3 | Deep Learning / deep-learning | network | AI & Data | run aktif, epoch, val loss, GPU | loss train vs validasi, learning rate, checkpoint | bandingkan run |
| 4 | Analytics / analytics | chart-line | AI & Data | pengguna, sesi, konversi, retensi | funnel, cohort, sumber trafik | simpan segmen |
| 5 | Project Management / projects | kanban | Operations | proyek, selesai, terlambat, beban | burndown, Kanban, tenggat | pindah tugas |
| 6 | Education (LMS) / lms | graduation-cap | Education | kursus, peserta, kelulusan, tugas | progres, nilai, pengumpulan | buka kelas |
| 7 | CRM / crm | contact | Business | prospek, peluang, nilai pipeline, win rate | funnel tahap, tindak lanjut | perbarui tahap |
| 8 | ERP / Inventory / erp-inventory | boxes | Operations | stok, nilai persediaan, PO, stok kritis | mutasi, gudang, reorder | catat mutasi |
| 9 | Healthcare / healthcare | heart-pulse | Others | janji, kunjungan, antrean, waktu tunggu | tren kunjungan, jadwal sintetis | saring layanan |
| 10 | Finance / finance | wallet | Business | pemasukan, biaya, saldo, piutang | arus kas, anggaran, transaksi | ekspor periode |
| 11 | Overview / general | gauge | Business | pengguna, tugas, modul, aktivitas | tren pengguna, aktivitas terbaru | buka modul |
| 12 | Custom / custom | layout-grid | Others | sesuai widget | grid tersimpan per akun | edit layout |
| 13 | POS / pos | store | Business | penjualan, struk, kas, retur | penjualan per jam, sesi kasir | buka struk |
| 14 | Sales / sales | trending-up | Business | target, realisasi, selisih, unit | wilayah, peringkat produk | ubah target demo |
| 15 | Accounting / accounting | calculator | Business | debit, kredit, utang, piutang | saldo akun, jurnal | telusuri entri |
| 16 | Warehouse / warehouse | warehouse | Operations | masuk, keluar, kapasitas, selisih | okupansi, transfer | cek lokasi |
| 17 | HRIS / hris | users | Operations | pegawai, hadir, cuti, posisi | distribusi, permintaan cuti | tinjau permintaan |
| 18 | Academic / academic | school | Education | mahasiswa, dosen, SKS, kelas | angkatan, beban dosen, jadwal | filter prodi |
| 19 | RAG / rag | database | AI & Data | chunk, indeks, recall@k, p95 | hasil retrieval, evaluasi relevansi | uji retrieval |
| 20 | LLM / llm | bot | AI & Data | request, token masuk/keluar, estimasi biaya | latensi per model, percakapan | bandingkan model |
| 21 | Generative AI / generative-ai | sparkles | AI & Data | generasi, waktu, kegagalan, biaya | tipe output, galeri hasil | uji prompt |
| 22 | AI Agents / agents | workflow | AI & Data | run, tool calls, sukses, persetujuan | diagram langkah, antrean | periksa run |
| 23 | Machine Learning / ml | brain | AI & Data | dataset, eksperimen, versi, skor | evaluasi per tugas, prediksi | pilih metrik |
| 24 | Computer Vision / vision | scan-eye | AI & Data | gambar, anotasi, mAP, latensi | distribusi kelas, bounding box | tinjau anotasi |
| 25 | NLP / nlp | languages | AI & Data | teks, bahasa, F1, durasi | label, contoh kesalahan | klasifikasi demo |
| 26 | Data Science / data-science | flask-conical | AI & Data | fitur, baris, null, eksperimen | histogram, korelasi, dataset | profil kolom |
| 27 | Business Intelligence / bi | chart-pie | AI & Data | laporan, sumber, kesegaran, kualitas | target vs aktual, refresh | drill-down |
| 28 | Research / research | microscope | Education | proyek, publikasi, hibah, luaran | tren tahunan, tim peneliti | filter tahun |
| 29 | API / api | cable | Operations | request, RPS, p95, error | kode HTTP, endpoint | buka trace tersamarkan |
| 30 | Automation / automation | zap | Operations | workflow, run, gagal, durasi | tren eksekusi, retry | simulasi workflow |
| 31 | Bots / bots | messages-square | Operations | bot, pesan, sesi, gagal | kanal, percakapan | uji perintah |
| 32 | IoT / iot | radio | Operations | perangkat, online, event, alarm | telemetri, status perangkat | pilih rentang |
| 33 | Infrastructure / infrastructure | server | Operations | CPU, RAM, disk, uptime | jaringan, layanan, antrean | lihat insiden |
| 34 | Security / security | shield-check | Operations | peringatan, insiden, login gagal, tertangani | tingkat risiko, log akses | tinjau peringatan |
| 35 | Helpdesk / helpdesk | headset | Operations | tiket, backlog, SLA, kepuasan | waktu resolusi, antrean | tetapkan petugas |
| 36 | Logistics / logistics | truck | Operations | kiriman, tiba, tertunda, transit | status, pengecualian | lacak kiriman |
| 37 | CMS / cms | file-text | Others | draf, terbit, kunjungan, revisi | tren konten, daftar artikel | pratinjau artikel |

## Rute, data dan izin

Bagian ini menjelaskan kontrak target; rute Blade yang tersedia tercantum pada [registri runtime](#registri-runtime).

Gunakan `GET /dashboards/{slug}`, nama `dashboards.show`, parameter `slug`, izin `dashboards.{slug}.view`. Contoh: `GET /dashboards/rag-llm` memerlukan `dashboards.rag-llm.view`; akses itu **tidak** memberi hak atas semua dokumen, widget atau aksi di dalamnya. Periksa status modul, dependensi dan kebijakan record di server pada akses langsung, refresh, ekspor dan pembukaan detail. `gallery` adalah alias halaman awal galeri, bukan slug dashboard ke-38.

Setiap dashboard harus menampilkan judul, filter tanggal, pembanding periode setara, waktu pembaruan, refresh, ekspor berizin dan detail record. Konversi rentang tanggal lokal menjadi interval `[awal, akhir)` UTC. KPI, grafik, tabel dan ekspor harus membaca himpunan record berizin dan rentang yang sama. Klik KPI memfilter tabel; reset memulihkan filter sebelumnya. Sediakan ringkasan dan tabel alternatif untuk grafik. Bedakan angka nol dari nilai yang tidak tersedia. Data sintetis dan adapter simulasi diberi label **Demo Data**.

## Dari galeri ke halaman awal

1. Buka `GET /dashboard/templates` (`dashboard.templates.index`); contoh `?category=ai-data&selected=rag-llm&view=grid`. URL juga menyimpan `q`, `sort`, `favorites` dan `page`. Validasi nilai, reset halaman saat filter berubah dan pulihkan keadaan ketika Back/Forward. Pencarian lokal menunggu 250 ms dan mengabaikan respons usang; Ctrl/Cmd+K mencari lintas sumber berizin.
2. Di desktop demo, pilih RAG / LLM dan buka detail awal hanya bila diizinkan. Seleksi sementara tidak mengubah default. Jika filter menyembunyikan pilihan, tutup panel; bila hasil kosong, tawarkan **Clear filters**. Di ponsel, buka detail setelah pengguna memilih kartu; kembali memulihkan fokus dan posisi gulir.
3. Panel memuat fitur, **Included Pages**, jumlah aktual, **View All** dan **Tech Stack**. Untuk RAG / LLM ada 14 halaman saat semua diizinkan (baris `rag-llm` di [menu kerja](modules.md)). **Preview** membuka demo baca-saja dengan tautan kembali; favorit unik per akun dan slug. Jangan ungkap entri terlarang melalui alamat, pencarian atau jumlah.
4. **Use Template** di kartu dan **Use This Template** di panel memanggil aksi yang sama. Konfirmasi menampilkan nama, default lama, default baru dan dependensi. Batal tidak menulis. Bila dependensi belum aktif, jelaskan prasyarat dan jalur permintaan akses, bukan mengubah konfigurasi global.
5. Saat konfirmasi, periksa ulang izin, simpan preferensi akun dan audit dalam satu transaksi. Submit ganda menghasilkan satu perubahan; kirim `yatu:template-applied` hanya setelah commit. Arahkan ke dashboard terpilih; kegagalan mempertahankan default lama dan menyediakan **Retry**. Setelah login ulang, akun yang sama membuka pilihannya; akun lain tidak berubah. Bila default dinonaktifkan, buka Overview (`general`) jika diizinkan, atau galeri.

**Contoh penerimaan:** memilih E-Commerce sesudah RAG / LLM tidak menghapus dokumen RAG, menjalankan migrasi, memberi izin tambahan, atau memanggil API berbayar. Perilaku kerja tiap domain dirinci dalam [skenario penerimaan](domain-flows.md).

## Menambah dashboard atau widget tanpa mengubah layout inti

Daftarkan slug unik, urutan, kategori, ikon, modul/dependensi, izin, thumbnail lokal, fitur, halaman kanonik, widget dan rentang awal di registri. Hubungkan submenu dengan `dashboards.show` beserta parameternya, tambahkan label EN/ID, dan cek ikon saat build. Galeri, panel dan sidebar harus membaca entri yang sama; jangan menyalin daftar statis ke template.

Untuk widget, daftarkan ID stabil, label, versi skema, komponen dan penyedia data yang diizinkan, opsi default, batas grid, kemampuan ubah ukuran/hapus, interval refresh dan izin. Misalnya `rag.queries` memakai `stat-card`, penyedia `rag.query-count`, izin `rag.retrieval.view`, lebar awal 3 kolom, minimum 2 pada grid desktop dan refresh `0` (manual). Sertakan ID widget di konfigurasi dashboard; uji penyedia, posisi responsif, ekspor dan akses akun terbatas sebelum menerbitkannya.
