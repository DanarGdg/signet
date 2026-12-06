# 06: Stored Functions & Procedures PL/pgSQL Penomoran Surat Resmi serta Proyeksi Buku Besar Arsip

**What to build:** Menerapkan pemformatan dan alokasi atomik **Nomor Surat Resmi** serta proyeksi **Buku Besar Arsip** menggunakan *stored functions* dan *stored procedures* PL/pgSQL (dengan komentar domain bersih tanpa label bab akademik), sehingga penomoran surat bebas kondisi balapan di PostgreSQL dan pencarian/pelaporan arsip berjalan konsisten.

**Blocked by:** 04 (Konversi Seeder Pengujian, Seeder Master Admin, dan Skrip Migrasi Inkremental ke PostgreSQL)

**Status:** done

- [x] Berkas objek PL/pgSQL memuat *stored function* konversi bulan Romawi (`fn_roman_month` dengan penanganan `EXCEPTION` untuk input di luar `1..12`), *stored function* pemformat **Nomor Surat Resmi** (`fn_format_letter_number` dengan parameter `DEFAULT`), serta *stored function* perangkai nama dan nomor induk **Subjek Pemohon** (`fn_applicant_display` dan `fn_applicant_identifier`).
- [x] Berkas objek PL/pgSQL memuat *stored procedure* `sp_normalize_letter_pattern` (`INOUT` + `DEFAULT` + validasi token wajib `{urut}`) serta *stored procedure* `sp_allocate_letter_number` (`IN`, `OUT p_letter_number`, `OUT p_sequence_number`, `DEFAULT`, penguncian `pg_advisory_xact_lock` + `FOR UPDATE` pada baris `academic_units`).
- [x] View `v_buku_besar_arsip` versi PL/pgSQL didefinisikan di `database/plpgsql.sql` untuk memanggil fungsi identitas **Subjek Pemohon**, serta model **Buku Besar Arsip** menggunakan `EXTRACT(MONTH/YEAR ...)` dan pencarian `ILIKE`.
- [x] Layanan penomoran surat di aplikasi memanggil `CALL sp_allocate_letter_number(...)` untuk alokasi resmi dan menghasilkan pratinjau nomor yang konsisten dengan fungsi pemformat basis data.
- [x] Pengujian otomatis layanan **Nomor Surat Resmi** dan **Buku Besar Arsip** lulus 100% di atas PostgreSQL `signet_db`.

## Comments

### Hasil Code Review & Cara Penyelesaian
Ditemukan **3 hal** yang perlu disempurnakan dari commit `8ae0728`:

1. **Ketidaksesuaian Kontrak Spesifikasi pada `sp_normalize_letter_pattern` dan `sp_allocate_letter_number` (`database/plpgsql.sql` & `app/Services/LetterNumberService.php`)**:
   - **Masalah** (lihat `spec.md` bagian *Stored Procedures* poin 1 & 3):
     - `sp_normalize_letter_pattern` belum memvalidasi keberadaan token wajib `{urut}` pada `p_pattern` (seharusnya membangkitkan `RAISE EXCEPTION` bila setelah di-trim/default pola tidak memuat `{urut}`).
     - `sp_allocate_letter_number` belum mengunci baris `academic_units` dengan `FOR UPDATE` dan belum memiliki parameter keluaran kedua `OUT p_sequence_number INT` sesuai spesifikasi.
   - **Cara Penyelesaian**:
     - Di `sp_normalize_letter_pattern` (`database/plpgsql.sql`), setelah `p_pattern := COALESCE(NULLIF(BTRIM(p_pattern), ''), p_default);`, tambahkan:
       ```sql
       IF POSITION('{urut}' IN p_pattern) = 0 THEN
           RAISE EXCEPTION 'Pola nomor surat wajib memuat token {urut}: %', p_pattern USING ERRCODE = '22023';
       END IF;
       ```
     - Sebelum `CREATE OR REPLACE PROCEDURE sp_allocate_letter_number`, tambahkan `DROP PROCEDURE IF EXISTS sp_allocate_letter_number(BIGINT, BIGINT, BIGINT, INT, INT);` agar tidak menyisakan overload lama, tambahkan `FOR UPDATE` pada `SELECT ... FROM academic_units WHERE id = p_academic_unit_id`, dan tambahkan `OUT p_sequence_number INT` (`p_sequence_number := v_next_seq;`). Sesuaikan `GRANT EXECUTE` di bawahnya bila perlu, dan perbarui pemanggilan `CALL sp_allocate_letter_number(...)` di `app/Services/LetterNumberService.php` dengan menyertakan `p_sequence_number => NULL` serta mengambil kolom `p_letter_number` (`$row = $stmt->fetch(PDO::FETCH_ASSOC); $fullNumber = trim((string)($row['p_letter_number'] ?? ''));`).

2. **Penempatan `CREATE OR REPLACE VIEW v_buku_besar_arsip` di `database/plpgsql.sql`**:
   - Pastikan definisi `CREATE OR REPLACE VIEW v_buku_besar_arsip` yang memanggil `fn_applicant_display` dan `fn_applicant_identifier` berada di `database/plpgsql.sql` (selaras dengan perbaikan Tiket 02 agar `database/schema.sql` tidak gagal saat dijalankan sebelum `database/plpgsql.sql`).

3. **Kegagalan `tests/Unit/LetterNumberServiceTest.php` Akibat `lastInsertId()` & `tearDown()`**:
   - **Masalah**: 5 dari 6 test di `LetterNumberServiceTest.php` gagal dengan `Foreign key violation: Key (document_id)=(470) is not present in table "documents"` karena helper pembuat dokumen uji masih memakai `$this->db->lastInsertId()` tanpa `RETURNING id` (tertimpa `audit_logs.id`), dan `tearDown()` menghapus `audit_logs` / `document_versions` tanpa `signet.allow_maintenance`.
   - **Cara Penyelesaian**: Ubah `INSERT INTO documents` di `tests/Unit/LetterNumberServiceTest.php` agar memakai `RETURNING id` + `(int) $stmt->fetchColumn()`, serta apit pembersihan `tearDown()` dengan `SELECT set_config('signet.allow_maintenance', 'on', false)` dan reset `''` di `finally`.

4. **Verifikasi Wajib**:
   - Muat ulang `database/plpgsql.sql`, lalu jalankan:
     - `php bin/run-single-test.php tests/Unit/LetterNumberServiceTest.php`
     - `php bin/run-single-test.php tests/Unit/StaffArchiveWaitingSignatureTest.php`
     - `php bin/run-single-test.php tests/Unit/StaffArchiveViewTest.php`
   - Pastikan seluruhnya lulus (kecuali test yang khusus membutuhkan server HTTP aktif akan lulus saat server dijalankan di Tiket 12), lalu set `**Status:** done`.
