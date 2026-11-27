# 04: Konsistensi Kolom Progres dan Kartu Alur Dokumen pada Modul Mahasiswa

**What to build:** Menyelaraskan tampilan kolom `Progres` di tabel **Beranda** (`Dokumen Terbaru`), **Dokumen Saya — Dalam Proses**, dan **Dokumen Saya — Perlu Revisi**, serta memperbaiki kartu `Alur dokumen` pada **Detail Dokumen** **Mahasiswa** agar 100% menampilkan langkah nyata dari basis data tanpa angka statis `dari 4` maupun *fallback* *hardcoded*.

**Blocked by:** 03: Persistensi Langkah Staff TU Sejak Pengajuan dan Sumber Tunggal Progres Basis Data

**Status:** ready-for-agent

- [ ] Tabel `Dokumen Terbaru` di **Beranda** **Mahasiswa** tidak lagi menampilkan angka statis `dari 4`, melainkan menggunakan hitungan kanonik `X` dan `Y` dari basis data yang sama persis dengan halaman **Dokumen Saya**.
- [ ] Kolom `Progres` pada seluruh tabel **Mahasiswa** (`Beranda`, `Dalam Proses`, dan `Perlu Revisi`) konsisten mengikuti aturan status: `Langkah X dari Y` untuk dokumen berjalan, `Selesai (Y dari Y)` untuk dokumen berstatus `signed` (termasuk **Tanda Tangan Mandiri** seperti `MND-2026-0038`), dan `Berhenti di langkah X dari Y` untuk dokumen `revision_needed`, `rejected`, atau `withdrawn`.
- [ ] Query daftar revisi tidak lagi memakai fallback jumlah langkah `2` secara *hardcoded*.
- [ ] Kartu `Alur dokumen` pada **Detail Dokumen** **Mahasiswa** tidak menampilkan node `Diajukan`, langsung memulai daftar bernomor `1, 2, ...` dari langkah kerja pertama (menampilkan `Diperiksa TU` sebagai langkah `1` aktif saat `checking_staff` tanpa menyalakan **Verifikator**/**Penandatangan** tahap berikutnya), serta menampilkan seluruh langkah alur pada dokumen berstatus `signed`, `revision_needed`, dan `rejected`.
- [ ] Untuk dokumen **Tanda Tangan Mandiri** (`route_type = 'tanda_tangan_mandiri'`), kartu `Alur dokumen` pada **Detail Dokumen** **Mahasiswa** membentuk langkah `1. Tanda Tangan Mandiri` menggunakan nama pemohon dan waktu tanda tangan dari basis data sebelum node penutup `Selesai & Terbit`.
- [ ] Node penutup `Selesai & Terbit` pada **Detail Dokumen** **Mahasiswa** selalu memakai ikon *checklist* (hijau penuh saat selesai, abu-abu saat menunggu/terhenti) dan tidak pernah menampilkan angka urutan langkah.
- [ ] Pengujian render controller dan view untuk **Beranda**, **Dokumen Saya**, dan **Detail Dokumen** **Mahasiswa** memverifikasi seluruh kasus di atas (termasuk `PGJ-2026-0232` sebagai `Langkah 1 dari 2` dengan `Diperiksa TU -> Kajur` dan `MND-2026-0038` sebagai `Selesai (1 dari 1)` dengan `1. Tanda Tangan Mandiri -> ✓ Selesai & Terbit`).
