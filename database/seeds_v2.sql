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

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Unit Akademik (Jurusan & Program Studi)
-- ----------------------------------------------------------------------------
INSERT INTO academic_units (id, name, code, type, parent_id) VALUES
(1, 'Jurusan Teknik Informatika dan Komputer', 'JTIK', 'jurusan', NULL),
(2, 'Teknik Informatika', 'TI', 'prodi', 1),
(3, 'Teknologi Rekayasa Perangkat Lunak', 'TRPL', 'prodi', 1),
(4, 'Teknik Geomatika', 'GEO', 'prodi', 1),
(5, 'Animasi', 'ANI', 'prodi', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), code = VALUES(code);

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

-- Staff TU
(2, 'stafftu@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),

-- Dosen (Pejabat Verifikator / Penandatangan / Pengaju Dinas)
(3, 'verifikator@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(4, 'dosen@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(5, 'budi.santoso@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(6, 'hendra.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(7, 'rina.kartika@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(8, 'ratna.wulandari@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(9, 'agus.prasetyo@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(10, 'maya.anggraini@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1)
ON DUPLICATE KEY UPDATE 
    email = VALUES(email), 
    password = VALUES(password), 
    role = VALUES(role), 
    is_active = VALUES(is_active);

-- ----------------------------------------------------------------------------
-- 3. Kredensial Penandatanganan Pengguna (Spesimen Tanda Tangan & PIN 6 Digit)
-- PIN default: 123456 ($2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa)
-- ----------------------------------------------------------------------------
INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash) VALUES
(1, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(3, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4, 'assets/signatures/sample_kajur_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5, 'assets/signatures/sample_budi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(6, 'assets/signatures/sample_hendra_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(7, 'assets/signatures/sample_rina_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa')
ON DUPLICATE KEY UPDATE 
    signature_image = VALUES(signature_image), 
    pin_hash = VALUES(pin_hash);

-- ----------------------------------------------------------------------------
-- 4. Profil Mahasiswa
-- ----------------------------------------------------------------------------
INSERT INTO students (id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone) VALUES
(1, 1, '4332301001', 'Danar Mahasiswa', 2, 5, '5C', 2024, '081234567890'),
(101, 101, '4332301101', 'Ahmad Fauzi', 2, 5, '5C', 2024, '081200000101'),
(102, 102, '4332301102', 'Dewi Lestari', 2, 5, '5C', 2024, '081200000102'),
(103, 103, '4332301103', 'Rizki Pratama', 2, 5, '5D', 2024, '081200000103')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    academic_unit_id = VALUES(academic_unit_id),
    semester = VALUES(semester), 
    class_name = VALUES(class_name), 
    phone = VALUES(phone);

-- ----------------------------------------------------------------------------
-- 5. Profil Staff Tata Usaha
-- ----------------------------------------------------------------------------
INSERT INTO staff (id, user_id, nip, name, academic_unit_id, service_category, phone) VALUES
(1, 2, '198501012010121001', 'Admin Prodi Teknik Informatika', 2, 'Layanan Akademik & Kemahasiswaan TI', '081234567891')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    service_category = VALUES(service_category), 
    phone = VALUES(phone);

-- ----------------------------------------------------------------------------
-- 6. Profil Dosen
-- ----------------------------------------------------------------------------
INSERT INTO lecturers (id, user_id, nip, nidn, name, academic_unit_id, position, phone) VALUES
(1, 3, '197505052003122002', '0005057501', 'Dr. Siti - Kaprodi TI', 2, 'Ketua Program Studi Teknik Informatika', '081234567892'),
(2, 4, '197002021998031001', '0002027001', 'Prof. Ahmad - Kajur JTIK', 1, 'Ketua Jurusan TIK', '081234567893'),
(3, 5, '197203031997021001', '0003037201', 'Dr. Budi Santoso, M.T.', 1, 'Dosen Penguji / Pembimbing', '081234567895'),
(4, 6, '196808121994031002', '0012086801', 'Ir. Hendra Wijaya, M.T.', 1, 'Sekretaris Jurusan', '081234567896'),
(5, 7, '198204152008122001', '0015048201', 'Dr. Rina Kartika, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765431'),
(6, 8, '198607222010122002', '0022078601', 'Ratna Wulandari, M.T.', 1, 'Dosen Jurusan TIK', '081298765432'),
(7, 9, '197911052005011003', '0005117901', 'Agus Prasetyo, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765433'),
(8, 10, '198403182008012004', '0018038401', 'Maya Anggraini, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765434')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    position = VALUES(position), 
    phone = VALUES(phone);

-- ----------------------------------------------------------------------------
-- 7. Master Jenis Dokumen
-- ----------------------------------------------------------------------------
INSERT INTO document_types (id, name, code, category, academic_unit_id, requires_letter_number, description, is_active) VALUES
(1, 'Surat Keterangan Mahasiswa Aktif', 'SK-AKTIF', 'pejabat', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa.', 1),
(2, 'Surat Pengantar Magang', 'SP-MAGANG', 'pejabat', 1, 1, 'Surat pengantar permohonan magang ke instansi luar.', 1),
(3, 'Surat Persetujuan MBKM', 'ACC-MBKM', 'pejabat', 1, 1, 'Surat persetujuan program MBKM dari program studi.', 1),
(4, 'Persetujuan Pembimbing Tugas Akhir', 'ACC-TA', 'langsung_dosen', 1, 0, 'Lembar pengesahan & persetujuan dosen pembimbing.', 1),
(5, 'Surat Bebas Perpustakaan / Mandiri', 'SBM-01', 'tanda_tangan_mandiri', 1, 0, 'Dokumen pernyataan yang ditandatangani mandiri oleh mahasiswa.', 1),
(6, 'Surat Rekomendasi Lomba', 'REC-LOMBA', 'pejabat', 1, 1, 'Surat rekomendasi resmi dari pimpinan fakultas/jurusan untuk partisipasi kompetisi mahasiswa.', 1)
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    category = VALUES(category), 
    requires_letter_number = VALUES(requires_letter_number);

-- ----------------------------------------------------------------------------
-- 8. Master Template Dokumen & Riwayat Versi Resmi
-- ----------------------------------------------------------------------------
INSERT INTO document_templates (id, document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active) VALUES
(1, 2, 2, 'Surat Pengantar Magang', 'Pengantar resmi untuk permohonan magang ke perusahaan atau instansi mitra industri.', 'storage/templates/template_pengantar_magang.pdf', 2, 2, 1),
(2, 2, 2, 'Surat Rekomendasi Magang', 'Rekomendasi dari pimpinan program studi untuk kebutuhan seleksi magang bersertifikat.', 'storage/templates/template_rekomendasi_magang.pdf', 1, 2, 1),
(3, 1, 2, 'Surat Keterangan Mahasiswa Aktif', 'Bukti status mahasiswa aktif untuk keperluan beasiswa, tunjangan, atau instansi luar.', 'storage/templates/template_surat_aktif.pdf', 3, 2, 1),
(4, 6, 2, 'Surat Rekomendasi Lomba', 'Template surat delegasi resmi mahasiswa untuk kegiatan perlombaan.', 'storage/templates/template_rekomendasi_lomba.pdf', 1, 2, 1)
ON DUPLICATE KEY UPDATE 
    file_path = VALUES(file_path), 
    name = VALUES(name), 
    version = VALUES(version);

INSERT INTO document_template_versions (id, template_id, version_string, version_number, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by, created_at) VALUES
(1, 1, 'v1.0', 1, 'storage/templates/template_pengantar_magang_v1.pdf', 'template_pengantar_magang_v1.pdf', 45, 'Versi rilis perdana', 0, 2, '2026-09-01 08:00:00'),
(2, 1, 'v2.0', 2, 'storage/templates/template_pengantar_magang.pdf', 'template_pengantar_magang.pdf', 48, 'Pembaruan kop surat dan placeholder nomor surat', 1, 2, '2026-10-01 09:30:00'),
(3, 2, 'v1.0', 1, 'storage/templates/template_rekomendasi_magang.pdf', 'template_rekomendasi_magang.pdf', 52, 'Versi awal template rekomendasi', 1, 2, '2026-09-15 10:00:00'),
(4, 3, 'v1.0', 1, 'storage/templates/template_surat_aktif_v1.pdf', 'template_surat_aktif_v1.pdf', 40, 'Versi 1 format standar', 0, 2, '2026-08-20 11:00:00'),
(5, 3, 'v2.0', 2, 'storage/templates/template_surat_aktif_v2.pdf', 'template_surat_aktif_v2.pdf', 42, 'Penyesuaian format semester', 0, 2, '2026-09-20 14:00:00'),
(6, 3, 'v3.0', 3, 'storage/templates/template_surat_aktif.pdf', 'template_surat_aktif.pdf', 44, 'Format terbaru dengan QR code verifikasi', 1, 2, '2026-10-10 13:15:00'),
(7, 4, 'v1.0', 1, 'storage/templates/template_rekomendasi_lomba.pdf', 'template_rekomendasi_lomba.pdf', 50, 'Versi delegasi kompetisi', 1, 2, '2026-10-05 16:00:00')
ON DUPLICATE KEY UPDATE version_string = VALUES(version_string);

-- ----------------------------------------------------------------------------
-- 9. Master Rute Persetujuan Default (Blueprint Workflow)
-- Assigned users: user 3 (Dr. Siti - Kaprodi), user 4 (Prof. Ahmad - Kajur)
-- ----------------------------------------------------------------------------
INSERT INTO approval_routes (id, document_type_id, step_order, role_type, role_label, action_type, assigned_user_id) VALUES
(1, 2, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(2, 2, 2, 'verifikator', 'Kaprodi', 'verify', 3),
(3, 2, 3, 'penandatangan', 'Kajur', 'sign', 4),
(4, 1, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(5, 1, 2, 'verifikator', 'Kaprodi', 'verify', 3),
(6, 1, 3, 'penandatangan', 'Kajur', 'sign', 4),
(7, 3, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(8, 3, 2, 'verifikator', 'Kaprodi', 'verify', 3),
(9, 3, 3, 'penandatangan', 'Kajur', 'sign', 4),
(10, 6, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(11, 6, 2, 'verifikator', 'Kaprodi', 'verify', 3),
(12, 6, 3, 'penandatangan', 'Kajur', 'sign', 4)
ON DUPLICATE KEY UPDATE role_label = VALUES(role_label), action_type = VALUES(action_type);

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
 'assets/docs/sample_template.pdf', NULL, NULL, 'Surat dibutuhkan sebelum 5 November', '2026-10-20 09:30:00', '2026-10-20 09:30:00'),

-- 2. Menunggu TTD Kajur
(2, 'PGJ-2026-0153', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa Bank Indonesia', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'waiting_signature', 2, 0,
 'assets/docs/sample_template.pdf', NULL, NULL, 'Untuk lampiran pendaftaran beasiswa semester genap', '2026-10-22 14:15:00', '2026-10-22 14:15:00'),

-- 3. Perlu Revisi (dari Dosen)
(3, 'PGJ-2026-0117', 'Surat Pengantar Magang', 'Permohonan magang di PT Solusi Cloud', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'revision_needed', 2, 0,
 'assets/docs/sample_template.pdf', NULL, 'Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara. Mohon sesuaikan lalu unggah ulang.', 'Format mohon disesuaikan dengan ketentuan terbaru', '2026-10-20 10:00:00', '2026-10-27 15:30:00'),

-- 4. Ditolak Permanen (dari TU/Pejabat)
(4, 'PGJ-2026-0098', 'Surat Keterangan Mahasiswa Aktif', 'Pengajuan kartu mahasiswa internasional', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'rejected', 1, 0,
 'assets/docs/sample_template.pdf', NULL, 'Berkas yang diunggah berupa foto dan sulit dibaca. Unggah ulang dalam format PDF yang jelas sesuai template.', 'Diperlukan untuk program exchange', '2026-10-22 08:30:00', '2026-10-22 11:20:00'),

-- 5. Perlu Revisi
(5, 'PGJ-2026-0084', 'Surat Persetujuan MBKM', 'Persetujuan magang riset laboratorium', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'revision_needed', 2, 0,
 'assets/docs/sample_template.pdf', NULL, 'Nama mitra kegiatan belum tercantum lengkap pada bagian perihal.', 'Riset semester ganjil', '2026-10-21 13:00:00', '2026-10-25 16:40:00'),

-- 6. Diperiksa TU
(6, 'PGJ-2026-0232', 'Surat Rekomendasi Lomba', 'Delegasi Lomba Gemastik 2026 Bidang UX Design', 6,
 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0,
 'assets/docs/sample_template.pdf', NULL, NULL, 'Surat delegasi tim kampus', '2026-10-27 16:45:00', '2026-10-27 16:45:00'),

-- 7. Sedang di Meja Kaprodi (in_verification)
(7, 'PGJ-2026-0188', 'Surat Persetujuan MBKM', 'Persetujuan studi independen AI & Cloud', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'in_verification', 1, 0,
 'assets/docs/sample_template.pdf', NULL, NULL, 'Program MSIB Batch 7', '2026-10-21 11:00:00', '2026-10-21 11:00:00'),

-- 8. Selesai & Disahkan
(8, 'PGJ-2026-0112', 'Surat Pengantar Magang', 'Permohonan magang di PT Telkom Indonesia', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0142', NULL, 'Sudah selesai diverifikasi', '2026-10-18 09:00:00', '2026-10-22 16:30:00'),

-- 9. Selesai & Disahkan
(9, 'PGJ-2026-0095', 'Surat Keterangan Mahasiswa Aktif', 'Keperluan pembuatan paspor magang luar negeri', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0128', NULL, 'Telah disetujui Kaprodi dan Kajur', '2026-10-15 10:15:00', '2026-10-19 14:00:00'),

-- 10. Selesai & Disahkan
(10, 'PGJ-2026-0081', 'Surat Persetujuan MBKM', 'Persetujuan pertukaran mahasiswa merdeka', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0115', NULL, 'Disetujui penuh', '2026-10-12 11:30:00', '2026-10-16 15:45:00'),

-- 11. Ditandatangani Sendiri (Mandiri)
(11, 'MND-2026-0041', 'Surat Pernyataan Kesanggupan', 'Surat pernyataan kesanggupan kegiatan', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'MND-2026-0041', NULL, 'Tanda tangan mandiri', '2026-10-20 14:10:00', '2026-10-20 14:15:00'),

-- 12. Ditandatangani Sendiri (Mandiri)
(12, 'MND-2026-0038', 'Formulir Bimbingan PKL Minggu 4', 'Logbook PKL industri minggu 4', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'MND-2026-0038', NULL, 'Bimbingan mandiri', '2026-10-22 16:20:00', '2026-10-22 16:25:00'),

-- 13. Ditandatangani Sendiri (Mandiri)
(13, 'MND-2026-0035', 'Surat Permohonan Cuti Akademik', 'Permohonan cuti satu semester', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'MND-2026-0035', NULL, 'Alasan kesehatan', '2026-10-21 10:05:00', '2026-10-21 10:10:00'),

-- 14. Arsip Persetujuan MBKM
(14, 'PGJ-2026-0117-MBKM', 'Surat Persetujuan MBKM', 'Persetujuan MBKM kampus mitra', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0117', NULL, 'Arsip', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 15. Arsip Tanda Tangan Mandiri
(15, 'MND-2026-0099', 'Berkas Tanda Tangan Sendiri', 'Pernyataan bebas tanggungan', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0099', NULL, 'Arsip mandiri', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 16. Surat Rekomendasi Dosen (Jalur Langsung Dosen)
(16, 'PNJ-TI-2026-0118-DOSEN', 'Surat Rekomendasi Dosen', 'Rekomendasi dosen pembimbing akademik', 4,
 1, 'mahasiswa', 1, 2, 'langsung_dosen', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0118', NULL, 'Dosen wali', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 17. Surat Keterangan Aktif Kuliah (Resmi Selesai)
(17, 'PGJ-2026-0101', 'Surat Keterangan Aktif Kuliah (Resmi)', 'Permohonan tunjangan keluarga PNS', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', '042/PL27.15/KM/2026', NULL, 'Resmi diterbitkan', '2026-10-15 08:00:00', '2026-10-16 14:30:00')
ON DUPLICATE KEY UPDATE 
    submission_code = VALUES(submission_code), 
    status = VALUES(status), 
    letter_number = VALUES(letter_number);

-- ----------------------------------------------------------------------------
-- 11. Versi Berkas Dokumen (Histori File)
-- ----------------------------------------------------------------------------
INSERT INTO document_versions (id, document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at) VALUES
(1, 1, 1, 'assets/docs/sample_template.pdf', 124500, 1, 'Draf pengajuan awal', 0, '2026-10-20 09:30:00'),
(2, 2, 1, 'assets/docs/sample_template.pdf', 115200, 1, 'Draf pengajuan awal beasiswa', 0, '2026-10-22 14:15:00'),
(3, 3, 1, 'assets/docs/sample_template_v1.pdf', 120000, 1, 'Pengajuan magang awal', 0, '2026-10-20 10:00:00'),
(4, 3, 2, 'assets/docs/sample_template.pdf', 128000, 1, 'Revisi tanggal pelaksanaan dan instansi mitra', 0, '2026-10-27 15:30:00'),
(5, 4, 1, 'assets/docs/sample_template.pdf', 98000, 1, 'Draf surat mahasiswa aktif', 0, '2026-10-22 08:30:00'),
(6, 5, 1, 'assets/docs/sample_template.pdf', 134000, 1, 'Pengajuan draf MBKM', 0, '2026-10-21 13:00:00'),
(7, 6, 1, 'assets/docs/sample_template.pdf', 110000, 1, 'Draf delegasi lomba Gemastik', 0, '2026-10-27 16:45:00'),
(8, 7, 1, 'assets/docs/sample_template.pdf', 142000, 1, 'Draf MSIB Batch 7', 0, '2026-10-21 11:00:00'),
(9, 8, 1, 'assets/docs/sample_template.pdf', 130000, 1, 'Pengantar Telkom Indonesia', 1, '2026-10-18 09:00:00'),
(10, 9, 1, 'assets/docs/sample_template.pdf', 125000, 1, 'Keterangan aktif paspor magang', 1, '2026-10-15 10:15:00'),
(11, 10, 1, 'assets/docs/sample_template.pdf', 138000, 1, 'Persetujuan PMM', 1, '2026-10-12 11:30:00'),
(12, 11, 1, 'assets/docs/sample_template.pdf', 105000, 1, 'Pernyataan kesanggupan', 1, '2026-10-20 14:10:00'),
(13, 12, 1, 'assets/docs/sample_template.pdf', 108000, 1, 'Logbook PKL industri', 1, '2026-10-22 16:20:00'),
(14, 13, 1, 'assets/docs/sample_template.pdf', 95000, 1, 'Permohonan cuti semester', 1, '2026-10-21 10:05:00'),
(15, 14, 1, 'assets/docs/sample_template.pdf', 140000, 1, 'Arsip MBKM kampus mitra', 1, '2026-10-12 08:30:00'),
(16, 15, 1, 'assets/docs/sample_template.pdf', 90000, 1, 'Pernyataan bebas tanggungan', 1, '2026-10-12 08:30:00'),
(17, 16, 1, 'assets/docs/sample_template.pdf', 112000, 1, 'Rekomendasi dosen wali', 1, '2026-10-12 08:30:00'),
(18, 17, 1, 'assets/docs/sample_template.pdf', 126000, 1, 'Surat aktif tunjangan resmi PNS', 1, '2026-10-15 08:00:00')
ON DUPLICATE KEY UPDATE file_path = VALUES(file_path);

-- ----------------------------------------------------------------------------
-- 12. Tahapan Persetujuan Dokumen (Instansiasi Alur Konkret)
-- Approver: user 3 (Kaprodi), user 4 (Kajur), user 5 (Dosen Pembimbing)
-- ----------------------------------------------------------------------------
INSERT INTO document_approval_steps (id, document_id, step_order, approver_user_id, role_type, role_label, action_type, status, rejection_reason, decision_note, action_at) VALUES
-- Dokumen 1 (PGJ-2026-0142: Sedang Diperiksa TU)
(1, 1, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', NULL, NULL, NULL),
(2, 1, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL, NULL, NULL),

-- Dokumen 2 (PGJ-2026-0153: Menunggu TTD Kajur)
(3, 2, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'approved', NULL, 'Dokumen lengkap dan memenuhi syarat beasiswa', '2026-10-23 09:00:00'),
(4, 2, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL, NULL, NULL),

-- Dokumen 6 (PGJ-2026-0232: Diperiksa TU)
(5, 6, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', NULL, NULL, NULL),
(6, 6, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL, NULL, NULL),

-- Dokumen 7 (PGJ-2026-0188: Sedang di Meja Kaprodi)
(7, 7, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', NULL, NULL, NULL),
(8, 7, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL, NULL, NULL),

-- Dokumen Selesai (14 & 17)
(9, 14, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'approved', NULL, 'ACC Prodi', '2026-10-15 10:05:00'),
(10, 14, 2, 4, 'penandatangan', 'Kajur', 'sign', 'approved', NULL, 'Disahkan', '2026-10-15 14:00:00'),
(11, 17, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'approved', NULL, 'Disetujui', '2026-10-15 11:00:00'),
(12, 17, 2, 4, 'penandatangan', 'Kajur', 'sign', 'approved', NULL, 'Ditandatangani secara digital', '2026-10-16 09:15:00')
ON DUPLICATE KEY UPDATE status = VALUES(status), action_at = VALUES(action_at);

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
(7, 10, 4, NULL, 'digital', 'c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef012', '2026-10-16 15:45:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
ON DUPLICATE KEY UPDATE signature_type = VALUES(signature_type);

-- ----------------------------------------------------------------------------
-- 14. Alokasi Nomor Surat Resmi Instansi
-- ----------------------------------------------------------------------------
INSERT INTO letter_numbers (id, document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at) VALUES
(1, 8, 2, 'PNJ/TI/2026/0142', 142, 2026, 4, '2026-10-22 16:30:00'),
(2, 9, 2, 'PNJ/TI/2026/0128', 128, 2026, 4, '2026-10-19 14:00:00'),
(3, 10, 2, 'PNJ/TI/2026/0115', 115, 2026, 4, '2026-10-16 15:45:00'),
(4, 14, 2, 'PNJ/TI/2026/0117', 117, 2026, 4, '2026-10-12 14:00:00'),
(5, 16, 2, 'PNJ/TI/2026/0118', 118, 2026, 5, '2026-10-12 14:00:00'),
(6, 17, 2, '042/PL27.15/KM/2026', 42, 2026, 4, '2026-10-16 14:30:00')
ON DUPLICATE KEY UPDATE letter_number = VALUES(letter_number);

-- ----------------------------------------------------------------------------
-- 15. Tiket Permintaan Dosen (Preserved dari permintaan_dosen_setup.sql)
-- Requester users: user 7 (Dr. Rina), user 6 (Ir. Hendra), user 8 (Ratna), user 9 (Agus), user 10 (Maya)
-- Assigned staff: user 2 (Admin Prodi TI)
-- ----------------------------------------------------------------------------
INSERT INTO permintaan_dosen (
    id, request_code, title, document_type_id, document_type_category, 
    requester_id, assigned_staff_id, target_recipient, purpose, activity_date, needed_by, directed_to, signer_role, requester_note, 
    status, created_at, updated_at
) VALUES
(1, 'PMT-2026-0834', 'Surat Permohonan Kunjungan Industri', 2, 'Kegiatan',
 7, 2, 'PT Nusantara Digital, Jakarta',
 'Kunjungan industri mahasiswa semester 5 ke kantor pusat PT Nusantara Digital',
 '2026-11-20', '2026-11-12', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Mohon surat dibuat atas nama jurusan. Daftar peserta menyusul setelah konfirmasi dari perusahaan.',
 'baru', '2026-11-05 08:40:00', '2026-11-05 08:40:00'),

(2, 'PMT-2026-0833', 'Surat Peminjaman Alat Laboratorium', 2, 'Administrasi',
 6, 2, 'Lab Jaringan Komputer PNJ',
 'Peminjaman alat lab untuk praktikum mata kuliah Jaringan Komputer Semester Ganjil 2026',
 NULL, '2026-11-12', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Mohon dipercepat untuk jadwal praktikum pekan depan.',
 'baru', '2026-11-05 09:15:00', '2026-11-05 09:15:00'),

(3, 'PMT-2026-0831', 'Surat Pengantar Pengabdian Masyarakat', 2, 'Kegiatan',
 8, 2, 'Desa Cibeureum, Bogor',
 'Kegiatan pengabdian masyarakat bersama dosen dan mahasiswa TI dalam rangka KKN Tematik',
 '2026-11-25', '2026-11-12', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Tolong diprioritaskan karena keberangkatan tim pada 13 November.',
 'baru', '2026-11-03 14:00:00', '2026-11-03 14:00:00'),

(4, 'PMT-2026-0830', 'Surat Permohonan Narasumber', 1, 'Kegiatan',
 9, 2, 'Bapak/Ibu Pakar AI dari Industri',
 'Mengundang narasumber ahli AI untuk kuliah tamu program studi Teknik Informatika',
 '2026-11-28', '2026-11-12', 'Admin Prodi Teknik Informatika', 'Kajur',
 NULL,
 'diproses', '2026-11-02 10:30:00', '2026-11-07 09:00:00'),

(5, 'PMT-2026-0828', 'Surat Pengantar Observasi Penelitian', 2, 'Penelitian',
 10, 2, 'PT Telkom Indonesia Regional Jawa Barat',
 'Observasi dan pengumpulan data untuk penelitian dosen tentang implementasi AI di BUMN',
 '2026-12-01', '2026-11-12', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Membutuhkan surat resmi bermaterai untuk lampiran proposal penelitian.',
 'menunggu_info', '2026-10-31 11:00:00', '2026-11-06 14:30:00'),

(6, 'PMT-2026-0827', 'Surat Undangan Seminar Jurusan', 2, 'Kegiatan',
 7, 2, 'Seluruh Dosen Program Studi TI',
 'Seminar nasional jurusan JTIK dengan tema "Transformasi Digital Pendidikan Vokasi"',
 '2026-11-30', '2026-11-12', 'Admin Prodi Teknik Informatika', 'Kajur',
 NULL,
 'diproses', '2026-10-30 11:00:00', '2026-11-05 16:00:00')
ON DUPLICATE KEY UPDATE title = VALUES(title), status = VALUES(status);

-- ----------------------------------------------------------------------------
-- 16. Berkas Lampiran Permintaan Dosen (12 Lampiran Preserved)
-- ----------------------------------------------------------------------------
INSERT INTO lampiran_permintaan_dosen (id, request_id, file_name, file_path, file_size, file_type, uploaded_at) VALUES
(1, 1, 'undangan_kunjungan.pdf', 'uploads/lr/undangan_kunjungan.pdf', 319488, 'pdf', '2026-11-05 08:40:00'),
(2, 1, 'rencana_kunjungan.xlsx', 'uploads/lr/rencana_kunjungan.xlsx', 28672, 'xlsx', '2026-11-05 08:40:00'),
(3, 2, 'daftar_alat.xlsx', 'uploads/lr/daftar_alat.xlsx', 45056, 'xlsx', '2026-11-05 09:15:00'),
(4, 2, 'jadwal_praktikum.pdf', 'uploads/lr/jadwal_praktikum.pdf', 102400, 'pdf', '2026-11-05 09:15:00'),
(5, 3, 'proposal_pengabdian.pdf', 'uploads/lr/proposal_pengabdian.pdf', 524288, 'pdf', '2026-11-03 14:00:00'),
(6, 3, 'daftar_anggota.xlsx', 'uploads/lr/daftar_anggota.xlsx', 32768, 'xlsx', '2026-11-03 14:00:00'),
(7, 4, 'profil_narasumber.pdf', 'uploads/lr/profil_narasumber.pdf', 314572, 'pdf', '2026-11-02 10:30:00'),
(8, 4, 'tor_kegiatan.pdf', 'uploads/lr/tor_kegiatan.pdf', 153600, 'pdf', '2026-11-02 10:30:00'),
(9, 5, 'proposal_penelitian.pdf', 'uploads/lr/proposal_penelitian.pdf', 629145, 'pdf', '2026-10-31 11:00:00'),
(10, 5, 'kuesioner.pdf', 'uploads/lr/kuesioner.pdf', 81920, 'pdf', '2026-10-31 11:00:00'),
(11, 6, 'rundown.pdf', 'uploads/lr/rundown.pdf', 188416, 'pdf', '2026-10-30 11:00:00'),
(12, 6, 'poster_seminar.png', 'uploads/lr/poster_seminar.png', 450000, 'png', '2026-10-30 11:00:00')
ON DUPLICATE KEY UPDATE file_name = VALUES(file_name);

-- ----------------------------------------------------------------------------
-- 17. Notifikasi Pengguna Realistis
-- ----------------------------------------------------------------------------
INSERT INTO notifications (id, user_id, document_id, title, message, is_read, created_at) VALUES
(1, 1, 1, 'Pengajuan Terkirim', 'Dokumen Surat Pengantar Magang berhasil diajukan dan sedang menunggu pemeriksaan Staff TU.', 1, '2026-10-20 09:30:00'),
(2, 2, 1, 'Dokumen Masuk', 'Mahasiswa Danar Mahasiswa mengajukan Surat Pengantar Magang baru.', 1, '2026-10-20 09:30:00'),
(3, 1, 3, 'Revisi Diperlukan', 'Pengajuan Surat Pengantar Magang Anda memerlukan perbaikan berkas dari Kaprodi.', 0, '2026-10-27 15:30:00'),
(4, 4, 2, 'Menunggu Tanda Tangan', 'Surat Keterangan Mahasiswa Aktif (PGJ-2026-0153) siap untuk Anda tandatangani.', 0, '2026-10-23 09:05:00'),
(5, 1, 17, 'Dokumen Selesai Disahkan', 'Surat Keterangan Aktif Kuliah Anda telah selesai ditandatangani dengan nomor 042/PL27.15/KM/2026.', 1, '2026-10-16 14:30:00')
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- ----------------------------------------------------------------------------
-- 18. Log Audit Kepatuhan Sistem
-- ----------------------------------------------------------------------------
INSERT INTO audit_logs (id, user_id, document_id, action, description, ip_address, user_agent, created_at) VALUES
(1, 1, 1, 'SUBMIT_DOCUMENT', 'Mahasiswa mengajukan Surat Pengantar Magang baru (PGJ-2026-0142)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 09:30:00'),
(2, 2, 1, 'CHECK_DOCUMENT', 'Staff TU memeriksa kelayakan berkas draf PGJ-2026-0142', '192.168.1.50', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 10:15:00'),
(3, 3, 2, 'APPROVE_VERIFICATION', 'Kaprodi menyetujui verifikasi draf PGJ-2026-0153', '192.168.1.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-23 09:00:00'),
(4, 4, 17, 'SIGN_DIGITAL', 'Kajur membubuhkan tanda tangan digital pada PGJ-2026-0101 dan mengalokasikan nomor 042/PL27.15/KM/2026', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-16 14:30:00'),
(5, 1, 11, 'SELF_SIGN', 'Mahasiswa melakukan tanda tangan mandiri pada dokumen MND-2026-0041', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 14:15:00')
ON DUPLICATE KEY UPDATE action = VALUES(action);

SET FOREIGN_KEY_CHECKS = 1;
