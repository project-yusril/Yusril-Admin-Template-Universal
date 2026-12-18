# ADR-0001: Satu aplikasi, state personal terpisah, demo lokal

**Status:** diterapkan dan [diuji sejak baseline awal](../progress.md#task-69-dua-template-preview-dan-halaman-awal-2026-12-18). [Registri runtime](../dashboards.md#registri-runtime) berkembang sejak keputusan ini; seluruh kontrak rilis belum diterapkan. **Tanggal:** 2026-12-18.

**Konteks.** Tiga puluh tujuh dashboard memiliki shell, identitas akun dan policy yang sama, tetapi akses dokumen, angka stok, transaksi dan layout tidak boleh bercampur. Membuat stack yang berbeda per dashboard meningkatkan biaya instalasi tanpa membantu perjalanan login → pilih default → login ulang.

**Keputusan.** Gunakan modular monolith Laravel, Blade/Livewire/Alpine dan PostgreSQL. Satu action server melakukan apply default dan audit atomik. Registry menentukan menu, dashboard dan widget yang mungkin; query/policy menentukan yang boleh dilihat. Preview dan demo memakai data sintetis dan adapter lokal. Template bukan perintah install dan registry bukan pemberian izin.

| Alternatif | Mengapa tidak dipilih |
|---|---|
| SPA + backend terpisah | Memperbanyak lifecycle router, autentikasi dan hydration; framework SPA juga di luar mandat. |
| Microservice per contoh domain | Membutuhkan orkestrasi dan konsistensi lintas service untuk alur yang dapat diselesaikan dalam transaksi lokal. |
| Simpan default hanya di localStorage | Preferensi hilang lintas perangkat, tidak atomik dengan audit dan mudah tertukar antar akun browser. |
| Preview memakai API AI langsung | Biaya, kerahasiaan dan hasil tidak deterministik; gagal pada instalasi tanpa key. |

**Konsekuensi.** Rilis dan migrasi tetap dikoordinasikan bersama; batas module/action harus diuji untuk menghindari ketergantungan silang. PostgreSQL juga dibutuhkan di CI. Mock membuktikan kontrak UX, **bukan** kualitas model atau keberhasilan pemrosesan eksternal. Tinjau keputusan bila terdapat kebutuhan skalabilitas terukur dan isolasi operasional yang tidak tercapai. Jika diganti, buat ADR baru yang menyebut nomor ini dan rencana migrasi; jangan hapus riwayat keputusan.
