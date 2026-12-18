# DESIGN.md: lembar antrean

**Arah visual:** buat landing Yusril Admin Template Universal seperti lembar serah terima kerja. Judul menyatakan manfaat produk: satu aplikasi dengan halaman awal pilihan setiap akun. Di sebelahnya, satu angka merangkum contoh antrean; di bawahnya, pembaca bisa memeriksa angka itu baris demi baris. Jangan meniru aplikasi admin lengkap: sidebar, grafik tren dan kontrol filter tidak diperlukan untuk memeriksa contoh ini.

## Warna dan permukaan

| Token | Nilai | Peran |
| --- | --- | --- |
| Kertas | `#FAF8F2` | Latar halaman; biarkan ruang kosong memisahkan bagian. |
| Lembar | `#FFFFFF` | Latar antrean dan teks di atas CTA utama. |
| Tinta | `#182922` | Judul, angka, status dan isi utama. |
| Grafit | `#48554E` | Keterangan data, bukan teks samar. |
| Hijau arsip | `#175240` | CTA utama, tautan bergaris bawah dan garis penanda A-01. |
| Hijau tekan | `#103B2D` | Latar CTA saat disorot penunjuk atau ditekan. |
| Biru fokus | `#164ABC` | Cincin fokus di luar kontrol, dipisahkan celah putih. |
| Garis kertas | `#D1D7D0` | Pemisah baris dekoratif; bukan satu-satunya batas kontrol. |

Gunakan satu lembar putih dengan garis atas berwarna tinta, tanpa bayangan. Hindari gradien dan angka yang bergerak. Status harus selalu berupa kata; garis hijau di A-01 hanya penekanan tambahan.

## Tipografi dan grid

- H1 menggunakan Georgia dengan cadangan serif, tebal, 36-56 px, tinggi baris 1,12. Judul bagian 24-32 px. Isi memakai sans-serif sistem 16-18 px, tinggi baris 1,5. Gunakan unit relatif terhadap ukuran teks pengguna.
- Kode A-01 dan angka ringkasan memakai monospace sistem dengan angka selebar tetap. Tampilkan `01 / 03` sebagai penanda visual dekoratif; tepat di bawahnya tampilkan kalimat ringkasan lengkap dari [naskah landing](landing-page.md). Pembaca layar cukup mendengar kalimat itu sekali.
- Lebar konten maksimum 1120 px, panjang paragraf maksimum 65 karakter per baris. Skala jarak: 4, 8, 16, 24, 32, 48, 64 px. Beri jarak 8 px antara judul dan pengantar, 24 px sebelum CTA, 48-64 px antarbagian.
- Mulai lebar 768 px, bagi hero menjadi kolom teks dan ringkasan dengan rasio 2:1. Di bawahnya gunakan satu kolom dan margin 16 px; nama produk, pemilih bahasa dan CTA boleh membungkus. Jangan mengubah urutan baca untuk mengejar simetri.

## Komponen dan perilaku

| Komponen | Perlakuan dan batas |
| --- | --- |
| Header | Nama produk berupa teks. Pemilih menampilkan “Bahasa Indonesia” dan “English”; bahasa aktif tebal serta bergaris bawah. Tandai bahasa tiap nama agar pelafalannya benar. |
| CTA | Satu tautan utama berlatar hijau, teks putih, radius 4 px. Saat disorot gunakan hijau tekan; saat ditekan tambahkan garis bawah. Semua tautan dapat difokuskan dengan cincin 3 px dan celah putih 2 px. |
| Antrean | Gunakan tabel dengan judul yang dapat diakses, kepala kolom dan kode sebagai kepala baris. Beri ruang agar nama dan status dapat membungkus pada ponsel. Jangan memotong teks, menghapus kepala kolom atau membuat baris tampak dapat diklik. |
| Navigasi | Header tidak menempel saat menggulir. Tautan lewati navigasi muncul ketika mendapat fokus. Sasaran sentuh navigasi dan CTA sekurangnya 44 x 44 piksel CSS. |

**Uji desain:** ukur pasangan warna aktual, termasuk saat interaksi: minimal 4,5:1 untuk teks biasa, 3:1 untuk teks besar serta indikator fokus terhadap latar di sebelahnya. Uji pada 320 piksel CSS dan pembesaran teks 200%; jangan menurunkan ukuran huruf untuk meloloskan naskah Inggris. Hormati `prefers-reduced-motion`: perpindahan ke antrean langsung, tanpa animasi. Gunakan kasus LP-03 dan LP-04 untuk mencatat bukti, bukan sekadar mencentang kesesuaian visual.
