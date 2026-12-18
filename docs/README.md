# Peta dokumentasi YATU 1.0.0

Pemilik keputusan produk: **Yusril**. [Progress](progress.md) adalah sumber status implementasi dan bukti, sedangkan [handoff](handoff.md) adalah sumber urutan kerja berikutnya. Bagian berlabel **runtime** atau **baseline** menjelaskan irisan kode yang tersedia. Bagian **target 1.0.0** tetap kontrak penerimaan, bukan daftar fitur yang sudah dikirim; **usulan** bisa diganti setelah ditinjau.

**Mulai di sini:** [pakai lima dashboard](user-guide.md) · [unggah dan buka kembali versi RAG](user-guide.md#unggah-dan-buka-kembali-versi-rag) · [siapkan lingkungan](deployment.md) · [verifikasi perubahan](testing.md) · [lanjutkan Task 16](handoff.md#task-16-berikutnya-pemeriksaan-integritas-unggahan-rag). [Rute web runtime](dashboards.md#rute-rag-runtime) tidak dideskripsikan oleh [OpenAPI v1](api.yaml), yang masih merupakan target rilis.

| Area | Dokumen | Keputusan yang dapat diambil |
|---|---|---|
| Produk | [Kebutuhan & lingkup](requirements.md) | Siapa pengguna, apa hasilnya, kapan satu irisan dianggap siap? |
| Pengguna akhir | [Panduan pengguna](user-guide.md) | Langkah login sampai ganti halaman awal, makna tombol dan pemulihan saat gagal. |
| UX aplikasi | [Galeri dan tugas pengguna](gallery.md) | Bagaimana seleksi, detail, preview, bookmark, konfirmasi, Back dan retry bekerja? |
| UI | [Design system](design-system.md) · [Komponen](components.md) · [Motion](motion.md) | Token, pola layar, kontrak Blade, keyboard, tema dan reduced motion. |
| Bahasa | [Pedoman ID/EN](localization.md) | Kunci terjemahan, naskah tindakan, label pembaca layar, angka dan batas tanggal lokal. |
| Katalog | [Dashboard](dashboards.md) · [Modul kerja](modules.md) · [Alur domain](domain-flows.md) | Halaman, KPI, slug, izin dan contoh keterlacakan angka sampai record. |
| Angka dashboard | [Kamus metrik](metrics.md) | Rumus, unit, kohor, cutoff, nol vs tidak tersedia dan drill-down untuk RAG, E-Commerce dan Deep Learning. |
| Situs publik | [Brief landing](landing-page.md) · [DESIGN.md](DESIGN.md) · [SEO](seo.md) · [Bukti prototipe](preview/verification.md) | Konten publik, CTA, tampilan dan aturan pengindeksan tanpa membuka admin. |
| Sistem | [Arsitektur & panduan ekstensi](architecture.md) · [Keputusan desain](decisions/0001-foundation.md) | Batas modul, pemilik state, aliran permintaan, penambahan dashboard/menu/widget. |
| Data dan antarmuka | [Database & ERD](database.md) · [OpenAPI v1 (YAML)](api.yaml) · [Konfigurasi](configuration.md) | Integritas relasi, kontrak jaringan, prioritas setting serta pemisahan secret. |
| Akses | [Keamanan & privasi](security.md) | Policy, role, cakupan record, audit, unggahan, ekspor, siklus hidup data. |
| Delivery | [Pengujian & bukti](testing.md) · [Deployment & pemulihan](deployment.md) | Gate CI, verifikasi visual, penanganan bug, rollback dan latihan restore. |
| Pengelolaan | [Progress & matriks](progress.md) · [Referensi eksternal](references.md) | Apa yang faktual, apa yang menunggu implementasi dan bagian mana dari tool eksternal relevan. |
| Alih kerja | [Handoff ke chat baru](handoff.md) | Reproduksi baseline, urutan perubahan, indikator selesai, dan batas yang tidak boleh dilanggar. |

**Jejak RAG runtime:** [alur pengguna](user-guide.md#unggah-dan-buka-kembali-versi-rag) → [rute](dashboards.md#rute-rag-runtime) → [arsitektur](architecture.md#alur-rag-runtime) → [skema](database.md#unggahan-rag-runtime) dan [disk](configuration.md#disk-unggahan-rag-runtime) → [izin](security.md#unggahan-dan-riwayat-rag-runtime) → [bukti Task 14–15](progress.md#task-14-unggah-teks-dan-pratinjau-chunk-rag-2026-12-18).

## Cara menggunakan spesifikasi

1. Untuk alur pertama, baca kebutuhan → galeri → izin → database/API → tes `AT-01` sampai `AT-05`. Jangan mulai dengan membuat ratusan link sidebar.
2. Untuk batch domain, pilih satu baris dashboard dan modul, ikuti data contoh di alur domain, tetapkan aksi/izin dan fixture sebelum merancang KPI.
3. Untuk review desain, lihat [acuan visual](design-system.md) dan screenshot aktual di [progress](progress.md). Gambar konsep asli disebut di dokumen desain, tetapi tidak disertakan dalam clone. Angka menu, pengguna dan data mengikuti registry/akun. Jika ilustrasi bertentangan dengan kontrak tertulis, prioritaskan kontrak dan catat selisihnya.
4. Untuk perubahan scope, catat alasan, dampak ke pengguna/data/izin, dokumen yang berubah, penanggung jawab, dan kriteria uji baru. Perubahan API yang merusak klien memerlukan versi atau masa transisi; keputusan arsitektur yang diganti tetap disimpan sebagai riwayat.
5. Saat menyerahkan fitur, sertakan identifier requirement, route, policy, fixture, commit/build, hasil tes dan path bukti. Jangan menautkan hasil build sementara sebagai dokumentasi permanen atau menyimpan session cookie di artefak.

## Pemetaan ke master prompt

| Bagian asal | Acuan kerja | Pemeriksaan utama |
|---|---|---|
| 1–3: hasil, acuan visual, interaksi | Kebutuhan, Design system, Galeri | AT-01..05 dan AT-08..09 |
| 4–5: dashboard dan submenu | Dashboard, Modul kerja, Konfigurasi | AT-02 dan AT-07 |
| 6 dan 8: UI dan event | Komponen, Bahasa, Arsitektur | AT-07..09 |
| 7: enam domain | Alur domain, Database, OpenAPI | AT-06 dan AT-10 |
| 9–10: token dan gerak | Design system, Motion | AT-08..10 |
| 11–13: stack, env, entitas | Arsitektur, Konfigurasi, Database, ADR | AT-10..13 dan AT-15 |
| 14: izin dan integrasi | Keamanan, OpenAPI, Arsitektur | AT-01, AT-04, AT-11 |
| 15–16: pelaksanaan dan bukti | Progress, Pengujian, Deployment | Semua gate; hasil aktual dipisahkan dari target |
| Tambahan Yusril: landing, SEO, audit dan alat | Brief landing, DESIGN.md, SEO, Referensi | LP-01..05, SEO-01..04, AT-14 |
