# 01: Fondasi Skema signet_v2, Integrasi Tabel Master Admin & Pemulihan Data Seed

**What to build:** Mengintegrasikan definisi tabel dan kolom Master Admin ke dalam `database/schema_v2.sql`, memperbarui basis data aktif MySQL `signet_v2`, memulihkan baris seed kredensial tanda tangan dan PIN yang sempat ter-comment di `database/seeds_v2.sql` beserta data akun Master Admin, serta menghapus berkas migrasi parsial redundan (`master_admin.sql` dan `seeds_master_admin.sql`).

**Blocked by:** None (can start immediately)

**Status:** closed

## Acceptance Criteria
- [x] Enum `users.role` pada `database/schema_v2.sql` dan basis data `signet_v2` memuat 4 peran mutlak: `'mahasiswa'`, `'dosen'`, `'staff_tu'`, `'master_admin'`.
- [x] Tabel Master Admin (`admins`, `positions`, `position_history`, `lecturer_affiliations`, `admin_import_batches`) terdefinisi di `schema_v2.sql` dan berhasil dibuat pada basis data `signet_v2`.
- [x] Kolom pelengkap `academic_units` (`letter_format`, `degree_level`, `admin_user_id`, `is_active`) dan `audit_logs` (`academic_unit_id`, `object_label`, `changes_json`) terpasang pada `schema_v2.sql` dan basis data `signet_v2`.
- [x] Baris seed `user_signature_credentials` pada `database/seeds_v2.sql` dipulihkan dan dieksekusi, sehingga akun mahasiswa dan dosen memiliki data hash PIN `123456` dan gambar spesimen yang valid.
- [x] Akun Master Admin (`admin@politeknik.ac.id`, NIP: `198001012005011001`) dan data awal posisi jabatan ter-seed ke `signet_v2`.
- [x] Berkas parsial `database/master_admin.sql` dan `database/seeds_master_admin.sql` dihapus dari repositori.
- [x] Menjalankan `php bin/test-workflow.php` menghasilkan **10/10 kasus uji lolos 100%** (kesalahan validasi PIN pada `testPejabatSubmissionCycle` dan `testSelfSignCycle` terselesaikan).
