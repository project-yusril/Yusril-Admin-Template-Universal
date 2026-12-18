# Kamus metrik untuk tiga dashboard pertama

**Pembacaan runtime:** RAG menghitung dokumen demo terfilter, dokumen siap, dan potongan dari fixture `ready`. Unggahan privat, versi, dan potongan yang dihitung saat pratinjau tidak ikut hitungan tersebut atau widget jumlah dokumen RAG. Pencarian kata kunci terpisah dan belum mencatat telemetry permintaan, p95, atau cakupan sitasi. Kohor toko 1 Juni 2026 Asia/Jakarta menghasilkan omzet barang dan AOV Rp90.000, kas Rp109.000 dan satu unit retur; kohor kosong menampilkan tanda pisah untuk AOV. Deep Learning memakai run sintetis tanpa telemetry GPU. Lihat [alur domain](domain-flows.md) dan [hasil per task](progress.md); kamus berikut juga memuat metrik target.

Daftar [dashboard](dashboards.md) menetapkan **apa** yang ditampilkan. Kamus ini mengusulkan definisi yang dapat dihitung ulang dari record yang sama untuk implementasi pertama. Angka pada contoh adalah fixture **Demo Data**, bukan hasil ukur sistem YATU. Definisi baru harus disepakati sebelum membuat thumbnail atau baseline visual.

## Kontrak lintas dashboard

Setiap widget menyatakan cakupan pengguna, event/timestamp acuan, filter, satuan, rumus, perlakuan null dan tujuan drill-down. Batas waktu `[awal, akhir)` dihitung pada zona pengguna, disimpan dan dibandingkan dalam UTC. Bedakan metrik **arus** selama interval (pesanan dibayar) dari **snapshot** pada suatu saat (dokumen berstatus ready). Untuk membandingkan snapshot historis, simpan riwayat status; jika tidak tersedia, tampilkan “pembanding belum tersedia”, bukan memakai status sekarang untuk dua periode.

Bedakan himpunan kosong dan data tidak tercatat. Count atas himpunan kosong yang sah = 0; p95 atas himpunan kosong, rasio dengan penyebut 0 atau telemetri yang hilang = tanda pisah disertai alasan. Gunakan desimal exact untuk uang, jangan menjumlahkan beberapa mata uang, bulatkan hanya menurut kebijakan mata uang yang diperlihatkan. Saat data berubah di antara pembacaan, tampilkan waktu pembaruan/cutoff yang sama pada ringkasan dan rincian.

### RAG / LLM

| KPI | Definisi yang diusulkan | Drill-down dan tes |
|---|---|---|
| Dokumen siap | Jumlah **dokumen unik** yang versi aktifnya berstatus ready pada akhir periode dalam knowledge base berizin. | Buka daftar dokumen status ready. Tiga chunk pada satu `jadwal.txt` menyumbang **satu** dokumen. Versi gagal tidak mengganti versi aktif yang masih siap. |
| Kueri | Jumlah `retrieval_queries` yang dimulai dalam interval pada koleksi berizin. Definisikan status failed/cancelled di daftar, jangan diam-diam menghilangkannya dari jumlah percobaan. | Klik KPI membuka riwayat dengan filter sama. Follow-up membuka sitasi tidak dihitung sebagai kueri baru. |
| Latensi p95 | Untuk retrieval selesai dengan durasi diketahui: urutkan `duration_ms` naik dan ambil elemen ke-`ceil(0,95 × n)` (mulai dari 1). Labeli “p95 retrieval”, bukan waktu LLM end-to-end. | Contoh `[40,60,100,140]` → **140 ms**; untuk n=0 tampil `—`. Detail menyebut jumlah sampel dan status yang dikecualikan. |
| Cakupan sitasi | Kueri selesai yang punya ≥1 hasil bersumber yang boleh dibaca / seluruh kueri selesai dalam scope × 100. Kueri tanpa bukti tetap ada pada penyebut. | Tiga kueri selesai, dua punya sumber → **66,7%** pada presisi satu desimal. Cek policy lagi saat membuka sitasi; jangan gunakan angka global yang mengungkap dokumen privat. |

Grafik pipeline menghitung job per tahap; jangan menyamakan jumlah job dengan jumlah dokumen. Token per model menjumlahkan token masuk dan keluar secara terpisah dari `ai_requests` terkait. Estimasi biaya memakai **tarif snapshot** dan mata uang pada permintaan, tidak dihitung ulang memakai tarif hari ini.

### E-Commerce

| KPI | Definisi yang diusulkan | Drill-down dan tes |
|---|---|---|
| Pesanan | `COUNT(DISTINCT order_id)` yang dibayar pertama kali dalam interval, bukan banyaknya percobaan pembayaran. | Satu pembayaran yang diulang dengan key sama tetap satu pesanan. |
| Omzet bersih | Untuk kohor dibayar, jumlah nilai barang snapshot setelah diskon baris, dikurangi refund barang valid sampai cutoff laporan. Ongkir dan pajak tidak termasuk. | Invoice, pembayaran dan refund bisa direkonsiliasi, tetapi kas bersih berbeda dari omzet barang. Gunakan total Rp90.000 di [fixture](domain-flows.md). |
| AOV | Omzet bersih kohor / jumlah pesanan dibayar pada kohor yang sama. Pesanan dengan refund penuh tidak hilang dari denominator. | Buka seluruh pesanan dalam kohor, bukan pesanan berstatus paid saat ini saja. |
| Retur | Pilih satu label eksplisit, mis. **unit barang diretur** = jumlah unit dari refund/return yang disetujui untuk kohor sampai cutoff. Bukan jumlah pesanan, nilai refund atau persentase. | Satu produk B dikembalikan → 1 unit. Restock hanya bila item layak jual dan aksi stok sah. |

Grafik tren menurut hari pembayaran membawa dimensi kohor tersebut ketika drill-down; bila memakai laporan arus kas menurut **tanggal refund**, beri nama berbeda. Refund yang terjadi setelah cutoff periode tidak menulis ulang hasil snapshot periode tersebut. Tambahkan tes lintas bulan agar persamaan ini tetap jelas di batas periode. Bandingkan hanya kohor pada basis/cutoff yang setara.

### Deep Learning

| KPI | Definisi yang diusulkan | Drill-down dan tes |
|---|---|---|
| Run aktif | Banyaknya run dengan status running pada snapshot terpilih dan dataset berizin. Jangan menyebut queued sebagai running. | Daftar job dengan status sama; jika tidak ada riwayat status, pembanding historis `—`. |
| Epoch terakhir | Maksimum nomor epoch yang **sudah tercatat** untuk run yang dipilih; tampilkan ID run dan dataset version. | Jangan menjumlahkan nomor epoch dua run. Satu run kosong tidak menghasilkan “epoch 0” kecuali memang ada record epoch 0. |
| Validation loss | Nilai metric loss split validation pada epoch yang dipilih, bukan train loss. Bila seri berakhir lebih awal, tampil `—` atau tunjukkan nilai terakhir **beserta nomor epoch aslinya**. | Klik titik epoch membuka checkpoint run/epoch yang sama; evaluasi F1/MAE/mAP berasal dari set evaluasi yang jelas. |
| Utilisasi GPU (demo) | Persentase okupansi dari sampel telemetri **sintetis** terbaru pada run. Nyatakan waktu sampel dan unit. | Jika tidak ada sampel, tampil `—`, bukan 0%. Tidak mengklaim membaca perangkat pengguna atau melatih model. |

## Format kontrak widget baru

Contoh `rag.queries`: sumber `retrieval_queries`, grain satu baris per kueri, waktu `created_at`, satuan kueri, dimensi `knowledge_base_id`, filter server actor+periode, agregasi count, nol sah, export/drill-down = riwayat kueri, kiat indeks `(knowledge_base_id, created_at)`. Untuk setiap widget tambahan tulis kontrak sejenis, sediakan fixture dengan hasil tangan, uji filter+izin, dan periksa rencana query pada data uji sebelum mengklaim cepat.
