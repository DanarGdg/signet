-- ============================================================================
-- SIGNET - Master Admin Unit-Routing Fixtures
-- File: database/seeds_master_admin.sql
--
-- Deterministic, idempotent fixtures used by bin/test-master-admin-routing.php.
-- Apply AFTER database/master_admin.sql. This file does not disable foreign-key
-- checks and does not alter baseline seed rows outside the fixture identifiers.
--
-- Fixture identities:
--   Jurusan 501  : JTK  (Jurusan Teknik Kimia)
--   Prodi   5011 : TK01 (D4 Teknologi Kimia Industri) -> parent 501
--   Prodi   5012 : TK02 (D3 Teknik Kimia)             -> parent 501
--   Staff   950  : Jurusan Staff TU for unit 501
--   Staff   951  : Prodi Staff TU for unit 5011
--   Staff   952  : Prodi Staff TU for unit 5012
--   Dosen   970  : active Dosen in unit 5011
--   Student 960  : Mahasiswa in unit 5011, NIM 4332501501
--   Student 961  : Mahasiswa in unit 5012, NIM 4332501502
--   Types   9501 : pejabat, prodi scope, owned by 5011
--           9502 : pejabat, jurusan scope, owned by 501
--           9503 : langsung_dosen, dosen scope, owned by 5011
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1. Fixture academic units (Jurusan + two child Prodi)
-- ----------------------------------------------------------------------------
INSERT INTO academic_units
    (id, name, code, type, parent_id, letter_format, degree_level, is_active)
VALUES
    (501,  'Jurusan Teknik Kimia', 'JTK', 'jurusan', NULL, '{urut}/JTK/{jenis}/{bulan}/{tahun}', NULL, 1),
    (5011, 'D4 Teknologi Kimia Industri', 'TK01', 'prodi', 501, '{urut}/TK01/{jenis}/{bulan}/{tahun}', 'D4', 1),
    (5012, 'D3 Teknik Kimia', 'TK02', 'prodi', 501, '{urut}/TK02/{jenis}/{bulan}/{tahun}', 'D3', 1)
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    type = EXCLUDED.type,
    parent_id = EXCLUDED.parent_id,
    letter_format = EXCLUDED.letter_format,
    degree_level = EXCLUDED.degree_level,
    is_active = EXCLUDED.is_active;

-- ----------------------------------------------------------------------------
-- 2. Fixture authentication accounts (password: password123)
-- ----------------------------------------------------------------------------
INSERT INTO users (id, email, password, role, is_active)
VALUES
    (950, 'fixture.staff.jurusan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
    (951, 'fixture.staff.tk01@politeknik.ac.id',     '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
    (952, 'fixture.staff.tk02@politeknik.ac.id',     '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
    (960, 'fixture.mhs.tk01@politeknik.ac.id',       '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
    (961, 'fixture.mhs.tk02@politeknik.ac.id',       '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
    (970, 'fixture.dosen.tk01@politeknik.ac.id',     '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1)
ON CONFLICT (id) DO NOTHING;

-- ----------------------------------------------------------------------------
-- 3. Fixture role profiles
-- ----------------------------------------------------------------------------
INSERT INTO staff (id, user_id, nip, name, academic_unit_id, service_category, phone)
VALUES
    (950, 950, '199001012020011950', 'Fixture Staff TU Jurusan JTK', 501,  'Admin Jurusan', '081200000950'),
    (951, 951, '199001012020011951', 'Fixture Staff TU Prodi TK01',   5011, 'Admin Prodi',   '081200000951'),
    (952, 952, '199001012020011952', 'Fixture Staff TU Prodi TK02',   5012, 'Admin Prodi',   '081200000952')
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    academic_unit_id = EXCLUDED.academic_unit_id,
    service_category = EXCLUDED.service_category,
    phone = EXCLUDED.phone;

INSERT INTO students (id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone)
VALUES
    (960, 960, '4332501501', 'Fixture Mahasiswa TK01', 5011, 3, '3A', 2025, '081200000960'),
    (961, 961, '4332501502', 'Fixture Mahasiswa TK02', 5012, 3, '3A', 2025, '081200000961')
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    academic_unit_id = EXCLUDED.academic_unit_id,
    semester = EXCLUDED.semester,
    class_name = EXCLUDED.class_name,
    entry_year = EXCLUDED.entry_year,
    phone = EXCLUDED.phone;

INSERT INTO lecturers (id, user_id, nip, nidn, name, academic_unit_id, position, phone)
VALUES
    (970, 970, '199001012020011970', '0020019001', 'Fixture Dosen TK01, M.T.', 5011, 'Dosen Pengajar', '081200000970')
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    nidn = EXCLUDED.nidn,
    academic_unit_id = EXCLUDED.academic_unit_id,
    position = EXCLUDED.position,
    phone = EXCLUDED.phone;

INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
VALUES (970, 5011, 1)
ON CONFLICT (lecturer_id, academic_unit_id) DO NOTHING;

-- ----------------------------------------------------------------------------
-- 4. Fixture unit ownership (Prodi/Jurusan responsible staff)
-- ----------------------------------------------------------------------------
UPDATE academic_units SET admin_user_id = 950 WHERE id = 501;
UPDATE academic_units SET admin_user_id = 951 WHERE id = 5011;
UPDATE academic_units SET admin_user_id = 952 WHERE id = 5012;

-- ----------------------------------------------------------------------------
-- 5. Fixture document types covering every explicit review scope
-- ----------------------------------------------------------------------------
INSERT INTO document_types
    (id, name, code, category, review_scope, academic_unit_id, requires_letter_number, description, system_placeholders, is_active)
VALUES
    (9501, 'Fixture Surat Keterangan Prodi TK01', 'FIX-PRODI-TK01', 'pejabat', 'prodi', 5011, 0, 'Routing fixture: reviewed initially by Staff TU Prodi TK01.', '["{{ttd_1}}","{{qr_verifikasi}}"]', 1),
    (9502, 'Fixture Surat Keterangan Jurusan JTK', 'FIX-JURUSAN-JTK', 'pejabat', 'jurusan', 501, 0, 'Routing fixture: reviewed initially by Staff TU Jurusan JTK.', '["{{ttd_1}}","{{qr_verifikasi}}"]', 1),
    (9503, 'Fixture Persetujuan Dosen TK01', 'FIX-DOSEN-TK01', 'langsung_dosen', 'dosen', 5011, 0, 'Routing fixture: sent directly to a chosen Dosen.', '["{{ttd}}","{{qr_verifikasi}}"]', 1)
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    category = EXCLUDED.category,
    review_scope = EXCLUDED.review_scope,
    academic_unit_id = EXCLUDED.academic_unit_id,
    requires_letter_number = EXCLUDED.requires_letter_number,
    description = EXCLUDED.description,
    system_placeholders = EXCLUDED.system_placeholders,
    is_active = EXCLUDED.is_active;

-- Pejabat fixtures keep a blueprint after the initial Staff TU review.
INSERT INTO approval_routes
    (id, document_type_id, step_order, role_type, role_label, action_type, signature_marker, assigned_user_id)
VALUES
    (9501, 9501, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
    (9502, 9501, 2, 'verifikator', 'Ketua Program Studi', 'verify', NULL, 970),
    (9503, 9501, 3, 'penandatangan', 'Ketua Jurusan', 'sign', '{{ttd_1}}', 970),
    (9504, 9502, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, NULL),
    (9505, 9502, 2, 'verifikator', 'Ketua Program Studi', 'verify', NULL, 970),
    (9506, 9502, 3, 'penandatangan', 'Ketua Jurusan', 'sign', '{{ttd_1}}', 970)
ON CONFLICT (id) DO UPDATE SET
    role_type = EXCLUDED.role_type,
    role_label = EXCLUDED.role_label,
    action_type = EXCLUDED.action_type,
    signature_marker = EXCLUDED.signature_marker,
    assigned_user_id = EXCLUDED.assigned_user_id;

-- ----------------------------------------------------------------------------
-- 6. Sinkronisasi Sequence PostgreSQL
-- ----------------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('academic_units', 'id'), COALESCE((SELECT MAX(id) FROM academic_units), 1), (SELECT MAX(id) IS NOT NULL FROM academic_units));
SELECT setval(pg_get_serial_sequence('users', 'id'), COALESCE((SELECT MAX(id) FROM users), 1), (SELECT MAX(id) IS NOT NULL FROM users));
SELECT setval(pg_get_serial_sequence('staff', 'id'), COALESCE((SELECT MAX(id) FROM staff), 1), (SELECT MAX(id) IS NOT NULL FROM staff));
SELECT setval(pg_get_serial_sequence('students', 'id'), COALESCE((SELECT MAX(id) FROM students), 1), (SELECT MAX(id) IS NOT NULL FROM students));
SELECT setval(pg_get_serial_sequence('lecturers', 'id'), COALESCE((SELECT MAX(id) FROM lecturers), 1), (SELECT MAX(id) IS NOT NULL FROM lecturers));
SELECT setval(pg_get_serial_sequence('lecturer_affiliations', 'id'), COALESCE((SELECT MAX(id) FROM lecturer_affiliations), 1), (SELECT MAX(id) IS NOT NULL FROM lecturer_affiliations));
SELECT setval(pg_get_serial_sequence('document_types', 'id'), COALESCE((SELECT MAX(id) FROM document_types), 1), (SELECT MAX(id) IS NOT NULL FROM document_types));
SELECT setval(pg_get_serial_sequence('approval_routes', 'id'), COALESCE((SELECT MAX(id) FROM approval_routes), 1), (SELECT MAX(id) IS NOT NULL FROM approval_routes));
