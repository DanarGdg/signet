# 08: Adaptasi Model Dokumen, Alur Persetujuan & Revisi, Antrean & Batch Staff TU, serta Tanda Tangan Mandiri

**What to build:** Memastikan seluruh siklus operasional dokumen persuratan — mulai dari pengajuan draf oleh **Mahasiswa** atau **Staff TU** (tunggal maupun batch), pemeriksaan antrean **Staff TU**, kustomisasi **Tahapan Persetujuan Dokumen**, siklus **Revisi Dokumen** dan **Penolakan Dokumen**, pengesahan **Tanda Tangan Digital** oleh **Dosen**, hingga **Tanda Tangan Mandiri** — berjalan utuh tanpa error dialek SQL di PostgreSQL.

**Blocked by:** 06 (Stored Functions & Procedures PL/pgSQL Penomoran Surat Resmi serta Proyeksi Buku Besar Arsip), 07 (Stored Procedure PL/pgSQL Suksesi Jabatan Struktural serta Pengelolaan Jenis Dokumen & Template)

**Status:** done

- [x] Kueri rantai tahapan persetujuan pada model dokumen menggunakan `STRING_AGG` serta filter waktu menggunakan `INTERVAL` dan `EXTRACT`.
- [x] Parameter terikat di dalam fungsi variadik `CONCAT(...)` pada kustomisasi alur dokumen di-cast eksplisit ke `TEXT` (menghindari `SQLSTATE[42P18]: Indeterminate datatype`), dan pencarian pada model pengajuan **Staff TU** menggunakan `ILIKE`.
- [x] Autoloader runner pengujian mendukung namespace `Tests\` dan kueri `HAVING` pada pengujian revisi menggunakan fungsi agregat standar PostgreSQL (`HAVING COUNT(*) > 1`).
- [x] Seluruh pengujian siklus alur dokumen, kustomisasi rute, dan revisi lintas peran lulus 100%.

## Comments

### Hasil Code Review Putaran 2 & Cara Penyelesaian
Ditemukan **4 bug kecil namun krusial** yang menyebabkan kegagalan pengujian di cakupan tiket ini:

1. **Error `SQLSTATE[42P18]: Indeterminate datatype` pada `app/Models/Document.php` (baris 1701)**:
   - **Masalah**: Saat `PDO::ATTR_EMULATE_PREPARES => false` di PostgreSQL, fungsi variadik `CONCAT('[Alur Diubah]: ', :reason2)` gagal menebak tipe parameter `$1` (`could not determine data type of parameter $1`), yang mematahkan `ChangeRouteDatabasePositionsTest` dan `StaffRevisionFromApproverTest`.
   - **Cara Penyelesaian**: Ubah baris 1701 di `app/Models/Document.php` dengan memberi `CAST(... AS TEXT)` eksplisit pada parameter terikat:
     ```sql
     notes = CASE WHEN notes IS NOT NULL AND notes != '' THEN CONCAT(notes, E'\n[Alur Diubah]: ', CAST(:reason AS TEXT)) ELSE CONCAT('[Alur Diubah]: ', CAST(:reason2 AS TEXT)) END,
     ```

2. **Pencarian `LIKE` yang Terlewat di `app/Models/StaffSubmission.php` (baris 285 & 447)**:
   - Ubah `(t.name LIKE ? OR t.identity LIKE ?)` pada baris 285 dan `(d.title LIKE ? OR d.submission_code LIKE ?)` pada baris 447 menjadi `ILIKE`.

3. **Alias `HAVING cnt > 1` Tidak Valid di PostgreSQL pada `tests/Unit/MahasiswaRevisionAndReuploadTest.php` (baris 545)**:
   - **Masalah**: PostgreSQL tidak mengizinkan alias kolom `SELECT` di dalam klausa `HAVING` (`SQLSTATE[42703]: column "cnt" does not exist`).
   - **Cara Penyelesaian**: Ubah `HAVING cnt > 1` pada baris 545 menjadi `HAVING COUNT(*) > 1`.

4. **Autoload Namespace `Tests\` & Metode `run()` pada `bin/run-single-test.php` / `Issue04MahasiswaReuploadLockTest.php`**:
   - **Masalah**:
     - `MahasiswaRevisionAndReuploadTest.php` gagal memuat `Tests\Support\IsolatedPhpRunner` saat dijalankan lewat `bin/run-single-test.php` karena autoloader `bin/run-single-test.php` (baris 9–12) hanya mendaftarkan `'App\\'` dan `'Core\\'`.
     - `tests/Unit/Issue04MahasiswaReuploadLockTest.php` hanya memiliki metode `run(): void` (tanpa `runAll(): array`) sehingga melempar `Call to undefined method ...::runAll()` di `bin/run-single-test.php:47`.
   - **Cara Penyelesaian**:
     - Tambahkan `'Tests\\' => BASE_PATH . '/tests/',` pada array `$prefixes` di `bin/run-single-test.php` (baris 9–12).
     - Tambahkan metode `public function runAll(): array` pada `tests/Unit/Issue04MahasiswaReuploadLockTest.php` (atau dukung `method_exists($test, 'runAll')` vs `$test->run()` di `bin/run-single-test.php`, serta pastikan blok eksekusi langsung di bagian paling bawah `Issue04MahasiswaReuploadLockTest.php` dibungkus `if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__)`).

5. **Verifikasi Wajib**:
   - Jalankan:
     - `php bin/run-single-test.php tests/Unit/ChangeRouteDatabasePositionsTest.php`
     - `php bin/run-single-test.php tests/Unit/StaffRevisionFromApproverTest.php`
     - `php bin/run-single-test.php tests/Unit/MahasiswaRevisionAndReuploadTest.php`
     - `php bin/run-single-test.php tests/Unit/Issue04MahasiswaReuploadLockTest.php`
     - `php bin/test-workflow.php`
   - Pastikan semuanya lulus (`>>> ALL TESTS PASSED!`), lalu set `**Status:** done`.
