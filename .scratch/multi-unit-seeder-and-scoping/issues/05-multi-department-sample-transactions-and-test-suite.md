# 05: Transaksi Sampel Multi-Jurusan & Suite Pengujian Integritas

**What to build:** Memvalidasi isolasi persuratan antardepartemen dengan menyediakan data transaksi representatif di jurusan non-TIK (status `checking_staff`, `in_verification`, `waiting_signature`, dan `signed`), sampel tiket dinas dosen, suite pengujian integritas seeder otomatis, serta dokumentasi akun di panduan pengujian.

**Blocked by:** 04: Seeder Mahasiswa 33 Prodi & Generalisasi Jenis Dokumen Institusi

**Status:** completed

- [x] 17 Dokumen transaksi eksisting TIK tetap utuh dan terpelihara (ADR 0009)
- [x] Tersedia 4 dokumen transaksi sampel baru untuk jurusan non-TIK (Teknik Mesin, Teknik Elektro, Akuntansi) yang mendemonstrasikan status pemeriksaan staf, verifikasi kaprodi, tanda tangan kajur, dan pengesahan final
- [x] Tersedia 2 tiket permintaan dinas dosen baru pada jurusan non-TIK
- [x] Suite pengujian otomatis disiapkan untuk memvalidasi: ketiadaan unit tanpa Staff TU/Kajur/Kaprodi, isolasi antrean staf antarjurusan, dan pembatasan dropdown dosen tujuan
- [x] Dokumen `TESTING_GUIDE.md` diperbarui dengan daftar akun uji utama lintas jurusan (kredensial login, PIN, dan skenario fokus testing)
