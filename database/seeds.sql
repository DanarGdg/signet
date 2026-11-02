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
-- Hash BCRYPT: $2y$10$wTqS8cZlJdgE5fQW6B8SleKk5y7bM4vOQ5D.5FpQ/8y6qB9F0E1aO (dibuat via password_hash('password123', PASSWORD_BCRYPT))
INSERT INTO users (id, name, email, password, role, nim_nip, academic_unit_id, phone, is_active) VALUES
(1, 'Danar Mahasiswa', 'mahasiswa@politeknik.ac.id', '$2y$10$wTqS8cZlJdgE5fQW6B8SleKk5y7bM4vOQ5D.5FpQ/8y6qB9F0E1aO', 'mahasiswa', '4332301001', 2, '081234567890', 1),
(2, 'Budi Staff TU', 'stafftu@politeknik.ac.id', '$2y$10$wTqS8cZlJdgE5fQW6B8SleKk5y7bM4vOQ5D.5FpQ/8y6qB9F0E1aO', 'staff_tu', '198501012010121001', 1, '081234567891', 1),
(3, 'Dr. Siti Verifikator', 'verifikator@politeknik.ac.id', '$2y$10$wTqS8cZlJdgE5fQW6B8SleKk5y7bM4vOQ5D.5FpQ/8y6qB9F0E1aO', 'verifikator', '197505052003122002', 1, '081234567892', 1),
(4, 'Prof. Ahmad Penandatangan', 'dosen@politeknik.ac.id', '$2y$10$wTqS8cZlJdgE5fQW6B8SleKk5y7bM4vOQ5D.5FpQ/8y6qB9F0E1aO', 'penandatangan', '197002021998031001', 1, '081234567893', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 3. Jenis Dokumen Awal
INSERT INTO document_types (id, name, code, category, academic_unit_id, requires_letter_number, description, is_active) VALUES
(1, 'Surat Keterangan Aktif Kuliah', 'SK-AKTIF', 'pejabat', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa.', 1),
(2, 'Surat Pengantar Kerja Praktik (KP)', 'SP-KP', 'pejabat', 1, 1, 'Surat pengantar permohonan KP ke instansi luar.', 1),
(3, 'Persetujuan Pembimbing Tugas Akhir', 'ACC-TA', 'langsung_dosen', 1, 0, 'Lembar pengesahan & persetujuan dosen pembimbing.', 1),
(4, 'Surat Bebas Perpustakaan / Mandiri', 'SBM-01', 'tanda_tangan_mandiri', 1, 0, 'Dokumen pernyataan yang ditandatangani mandiri oleh mahasiswa.', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);
