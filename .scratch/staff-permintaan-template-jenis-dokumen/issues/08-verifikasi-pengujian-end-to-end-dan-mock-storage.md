# 08: Verifikasi Pengujian Terintegrasi End-to-End dan Uji Browser

**What to build:** Menjalankan rangkaian verifikasi terintegrasi menyeluruh pada ketiga modul Staff TU (Permintaan Dosen, Template Surat, dan Jenis Dokumen), memastikan seluruh endpoint HTTP, rendering DOM, keutuhan berkas storage, dan tampilan antarmuka visual berfungsi sempurna pada browser lokal.

**Blocked by:** 01, 02, 03, 04, 05, 06, 07

**Status:** completed

- [x] Menjalankan skrip seeder dan memverifikasi integritas 6 transaksi baru pada tabel `permintaan_dosen` dan `lampiran_permintaan_dosen`.
- [x] Memverifikasi via browser/HTTP request bahwa halaman `/staff/permintaan-dosen` bersih dari breadcrumb, seluruh filter status tab berjalan, dan kartu metrik terhitung akurat.
- [x] Memverifikasi halaman detail `/staff/permintaan-dosen/{id}` untuk seluruh aksi (Buat Surat, Kirim Langsung, Tolak, dan Surat Terkait).
- [x] Memverifikasi halaman `/staff/templates`: kolom aksi rapi dengan 3 tombol, modal tambah template melayang dengan backdrop di tengah layar, dan pengunduhan berkas DOCX sukses.
- [x] Memverifikasi halaman `/staff/document-types`: baris terkunci sistem dan filter status pil terstilisasi penuh, serta form create dan edit menampilkan layout 2 kolom dan state validasi error/warning sesuai Figma.
