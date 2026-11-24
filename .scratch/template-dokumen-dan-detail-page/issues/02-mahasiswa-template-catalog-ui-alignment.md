# 02: Rekonstruksi Halaman Katalog Template Dokumen (/templates) Sesuai Figma #1:3518

**What to build:** Merekonstruksi tampilan katalog template dokumen mahasiswa pada `app/Views/mahasiswa/templates/index.php` agar 100% identik dengan desain Figma frame `TEMPLATE DOKUMEN - MAHASISWA` `#1:3518`, menghapus seksi berlebih, menyajikan grid 3 kolom kartu presisi, serta menambahkan pagination/load more interaktif.

**Blocked by:** 01: Integrasi Data Backend & Scoping Controller Template

**Status:** ready-for-agent

- [ ] Seksi berlebih "Jenis Dokumen Jurusan dan Prodi" dihapus seluruhnya dari halaman katalog
- [ ] Header halaman menampilkan judul "Template Dokumen", deskripsi panduan, dan aksen garis horizontal emas `#FFCC00`
- [ ] Strip banner info toska dengan teks petunjuk pembaharuan template oleh admin prodi
- [ ] Input pencarian instan dan tombol pill filter kategori (Semua, Magang, Keterangan, Kegiatan, Akademik) dengan status aktif tombol toska primer `#0C7D9E`
- [ ] Grid 3-kolom kartu template menampilkan:
  - Ikon kotak dokumen toska `40x40`
  - Badge kategori dan badge hijau `Baru diperbarui` untuk berkas yang diperbarui dalam 30 hari
  - Judul dokumen dan deskripsi ringkas 2 baris
  - Seksi ALUR PENGESAHAN dengan badge urutan alur (Kaprodi &rarr; Kajur)
  - Pembatas garis horizontal dan metadata pemeriksa awal (Admin Prodi/Jurusan) serta nomor versi dan tanggal update
  - Tombol aksi ganda: tombol garis luar "Unduh" dan tombol toska muda "Lihat Detail"
- [ ] Bagian bawah menampilkan counter "Menampilkan X dari Y template" dan tombol interaktif "Muat lebih banyak" (menampilkan 6 template pertama secara default dan memuat sisa kartu saat diklik)
