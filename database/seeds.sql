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
-- Hash BCRYPT: $2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa (terverifikasi via password_verify('password123', hash))
INSERT INTO users (id, name, email, password, role, nim_nip, academic_unit_id, phone, is_active) VALUES
(1, 'Danar Mahasiswa', 'mahasiswa@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', '4332301001', 2, '081234567890', 1),
(2, 'Budi Staff TU', 'stafftu@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', '198501012010121001', 1, '081234567891', 1),
(3, 'Dr. Siti Verifikator', 'verifikator@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'verifikator', '197505052003122002', 1, '081234567892', 1),
(4, 'Prof. Ahmad Penandatangan', 'dosen@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '197002021998031001', 1, '081234567893', 1)
ON DUPLICATE KEY UPDATE 
    password = VALUES(password),
    name = VALUES(name),
    role = VALUES(role),
    is_active = VALUES(is_active);

-- 3. Jenis Dokumen Awal
INSERT INTO document_types (id, name, code, category, academic_unit_id, requires_letter_number, description, is_active) VALUES
(1, 'Surat Keterangan Aktif Kuliah', 'SK-AKTIF', 'pejabat', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa.', 1),
(2, 'Surat Pengantar Kerja Praktik (KP)', 'SP-KP', 'pejabat', 1, 1, 'Surat pengantar permohonan KP ke instansi luar.', 1),
(3, 'Persetujuan Pembimbing Tugas Akhir', 'ACC-TA', 'langsung_dosen', 1, 0, 'Lembar pengesahan & persetujuan dosen pembimbing.', 1),
(4, 'Surat Bebas Perpustakaan / Mandiri', 'SBM-01', 'tanda_tangan_mandiri', 1, 0, 'Dokumen pernyataan yang ditandatangani mandiri oleh mahasiswa.', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 4. Template Dokumen Realistis (Fase 2)
INSERT INTO document_templates (id, document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active) VALUES
(1, 2, 2, 'Surat Pengantar Magang', 'Pengantar resmi untuk permohonan magang ke perusahaan atau instansi mitra industri.', 'storage/templates/template_pengantar_magang.docx', 2, 2, 1),
(2, 2, 2, 'Surat Rekomendasi Magang', 'Rekomendasi dari pimpinan program studi untuk kebutuhan seleksi magang bersertifikat.', 'storage/templates/template_rekomendasi_magang.docx', 1, 2, 1),
(3, 1, 2, 'Surat Keterangan Mahasiswa Aktif', 'Bukti status mahasiswa aktif untuk keperluan beasiswa, tunjangan, atau instansi luar.', 'storage/templates/template_surat_aktif.docx', 3, 2, 1)
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description), version=VALUES(version);

-- 5. Dokumen Pengajuan Riwayat Dummy untuk Mahasiswa (User ID: 1)
INSERT INTO documents (id, submission_code, document_type_id, title, submitted_by, assigned_staff_id, target_signer_id, route_type, status, current_step, created_at) VALUES
(1, 'PNJ/TI/2026/0142', 2, 'Surat Pengantar Magang', 1, 2, 3, 'pejabat', 'checking_staff', 2, '2026-10-20 09:30:00'),
(2, 'PNJ/TI/2026/0153', 1, 'Surat Keterangan Mahasiswa Aktif', 1, 2, 4, 'pejabat', 'waiting_signature', 3, '2026-10-22 14:15:00'),
(3, 'PNJ/TI/2026/0143', 2, 'Surat Persetujuan MBKM', 1, 2, 4, 'pejabat', 'revision_needed', 2, '2026-10-21 11:00:00'),
(4, 'PNJ/TI/2026/0232', 2, 'Surat Rekomendasi Lomba', 1, 2, 3, 'pejabat', 'submitted', 1, '2026-10-27 16:45:00')
ON DUPLICATE KEY UPDATE title=VALUES(title), status=VALUES(status), submission_code=VALUES(submission_code);
