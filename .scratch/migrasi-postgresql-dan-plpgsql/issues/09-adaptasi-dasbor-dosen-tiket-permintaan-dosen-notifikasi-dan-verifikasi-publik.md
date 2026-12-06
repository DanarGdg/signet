# 09: Adaptasi Dasbor Dosen, Tiket Permintaan Dosen, Notifikasi, dan Verifikasi Dokumen Publik

**What to build:** Menyelesaikan konversi kueri PostgreSQL pada fitur dasbor statistik **Dosen**, pengajuan hingga pemenuhan **Tiket Permintaan Dosen** beserta **Lampiran Permintaan Dosen**, **Notifikasi** pengguna, serta halaman **Verifikasi Dokumen** publik.

**Blocked by:** 08 (Adaptasi Model Dokumen, Alur Persetujuan & Revisi, Antrean & Batch Staff TU, serta Tanda Tangan Mandiri)

**Status:** done

- [x] Perhitungan statistik dokumen yang ditandatangani per bulan dan per tahun pada dasbor **Dosen** menggunakan `EXTRACT(MONTH FROM ...)` dan `EXTRACT(YEAR FROM ...)` di PostgreSQL.
- [x] Kueri pengalihan dokumen ke **Staff TU** pada `DosenDashboard` men-cast parameter di dalam `CONCAT(...)` ke `TEXT` agar bebas dari error `SQLSTATE[42P18]: Indeterminate datatype` di PostgreSQL.
- [x] Pengurutan prioritas status dan filter penyelesaian bulanan pada **Tiket Permintaan Dosen** bebas dari error `GROUP BY` PostgreSQL, memakai `RETURNING`, dan pencarian menggunakan `ILIKE`.
- [x] Penyisipan **Notifikasi** dan layanan **Verifikasi Dokumen** publik berjalan bersih serta lulus pengujian di PostgreSQL.

## Comments

### Hasil Code Review Putaran 2 & Cara Penyelesaian
Perbaikan `PermintaanDosen.php` dan test verifikasi publik sudah lulus dengan sangat baik, hanya tersisa **1 bug tipe parameter `CONCAT` di `app/Models/DosenDashboard.php` (baris 602–603)**:

1. **Potensi Error `SQLSTATE[42P18]: Indeterminate datatype` pada `app/Models/DosenDashboard.php` (baris 602–603)**:
   - **Masalah**: Sama seperti pada `Document.php:1701`, kueri:
     ```sql
     THEN CONCAT(notes, '\n[Dialihkan ke TU oleh Dosen]: ', :note)
     ELSE CONCAT('[Dialihkan ke TU oleh Dosen]: ', :note2)
     ```
     akan gagal dengan `SQLSTATE[42P18]: could not determine data type of parameter` di `pdo_pgsql` (`ATTR_EMULATE_PREPARES = false`).
   - **Cara Penyelesaian**: Ubah baris 602–603 di `app/Models/DosenDashboard.php` menjadi:
     ```sql
     THEN CONCAT(notes, E'\n[Dialihkan ke TU oleh Dosen]: ', CAST(:note AS TEXT))
     ELSE CONCAT('[Dialihkan ke TU oleh Dosen]: ', CAST(:note2 AS TEXT))
     ```

2. **Verifikasi Wajib**:
   - Jalankan `php bin/run-single-test.php tests/Unit/DosenPerluTindakanTimelineTest.php` dan `php bin/run-single-test.php tests/Unit/PublicVerificationIntegrationTest.php`, pastikan lulus 100%, lalu set `**Status:** done`.
