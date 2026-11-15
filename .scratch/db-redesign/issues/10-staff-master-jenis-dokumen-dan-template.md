# 10: Staff TU: Master Jenis Dokumen & Manajemen Versi Template Berkas

**Status:** completed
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
6. `config/routes.php` — Menambahkan rute alias `POST /staff/templates/{id}/upload-version` sesuai izin user agar form modal upload versi baru di view berfungsi langsung.

## Query Rujukan & Traceability
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md`:
  - Bagian 3.7 (Master Jenis Dokumen).
  - Bagian 3.8 (Master Template Dokumen & Riwayat Versi).
- **Rujukan ADR:** [0003-normalisasi-pengaturan-jenis-dokumen.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0003-normalisasi-pengaturan-jenis-dokumen.md) dan [0008-tabel-versi-template-dokumen.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0008-tabel-versi-template-dokumen.md).

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada kelima berkas controller dan model yang dimodifikasi/dibuat.
- [x] Buka `/staff/document-types` dengan login `stafftu@politeknik.ac.id`: daftar jenis dokumen memuat data riil dari tabel `document_types`.
- [x] Buat jenis dokumen baru, lalu logout dan login kembali: jenis dokumen baru tetap ada (persisten di MySQL, bukan di `$_SESSION`).
- [x] Lakukan toggle status aktif/non-aktif: nilai `is_active` berubah langsung di database.
- [x] Buka `/staff/templates`: daftar template surat tampil dari tabel `document_templates`.
- [x] Buka `/staff/templates/{id}/versions` dan unggah versi berkas baru: rekaman versi bertambah di tabel `document_template_versions` dan tautan unduh berkas versi berfungsi.
- [x] Klik "Aktifkan Versi": kolom `is_active = 1` beralih ke versi terpilih dan master template mereferensikan versi tersebut sebagai `current_version_id`.
- [x] Skrip `php bin/smoke-test.php` mencatat seluruh rute GET jenis dokumen dan template staf lolos (HTTP 200).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/staff/document-types/*.php` dan `app/Views/staff/templates/*.php`.
- Dilarang menggunakan penyimpanan sementara di `$_SESSION` untuk jenis dokumen atau template.
- Dilarang menjalankan query DDL dinamis (`CREATE TABLE`, `ALTER TABLE`) di runtime Controller.

## Ringkasan Implementasi
1. **Berkas yang Diubah/Dibuat**:
   - `app/Models/DocumentType.php`: Menghapus dependensi array baseline mock dan `$_SESSION`, memuat data katalog dari tabel `document_types`, memasang blueprint `approval_routes` pada pembuatan jenis surat alur pejabat, menghitung tab counts (`getStaffCounts`), toggle status aktif/non-aktif permanen, serta menerapkan *integrity guard* pada `deleteType()` agar jenis dokumen yang sedang digunakan di tabel `documents` tidak dapat dihapus.
   - `app/Models/DocumentTemplate.php`: Menghapus DDL runtime `ensureVersionsTable` dan sesi mock, membaca master berkas template dari tabel `document_templates`, menyelaraskan pemetaan kategori dan versi aktif, serta menerapkan transaksi `activateVersion()` untuk atomisitas rotasi versi aktif.
   - `app/Models/DocumentTemplateVersion.php` (file baru): Model khusus pengelola entitas tabel `document_template_versions` untuk riwayat versi berkas DOCX/PDF template, nomor urut incremental `version_number`, catatan revisi, dan tanggal terbit lokal Indonesia.
   - `app/Controllers/Staff/DocumentTypeController.php`: Menghubungkan seluruh aksi CRUD jenis dokumen ke model `DocumentType`, menyesuaikan hak akses Staff TU agar pengguna staf prodi maupun jurusan dapat mengelola katalog dokumen, serta mengelola unggahan template formulir awal.
   - `app/Controllers/Staff/TemplateController.php`: Menghubungkan aksi katalog, riwayat versi, unggah draf baru, unduh berkas, dan aktivasi versi template ke database permanen `signet_v2`.
   - `config/routes.php`: Menambahkan rute alias `POST /staff/templates/{id}/upload-version` sesuai izin user agar form modal unggah versi baru pada view berfungsi secara mulus.
2. **Hasil Pengujian**:
   - `php -l`: Lolos 100% pada seluruh berkas yang dimodifikasi/dibuat.
   - `php bin/smoke-test.php`: 78/78 rute lulus (100.0%). Seluruh rute GET master jenis dokumen (`/staff/document-types`, `/staff/document-types/create`, `/staff/document-types/1/edit`) dan template surat (`/staff/templates`, `/staff/templates/1/versions`, `/staff/templates/1/download`, `/staff/templates/1/versions/1/download`) kini berstatus HTTP 200 OK (sebelumnya jenis dokumen mendapat 302 redirect).
   - Skrip verifikasi integrasi: Pembuatan jenis dokumen persisten di MySQL, pengujian toggle status, pembuktian pencegahan hapus (*integrity guard* pencegahan hapus jenis dokumen yang memiliki relasi transaksi), penambahan versi berkas, aktivasi versi terpilih, serta sinkronisasi `current_version_id` dan `version` master template berjalan dengan sukses.
3. **Yang Belum Selesai**:
   - Tidak ada. Seluruh kriteria penerimaan telah terpenuhi secara menyeluruh.
