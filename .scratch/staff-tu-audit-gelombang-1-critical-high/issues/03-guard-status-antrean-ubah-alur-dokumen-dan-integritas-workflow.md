# 03: Guard Status Antrean, Ubah Alur Dokumen, & Integritas Core Workflow

**What to build:** Seluruh mutasi di **Antrean Dokumen** dan layanan **DocumentWorkflow** menjaga status dokumen dengan ketat, **Ubah Alur** dapat menyimpan dan memetakan pejabat per unit tanpa crash constraint unik atau memicu teruskan yang gagal, profil pemohon pada detail antrean akurat, dan pengajuan buatan **Staff TU** tidak lagi menghasilkan langkah hantu `staff_tu` `pending` maupun gagal karena reset ID pejabat hardcoded.

**Blocked by:** 01: Keamanan Unggah Berkas, Path Traversal, Validasi PDF, & HTTP Status JSON, 02: Isolasi Unit Akademik Lintas Menu (Arsip, Template Surat, Riwayat & Log, Beranda)

**Status:** ready-for-agent

- [ ] `DocumentActionController` (`reject`, `changeRoute`, `batchAction`) dan `DocumentWorkflow` (`returnForRevisionByStaff`, `rejectDocument`) menolak mutasi terhadap dokumen berstatus `signed`, `withdrawn`, maupun dokumen yang sudah berada di tahap persetujuan pejabat (kecuali perubahan langkah `pending` oleh alur `changeRoute` yang sah), sehingga dokumen resmi sah tidak pernah dapat ditimpa mundur.
- [ ] Fitur **Ubah Alur** (`Document::customizeApprovalRoute()`, `DocumentActionController::changeRoute()`, dan skrip modal di `document-queue/detail.php`):
  - Tidak menimpa atau bertabrakan (`SQLSTATE 23505`) dengan langkah yang sudah berstatus `approved` pada dokumen yang sedang berjalan, serta menyinkronkan `documents.status` (`in_verification` ↔ `waiting_signature`) bila jenis aksi langkah aktif pertama berubah.
  - Tidak memaksa membuka modal Teruskan ketika dokumen sudah berstatus `in_verification`/`waiting_signature`, membaca `resJson.steps` dengan benar, menghentikan alur bila permintaan gagal pada blok `catch`, mempertahankan node **Staff TU** di timeline, dan memperbarui label tombol teruskan sesuai target pejabat baru.
  - Daftar pejabat `changeRoute` dibatasi hanya kepada **Dosen** aktif dalam Jurusan induk yang sama (tanpa fallback hardcoded unit `2` maupun user `3`), dan pemilihan **Kaprodi** oleh **Staff TU Jurusan** mencocokkan ID posisi/unit sehingga dapat memilih Kaprodi prodi mana pun di bawah jurusannya.
- [ ] `DocumentWorkflow::createSubmission()` tidak menyisipkan baris `step_order = 0` (`role_type = 'staff_tu'`, `status = 'pending'`) apabila status awal dokumen tidak melewati pemeriksaan TU (`checking_staff`), menghapus reset hardcoded `user_id` `[3, 4]` pada `resolveApprovalStepUserId()`, dan menangani keunikan **Kode Pengajuan** dengan percobaan ulang yang aman.
- [ ] `Document::resolveSubmitter()` mencocokkan `users.id` tanpa tabrakan `OR s.id` / `OR l.id` dan menyertakan `academic_unit_id`, serta seluruh kegagalan POST non-AJAX pada `DocumentActionController` menetapkan pesan flash error yang jelas (dan tidak meninggalkan flash basi pada request AJAX).
- [ ] Pengujian otomatis memverifikasi guard status, Ubah Alur pada dokumen dengan tahap `approved`, pemilihan Kaprodi lintas prodi dalam satu jurusan, penghilangan langkah hantu `step_order = 0`, dan preservasi pejabat `user_id` `3`/`4` terhadap PostgreSQL nyata.
