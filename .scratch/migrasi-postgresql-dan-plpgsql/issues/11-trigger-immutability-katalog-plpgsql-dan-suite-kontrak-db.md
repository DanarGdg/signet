# 11: Trigger Immutability (Versi Berkas Final, Log Audit, Status Terminal), Katalog PL/pgSQL, dan Suite Kontrak DB

**What to build:** Menegakkan perlindungan *immutability* tingkat mesin PostgreSQL untuk **Versi Berkas** yang telah final (`is_final = 1`), sifat *append-only* **Log Audit**, dan status terminal dokumen (`signed`, `rejected`, `withdrawn`) melalui trigger `BEFORE UPDATE OR DELETE`, melengkapi hak akses `GRANT EXECUTE` dan view katalog subprogram/trigger, serta memverifikasi seluruh kontrak PL/pgSQL dalam satu suite pengujian khusus.

**Blocked by:** 10 (Stored Procedure sp_log_audit serta Trigger Otomatis updated_at dan Audit Fallback Dokumen)

**Status:** done

- [x] Trigger `BEFORE UPDATE OR DELETE` pada **Versi Berkas** dengan klausa `WHEN (OLD.is_final = 1)` menolak pengubahan atribut isi berkas final maupun penghapusan baris menggunakan `RAISE EXCEPTION`, namun tetap mengizinkan promosi `is_final` dari `0` ke `1` saat pengesahan serta mengizinkan pembersihan uji saat `signet.allow_maintenance = 'on'`.
- [x] Trigger `BEFORE UPDATE OR DELETE` pada **Log Audit** menolak perubahan atribut isi audit maupun penghapusan baris pada operasional normal, namun tetap mengizinkan pengosongan kolom referensi akibat `ON DELETE SET NULL` serta mengizinkan pembersihan uji saat `signet.allow_maintenance = 'on'`.
- [x] Trigger `BEFORE UPDATE OF status` pada tabel dokumen mencegah pembukaan ulang dokumen dari status terminal (`signed`, `rejected`, `withdrawn`) ke status lain kecuali saat `signet.allow_maintenance = 'on'`.
- [x] Berkas objek PL/pgSQL memuat pernyataan `GRANT EXECUTE` pada fungsi/prosedur serta view inspeksi katalog basis data tanpa duplikasi baris multi-event di atas metadata `pg_proc`, `pg_trigger`, dan `information_schema`, serta seluruh blok *cleanup* pada suite pengujian yang tersisa telah menyetel `signet.allow_maintenance = 'on'` secara terkendali.
- [x] Satu suite pengujian integrasi kontrak PL/pgSQL baru (`PlpgsqlContractIntegrationTest`) kompatibel penuh dengan `bin/run-single-test.php` dan memverifikasi seluruh fungsi (termasuk bangkitnya `EXCEPTION`), prosedur (`IN`, `OUT`, `INOUT`, `DEFAULT`, notasi posisional, *named* `=>`, dan kombinasi), seluruh trigger *immutability* & audit, perilaku `DISABLE`/`ENABLE TRIGGER`, serta keterbacaan katalog basis data hingga lulus 100%.

## Comments

### Hasil Code Review & Cara Penyelesaian
Ditemukan **4 masalah** pada commit `f8192c4`:

1. **Format Return `runAll()` Salah & Input Pola Nomor Tidak Sesuai pada `tests/Unit/PlpgsqlContractIntegrationTest.php`**:
   - **Masalah**:
     - Baris 42–45 mengembalikan `['status' => 'PASS']` / `['status' => 'FAIL', 'error' => ...]`, sedangkan `bin/run-single-test.php` mengharuskan `['passed' => true]` / `['passed' => false, 'error' => $e->getMessage()]`. Akibatnya runner utama mengeluarkan PHP Warning dan menandai test gagal!
     - Baris 116 & 131 memakai token `'{SEQ}/{UNIT}/{ROMAN}/{YEAR}'` dan `'  {seq} / {roman}  '`, padahal token domain SIGNET adalah `{urut}/{code}/{jenis}/{bulan}/{tahun}` (dan setelah `sp_normalize_letter_pattern` memvalidasi `{urut}` di Tiket 06, baris 131 wajib menguji pola valid `'  {urut}/{code}/{tahun}  '` serta menambahkan `assertThrowsPdoException` untuk pola tanpa `{urut}`!).
     - Tambahkan juga 1 pengujian pemanggilan kombinasi (*combination notation*: argumen posisional diikuti argumen bernama `=>`, misalnya `CALL sp_allocate_letter_number(:doc_id, :unit_id, :alloc_by, p_letter_number => NULL, p_sequence_number => NULL)`) agar seluruh 3 notasi parameter teruji nyata.
   - **Cara Penyelesaian**: Perbarui `runAll()` (dan blok CLI mandiri di bagian bawah file bila dipertahankan) agar memakai `'passed' => true/false`, serta perbaiki input token `{urut}` dan uji notasi kombinasi di `PlpgsqlContractIntegrationTest.php`.

2. **Duplikasi Baris pada View `v_signet_plpgsql_triggers` (`database/plpgsql.sql` baris 692–716)**:
   - **Masalah**: `information_schema.triggers` menyimpan satu baris per *event* (`INSERT`, `UPDATE`, `DELETE`), sehingga join langsung dari `pg_trigger` menghasilkan 2–3 baris duplikat untuk trigger multi-event seperti `trg_audit_logs_append_only` (`BEFORE UPDATE OR DELETE`).
   - **Cara Penyelesaian**: Gunakan `STRING_AGG(DISTINCT it.event_manipulation, ', ' ORDER BY it.event_manipulation) AS event_manipulation` dan `MAX(it.action_timing) AS action_timing` dengan `GROUP BY n.nspname, c.relname, t.tgname, p.proname, t.tgenabled` pada `v_signet_plpgsql_triggers`, serta gunakan `pg_get_function_result(p.oid)` atau `DISTINCT ON` pada `v_signet_plpgsql_routines` agar dijamin 1 baris per objek.

3. **Audit Menyeluruh `signet.allow_maintenance` pada Seluruh `tests/Unit/*Test.php`**:
   - Pastikan tidak ada lagi satu pun file di `tests/Unit/` yang menjalankan `DELETE FROM audit_logs` atau `DELETE FROM document_versions` (maupun mengembalikan status dokumen terminal di `tearDown`) tanpa mengaktifkan `SELECT set_config('signet.allow_maintenance', 'on', false)` dan me-resetnya ke `''` di blok `finally`.

4. **Verifikasi Wajib**:
   - Muat ulang `database/plpgsql.sql`, lalu jalankan `php bin/run-single-test.php tests/Unit/PlpgsqlContractIntegrationTest.php` dan pastikan mencetak `>>> ALL TESTS PASSED!` tanpa PHP Warning, lalu set `**Status:** done`.
