# 06: Staff TU: Pengajuan Dokumen Atas Nama, Monitoring Pengajuan & Penerbitan Massal (Batch)

**Status:** completed
**Blocked by:** 05: Staff TU: Antrean Dokumen, Telaah Berkas & Aksi Alur Persetujuan

## Tujuan
Mengimplementasikan modul pembuatan surat oleh Staff TU atas nama pihak lain (Mahasiswa, Dosen, atau Unit Internal Jurusan) dengan memisahkan akun pembuat (`created_by`) dan subjek pemohon (`applicant_type`, `applicant_user_id`, `applicant_academic_unit_id`) per ADR 0002, modul pemantauan dan penarikan surat (`/staff/pengajuan-saya/*`), serta penerbitan surat massal melalui impor berkas spreadsheet (`/staff/batch/*`).

## What to build
Sebagai Staff Tata Usaha:
1. Pada form Buat Pengajuan (`/staff/submissions/create`), saya dapat memilih kategori pihak yang diwakili (Mahasiswa, Dosen, atau Unit Internal), mencari nama pemohon via pencarian dinamis (`/staff/submissions/applicants`), memilih jenis surat, menentukan urutan verifikator/penandatangan, serta mengunggah berkas draf surat.
2. Saat disimpan (`POST /staff/submissions/store`), dokumen tercatat dengan `created_by` akun staf saya, sementara identitas subjek pemohon dicatat sesuai profil yang diwakili.
3. Pada menu Pengajuan Saya (`/staff/pengajuan-saya/dalam-proses`, `/perlu-revisi`, `/selesai`, `/ditarik`), saya dapat memantau progres seluruh surat yang pernah saya buat atas nama orang lain, melihat rinciannya (`/staff/pengajuan/{id}`), dan menarik kembali surat (`POST /staff/pengajuan/{id}/tarik`) sebelum ditandatangani jika terdapat kekeliruan data.
4. Pada menu Pengajuan Massal (`/staff/batch`), saya dapat mengunduh format template spreadsheet, mengunggah berkas data rombongan mahasiswa beserta berkas master draf (`POST /staff/batch/upload`), memproses validasi baris data, dan menerbitkan pengajuan massal secara otomatis (`/staff/batch/result`).

## Route / Halaman yang Harus Lolos
- `GET /staff/submissions/create` (form pengajuan atas nama)
- `POST /staff/submissions/store`
- `GET /staff/submissions/applicants` (pencarian pemohon AJAX)
- `GET /staff/pengajuan-saya/dalam-proses`
- `GET /staff/pengajuan-saya/perlu-revisi`
- `GET /staff/pengajuan-saya/selesai`
- `GET /staff/pengajuan-saya/ditarik`
- `GET /staff/pengajuan/{id}`
- `POST /staff/pengajuan/{id}/tarik`
- `GET /staff/batch`
- `POST /staff/batch/upload`
- `GET /staff/batch/result`

## File yang Diubah
1. `app/Controllers/Staff/SubmissionController.php` — Menangani form pengajuan atas nama, resolusi subjek pemohon polimorfik, dan pembuatan submission.
2. `app/Controllers/Staff/PengajuanSayaController.php` — Menangani pemantauan daftar pengajuan yang dibuat oleh staf TU (`created_by = session_user_id`) dan aksi penarikan draf (`DocumentWorkflow::withdraw`).
3. `app/Controllers/Staff/BatchSubmissionController.php` — Menangani parsing file spreadsheet, pembuatan dokumen batch per mahasiswa secara atomik, dan pelaporan hasil eksekusi batch.
4. `app/Models/StaffSubmission.php` — Menyesuaikan kueri pemohon (mahasiswa prodi, dosen jurusan, unit internal) serta penyaringan status pengajuan staf di tabel `documents` v2.

## Query Rujukan & Traceability
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md`:
  - Bagian 3.4 (Form Pengajuan Atas Nama & Endpoint Applicants).
  - Bagian 3.5 (Pengajuan Saya Staff TU & Aksi Tarik).
  - Bagian 3.6 (Pengajuan Massal / Batch Submission).
- **Rujukan ADR:** [0002-penghapusan-kolom-sparse-documents.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0002-penghapusan-kolom-sparse-documents.md) (Eliminasi sparse columns, penetapan `created_by` vs `applicant_*`).

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada keempat berkas yang dimodifikasi.
- [x] Buka `/staff/submissions/create` dengan login `stafftu@politeknik.ac.id`: form memuat pilihan jenis dokumen dan opsi atas nama (Mahasiswa/Dosen/Unit Internal).
- [x] Buat pengajuan atas nama Mahasiswa (misal Danar Mahasiswa): dokumen berhasil dibuat di tabel `documents` dengan `created_by = 2`, `applicant_type = 'mahasiswa'`, `applicant_user_id = 1`.
- [x] Buka `/staff/pengajuan-saya/dalam-proses`: dokumen yang baru dibuat muncul dalam daftar.
- [x] Klik "Tarik Pengajuan" pada dokumen yang belum diproses: status dokumen berubah menjadi `withdrawn`, tercatat di audit log, dan berpindah ke tab "Ditarik".
- [x] Buka `/staff/batch`: form pengajuan massal tampil normal; simulasi unggah file batch menghasilkan rekaman dokumen terdaftar di sistem.
- [x] Skrip `php bin/smoke-test.php` memastikan rute GET pengajuan staf dan batch berstatus HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/staff/submissions/*.php`, `app/Views/staff/pengajuan-saya/*.php`, dan `app/Views/staff/batch-submission/*.php`.
- Dilarang menggunakan kolom sparse lama (`student_id`, `staff_id`, `on_behalf_type`, `on_behalf_lecturer_id`).
- Dilarang mengizinkan penarikan dokumen jika dokumen telah berstatus `signed`.

## Ringkasan Implementasi & Hasil Pengujian
### Yang Diubah
1. `app/Models/StaffSubmission.php`:
   - Memperbaiki kueri `approval_routes` (mengganti kolom non-eksisten `ar.assigned_lecturer_id` dengan `ar.assigned_user_id` yang me-link ke `lecturers` dan `academic_units`).
   - Menyelaraskan kueri pemohon dinamis (`applicantQuery`, `searchApplicants`, `findApplicant`) dengan skema v2, menghasilkan `user_id` untuk mahasiswa, dosen, dan unit internal.
   - Mengalihkan pembuatan dokumen pada `createDocument` untuk mendelegasikan secara atomik ke `DocumentWorkflow::createSubmission`.
   - Menambahkan implementasi kueri basis data riil v2 untuk memantau pengajuan staf (`getSubmissionsByStaff`, `countSubmissionsByStaff`, `findSubmissionDetail`).
   - Menyediakan resolver `resolveSignerUser` dan `findStudentByNim` untuk mendukung eksekusi batch.
2. `app/Controllers/Staff/SubmissionController.php`:
   - Menyesuaikan penanganan form submission agar memetakan kategori atas nama (`mahasiswa`, `dosen`, `unit_internal`) ke kolom v2 `applicant_type`, `applicant_user_id`, `applicant_academic_unit_id` serta pembuat ke `created_by`.
   - Mengeliminasi penggunaan kolom sparse lama (`student_id`, `staff_id`, `on_behalf_type`, `on_behalf_lecturer_id`).
3. `app/Controllers/Staff/PengajuanSayaController.php`:
   - Menghapus 600+ baris mock dummy array hardcoded dan menghubungkan seluruh tab (`dalam-proses`, `perlu-revisi`, `selesai`, `ditarik`, serta `detail`) ke `StaffSubmission`.
   - Mengaktifkan aksi `withdraw` melalui `DocumentWorkflow::withdraw`, memvalidasi penarikan draf sebelum ditandatangani dan mencatat ke audit log.
4. `app/Controllers/Staff/BatchSubmissionController.php`:
   - Menghapus seluruh inline SQL mentah dari controller.
   - Mengintegrasikan proses batch secara atomik per baris mahasiswa melalui `DocumentWorkflow::createSubmission`.

### Hasil Tes
- `php -l`: Lolos 100% pada seluruh 4 berkas PHP.
- `php bin/smoke-test.php`: 78/78 lolos (100.0%, 0 gagal). Rute `/staff/submissions/create` yang sebelumnya mengalami error SQL kini berstatus PASS (HTTP 200).
- `php bin/test-workflow.php`: 10/10 kasus uji lolos 100% (Unit & Integrasi).
- Pengujian Verifikasi Fungsional:
  - Form pengajuan atas nama termuat normal dengan pemohon mahasiswa (`user_id = 1`), dosen, dan unit internal.
  - Pembuatan dokumen atas nama berhasil tersimpan di tabel `documents` (`created_by = 2`, `applicant_type = 'mahasiswa'`, `applicant_user_id = 1`).
  - Dokumen muncul di `/staff/pengajuan-saya/dalam-proses`.
  - Aksi tarik pengajuan memutasi status ke `withdrawn`, mencatat log audit `WITHDRAW_DOCUMENT`, dan berpindah ke tab `/staff/pengajuan-saya/ditarik`.
  - Pengajuan massal `/staff/batch` berhasil menerbitkan dokumen secara atomik per mahasiswa dengan status `waiting_signature`.

### Yang Belum Selesai
- Tidak ada. Semua acceptance criteria tiket 06 telah terpenuhi secara menyeluruh.
