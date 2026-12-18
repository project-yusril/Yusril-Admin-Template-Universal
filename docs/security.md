# Keamanan, otorisasi dan privasi

**Snapshot runtime:** login/logout Fortify dan throttle; Admin/Viewer melalui Spatie. `/admin/access` menolak akun tanpa izin dengan `403`; template nonaktif atau tidak diizinkan dan sumber RAG di luar scope mendapat `404`. Pencarian dan detail RAG memeriksa izin dashboard, pemilik, batch demo, status `ready`, versi dan potongan. Teks sumber di-escape. Query GET dapat tersimpan di riwayat browser; jangan masukkan data sensitif ke demo. Favorit, default dan layout Custom memakai scope akun aktif dengan CSRF; simpan layout mengecek izin sumber dan revisi. Lihat [rute runtime](dashboards.md#registri-runtime) dan [bukti regresi](progress.md).

**Target rilis:** aturan di bagian berikutnya juga mencakup Sanctum, MFA/recovery, verifikasi email, lifecycle unggahan, manajemen sesi dan ekspor yang belum diterapkan.

## Unggahan dan riwayat RAG runtime

- Form, mutasi unggah dengan CSRF, riwayat, dan detail memerlukan dashboard aktif dan `dashboards.rag-llm.view`, ditambah `dashboards.rag-llm.upload` (diberikan ke Admin oleh seeder, tidak ke Viewer). Tanpa akses dashboard: `404`; dengan akses dashboard tetapi tanpa izin unggah: `403`. Kepemilikan selalu dari sesi, bukan input. Detail di luar scope atau file yang gagal pemeriksaan integritas: `404`.
- Byte asli hanya disimpan di [disk privat](configuration.md#disk-unggahan-rag-runtime). Detail memeriksa ukuran dan SHA-256, lalu menampilkan data sebagai teks ter-escape. Riwayat hanya membaca metadata milik akun tanpa membaca file. Respons sukses keduanya memakai `Cache-Control: private, no-store` dan `Referrer-Policy: no-referrer`. Tidak ada URL unduhan, termasuk URL bertanda tangan.
- Nama berkas juga privat. Filter `q` lewat GET masih mungkin tersimpan di riwayat browser dan log akses, jadi hindari nama sensitif untuk demo. Lihat [rute](dashboards.md#rute-rag-runtime) dan [bukti isolasi](progress.md#task-15-riwayat-versi-unggahan-rag-2026-12-18).

## Batas kepercayaan dan sumber data

Landing dan aset contoh publik dipisah dari shell admin. Browser membawa input tidak tepercaya; semua validasi penentu berada di server. Cookie session bersifat rahasia; CSRF melindungi mutasi sesi, bukan pengganti policy. Token Sanctum memiliki ability terbatas **dan** harus lolos policy. Session cookie first-party/stateful Sanctum memakai proteksi CSRF Laravel. Query model harus dibatasi sejak pengambilan, bukan mengambil semua data lalu menyembunyikannya di Blade.

| Profil | Boleh (bila permission spesifik diberikan) | Tidak otomatis boleh |
|---|---|---|
| Viewer | Melihat sumber berizin, mengubah preferensi/favorit/layout pribadi | Ekspor massal, mengubah record domain |
| Analyst | Preview laporan, olah dan ekspor hasil scoped | Mengubah invoice atau permission |
| Operator | Membuat atau mengubah record yang ditugaskan | Menyetujui pekerjaan sendiri tanpa kebijakan eksplisit |
| Manager | Menyetujui item dalam lingkup yang diberikan | Membaca semua dokumen privat organisasi |
| Developer | Playground mock, metadata konfigurasi tersaring | Secret, host arbitrer, akses staf/pasien |
| Administrator | Mengelola akun/modul dalam kewenangan | Eskalasi role sendiri, mencabut admin terakhir |
| Super Admin | Konfigurasi global dan delegasi berizin | Mengabaikan aturan domain, audit, kepemilikan preferensi atau validasi input |

Pemeriksaan efektif: akun aktif → autentikasi → module/flag → capability → scope pemilik/penugasan → status record → validasi input → mutasi. Cek lagi pada tindakan Livewire, API, worker dan unduhan. Gunakan 401 untuk API tanpa identitas; 403 jika objek boleh diketahui tetapi tindakan tidak diizinkan; 404 bila objek tidak boleh diketahui. Kebijakan sama untuk direct URL, global search, autocomplete, penghitung, CSV, notifikasi dan halaman Recent. Alias dashboard tidak boleh menjadi jalan pintas melewati policy.

## Siklus identitas

- Fortify: login, logout, lupa/reset sandi, verifikasi email, challenge dua faktor, recovery codes. Link reset kadaluarsa dan satu kali pakai; respons permintaan reset tidak mengonfirmasi apakah email terdaftar. Fitur registrasi produksi mati kecuali disetujui. Halaman Auth di katalog hanya sandbox, bukan registrasi hidup.
- Regenerasi session setelah login, invalidasi sesi dan rotasi CSRF saat logout. Session driver database untuk daftar perangkat dan revoke; verifikasi ulang pada perubahan password, MFA, token dan role sensitif. Lock screen meminta autentikasi ulang, tidak sekadar menutup konten dengan overlay.
- Batasi login per menit dengan kombinasi akun terkanonisasi dan IP serta pembatas API per identitas. Simpan password hash melalui framework, recovery code/rahasia 2FA terproteksi sesuai package; jangan pernah log nilai. Buat admin pertama via prompt interaktif rahasia di TTY; bukan password yang disimpan di seed/riwayat shell. Jangan menerbitkan token contoh aktif.

## Aturan berdasarkan aset

| Aset | Kontrol | Bukti review yang diperlukan |
|---|---|---|
| Preferensi, favorit, recent, layout | Owner dari sesi; validasi schema dan batas; optimistic locking untuk layout | Dua akun dan dua tab; versi basi ditolak tanpa menimpa perubahan tersimpan. |
| Dokumen privat dan sitasi | Disk privat, nama acak, batas byte/tipe sebenarnya, MIME allowlist, pembacaan teks terbatas; unduh melalui policy dan URL berumur pendek | Fixture milik B tidak muncul di retrieval A maupun saat membuka sitasi; pencabutan akses membatalkan pembacaan baru. |
| Konten HTML/Markdown dan keluaran mock | Escaping Blade default; sanitasi HTML/URL dengan allowlist (jangan render instruksi dari dokumen); simpan teks mentah terpisah dari render | Teks sintetis tampil sebagai data, bukan markup aktif; error tidak membocorkan prompt atau path lokal. |
| Laporan/ekspor | Filter dan scope sama dengan query layar; lindungi sel teks yang bisa dievaluasi sebagai formula termasuk whitespace awal; field numeric tetap numerik; tautan download privat yang kadaluarsa | Audit jumlah baris dan filter teredaksi, hak download diperiksa ulang, file usang dibersihkan. |
| Builder dan konfigurasi | Allowlist key, tipe, nilai, dimensi dan dependensi; jangan deserialize class dari JSON; admin import hanya subset yang diperbolehkan | Unknown key, posisi tidak valid dan secret ditolak tanpa partial apply. |
| Integrasi | Default mock tanpa jaringan. Provider nyata perlu flag terpisah, izin, tujuan server yang disetujui, TLS, timeout, cancel dan retry terbatas | Uji fake transport menegaskan nol panggilan eksternal saat demo dan pada apply template. |
| Log & audit | Field terpilih: actor, action, subject, request ID, waktu UTC, status dan perubahan aman; append-only bagi aplikasi biasa | Tidak ada Authorization header, cookie, reset token, teks upload, key AI atau prompt sensitif di log/Config/JS Vite/trace CI. |

## Tata kelola operasional (tambahan usulan)

Klasifikasi: publik (copy landing/aset sintetis), internal (metrik agregat), privat per akun (dokumen, chat, preferensi), rahasia (key, sesi, MFA). Pisahkan akses storage, laporan dan backup. Pemilik data menetapkan masa simpan per kelas **sebelum produksi**, termasuk penghapusan file, chunk, embedding, hasil ekspor, cache, log dan kedaluwarsa salinan backup. Jangan menjanjikan kepatuhan hukum, anonimitas, atau penghapusan backup instan tanpa kebijakan dan bukti. Catat penanggung jawab insiden serta jalur komunikasi di runbook deployment setempat, bukan kontak fiktif.

Saat diduga ada paparan: hentikan distribusi artefak terkait, batasi akses, catat waktu/request ID tanpa menyalin data privat, cabut sesi/token terdampak, rotasi secret melalui pengelola secret, lakukan pemulihan dan tes regresi di lingkungan terisolasi. Persetujuan manusia wajib sebelum impor produksi, perubahan peran global, penghapusan data atau pemulihan backup. QA fokus pada kontrol dan regresi dengan fixture milik proyek.
