# 11: Revisi Lanjutan Ticket 03 — Penyatuan Subquery Progres, Atribusi Penolak Staff TU, dan Uji E2E Step Order

**What to build:** Menyelesaikan tiga celah dari implementasi Ticket `03` / `08`: menyatukan seluruh duplikasi subquery progres (`total_steps` dan `current_step_display`, termasuk status `withdrawn`) di model `Document` ke satu sumber helper, memperbaiki query daftar **Revisi Dokumen** agar `rejected_by_name` membaca langkah yang benar-benar berstatus `rejected` saat **Staff TU** (`step_order = 0`) menolak pada `checking_staff`, serta menyelaraskan assertion `step_order` pada `tests/Unit/JtikTemplateVisibilityAndWorkflowE2ETest.php` dengan konvensi `staff_tu` (`0`), `Kaprodi` (`1`), dan `Kajur` (`2`).

**Penanggung jawab asal:** Ticket 03 (`03-persistensi-langkah-tu-dan-sumber-progres-db.md`)

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [x] Seluruh method daftar dokumen di `app/Models/Document.php` (`getRecentByUser`, `getInProgress`, `getRevisions`, `getStaffQueue`) menggunakan satu helper SQL progres yang identik (termasuk penanganan status `withdrawn`), tanpa duplikasi ekspresi `CASE` inline.
- [x] `Document::getRevisions()` mengidentifikasi `rejected_by_name` dan `rejected_at` dari langkah **Tahapan Persetujuan Dokumen** yang berstatus `rejected` terlebih dahulu (sehingga penolakan oleh **Staff TU** di `step_order = 0` tidak salah terhubung ke pejabat `step_order = 1` ketika `documents.current_step = 1`).
- [x] `tests/Unit/JtikTemplateVisibilityAndWorkflowE2ETest.php` diperbarui agar memeriksa 3 langkah (`step_order = 0` untuk `staff_tu`, `1` untuk `Kaprodi`, `2` untuk `Kajur`) dan lulus pada `bin/run-single-test.php`.
- [x] `DocumentWorkflowTest`, `Issue04MahasiswaProgressAndFlowConsistencyTest`, dan `JtikTemplateVisibilityAndWorkflowE2ETest` seluruhnya lulus.
