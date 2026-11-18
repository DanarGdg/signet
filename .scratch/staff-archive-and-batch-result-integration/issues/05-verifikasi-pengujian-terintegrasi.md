# 05: Verifikasi Pengujian Terintegrasi (Automated Verification Seam)

**What to build:** Membangun berkas pengujian otomatis `tests/Unit/StaffArchiveAndBatchResultTest.php` yang mengeksekusi pengujian terintegrasi tingkat tertinggi (*highest testing seam*) untuk memastikan seluruh kriteria penerimaan dari Tiket 01 hingga Tiket 04 terpenuhi secara end-to-end tanpa regresi.

**Blocked by:** 01: Penyesuaian UI Atas Tabel & Scrollable Horizontal pada Hasil Pengajuan Massal, 04: Integrasi Dinamis Panel Drawer & Rantai Pengesahan Autentik

**Status:** done

- [x] Menguji kueri model `Archive` dan view `v_buku_besar_arsip`: dokumen `waiting_signature` hadir pada tab `menunggu_ttd`, kartu ringkasan terhitung dinamis, dan `getDetail` merekonstruksi rantai pengesahan tanpa data dummy.
- [x] Menguji endpoint API `/staff/archive/{id}/drawer`: mengembalikan status 200, format payload JSON valid, memuat atribut kelas/semester mahasiswa, dan tahapan rantai persetujuan terisi autentik.
- [x] Menguji rendering halaman Arsip Surat: memastikan breadcrumb tidak ada di DOM, tombol unduh memiliki tautan unduh dokumen resmi, dan tidak terdapat kode `alert()` dummy.
- [x] Menguji rendering halaman Hasil Pengajuan Massal: memastikan kartu "Submission success" tampil dengan teks dinamis, 3 kartu metrik lama tidak ada di DOM, dan tabel memiliki kontainer gulir horizontal.
- [x] Memastikan seluruh pengujian otomatis dieksekusi dan lolos hijau (*100% green*) via runner CLI PHP repositori.
