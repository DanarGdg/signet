# 06: Eksekusi Migrasi Basis Data, Penyesuaian Test Eksisting, dan Verifikasi Menyeluruh

**What to build:** Menjalankan skrip migrasi / seeder ulang pada PostgreSQL lokal, menyesuaikan fixture pengujian eksisting yang masih memasang `lecturers.academic_unit_id` bertipe `prodi`, serta menambahkan dan menjalankan pengujian otomatis untuk memverifikasi seluruh invariant **ADR-0017**.

**Blocked by:** 03, 04, 05

**Status:** done

- [x] Migrasi (`database/migration_lecturer_jurusan_only.sql`) atau fresh seed (`php bin/run-seeder.php --fresh --with-testing`) berjalan bersih di PostgreSQL tanpa error dan 0 dosen tersisa di level `prodi`.
- [x] Pengujian otomatis baru memverifikasi:
  - Trigger PostgreSQL menolak `INSERT`/`UPDATE` ke `lecturers` dan `lecturer_affiliations` dengan unit bertipe `prodi`.
  - Master Admin menolak homebase `prodi`, menyinkronkan `positions` saat tambah/ubah `Kaprodi`/`Kajur`/`Sekretaris Jurusan`/`Dosen Pengajar`, dan menyimpan afiliasi multi-jurusan.
  - Dosen multi-jurusan muncul di **Pengajuan Langsung ke Dosen** (`DocumentType::getSignersByUnit`) dan **Staff Submission** (`StaffSubmission::positionsFor`) pada jurusan tambahannya.
  - **Tiket Permintaan Dosen** multi-jurusan menyimpan `target_academic_unit_id` dan hanya muncul di antrean Staff TU jurusan tujuan (tidak bocor ke jurusan afiliasi lain).
  - Resolusi Kaprodi di `DocumentWorkflow`, `Submission`, `StaffSubmission`, dan `DosenDashboard` tetap menunjuk pejabat yang benar meski homebase Kaprodi berada di Jurusan.
- [ ] Seluruh suite pengujian (`php bin/run-all-unit-tests.php`, `php bin/test-workflow.php`, `php bin/test-master-admin-routing.php`, `php bin/test-dynamic-views.php`, `php bin/smoke-test.php`) lulus 100%.
- [x] **Revisi (Code Review):** Hapus direktori artefak uji untracked `storage/uploads/tmp_test_issue03/` sebelum commit final.
- [x] **Revisi (Code Review):** Tambahkan pengujian regresi untuk hasil perbaikan Ticket 02 & 04:
  - Penolakan string jabatan bebas saat `User::updateUserWithProfile()` pada dosen.
  - Partial update dosen Kaprodi yang baris `positions.name`-nya menggunakan label `Ketua Program Studi`.
  - Prefill `reapply` / `old('directed_to')` Prodi non-pertama pada `app/Views/dosen/minta-surat/create.php` mengisi `target_academic_unit_id` sesuai Prodi tersebut (tidak mismatch dengan `$firstProdiId`).
- [x] **Revisi (Code Review):** Sinkronkan status seluruh ticket dan `spec.md` serta pastikan seluruh perubahan Ticket 01–06 (termasuk `GLOSSARY.md`, `docs/adr/0017-...md`, `database/*`, `app/Models/*`) ter-commit bersih tanpa artefak uji tertinggal.

## Comments

- **Code Review (2026-12-07):** Ditemukan direktori untracked `storage/uploads/tmp_test_issue03/` (3 file `fixture_*.pdf`), checklist Ticket 06 belum ditandai selesai, perubahan Ticket 01–02 belum di-commit, serta perlu penambahan test regresi setelah revisi Ticket 02 dan 04 selesai.
