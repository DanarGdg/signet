# 04: Tiket Permintaan Dosen Multi-Jurusan dan Isolasi Antrean Staff TU via `target_academic_unit_id`

**What to build:** Memampukan **Dosen** dengan lebih dari satu jurusan untuk memilih jurusan/unit TU tujuan pada formulir **Tiket Permintaan Dosen** (`Minta Surat`), menyimpan `target_academic_unit_id` pada tabel `permintaan_dosen`, dan mengisolasi antrean serta metrik **Staff TU** berdasarkan unit tujuan tersebut agar tidak terjadi penanganan ganda lintas jurusan.

**Blocked by:** 01

**Status:** done

- [x] `app/Controllers/Dosen/MintaSuratController.php` (`resolveAvailableDirectedToUnits`) memuat seluruh jurusan afiliasi dosen (Homebase + `lecturer_affiliations` tambahan) beserta prodi di bawah masing-masing jurusan.
- [x] `app/Views/dosen/minta-surat/create.php` menampilkan pilihan Unit TU Tujuan untuk seluruh jurusan afiliasi dosen (dikelompokkan per jurusan jika >1 jurusan, default ke jurusan homebase) dan mengirimkan `target_academic_unit_id` yang sesuai.
- [x] `app/Controllers/Dosen/MintaSuratController.php` (`store` & `validateDirectedToAndSigner`) memvalidasi bahwa unit tujuan berada dalam daftar jurusan afiliasi dosen (atau prodi anaknya) dan menyimpannya ke `permintaan_dosen.target_academic_unit_id`.
- [x] `app/Models/PermintaanDosen.php` (`create`, `buildJurusanScopeSql`, `getCountsByStatus`, dll.), `app/Models/Document.php` (`getStaffDashboardMetrics`, `staffCanAccessDocument`), dan `app/Models/StaffSubmission.php` (`isAuthorizedLecturerRequest`, `findSubmissionDetail`) memfilter tiket permintaan dosen berdasarkan `target_academic_unit_id` (dan parent jurusannya), dengan fallback aman ke homebase dosen untuk baris lama yang `target_academic_unit_id`-nya `NULL`.
