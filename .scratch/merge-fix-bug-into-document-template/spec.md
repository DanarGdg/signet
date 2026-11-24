Status: done

# Spec: Harmonisasi dan Integrasi Branch fix-bug ke dalam document-template

## Problem Statement

Cabang pengembangan `fix-bug` memuat sejumlah perbaikan krusial pada alur kerja operasional pengguna (seperti pemindaian penanda variabel PDF, pengunggahan massal asinkron, pratinjau penempatan tanda tangan visual dosen, dan penanganan status error pemindaian). Namun, upaya integrasi (*git merge/pull*) ke cabang `document-template` memicu 16 konflik berkas yang tersebar di controller, antarmuka tampilan, skrip pemindai, pengujian unit, serta master seeder institusi.

Konflik ini juga menyingkap ketidaksesuaian model domain historis:
1. Adanya upaya penentuan unit kerja pemeriksa secara kaku di muka saat mahasiswa membuka form pengajuan.
2. Munculnya peran fiktif 'Admin Keuangan' yang tidak ada dalam proses bisnis institusi.
3. Pengosongan hash kriptografis bukti tanda tangan digital pada saat aksi penandatanganan dosen.
4. Divergensi data seeder antara versi demo usang dan master data institusi resmi Politeknik Negeri Jakarta (7 Jurusan, 33 Program Studi, pejabat struktural riil, dan template fisik resmi).

## Solution

Melakukan integrasi dan resolusi konflik komprehensif yang mengadopsi seluruh fitur produktivitas dan perbaikan bug dari `fix-bug` ke dalam arsitektur `document-template`, dengan menegakkan prinsip domain dan arsitektur yang telah disepakati:
1. **Preservasi Master Data PNJ**: Menjaga struktur master data institusi, unit kelembagaan resmi, pejabat struktural, dan berkas fisik template resmi dari `document-template`.
2. **Penyederhanaan Antrean Mahasiswa**: Menghilangkan penguncian unit kerja pemeriksa di muka pada form pengajuan mahasiswa. Akses pemeriksaan awal bekerja secara alami via scoping antrean sistem: **Staff TU Jurusan** memeriksa seluruh ajuan mahasiswa dari jurusan induknya, sedangkan **Staff TU Program Studi** hanya memeriksa ajuan mahasiswa prodinya.
3. **Pembersihan Peran Non-Domain**: Menghapus seluruh residu dan penanganan peran 'Admin Keuangan' dari controller, model, dan tampilan antarmuka.
4. **Pratinjau Tanda Tangan & Integritas Kriptografis**: Mengintegrasikan modal pratinjau visual penempatan tanda tangan sebelum verifikasi PIN, sembari mempertahankan pembentukan hash SHA-256 pada pencatatan bukti tanda tangan elektronik.
5. **Validasi Penanda PDF & Unggah Massal Asinkron**: Mengadopsi endpoint AJAX validator penanda template PDF dan alur pengunggahan massal berkas staf berbasis progress riil.

## User Stories

1. As a Mahasiswa, I want to select a document type and submit my application without having my initial reviewer locked to a pre-calculated individual staff member, so that any qualified Staff TU in my study program or department can promptly inspect my file.
2. As a Mahasiswa, I want my uploaded PDF document to be pre-scanned for required template markers (`{{nomor_surat}}`, `{{qr_verifikasi}}`, `{{ttd_*}}`) before form submission, so that I receive immediate feedback if required placeholders are missing.
3. As a Mahasiswa, I want clear and informative error messages if my PDF cannot be parsed or lacks mandatory placeholders, so that I can correct my document before official submission.
4. As a Staff TU Program Studi, I want to view and review initial submissions strictly originating from students of my own study program, so that cross-department confusion is prevented.
5. As a Staff TU Jurusan, I want to view and review initial submissions from all students belonging to study programs under my department, so that departmental-level and cross-program student requests are efficiently handled.
6. As a Staff TU, I want to batch-upload student documents with live progress feedback and automatic placeholder verification, so that bulk document issuance is fast, reliable, and trackable.
7. As a Dosen, I want to inspect a visual preview of where my digital signature and QR verification code will appear on the PDF before confirming my action, so that I can ensure the signature placement is visually correct.
8. As a Dosen, I want to authenticate my signature action with a security PIN after reviewing the signature preview, so that my electronic signature remains secure.
9. As a Dosen, I want to submit official letter requests (Permintaan Dosen / Minta Surat) directed either to my parent Jurusan administration or to specific Program Studi administrations within my academic homebase, so that my administrative needs are routed to the appropriate office.
10. As a Dosen performing self-signing (Tanda Tangan Mandiri), I want detailed and actionable error notifications if PDF marker scanning encounters an issue, so that I understand whether the file is corrupted or lacks markers.
11. As a System Auditor, I want every digital signature event to record a non-empty cryptographic SHA-256 hash in the database, so that the integrity and authenticity of signed documents are verifiable.
12. As a Developer and Tester, I want all master seeds and test runners to maintain the authentic PNJ structural hierarchy and physical templates, so that end-to-end automated tests pass reliably without foreign key or missing-file failures.

## Implementation Decisions

- **Master Data & Seeder Preservation**:
  - Seluruh master data pada `database/seeds.sql` dari host branch (`document-template`) dipertahankan sepenuhnya (7 Jurusan, 33 Prodi, pejabat struktural, dosen multi-unit, dan berkas fisik template resmi).
  - Skrip runner pengujian `bin/test-workflow.php` tetap mempertahankan seluruh suite pengujian integritas dan opsi filter `$argv[1]`.
- **Dosen Signature Preview & Cryptographic Integrity**:
  - Mengintegrasikan modal dan endpoint AJAX `signature_preview=1` pada `ActionController` dan tampilan detail dosen, sehingga dosen dapat memeriksa visualisasi letak spesimen tanda tangan sebelum dialihkan ke modal input PIN.
  - Verifikasi PIN tetap didelegasikan ke model terpusat `UserSignatureCredential::resolvePinForWorkflow()`.
  - Pembubuhan tanda tangan pada `DocumentWorkflow::signStep()` wajib mengirimkan hash kriptografis SHA-256 (bukan string kosong `''`) yang dihitung dari kode dokumen, ID pengguna, dan timestamp resolusi tinggi.
- **Penyederhanaan SubmissionController Mahasiswa**:
  - Menghapus method `resolveStaffReviewUnitId` dan logika penguncian unit pemeriksa di muka pada saat form pengajuan dirender.
  - Status awal dokumen disimpan sesuai alur standar (`checking_staff` jika tahapan awal memerlukan pemeriksaan staf).
  - Penyaringan berkas pada dashboard dan antrean staf sepenuhnya ditangani oleh predikat scoping terpusat pada model `Document` (`staffScopePredicate`).
- **Pembersihan Residu Peran Admin Keuangan**:
  - Menghapus seluruh percabangan kondisi, opsi dropdown, dan kategori layanan `'Admin Keuangan'` dari seluruh controller dan view.
- **Dynamic Routing for Lecturer Requests (Minta Surat)**:
  - Form pengajuan permintaan dosen mengadopsi selektor penangan dinamis dari `fix-bug` (Admin Jurusan diarahkan otomatis ke jurusan pemohon, Admin Prodi memilih daftar prodi dalam cakupan homebase).
  - Penanganan notifikasi flash dan error validasi diselaraskan menggunakan helper `\App\Helpers\Flash` (bukan manipulasi direct session).
- **PDF Template Marker Scanner & AJAX Batch Submission**:
  - Mengadopsi method `validateUpload()` dan `requiredMarkersForType()` pada controller mahasiswa untuk memindai penanda variabel via AJAX sebelum submit.
  - Memperbarui skrip `bin/scan_markers.js` dengan pembungkus error handling yang aman terhadap uncaught exception.
  - Mengadopsi antarmuka unggah massal staf berbasis progress bar aktual `XMLHttpRequest` dan verifikasi penanda otomatis.
- **Dokumentasi & Keselarasan Pengujian Unit**:
  - Menyelaraskan `TESTING_GUIDE.md` dengan menggabungkan panduan pengujian fitur baru dari `fix-bug` ke dalam dokumentasi seeder PNJ di `document-template`.
  - Memutakhirkan `tests/Unit/DosenActionSigningCredentialTest.php` agar memeriksa kelengkapan `signature_image` dan `pin_hash`.

## Testing Decisions

- **Strategi Pengujian**: Pengujian difokuskan pada pengujian perilaku eksternal (output respon HTTP/AJAX, isolasi query antrean staf antar unit, integritas rekaman tanda tangan di database, dan parsing penanda berkas PDF).
- **Modul yang Diuji**:
  1. *Scoping Antrean Staff*: Pengujian isolasi antrean staf jurusan vs prodi (`StaffJurusanGlobalDocTypeQueueTest` & `StaffDocumentPreviewAuthorizationTest`).
  2. *Kredensial & Tanda Tangan Dosen*: Pengujian resolusi PIN dan pembuatan hash pada tanda tangan digital (`DosenActionSigningCredentialTest`).
  3. *Validasi Penanda PDF*: Pengujian endpoint AJAX validasi berkas mahasiswa dengan berkas valid dan berkas tanpa penanda.
  4. *Alur Minta Surat*: Pengujian routing permohonan ke unit jurusan dan prodi.
- **Prior Art**: Suite pengujian unit yang terdaftar pada `bin/test-workflow.php`.

## Out of Scope

- Menambahkan role pengguna baru di luar empat role resmi: Mahasiswa, Dosen, Staff TU (Jurusan & Prodi), dan Master Admin.
- Mengubah skema DDL tabel database (`schema.sql`).
- Menambahkan dependensi pustaka PDF pihak ketiga baru di luar yang sudah terpasang.

## Further Notes

- Seluruh terminologi wajib merujuk pada `GLOSSARY.md` yang telah diselaraskan.
- Setelah penyelesaian integrasi merge, seluruh rangkaian pengujian pada `bin/test-workflow.php` harus dieksekusi untuk memastikan tidak terjadi regresi.
