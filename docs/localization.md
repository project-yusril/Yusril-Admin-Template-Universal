# Bahasa, angka dan waktu

**Tujuan:** A dapat bekerja dalam Bahasa Indonesia sementara B tetap menggunakan English. Perubahan bahasa tidak memutus tautan, mengubah mata uang nominal, atau memperluas izin.

| Konteks | Sumber dan perilaku |
|---|---|
| Landing publik | `/id/` atau `/en/` menentukan `<html lang>` dan seluruh metadata. Nama bahasa ditulis “Bahasa Indonesia” / “English”; jangan menjadikan bendera negara satu-satunya penanda. |
| Admin setelah login | Preferensi locale tervalidasi di PostgreSQL, lalu default aplikasi, lalu fallback `en`. Set locale server sebelum membangun menu, error, judul dan email. Pilihan tersimpan per akun; tidak menimpa default organisasi. |
| Identitas tetap | Slug, route names, permission, widget ID, event name dan API enum tidak diterjemahkan. Misal URL `rag-llm/documents` tetap sama meski menu menjadi “Dokumen”. |
| Pemformatan | Gunakan format locale (`Intl`/server ekuivalen) untuk tanggal, bilangan tabular dan mata uang. `0`, `null`, angka belum tersedia, dan denominator nol berbeda. Currency preferensi mengatur tampilan default, **bukan** konversi nominal tanpa kurs. |

Struktur target `lang/{id,en}` berisi `nav`, `dashboard`, `forms`, `validation`, `actions`, `auth`, `settings`, `errors` dan `modules`. Konsisten memakai `nav.{module}.{page}` untuk submenu kerja; label menu dashboard dapat memakai `navigation.*` yang terpisah. Jangan membuat dua key untuk shortcut kanonik yang sama. Pesan status berasal dari kode stabil yang diterjemahkan; bukan exception mentah dari DB.

| Key contoh | English | Indonesia |
|---|---|---|
| `actions.use_template` | Use Template | Gunakan template |
| `actions.preview` | Preview | Pratinjau |
| `actions.clear_filters` | Clear filters | Hapus filter |
| `dashboard.apply_summary` | Change your start page from :old to :new? | Ganti halaman awal Anda dari :old menjadi :new? |
| `dashboard.no_evidence` | No source is available yet. | Sumber belum tersedia. |
| `errors.layout_conflict` | This layout was saved in another tab. Load the latest version before saving. | Layout ini telah disimpan di tab lain. Muat versi terbaru sebelum menyimpan. |
| `modules.demo_label` | Demo Data | Demo Data · Data contoh |

**Contoh batas tanggal:** filter “1 Juni 2026” dalam Asia/Jakarta berarti `2026-05-31T17:00:00Z <= t < 2026-06-01T17:00:00Z`. Gunakan awal hari berikutnya pada zona yang sama, bukan menambah 86.400 detik untuk semua zona. Pembanding periode memakai jumlah hari lokal setara; jangan menampilkan hari terakhir dua kali. Gunakan data yang sama untuk chart/tabel/ekspor. Timestamp audit UTC tidak berubah ketika locale berubah.

**Kriteria review:** CI membandingkan daftar key dan placeholder ID/EN; string UI tidak kosong; jumlah item memakai pluralisasi per bahasa; error validation, toast dan aria-label ikut berubah. Pada 320 px dan zoom 200% teks Indonesia panjang tetap dapat dibaca. Uji pergantian locale saat dialog/drawer terbuka, kartu terpilih, dan periode aktif; fokus, pilihan serta izin bertahan dan tab indicator diukur ulang. RTL adalah opsi layout terpisah dari pilihan bahasa. Jangan memakai urutan left/right hardcoded untuk tombol kembali, margin dan susunan tab.
