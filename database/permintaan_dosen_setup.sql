-- ============================================================
-- Permintaan Dosen: Table + Seed Data
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Ensure users from screenshot exist
INSERT INTO users (id, name, email, password, role, nim_nip, academic_unit_id, phone, is_active) VALUES
(7, 'Dr. Rina Kartika, M.Kom.', 'rina.kartika@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '198204152008122001', 1, '081298765431', 1),
(8, 'Ratna Wulandari, M.T.', 'ratna.wulandari@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '198607222010122002', 1, '081298765432', 1),
(9, 'Agus Prasetyo, M.Kom.', 'agus.prasetyo@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '197911052005011003', 1, '081298765433', 1),
(10, 'Maya Anggraini, M.Kom.', 'maya.anggraini@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', '198403182008012004', 1, '081298765434', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), role = VALUES(role);

DROP TABLE IF EXISTS lampiran_permintaan_dosen;
DROP TABLE IF EXISTS permintaan_dosen;

CREATE TABLE permintaan_dosen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_code VARCHAR(20) NOT NULL UNIQUE COMMENT 'Format: PMT-YYYY-XXXX',
    title VARCHAR(255) NOT NULL COMMENT 'Judul / perihal surat yang diminta',
    document_type_id INT NOT NULL COMMENT 'Jenis surat',
    document_type_category VARCHAR(100) NULL COMMENT 'Kategori: Kegiatan, Administrasi, dll',
    requester_id INT NOT NULL COMMENT 'ID dosen yang meminta',
    assigned_staff_id INT NULL COMMENT 'Staff TU yang menangani',
    assigned_staff_name VARCHAR(150) NULL DEFAULT 'Nadia Putri',
    target_recipient VARCHAR(255) NULL COMMENT 'Tujuan surat (misalnya: PT Nusantara Digital)',
    purpose TEXT NULL COMMENT 'Keperluan / keterangan',
    activity_date DATE NULL COMMENT 'Tanggal kegiatan',
    needed_by DATE NULL COMMENT 'Dibutuhkan paling lambat',
    directed_to VARCHAR(150) NULL DEFAULT 'Admin Prodi Teknik Informatika' COMMENT 'Ditujukan ke',
    signer_role VARCHAR(100) NULL DEFAULT 'Kajur' COMMENT 'Penandatangan',
    requester_note TEXT NULL COMMENT 'Catatan dari dosen',
    status ENUM('baru','diproses','menunggu_info','selesai','dialihkan') NOT NULL DEFAULT 'baru',
    sent_file_path VARCHAR(500) NULL COMMENT 'Path file yang dikirim ke dosen',
    sent_file_name VARCHAR(255) NULL,
    sent_file_size INT NULL,
    sent_at TIMESTAMP NULL,
    sent_note TEXT NULL COMMENT 'Catatan staff saat kirim ke dosen',
    is_sent_without_official TINYINT(1) DEFAULT 0 COMMENT '1 = Kirim Langsung tanpa tanda tangan pejabat',
    related_document_id INT NULL COMMENT 'ID dokumen terkait dari tabel documents',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (assigned_staff_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lampiran_permintaan_dosen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL COMMENT 'Bytes',
    file_type VARCHAR(50) NULL COMMENT 'pdf, xlsx, docx, dll',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES permintaan_dosen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permintaan_dosen
    (id, request_code, title, document_type_id, document_type_category, requester_id, assigned_staff_id, assigned_staff_name,
     target_recipient, purpose, activity_date, needed_by, directed_to, signer_role, requester_note, status, created_at, updated_at)
VALUES
(1, 'PMT-2026-0834', 'Surat Permohonan Kunjungan Industri', 2, 'Kegiatan',
 7, 2, 'Nadia Putri',
 'PT Nusantara Digital, Jakarta',
 'Kunjungan industri mahasiswa semester 5 ke kantor pusat PT Nusantara Digital',
 '2026-11-20', '2026-11-12',
 'Admin Prodi Teknik Informatika', 'Kajur',
 'Mohon surat dibuat atas nama jurusan. Daftar peserta menyusul setelah konfirmasi dari perusahaan.',
 'baru', '2026-11-05 08:40:00', '2026-11-05 08:40:00'),

(2, 'PMT-2026-0833', 'Surat Peminjaman Alat Laboratorium', 2, 'Administrasi',
 6, 2, 'Nadia Putri',
 'Lab Jaringan Komputer PNJ',
 'Peminjaman alat lab untuk praktikum mata kuliah Jaringan Komputer Semester Ganjil 2026',
 NULL, '2026-11-12',
 'Admin Prodi Teknik Informatika', 'Kajur',
 'Mohon dipercepat untuk jadwal praktikum pekan depan.',
 'baru', '2026-11-05 09:15:00', '2026-11-05 09:15:00'),

(3, 'PMT-2026-0831', 'Surat Pengantar Pengabdian Masyarakat', 2, 'Kegiatan',
 8, 2, 'Nadia Putri',
 'Desa Cibeureum, Bogor',
 'Kegiatan pengabdian masyarakat bersama dosen dan mahasiswa TI dalam rangka KKN Tematik',
 '2026-11-25', '2026-11-12',
 'Admin Prodi Teknik Informatika', 'Kajur',
 'Tolong diprioritaskan karena keberangkatan tim pada 13 November.',
 'baru', '2026-11-03 14:00:00', '2026-11-03 14:00:00'),

(4, 'PMT-2026-0830', 'Surat Permohonan Narasumber', 1, 'Kegiatan',
 9, 2, 'Nadia Putri',
 'Bapak/Ibu Pakar AI dari Industri',
 'Mengundang narasumber ahli AI untuk kuliah tamu program studi Teknik Informatika',
 '2026-11-28', '2026-11-12',
 'Admin Prodi Teknik Informatika', 'Kajur',
 NULL,
 'diproses', '2026-11-02 10:30:00', '2026-11-07 09:00:00'),

(5, 'PMT-2026-0828', 'Surat Pengantar Observasi Penelitian', 2, 'Penelitian',
 10, 2, 'Nadia Putri',
 'PT Telkom Indonesia Regional Jawa Barat',
 'Observasi dan pengumpulan data untuk penelitian dosen tentang implementasi AI di BUMN',
 '2026-12-01', '2026-11-12',
 'Admin Prodi Teknik Informatika', 'Kajur',
 'Membutuhkan surat resmi bermaterai untuk lampiran proposal penelitian.',
 'menunggu_info', '2026-10-31 11:00:00', '2026-11-06 14:30:00'),

(6, 'PMT-2026-0827', 'Surat Undangan Seminar Jurusan', 2, 'Kegiatan',
 7, 2, 'Nadia Putri',
 'Seluruh Dosen Program Studi TI',
 'Seminar nasional jurusan JTIK dengan tema "Transformasi Digital Pendidikan Vokasi"',
 '2026-11-30', '2026-11-12',
 'Admin Prodi Teknik Informatika', 'Kajur',
 NULL,
 'diproses', '2026-10-30 11:00:00', '2026-11-05 16:00:00')

ON DUPLICATE KEY UPDATE title = VALUES(title);

INSERT INTO lampiran_permintaan_dosen (id, request_id, file_name, file_path, file_size, file_type, uploaded_at)
VALUES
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

SET FOREIGN_KEY_CHECKS = 1;

