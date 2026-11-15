# 04: Mahasiswa: Pengajuan Dokumen Baru & Unggah Berkas Revisi

**Status:** ready-for-agent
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
- [ ] `php -l` lolos pada seluruh berkas controller dan model yang diubah.
- [ ] Buka `/submissions/create` dengan login `mahasiswa@politeknik.ac.id`: form menampilkan dropdown jenis dokumen aktif dari basis data `signet_v2` dan profil mahasiswa terisi otomatis.
- [ ] Mengisi form dan mengunggah berkas PDF: data berhasil tersimpan di tabel `documents` dengan status awal `checking_staff`, baris versi 1 tercipta di `document_versions`, dan rute tahapan approval tersalin di `document_approval_steps`.
- [ ] Pada dokumen berstatus `revision_needed` (misal dokumen seed ID 5), klik tombol "Unggah Revisi" dan kirim berkas PDF baru: status dokumen berubah menjadi `checking_staff`, `rejection_reason` ter-reset menjadi NULL, dan tabel `document_versions` memiliki baris versi 2 dengan catatan perubahan yang diinput.
- [ ] Notifikasi masuk ke tabel `notifications` untuk Staff TU terkait.
- [ ] Skrip `php bin/smoke-test.php` memastikan rute `GET /submissions/create` berstatus HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/mahasiswa/submissions/create.php` dan `app/Views/mahasiswa/my-documents/modal-reupload.php`.
- Dilarang menyimpan perubahan dokumen di luar pemanggilan modul `App\Services\DocumentWorkflow`.
- Dilarang menimpa (*overwrite*) baris versi 1 saat revisi diunggah.
