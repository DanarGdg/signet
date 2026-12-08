Status: resolved

# 03 — Pembaruan Controller, Rute, dan Antarmuka (Staff TU, Dosen, Mahasiswa, Verifikasi)

## Scope
- **Staff TU**:
  - `app/Controllers/Staff/DocumentActionController.php`: `reject()` selalu memanggil `DocumentWorkflow::rejectDocument()` (abaikan/tolak `reject_type = revision_needed`); `resolveStaffMutationDenialReason()` hanya mengizinkan mutasi pada `checking_staff` (dan `changeRoute` sesuai aturan `in_progress`).
  - `app/Views/staff/document-queue/modals/reject-modal.php`: hapus radio `Minta Revisi` vs `Tolak Permanen`; tampilkan peringatan tegas bahwa penolakan bersifat permanen dan final.
  - `app/Views/staff/document-queue/detail.php`, `app/Views/components/data-table.php`, `public/js/staff-queue.js`, `public/js/types/document-queue.d.ts`: hapus cabang `isRevisionFromApprover`, sub-badge revisi, dan tombol `Kembalikan ke Mahasiswa`; pertahankan `Unggah Perbaikan` hanya saat `checking_staff`.
  - `app/Controllers/Staff/PengajuanSayaController.php` & `app/Views/staff/pengajuan-saya/*`: ubah tab/label `Perlu Revisi` -> `Ditolak` (route alias tetap aman), hapus endpoint & UI unggah ulang revisi pada dokumen ditolak.
- **Dosen**:
  - `app/Controllers/Dosen/ActionController.php`: hapus `'revision'` dari `$allowedActions` untuk `tanda_tangan`, `acc`, dan `dari_mahasiswa`; tolak eksplisit bila ada request `action=revision` (HTTP 422).
  - `app/Views/dosen/perlu-tindakan/detail.php` & `public/js/dosen-perlu-tindakan-detail.js`: hapus pilihan radio `Minta Revisi`; modal `Tolak` langsung mengirim `action=reject` dengan peringatan permanen.
- **Mahasiswa**:
  - `app/Controllers/Mahasiswa/MyDocumentController.php` & `config/routes.php`: ubah halaman & menu `Perlu Revisi` -> `Ditolak` (dengan kompatibilitas route bila perlu), hapus endpoint `reupload` (atau tolak tegas HTTP 410/422) dan hapus modal unggah ulang.
  - `app/Views/components/sidebar.php`: ubah label menu `Perlu Revisi` -> `Ditolak`.
  - `app/Views/mahasiswa/my-documents/revision.php`, `detail.php`, hapus `partials/modal-reupload.php`.
  - `app/Views/mahasiswa/dashboard/index.php`: perbaiki `match($status)` agar `rejected` -> `Ditolak` dan `withdrawn` -> `Ditarik` (tidak lagi jatuh ke `Diperiksa TU`).
- **Komponen & Verifikasi Publik**:
  - `app/Views/components/status-badge.php`, `app/Views/components/stepper.php`, `app/Controllers/VerificationController.php`, `app/Views/mahasiswa/verification/index.php`: bersihkan referensi `revision_needed`.

## Acceptance Criteria
- Seluruh modal **Tolak** (Staff TU, ACC, Tanda Tangan, Dari Mahasiswa) langsung melakukan penolakan permanen tanpa opsi revisi.
- Tidak ada tombol/modal unggah ulang pada dokumen ditolak di sisi Mahasiswa maupun Staff TU.
- Beranda Mahasiswa dan filter Ditolak Mahasiswa (`Oleh Pemeriksa` vs `Oleh Pejabat`) tampil akurat.
