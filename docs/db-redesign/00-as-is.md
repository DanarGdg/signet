# Analisis Sistem As-Is Basis Data SIGNET

Dokumen ini mendokumentasikan hasil audit menyeluruh arsitektur basis data, query model/controller, dan antarmuka (views) dari aplikasi SIGNET (Sistem Informasi Generasi & Tanda Tangan Elektronik Terintegrasi).

---

## Bagian A: Peta Tabel (Database & Query Audit)

Sumber referensi skema:
1. `database/schema.sql` (16 tabel awal + definisi awal permintaan_dosen)
2. `database/migrations/2026-11-14_documents_on_behalf.sql` (modifikasi kolom pengajuan atas nama di `documents`)
3. `database/permintaan_dosen_setup.sql` (redefinisi tabel `permintaan_dosen` dan penambahan `lampiran_permintaan_dosen`)
4. Seluruh model, controller, helper, dan service di dalam direktori `app/`

---

### 1. `academic_units` (Unit Akademik / Jurusan & Prodi)
* **Definisi Kolom (`schema.sql`):** `id`, `name`, `code`, `type` (`ENUM('jurusan', 'prodi')`), `parent_id`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Services/LetterNumberService.php` (SELECT code)
  * `app/Models/User.php` (JOIN nama unit/prodi untuk mahasiswa, dosen, staff)
  * `app/Models/Submission.php` (JOIN unit prodi mahasiswa)
  * `app/Models/StaffSubmission.php` (SELECT prodi bawahan jurusan, JOIN unit)
  * `app/Models/PermintaanDosen.php` (JOIN unit dosen pengaju)
  * `app/Models/DocumentType.php` (JOIN unit jenis dokumen)
  * `app/Models/DocumentTemplate.php` (JOIN unit template)
  * `app/Models/Document.php` (JOIN unit pengaju & penandatangan)
  * `app/Controllers/Staff/DocumentQueueController.php` (JOIN unit)
* **File yang Menulis:** *Tidak ada* (tidak ada fitur CRUD untuk unit akademik di kode aplikasi; hanya diisi via seeder).
* **Status Kolom & Sinkronisasi:**
  * `created_at`, `updated_at` tidak pernah dibaca.
  * Bersih dan sinkron sebagai master data hierarki (`jurusan` -> `prodi`).

---

### 2. `users` (Akun Pengguna Sistem)
* **Definisi Kolom (`schema.sql`):** `id`, `email`, `password`, `role` (`ENUM('mahasiswa','staff_tu','verifikator','penandatangan')`), `is_active`, `created_at`, `updated_at`.
* **Definisi Kolom (`permintaan_dosen_setup.sql`):** Mengasumsikan `users` memiliki kolom `name`, `nim_nip`, `academic_unit_id`, `phone` (terlihat dari query `INSERT INTO users (id, name, email, password, role, nim_nip, academic_unit_id, phone, is_active)`).
* **File yang Membaca:**
  * `app/Models/User.php` (`findByNimOrEmail`, `findProfile`, `getStudents`, `getSignersAndVerifiers`)
  * `app/Models/Document.php` (JOIN email submitter)
  * `app/Models/StaffSubmission.php` (JOIN status aktif dosen/mahasiswa)
  * `app/Models/DocumentVersion.php` (JOIN uploader file)
  * `app/Models/DocumentTemplate.php` (JOIN uploader template)
  * `app/Controllers/AuthController.php` (autentikasi login)
* **File yang Menulis:**
  * `app/Models/User.php` -> `registerStudent()` (INSERT ke `users`)
* **Status Kolom & Sinkronisasi:**
  * **DESINKRONISASI KRITIS**: `permintaan_dosen_setup.sql` berasumsi profil personal (`name`, `nim_nip`, `phone`, `academic_unit_id`) disimpan di tabel `users`. Namun `schema.sql` menormalisasikannya ke tabel turunan (`students`, `lecturers`, `staff`).
  * **Role Desync**: Di kode rute dan controller banyak menggunakan `role:dosen`, namun di enum database `role` hanya ada `'verifikator'` dan `'penandatangan'`. Controller mengatasinya dengan pengecekan ganda (`in_array($role, ['dosen', 'verifikator', 'penandatangan'])`).

---

### 3. `students` (Profil Mahasiswa)
* **Definisi Kolom (`schema.sql`):** `id`, `user_id`, `nim`, `name`, `academic_unit_id`, `semester`, `class_name`, `entry_year`, `phone`, `signature_image`, `pin_hash`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Models/User.php` (profil login & daftar mahasiswa)
  * `app/Models/Submission.php` (validasi kepemilikan dokumen)
  * `app/Models/StaffSubmission.php` (pencarian pemohon mahasiswa untuk pengajuan atas nama)
  * `app/Models/Document.php` (identitas pemohon pada antrean, detail, dan verifikasi)
  * `app/Models/DosenDashboard.php` (nama pemohon)
  * `app/Controllers/Staff/DocumentQueueController.php` (nama & kelas mahasiswa)
* **File yang Menulis:**
  * `app/Models/User.php` -> `registerStudent()` (INSERT)
  * `app/Models/User.php` -> `updatePin()` (UPDATE `pin_hash`)
  * `app/Models/User.php` -> `updateSignature()` (UPDATE `signature_image`)
* **Status Kolom & Sinkronisasi:**
  * `entry_year` tidak pernah dibaca atau ditulis oleh controller/view mana pun.
  * `signature_image` dan `pin_hash` diduplikasi di tabel `students` dan `lecturers`.

---

### 4. `lecturers` (Profil Dosen / Verifikator / Penandatangan)
* **Definisi Kolom (`schema.sql`):** `id`, `user_id`, `nip`, `nidn`, `name`, `academic_unit_id`, `position`, `phone`, `signature_image`, `pin_hash`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Models/User.php` (profil login & verifikasi PIN)
  * `app/Models/StaffSubmission.php` (daftar penandatangan & verifikator)
  * `app/Models/PermintaanDosen.php` (nama & prodi dosen peminta surat)
  * `app/Models/DocumentType.php` (penandatangan per unit)
  * `app/Models/Document.php` (identitas pejabat penandatangan & pengaju atas nama dosen)
  * `app/Models/DosenDashboard.php` (filter `signer_id`, verifier)
  * `app/Controllers/Staff/DocumentQueueController.php` (dropdown rute pejabat)
* **File yang Menulis:**
  * `app/Models/User.php` -> `updatePin()` (UPDATE `pin_hash`)
  * `app/Models/User.php` -> `updateSignature()` (UPDATE `signature_image`)
  * *Tidak ada INSERT/DELETE di kode aplikasi* (diasumsikan akun dosen di-seed atau dibuat oleh admin institusi).
* **Status Kolom & Sinkronisasi:**
  * `nidn` tidak pernah dibaca atau dipakai pada UI.
  * Terjadi kebingungan relasi ID: beberapa query menggunakan `lecturers.id`, sementara beberapa fitur mengoper `users.id` (lihat tabel `permintaan_dosen`).

---

### 5. `staff` (Profil Staff Tata Usaha)
* **Definisi Kolom (`schema.sql`):** `id`, `user_id`, `nip`, `name`, `academic_unit_id`, `service_category`, `phone`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Models/User.php` (profil login)
  * `app/Models/Document.php` (pemeriksa dokumen `staff_id`)
  * `app/Models/StaffSubmission.php` (unit kerja staff yang sedang login)
  * `app/Models/DocumentType.php` (pemeriksa per prodi)
  * `app/Models/DocumentVersion.php` (uploader revisi admin)
* **File yang Menulis:** *Tidak ada* (hanya melalui seeder database).
* **Status Kolom & Sinkronisasi:**
  * `service_category` tidak terpakai secara fungsional.

---

### 6. `document_types` (Master Jenis Dokumen)
* **Definisi Kolom (`schema.sql`):** `id`, `name`, `code`, `category` (`ENUM('pejabat','langsung_dosen','tanda_tangan_mandiri')`), `academic_unit_id`, `requires_letter_number`, `description`, `is_active`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Models/DocumentType.php` (`getActiveTypes`, `getTypeWithRoute`)
  * `app/Models/Submission.php` (validasi jenis surat saat diajukan)
  * `app/Models/StaffSubmission.php` (dropdown jenis surat staff)
  * `app/Models/PermintaanDosen.php` (nama jenis surat)
  * `app/Models/DocumentTemplate.php` (relasi template)
  * `app/Models/Document.php` (nama jenis surat pada antrean & arsip)
* **File yang Menulis:**
  * **TIDAK ADA QUERY INSERT/UPDATE KE MYSQL**:
    Di `app/Controllers/Staff/DocumentTypeController.php`, method `store()`, `update()`, `destroy()`, dan `toggleStatus()` justru menyimpan perubahan ke array sesi `$_SESSION['staff_custom_doc_types']` dan `$_SESSION['staff_deleted_doc_types']`, bukan menulis ke tabel `document_types`.
* **Status Kolom & Sinkronisasi:**
  * **DESINKRONISASI FITUR**: Fitur kelola jenis dokumen oleh Staff TU bekerja secara *in-memory* (Session mock) dan tidak pernah tersimpan permanen ke MySQL.

---

### 7. `document_templates` (Master Template Dokumen)
* **Definisi Kolom (`schema.sql`):** `id`, `document_type_id`, `academic_unit_id`, `name`, `description`, `file_path`, `version`, `uploaded_by`, `is_active`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Models/DocumentTemplate.php` (`getTemplatesForUser` membaca MySQL untuk Mahasiswa)
  * `app/Models/StaffSubmission.php` (ambil file template saat staff membuatkan draf)
* **File yang Menulis:**
  * **TIDAK ADA QUERY INSERT/UPDATE KE MYSQL**:
    Di `app/Controllers/Staff/TemplateController.php`, aksi upload template baru dan upload versi baru disimpan ke `$_SESSION['staff_template_versions']`.
    Selain itu, di `DocumentTemplate::ensureVersionsTable()`, kode mencoba mengeksekusi DDL runtime tabel tak tercatat `document_template_versions`.
* **Status Kolom & Sinkronisasi:**
  * Mahasiswa membaca dari database `document_templates`, tetapi Staff TU mengunggah dan mengelola versi di dalam `$_SESSION`. Akibatnya, template baru yang diunggah staff tidak pernah masuk ke database mahasiswa.

---

### 8. `approval_routes` (Alur Verifikasi Standar per Jenis Dokumen)
* **Definisi Kolom (`schema.sql`):** `id`, `document_type_id`, `step_order`, `role_type` (`ENUM('staff_tu','verifikator','penandatangan')`), `role_label`, `action_type` (`ENUM('verify','sign')`), `assigned_lecturer_id`, `created_at`.
* **File yang Membaca:**
  * `app/Models/Submission.php` (auto-generate tahapan `verification_steps` saat mahasiswa mengajukan surat)
  * `app/Models/StaffSubmission.php` (ambil alur default untuk jenis dokumen)
  * `app/Controllers/Staff/DocumentQueueController.php` (pembacaan tahapan default)
  * `app/Controllers/Staff/DocumentActionController.php` (generate langkah verifikasi jika dokumen belum memiliki langkah)
* **File yang Menulis:** *Tidak ada* (hanya dibaca; konfigurasi alur dinamis saat ini diatur langsung pada `verification_steps`).
* **Status Kolom & Sinkronisasi:** Sinkron dengan `schema.sql`.

---

### 9. `staff_assignments` (Penugasan Staff TU per Kategori / Unit)
* **Definisi Kolom (`schema.sql`):** `id`, `user_id`, `academic_unit_id`, `service_category`, `is_active`, `created_at`.
* **File yang Membaca:** *TIDAK ADA*.
* **File yang Menulis:** *TIDAK ADA*.
* **Status Kolom & Sinkronisasi:**
  * **TABEL TIDAK PERNAH DIGUNAKAN (DEAD CODE/DEAD TABLE)**. Sama sekali tidak ada baris kode di `app/` yang menyentuh tabel ini.

---

### 10. `documents` (Tabel Transaksi Utama Dokumen)
* **Definisi Kolom (`schema.sql` & Migrasi 2026-11-14):**
  `id`, `submission_code`, `title`, `subject`, `document_type_id`, `student_id` (NULLable), `staff_id` (NULLable), `signer_id` (NULLable), `on_behalf_type` (`ENUM('student','lecturer','internal')`), `on_behalf_lecturer_id` (NULLable), `route_type` (`ENUM('pejabat','langsung_dosen','tanda_tangan_mandiri')`), `status` (`ENUM('draft','checking_staff','in_verification','waiting_signature','signed','rejected','revision_needed')`), `current_step`, `is_route_customized`, `file_path`, `letter_number`, `rejection_reason`, `notes`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Models/Document.php` (antrean staff, dokumen mahasiswa, aksi dosen, riwayat, detail, verifikasi)
  * `app/Models/Submission.php`
  * `app/Models/DosenDashboard.php`
  * `app/Models/ArsipSurat.php` (mendeklarasikan `$table = 'documents'`, namun isinya fallback dummy)
  * Seluruh controller transaksi (`DocumentQueueController`, `MyDocumentController`, `ActionController`, dll.)
* **File yang Menulis:**
  * `app/Models/Submission.php` -> `createSubmission()` (INSERT)
  * `app/Models/StaffSubmission.php` -> `create()` (INSERT pengajuan oleh staff)
  * `app/Controllers/Staff/BatchSubmissionController.php` (INSERT batch)
  * `app/Controllers/Mahasiswa/SelfSignController.php` (INSERT/UPDATE dokumen mandiri)
  * `app/Controllers/Dosen/SelfSignController.php` (INSERT/UPDATE dokumen mandiri)
  * `app/Controllers/Staff/DocumentActionController.php` (UPDATE status, current_step, file_path, rejection_reason, alur)
  * `app/Controllers/Dosen/ActionController.php` (UPDATE status, current_step, file_path)
  * `app/Controllers/Mahasiswa/MyDocumentController.php` -> `reupload()` (UPDATE file_path, status kembali ke `checking_staff`)
* **Status Kolom & Sinkronisasi:**
  * `letter_number`: Sangat jarang terisi otomatis. View sering menggunakan fallback string palsu (`$doc['letter_number'] ?? 'PNJ/TI/' . date('Y') . '/' . str_pad($doc['id'], 4, '0', STR_PAD_LEFT)`).
  * Status mismatch: Enum status di database hanya 7 nilai (`draft`, `checking_staff`, `in_verification`, `waiting_signature`, `signed`, `rejected`, `revision_needed`). Tetapi view dan controller lain sering mengasumsikan status seperti `menunggu_ttd`, `selesai`, `dibatalkan`, `needs-review`.

---

### 11. `document_versions` (Riwayat Versi Berkas Dokumen)
* **Definisi Kolom (`schema.sql`):** `id`, `document_id`, `version_number`, `file_path`, `file_size`, `uploaded_by`, `change_notes`, `is_final`, `created_at`.
* **File yang Membaca:**
  * `app/Models/DocumentVersion.php` (`getByDocument`, `getLatestVersion`, `hasVersionHistory`)
  * `app/Models/Document.php` (`reupload`, `getDocumentWithDetails`)
* **File yang Menulis:**
  * `app/Models/Submission.php` (INSERT versi 1 saat pengajuan awal mahasiswa)
  * `app/Models/StaffSubmission.php` (INSERT versi 1 saat pengajuan staff)
  * `app/Models/Document.php` -> `reupload()` (INSERT versi 2+ saat mahasiswa upload perbaikan)
  * `app/Controllers/Staff/BatchSubmissionController.php` (INSERT versi 1 batch)
* **Status Kolom & Sinkronisasi:**
  * Kolom `is_final` selalu bernilai default 0 dan jarang di-update ke 1. Berfungsi baik untuk histori revisi.

---

### 12. `verification_steps` (Tahapan Verifikasi Multi-Level Dokumen)
* **Definisi Kolom (`schema.sql`):** `id`, `document_id`, `step_order`, `verifier_id` (FK ke `lecturers.id`), `role_label`, `action_type` (`ENUM('verify','sign')`), `status` (`ENUM('pending','approved','rejected')`), `rejection_reason`, `verified_at`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Models/DosenDashboard.php` (hitung dokumen menunggu ACC & TTD dosen)
  * `app/Models/Document.php` (`getTimeline`, `getStepByOrder`)
  * `app/Controllers/Staff/DocumentActionController.php` (cek tahapan berjalan)
  * `app/Controllers/Dosen/ActionController.php` (validasi giliran pejabat)
* **File yang Menulis:**
  * `app/Models/Submission.php` (INSERT tahapan dari approval_routes)
  * `app/Models/StaffSubmission.php` (INSERT tahapan kustom staff)
  * `app/Controllers/Staff/DocumentActionController.php` (INSERT atau DELETE+INSERT saat rute diubah)
  * `app/Controllers/Staff/BatchSubmissionController.php` (INSERT)
  * `app/Controllers/Dosen/ActionController.php` (UPDATE `status = 'approved'/'rejected'`, `verified_at = NOW()`)
* **Status Kolom & Sinkronisasi:** Sinkron dan aktif digunakan sebagai state machine alur verifikasi dokumen.

---

### 13. `signatures` (Log Penandatanganan Digital & Mandiri)
* **Definisi Kolom (`schema.sql`):** `id`, `document_id`, `user_id` (FK ke `users.id`), `signature_type` (`ENUM('digital','self_sign')`), `signed_at`, `ip_address`.
* **File yang Membaca:**
  * `app/Models/DosenDashboard.php` (statistik penandatanganan bulan ini)
  * `app/Models/Document.php` (`getSignatures`, `getLecturerHistory`)
  * `app/Controllers/VerificationController.php` (menampilkan bukti tanda tangan pada halaman verifikasi publik)
  * `app/Controllers/Staff/DocumentQueueController.php`
* **File yang Menulis:**
  * `app/Controllers/Dosen/ActionController.php` (INSERT saat dosen tanda tangan dokumen alur)
  * `app/Controllers/Dosen/SelfSignController.php` (INSERT tanda tangan mandiri dosen)
  * `app/Controllers/Mahasiswa/SelfSignController.php` (INSERT tanda tangan mandiri mahasiswa)
* **Status Kolom & Sinkronisasi:** Sinkron dan konsisten.

---

### 14. `audit_logs` (Rekam Jejak Aktivitas Sistem)
* **Definisi Kolom (`schema.sql`):** `id`, `user_id` (NULLable), `document_id` (NULLable), `action`, `description`, `ip_address`, `created_at`.
* **File yang Membaca:**
  * `app/Controllers/Staff/ActivityLogController.php` (tampilan log aktivitas sistem di dashboard Staff TU)
* **File yang Menulis:**
  * `app/Helpers/AuditLog.php` -> `log()` (INSERT)
  * Dipanggil aktif oleh `AuthController`, `SubmissionController`, `MyDocumentController`, `SelfSignController`, `SettingsController`, `BatchSubmissionController`, dan `DocumentActionController`.
* **Status Kolom & Sinkronisasi:** Berjalan aktif dan sangat baik.

---

### 15. `letter_numbers` (Alokasi Nomor Surat Resmi)
* **Definisi Kolom (`schema.sql`):** `id`, `document_id`, `academic_unit_id`, `number_format`, `sequence_number`, `year`, `allocated_by` (FK ke `staff.id`), `allocated_at`.
* **File yang Membaca:**
  * `app/Services/LetterNumberService.php` (SELECT sequence tertinggi)
* **File yang Menulis:**
  * `app/Services/LetterNumberService.php` (INSERT nomor baru)
* **Status Kolom & Sinkronisasi:**
  * **DEAD CODE / LOGIKA TIDAK PERNAH DIPANGGIL**:
    Class `LetterNumberService` dan metodenya `allocate()` ada dan lengkap, tetapi **tidak ada satu pun controller atau model yang pernah memanggilnya**. Akibatnya, tabel `letter_numbers` kosong dan nomor surat resmi tidak pernah dialokasikan melalui tabel ini.

---

### 16. `notifications` (Notifikasi Pengguna)
* **Definisi Kolom (`schema.sql`):** `id`, `user_id`, `document_id`, `title`, `message`, `is_read`, `created_at`.
* **File yang Membaca:**
  * `app/Models/Notification.php` (`getRecentByUser`, `getUnreadCount`, `markAllAsRead`)
  * `app/Controllers/NotificationController.php` (API JSON untuk lonceng topbar & drawer notifikasi dosen)
* **File yang Menulis:**
  * `app/Models/Submission.php` (INSERT notifikasi untuk Staff TU)
  * `app/Models/StaffSubmission.php` (INSERT notifikasi untuk Verifikator)
  * `app/Controllers/Staff/DocumentActionController.php` (INSERT saat dokumen diteruskan ke dosen atau dikembalikan ke mahasiswa)
  * `app/Controllers/Staff/BatchSubmissionController.php` (INSERT)
  * `app/Models/Notification.php` -> `markAllAsRead()` (UPDATE `is_read = 1`)
* **Status Kolom & Sinkronisasi:** Sinkron dan aktif digunakan.

---

### 17. `permintaan_dosen` (Permintaan Pembuatan Surat dari Dosen ke Staff TU)
* **Definisi Kolom (`schema.sql`):**
  `id`, `request_code`, `title`, `document_type_id`, `requester_id` (FK ke `lecturers.id`), `target_recipient`, `purpose`, `activity_date`, `needed_by`, `directed_to`, `signer_role`, `requester_note`, `status` (`ENUM('baru','diproses','selesai','ditolak')`), `created_at`, `updated_at`.
* **Definisi Kolom Pengganti (`permintaan_dosen_setup.sql`):**
  `id`, `request_code`, `title`, `document_type_id`, `document_type_category`, `requester_id` (FK ke `users.id`!), `assigned_staff_id` (FK ke `users.id`), `assigned_staff_name`, `target_recipient`, `purpose`, `activity_date`, `needed_by`, `directed_to`, `signer_role`, `requester_note`, `status` (`ENUM('baru','diproses','menunggu_info','selesai','dialihkan')`), `sent_file_path`, `sent_file_name`, `sent_file_size`, `sent_at`, `sent_note`, `is_sent_without_official`, `related_document_id`, `created_at`, `updated_at`.
* **File yang Membaca:**
  * `app/Models/PermintaanDosen.php` (`getList`, `getDetail`, `getDosenRequests`)
  * `app/Controllers/Dosen/MintaSuratController.php`
  * `app/Controllers/Staff/PermintaanDosenController.php`
* **File yang Menulis:**
  * `app/Models/PermintaanDosen.php` -> `createRequest()` (INSERT)
  * `app/Models/PermintaanDosen.php` -> `sendToDosen()` (UPDATE `sent_file_*`, `status = 'selesai'`)
  * `app/Models/PermintaanDosen.php` -> `cancel()` (UPDATE `status = 'dialihkan'`)
* **Status Kolom & Sinkronisasi:**
  * **KONFLIK STRUKTUR PARAH ANTARA DUA FILE SQL**:
    Jika hanya `schema.sql` yang dijalankan, fitur "Minta Surat" dosen dan "Permintaan Dosen" staff akan gagal/error total karena kolom `assigned_staff_id`, `sent_file_path`, `sent_file_name`, `sent_file_size`, `sent_at`, `sent_note`, `is_sent_without_official`, dan `related_document_id` tidak ada di `schema.sql`.
  * **Relasi Ganda `requester_id`**: Di `schema.sql` merujuk ke `lecturers(id)`, di `permintaan_dosen_setup.sql` merujuk ke `users(id)`. Pada `PermintaanDosen.php` baris 376 terpaksa ditulis: `LEFT JOIN lecturers l ON (lr.requester_id = l.id OR lr.requester_id = l.user_id)`.

---

### 18. `lampiran_permintaan_dosen` (Berkas Pendukung Permintaan Dosen)
* **Definisi Kolom (`permintaan_dosen_setup.sql`):** `id`, `request_id`, `file_name`, `file_path`, `file_size`, `file_type`, `uploaded_at`.
* **Status di `schema.sql`:** **TIDAK ADA SAMA SEKALI**.
* **File yang Membaca:**
  * `app/Models/PermintaanDosen.php` (hitung lampiran & ambil detail lampiran)
* **File yang Menulis:**
  * `app/Controllers/Dosen/MintaSuratController.php` -> `store()` (INSERT via `PermintaanDosen::createRequest`)
* **Status Kolom & Sinkronisasi:** Hanya ada jika file `permintaan_dosen_setup.sql` dieksekusi secara terpisah.

---

### Tabel Bayangan / Shadow DDL di Kode
1. **`document_template_versions`**:
   Dibuat secara runtime di `app/Models/DocumentTemplate.php` baris 79 (`CREATE TABLE IF NOT EXISTS`), tetapi tidak ada di berkas skema mana pun.
2. **`lecturer_requests` & `lecturer_request_attachments`**:
   Diperiksa di `app/Models/PermintaanDosen.php` sebagai nama alternatif bahasa Inggris, namun skema aktual menggunakan bahasa Indonesia (`permintaan_dosen`).

---

## Bagian B: Inventaris Layar (Screen Inventory by Role)

### 1. Role Mahasiswa (`role: mahasiswa`)

| Halaman & Rute | View Path | Data Ditampilkan | Field Input | Aksi yang Tersedia | Sumber Tabel & Kolom Saat Ini |
|---|---|---|---|---|---|
| **Beranda Mahasiswa**<br>`GET /dashboard` | `mahasiswa/dashboard/index.php` | • Greeting pengguna & prodi<br>• Kartu metrik (Dalam Proses, Selesai, Perlu Tindakan/Revisi)<br>• Tabel 5 dokumen terakhir (`tracking_number`, nama surat, pemeriksa, penandatangan, status, tgl) | Filter status / pencarian cepat (opsional) | • Klik baris ke detail dokumen<br>• Klik tombol "Ajukan Dokumen"<br>• Klik tombol "Tanda Tangan Mandiri" | • `users`: `email`<br>• `students`: `name`, `nim`, `class_name`<br>• `academic_units`: `name`, `code`<br>• `documents`: `id`, `submission_code`, `title`, `status`, `created_at`<br>• `document_types`: `name`<br>• `staff`: `name`<br>• `lecturers`: `name` |
| **Ajukan Dokumen Baru**<br>`GET /submissions/create`<br>`POST /submissions/store` | `mahasiswa/submissions/create.php` | • Data identitas mahasiswa pemohon<br>• Pilihan jenis dokumen aktif<br>• Diagram preview alur persetujuan & pemeriksa TU<br>• Dropdown dosen tujuan (jika jenis surat "langsung_dosen" atau "lainnya") | • `document_type_id`<br>• `custom_type_name` (bila 'lainnya')<br>• `target_signer_id` (bila dosen langsung)<br>• `title` (perihal/keperluan surat)<br>• `notes` (catatan untuk admin TU)<br>• `document_file` (unggah file PDF, max 5MB) | • Memilih jenis dokumen<br>• Upload/Drop file PDF<br>• Submit pengajuan surat | • `students`: profil pemohon<br>• `academic_units`: nama jurusan/prodi<br>• `document_types`: `id`, `name`, `category`<br>• `approval_routes`: alur langkah default<br>• `staff`: staf TU pemeriksa prodi<br>• `lecturers`: daftar penandatangan<br>*Tulis ke:* `documents`, `document_versions`, `verification_steps`, `notifications`, `audit_logs` |
| **Dokumen Saya — Dalam Proses**<br>`GET /my-documents/in-progress` | `mahasiswa/my-documents/in-progress.php` | • Counter tab (Semua, Menunggu Verifikasi, Menunggu TTD)<br>• Tabel daftar dokumen status `checking_staff`, `in_verification`, `waiting_signature`<br>• Status step alur saat ini & nama verifikator | • Filter status tab<br>• Search bar (keyword)<br>• Dropdown filter jenis surat | • Cari & filter daftar<br>• Klik baris ke detail dokumen | • `documents`: `id`, `submission_code`, `title`, `status`, `current_step`, `created_at`<br>• `document_types`: `name`<br>• `verification_steps`: `role_label`, `status`<br>• `lecturers`: nama verifikator |
| **Dokumen Saya — Perlu Revisi**<br>`GET /my-documents/revision` | `mahasiswa/my-documents/revision.php` | • Daftar dokumen status `revision_needed` atau `rejected`<br>• Catatan alasan penolakan/revisi dari Staff TU / Dosen<br>• Tanggal batas perbaikan | • Filter tab (Semua, Dari Staff TU, Dari Dosen)<br>• Search bar | • Buka modal re-upload perbaikan berkas<br>• Unduh draf lama | • `documents`: `id`, `submission_code`, `title`, `status`, `rejection_reason`, `notes`, `file_path`, `updated_at`<br>• `document_types`: `name` |
| **Dokumen Saya — Selesai**<br>`GET /my-documents/completed` | `mahasiswa/my-documents/completed.php` | • Daftar dokumen status `signed`<br>• Nomor surat resmi (`letter_number`)<br>• Pejabat penandatangan akhir & tanggal selesai | • Search bar<br>• Filter tahun / jenis surat | • Unduh dokumen PDF final bertanda tangan & watermark<br>• Lihat detail & timeline | • `documents`: `id`, `submission_code`, `title`, `status`, `letter_number`, `file_path`, `updated_at`<br>• `document_types`: `name`<br>• `lecturers`: nama pejabat penandatangan |
| **Dokumen Saya — Ditandatangani Sendiri**<br>`GET /my-documents/self-signed` | `mahasiswa/my-documents/self-signed.php` | • Daftar dokumen hasil tanda tangan mandiri (`route_type = 'tanda_tangan_mandiri'`)<br>• Kode pelacakan mandiri, tanggal tanda tangan | • Search bar | • Unduh file PDF hasil ttd mandiri<br>• Lihat pratinjau | • `documents`: `id`, `submission_code`, `title`, `file_path`, `created_at`<br>• `signatures`: `signed_at` |
| **Detail Dokumen Mahasiswa**<br>`GET /my-documents/{id}`<br>`POST /my-documents/{id}/reupload` | `mahasiswa/my-documents/detail.php`<br>`partials/modal-reupload.php` | • Info meta dokumen (kode, jenis, tanggal, nomor surat)<br>• Visual Stepper / Timeline riwayat verifikasi & status<br>• Riwayat versi berkas dokumen (`document_versions`)<br>• Pratinjau berkas PDF | Di modal re-upload:<br>• `new_file` (file PDF revisi)<br>• `reupload_note` (catatan revisi) | • Unduh versi berkas<br>• Buka modal & unggah berkas revisi (`POST reupload`)<br>• Verifikasi keabsahan surat | • `documents`: kolom utama<br>• `document_types`: `name`, `category`<br>• `students`: data pengaju<br>• `verification_steps`: urutan, status, role_label, rejection_reason<br>• `document_versions`: `version_number`, `file_path`, `file_size`, `change_notes`, `created_at` |
| **Katalog Template Dokumen**<br>`GET /templates`<br>`GET /templates/{id}` | `mahasiswa/templates/index.php`<br>`detail.php` | • Daftar kartu template dokumen resmi yang aktif untuk prodi mahasiswa<br>• Nama template, jenis surat, deskripsi, versi, nama pengunggah | • Search keyword<br>• Filter kategori | • Lihat detail template<br>• Unduh berkas template DOCX/PDF<br>• Klik "Gunakan Template Ini" (redirect ke pengajuan) | • `document_templates`: `id`, `name`, `description`, `file_path`, `version`, `uploaded_by`<br>• `document_types`: `name`, `category`<br>• `academic_units`: `id`, `name` |
| **Tanda Tangan Mandiri (Landing & Cek)**<br>`GET /self-sign` | `mahasiswa/self-sign/index.php` | • Status konfigurasi spesimen tanda tangan & PIN akun mahasiswa<br>• Panduan tanda tangan dokumen mandiri | Tidak ada (halaman landing status) | • Buka studio tanda tangan (`/self-sign/create`)<br>• Buka pengaturan TTD/PIN jika belum diatur | • `students`: `signature_image`, `pin_hash` (via `findProfile`) |
| **Studio Tanda Tangan Mandiri**<br>`GET /self-sign/create`<br>`POST /self-sign/upload`<br>`POST /self-sign/verify-pin`<br>`POST /self-sign/sign` | `mahasiswa/self-sign/create.php` | • Canvas interaktif viewer PDF dokumen yang diunggah<br>• Palet elemen tanda tangan yang bisa di-drag & drop ke halaman PDF<br>• Modal konfirmasi PIN 6 digit | • `pdf_file` (unggah dokumen)<br>• Koordinat visual (x, y, page, width, height)<br>• `pin` (input PIN 6 digit) | • Upload berkas PDF<br>• Drag & drop tanda tangan ke posisi tertentu<br>• Verifikasi PIN & proses stamping tanda tangan digital | • `students`: `signature_image`, `pin_hash`<br>*Tulis ke:* `documents`, `signatures`, `audit_logs` |
| **Verifikasi Keabsahan Dokumen**<br>`GET /verification`<br>`POST /verification/check` | `mahasiswa/verification/index.php` | • Status validitas dokumen (Sah / Tidak Ditemukan / Dicabut)<br>• Rincian dokumen: Judul, Nomor Surat, Pengaju, Tanggal Terbit<br>• Bukti Tanda Tangan Digital & Jejak Audit Penandatangan | • `code` (input Nomor Surat / Kode Registrasi / Hash) | • Cek keabsahan kode dokumen | • `documents`: dicocokkan via `submission_code`, `letter_number`, atau `title`<br>• `document_types`: `name`<br>• `students` / `lecturers`: nama pemohon & penandatangan<br>• `signatures`: daftar ttd & waktu sah |
| **Pengaturan Tanda Tangan Mahasiswa**<br>`GET /settings/signature`<br>`POST /settings/signature/save`<br>`POST /settings/signature/delete` | `mahasiswa/settings/signature.php` | • Pratinjau spesimen tanda tangan yang tersimpan saat ini<br>• Pad menggambar tanda tangan (canvas) atau tab upload gambar PNG | • `signature_type` (`draw` atau `upload`)<br>• `signature_data` (Base64 PNG)<br>• `signature_file` (file PNG transparan) | • Gambar tanda tangan di canvas<br>• Upload file gambar tanda tangan<br>• Simpan spesimen / Hapus spesimen | • `students`: `signature_image`<br>*Tulis ke:* `students.signature_image`, `audit_logs` |
| **Pengaturan PIN Keamanan Mahasiswa**<br>`GET /settings/pin`<br>`POST /settings/pin/save` | `mahasiswa/settings/pin.php` | • Status apakah PIN sudah aktif atau belum | • `current_pin` (jika ganti PIN)<br>• `new_pin` (6 digit angka)<br>• `confirm_pin` | • Simpan / perbarui PIN keamanan | • `students`: `pin_hash`<br>*Tulis ke:* `students.pin_hash`, `audit_logs` |

---

### 2. Role Dosen / Verifikator / Penandatangan (`role: dosen, verifikator, penandatangan`)

| Halaman & Rute | View Path | Data Ditampilkan | Field Input | Aksi yang Tersedia | Sumber Tabel & Kolom Saat Ini |
|---|---|---|---|---|---|
| **Beranda / Dashboard Dosen**<br>`GET /dosen/beranda`<br>`GET /dosen/dashboard` | `dosen/dashboard/index.php` | • Kartu statistik: Perlu Tanda Tangan, Perlu ACC/Verifikasi, Dokumen Mahasiswa Langsung, Selesai Bulan Ini<br>• Tabel dokumen prioritas menunggu tindakan (judul, pemohon, waktu tunggu, urgensi) | Tidak ada | • Klik pintasan aksi cepat ke dokumen<br>• Navigasi ke menu terkait | • `documents`: `id`, `submission_code`, `title`, `created_at`, `status`, `signer_id`, `on_behalf_type`<br>• `verification_steps`: `verifier_id`, `status`<br>• `signatures`: count bulan ini<br>• `students` & `lecturers`: nama pemohon |
| **Perlu Tindakan — Tanda Tangan**<br>`GET /dosen/perlu-tindakan/tanda-tangan` | `dosen/perlu-tindakan/tanda-tangan.php` | • Daftar antrean dokumen menunggu tanda tangan dosen (`status = 'waiting_signature'` dan `signer_id = lecturer.id`)<br>• Info pemohon, prodi, tanggal pengajuan, badge urgensi | • Search bar<br>• Filter jenis dokumen | • Klik dokumen untuk membuka viewer telaah & tanda tangan | • `documents`: kolom utama<br>• `students` / `lecturers`: nama pemohon<br>• `document_types`: nama jenis dokumen |
| **Perlu Tindakan — ACC / Verifikasi**<br>`GET /dosen/perlu-tindakan/acc` | `dosen/perlu-tindakan/acc.php` | • Daftar dokumen pada tahapan verifikasi/ACC (`status = 'in_verification'` dan `verification_steps.verifier_id = lecturer.id` & `status = 'pending'`) | • Search bar<br>• Filter kategori | • Klik dokumen untuk membuka viewer verifikasi | • `documents`: kolom utama<br>• `verification_steps`: `id`, `step_order`, `role_label`<br>• `students`: nama mahasiswa |
| **Perlu Tindakan — Dari Mahasiswa**<br>`GET /dosen/perlu-tindakan/dari-mahasiswa` | `dosen/perlu-tindakan/dari-mahasiswa.php` | • Khusus dokumen jalur langsung dosen (`route_type = 'langsung_dosen'`) yang diajukan mahasiswa tanpa lewat TU | • Search bar | • Buka dokumen telaah | • `documents`: `route_type = 'langsung_dosen'`, `student_id IS NOT NULL` |
| **Detail Telaah & Eksekusi Tindakan**<br>`GET /dosen/perlu-tindakan/tanda-tangan/{id}`<br>`GET /dosen/perlu-tindakan/acc/{id}`<br>`POST /dosen/perlu-tindakan/{mode}/{id}/tindakan` | `dosen/perlu-tindakan/detail.php`<br>`tinjau.php` | • Viewer PDF dokumen utuh di iframe / viewer PDF<br>• Metadata pengajuan, riwayat alur persetujuan sebelumnya<br>• Modal tanda tangan digital (input PIN) atau modal tolak/revisi | Jika Setujui/TTD:<br>• `action = 'approve'`<br>• `pin` (PIN 6 digit jika TTD)<br>• `notes` (catatan opsional)<br>Jika Tolak/Minta Revisi:<br>• `action = 'reject'` atau `'revision'`<br>• `rejection_reason` (alasan wajib) | • Baca dokumen PDF<br>• Berikan ACC/Persetujuan<br>• Bubuhkan Tanda Tangan Digital & QR Code<br>• Tolak pengajuan atau kembalikan untuk revisi | • `documents`: detail lengkap<br>• `verification_steps`: langkah saat ini & riwayat<br>• `lecturers`: `signature_image`, `pin_hash`<br>*Tulis ke:* `documents` (update status/step), `verification_steps` (update status/verified_at), `signatures` (insert), `notifications`, `audit_logs` |
| **Minta Surat — Daftar Permintaan**<br>`GET /dosen/minta-surat` | `dosen/minta-surat/index.php` | • Tab status: Semua Aktif, Baru, Diproses, Menunggu Info, Selesai, Dialihkan<br>• Tabel permintaan surat ke Staff TU: Kode (PMT-YYYY-XXXX), Perihal, Jenis Surat, Tujuan Surat, Tanggal Dibutuhkan, Staff Penangan, Status, Berkas Hasil | • Filter tab<br>• Search bar<br>• Filter jenis surat | • Klik "Buat Permintaan Surat"<br>• Lihat detail permintaan<br>• Batalkan permintaan (jika status masih baru) | • `permintaan_dosen`: `id`, `request_code`, `title`, `document_type_id`, `target_recipient`, `needed_by`, `status`, `assigned_staff_name`, `sent_file_path`<br>• `lampiran_permintaan_dosen`: count lampiran |
| **Minta Surat — Form Pengajuan**<br>`GET /dosen/minta-surat/create`<br>`POST /dosen/minta-surat/store` | `dosen/minta-surat/create.php` | • Data identitas dosen pemohon<br>• Panduan pengajuan surat tugas / pengantar | • `document_type_id`<br>• `title` (perihal surat)<br>• `target_recipient` (instansi/tujuan)<br>• `purpose` (keperluan lengkap)<br>• `activity_date` (tanggal pelaksanaan)<br>• `needed_by` (tenggat waktu dibutuhkan)<br>• `directed_to` (tujuan unit TU)<br>• `signer_role` (pejabat penandatangan yang diminta, cth: Kajur)<br>• `requester_note` (catatan tambahan)<br>• `attachments[]` (multi-upload file pendukung PDF/DOCX/XLSX) | • Isi form lengkap<br>• Upload berkas pendukung ganda<br>• Kirim permintaan ke Staff TU | • `document_types`: pilihan jenis surat<br>• `lecturers`: profil dosen login<br>*Tulis ke:* `permintaan_dosen`, `lampiran_permintaan_dosen`, `audit_logs` |
| **Minta Surat — Detail & Unduh Hasil**<br>`GET /dosen/minta-surat/{id}`<br>`POST /dosen/minta-surat/{id}/cancel` | `dosen/minta-surat/detail.php` | • Rincian lengkap permintaan (keperluan, tanggal kegiatan, tujuan)<br>• Berkas lampiran yang diunggah saat pengajuan<br>• Kotak unduh berkas surat yang telah selesai dikerjakan Staff TU (`sent_file_path`) beserta catatan staff | Modal pembatalan:<br>• `cancel_reason` | • Unduh berkas lampiran awal<br>• Unduh berkas surat hasil dari Staff TU<br>• Batalkan permintaan | • `permintaan_dosen`: seluruh kolom detail<br>• `lampiran_permintaan_dosen`: daftar file lampiran |
| **Riwayat Tindakan Dokumen Dosen**<br>`GET /dosen/riwayat` | `dosen/riwayat/index.php` | • Tabel audit trail seluruh dokumen yang pernah ditandatangani, di-ACC, atau ditolak oleh dosen login<br>• Nomor surat, judul, aksi yang dilakukan, tgl aksi, status dokumen saat ini | • Filter tab (Semua, Tanda Tangan, ACC, Ditolak)<br>• Filter rentang tanggal<br>• Search bar | • Lihat detail audit & riwayat<br>• Unduh berkas dokumen terkait<br>• Verifikasi keabsahan surat | • `signatures`: riwayat tanda tangan dosen<br>• `verification_steps`: riwayat verifikasi dosen<br>• `documents`: status & nomor surat saat ini |
| **Tanda Tangan Sendiri Dosen (Landing)**<br>`GET /dosen/tanda-tangan-sendiri` | `dosen/tanda-tangan-sendiri/index.php` | • Status spesimen tanda tangan & PIN dosen<br>• Panduan pembubuhan tanda tangan mandiri dokumen dosen | Tidak ada | • Buka studio tanda tangan mandiri (`/create`)<br>• Buka pengaturan TTD/PIN | • `lecturers`: `signature_image`, `pin_hash` |
| **Studio Tanda Tangan Sendiri Dosen**<br>`GET /dosen/tanda-tangan-sendiri/create`<br>`POST /dosen/tanda-tangan-sendiri/upload`<br>`POST /dosen/tanda-tangan-sendiri/verify-pin`<br>`POST /dosen/tanda-tangan-sendiri/sign` | `dosen/tanda-tangan-sendiri/create.php` | • Canvas viewer PDF interaktif<br>• Elemen stempel tanda tangan dosen & QR Code verifikasi | • `pdf_file` (unggah dokumen)<br>• Koordinat stamping (x, y, page, w, h)<br>• `pin` (PIN 6 digit dosen) | • Upload file dokumen mandiri<br>• Atur penempatan visual tanda tangan<br>• Verifikasi PIN & eksekusi stamping | • `lecturers`: `signature_image`, `pin_hash`<br>*Tulis ke:* `documents`, `signatures`, `audit_logs` |
| **Pengaturan Tanda Tangan Dosen**<br>`GET /dosen/pengaturan/tanda-tangan`<br>`POST /dosen/pengaturan/tanda-tangan/save`<br>`POST /dosen/pengaturan/tanda-tangan/delete` | `dosen/pengaturan/tanda-tangan.php` | • Pratinjau spesimen tanda tangan dosen aktif<br>• Pilihan gambar di canvas atau upload berkas PNG | • `signature_type` (`draw` / `upload`)<br>• `signature_data` (Base64)<br>• `signature_file` (PNG) | • Gambar tanda tangan<br>• Upload file gambar<br>• Hapus tanda tangan | • `lecturers`: `signature_image`<br>*Tulis ke:* `lecturers.signature_image`, `audit_logs` |
| **Pengaturan Keamanan PIN Dosen**<br>`GET /dosen/pengaturan/keamanan-pin`<br>`POST /dosen/pengaturan/keamanan-pin/save` | `dosen/pengaturan/keamanan-pin.php` | • Status keaktifan PIN dosen | • `current_pin`<br>• `new_pin`<br>• `confirm_pin` | • Buat baru atau perbarui PIN 6 digit | • `lecturers`: `pin_hash`<br>*Tulis ke:* `lecturers.pin_hash`, `audit_logs` |

---

### 3. Role Staff TU (`role: staff_tu`)

| Halaman & Rute | View Path | Data Ditampilkan | Field Input | Aksi yang Tersedia | Sumber Tabel & Kolom Saat Ini |
|---|---|---|---|---|---|
| **Beranda Staff TU**<br>`GET /staff/dashboard` | `staff/beranda/index.php` | • Ringkasan statistik operasional TU (Perlu Diperiksa, Sedang Diproses, Selesai Hari Ini, Arsip)<br>• Daftar pengajuan mahasiswa terbaru yang masuk ke antrean TU | Tidak ada | • Akses pintas verifikasi berkas<br>• Pintasan buat pengajuan surat | • `documents`: count per status<br>• `permintaan_dosen`: count permintaan baru<br>• `academic_units`: lingkup jurusan staff |
| **Antrean Dokumen Masuk**<br>`GET /staff/queue`<br>`GET /staff/queue/needs-review`<br>`GET /staff/queue/in-progress`<br>`GET /staff/queue/completed`<br>`GET /staff/queue/rejected` | `staff/document-queue/index.php` | • Tab antrean: Perlu Diperiksa (`checking_staff`), Sedang Diproses (`in_verification`, `waiting_signature`), Selesai (`signed`), Ditolak (`rejected`)<br>• Tabel antrean: Kode Pengajuan, Tanggal Masuk, Nama Mahasiswa/Pengaju, NIM, Prodi, Jenis Dokumen, Status Alur, Pejabat Saat Ini | • Search bar<br>• Filter jenis dokumen<br>• Filter program studi | • Buka detail telaah per dokumen<br>• Aksi batch (pilih multiple dokumen untuk teruskan bersamaan) | • `documents`: kolom utama<br>• `students`: `name`, `nim`, `class_name`<br>• `academic_units`: `name`, `code`<br>• `document_types`: `name`<br>• `verification_steps`: langkah aktif & pejabat |
| **Detail & Telaah Antrean Dokumen**<br>`GET /staff/queue/detail/{id}`<br>`POST /staff/documents/{id}/forward`<br>`POST /staff/documents/{id}/reject`<br>`POST /staff/documents/{id}/change-route` | `staff/document-queue/detail.php`<br>`modals/*` | • PDF Viewer berkas pengajuan mahasiswa<br>• Panel info pengaju & kelengkapan syarat<br>• Alur verifikasi interaktif (bisa ubah pejabat/urutan)<br>• Riwayat versi berkas dokumen | Modal Teruskan:<br>• `forward_note`<br>• `step_adjustments` (opsional)<br>Modal Kembalikan/Tolak:<br>• `rejection_reason`<br>Modal Ubah Rute:<br>• Urutan langkah baru (`step_order`, `verifier_id`, `action_type`) | • Baca dokumen PDF<br>• Teruskan ke Verifikator / Penandatangan (`forward`)<br>• Kembalikan ke Mahasiswa untuk Revisi (`reject`)<br>• Kustomisasi alur approval (`change-route`) | • `documents`: kolom utama<br>• `document_versions`: riwayat versi file<br>• `verification_steps`: rute aktif saat ini<br>• `approval_routes`: template rute default<br>• `lecturers`: daftar nama pejabat<br>*Tulis ke:* `documents`, `verification_steps`, `notifications`, `audit_logs` |
| **Buat Pengajuan (Atas Nama)**<br>`GET /staff/submissions/create`<br>`POST /staff/submissions/store` | `staff/submissions/create.php` | • Pilihan kategori pengajuan atas nama: Mahasiswa, Dosen, atau Internal Jurusan<br>• Pencarian pemohon (autocomplete NIM/NIP)<br>• Pilihan template & jenis dokumen<br>• Konfigurasi alur approval khusus surat ini | • `on_behalf_type` (`student`, `lecturer`, `internal`)<br>• `applicant_id` (ID student atau lecturer terpilih)<br>• `document_type_id`<br>• `title`<br>• `notes`<br>• `document_file` (PDF)<br>• `route_steps[]` (konfigurasi tahapan ttd) | • Cari mahasiswa/dosen<br>• Upload draf surat<br>• Tentukan rantai tanda tangan<br>• Submit pengajuan atas nama | • `document_types`: jenis dokumen aktif<br>• `students` & `lecturers`: data pencarian pemohon<br>• `approval_routes`: template rute awal<br>*Tulis ke:* `documents`, `document_versions`, `verification_steps`, `notifications`, `audit_logs` |
| **Pengajuan Massal (Batch)**<br>`GET /staff/batch`<br>`POST /staff/batch/upload`<br>`GET /staff/batch/result` | `staff/batch-submission/index.php`<br>`result.php` | • Panduan pembuatan surat massal (contoh: Surat Keterangan / Pengantar satu angkatan)<br>• Hasil parsing berkas Excel/CSV & tabel preview penerima sebelum diterbitkan | • `document_type_id`<br>• `title_pattern`<br>• `spreadsheet_file` (XLSX/CSV data mahasiswa)<br>• `template_file` (PDF template dasar) | • Unggah spreadsheet data penerima<br>• Eksekusi penerbitan massal dokumen sekaligus | • `document_types`: jenis surat<br>• `students`: pencocokan NIM otomatis<br>*Tulis ke:* `documents` (multiple insert), `document_versions`, `verification_steps`, `notifications`, `audit_logs` |
| **Pengajuan Saya (Staff TU)**<br>`GET /staff/pengajuan-saya/dalam-proses`<br>`GET /staff/pengajuan-saya/perlu-revisi`<br>`GET /staff/pengajuan-saya/selesai`<br>`GET /staff/pengajuan-saya/ditarik`<br>`GET /staff/pengajuan/{id}`<br>`POST /staff/pengajuan/{id}/tarik` | `staff/pengajuan-saya/dalam-proses.php`<br>`perlu-revisi.php`<br>`selesai.php`<br>`ditarik.php`<br>`detail.php` | • Monitoring dokumen yang dibuat oleh staff TU yang sedang login (`staff_id = current_staff.id`)<br>• Tab status: Dalam Proses, Perlu Revisi, Selesai, Ditarik<br>• Status approval pejabat & nomor surat | • Search bar<br>• Filter kategori pemohon<br>Modal Tarik Pengajuan:<br>• `withdraw_reason` | • Pantau posisi dokumen di meja dosen<br>• Tarik pengajuan (batalkan pengajuan sebelum ditandatangani)<br>• Unduh dokumen yang sudah selesai | • `documents`: `staff_id`, `on_behalf_type`, `status`, `letter_number`, dll.<br>• `verification_steps`: posisi verifikator<br>• `students` & `lecturers`: nama pemohon |
| **Manajemen Jenis Dokumen**<br>`GET /staff/document-types`<br>`GET /staff/document-types/create`<br>`POST /staff/document-types/store`<br>`GET /staff/document-types/{id}/edit`<br>`POST /staff/document-types/{id}/update`<br>`POST /staff/document-types/{id}/delete`<br>`POST /staff/document-types/{id}/toggle-status` | `staff/document-types/index.php`<br>`create.php`<br>`edit.php` | • Katalog master jenis dokumen jurusan<br>• Badge kategori (Magang, Kegiatan, Akademik)<br>• Diagram ringkas alur (Pemeriksa, Kaprodi, Kajur)<br>• Versi template & status aktif/nonaktif | Form Tambah/Edit:<br>• `name` (nama jenis dokumen)<br>• `category` (kategori badge)<br>• `description`<br>• `examiner` (unit pemeriksa)<br>• `flow_destination` (`tu` atau `direct_lecturer`) | • Tambah jenis dokumen baru<br>• Edit metadata & deskripsi<br>• Aktifkan / Nonaktifkan status jenis dokumen<br>• Hapus jenis dokumen | • **DESINKRONISASI BESAR**: Controller saat ini membaca baseline array statis dan menyimpan ke `$_SESSION['staff_custom_doc_types']`. Tidak menulis ke tabel MySQL `document_types`. |
| **Manajemen Template Surat**<br>`GET /staff/templates`<br>`POST /staff/templates/upload`<br>`GET /staff/templates/{id}/versions`<br>`POST /staff/templates/{id}/versions/upload`<br>`POST /staff/templates/{id}/versions/{versionId}/activate` | `staff/templates/index.php`<br>`versions.php` | • Daftar template dokumen resmi jurusan<br>• Versi template aktif, jumlah placeholder, tanggal update<br>• Riwayat histori versi per template (v1.0, v2.1, dst.), catatan perubahan, nama uploader | Form Upload Template Baru:<br>• `name`, `category`, `template_file`<br>Modal Upload Versi Baru:<br>• `version_string` (misal v2.2)<br>• `change_notes` (wajib)<br>• `template_file` (DOCX/PDF) | • Unggah master template baru<br>• Unggah versi pembaruan template<br>• Jadikan versi lama/baru sebagai versi aktif<br>• Unduh berkas template | • **DESINKRONISASI BESAR**: Membaca baseline array dan menyimpan riwayat versi ke `$_SESSION['staff_template_versions']`. Mengabaikan tabel `document_templates` di MySQL. |
| **Arsip Surat (Nomor & Dokumen Terbit)**<br>`GET /staff/archive`<br>`GET /staff/arsip-surat`<br>`GET /staff/archive/{id}/drawer` | `staff/archive/index.php`<br>`drawer.php` | • Buku besar arsip surat resmi yang diterbitkan / dibatalkan<br>• Kolom: Nomor Surat (`letter_number`), Tahun, Perihal, Kategori, Pemohon, Pemeriksa TU, Penandatangan, Tanggal Terbit, Status<br>• Drawer pratinjau detail arsip: timeline lengkap, alasan pembatalan (jika dibatalkan), info waktu alokasi nomor surat | • Filter tab (Semua, Menunggu TTD, Selesai, Dibatalkan)<br>• Filter tahun<br>• Filter program studi & jenis dokumen<br>• Search bar nomor surat / pemohon | • Buka drawer detail arsip<br>• Salin nomor surat ke clipboard<br>• Unduh berkas dokumen arsip<br>• Cek verifikasi keabsahan surat | • **DESINKRONISASI BESAR**: Model `ArsipSurat.php` mendeklarasikan `$table = 'documents'`, namun seluruh method `getArchives()` mengembalikan data tiruan statis `getFallbackData()`. Tidak membaca tabel `documents` atau `letter_numbers`. |
| **Permintaan Surat Dosen (Sisi Staff TU)**<br>`GET /staff/permintaan-dosen`<br>`GET /staff/permintaan-dosen/{id}`<br>`POST /staff/permintaan-dosen/{id}/send` | `staff/permintaan-dosen/index.php`<br>`detail.php` | • Daftar tiket permintaan surat masuk dari para dosen<br>• Kode tiket (PMT-YYYY-XXXX), Perihal, Dosen Peminta, Tujuan, Tanggal Butuh, Berkas Lampiran Dosen, Status Permintaan | Modal Kirim Hasil Surat:<br>• `sent_file` (unggah file surat jadi PDF/DOCX)<br>• `sent_note` (catatan pesan ke dosen)<br>• `is_sent_without_official` (opsi checkbox: kirim langsung tanpa ttd pejabat) | • Buka detail tiket permintaan<br>• Unduh lampiran dari dosen (TOR, undangan, data peserta)<br>• Buatkan surat dan kirimkan berkas hasil ke dosen (`status = 'selesai'`) | • `permintaan_dosen`: seluruh kolom detail<br>• `lampiran_permintaan_dosen`: file lampiran<br>• `lecturers`: data dosen peminta<br>*Tulis ke:* `permintaan_dosen` (`sent_file_path`, `sent_at`, `status = 'selesai'`) |
| **Log Aktivitas Sistem**<br>`GET /staff/logs` | `staff/activity-logs/index.php` | • Daftar audit trail seluruh aktivitas user di aplikasi<br>• Kolom: Waktu & Tanggal, Pengguna (Nama & Role), Aksi/Aktivitas, Nama & Nomor Dokumen Terkait, Alamat IP | • Filter kategori aksi (Autentikasi, Pengajuan, Tanda Tangan, Pengaturan, Revisi)<br>• Filter rentang tanggal<br>• Search bar nama user / dokumen | • Memantau keamanan dan rekam jejak sistem | • `audit_logs`: `id`, `user_id`, `document_id`, `action`, `description`, `ip_address`, `created_at`<br>• `users`: `role`<br>• `students`, `lecturers`, `staff`: nama pengguna<br>• `documents`: `submission_code`, `letter_number`, `title` |

---

## Bagian C: Transisi Status Dokumen (State Machine yang Tampak dari Kode)

Berdasarkan pelacakan query `UPDATE` dan kondisi percabangan di controller/model, berikut alur transisi status dokumen:

### 1. Siklus Hidup Dokumen Pengajuan Mahasiswa (`documents.status`)

```
[Mahasiswa Mengajukan]
         │
         ├─── Jalur Pejabat (`route_type = 'pejabat'`)
         │          │
         │          ▼
         │   `checking_staff` (Menunggu pemeriksaan berkas oleh Staff TU)
         │          │
         │          ├── (Staff TU: reject/kembalikan) ───────────────┐
         │          │                                                ▼
         │          │                                        `revision_needed`
         │          │                                                │
         │          │       (Mahasiswa reupload berkas baru)         │
         │          │       └────────────────────────────────────────┘
         │          │
         │          ├── (Staff TU: forward ke verifikator)
         │          │       │
         │          │       ▼
         │          │   `in_verification` (Tahapan ACC Kaprodi/Verifikator)
         │          │       │
         │          │       ├── (Dosen: minta revisi) ───> `revision_needed`
         │          │       ├── (Dosen: tolak mutlak) ───> `rejected`
         │          │       │
         │          │       └── (Dosen: approve & lanjut ke signer)
         │          │               │
         │          │               ▼
         │          └───> `waiting_signature` (Tahapan TTD Digital Pejabat/Kajur)
         │                          │
         │                          ├── (Pejabat: tolak/revisi) ───> `rejected` / `revision_needed`
         │                          │
         │                          └── (Pejabat: input PIN & bubuhkan TTD)
         │                                  │
         │                                  ▼
         │                              `signed` (Dokumen Selesai / Terbit)
         │
         ├─── Jalur Langsung Dosen (`route_type = 'langsung_dosen'`)
         │          │
         │          ▼
         │   `waiting_signature` (Langsung masuk ke antrean TTD dosen tanpa lewat TU)
         │          │
         │          ├── (Dosen tolak) ───> `rejected`
         │          └── (Dosen setujui & TTD) ───> `signed`
         │
         └─── Jalur Tanda Tangan Mandiri (`route_type = 'tanda_tangan_mandiri'`)
                    │
                    ▼
                 `signed` (Langsung terbit seketika saat user verifikasi PIN & stamping)
```

### 2. Status Transaksi Tahapan per Pejabat (`verification_steps.status`)
Setiap dokumen memiliki beberapa record di `verification_steps` dengan urutan `step_order`:
- **`pending`**: Menunggu giliran pejabat terkait memeriksa atau menandatangani. Pejabat pada langkah berikutnya tidak dapat memproses sebelum langkah sebelumnya `approved`.
- **`approved`**: Pejabat telah memberikan ACC atau membubuhkan Tanda Tangan Digital. Timestamp dicatat di `verified_at`.
- **`rejected`**: Pejabat menolak langkah ini. Alasan dicatat di `rejection_reason`.

### 3. Siklus Hidup Tiket Permintaan Dosen (`permintaan_dosen.status`)
Alur tiket permintaan surat dari Dosen ke Staff TU memiliki status terpisah dari dokumen utama:
```
`baru` (Dosen submit tiket baru)
   │
   ├── (Staff TU mulai proses) ──────────> `diproses`
   │                                           │
   ├── (Staff TU butuh info tambahan) ───> `menunggu_info` ──> `diproses`
   │                                           │
   ├── (Staff TU unggah berkas jadi & kirim) ──┴──> `selesai`
   │
   └── (Dosen membatalkan permintaan) ────────────> `dialihkan`
```

---

## Bagian D: Ketidakkonsistenan dan Duplikasi (Temuan Analisis Kode)

> [!NOTE]  
> Seluruh poin di bawah ini ditandai sebagai **DUGAAN** berdasarkan fakta pembacaan baris kode, dan sengaja tidak menyimpulkan proses bisnis internal institusi.

1. **DUGAAN: Desinkronisasi Arsitektur Pengguna Antara `schema.sql` dan `permintaan_dosen_setup.sql`**
   - Di `schema.sql`, tabel `users` hanya berfungsi sebagai tabel autentikasi murni (`id`, `email`, `password`, `role`, `is_active`). Atribut personal dipisah ke `students`, `lecturers`, dan `staff`.
   - Namun di `database/permintaan_dosen_setup.sql`, skrip mengeksekusi `INSERT INTO users (id, name, email, password, role, nim_nip, academic_unit_id, phone, is_active)`. Skrip ini mengasumsikan kolom-kolom profil berada langsung di tabel `users`.
   - Akibatnya, model `User.php` harus melakukan 3 kali `LEFT JOIN` bertingkat dengan `COALESCE(s.name, l.name, st.name)` untuk memperoleh data pengguna.

2. **DUGAAN: Foreign Key Ganda dan Ambiguitas Relasi pada `permintaan_dosen.requester_id`**
   - Pada `schema.sql`, kolom `requester_id` diberi foreign key ke `lecturers(id)`.
   - Pada `permintaan_dosen_setup.sql`, kolom `requester_id` diberi foreign key ke `users(id)`.
   - Karena terjadi ketidaksinkronan ini, kode di `app/Models/PermintaanDosen.php` baris 376 terpaksa menggunakan klausa join ambigu:
     ```sql
     LEFT JOIN lecturers l ON (lr.requester_id = l.id OR lr.requester_id = l.user_id)
     ```

3. **DUGAAN: Mekanisme Mock Session Menggantikan Database Permanen pada Modul Staff TU**
   - **Jenis Dokumen (`DocumentTypeController.php`)**: Operasi penambahan, pengubahan, dan penghapusan jenis dokumen oleh Staff TU tidak melakukan query `INSERT/UPDATE/DELETE` ke tabel `document_types`. Seluruh mutasi disimpan di `$_SESSION['staff_custom_doc_types']`.
   - **Template Surat (`TemplateController.php`)**: Operasi unggah template dan histori versi template tidak pernah disimpan ke `document_templates`. Versi template disimpan di `$_SESSION['staff_template_versions']`. Selain itu ada pemanggilan runtime `CREATE TABLE IF NOT EXISTS document_template_versions`.
   - **Arsip Surat (`ArsipSurat.php`)**: Meskipun model ini meng-extend `Core\Model` dengan `$table = 'documents'`, seluruh pemanggilan data di-hardcode mengembalikan array statis `getFallbackData()`. Fitur arsip surat tidak membaca tabel `documents` maupun tabel `letter_numbers`.

4. **DUGAAN: Duplikasi Kolom Kredensial Tanda Tangan (`signature_image` & `pin_hash`)**
   - Kolom `signature_image` dan `pin_hash` berada di tabel `students` DAN juga berada di tabel `lecturers`.
   - Di `app/Models/User.php`, method `updatePin()` dan `updateSignature()` selalu mengeksekusi dua query `UPDATE` beruntun: pertama ke `students`, kedua ke `lecturers`.

5. **DUGAAN: Modul Alokasi Nomor Surat (`letter_numbers`) Tidak Pernah Dipakai (Dead Code)**
   - Tabel `letter_numbers` dan class `LetterNumberService` telah diimplementasikan secara atomik dengan locking `FOR UPDATE`.
   - Namun, **tidak ada satu pun controller atau model yang pernah memanggil `LetterNumberService::allocate()`**.
   - Kolom `documents.letter_number` di database hampir selalu NULL, sehingga tampilan view (`completed.php`, `self-signed.php`) terpaksa mengarang string nomor surat palsu menggunakan fallback: `'PNJ/TI/' . date('Y') . '/' . str_pad($doc['id'], 4, '0', STR_PAD_LEFT)`.

6. **DUGAAN: Tabel `staff_assignments` Merupakan Tabel Mati (Unused Table)**
   - Tabel `staff_assignments` didefinisikan di `schema.sql`, namun tidak ada satu file pun di `app/` yang membaca atau menulis ke tabel ini. Pembagian tugas staff TU di kode saat ini hanya mengandalkan kolom `staff.academic_unit_id`.

7. **DUGAAN: Redundansi Model Terhadap Tabel Tunggal `documents`**
   - Terdapat empat model terpisah yang memanipulasi tabel yang sama (`documents`): `Document.php`, `Submission.php`, `StaffSubmission.php`, dan `ArsipSurat.php`.
   - Logika status pengajuan dan filter antrean ditulis berulang dengan variasi klausa SQL yang berbeda-beda di masing-masing model.

8. **DUGAAN: Ketidakkonsistenan Status Dokumen (Database ENUM vs Tampilan UI)**
   - ENUM `documents.status` di database hanya memiliki 7 state: `'draft'`, `'checking_staff'`, `'in_verification'`, `'waiting_signature'`, `'signed'`, `'rejected'`, `'revision_needed'`.
   - Namun di kode view dan controller, muncul penamaan status lain seperti `'menunggu_ttd'`, `'selesai'`, `'dibatalkan'`, dan `'needs-review'`. Terdapat fungsi konversi mapping manual di controller untuk menerjemahkan status-status ini.

9. **DUGAAN: Kolom Pemohon pada Dokumen Atas Nama Mengakibatkan Banyak Kolom Kosong (Sparse Columns)**
   - Pada tabel `documents`, terdapat kolom `student_id`, `on_behalf_type`, `on_behalf_lecturer_id`, dan `staff_id`.
   - Jika dokumen diajukan mahasiswa mandiri: `on_behalf_lecturer_id` bernilai NULL.
   - Jika dokumen diajukan staff atas nama dosen: `student_id` bernilai NULL, `on_behalf_lecturer_id` terisi.
   - Jika dokumen internal jurusan: `student_id` dan `on_behalf_lecturer_id` bernilai NULL.
   - Hal ini memaksa query di seluruh aplikasi menggunakan pola `COALESCE(s.name, ol.name, 'Internal Jurusan') AS submitter_name`.

---

## Pertanyaan Proses Bisnis Terpenting & Keputusan Final

Berikut adalah keputusan proses bisnis yang telah dikonfirmasi langsung oleh *stakeholder* untuk menjadi landasan desain ulang basis data:

1. **Kapan Sebenarnya Nomor Surat Resmi Dialokasikan?**
   * **Keputusan:** Nomor surat resmi dialokasikan secara atomik **tepat saat penandatangan akhir membubuhkan tanda tangan digital** (saat status dokumen berubah menjadi `signed`).
   * **Implikasi Skema:** `letter_number` dan entri di tabel alokasi nomor surat (`letter_numbers`) di-generate saat transisi ke `signed`. Selama dokumen berstatus `draft`, `checking_staff`, `in_verification`, atau `waiting_signature`, kolom `letter_number` bernilai `NULL` (tidak perlu lagi fallback string palsu di UI).

2. **Bagaimana Pembagian Lingkup dan Hak Akses Antara "Staff TU Jurusan" vs "Staff TU Prodi"?**
   * **Keputusan:** 
     - **Staff TU Prodi** hanya berhak memeriksa dan meneruskan dokumen milik mahasiswa dari prodinya sendiri.
     - **Staff TU Jurusan / Koordinator** memiliki wewenang mutlak mengelola master Jenis Dokumen dan Template Surat tingkat jurusan (yang berlaku global/diwariskan ke semua prodi). Selain itu, masing-masing **Prodi juga diperbolehkan memiliki jenis dokumen & template surat lokal mandiri**.
   * **Implikasi Skema:** Tabel `document_types` dan `document_templates` memiliki `academic_unit_id` dengan aturan *hierarki/scoping*: jika `academic_unit_id` menunjuk Jurusan (atau `NULL`), jenis/template tersebut tersedia untuk seluruh prodi; jika menunjuk Prodi spesifik, hanya tampil untuk prodi tersebut.

3. **Apa Aturan Bisnis untuk Pengajuan Mahasiswa Jalur "Langsung Dosen"?**
   * **Keputusan:** Mahasiswa diizinkan memilih dokumen tertentu untuk diajukan langsung ke meja dosen tanpa melewati pemeriksaan berkas awal oleh Staff TU (misal: lembar bimbingan, formulir persetujuan dosen pembimbing). Surat jalur ini **TETAP harus masuk ke buku besar arsip TU dan dialokasikan nomor surat resmi setelah selesai ditandatangani**.
   * **Implikasi Skema:** Dokumen dengan `route_type = 'langsung_dosen'` langsung memulai langkah approval di `waiting_signature`. Setelah `signed`, nomor surat resmi dialokasikan dan dokumen otomatis muncul pada pencarian arsip Staff TU.

4. **Bagaimana Hubungan Alur Kerja "Minta Surat Dosen" dengan Alur Approval Pejabat?**
   * **Keputusan:** Saat dosen membuat permintaan surat dinas/kegiatan (`permintaan_dosen`), Staff TU yang bertugas memprosesnya dengan **menerbitkan dokumen tersebut ke antrean alur approval pejabat (`documents`)** agar ditandatangani secara digital oleh Kajur/Kaprodi.
   * **Implikasi Skema:** Entitas `permintaan_dosen` bertindak sebagai *Request Ticket* / permohonan awal. Saat Staff TU memprosesnya, dibuatkan entitas anak di tabel `documents` dengan `on_behalf_type = 'lecturer'`, `on_behalf_lecturer_id = requester_id`, dan relasi `permintaan_dosen.related_document_id -> documents.id`. Ketika `documents` berstatus `signed`, status `permintaan_dosen` otomatis berubah menjadi `selesai` dan dokumen final siap diunduh oleh dosen peminta.

5. **Kapan Batas Akhir Suatu Pengajuan Dokumen Boleh Ditarik / Dibatalkan oleh Pemohon?**
   * **Keputusan:** Pembatalan / penarikan pengajuan oleh pemohon **HANYA diizinkan sebelum dokumen diperiksa oleh Staff TU** (saat masih berstatus `checking_staff`).
   * **Implikasi Skema:** Aksi *withdraw* / batal hanya valid jika `documents.status = 'checking_staff'`. Begitu dokumen berstatus `in_verification`, `waiting_signature`, atau `signed`, aksi tarik dokumen dinonaktifkan di sisi UI dan ditolak di sisi controller/database constraint.


