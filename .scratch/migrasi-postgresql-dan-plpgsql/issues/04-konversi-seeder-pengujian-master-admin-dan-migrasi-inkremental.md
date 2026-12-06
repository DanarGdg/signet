# 04: Konversi Seeder Pengujian, Seeder Master Admin, dan Skrip Migrasi Inkremental ke PostgreSQL

**What to build:** Memungkinkan pemuatan ulang skenario data uji transaksional, data uji **Master Admin**, serta utilitas migrasi inkremental berjalan mulus dan idempoten di PostgreSQL `signet_db` dengan stempel waktu relatif dan pemeriksaan katalog skema standar PostgreSQL.

**Blocked by:** 03 (Konversi Seeder Master menjadi Idempoten (ON CONFLICT), Sinkronisasi Sequence, dan Pengujian Seeder)

**Status:** done

- [x] Seluruh fungsi di berkas seeder pengujian (`database/seeds_testing.sql`) kompatibel penuh dengan PostgreSQL (mengganti fungsi `SHA2(..., 256)` khusus MySQL menjadi `encode(sha256(...::bytea), 'hex')`).
- [x] Berkas seeder **Master Admin** dikonversi ke dialek PostgreSQL.
- [x] Skrip migrasi inkremental kelas mahasiswa (`database/migration_student_class_format.sql`) dibuat idempoten sehingga tidak gagal menabrak view `v_buku_besar_arsip` ketika kolom `students.class_name` sudah berukuran `VARCHAR(50)`.
- [x] Eksekusi `php bin/run-seeder.php --fresh --with-testing` dan `php bin/run-seeder.php --with-testing` terhadap `signet_db` berhasil 100% tanpa error.

## Comments

### Hasil Code Review Putaran 2 & Cara Penyelesaian
Ditemukan **2 fungsi/DDL yang gagal di PostgreSQL** pada cakupan tiket ini:

1. **Sisa Fungsi MySQL `SHA2(..., 256)` pada `database/seeds_testing.sql` (baris 493–494)**:
   - **Masalah**: Saat `php bin/run-seeder.php --fresh --with-testing` dijalankan, `seeds_testing.sql` gagal dengan:
     `SQLSTATE[42883]: Undefined function: ERROR: function sha2(unknown, integer) does not exist` pada:
     - Baris 493: `SHA2('TEST-PGJ-5034', 256)`
     - Baris 494: `SHA2('TEST-MND-5035', 256)`
   - **Cara Penyelesaian**: Ganti keduanya dengan fungsi bawaan PostgreSQL 14+:
     - `encode(sha256('TEST-PGJ-5034'::bytea), 'hex')`
     - `encode(sha256('TEST-MND-5035'::bytea), 'hex')`

2. **Kegagalan `ALTER COLUMN` pada `database/migration_student_class_format.sql` Saat View Aktif**:
   - **Masalah**: `bin/test-master-admin-routing.php` gagal di langkah 1 dengan `SQLSTATE[0A000]: cannot alter type of a column used by a view or rule (DETAIL: rule _RETURN on view v_buku_besar_arsip depends on column "class_name")` karena `migration_student_class_format.sql` menjalankan `ALTER TABLE students ALTER COLUMN class_name TYPE VARCHAR(50)` tanpa memeriksa apakah kolom sudah `VARCHAR(50)`.
   - **Cara Penyelesaian**: Ubah `database/migration_student_class_format.sql` menjadi blok `DO $$ ... END $$;` yang idempoten — hanya mengubah tipe kolom bila `character_maximum_length < 50`:
     ```sql
     DO $$
     BEGIN
         IF EXISTS (
             SELECT 1
             FROM information_schema.columns
             WHERE table_schema = 'public'
               AND table_name = 'students'
               AND column_name = 'class_name'
               AND (character_maximum_length IS NULL OR character_maximum_length < 50)
         ) THEN
             ALTER TABLE students ALTER COLUMN class_name TYPE VARCHAR(50);
         END IF;
     END $$;
     ALTER TABLE students ALTER COLUMN class_name SET DEFAULT '1A';
     ALTER TABLE students ALTER COLUMN class_name SET NOT NULL;
     ```

3. **Verifikasi Wajib**:
   - Jalankan `php bin/run-seeder.php --fresh --with-testing` diikuti `php bin/run-seeder.php --with-testing` dan pastikan keduanya keluar dengan kode `0`, lalu set `**Status:** done`.
