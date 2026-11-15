# 06: Staff TU: Pengajuan Dokumen Atas Nama, Monitoring Pengajuan & Penerbitan Massal (Batch)

**Status:** ready-for-agent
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
- [ ] `php -l` lolos pada keempat berkas yang dimodifikasi.
- [ ] Buka `/staff/submissions/create` dengan login `stafftu@politeknik.ac.id`: form memuat pilihan jenis dokumen dan opsi atas nama (Mahasiswa/Dosen/Unit Internal).
- [ ] Buat pengajuan atas nama Mahasiswa (misal Danar Mahasiswa): dokumen berhasil dibuat di tabel `documents` dengan `created_by = 2`, `applicant_type = 'mahasiswa'`, `applicant_user_id = 1`.
- [ ] Buka `/staff/pengajuan-saya/dalam-proses`: dokumen yang baru dibuat muncul dalam daftar.
- [ ] Klik "Tarik Pengajuan" pada dokumen yang belum diproses: status dokumen berubah menjadi `withdrawn`, tercatat di audit log, dan berpindah ke tab "Ditarik".
- [ ] Buka `/staff/batch`: form pengajuan massal tampil normal; simulasi unggah file batch menghasilkan rekaman dokumen terdaftar di sistem.
- [ ] Skrip `php bin/smoke-test.php` memastikan rute GET pengajuan staf dan batch berstatus HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/staff/submissions/*.php`, `app/Views/staff/pengajuan-saya/*.php`, dan `app/Views/staff/batch-submission/*.php`.
- Dilarang menggunakan kolom sparse lama (`student_id`, `staff_id`, `on_behalf_type`, `on_behalf_lecturer_id`).
- Dilarang mengizinkan penarikan dokumen jika dokumen telah berstatus `signed`.
