# 04: Tiket Permintaan Dosen Multi-Jurusan dan Isolasi Antrean Staff TU via `target_academic_unit_id`

**What to build:** Memampukan **Dosen** dengan lebih dari satu jurusan untuk memilih jurusan/unit TU tujuan pada formulir **Tiket Permintaan Dosen** (`Minta Surat`), menyimpan `target_academic_unit_id` pada tabel `permintaan_dosen`, dan mengisolasi antrean serta metrik **Staff TU** berdasarkan unit tujuan tersebut agar tidak terjadi penanganan ganda lintas jurusan.

**Blocked by:** 01

**Status:** done

- [x] `app/Controllers/Dosen/MintaSuratController.php` (`resolveAvailableDirectedToUnits`) memuat seluruh jurusan afiliasi dosen (Homebase + `lecturer_affiliations` tambahan) beserta prodi di bawah masing-masing jurusan.
- [x] `app/Views/dosen/minta-surat/create.php` menampilkan pilihan Unit TU Tujuan untuk seluruh jurusan afiliasi dosen (dikelompokkan per jurusan jika >1 jurusan, default ke jurusan homebase) dan mengirimkan `target_academic_unit_id` yang sesuai.
- [x] `app/Controllers/Dosen/MintaSuratController.php` (`store` & `validateDirectedToAndSigner`) memvalidasi bahwa unit tujuan berada dalam daftar jurusan afiliasi dosen (atau prodi anaknya) dan menyimpannya ke `permintaan_dosen.target_academic_unit_id`.
- [x] `app/Models/PermintaanDosen.php` (`create`, `buildJurusanScopeSql`, `getCountsByStatus`, dll.), `app/Models/Document.php` (`getStaffDashboardMetrics`, `staffCanAccessDocument`), dan `app/Models/StaffSubmission.php` (`isAuthorizedLecturerRequest`, `findSubmissionDetail`) memfilter tiket permintaan dosen berdasarkan `target_academic_unit_id` (dan parent jurusannya), dengan fallback aman ke homebase dosen untuk baris lama yang `target_academic_unit_id`-nya `NULL`.
- [x] **Revisi (Code Review):** Perbaiki inisialisasi `$prefillTargetUnitId` di `app/Views/dosen/minta-surat/create.php` (sekitar baris 83–88): saat `reapply` (tiket lama dengan `target_academic_unit_id = NULL`) atau `old('directed_to')` merujuk ke Prodi ke-2/ke-3, cocokkan `$prefillDirectedTo` dengan daftar `$activeProdis` untuk mengisi ID Prodi yang tepat (jangan selalu jatuh ke `$defaultTargetUnitId` / `$firstProdiId` yang menyebabkan error mismatch di `MintaSuratController::validateDirectedToAndSigner`).
- [x] **Revisi (Opsional / Refactor):** Sentralisasikan builder predikat SQL scope `permintaan_dosen.target_academic_unit_id` (termasuk fallback `IS NULL`) agar dipakai bersama oleh `PermintaanDosen`, `Document`, dan `StaffSubmission` tanpa duplikasi di 5 query.

## Comments

- **Code Review (2026-12-07):** Ditemukan bug prefill di `app/Views/dosen/minta-surat/create.php` (baris 83–88): ketika `reapply` tiket lama tanpa `target_academic_unit_id` atau `old('directed_to')` menunjuk ke Prodi non-pertama, hidden input `target_academic_unit_id` terisi `$firstProdiId` sehingga memicu gagal validasi mismatch saat submit. Status dibuka kembali ke `ready-for-agent` untuk perbaikan.
