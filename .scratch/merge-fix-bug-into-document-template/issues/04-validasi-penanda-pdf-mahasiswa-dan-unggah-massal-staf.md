# 04: Validasi Penanda Variabel PDF Mahasiswa & Unggah Massal Staf TU

**What to build:** Mahasiswa mendapatkan umpan balik validasi instan via AJAX atas kelengkapan penanda variabel PDF sebelum submit tanpa penguncian staf di muka, antrean pemeriksaan awal terbuka alami untuk Staff TU Jurusan (mahasiswa se-jurusan) dan Staff TU Prodi (mahasiswa se-prodi), pengunggahan berkas massal staf TU menggunakan AJAX progress bar riil, dan skrip pemindai penanda PDF aman dari kegagalan crash.

**Blocked by:** 01: Preservasi Master Seeder PNJ, Runner Pengujian, dan Sinkronisasi Dokumentasi

**Status:** completed

- [x] Mahasiswa dapat memvalidasi berkas PDF via AJAX sebelum submit untuk mendeteksi ketersediaan penanda variabel template wajib.
- [x] Pesan kesalahan ditampilkan dengan jelas jika berkas PDF tidak valid atau penanda variabel tidak lengkap.
- [x] Logika penguncian staf awal di muka (`resolveStaffReviewUnitId`) dihapus sehingga antrean terbuka alami bagi Staff TU Jurusan (mahasiswa se-jurusan) dan Staff TU Prodi (mahasiswa se-prodi).
- [x] Pengunggahan berkas massal oleh staf TU mengimplementasikan progress bar riil berbasis AJAX `XMLHttpRequest` dan pencocokan mahasiswa aktif.
- [x] Form tanda tangan mandiri menangani status kegagalan pemindaian PDF dengan banner dan pesan deskriptif.
- [x] Skrip pemindai penanda PDF (`bin/scan_markers.js`) menangani error secara aman tanpa crash proses.
