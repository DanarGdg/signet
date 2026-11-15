-- ===================================================
-- SIGNET Database Schema (Clean Normalized Architecture)
-- Sistem Tanda Tangan Elektronik & Watermark
-- ===================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Unit Akademik (Jurusan & Program Studi)
DROP TABLE IF EXISTS academic_units;
CREATE TABLE academic_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    type ENUM('jurusan', 'prodi') NOT NULL,
    parent_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES academic_units(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Pengguna Sistem (Akun & Otentikasi Murni)
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('mahasiswa','staff_tu','verifikator','penandatangan') NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Master Data Mahasiswa
DROP TABLE IF EXISTS students;
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    nim VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    academic_unit_id INT NOT NULL,
    semester INT NOT NULL DEFAULT 1,
    class_name VARCHAR(20) NOT NULL DEFAULT '1A',
    entry_year INT NULL,
    phone VARCHAR(20) NULL,
    signature_image TEXT NULL,
    pin_hash VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Master Data Dosen / Pejabat (Verifikator & Penandatangan)
DROP TABLE IF EXISTS lecturers;
CREATE TABLE lecturers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    nip VARCHAR(30) NOT NULL UNIQUE,
    nidn VARCHAR(30) NULL,
    name VARCHAR(150) NOT NULL,
    academic_unit_id INT NOT NULL,
    position VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    signature_image TEXT NULL,
    pin_hash VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Master Data Staff TU
DROP TABLE IF EXISTS staff;
CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    nip VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    academic_unit_id INT NOT NULL,
    service_category VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Jenis Dokumen
DROP TABLE IF EXISTS document_types;
CREATE TABLE document_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    category ENUM('pejabat','langsung_dosen','tanda_tangan_mandiri') NOT NULL,
    academic_unit_id INT NOT NULL,
    requires_letter_number TINYINT(1) DEFAULT 0,
    description TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Template Dokumen
DROP TABLE IF EXISTS document_templates;
CREATE TABLE document_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_type_id INT NOT NULL,
    academic_unit_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    file_path VARCHAR(500) NOT NULL,
    version INT DEFAULT 1,
    uploaded_by INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id) ON DELETE RESTRICT,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Approval Routes (Master Alur Verifikasi per Jenis Dokumen)
DROP TABLE IF EXISTS approval_routes;
CREATE TABLE approval_routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_type_id INT NOT NULL,
    step_order INT NOT NULL,
    role_type ENUM('staff_tu','verifikator','penandatangan') NOT NULL,
    role_label VARCHAR(100) NOT NULL,
    action_type ENUM('verify','sign') NOT NULL DEFAULT 'verify',
    assigned_lecturer_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_lecturer_id) REFERENCES lecturers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Penugasan Staff TU (Operational Scope)
DROP TABLE IF EXISTS staff_assignments;
CREATE TABLE staff_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    academic_unit_id INT NOT NULL,
    service_category VARCHAR(100) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Dokumen (Pengajuan Dokumen Mahasiswa)
DROP TABLE IF EXISTS documents;
CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_code VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NULL,
    document_type_id INT NOT NULL,
    student_id INT NULL,
    staff_id INT NULL,
    signer_id INT NULL,
    on_behalf_type ENUM('student','lecturer','internal') NOT NULL DEFAULT 'student',
    on_behalf_lecturer_id INT NULL,
    route_type ENUM('pejabat','langsung_dosen','tanda_tangan_mandiri') NOT NULL,
    status ENUM(
        'draft','checking_staff','in_verification',
        'waiting_signature','signed','rejected','revision_needed'
    ) NOT NULL DEFAULT 'draft',
    current_step INT DEFAULT 0,
    is_route_customized TINYINT(1) DEFAULT 0,
    file_path VARCHAR(500) NULL,
    letter_number VARCHAR(100) NULL,
    rejection_reason TEXT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    FOREIGN KEY (signer_id) REFERENCES lecturers(id) ON DELETE SET NULL,
    FOREIGN KEY (on_behalf_lecturer_id) REFERENCES lecturers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Versi Dokumen (Histori File)
DROP TABLE IF EXISTS document_versions;
CREATE TABLE document_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    version_number INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    uploaded_by INT NOT NULL,
    change_notes TEXT NULL,
    is_final TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tahapan Verifikasi (Multi-level Verifier)
DROP TABLE IF EXISTS verification_steps;
CREATE TABLE verification_steps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    step_order INT NOT NULL,
    verifier_id INT NULL,
    role_label VARCHAR(100) NOT NULL DEFAULT 'Kaprodi',
    action_type ENUM('verify','sign') NOT NULL DEFAULT 'verify',
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT NULL,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (verifier_id) REFERENCES lecturers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Tanda Tangan (Riwayat Penandatanganan)
DROP TABLE IF EXISTS signatures;
CREATE TABLE signatures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    user_id INT NOT NULL,
    signature_type ENUM('digital','self_sign') NOT NULL,
    signed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Audit Logs (Log Aktivitas Sistem)
DROP TABLE IF EXISTS audit_logs;
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    document_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Nomor Surat (Letter Numbers)
DROP TABLE IF EXISTS letter_numbers;
CREATE TABLE letter_numbers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NULL,
    academic_unit_id INT NOT NULL,
    number_format VARCHAR(100) NOT NULL,
    sequence_number INT NOT NULL,
    year INT NOT NULL,
    allocated_by INT NOT NULL,
    allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE SET NULL,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id) ON DELETE RESTRICT,
    FOREIGN KEY (allocated_by) REFERENCES staff(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_number_per_unit (academic_unit_id, sequence_number, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Notifikasi
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    document_id INT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Permintaan Surat dari Dosen ke Staff TU
DROP TABLE IF EXISTS permintaan_dosen;
CREATE TABLE permintaan_dosen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_code VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    document_type_id INT NOT NULL,
    requester_id INT NOT NULL,
    target_recipient VARCHAR(255) NOT NULL,
    purpose TEXT NOT NULL,
    activity_date DATE NULL,
    needed_by DATE NULL,
    directed_to VARCHAR(150) NULL,
    signer_role VARCHAR(100) NULL,
    requester_note TEXT NULL,
    status ENUM('baru','diproses','selesai','ditolak') NOT NULL DEFAULT 'baru',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (requester_id) REFERENCES lecturers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
