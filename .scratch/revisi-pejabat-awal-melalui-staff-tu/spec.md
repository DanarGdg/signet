# Spec: Pemisahan Minta Revisi vs Tolak Permanen Dosen dan Penanganan Revisi Melalui Staff TU

Status: ready-for-agent

## Problem Statement

Dalam alur pengajuan surat resmi pejabat saat ini, terdapat kesenjangan serius antara antarmuka pengguna, logika transisi status, dan aturan bisnis penanganan kesalahan:

1. **Dosen Hanya Memiliki Aksi Tolak Permanen di Antarmuka:**
   - Pada halaman detail tindakan **Dosen** (`/dosen/perlu-tindakan/...`), hanya tersedia satu tombol **Tolak** yang langsung mengeksekusi penolakan permanen (`rejected`). Meskipun layanan backend memiliki jalur permintaan revisi, pejabat awal tidak memiliki cara untuk mengembalikan dokumen agar diperbaiki tanpa mematikan pengajuan secara permanen.
   - Akibatnya, ketika **Staff TU** lupa memperbarui berkas atau menyesuaikan alur sebelum meneruskan dokumen ke pejabat pertama, pejabat pertama terpaksa menolak pengajuan secara permanen dan **Pembuat Dokumen** (**Mahasiswa**) harus mengulang pengajuan dari awal.

2. **Staff TU Tidak Dapat Memperbaiki Dokumen yang Diminta Revisi oleh Dosen:**
   - Layanan unggah perbaikan berkas **Staff TU**, kustomisasi alur persetujuan, dan penerusan dokumen hanya diizinkan pada status `submitted` / `checking_staff`.
   - Pada antrean **Staff TU**, dokumen berstatus `revision_needed` masuk ke tab **Ditolak**, namun halaman detailnya menyembunyikan seluruh kontrol perbaikan (**Unggah Perbaikan**, **Ubah Alur**, **Checklist Verifikasi**, **Teruskan**, dan aksi pengembalian ke **Mahasiswa**).

3. **Risiko Konflik Revisi dan Kekacauan Langkah Persetujuan:**
   - Saat ini, setiap dokumen berstatus `revision_needed` otomatis membuka tombol **Unggah Ulang** di halaman **Perlu Revisi** **Mahasiswa** (`/my-documents/revision`), sehingga berpotensi memicu konflik unggahan antara **Mahasiswa** dan **Staff TU** jika revisi sebenarnya berasal dari **Dosen** untuk ditangani **Staff TU**.
   - Selain itu, belum ada pembatasan tegas antara pejabat awal (sebelum ada persetujuan dosen) dengan pejabat berikutnya yang seharusnya tidak lagi memicu revisi berkas.

## Solution

Menyelaraskan alur **Revisi Dokumen** dan **Penolakan Dokumen** lintas peran (**Dosen**, **Staff TU**, dan **Mahasiswa**) sesuai [ADR-0006](docs/adr/0006-siklus-revisi-penolakan-dan-versi-berkas.md), [ADR-0011](docs/adr/0011-revisi-berkas-dari-pejabat-awal-melalui-staff-tu.md), dan [GLOSSARY.md](GLOSSARY.md):

1. **Pemisahan Keputusan Minta Revisi vs Tolak Permanen di Sisi Dosen:**
   - Pejabat **Dosen** pertama setelah **Staff TU** (selama belum ada **Tahapan Persetujuan Dokumen** oleh **Dosen** sebelumnya yang berstatus `approved`) dapat memilih antara **Minta Revisi** (`revision_needed`, non-terminal) dan **Tolak Permanen** (`rejected`, terminal).
   - Begitu minimal satu pejabat **Dosen** telah menyetujui (`ACC`) atau menandatangani dokumen, pejabat berikutnya hanya memiliki opsi **Tolak Permanen** (`rejected`).

2. **Penanganan Revisi dari Dosen Melalui Tab `Ditolak` Staff TU:**
   - Ketika pejabat awal memilih **Minta Revisi**, status dokumen berubah menjadi `revision_needed` dan muncul di tab **Ditolak** pada antrean **Staff TU** (`/staff/queue/rejected`) dengan banner alasan/catatan revisi dari pejabat.
   - Pada detail dokumen `revision_needed` yang berasal dari **Dosen**, **Staff TU** dapat langsung melakukan **Unggah Perbaikan** (**Versi Berkas** baru), **Ubah Alur**, mencentang **Checklist Verifikasi**, dan klik **Teruskan** untuk mengirim ulang dokumen ke pejabat (me-reset langkah yang sebelumnya ditolak menjadi `pending` dan membersihkan alasan penolakan), **atau** memilih **Kembalikan ke Mahasiswa** jika perbaikan isi memang harus dilakukan oleh pemohon.

3. **Penguncian Unggah Ulang Mahasiswa Selama Revisi Ditangani Staff TU:**
   - Selama dokumen berstatus `revision_needed` masih berasal dari permintaan revisi **Dosen** (ditangani oleh **Staff TU**), tombol **Unggah Ulang** di sisi **Mahasiswa** (`/my-documents/revision`) ditahan dengan keterangan bahwa revisi sedang ditangani oleh **Staff TU** (dan endpoint unggah ulang **Mahasiswa** menolak permintaan).
   - Tombol dan hak **Unggah Ulang** bagi **Mahasiswa** baru aktif apabila **Staff TU** mengembalikan dokumen kepada **Mahasiswa** melalui aksi **Kembalikan ke Mahasiswa** / **Tolak**.
   - Dokumen dengan status terminal `rejected` (**Tolak Permanen**) tetap terkunci permanen dan tidak dapat direvisi maupun dihidupkan kembali lewat antarmuka.

## User Stories

1. As a **Dosen** acting as the first approver after **Staff TU** (either **Verifikator** `ACC` or **Penandatangan** `Tanda Tangan`, with no prior lecturer step approved), I want to choose between **Minta Revisi** and **Tolak Permanen** when rejecting a document, so that fixable mistakes in the draft or routing do not permanently destroy a valid submission.
2. As a **Dosen** on the document detail page (`/dosen/perlu-tindakan/...`), I want a clear distinction in the rejection workflow between **Minta Revisi** (returns to **Staff TU**) and **Tolak Permanen** (permanently halts the submission), so that I never accidentally terminate a document when I only intend to request a correction.
3. As a **Dosen** acting after at least one earlier **Dosen** has already approved (`ACC`) or signed (`Tanda Tangan`) a document, I want only the **Tolak Permanen** option to be available (without **Minta Revisi**), so that previously granted approvals or signatures are never invalidated mid-flow.
4. As a **Dosen** requesting a revision at step 1, I want to pick a quick-reason chip or enter mandatory revision instructions before submitting **Minta Revisi**, so that **Staff TU** knows precisely what to fix.
5. As a **Staff TU**, I want documents returned via **Minta Revisi** by the first **Dosen** to appear in my **Ditolak** queue tab (`/staff/queue/rejected`) with status `revision_needed` and a clear indicator showing it came from a lecturer's revision request, so that I can track and resolve returned documents alongside my queue workflow.
6. As a **Staff TU** viewing the detail page of a `revision_needed` document returned by a **Dosen**, I want to see the lecturer's revision reason banner at the top of the page, so that I immediately understand why the document was returned.
7. As a **Staff TU** resolving a `revision_needed` document returned by a **Dosen**, I want access to **Unduh Dokumen**, **Unggah Perbaikan** (creating an append-only new **Versi Berkas**), **Ubah Alur**, **Checklist Verifikasi**, and **Teruskan**, so that I can fix the file or approval route myself and resubmit directly to the lecturer queue without bothering the student.
8. As a **Staff TU**, when I forward a `revision_needed` document back to the **Dosen** after fixing it, I want the previously rejected approval step to reset to `pending`, the rejection reason banner to clear, and the document to resume at step 1 of the lecturer chain, so that the lecturer can review and approve/sign the updated submission cleanly.
9. As a **Staff TU** viewing a `revision_needed` document returned by a **Dosen**, when I realize the mistake is in the student's submitted data rather than TU formatting or routing, I want a **Kembalikan ke Mahasiswa** action, so that I can hand revision responsibility over to the **Mahasiswa**.
10. As a **Staff TU** viewing a document with terminal status `rejected` (**Tolak Permanen**), I want all edit, re-route, upload-revision, and forward controls to remain hidden and blocked, so that permanent rejections cannot be reopened or bypassed.
11. As a **Staff TU** viewing a `revision_needed` document that I already returned to the **Mahasiswa**, I want the queue detail page to remain read-only while waiting for the student's re-upload, so that I do not accidentally forward an unrevised student draft.
12. As a **Mahasiswa**, when the first **Dosen** sends my document back via **Minta Revisi** (`revision_needed` held by **Staff TU**), I want the **Perlu Revisi** page (`/my-documents/revision`) to show that the revision is currently being handled by **Staff TU** and keep the **Unggah Ulang** button disabled, so that I do not upload a conflicting file while **Staff TU** is fixing it.
13. As a **Mahasiswa**, when **Staff TU** returns the document to me via **Kembalikan ke Mahasiswa** (or rejects it directly during initial TU review), I want to receive a **Notifikasi** and have the **Unggah Ulang** button active on `/my-documents/revision`, so that I can upload a corrected **Versi Berkas** and send it back for TU review.
14. As a **Mahasiswa**, when a **Dosen** executes **Tolak Permanen** (`rejected`), I want my document detail and revision views to prevent any re-upload and clearly state that the submission was permanently rejected, so that the terminal state is respected.
15. As a **Staff TU** or **Master Admin** reviewing **Log Audit** and **Log Alur**, I want **Minta Revisi** by **Dosen**, **Unggah Perbaikan** by **Staff TU**, **Ubah Alur** on a revised document, **Teruskan** after revision, and **Kembalikan ke Mahasiswa** to each be recorded cleanly in **Log Audit** and **Notifikasi**, so that the full revision lifecycle remains traceable.

## Implementation Decisions

- **Pemisahan Kewenangan dan Validasi Aksi di Sisi Dosen (`ActionController`, `DosenDashboard`, `DocumentWorkflow`):**
  - Menambahkan penentuan kelayakan **Minta Revisi** pada data detail tindakan **Dosen**: suatu langkah diizinkan meminta revisi **hanya jika** dokumen belum berada dalam status terminal/revisi dan tidak ada baris **Tahapan Persetujuan Dokumen** berjenis non-`staff_tu` yang berstatus `approved` (yaitu pejabat **Dosen** pertama yang menangani dokumen setelah **Staff TU**, baik bertipe `verify`/`ACC` maupun `sign`/`Tanda Tangan`).
  - Jika sudah ada minimal satu langkah **Dosen** berstatus `approved`, endpoint aksi **Dosen** wajib menolak `action = 'revision'` (HTTP 422 / pesan error) dan UI modal penolakan **Dosen** hanya menampilkan opsi **Tolak Permanen** (`action = 'reject'`).
  - Jika kelayakan **Minta Revisi** terpenuhi, antarmuka modal penolakan **Dosen** menyediakan pilihan eksplisit antara **Minta Revisi** (`action = 'revision'`) dan **Tolak Permanen** (`action = 'reject'`). Pilihan **Minta Revisi** memanggil `DocumentWorkflow::requestRevisionByApprover()`.

- **Penentuan Asal Status `revision_needed` Tanpa Perubahan Skema Database (`DocumentWorkflow`, `Document`, `Submission`):**
  - Karena `returnForRevisionByStaff()` menandai langkah `role_type = 'staff_tu'` sebagai `rejected` sedangkan `requestRevisionByApprover()` menandai langkah `step_order >= 1` (non-`staff_tu`) sebagai `rejected`, sistem membedakan asal `revision_needed` secara deterministik:
    - **`revision_from_approver`** (ditangani **Staff TU**): `documents.status = 'revision_needed'` dan terdapat langkah non-`staff_tu` berstatus `rejected` (serta langkah `staff_tu` tidak berstatus `rejected`).
    - **`revision_from_staff`** (ditangani **Mahasiswa**): `documents.status = 'revision_needed'` dan langkah `staff_tu` berstatus `rejected` (atau belum ada langkah non-`staff_tu` yang ditolak).
  - Tidak ada perubahan skema tabel (`schema.sql`) yang diperlukan.

- **Alur `requestRevisionByApprover()` dan Notifikasi ke Staff TU (`DocumentWorkflow`):**
  - Memperluas `DocumentWorkflow::requestRevisionByApprover()` agar:
    - Memvalidasi bahwa dokumen dalam status aktif (`in_verification` atau `waiting_signature`), langkah target milik `approverUserId` masih `pending`, dan belum ada langkah non-`staff_tu` berstatus `approved`.
    - Menandai langkah terkait sebagai `rejected` dengan `rejection_reason` dan `action_at = NOW()`, serta mengubah `documents.status = 'revision_needed'` dan `documents.rejection_reason = :reason`.
    - Mengirim **Notifikasi** kepada seluruh **Staff TU** yang berwenang atas lingkup dokumen tersebut (menggunakan resolusi penerima staf berdasarkan jenis dokumen dan unit pemohon) serta **Notifikasi** informatif kepada **Pembuat Dokumen** bahwa dokumen dikembalikan ke **Staff TU** untuk perbaikan.
    - Mencatat entri **Log Audit** (`REQUEST_REVISION`).

- **Pembukaan Kontrol Perbaikan Staff TU pada `revision_from_approver` (`DocumentWorkflow`, `Document`, `DocumentActionController`, `DocumentQueueController`, dan View Antrean Staff TU):**
  - Antrean **Staff TU** tab **Ditolak** (`/staff/queue/rejected`) tetap menampilkan status `rejected` dan `revision_needed` (sesuai Q5), dengan pembeda label/indikator visual antara *Perlu Perbaikan (dari Pejabat)*, *Menunggu Revisi Mahasiswa*, dan *Ditolak Permanen*.
  - `DocumentWorkflow::uploadStaffRevision()` diperluas agar menerima status `revision_needed` **khusus ketika** dokumen berada pada kondisi `revision_from_approver`.
  - `Document::customizeApprovalRoute()` diperluas agar saat **Staff TU** mengubah alur pada dokumen `revision_from_approver`, langkah non-`staff_tu` sebelumnya yang berstatus `pending` maupun `rejected` dibersihkan dan digantikan oleh **Tahapan Persetujuan Dokumen** baru berstatus `pending` (tetap mempertahankan jejak perubahan alur di **Log Audit**).
  - `DocumentWorkflow::forwardByStaff()` diperluas agar menerima dokumen `revision_from_approver`:
    - Mereset semua langkah non-`staff_tu` yang sebelumnya `rejected` menjadi `pending` (serta mengosongkan `rejection_reason` dan `action_at`),
    - Mengosongkan `documents.rejection_reason = NULL`, menetapkan `current_step = 1`, dan memindahkan status ke `in_verification` atau `waiting_signature` sesuai langkah pertama,
    - Mengirim **Notifikasi** dokumen masuk ke pejabat langkah 1 dan mencatat **Log Audit**.
  - `DocumentWorkflow::returnForRevisionByStaff()` diperluas agar dapat dipanggil juga dari kondisi `revision_from_approver` (**Kembalikan ke Mahasiswa**):
    - Mengembalikan langkah non-`staff_tu` yang berstatus `rejected` menjadi `pending` (atau membersihkan status penolakan dosen), menandai langkah `staff_tu` sebagai `rejected`, menjaga `documents.status = 'revision_needed'` dengan alasan baru untuk **Mahasiswa**, serta mengirim **Notifikasi** *Permintaan Revisi Dokumen* ke **Mahasiswa**.
  - Halaman detail antrean **Staff TU** menampilkan banner catatan revisi **Dosen**, **Checklist Verifikasi**, **Unggah Perbaikan**, **Ubah Alur**, **Teruskan**, dan **Kembalikan ke Mahasiswa** ketika `revision_from_approver` aktif, dan tetap menyembunyikan kontrol perbaikan untuk `revision_from_staff` maupun `rejected` permanen.

- **Penguncian Unggah Ulang Mahasiswa Saat Ditangani Staff TU (`Document`, `MyDocumentController`, dan View Mahasiswa):**
  - Query daftar **Perlu Revisi** **Mahasiswa** menyertakan penanda apakah `revision_needed` berasal dari **Dosen** (`revision_from_approver`) atau dari **Staff TU** (`revision_from_staff`), serta menjaga agar dokumen `rejected` permanen tidak menampilkan tombol **Unggah Ulang** (atau memisahkannya dengan jelas dari aksi revisi).
  - `MyDocumentController::reupload()` dan `DocumentWorkflow::submitRevision()` menolak unggah ulang dari **Mahasiswa** apabila dokumen berstatus `rejected` **atau** berstatus `revision_needed` dalam kondisi `revision_from_approver` (masih ditangani **Staff TU**).
  - Halaman `/my-documents/revision` dan detail dokumen **Mahasiswa** menonaktifkan tombol **Unggah Ulang** ketika `revision_from_approver` aktif dan menampilkan keterangan *"Sedang diperbaiki/ditinjau oleh Staff TU"*.

## Testing Decisions

Pengujian berfokus pada perilaku eksternal yang dapat diamati (transisi status dokumen & langkah persetujuan di database nyata, hasil HTTP/JSON endpoint controller, **Notifikasi**, **Log Audit**, dan markup HTML yang dirender) tanpa mengikatkan assertion pada detail struktur internal CSS atau helper privat.

- **Proposed Test Seams (Highest Practical Seams):**
  1. **Workflow State Machine & Database Integration Seam (`DocumentWorkflow` + `Document` + `signet_v2`):**
     - Menguji siklus lengkap: pengajuan **Mahasiswa** → `forwardByStaff` → pejabat langkah 1 memanggil `requestRevisionByApprover` → dokumen berstatus `revision_needed` dengan asal `revision_from_approver`, notifikasi masuk ke **Staff TU**, `submitRevision` oleh **Mahasiswa** ditolak.
     - Menguji jalur penyelesaian oleh **Staff TU**: `uploadStaffRevision` (`v2`) + `customizeApprovalRoute` + `forwardByStaff` pada dokumen `revision_from_approver` → `rejection_reason` terhapus, langkah yang ditolak kembali `pending`, dokumen kembali ke antrean **Dosen** dan berhasil disahkan hingga `signed`.
     - Menguji jalur eskalasi ke pemohon: `returnForRevisionByStaff` pada dokumen `revision_from_approver` → kepemilikan revisi berpindah ke **Mahasiswa** (`revision_from_staff`), lalu `submitRevision` (`v2`) oleh **Mahasiswa** berhasil dan kembali ke `checking_staff`.
     - Menguji batas pejabat berikutnya: setelah langkah 1 (`ACC` maupun `Sign`) berstatus `approved`, `requestRevisionByApprover` di langkah ke-2 ditolak dengan exception, sedangkan `rejectDocument` mengubah status menjadi `rejected` permanen dan `uploadStaffRevision`, `forwardByStaff`, serta `submitRevision` semuanya ditolak.
  2. **Controller & Rendered View Contract Seam (`ActionController`, `DocumentActionController`, `DocumentQueueController`, `MyDocumentController`):**
     - **Dosen:** merender detail tindakan untuk langkah 1 (belum ada step `approved`) memverifikasi munculnya opsi **Minta Revisi** dan **Tolak Permanen**; merender detail tindakan langkah 2+ (sudah ada step `approved`) memverifikasi tidak adanya opsi **Minta Revisi**; mengirim `action=revision` pada langkah 2+ ditolak HTTP 422/error.
     - **Staff TU:** memverifikasi dokumen `revision_from_approver` muncul di `getStaffQueue(..., 'rejected')` dan halaman detailnya menampilkan banner catatan revisi, **Unggah Perbaikan**, **Ubah Alur**, **Checklist Verifikasi**, **Teruskan**, serta **Kembalikan ke Mahasiswa**; memverifikasi dokumen `rejected` permanen tidak menampilkan kontrol aksi tersebut.
     - **Mahasiswa:** memverifikasi `/my-documents/revision` menahan/menonaktifkan tombol **Unggah Ulang** saat `revision_from_approver` dan menampilkannya aktif saat `revision_from_staff`, serta `MyDocumentController::reupload` menolak submit pada `revision_from_approver` dan `rejected`.

- **Prior Art in Codebase:**
  - `DocumentWorkflowTest`: pengujian integrasi siklus hidup dokumen (`testRevisionCycle`, `testRejectionAndWithdrawal`, `testPejabatSubmissionCycleAndFinalization`).
  - `StaffQueueDynamicApprovalFlowTest` & `StaffQueueDynamicFileSizeAndV2Test`: pengujian `customizeApprovalRoute`, `uploadStaffRevision`, dan `forwardByStaff`.
  - `DosenPerluTindakanTimelineTest`: pengujian tampilan detail tindakan **Dosen**.
  - `MahasiswaRevisionAndReuploadTest`: pengujian halaman revisi dan endpoint `reupload` **Mahasiswa**.

## Out of Scope

- Menambahkan fitur buka ulang (*reopen*) untuk dokumen yang sudah berstatus terminal `rejected` (**Tolak Permanen**), termasuk dokumen `PGJ-2026-7068` yang terlanjur ditolak permanen sebelum spesifikasi ini diimplementasikan.
- Menambahkan kolom baru pada tabel `documents` atau `document_approval_steps` di `schema.sql` (asal `revision_needed` diturunkan dari status baris langkah persetujuan yang ada).
- Mengubah alur **Tanda Tangan Mandiri** (tidak melibatkan **Staff TU** maupun **Dosen**).
- Mengubah aturan **Tanda Tangan Massal** atau **Setujui Massal (ACC)** di halaman daftar **Dosen** (penolakan/permintaan revisi tetap dilakukan dari halaman detail).

## Further Notes

- Dokumentasi domain telah diselaraskan terlebih dahulu melalui [GLOSSARY.md](GLOSSARY.md) (pembaruan **Revisi Dokumen** dan **Penolakan Dokumen**) serta [ADR-0011](docs/adr/0011-revisi-berkas-dari-pejabat-awal-melalui-staff-tu.md) dan catatan rujukan pada [ADR-0006](docs/adr/0006-siklus-revisi-penolakan-dan-versi-berkas.md).
- Saat implementasi dilakukan, panduan E2E pada [modul-2-surat-resmi-runbook.md](.scratch/modul-2-surat-resmi-runbook.md) (khususnya uji **Minta Revisi** di Case 3 dan **Tolak Permanen** di Case 4) perlu disesuaikan agar kedua jalur teruji.
- Pengembang/implementer disarankan juga memverifikasi ulang dokumen bawaan/seed jika ada baris `revision_needed` lama agar status langkahnya konsisten dengan aturan `revision_from_staff` vs `revision_from_approver`.
