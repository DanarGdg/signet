# 02: Pembersihan Daftar Jenis Dokumen dan Paginasi Dinamis

**What to build:** Menghapus kotak informasi terkunci `Lainnya — System Default — TERKUNCI` dari halaman daftar **Jenis Dokumen** Staff TU serta mengganti teks paginasi statis (`Menampilkan 5 dari 5 dokumen`) dan tombol navigasi halaman yang hardcoded agar menghitung dan menavigasi hasil pencarian serta filter secara dinamis.

**Blocked by:** 01: Pemisahan Surat Pengantar Magang per Program Studi dan Perluasan Kewenangan Staff TU Jurusan

**Status:** ready-for-agent

- [x] Kotak `Lainnya — System Default — Jenis bawaan sistem. Selalu langsung ke dosen dan tidak dapat diubah. TERKUNCI` tidak lagi tampil pada halaman daftar **Jenis Dokumen** Staff TU, sementara jalur fallback `Lainnya` untuk **Mahasiswa** tetap berfungsi normal.
- [x] Teks ringkasan `Menampilkan X dari Y dokumen` berubah secara dinamis sesuai jumlah data yang tampil dan total hasil terfilter (pencarian, kategori, maupun tab status).
- [x] Kontrol paginasi halaman (`Prev`, nomor halaman, `Next`) bekerja secara dinamis saat jumlah **Jenis Dokumen** melebihi batas per halaman.
- [x] Pengujian render view dan smoke test rute GET `/staff/document-types` lolos.
