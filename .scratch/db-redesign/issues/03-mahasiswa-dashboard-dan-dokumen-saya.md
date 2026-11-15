# 03: Antarmuka Baca Mahasiswa: Dashboard, Dokumen Saya, Detail & Unduh Berkas

**Status:** completed
**Blocked by:** 01: Harmonisasi Autentikasi, Role Akun & Navigasi Antarmuka

## Tujuan
Menyesuaikan seluruh halaman pembacaan data mahasiswa (Beranda/Dashboard Mahasiswa, Daftar Dokumen Saya untuk seluruh tab status, Rincian Dokumen beserta garis waktu tahapan persetujuan dan riwayat versi berkas, serta Katalog Template Mahasiswa) agar membaca basis data `signet_v2` melalui *Model Column Aliasing*, tanpa mengubah satu pun berkas tampilan antarmuka (`app/Views/`).

## What to build
Sebagai Mahasiswa, setelah masuk ke sistem:
1. Pada Beranda (`/dashboard`), saya dapat melihat kartu metrik dokumen (Dalam Proses, Selesai, Perlu Revisi) dan tabel 5 dokumen terakhir beserta status alur dan nama pejabat pemeriksa saat ini.
2. Pada menu Dokumen Saya (`/my-documents/in-progress`, `/completed`, `/revision`, `/self-signed`), saya dapat menelusuri daftar dokumen saya dengan tab counter yang akurat dan nomor surat resmi pada dokumen yang telah disahkan.
3. Pada halaman Rincian Dokumen (`/my-documents/{id}`), saya dapat melihat informasi lengkap metadata pengajuan, visual stepper riwayat persetujuan, daftar versi berkas yang pernah diunggah, serta tautan unduh berkas PDF.
4. Pada katalog template (`/templates`), saya dapat melihat daftar template surat aktif prodi saya dan mengunduh berkas master drafnya.

## Route / Halaman yang Harus Lolos
- `GET /dashboard` (tampilan beranda mahasiswa)
- `GET /my-documents/in-progress`
- `GET /my-documents/revision`
- `GET /my-documents/completed`
- `GET /my-documents/self-signed`
- `GET /my-documents/{id}` (contoh ID seed uji: 17, 2, 6)
- `GET /my-documents/{id}/download`
- `GET /templates`
- `GET /templates/{id}`
- `GET /templates/{id}/download`

## File yang Diubah
1. `app/Controllers/DashboardController.php` — Menghubungkan pengambilan data metrik dan 5 dokumen terakhir mahasiswa dari model.
2. `app/Controllers/Mahasiswa/MyDocumentController.php` — Menyesuaikan method `inProgress`, `revision`, `completed`, `selfSigned`, `detail`, dan `download`.
3. `app/Controllers/Mahasiswa/TemplateController.php` — Menyesuaikan pembacaan katalog master template dari tabel `document_templates`.
4. `app/Models/Document.php` — Menerapkan aliasing kolom v2 ke nama variabel yang dikonsumsi oleh view (misal: `d.submission_code AS tracking_number`, `das.approver_user_id AS verifier_id`, `COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number`).
5. `app/Models/DocumentVersion.php` — Mengambil riwayat versi berkas (`document_versions`) terurut descending.
6. `app/Models/DocumentTemplate.php` — Mengambil daftar master template aktif berdasarkan unit prodi mahasiswa.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql` Bagian 1:
  - LAYAR 2 (Dashboard Mahasiswa, baris 104–188).
  - LAYAR 3 (Daftar Dokumen Saya Lengkap & Tab Counters, baris 192–260).
  - LAYAR 4 (Detail Dokumen, Stepper Alur, Riwayat Versi & Bukti Tanda Tangan, baris 264–400).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 1.1, 1.3, 1.4, 1.5, 1.6, 1.7, 1.8.

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada keenam berkas yang dimodifikasi.
- [x] Buka `/dashboard` dengan login `mahasiswa@politeknik.ac.id`: kartu statistik menunjukkan data riil (contoh data seed: Dalam Proses = 4, Selesai = 10, Perlu Tindakan = 2), tabel 5 dokumen terakhir terisi tanpa teks kosong atau error Notice PHP.
- [x] Buka `/my-documents/in-progress`: menampilkan dokumen yang berstatus `checking_staff`, `in_verification`, dan `waiting_signature` beserta nama pemeriksa saat ini.
- [x] Buka `/my-documents/completed`: menampilkan dokumen `signed` lengkap dengan nomor surat resmi institusi.
- [x] Buka `/my-documents/17`: rincian dokumen 17 menampilkan detail Surat Keterangan Aktif Kuliah, stepper persetujuan 2 tahap (Kaprodi dan Kajur status disetujui), serta riwayat versi berkas 1.
- [x] Tombol "Unduh Berkas" pada dokumen mengunduh berkas PDF yang valid dari storage.
- [x] Skrip `php bin/smoke-test.php` mencatat seluruh rute GET mahasiswa berhasil lolos (HTTP 200).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/mahasiswa/dashboard/index.php`, `app/Views/mahasiswa/my-documents/*.php`, atau `app/Views/mahasiswa/templates/*.php`.
- Dilarang menulis raw SQL query di dalam `MyDocumentController.php` atau `DashboardController.php`.
- Seluruh kebutuhan data view wajib dipenuhi melalui metode model dengan alias kolom yang sesuai.

---

## Ringkasan Implementasi & Hasil Pengujian

### 1. Perubahan Berkas
- **`app/Models/DocumentVersion.php`**: Menambahkan alias `version_number AS version_no` dan `change_notes AS note` untuk kompatibilitas tampilan riwayat versi di `detail.php`.
- **`app/Models/DocumentTemplate.php`**: Menyesuaikan join relasi `academic_units` (LEFT JOIN) untuk mendukung template tingkat jurusan/prodi maupun template global institusi (`dt.academic_unit_id IS NULL`).
- **`app/Controllers/Mahasiswa/TemplateController.php`**: Memperbaiki fallback berkas draf fisik PDF agar streaming berkas master template mengembalikan dokumen PDF yang valid.
- **`app/Models/Document.php`**:
  - `getDashboardMetrics()`: Menghitung metrik berbasis `signet_v2` (`applicant_user_id`), menyertakan alias `in_progress`, `completed`, `revision_needed`, `action_needed`.
  - `getRecentByUser()`: Mengambil 5 dokumen terakhir dengan join `document_approval_steps`, `lecturers`, `staff`, dan `letter_numbers`.
  - `getInProgress()`, `getStatusCounts()`: Query Layar 3 untuk tab "Dalam Proses" dengan penentuan pemeriksa saat ini (`assigned_staff_name`, `target_signer_name`).
  - `getRevisions()`, `getRevisionCounts()`: Query Layar 3 untuk tab "Perlu Revisi" (status `revision_needed`).
  - `getCompleted()`: Query Layar 3 untuk tab "Selesai" (status `signed`), mengambil nomor surat sah dari `letter_numbers.letter_number`.
  - `getSelfSigned()`: Query Layar 3 untuk tab "Ditandatangani Sendiri" (jenis `tanda_tangan_mandiri` status `signed`).
  - `getDetailById()`: Query Layar 4 untuk rincian metadata dokumen lengkap, mapping status tampilan (`submitted`, `under_review`, `awaiting_approval`, `awaiting_signature`, `completed`, `rejected`), dan mempertahankan `raw_status`.
  - `getApprovalSteps()`: Memetakan langkah `document_approval_steps` ke struktur visual stepper (`action`: 'approve'|'sign'|'review', `status`: 'done'|'active'|'pending'|'rejected', nama jabatan & aktor).
- **`app/Controllers/DashboardController.php`**: Memanggil `$documentModel->getDashboardMetrics($userId)` dan mengoper variabel metrik (`metrics`, `counts`, `stats`) dan `recentDocuments` ke view.
- **`app/Controllers/Mahasiswa/MyDocumentController.php`**:
  - Menghapus query SQL langsung (`SELECT user_id FROM students ...`).
  - Memanggil `getApprovalSteps()` dan mengoper data `'steps' => $steps` ke view detail.
  - Memperbaiki lookup fallback berkas storage pada method `download()`.
  - Memperbaiki validasi status revisi pada method `reupload()`.

### 2. Verifikasi Hasil
- **PHP Lint Check (`php -l`)**: 6/6 file lolos tanpa kesalahan sintaks.
- **Smoke Test Route Runner (`php bin/smoke-test.php`)**:
  - **Sebelum Tiket 03**: Lolos: 55/78 (70.5%), Gagal: 23/29.5%. Rute mahasiswa nomor 6, 8, 9, 10, 11, 12, 13 gagal 500.
  - **Setelah Tiket 03**: Lolos: 62/78 (79.5%), Gagal: 16/20.5% (kenaikan +7 rute lolos).
  - Seluruh rute mahasiswa lolos HTTP 200 tanpa satupun error SQL/PDOException:
    - `GET /dashboard` => HTTP 200
    - `GET /templates` => HTTP 200
    - `GET /templates/1` => HTTP 200
    - `GET /templates/1/download` => HTTP 200 (application/pdf)
    - `GET /my-documents/in-progress` => HTTP 200
    - `GET /my-documents/revision` => HTTP 200
    - `GET /my-documents/completed` => HTTP 200
    - `GET /my-documents/self-signed` => HTTP 200
    - `GET /my-documents/17` => HTTP 200
    - `GET /my-documents/17/download` => HTTP 200 (application/pdf)
- **Data Riil Seed Mahasiswa (`mahasiswa@politeknik.ac.id`)**:
  - Metrik: `in_progress` = 4, `completed` = 10, `action_needed` (revisi) = 2, `rejected` = 1.
  - Dokumen 17: Surat Keterangan Aktif Kuliah (Resmi), Status: `completed` (raw: `signed`), Stepper: 2 tahap (Kaprodi dan Kajur disetujui).
- **Aturan Integritas**: Berkas di `app/Views/` sama sekali tidak dimodifikasi. Semua query SQL berada di Model.
