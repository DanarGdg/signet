# 02: Modul Alur Dokumen Terpadu (DocumentWorkflow) & Layanan Penomoran Surat Resmi

**Status:** ready-for-agent
**Blocked by:** 01: Harmonisasi Autentikasi, Role Akun & Navigasi Antarmuka

## Tujuan
Membangun modul layanan terpusat `App\Services\DocumentWorkflow` sebagai **satu-satunya otoritas** di seluruh sistem yang berhak memutasi status dokumen (`documents.status`, `current_step`), tahapan persetujuan (`document_approval_steps`), penandatanganan (`signatures`), penandaan versi final (`document_versions.is_final`), penomoran surat resmi (`letter_numbers`), serta notifikasi dan audit log secara transaksional atomik (ADR 0004). Tiket ini juga memperbarui `App\Services\LetterNumberService` agar bekerja di atas skema v2 dengan penguncian baris (`SELECT FOR UPDATE`) dan menyertakan rangkaian tes otomatis logika alur.

## What to build
Sebagai pengembang dan sistem SIGNET, saya ingin memiliki antarmuka state machine terpadu (`DocumentWorkflow`) dan layanan nomor surat (`LetterNumberService`) yang:
1. Menjamin seluruh siklus dokumen berjalan dalam transaksi database (`beginTransaction`, `commit`, `rollBack`).
2. Menyediakan method operasi: `createSubmission`, `forwardByStaff`, `returnForRevisionByStaff`, `submitRevision`, `approveStep`, `requestRevisionByApprover`, `rejectDocument`, `signStep`, `executeSelfSign`, dan `withdraw`.
3. Mengalokasikan nomor surat resmi secara atomik dan bebas dari duplikasi (`sequence_number`) hanya saat dokumen mencapai status akhir `signed`.
4. Menyediakan pengujian otomatis CLI (`bin/test-workflow.php`) yang memvalidasi siklus normal pengajuan, siklus revisi berkas, siklus penolakan, serta keandalan rollback saat terjadi kegagalan sistem.

## Route / Halaman yang Harus Lolos
Modul ini merupakan lapisan inti logika bisnis (*service layer* / *testing seam*). Pengujian dilakukan melalui eksekusi pengujian otomatis:
- `php bin/test-workflow.php` (seluruh skenario pengujian unit & integrasi alur lolos 100%)

## File yang Diubah
1. `app/Services/DocumentWorkflow.php` (file baru) — Layanan state machine terpusat pengendali seluruh mutasi siklus dokumen.
2. `app/Services/LetterNumberService.php` — Penyesuaian ke tabel `letter_numbers` v2, pembaruan kolom `letter_number`, pengalokasian oleh `users.id` (`allocated_by`), dan isolasi penguncian `SELECT ... FOR UPDATE`.
3. `tests/Unit/LetterNumberServiceTest.php` (file baru) — Pengujian unit alokasi nomor surat, format kode unit, dan pencegahan duplikasi sequence number.
4. `tests/Unit/DocumentWorkflowTest.php` (file baru) — Pengujian integrasi transisi status dokumen: siklus pengajuan pejabat, siklus revisi berkas append-only, penolakan, penarikan, dan uji atomic rollback.
5. `bin/test-workflow.php` (file baru) — Runner mandiri CLI untuk menjalankan rangkaian pengujian alur tanpa dependensi eksternal.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql` Bagian 2:
  - Skenario A (Pengajuan mahasiswa -> verifikasi -> tanda tangan digital & penomoran surat, baris 734–843).
  - Skenario B (Penolakan berkas -> revisi berkas v2 -> antrean masuk staff, baris 854–936).
- **Rujukan Spek:** `.scratch/db-redesign/spec.md` Bagian "Implementation Decisions" Poin 1 (Snippet Antarmuka `DocumentWorkflow`) & Poin 2 (`LetterNumberService`).
- **Rujukan ADR:** [0004-alokasi-nomor-surat-resmi-saat-finalisasi.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0004-alokasi-nomor-surat-resmi-saat-finalisasi.md) dan [0002-penghapusan-kolom-sparse-documents.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0002-penghapusan-kolom-sparse-documents.md).

## Kriteria Selesai (Acceptance Criteria)
- [ ] `php -l` lolos pada seluruh berkas layanan dan tes yang dibuat.
- [ ] Menjalankan `php bin/test-workflow.php` di terminal berhasil menjalankan pengujian berikut dengan hasil hijau (*passed*):
  - **Tes Alokasi Nomor Surat**: Format string sesuai `PNJ/{UNIT_CODE}/{YEAR}/{SEQUENCE}`, sequence bertambah konsisten, dan penguncian baris mencegah benturan nomor.
  - **Tes Siklus Pengajuan Pejabat**: Dokumen berhasil berpindah status `draft` -> `checking_staff` -> `in_verification` -> `waiting_signature` -> `signed`.
  - **Tes Finalisasi**: Saat mencapai `signed`, nomor surat resmi terisi otomatis, rekaman tanda tangan tercatat di `signatures`, dan versi berkas ditandai `is_final = 1`.
  - **Tes Siklus Revisi**: Perubahan status ke `revision_needed` mencatat alasan revisi; `submitRevision` menambahkan rekaman versi baru di `document_versions` dan mengembalikan status ke `checking_staff` dengan alasan revisi di-reset ke NULL.
  - **Tes Atomic Rollback**: Simulasi kegagalan pada langkah tanda tangan membatalkan seluruh perubahan status dokumen dan step (database kembali ke kondisi sebelum transaksi dimulai).

## Hal yang Tidak Boleh Disentuh
- Dilarang membiarkan controller melakukan `UPDATE documents SET status = ...` secara langsung di luar `DocumentWorkflow`.
- Dilarang mengalokasikan nomor surat sebelum dokumen berstatus `signed`.
- Dilarang menghapus baris berkas di `document_versions` saat revisi (wajib *append-only*).
