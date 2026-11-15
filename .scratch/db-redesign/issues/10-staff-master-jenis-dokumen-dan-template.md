# 10: Staff TU: Master Jenis Dokumen & Manajemen Versi Template Berkas

**Status:** ready-for-agent
**Blocked by:** 01: Harmonisasi Autentikasi, Role Akun & Navigasi Antarmuka

## Tujuan
Menggantikan implementasi mock sesi (`$_SESSION['staff_custom_doc_types']` dan `$_SESSION['staff_template_versions']`) serta manipulasi DDL runtime pada manajemen jenis dokumen dan master template Staff TU menjadi operasi basis data permanen MySQL pada tabel `document_types`, `document_templates`, dan `document_template_versions` (ADR 0003 & ADR 0008).

## What to build
Sebagai Staff Tata Usaha:
1. Pada menu Jenis Dokumen (`/staff/document-types`):
   - Saya dapat melihat katalog master jenis surat institusi dengan status keaktifannya.
   - Saya dapat menambah jenis dokumen baru (`/create`, `POST /store`), mengubah informasi jenis surat (`/edit`, `POST /update`), mengaktifkan/menonaktifkan status (`POST /{id}/toggle-status`), atau menghapusnya jika belum digunakan oleh dokumen transaksi.
   - Seluruh perubahan tersimpan permanen di tabel `document_types` dan tidak hilang saat sesi browser berakhir.
2. Pada menu Template Dokumen (`/staff/templates`):
   - Saya dapat melihat daftar master template surat (DOCX/PDF) prodi saya beserta versi aktifnya.
   - Saya dapat mengunggah template master baru (`POST /upload`).
   - Saya dapat membuka riwayat versi template (`/staff/templates/{id}/versions`), mengunggah draf versi revisi baru (`POST /{id}/versions/upload`), mengunduh berkas versi tertentu, dan mengaktifkan versi tertentu sebagai template aktif berjalan (`POST /{id}/versions/{versionId}/activate`).

## Route / Halaman yang Harus Lolos
- `GET /staff/document-types` & `GET /staff/document-types/create`
- `POST /staff/document-types/store`
- `GET /staff/document-types/{id}/edit`
- `POST /staff/document-types/{id}/update`
- `POST /staff/document-types/{id}/delete`
- `POST /staff/document-types/{id}/toggle-status`
- `GET /staff/templates`
- `POST /staff/templates/upload`
- `GET /staff/templates/{id}/versions`
- `POST /staff/templates/{id}/versions/upload`
- `POST /staff/templates/{id}/versions/{versionId}/activate`
- `GET /staff/templates/{id}/download` & `GET /staff/templates/{id}/versions/{versionId}/download`

## File yang Diubah
1. `app/Controllers/Staff/DocumentTypeController.php` — Menghapus ketergantungan pada `$_SESSION` dan menghubungkan aksi CRUD ke model `DocumentType`.
2. `app/Controllers/Staff/TemplateController.php` — Menghapus penyimpanan sesi mock dan mengarahkan pengelolaan template serta versi berkas ke database MySQL.
3. `app/Models/DocumentType.php` — Memperbarui kueri CRUD, filter unit kerja, serta pencegahan hapus (*integrity guard*) jika jenis dokumen sedang digunakan di tabel `documents`.
4. `app/Models/DocumentTemplate.php` — Mengelola entitas master template, penentuan versi aktif (`current_version_id`), dan asosiasi unit akademik.
5. `app/Models/DocumentTemplateVersion.php` (file baru) — Mengelola rekaman riwayat versi berkas template pada tabel `document_template_versions`.

## Query Rujukan & Traceability
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md`:
  - Bagian 3.7 (Master Jenis Dokumen).
  - Bagian 3.8 (Master Template Dokumen & Riwayat Versi).
- **Rujukan ADR:** [0003-normalisasi-pengaturan-jenis-dokumen.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0003-normalisasi-pengaturan-jenis-dokumen.md) dan [0008-tabel-versi-template-dokumen.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0008-tabel-versi-template-dokumen.md).

## Kriteria Selesai (Acceptance Criteria)
- [ ] `php -l` lolos pada kelima berkas controller dan model yang dimodifikasi/dibuat.
- [ ] Buka `/staff/document-types` dengan login `stafftu@politeknik.ac.id`: daftar jenis dokumen memuat data riil dari tabel `document_types`.
- [ ] Buat jenis dokumen baru, lalu logout dan login kembali: jenis dokumen baru tetap ada (persisten di MySQL, bukan di `$_SESSION`).
- [ ] Lakukan toggle status aktif/non-aktif: nilai `is_active` berubah langsung di database.
- [ ] Buka `/staff/templates`: daftar template surat tampil dari tabel `document_templates`.
- [ ] Buka `/staff/templates/{id}/versions` dan unggah versi berkas baru: rekaman versi bertambah di tabel `document_template_versions` dan tautan unduh berkas versi berfungsi.
- [ ] Klik "Aktifkan Versi": kolom `is_active = 1` beralih ke versi terpilih dan master template mereferensikan versi tersebut sebagai `current_version_id`.
- [ ] Skrip `php bin/smoke-test.php` mencatat seluruh rute GET jenis dokumen dan template staf lolos (HTTP 200).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/staff/document-types/*.php` dan `app/Views/staff/templates/*.php`.
- Dilarang menggunakan penyimpanan sementara di `$_SESSION` untuk jenis dokumen atau template.
- Dilarang menjalankan query DDL dinamis (`CREATE TABLE`, `ALTER TABLE`) di runtime Controller.
