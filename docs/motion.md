# Gerak yang menjelaskan perubahan

**Spesifikasi interaksi, bukan rekaman animasi yang sudah berjalan.** Gunakan gerak untuk menunjukkan asal panel, perpindahan posisi atau perubahan nilai; jangan menunda akses ke konten sampai animasi selesai. Implementasi sasaran: CSS transitions/keyframes dan Alpine untuk interaksi lokal, Web Animations API untuk koordinasi dan pembatalan, View Transition API bila didukung, serta FLIP untuk perubahan posisi. Tidak perlu Flutter atau library fisika demi satu switch. Aturan fokus tetap mengikuti [sistem desain](design-system.md) dan [alur galeri](gallery.md).

## Token dan kebijakan efektif

| Kelompok | Nilai kontrak |
|---|---|
| Durasi | `--yatu-motion-{instant,micro,fast,normal,medium,slow,counter}` = `0/80/120/180/240/320/600 ms`. Durasi khusus teknik di bawah tidak perlu dibulatkan ke token terdekat. |
| Kurva | `--yatu-ease-standard: cubic-bezier(.2,0,0,1)` untuk perubahan dalam layar; `--yatu-ease-enter: cubic-bezier(0,0,.2,1)` saat masuk; `--yatu-ease-exit: cubic-bezier(.4,0,1,1)` saat keluar. |
| Jarak | Token jarak 4/8/16/24 px; batas spesifik teknik tetap berlaku (mis. stagger 6 px). Hindari parallax, efek mengikuti kursor, 3D dan loop dekoratif. |

**Balanced** adalah default: feedback, tab, exit, stagger terbatas dan counter KPI. **Full** dapat menambah shared element, spring dan morph hanya pada konteks di bawah. **Minimal** cukup feedback singkat tanpa perpindahan besar. **Off** berarti tanpa animasi, termasuk chart dan JS. Flag per teknik hanya mengizinkan teknik bila mode juga mengizinkannya; flag tidak memaksa teknik menyala.

Terapkan batas terketat antara konfigurasi, mode, preferensi reduce pengguna, dan `prefers-reduced-motion: reduce`. Bila salah satu meminta pengurangan, gunakan kolom terakhir matriks; Off tetap instan. Dengarkan perubahan sistem saat halaman terbuka, batalkan gerak yang sedang berlangsung, tetapkan nilai akhir, selesaikan cleanup dan pertahankan fokus tanpa reload. Aturan berlaku untuk CSS, Alpine, Web Animations, View Transition, requestAnimationFrame **dan Chart.js**. Simulasi playground hanya boleh menambah pembatasan, bukan memaksa Full melawan OS.

## Matriks bagian 10

| Teknik | Pemicu dan sasaran | Durasi dan batas | Saat reduced motion |
|---|---|---|---|
| Shared element | Hubungkan hanya thumbnail terpilih dengan preview besar. Nama transisi unik pada pasangan aktif, lepaskan setelah selesai/batal. Bila API tidak didukung gunakan fade. | 220–280 ms. Jangan beri seluruh grid nama yang sama. | Ganti langsung, tanpa fade pengganti. |
| Spring | Opsional pada knob switch atau indikator kecil. Satu pantulan sangat halus, bukan animasi panel. | 160–220 ms, overshoot ≤2 px. | Pindah langsung. |
| Morph | Opsional untuk hamburger menjadi X, play menjadi pause. Jika path tidak cocok gunakan crossfade. Nama aksesibel mengikuti aksi berikutnya. | 120–160 ms. | Ganti ikon langsung. |
| Stagger | Kartu galeri dan KPI pada masuk pertama, sekali per kunjungan; jangan ulang ketika memfilter atau render ulang. | Jeda 35 ms per item, total **jeda** ≤210 ms; geser 6 px. Sisa kartu tidak terus menambah jeda. | Tampilkan serentak. |
| Layout tab | Geser garis/pill ke posisi serta lebar tab aktual, ukur ulang setelah font siap, locale atau viewport berubah. Panel tab aktif segera tersedia. | 180 ms. | Posisikan indikator langsung. |
| Rolling numbers | Hanya KPI numerik yang memang berubah, dari nilai sebelumnya ke nilai baru. | 450–600 ms, tanpa pengulangan; aturan counter di bawah. | Angka final. |
| Huruf dan kata | Label, paragraf, tabel, kode, harga checkout dan OTP langsung terbaca. Hanya status singkat boleh crossfade. | 100 ms; tanpa acak huruf atau efek mengetik. | Teks final. |
| Exit | Toast, dropdown, dialog, drawer: tahan klik ulang, pulihkan fokus pada tempat aman dan bersihkan DOM/listener meski exit dibatalkan. | 120–160 ms. | Tutup dan bersihkan langsung. |
| Sidebar dan accordion | Perubahan rel desktop, drawer mobile, submenu dan rotasi chevron. Perbarui `aria-expanded` sesuai state logis. | 180–240 ms, chevron 120 ms. | Buka/tutup instan. |
| FLIP | Untuk reorder: ukur posisi awal (**First**), ubah urutan DOM dan ukur akhir (**Last**), hitung selisih (**Invert**), animasikan transform ke identitas (**Play**). Pertahankan fokus pada ID stabil. | 180–240 ms. | Ubah urutan langsung dan umumkan posisi baru. |
| Modal dan tombol | Modal masuk opacity + scale .97→1; umpan balik tombol ditekan scale .98, bukan perubahan layout. | Modal 180 ms; tekan 80 ms. | Tanpa skala; fokus dan warna tetap jelas. |
| Grafik | Animasi awal dan perubahan rentang pada data yang sama; matikan untuk frekuensi tinggi, pertahankan label/satuan. | 350 ms awal, 180 ms pembaruan. | Durasi 0, hentikan animasi Chart.js yang aktif. |
| Skeleton dan progres | Placeholder mengikuti dimensi hasil, baru tampil setelah **200 ms** menunggu. Gunakan progres nyata bila diketahui atau status indeterminate tanpa persentase palsu. | Shimmer lembut hanya saat menunggu; hentikan saat selesai atau gagal. | Statis + teks status. |
| Navigasi | Fade konten saja bila transisi tidak memakai shared element. Shell, scroll yang dipertahankan, dan navigasi tetap tersedia. | 120–160 ms; jangan lapisi fade di atas shared element. | Langsung. |

## Counter dan siklus hidup

1. Pisahkan angka mentah dari teks terformat. Pada nilai pertama, tampilkan hasil langsung. Bandingkan nilai mentah dengan nilai terakhir, bukan dengan string berformat. Jangan mulai ulang karena render Livewire lain, perubahan tema atau perpindahan fokus.
2. Saat KPI benar-benar berubah, gunakan `requestAnimationFrame` dengan waktu yang berlalu, lalu `Intl.NumberFormat` sesuai locale, unit dan precision kartu. Di tengah animasi tunggal yang terputus, mulai dari angka yang **sedang terlihat**, bukan nilai awal lama. Pada aliran pembaruan yang lebih cepat dari durasi animasi, hentikan interpolasi dan tampilkan nilai terbaru langsung.
3. Gunakan teks akhir yang dapat diakses; `aria-hidden` untuk frame perantara. Bila perlu pengumuman, umumkan hasil final sekali, bukan tiap frame. Null berarti belum ada data, bukan nol. Jangan interpolasi null, ID, tanggal, huruf, angka tabel atau stream token.
4. Prioritaskan transform dan opacity. Hentikan gerak saat elemen offscreen. Saat preferensi berubah, pengguna berpindah halaman atau komponen dilepas, batalkan timer, observer, frame, animasi dan listener, serta hancurkan instance chart. Jangan menunggu `transitionend` saja: sediakan penyelesaian idempoten untuk selesai, batal, durasi nol dan unmount. State akhir, scroll lock, fokus dan status `inert` tidak boleh tersangkut.

## Playground dan kriteria penerimaan

Untuk **setiap baris** matriks, gunakan implementasi produksi dalam Motion Playground: satu contoh sebelum/sesudah, kapan layak dipakai, Replay, pilihan mode, durasi, easing, simulasi reduce, kode dan Copy dengan umpan balik kegagalan. Tampilkan mode yang diminta **dan** mode efektif beserta alasan (contoh: “Full diminta; gerak dikurangi oleh sistem”). Replay tidak menulis preferensi. Konten harus bisa digunakan sejak awal; tidak ada kewajiban menonton replay.

| Skenario uji setelah implementasi | Hasil yang harus diamati |
|---|---|
| Buka dengan reduce aktif; ubah OS ke reduce di tengah modal, chart, counter dan shimmer | Konten/angka akhir benar, chart durasi nol, tidak ada shimmer atau angka bergulir; modal tetap bisa ditutup dan fokus kembali. |
| Ubah locale/font, resize kontainer, pindah tab cepat; reorder via keyboard | Indikator tidak melompat ke koordinat lama. Urutan baca, fokus dan pengumuman sama dengan urutan visual. |
| Klik dua kali, batalkan exit, Back saat shared element atau fetch berlangsung | Satu aksi logis, tidak ada lapisan transparan yang mencegat klik, tidak ada kunci scroll atau nama transisi tersisa. |
| Kirim nilai nol, null, nilai identik, lalu burst KPI; uji pembaca layar | Nol berbeda dari kosong; tidak ada replay semu, antrean animasi tertinggal atau pengumuman per frame. |
| Navigasi masuk/keluar 20 kali dan jalankan Replay lagi | Satu listener per aksi, tidak ada chart lama, timer, observer atau frame tersisa setelah unmount. Catat hasil dengan mode, OS, viewport dan bukti, bukan sekadar menyatakan “halus”. |
