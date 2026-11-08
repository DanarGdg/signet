-- ===================================================
-- SIGNET Database Seeds
-- Data Awal untuk Pengujian & Pengembangan
-- ===================================================

-- 1. Unit Akademik
INSERT INTO academic_units (id, name, code, type, parent_id) VALUES
(1, 'Jurusan Teknik Informatika', 'JTI', 'jurusan', NULL),
(2, 'Teknologi Rekayasa Perangkat Lunak', 'TRPL', 'prodi', 1),
(3, 'Teknik Informatika', 'TI', 'prodi', 1),
(4, 'Teknik Geomatika', 'GEO', 'prodi', 1),
(5, 'Animasi', 'ANI', 'prodi', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 2. Users (Password default semua user: password123)
-- Hash BCRYPT: $2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa
INSERT INTO users (id, name, email, password, role, nim_nip, academic_unit_id, phone, is_active) VALUES
(1, 'Danar Mahasiswa', 'mahasiswa@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', '4332301001', 2, '081234567890', 1),
(2, 'Budi Staff TU', 'stafftu@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', '198501012010121001', 1, '081234567891', 1),
(3, 'Dr. Siti Verifikator', 'verifikator@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'verifikator', '197505052003122002', 1, '081234567892', 1),
(4, 'Prof. Ahmad Penandatangan', 'dosen@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '197002021998031001', 1, '081234567893', 1),
(5, 'Dr. Budi Santoso, M.T.', 'budi.santoso@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '197203031997021001', 1, '081234567895', 1),
(6, 'Ir. Hendra Wijaya, M.T.', 'hendra.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'verifikator', '196808121994031002', 1, '081234567896', 1)
ON DUPLICATE KEY UPDATE 
    password = VALUES(password),
    name = VALUES(name),
    role = VALUES(role),
    is_active = VALUES(is_active);

-- 3. Jenis Dokumen Awal
INSERT INTO document_types (id, name, code, category, academic_unit_id, requires_letter_number, description, is_active) VALUES
(1, 'Surat Keterangan Aktif Kuliah', 'SK-AKTIF', 'pejabat', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa.', 1),
(2, 'Surat Pengantar Kerja Praktik (KP)', 'SP-KP', 'pejabat', 1, 1, 'Surat pengantar permohonan KP ke instansi luar.', 1),
(3, 'Surat Rekomendasi Dosen', 'SR-DOSEN', 'langsung_dosen', 1, 0, 'Surat rekomendasi langsung dari dosen pembimbing/wali.', 1),
(4, 'Berkas Tanda Tangan Sendiri', 'SBM-01', 'tanda_tangan_mandiri', 1, 0, 'Dokumen pernyataan yang ditandatangani mandiri oleh mahasiswa.', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 4. Template Dokumen Realistis (Fase 2)
INSERT INTO document_templates (id, document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active) VALUES
(1, 2, 2, 'Surat Pengantar Magang', 'Pengantar resmi untuk permohonan magang ke perusahaan atau instansi mitra industri.', 'storage/templates/template_pengantar_magang.docx', 2, 2, 1),
(2, 2, 2, 'Surat Rekomendasi Magang', 'Rekomendasi dari pimpinan program studi untuk kebutuhan seleksi magang bersertifikat.', 'storage/templates/template_rekomendasi_magang.docx', 1, 2, 1),
(3, 1, 2, 'Surat Keterangan Mahasiswa Aktif', 'Bukti status mahasiswa aktif untuk keperluan beasiswa, tunjangan, atau instansi luar.', 'storage/templates/template_surat_aktif.docx', 3, 2, 1)
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description), version=VALUES(version);

-- 5. Dokumen Pengajuan Riwayat Dummy untuk Mahasiswa (User ID: 1)
INSERT INTO documents (id, submission_code, document_type_id, title, submitted_by, assigned_staff_id, target_signer_id, route_type, status, current_step, letter_number, created_at, updated_at) VALUES
(1, 'PNJ/TI/2026/0142', 2, 'Surat Pengantar Magang', 1, 2, 3, 'pejabat', 'checking_staff', 2, NULL, '2026-10-20 09:30:00', '2026-10-20 09:30:00'),
(2, 'PNJ/TI/2026/0153', 1, 'Surat Keterangan Mahasiswa Aktif', 1, 2, 4, 'pejabat', 'waiting_signature', 3, NULL, '2026-10-22 14:15:00', '2026-10-22 14:15:00'),
(3, 'PNJ/TI/2026/0143', 2, 'Surat Persetujuan MBKM', 1, 2, 4, 'pejabat', 'revision_needed', 2, NULL, '2026-10-21 11:00:00', '2026-10-21 11:00:00'),
(4, 'PNJ/TI/2026/0232', 2, 'Surat Rekomendasi Lomba', 1, 2, 3, 'pejabat', 'submitted', 1, NULL, '2026-10-27 16:45:00', '2026-10-27 16:45:00'),
(5, 'PNJ/TI/2026/0101', 1, 'Surat Keterangan Aktif Kuliah (Resmi)', 1, 2, 4, 'pejabat', 'signed', 3, '042/PL27.15/KM/2026', '2026-10-15 08:00:00', '2026-10-16 14:30:00'),
(6, 'PNJ/TI/2026/0099', 4, 'Berkas Tanda Tangan Sendiri', 1, NULL, 1, 'tanda_tangan_mandiri', 'signed', 1, 'PNJ/TI/2026/0117', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),
(7, 'PNJ/TI/2026/0117', 2, 'Surat Persetujuan MBKM', 1, 2, 5, 'pejabat', 'signed', 2, 'PNJ/TI/2026/0117', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),
(8, 'PNJ-TI-2026-0118-DOSEN', 3, 'Surat Rekomendasi Dosen', 1, NULL, 5, 'langsung_dosen', 'signed', 1, 'PNJ/TI/2026/0118', '2026-10-12 08:30:00', '2026-10-12 14:00:00')
ON DUPLICATE KEY UPDATE title=VALUES(title), status=VALUES(status), submission_code=VALUES(submission_code), letter_number=VALUES(letter_number);

-- 6. Verifikasi & Tanda Tangan Dummy untuk Pengujian Verifikasi Dokumen
INSERT INTO verification_steps (document_id, step_order, verifier_id, status, rejection_reason, verified_at) VALUES
(5, 1, 2, 'approved', NULL, '2026-10-15 11:00:00'),
(5, 2, 3, 'approved', NULL, '2026-10-16 09:15:00'),
(7, 1, 6, 'approved', NULL, '2026-10-15 10:05:00')
ON DUPLICATE KEY UPDATE status=VALUES(status);

INSERT INTO signatures (document_id, signer_id, signature_type, signed_at, ip_address) VALUES
(5, 4, 'digital', '2026-10-16 14:30:00', '192.168.1.105'),
(6, 1, 'self_sign', '2026-10-10 10:15:00', '127.0.0.1'),
(7, 5, 'digital', '2026-10-15 10:05:00', '192.168.1.101'),
(8, 5, 'digital', '2026-10-15 10:05:00', '192.168.1.101')
ON DUPLICATE KEY UPDATE signature_type=VALUES(signature_type);
