# 07: Stored Procedure PL/pgSQL Suksesi Jabatan Struktural serta Pengelolaan Jenis Dokumen & Template

**What to build:** Memungkinkan **Master Admin** memperbarui pemegang jabatan struktural beserta pengalihan otomatis **Tahapan Persetujuan Dokumen** tertunda dan pencatatan riwayat dampak melalui *stored procedure* PL/pgSQL, sekaligus memastikan pengelolaan dan katalog **Jenis Dokumen** serta template surat berjalan penuh di PostgreSQL.

**Blocked by:** 04 (Konversi Seeder Pengujian, Seeder Master Admin, dan Skrip Migrasi Inkremental ke PostgreSQL), 05 (Adaptasi Otentikasi, Profil Multi-Unit Pengguna, Unit Akademik, dan Kredensial Penandatanganan), 06 (Stored Functions & Procedures PL/pgSQL Penomoran Surat Resmi serta Proyeksi Buku Besar Arsip)

**Status:** ready-for-agent

- [x] Berkas objek PL/pgSQL memuat *stored procedure* `sp_update_position_with_history` dan didelegasikan oleh model jabatan struktural.
- [ ] Kueri pencarian pada model **Jenis Dokumen** dan jabatan struktural menggunakan `ILIKE` agar tidak peka huruf besar/kecil.
- [ ] Seluruh pemanggilan `RETURNING id` pada 3 file pengujian cakupan template & **Master Admin** menampung objek `PDOStatement` dengan benar (tanpa variabel `$stmt` tidak terdefinisi atau pemakaian ulang `$stmtType`).
- [ ] Utilitas `php bin/test-master-admin-routing.php` serta pengujian jabatan & cakupan template lulus dengan kode keluar `0`.

## Comments

### Hasil Code Review Putaran 2 & Cara Penyelesaian
Ditemukan **3 masalah spesifik** dari commit `99c6a2f`:

1. **Bug Variabel `$stmt` Tidak Terdefinisi / Salah Pakai Ulang `$stmtType` pada 3 File Unit Test**:
   - **Masalah**: Saat mengganti `$this->db->lastInsertId()` menjadi `$stmt->fetchColumn()`, beberapa `INSERT` yang ditulis *inline* (`$this->db->prepare(...)->execute(...)`) belum disimpan ke variabel `$stmt` dan belum diberi `RETURNING id`, sehingga melempar `Undefined variable $stmt` / `Call to a member function fetchColumn() on null` serta gagal membersihkan template uji di `tearDown()` (menyebabkan kebocoran baris template yang merusak test lain):
     - `tests/Unit/Ticket15MasterAdminTemplateScopeAndApiDetailTest.php` (**baris 109–113, 142–146, 171–181, dan 267–271**): Simpan hasil `$stmt = $this->db->prepare("INSERT ... RETURNING id");`, jalankan `$stmt->execute(...);`, baru panggil `(int) $stmt->fetchColumn();`.
     - `tests/Unit/TemplateControllerBackendScopingTest.php` (**baris ~389–393, 408–412, 463–467, dan 610–614**): Perbaiki semua `$this->db->prepare("INSERT ...")->execute(...)` yang diikuti `$stmt->fetchColumn()` agar menyimpan `$stmt = $this->db->prepare("... RETURNING id")`. Hapus juga berkas sampah yang sempat tertinggal di `storage/templates/.tmp_non_pdf_6b0ff5a71d862.txt` bila masih ada.
     - `tests/Unit/DocumentTypeMarkersAndSubmissionRecoveryTest.php`: Periksa seluruh lokasi `fetchColumn()` — terdapat tempat di mana `INSERT INTO document_templates` dan `INSERT INTO documents` dieksekusi *inline* tanpa `RETURNING id`, lalu baris bawahnya memanggil `$stmt->fetchColumn()` atau `$stmtType->fetchColumn()` milik query sebelumnya (mengembalikan `0` dan menyebabkan `Restrict violation` di `tearDown()`!). Gunakan variabel statement tersendiri (`$stmtTmpl`, `$stmtDoc`) lengkap dengan `RETURNING id`.

2. **Pencarian `LIKE` yang Terlewat di `DocumentType.php` dan `Position.php`**:
   - `app/Models/DocumentType.php` (**baris 980**): Ubah `dt.name LIKE :search_name OR dt.code LIKE :search_code OR dt.description LIKE :search_desc` menjadi `ILIKE`.
   - `app/Models/Position.php` (**baris 26, 47, dan 145**): Ubah `das.role_label LIKE CONCAT('%', p.name, '%')` menjadi `das.role_label ILIKE ('%' || p.name || '%')`, `p.name LIKE :pname` menjadi `p.name ILIKE :pname`, dan `{$column} LIKE ?` menjadi `{$column} ILIKE ?`.

3. **Verifikasi Wajib**:
   - Pastikan Tiket 03 & 04 sudah selesai (`php bin/run-seeder.php --fresh --with-testing`), lalu jalankan:
     - `php bin/run-single-test.php tests/Unit/Ticket15MasterAdminTemplateScopeAndApiDetailTest.php`
     - `php bin/run-single-test.php tests/Unit/TemplateControllerBackendScopingTest.php`
     - `php bin/run-single-test.php tests/Unit/DocumentTypeMarkersAndSubmissionRecoveryTest.php`
     - `php bin/run-single-test.php tests/Unit/PositionModelTest.php`
     - `php bin/test-master-admin-routing.php`
   - Pastikan seluruhnya lulus (`exit code 0`), lalu set `**Status:** done`.
