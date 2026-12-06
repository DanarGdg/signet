# 05: Adaptasi Otentikasi, Profil Multi-Unit Pengguna, Unit Akademik, dan Kredensial Penandatanganan

**What to build:** Memastikan pengguna dari seluruh peran (**Mahasiswa**, **Staff TU**, **Dosen**, dan **Master Admin**) dapat masuk ke sistem, mengelola struktur **Unit Akademik** dan profil multi-unit pengguna, serta menyimpan atau memperbarui PIN dan spesimen **Kredensial Penandatanganan** secara utuh di atas PostgreSQL.

**Blocked by:** 04 (Konversi Seeder Pengujian, Seeder Master Admin, dan Skrip Migrasi Inkremental ke PostgreSQL)

**Status:** done

- [x] Seluruh kueri agregasi teks multi-baris pada modul pengguna dan afiliasi unit dikonversi ke `STRING_AGG`, serta seluruh kueri `GROUP BY` pada modul pengguna dan **Unit Akademik** mematuhi aturan pengelompokan ketat PostgreSQL.
- [x] Penyisipan akun pengguna baru dan data profil terkait mengambil ID baris baru menggunakan klausa `RETURNING`, serta seluruh pencarian pengguna dan **Unit Akademik** menggunakan `ILIKE` agar tidak peka huruf besar/kecil.
- [x] Penyimpanan dan pembaruan PIN keamanan maupun spesimen gambar pada **Kredensial Penandatanganan** menggunakan `ON CONFLICT (user_id) DO UPDATE` di PostgreSQL.
- [x] Pengujian otomatis untuk otentikasi, manajemen profil pengguna, otorisasi cakupan unit, dan profil multi-unit lulus 100% di atas PostgreSQL `signet_db` tanpa meninggalkan residu baris uji.

## Comments

### Hasil Code Review & Cara Penyelesaian
Model `app/Models/User.php`, `app/Models/AcademicUnit.php`, dan `app/Models/UserSignatureCredential.php` (commit `fe55331`) sudah dikonversi dengan baik, **tetapi 2 file pengujian pada cakupan tiket ini gagal karena masih memanggil `$this->db->lastInsertId()` tanpa nama sequence**:

1. **Bug `$this->db->lastInsertId()` tertimpa Trigger Audit pada File Test**:
   - **Akar Masalah**: Di PostgreSQL, `PDO::lastInsertId()` tanpa argumen membaca `LASTVAL()`. Ketika test menjalankan `INSERT INTO documents (...)`, trigger `AFTER INSERT` pada `documents` menyisipkan baris ke `audit_logs`, sehingga `lastInsertId()` mengembalikan `audit_logs.id` (bukan `documents.id`!). Akibatnya penyisipan anak gagal `Foreign key violation (fk_doc_steps_document)` dan `tearDown()` gagal menghapus dokumen uji sehingga `DELETE FROM users` meledak dengan `Restrict violation (fk_documents_creator)` serta meninggalkan unit uji yatim di `academic_units`.
   - **File yang Harus Diperbaiki**:
     - `tests/Unit/AuthenticationAndUserTest.php` (terdapat **8 pemanggilan** `$this->db->lastInsertId()`): Ubah seluruh query `INSERT` terkait agar menambahkan `RETURNING id` dan ambil ID menggunakan `(int) $stmt->fetchColumn()`. Pada `tearDown()`, bungkus pembersihan dengan `SELECT set_config('signet.allow_maintenance', 'on', false)` dan reset `SELECT set_config('signet.allow_maintenance', '', false)` di blok `finally` agar penghapusan baris uji di `audit_logs` / `document_versions` / `documents` tidak ditolak trigger immutability.
     - `tests/Unit/Ticket09AuthorizationAndScopeTest.php` (terdapat **3 pemanggilan** `$this->db->lastInsertId()`, baris ~180–255): Ubah `INSERT INTO documents` (dan `INSERT` lain) menjadi `RETURNING id` + `(int) $stmt->fetchColumn()`, serta aktifkan `set_config('signet.allow_maintenance', 'on', false)` pada blok cleanup/`tearDown()` dengan reset di `finally`.

2. **Verifikasi Wajib**:
   - Jalankan:
     - `php bin/run-single-test.php tests/Unit/AuthenticationAndUserTest.php`
     - `php bin/run-single-test.php tests/Unit/Ticket09AuthorizationAndScopeTest.php`
   - Pastikan keduanya mencetak `>>> ALL TESTS PASSED!` dan tidak menyisakan unit/user uji liar di `signet_db`, lalu set `**Status:** done`.
