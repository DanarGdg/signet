# Perancangan Basis Data SIGNET v2: ERD & Kamus Data

Dokumen ini memuat arsitektur basis data SIGNET Generasi ke-2 (v2), dirancang berdasarkan analisis komprehensif sistem berjalan (`00-as-is.md`), ketentuan Glosarium (`GLOSSARY.md`), dan seluruh Keputusan Arsitektur (`docs/adr/0001` s.d. `0009`).

---

## 1. Prinsip Utama Perancangan

1. **Kepatuhan Glosarium & Nomenklatur Tunggal**:
   - Seluruh entitas, atribut, dan relasi merujuk langsung ke istilah baku dalam [GLOSSARY.md](../../GLOSSARY.md).
   - Menghindari istilah rancu seperti `verifier`/`signer` sebagai role akun, `draft number` untuk nomor surat, atau `dead table` yang tidak termodelkan.
2. **Normalisasi Penuh Derajat Ketiga (3NF)**:
   - Menghilangkan redundansi data antar tabel (seperti spesimen tanda tangan dan hash PIN yang sebelumnya menduplikasi `students` dan `lecturers`).
   - Seluruh dependensi parsial dan transitif dieliminasi. Pengecualian denormalisasi terisolasi hanya pada string nomor surat resmi (`documents.letter_number`) untuk performa kueri baca dan integritas tampilan statis pasca-finalisasi.
3. **Satu Sumber Kebenaran (Single Source of Truth)**:
   - Status dokumen terpusat secara deterministik pada kolom `documents.status` dan `document_approval_steps.status`.
   - Rute approval yang berjalan diisolasi pada `document_approval_steps` (disalin dari blueprint `approval_routes`), sehingga perubahan rute transaksional tidak merusak master template.
   - Buku besar arsip surat tidak menggunakan tabel terpisah, melainkan proyeksi kueri transaksional (`v_buku_besar_arsip`).
4. **Pembersihan Entitas Mati & Pemisahan Aktor**:
   - Menghapus tabel `staff_assignments` yang tidak pernah digunakan.
   - Memisahkan secara tegas antara Akun Otentikasi (`users.role`), Pembuat Dokumen (`documents.created_by`), dan Subjek Pemohon (`documents.applicant_type`, `applicant_user_id`, `applicant_academic_unit_id`).

---

## 2. Diagram Hubungan Entitas (Mermaid ERD v2)

```mermaid
erDiagram
    academic_units ||--o{ academic_units : "parent_id"
    academic_units ||--o{ students : "enrolled_in"
    academic_units ||--o{ lecturers : "assigned_to"
    academic_units ||--o{ staff : "assigned_to"
    academic_units ||--o{ document_types : "scopes"
    academic_units ||--o{ document_templates : "scopes"
    academic_units ||--o{ documents : "internal_unit"
    academic_units ||--o{ letter_numbers : "allocates_for"

    users ||--o| user_signature_credentials : "has"
    users ||--o| students : "profile_for"
    users ||--o| lecturers : "profile_for"
    users ||--o| staff : "profile_for"

    users ||--o{ documents : "created_by"
    users ||--o{ documents : "applicant_user"
    users ||--o{ document_templates : "uploaded_by"
    users ||--o{ document_template_versions : "uploaded_by"
    users ||--o{ approval_routes : "default_assigned"
    users ||--o{ document_approval_steps : "assigned_approver"
    users ||--o{ document_versions : "uploaded_by"
    users ||--o{ signatures : "signed_by"
    users ||--o{ letter_numbers : "allocated_by"
    users ||--o{ permintaan_dosen : "requested_by"
    users ||--o{ permintaan_dosen : "handled_by"
    users ||--o{ notifications : "receives"
    users ||--o{ audit_logs : "actor"

    document_types ||--o{ document_templates : "has"
    document_types ||--o{ approval_routes : "defines_blueprint"
    document_types ||--o{ documents : "categorizes"
    document_types ||--o{ permintaan_dosen : "requested_type"

    document_templates ||--o{ document_template_versions : "versions"

    documents ||--o{ document_versions : "file_history"
    documents ||--o{ document_approval_steps : "approval_workflow"
    documents ||--o{ signatures : "signature_records"
    documents ||--o| letter_numbers : "allocated_number"
    documents ||--o{ notifications : "triggers"
    documents ||--o{ audit_logs : "logged_for"
    documents ||--o| permintaan_dosen : "fulfills_ticket"

    permintaan_dosen ||--o{ lampiran_permintaan_dosen : "attachments"

    academic_units {
        int id PK
        varchar name
        varchar code UK
        enum type "jurusan, prodi"
        int parent_id FK
        timestamp created_at
        timestamp updated_at
    }

    users {
        int id PK
        varchar email UK
        varchar password
        enum role "mahasiswa, dosen, staff_tu"
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }

    user_signature_credentials {
        int user_id PK, FK
        mediumtext signature_image
        varchar pin_hash
        timestamp created_at
        timestamp updated_at
    }

    students {
        int id PK
        int user_id UK, FK
        varchar nim UK
        varchar name
        int academic_unit_id FK
        int semester
        varchar class_name
        int entry_year
        varchar phone
        timestamp created_at
        timestamp updated_at
    }

    lecturers {
        int id PK
        int user_id UK, FK
        varchar nip UK
        varchar nidn
        varchar name
        int academic_unit_id FK
        varchar position
        varchar phone
        timestamp created_at
        timestamp updated_at
    }

    staff {
        int id PK
        int user_id UK, FK
        varchar nip UK
        varchar name
        int academic_unit_id FK
        varchar service_category
        varchar phone
        timestamp created_at
        timestamp updated_at
    }

    document_types {
        int id PK
        varchar name
        varchar code UK
        enum category "pejabat, langsung_dosen, tanda_tangan_mandiri"
        int academic_unit_id FK
        tinyint requires_letter_number
        text description
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }

    document_templates {
        int id PK
        int document_type_id FK
        int academic_unit_id FK
        varchar name
        text description
        varchar file_path
        int version
        int uploaded_by FK
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }

    document_template_versions {
        int id PK
        int template_id FK
        varchar version_string
        int version_number
        varchar file_path
        varchar file_name
        int file_size_kb
        text change_notes
        text system_placeholders
        tinyint is_active
        int uploaded_by FK
        timestamp created_at
    }

    approval_routes {
        int id PK
        int document_type_id FK
        int step_order
        enum role_type "staff_tu, verifikator, penandatangan"
        varchar role_label
        enum action_type "verify, sign"
        int assigned_user_id FK
        timestamp created_at
    }

    documents {
        int id PK
        varchar submission_code UK
        varchar title
        varchar subject
        int document_type_id FK
        int created_by FK
        enum applicant_type "mahasiswa, dosen, unit_internal"
        int applicant_user_id FK
        int applicant_academic_unit_id FK
        enum route_type "pejabat, langsung_dosen, tanda_tangan_mandiri"
        enum status "draft, checking_staff, in_verification, waiting_signature, signed, rejected, revision_needed, withdrawn"
        int current_step
        tinyint is_route_customized
        varchar file_path
        varchar letter_number
        text rejection_reason
        text notes
        timestamp created_at
        timestamp updated_at
    }

    document_versions {
        int id PK
        int document_id FK
        int version_number
        varchar file_path
        int file_size
        int uploaded_by FK
        text change_notes
        tinyint is_final
        timestamp created_at
    }

    document_approval_steps {
        int id PK
        int document_id FK
        int step_order
        int approver_user_id FK
        enum role_type "staff_tu, verifikator, penandatangan"
        varchar role_label
        enum action_type "verify, sign"
        enum status "pending, approved, rejected"
        text rejection_reason
        text decision_note
        timestamp action_at
        timestamp created_at
        timestamp updated_at
    }

    signatures {
        int id PK
        int document_id FK
        int user_id FK
        int document_approval_step_id FK
        enum signature_type "digital, self_sign"
        varchar signature_hash
        timestamp signed_at
        varchar ip_address
        varchar user_agent
    }

    letter_numbers {
        int id PK
        int document_id UK, FK
        int academic_unit_id FK
        varchar letter_number UK
        int sequence_number
        int year
        int allocated_by FK
        timestamp allocated_at
    }

    permintaan_dosen {
        int id PK
        varchar request_code UK
        varchar title
        int document_type_id FK
        varchar document_type_category
        int requester_id FK
        int assigned_staff_id FK
        varchar target_recipient
        text purpose
        date activity_date
        date needed_by
        varchar directed_to
        varchar signer_role
        text requester_note
        enum status "baru, diproses, menunggu_info, selesai, dialihkan"
        varchar sent_file_path
        varchar sent_file_name
        int sent_file_size
        timestamp sent_at
        text sent_note
        tinyint is_sent_without_official
        int related_document_id FK
        text cancel_reason
        timestamp created_at
        timestamp updated_at
    }

    lampiran_permintaan_dosen {
        int id PK
        int request_id FK
        varchar file_name
        varchar file_path
        int file_size
        varchar file_type
        timestamp uploaded_at
    }

    notifications {
        int id PK
        int user_id FK
        int document_id FK
        varchar title
        text message
        tinyint is_read
        timestamp created_at
    }

    audit_logs {
        int id PK
        int user_id FK
        int document_id FK
        varchar action
        text description
        varchar ip_address
        varchar user_agent
        timestamp created_at
    }
```

---

## 3. Kamus Data Lengkap (Data Dictionary)

Berikut adalah definisi rinci untuk setiap entitas, kolom, tipe data, indeks, dan alasan desain arsitekturnya.

---

### 3.1. `academic_units` (Unit Akademik / Jurusan & Program Studi)
* **Tujuan**: Menyimpan struktur hierarki kelembagaan akademik institusi (`jurusan` sebagai induk dan `prodi` sebagai cabang).
* **Referensi ADR/Glosarium**: Master data kelembagaan, ADR 0009.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik unit akademik |
| `name` | VARCHAR(100) | NO | - | - | Nama resmi unit (cth: "Teknik Informatika") |
| `code` | VARCHAR(20) | NO | - | UNIQUE | Singkatan/kode alfanumerik unit (cth: "JTIK", "TI") |
| `type` | ENUM('jurusan', 'prodi') | NO | - | - | Tingkatan hierarki kelembagaan |
| `parent_id` | INT | YES | NULL | FK -> `academic_units(id)` ON DELETE SET NULL | Induk unit (NULL untuk Jurusan, ID Jurusan untuk Prodi) |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pencatatan data |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan data terakhir |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_academic_units_code (code)`
  - `INDEX idx_academic_units_parent (parent_id)`
  - `INDEX idx_academic_units_type (type)`
* **Alasan Desain & 3NF**:
  Hierarki self-referencing `parent_id` memenuhi 3NF tanpa perlu menduplikasi nama jurusan pada baris program studi.

---

### 3.2. `users` (Akun Pengguna Sistem)
* **Tujuan**: Entitas sentral autentikasi murni. Menangani kredensial login (email & kata sandi) dan role sistem eksklusif.
* **Referensi ADR/Glosarium**: ADR 0001 (Pemisahan Peran Akun Pengguna dan Penugasan Tahapan Dokumen).

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik akun pengguna |
| `email` | VARCHAR(100) | NO | - | UNIQUE | Alamat email institusi resmi untuk login |
| `password` | VARCHAR(255) | NO | - | - | Hash kata sandi terenkripsi (Bcrypt) |
| `role` | ENUM('mahasiswa', 'dosen', 'staff_tu') | NO | - | - | Peran otentikasi tunggal akun pengguna |
| `is_active` | TINYINT(1) | NO | 1 | - | Flag keaktifan akun (1 = aktif, 0 = dinonaktifkan) |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pendaftaran akun |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan akun |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_users_email (email)`
  - `INDEX idx_users_role (role)`
  - `INDEX idx_users_is_active (is_active)`
* **Alasan Desain & 3NF**:
  Mengeliminasi role ambigu `'verifikator'` dan `'penandatangan'` dari tabel pengguna sesuai ADR 0001. Dosen adalah satu role akun otentikasi (`dosen`), sedangkan tindakan verifikasi (ACC) dan tanda tangan ditangani pada tabel transaksi penugasan alur (`document_approval_steps`).

---

### 3.3. `user_signature_credentials` (Kredensial Penandatanganan Pengguna)
* **Tujuan**: Menyimpan data otentikasi lapis kedua berupa spesimen tanda tangan visual dan hash PIN keamanan 6 digit.
* **Referensi ADR/Glosarium**: ADR 0005 (Normalisasi Kredensial Tanda Tangan dan Audit Verifikasi Publik), Glosarium "Kredensial Penandatanganan".

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `user_id` | INT | NO | - | PRIMARY KEY, FK -> `users(id)` ON DELETE CASCADE | Pengenal pengguna pemilik kredensial |
| `signature_image` | MEDIUMTEXT | YES | NULL | - | Spesimen gambar tanda tangan visual (Base64 PNG transparan / path file) |
| `pin_hash` | VARCHAR(255) | YES | NULL | - | Hash kode keamanan 6 digit (Bcrypt) |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pembuatan kredensial |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan spesimen/PIN |

* **Indeks**:
  - `PRIMARY KEY (user_id)`
* **Alasan Desain & 3NF**:
  Memenuhi 3NF dan ADR 0005 dengan menyatukan kolom `signature_image` dan `pin_hash` yang sebelumnya diduplikasi di tabel `students` dan `lecturers`. Memisahkan data biner/Base64 berat dan hash PIN sensitif dari tabel `users` utama untuk meningkatkan performa query autentikasi rutin.

---

### 3.4. `students` (Profil Mahasiswa)
* **Tujuan**: Menyimpan atribut spesifik kemahasiswaan (NIM, semester, kelas, tahun angkatan).
* **Referensi ADR/Glosarium**: Glosarium "Mahasiswa", ADR 0001, ADR 0005.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik profil mahasiswa |
| `user_id` | INT | NO | - | UNIQUE, FK -> `users(id)` ON DELETE CASCADE | Relasi 1-to-1 ke akun pengguna |
| `nim` | VARCHAR(30) | NO | - | UNIQUE | Nomor Induk Mahasiswa |
| `name` | VARCHAR(150) | NO | - | - | Nama lengkap mahasiswa beserta gelar (bila ada) |
| `academic_unit_id` | INT | NO | - | FK -> `academic_units(id)` ON DELETE RESTRICT | Program studi tempat mahasiswa terdaftar |
| `semester` | INT | NO | 1 | - | Semester akademik aktif (1 s.d. 8+) |
| `class_name` | VARCHAR(20) | NO | '1A' | - | Nama rombongan belajar/kelas (cth: "5C", "3A") |
| `entry_year` | INT | YES | NULL | - | Tahun masuk mahasiswa (cth: 2024) |
| `phone` | VARCHAR(20) | YES | NULL | - | Nomor kontak/WhatsApp aktif mahasiswa |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pendaftaran mahasiswa |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan profil |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_students_user_id (user_id)`
  - `UNIQUE KEY uq_students_nim (nim)`
  - `INDEX idx_students_unit (academic_unit_id)`
  - `INDEX idx_students_name (name)`
* **Alasan Desain & 3NF**:
  Tabel profil terisolasi 1-to-1 dengan `users`. Kolom kredensial dipindahkan ke `user_signature_credentials`.

---

### 3.5. `lecturers` (Profil Dosen)
* **Tujuan**: Menyimpan atribut data pendidik (NIP, NIDN, jabatan struktural, unit homebase).
* **Referensi ADR/Glosarium**: Glosarium "Dosen", ADR 0001, ADR 0005.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik profil dosen |
| `user_id` | INT | NO | - | UNIQUE, FK -> `users(id)` ON DELETE CASCADE | Relasi 1-to-1 ke akun pengguna |
| `nip` | VARCHAR(30) | NO | - | UNIQUE | Nomor Induk Pegawai |
| `nidn` | VARCHAR(30) | YES | NULL | - | Nomor Induk Dosen Nasional (opsional) |
| `name` | VARCHAR(150) | NO | - | - | Nama lengkap dosen beserta gelar akademik |
| `academic_unit_id` | INT | NO | - | FK -> `academic_units(id)` ON DELETE RESTRICT | Unit kelembagaan homebase (Jurusan/Prodi) |
| `position` | VARCHAR(100) | YES | NULL | - | Jabatan tugas (cth: "Ketua Program Studi TI", "Ketua Jurusan TIK") |
| `phone` | VARCHAR(20) | YES | NULL | - | Nomor kontak dosen |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pembuatan data dosen |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan profil |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_lecturers_user_id (user_id)`
  - `UNIQUE KEY uq_lecturers_nip (nip)`
  - `INDEX idx_lecturers_unit (academic_unit_id)`
  - `INDEX idx_lecturers_name (name)`
* **Alasan Desain & 3NF**:
  Menyimpan murni data kepagawaian dosen. Seluruh peran penugasan dinamis (Kaprodi, Kajur, Penguji) dipetakan via akun atau relasi tahapan.

---

### 3.6. `staff` (Profil Staff Tata Usaha)
* **Tujuan**: Menyimpan data personil staf tata usaha pengelola administrasi persuratan.
* **Referensi ADR/Glosarium**: Glosarium "Staff TU", ADR 0001, ADR 0009.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik profil staf TU |
| `user_id` | INT | NO | - | UNIQUE, FK -> `users(id)` ON DELETE CASCADE | Relasi 1-to-1 ke akun pengguna |
| `nip` | VARCHAR(30) | NO | - | UNIQUE | Nomor Induk Pegawai staf TU |
| `name` | VARCHAR(150) | NO | - | - | Nama lengkap staf administrasi |
| `academic_unit_id` | INT | NO | - | FK -> `academic_units(id)` ON DELETE RESTRICT | Unit kerja operasional staf (Jurusan atau Prodi) |
| `service_category` | VARCHAR(100) | YES | NULL | - | Lingkup layanan (cth: "Layanan Akademik & Kemahasiswaan TI") |
| `phone` | VARCHAR(20) | YES | NULL | - | Nomor kontak staf |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pencatatan data staf |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan profil |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_staff_user_id (user_id)`
  - `UNIQUE KEY uq_staff_nip (nip)`
  - `INDEX idx_staff_unit (academic_unit_id)`
* **Alasan Desain & 3NF**:
  Tabel `staff_assignments` dihapus karena penugasan operasional staf terdefinisi langsung pada `academic_unit_id` staf sesuai keputusan bisnis di `00-as-is.md`.

---

### 3.7. `document_types` (Master Jenis Dokumen)
* **Tujuan**: Klasifikasi master surat resmi yang menentukan blueprint alur, kebutuhan nomor surat, dan cakupan unit kelembagaan.
* **Referensi ADR/Glosarium**: Glosarium "Jenis Dokumen", ADR 0003, ADR 0004.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik master jenis dokumen |
| `name` | VARCHAR(150) | NO | - | - | Nama jenis surat (cth: "Surat Keterangan Mahasiswa Aktif") |
| `code` | VARCHAR(30) | NO | - | UNIQUE | Kode unik jenis surat (cth: "SK-AKTIF", "SP-MAGANG") |
| `category` | ENUM('pejabat', 'langsung_dosen', 'tanda_tangan_mandiri') | NO | - | - | Jalur proses bisnis persuratan |
| `academic_unit_id` | INT | YES | NULL | FK -> `academic_units(id)` ON DELETE SET NULL | Lingkup kepemilikan (NULL/Jurusan = Global Jurusan; Prodi = Khusus Prodi tersebut) |
| `requires_letter_number` | TINYINT(1) | NO | 0 | - | Flag apakah surat wajib mendapat nomor resmi saat ditandatangani |
| `description` | TEXT | YES | NULL | - | Keterangan/deskripsi syarat dan fungsi surat |
| `is_active` | TINYINT(1) | NO | 1 | - | Status aktif jenis surat (1 = aktif, 0 = nonaktif) |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pembuatan master |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu modifikasi data |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_document_types_code (code)`
  - `INDEX idx_document_types_unit (academic_unit_id)`
  - `INDEX idx_document_types_category (category)`
  - `INDEX idx_document_types_is_active (is_active)`
* **Alasan Desain & 3NF**:
  Kolom `academic_unit_id` NULLable mendukung scoping hierarki (Jurusan mewariskan jenis surat ke semua prodi, prodi dapat membuat jenis surat lokal mandiri) sesuai Keputusan Bisnis #2 pada `00-as-is.md`.

---

### 3.8. `document_templates` (Master Template Dokumen)
* **Tujuan**: Master berkas acuan / formulir template surat resmi yang dapat diunduh mahasiswa atau digunakan oleh Staff TU.
* **Referensi ADR/Glosarium**: Glosarium "Jenis Dokumen", ADR 0003, ADR 0009.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik template dokumen |
| `document_type_id` | INT | NO | - | FK -> `document_types(id)` ON DELETE CASCADE | Relasi ke jenis surat yang sesuai |
| `academic_unit_id` | INT | YES | NULL | FK -> `academic_units(id)` ON DELETE SET NULL | Lingkup kepemilikan template (NULL/Jurusan = Global; Prodi = Lokal) |
| `name` | VARCHAR(150) | NO | - | - | Nama tampilan template surat |
| `description` | TEXT | YES | NULL | - | Deskripsi petunjuk pengisian template |
| `file_path` | VARCHAR(500) | NO | - | - | Path berkas template aktif (DOCX/PDF) |
| `version` | INT | NO | 1 | - | Nomor versi aktif saat ini |
| `uploaded_by` | INT | NO | - | FK -> `users(id)` ON DELETE RESTRICT | Akun staf/admin pengunggah template aktif |
| `is_active` | TINYINT(1) | NO | 1 | - | Status aktif publikasi template |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pembuatan master template |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan template |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `INDEX idx_document_templates_type (document_type_id)`
  - `INDEX idx_document_templates_unit (academic_unit_id)`
  - `INDEX idx_document_templates_uploader (uploaded_by)`
  - `INDEX idx_document_templates_active (is_active)`
* **Alasan Desain & 3NF**:
  Kolom `file_path` dan `version` pada tabel master merefleksikan versi aktif untuk efisiensi kueri baca mahasiswa, sedangkan riwayat revisi template dicatat secara normal pada `document_template_versions`.

---

### 3.9. `document_template_versions` (Riwayat Versi Template Dokumen)
* **Tujuan**: Menyimpan jejak histori berkas template fisik, perubahan placeholder, dan catatan rilis versi template oleh Staff TU.
* **Referensi ADR/Glosarium**: ADR 0003, ADR 0009 (Menghilangkan mock session `$_SESSION['staff_template_versions']` dan runtime DDL).

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik versi template |
| `template_id` | INT | NO | - | FK -> `document_templates(id)` ON DELETE CASCADE | Relasi ke master template induk |
| `version_string` | VARCHAR(20) | NO | - | - | Label versi yang ditampilkan di UI (cth: "v1.0", "v2.1") |
| `version_number` | INT | NO | 1 | - | Angka urut versi integer untuk sorting matematis |
| `file_path` | VARCHAR(500) | NO | - | - | Path berkas template fisik |
| `file_name` | VARCHAR(255) | YES | NULL | - | Nama berkas asli saat diunggah |
| `file_size_kb` | INT | YES | 0 | - | Ukuran berkas dalam Kilobytes |
| `change_notes` | TEXT | YES | NULL | - | Catatan log perubahan isi template |
| `system_placeholders` | TEXT | YES | NULL | - | Daftar placeholder variabel sistem (JSON / teks) |
| `is_active` | TINYINT(1) | NO | 0 | - | Flag apakah versi ini yang sedang aktif digunakan |
| `uploaded_by` | INT | NO | - | FK -> `users(id)` ON DELETE RESTRICT | Akun staf yang mengunggah versi ini |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu rilis versi template |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `INDEX idx_tmpl_ver_template (template_id)`
  - `INDEX idx_tmpl_ver_uploader (uploaded_by)`
  - `INDEX idx_tmpl_ver_active (is_active)`
* **Alasan Desain & 3NF**:
  Memformalkan skema template versioning yang sebelumnya berupa mock session, menjamin riwayat audit perubahan template di level jurusan/prodi.

---

### 3.10. `approval_routes` (Rute Persetujuan Default)
* **Tujuan**: Blueprint alur verifikasi dan penandatanganan standar yang diwariskan saat pengajuan dokumen baru dibuat.
* **Referensi ADR/Glosarium**: Glosarium "Rute Persetujuan Default", ADR 0003.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik langkah blueprint rute |
| `document_type_id` | INT | NO | - | FK -> `document_types(id)` ON DELETE CASCADE | Jenis dokumen pemilik blueprint |
| `step_order` | INT | NO | - | - | Nomor urut tahapan (1, 2, 3, dst.) |
| `role_type` | ENUM('staff_tu', 'verifikator', 'penandatangan') | NO | - | - | Tipe peran fungsional tahapan alur |
| `role_label` | VARCHAR(100) | NO | - | - | Label jabatan tahapan (cth: "Staff TU", "Kaprodi", "Kajur") |
| `action_type` | ENUM('verify', 'sign') | NO | 'verify' | - | Jenis aksi yang dituntut (`verify` = ACC, `sign` = Tanda Tangan) |
| `assigned_user_id` | INT | YES | NULL | FK -> `users(id)` ON DELETE SET NULL | Pejabat spesifik default (merujuk ke akun `users.id`) |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu penetapan blueprint alur |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_approval_routes_step (document_type_id, step_order)`
  - `INDEX idx_approval_routes_user (assigned_user_id)`
* **Alasan Desain & 3NF**:
  Penyelarasan `assigned_user_id` merujuk langsung ke `users.id` (menggantikan `lecturers.id`) memastikan kompatibilitas penugasan dosen/pejabat sesuai ADR 0001 dan ADR 0003.

---

### 3.11. `documents` (Tabel Transaksi Utama Dokumen)
* **Tujuan**: Mencatat entitas transaksi dokumen persuratan akademik dari draf awal hingga pengesahan dan pengarsipan.
* **Referensi ADR/Glosarium**: Glosarium "Pembuat Dokumen", "Subjek Pemohon", "Kode Pengajuan", "Nomor Surat Resmi", ADR 0002, ADR 0004, ADR 0006.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal integer internal transaksi dokumen |
| `submission_code` | VARCHAR(50) | NO | - | UNIQUE | Kode pelacakan pengajuan alfanumerik (cth: "PGJ-2026-0142", "MND-2026-0041") |
| `title` | VARCHAR(255) | NO | - | - | Judul / perihal keperluan dokumen |
| `subject` | VARCHAR(255) | YES | NULL | - | Keterangan rincian ringkas keperluan |
| `document_type_id` | INT | NO | - | FK -> `document_types(id)` ON DELETE RESTRICT | Jenis surat resmi yang diajukan |
| `created_by` | INT | NO | - | FK -> `users(id)` ON DELETE RESTRICT | Akun pengguna yang menginput draf ke sistem |
| `applicant_type` | ENUM('mahasiswa', 'dosen', 'unit_internal') | NO | 'mahasiswa' | - | Klasifikasi subjek pemilik kepentingan atas surat |
| `applicant_user_id` | INT | YES | NULL | FK -> `users(id)` ON DELETE SET NULL | Akun pengguna subjek pemohon (mahasiswa atau dosen) |
| `applicant_academic_unit_id` | INT | YES | NULL | FK -> `academic_units(id)` ON DELETE SET NULL | Unit kelembagaan subjek pemohon (wajib jika `unit_internal`) |
| `route_type` | ENUM('pejabat', 'langsung_dosen', 'tanda_tangan_mandiri') | NO | - | - | Jalur alur proses bisnis pengesahan |
| `status` | ENUM('draft', 'checking_staff', 'in_verification', 'waiting_signature', 'signed', 'rejected', 'revision_needed', 'withdrawn') | NO | 'draft' | - | Sumber kebenaran tunggal siklus status dokumen |
| `current_step` | INT | NO | 0 | - | Posisi indeks urutan tahapan yang sedang aktif |
| `is_route_customized` | TINYINT(1) | NO | 0 | - | Flag apakah alur tahapan telah dimodifikasi oleh Staff TU |
| `file_path` | VARCHAR(500) | YES | NULL | - | Path berkas PDF aktif draf/surat terkini |
| `letter_number` | VARCHAR(100) | YES | NULL | - | String nomor surat resmi instansi (hanya terisi saat status `signed`) |
| `rejection_reason` | TEXT | YES | NULL | - | Catatan alasan penolakan mutlak atau instruksi revisi |
| `notes` | TEXT | YES | NULL | - | Catatan pembuat dokumen untuk Staff TU |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pertama kali draf diajukan |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu transisi status atau mutasi data |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_documents_submission_code (submission_code)`
  - `INDEX idx_documents_created_by (created_by)`
  - `INDEX idx_documents_applicant (applicant_type, applicant_user_id)`
  - `INDEX idx_documents_type (document_type_id)`
  - `INDEX idx_documents_status (status)`
  - `INDEX idx_documents_route_type (route_type)`
  - `INDEX idx_documents_letter_number (letter_number)`
  - `INDEX idx_documents_created_at (created_at)`
* **Alasan Desain & 3NF**:
  - **Eliminasi Sparse Columns (ADR 0002)**: Menggantikan 4 kolom sparse lama (`student_id`, `staff_id`, `on_behalf_type`, `on_behalf_lecturer_id`) dengan kombinasi `created_by` (siapa yang menginput) dan pasangan `applicant_type` + `applicant_user_id` + `applicant_academic_unit_id` (siapa subjek yang diwakili surat). Query pencarian pengajuan mahasiswa mandiri, pengajuan atas nama dosen, dan pengajuan internal jurusan menjadi seragam dan efisien tanpa klausa fallback `COALESCE`.
  - **Single Source of Truth Status**: Menambahkan status eksplisit `'withdrawn'` untuk penarikan dokumen sebelum diperiksa TU, mencegah kebingungan status di UI.
  - **Alokasi Nomor Surat (ADR 0004)**: `letter_number` bernilai `NULL` selama dalam proses verifikasi dan hanya dialokasikan secara atomik saat status menjadi `signed`. Nilai string dicatat sebagai denormalisasi terisolasi untuk menjamin imutabilitas pembacaan arsip persuratan resmi.

---

### 3.12. `document_versions` (Versi Berkas Dokumen)
* **Tujuan**: Merekam jejak fisik digital draf dokumen secara append-only pada setiap tahapan pengunggahan dan perbaikan.
* **Referensi ADR/Glosarium**: Glosarium "Versi Berkas", ADR 0006.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik entri versi berkas |
| `document_id` | INT | NO | - | FK -> `documents(id)` ON DELETE CASCADE | Relasi ke dokumen transaksi |
| `version_number` | INT | NO | 1 | - | Nomor urut versi berkas (v1, v2, dst.) |
| `file_path` | VARCHAR(500) | NO | - | - | Lokasi penyimpanan berkas PDF fisik |
| `file_size` | INT | NO | - | - | Ukuran berkas dalam satuan Bytes |
| `uploaded_by` | INT | NO | - | FK -> `users(id)` ON DELETE RESTRICT | Akun pengguna yang mengunggah versi berkas ini |
| `change_notes` | TEXT | YES | NULL | - | Catatan perbaikan berkas dari pengunggah |
| `is_final` | TINYINT(1) | NO | 0 | - | Flag berkas legal akhir yang telah disahkan & diberi nomor (1 = final) |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu berkas diunggah ke server |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_document_versions (document_id, version_number)`
  - `INDEX idx_doc_ver_uploader (uploaded_by)`
  - `INDEX idx_doc_ver_final (is_final)`
* **Alasan Desain & 3NF**:
  Tabel ini bersifat *append-only*. Setiap kali mahasiswa mengunggah revisi pada status `revision_needed`, baris baru di-insert dengan `version_number = MAX + 1` tanpa pernah menimpa berkas lama. Berkas bertanda tangan akhir ditandai `is_final = 1` saat status `signed`.

---

### 3.13. `document_approval_steps` (Tahapan Persetujuan Dokumen)
* **Tujuan**: Rangkaian langkah verifikasi dan penandatanganan konkret pada suatu dokumen transaksi tertentu yang dapat disesuaikan per dokumen oleh Staff TU.
* **Referensi ADR/Glosarium**: Glosarium "Tahapan Persetujuan Dokumen", ADR 0001, ADR 0003.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik langkah persetujuan dokumen |
| `document_id` | INT | NO | - | FK -> `documents(id)` ON DELETE CASCADE | Relasi ke dokumen transaksi induk |
| `step_order` | INT | NO | - | - | Urutan pelaksanaan langkah (1, 2, dst.) |
| `approver_user_id` | INT | YES | NULL | FK -> `users(id)` ON DELETE SET NULL | Akun pejabat/dosen yang ditugaskan mengeksekusi langkah ini |
| `role_type` | ENUM('staff_tu', 'verifikator', 'penandatangan') | NO | 'verifikator' | - | Peran fungsional alur |
| `role_label` | VARCHAR(100) | NO | - | - | Label sebutan pejabat pada UI (cth: "Kaprodi", "Kajur") |
| `action_type` | ENUM('verify', 'sign') | NO | 'verify' | - | Tuntutan aksi (`verify` = periksa/ACC, `sign` = tanda tangan digital) |
| `status` | ENUM('pending', 'approved', 'rejected') | NO | 'pending' | - | Status tahapan saat ini |
| `rejection_reason` | TEXT | YES | NULL | - | Alasan penolakan atau catatan pengembalian revisi |
| `decision_note` | TEXT | YES | NULL | - | Catatan persetujuan opsional dari verifikator |
| `action_at` | TIMESTAMP | YES | NULL | - | Waktu eksekusi persetujuan/penolakan dilakukan |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu inisialisasi langkah alur |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan status langkah |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_doc_approval_steps (document_id, step_order)`
  - `INDEX idx_doc_steps_approver (approver_user_id)`
  - `INDEX idx_doc_steps_status (status)`
* **Alasan Desain & 3NF**:
  - Menggantikan tabel `verification_steps` dengan nomenklatur baku Glosarium: `document_approval_steps`.
  - Mengarahkan `approver_user_id` ke `users.id` (bukan `lecturers.id`) agar konsisten dengan seluruh referensi pengguna pada sistem.
  - Memisahkan secara tegas urutan alur konkret per dokumen dari blueprint `approval_routes`, sehingga aksi "Ubah Rute" oleh Staff TU pada dokumen tertentu terisolasi penuh.

---

### 3.14. `signatures` (Log Penandatanganan Digital & Mandiri)
* **Tujuan**: Bukti hukum elektronik atas pembubuhan tanda tangan digital resmi institusi atau tanda tangan mandiri pengguna beserta jejak audit hash berkas.
* **Referensi ADR/Glosarium**: Glosarium "Tanda Tangan Digital", "Tanda Tangan Mandiri", ADR 0005.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik log penandatanganan |
| `document_id` | INT | NO | - | FK -> `documents(id)` ON DELETE CASCADE | Relasi ke dokumen yang ditandatangani |
| `user_id` | INT | NO | - | FK -> `users(id)` ON DELETE RESTRICT | Akun penandatangan yang memvalidasi PIN |
| `document_approval_step_id` | INT | YES | NULL | FK -> `document_approval_steps(id)` ON DELETE SET NULL | Relasi ke langkah alur (NULL untuk tanda tangan mandiri) |
| `signature_type` | ENUM('digital', 'self_sign') | NO | - | - | Tipe penandatanganan (`digital` alur resmi vs `self_sign` mandiri) |
| `signature_hash` | VARCHAR(64) | YES | NULL | - | Hash kriptografis berkas (SHA-256) untuk verifikasi QR Code |
| `signed_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pengesahan tanda tangan |
| `ip_address` | VARCHAR(45) | YES | NULL | - | Alamat IP jaringan perangkat penandatangan |
| `user_agent` | VARCHAR(255) | YES | NULL | - | Informasi peramban/klien saat penandatanganan |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `INDEX idx_signatures_doc (document_id)`
  - `INDEX idx_signatures_user (user_id)`
  - `INDEX idx_signatures_type (signature_type)`
  - `INDEX idx_signatures_hash (signature_hash)`
* **Alasan Desain & 3NF**:
  Dasar hukum audit dan pembuktian pada modul Verifikasi Dokumen Publik (`/verification`). Menyimpan hash dokumen yang dicocokkan saat pemindaian QR Code.

---

### 3.15. `letter_numbers` (Alokasi Nomor Surat Resmi)
* **Tujuan**: Mengalokasikan nomor urut legal instansi secara atomik per unit dan per tahun kalender saat finalisasi dokumen.
* **Referensi ADR/Glosarium**: Glosarium "Nomor Surat Resmi", ADR 0004.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik alokasi nomor surat |
| `document_id` | INT | NO | - | UNIQUE, FK -> `documents(id)` ON DELETE RESTRICT | Relasi 1-to-1 ke dokumen resmi yang disahkan |
| `academic_unit_id` | INT | NO | - | FK -> `academic_units(id)` ON DELETE RESTRICT | Unit penerbit surat (lingkup nomor urut) |
| `letter_number` | VARCHAR(100) | NO | - | UNIQUE | String nomor surat terformat lengkap (cth: "042/PL27.15/KM/2026") |
| `sequence_number` | INT | NO | - | - | Nomor urut integer pada tahun kalender tersebut |
| `year` | INT | NO | - | - | Tahun kalender penerbitan (cth: 2026) |
| `allocated_by` | INT | NO | - | FK -> `users(id)` ON DELETE RESTRICT | Akun pejabat/staf yang memicu alokasi nomor (saat tanda tangan) |
| `allocated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pencatatan nomor resmi ke buku besar |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_letter_numbers_doc (document_id)`
  - `UNIQUE KEY uq_letter_numbers_string (letter_number)`
  - `UNIQUE KEY uq_letter_numbers_seq (academic_unit_id, sequence_number, year)`
  - `INDEX idx_letter_numbers_unit_year (academic_unit_id, year)`
  - `INDEX idx_letter_numbers_allocated_by (allocated_by)`
* **Alasan Desain & 3NF**:
  - Memperbaiki `allocated_by` merujuk ke `users(id)` (sebelumnya `staff(id)`) agar mendukung penandatanganan oleh pejabat struktural dan dosen langsung sesuai ADR 0004.
  - Constraint `UNIQUE KEY uq_letter_numbers_seq (academic_unit_id, sequence_number, year)` menjamin tidak ada duplikasi nomor urut surat dalam satu unit dan tahun kalender secara database-enforced.

---

### 3.16. `permintaan_dosen` (Tiket Permintaan Dosen)
* **Tujuan**: Mengelola tiket permohonan surat dinas/tugas yang diajukan dosen ke Staff TU sebelum draf resmi diterbitkan.
* **Referensi ADR/Glosarium**: Glosarium "Tiket Permintaan Dosen", ADR 0007.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik tiket permintaan |
| `request_code` | VARCHAR(50) | NO | - | UNIQUE | Kode tiket permohonan (cth: "PMT-2026-0834") |
| `title` | VARCHAR(255) | NO | - | - | Judul / perihal surat dinas yang diminta |
| `document_type_id` | INT | NO | - | FK -> `document_types(id)` ON DELETE RESTRICT | Jenis surat dinas yang dimohonkan |
| `document_type_category` | VARCHAR(100) | YES | NULL | - | Kategori permohonan (cth: "Kegiatan", "Administrasi", "Penelitian") |
| `requester_id` | INT | NO | - | FK -> `users(id)` ON DELETE RESTRICT | Akun dosen pemohon (merujuk ke `users.id`) |
| `assigned_staff_id` | INT | YES | NULL | FK -> `users(id)` ON DELETE SET NULL | Akun staf TU yang ditugaskan memproses tiket |
| `target_recipient` | VARCHAR(255) | YES | NULL | - | Pihak/instansi tujuan surat |
| `purpose` | TEXT | NO | - | - | Rincian keperluan surat |
| `activity_date` | DATE | YES | NULL | - | Tanggal pelaksanaan kegiatan dinas |
| `needed_by` | DATE | YES | NULL | - | Batas waktu surat dibutuhkan oleh dosen |
| `directed_to` | VARCHAR(150) | YES | NULL | - | Unit TU tujuan (cth: "Admin Prodi Teknik Informatika") |
| `signer_role` | VARCHAR(100) | YES | NULL | - | Pejabat penandatangan yang diminta (cth: "Kajur", "Kaprodi") |
| `requester_note` | TEXT | YES | NULL | - | Catatan tambahan dari dosen pemohon |
| `status` | ENUM('baru', 'diproses', 'menunggu_info', 'selesai', 'dialihkan') | NO | 'baru' | - | Status siklus hidup tiket permintaan |
| `sent_file_path` | VARCHAR(500) | YES | NULL | - | Path berkas surat jadi yang dikirimkan staf ke dosen |
| `sent_file_name` | VARCHAR(255) | YES | NULL | - | Nama berkas surat jadi |
| `sent_file_size` | INT | YES | NULL | - | Ukuran berkas hasil kirim (Bytes) |
| `sent_at` | TIMESTAMP | YES | NULL | - | Waktu staf mengirimkan berkas hasil ke dosen |
| `sent_note` | TEXT | YES | NULL | - | Catatan penjelasan staf saat mengirim berkas |
| `is_sent_without_official` | TINYINT(1) | NO | 0 | - | Flag opsi: surat dikirim langsung tanpa tanda tangan pejabat |
| `related_document_id` | INT | YES | NULL | FK -> `documents(id)` ON DELETE SET NULL | Tautan ke draf dokumen resmi jika diproses via alur approval |
| `cancel_reason` | TEXT | YES | NULL | - | Alasan pembatalan/pengalihan jika dosen membatalkan tiket |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu tiket dibuat oleh dosen |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | Waktu pembaruan status tiket |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uq_permintaan_dosen_code (request_code)`
  - `INDEX idx_permintaan_dosen_req (requester_id)`
  - `INDEX idx_permintaan_dosen_staff (assigned_staff_id)`
  - `INDEX idx_permintaan_dosen_status (status)`
  - `INDEX idx_permintaan_dosen_related_doc (related_document_id)`
* **Alasan Desain & 3NF**:
  - Mengakhiri konflik skema antara `schema.sql` dan `permintaan_dosen_setup.sql`.
  - `requester_id` dan `assigned_staff_id` keduanya konsisten merujuk ke `users.id`, menghilangkan klausa join ganda ambigu `ON (lr.requester_id = l.id OR lr.requester_id = l.user_id)`.
  - Menghubungkan secara elegan tiket awal dengan dokumen resmi melalui kolom `related_document_id` (ADR 0007).

---

### 3.17. `lampiran_permintaan_dosen` (Lampiran Permintaan Dosen)
* **Tujuan**: Menyimpan berkas bukti pendukung (TOR, surat undangan, daftar peserta) yang disertakan dosen pada tiket permohonan.
* **Referensi ADR/Glosarium**: Glosarium "Lampiran Permintaan Dosen", ADR 0007.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik lampiran |
| `request_id` | INT | NO | - | FK -> `permintaan_dosen(id)` ON DELETE CASCADE | Relasi ke tiket permintaan induk |
| `file_name` | VARCHAR(255) | NO | - | - | Nama berkas lampiran asli |
| `file_path` | VARCHAR(500) | NO | - | - | Path berkas penyimpanan fisik di storage |
| `file_size` | INT | NO | - | - | Ukuran berkas lampiran (Bytes) |
| `file_type` | VARCHAR(50) | YES | NULL | - | Ekstensi/tipe berkas (cth: "pdf", "xlsx", "docx", "png") |
| `uploaded_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu lampiran diunggah |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `INDEX idx_lampiran_request (request_id)`
* **Alasan Desain & 3NF**:
  Tersinkronisasi penuh dengan relasi cascade. Jika tiket permintaan dibatalkan atau dihapus permanen, lampirannya terkelola secara konsisten.

---

### 3.18. `notifications` (Notifikasi Sistem In-App)
* **Tujuan**: Notifikasi real-time berbasis kejadian alur dokumen yang ditampilkan pada lonceng topbar pengguna.
* **Referensi ADR/Glosarium**: Glosarium "Notifikasi", ADR 0008.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik notifikasi |
| `user_id` | INT | NO | - | FK -> `users(id)` ON DELETE CASCADE | Penerima notifikasi |
| `document_id` | INT | YES | NULL | FK -> `documents(id)` ON DELETE SET NULL | Dokumen terkait yang memicu notifikasi |
| `title` | VARCHAR(255) | NO | - | - | Judul ringkas notifikasi |
| `message` | TEXT | NO | - | - | Isi pesan petunjuk tindak lanjut alur |
| `is_read` | TINYINT(1) | NO | 0 | - | Status terbaca (0 = belum dibaca, 1 = sudah dibaca) |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu notifikasi diterbitkan |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `INDEX idx_notifications_user_read (user_id, is_read)`
  - `INDEX idx_notifications_doc (document_id)`
  - `INDEX idx_notifications_created (created_at)`
* **Alasan Desain & 3NF**:
  Mempercepat query counter unread badge topbar melalui composite index `(user_id, is_read)`.

---

### 3.19. `audit_logs` (Log Audit Kepatuhan Sistem)
* **Tujuan**: Rekam jejak kepatuhan digital append-only untuk mendokumentasikan setiap aksi pengguna dan mutasi status dokumen.
* **Referensi ADR/Glosarium**: Glosarium "Log Audit", ADR 0008.

| Kolom | Tipe Data | Nullable | Default | Constraint | Deskripsi Fungsional |
|---|---|---|---|---|---|
| `id` | INT | NO | AUTO_INCREMENT | PRIMARY KEY | Pengenal unik catatan audit |
| `user_id` | INT | YES | NULL | FK -> `users(id)` ON DELETE SET NULL | Pengguna pelaku aksi (NULL untuk sistem/anonim) |
| `document_id` | INT | YES | NULL | FK -> `documents(id)` ON DELETE SET NULL | Dokumen objek aksi |
| `action` | VARCHAR(100) | NO | - | - | Kategori aksi (cth: "LOGIN", "SUBMIT_DOCUMENT", "SIGN_DIGITAL", "REJECT", "REUPLOAD") |
| `description` | TEXT | YES | NULL | - | Deskripsi kronologis detail peristiwa |
| `ip_address` | VARCHAR(45) | YES | NULL | - | Alamat IP pengguna |
| `user_agent` | VARCHAR(255) | YES | NULL | - | Peramban/platform yang digunakan pengguna |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | Waktu pencatatan jejak audit |

* **Indeks**:
  - `PRIMARY KEY (id)`
  - `INDEX idx_audit_logs_user (user_id)`
  - `INDEX idx_audit_logs_doc (document_id)`
  - `INDEX idx_audit_logs_action (action)`
  - `INDEX idx_audit_logs_created (created_at)`
* **Alasan Desain & 3NF**:
  Tabel ini murni *immutable append-only* dan tidak memiliki trigger `updated_at`. Menyediakan data audit kepatuhan hukum untuk halaman `GET /staff/logs`.

---

### 3.20. Proyeksi Kueri Transaksional: `v_buku_besar_arsip` (Database View)
* **Tujuan**: Proyeksi terintegrasi untuk halaman Arsip Surat (`GET /staff/archive`, `GET /staff/arsip-surat`) tanpa membuat tabel duplikat fisik.
* **Referensi ADR/Glosarium**: Glosarium "Buku Besar Arsip", ADR 0008.

* **Definisi View SQL**:
```sql
CREATE OR REPLACE VIEW v_buku_besar_arsip AS
SELECT 
    d.id AS document_id,
    d.submission_code,
    COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
    ln.sequence_number,
    COALESCE(ln.year, YEAR(d.created_at)) AS letter_year,
    d.title AS document_title,
    d.subject AS document_subject,
    dt.name AS document_type_name,
    dt.category AS document_type_category,
    d.applicant_type,
    d.applicant_user_id,
    CASE 
        WHEN d.applicant_type = 'mahasiswa' THEN stu.name
        WHEN d.applicant_type = 'dosen' THEN lect.name
        WHEN d.applicant_type = 'unit_internal' THEN au_doc.name
        ELSE COALESCE(stu.name, lect.name, creator.email)
    END AS applicant_name,
    CASE 
        WHEN d.applicant_type = 'mahasiswa' THEN stu.nim
        WHEN d.applicant_type = 'dosen' THEN lect.nip
        ELSE '-'
    END AS applicant_identifier,
    au_doc.name AS academic_unit_name,
    au_doc.code AS academic_unit_code,
    d.route_type,
    d.status AS document_status,
    d.file_path,
    signer_u.name AS final_signer_name,
    signer_u.nip AS final_signer_nip,
    sig.signed_at AS finalized_at,
    ln.allocated_at,
    d.rejection_reason,
    d.created_at AS submitted_at,
    d.updated_at
FROM documents d
JOIN document_types dt ON d.document_type_id = dt.id
LEFT JOIN academic_units au_doc ON d.applicant_academic_unit_id = au_doc.id
LEFT JOIN users creator ON d.created_by = creator.id
LEFT JOIN students stu ON d.applicant_user_id = stu.user_id
LEFT JOIN lecturers lect ON d.applicant_user_id = lect.user_id
LEFT JOIN letter_numbers ln ON ln.document_id = d.id
LEFT JOIN (
    SELECT s1.document_id, s1.user_id, s1.signed_at, l.name, l.nip
    FROM signatures s1
    JOIN lecturers l ON s1.user_id = l.user_id
    WHERE s1.id = (
        SELECT MAX(s2.id) 
        FROM signatures s2 
        WHERE s2.document_id = s1.document_id
    )
) signer_u ON signer_u.document_id = d.id
LEFT JOIN signatures sig ON sig.document_id = d.id AND sig.signature_type = 'digital'
WHERE d.status IN ('signed', 'rejected', 'withdrawn');
```

---

## 4. Evaluasi Normalisasi (1NF, 2NF, 3NF) & Rationale Tertulis

### 4.1. Bentuk Normal Pertama (1NF)
* Seluruh atribut bernilai atomik (tidak ada multivalue atau array yang disimpan dalam satu kolom teks tanpa normalisasi).
* Seluruh tabel memiliki Primary Key tunggal atau komposit yang unik secara konsisten.

### 4.2. Bentuk Normal Kedua (2NF)
* Seluruh atribut non-kunci bergantung sepenuhnya pada Primary Key masing-masing tabel.
* Pada tabel dengan composite key seperti `approval_routes (document_type_id, step_order)` dan `document_approval_steps (document_id, step_order)`, seluruh kolom deskriptif (`role_label`, `action_type`, `status`) bergantung penuh pada pasangan order dan induk dokumen.

### 4.3. Bentuk Normal Ketiga (3NF)
* Seluruh dependensi transitif telah dieliminasi:
  - Profil personal (`name`, `phone`, `unit`) dipisahkan ke tabel profil masing-masing (`students`, `lecturers`, `staff`), bukan pada tabel akun `users`.
  - Kredensial penandatanganan (`signature_image`, `pin_hash`) dipusatkan pada `user_signature_credentials`, tidak menduplikasi `students` dan `lecturers`.
  - Penomoran surat dipisahkan ke `letter_numbers` dan hanya merujuk `academic_unit_id` dan `sequence_number`.

### 4.4. Justifikasi Pengecualian Denormalisasi Terisolasi
* **`documents.letter_number` (String Denormalized Cache)**:
  - *Alasan*: Setelah surat resmi ditandatangani (`signed`), nomor surat bersifat permanen (*immutable*). Menyimpan string nomor surat langsung pada baris tabel `documents` mempercepat pembacaan daftar antrean/tabel dokumen tanpa mewajibkan JOIN berat ke tabel `letter_numbers` pada jutaan riwayat arsip. Integritas data tetap dijamin oleh relasi FK 1-to-1 ke `letter_numbers.document_id`.
* **`document_templates.file_path` & `document_templates.version` (Active Version Cache)**:
  - *Alasan*: Menjamin performa cepat saat mahasiswa mengakses katalog template publik prodi (`GET /templates`) tanpa harus mengeksekusi subquery `WHERE is_active = 1` ke `document_template_versions`. Riwayat lengkap seluruh versi tetap terpelihara pada `document_template_versions`.
