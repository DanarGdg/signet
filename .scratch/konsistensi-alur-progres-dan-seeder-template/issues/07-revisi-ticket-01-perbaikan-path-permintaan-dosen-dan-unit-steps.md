# 07: Revisi Ticket 01 — Perbaikan Path Lampiran Permintaan Dosen dan Unit Staff TU Lintas Jurusan

**What to build:** Memperbaiki dua temuan pada seeder dari Ticket `01`: mengembalikan jalur berkas `permintaan_dosen` dan `lampiran_permintaan_dosen` di `database/seeds_testing.sql` ke berkas nyata di `uploads/permintaan_dosen/...` agar sesuai lokasi publik yang diuji oleh `PermintaanDosenSeederTest`, serta memperbaiki `approver_user_id` pada baris `staff_tu` dokumen lintas jurusan (`101`–`104`) di `database/seeds.sql` agar mematuhi isolasi **Unit Akademik** pada **ADR-0010**.

**Penanggung jawab asal:** Ticket 01 (`01-penyelarasan-seeder-ke-template-dan-tahapan.md`)

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [x] Pada `database/seeds_testing.sql`, kolom `sent_file_path` di `permintaan_dosen` dan `file_path` di `lampiran_permintaan_dosen` kembali menunjuk ke berkas fisik nyata di bawah `uploads/permintaan_dosen/...` (bukan `storage/templates/...`), sehingga `PermintaanDosenSeederTest::testPhysicalMockFilesExistOnDiskWithout404` lulus tanpa error.
- [x] Pada `database/seeds.sql`, baris `staff_tu` (`step_order = 0`) untuk dokumen lintas jurusan (`101`, `102`, `103`, `104`) tidak memakai `approver_user_id = 2` (Staff TU JTIK), melainkan `NULL` untuk status `checking_staff` dan ID **Staff TU** unit terkait untuk status yang sudah diteruskan/selesai.
- [x] Pengujian `PermintaanDosenSeederTest`, `MultiDepartmentSampleTransactionsAndIntegrityTest`, dan `SignatureSeedsIntegrityTest` lulus.
