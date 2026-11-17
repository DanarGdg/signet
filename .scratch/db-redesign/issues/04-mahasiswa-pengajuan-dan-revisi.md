# 04: Mahasiswa: Pengajuan Dokumen Baru & Unggah Berkas Revisi

**Status:** completed
**Blocked by:** 02: Modul Alur Dokumen Terpadu (DocumentWorkflow) & Layanan Penomoran Surat Resmi, 03: Antarmuka Baca Mahasiswa: Dashboard, Dokumen Saya, Detail & Unduh Berkas

## Tujuan
Mengimplementasikan form pengajuan surat baru oleh mahasiswa (`/submissions/create` & `POST /submissions/store`) dan fitur unggah perbaikan berkas draf revisi (`POST /my-documents/{id}/reupload`) dengan mendelegasikan seluruh mutasi basis data ke `DocumentWorkflow::createSubmission` dan `DocumentWorkflow::submitRevision`, memastikan integritas versi berkas *append-only* di tabel `document_versions`.

## What to build
Sebagai Mahasiswa:
1. Saya dapat membuka formulir pengajuan (`/submissions/create`), melihat daftar jenis dokumen aktif yang disediakan untuk prodi saya, memilih dosen tujuan (bila jalur langsung), mengunggah berkas PDF permohonan, serta mengisi perihal dan catatan.
2. Saat menekan tombol submit (`POST /submissions/store`), sistem menyimpan berkas PDF, mencatat dokumen baru dengan kode pengajuan unik (`submission_code`), mencatat berkas sebagai versi ke-1 (`document_versions`), menyalin rute persetujuan ke `document_approval_steps`, mengirimkan notifikasi ke Staff TU, dan mengarahkan saya kembali ke dashboard dengan pesan sukses.
3. Pada dokumen yang berstatus `revision_needed`, saya dapat membuka modal unggah revisi pada `/my-documents/revision` atau rincian dokumen, lalu mengunggah berkas PDF draf baru (`POST /my-documents/{id}/reupload`). Sistem menambahkan rekaman versi ke-2 tanpa menimpa versi sebelumnya, mengembalikan status dokumen ke antrean pemeriksaan staff (`checking_staff`), mereset alasan penolakan menjadi NULL, dan memberi tahu staff TU bahwa draf perbaikan telah dikirim.

## Route / Halaman yang Harus Lolos
- `GET /submissions/create` (form pengajuan mahasiswa)
- `POST /submissions/store` (aksi simpan pengajuan baru)
- `POST /my-documents/{id}/reupload` (aksi unggah draf perbaikan revisi)

## File yang Diubah
1. `app/Controllers/Mahasiswa/SubmissionController.php` — Menangani validasi input formulir pengajuan, penanganan berkas upload PDF, dan pemanggilan `DocumentWorkflow::createSubmission`.
2. `app/Controllers/Mahasiswa/MyDocumentController.php` — Menangani method `reupload` dan memanggil `DocumentWorkflow::submitRevision`.
3. `app/Models/Submission.php` — Menyiapkan data master jenis dokumen dan rute default untuk kebutuhan antarmuka pembuatan surat.
4. `app/Models/DocumentType.php` — Mengambil daftar jenis dokumen aktif (`is_active = 1`) yang terasosiasi dengan prodi mahasiswa atau berlaku umum.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql` Bagian 2:
  - Skenario A (Pengajuan Awal Mahasiswa langkah A.1–A.4, baris 737–771).
  - Skenario B (Unggah Berkas Revisi langkah B.3, baris 898–933).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 1.2 (Ajukan Dokumen Baru) dan Bagian 1.4 (Dokumen Perlu Revisi / Reupload).

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada seluruh berkas controller dan model yang diubah.
- [x] Buka `/submissions/create` dengan login `mahasiswa@politeknik.ac.id`: form menampilkan dropdown jenis dokumen aktif dari basis data `signet_v2` dan profil mahasiswa terisi otomatis.
- [x] Mengisi form dan mengunggah berkas PDF: data berhasil tersimpan di tabel `documents` dengan status awal `checking_staff`, baris versi 1 tercipta di `document_versions`, dan rute tahapan approval tersalin di `document_approval_steps`.
- [x] Pada dokumen berstatus `revision_needed` (misal dokumen seed ID 5), klik tombol "Unggah Revisi" dan kirim berkas PDF baru: status dokumen berubah menjadi `checking_staff`, `rejection_reason` ter-reset menjadi NULL, dan tabel `document_versions` memiliki baris versi 2 dengan catatan perubahan yang diinput.
- [x] Notifikasi masuk ke tabel `notifications` untuk Staff TU terkait.
- [x] Skrip `php bin/smoke-test.php` memastikan rute `GET /submissions/create` berstatus HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/mahasiswa/submissions/create.php` dan `app/Views/mahasiswa/my-documents/modal-reupload.php`.
- Dilarang menyimpan perubahan dokumen di luar pemanggilan modul `App\Services\DocumentWorkflow`.
- Dilarang menimpa (*overwrite*) baris versi 1 saat revisi diunggah.

---

## Ringkasan Eksekusi Tiket 04

### 1. Apa yang Diubah
1. **`app/Models/DocumentType.php`**:
   - Memperbarui `getActiveTypes(?int $academicUnitId = null)` agar memfilter jenis dokumen berdasarkan `academic_unit_id` mahasiswa atau yang berlaku umum / tingkat jurusan.
   - Memperbaiki `getSignersByUnit(int $academicUnitId)` dan `getAllSigners()` dengan mengubah filter `u.role = 'penandatangan'` (skema v1) menjadi `u.role = 'dosen'` (skema v2), dan menyertakan alias `l.user_id AS id` agar dropdown mengarahkan ke ID akun penandatangan.
   - Memperbarui `getStaffByUnit(int $academicUnitId)` untuk mencari staf TU yang bertugas pada unit terkait dengan fallback unit induk.
2. **`app/Models/Submission.php`**:
   - Menambahkan `getDefaultApprovalRoutes(int $documentTypeId)` untuk membaca blueprint alur persetujuan default dari tabel `approval_routes` (v2), mengabaikan langkah `staff_tu` yang diperiksa di tahap antrean awal.
   - Menambahkan `getDefaultRouteStepsForDisplay(int $documentTypeId, ?array $docType = null)` untuk memformat visualisasi tahapan alur pada formulir `create.php`.
   - Menambahkan `findDocumentForRevision(int $documentId, int $userId)` untuk validasi hak kepemilikan dan status `revision_needed` saat mahasiswa mengunggah revisi.
   - Menyesuaikan `createSubmission(array $data, string $filePath, int $fileSize)` agar mendelegasikan transaksi mutasi basis data secara utuh ke `DocumentWorkflow::createSubmission`.
   - Menyesuaikan `getSubmittedDocument(int $documentId)` dengan alias kolom skema v2 (`applicant_user_id`, relasi `students` via `user_id`).
3. **`app/Controllers/Mahasiswa/SubmissionController.php`**:
   - Menyesuaikan method `create()` untuk memuat jenis dokumen sesuai unit prodi mahasiswa dari session, menginisialisasi alur stepper default melalui model, dan memuat daftar dosen tujuan.
   - Menyesuaikan method `store()` untuk melakukan validasi input formulir dan file PDF, memetakan kategori rute dokumen, serta mendelegasikan penyimpanan atomik ke `DocumentWorkflow::createSubmission`.
   - Memastikan tidak ada query SQL langsung di dalam controller.
4. **`app/Controllers/Mahasiswa/MyDocumentController.php`**:
   - Mengintegrasikan `Submission` model dan `DocumentWorkflow` pada method `reupload()`.
   - Memvalidasi berkas PDF perbaikan revisi (maksimal 10MB) dan mendelegasikan mutasi status dokumen, penambahan versi `document_versions` ke-2 secara *append-only*, reset `rejection_reason` ke NULL, dan pengiriman notifikasi ke `DocumentWorkflow::submitRevision`.

### 2. Hasil Tes
- **PHP Lint (`php -l`)**: Lolos 100% tanpa error sintaks pada:
  - `app/Models/DocumentType.php`
  - `app/Models/Submission.php`
  - `app/Controllers/Mahasiswa/SubmissionController.php`
  - `app/Controllers/Mahasiswa/MyDocumentController.php`
- **Uji Alur Pengajuan Dokumen Baru (`createSubmission`)**:
  - Dokumen tersimpan di `documents` dengan status awal `checking_staff` dan kode alfanumerik `PGJ-YYYY-XXXX`.
  - Rekaman riwayat versi awal (v1) tercipta di `document_versions`.
  - Tahapan persetujuan tersalin di `document_approval_steps` (Step 1 Kaprodi verifikator pending, Step 2 Kajur penandatangan pending).
  - Notifikasi masuk ke `notifications` untuk Staff TU.
- **Uji Unggah Perbaikan Revisi (`submitRevision` pada Dokumen ID 5)**:
  - Dokumen berhasil diverifikasi status awalnya `revision_needed` dengan alasan penolakan.
  - Setelah unggah revisi: status kembali ke `checking_staff`, `rejection_reason` ter-reset menjadi `NULL`.
  - Versi berkas ke-2 tercipta di `document_versions` tanpa menimpa versi 1 (*append-only*).
  - Notifikasi revisi masuk terkirim ke Staff TU.
- **Smoke Test HTTP (`bin/smoke-test.php`)**:
  - Baseline sebelum: Total 78, Lolos 55 (70.5%), Gagal 23 (29.5%).
  - Sesudah perubahan: Rute `GET /submissions/create` berstatus **HTTP 200 (PASS)**.
  - Total hasil smoke test tetap konsisten 55 lolos (70.5%) dengan rute pengajuan mahasiswa terkonfirmasi stabil.

### 3. Yang Belum Selesai
- Tidak ada. Seluruh kriteria penerimaan tiket 04 telah terpenuhi secara penuh.
