---
status: accepted
---

# Pengalihan Dokumen Pengajuan Langsung ke Dosen Menuju Antrean Staff TU

Menetapkan mekanisme **Pengalihan ke Staff TU** untuk dokumen **Pengajuan Langsung ke Dosen** agar tetap mempertahankan **Jenis Dokumen** aslinya, masuk ke antrean pemeriksaan **Staff TU** unit akademik pemohon dengan cakupan setara `prodi`, menyegarkan **Tahapan Persetujuan Dokumen**, serta mengirim **Notifikasi** kepada pemohon dan **Staff TU** terkait.

## Context

Saat **Dosen** menilai bahwa berkas dari jalur **Pengajuan Langsung ke Dosen** memerlukan pengesahan resmi pejabat atau cap institusi, fitur **Alihkan ke TU** sebelumnya hanya mengubah `route_type` menjadi `pejabat`, `status` menjadi `checking_staff`, serta menempelkan catatan di `documents.notes`. Namun:

1. `document_types.review_scope` milik jenis `langsung_dosen` tetap bernilai `'dosen'`, sehingga filter kewenangan antrean **Staff TU** (`staffScopePredicate`) menolak dokumen tersebut dan membuatnya tidak muncul di `/staff/queue/needs-review` baik untuk **Staff TU Program Studi** maupun **Staff TU Jurusan**.
2. Tidak ada langkah `staff_tu` (`step_order = 0`) yang disisipkan pada **Tahapan Persetujuan Dokumen**, sementara langkah awal `Dosen Tujuan` masih tersisa sebagai `pending`, sehingga alur di halaman detail **Mahasiswa** tidak menampilkan langkah pemeriksaan TU secara informatif.
3. Pemohon tidak menerima **Notifikasi** pengalihan dan halaman detail **Mahasiswa** tidak menampilkan status/alasan pengalihan, sedangkan **Notifikasi** ke **Staff TU** dikirim secara acak (`LIMIT 3`) alih-alih mengikuti unit akademik pemohon.

## Decision

1. **Pertahankan `document_type_id` Asli dengan Cakupan Antrean `prodi` untuk Dokumen Pengalihan**:
   Jenis dokumen asli tetap dipertahankan agar identitas pengajuan tidak berubah. Predikat kewenangan **Staff TU** (`staffScopePredicate`) dan penerima **Notifikasi** memperlakukan dokumen berstatus `checking_staff` dengan `route_type = 'pejabat'` dan jenis ber-`review_scope = 'dosen'` sebagai dokumen berlingkup `prodi` berdasarkan unit akademik pemohon, sehingga tampil pada **Staff TU Program Studi** terkait serta **Staff TU Jurusan** induknya, dan tetap terisolasi dari unit lain.
2. **Pembaruan Tahapan Persetujuan Saat Pengalihan**:
   Saat **Pengalihan ke Staff TU** dijalankan, langkah lama non-`staff_tu` (`Dosen Tujuan`) dihapus dan disisipkan langkah aktif `staff_tu` (`step_order = 0`, `status = 'pending'`). Sebelum meneruskan dokumen hasil pengalihan ke tahap pejabat, **Staff TU** wajib menetapkan alur verifikator/penandatangan baru melalui **Ubah Alur**.
3. **Notifikasi dan Transparansi ke Mahasiswa**:
   Sistem mengirim **Notifikasi** pengalihan kepada **Subjek Pemohon** / **Pembuat Dokumen** beserta nama **Dosen** dan alasannya, serta menampilkan badge `Dialihkan ke TU`, banner alasan pengalihan, dan posisi aktif `Staf TU` pada halaman detail **Mahasiswa**.
4. **Penghapusan Checkbox Tanpa Efek (`declaration_no_stamp`)**:
   Menghapus checkbox deklarasi *"Dokumen ini tidak memerlukan tanda tangan pejabat atau cap institusi."* pada formulir pengajuan **Mahasiswa** karena tidak diproses oleh logika sistem dan bertentangan dengan kemungkinan **Pengalihan ke Staff TU**.

## Considered Options

- **Alternatif yang ditolak — Mengubah `document_type_id` dokumen ke jenis dokumen pejabat lain saat pengalihan**: Ditolak karena menghilangkan informasi jenis pengajuan asli yang dipilih pemohon dan mengasumsikan jenis tujuan yang belum tentu sesuai sebelum diperiksa oleh **Staff TU**.

## Consequences

- **Positif**:
  - Dokumen hasil pengalihan muncul tepat sasaran di antrean **Staff TU Program Studi** terkait dan **Staff TU Jurusan** induknya.
  - **Mahasiswa** mendapat kejelasan status melalui **Notifikasi**, badge, banner alasan pengalihan, dan timeline **Diperiksa TU**.
  - **Staff TU** dicegah meneruskan kembali dokumen secara tidak sengaja ke dosen pengalih sebelum menyusun alur pejabat yang tepat.
- **Konsekuensi / Mitigasi**:
  - Karena skema `document_approval_steps.status` hanya mengizinkan `pending`, `approved`, dan `rejected`, langkah `Dosen Tujuan` lama dihapus saat pengalihan dan jejak pengalihan dibaca dari `audit_logs` (`FORWARD_DOCUMENT`) serta `documents.notes`.
  - Validasi `forwardByStaff()` harus menolak penerusan apabila belum ada langkah persetujuan (`step_order >= 1`) yang ditetapkan.
