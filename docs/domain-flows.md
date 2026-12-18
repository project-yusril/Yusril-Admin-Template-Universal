# Enam alur domain dan hasil yang diharapkan

**Status: spesifikasi penerimaan target 1.0.0; skenario berikut belum membuktikan implementasi.** Semua ID, tarif, waktu dan angka di bawah adalah contoh sintetis yang sengaja dibuat tetap agar hasilnya bisa dihitung ulang. Jalankan kelak di lingkungan lokal/uji dengan label **Demo Data**, akun terpisah dan adapter mock tanpa koneksi keluar. Tidak ada pembayaran, inferensi AI atau pelatihan GPU sungguhan. Nama halaman dan aturan akses mengacu pada [menu kerja](modules.md) dan [registri dashboard](dashboards.md).

**Implementasi Preview:** RAG memfilter dokumen milik akun dan mencari maksimal lima potongan sumber siap berdasarkan kata kunci, dengan detail sumber berizin. E-Commerce menampilkan fixture order, invoice, refund, stok, AOV dan unit retur, tanpa operasi tulis checkout/refund. Deep Learning membandingkan dua run sintetis dengan grafik dan tabel loss/learning rate, serta detail checkpoint tanpa menjalankan training. Definisi metrik ada di [kamus metrik](metrics.md) dan bukti aktual di [progress](progress.md).

## 1. RAG: dari unggahan ke sitasi

**Runtime Task 14–15:** dari dashboard RAG (bukan Preview dari galeri), pilih **Upload RAG text** jika memiliki izin unggah. Unggah `.txt` UTF-8 hingga 4096 byte untuk membuka pratinjau privat per versi. **Upload history** menampilkan versi milik akun aktif dan filter nama berkas. Pratinjau unggahan tidak dapat dicari dan bukan antrean; tabel di bawah tetap kontrak target untuk indeks, retrieval dan chat.

**Data contoh:** akun A memiliki koleksi `KB-A`. Berkas `jadwal.txt` versi 1 berisi “Loket buka Senin pukul delapan. Loket tutup Jumat pukul empat.” Pisahkan berdasarkan spasi: ukuran 5 kata, overlap 1 kata. Akun B memiliki dokumen privat lain dan tidak berbagi koleksi dengan A.

| Langkah | Hasil yang diharapkan |
|---|---|
| Unggah teks melalui Upload; validasi izin koleksi, tipe dan ukuran berkas, lalu ekstrak. Coba juga tipe yang tidak didukung. | Berkas valid tersimpan privat dengan versi dan checksum. Unggahan tidak valid mendapat pesan pada field; tidak ada pekerjaan indeks untuk berkas itu. |
| Buka pratinjau Chunking. | Terlihat ukuran dan overlap beserta satuannya. Potongan `C1` berisi kata 1–5, `C2` kata 5–9, `C3` kata 9–10. Semua menunjuk versi dokumen yang sama; teks polos tidak diberi nomor halaman fiktif. |
| Antrekan indeks demo. Simulasikan berhasil, gagal, dan batal sebagai percobaan terpisah. Ulangi Retry untuk kegagalan yang sama. | Alur normal `queued → processing → ready`; percobaan gagal berakhir `failed`, yang dibatalkan `cancelled`. Status selain `ready` tidak menjadi bukti pencarian. Setelah retry berhasil hanya ada satu set tiga potongan terindeks untuk versi itu. Tanpa worker, jelaskan mengapa pekerjaan masih mengantre. |
| Cari “kapan loket buka?” dengan `top-k=1`; atur retriever mock mengembalikan `C1`. Buka Chat lalu klik sitasi. | Hasil pertama dan jawaban “Senin pukul delapan” menunjuk `C1`, `jadwal.txt`, versi 1. Penampil membuka teks potongan dan halaman sumber jika dokumen memang memiliki metadata halaman. |
| Cari informasi yang tidak ada, atau hanya ada di koleksi B. Cabut akses A setelah jawaban berizin diterima, lalu buka lagi sitasinya. | Saat retrieval hanya dokumen berizin yang dipertimbangkan. Tanpa bukti tampil “Sumber belum tersedia”, bukan jawaban atau sitasi karangan. Saat sitasi dibuka, periksa izin lagi; jangan tampilkan cuplikan privat. Dokumen dan keluaran model diperlakukan sebagai konten tak tepercaya, bukan instruksi; sanitasi tampilan. |

## 2. LLM: dari prompt ke pemakaian model

**Data contoh:** provider `mock`, model `ringkas-demo`, system prompt “Jawab singkat”, user prompt “Ringkas: loket buka Senin”. Respons tetap “Loket buka Senin.” Metadata mock untuk respons lengkap: 20 token masuk, 5 keluar, latensi 120 ms. Tarif contoh per 1.000 token: Rp100 masuk dan Rp200 keluar.

| Langkah | Hasil yang diharapkan |
|---|---|
| Pilih provider/model di Playground, masukkan kedua prompt. Model contoh mendukung `temperature=0.2` dan `max output=32`, tetapi tidak `top-p`. | Hanya parameter yang didukung muncul dan diterima server. Beralih ke model yang mendukung `top-p` menampilkan kontrol tersebut. Tidak perlu API key. |
| Jalankan stream hingga selesai; salin hasil. Simpan prompt sebagai versi 1, edit dan simpan versi 2. | Teks tersalin sesuai hasil lengkap. Versi 1 tetap dapat dibuka. Riwayat memuat model, versi, token 20/5 dan 120 ms. Estimasi `20/1000 × Rp100 + 5/1000 × Rp200 = Rp3`; tanpa tarif tampil **Tidak tersedia**, bukan Rp0. |
| Mulai lagi, tekan Stop di tengah respons, lalu Retry dengan input yang sama. Tinggalkan halaman saat stream berikutnya aktif. | Stop mempertahankan teks parsial dengan status dihentikan, bukan selesai. Retry memulai percobaan baru tanpa mencampur potongan lama. Keluar halaman menghentikan stream; tidak ada token tambahan masuk ke tampilan berikutnya. |

## 3. Deep Learning: dari run ke checkpoint

**Data contoh:** dataset klasifikasi `bentuk-v1`, satu split validasi tetap. Dua run sintetis pada split ini, `DL-A` dan `DL-B`, menggunakan checkpoint terpisah. Untuk `DL-A` siapkan seri berikut; untuk pembanding `DL-B` pada epoch 2 gunakan train loss 0,50 dan validation loss 0,55.

| Epoch DL-A | Train loss | Validation loss | Learning rate | Checkpoint |
|---:|---:|---:|---:|---|
| 1 | 0,80 | 0,90 | 0,010 | A-1 |
| 2 | 0,40 | 0,60 | 0,005 | A-2 |
| 3 | 0,00 | belum tercatat | 0,005 | A-3 |

| Langkah | Hasil yang diharapkan |
|---|---|
| Pilih dataset dan run; ubah rentang dari epoch 1–3 ke 2–3. Bandingkan dengan `DL-B`. | Sumbu X menunjukkan epoch; sumbu/seri Y membedakan train loss, validation loss dan learning rate. Epoch 1 tidak ditampilkan. Di epoch 2, validation loss A = 0,60 dan B = 0,55. Di epoch 3 nilai train loss A nol tetap digambar; validation loss yang hilang menjadi celah, bukan nol. |
| Pilih titik train loss A pada epoch 2. Buka evaluasi klasifikasi sintetis dengan TP=8, FP=2, FN=2. | Detail menunjuk `A-2`, `DL-A`, `bentuk-v1`, epoch 2; bukan checkpoint terakhir atau milik B. F1 = `2×8/(2×8+2+2)` = 0,80. Untuk regresi gunakan MAE; untuk deteksi gunakan mAP dengan set evaluasi yang dinyatakan. Jangan menyimpulkan akurasi dari loss. |
| Simulasikan job gagal sebelum epoch berikutnya tersimpan. | Status gagal terlihat dengan alasan yang aman. Metrik/checkpoint terakhir tetap dapat diperiksa; tidak ada epoch, skor evaluasi atau pemakaian GPU rekaan untuk pekerjaan yang gagal. |

## 4. E-Commerce: dari dua item ke omzet bersih

**Data contoh:** satu kohor pesanan dibayar dalam rupiah pada 1 Juni 2026 (Asia/Jakarta); semua kejadian contoh pada hari yang sama. Buat `A-01` seharga Rp100.000 (stok 5) dan `B-01` Rp50.000 (stok 3). Pesan masing-masing satu unit. Gunakan diskon 10% per baris, ongkir Rp10.000 dan **pajak simulasi** 10% atas barang setelah diskon, bukan atas ongkir. Angka ini aturan data uji, bukan tarif pajak riil.

| Langkah | Hasil yang diharapkan |
|---|---|
| Buat produk; ulangi pembuatan `A-01`. Buat pesanan `ORD-1` berisi dua SKU yang berbeda. | SKU duplikat ditolak. Dua baris menyimpan snapshot harga; subtotal Rp150.000, diskon Rp15.000, barang neto Rp135.000, pajak Rp13.500. Total tagihan `135.000 + 13.500 + 10.000 = Rp158.500`. |
| Bayar melalui adapter demo. Kirim ulang konfirmasi pembayaran dengan kunci idempotensi yang sama. | Satu pembayaran dan satu invoice Rp158.500. Stok A/B menjadi 4/2, bukan 3/1. Pesanan yang melebihi stok ditolak tanpa mutasi parsial. |
| Kembalikan satu `B-01` layak jual. Refund barang setelah diskon Rp45.000 dan pajak terkait Rp4.500; ongkir tidak dikembalikan. Kirim ulang konfirmasi refund dengan kunci refund yang sama. | Refund parsial Rp49.500 hanya satu kali, tertaut ke baris B. Stok akhir A/B = 4/3; kas simulasi setelah refund = Rp109.000. Invoice asal dan penyesuaian refund dapat ditelusuri terpisah. |
| Bandingkan grafik, KPI dan daftar transaksi dengan filter hari yang sama. Buka rincian pesanan dari KPI. | **Omzet bersih** = nilai barang setelah diskon dikurangi refund barang = `135.000 − 45.000 = Rp90.000`. Ongkir dan pajak bukan omzet barang. **AOV** = Rp90.000 / 1 pesanan dibayar pada kohor yang sama = Rp90.000; bukan dibagi dua item atau dua transaksi kas. Pada kohor tanpa pesanan dibayar tampil tanda pisah (—), bukan nol. |

## 5. Akademik: dari filter ke pemeriksaan bentrok

**Batas Preview:** filter, ringkasan, daftar dan pemeriksaan bentrok memakai fixture bersama yang sintetis. Pemeriksaan hanya membaca data; belum tersedia pengajuan kelas, jadwal per akun atau ekspor berizin. Lihat [bukti Task 11](progress.md#task-11-preview-akademik-2026-12-18).

**Data contoh:** semester `2026-Ganjil`, Program Studi Teknik Informatika. Pada Senin yang sama kelas `TI-A` (3 SKS, dosen D1, ruang R1, 08.00–10.00) diikuti mahasiswa aktif M1 dan M2. Kelas `TI-B` (2 SKS, D2, R2, 10.00–12.00) diikuti M1. Tambahkan satu kelas program lain serta satu kelas TI di semester lain sebagai pembanding yang harus tersaring.

| Langkah | Hasil yang diharapkan |
|---|---|
| Pilih Program Studi Teknik Informatika dan semester `2026-Ganjil`; buka daftar, jadwal dan ringkasan. | Hanya `TI-A` dan `TI-B` tampil: 2 mahasiswa aktif unik (M1 tidak dihitung dua kali), 2 dosen, 2 kelas, 5 SKS ditawarkan. Jika menampilkan SKS diambil, labeli terpisah: `3×2 + 2×1 = 8` SKS kepesertaan. |
| Ajukan kelas baru 09.30–10.30 di R1 dengan dosen bebas; lalu coba pada waktu yang sama di ruang bebas dengan D1. | Kasus pertama bentrok ruang; kedua bentrok dosen. Keduanya ditolak tanpa menyimpan. Gunakan interval setengah terbuka: bentrok jika `awal_baru < akhir_lama` dan `akhir_baru > awal_lama` untuk ruang atau dosen yang sama pada tanggal yang sama. Slot 10.00–11.00 di R1 dengan D1 tidak bentrok dengan `TI-A`. |
| Tanpa menyimpan kelas tambahan, ekspor jadwal sebagai Analyst dengan izin `academic.reports.export`; ulangi sebagai Viewer tanpa izin ekspor. | Ekspor pertama hanya memuat dua jadwal berizin dari filter yang dipilih. Permintaan kedua ditolak di server, termasuk melalui tautan unduh; baris program atau semester lain tidak bocor. |

## 6. Custom: dari susunan widget ke layout tersimpan

**Irisan Task 12:** editor web memakai widget `rag.documents`, `commerce.revenue`, dan `academic.classes` sesuai izin sumber. Model satu layout per akun memakai urutan otomatis, bukan koordinat bebas; impor menerima `schemaVersion: 1`, `instance`, `type`, dan `w`, dengan `x: 0`, `y: 0`, `h: 1`, dan `options: {}` opsional. Contoh dan API rilis di bawah tetap target. Lihat [bukti Task 12](progress.md#task-12-custom-dashboard-2026-12-18).

**Data contoh:** akun A dan B mempunyai dashboard `custom`. Akun A membuka layout `L-A` pada dua tab dengan `schemaVersion=1` dan revisi tersimpan 7. A boleh melihat widget resmi `rag.queries`; B tidak. Versi skema menentukan cara membaca konfigurasi; revisi berubah saat penyimpanan dan digunakan untuk mendeteksi konflik.

| Langkah | Hasil yang diharapkan |
|---|---|
| Di tab pertama tambahkan `rag.queries`, perbesar dari 3 ke 6 kolom desktop, duplikasi, ubah urutan, lalu hapus widget asal. Coba tombol pindah dengan keyboard sebagai alternatif drag. | Dua salinan sementara memiliki ID instans berbeda. Pindah mengubah urutan dan diumumkan; hapus hanya menyasar instans terpilih. Salinan mempertahankan opsi dan tetap terikat izin widget. |
| Tinjau desktop, tablet, ponsel dan simpan. Masuk ulang sebagai A, lalu periksa B. | Pada grid 12/6/1 kolom, widget tetap di dalam batas tanpa tumpang tindih; pada ponsel lebarnya 1 kolom. Simpan hanya layout A untuk `custom`, revisi menjadi 8, lalu kirim `yatu:layout-saved` setelah commit. A melihat susunan tersimpan; B tidak mendapat layout atau data A. |
| Di tab kedua kirim perubahan berdasarkan revisi 7 setelah tab pertama menyimpan. | Konflik `409`; revisi 8 tidak ditimpa diam-diam. Pertahankan draf lokal, tawarkan muat versi terbaru dan terapkan ulang perubahan. |
| Impor JSON contoh di bawah sebagai A dari revisi terbaru. Ulangi dengan `schemaVersion: 99`, tipe tak terdaftar, ukuran `w: 13`, posisi `x: -1`, atau sebagai B tanpa izin widget. | Contoh valid diterima untuk layout milik A. Periksa versi, tipe dan opsi, ukuran, posisi dan batas grid serta izin setiap widget sebelum menulis. Input invalid ditolak dengan rincian field; akses terlarang ditolak tanpa memberikan data widget. Tidak ada impor parsial dan layout tersimpan tetap utuh. |
| Reset hanya `L-A` pada dashboard `custom`. | Layout terpilih kembali ke susunan bawaan yang diizinkan. Layout lain milik A, layout B dan preferensi dashboard awal tidak ikut berubah. |

Contoh **berkas impor lokal**, bukan body HTTP, untuk grid desktop dengan posisi dihitung dari nol. Saat menyimpan ke [API layout](api.yaml), petakan `schemaVersion` ke `schema_version`, `instance` ke `instance_key` dan koordinat ke objek `position`; tambahkan `name` dan `version` dari sesi edit. Pemilik dan dashboard tujuan ditentukan dari konteks server, bukan dari klaim pemilik dalam berkas impor.

```json
{"schemaVersion":1,"widgets":[{"instance":"w2","type":"rag.queries","x":0,"y":0,"w":6,"h":1,"options":{}}]}
```
