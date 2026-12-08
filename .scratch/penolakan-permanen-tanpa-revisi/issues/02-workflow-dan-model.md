Status: resolved

# 02 — Pembaruan State Machine `DocumentWorkflow` dan Layer Model

## Scope
- `app/Services/DocumentWorkflow.php`:
  - Perbarui `rejectDocument()`:
    - Tolak status terminal/draft (`signed`, `withdrawn`, `rejected`, `draft`).
    - Hapus cabang `isRevisionFromApprover` / `revision_needed`.
    - Kirim **Notifikasi** ke **Subjek Pemohon** (`applicant_user_id`) sekaligus **Pembuat Dokumen** (`created_by`) apabila berbeda (deduplikasi ID).
    - Kembalikan **Tiket Permintaan Dosen** (`permintaan_dosen`) yang tertaut (`related_document_id = $documentId` dan `status = 'diproses'`) ke status `'baru'` dengan `related_document_id = NULL` (konsisten dengan `withdraw()`).
    - Biarkan langkah persetujuan tersisa `K+1..N` tetap `pending` di DB (hanya `$stepOrder` yang ditandai `rejected`).
  - Hapus atau nonaktifkan jalur mutasi revisi (`returnForRevisionByStaff`, `requestRevisionByApprover`, `submitRevision`, `resubmitByStaffCreator`, `isRevisionFromApprover`, `resetRejectedApproverSteps`).
  - Pertahankan `uploadStaffRevision()` khusus untuk status `checking_staff` (dan `submitted` bila masih dipakai secara internal).
  - Perbarui `forwardByStaff()` agar hanya mengizinkan status `checking_staff` / `draft` (tanpa cabang `isRevisionFromApprover`).
- `app/Models/Document.php`:
  - Bersihkan `buildRevisionOriginSelectSql()` / filter `revision_needed` pada antrean **Staff TU** (`rejected` saja) dan daftar **Mahasiswa** (`rejected` saja).
  - Perbaiki filter **`Oleh Pemeriksa`** vs **`Oleh Pejabat`** pada `getRevisions()` / `getRevisionCounts()` berdasarkan `document_approval_steps` (`role_type = 'staff_tu' AND status = 'rejected'` untuk Pemeriksa/Staff TU; `role_type != 'staff_tu' AND status = 'rejected'` untuk Pejabat/Dosen) alih-alih `current_step <= 1`.
  - Perbaiki `getDetailById()` dan `getDashboardMetrics()` agar bersih dari `revision_needed`.
- `app/Models/DosenDashboard.php`:
  - Hapus komputasi `can_request_revision` (selalu `false` / dihapus).
- `app/Models/StaffSubmission.php`:
  - Tab ditolak pada **Pengajuan Saya** hanya memuat `status = 'rejected'`; `findResubmissionSource()` hanya untuk `withdrawn` (atau disesuaikan jika diperlukan ajukan baru).

## Acceptance Criteria
- Tidak ada kode aplikasi yang dapat menulis `status = 'revision_needed'`.
- `rejectDocument()` secara atomik memindahkan dokumen ke `rejected`, mengirim notifikasi ke pemohon & pembuat dokumen, dan mengembalikan `permintaan_dosen` tertaut ke `baru`.
- `uploadStaffRevision()` tetap berfungsi selama status `checking_staff`.
