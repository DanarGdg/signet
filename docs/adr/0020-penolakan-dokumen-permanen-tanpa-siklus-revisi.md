---
status: accepted
---

# Penolakan Dokumen Permanen Tanpa Siklus Revisi

Menetapkan bahwa setiap **Penolakan Dokumen** oleh **Staff TU** (`Diperiksa TU`), **Verifikator** (`ACC`), maupun **Penandatangan** (`Tanda Tangan`) pada seluruh jalur pengajuan—termasuk **Pengajuan Langsung ke Dosen**—selalu bersifat permanen dan final (`rejected`) tanpa opsi **Minta Revisi** (`revision_needed`). Keputusan ini menggantikan [ADR-0011](0011-revisi-berkas-dari-pejabat-awal-melalui-staff-tu.md) dan merevisi [ADR-0006](0006-siklus-revisi-penolakan-dan-versi-berkas.md) dengan tetap mempertahankan manajemen **Versi Berkas** *append-only* untuk perbaikan internal **Staff TU** selama tahap pemeriksaan awal (`checking_staff`).

## Context

Sebelumnya ([ADR-0006](0006-siklus-revisi-penolakan-dan-versi-berkas.md) dan [ADR-0011](0011-revisi-berkas-dari-pejabat-awal-melalui-staff-tu.md)), modal tombol **Tolak** pada **Staff TU** maupun **Dosen** tahap awal menyediakan pilihan ganda dengan default **Minta Revisi** (`revision_needed`) alih-alih **Tolak Permanen** (`rejected`). Akibatnya, alur penolakan terpecah ke banyak cabang asal revisi (`revision_from_staff` vs `revision_from_approver`), membuka celah deadlock pada jalur **Pengajuan Langsung ke Dosen**, dan membuat dokumen yang ditolak tidak langsung selesai secara permanen.

## Decision

1. **Penolakan Tunggal Bersifat Permanen (`rejected`) di Seluruh Tahap**:
   Aksi **Tolak** pada **Diperiksa TU** (`checking_staff`), **ACC** (`in_verification`), **Tanda Tangan** (`waiting_signature`), dan **Pengajuan Langsung ke Dosen** (`langsung_dosen`) selalu memanggil `DocumentWorkflow::rejectDocument()` dan mengunci status dokumen menjadi `rejected` (label UI: `Ditolak`). Seluruh jalur `Minta Revisi` (`revision_needed`), unggah ulang revisi **Mahasiswa**, dan pengembalian revisi pejabat ke **Staff TU** dihapus. Pemohon yang ingin memperbaiki berkas membuat pengajuan baru.
2. **Perbaikan Internal Staff TU Selama `checking_staff` Tetap Dipertahankan**:
   **Staff TU** tetap dapat mengunggah perbaikan berkas secara *in-place* (`uploadStaffRevision`) dan menyesuaikan **Tahapan Persetujuan Dokumen** selama dokumen masih aktif pada status `checking_staff` sebelum menekan **Teruskan**. Riwayat **Versi Berkas** tetap tersimpan secara *append-only* pada `document_versions`.
3. **Sinkronisasi Tiket Permintaan Dosen Saat Dokumen Ditolak Permanen**:
   Apabila dokumen resmi yang tertaut pada **Tiket Permintaan Dosen** (`permintaan_dosen`) berstatus `diproses` mengalami **Penolakan Dokumen** (`rejected`), status tiket otomatis dikembalikan ke `baru` dengan `related_document_id = NULL` (konsisten dengan **Penarikan Dokumen**). Dengan demikian **Staff TU** dapat langsung menerbitkan pengajuan pengganti bila penolakan disebabkan kesalahan administratif draf, atau menutup tiket (`ditolak`) bila substansi permohonan tidak disetujui pejabat.
4. **Notifikasi Ganda & Integritas Tahapan Persetujuan dan Audit**:
   - `DocumentWorkflow::rejectDocument()` mengirim **Notifikasi** ke **Subjek Pemohon** (`applicant_user_id`) sekaligus **Pembuat Dokumen** (`created_by`) apabila berbeda (misalnya **Staff TU** yang mengajukan atas nama **Mahasiswa**/**Dosen**), tanpa menduplikasi penerima.
   - Hanya tahapan yang melakukan penolakan (`step_order`) yang ditandai `rejected` pada `document_approval_steps`; tahapan tersisa yang belum tersentuh tetap berstatus `pending` di basis data (dan ditampilkan sebagai `Dihentikan` pada antarmuka) agar **Riwayat Dosen** tidak keliru mencatat pejabat lanjutan sebagai pihak penolak.
   - Jejak persetujuan atau tanda tangan tahap sebelumnya (bila ada) tetap dipertahankan secara *immutable* tanpa penerbitan **Nomor Surat Resmi**.
5. **Pembersihan Status `revision_needed` pada Basis Data & Antarmuka**:
   - Baris dokumen eksisting berstatus `revision_needed` dimigrasikan ke `rejected`, lalu `'revision_needed'` dihapus dari `CHECK` constraint `documents.status`. Catatan historis pada `audit_logs` tetap *immutable*.
   - Menu/tab **`Perlu Revisi`** pada **Mahasiswa (`Dokumen Saya`)** dan **Staff TU (`Pengajuan Saya`)** diubah menjadi **`Ditolak`** (read-only tanpa unggah ulang), sedangkan dokumen `rejected` tetap masuk ke **Buku Besar Arsip** (`Dibatalkan`) sesuai [ADR-0008](0008-arsip-transaksional-audit-dan-notifikasi.md).

## Considered Options

- **Mempertahankan opsi `Minta Revisi` secara terpisah dan hanya mengubah default tombol Tolak**: Ditolak karena tetap mempertahankan kompleksitas status `revision_needed`, dua asal revisi, serta jalur unggah ulang pada dokumen ditolak.
- **Menutup otomatis Tiket Permintaan Dosen menjadi `ditolak` saat dokumen resminya ditolak**: Ditolak karena memaksa **Dosen** mengulang pembuatan tiket beserta lampirannya apabila penolakan pejabat hanya disebabkan kesalahan format/ketik oleh **Staff TU**, dan menyamakan penolakan pejabat dengan penolakan oleh Staff TU atas substansi tiket.

## Consequences

- **Positif**:
  - Model status dokumen jauh lebih sederhana dan prediktif: setiap penolakan selalu langsung terminal (`ditolak = permanen = selesai`), dilindungi trigger `trg_documents_terminal_status_immutable`.
  - Menghilangkan deadlock pada **Pengajuan Langsung ke Dosen** dan inkonsistensi asal revisi di antrean **Staff TU** maupun **Riwayat Dosen**.
  - **Staff TU** selalu menerima notifikasi saat pengajuan atas nama ditolak pejabat, dan **Tiket Permintaan Dosen** tidak pernah menggantung di status `diproses`.
- **Konsekuensi / Mitigasi**:
  - Pengajuan yang ditolak tidak mempertahankan **Kode Pengajuan** lama; pemohon diarahkan membuat pengajuan baru dari tombol **Ajukan Baru**.
  - Seluruh pengujian lama yang memverifikasi siklus `revision_needed` perlu diperbarui untuk memverifikasi perilaku penolakan permanen dan penolakan endpoint revisi.
