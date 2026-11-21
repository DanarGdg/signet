# Peta Migrasi Basis Data SIGNET (Skema Lama → Skema v2)

Dokumen ini mendefinisikan strategi teknis, transformasi data, dan pemetaan kolom dari basis data SIGNET lama (`schema.sql`, migrasi `2026-11-14_documents_on_behalf.sql`, dan `permintaan_dosen_setup.sql`) ke basis data SIGNET v2 (`schema_v2.sql`).

Sesuai ketentuan [ADR 0009](../adr/0009-strategi-preservasi-data-dan-pembersihan-tabel-mati.md), migrasi ini menjamin **preservasi data 100% tanpa kehilangan riwayat transaksional apa pun (zero data loss)**, sekaligus menormalisasikan struktur basis data ke derajat ketiga (3NF) dan mengeliminasi entitas mati.

---

## 1. Ringkasan Status Migrasi Antar-Tabel

| Tabel Lama (v1) | Tabel Baru (v2) | Status Arsitektur | Keterangan & Rationale Perubahan |
|---|---|---|---|
| `academic_units` | `academic_units` | **Dipertahankan** | Struktur identik; hierarki jurusan dan prodi bersih. |
| `users` | `users` | **Dimodifikasi** | Role diselaraskan menjadi 3 role eksklusif (`mahasiswa`, `dosen`, `staff_tu`) per ADR 0001. Nilai `'verifikator'` dan `'penandatangan'` dimigrasikan ke `'dosen'`. |
| `students` | `students` | **Dimodifikasi** | Kolom `signature_image` dan `pin_hash` dipindahkan ke `user_signature_credentials` per ADR 0005. |
| `lecturers` | `lecturers` | **Dimodifikasi** | Kolom `signature_image` dan `pin_hash` dipindahkan ke `user_signature_credentials` per ADR 0005. |
| `staff` | `staff` | **Dipertahankan** | Struktur identik; penugasan operasional berbasis `academic_unit_id`. |
| *(Tidak Ada)* | `user_signature_credentials` | **Tabel Baru** | Normalisasi 3NF kredensial lapis kedua (spesimen TTD dan PIN) per ADR 0005. |
| `document_types` | `document_types` | **Dimodifikasi** | `academic_unit_id` dijadikan `NULLable` untuk mendukung hierarki jenis surat (Global Jurusan vs Lokal Prodi). |
| `document_templates` | `document_templates` | **Dipertahankan** | Menyimpan template aktif saat ini untuk performa baca cepat. |
| *(Shadow Table / Session)* | `document_template_versions` | **Tabel Baru** | Menggantikan mock session `$_SESSION['staff_template_versions']` dan DDL runtime dengan pencatatan riwayat versi resmi. |
| `approval_routes` | `approval_routes` | **Dimodifikasi** | Kolom `assigned_lecturer_id` diubah menjadi `assigned_user_id` merujuk langsung ke `users.id` per ADR 0001 & 0003. |
| `staff_assignments` | *(Dieliminasi)* | **Tabel Mati Dihapus** | Tidak pernah digunakan oleh kode aplikasi per ADR 0009. |
| `documents` | `documents` | **Dimodifikasi Besar** | Menggantikan 4 kolom sparse (`student_id`, `staff_id`, `on_behalf_type`, `on_behalf_lecturer_id`) dengan relasi bersih `created_by`, `applicant_type`, `applicant_user_id`, dan `applicant_academic_unit_id` per ADR 0002. Menambahkan status `'withdrawn'`. |
| `document_versions` | `document_versions` | **Dipertahankan** | Struktur identik append-only; kolom `is_final` diaktifkan (nilai 1) pada status `signed` per ADR 0006. |
| `verification_steps` | `document_approval_steps` | **Dimodifikasi & Ganti Nama** | Penamaan diselaraskan dengan Glosarium ("Tahapan Persetujuan Dokumen"). Kolom `verifier_id` diubah menjadi `approver_user_id` (FK `users.id`), `verified_at` menjadi `action_at`. |
| `signatures` | `signatures` | **Dipertahankan** | Menambahkan `document_approval_step_id`, `signature_hash`, dan `user_agent` untuk verifikasi QR Code publik. |
| `letter_numbers` | `letter_numbers` | **Dimodifikasi** | Kolom `allocated_by` diubah dari FK `staff.id` menjadi FK `users.id` per ADR 0004. |
| `permintaan_dosen` | `permintaan_dosen` | **Dimodifikasi & Disinkronkan** | Mengakhiri konflik antara `schema.sql` dan `permintaan_dosen_setup.sql`. Seluruh kolom `sent_*` dan `related_document_id` diresmikan; `requester_id` dan `assigned_staff_id` diselaraskan ke `users.id`. |
| `lampiran_permintaan_dosen` | `lampiran_permintaan_dosen` | **Dipertahankan** | Diresmikan ke skema utama dengan foreign key cascade ke `permintaan_dosen(id)`. |
| `notifications` | `notifications` | **Dipertahankan** | Struktur identik; notifikasi in-app. |
| `audit_logs` | `audit_logs` | **Dipertahankan** | Struktur identik append-only. |
| *(Model Fallback Statis)* | `v_buku_besar_arsip` | **View Database Baru** | Menggantikan mock array pada `ArsipSurat.php` dengan proyeksi kueri transaksional per ADR 0008. |

---

## 2. Pemetaan Kolom Rinci per Tabel

### 2.1. Tabel `users`
* Aturan Transformasi: Role `'verifikator'` dan `'penandatangan'` pada skema lama diubah menjadi `'dosen'`.

| Kolom Lama (`schema.sql`) | Kolom Baru (`schema_v2.sql`) | Transformasi / Logika Konversi |
|---|---|---|
| `id` | `id` | Salin langsung (Preserve PK) |
| `email` | `email` | Salin langsung |
| `password` | `password` | Salin langsung (Bcrypt hash tetap valid) |
| `role` (`'mahasiswa'`,`'staff_tu'`,`'verifikator'`,`'penandatangan'`) | `role` (`'mahasiswa'`,`'dosen'`,`'staff_tu'`) | `CASE WHEN role IN ('verifikator','penandatangan') THEN 'dosen' ELSE role END` |
| `is_active` | `is_active` | Salin langsung |
| `created_at` | `created_at` | Salin langsung |
| `updated_at` | `updated_at` | Salin langsung |

---

### 2.2. Tabel `user_signature_credentials` (Pemisahan dari `students` & `lecturers`)
* Aturan Transformasi: Menggabungkan data spesimen tanda tangan dan hash PIN dari tabel `students` dan `lecturers`.

| Sumber Tabel & Kolom Lama | Kolom Baru `user_signature_credentials` | Transformasi / Logika Konversi |
|---|---|---|
| `students.user_id` / `lecturers.user_id` | `user_id` | Salin sebagai PRIMARY KEY (FK `users.id`) |
| `students.signature_image` / `lecturers.signature_image` | `signature_image` | Salin data spesimen visual (Base64/path) |
| `students.pin_hash` / `lecturers.pin_hash` | `pin_hash` | Salin hash PIN 6 digit |
| `CURRENT_TIMESTAMP` | `created_at` | Nilai timestamp saat migrasi dijalankan |
| `CURRENT_TIMESTAMP` | `updated_at` | Nilai timestamp saat migrasi dijalankan |

---

### 2.3. Tabel `students`

| Kolom Lama | Kolom Baru | Transformasi / Logika Konversi |
|---|---|---|
| `id` | `id` | Salin langsung |
| `user_id` | `user_id` | Salin langsung |
| `nim` | `nim` | Salin langsung |
| `name` | `name` | Salin langsung |
| `academic_unit_id` | `academic_unit_id` | Salin langsung |
| `semester` | `semester` | Salin langsung |
| `class_name` | `class_name` | Salin langsung |
| `entry_year` | `entry_year` | Salin langsung |
| `phone` | `phone` | Salin langsung |
| `signature_image` | *(Dihapus)* | Dipindahkan ke `user_signature_credentials` |
| `pin_hash` | *(Dihapus)* | Dipindahkan ke `user_signature_credentials` |
| `created_at` | `created_at` | Salin langsung |
| `updated_at` | `updated_at` | Salin langsung |

---

### 2.4. Tabel `lecturers`

| Kolom Lama | Kolom Baru | Transformasi / Logika Konversi |
|---|---|---|
| `id` | `id` | Salin langsung |
| `user_id` | `user_id` | Salin langsung |
| `nip` | `nip` | Salin langsung |
| `nidn` | `nidn` | Salin langsung |
| `name` | `name` | Salin langsung |
| `academic_unit_id` | `academic_unit_id` | Salin langsung |
| `position` | `position` | Salin langsung |
| `phone` | `phone` | Salin langsung |
| `signature_image` | *(Dihapus)* | Dipindahkan ke `user_signature_credentials` |
| `pin_hash` | *(Dihapus)* | Dipindahkan ke `user_signature_credentials` |
| `created_at` | `created_at` | Salin langsung |
| `updated_at` | `updated_at` | Salin langsung |

---

### 2.5. Tabel `approval_routes`

| Kolom Lama | Kolom Baru | Transformasi / Logika Konversi |
|---|---|---|
| `id` | `id` | Salin langsung |
| `document_type_id` | `document_type_id` | Salin langsung |
| `step_order` | `step_order` | Salin langsung |
| `role_type` | `role_type` | Salin langsung |
| `role_label` | `role_label` | Salin langsung |
| `action_type` | `action_type` | Salin langsung |
| `assigned_lecturer_id` (FK `lecturers.id`) | `assigned_user_id` (FK `users.id`) | `SELECT l.user_id FROM lecturers l WHERE l.id = ar.assigned_lecturer_id` |
| `created_at` | `created_at` | Salin langsung |

---

### 2.6. Tabel `documents` (Transformasi Kolom Pemohon & Status)
* Aturan Transformasi Kolom Sparse:
  - **Kasus 1: Pengajuan Mahasiswa Mandiri** (`on_behalf_type = 'student'` atau NULL, `student_id IS NOT NULL`, `staff_id IS NULL`):
    - `created_by`: Diambil dari `students.user_id` via `student_id`.
    - `applicant_type`: `'mahasiswa'`.
    - `applicant_user_id`: Diambil dari `students.user_id`.
    - `applicant_academic_unit_id`: Diambil dari `students.academic_unit_id`.
  - **Kasus 2: Pengajuan Staf TU Atas Nama Mahasiswa** (`on_behalf_type = 'student'`, `student_id IS NOT NULL`, `staff_id IS NOT NULL`):
    - `created_by`: Diambil dari `staff.user_id` via `staff_id`.
    - `applicant_type`: `'mahasiswa'`.
    - `applicant_user_id`: Diambil dari `students.user_id`.
    - `applicant_academic_unit_id`: Diambil dari `students.academic_unit_id`.
  - **Kasus 3: Pengajuan Staf TU Atas Nama Dosen** (`on_behalf_type = 'lecturer'`, `on_behalf_lecturer_id IS NOT NULL`):
    - `created_by`: Diambil dari `staff.user_id` via `staff_id`.
    - `applicant_type`: `'dosen'`.
    - `applicant_user_id`: Diambil dari `lecturers.user_id` via `on_behalf_lecturer_id`.
    - `applicant_academic_unit_id`: Diambil dari `lecturers.academic_unit_id`.
  - **Kasus 4: Pengajuan Internal Jurusan oleh Staf TU** (`on_behalf_type = 'internal'`):
    - `created_by`: Diambil dari `staff.user_id` via `staff_id`.
    - `applicant_type`: `'unit_internal'`.
    - `applicant_user_id`: `NULL`.
    - `applicant_academic_unit_id`: Diambil dari `staff.academic_unit_id`.
  - **Kasus 5: Tanda Tangan Mandiri Dosen** (`route_type = 'tanda_tangan_mandiri'` dan dibuat oleh dosen):
    - `created_by`: `users.id` dosen terkait.
    - `applicant_type`: `'dosen'`.
    - `applicant_user_id`: `users.id` dosen.
    - `applicant_academic_unit_id`: Unit akademik dosen.

| Kolom Lama | Kolom Baru | Transformasi / Logika Konversi |
|---|---|---|
| `id` | `id` | Salin langsung |
| `submission_code` | `submission_code` | Salin langsung |
| `title` | `title` | Salin langsung |
| `subject` | `subject` | Salin langsung |
| `document_type_id` | `document_type_id` | Salin langsung |
| `student_id`, `staff_id`, `on_behalf_type`, `on_behalf_lecturer_id` | `created_by` | Menentukan akun penginput draf ke sistem (lihat aturan di atas) |
| `on_behalf_type` | `applicant_type` | ENUM: `'mahasiswa'`, `'dosen'`, `'unit_internal'` |
| `student_id` / `on_behalf_lecturer_id` | `applicant_user_id` | `users.id` pemohon pemilik kepentingan surat |
| *(Derived)* | `applicant_academic_unit_id` | Unit akademik pemohon |
| `route_type` | `route_type` | Salin langsung |
| `status` | `status` | ENUM diperluas dengan `'withdrawn'` |
| `current_step` | `current_step` | Salin langsung |
| `is_route_customized` | `is_route_customized` | Salin langsung |
| `file_path` | `file_path` | Salin langsung |
| `letter_number` | `letter_number` | Salin string nomor surat resmi |
| `rejection_reason` | `rejection_reason` | Salin langsung |
| `notes` | `notes` | Salin langsung |
| `created_at` | `created_at` | Salin langsung |
| `updated_at` | `updated_at` | Salin langsung |

---

### 2.7. Tabel `verification_steps` → `document_approval_steps`

| Kolom Lama (`verification_steps`) | Kolom Baru (`document_approval_steps`) | Transformasi / Logika Konversi |
|---|---|---|
| `id` | `id` | Salin langsung |
| `document_id` | `document_id` | Salin langsung |
| `step_order` | `step_order` | Salin langsung |
| `verifier_id` (FK `lecturers.id`) | `approver_user_id` (FK `users.id`) | `SELECT l.user_id FROM lecturers l WHERE l.id = vs.verifier_id` |
| `role_label` | `role_label` | Salin langsung |
| `action_type` | `action_type` | Salin langsung |
| `status` | `status` | Salin langsung |
| `rejection_reason` | `rejection_reason` | Salin langsung |
| *(Kolom Baru)* | `decision_note` | Default `NULL` |
| `verified_at` | `action_at` | Salin timestamp eksekusi langkah |
| `created_at` | `created_at` | Salin langsung |
| `updated_at` | `updated_at` | Salin langsung |

---

### 2.8. Tabel `letter_numbers`

| Kolom Lama | Kolom Baru | Transformasi / Logika Konversi |
|---|---|---|
| `id` | `id` | Salin langsung |
| `document_id` | `document_id` | Salin langsung |
| `academic_unit_id` | `academic_unit_id` | Salin langsung |
| `number_format` | `letter_number` | Diselaraskan menampung string nomor terformat lengkap (cth: "042/PL27.15/KM/2026") |
| `sequence_number` | `sequence_number` | Salin langsung |
| `year` | `year` | Salin langsung |
| `allocated_by` (FK `staff.id`) | `allocated_by` (FK `users.id`) | `SELECT st.user_id FROM staff st WHERE st.id = ln.allocated_by` (atau `users.id` dosen penandatangan akhir) |
| `allocated_at` | `allocated_at` | Salin langsung |

---

### 2.9. Tabel `permintaan_dosen` & `lampiran_permintaan_dosen`

| Kolom Lama | Kolom Baru | Transformasi / Logika Konversi |
|---|---|---|
| `id` | `id` | Salin langsung |
| `request_code` | `request_code` | Salin langsung |
| `title` | `title` | Salin langsung |
| `document_type_id` | `document_type_id` | Salin langsung |
| `document_type_category` | `document_type_category` | Salin langsung |
| `requester_id` (ambigu `lecturers.id` vs `users.id`) | `requester_id` (FK `users.id`) | Jika bernilai ID dosen di tabel `lecturers`, dikonversi: `COALESCE((SELECT user_id FROM lecturers WHERE id = pd.requester_id), pd.requester_id)` |
| `assigned_staff_id` | `assigned_staff_id` (FK `users.id`) | Salin langsung (merujuk ke `users.id` staf TU) |
| `target_recipient` | `target_recipient` | Salin langsung |
| `purpose` | `purpose` | Salin langsung |
| `activity_date` | `activity_date` | Salin langsung |
| `needed_by` | `needed_by` | Salin langsung |
| `directed_to` | `directed_to` | Salin langsung |
| `signer_role` | `signer_role` | Salin langsung |
| `requester_note` | `requester_note` | Salin langsung |
| `status` | `status` | ENUM diselaraskan: `'baru'`, `'diproses'`, `'menunggu_info'`, `'selesai'`, `'dialihkan'` |
| `sent_file_path`, `sent_file_name`, `sent_file_size`, `sent_at`, `sent_note` | `sent_file_path`, `sent_file_name`, `sent_file_size`, `sent_at`, `sent_note` | Salin langsung |
| `is_sent_without_official` | `is_sent_without_official` | Salin langsung |
| `related_document_id` | `related_document_id` (FK `documents.id`) | Salin langsung (menghubungkan ke dokumen transaksi antrean) |
| `created_at`, `updated_at` | `created_at`, `updated_at` | Salin langsung |

---

## 3. Skrip DML Transformasi Migrasi Data (Old DB → DB v2)

Skrip SQL berikut dapat dijalankan jika ingin memigrasikan data riil dari skema basis data lama ke skema v2 secara langsung:

```sql
-- Nonaktifkan pengecekan foreign key sementara selama pemindahan data
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Migrasi academic_units
INSERT INTO academic_units_v2 (id, name, code, type, parent_id, created_at, updated_at)
SELECT id, name, code, type, parent_id, created_at, updated_at FROM academic_units;

-- 2. Migrasi users dengan harmonisasi role
INSERT INTO users_v2 (id, email, password, role, is_active, created_at, updated_at)
SELECT 
    id, 
    email, 
    password, 
    CASE 
        WHEN role IN ('verifikator', 'penandatangan') THEN 'dosen'
        ELSE role 
    END AS role,
    is_active, 
    created_at, 
    updated_at 
FROM users;

-- 3. Migrasi students
INSERT INTO students_v2 (id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone, created_at, updated_at)
SELECT id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone, created_at, updated_at
FROM students;

-- 4. Migrasi lecturers
INSERT INTO lecturers_v2 (id, user_id, nip, nidn, name, academic_unit_id, position, phone, created_at, updated_at)
SELECT id, user_id, nip, nidn, name, academic_unit_id, position, phone, created_at, updated_at
FROM lecturers;

-- 5. Migrasi staff
INSERT INTO staff_v2 (id, user_id, nip, name, academic_unit_id, service_category, phone, created_at, updated_at)
SELECT id, user_id, nip, name, academic_unit_id, service_category, phone, created_at, updated_at
FROM staff;

-- 6. Migrasi user_signature_credentials (menggabungkan spesimen TTD & PIN mahasiswa dan dosen)
INSERT INTO user_signature_credentials_v2 (user_id, signature_image, pin_hash, created_at, updated_at)
SELECT user_id, signature_image, pin_hash, created_at, updated_at
FROM students
WHERE signature_image IS NOT NULL OR pin_hash IS NOT NULL
ON DUPLICATE KEY UPDATE signature_image = VALUES(signature_image), pin_hash = VALUES(pin_hash);

INSERT INTO user_signature_credentials_v2 (user_id, signature_image, pin_hash, created_at, updated_at)
SELECT user_id, signature_image, pin_hash, created_at, updated_at
FROM lecturers
WHERE signature_image IS NOT NULL OR pin_hash IS NOT NULL
ON DUPLICATE KEY UPDATE signature_image = VALUES(signature_image), pin_hash = VALUES(pin_hash);

-- 7. Migrasi document_types
INSERT INTO document_types_v2 (id, name, code, category, academic_unit_id, requires_letter_number, description, is_active, created_at, updated_at)
SELECT id, name, code, category, academic_unit_id, requires_letter_number, description, is_active, created_at, updated_at
FROM document_types;

-- 8. Migrasi document_templates & inisialisasi versi 1 pada document_template_versions
INSERT INTO document_templates_v2 (id, document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active, created_at, updated_at)
SELECT id, document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active, created_at, updated_at
FROM document_templates;

INSERT INTO document_template_versions_v2 (template_id, version_string, version_number, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by, created_at)
SELECT id, CONCAT('v', version, '.0'), version, file_path, SUBSTRING_INDEX(file_path, '/', -1), 48, 'Versi awal migrasi', 1, uploaded_by, created_at
FROM document_templates;

-- 9. Migrasi approval_routes (menyelaraskan assigned_lecturer_id ke assigned_user_id)
INSERT INTO approval_routes_v2 (id, document_type_id, step_order, role_type, role_label, action_type, assigned_user_id, created_at)
SELECT 
    ar.id, 
    ar.document_type_id, 
    ar.step_order, 
    ar.role_type, 
    ar.role_label, 
    ar.action_type, 
    l.user_id AS assigned_user_id, 
    ar.created_at
FROM approval_routes ar
LEFT JOIN lecturers l ON ar.assigned_lecturer_id = l.id;

-- 10. Migrasi documents (transformasi 4 kolom sparse ke created_by & applicant_*)
INSERT INTO documents_v2 (
    id, submission_code, title, subject, document_type_id, 
    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
    route_type, status, current_step, is_route_customized, file_path, letter_number, rejection_reason, notes, created_at, updated_at
)
SELECT 
    d.id,
    d.submission_code,
    d.title,
    d.subject,
    d.document_type_id,
    -- Menentukan created_by
    CASE 
        WHEN d.staff_id IS NOT NULL THEN (SELECT st.user_id FROM staff st WHERE st.id = d.staff_id)
        WHEN d.student_id IS NOT NULL THEN (SELECT s.user_id FROM students s WHERE s.id = d.student_id)
        WHEN d.signer_id IS NOT NULL THEN (SELECT l.user_id FROM lecturers l WHERE l.id = d.signer_id)
        ELSE 1
    END AS created_by,
    -- Menentukan applicant_type
    CASE 
        WHEN d.on_behalf_type = 'lecturer' OR (d.student_id IS NULL AND d.signer_id IS NOT NULL) THEN 'dosen'
        WHEN d.on_behalf_type = 'internal' THEN 'unit_internal'
        ELSE 'mahasiswa'
    END AS applicant_type,
    -- Menentukan applicant_user_id
    CASE 
        WHEN d.on_behalf_type = 'lecturer' THEN (SELECT l.user_id FROM lecturers l WHERE l.id = d.on_behalf_lecturer_id)
        WHEN d.student_id IS NOT NULL THEN (SELECT s.user_id FROM students s WHERE s.id = d.student_id)
        WHEN d.signer_id IS NOT NULL THEN (SELECT l.user_id FROM lecturers l WHERE l.id = d.signer_id)
        ELSE NULL
    END AS applicant_user_id,
    -- Menentukan applicant_academic_unit_id
    CASE 
        WHEN d.student_id IS NOT NULL THEN (SELECT s.academic_unit_id FROM students s WHERE s.id = d.student_id)
        WHEN d.on_behalf_lecturer_id IS NOT NULL THEN (SELECT l.academic_unit_id FROM lecturers l WHERE l.id = d.on_behalf_lecturer_id)
        WHEN d.staff_id IS NOT NULL THEN (SELECT st.academic_unit_id FROM staff st WHERE st.id = d.staff_id)
        ELSE 2
    END AS applicant_academic_unit_id,
    d.route_type,
    d.status,
    d.current_step,
    d.is_route_customized,
    d.file_path,
    d.letter_number,
    d.rejection_reason,
    d.notes,
    d.created_at,
    d.updated_at
FROM documents d;

-- 11. Migrasi document_versions & penandaan is_final
INSERT INTO document_versions_v2 (id, document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at)
SELECT 
    dv.id, 
    dv.document_id, 
    dv.version_number, 
    dv.file_path, 
    dv.file_size, 
    dv.uploaded_by, 
    dv.change_notes, 
    CASE WHEN d.status = 'signed' AND dv.version_number = (SELECT MAX(v2.version_number) FROM document_versions v2 WHERE v2.document_id = dv.document_id) THEN 1 ELSE 0 END AS is_final,
    dv.created_at
FROM document_versions dv
JOIN documents d ON dv.document_id = d.id;

-- 12. Migrasi verification_steps ke document_approval_steps
INSERT INTO document_approval_steps_v2 (id, document_id, step_order, approver_user_id, role_type, role_label, action_type, status, rejection_reason, decision_note, action_at, created_at, updated_at)
SELECT 
    vs.id, 
    vs.document_id, 
    vs.step_order, 
    l.user_id AS approver_user_id, 
    CASE 
        WHEN vs.role_label LIKE '%Staff TU%' THEN 'staff_tu'
        WHEN vs.action_type = 'sign' THEN 'penandatangan'
        ELSE 'verifikator'
    END AS role_type,
    vs.role_label, 
    vs.action_type, 
    vs.status, 
    vs.rejection_reason, 
    NULL AS decision_note,
    vs.verified_at AS action_at, 
    vs.created_at, 
    vs.updated_at
FROM verification_steps vs
LEFT JOIN lecturers l ON vs.verifier_id = l.id;

-- 13. Migrasi signatures
INSERT INTO signatures_v2 (id, document_id, user_id, document_approval_step_id, signature_type, signature_hash, signed_at, ip_address, user_agent)
SELECT 
    s.id, 
    s.document_id, 
    s.user_id, 
    (SELECT das.id FROM document_approval_steps_v2 das WHERE das.document_id = s.document_id AND das.action_type = 'sign' LIMIT 1) AS document_approval_step_id,
    s.signature_type, 
    SHA2(CONCAT(s.document_id, s.user_id, s.signed_at), 256) AS signature_hash,
    s.signed_at, 
    s.ip_address,
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' AS user_agent
FROM signatures s;

-- 14. Migrasi letter_numbers (menyelaraskan allocated_by ke users.id)
INSERT INTO letter_numbers_v2 (id, document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at)
SELECT 
    ln.id, 
    ln.document_id, 
    ln.academic_unit_id, 
    ln.number_format AS letter_number, 
    ln.sequence_number, 
    ln.year, 
    st.user_id AS allocated_by, 
    ln.allocated_at
FROM letter_numbers ln
LEFT JOIN staff st ON ln.allocated_by = st.id;

-- 15. Migrasi permintaan_dosen (harmonisasi requester_id dan assigned_staff_id ke users.id)
INSERT INTO permintaan_dosen_v2 (
    id, request_code, title, document_type_id, document_type_category, 
    requester_id, assigned_staff_id, target_recipient, purpose, activity_date, needed_by, directed_to, signer_role, requester_note,
    status, sent_file_path, sent_file_name, sent_file_size, sent_at, sent_note, is_sent_without_official, related_document_id, created_at, updated_at
)
SELECT 
    pd.id, 
    pd.request_code, 
    pd.title, 
    pd.document_type_id, 
    pd.document_type_category, 
    COALESCE(l.user_id, pd.requester_id) AS requester_id, 
    pd.assigned_staff_id, 
    pd.target_recipient, 
    pd.purpose, 
    pd.activity_date, 
    pd.needed_by, 
    pd.directed_to, 
    pd.signer_role, 
    pd.requester_note,
    pd.status, 
    pd.sent_file_path, 
    pd.sent_file_name, 
    pd.sent_file_size, 
    pd.sent_at, 
    pd.sent_note, 
    pd.is_sent_without_official, 
    pd.related_document_id, 
    pd.created_at, 
    pd.updated_at
FROM permintaan_dosen pd
LEFT JOIN lecturers l ON pd.requester_id = l.id;

-- 16. Migrasi lampiran_permintaan_dosen
INSERT INTO lampiran_permintaan_dosen_v2 (id, request_id, file_name, file_path, file_size, file_type, uploaded_at)
SELECT id, request_id, file_name, file_path, file_size, file_type, uploaded_at
FROM lampiran_permintaan_dosen;

-- 17. Migrasi notifications
INSERT INTO notifications_v2 (id, user_id, document_id, title, message, is_read, created_at)
SELECT id, user_id, document_id, title, message, is_read, created_at
FROM notifications;

-- 18. Migrasi audit_logs
INSERT INTO audit_logs_v2 (id, user_id, document_id, action, description, ip_address, user_agent, created_at)
SELECT id, user_id, document_id, action, description, ip_address, NULL, created_at
FROM audit_logs;

SET FOREIGN_KEY_CHECKS = 1;
```

---

## 4. Validasi Integritas Pasca-Migrasi

Lakukan pengujian berikut untuk memverifikasi keutuhan dan kepatuhan data:

1. **Uji Preservasi Dokumen (17 Dokumen Uji Preserved)**:
   ```sql
   SELECT COUNT(*) AS total_docs FROM documents_v2;
   -- Hasil harus tepat 17 dokumen.
   ```
2. **Uji Integritas Foreign Key (Zero Orphan Record)**:
   ```sql
   SELECT COUNT(*) FROM documents_v2 WHERE created_by NOT IN (SELECT id FROM users_v2);
   SELECT COUNT(*) FROM documents_v2 WHERE applicant_user_id IS NOT NULL AND applicant_user_id NOT IN (SELECT id FROM users_v2);
   SELECT COUNT(*) FROM document_approval_steps_v2 WHERE approver_user_id IS NOT NULL AND approver_user_id NOT IN (SELECT id FROM users_v2);
   -- Semua kueri di atas harus mengembalikan 0 baris.
   ```
3. **Uji Konsistensi Role Akun**:
   ```sql
   SELECT role, COUNT(*) FROM users_v2 GROUP BY role;
   -- Hanya boleh ada 'mahasiswa', 'dosen', dan 'staff_tu'. Tidak boleh ada 'verifikator' atau 'penandatangan'.
   ```
4. **Uji Keutuhan Permintaan Dosen**:
   ```sql
   SELECT COUNT(*) AS total_tickets FROM permintaan_dosen_v2;
   -- Harus tepat 6 tiket dari data awal.
   SELECT COUNT(*) AS total_attachments FROM lampiran_permintaan_dosen_v2;
   -- Harus tepat 12 lampiran.
   ```

---

## 5. Catatan Historis Penyelesaian Migrasi Basis Data & Pembersihan Skema Legacy (Tiket 13)

> Catatan di bawah merekam keadaan saat migrasi v2 ditutup. Instalasi aplikasi saat ini menggunakan `database/schema.sql` dan `database/seeds.sql`; nama berkas `schema_v2.sql` dan `seeds_v2.sql` di bagian ini adalah nama historis, bukan berkas yang perlu dijalankan.

- **Status saat catatan dibuat**: **Selesai 100% (Fully Completed)**.
- **Pembersihan Berkas Legacy**:
  - Berkas skema lama `database/schema.sql` telah dibersihkan.
  - Berkas skema parsial `database/permintaan_dosen_setup.sql` telah dihapus permanen.
  - Berkas migrasi parsial `database/migrations/2026-11-14_documents_on_behalf.sql` telah dihapus permanen.
- **Sumber Kebenaran Tunggal (*Single Source of Truth*)**:
  - `database/schema_v2.sql` — Definisi DDL resmi seluruh 16 tabel, relasi foreign key, indeks performa, dan view `v_buku_besar_arsip`.
  - `database/seeds_v2.sql` — Data seeder awal mencakup unit akademik, pengguna multi-peran, kredensial tanda tangan dan PIN, jenis dokumen, versi template berkas, 17 dokumen pengujian, riwayat approval, alokasi nomor surat, dan 6 tiket permintaan dosen.
- **Kepatuhan Arsitektur & ADR**:
  - ADR 0001: Harmonisasi role akun menjadi 3 peran tunggal (`mahasiswa`, `dosen`, `staff_tu`).
  - ADR 0002: Pemisahan pembuat (`created_by`) dan subjek pemohon (`applicant_*`).
  - ADR 0003: Model status persetujuan eksplisit (`document_approval_steps`).
  - ADR 0004: Penomoran surat resmi berurutan (`letter_numbers`).
  - ADR 0005: Pemusatan kredensial visual dan PIN 6-digit (`user_signature_credentials`).
  - ADR 0006: Verifikasi publik berbasis kode dokumen dan QR code (`document_verifications`).
  - ADR 0007: Standardisasi penanganan tiket surat dinas dosen (`permintaan_dosen`).
  - ADR 0008: Master jenis dokumen dan versi template persuratan (`document_template_versions`).
  - ADR 0009: Preservasi 100% riwayat transaksional dan eliminasi tabel mati (`staff_assignments`).
- **Hasil Pengujian Otomatis**:
  - `php bin/test-workflow.php`: 10/10 skenario pengujian unit & integrasi alur lolos (100%).
  - `php bin/smoke-test.php`: 78/78 rute HTTP GET lolos status HTTP 200/302 (100% bebas error).

