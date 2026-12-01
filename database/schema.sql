-- ============================================================================
-- SIGNET Database Schema v2 (Generasi ke-2)
-- Sistem Informasi Generasi & Tanda Tangan Elektronik Terintegrasi
-- 
-- Karakteristik Skema v2:
-- 1. Normalisasi Penuh Derajat Ketiga (3NF)
-- 2. Pemisahan Peran Akun Pengguna ('mahasiswa','dosen','staff_tu') dari Penugasan Alur (ADR 0001)
-- 3. Pemisahan Pembuat Dokumen (created_by) dan Subjek Pemohon (applicant_*) (ADR 0002)
-- 4. Isolasi Alur Transaksional (document_approval_steps) dari Blueprint Master (approval_routes) (ADR 0003)
-- 5. Alokasi Atomik Nomor Surat Resmi (letter_numbers) saat Finalisasi (ADR 0004)
-- 6. Normalisasi Kredensial Tanda Tangan ke user_signature_credentials (ADR 0005)
-- 7. Histori Versi Berkas Append-Only (document_versions) (ADR 0006)
-- 8. Sinkronisasi Tiket Permintaan Dosen (permintaan_dosen & lampiran) (ADR 0007)
-- 9. Proyeksi Kueri Transaksional Buku Besar Arsip (v_buku_besar_arsip) (ADR 0008)
-- 10. Eliminasi Tabel Mati (staff_assignments) dan Preservasi Data 100% (ADR 0009)
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+00:00';

-- ----------------------------------------------------------------------------
-- 1. Unit Akademik (Jurusan & Program Studi)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS academic_units;
CREATE TABLE academic_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT 'Nama unit akademik (Jurusan / Prodi)',
    code VARCHAR(20) NOT NULL UNIQUE COMMENT 'Kode/singkatan unik (JTIK, TI, TRPL, dll)',
    type ENUM('jurusan', 'prodi') NOT NULL COMMENT 'Tingkatan hierarki',
    parent_id INT NULL COMMENT 'ID Jurusan induk jika type = prodi',
    letter_format VARCHAR(150) NULL DEFAULT '{urut}/{code}/{jenis}/{bulan}/{tahun}' COMMENT 'Pola format nomor surat resmi unit',
    degree_level VARCHAR(20) NULL DEFAULT 'D4' COMMENT 'Jenjang gelar (D3, D4, dll)',
    admin_user_id INT NULL COMMENT 'Akun staff/admin penanggung jawab prodi',
    is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Aktif, 0 = Nonaktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_academic_units_parent FOREIGN KEY (parent_id) 
        REFERENCES academic_units(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_academic_units_admin FOREIGN KEY (admin_user_id)
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_academic_units_type (type),
    INDEX idx_academic_units_parent (parent_id),
    INDEX idx_academic_units_admin (admin_user_id),
    INDEX idx_academic_units_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Master data unit kelembagaan akademik';

-- ----------------------------------------------------------------------------
-- 2. Pengguna Sistem (Akun & Otentikasi Murni)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE COMMENT 'Alamat email institusi untuk login',
    password VARCHAR(255) NOT NULL COMMENT 'Hash Bcrypt kata sandi',
    role ENUM('mahasiswa', 'dosen', 'staff_tu', 'master_admin') NOT NULL COMMENT 'Peran otentikasi tunggal (ADR 0001 & Master Admin)',
    is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Aktif, 0 = Nonaktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Akun autentikasi murni pengguna sistem';

-- ----------------------------------------------------------------------------
-- 3. Kredensial Penandatanganan Pengguna (Spesimen Tanda Tangan & PIN)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS user_signature_credentials;
CREATE TABLE user_signature_credentials (
    user_id INT PRIMARY KEY COMMENT 'Relasi 1-to-1 ke akun pengguna',
    signature_image MEDIUMTEXT NULL COMMENT 'Spesimen tanda tangan visual (Base64 PNG transparan / path file)',
    pin_hash VARCHAR(255) NULL COMMENT 'Bcrypt hash kode keamanan PIN 6 digit',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_signature_credentials_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kredensial penandatanganan terpusat (ADR 0005)';

-- ----------------------------------------------------------------------------
-- 4. Profil Mahasiswa
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS students;
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE COMMENT 'Relasi ke users.id',
    nim VARCHAR(30) NOT NULL UNIQUE COMMENT 'Nomor Induk Mahasiswa',
    name VARCHAR(150) NOT NULL COMMENT 'Nama lengkap mahasiswa',
    academic_unit_id INT NOT NULL COMMENT 'Program studi mahasiswa',
    semester INT NOT NULL DEFAULT 1 COMMENT 'Semester aktif (1-8)',
    class_name VARCHAR(50) NOT NULL DEFAULT '1A' COMMENT 'Kelas: kode Prodi, jalur kerja sama, semester, dan kelompok',
    entry_year INT NULL COMMENT 'Tahun angkatan masuk',
    phone VARCHAR(20) NULL COMMENT 'Nomor kontak/WhatsApp',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_students_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_students_unit (academic_unit_id),
    INDEX idx_students_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Data profil kemahasiswaan';

-- ----------------------------------------------------------------------------
-- 5. Profil Dosen
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS lecturers;
CREATE TABLE lecturers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE COMMENT 'Relasi ke users.id',
    nip VARCHAR(30) NOT NULL UNIQUE COMMENT 'Nomor Induk Pegawai',
    nidn VARCHAR(30) NULL COMMENT 'Nomor Induk Dosen Nasional',
    name VARCHAR(150) NOT NULL COMMENT 'Nama lengkap beserta gelar akademik',
    academic_unit_id INT NOT NULL COMMENT 'Unit homebase (Jurusan/Prodi)',
    position VARCHAR(100) NULL COMMENT 'Jabatan struktural/fungsional',
    phone VARCHAR(20) NULL COMMENT 'Nomor kontak dosen',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lecturers_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_lecturers_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    UNIQUE KEY uq_lecturers_nidn (nidn),
    INDEX idx_lecturers_unit (academic_unit_id),
    INDEX idx_lecturers_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Data profil pendidik dan pejabat struktural';

-- ----------------------------------------------------------------------------
-- 6. Profil Staff Tata Usaha
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS staff;
CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE COMMENT 'Relasi ke users.id',
    nip VARCHAR(30) NOT NULL UNIQUE COMMENT 'Nomor Induk Pegawai staf TU',
    name VARCHAR(150) NOT NULL COMMENT 'Nama lengkap staf administrasi',
    academic_unit_id INT NOT NULL COMMENT 'Unit kerja operasional (Jurusan/Prodi)',
    service_category VARCHAR(100) NULL COMMENT 'Kategori layanan administrasi',
    phone VARCHAR(20) NULL COMMENT 'Nomor kontak staf',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_staff_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_staff_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_staff_unit (academic_unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Data profil staf tata usaha pengelola administrasi';

-- ----------------------------------------------------------------------------
-- 7. Profil Master Admin
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS admins;
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE COMMENT 'Relasi ke users.id',
    nip VARCHAR(30) NOT NULL UNIQUE COMMENT 'Nomor Induk Pegawai Master Admin',
    name VARCHAR(150) NOT NULL COMMENT 'Nama lengkap administrator',
    phone VARCHAR(20) NULL COMMENT 'Nomor kontak administrator',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_admins_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_admins_nip (nip),
    INDEX idx_admins_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Data profil administrator master sistem';

-- ----------------------------------------------------------------------------
-- 8. Afiliasi Dosen ke Unit Akademik (Multi-Unit Assignment)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS lecturer_affiliations;
CREATE TABLE lecturer_affiliations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lecturer_id INT NOT NULL COMMENT 'Relasi ke lecturers.id',
    academic_unit_id INT NOT NULL COMMENT 'Relasi ke academic_units.id',
    is_primary TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = Unit Homebase Utama, 0 = Afiliasi Sekunder',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lecturer_affiliations_lecturer FOREIGN KEY (lecturer_id) 
        REFERENCES lecturers(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_lecturer_affiliations_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY uq_lecturer_unit (lecturer_id, academic_unit_id),
    INDEX idx_lecturer_affiliations_primary (lecturer_id, is_primary)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pemetaan penugasan dosen ke unit akademik';

-- ----------------------------------------------------------------------------
-- 9. Jabatan Struktural Akademik
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS positions;
CREATE TABLE positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT 'Nama jabatan (Kajur, Sekretaris Jurusan, Kaprodi, dll)',
    academic_unit_id INT NOT NULL COMMENT 'Unit akademik tempat jabatan berada',
    lecturer_id INT NULL COMMENT 'Dosen pemegang jabatan aktif (NULL jika kosong)',
    status ENUM('definitif', 'plt', 'kosong') NOT NULL DEFAULT 'definitif' COMMENT 'Status penugasan jabatan',
    start_date DATE NULL COMMENT 'Tanggal mulai menjabat',
    end_date DATE NULL COMMENT 'Tanggal akhir masa jabatan / masa berlaku PLT',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_positions_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_positions_lecturer FOREIGN KEY (lecturer_id) 
        REFERENCES lecturers(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_positions_unit (academic_unit_id),
    INDEX idx_positions_lecturer (lecturer_id),
    INDEX idx_positions_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Daftar jabatan struktural dan penugasan pejabat';

-- ----------------------------------------------------------------------------
-- 10. Riwayat Suksesi Jabatan & Rekaman Dampak Dokumen
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS position_history;
CREATE TABLE position_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    position_id INT NOT NULL COMMENT 'Relasi ke positions.id',
    previous_lecturer_id INT NULL COMMENT 'Dosen pemegang jabatan sebelumnya',
    new_lecturer_id INT NULL COMMENT 'Dosen pemegang jabatan baru',
    status ENUM('definitif', 'plt', 'kosong') NOT NULL DEFAULT 'definitif',
    start_date DATE NULL,
    end_date DATE NULL,
    affected_documents_count INT NOT NULL DEFAULT 0 COMMENT 'Jumlah dokumen tertunda yang dialihkan wewenangnya',
    notes TEXT NULL COMMENT 'Catatan alasan pergantian jabatan',
    changed_by INT NULL COMMENT 'Akun Master Admin pengubah (users.id)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_position_history_position FOREIGN KEY (position_id) 
        REFERENCES positions(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_position_history_prev_lecturer FOREIGN KEY (previous_lecturer_id) 
        REFERENCES lecturers(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_position_history_new_lecturer FOREIGN KEY (new_lecturer_id) 
        REFERENCES lecturers(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_position_history_changed_by FOREIGN KEY (changed_by) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_position_history_position (position_id),
    INDEX idx_position_history_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Buku besar riwayat pergantian jabatan struktural';

-- ----------------------------------------------------------------------------
-- 11. Riwayat Batch Impor Data Pengguna
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS admin_import_batches;
CREATE TABLE admin_import_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_name VARCHAR(255) NOT NULL COMMENT 'Nama berkas impor CSV/XLSX',
    total_rows INT NOT NULL DEFAULT 0 COMMENT 'Total baris data dalam berkas',
    valid_rows INT NOT NULL DEFAULT 0 COMMENT 'Jumlah baris data berhasil divalidasi',
    invalid_rows INT NOT NULL DEFAULT 0 COMMENT 'Jumlah baris data gagal/ditolak',
    status ENUM('validated', 'rejected') NOT NULL DEFAULT 'validated' COMMENT 'Status validasi berkas',
    notes TEXT NULL COMMENT 'Catatan hasil validasi / rincian baris ditolak',
    created_by INT NULL COMMENT 'Akun Master Admin yang mengunggah (users.id)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_admin_import_batches_creator FOREIGN KEY (created_by) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_admin_import_batches_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Jejak audit impor batch data sivitas akademika';

-- ----------------------------------------------------------------------------
-- 12. Master Jenis Dokumen
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS document_types;
CREATE TABLE document_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL COMMENT 'Nama jenis surat (cth: Surat Keterangan Aktif)',
    code VARCHAR(30) NOT NULL UNIQUE COMMENT 'Kode alfanumerik unik jenis surat (SK-AKTIF, dll)',
    category ENUM('pejabat', 'langsung_dosen', 'tanda_tangan_mandiri') NOT NULL COMMENT 'Jalur alur persetujuan',
    review_scope ENUM('prodi', 'jurusan', 'none', 'dosen') NOT NULL DEFAULT 'prodi' COMMENT 'Unit pemeriksa awal: Prodi, Jurusan, Tanpa TU (none), atau Dosen langsung',
    academic_unit_id INT NULL COMMENT 'NULL/Jurusan = Global Jurusan; Prodi = Lokal Prodi (Scoping)',
    requires_letter_number TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = Wajib nomor resmi saat finalisasi',
    description TEXT NULL COMMENT 'Deskripsi/syarat pengajuan surat',
    editable_rules TEXT NULL COMMENT 'Daftar bagian yang boleh diubah mahasiswa (JSON array)',
    restricted_rules TEXT NULL COMMENT 'Daftar bagian yang dilarang diubah mahasiswa (JSON array)',
    format_rules TEXT NULL COMMENT 'Aturan format berkas pengajuan (JSON array)',
    system_placeholders TEXT NULL COMMENT 'Fallback daftar placeholder sistem jenis dokumen (JSON array)',
    is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Aktif, 0 = Nonaktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_document_types_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_document_types_category (category),
    INDEX idx_document_types_review_scope (review_scope),
    INDEX idx_document_types_scope_unit (academic_unit_id, review_scope, is_active),
    INDEX idx_document_types_unit (academic_unit_id),
    INDEX idx_document_types_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Master klasifikasi jenis surat resmi institusi';

-- ----------------------------------------------------------------------------
-- 8. Master Template Dokumen
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS document_templates;
CREATE TABLE document_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_type_id INT NOT NULL COMMENT 'Relasi ke jenis dokumen',
    academic_unit_id INT NULL COMMENT 'NULL/Jurusan = Global; Prodi = Lokal',
    name VARCHAR(150) NOT NULL COMMENT 'Nama formulir template surat',
    description TEXT NULL COMMENT 'Petunjuk pengisian template',
    file_path VARCHAR(500) NOT NULL COMMENT 'Path berkas template aktif (DOCX/PDF)',
    version INT NOT NULL DEFAULT 1 COMMENT 'Nomor versi aktif saat ini',
    uploaded_by INT NOT NULL COMMENT 'Akun staf/admin pengunggah template aktif',
    is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Status publikasi template',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_document_templates_type FOREIGN KEY (document_type_id) 
        REFERENCES document_types(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_document_templates_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_document_templates_uploader FOREIGN KEY (uploaded_by) 
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_document_templates_type (document_type_id),
    INDEX idx_document_templates_unit (academic_unit_id),
    INDEX idx_document_templates_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Master berkas formulir dan template surat';

-- ----------------------------------------------------------------------------
-- 9. Riwayat Versi Template Dokumen
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS document_template_versions;
CREATE TABLE document_template_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    template_id INT NOT NULL COMMENT 'Relasi ke master template',
    version_string VARCHAR(20) NOT NULL COMMENT 'Label versi UI (v1.0, v2.1, dll)',
    version_number INT NOT NULL DEFAULT 1 COMMENT 'Angka versi urut integer',
    file_path VARCHAR(500) NOT NULL COMMENT 'Path berkas fisik versi ini',
    file_name VARCHAR(255) NULL COMMENT 'Nama asli berkas yang diunggah',
    file_size_kb INT NULL DEFAULT 0 COMMENT 'Ukuran berkas dalam KB',
    change_notes TEXT NULL COMMENT 'Catatan rilis revisi template',
    system_placeholders TEXT NULL COMMENT 'Daftar variabel placeholder sistem (JSON/teks)',
    is_active TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 jika versi ini adalah versi yang sedang aktif',
    uploaded_by INT NOT NULL COMMENT 'Akun staf yang mengunggah versi ini',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_template_versions_template FOREIGN KEY (template_id) 
        REFERENCES document_templates(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_template_versions_uploader FOREIGN KEY (uploaded_by) 
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_tmpl_ver_template (template_id),
    INDEX idx_tmpl_ver_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Riwayat versi template surat (menggantikan session mock)';

-- ----------------------------------------------------------------------------
-- 10. Master Rute Persetujuan Default (Blueprint Workflow)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS approval_routes;
CREATE TABLE approval_routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_type_id INT NOT NULL COMMENT 'Jenis dokumen pemilik blueprint alur',
    step_order INT NOT NULL COMMENT 'Nomor urutan tahapan (1, 2, dst)',
    role_type ENUM('staff_tu', 'verifikator', 'penandatangan') NOT NULL COMMENT 'Peran fungsional alur',
    role_label VARCHAR(100) NOT NULL COMMENT 'Label sebutan (Staff TU, Kaprodi, Kajur)',
    action_type ENUM('verify', 'sign') NOT NULL DEFAULT 'verify' COMMENT 'Aksi: ACC atau Tanda Tangan',
    assigned_user_id INT NULL COMMENT 'Akun dosen/pejabat default (users.id)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_approval_routes_type FOREIGN KEY (document_type_id) 
        REFERENCES document_types(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_approval_routes_user FOREIGN KEY (assigned_user_id) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    UNIQUE KEY uq_approval_routes_step (document_type_id, step_order),
    INDEX idx_approval_routes_user (assigned_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Blueprint rantai tahapan persetujuan default jenis surat';

-- ----------------------------------------------------------------------------
-- 11. Dokumen Transaksi Utama
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS documents;
CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_code VARCHAR(50) NOT NULL UNIQUE COMMENT 'Kode Pengajuan alfanumerik unik (PGJ-YYYY-XXXX / MND-YYYY-XXXX)',
    title VARCHAR(255) NOT NULL COMMENT 'Judul / perihal surat',
    subject VARCHAR(255) NULL COMMENT 'Rincian deskripsi keperluan',
    document_type_id INT NOT NULL COMMENT 'Jenis surat yang diajukan',
    created_by INT NOT NULL COMMENT 'Akun penginput draf ke sistem (ADR 0002)',
    applicant_type ENUM('mahasiswa', 'dosen', 'unit_internal') NOT NULL DEFAULT 'mahasiswa' COMMENT 'Subjek pemilik kepentingan surat (ADR 0002)',
    applicant_user_id INT NULL COMMENT 'ID akun mahasiswa atau dosen pemohon (users.id)',
    applicant_academic_unit_id INT NULL COMMENT 'Unit akademik pemohon (wajib jika unit_internal)',
    route_type ENUM('pejabat', 'langsung_dosen', 'tanda_tangan_mandiri') NOT NULL COMMENT 'Jalur pengesahan surat',
    status ENUM(
        'draft',
        'checking_staff',
        'in_verification',
        'waiting_signature',
        'signed',
        'rejected',
        'revision_needed',
        'withdrawn'
    ) NOT NULL DEFAULT 'draft' COMMENT 'Satu sumber kebenaran status siklus hidup dokumen',
    current_step INT NOT NULL DEFAULT 0 COMMENT 'Indeks tahapan aktif pada document_approval_steps',
    is_route_customized TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 jika rute tahapan diubah oleh Staff TU',
    file_path VARCHAR(500) NULL COMMENT 'Lokasi berkas PDF draf/terbit terkini',
    letter_number VARCHAR(100) NULL COMMENT 'Denormalisasi string nomor surat resmi saat status signed',
    rejection_reason TEXT NULL COMMENT 'Alasan penolakan mutlak / instruksi revisi berkas',
    notes TEXT NULL COMMENT 'Catatan pembuat dokumen untuk Staff TU',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_documents_type FOREIGN KEY (document_type_id) 
        REFERENCES document_types(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_documents_creator FOREIGN KEY (created_by) 
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_documents_applicant_user FOREIGN KEY (applicant_user_id) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_documents_applicant_unit FOREIGN KEY (applicant_academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_documents_created_by (created_by),
    INDEX idx_documents_applicant (applicant_type, applicant_user_id),
    INDEX idx_documents_type (document_type_id),
    INDEX idx_documents_status (status),
    INDEX idx_documents_route_type (route_type),
    INDEX idx_documents_letter_number (letter_number),
    INDEX idx_documents_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel transaksi utama dokumen dan surat akademik';

-- ----------------------------------------------------------------------------
-- 12. Versi Berkas Dokumen (Histori Revisi File Append-Only)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS document_versions;
CREATE TABLE document_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL COMMENT 'Relasi ke transaksi dokumen',
    version_number INT NOT NULL DEFAULT 1 COMMENT 'Nomor urut versi (1, 2, dst)',
    file_path VARCHAR(500) NOT NULL COMMENT 'Path penyimpanan berkas fisik PDF',
    file_size INT NOT NULL COMMENT 'Ukuran berkas dalam Bytes',
    uploaded_by INT NOT NULL COMMENT 'Akun pengunggah berkas versi ini',
    change_notes TEXT NULL COMMENT 'Catatan perbaikan berkas revisi',
    is_final TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = Berkas akhir sah bertanda tangan digital resmi',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_document_versions_document FOREIGN KEY (document_id) 
        REFERENCES documents(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_document_versions_uploader FOREIGN KEY (uploaded_by) 
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    UNIQUE KEY uq_document_versions_seq (document_id, version_number),
    INDEX idx_doc_ver_uploader (uploaded_by),
    INDEX idx_doc_ver_final (is_final)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Histori berkas fisik draf dan revisi dokumen';

-- ----------------------------------------------------------------------------
-- 13. Tahapan Persetujuan Dokumen (Instansiasi Alur Konkret Transaksional)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS document_approval_steps;
CREATE TABLE document_approval_steps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL COMMENT 'Relasi ke dokumen transaksi',
    step_order INT NOT NULL COMMENT 'Urutan tahapan persetujuan (1, 2, dst)',
    approver_user_id INT NULL COMMENT 'Akun dosen/pejabat yang ditugaskan (users.id)',
    role_type ENUM('staff_tu', 'verifikator', 'penandatangan') NOT NULL DEFAULT 'verifikator' COMMENT 'Peran alur',
    role_label VARCHAR(100) NOT NULL COMMENT 'Label jabatan pejabat (Staff TU, Kaprodi, Kajur)',
    action_type ENUM('verify', 'sign') NOT NULL DEFAULT 'verify' COMMENT 'Aksi: ACC atau Tanda Tangan',
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending' COMMENT 'Status tahapan ini',
    rejection_reason TEXT NULL COMMENT 'Alasan penolakan / koreksi revisi jika ditolak',
    decision_note TEXT NULL COMMENT 'Catatan persetujuan opsional dari verifikator',
    action_at TIMESTAMP NULL COMMENT 'Waktu eksekusi tindakan persetujuan/penolakan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_doc_steps_document FOREIGN KEY (document_id) 
        REFERENCES documents(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_doc_steps_approver FOREIGN KEY (approver_user_id) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    UNIQUE KEY uq_doc_approval_steps_seq (document_id, step_order),
    INDEX idx_doc_steps_approver (approver_user_id),
    INDEX idx_doc_steps_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tahapan persetujuan konkret per dokumen transaksi';

-- ----------------------------------------------------------------------------
-- 14. Bukti Tanda Tangan Digital & Mandiri
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS signatures;
CREATE TABLE signatures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL COMMENT 'Relasi ke dokumen yang disahkan',
    user_id INT NOT NULL COMMENT 'Akun penandatangan yang memvalidasi PIN',
    document_approval_step_id INT NULL COMMENT 'Relasi ke langkah alur (NULL jika tanda tangan mandiri)',
    signature_type ENUM('digital', 'self_sign') NOT NULL COMMENT 'Tipe tanda tangan',
    signature_hash VARCHAR(64) NULL COMMENT 'Hash SHA-256 berkas untuk audit dan QR Code publik',
    signed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu resmi penandatanganan',
    ip_address VARCHAR(45) NULL COMMENT 'Alamat IP perangkat penandatangan',
    user_agent VARCHAR(255) NULL COMMENT 'Informasi peramban/klien',
    CONSTRAINT fk_signatures_document FOREIGN KEY (document_id) 
        REFERENCES documents(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_signatures_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_signatures_step FOREIGN KEY (document_approval_step_id) 
        REFERENCES document_approval_steps(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_signatures_doc (document_id),
    INDEX idx_signatures_user (user_id),
    INDEX idx_signatures_type (signature_type),
    INDEX idx_signatures_hash (signature_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Log bukti tanda tangan elektronik untuk keabsahan hukum';

-- ----------------------------------------------------------------------------
-- 15. Alokasi Nomor Surat Resmi Instansi
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS letter_numbers;
CREATE TABLE letter_numbers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL UNIQUE COMMENT 'Relasi 1-to-1 ke dokumen resmi',
    academic_unit_id INT NOT NULL COMMENT 'Unit penerbit surat resmi',
    letter_number VARCHAR(100) NOT NULL UNIQUE COMMENT 'String nomor surat lengkap (cth: 042/PL27.15/KM/2026)',
    sequence_number INT NOT NULL COMMENT 'Nomor urut integer per tahun kalender',
    year INT NOT NULL COMMENT 'Tahun kalender surat',
    allocated_by INT NOT NULL COMMENT 'Akun pengguna yang mengalokasikan nomor (saat tanda tangan)',
    allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu pencatatan nomor resmi',
    CONSTRAINT fk_letter_numbers_document FOREIGN KEY (document_id) 
        REFERENCES documents(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_letter_numbers_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_letter_numbers_allocated_by FOREIGN KEY (allocated_by) 
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    UNIQUE KEY uq_letter_numbers_seq (academic_unit_id, sequence_number, year),
    INDEX idx_letter_numbers_unit_year (academic_unit_id, year),
    INDEX idx_letter_numbers_allocated_by (allocated_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Buku besar alokasi nomor surat resmi institusi (ADR 0004)';

-- ----------------------------------------------------------------------------
-- 16. Tiket Permintaan Dosen
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS permintaan_dosen;
CREATE TABLE permintaan_dosen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_code VARCHAR(50) NOT NULL UNIQUE COMMENT 'Kode tiket (PMT-YYYY-XXXX)',
    title VARCHAR(255) NOT NULL COMMENT 'Judul / perihal surat yang diminta',
    document_type_id INT NOT NULL COMMENT 'Jenis surat dinas',
    document_type_category VARCHAR(100) NULL COMMENT 'Kategori surat (Kegiatan, Administrasi, dll)',
    requester_id INT NOT NULL COMMENT 'Akun dosen pemohon (users.id)',
    assigned_staff_id INT NULL COMMENT 'Akun staf TU penangan (users.id)',
    target_recipient VARCHAR(255) NULL COMMENT 'Instansi/pihak yang dituju',
    purpose TEXT NOT NULL COMMENT 'Rincian keperluan lengkap surat',
    activity_date DATE NULL COMMENT 'Tanggal kegiatan dinas',
    needed_by DATE NULL COMMENT 'Batas waktu surat dibutuhkan',
    directed_to VARCHAR(150) NULL COMMENT 'Unit TU tujuan',
    signer_role VARCHAR(100) NULL COMMENT 'Pejabat penandatangan yang diharapkan (Kajur/Kaprodi)',
    requester_note TEXT NULL COMMENT 'Catatan tambahan dari dosen pemohon',
    status ENUM('baru', 'diproses', 'menunggu_info', 'selesai', 'dialihkan') NOT NULL DEFAULT 'baru' COMMENT 'Status tiket permintaan',
    sent_file_path VARCHAR(500) NULL COMMENT 'Path berkas surat jadi yang dikirim ke dosen',
    sent_file_name VARCHAR(255) NULL COMMENT 'Nama berkas surat jadi',
    sent_file_size INT NULL COMMENT 'Ukuran berkas hasil kirim (Bytes)',
    sent_at TIMESTAMP NULL COMMENT 'Waktu staf mengirim berkas jadi ke dosen',
    sent_note TEXT NULL COMMENT 'Pesan staf saat mengirimkan berkas',
    is_sent_without_official TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 jika dikirim langsung tanpa tanda tangan pejabat',
    related_document_id INT NULL COMMENT 'ID dokumen resmi terkait jika diproses via alur approval (documents.id)',
    cancel_reason TEXT NULL COMMENT 'Alasan pembatalan/pengalihan jika dosen membatalkan tiket',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_permintaan_dosen_type FOREIGN KEY (document_type_id) 
        REFERENCES document_types(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_permintaan_dosen_requester FOREIGN KEY (requester_id) 
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_permintaan_dosen_staff FOREIGN KEY (assigned_staff_id) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_permintaan_dosen_related_doc FOREIGN KEY (related_document_id) 
        REFERENCES documents(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_permintaan_dosen_req (requester_id),
    INDEX idx_permintaan_dosen_staff (assigned_staff_id),
    INDEX idx_permintaan_dosen_status (status),
    INDEX idx_permintaan_dosen_related_doc (related_document_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tiket permohonan surat dinas dari dosen ke Staff TU (ADR 0007)';

-- ----------------------------------------------------------------------------
-- 17. Berkas Lampiran Permintaan Dosen
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS lampiran_permintaan_dosen;
CREATE TABLE lampiran_permintaan_dosen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL COMMENT 'Relasi ke tiket permintaan induk',
    file_name VARCHAR(255) NOT NULL COMMENT 'Nama berkas asli lampiran',
    file_path VARCHAR(500) NOT NULL COMMENT 'Path berkas fisik lampiran di storage',
    file_size INT NOT NULL COMMENT 'Ukuran berkas dalam Bytes',
    file_type VARCHAR(50) NULL COMMENT 'Tipe ekstensi berkas (pdf, xlsx, docx, png)',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lampiran_request FOREIGN KEY (request_id) 
        REFERENCES permintaan_dosen(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_lampiran_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Berkas lampiran pendukung permintaan surat dosen';

-- ----------------------------------------------------------------------------
-- 18. Notifikasi Pengguna (In-App Event-Driven)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL COMMENT 'Akun penerima notifikasi',
    document_id INT NULL COMMENT 'Tautan dokumen transaksi pemicu notifikasi',
    title VARCHAR(255) NOT NULL COMMENT 'Judul notifikasi',
    message TEXT NOT NULL COMMENT 'Pesan isi notifikasi',
    is_read TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0 = Belum dibaca, 1 = Terbaca',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notifications_document FOREIGN KEY (document_id) 
        REFERENCES documents(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_notifications_user_read (user_id, is_read),
    INDEX idx_notifications_document (document_id),
    INDEX idx_notifications_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pemberitahuan in-app pengguna sistem (ADR 0008)';

-- ----------------------------------------------------------------------------
-- 24. Log Audit Kepatuhan Sistem
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS audit_logs;
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL COMMENT 'Akun pengguna pelaku aktivitas (users.id)',
    document_id INT NULL COMMENT 'Dokumen transaksi objek aktivitas (documents.id)',
    action VARCHAR(100) NOT NULL COMMENT 'Nama aksi sistem (LOGIN, SUBMIT, SIGN, REJECT, dll)',
    description TEXT NULL COMMENT 'Penjelasan kronologis peristiwa',
    ip_address VARCHAR(45) NULL COMMENT 'Alamat IP pengguna',
    user_agent VARCHAR(255) NULL COMMENT 'Informasi browser/klien pengguna',
    academic_unit_id INT NULL COMMENT 'Unit akademik terkait aksi (ADR 0008 & Master Admin)',
    object_label VARCHAR(255) NULL COMMENT 'Label objek yang dimanipulasi',
    changes_json TEXT NULL COMMENT 'JSON perubahan data (before/after)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu pencatatan log (append-only)',
    CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_audit_logs_document FOREIGN KEY (document_id) 
        REFERENCES documents(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_audit_logs_unit FOREIGN KEY (academic_unit_id) 
        REFERENCES academic_units(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_audit_logs_user (user_id),
    INDEX idx_audit_logs_document (document_id),
    INDEX idx_audit_logs_action (action),
    INDEX idx_audit_logs_unit (academic_unit_id),
    INDEX idx_audit_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Jejak audit kepatuhan digital append-only (ADR 0008 & Master Admin)';

-- ----------------------------------------------------------------------------
-- 25. Proyeksi Kueri Transaksional: View Buku Besar Arsip (ADR 0008)
-- ----------------------------------------------------------------------------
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
    stu.class_name,
    stu.semester,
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
    COALESCE(
        (
            SELECT COALESCE(stf.name, u.email, das.role_label)
            FROM document_approval_steps das
            LEFT JOIN users u ON das.approver_user_id = u.id
            LEFT JOIN staff stf ON das.approver_user_id = stf.user_id
            WHERE das.document_id = d.id AND (das.role_type = 'staff_tu' OR das.step_order = 0)
            LIMIT 1
        ),
        (
            SELECT stf.name
            FROM staff stf
            WHERE stf.academic_unit_id = d.applicant_academic_unit_id
            LIMIT 1
        ),
        'Admin Prodi Teknik Informatika'
    ) AS initial_checked_by,
    COALESCE(
        signer_u.name,
        (
            SELECT COALESCE(l2.name, das.role_label)
            FROM document_approval_steps das
            LEFT JOIN lecturers l2 ON das.approver_user_id = l2.user_id
            WHERE das.document_id = d.id AND das.action_type = 'sign'
            ORDER BY das.step_order DESC
            LIMIT 1
        )
    ) AS final_signer_name,
    COALESCE(
        signer_u.nip,
        (
            SELECT l2.nip
            FROM document_approval_steps das
            LEFT JOIN lecturers l2 ON das.approver_user_id = l2.user_id
            WHERE das.document_id = d.id AND das.action_type = 'sign'
            ORDER BY das.step_order DESC
            LIMIT 1
        )
    ) AS final_signer_nip,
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
LEFT JOIN (
    SELECT s3.document_id, s3.signed_at
    FROM signatures s3
    WHERE s3.id = (
        SELECT MAX(s4.id)
        FROM signatures s4
        WHERE s4.document_id = s3.document_id
          AND s4.signature_type = 'digital'
    )
) sig ON sig.document_id = d.id
WHERE d.status IN ('signed', 'rejected', 'withdrawn', 'waiting_signature');

SET FOREIGN_KEY_CHECKS = 1;
