# Backlog Gelombang 2: Penyelarasan Kualitas Kode, Keamanan, dan Arsitektur SIGNET

Dokumen ini mencatat seluruh item lanjutan di luar cakupan Gelombang 1 (merujuk pada [spec.md](spec.md) dan [ADR-0022](../../docs/adr/0022-standar-coding-guidelines-dan-gaya-penulisan.md)). Pemilik proyek dapat membuka kembali masing-masing item sebagai spesifikasi atau tiket terpisah sesuai prioritas.

---

## Ringkasan Kondisi Akhir Gelombang 1

Gelombang 1 telah menyelesaikan:

- Dokumen resmi `docs/CODING_GUIDELINES.md`, **ADR-0022**, serta perbaikan dokumentasi (`README.md`, `TESTING_GUIDE.md`, dan lintas-referensi kedua ADR `0013`).
- Gerbang kualitas otomatis: `.editorconfig`, `composer lint` (`php-cs-fixer` profil **K&R**, 77 berkas lulus 0 pelanggaran), `composer analyse` (`phpstan` level 3, 0 galat baru di luar 9 entri baseline lama), dan `npm run lint:js` (`eslint` ES6, 0 galat dan 0 peringatan).
- Deduplikasi Pengaturan **Kredensial Penandatanganan** dan modul **Tanda Tangan Mandiri** untuk **Mahasiswa** dan **Dosen**.
- Pemisahan seluruh akses database dan query SQL langsung dari layer Controller ke Model dan Service.
- Modernisasi skrip JavaScript klien di `public/js/` ke ES6 (`const`/`let`, `'use strict'`) dan pembersihan komentar `TODO` data *dummy*.

---

## 1. Penguatan Keamanan (Q5)

### 1.1 Pembatasan Kompatibilitas Kredensial Seed (`123456` ↔ `password123`)

- **Kondisi saat ini**: Aplikasi masih menerima fallback kredensial seed pengujian (`123456` terhadap hash `password123` atau sebaliknya) serta nilai sandi bawaan `password123` di empat lokasi:
  - `app/Controllers/AuthController.php` (baris 52–56)
  - `app/Models/UserSignatureCredential.php` (baris 120–139)
  - `app/Controllers/Dosen/ActionController.php` (baris 635–639)
  - `app/Models/User.php` (baris 618)
- **Tindakan yang disarankan**:
  1. Kunci jalur fallback kompatibilitas seed di balik flag lingkungan (misalnya `APP_ENV=local` dan `APP_ALLOW_SEED_COMPAT=true` di `.env`) agar nonaktif secara default di lingkungan produksi.
  2. Ganti pembentukan sandi default statis saat pembuatan akun oleh **Master Admin** menjadi kata sandi acak sementara atau mekanisme reset wajib saat login pertama.
  3. Perbarui pengujian terkait untuk menyalakan flag lingkungan secara eksplisit hanya pada skenario pengujian seed.

### 1.2 Pengendalian `display_errors` melalui `.env`

- **Kondisi saat ini**: `core/App.php` (baris 10) selalu menjalankan `ini_set('display_errors', '1');` tanpa memeriksa mode lingkungan.
- **Tindakan yang disarankan**:
  1. Baca `APP_DEBUG` (default `false`) dan `APP_ENV` dari `.env` melalui `config/app.php`.
  2. Atur `display_errors` ke `'0'` dan aktifkan pencatatan `log_errors` ke berkas log server saat `APP_DEBUG` bernilai `false`.
  3. Tampilkan halaman galat generik (HTTP `500`) tanpa stack trace, path berkas server, maupun detail query SQL kepada pengguna akhir.

### 1.3 Penggantian `die()` pada Layer Core

- **Kondisi saat ini**: `core/Controller.php` (baris 12) menghentikan eksekusi dengan `die("File view [{$view}] tidak ditemukan di {$viewPath}");` yang membocorkan path internal server dan menyulitkan pengujian.
- **Tindakan yang disarankan**:
  1. Ganti `die()` dengan pelemparan `RuntimeException` khusus yang ditangani oleh *exception handler* terpusat di `core/App.php`.
  2. Catat detail path view yang hilang ke log server, lalu kembalikan respons HTTP `500` yang aman ke klien.

### 1.4 Penyempitan Izin Direktori (`0777` -> `0755` / `0750`)

- **Kondisi saat ini**: Sebagian besar pemanggilan `mkdir()` sudah memakai `0755`, tetapi dua titik masih memakai `0777`:
  - `core/App.php` (baris 25): `@mkdir($sessionPath, 0777, true);`
  - `app/Helpers/PdfSigner.php` (baris 219): `@mkdir($outputDir, 0777, true)`
- **Tindakan yang disarankan**:
  1. Ubah izin direktori sesi di `core/App.php` menjadi `0750` (atau `0700` pada server Linux) agar berkas sesi tidak dapat dibaca pengguna sistem lain.
  2. Ubah izin direktori keluaran PDF bertanda tangan di `app/Helpers/PdfSigner.php` menjadi `0755` (atau `0750` untuk direktori privat `storage/`) agar konsisten dengan `app/Helpers/FileUpload.php`.

---

## 2. Sentralisasi Konstanta `UPPER_SNAKE_CASE` dan PHP `enum` (Q10)

- **Kondisi saat ini**: String peran pengguna, status dokumen, status **Tiket Permintaan Dosen**, serta batas angka (*magic numbers*) masih tersebar langsung sebagai literal di berbagai controller, model, layanan, dan view.
- **Cakupan sentralisasi**:
  1. **Peran pengguna dan lingkup Staff TU**: `mahasiswa`, `dosen`, `staff_tu`, `master_admin`, serta lingkup `jurusan`, `prodi`, `keuangan` (misalnya `App\Enums\UserRole` dan `App\Enums\StaffScope`).
  2. **Status dokumen dan jenis aksi tahapan**: `checking_staff`, `in_verification`, `waiting_signature`, `signed`, `rejected`, `withdrawn`, `self_signed`, serta `verify` / `sign` pada **Tahapan Persetujuan Dokumen** (misalnya `App\Enums\DocumentStatus` dan `App\Enums\ApprovalActionType`).
  3. **Status Tiket Permintaan Dosen**: `baru`, `diproses`, `selesai`, `ditolak`, `dibatalkan` (misalnya `App\Enums\LecturerRequestStatus`).
  4. **Batas angka dan aturan sistem**: ukuran maksimum unggahan spesimen (2 MB), ukuran maksimum PDF **Tanda Tangan Mandiri** (10 MB), panjang PIN **Kredensial Penandatanganan** (6 digit), daftar PIN trivial terlarang, batas baris paginasi default, dan batas dokumen pengajuan massal (konstanta `UPPER_SNAKE_CASE` pada class terkait atau `App\Constants\SystemLimits`).
- **Prinsip migrasi**: Gunakan *backed enum* (`enum Foo: string`) PHP 8.2+ agar nilai string pada kolom PostgreSQL, JSON API, dan unit test tidak berubah (*non-breaking*).

---

## 3. Pemecahan *God Classes* dan Method Panjang

- **Kondisi saat ini**: Sejumlah class inti di `app/` menanggung terlalu banyak tanggung jawab dan melebihi 1.000 baris kode, sehingga sulit dibaca dan rentan konflik saat dikembangkan paralel.

| Berkas Kandidat | Ukuran (Baris) | Rencana Pemecahan Tanggung Jawab |
|---|---:|---|
| `app/Models/Document.php` | 2.423 | Pisahkan query antrean pemeriksaan **Staff TU**, query dokumen milik **Mahasiswa**/**Dosen**, pengelola **Tahapan Persetujuan Dokumen**, dan query **Verifikasi Dokumen** publik. |
| `app/Models/DocumentType.php` | 2.382 | Pisahkan CRUD master **Jenis Dokumen**, sinkronisasi **Rute Persetujuan Default**, dan validasi **Penanda Sistem** terhadap template aktif. |
| `app/Services/DocumentWorkflow.php` | 2.374 | Pisahkan orkestrasi pengajuan awal, aksi verifikasi/penandatanganan (**Tanda Tangan Digital**), aksi penolakan/penarikan (**Penolakan Dokumen** & **Penarikan Dokumen**), dan perubahan alur. |
| `app/Models/StaffSubmission.php` | 1.740 | Pisahkan resolusi konteks **Unit Akademik** / **Lingkup Pemeriksaan**, query kandidat **Subjek Pemohon**, dan persistensi pengajuan tunggal vs massal. |
| `app/Models/User.php` | 1.631 | Pisahkan manajemen profil/autentikasi pengguna, query direktori per peran, dan manajemen **Afiliasi Mengajar** **Dosen**. |
| `app/Helpers/FileUpload.php` | 1.542 | Pisahkan validasi & penyimpanan PDF dokumen, penyimpanan template DOCX/PDF, penyimpanan **Lampiran Permintaan Dosen**, dan utilitas pembersihan direktori. |
| `app/Models/PermintaanDosen.php` | 1.456 | Pisahkan query daftar/metrik **Tiket Permintaan Dosen**, mutasi transisi status, dan penautan dokumen resmi. |
| `app/Models/Archive.php` | 1.323 | Pisahkan query filter **Buku Besar Arsip** dan agregasi statistik arsip per **Unit Akademik**. |
| `app/Models/DocumentTemplate.php` | 1.276 | Pisahkan katalog template, resolusi versi aktif, dan pemeriksaan kompatibilitas **Penanda Sistem**. |
| `app/Controllers/Admin/AdminController.php` | 1.129 | Pecah menjadi controller terpisah per sumber daya **Master Admin**: pengguna, **Unit Akademik**, **Jabatan Struktural**, dan **Log Audit**. |
| `app/Controllers/Staff/BatchSubmissionController.php` | 1.045 | Pindahkan validasi baris pengajuan massal dan pemetaan **Penanda Sistem** ke `App\Services\BatchSubmissionService` atau validator khusus. |
| `app/Controllers/Staff/TemplateController.php` | 985 | Pindahkan orkestrasi unggah template + versi baru ke `App\Services\TemplateManagementService`. |
| `app/Controllers/Staff/SubmissionController.php` | 933 | Pindahkan perakitan payload pengajuan dan validasi tautan **Tiket Permintaan Dosen** ke layanan pengajuan khusus. |
| `app/Controllers/Staff/DocumentActionController.php` | 723 | Ekstrak method panjang aksi ubah alur (`changeRoute()`), verifikasi awal, dan pengalihan ke layanan domain agar controller tetap tipis. |
| `app/Services/SelfSignService.php` | 688 | Pisahkan pemeriksaan **Kredensial Penandatanganan** mandiri, pemindaian **Penanda Sistem** `{{ttd}}`, dan pembubuhan stempel PDF final. |

- **Prinsip eksekusi**: Pecah satu modul per tiket dengan mempertahankan *public interface* lama atau delegator tipis hingga seluruh pemanggil dan unit test berpindah dengan aman.

---

## 4. Pembersihan Atribut `style="..."` Inline dan Ekstraksi `<script>` Inline di `app/Views/`

- **Kondisi saat ini** (hasil pemindaian 116 berkas di `app/Views/` pasca-Gelombang 1):
  - **2.507** atribut `style="..."` inline tersebar di **75** berkas view.
  - **29** blok `<script>` inline (tanpa atribut `src`) tersebar di **27** berkas view sehingga belum tercakup oleh `npm run lint:js` (`eslint public/js`).

### Prioritas Ekstraksi Blok `<script>` Inline Terbesar

1. `app/Views/staff/document-queue/detail.php` (~83 KB, 1 blok — mencakup kelas `FlowBuilder`; ekstraksi ke `public/js/` juga menghilangkan tag PHP di dalam kelas JS sehingga mudah diuji langsung di Node.js).
2. `app/Views/staff/batch-submission/index.php` (~48 KB, 1 blok).
3. `app/Views/dosen/minta-surat/create.php` (~28,5 KB, 2 blok).
4. `app/Views/staff/document-types/_route-builder.php` (~25,4 KB, 1 blok).
5. `app/Views/components/self-sign-create-page.php` (~24 KB, 1 blok — sudah terdeduplikasi di Gelombang 1).
6. `app/Views/mahasiswa/submissions/create.php` (~18,9 KB, 1 blok).
7. `app/Views/staff/archive/index.php` (~16,8 KB, 1 blok).
8. `app/Views/staff/templates/index.php` (~11 KB, 1 blok).

### Tindakan yang Disarankan

1. Pindahkan setiap blok `<script>` inline ke berkas modular di `public/js/` dengan standar ES6 (`'use strict'`, `const`/`let`) dan lulus `npm run lint:js`.
2. Kirim data dinamis dari PHP ke JavaScript melalui atribut `data-*` atau satu blok `<script type="application/json">` alih-alih menyisipkan tag `<?= ... ?>` di tengah logika JS.
3. Ganti atribut `style="..."` statis yang berulang di `app/Views/` dengan class utilitas atau komponen di `public/css/` tanpa mengubah tampilan antarmuka Figma.

---

## 5. Peningkatan Bertahap Level `phpstan` (Level 3 + Baseline -> Level 5+)

- **Kondisi saat ini**: `phpstan.neon` aktif di `level: 3` dengan **9** entri lama tersisa pada `phpstan-baseline.neon` (nol galat baru sepanjang Gelombang 1):
  - `app/Models/Document.php`: 2 entri (`empty.variable` pada `$docIds`).
  - `app/Models/DocumentTemplate.php`: 2 entri (`offsetAccess.notFound` pada `file_ext` dan `has_preview_pdf`).
  - `app/Models/PermintaanDosen.php`: 3 entri (`parameter.notFound` pada tag PHPDoc `@param $docTypeUnitIds` / `$jurusanUnitIds`) dan 1 entri (`parameterByRef.type` pada `buildJurusanScopeSql()`).
  - `app/Models/User.php`: 1 entri (`variable.undefined` pada `$affiliationUnitIds`).
- **Rencana peningkatan bertahap**:
  1. **Tahap 1 (Nol Baseline di Level 3)**: Perbaiki 9 temuan di 4 model di atas, lalu hapus seluruh entri di `phpstan-baseline.neon` hingga analisis level 3 lulus tanpa baseline.
  2. **Tahap 2 (Level 4)**: Naikkan `level: 4` di `phpstan.neon` untuk mendeteksi cabang kode mati (*dead code*) dan kondisi yang selalu benar/salah; perbaiki modul prioritas dan regenerasi baseline sementara bila diperlukan.
  3. **Tahap 3 (Level 5+)**: Naikkan `level: 5` untuk memeriksa kesesuaian tipe argumen lintas method dan fungsi; lengkapi anotasi PHPDoc array shape pada Model dan Service utama.

---

## 6. Evaluasi Migrasi Kurung Kurawal PHP ke Allman (PSR-12 Penuh)

- **Status keputusan**: Sesuai [ADR-0022](../../docs/adr/0022-standar-coding-guidelines-dan-gaya-penulisan.md), **SIGNET** mempertahankan kurung kurawal sebaris (**K&R**) sepanjang Gelombang 1 agar tidak memicu diff massal di 77 berkas PHP tanpa nilai fungsional langsung.
- **Kriteria dan prosedur bila tim memutuskan migrasi ke Allman di masa depan**:
  1. Dapatkan kesepakatan seluruh anggota tim dan perbarui **ADR-0022** (atau buat ADR baru yang menggantikannya) serta `docs/CODING_GUIDELINES.md`.
  2. Ubah konfigurasi `braces_position` di `.php-cs-fixer.dist.php` ke standar PSR-12 Allman (`classes_opening_brace` dan `functions_opening_brace` menjadi `next_line_unless_newline_at_signature_end`).
  3. Jalankan `composer fix` dalam **satu commit khusus format** (*style-only commit*) tanpa mencampur perubahan logika apa pun.
  4. Daftarkan hash commit tersebut ke berkas `.git-blame-ignore-revs` agar riwayat `git blame` tetap bersih.

---

## 7. Catatan Pemeliharaan Pengujian Pra-Gelombang 1 (Non-Regresi)

Saat verifikasi regresi penuh di Tiket 08, ditemukan empat unit test dengan kegagalan pra-Gelombang 1 yang berasal dari perubahan lama di cabang `main` atau kondisi seed basis data lokal (bukan dampak perubahan Gelombang 1):

1. `tests/Unit/Issue02StaffSingleForwardFlowBerandaQueueTest.php`:
   - Masih mengasumsikan `SYS-LAINNYA-DOSEN` ada di tabel `document_types` (sudah dihapus di `database/master_admin.sql`).
   - Mengekstrak kelas `FlowBuilder` langsung dari `app/Views/staff/document-queue/detail.php` yang berisi ekspresi PHP `<?= $isSysLainnya ? 'true' : 'false' ?>`.
   - Masih mencari pola lama `!empty($prefilledFile)` di `app/Views/staff/submissions/create.php` yang telah dihapus pada commit `0ab148e`.
2. `tests/Unit/Issue03TemplateAndDocumentTypeGovernanceTest.php`:
   - Memeriksa ketiadaan string `btn-unggah-outline` dan `id="modal-upload-version"` pada output HTML `/staff/templates`, padahal keduanya sudah ada pada blok `<style>` dan markup modal `app/Views/staff/templates/index.php` sejak commit `8a0a9e2`.
3. `tests/Unit/PermintaanDosenSeederTest.php` & `tests/Unit/StaffPermintaanTemplateJenisDokumenIntegrationTest.php`:
   - Gagal apabila baris seed `PMT-2026-0828` pada basis data lokal tidak lagi berstatus `'ditolak'` (seperti di `database/seeds.sql`), misalnya setelah menjalankan migrasi status lama tanpa re-seeding (`php bin/run-seeder.php --fresh --with-testing`).
4. `tests/Unit/StaffChangeRouteDosenAndSlotTest.php`:
   - Helper `createTestSignaturePng()` menulis langsung ke `public/storage/uploads/signatures/` tanpa memanggil `mkdir()`, sehingga rentan gagal pada clone/worktree baru sebelum direktori tersebut terbuat.

Item pemeliharaan pengujian di atas disarankan diselesaikan dalam tiket pembersihan test terpisah agar seluruh rangkaian unit test dan `bin/test-dynamic-views.php` kembali lulus 100% dari checkout baru.
