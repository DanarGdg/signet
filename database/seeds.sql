-- SIGNET baseline data for a fresh database.
-- Sample login password for all accounts: password123
-- Sample signature PIN for the student and Dosen accounts: 123456
-- PNJ program names are based on the official Academic and Student Affairs page:
-- https://akademik.pnj.ac.id/readmore/5e2016a01c6cc70c3069bd00/Program-Studi

SET NAMES utf8mb4;

-- PNJ departments and active study programs. Duplicate campus offerings and
-- historical program names are represented once, since academic_units has no
-- campus/location field.
INSERT INTO academic_units
    (id, name, code, type, parent_id, letter_format, degree_level, is_active)
VALUES
    (1, 'Jurusan Teknik Informatika dan Komputer', 'JTIK', 'jurusan', NULL, '{urut}/JTIK/{jenis}/{bulan}/{tahun}', NULL, 1),
    (101, 'Jurusan Teknik Mesin', 'JTM', 'jurusan', NULL, '{urut}/JTM/{jenis}/{bulan}/{tahun}', NULL, 1),
    (102, 'Jurusan Teknik Sipil', 'JTS', 'jurusan', NULL, '{urut}/JTS/{jenis}/{bulan}/{tahun}', NULL, 1),
    (103, 'Jurusan Teknik Elektro', 'JTE', 'jurusan', NULL, '{urut}/JTE/{jenis}/{bulan}/{tahun}', NULL, 1),
    (104, 'Jurusan Akuntansi', 'JAK', 'jurusan', NULL, '{urut}/JAK/{jenis}/{bulan}/{tahun}', NULL, 1),
    (105, 'Jurusan Administrasi Niaga', 'JAN', 'jurusan', NULL, '{urut}/JAN/{jenis}/{bulan}/{tahun}', NULL, 1),
    (106, 'Jurusan Teknik Grafika dan Penerbitan', 'JTGP', 'jurusan', NULL, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', NULL, 1),

    (2, 'Teknik Informatika', 'TI', 'prodi', 1, '{urut}/TI/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (3, 'Teknik Multimedia Digital', 'TMD', 'prodi', 1, '{urut}/TMD/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (4, 'Teknik Multimedia dan Jaringan', 'TMJ', 'prodi', 1, '{urut}/TMJ/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (5, 'Rekayasa Keamanan Siber', 'RKS', 'prodi', 1, '{urut}/RKS/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (6, 'Teknik Komputer dan Jaringan', 'TKJ', 'prodi', 1, '{urut}/TKJ/{jenis}/{bulan}/{tahun}', 'D1', 1),

    (201, 'Teknik Mesin', 'TM', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (202, 'Teknik Konversi Energi', 'TKE', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (203, 'Alat Berat', 'AB', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (204, 'Teknologi Rekayasa Manufaktur', 'TRM', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (205, 'Teknologi Rekayasa Pembangkit Energi', 'TRPE', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (206, 'Teknologi Rekayasa Konversi Energi', 'TRKE', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (207, 'Teknologi Rekayasa Pemeliharaan Alat Berat', 'TRPAB', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (208, 'Magister Rekayasa Teknologi Manufaktur', 'MRTM', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'S2', 1),

    (211, 'Konstruksi Sipil', 'KS', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (212, 'Konstruksi Gedung', 'KG', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (213, 'Teknik Perancangan Jalan dan Jembatan', 'TPJJ', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (214, 'Teknik Konstruksi Gedung', 'TKG', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),

    (221, 'Elektronika Industri', 'EI', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (222, 'Teknik Listrik', 'TL', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (223, 'Telekomunikasi', 'TEL', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (224, 'Instrumentasi Kontrol Industri', 'IKI', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (225, 'Teknik Otomasi Listrik Industri', 'TOLI', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (226, 'Broadband Multimedia', 'BM', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (227, 'Magister Teknik Elektro', 'MTE', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'S2', 1),

    (231, 'Akuntansi', 'AK', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (232, 'Keuangan dan Perbankan', 'KP', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (233, 'Akuntansi Keuangan', 'AKK', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (234, 'Keuangan dan Perbankan', 'KPD4', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (235, 'Keuangan dan Perbankan Syariah', 'KPS', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (236, 'Manajemen Keuangan', 'MK', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (237, 'Manajemen Pemasaran (WNBK)', 'MP-WNBK', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),

    (241, 'Administrasi Bisnis', 'AB-D3', 'prodi', 105, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (242, 'Administrasi Bisnis Terapan', 'ABT', 'prodi', 105, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (243, 'Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran (MICE)', 'MICE', 'prodi', 105, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (244, 'Bahasa Inggris untuk Komunikasi Bisnis dan Profesional', 'BISPRO', 'prodi', 105, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D4', 1),

    (251, 'Penerbitan', 'PEN', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (252, 'Teknik Grafika', 'TG', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D3', 1),
    (253, 'Desain Grafis', 'DG', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (254, 'Teknologi Industri Cetak Kemasan', 'TICK', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (255, 'Teknologi Rekayasa Cetak dan Grafis 3 Dimensi', 'TRCG3D', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D4', 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    code = VALUES(code),
    type = VALUES(type),
    parent_id = VALUES(parent_id),
    letter_format = VALUES(letter_format),
    degree_level = VALUES(degree_level),
    is_active = VALUES(is_active);

-- Five accounts provide one example each for Master Admin, Staff TU,
-- Kaprodi, Kajur, and Mahasiswa. Create additional accounts in the application.
INSERT INTO users (id, email, password, role, is_active) VALUES
    (1, 'mahasiswa@politeknik.ac.id', '$2y$10$MlZ3A5U0TVdEgMh6yLM2N.b7DRqJ2LubB29oR1m8hNufY3uZObcv2', 'mahasiswa', 1),
    (2, 'stafftu@politeknik.ac.id', '$2y$10$MlZ3A5U0TVdEgMh6yLM2N.b7DRqJ2LubB29oR1m8hNufY3uZObcv2', 'staff_tu', 1),
    (3, 'verifikator@politeknik.ac.id', '$2y$10$MlZ3A5U0TVdEgMh6yLM2N.b7DRqJ2LubB29oR1m8hNufY3uZObcv2', 'dosen', 1),
    (4, 'dosen@politeknik.ac.id', '$2y$10$MlZ3A5U0TVdEgMh6yLM2N.b7DRqJ2LubB29oR1m8hNufY3uZObcv2', 'dosen', 1),
    (900, 'admin@politeknik.ac.id', '$2y$10$MlZ3A5U0TVdEgMh6yLM2N.b7DRqJ2LubB29oR1m8hNufY3uZObcv2', 'master_admin', 1)
ON DUPLICATE KEY UPDATE
    email = VALUES(email),
    password = VALUES(password),
    role = VALUES(role),
    is_active = VALUES(is_active);

INSERT INTO students (id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone)
VALUES (1, 1, '4332301001', 'Mahasiswa Contoh', 2, 5, '5C', 2023, NULL)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    semester = VALUES(semester),
    class_name = VALUES(class_name),
    entry_year = VALUES(entry_year);

INSERT INTO staff (id, user_id, nip, name, academic_unit_id, service_category, phone)
VALUES (1, 2, '198501012010121001', 'Admin Prodi Teknik Informatika', 2, 'Admin Prodi', NULL)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    service_category = VALUES(service_category);

UPDATE academic_units SET admin_user_id = 2 WHERE id = 2;

INSERT INTO lecturers (id, user_id, nip, nidn, name, academic_unit_id, position, phone)
VALUES
    (1, 3, '197505052003122002', '0005057501', 'Dosen Contoh (Kaprodi Teknik Informatika)', 2, 'Kaprodi', NULL),
    (2, 4, '197002021998031001', '0002027001', 'Dosen Contoh (Kajur JTIK)', 1, 'Kajur', NULL)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    position = VALUES(position);

INSERT INTO admins (id, user_id, nip, name, phone)
VALUES (900, 900, '198001012005011001', 'Admin Contoh', NULL)
ON DUPLICATE KEY UPDATE
    name = VALUES(name);

INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash)
VALUES
    (1, 'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$wVet1JiQ6uDator2rkU9FePVh8uYpKIPVXmMAm1yLIlI4xscCUKQC'),
    (3, 'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$wVet1JiQ6uDator2rkU9FePVh8uYpKIPVXmMAm1yLIlI4xscCUKQC'),
    (4, 'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$wVet1JiQ6uDator2rkU9FePVh8uYpKIPVXmMAm1yLIlI4xscCUKQC')
ON DUPLICATE KEY UPDATE
    pin_hash = VALUES(pin_hash);

INSERT IGNORE INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
VALUES (1, 2, 1), (2, 1, 1);

INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
VALUES
    (1001, 'Kajur', 1, 2, 'definitif', NULL, NULL),
    (3002, 'Kaprodi', 2, 1, 'definitif', NULL, NULL)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    lecturer_id = VALUES(lecturer_id),
    status = VALUES(status);

-- Core document types, including the shared direct-to-lecturer type used by
-- the student "Lainnya" flow.
INSERT INTO document_types
    (id, name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
VALUES
    (1, 'Surat Pengantar Magang', 'SP-MAGANG', 'pejabat', 'prodi', 2, 1, 'Jenis dokumen contoh untuk mahasiswa Prodi Teknik Informatika.', 1),
    (2, 'Pengajuan Lainnya ke Dosen', 'SYS-LAINNYA-DOSEN', 'langsung_dosen', 'dosen', NULL, 0, 'Jenis sistem untuk pengajuan mahasiswa langsung kepada dosen tujuan.', 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    category = VALUES(category),
    review_scope = VALUES(review_scope),
    academic_unit_id = VALUES(academic_unit_id),
    requires_letter_number = VALUES(requires_letter_number),
    description = VALUES(description),
    is_active = VALUES(is_active);

INSERT INTO approval_routes
    (id, document_type_id, step_order, role_type, role_label, action_type, assigned_user_id)
VALUES
    (1, 1, 1, 'staff_tu', 'Admin Prodi', 'verify', NULL),
    (2, 1, 2, 'verifikator', 'Kaprodi', 'verify', 3),
    (3, 1, 3, 'penandatangan', 'Kajur', 'sign', 4)
ON DUPLICATE KEY UPDATE
    role_label = VALUES(role_label),
    action_type = VALUES(action_type),
    assigned_user_id = VALUES(assigned_user_id);
