# Spec: Penolakan Dokumen Permanen Tanpa Siklus Revisi (`ditolak = permanen = selesai`)

- **ADR**: [ADR-0020](../../docs/adr/0020-penolakan-dokumen-permanen-tanpa-siklus-revisi.md) (menggantikan [ADR-0011](../../docs/adr/0011-revisi-berkas-dari-pejabat-awal-melalui-staff-tu.md) & merevisi [ADR-0006](../../docs/adr/0006-siklus-revisi-penolakan-dan-versi-berkas.md))
- **Glossary**: [GLOSSARY.md](../../GLOSSARY.md)

## Ringkasan Keputusan

1. **Penolakan Dokumen selalu permanen (`rejected`)** pada seluruh tahap: **Diperiksa TU** (`checking_staff`), **ACC** (`in_verification`), **Tanda Tangan** (`waiting_signature`), dan **Pengajuan Langsung ke Dosen** (`langsung_dosen`).
2. **Hapus total alur Minta Revisi (`revision_needed`)**: tidak ada lagi pengembalian berkas dari pejabat ke **Staff TU** maupun dari **Staff TU** ke **Pembuat Dokumen** untuk unggah ulang. Pemohon yang ingin mengulang membuat pengajuan baru.
3. **Status & label tetap `rejected` / `Ditolak`**, bersifat terminal/selesai (keluar dari antrean aktif, tampil di Riwayat & **Buku Besar Arsip**, seluruh mutasi terkunci di aplikasi maupun trigger `trg_documents_terminal_status_immutable`).
4. **Perbaikan internal Staff TU tetap dipertahankan** selama dokumen masih aktif di tahap `checking_staff` (`uploadStaffRevision` + `customizeApprovalRoute`, append-only pada `document_versions`).
5. **Sinkronisasi Tiket Permintaan Dosen**: saat dokumen resmi yang tertaut pada **Tiket Permintaan Dosen** berstatus `diproses` ditolak permanen (`rejected`), tiket otomatis dikembalikan ke status `baru` (`related_document_id = NULL`).
6. **Notifikasi & integritas langkah persetujuan**:
   - `DocumentWorkflow::rejectDocument()` mengirim **Notifikasi** ke **Subjek Pemohon** (`applicant_user_id`) sekaligus **Pembuat Dokumen** (`created_by`) apabila berbeda (tanpa duplikasi).
   - Hanya langkah yang menolak (`step_order`) yang berubah menjadi `rejected`; langkah tersisa `K+1..N` tetap `pending` di DB (tampil `Dihentikan` di UI) agar **Riwayat Dosen** akurat. Jejak persetujuan/tanda tangan sebelumnya tetap tersimpan secara *immutable*.
7. **Database & migrasi bersih**: migrasikan baris lama berstatus `revision_needed` menjadi `rejected` dan hapus `'revision_needed'` dari `CHECK` constraint `documents.status` (`schema.sql`, `migration_permanent_reject_only.sql`, dan seluruh file seed). Catatan historis pada `audit_logs` tetap *immutable*.
8. **Antarmuka & perbaikan bug terkait**:
   - Menu/tab **`Perlu Revisi`** pada **Mahasiswa (`Dokumen Saya`)** dan **Staff TU (`Pengajuan Saya`)** diubah menjadi **`Ditolak`**, tanpa tombol/modal unggah ulang (tampilkan alasan penolakan + tombol **Ajukan Baru**).
   - Perbaiki bug badge `rejected`/`withdrawn` di **Beranda Mahasiswa** yang sebelumnya jatuh ke `Diperiksa TU`.
   - Perbaiki filter **`Oleh Pemeriksa`** vs **`Oleh Pejabat`** pada halaman Ditolak Mahasiswa agar penolakan oleh **Dosen** tahap 1 masuk ke **`Oleh Pejabat`**.

## Rencana Issue Implementasi

- [01-skema-database-dan-migrasi.md](./issues/01-skema-database-dan-migrasi.md)
- [02-workflow-dan-model.md](./issues/02-workflow-dan-model.md)
- [03-controller-rute-dan-antarmuka.md](./issues/03-controller-rute-dan-antarmuka.md)
- [04-pembaruan-dan-eksekusi-pengujian.md](./issues/04-pembaruan-dan-eksekusi-pengujian.md)
