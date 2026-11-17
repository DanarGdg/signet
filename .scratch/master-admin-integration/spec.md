Status: ready-for-agent

# Spesifikasi: Resolusi Konflik Git Merge `main` & Harmonisasi Modul Master Admin ke Basis Data `signet_v2`

## Problem Statement

Aplikasi SIGNET telah berhasil menuntaskan seluruh 14 tiket migrasi basis data generasi ke-2 (`signet_v2`) pada branch `db-redesign`. Seluruh alur persuratan, otentikasi peran tunggal dosen, eliminasi kolom sparse dokumen, penomoran surat resmi atomik, penelusuran buku besar arsip, serta pengujian otomatis (*workflow test* & *smoke test*) telah beroperasi dengan status hijau 100%.

Namun, saat melakukan sinkronisasi dengan branch `main` yang baru saja menggabungkan *Pull Request* #17 (`feat/master-admin`), terjadi konflik penggabungan (*git merge conflict*) pada 4 berkas inti:
1. `app/Controllers/AuthController.php` (penanganan audit log vs perutean pasca-login)
2. `app/Controllers/DashboardController.php` (pengalihan beranda modular vs peran legacy)
3. `app/Models/User.php` (resolusi profil v2 vs penyatuan profil admin & kueri legacy)
4. `config/routes.php` (dekorator peran dosen v2 vs peran legacy & blok rute `/admin/*`)

### Akar Masalah Struktural
Branch `feat/master-admin` dikembangkan oleh kontributor lain sebelum migrasi `signet_v2` digabungkan ke `main`. Akibatnya, modul Master Admin dibangun di atas asumsi skema basis data lama (`signet_db` legacy):
1. **Kueri Tabel Mati**: Model jabatan (`Position`) melakukan `SELECT` dan `UPDATE` ke tabel `verification_steps` yang sudah tidak ada di `signet_v2` (telah digantikan oleh `document_approval_steps`).
2. **Kueri Kolom Sparse Usang**: Model `Position` dan method `User::hasActivity()` mengakses kolom sparse pada tabel `documents` (`student_id`, `staff_id`, `signer_id`, `on_behalf_lecturer_id`) yang telah dihapus demi normalisasi 3NF sesuai ADR 0002.
3. **Regresi Peran Akun Otentikasi**: File rute dan migrasi admin pada `main` mencoba menghidupkan kembali enum peran lama `'verifikator'` dan `'penandatangan'` pada tabel `users`, yang secara langsung melanggar keputusan konsolidasi peran dosen pada ADR 0001.
4. **Desinkronisasi Kredensial Keamanan**: Kueri profil pengguna di `main` mencoba membaca spesimen tanda tangan dan hash PIN langsung dari tabel `students` dan `lecturers`, mengabaikan tabel ternormalisasi `user_signature_credentials` (ADR 0005).

Jika konflik ini diselesaikan secara parsial tanpa harmonisasi arsitektural, modul Master Admin akan mengalami *runtime exception* (`PDOException: Base table or view not found: verification_steps`) pada basis data `signet_v2`, sementara alur persuratan utama berisiko mengalami regresi struktural.

---

## Solution

Menyelesaikan konflik penggabungan secara menyeluruh dengan mengadopsi 100% fitur fungsional antarmuka Master Admin dari branch `main`, sembari merefaktor lapisan kueri dan modelnya agar beroperasi di atas arsitektur basis data `signet_v2` yang bersih dan ternormalisasi:

1. **Pengakuan Resmi Peran `master_admin`**: Memperluas enum otentikasi `users.role` pada `signet_v2` menjadi 4 peran mutlak: `'mahasiswa'`, `'dosen'`, `'staff_tu'`, dan `'master_admin'` (tanpa mengembalikan role usang `verifikator`/`penandatangan`).
2. **Harmonisasi Skema Master Admin ke `signet_v2`**: 
   - Memasukkan tabel-tabel baru admin (`admins`, `positions`, `position_history`, `lecturer_affiliations`, `admin_import_batches`) secara permanen ke dalam `database/schema_v2.sql`.
   - Mengintegrasikan kolom pelengkap kelembagaan pada `academic_units` (`letter_format`, `degree_level`, `admin_user_id`, `is_active`) dan pelengkap audit pada `audit_logs` (`academic_unit_id`, `object_label`, `changes_json`).
   - Melebur berkas parsial `master_admin.sql` dan `seeds_master_admin.sql` ke dalam repositori utama agar skema v2 tetap menjadi *single source of truth*.
3. **Refaktorisasi Kueri Model Admin ke Skema v2**:
   - Menyesuaikan kueri pada `Position.php` agar membaca dan memutasi tabel `document_approval_steps` (menggunakan `approver_user_id` berbasis `users.id`), serta membaca pemohon melalui `documents.applicant_user_id`.
   - Menyesuaikan kueri `User::hasActivity()` agar memvalidasi riwayat dokumen berdasarkan `applicant_user_id`, `created_by`, `document_approval_steps`, dan `signatures`.
   - Menyelaraskan kueri profil pengguna pada `User.php` agar menggabungkan entitas `admins` tanpa merusak keterbacaan `user_signature_credentials`.
4. **Penyempurnaan Perutean & Helper `home_url_for_role`**:
   - Mempertahankan seluruh rute `/admin/*` dengan proteksi middleware `role:master_admin`.
   - Memastikan helper `home_url_for_role()` mengarahkan pengguna secara tepat: `master_admin` ke `/admin/beranda`, `staff_tu` ke `/staff/dashboard`, `dosen` ke `/dosen/beranda`, dan `mahasiswa` ke `/dashboard`.
5. **Verifikasi Kuantitatif Regresi Nol**:
   - Memulihkan data seed kredensial tanda tangan yang sempat ter-comment di `seeds_v2.sql`.
   - Memastikan 10/10 tes unit/integrasi pada `bin/test-workflow.php` lulus 100%.
   - Memastikan seluruh rute GET pada `bin/smoke-test.php` (termasuk rute-rute baru Master Admin) berstatus HTTP 200/302.

---

## User Stories

### Master Admin (Pengelola Sistem Institusi)
1. Sebagai Master Admin, saya ingin masuk ke sistem menggunakan email atau NIP saya dengan kata sandi terenkripsi, agar saya dapat mengelola konfigurasi kelembagaan kampus dengan aman.
2. Sebagai Master Admin, saya ingin diarahkan langsung ke Beranda Master Admin (`/admin/beranda`) setelah login berhasil, agar saya dapat melihat ikhtisar operasional institusi.
3. Sebagai Master Admin, saya ingin melihat kartu statistik (Jumlah Jurusan, Jumlah Prodi, Total Pengguna Aktif/Nonaktif) pada beranda admin, agar saya memiliki visibilitas menyeluruh terhadap entitas akademik.
4. Sebagai Master Admin, saya ingin melihat daftar peringatan jabatan yang kosong atau status PLT yang masa berlakunya mendekati batas akhir pada beranda admin, agar suksesi kepemimpinan pejabat persuratan tidak terganggu.
5. Sebagai Master Admin, saya ingin melihat dan mengelola daftar jurusan institusi (`/admin/jurusan-prodi`), agar struktur departemen akademik selalu mutakhir.
6. Sebagai Master Admin, saya ingin mengatur pola format penomoran surat resmi (`letter_format`) per jurusan, agar penomoran surat otomatis menghasilkan kode unit yang sesuai aturan institusi.
7. Sebagai Master Admin, saya ingin melihat daftar program studi di bawah jurusan tertentu beserta jumlah mahasiswa, dosen, dan status keaktifannya.
8. Sebagai Master Admin, saya ingin menambah program studi baru (`/admin/program-studi`), menentukan jenjang gelar (D3/D4), dan menugaskan staf tata usaha penanggung jawab (`admin_user_id`), agar administrasi prodi baru dapat berjalan.
9. Sebagai Master Admin, saya ingin mengubah atau menonaktifkan program studi yang telah ditutup tanpa menghapus data historisnya (*soft delete / toggle status*).
10. Sebagai Master Admin, saya ingin melihat daftar seluruh akun pengguna institusi lintas peran (`/admin/pengguna`) dengan pemfilteran berbasis kategori (Mahasiswa, Dosen, Admin Prodi, Admin Jurusan, Admin Keuangan, Master Admin).
11. Sebagai Master Admin, saya ingin membuat akun pengguna baru dan mengaitkannya dengan profil entitas yang sesuai (Mahasiswa, Dosen, Staff TU, atau Master Admin).
12. Sebagai Master Admin, saya ingin memetakan multi-afiliasi dosen (`lecturer_affiliations`) ke beberapa unit akademik dengan menentukan prodi basis (*primary unit*), agar dosen yang mengajar lintas jurusan memiliki hak akses yang tepat.
13. Sebagai Master Admin, saya ingin mengimpor data pengguna secara massal menggunakan berkas spreadsheet CSV atau XLSX (`admin_import_batches`), agar pendaftaran mahasiswa baru atau dosen baru berlangsung efisien.
14. Sebagai Master Admin, saya ingin mengaktifkan atau menonaktifkan akun pengguna tertentu dengan satu klik (*toggle status*), agar pengguna yang sudah lulus atau mutasi dapat dibekukan hak aksesnya secara instan.
15. Sebagai Master Admin, saya ingin sistem mencegah penghapusan akun pengguna yang memiliki riwayat dokumen transaksi, tanda tangan resmi, atau penugasan persetujuan (*activity protection guard*), agar integritas audit hukum persuratan tidak rusak.
16. Sebagai Master Admin, saya ingin melihat dan mengelola daftar jabatan struktural institusi (`/admin/jabatan`) beserta nama pemegang jabatan (Dosen), status penugasan (Definitif, PLT, Kosong), dan masa berlakunya.
17. Sebagai Master Admin, saya ingin melihat pratinjau kalkulasi dokumen tertunda yang terdampak jika seorang pejabat struktural diganti (`/admin/jabatan/{id}/impact`), agar saya mengetahui jumlah beban persuratan yang akan dialihkan.
18. Sebagai Master Admin, saya ingin saat pejabat baru ditetapkan pada sebuah jabatan, seluruh antrean verifikasi berkas yang masih menggantung (`document_approval_steps.status = 'pending'`) otomatis dialihkan wewenangnya kepada akun pejabat baru tanpa pembatalan dokumen.
19. Sebagai Master Admin, saya ingin setiap pergantian jabatan struktural dicatat secara kronologis di buku riwayat suksesi (`position_history`) lengkap dengan jumlah dokumen terdampak dan akun pengubah, agar akuntabilitas kelembagaan terpelihara.
20. Sebagai Master Admin, saya ingin menelusuri log audit sistem (`/admin/log-audit`) dengan filter pengguna, unit kerja, jenis tindakan, dan rentang tanggal, agar setiap aktivitas persuratan dan konfigurasi sistem dapat diaudit secara transparan.

### Peran Eksisting (Preservasi Tanpa Regresi)
21. Sebagai Mahasiswa, saya ingin tetap dapat login dengan lancar, melihat dashboard akademik saya, mengajukan surat, mengunggah draf revisi berkas, dan membubuhkan tanda tangan mandiri dengan validasi PIN 6 digit tanpa terpengaruh oleh modul Master Admin.
22. Sebagai Dosen, saya ingin tetap login menggunakan satu peran terpadu (`role: dosen`), melihat antrean verifikasi (ACC) dan tanda tangan resmi institusi, serta mengajukan permohonan surat dinas ke Staff TU tanpa konflik hak akses.
23. Sebagai Staff TU, saya ingin tetap dapat memeriksa antrean dokumen prodi saya, meneruskan dokumen ke pejabat, membuat surat atas nama pihak lain, mengelola master jenis dokumen, dan menelusuri buku besar arsip resmi tanpa gangguan skema.
24. Sebagai Pengembang Sistem, saya ingin skrip pengujian otomatis `bin/test-workflow.php` dan `bin/smoke-test.php` lulus 100% sebagai jaminan mutu bahwa integrasi Master Admin tidak merusak fungsionalitas yang telah dibangun sebelumnya.

---

## Implementation Decisions

### 1. Konsolidasi 4 Peran Otentikasi Tunggal (ADR 0001 & Skema v2)
Sistem SIGNET menetapkan tepat **empat peran otentikasi mutlak**:
```sql
ALTER TABLE users 
MODIFY COLUMN role ENUM('mahasiswa', 'dosen', 'staff_tu', 'master_admin') NOT NULL;
```
- Menolak keras pengembalian role legacy `verifikator` dan `penandatangan`. Hak verifikasi dan penandatanganan dokumen tetap bersifat situasional/fungsional yang ditentukan oleh baris penugasan pada `document_approval_steps`.
- Seluruh rute Dosen pada `config/routes.php` tetap diproteksi dengan `role:dosen`.

### 2. Integrasi Skema Master Admin ke Basis Data `signet_v2`
Tabel-tabel Master Admin berikut diintegrasikan ke dalam `database/schema_v2.sql` dan basis data aktif `signet_v2`:
1. `admins`: Profil personal master admin (`id`, `user_id`, `nip`, `name`, `phone`, `created_at`, `updated_at`).
2. `positions`: Master jabatan struktural (`id`, `name`, `academic_unit_id`, `lecturer_id`, `status` ENUM('definitif','plt','kosong'), `start_date`, `end_date`).
3. `position_history`: Rekaman suksesi jabatan (`id`, `position_id`, `previous_lecturer_id`, `new_lecturer_id`, `status`, `start_date`, `end_date`, `affected_documents_count`, `notes`, `changed_by`).
4. `lecturer_affiliations`: Pemetaan penugasan dosen ke unit akademik (`id`, `lecturer_id`, `academic_unit_id`, `is_primary`).
5. `admin_import_batches`: Jejak batch impor data pengguna (`id`, `file_name`, `total_rows`, `valid_rows`, `invalid_rows`, `status`, `notes`, `created_by`).
6. Kolom pelengkap `academic_units`: `letter_format`, `degree_level`, `admin_user_id`, `is_active`.
7. Kolom pelengkap `audit_logs`: `academic_unit_id`, `object_label`, `changes_json`.

### 3. Refaktorisasi Model `Position.php` ke Skema v2
Model `Position` disesuaikan agar bekerja penuh di atas skema v2:
- **Penghitungan Dokumen Tertunda (`getAllWithDetails`)**:
  Mengganti referensi tabel `verification_steps` menjadi `document_approval_steps` dengan mencocokkan `approver_user_id` ke akun user milik dosen pemegang jabatan.
- **Kalkulasi Dokumen Terdampak (`getImpactedDocuments`)**:
  Mengganti join kolom sparse `documents.student_id` menjadi `documents.applicant_user_id` di mana `documents.applicant_type = 'mahasiswa'`.
- **Pengalihan Wewenang Otomatis (`updateWithHistory`)**:
  Saat terjadi pergantian pejabat struktural pada jabatan tertentu, pembaruan tahapan persetujuan yang berstatus `pending` dieksekusi terhadap `document_approval_steps`:
  ```sql
  UPDATE document_approval_steps
  SET approver_user_id = :new_user_id
  WHERE approver_user_id = :old_user_id AND status = 'pending'
  ```

### 4. Perlindungan Data dan Refaktorisasi `User::hasActivity()`
Metode `hasActivity(int $userId)` pada `app/Models/User.php` disesuaikan agar mengecek riwayat aktivitas pada tabel-tabel v2:
```sql
SELECT COUNT(*) FROM (
    SELECT id FROM documents WHERE applicant_user_id = :u1 OR created_by = :u2
    UNION ALL
    SELECT id FROM document_approval_steps WHERE approver_user_id = :u3
    UNION ALL
    SELECT id FROM signatures WHERE user_id = :u4
    UNION ALL
    SELECT id FROM positions WHERE lecturer_id = (SELECT id FROM lecturers WHERE user_id = :u5)
) AS activity
```
Jika akun memiliki rekaman pada salah satu entitas di atas, sistem Master Admin menolak penghapusan permanen dan menyarankan penonaktifan akun (*soft disable*).

### 5. Standardisasi Pengalihan Beranda (`home_url_for_role`)
Fungsi global `home_url_for_role(?string $role)` pada `app/Helpers/functions.php` distandarisasi untuk memetakan halaman awal secara deterministik:
- `'master_admin'` $\rightarrow$ `/admin/beranda`
- `'staff_tu'` $\rightarrow$ `/staff/dashboard`
- `'dosen'` $\rightarrow$ `/dosen/beranda`
- `'mahasiswa'` atau lainnya $\rightarrow$ `/dashboard`

Fungsi ini dikonsumsi secara konsisten oleh `AuthController::login`, `Middleware` (saat pengguna terotentikasi mengakses halaman tamu `/login`), `DashboardController::index`, dan komponen `breadcrumb.php`.

### 6. Konsolidasi Sumber Kebenaran Basis Data (Single Source of Truth)
- Berkas migrasi parsial `database/master_admin.sql` dan `database/seeds_master_admin.sql` dihapus dari direktori proyek setelah seluruh definisinya terintegrasi rapi ke dalam `database/schema_v2.sql` dan `database/seeds_v2.sql`.
- Repositori hanya memelihara berkas skema tunggal `database/schema_v2.sql` dan benih data `database/seeds_v2.sql`.

---

## Testing Decisions

### 1. Prinsip Pengujian
- Pengujian difokuskan pada integritas data transaksional, ketiadaan kesalahan sintaks/SQL (`PDOException`), dan ketercapaian seluruh endpoint HTTP via kode respons standar (HTTP 200 OK atau 302 Redirect).
- Seluruh pengujian otomatis dijalankan secara mandiri melalui antarmuka Command Line Interface (CLI) tanpa memerlukan dependensi server web eksternal yang rumit.

### 2. Lapisan Pengujian Otomatis

#### A. Rangkaian Pengujian Logika Transaksi Persuratan (`bin/test-workflow.php`)
- **Tujuan**: Memastikan alur inti persuratan institusi tidak mengalami degradasi setelah integrasi modul admin.
- **Cakupan Tes**:
  1. Unit Test Penomoran Surat (`LetterNumberServiceTest`): Format string unit, sequence counter, dan penguncian baris `SELECT FOR UPDATE`.
  2. Integration Test Alur Siklus Dokumen (`DocumentWorkflowTest`): Siklus penuh pengajuan pejabat, siklus revisi berkas *append-only*, pembatalan & penolakan, penandatanganan mandiri (*self-sign*), validasi PIN keamanan, dan uji pembatalan transaksi atomik (*atomic rollback*).
- **Target**: 10 dari 10 kasus uji berstatus lolos 100% (*passed*).

#### B. Skrip Pengujian Rute HTTP Terpadu (`bin/smoke-test.php`)
- **Tujuan**: Memvalidasi seluruh rute GET yang terdaftar pada `config/routes.php` untuk seluruh peran pengguna sistem.
- **Skenario Pengujian**:
  1. Sesi Tamu (Guest): Akses halaman login, register, dan verifikasi publik.
  2. Sesi Mahasiswa (`mahasiswa@politeknik.ac.id`): Akses beranda, dokumen saya (in-progress, revision, completed, self-signed), rincian dokumen, template, dan pengaturan.
  3. Sesi Dosen (`verifikator@politeknik.ac.id` / `dosen@politeknik.ac.id`): Akses beranda dosen, antrean ACC, antrean tanda tangan, permohonan langsung mahasiswa, riwayat, minta surat, dan pengaturan.
  4. Sesi Staff TU (`stafftu@politeknik.ac.id`): Akses beranda staf, antrean dokumen prodi, pengajuan atas nama, pengajuan massal, jenis dokumen, template versi, buku besar arsip, permintaan dosen, dan log sistem.
  5. Sesi Master Admin (`admin@politeknik.ac.id`): Akses beranda admin, jurusan & prodi, program studi, pengguna, jabatan, dampak jabatan, dan log audit admin.
- **Target**: 0 rute berstatus error (100% rute GET mengembalikan HTTP 200 atau HTTP 302 yang sah).

### 3. Pengujian Manual Berbasis Akun Seed
Verifikasi visual dan klik tombol pada antarmuka peramban dilakukan menggunakan akun seed standar:
- **Master Admin**: `admin@politeknik.ac.id` (Kata sandi: `password123` / `123456`, NIP: `198001012005011001`)
- **Staff TU**: `stafftu@politeknik.ac.id` (NIP: `198501012010121001`, Kata sandi: `123456`)
- **Dosen Verifikator / Kaprodi**: `verifikator@politeknik.ac.id` (NIP: `197505052003122002`, PIN: `123456`)
- **Dosen Penandatangan / Kajur**: `dosen@politeknik.ac.id` (NIP: `197002021998031001`, PIN: `123456`)
- **Mahasiswa**: `mahasiswa@politeknik.ac.id` (NIM: `4332301001`, PIN: `123456`)

---

## Out of Scope

Hal-hal berikut secara tegas berada di luar cakupan spesifikasi ini (*Out of Scope*):
1. **Perubahan Desain Grafis / CSS / Figma Master Admin**: Tidak ada perombakan tata letak komponen atau modifikasi berkas CSS/JS Master Admin yang sudah selesai di PR #17, kecuali jika diperlukan perbaikan bug fungsional minor.
2. **Integrasi Single Sign-On (SSO) Eksternal / LDAP Kampus**: Autentikasi Master Admin tetap berbasis hash Bcrypt lokal pada tabel `users`.
3. **Modifikasi Logika Bisnis Persuratan**: Tidak mengubah aturan alur dokumen, rumus penomoran surat dinas, atau aturan tanda tangan elektronik yang telah disepakati pada tiket 00 s.d. 13.
4. **Fitur Ekspor PDF Laporan Master Admin**: Pembuatan modul generator PDF khusus laporan admin berada di luar ruang lingkup spesifikasi ini.

---

## Further Notes

### Analisis Risiko & Mitigasi

| Potensi Risiko | Tingkat Dampak | Strategi Mitigasi Teknis |
|---|---|---|
| **SQL Exception pada Halaman Jabatan**: Kueri antrean terdampak di `Position.php` memicu error karena tabel `verification_steps` tidak ditemukan. | Kritis | Seluruh kueri pada `Position.php` dialihkan ke `document_approval_steps` dengan pemetaan kolom yang tepat sebelum kode digabungkan. |
| **Kegagalan Verifikasi PIN pada Test Suite**: Kasus uji `testPejabatSubmissionCycle` gagal karena data seed PIN di `user_signature_credentials` kosong/ter-comment. | Tinggi | Data seed kredensial pada `seeds_v2.sql` dipulihkan dan dieksekusi ulang ke basis data `signet_v2` sebelum menjalankan test runner. |
| **Kebocoran Akses Antar Peran**: Akun selain Master Admin dapat membuka menu konfigurasi kampus `/admin/*`. | Tinggi | Rute `/admin/*` diisolasi ketat di `config/routes.php` menggunakan middleware `['auth', 'role:master_admin']`. |
| **Data Orfan pada Penggantian Jabatan**: Pergantian pejabat meninggalkan langkah dokumen tanpa penanggung jawab. | Sedang | Mekanisme `reassign` pada `updateWithHistory()` mengalihkan ID verifikator langkah yang masih `pending` secara atomik dalam satu blok transaksi database. |
