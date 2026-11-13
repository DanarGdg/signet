-- ===================================================
-- SIGNET Database Seeds (Clean Normalized Architecture)
-- Data Awal untuk Pengujian & Pengembangan
-- ===================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Unit Akademik
INSERT INTO academic_units (id, name, code, type, parent_id) VALUES
(1, 'Jurusan Teknik Informatika dan Komputer', 'JTIK', 'jurusan', NULL),
(2, 'Teknik Informatika', 'TI', 'prodi', 1),
(3, 'Teknologi Rekayasa Perangkat Lunak', 'TRPL', 'prodi', 1),
(4, 'Teknik Geomatika', 'GEO', 'prodi', 1),
(5, 'Animasi', 'ANI', 'prodi', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 2. Users (Akun Login Murni)
-- Password default semua user: password123
-- Hash BCRYPT: $2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa
INSERT INTO users (id, email, password, role, is_active) VALUES
(1, 'mahasiswa@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(2, 'stafftu@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(3, 'verifikator@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'verifikator', 1),
(4, 'dosen@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', 1),
(5, 'budi.santoso@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', 1),
(6, 'hendra.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'verifikator', 1)
ON DUPLICATE KEY UPDATE 
    password = VALUES(password),
    role = VALUES(role),
    is_active = VALUES(is_active);

-- 3. Master Data Mahasiswa
INSERT INTO students (id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone) VALUES
(1, 1, '4332301001', 'Danar Mahasiswa', 2, 5, '5C', 2024, '081234567890')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name),
    semester = VALUES(semester),
    class_name = VALUES(class_name),
    phone = VALUES(phone);

-- 4. Master Data Staff TU
INSERT INTO staff (id, user_id, nip, name, academic_unit_id, service_category, phone) VALUES
(1, 2, '198501012010121001', 'Admin Prodi Teknik Informatika', 2, 'Layanan Akademik & Kemahasiswaan TI', '081234567891')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name),
    service_category = VALUES(service_category),
    phone = VALUES(phone);

-- 5. Master Data Dosen (Verifikator & Penandatangan)
INSERT INTO lecturers (id, user_id, nip, nidn, name, academic_unit_id, position, phone) VALUES
(1, 3, '197505052003122002', '0005057501', 'Dr. Siti - Kaprodi TI', 2, 'Ketua Program Studi Teknik Informatika', '081234567892'),
(2, 4, '197002021998031001', '0002027001', 'Prof. Ahmad - Kajur JTIK', 1, 'Ketua Jurusan TIK', '081234567893'),
(3, 5, '197203031997021001', '0003037201', 'Dr. Budi Santoso, M.T.', 1, 'Dosen Penguji / Pembimbing', '081234567895'),
(4, 6, '196808121994031002', '0012086801', 'Ir. Hendra Wijaya, M.T.', 1, 'Sekretaris Jurusan', '081234567896')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name),
    position = VALUES(position),
    phone = VALUES(phone);

-- 6. Jenis Dokumen Awal
INSERT INTO document_types (id, name, code, category, academic_unit_id, requires_letter_number, description, is_active) VALUES
(1, 'Surat Keterangan Mahasiswa Aktif', 'SK-AKTIF', 'pejabat', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa.', 1),
(2, 'Surat Pengantar Magang', 'SP-MAGANG', 'pejabat', 1, 1, 'Surat pengantar permohonan magang ke instansi luar.', 1),
(3, 'Surat Persetujuan MBKM', 'ACC-MBKM', 'pejabat', 1, 1, 'Surat persetujuan program MBKM dari program studi.', 1),
(4, 'Persetujuan Pembimbing Tugas Akhir', 'ACC-TA', 'langsung_dosen', 1, 0, 'Lembar pengesahan & persetujuan dosen pembimbing.', 1),
(5, 'Surat Bebas Perpustakaan / Mandiri', 'SBM-01', 'tanda_tangan_mandiri', 1, 0, 'Dokumen pernyataan yang ditandatangani mandiri oleh mahasiswa.', 1),
(6, 'Surat Rekomendasi Lomba', 'REC-LOMBA', 'pejabat', 1, 1, 'Surat rekomendasi resmi dari pimpinan fakultas/jurusan untuk partisipasi kompetisi mahasiswa.', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 7. Template Dokumen Realistis
INSERT INTO document_templates (id, document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active) VALUES
(1, 2, 2, 'Surat Pengantar Magang', 'Pengantar resmi untuk permohonan magang ke perusahaan atau instansi mitra industri.', 'storage/templates/template_pengantar_magang.pdf', 2, 2, 1),
(2, 2, 2, 'Surat Rekomendasi Magang', 'Rekomendasi dari pimpinan program studi untuk kebutuhan seleksi magang bersertifikat.', 'storage/templates/template_rekomendasi_magang.pdf', 1, 2, 1),
(3, 1, 2, 'Surat Keterangan Mahasiswa Aktif', 'Bukti status mahasiswa aktif untuk keperluan beasiswa, tunjangan, atau instansi luar.', 'storage/templates/template_surat_aktif.pdf', 3, 2, 1),
(4, 6, 2, 'Surat Rekomendasi Lomba', 'Template surat delegasi resmi mahasiswa untuk kegiatan perlombaan.', 'storage/templates/template_rekomendasi_lomba.pdf', 1, 2, 1)
ON DUPLICATE KEY UPDATE file_path=VALUES(file_path), name=VALUES(name), description=VALUES(description), version=VALUES(version);

-- 7.5 Approval Routes Default per Jenis Dokumen
DROP TABLE IF EXISTS approval_routes;
CREATE TABLE IF NOT EXISTS approval_routes (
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

INSERT INTO approval_routes (id, document_type_id, step_order, role_type, role_label, action_type, assigned_lecturer_id) VALUES
(1, 2, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(2, 2, 2, 'verifikator', 'Kaprodi', 'verify', 1),
(3, 2, 3, 'penandatangan', 'Kajur', 'sign', 2),
(4, 1, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(5, 1, 2, 'verifikator', 'Kaprodi', 'verify', 1),
(6, 1, 3, 'penandatangan', 'Kajur', 'sign', 2),
(7, 3, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(8, 3, 2, 'verifikator', 'Kaprodi', 'verify', 1),
(9, 3, 3, 'penandatangan', 'Kajur', 'sign', 2),
(10, 6, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(11, 6, 2, 'verifikator', 'Kaprodi', 'verify', 1),
(12, 6, 3, 'penandatangan', 'Kajur', 'sign', 2)
ON DUPLICATE KEY UPDATE role_label=VALUES(role_label), action_type=VALUES(action_type);

-- 8. Dokumen Pengajuan Riwayat Mahasiswa (Student ID: 1)
INSERT INTO documents (id, submission_code, document_type_id, title, subject, student_id, staff_id, signer_id, route_type, status, current_step, file_path, letter_number, rejection_reason, notes, created_at, updated_at) VALUES
-- Dalam Proses (Needs Review & In Progress)
(1, 'PGJ-2026-0142', 2, 'Surat Pengantar Magang', 'Permohonan magang di PT Nusantara Digital', 1, 1, 1, 'pejabat', 'checking_staff', 2, 'assets/docs/sample_template.pdf', NULL, NULL, 'Surat dibutuhkan sebelum 5 November', '2026-10-20 09:30:00', '2026-10-20 09:30:00'),
(2, 'PGJ-2026-0153', 1, 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa Bank Indonesia', 1, 1, 2, 'pejabat', 'waiting_signature', 3, 'assets/docs/sample_template.pdf', NULL, NULL, 'Untuk lampiran pendaftaran beasiswa semester genap', '2026-10-22 14:15:00', '2026-10-22 14:15:00'),
(6, 'PGJ-2026-0232', 6, 'Surat Rekomendasi Lomba', 'Delegasi Lomba Gemastik 2026 Bidang UX Design', 1, 1, 1, 'pejabat', 'checking_staff', 1, 'assets/docs/sample_template.pdf', NULL, NULL, 'Surat delegasi tim kampus', '2026-10-27 16:45:00', '2026-10-27 16:45:00'),
(7, 'PGJ-2026-0188', 3, 'Surat Persetujuan MBKM', 'Persetujuan studi independen AI & Cloud', 1, 1, 1, 'pejabat', 'in_verification', 2, 'assets/docs/sample_template.pdf', NULL, NULL, 'Program MSIB Batch 7', '2026-10-21 11:00:00', '2026-10-21 11:00:00'),

-- Perlu Revisi / Ditolak
(3, 'PGJ-2026-0117', 2, 'Surat Pengantar Magang', 'Permohonan magang di PT Solusi Cloud', 1, 1, 1, 'pejabat', 'revision_needed', 2, 'assets/docs/sample_template.pdf', NULL, 'Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara. Mohon sesuaikan lalu unggah ulang.', 'Format mohon disesuaikan dengan ketentuan terbaru', '2026-10-20 10:00:00', '2026-10-27 15:30:00'),
(4, 'PGJ-2026-0098', 1, 'Surat Keterangan Mahasiswa Aktif', 'Pengajuan kartu mahasiswa internasional', 1, 1, 2, 'pejabat', 'rejected', 2, 'assets/docs/sample_template.pdf', NULL, 'Berkas yang diunggah berupa foto dan sulit dibaca. Unggah ulang dalam format PDF yang jelas sesuai template.', 'Diperlukan untuk program exchange', '2026-10-22 08:30:00', '2026-10-22 11:20:00'),
(5, 'PGJ-2026-0084', 3, 'Surat Persetujuan MBKM', 'Persetujuan magang riset laboratorium', 1, 1, 2, 'pejabat', 'revision_needed', 3, 'assets/docs/sample_template.pdf', NULL, 'Nama mitra kegiatan belum tercantum lengkap pada bagian perihal.', 'Riset semester ganjil', '2026-10-21 13:00:00', '2026-10-25 16:40:00'),

<<<<<<< HEAD
-- Selesai & Sah
(8, 'PGJ-2026-0112', 2, 'Surat Pengantar Magang', 'Permohonan magang di PT Telkom Indonesia', 1, 1, 2, 'pejabat', 'signed', 4, 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0142', NULL, 'Sudah selesai diverifikasi', '2026-10-18 09:00:00', '2026-10-22 16:30:00'),
(9, 'PGJ-2026-0095', 1, 'Surat Keterangan Mahasiswa Aktif', 'Keperluan pembuatan paspor magang luar negeri', 1, 1, 2, 'pejabat', 'signed', 4, 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0128', NULL, 'Telah disetujui Kaprodi dan Kajur', '2026-10-15 10:15:00', '2026-10-19 14:00:00'),
(10, 'PGJ-2026-0081', 3, 'Surat Persetujuan MBKM', 'Persetujuan pertukaran mahasiswa merdeka', 1, 1, 1, 'pejabat', 'signed', 4, 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0115', NULL, 'Disetujui penuh', '2026-10-12 11:30:00', '2026-10-16 15:45:00'),

-- Ditandatangani Sendiri
(11, 'MND-2026-0041', 5, 'Surat Pernyataan Kesanggupan', 'Surat pernyataan kesanggupan kegiatan', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'assets/docs/sample_template.pdf', 'MND-2026-0041', NULL, 'Tanda tangan mandiri', '2026-10-20 14:10:00', '2026-10-20 14:15:00'),
(12, 'MND-2026-0038', 5, 'Formulir Bimbingan PKL Minggu 4', 'Logbook PKL industri minggu 4', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'assets/docs/sample_template.pdf', 'MND-2026-0038', NULL, 'Bimbingan mandiri', '2026-10-22 16:20:00', '2026-10-22 16:25:00'),
(13, 'MND-2026-0035', 5, 'Surat Permohonan Cuti Akademik', 'Permohonan cuti satu semester', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'assets/docs/sample_template.pdf', 'MND-2026-0035', NULL, 'Alasan kesehatan', '2026-10-21 10:05:00', '2026-10-21 10:10:00'),

-- Dokumen Tambahan
(14, 'PNJ/TI/2026/0117', 3, 'Surat Persetujuan MBKM', 'Persetujuan MBKM kampus mitra', 1, 1, 3, 'pejabat', 'signed', 3, 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0117', NULL, 'Arsip', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),
(15, 'PNJ/TI/2026/0099', 5, 'Berkas Tanda Tangan Sendiri', 'Pernyataan bebas tanggungan', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0099', NULL, 'Arsip mandiri', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),
(16, 'PNJ-TI-2026-0118-DOSEN', 4, 'Surat Rekomendasi Dosen', 'Rekomendasi dosen pembimbing akademik', 1, NULL, 3, 'langsung_dosen', 'signed', 1, 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0118', NULL, 'Dosen wali', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),
(17, 'PNJ/TI/2026/0101', 1, 'Surat Keterangan Aktif Kuliah (Resmi)', 'Permohonan tunjangan keluarga PNS', 1, 1, 2, 'pejabat', 'signed', 4, 'assets/docs/sample_template.pdf', '042/PL27.15/KM/2026', NULL, 'Resmi diterbitkan', '2026-10-15 08:00:00', '2026-10-16 14:30:00')
ON DUPLICATE KEY UPDATE
    submission_code=VALUES(submission_code),
    title=VALUES(title),
    subject=VALUES(subject),
    status=VALUES(status),
    current_step=VALUES(current_step),
    file_path=VALUES(file_path),
    letter_number=VALUES(letter_number),
    rejection_reason=VALUES(rejection_reason),
    notes=VALUES(notes),
    created_at=VALUES(created_at),
    updated_at=VALUES(updated_at);

-- 9. Tahapan Verifikasi (Multi-level Verifier per Dokumen)
INSERT INTO verification_steps (id, document_id, step_order, verifier_id, role_label, action_type, status, rejection_reason, verified_at) VALUES
-- Dokumen 1 (PGJ-2026-0142: Sedang Diperiksa TU)
(1, 1, 1, 1, 'Kaprodi', 'verify', 'pending', NULL, NULL),
(2, 1, 2, 2, 'Kajur', 'sign', 'pending', NULL, NULL),

-- Dokumen 2 (PGJ-2026-0153: Menunggu TTD Kajur)
(3, 2, 1, 1, 'Kaprodi', 'verify', 'approved', NULL, '2026-10-23 09:00:00'),
(4, 2, 2, 2, 'Kajur', 'sign', 'pending', NULL, NULL),

-- Dokumen 6 (PGJ-2026-0232: Diperiksa TU)
(5, 6, 1, 1, 'Kaprodi', 'verify', 'pending', NULL, NULL),
(6, 6, 2, 2, 'Kajur', 'sign', 'pending', NULL, NULL),

-- Dokumen 7 (PGJ-2026-0188: Sedang di Kaprodi)
(7, 7, 1, 1, 'Kaprodi', 'verify', 'pending', NULL, NULL),
(8, 7, 2, 2, 'Kajur', 'sign', 'pending', NULL, NULL),

-- Dokumen Selesai (14 & 17)
(9, 14, 1, 1, 'Kaprodi', 'verify', 'approved', NULL, '2026-10-15 10:05:00'),
(10, 14, 2, 2, 'Kajur', 'sign', 'approved', NULL, '2026-10-15 14:00:00'),
(11, 17, 1, 1, 'Kaprodi', 'verify', 'approved', NULL, '2026-10-15 11:00:00'),
(12, 17, 2, 2, 'Kajur', 'sign', 'approved', NULL, '2026-10-16 09:15:00')
ON DUPLICATE KEY UPDATE 
    role_label=VALUES(role_label),
    action_type=VALUES(action_type),
    status=VALUES(status);

-- 10. Riwayat Tanda Tangan
INSERT INTO signatures (document_id, user_id, signature_type, signed_at, ip_address) VALUES
(14, 5, 'digital', '2026-10-15 10:05:00', '192.168.1.101'),
(15, 1, 'self_sign', '2026-10-10 10:15:00', '127.0.0.1'),
(16, 5, 'digital', '2026-10-15 10:05:00', '192.168.1.101'),
(17, 4, 'digital', '2026-10-16 14:30:00', '192.168.1.105')
ON DUPLICATE KEY UPDATE signature_type=VALUES(signature_type);

SET FOREIGN_KEY_CHECKS = 1;
