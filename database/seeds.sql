-- ===================================================
-- SIGNET Database Seeds
-- Data Awal untuk Pengujian & Pengembangan
-- ===================================================

-- 1. Unit Akademik
INSERT INTO academic_units (id, name, code, type, parent_id) VALUES
(1, 'Jurusan Teknik Informatika dan Komputer', 'JTIK', 'jurusan', NULL),
(2, 'Teknik Informatika', 'TI', 'prodi', 1),
(3, 'Teknologi Rekayasa Perangkat Lunak', 'TRPL', 'prodi', 1),
(4, 'Teknik Geomatika', 'GEO', 'prodi', 1),
(5, 'Animasi', 'ANI', 'prodi', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 2. Users (Password default semua user: password123)
-- Hash BCRYPT: $2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa
INSERT INTO users (id, name, email, password, role, nim_nip, academic_unit_id, phone, is_active) VALUES
(1, 'Danar Mahasiswa', 'mahasiswa@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', '4332301001', 2, '081234567890', 1),
(2, 'Admin Prodi Teknik Informatika', 'stafftu@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', '198501012010121001', 1, '081234567891', 1),
(3, 'Dr. Siti - Kaprodi TI', 'verifikator@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'verifikator', '197505052003122002', 1, '081234567892', 1),
(4, 'Prof. Ahmad - Kajur JTIK', 'dosen@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '197002021998031001', 1, '081234567893', 1),
(5, 'Dr. Budi Santoso, M.T.', 'budi.santoso@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '197203031997021001', 1, '081234567895', 1),
(6, 'Ir. Hendra Wijaya, M.T.', 'hendra.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'verifikator', '196808121994031002', 1, '081234567896', 1)
ON DUPLICATE KEY UPDATE 
    password = VALUES(password),
    name = VALUES(name),
    role = VALUES(role),
    is_active = VALUES(is_active);

-- 3. Jenis Dokumen Awal
INSERT INTO document_types (id, name, code, category, academic_unit_id, requires_letter_number, description, is_active) VALUES
(1, 'Surat Keterangan Mahasiswa Aktif', 'SK-AKTIF', 'pejabat', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa.', 1),
(2, 'Surat Pengantar Magang', 'SP-MAGANG', 'pejabat', 1, 1, 'Surat pengantar permohonan magang ke instansi luar.', 1),
(3, 'Surat Persetujuan MBKM', 'ACC-MBKM', 'pejabat', 1, 1, 'Surat persetujuan program MBKM dari program studi.', 1),
(4, 'Persetujuan Pembimbing Tugas Akhir', 'ACC-TA', 'langsung_dosen', 1, 0, 'Lembar pengesahan & persetujuan dosen pembimbing.', 1),
(5, 'Surat Bebas Perpustakaan / Mandiri', 'SBM-01', 'tanda_tangan_mandiri', 1, 0, 'Dokumen pernyataan yang ditandatangani mandiri oleh mahasiswa.', 1),
(6, 'Surat Rekomendasi Lomba', 'REC-LOMBA', 'pejabat', 1, 1, 'Surat rekomendasi resmi dari pimpinan fakultas/jurusan untuk partisipasi kompetisi mahasiswa.', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 4. Template Dokumen Realistis
INSERT INTO document_templates (id, document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active) VALUES
(1, 2, 2, 'Surat Pengantar Magang', 'Pengantar resmi untuk permohonan magang ke perusahaan atau instansi mitra industri.', 'storage/templates/template_pengantar_magang.pdf', 2, 2, 1),
(2, 2, 2, 'Surat Rekomendasi Magang', 'Rekomendasi dari pimpinan program studi untuk kebutuhan seleksi magang bersertifikat.', 'storage/templates/template_rekomendasi_magang.pdf', 1, 2, 1),
(3, 1, 2, 'Surat Keterangan Mahasiswa Aktif', 'Bukti status mahasiswa aktif untuk keperluan beasiswa, tunjangan, atau instansi luar.', 'storage/templates/template_surat_aktif.pdf', 3, 2, 1),
(4, 6, 2, 'Surat Rekomendasi Lomba', 'Template surat delegasi resmi mahasiswa untuk kegiatan perlombaan.', 'storage/templates/template_rekomendasi_lomba.pdf', 1, 2, 1)
ON DUPLICATE KEY UPDATE file_path=VALUES(file_path), name=VALUES(name), description=VALUES(description), version=VALUES(version);

-- 5. Dokumen Pengajuan Riwayat Mahasiswa (User ID: 1)
INSERT INTO documents (id, submission_code, document_type_id, title, submitted_by, assigned_staff_id, target_signer_id, route_type, status, current_step, letter_number, rejection_reason, created_at, updated_at) VALUES
-- Dalam Proses
(1, 'PGJ-2026-0142', 2, 'Surat Pengantar Magang', 1, 2, 3, 'pejabat', 'checking_staff', 2, NULL, NULL, '2026-10-20 09:30:00', '2026-10-20 09:30:00'),
(2, 'PGJ-2026-0153', 1, 'Surat Keterangan Mahasiswa Aktif', 1, 2, 4, 'pejabat', 'waiting_signature', 3, NULL, NULL, '2026-10-22 14:15:00', '2026-10-22 14:15:00'),
(6, 'PGJ-2026-0232', 2, 'Surat Rekomendasi Lomba', 1, 2, 3, 'pejabat', 'checking_staff', 1, NULL, NULL, '2026-10-27 16:45:00', '2026-10-27 16:45:00'),
(7, 'PGJ-2026-0188', 3, 'Surat Persetujuan MBKM', 1, 2, 3, 'pejabat', 'in_verification', 3, NULL, NULL, '2026-10-21 11:00:00', '2026-10-21 11:00:00'),

-- Perlu Revisi (Figma #24:2291)
(3, 'PGJ-2026-0117', 2, 'Surat Pengantar Magang', 1, 2, 3, 'pejabat', 'revision_needed', 3, NULL, 'Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara. Mohon sesuaikan lalu unggah ulang.', '2026-10-20 10:00:00', '2026-10-27 15:30:00'),
(4, 'PGJ-2026-0098', 1, 'Surat Keterangan Mahasiswa Aktif', 1, 2, 4, 'pejabat', 'revision_needed', 2, NULL, 'Berkas yang diunggah berupa foto dan sulit dibaca. Unggah ulang dalam format PDF yang jelas sesuai template.', '2026-10-22 08:30:00', '2026-10-22 11:20:00'),
(5, 'PGJ-2026-0084', 3, 'Surat Persetujuan MBKM', 1, 2, 4, 'pejabat', 'revision_needed', 4, NULL, 'Nama mitra kegiatan belum tercantum lengkap pada bagian perihal.', '2026-10-21 13:00:00', '2026-10-25 16:40:00'),

-- Selesai & Sah (Figma #30:2064)
(8, 'PGJ-2026-0112', 2, 'Surat Pengantar Magang', 1, 2, 4, 'pejabat', 'signed', 5, 'PNJ/TI/2026/0142', NULL, '2026-10-18 09:00:00', '2026-10-22 16:30:00'),
(9, 'PGJ-2026-0095', 1, 'Surat Keterangan Mahasiswa Aktif', 1, 2, 4, 'pejabat', 'signed', 4, 'PNJ/TI/2026/0128', NULL, '2026-10-15 10:15:00', '2026-10-19 14:00:00'),
(10, 'PGJ-2026-0081', 3, 'Surat Persetujuan MBKM', 1, 2, 3, 'pejabat', 'signed', 5, 'PNJ/TI/2026/0115', NULL, '2026-10-12 11:30:00', '2026-10-16 15:45:00'),

-- Ditandatangani Sendiri (Figma #35:3489)
(11, 'MND-2026-0041', 5, 'Surat_Pernyataan_Kesanggupan.pdf', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'MND-2026-0041', NULL, '2026-10-20 14:10:00', '2026-10-20 14:15:00'),
(12, 'MND-2026-0038', 5, 'Formulir_Bimbingan_PKL_Minggu_4.pdf', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'MND-2026-0038', NULL, '2026-10-22 16:20:00', '2026-10-22 16:25:00'),
(13, 'MND-2026-0035', 5, 'Surat_Permohonan_Cuti_Akademik.pdf', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'MND-2026-0035', NULL, '2026-10-21 10:05:00', '2026-10-21 10:10:00'),

-- Dokumen Tambahan Pengujian Verifikasi Dokumen & Tanda Tangan Digital (Fase 6)
(14, 'PNJ/TI/2026/0117', 3, 'Surat Persetujuan MBKM', 1, 2, 5, 'pejabat', 'signed', 2, 'PNJ/TI/2026/0117', NULL, '2026-10-12 08:30:00', '2026-10-12 14:00:00'),
(15, 'PNJ/TI/2026/0099', 5, 'Berkas Tanda Tangan Sendiri', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'PNJ/TI/2026/0099', NULL, '2026-10-12 08:30:00', '2026-10-12 14:00:00'),
(16, 'PNJ-TI-2026-0118-DOSEN', 4, 'Surat Rekomendasi Dosen', 1, NULL, 5, 'langsung_dosen', 'signed', 1, 'PNJ/TI/2026/0118', NULL, '2026-10-12 08:30:00', '2026-10-12 14:00:00'),
(17, 'PNJ/TI/2026/0101', 1, 'Surat Keterangan Aktif Kuliah (Resmi)', 1, 2, 4, 'pejabat', 'signed', 3, '042/PL27.15/KM/2026', NULL, '2026-10-15 08:00:00', '2026-10-16 14:30:00')
ON DUPLICATE KEY UPDATE 
    submission_code=VALUES(submission_code),
    title=VALUES(title),
    status=VALUES(status),
    current_step=VALUES(current_step),
    letter_number=VALUES(letter_number),
    rejection_reason=VALUES(rejection_reason),
    created_at=VALUES(created_at),
    updated_at=VALUES(updated_at);

-- 6. Verifikasi & Tanda Tangan Dummy untuk Pengujian Verifikasi Dokumen
INSERT INTO verification_steps (document_id, step_order, verifier_id, status, rejection_reason, verified_at) VALUES
(14, 1, 6, 'approved', NULL, '2026-10-15 10:05:00'),
(17, 1, 2, 'approved', NULL, '2026-10-15 11:00:00'),
(17, 2, 3, 'approved', NULL, '2026-10-16 09:15:00')
ON DUPLICATE KEY UPDATE status=VALUES(status);

INSERT INTO signatures (document_id, signer_id, signature_type, signed_at, ip_address) VALUES
(14, 5, 'digital', '2026-10-15 10:05:00', '192.168.1.101'),
(15, 1, 'self_sign', '2026-10-10 10:15:00', '127.0.0.1'),
(16, 5, 'digital', '2026-10-15 10:05:00', '192.168.1.101'),
(17, 4, 'digital', '2026-10-16 14:30:00', '192.168.1.105')
ON DUPLICATE KEY UPDATE signature_type=VALUES(signature_type);
