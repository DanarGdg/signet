BEGIN;
SET LOCAL signet.allow_maintenance = 'on';
SET LOCAL signet.audit_logged = '1';

-- ============================================================================
-- SIGNET Database Seeds v2 (Generasi ke-2)
-- Data Awal Lengkap untuk Pengujian, Pengembangan, dan Validasi Preservasi
--
-- Karakteristik Data Seeds v2:
-- 1. Preservasi 100% dari seeds.sql, seeds_staff_demo.sql, dan permintaan_dosen_setup.sql (ADR 0009)
-- 2. Role pengguna diselaraskan: 'mahasiswa', 'dosen', 'staff_tu' (ADR 0001)
-- 3. Kredensial tanda tangan (spesimen visual & PIN hash) terpusat di user_signature_credentials (ADR 0005)
-- 4. 17 Dokumen pengujian dipetakan ke relasi created_by dan applicant_* (ADR 0002)
-- 5. Rute approval konkret pada document_approval_steps dengan approver_user_id (ADR 0003)
-- 6. Alokasi nomor surat resmi pada letter_numbers dengan allocated_by merujuk users.id (ADR 0004)
-- 7. 6 Tiket permintaan dosen dan 12 berkas lampiran tersinkronisasi penuh (ADR 0007)
-- ============================================================================


-- ----------------------------------------------------------------------------
-- 1. Unit Akademik (Jurusan & Program Studi)
-- ----------------------------------------------------------------------------
INSERT INTO academic_units (id, name, code, type, parent_id, letter_format, degree_level, is_active) VALUES
-- 1. Jurusan Teknik Informatika dan Komputer & Prodi
(1, 'Jurusan Teknik Informatika dan Komputer', 'JTIK', 'jurusan', NULL, '{urut}/JTIK/{jenis}/{bulan}/{tahun}', NULL, 1),
(2, 'Teknik Informatika', 'TI', 'prodi', 1, '{urut}/TI/{jenis}/{bulan}/{tahun}', 'D4', 1),
(3, 'Teknik Multimedia Digital', 'TMD', 'prodi', 1, '{urut}/TMD/{jenis}/{bulan}/{tahun}', 'D4', 1),
(4, 'Teknik Multimedia dan Jaringan', 'TMJ', 'prodi', 1, '{urut}/TMJ/{jenis}/{bulan}/{tahun}', 'D4', 1),
(5, 'Rekayasa Keamanan Siber', 'RKS', 'prodi', 1, '{urut}/RKS/{jenis}/{bulan}/{tahun}', 'D4', 1),
(6, 'Teknik Komputer dan Jaringan', 'TKJ', 'prodi', 1, '{urut}/TKJ/{jenis}/{bulan}/{tahun}', 'D1', 1),

-- 2. Jurusan Teknik Mesin & Prodi
(101, 'Jurusan Teknik Mesin', 'JTM', 'jurusan', NULL, '{urut}/JTM/{jenis}/{bulan}/{tahun}', NULL, 1),
(201, 'Teknik Mesin', 'D3-TM', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
(202, 'Teknik Konversi Energi', 'D3-TKE', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
(203, 'Alat Berat', 'D3-TAB', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
(204, 'Teknologi Rekayasa Manufaktur', 'D4-TRM', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
(205, 'Teknologi Rekayasa Pembangkit Energi', 'D4-TRPE', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
(206, 'Teknologi Rekayasa Konversi Energi', 'D4-TRKE', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
(207, 'Teknologi Rekayasa Pemeliharaan Alat Berat', 'D4-TRPAB', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),

-- 3. Jurusan Teknik Sipil & Prodi
(102, 'Jurusan Teknik Sipil', 'JTS', 'jurusan', NULL, '{urut}/JTS/{jenis}/{bulan}/{tahun}', NULL, 1),
(208, 'Konstruksi Sipil', 'D3-KS', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D3', 1),
(209, 'Konstruksi Gedung', 'D3-KG', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D3', 1),
(210, 'Teknik Perancangan Jalan dan Jembatan', 'D4-TPJJ', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),
(211, 'Teknik Konstruksi Gedung', 'D4-TKG', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),

-- 4. Jurusan Teknik Elektro & Prodi
(103, 'Jurusan Teknik Elektro', 'JTE', 'jurusan', NULL, '{urut}/JTE/{jenis}/{bulan}/{tahun}', NULL, 1),
(212, 'Elektronika Industri', 'D3-EI', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
(213, 'Teknik Listrik', 'D3-TL', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
(214, 'Telekomunikasi', 'D3-TEL', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
(215, 'Instrumentasi Kontrol Industri', 'D4-IKI', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
(216, 'Teknik Otomasi Listrik Industri', 'D4-TOLI', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
(217, 'Broadband Multimedia', 'D4-BM', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),

-- 5. Jurusan Akuntansi & Prodi
(104, 'Jurusan Akuntansi', 'JAK', 'jurusan', NULL, '{urut}/JAK/{jenis}/{bulan}/{tahun}', NULL, 1),
(218, 'Akuntansi', 'D3-AK', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),
(219, 'Keuangan dan Perbankan', 'D3-KP', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),
(220, 'Akuntansi Keuangan', 'D4-AK', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(221, 'Keuangan dan Perbankan', 'D4-KP', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(222, 'Keuangan dan Perbankan Syariah', 'D4-KPS', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(223, 'Manajemen Keuangan', 'D4-MK', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(224, 'Manajemen Pemasaran (WNBK)', 'D3-MP-WNBK', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),

-- 6. Jurusan Administrasi Niaga & Prodi
(105, 'Jurusan Administrasi Niaga', 'JAN', 'jurusan', NULL, '{urut}/JAN/{jenis}/{bulan}/{tahun}', NULL, 1),
(225, 'Administrasi Bisnis', 'D3-AB', 'prodi', 105, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D3', 1),
(226, 'Administrasi Bisnis Terapan', 'D4-ABT', 'prodi', 105, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D4', 1),
(227, 'Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE', 'D4-MICE', 'prodi', 105, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D4', 1),
(228, 'Bahasa Inggris untuk Komunikasi Bisnis dan Profesional', 'D4-BISPRO', 'prodi', 105, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D4', 1),

-- 7. Jurusan Teknik Grafika dan Penerbitan & Prodi
(106, 'Jurusan Teknik Grafika dan Penerbitan', 'JTGP', 'jurusan', NULL, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', NULL, 1),
(229, 'Penerbitan', 'D3-PNB', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D3', 1),
(230, 'Teknik Grafika', 'D3-TG', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D3', 1),
(231, 'Desain Grafis', 'D4-DG', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D4', 1),
(232, 'Teknologi Industri Cetak Kemasan', 'D4-TICK', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D4', 1),
(233, 'Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi', 'D4-TRCG3D', 'prodi', 106, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D4', 1)
ON CONFLICT (id) DO UPDATE SET 
    name = EXCLUDED.name, 
    code = EXCLUDED.code,
    type = EXCLUDED.type,
    parent_id = EXCLUDED.parent_id,
    letter_format = EXCLUDED.letter_format,
    degree_level = EXCLUDED.degree_level,
    is_active = EXCLUDED.is_active;

-- ----------------------------------------------------------------------------
-- 2. Pengguna Sistem (Akun Otentikasi Murni)
-- Password default: password123 ($2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa)
-- ----------------------------------------------------------------------------
INSERT INTO users (id, email, password, role, is_active) VALUES
-- Mahasiswa
(1, 'mahasiswa@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(101, 'demo1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(102, 'demo2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(103, 'demo3@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),

-- Mahasiswa Definitif Multi-Prodi (33 Program Studi, 2 Mahasiswa per Prodi)
(4002, 'mhs.ti.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5002, 'mhs.ti.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4003, 'mhs.tmd.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5003, 'mhs.tmd.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4004, 'mhs.tmj.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5004, 'mhs.tmj.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4005, 'mhs.rks.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5005, 'mhs.rks.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4006, 'mhs.tkj.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5006, 'mhs.tkj.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4201, 'mhs.d3-tm.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5201, 'mhs.d3-tm.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4202, 'mhs.d3-tke.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5202, 'mhs.d3-tke.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4203, 'mhs.d3-tab.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5203, 'mhs.d3-tab.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4204, 'mhs.d4-trm.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5204, 'mhs.d4-trm.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4205, 'mhs.d4-trpe.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5205, 'mhs.d4-trpe.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4206, 'mhs.d4-trke.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5206, 'mhs.d4-trke.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4207, 'mhs.d4-trpab.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5207, 'mhs.d4-trpab.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4208, 'mhs.d3-ks.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5208, 'mhs.d3-ks.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4209, 'mhs.d3-kg.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5209, 'mhs.d3-kg.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4210, 'mhs.d4-tpjj.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5210, 'mhs.d4-tpjj.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4211, 'mhs.d4-tkg.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5211, 'mhs.d4-tkg.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4212, 'mhs.d3-ei.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5212, 'mhs.d3-ei.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4213, 'mhs.d3-tl.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5213, 'mhs.d3-tl.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4214, 'mhs.d3-tel.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5214, 'mhs.d3-tel.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4215, 'mhs.d4-iki.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5215, 'mhs.d4-iki.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4216, 'mhs.d4-toli.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5216, 'mhs.d4-toli.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4217, 'mhs.d4-bm.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5217, 'mhs.d4-bm.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4218, 'mhs.d3-ak.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5218, 'mhs.d3-ak.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4219, 'mhs.d3-kp.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5219, 'mhs.d3-kp.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4220, 'mhs.d4-ak.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5220, 'mhs.d4-ak.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4221, 'mhs.d4-kp.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5221, 'mhs.d4-kp.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4222, 'mhs.d4-kps.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5222, 'mhs.d4-kps.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4223, 'mhs.d4-mk.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5223, 'mhs.d4-mk.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4224, 'mhs.d3-mp-wnbk.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5224, 'mhs.d3-mp-wnbk.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4225, 'mhs.d3-ab.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5225, 'mhs.d3-ab.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4226, 'mhs.d4-abt.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5226, 'mhs.d4-abt.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4227, 'mhs.d4-mice.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5227, 'mhs.d4-mice.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4228, 'mhs.d4-bispro.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5228, 'mhs.d4-bispro.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4229, 'mhs.d3-pnb.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5229, 'mhs.d3-pnb.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4230, 'mhs.d3-tg.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5230, 'mhs.d3-tg.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4231, 'mhs.d4-dg.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5231, 'mhs.d4-dg.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4232, 'mhs.d4-tick.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5232, 'mhs.d4-tick.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(4233, 'mhs.d4-trcg3d.1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(5233, 'mhs.d4-trcg3d.2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),

-- Staff TU Eksisting
(2, 'stafftu@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(910, 'rina.wulandari@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(911, 'agus.setiawan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(912, 'maya.kartika@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(913, 'fajar.nugroho@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 0),

-- Staff TU Definitif Multi-Unit (7 Jurusan & 33 Program Studi, ID: 1000 + unit_id)
-- 1. JTIK & Prodi
(1001, 'tu.jtik@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1002, 'tu.ti@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1003, 'tu.tmd@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1004, 'tu.tmj@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1005, 'tu.rks@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1006, 'tu.tkj@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),

-- 2. JTM & Prodi
(1101, 'tu.jtm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1201, 'tu.d3-tm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1202, 'tu.d3-tke@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1203, 'tu.d3-tab@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1204, 'tu.d4-trm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1205, 'tu.d4-trpe@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1206, 'tu.d4-trke@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1207, 'tu.d4-trpab@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),

-- 3. JTS & Prodi
(1102, 'tu.jts@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1208, 'tu.d3-ks@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1209, 'tu.d3-kg@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1210, 'tu.d4-tpjj@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1211, 'tu.d4-tkg@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),

-- 4. JTE & Prodi
(1103, 'tu.jte@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1212, 'tu.d3-ei@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1213, 'tu.d3-tl@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1214, 'tu.d3-tel@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1215, 'tu.d4-iki@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1216, 'tu.d4-toli@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1217, 'tu.d4-bm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),

-- 5. JAK & Prodi
(1104, 'tu.jak@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1218, 'tu.d3-ak@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1219, 'tu.d3-kp@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1220, 'tu.d4-ak@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1221, 'tu.d4-kp@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1222, 'tu.d4-kps@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1223, 'tu.d4-mk@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1224, 'tu.d3-mp-wnbk@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),

-- 6. JAN & Prodi
(1105, 'tu.jan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1225, 'tu.d3-ab@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1226, 'tu.d4-abt@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1227, 'tu.d4-mice@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1228, 'tu.d4-bispro@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),

-- 7. JTGP & Prodi
(1106, 'tu.jtgp@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1229, 'tu.d3-pnb@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1230, 'tu.d3-tg@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1231, 'tu.d4-dg@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1232, 'tu.d4-tick@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(1233, 'tu.d4-trcg3d@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),

-- Dosen (Pejabat Verifikator / Penandatangan / Pengaju Dinas)
(3, 'verifikator@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(4, 'dosen@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(5, 'budi.santoso@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(6, 'hendra.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(7, 'rina.kartika@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(8, 'ratna.wulandari@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(9, 'agus.prasetyo@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(10, 'maya.anggraini@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(920, 'rina.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(921, 'yusuf.hakim@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(922, 'sari.dewanti@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),

-- Dosen Pejabat Struktural & Pengajar Lintas Jurusan (55 Dosen)
(2101, 'kajur.jtm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2102, 'kajur.jts@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2103, 'kajur.jte@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2104, 'kajur.jak@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2105, 'kajur.jan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2106, 'kajur.jtgp@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2151, 'sekjur.jtm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2152, 'sekjur.jts@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2153, 'sekjur.jte@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2154, 'sekjur.jak@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2155, 'sekjur.jan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2156, 'sekjur.jtgp@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2003, 'kaprodi.tmd@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2004, 'kaprodi.tmj@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2005, 'kaprodi.rks@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2006, 'kaprodi.tkj@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2201, 'kaprodi.d3-tm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2202, 'kaprodi.d3-tke@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2203, 'kaprodi.d3-tab@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2204, 'kaprodi.d4-trm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2205, 'kaprodi.d4-trpe@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2206, 'kaprodi.d4-trke@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2207, 'kaprodi.d4-trpab@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2208, 'kaprodi.d3-ks@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2209, 'kaprodi.d3-kg@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2210, 'kaprodi.d4-tpjj@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2211, 'kaprodi.d4-tkg@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2212, 'kaprodi.d3-ei@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2213, 'kaprodi.d3-tl@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2214, 'kaprodi.d3-tel@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2215, 'kaprodi.d4-iki@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2216, 'kaprodi.d4-toli@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2217, 'kaprodi.d4-bm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2218, 'kaprodi.d3-ak@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2219, 'kaprodi.d3-kp@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2220, 'kaprodi.d4-ak@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2221, 'kaprodi.d4-kp@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2222, 'kaprodi.d4-kps@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2223, 'kaprodi.d4-mk@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2224, 'kaprodi.d3-mp-wnbk@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2225, 'kaprodi.d3-ab@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2226, 'kaprodi.d4-abt@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2227, 'kaprodi.d4-mice@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2228, 'kaprodi.d4-bispro@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2229, 'kaprodi.d3-pnb@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2230, 'kaprodi.d3-tg@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2231, 'kaprodi.d4-dg@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2232, 'kaprodi.d4-tick@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2233, 'kaprodi.d4-trcg3d@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2601, 'dosen.jtm@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2602, 'dosen.jts@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2603, 'dosen.jte@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2604, 'dosen.jak@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2605, 'dosen.jan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(2606, 'dosen.jtgp@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),

-- Master Admin
(900, 'admin@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'master_admin', 1)
ON CONFLICT (id) DO UPDATE SET 
    email = EXCLUDED.email, 
    password = EXCLUDED.password, 
    role = EXCLUDED.role, 
    is_active = EXCLUDED.is_active;

-- ----------------------------------------------------------------------------
-- 3. Kredensial Penandatanganan Pengguna (Spesimen Tanda Tangan & PIN 6 Digit)
-- PIN default: 123456 ($2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa)
-- ----------------------------------------------------------------------------
INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash) VALUES
(1, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
-- Kredensial Mahasiswa Demo & Multi-Prodi (PIN default 123456)
(101, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(102, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(103, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4002, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5002, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4003, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5003, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4004, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5004, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4005, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5005, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4006, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5006, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4201, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5201, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4202, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5202, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4203, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5203, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4204, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5204, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4205, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5205, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4206, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5206, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4207, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5207, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4208, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5208, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4209, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5209, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4210, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5210, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4211, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5211, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4212, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5212, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4213, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5213, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4214, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5214, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4215, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5215, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4216, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5216, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4217, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5217, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4218, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5218, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4219, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5219, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4220, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5220, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4221, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5221, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4222, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5222, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4223, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5223, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4224, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5224, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4225, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5225, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4226, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5226, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4227, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5227, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4228, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5228, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4229, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5229, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4230, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5230, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4231, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5231, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4232, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5232, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4233, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5233, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(3, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4, 'assets/signatures/sample_kajur_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5, 'assets/signatures/sample_budi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(6, 'assets/signatures/sample_hendra_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(7, 'assets/signatures/sample_rina_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),

-- Kredensial Dosen Tambahan & Lintas Jurusan
(8, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(9, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(10, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(920, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(921, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(922, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2101, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2102, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2103, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2104, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2105, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2106, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2151, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2152, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2153, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2154, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2155, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2156, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2003, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2004, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2005, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2006, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2201, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2202, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2203, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2204, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2205, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2206, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2207, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2208, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2209, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2210, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2211, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2212, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2213, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2214, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2215, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2216, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2217, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2218, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2219, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2220, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2221, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2222, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2223, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2224, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2225, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2226, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2227, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2228, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2229, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2230, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2231, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2232, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2233, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2601, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2602, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2603, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2604, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2605, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(2606, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa')
ON CONFLICT (user_id) DO UPDATE SET 
    signature_image = EXCLUDED.signature_image, 
    pin_hash = EXCLUDED.pin_hash;

-- ----------------------------------------------------------------------------
-- 4. Profil Mahasiswa
-- ----------------------------------------------------------------------------
INSERT INTO students (id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone) VALUES
(1, 1, '4332301001', 'Danar Mahasiswa', 2, 5, '5C', 2024, '081234567890'),
(101, 101, '4332301101', 'Ahmad Fauzi', 2, 5, '5C', 2024, '081200000101'),
(102, 102, '4332301102', 'Dewi Lestari', 2, 5, '5C', 2024, '081200000102'),
(103, 103, '4332301103', 'Rizki Pratama', 2, 5, '5D', 2024, '081200000103'),

-- Profil Mahasiswa Definitif Multi-Prodi (NIM terstruktur 2024 + Unit ID)
(4002, 4002, '202400201', 'Bintang Ramadhan', 2, 3, '3A', 2024, '081200004002'),
(5002, 5002, '202400202', 'Annisa Wicaksono', 2, 5, '5A', 2024, '081200005002'),
(4003, 4003, '202400301', 'Dimas Aditya', 3, 3, '3A', 2024, '081200004003'),
(5003, 5003, '202400302', 'Nadya Hidayat', 3, 5, '5A', 2024, '081200005003'),
(4004, 4004, '202400401', 'Fikri Haikal', 4, 3, '3A', 2024, '081200004004'),
(5004, 5004, '202400402', 'Tiara Saputra', 4, 5, '5A', 2024, '081200005004'),
(4005, 4005, '202400501', 'Kevin Sanjaya', 5, 3, '3A', 2024, '081200004005'),
(5005, 5005, '202400502', 'Putri Firmansyah', 5, 5, '5A', 2024, '081200005005'),
(4006, 4006, '202400601', 'Ilham Pratama', 6, 3, '3A', 2024, '081200004006'),
(5006, 5006, '202400602', 'Salma Renaldi', 6, 5, '5A', 2024, '081200005006'),
(4201, 4201, '202420101', 'Bayu Wicaksono', 201, 3, '3A', 2024, '081200004201'),
(5201, 5201, '202420102', 'Sarah Maulana', 201, 5, '5A', 2024, '081200005201'),
(4202, 4202, '202420201', 'Rian Hidayat', 202, 3, '3A', 2024, '081200004202'),
(5202, 5202, '202420202', 'Gita Damara', 202, 5, '5A', 2024, '081200005202'),
(4203, 4203, '202420301', 'Surya Saputra', 203, 3, '3A', 2024, '081200004203'),
(5203, 5203, '202420302', 'Maya Febian', 203, 5, '5A', 2024, '081200005203'),
(4204, 4204, '202420401', 'Bagas Firmansyah', 204, 3, '3A', 2024, '081200004204'),
(5204, 5204, '202420402', 'Clarissa Kurniawan', 204, 5, '5A', 2024, '081200005204'),
(4205, 4205, '202420501', 'Aldy Renaldi', 205, 3, '3A', 2024, '081200004205'),
(5205, 5205, '202420502', 'Vania Dirga', 205, 5, '5A', 2024, '081200005205'),
(4206, 4206, '202420601', 'Farhan Maulana', 206, 3, '3A', 2024, '081200004206'),
(5206, 5206, '202420602', 'Jessica Dika', 206, 5, '5A', 2024, '081200005206'),
(4207, 4207, '202420701', 'Doni Damara', 207, 3, '3A', 2024, '081200004207'),
(5207, 5207, '202420702', 'Shania Dewanto', 207, 5, '5A', 2024, '081200005207'),
(4208, 4208, '202420801', 'Rizky Febian', 208, 3, '3A', 2024, '081200004208'),
(5208, 5208, '202420802', 'Chelsea Jerikho', 208, 5, '5A', 2024, '081200005208'),
(4209, 4209, '202420901', 'Taufik Kurniawan', 209, 3, '3A', 2024, '081200004209'),
(5209, 5209, '202420902', 'Amanda Bastian', 209, 5, '5A', 2024, '081200005209'),
(4210, 4210, '202421001', 'Gilang Dirga', 210, 3, '3A', 2024, '081200004210'),
(5210, 5210, '202421002', 'Natasha Rahadian', 210, 5, '5A', 2024, '081200005210'),
(4211, 4211, '202421101', 'Raditya Dika', 211, 3, '3A', 2024, '081200004211'),
(5211, 5211, '202421102', 'Raisa Uwais', 211, 5, '5A', 2024, '081200005211'),
(4212, 4212, '202421201', 'Rio Dewanto', 212, 3, '3A', 2024, '081200004212'),
(5212, 5212, '202421202', 'Isyana Taslim', 212, 5, '5A', 2024, '081200005212'),
(4213, 4213, '202421301', 'Chicco Jerikho', 213, 3, '3A', 2024, '081200004213'),
(5213, 5213, '202421302', 'Maudy Putra', 213, 5, '5A', 2024, '081200005213'),
(4214, 4214, '202421401', 'Vino Bastian', 214, 3, '3A', 2024, '081200004214'),
(5214, 5214, '202421402', 'Pevita Oey', 214, 5, '5A', 2024, '081200005214'),
(4215, 4215, '202421501', 'Reza Rahadian', 215, 3, '3A', 2024, '081200004215'),
(5215, 5215, '202421502', 'Prilly Wiyoko', 215, 5, '5A', 2024, '081200005215'),
(4216, 4216, '202421601', 'Iko Uwais', 216, 3, '3A', 2024, '081200004216'),
(5216, 5216, '202421602', 'Mikha Bayu', 216, 5, '5A', 2024, '081200005216'),
(4217, 4217, '202421701', 'Joe Taslim', 217, 3, '3A', 2024, '081200004217'),
(5217, 5217, '202421702', 'Tatjana Aryasatya', 217, 5, '5A', 2024, '081200005217'),
(4218, 4218, '202421801', 'Arifin Putra', 218, 3, '3A', 2024, '081200004218'),
(5218, 5218, '202421802', 'Laura Antara', 218, 5, '5A', 2024, '081200005218'),
(4219, 4219, '202421901', 'Morgan Oey', 219, 3, '3A', 2024, '081200004219'),
(5219, 5219, '202421902', 'Julie Sardi', 219, 5, '5A', 2024, '081200005219'),
(4220, 4220, '202422001', 'Dion Wiyoko', 220, 3, '3A', 2024, '081200004220'),
(5220, 5220, '202422002', 'Dian Marten', 220, 5, '5A', 2024, '081200005220'),
(4221, 4221, '202422101', 'Ario Bayu', 221, 3, '3A', 2024, '081200004221'),
(5221, 5221, '202422102', 'Adinia Sumargo', 221, 5, '5A', 2024, '081200005221'),
(4222, 4222, '202422201', 'Abimana Aryasatya', 222, 3, '3A', 2024, '081200004222'),
(5222, 5222, '202422202', 'Tara William', 222, 5, '5A', 2024, '081200005222'),
(4223, 4223, '202422301', 'Oka Antara', 223, 3, '3A', 2024, '081200004223'),
(5223, 5223, '202422302', 'Marsha Mananta', 223, 5, '5A', 2024, '081200005223'),
(4224, 4224, '202422401', 'Lukman Sardi', 224, 3, '3A', 2024, '081200004224'),
(5224, 5224, '202422402', 'Eva Rompies', 224, 5, '5A', 2024, '081200005224'),
(4225, 4225, '202422501', 'Gading Marten', 225, 3, '3A', 2024, '081200004225'),
(5225, 5225, '202422502', 'Sherina Taulany', 225, 5, '5A', 2024, '081200005225'),
(4226, 4226, '202422601', 'Denny Sumargo', 226, 3, '3A', 2024, '081200004226'),
(5226, 5226, '202422602', 'Cinta Sutisna', 226, 5, '5A', 2024, '081200005226'),
(4227, 4227, '202422701', 'Boy William', 227, 3, '3A', 2024, '081200004227'),
(5227, 5227, '202422702', 'Enzy Patrio', 227, 5, '5A', 2024, '081200005227'),
(4228, 4228, '202422801', 'Daniel Mananta', 228, 3, '3A', 2024, '081200004228'),
(5228, 5228, '202422802', 'Hesti Pancawati', 228, 5, '5A', 2024, '081200005228'),
(4229, 4229, '202422901', 'Vincent Rompies', 229, 3, '3A', 2024, '081200004229'),
(5229, 5229, '202422902', 'Desta Ramadhan', 229, 5, '5A', 2024, '081200005229'),
(4230, 4230, '202423001', 'Andre Taulany', 230, 3, '3A', 2024, '081200004230'),
(5230, 5230, '202423002', 'Ayu Aditya', 230, 5, '5A', 2024, '081200005230'),
(4231, 4231, '202423101', 'Sule Sutisna', 231, 3, '3A', 2024, '081200004231'),
(5231, 5231, '202423102', 'Kiky Haikal', 231, 5, '5A', 2024, '081200005231'),
(4232, 4232, '202423201', 'Parto Patrio', 232, 3, '3A', 2024, '081200004232'),
(5232, 5232, '202423202', 'Nunung Sanjaya', 232, 5, '5A', 2024, '081200005232'),
(4233, 4233, '202423301', 'Cak Lontong Pancawati', 233, 3, '3A', 2024, '081200004233'),
(5233, 5233, '202423302', 'Soimah Pratama', 233, 5, '5A', 2024, '081200005233')
ON CONFLICT (id) DO UPDATE SET 
    name = EXCLUDED.name, 
    academic_unit_id = EXCLUDED.academic_unit_id,
    semester = EXCLUDED.semester, 
    class_name = EXCLUDED.class_name, 
    phone = EXCLUDED.phone;

-- ----------------------------------------------------------------------------
-- 5. Profil Staff Tata Usaha
-- ----------------------------------------------------------------------------
INSERT INTO staff (id, user_id, nip, name, academic_unit_id, service_category, phone) VALUES
-- Staff TU Eksisting
(1, 2, '198501012010121001', 'Admin Prodi Teknik Informatika', 2, 'Layanan Akademik & Kemahasiswaan TI', '081234567891'),
(910, 910, '199001012015011001', 'Rina Wulandari', 2, 'Admin Prodi', '081200000910'),
(911, 911, '198802022014011002', 'Agus Setiawan', 1, 'Admin Jurusan', '081200000911'),
(912, 912, '199203032018012003', 'Maya Kartika', 1, 'Admin Keuangan', '081200000912'),
(913, 913, '199404042020011004', 'Fajar Nugroho', 3, 'Admin Prodi', '081200000913'),

-- Staff TU Definitif Multi-Unit (7 Jurusan & 33 Program Studi)
-- 1. JTIK & Prodi
(1001, 1001, '199001012024011001', 'Staff TU Jurusan Teknik Informatika dan Komputer', 1, 'Admin Jurusan', '081200001001'),
(1002, 1002, '199001012024011002', 'Staff TU Teknik Informatika', 2, 'Admin Prodi', '081200001002'),
(1003, 1003, '199001012024011003', 'Staff TU Teknik Multimedia Digital', 3, 'Admin Prodi', '081200001003'),
(1004, 1004, '199001012024011004', 'Staff TU Teknik Multimedia dan Jaringan', 4, 'Admin Prodi', '081200001004'),
(1005, 1005, '199001012024011005', 'Staff TU Rekayasa Keamanan Siber', 5, 'Admin Prodi', '081200001005'),
(1006, 1006, '199001012024011006', 'Staff TU Teknik Komputer dan Jaringan', 6, 'Admin Prodi', '081200001006'),

-- 2. JTM & Prodi
(1101, 1101, '199001012024011101', 'Staff TU Jurusan Teknik Mesin', 101, 'Admin Jurusan', '081200001101'),
(1201, 1201, '199001012024011201', 'Staff TU Teknik Mesin', 201, 'Admin Prodi', '081200001201'),
(1202, 1202, '199001012024011202', 'Staff TU Teknik Konversi Energi', 202, 'Admin Prodi', '081200001202'),
(1203, 1203, '199001012024011203', 'Staff TU Alat Berat', 203, 'Admin Prodi', '081200001203'),
(1204, 1204, '199001012024011204', 'Staff TU Teknologi Rekayasa Manufaktur', 204, 'Admin Prodi', '081200001204'),
(1205, 1205, '199001012024011205', 'Staff TU Teknologi Rekayasa Pembangkit Energi', 205, 'Admin Prodi', '081200001205'),
(1206, 1206, '199001012024011206', 'Staff TU Teknologi Rekayasa Konversi Energi', 206, 'Admin Prodi', '081200001206'),
(1207, 1207, '199001012024011207', 'Staff TU Teknologi Rekayasa Pemeliharaan Alat Berat', 207, 'Admin Prodi', '081200001207'),

-- 3. JTS & Prodi
(1102, 1102, '199001012024011102', 'Staff TU Jurusan Teknik Sipil', 102, 'Admin Jurusan', '081200001102'),
(1208, 1208, '199001012024011208', 'Staff TU Konstruksi Sipil', 208, 'Admin Prodi', '081200001208'),
(1209, 1209, '199001012024011209', 'Staff TU Konstruksi Gedung', 209, 'Admin Prodi', '081200001209'),
(1210, 1210, '199001012024011210', 'Staff TU Teknik Perancangan Jalan dan Jembatan', 210, 'Admin Prodi', '081200001210'),
(1211, 1211, '199001012024011211', 'Staff TU Teknik Konstruksi Gedung', 211, 'Admin Prodi', '081200001211'),

-- 4. JTE & Prodi
(1103, 1103, '199001012024011103', 'Staff TU Jurusan Teknik Elektro', 103, 'Admin Jurusan', '081200001103'),
(1212, 1212, '199001012024011212', 'Staff TU Elektronika Industri', 212, 'Admin Prodi', '081200001212'),
(1213, 1213, '199001012024011213', 'Staff TU Teknik Listrik', 213, 'Admin Prodi', '081200001213'),
(1214, 1214, '199001012024011214', 'Staff TU Telekomunikasi', 214, 'Admin Prodi', '081200001214'),
(1215, 1215, '199001012024011215', 'Staff TU Instrumentasi Kontrol Industri', 215, 'Admin Prodi', '081200001215'),
(1216, 1216, '199001012024011216', 'Staff TU Teknik Otomasi Listrik Industri', 216, 'Admin Prodi', '081200001216'),
(1217, 1217, '199001012024011217', 'Staff TU Broadband Multimedia', 217, 'Admin Prodi', '081200001217'),

-- 5. JAK & Prodi
(1104, 1104, '199001012024011104', 'Staff TU Jurusan Akuntansi', 104, 'Admin Jurusan', '081200001104'),
(1218, 1218, '199001012024011218', 'Staff TU Akuntansi', 218, 'Admin Prodi', '081200001218'),
(1219, 1219, '199001012024011219', 'Staff TU Keuangan dan Perbankan', 219, 'Admin Prodi', '081200001219'),
(1220, 1220, '199001012024011220', 'Staff TU Akuntansi Keuangan', 220, 'Admin Prodi', '081200001220'),
(1221, 1221, '199001012024011221', 'Staff TU Keuangan dan Perbankan', 221, 'Admin Prodi', '081200001221'),
(1222, 1222, '199001012024011222', 'Staff TU Keuangan dan Perbankan Syariah', 222, 'Admin Prodi', '081200001222'),
(1223, 1223, '199001012024011223', 'Staff TU Manajemen Keuangan', 223, 'Admin Prodi', '081200001223'),
(1224, 1224, '199001012024011224', 'Staff TU Manajemen Pemasaran (WNBK)', 224, 'Admin Prodi', '081200001224'),

-- 6. JAN & Prodi
(1105, 1105, '199001012024011105', 'Staff TU Jurusan Administrasi Niaga', 105, 'Admin Jurusan', '081200001105'),
(1225, 1225, '199001012024011225', 'Staff TU Administrasi Bisnis', 225, 'Admin Prodi', '081200001225'),
(1226, 1226, '199001012024011226', 'Staff TU Administrasi Bisnis Terapan', 226, 'Admin Prodi', '081200001226'),
(1227, 1227, '199001012024011227', 'Staff TU Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE', 227, 'Admin Prodi', '081200001227'),
(1228, 1228, '199001012024011228', 'Staff TU Bahasa Inggris untuk Komunikasi Bisnis dan Profesional', 228, 'Admin Prodi', '081200001228'),

-- 7. JTGP & Prodi
(1106, 1106, '199001012024011106', 'Staff TU Jurusan Teknik Grafika dan Penerbitan', 106, 'Admin Jurusan', '081200001106'),
(1229, 1229, '199001012024011229', 'Staff TU Penerbitan', 229, 'Admin Prodi', '081200001229'),
(1230, 1230, '199001012024011230', 'Staff TU Teknik Grafika', 230, 'Admin Prodi', '081200001230'),
(1231, 1231, '199001012024011231', 'Staff TU Desain Grafis', 231, 'Admin Prodi', '081200001231'),
(1232, 1232, '199001012024011232', 'Staff TU Teknologi Industri Cetak Kemasan', 232, 'Admin Prodi', '081200001232'),
(1233, 1233, '199001012024011233', 'Staff TU Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi', 233, 'Admin Prodi', '081200001233')
ON CONFLICT (id) DO UPDATE SET 
    name = EXCLUDED.name, 
    academic_unit_id = EXCLUDED.academic_unit_id,
    service_category = EXCLUDED.service_category, 
    phone = EXCLUDED.phone;

-- ----------------------------------------------------------------------------
-- 6. Profil Dosen
-- ----------------------------------------------------------------------------
INSERT INTO lecturers (id, user_id, nip, nidn, name, academic_unit_id, position, phone) VALUES
(1, 3, '197300781002045008', '0005057501', 'Bambang Warsuta, S.Kom., M.T.I.', 1, 'Kepala Program Studi Teknik Informatika', '081234567892'),
(2, 4, '197905042006041002', '0002027001', 'Dr. Hata Maulana, S.Si., M.T.', 1, 'Ketua Jurusan Teknik Informatika dan Komputer', '081234567893'),
(3, 5, '197203031997021001', '0003037201', 'Dr. Budi Santoso, M.T.', 1, 'Dosen Penguji / Pembimbing', '081234567895'),
(4, 6, '196808121994031002', '0012086801', 'Ir. Hendra Wijaya, M.T.', 1, 'Sekretaris Jurusan', '081234567896'),
(5, 7, '198204152008122001', '0015048201', 'Dr. Rina Kartika, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765431'),
(6, 8, '198607222010122002', '0022078601', 'Ratna Wulandari, M.T.', 1, 'Dosen Jurusan TIK', '081298765432'),
(7, 9, '197911052005011003', '0005117901', 'Agus Prasetyo, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765433'),
(8, 10, '198403182008012004', '0018038401', 'Maya Anggraini, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765434'),
(920, 920, '198705052012012005', '0012058705', 'Dr. Rina Wijaya, S.Kom., M.T.', 1, 'Dosen Pengajar', '081200000920'),
(921, 921, '198309092010011006', '0009098303', 'Yusuf Hakim, S.T., M.Eng.', 101, 'Dosen Pengajar', '081200000921'),
(922, 922, '199101012016012007', '0001019102', 'Sari Dewanti, S.Ak., M.Ak.', 104, 'Dosen Pengajar', '081200000922'),

-- Dosen Pejabat Struktural & Pengajar Lintas Jurusan (55 Dosen)
(2101, 2101, '197101011996031001', '0001017101', 'Prof. Dr. Ir. Bambang Sugiarto, M.Eng.', 101, 'Ketua Jurusan Teknik Mesin', '081210102101'),
(2102, 2102, '197202021997031002', '0002027201', 'Dr. Ir. Kusumo Drajat, M.T.', 102, 'Ketua Jurusan Teknik Sipil', '081210202102'),
(2103, 2103, '197303031998031003', '0003037301', 'Dr. Eng. Wahyu Wicaksono, S.T., M.T.', 103, 'Ketua Jurusan Teknik Elektro', '081210302103'),
(2104, 2104, '197404041999032004', '0004047401', 'Dr. Sri Mulyani, S.E., M.Ak.', 104, 'Ketua Jurusan Akuntansi', '081210402104'),
(2105, 2105, '197505052000031005', '0005057502', 'Drs. Triyono, M.M.', 105, 'Ketua Jurusan Administrasi Niaga', '081210502105'),
(2106, 2106, '197606062001031006', '0006067601', 'Drs. Heri Suprapto, M.Sn.', 106, 'Ketua Jurusan Teknik Grafika dan Penerbitan', '081210602106'),
(2151, 2151, '197801152002121001', '0015017801', 'Fajar Nugraha, S.T., M.T.', 101, 'Sekretaris Jurusan Teknik Mesin', '081210102151'),
(2152, 2152, '197902162003121002', '0016027901', 'Anwar Sanusi, S.T., M.T.', 102, 'Sekretaris Jurusan Teknik Sipil', '081210202152'),
(2153, 2153, '198003172005011003', '0017038001', 'Imam Fachruddin, S.T., M.T.', 103, 'Sekretaris Jurusan Teknik Elektro', '081210302153'),
(2154, 2154, '198104182006042004', '0018048101', 'Nurul Hidayati, S.E., M.Si.', 104, 'Sekretaris Jurusan Akuntansi', '081210402154'),
(2155, 2155, '198205192007011005', '0019058201', 'Dedi Suryadi, S.Sos., M.AB.', 105, 'Sekretaris Jurusan Administrasi Niaga', '081210502155'),
(2156, 2156, '198306202008121006', '0020068301', 'Ade Kurniawan, S.Sn., M.Ds.', 106, 'Sekretaris Jurusan Teknik Grafika dan Penerbitan', '081210602156'),
(2003, 2003, '198001012005012003', '0001018003', 'Mira Rosalina, S.Pd., M.T.', 1, 'Kepala Program Studi Teknik Multimedia Digital', '081200002003'),
(2004, 2004, '198102022006021004', '0002028104', 'Susana Dwi Yulianti, M.Kom.', 1, 'Kepala Program Studi Teknik Multimedia dan Jaringan', '081200002004'),
(2005, 2005, '199408202022031009', '0003038205', 'Iik Muhamad Malik Matin, S.Kom., M.T.', 1, 'Kepala Program Studi Rekayasa Keamanan Siber', '081200002005'),
(2006, 2006, '198304042008041006', '0004048306', 'Eko Prasetyo, S.T., M.Kom.', 1, 'Kepala Program Studi Teknik Komputer dan Jaringan', '081200002006'),
(2201, 2201, '197701012002121201', '0001017701', 'Ir. Gatot Subroto, M.T.', 101, 'Kepala Program Studi D3 Teknik Mesin', '081200002201'),
(2202, 2202, '197802022003121202', '0002027802', 'Hadi Siswanto, S.T., M.T.', 101, 'Kepala Program Studi D3 Teknik Konversi Energi', '081200002202'),
(2203, 2203, '197903032004121203', '0003037903', 'Rahmat Hidayat, S.T., M.T.', 101, 'Kepala Program Studi D3 Alat Berat', '081200002203'),
(2204, 2204, '198004042005011204', '0004048004', 'Dr. Arif Budiman, S.T., M.Eng.', 101, 'Kepala Program Studi D4 Teknologi Rekayasa Manufaktur', '081200002204'),
(2205, 2205, '198105052006021205', '0005058105', 'Dr. Suhendra, S.T., M.T.', 101, 'Kepala Program Studi D4 Teknologi Rekayasa Pembangkit Energi', '081200002205'),
(2206, 2206, '198206062007031206', '0006068206', 'Dwi Cahyono, S.T., M.T.', 101, 'Kepala Program Studi D4 Teknologi Rekayasa Konversi Energi', '081200002206'),
(2207, 2207, '198307072008041207', '0007078307', 'Agus Riyanto, S.T., M.T.', 101, 'Kepala Program Studi D4 Teknologi Rekayasa Pemeliharaan Alat Berat', '081200002207'),
(2208, 2208, '197808082003121208', '0008087808', 'Ir. Budi Darmawan, M.T.', 102, 'Kepala Program Studi D3 Konstruksi Sipil', '081200002208'),
(2209, 2209, '197909092004121209', '0009097909', 'Ir. Siti Rahayu, M.T.', 102, 'Kepala Program Studi D3 Konstruksi Gedung', '081200002209'),
(2210, 2210, '198010102005011210', '0010108010', 'Dr. Ir. Taufik Hidayat, M.T.', 102, 'Kepala Program Studi D4 Teknik Perancangan Jalan dan Jembatan', '081200002210'),
(2211, 2211, '198111112006021211', '0011118111', 'Dr. Anita Indriani, S.T., M.T.', 102, 'Kepala Program Studi D4 Teknik Konstruksi Gedung', '081200002211'),
(2212, 2212, '197812122003121212', '0012127812', 'Hendra Sasongko, S.T., M.T.', 103, 'Kepala Program Studi D3 Elektronika Industri', '081200002212'),
(2213, 2213, '197901132004121213', '0013017913', 'Supriyadi, S.T., M.T.', 103, 'Kepala Program Studi D3 Teknik Listrik', '081200002213'),
(2214, 2214, '198002142005011214', '0014028014', 'Wahyudi, S.T., M.T.', 103, 'Kepala Program Studi D3 Telekomunikasi', '081200002214'),
(2215, 2215, '198103152006021215', '0015038115', 'Dr. Kurniawan, S.T., M.Eng.', 103, 'Kepala Program Studi D4 Instrumentasi Kontrol Industri', '081200002215'),
(2216, 2216, '198204162007031216', '0016048216', 'Dr. Nugroho, S.T., M.T.', 103, 'Kepala Program Studi D4 Teknik Otomasi Listrik Industri', '081200002216'),
(2217, 2217, '198305172008041217', '0017058317', 'Budi Hartono, S.T., M.T.', 103, 'Kepala Program Studi D4 Broadband Multimedia', '081200002217'),
(2218, 2218, '197906182004122218', '0018067918', 'Ratna Kusuma, S.E., M.Ak.', 104, 'Kepala Program Studi D3 Akuntansi', '081200002218'),
(2219, 2219, '198007192005012219', '0019078019', 'Endang Wahyuni, S.E., M.Si.', 104, 'Kepala Program Studi D3 Keuangan dan Perbankan', '081200002219'),
(2220, 2220, '198108202006022220', '0020088120', 'Dr. Rini Handayani, S.E., M.Ak.', 104, 'Kepala Program Studi D4 Akuntansi Keuangan', '081200002220'),
(2221, 2221, '198209212007032221', '0021098221', 'Farida Aryani, S.E., M.M.', 104, 'Kepala Program Studi D4 Keuangan dan Perbankan', '081200002221'),
(2222, 2222, '198310222008042222', '0022108322', 'Ahmad Zaki, S.E., M.Sc.', 104, 'Kepala Program Studi D4 Keuangan dan Perbankan Syariah', '081200002222'),
(2223, 2223, '198411232009052223', '0023118423', 'Diana Novita, S.E., M.Ak.', 104, 'Kepala Program Studi D4 Manajemen Keuangan', '081200002223'),
(2224, 2224, '198512242010062224', '0024128524', 'Yuniar Tri, S.E., M.M.', 104, 'Kepala Program Studi D3 Manajemen Pemasaran (WNBK)', '081200002224'),
(2225, 2225, '198001252005011225', '0025018025', 'Mulyadi, S.Sos., M.Si.', 105, 'Kepala Program Studi D3 Administrasi Bisnis', '081200002225'),
(2226, 2226, '198102262006021226', '0026028126', 'Dr. Retno Widyaningsih, S.Sos., M.AB.', 105, 'Kepala Program Studi D4 Administrasi Bisnis Terapan', '081200002226'),
(2227, 2227, '198203272007032227', '0027038227', 'Dra. Sri Utami, M.Par.', 105, 'Kepala Program Studi D4 Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE', '081200002227'),
(2228, 2228, '198304282008042228', '0028048328', 'Dr. Fitria Anggraini, S.Pd., M.Hum.', 105, 'Kepala Program Studi D4 Bahasa Inggris untuk Komunikasi Bisnis dan Profesional', '081200002228'),
(2229, 2229, '198005292005011229', '0029058029', 'Wawan Gunawan, S.Sn., M.Ds.', 106, 'Kepala Program Studi D3 Penerbitan', '081200002229'),
(2230, 2230, '198106302006021230', '0030068130', 'Asep Saefullah, S.T., M.T.', 106, 'Kepala Program Studi D3 Teknik Grafika', '081200002230'),
(2231, 2231, '198207312007031231', '0031078231', 'Dr. Deden Rukman, S.Sn., M.Ds.', 106, 'Kepala Program Studi D4 Desain Grafis', '081200002231'),
(2232, 2232, '198308012008041232', '0032088332', 'Dr. Ir. Rudi Hartono, M.T.', 106, 'Kepala Program Studi D4 Teknologi Industri Cetak Kemasan', '081200002232'),
(2233, 2233, '198409022009051233', '0033098433', 'Bambang Haryanto, S.T., M.Ds.', 106, 'Kepala Program Studi D4 Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi', '081200002233'),
(2601, 2601, '198501012010011601', '0001018561', 'Ir. Tri Mulyono, M.T.', 101, 'Dosen Pengajar Mesin', '081200002601'),
(2602, 2602, '198602022011011602', '0002028662', 'Ir. Hendro Susanto, M.T.', 102, 'Dosen Pengajar Sipil', '081200002602'),
(2603, 2603, '198703032012011603', '0003038763', 'Teguh Wibowo, S.T., M.T.', 103, 'Dosen Pengajar Elektro', '081200002603'),
(2604, 2604, '198804042013012604', '0004048864', 'Sri Wahyuni, S.E., M.Ak.', 104, 'Dosen Pengajar Akuntansi', '081200002604'),
(2605, 2605, '198905052014011605', '0005058965', 'Rudi Permana, S.Sos., M.M.', 105, 'Dosen Pengajar Administrasi Niaga', '081200002605'),
(2606, 2606, '199006062015011606', '0006069066', 'Surya Saputra, S.Sn., M.Ds.', 106, 'Dosen Pengajar Grafika', '081200002606')
ON CONFLICT (id) DO UPDATE SET 
    nip = EXCLUDED.nip,
    name = EXCLUDED.name, 
    nidn = EXCLUDED.nidn,
    academic_unit_id = EXCLUDED.academic_unit_id,
    position = EXCLUDED.position, 
    phone = EXCLUDED.phone;

-- ----------------------------------------------------------------------------
-- 6a. Profil Master Admin
-- ----------------------------------------------------------------------------
INSERT INTO admins (id, user_id, nip, name, phone) VALUES
(900, 900, '198001012005011001', 'Aulia Rahma', '081200000900')
ON CONFLICT (id) DO UPDATE SET
    nip = EXCLUDED.nip,
    name = EXCLUDED.name,
    phone = EXCLUDED.phone;

-- ----------------------------------------------------------------------------
-- 6b. Pemetaan Admin Unit Akademik (Staff TU Jurusan & Program Studi)
-- ----------------------------------------------------------------------------
UPDATE academic_units SET admin_user_id = 1000 + id WHERE id IN (
    1, 2, 3, 4, 5, 6,
    101, 201, 202, 203, 204, 205, 206, 207,
    102, 208, 209, 210, 211,
    103, 212, 213, 214, 215, 216, 217,
    104, 218, 219, 220, 221, 222, 223, 224,
    105, 225, 226, 227, 228,
    106, 229, 230, 231, 232, 233
);

-- ----------------------------------------------------------------------------
-- 6c. Afiliasi Dosen ke Unit Akademik (Multi-Unit Assignment)
-- ----------------------------------------------------------------------------
INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
SELECT l.id, l.academic_unit_id, 1
FROM lecturers l
WHERE l.academic_unit_id IS NOT NULL
ON CONFLICT DO NOTHING;

-- Contoh dosen multi-jurusan (ADR 0017): Dr. Budi Santoso (Homebase JTIK + mengajar di JTE)
INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
SELECT 3, 103, 0
WHERE EXISTS (SELECT 1 FROM lecturers WHERE id = 3)
  AND EXISTS (SELECT 1 FROM academic_units WHERE id = 103 AND type = 'jurusan')
ON CONFLICT DO NOTHING;

-- ----------------------------------------------------------------------------
-- 6d. Jabatan Struktural Akademik
-- ----------------------------------------------------------------------------
-- 1. Jabatan Kajur (7 Jurusan)
INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date) VALUES
(1001, 'Kajur', 1, 2, 'definitif', '2024-01-01', NULL),
(1101, 'Kajur', 101, 2101, 'definitif', '2024-01-01', NULL),
(1102, 'Kajur', 102, 2102, 'definitif', '2024-01-01', NULL),
(1103, 'Kajur', 103, 2103, 'definitif', '2024-01-01', NULL),
(1104, 'Kajur', 104, 2104, 'definitif', '2024-01-01', NULL),
(1105, 'Kajur', 105, 2105, 'definitif', '2024-01-01', NULL),
(1106, 'Kajur', 106, 2106, 'definitif', '2024-01-01', NULL)
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    academic_unit_id = EXCLUDED.academic_unit_id,
    lecturer_id = EXCLUDED.lecturer_id,
    status = EXCLUDED.status,
    start_date = EXCLUDED.start_date,
    end_date = EXCLUDED.end_date;

-- 2. Jabatan Sekretaris Jurusan (7 Jurusan)
INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date) VALUES
(2001, 'Sekretaris Jurusan', 1, 4, 'definitif', '2024-01-01', NULL),
(2101, 'Sekretaris Jurusan', 101, 2151, 'definitif', '2024-01-01', NULL),
(2102, 'Sekretaris Jurusan', 102, 2152, 'definitif', '2024-01-01', NULL),
(2103, 'Sekretaris Jurusan', 103, 2153, 'definitif', '2024-01-01', NULL),
(2104, 'Sekretaris Jurusan', 104, 2154, 'definitif', '2024-01-01', NULL),
(2105, 'Sekretaris Jurusan', 105, 2155, 'definitif', '2024-01-01', NULL),
(2106, 'Sekretaris Jurusan', 106, 2156, 'definitif', '2024-01-01', NULL)
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    academic_unit_id = EXCLUDED.academic_unit_id,
    lecturer_id = EXCLUDED.lecturer_id,
    status = EXCLUDED.status,
    start_date = EXCLUDED.start_date,
    end_date = EXCLUDED.end_date;

-- 3. Jabatan Kaprodi (Seluruh Program Studi)
INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date) VALUES
-- JTIK Prodi
(3002, 'Kaprodi', 2, 1, 'definitif', '2024-01-01', NULL),
(3003, 'Kaprodi', 3, 2003, 'definitif', '2024-01-01', NULL),
(3004, 'Kaprodi', 4, 2004, 'definitif', '2024-01-01', NULL),
(3005, 'Kaprodi', 5, 2005, 'definitif', '2024-01-01', NULL),
(3006, 'Kaprodi', 6, 2006, 'definitif', '2024-01-01', NULL),

-- JTM Prodi
(3201, 'Kaprodi', 201, 2201, 'definitif', '2024-01-01', NULL),
(3202, 'Kaprodi', 202, 2202, 'definitif', '2024-01-01', NULL),
(3203, 'Kaprodi', 203, 2203, 'definitif', '2024-01-01', NULL),
(3204, 'Kaprodi', 204, 2204, 'definitif', '2024-01-01', NULL),
(3205, 'Kaprodi', 205, 2205, 'definitif', '2024-01-01', NULL),
(3206, 'Kaprodi', 206, 2206, 'definitif', '2024-01-01', NULL),
(3207, 'Kaprodi', 207, 2207, 'definitif', '2024-01-01', NULL),

-- JTS Prodi
(3208, 'Kaprodi', 208, 2208, 'definitif', '2024-01-01', NULL),
(3209, 'Kaprodi', 209, 2209, 'definitif', '2024-01-01', NULL),
(3210, 'Kaprodi', 210, 2210, 'definitif', '2024-01-01', NULL),
(3211, 'Kaprodi', 211, 2211, 'definitif', '2024-01-01', NULL),

-- JTE Prodi
(3212, 'Kaprodi', 212, 2212, 'definitif', '2024-01-01', NULL),
(3213, 'Kaprodi', 213, 2213, 'definitif', '2024-01-01', NULL),
(3214, 'Kaprodi', 214, 2214, 'definitif', '2024-01-01', NULL),
(3215, 'Kaprodi', 215, 2215, 'definitif', '2024-01-01', NULL),
(3216, 'Kaprodi', 216, 2216, 'definitif', '2024-01-01', NULL),
(3217, 'Kaprodi', 217, 2217, 'definitif', '2024-01-01', NULL),

-- JAK Prodi
(3218, 'Kaprodi', 218, 2218, 'definitif', '2024-01-01', NULL),
(3219, 'Kaprodi', 219, 2219, 'definitif', '2024-01-01', NULL),
(3220, 'Kaprodi', 220, 2220, 'definitif', '2024-01-01', NULL),
(3221, 'Kaprodi', 221, 2221, 'definitif', '2024-01-01', NULL),
(3222, 'Kaprodi', 222, 2222, 'definitif', '2024-01-01', NULL),
(3223, 'Kaprodi', 223, 2223, 'definitif', '2024-01-01', NULL),
(3224, 'Kaprodi', 224, 2224, 'definitif', '2024-01-01', NULL),

-- JAN Prodi
(3225, 'Kaprodi', 225, 2225, 'definitif', '2024-01-01', NULL),
(3226, 'Kaprodi', 226, 2226, 'definitif', '2024-01-01', NULL),
(3227, 'Kaprodi', 227, 2227, 'definitif', '2024-01-01', NULL),
(3228, 'Kaprodi', 228, 2228, 'definitif', '2024-01-01', NULL),

-- JTGP Prodi
(3229, 'Kaprodi', 229, 2229, 'definitif', '2024-01-01', NULL),
(3230, 'Kaprodi', 230, 2230, 'definitif', '2024-01-01', NULL),
(3231, 'Kaprodi', 231, 2231, 'definitif', '2024-01-01', NULL),
(3232, 'Kaprodi', 232, 2232, 'definitif', '2024-01-01', NULL),
(3233, 'Kaprodi', 233, 2233, 'definitif', '2024-01-01', NULL)
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    academic_unit_id = EXCLUDED.academic_unit_id,
    lecturer_id = EXCLUDED.lecturer_id,
    status = EXCLUDED.status,
    start_date = EXCLUDED.start_date,
    end_date = EXCLUDED.end_date;

-- ----------------------------------------------------------------------------
-- 6e. Riwayat Suksesi Jabatan & Snapshot Dampak Dokumen
-- ----------------------------------------------------------------------------
INSERT INTO position_history (position_id, previous_lecturer_id, new_lecturer_id, status, start_date, end_date, affected_documents_count, notes, changed_by, created_at)
SELECT 1101, 2151, 2101, 'plt', '2026-05-01', '2026-11-20', 12, 'Penetapan Pelaksana Tugas Kajur Teknik Mesin.', 900, '2026-05-01 09:00:00'

WHERE NOT EXISTS (
    SELECT 1 FROM position_history WHERE position_id = 1101 AND notes = 'Penetapan Pelaksana Tugas Kajur Teknik Mesin.'
);

INSERT INTO position_history (position_id, previous_lecturer_id, new_lecturer_id, status, start_date, end_date, affected_documents_count, notes, changed_by, created_at)
SELECT 3201, 2202, 2201, 'plt', '2026-06-01', '2026-11-24', 8, 'Pelaksana Tugas Kaprodi Teknik Mesin.', 900, '2026-06-01 10:30:00'

WHERE NOT EXISTS (
    SELECT 1 FROM position_history WHERE position_id = 3201 AND notes = 'Pelaksana Tugas Kaprodi Teknik Mesin.'
);

-- ----------------------------------------------------------------------------
-- 6f. Riwayat Batch Impor Data Pengguna
-- ----------------------------------------------------------------------------
INSERT INTO admin_import_batches (id, file_name, total_rows, valid_rows, invalid_rows, status, notes, created_by, created_at)
SELECT 1, 'impor_akun_dosen_nov2026.csv', 24, 21, 3, 'validated', '3 baris ditolak: email duplikat.', 900, '2026-11-09 11:00:00'

WHERE NOT EXISTS (SELECT 1 FROM admin_import_batches WHERE id = 1);

-- ----------------------------------------------------------------------------
-- 7. Master Jenis Dokumen
-- ----------------------------------------------------------------------------
INSERT INTO document_types (id, name, code, category, review_scope, academic_unit_id, requires_letter_number, description, editable_rules, restricted_rules, format_rules, system_placeholders, is_active) VALUES
(1, 'Surat Keterangan Mahasiswa Aktif', 'SK-AKTIF', 'pejabat', 'jurusan', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa di lingkungan Jurusan Teknik Informatika dan Komputer.', '["Nama lengkap, NIM, dan program studi","Semester dan tahun akademik berjalan","Keperluan pengajuan surat"]', '["Kop surat resmi dan logo PNJ","Susunan paragraf pernyataan aktif","Blok tanda tangan pejabat dan penanda sistem"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{nomor_surat}}","{{ttd_1}}","{{qr_verifikasi}}"]', 1),
(2, 'Surat Pengantar Magang — TI', 'SP-MAGANG-TI', 'pejabat', 'prodi', 2, 1, 'Surat pengantar resmi permohonan pelaksanaan Praktik Kerja Lapangan / Magang Industri Program Studi D4 Teknik Informatika.', '["Nama, NIM, dan program studi","Nama instansi/perusahaan dan alamat tujuan","Periode pelaksanaan magang","Tanggal surat"]', '["Kop surat resmi dan logo PNJ","Susunan paragraf dan kalimat penutup","Blok tanda tangan pejabat dan penanda sistem"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1),
(3, 'Surat Persetujuan MBKM', 'ACC-MBKM', 'pejabat', 'prodi', 1, 1, 'Surat persetujuan resmi partisipasi program Merdeka Belajar Kampus Merdeka dari Program Studi.', '["Nama, NIM, dan program studi","Nama program dan mitra MBKM","Periode dan konversi SKS yang diajukan"]', '["Kop surat resmi dan logo PNJ","Klausul persetujuan program studi","Blok tanda tangan Kaprodi dan penanda sistem"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{nomor_surat}}","{{ttd_1}}","{{qr_verifikasi}}"]', 1),
(4, 'Persetujuan Pembimbing Tugas Akhir', 'ACC-TA', 'langsung_dosen', 'dosen', 1, 0, 'Lembar pengesahan dan persetujuan naskah Tugas Akhir / Skripsi oleh dosen pembimbing.', '["Nama, NIM, dan program studi","Judul Tugas Akhir / Skripsi","Nama dosen pembimbing dan tanggal persetujuan"]', '["Header lembar pengesahan resmi","Teks pernyataan persetujuan naskah","Penanda tanda tangan dosen dan QR verifikasi"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{ttd}}","{{qr_verifikasi}}"]', 1),
(5, 'Surat Bebas Perpustakaan / Mandiri', 'SBM-01', 'tanda_tangan_mandiri', 'none', 1, 0, 'Dokumen pernyataan bebas pinjaman dan tanggungan perpustakaan yang ditandatangani mandiri oleh mahasiswa.', '["Nama lengkap, NIM, dan program studi","Tanggal pernyataan bebas pustaka"]', '["Kop dan judul surat pernyataan","Isi pernyataan bebas pinjaman perpustakaan","Penanda tanda tangan mandiri dan QR verifikasi"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{ttd}}","{{qr_verifikasi}}"]', 1),
(6, 'Surat Rekomendasi Lomba', 'REC-LOMBA', 'pejabat', 'jurusan', 1, 1, 'Surat rekomendasi resmi dari pimpinan jurusan untuk delegasi dan partisipasi kompetisi mahasiswa.', '["Nama, NIM, dan program studi peserta","Nama kompetisi, penyelenggara, dan tanggal pelaksanaan","Judul karya atau kategori lomba"]', '["Kop surat resmi dan logo PNJ","Susunan paragraf rekomendasi pimpinan","Blok tanda tangan Kajur dan penanda sistem"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{nomor_surat}}","{{ttd_1}}","{{qr_verifikasi}}"]', 1),
(7, 'Surat Pengantar Magang — TMD', 'SP-MAGANG-TMD', 'pejabat', 'prodi', 3, 1, 'Surat pengantar resmi permohonan pelaksanaan Praktik Kerja Lapangan / Magang Industri Program Studi D4 Teknik Multimedia Digital.', '["Nama, NIM, dan program studi","Nama instansi/perusahaan dan alamat tujuan","Periode pelaksanaan magang","Tanggal surat"]', '["Kop surat resmi dan logo PNJ","Susunan paragraf dan kalimat penutup","Blok tanda tangan pejabat dan penanda sistem"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1),
(8, 'Surat Pengantar Magang — TMJ', 'SP-MAGANG-TMJ', 'pejabat', 'prodi', 4, 1, 'Surat pengantar resmi permohonan pelaksanaan Praktik Kerja Lapangan / Magang Industri Program Studi D4 Teknik Multimedia dan Jaringan.', '["Nama, NIM, dan program studi","Nama instansi/perusahaan dan alamat tujuan","Periode pelaksanaan magang","Tanggal surat"]', '["Kop surat resmi dan logo PNJ","Susunan paragraf dan kalimat penutup","Blok tanda tangan pejabat dan penanda sistem"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1),
(9, 'Surat Pengantar Magang — RKS', 'SP-MAGANG-RKS', 'pejabat', 'prodi', 5, 1, 'Surat pengantar resmi permohonan pelaksanaan Praktik Kerja Lapangan / Magang Industri Program Studi D4 Rekayasa Keamanan Siber.', '["Nama, NIM, dan program studi","Nama instansi/perusahaan dan alamat tujuan","Periode pelaksanaan magang","Tanggal surat"]', '["Kop surat resmi dan logo PNJ","Susunan paragraf dan kalimat penutup","Blok tanda tangan pejabat dan penanda sistem"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1),
(10, 'Surat Pengantar Magang — TKJ', 'SP-MAGANG-TKJ', 'pejabat', 'prodi', 6, 1, 'Surat pengantar resmi permohonan pelaksanaan Praktik Kerja Lapangan / Magang Industri Program Studi D1 Teknik Komputer dan Jaringan.', '["Nama, NIM, dan program studi","Nama instansi/perusahaan dan alamat tujuan","Periode pelaksanaan magang","Tanggal surat"]', '["Kop surat resmi dan logo PNJ","Susunan paragraf dan kalimat penutup","Blok tanda tangan pejabat dan penanda sistem"]', '["Times New Roman 12 • Kertas A4","Simpan dan unggah dalam format PDF maksimal 5 MB"]', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1)
ON CONFLICT (id) DO UPDATE SET 
    name = EXCLUDED.name, 
    category = EXCLUDED.category, 
    review_scope = EXCLUDED.review_scope,
    academic_unit_id = EXCLUDED.academic_unit_id,
    requires_letter_number = EXCLUDED.requires_letter_number,
    description = EXCLUDED.description,
    editable_rules = EXCLUDED.editable_rules,
    restricted_rules = EXCLUDED.restricted_rules,
    format_rules = EXCLUDED.format_rules,
    system_placeholders = EXCLUDED.system_placeholders;

-- Jenis sistem tersembunyi untuk pengajuan "Lainnya" berbasis usulan alur & pemeriksaan Staff TU
SELECT setval(pg_get_serial_sequence('document_types', 'id'), COALESCE((SELECT MAX(id) FROM document_types), 1), (SELECT MAX(id) IS NOT NULL FROM document_types));

INSERT INTO document_types (
    name, code, category, review_scope, academic_unit_id,
    requires_letter_number, description, system_placeholders, is_active
) VALUES (
    'Pengajuan Bebas Template (Lainnya)',
    'SYS-LAINNYA',
    'pejabat',
    'prodi',
    NULL,
    0,
    'Jenis sistem untuk pengajuan bebas template (Lainnya) melalui pemeriksaan Staff TU.',
    '["{{ttd_1}}"]',
    1
)
ON CONFLICT (code) DO UPDATE SET
    name = EXCLUDED.name,
    category = EXCLUDED.category,
    review_scope = EXCLUDED.review_scope,
    academic_unit_id = NULL,
    requires_letter_number = 0,
    description = EXCLUDED.description,
    system_placeholders = EXCLUDED.system_placeholders,
    is_active = 1;

-- ----------------------------------------------------------------------------
-- 8. Master Template Dokumen & Riwayat Versi Resmi
-- ----------------------------------------------------------------------------
DELETE FROM document_template_versions WHERE template_id IN (1, 2, 3, 4, 5, 6, 7, 8, 9, 10);
DELETE FROM document_templates WHERE id IN (1, 2, 3, 4, 5, 6, 7, 8, 9, 10);

INSERT INTO document_templates (id, document_type_id, academic_unit_id, name, description, file_path, preview_pdf_path, version, uploaded_by, is_active) VALUES
-- 5 Template Spesifik Program Studi (Surat Pengantar Magang 1:1 per Prodi)
(1, 2, 2, 'Surat Pengantar Magang - D4 Teknik Informatika', 'Surat pengantar resmi pelaksanaan Praktik Kerja Lapangan / Magang Industri untuk mahasiswa Program Studi D4 Teknik Informatika.', 'storage/templates/template_pengantar_magang_prodi_TI.docx', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 1, 2, 1),
(2, 7, 3, 'Surat Pengantar Magang - D4 Teknik Multimedia Digital', 'Surat pengantar resmi pelaksanaan Praktik Kerja Lapangan / Magang Industri untuk mahasiswa Program Studi D4 Teknik Multimedia Digital.', 'storage/templates/template_pengantar_magang_prodi_TMD.docx', 'storage/templates/template_pengantar_magang_prodi_TMD.pdf', 1, 2, 1),
(3, 8, 4, 'Surat Pengantar Magang - D4 Teknik Multimedia dan Jaringan', 'Surat pengantar resmi pelaksanaan Praktik Kerja Lapangan / Magang Industri untuk mahasiswa Program Studi D4 Teknik Multimedia dan Jaringan.', 'storage/templates/template_pengantar_magang_prodi_TMJ.docx', 'storage/templates/template_pengantar_magang_prodi_TMJ.pdf', 1, 2, 1),
(4, 9, 5, 'Surat Pengantar Magang - D4 Rekayasa Keamanan Siber', 'Surat pengantar resmi pelaksanaan Praktik Kerja Lapangan / Magang Industri untuk mahasiswa Program Studi D4 Rekayasa Keamanan Siber.', 'storage/templates/template_pengantar_magang_prodi_RKS.docx', 'storage/templates/template_pengantar_magang_prodi_RKS.pdf', 1, 2, 1),
(5, 10, 6, 'Surat Pengantar Magang - D1 Teknik Komputer dan Jaringan', 'Surat pengantar resmi pelaksanaan Praktik Kerja Lapangan / Magang Industri untuk mahasiswa Program Studi D1 Teknik Komputer dan Jaringan.', 'storage/templates/template_pengantar_magang_prodi_TKJ.docx', 'storage/templates/template_pengantar_magang_prodi_TKJ.pdf', 1, 2, 1),

-- 5 Template Bersama Tingkat Jurusan TIK (diunggah oleh Staff TU Jurusan JTIK user_id 1001)
(6, 1, 1, 'Surat Keterangan Mahasiswa Aktif JTIK', 'Bukti status mahasiswa aktif kuliah di Jurusan Teknik Informatika dan Komputer untuk keperluan beasiswa, tunjangan, atau instansi luar.', 'storage/templates/template_surat_aktif_jtik.docx', 'storage/templates/template_surat_aktif_jtik.pdf', 1, 1001, 1),
(7, 6, 1, 'Surat Rekomendasi Lomba JTIK', 'Surat rekomendasi dan delegasi resmi mahasiswa dari pimpinan Jurusan TIK untuk partisipasi kegiatan perlombaan atau kompetisi.', 'storage/templates/template_rekomendasi_lomba_jtik.docx', 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 1, 1001, 1),
(8, 3, 1, 'Surat Persetujuan MBKM JTIK', 'Surat persetujuan resmi keikutsertaan program Merdeka Belajar Kampus Merdeka (MBKM / MSIB) di lingkungan Jurusan TIK.', 'storage/templates/template_persetujuan_mbkm_jtik.docx', 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 1, 1001, 1),
(9, 4, 1, 'Persetujuan Pembimbing Tugas Akhir JTIK', 'Lembar pengesahan dan persetujuan naskah Tugas Akhir / Skripsi yang ditandatangani oleh dosen pembimbing.', 'storage/templates/template_persetujuan_ta_jtik.docx', 'storage/templates/template_persetujuan_ta_jtik.pdf', 1, 1001, 1),
(10, 5, 1, 'Surat Bebas Perpustakaan Mandiri', 'Dokumen pernyataan bebas pinjaman dan tanggungan perpustakaan mandiri oleh mahasiswa.', 'storage/templates/template_bebas_pustaka_mandiri.docx', 'storage/templates/template_bebas_pustaka_mandiri.pdf', 1, 1001, 1)
ON CONFLICT (id) DO UPDATE SET 
    document_type_id = EXCLUDED.document_type_id,
    academic_unit_id = EXCLUDED.academic_unit_id,
    name = EXCLUDED.name,
    description = EXCLUDED.description,
    file_path = EXCLUDED.file_path,
    preview_pdf_path = EXCLUDED.preview_pdf_path,
    version = EXCLUDED.version,
    uploaded_by = EXCLUDED.uploaded_by,
    is_active = EXCLUDED.is_active;

INSERT INTO document_template_versions (id, template_id, version_string, version_number, file_path, preview_pdf_path, file_name, file_size_kb, change_notes, system_placeholders, is_active, uploaded_by, created_at) VALUES
(1, 1, 'v1.0', 1, 'storage/templates/template_pengantar_magang_prodi_TI.docx', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'template_pengantar_magang_prodi_TI.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1, 2, '2026-11-24 08:00:00'),
(2, 2, 'v1.0', 1, 'storage/templates/template_pengantar_magang_prodi_TMD.docx', 'storage/templates/template_pengantar_magang_prodi_TMD.pdf', 'template_pengantar_magang_prodi_TMD.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1, 2, '2026-11-24 08:00:00'),
(3, 3, 'v1.0', 1, 'storage/templates/template_pengantar_magang_prodi_TMJ.docx', 'storage/templates/template_pengantar_magang_prodi_TMJ.pdf', 'template_pengantar_magang_prodi_TMJ.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1, 2, '2026-11-24 08:00:00'),
(4, 4, 'v1.0', 1, 'storage/templates/template_pengantar_magang_prodi_RKS.docx', 'storage/templates/template_pengantar_magang_prodi_RKS.pdf', 'template_pengantar_magang_prodi_RKS.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1, 2, '2026-11-24 08:00:00'),
(5, 5, 'v1.0', 1, 'storage/templates/template_pengantar_magang_prodi_TKJ.docx', 'storage/templates/template_pengantar_magang_prodi_TKJ.pdf', 'template_pengantar_magang_prodi_TKJ.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{nomor_surat}}","{{ttd_1}}","{{ttd_2}}","{{qr_verifikasi}}"]', 1, 2, '2026-11-24 08:00:00'),
(6, 6, 'v1.0', 1, 'storage/templates/template_surat_aktif_jtik.docx', 'storage/templates/template_surat_aktif_jtik.pdf', 'template_surat_aktif_jtik.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{nomor_surat}}","{{ttd_1}}","{{qr_verifikasi}}"]', 1, 1001, '2026-11-24 08:00:00'),
(7, 7, 'v1.0', 1, 'storage/templates/template_rekomendasi_lomba_jtik.docx', 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 'template_rekomendasi_lomba_jtik.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{nomor_surat}}","{{ttd_1}}","{{qr_verifikasi}}"]', 1, 1001, '2026-11-24 08:00:00'),
(8, 8, 'v1.0', 1, 'storage/templates/template_persetujuan_mbkm_jtik.docx', 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 'template_persetujuan_mbkm_jtik.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{nomor_surat}}","{{ttd_1}}","{{qr_verifikasi}}"]', 1, 1001, '2026-11-24 08:00:00'),
(9, 9, 'v1.0', 1, 'storage/templates/template_persetujuan_ta_jtik.docx', 'storage/templates/template_persetujuan_ta_jtik.pdf', 'template_persetujuan_ta_jtik.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{ttd}}","{{qr_verifikasi}}"]', 1, 1001, '2026-11-24 08:00:00'),
(10, 10, 'v1.0', 1, 'storage/templates/template_bebas_pustaka_mandiri.docx', 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'template_bebas_pustaka_mandiri.docx', 2, 'Versi rilis perdana template resmi PNJ', '["{{ttd}}","{{qr_verifikasi}}"]', 1, 1001, '2026-11-24 08:00:00')
ON CONFLICT (id) DO UPDATE SET 
    template_id = EXCLUDED.template_id,
    version_string = EXCLUDED.version_string,
    version_number = EXCLUDED.version_number,
    file_path = EXCLUDED.file_path,
    preview_pdf_path = EXCLUDED.preview_pdf_path,
    file_name = EXCLUDED.file_name,
    file_size_kb = EXCLUDED.file_size_kb,
    change_notes = EXCLUDED.change_notes,
    system_placeholders = EXCLUDED.system_placeholders,
    uploaded_by = EXCLUDED.uploaded_by,
    is_active = EXCLUDED.is_active;

-- ----------------------------------------------------------------------------
-- 9. Master Rute Persetujuan Default (Blueprint Workflow)
-- Assigned users: user 3 (Bambang Warsuta - Kaprodi), user 4 (Dr. Hata Maulana - Kajur)
-- ----------------------------------------------------------------------------
DELETE FROM approval_routes WHERE document_type_id IN (1, 2, 3, 4, 5, 6, 7, 8, 9, 10);

INSERT INTO approval_routes (id, document_type_id, step_order, role_type, role_label, action_type, signature_marker, assigned_user_id) VALUES
-- SP-MAGANG-TI (type 2): Staff TU (verify) -> Kaprodi TI (sign, user 3) -> Kajur JTIK (sign, user 4)
(1, 2, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
(2, 2, 2, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 3),
(3, 2, 3, 'penandatangan', 'Kajur', 'sign', '{{ttd_2}}', 4),

-- SK-AKTIF (type 1): Staff TU (verify) -> Kajur (sign, user 4)
(4, 1, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
(5, 1, 2, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 4),

-- ACC-MBKM (type 3): Staff TU (verify) -> Kaprodi (sign, user 3)
(6, 3, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
(7, 3, 2, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 3),

-- ACC-TA (type 4): Dosen (sign, dinamis, jalur tunggal {{ttd}})
(8, 4, 1, 'penandatangan', 'Dosen', 'sign', '{{ttd}}', NULL),

-- REC-LOMBA (type 6): Staff TU (verify) -> Kajur (sign, user 4)
(9, 6, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
(10, 6, 2, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 4),

-- SP-MAGANG-TMD (type 7): Staff TU (verify) -> Kaprodi TMD (sign, user 2003) -> Kajur JTIK (sign, user 4)
(11, 7, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
(12, 7, 2, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 2003),
(13, 7, 3, 'penandatangan', 'Kajur', 'sign', '{{ttd_2}}', 4),

-- SP-MAGANG-TMJ (type 8): Staff TU (verify) -> Kaprodi TMJ (sign, user 2004) -> Kajur JTIK (sign, user 4)
(14, 8, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
(15, 8, 2, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 2004),
(16, 8, 3, 'penandatangan', 'Kajur', 'sign', '{{ttd_2}}', 4),

-- SP-MAGANG-RKS (type 9): Staff TU (verify) -> Kaprodi RKS (sign, user 2005) -> Kajur JTIK (sign, user 4)
(17, 9, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
(18, 9, 2, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 2005),
(19, 9, 3, 'penandatangan', 'Kajur', 'sign', '{{ttd_2}}', 4),

-- SP-MAGANG-TKJ (type 10): Staff TU (verify) -> Kaprodi TKJ (sign, user 2006) -> Kajur JTIK (sign, user 4)
(20, 10, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
(21, 10, 2, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 2006),
(22, 10, 3, 'penandatangan', 'Kajur', 'sign', '{{ttd_2}}', 4)
ON CONFLICT (id) DO UPDATE SET 
    role_type = EXCLUDED.role_type,
    role_label = EXCLUDED.role_label, 
    action_type = EXCLUDED.action_type,
    signature_marker = EXCLUDED.signature_marker,
    assigned_user_id = EXCLUDED.assigned_user_id;

-- ----------------------------------------------------------------------------
-- 10. Dokumen Transaksi Utama (17 Dokumen Preserved dari seeds.sql)
-- ----------------------------------------------------------------------------
INSERT INTO documents (
    id, submission_code, title, subject, document_type_id,
    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
    route_type, status, current_step, is_route_customized, file_path, letter_number, rejection_reason, notes, created_at, updated_at
) VALUES
-- 1. Sedang Diperiksa TU
(1, 'PGJ-2026-0142', 'Surat Pengantar Magang', 'Permohonan magang di PT Nusantara Digital', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Surat dibutuhkan sebelum 5 November', '2026-10-20 09:30:00', '2026-10-20 09:30:00'),

-- 2. Menunggu TTD Kajur
(2, 'PGJ-2026-0153', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa Bank Indonesia', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Untuk lampiran pendaftaran beasiswa semester genap', '2026-10-22 14:15:00', '2026-10-22 14:15:00'),

-- 3. Ditolak Permanen (dari Dosen)
(3, 'PGJ-2026-0117', 'Surat Pengantar Magang', 'Permohonan magang di PT Solusi Cloud', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'rejected', 2, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, 'Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara.', 'Format mohon disesuaikan dengan ketentuan terbaru', '2026-10-20 10:00:00', '2026-10-27 15:30:00'),

-- 4. Ditolak Permanen (dari TU/Pejabat)
(4, 'PGJ-2026-0098', 'Surat Keterangan Mahasiswa Aktif', 'Pengajuan kartu mahasiswa internasional', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'rejected', 1, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, 'Berkas yang diunggah berupa foto dan sulit dibaca. Unggah ulang dalam format PDF yang jelas sesuai template.', 'Diperlukan untuk program exchange', '2026-10-22 08:30:00', '2026-10-22 11:20:00'),

-- 5. Ditolak Permanen
(5, 'PGJ-2026-0084', 'Surat Persetujuan MBKM', 'Persetujuan magang riset laboratorium', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'rejected', 2, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, 'Nama mitra kegiatan belum tercantum lengkap pada bagian perihal.', 'Riset semester ganjil', '2026-10-21 13:00:00', '2026-10-25 16:40:00'),

-- 6. Diperiksa TU
(6, 'PGJ-2026-0232', 'Surat Rekomendasi Lomba', 'Delegasi Lomba Gemastik 2026 Bidang UX Design', 6,
 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0,
 'storage/templates/template_rekomendasi_lomba_jtik.pdf', NULL, NULL, 'Surat delegasi tim kampus', '2026-10-27 16:45:00', '2026-10-27 16:45:00'),

-- 7. Sedang di Meja Kaprodi (in_verification)
(7, 'PGJ-2026-0188', 'Surat Persetujuan MBKM', 'Persetujuan studi independen AI & Cloud', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Program MSIB Batch 7', '2026-10-21 11:00:00', '2026-10-21 11:00:00'),

-- 8. Selesai & Disahkan
(8, 'PGJ-2026-0112', 'Surat Pengantar Magang', 'Permohonan magang di PT Telkom Indonesia', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'PNJ/TI/2026/0142', NULL, 'Sudah selesai diverifikasi', '2026-10-18 09:00:00', '2026-10-22 16:30:00'),

-- 9. Selesai & Disahkan
(9, 'PGJ-2026-0095', 'Surat Keterangan Mahasiswa Aktif', 'Keperluan pembuatan paspor magang luar negeri', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', 'PNJ/TI/2026/0128', NULL, 'Telah disetujui Kaprodi dan Kajur', '2026-10-15 10:15:00', '2026-10-19 14:00:00'),

-- 10. Selesai & Disahkan
(10, 'PGJ-2026-0081', 'Surat Persetujuan MBKM', 'Persetujuan pertukaran mahasiswa merdeka', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 'PNJ/TI/2026/0115', NULL, 'Disetujui penuh', '2026-10-12 11:30:00', '2026-10-16 15:45:00'),

-- 11. Ditandatangani Sendiri (Mandiri)
(11, 'MND-2026-0041', 'Surat Bebas Perpustakaan Mandiri', 'Pernyataan bebas pinjaman perpustakaan mahasiswa', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'MND-2026-0041', NULL, 'Tanda tangan mandiri', '2026-10-20 14:10:00', '2026-10-20 14:15:00'),

-- 12. Ditandatangani Sendiri (Mandiri)
(12, 'MND-2026-0038', 'Surat Bebas Perpustakaan Mandiri', 'Pernyataan bebas tanggungan perpustakaan', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'MND-2026-0038', NULL, 'Bebas pustaka mandiri', '2026-10-22 16:20:00', '2026-10-22 16:25:00'),

-- 13. Ditandatangani Sendiri (Mandiri)
(13, 'MND-2026-0035', 'Surat Bebas Perpustakaan Mandiri', 'Pernyataan bebas tanggungan pustaka semester akhir', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'MND-2026-0035', NULL, 'Bebas pustaka mandiri', '2026-10-21 10:05:00', '2026-10-21 10:10:00'),

-- 14. Arsip Persetujuan MBKM
(14, 'PGJ-2026-0117-MBKM', 'Surat Persetujuan MBKM', 'Persetujuan MBKM kampus mitra', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 'PNJ/TI/2026/0117', NULL, 'Arsip', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 15. Arsip Tanda Tangan Mandiri
(15, 'MND-2026-0099', 'Surat Bebas Perpustakaan Mandiri', 'Pernyataan bebas tanggungan perpustakaan', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'PNJ/TI/2026/0099', NULL, 'Arsip mandiri', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 16. Surat Rekomendasi Dosen (Jalur Langsung Dosen)
(16, 'PNJ-TI-2026-0118-DOSEN', 'Surat Rekomendasi Dosen', 'Rekomendasi dosen pembimbing akademik', 4,
 1, 'mahasiswa', 1, 2, 'langsung_dosen', 'signed', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', 'PNJ/TI/2026/0118', NULL, 'Dosen wali', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 17. Surat Keterangan Aktif Kuliah (Resmi Selesai)
(17, 'PGJ-2026-0101', 'Surat Keterangan Aktif Kuliah (Resmi)', 'Permohonan tunjangan keluarga PNS', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', '042/PL27.15/KM/2026', NULL, 'Resmi diterbitkan', '2026-10-15 08:00:00', '2026-10-16 14:30:00'),

-- ----------------------------------------------------------------------------
-- Dokumen Transaksi Sampel Lintas Jurusan (Non-TIK)
-- ----------------------------------------------------------------------------
-- 18. Sedang Diperiksa TU Prodi D3 Teknik Mesin (checking_staff, memakai SYS-LAINNYA lintas unit)
(101, 'PGJ-2026-0301', 'Surat Pengantar Magang', 'Permohonan magang di PT Astra Honda Motor', 11,
 4201, 'mahasiswa', 4201, 201, 'pejabat', 'checking_staff', 1, 0,
 'storage/templates/template_pengantar_magang.pdf', NULL, NULL, 'Dibutuhkan segera untuk kelengkapan administrasi industri permesinan', '2026-11-20 08:30:00', '2026-11-20 08:30:00'),

-- 19. Sedang di Meja Kaprodi Mesin (in_verification)
(102, 'PGJ-2026-0302', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa PT United Tractors', 1,
 5201, 'mahasiswa', 5201, 201, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_surat_aktif.pdf', NULL, NULL, 'Lampiran persyaratan beasiswa semester genap', '2026-11-19 10:15:00', '2026-11-20 09:00:00'),

-- 20. Menunggu TTD Kajur Elektro (waiting_signature)
(103, 'PGJ-2026-0303', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan pembuatan visa lomba robotika internasional', 1,
 4212, 'mahasiswa', 4212, 212, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif.pdf', NULL, NULL, 'Surat pengantar visa untuk kontes robot di Jepang', '2026-11-18 11:20:00', '2026-11-21 13:45:00'),

-- 21. Selesai & Disahkan Resmi di Jurusan Akuntansi (signed)
(104, 'PGJ-2026-0304', 'Surat Pengantar Magang', 'Permohonan magang di Kantor Akuntan Publik', 2,
 4218, 'mahasiswa', 4218, 218, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_pengantar_magang.pdf', '015/PL27.14/PK/2026', NULL, 'Pengajuan magang audit KAP semester 5', '2026-11-15 09:00:00', '2026-11-18 16:30:00'),

-- ----------------------------------------------------------------------------
-- Dokumen Transaksi Sampel Tanda Tangan Massal (Kajur JTIK - User 4)
-- Bersama Dokumen 2 (PGJ-2026-0153), membentuk 4 dokumen SK-AKTIF siap TTD massal
-- ----------------------------------------------------------------------------
-- 22. Menunggu TTD Kajur JTIK (Ahmad Fauzi)
(105, 'PGJ-2026-0305', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa unggulan Kemendikbudristek', 1,
 101, 'mahasiswa', 101, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Lampiran seleksi administrasi beasiswa', '2026-10-23 09:10:00', '2026-10-24 10:00:00'),

-- 23. Menunggu TTD Kajur JTIK (Dewi Lestari)
(106, 'PGJ-2026-0306', 'Surat Keterangan Mahasiswa Aktif', 'Keperluan klaim tunjangan anak BPJS/orang tua', 1,
 102, 'mahasiswa', 102, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Diminta bagian HRD instansi orang tua', '2026-10-24 10:20:00', '2026-10-25 11:15:00'),

-- 24. Menunggu TTD Kajur JTIK (Rizki Pratama)
(107, 'PGJ-2026-0307', 'Surat Keterangan Mahasiswa Aktif', 'Persyaratan pendaftaran magang BUMN FHCI', 1,
 103, 'mahasiswa', 103, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Dibutuhkan untuk verifikasi status mahasiswa aktif', '2026-10-25 13:45:00', '2026-10-26 09:30:00')
ON CONFLICT (id) DO UPDATE SET 
    submission_code = EXCLUDED.submission_code,
    document_type_id = EXCLUDED.document_type_id,
    status = EXCLUDED.status, 
    letter_number = EXCLUDED.letter_number;

-- ----------------------------------------------------------------------------
-- 11. Versi Berkas Dokumen (Histori File)
-- ----------------------------------------------------------------------------
INSERT INTO document_versions (id, document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at) VALUES
(1, 1, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 1, 'Draf pengajuan awal', 0, '2026-10-20 09:30:00'),
(2, 2, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 115200, 1, 'Draf pengajuan awal beasiswa', 0, '2026-10-22 14:15:00'),
(3, 3, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 120000, 1, 'Pengajuan magang awal', 0, '2026-10-20 10:00:00'),
(4, 3, 2, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 128000, 1, 'Revisi tanggal pelaksanaan dan instansi mitra', 0, '2026-10-27 15:30:00'),
(5, 4, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 98000, 1, 'Draf surat mahasiswa aktif', 0, '2026-10-22 08:30:00'),
(6, 5, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 134000, 1, 'Pengajuan draf MBKM', 0, '2026-10-21 13:00:00'),
(7, 6, 1, 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 110000, 1, 'Draf delegasi lomba Gemastik', 0, '2026-10-27 16:45:00'),
(8, 7, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 142000, 1, 'Draf MSIB Batch 7', 0, '2026-10-21 11:00:00'),
(9, 8, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 130000, 1, 'Pengantar Telkom Indonesia', 1, '2026-10-18 09:00:00'),
(10, 9, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 125000, 1, 'Keterangan aktif paspor magang', 1, '2026-10-15 10:15:00'),
(11, 10, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 138000, 1, 'Persetujuan PMM', 1, '2026-10-12 11:30:00'),
(12, 11, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 105000, 1, 'Surat bebas pustaka mandiri', 1, '2026-10-20 14:10:00'),
(13, 12, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 108000, 1, 'Surat bebas pustaka mandiri', 1, '2026-10-22 16:20:00'),
(14, 13, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 95000, 1, 'Surat bebas pustaka mandiri', 1, '2026-10-21 10:05:00'),
(15, 14, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 140000, 1, 'Arsip MBKM kampus mitra', 1, '2026-10-12 08:30:00'),
(16, 15, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 90000, 1, 'Pernyataan bebas tanggungan', 1, '2026-10-12 08:30:00'),
(17, 16, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 112000, 1, 'Rekomendasi dosen wali', 1, '2026-10-12 08:30:00'),
(18, 17, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 126000, 1, 'Surat aktif tunjangan resmi PNS', 1, '2026-10-15 08:00:00'),
-- Versi Dokumen Sampel Multi-Jurusan
(101, 101, 1, 'storage/templates/template_pengantar_magang.pdf', 125000, 4201, 'Draf pengajuan magang industri manufaktur', 0, '2026-11-20 08:30:00'),
(102, 102, 1, 'storage/templates/template_surat_aktif.pdf', 118000, 5201, 'Draf surat aktif kuliah untuk beasiswa', 0, '2026-11-19 10:15:00'),
(103, 103, 1, 'storage/templates/template_surat_aktif.pdf', 132000, 4212, 'Draf surat aktif visa kontes robot', 0, '2026-11-18 11:20:00'),
(104, 104, 1, 'storage/templates/template_pengantar_magang.pdf', 140000, 4218, 'Draf pengajuan magang audit KAP', 1, '2026-11-15 09:00:00'),
-- Versi Dokumen Sampel Tanda Tangan Massal (Kajur JTIK)
(105, 105, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 116400, 101, 'Draf surat aktif kuliah beasiswa unggulan', 0, '2026-10-23 09:10:00'),
(106, 106, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 114800, 102, 'Draf surat aktif kuliah tunjangan orang tua', 0, '2026-10-24 10:20:00'),
(107, 107, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 117200, 103, 'Draf surat aktif kuliah magang BUMN', 0, '2026-10-25 13:45:00')
ON CONFLICT (id) DO UPDATE SET file_path = EXCLUDED.file_path;

-- ----------------------------------------------------------------------------
-- 12. Tahapan Persetujuan Dokumen (Instansiasi Alur Konkret)
-- Approver: user 3 (Kaprodi), user 4 (Kajur), user 5 (Dosen)
-- ----------------------------------------------------------------------------
INSERT INTO document_approval_steps (id, document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, rejection_reason, decision_note, action_at) VALUES
-- Dokumen 1 (PGJ-2026-0142: Sedang Diperiksa TU)
(13, 1, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'pending', NULL, NULL, NULL),
(1, 1, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),
(2, 1, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_2}}', 'pending', NULL, NULL, NULL),

-- Dokumen 2 (PGJ-2026-0153: Menunggu TTD Kajur)
(14, 2, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap, diteruskan ke Kaprodi', '2026-10-22 15:00:00'),
(3, 2, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Dokumen lengkap dan memenuhi syarat beasiswa', '2026-10-23 09:00:00'),
(4, 2, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 3 (PGJ-2026-0117: Perlu Revisi dari Kaprodi)
(15, 3, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi', '2026-10-20 11:00:00'),
(16, 3, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'rejected', 'Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara. Mohon sesuaikan lalu unggah ulang.', NULL, '2026-10-27 15:30:00'),
(17, 3, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 4 (PGJ-2026-0098: Ditolak di Staff TU)
(18, 4, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'rejected', 'Berkas yang diunggah berupa foto dan sulit dibaca. Unggah ulang dalam format PDF yang jelas sesuai template.', NULL, '2026-10-22 11:20:00'),
(19, 4, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending', NULL, NULL, NULL),
(20, 4, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 5 (PGJ-2026-0084: Perlu Revisi dari Kaprodi)
(21, 5, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi', '2026-10-21 14:00:00'),
(22, 5, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'rejected', 'Nama mitra kegiatan belum tercantum lengkap pada bagian perihal.', NULL, '2026-10-25 16:40:00'),
(23, 5, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 6 (PGJ-2026-0232: Diperiksa TU - Rute Default REC-LOMBA: Staff TU -> Kajur, tanpa Kaprodi)
(5, 6, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'pending', NULL, NULL, NULL),
(6, 6, 1, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 7 (PGJ-2026-0188: Sedang di Meja Kaprodi)
(24, 7, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi', '2026-10-21 12:00:00'),
(7, 7, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending', NULL, NULL, NULL),
(8, 7, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 8 (PGJ-2026-0112: Selesai & Disahkan)
(25, 8, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-18 10:00:00'),
(26, 8, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui Kaprodi', '2026-10-19 11:00:00'),
(27, 8, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Disahkan Kajur', '2026-10-22 16:30:00'),

-- Dokumen 9 (PGJ-2026-0095: Selesai & Disahkan)
(28, 9, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-15 11:00:00'),
(29, 9, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui Kaprodi', '2026-10-16 10:00:00'),
(30, 9, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Disahkan Kajur', '2026-10-19 14:00:00'),

-- Dokumen 10 (PGJ-2026-0081: Selesai & Disahkan)
(31, 10, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-12 12:00:00'),
(32, 10, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui Kaprodi', '2026-10-13 09:00:00'),
(33, 10, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Disahkan Kajur', '2026-10-16 15:45:00'),

-- Dokumen 14 (PGJ-2026-0117-MBKM: Selesai & Disahkan)
(34, 14, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-12 09:30:00'),
(9, 14, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'ACC Prodi', '2026-10-15 10:05:00'),
(10, 14, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Disahkan', '2026-10-15 14:00:00'),

-- Dokumen 16 (PNJ-TI-2026-0118-DOSEN: Jalur Langsung Dosen)
(35, 16, 1, 5, 'penandatangan', 'Dosen', 'sign', '{{ttd}}', 'approved', NULL, 'Disetujui dosen pembimbing akademik', '2026-10-12 14:00:00'),

-- Dokumen 17 (PGJ-2026-0101: Selesai & Disahkan)
(36, 17, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-15 09:00:00'),
(11, 17, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui', '2026-10-15 11:00:00'),
(12, 17, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Ditandatangani secara digital', '2026-10-16 09:15:00'),

-- Dokumen 101 (PGJ-2026-0301: Sedang Diperiksa TU Prodi D3 Teknik Mesin)
(109, 101, 0, NULL, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'pending', NULL, NULL, NULL),
(101, 101, 1, 2201, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),
(102, 101, 2, 2101, 'penandatangan', 'Kajur', 'sign', '{{ttd_2}}', 'pending', NULL, NULL, NULL),

-- Dokumen 102 (PGJ-2026-0302: Sedang di Meja Kaprodi Mesin)
(110, 102, 0, 1201, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi Mesin', '2026-11-19 11:00:00'),
(103, 102, 1, 2201, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending', NULL, NULL, NULL),
(104, 102, 2, 2101, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 103 (PGJ-2026-0303: Menunggu TTD Kajur Elektro)
(111, 103, 0, 1212, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi Elektro', '2026-11-18 12:00:00'),
(105, 103, 1, 2212, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Berkas lengkap dan rekomendasi lomba valid', '2026-11-21 13:45:00'),
(106, 103, 2, 2103, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 104 (PGJ-2026-0304: Selesai Disahkan Kajur Akuntansi)
(112, 104, 0, 1218, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-11-15 10:00:00'),
(107, 104, 1, 2218, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui untuk penempatan magang KAP', '2026-11-17 10:15:00'),
(108, 104, 2, 2104, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Ditandatangani secara digital oleh Kajur Akuntansi', '2026-11-18 16:30:00'),

-- Dokumen 105 (PGJ-2026-0305: Menunggu TTD Kajur JTIK - Sampel TTD Massal)
(113, 105, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap, diteruskan ke Kaprodi', '2026-10-23 10:00:00'),
(114, 105, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Status mahasiswa aktif terverifikasi', '2026-10-24 10:00:00'),
(115, 105, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 106 (PGJ-2026-0306: Menunggu TTD Kajur JTIK - Sampel TTD Massal)
(116, 106, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap, diteruskan ke Kaprodi', '2026-10-24 11:00:00'),
(117, 106, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui untuk keperluan tunjangan keluarga', '2026-10-25 11:15:00'),
(118, 106, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 107 (PGJ-2026-0307: Menunggu TTD Kajur JTIK - Sampel TTD Massal)
(119, 107, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap, diteruskan ke Kaprodi', '2026-10-25 14:30:00'),
(120, 107, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui untuk pendaftaran magang BUMN', '2026-10-26 09:30:00'),
(121, 107, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL)
ON CONFLICT (id) DO UPDATE SET
    step_order = EXCLUDED.step_order,
    approver_user_id = EXCLUDED.approver_user_id,
    role_type = EXCLUDED.role_type,
    role_label = EXCLUDED.role_label,
    action_type = EXCLUDED.action_type,
    signature_marker = EXCLUDED.signature_marker,
    status = EXCLUDED.status,
    rejection_reason = EXCLUDED.rejection_reason,
    decision_note = EXCLUDED.decision_note,
    action_at = EXCLUDED.action_at;

-- ----------------------------------------------------------------------------
-- 13. Bukti Riwayat Tanda Tangan Digital & Mandiri
-- ----------------------------------------------------------------------------
INSERT INTO signatures (id, document_id, user_id, document_approval_step_id, signature_type, signature_hash, signed_at, ip_address, user_agent) VALUES
(1, 14, 5, 10, 'digital', '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08', '2026-10-15 10:05:00', '192.168.1.101', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(2, 15, 1, NULL, 'self_sign', '5e884898da28047151d0e56f8dc6292773603d0d6aabbdd62a11ef721d1542d8', '2026-10-10 10:15:00', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(3, 16, 5, NULL, 'digital', '4b227777d4dd1fc61c6f884f48641d02b4d121d3fd328cb08b5531fcacdabf8a', '2026-10-15 10:05:00', '192.168.1.101', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(4, 17, 4, 12, 'digital', 'ef2d127de37b942baad06145e54b0c619a1f22327b2ebbcfbec78f5564afe39d', '2026-10-16 14:30:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
-- Dokumen Legacy 8, 9, 10 (Tiket 00 Integritas Buku Besar Arsip)
(5, 8, 4, NULL, 'digital', 'a1b2c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef0', '2026-10-22 16:30:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(6, 9, 4, NULL, 'digital', 'b2c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef01', '2026-10-19 14:00:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(7, 10, 4, NULL, 'digital', 'c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef012', '2026-10-16 15:45:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
-- Bukti Tanda Tangan Sampel Akuntansi
(101, 104, 2104, 108, 'digital', '6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c3d4e5f6a7b', '2026-11-18 16:30:00', '192.168.1.120', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
ON CONFLICT (id) DO UPDATE SET signature_type = EXCLUDED.signature_type;

-- ----------------------------------------------------------------------------
-- 14. Alokasi Nomor Surat Resmi Instansi
-- ----------------------------------------------------------------------------
INSERT INTO letter_numbers (id, document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at) VALUES
(1, 8, 2, 'PNJ/TI/2026/0142', 142, 2026, 4, '2026-10-22 16:30:00'),
(2, 9, 2, 'PNJ/TI/2026/0128', 128, 2026, 4, '2026-10-19 14:00:00'),
(3, 10, 2, 'PNJ/TI/2026/0115', 115, 2026, 4, '2026-10-16 15:45:00'),
(4, 14, 2, 'PNJ/TI/2026/0117', 117, 2026, 4, '2026-10-12 14:00:00'),
(5, 16, 2, 'PNJ/TI/2026/0118', 118, 2026, 5, '2026-10-12 14:00:00'),
(6, 17, 2, '042/PL27.15/KM/2026', 42, 2026, 4, '2026-10-16 14:30:00'),
-- Alokasi Nomor Surat Resmi Jurusan Akuntansi
(101, 104, 104, '015/PL27.14/PK/2026', 15, 2026, 2104, '2026-11-18 16:30:00')
ON CONFLICT (id) DO UPDATE SET letter_number = EXCLUDED.letter_number;

-- ----------------------------------------------------------------------------
-- 15. Tiket Permintaan Dosen (Preserved dari permintaan_dosen_setup.sql & 6 Skenario Realistis)
-- Skenario 1 (baru): Surat Permohonan Kunjungan Industri (Dr. Rina, ID 7)
-- Skenario 2 (baru - Lainnya): Surat Rekomendasi Hibah Lomba Inovasi (Ir. Hendra, ID 6, Kaprodi)
-- Skenario 3 (diproses): Surat Permohonan Narasumber Kuliah Tamu (Agus, ID 9, Assigned Staff 2)
-- Skenario 4 (ditolak): Surat Pengantar Observasi Riset (Maya, ID 10, Ditolak Staff TU)
-- Skenario 5 (selesai): Surat Tugas Pengabdian Masyarakat (Ratna, ID 8, Kirim Langsung & Bulan Berjalan)
-- Skenario 6 (dibatalkan): Surat Izin Studi Banding (Dr. Rina, ID 7, Alasan Dosen Batalkan)
-- ----------------------------------------------------------------------------
INSERT INTO permintaan_dosen (
    id, request_code, title, document_type_id, document_type_category, 
    requester_id, assigned_staff_id, target_recipient, purpose, needed_by, directed_to, requester_note, 
    status, sent_file_path, sent_file_name, sent_file_size, sent_at, sent_note, is_sent_without_official, related_document_id, cancel_reason, created_at, updated_at
) VALUES
(1, 'PMT-2026-0834', 'Surat Permohonan Kunjungan Industri', 2, 'Kegiatan',
 7, 2, 'PT Nusantara Digital, Jakarta',
 'Kunjungan industri mahasiswa semester 5 ke kantor pusat PT Nusantara Digital',
 '2026-11-25', 'Admin Prodi Teknik Informatika',
 'Mohon surat dibuat atas nama jurusan. Daftar peserta menyusul setelah konfirmasi dari perusahaan.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-05 08:40:00', '2026-11-05 08:40:00'),

(2, 'PMT-2026-0833', 'Surat Rekomendasi Hibah Lomba Inovasi', 6, 'Lainnya',
 6, NULL, 'Tim Hibah Inovasi Mahasiswa Kemendikbudristek',
 'Rekomendasi tim mahasiswa bimbingan lomba inovasi teknologi nasional dalam hibah pendanaan PKM',
 '2026-11-28', 'Admin Prodi Teknik Informatika',
 'Mohon surat rekomendasi ditandatangani oleh Kaprodi untuk keperluan submit berkas hibah.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-06 09:15:00', '2026-11-06 09:15:00'),

(3, 'PMT-2026-0831', 'Surat Tugas Pengabdian Masyarakat', 2, 'Pengabdian',
 8, 2, 'Desa Cibeureum, Kabupaten Bogor',
 'Kegiatan pengabdian kepada masyarakat skema kemitraan desa binaan vokasi 2026',
 '2026-11-12', 'Admin Prodi Teknik Informatika',
 'Tolong diprioritaskan karena keberangkatan tim awal pekan depan.',
 'selesai', 'uploads/permintaan_dosen/selesai/Surat_Tugas_Pengabdian_Masyarakat_Final.pdf', 'Surat_Tugas_Pengabdian_Masyarakat_Final.pdf', 214580, (CURRENT_TIMESTAMP - INTERVAL '2 DAY'), 'Surat tugas telah selesai diproses oleh Staff TU dan diserahkan langsung ke dosen pemohon tanpa tanda tangan basah pejabat.', 1, NULL, NULL, (CURRENT_TIMESTAMP - INTERVAL '7 DAY'), (CURRENT_TIMESTAMP - INTERVAL '2 DAY')),

(4, 'PMT-2026-0830', 'Surat Permohonan Narasumber Kuliah Tamu', 1, 'Kegiatan',
 9, 2, 'Bapak/Ibu Pakar AI dari PT Artifisial Intelijen Indonesia',
 'Mengundang narasumber ahli AI untuk kuliah tamu program studi Teknik Informatika',
 '2026-11-22', 'Admin Prodi Teknik Informatika',
 'Sudah berkoordinasi dengan narasumber mengenai jadwal perkuliahan tamu.',
 'diproses', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-02 10:30:00', '2026-11-07 09:00:00'),

(5, 'PMT-2026-0828', 'Surat Pengantar Observasi Riset', 2, 'Penelitian',
 10, 2, 'PT Telkom Indonesia Regional Jawa Barat',
 'Observasi dan pengumpulan data untuk penelitian dosen tentang implementasi AI di BUMN',
 '2026-11-20', 'Admin Prodi Teknik Informatika',
 'Membutuhkan surat resmi bermaterai untuk lampiran proposal penelitian.',
 'ditolak', NULL, NULL, NULL, NULL, NULL, 0, NULL, 'Mohon lengkapi lampiran proposal revisi dan rincian jadwal observasi lapangan sesuai format jurusan.', '2026-10-31 11:00:00', '2026-11-06 14:30:00'),

(6, 'PMT-2026-0820', 'Surat Izin Studi Banding', 2, 'Kegiatan',
 7, NULL, 'Politeknik Elektronika Negeri Surabaya',
 'Studi banding kurikulum vokasi program studi D4 Teknik Informatika',
 '2026-11-30', 'Admin Prodi Teknik Informatika',
 'Rencana studi banding laboratorium bersama dosen prodi.',
 'dibatalkan', NULL, NULL, NULL, NULL, NULL, 0, NULL, 'Dibatalkan oleh dosen pemohon: Agenda studi banding ditunda ke semester depan karena bentrok dengan jadwal akreditasi program studi.', '2026-10-25 09:00:00', '2026-10-26 14:00:00'),

-- Skenario 7 (diproses - Teknik Mesin): Surat Tugas Kunjungan Industri Pabrik Manufaktur (Ir. Tri Mulyono, ID 2601)
(7, 'PMT-2026-0901', 'Surat Tugas Kunjungan Industri Pabrik Manufaktur', 2, 'Kegiatan',
 2601, 1101, 'PT Astra Otoparts Tbk, Cikarang',
 'Pendampingan kunjungan industri mahasiswa D3 Teknik Mesin ke lini produksi manufaktur',
 '2026-12-01', 'Admin Jurusan Teknik Mesin',
 'Mohon diterbitkan surat tugas resmi pendampingan industri atas nama Jurusan Teknik Mesin.',
 'diproses', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-21 08:30:00', '2026-11-22 10:15:00'),

-- Skenario 8 (baru - Akuntansi): Surat Pengantar Observasi Audit Lapangan (Sri Wahyuni, ID 2604)
(8, 'PMT-2026-0902', 'Surat Pengantar Observasi Audit Lapangan', 2, 'Penelitian',
 2604, NULL, 'KAP Tanubrata Sutanto Fahmi Bambang & Rekan (BDO Indonesia)',
 'Riset dan observasi tata kelola audit kepatuhan perpajakan',
 '2026-12-05', 'Admin Jurusan Akuntansi',
 'Surat pengantar riset ditujukan kepada pimpinan KAP untuk izin wawancara auditor senior.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-22 09:45:00', '2026-11-22 09:45:00')
ON CONFLICT (id) DO UPDATE SET 
    request_code = EXCLUDED.request_code,
    title = EXCLUDED.title,
    document_type_id = EXCLUDED.document_type_id,
    document_type_category = EXCLUDED.document_type_category,
    requester_id = EXCLUDED.requester_id,
    assigned_staff_id = EXCLUDED.assigned_staff_id,
    target_recipient = EXCLUDED.target_recipient,
    purpose = EXCLUDED.purpose,
    needed_by = EXCLUDED.needed_by,
    directed_to = EXCLUDED.directed_to,
    requester_note = EXCLUDED.requester_note,
    status = EXCLUDED.status,
    sent_file_path = EXCLUDED.sent_file_path,
    sent_file_name = EXCLUDED.sent_file_name,
    sent_file_size = EXCLUDED.sent_file_size,
    sent_at = EXCLUDED.sent_at,
    sent_note = EXCLUDED.sent_note,
    is_sent_without_official = EXCLUDED.is_sent_without_official,
    related_document_id = EXCLUDED.related_document_id,
    cancel_reason = EXCLUDED.cancel_reason,
    created_at = EXCLUDED.created_at,
    updated_at = EXCLUDED.updated_at;

-- ----------------------------------------------------------------------------
-- 16. Berkas Lampiran Permintaan Dosen (12 Lampiran Preserved & Realistis)
-- ----------------------------------------------------------------------------
INSERT INTO lampiran_permintaan_dosen (id, request_id, file_name, file_path, file_size, file_type, uploaded_at) VALUES
(1, 1, 'undangan_kunjungan.pdf', 'uploads/permintaan_dosen/undangan_kunjungan.pdf', 319488, 'pdf', '2026-11-05 08:40:00'),
(2, 1, 'rencana_kunjungan.xlsx', 'uploads/permintaan_dosen/rencana_kunjungan.xlsx', 28672, 'xlsx', '2026-11-05 08:40:00'),
(3, 2, 'proposal_hibah_inovasi.pdf', 'uploads/permintaan_dosen/proposal_hibah_inovasi.pdf', 524288, 'pdf', '2026-11-06 09:15:00'),
(4, 2, 'daftar_anggota_tim.xlsx', 'uploads/permintaan_dosen/daftar_anggota_tim.xlsx', 36864, 'xlsx', '2026-11-06 09:15:00'),
(5, 3, 'proposal_pengabdian.pdf', 'uploads/permintaan_dosen/proposal_pengabdian.pdf', 524288, 'pdf', '2026-11-03 14:00:00'),
(6, 3, 'daftar_tim_pengabdian.xlsx', 'uploads/permintaan_dosen/daftar_tim_pengabdian.xlsx', 32768, 'xlsx', '2026-11-03 14:00:00'),
(7, 4, 'profil_narasumber.pdf', 'uploads/permintaan_dosen/profil_narasumber.pdf', 314572, 'pdf', '2026-11-02 10:30:00'),
(8, 4, 'tor_kuliah_tamu.pdf', 'uploads/permintaan_dosen/tor_kuliah_tamu.pdf', 153600, 'pdf', '2026-11-02 10:30:00'),
(9, 5, 'proposal_penelitian.pdf', 'uploads/permintaan_dosen/proposal_penelitian.pdf', 629145, 'pdf', '2026-10-31 11:00:00'),
(10, 5, 'kuesioner_riset.pdf', 'uploads/permintaan_dosen/kuesioner_riset.pdf', 81920, 'pdf', '2026-10-31 11:00:00'),
(11, 6, 'kerangka_acuan_studi_banding.pdf', 'uploads/permintaan_dosen/kerangka_acuan_studi_banding.pdf', 188416, 'pdf', '2026-10-25 09:00:00'),
(12, 6, 'estimasi_biaya_kegiatan.xlsx', 'uploads/permintaan_dosen/estimasi_biaya_kegiatan.xlsx', 45056, 'xlsx', '2026-10-25 09:00:00'),
(13, 7, 'undangan_kunjungan.pdf', 'uploads/permintaan_dosen/undangan_kunjungan.pdf', 319488, 'pdf', '2026-11-21 08:30:00'),
(14, 7, 'rencana_kunjungan.xlsx', 'uploads/permintaan_dosen/rencana_kunjungan.xlsx', 28672, 'xlsx', '2026-11-21 08:30:00'),
(15, 8, 'proposal_penelitian.pdf', 'uploads/permintaan_dosen/proposal_penelitian.pdf', 629145, 'pdf', '2026-11-22 09:45:00'),
(16, 8, 'kuesioner_riset.pdf', 'uploads/permintaan_dosen/kuesioner_riset.pdf', 81920, 'pdf', '2026-11-22 09:45:00')
ON CONFLICT (id) DO UPDATE SET 
    request_id = EXCLUDED.request_id,
    file_name = EXCLUDED.file_name,
    file_path = EXCLUDED.file_path,
    file_size = EXCLUDED.file_size,
    file_type = EXCLUDED.file_type,
    uploaded_at = EXCLUDED.uploaded_at;

-- ----------------------------------------------------------------------------
-- 17. Notifikasi Pengguna Realistis
-- ----------------------------------------------------------------------------
INSERT INTO notifications (id, user_id, document_id, title, message, is_read, created_at) VALUES
(1, 1, 1, 'Pengajuan Terkirim', 'Dokumen Surat Pengantar Magang berhasil diajukan dan sedang menunggu pemeriksaan Staff TU.', 1, '2026-10-20 09:30:00'),
(2, 2, 1, 'Dokumen Masuk', 'Mahasiswa Danar Mahasiswa mengajukan Surat Pengantar Magang baru.', 1, '2026-10-20 09:30:00'),
(3, 1, 3, 'Revisi Diperlukan', 'Pengajuan Surat Pengantar Magang Anda memerlukan perbaikan berkas dari Kaprodi.', 0, '2026-10-27 15:30:00'),
(4, 4, 2, 'Menunggu Tanda Tangan', 'Surat Keterangan Mahasiswa Aktif (PGJ-2026-0153) siap untuk Anda tandatangani.', 0, '2026-10-23 09:05:00'),
(5, 1, 17, 'Dokumen Selesai Disahkan', 'Surat Keterangan Aktif Kuliah Anda telah selesai ditandatangani dengan nomor 042/PL27.15/KM/2026.', 1, '2026-10-16 14:30:00'),
(6, 4201, 101, 'Pengajuan Terkirim', 'Dokumen Surat Pengantar Magang berhasil diajukan dan sedang menunggu pemeriksaan Staff TU Mesin.', 1, '2026-11-20 08:30:00'),
(7, 1101, 101, 'Dokumen Masuk', 'Mahasiswa Arif Rahman mengajukan Surat Pengantar Magang baru ke Jurusan Teknik Mesin.', 1, '2026-11-20 08:30:00'),
(8, 2201, 102, 'Menunggu Verifikasi', 'Draf Surat Keterangan Mahasiswa Aktif dari Bunga Lestari menunggu verifikasi Kaprodi.', 0, '2026-11-20 09:00:00'),
(9, 2103, 103, 'Menunggu Tanda Tangan', 'Surat Keterangan Mahasiswa Aktif Doni Pratama siap untuk Anda tandatangani.', 0, '2026-11-21 13:45:00'),
(10, 4218, 104, 'Dokumen Selesai Disahkan', 'Surat Pengantar Magang Anda telah selesai ditandatangani dengan nomor 015/PL27.14/PK/2026.', 1, '2026-11-18 16:30:00')
ON CONFLICT (id) DO UPDATE SET title = EXCLUDED.title;

-- ----------------------------------------------------------------------------
-- 18. Log Audit Kepatuhan Sistem
-- ----------------------------------------------------------------------------
INSERT INTO audit_logs (id, user_id, document_id, action, description, ip_address, user_agent, created_at) VALUES
(1, 1, 1, 'SUBMIT_DOCUMENT', 'Mahasiswa mengajukan Surat Pengantar Magang baru (PGJ-2026-0142)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 09:30:00'),
(2, 2, 1, 'CHECK_DOCUMENT', 'Staff TU memeriksa kelayakan berkas draf PGJ-2026-0142', '192.168.1.50', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 10:15:00'),
(3, 3, 2, 'APPROVE_VERIFICATION', 'Kaprodi menyetujui verifikasi draf PGJ-2026-0153', '192.168.1.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-23 09:00:00'),
(4, 4, 17, 'SIGN_DIGITAL', 'Kajur membubuhkan tanda tangan digital pada PGJ-2026-0101 dan mengalokasikan nomor 042/PL27.15/KM/2026', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-16 14:30:00'),
(5, 1, 11, 'SELF_SIGN', 'Mahasiswa melakukan tanda tangan mandiri pada dokumen MND-2026-0041', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 14:15:00'),
(6, 4201, 101, 'SUBMIT_DOCUMENT', 'Mahasiswa mengajukan Surat Pengantar Magang ke Jurusan Teknik Mesin (PGJ-2026-0301)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-20 08:30:00'),
(7, 1101, 102, 'CHECK_DOCUMENT', 'Staff TU Mesin memverifikasi kelayakan berkas draf PGJ-2026-0302 dan meneruskan ke Kaprodi', '192.168.1.51', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-20 09:00:00'),
(8, 2212, 103, 'APPROVE_VERIFICATION', 'Kaprodi Elektro menyetujui verifikasi draf PGJ-2026-0303 dan meneruskan ke Kajur', '192.168.1.103', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-21 13:45:00'),
(9, 2104, 104, 'SIGN_DIGITAL', 'Kajur Akuntansi membubuhkan tanda tangan digital pada PGJ-2026-0304 dan mengalokasikan nomor 015/PL27.14/PK/2026', '192.168.1.120', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-18 16:30:00')
ON CONFLICT (id) DO UPDATE SET action = EXCLUDED.action;

SELECT setval(pg_get_serial_sequence('audit_logs', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM audit_logs;

-- -- Log Audit Tambahan Master Admin
INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.map_lecturer_affiliations', 'Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)', '127.0.0.1', 1, '2026-11-09 10:42:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.map_lecturer_affiliations' AND description = 'Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.position_update', 'Menetapkan Plt Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)', '127.0.0.1', 101, '2026-11-09 10:15:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.position_update' AND description = 'Menetapkan Plt Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 2, 'staff.document_verify', 'PGJ-2026-0153 (Status: menunggu → terverifikasi)', '127.0.0.1', 2, '2026-11-09 09:38:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'staff.document_verify' AND description = 'PGJ-2026-0153 (Status: menunggu → terverifikasi)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.user_create', 'Membuat akun pengguna: Rina Wulandari (rina.wulandari@politeknik.ac.id)', '127.0.0.1', 2, '2026-11-08 14:20:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.user_create' AND description = 'Membuat akun pengguna: Rina Wulandari (rina.wulandari@politeknik.ac.id)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.jurusan_update', 'Memperbarui format nomor surat Jurusan Teknik Sipil', '127.0.0.1', 102, '2026-11-08 09:05:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.jurusan_update' AND description = 'Memperbarui format nomor surat Jurusan Teknik Sipil');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 911, 'staff.user_update', 'Memperbarui data admin prodi Teknik Multimedia Digital', '127.0.0.1', 3, '2026-11-07 16:48:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'staff.user_update' AND description = 'Memperbarui data admin prodi Teknik Multimedia Digital');

-- ----------------------------------------------------------------------------
-- 19. Sinkronisasi Sequence Identitas PostgreSQL
-- ----------------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('academic_units', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM academic_units;
SELECT setval(pg_get_serial_sequence('users', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM users;
SELECT setval(pg_get_serial_sequence('students', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM students;
SELECT setval(pg_get_serial_sequence('staff', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM staff;
SELECT setval(pg_get_serial_sequence('lecturers', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM lecturers;
SELECT setval(pg_get_serial_sequence('admins', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM admins;
SELECT setval(pg_get_serial_sequence('positions', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM positions;
SELECT setval(pg_get_serial_sequence('document_types', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM document_types;
SELECT setval(pg_get_serial_sequence('document_templates', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM document_templates;
SELECT setval(pg_get_serial_sequence('approval_routes', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM approval_routes;
SELECT setval(pg_get_serial_sequence('position_history', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM position_history;
SELECT setval(pg_get_serial_sequence('admin_import_batches', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM admin_import_batches;
SELECT setval(pg_get_serial_sequence('document_template_versions', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM document_template_versions;
SELECT setval(pg_get_serial_sequence('documents', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM documents;
SELECT setval(pg_get_serial_sequence('document_versions', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM document_versions;
SELECT setval(pg_get_serial_sequence('document_approval_steps', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM document_approval_steps;
SELECT setval(pg_get_serial_sequence('signatures', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM signatures;
SELECT setval(pg_get_serial_sequence('letter_numbers', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM letter_numbers;
SELECT setval(pg_get_serial_sequence('permintaan_dosen', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM permintaan_dosen;
SELECT setval(pg_get_serial_sequence('lampiran_permintaan_dosen', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM lampiran_permintaan_dosen;
SELECT setval(pg_get_serial_sequence('notifications', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM notifications;
SELECT setval(pg_get_serial_sequence('audit_logs', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM audit_logs;

COMMIT;
