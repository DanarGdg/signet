# 08: Revisi Ticket 03 — Duplikasi Baris Staff TU, Penolakan/Revisi Langkah, Kustomisasi Rute, dan Helper Progres

**What to build:** Memperbaiki celah logika pada `DocumentWorkflow`, `DocumentActionController`, dan model `Document` dari Ticket `03` agar persistensi langkah `staff_tu` (`step_order = 0`), transisi revisi/penolakan/kustomisasi rute, penentuan status aktif di `getApprovalSteps()`, serta perhitungan `total_steps` / `current_step_display` konsisten di semua jalur dan tidak lagi menduplikasi langkah maupun subquery SQL.

**Penanggung jawab asal:** Ticket 03 (`03-persistensi-langkah-tu-dan-sumber-progres-db.md`)

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [x] `DocumentWorkflow::createSubmission()` menyaring `role_type != 'staff_tu'` saat mengadopsi `approval_routes` ketika `staff_tu` sudah disisipkan di `step_order = 0`, sehingga dokumen `SP-MAGANG-TI` hanya memiliki 3 baris **Tahapan Persetujuan Dokumen** (`staff_tu`, `Kaprodi`, `Kajur`) dan `JtikTemplateVisibilityAndWorkflowE2ETest` lulus.
- [x] `DocumentActionController::reject()` meneruskan tahap aktif (termasuk `step_order = 0` saat `checking_staff`) ke `DocumentWorkflow::rejectDocument()`, dan `DocumentWorkflow::returnForRevisionByStaff()` hanya mengubah status baris `staff_tu` (`step_order = 0`) menjadi `rejected` tanpa menandai langkah pejabat berikutnya sebagai `rejected`.
- [x] `DocumentWorkflow::submitRevision()` mengembalikan status ke `checking_staff` hanya jika dokumen memiliki langkah `staff_tu` (atau `review_scope` `prodi`/`jurusan`), sedangkan dokumen `review_scope = 'none'` atau `langsung_dosen` kembali ke langkah aktif pertamanya tanpa memaksa `checking_staff`.
- [x] `Document::customizeApprovalRoute()` mempertahankan baris `staff_tu` (`AND role_type != 'staff_tu'`) ketika menghapus langkah `pending` lama sebelum menyisipkan rute baru.
- [x] `Document::getApprovalSteps()` hanya menandai baris `staff_tu` (`step_order = 0`) sebagai `active` ketika `$rawStatus === 'checking_staff'` (memetakannya ke `action = 'review'`), tidak menandai langkah `active` saat `revision_needed`/`rejected`/`withdrawn`, dan subquery `total_steps`/`current_step_display` pada method-method `Document` disatukan tanpa duplikasi inkonsisten.
- [x] Pengujian `DocumentWorkflowTest` dan `JtikTemplateVisibilityAndWorkflowE2ETest` lulus.
