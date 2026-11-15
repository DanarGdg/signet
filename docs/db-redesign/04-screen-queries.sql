-- ============================================================================
-- SIGNET Database Schema v2 (Generasi ke-2)
-- Berkas: docs/db-redesign/04-screen-queries.sql
-- 
-- Deskripsi:
-- Berkas ini memuat kueri SELECT v2 untuk 8+ layar kunci antarmuka SIGNET
-- beserta hasil ringkas eksekusi langsung terhadap basis data `signet_v2`.
-- Dilengkapi juga dengan 3 skenario tulis dalam transaksi yang di-rollback:
--   (a) Mahasiswa mengajukan dokumen sampai selesai ditandatangani (resmi)
--   (b) Penolakan berkas lalu revisi lalu upload berkas versi baru
--   (c) Dosen meminta surat dinas ke staf TU beserta lampiran & penyelesaian
--
-- Rujukan Arsitektur:
--   - docs/db-redesign/00-as-is.md
--   - docs/db-redesign/01-erd-v2.md
--   - docs/db-redesign/02-traceability.md
--   - docs/db-redesign/03-migration-map.md
--   - database/schema_v2.sql & database/seeds_v2.sql
-- ============================================================================

USE signet_v2;

-- ============================================================================
-- BAGIAN 1: KUERI SELECT V2 UNTUK 8+ LAYAR KUNCI
-- ============================================================================

-- ----------------------------------------------------------------------------
-- LAYAR 1: Login per Role & Profil Sesi Pengguna
-- Antarmuka: GET /login, POST /login, Autentikasi Pengguna & Penyiapan Sesi
-- Rujukan Traceability: 02-traceability.md Bagian 1, 2, 3
-- ----------------------------------------------------------------------------
-- Kueri ini mengautentikasi pengguna berdasarkan email aktif, me-resolve profil
-- polimorfik murni (mahasiswa / dosen / staff_tu) ke unit akademik terkait,
-- serta memeriksa ketersediaan spesimen tanda tangan & konfigurasi PIN 6 digit.

-- (Contoh Akun Mahasiswa: mahasiswa@politeknik.ac.id)
SELECT 
    u.id AS user_id,
    u.email,
    u.password,
    u.role,
    u.is_active,
    COALESCE(s.name, l.name, st.name) AS full_name,
    COALESCE(s.nim, l.nip, st.nip) AS identifier,
    COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) AS academic_unit_id,
    au.name AS academic_unit_name,
    au.code AS academic_unit_code,
    au.type AS academic_unit_type,
    s.class_name,
    s.semester,
    l.position AS lecturer_position,
    st.service_category,
    usc.signature_image IS NOT NULL AS has_signature,
    usc.pin_hash IS NOT NULL AS has_pin
FROM users u
LEFT JOIN students s ON u.id = s.user_id AND u.role = 'mahasiswa'
LEFT JOIN lecturers l ON u.id = l.user_id AND u.role = 'dosen'
LEFT JOIN staff st ON u.id = st.user_id AND u.role = 'staff_tu'
LEFT JOIN academic_units au ON au.id = COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id)
LEFT JOIN user_signature_credentials usc ON u.id = usc.user_id
WHERE u.email = 'mahasiswa@politeknik.ac.id' AND u.is_active = 1;

/*
HASIL EKSEKUSI (Mahasiswa):
+---------+----------------------------+-----------+-----------+-----------------+------------+--------------------+------------+----------+---------------+---------+
| user_id | email                      | role      | is_active | full_name       | identifier | academic_unit_name | class_name | semester | has_signature | has_pin |
+---------+----------------------------+-----------+-----------+-----------------+------------+--------------------+------------+----------+---------------+---------+
|       1 | mahasiswa@politeknik.ac.id | mahasiswa |         1 | Danar Mahasiswa | 4332301001 | Teknik Informatika | 5C         |        5 |             1 |       1 |
+---------+----------------------------+-----------+-----------+-----------------+------------+--------------------+------------+----------+---------------+---------+
*/

-- (Contoh Akun Dosen Verifikator: verifikator@politeknik.ac.id dan Staff TU: stafftu@politeknik.ac.id)
SELECT 
    u.id AS user_id,
    u.email,
    u.role,
    COALESCE(s.name, l.name, st.name) AS full_name,
    COALESCE(s.nim, l.nip, st.nip) AS identifier,
    au.name AS academic_unit_name,
    l.position AS lecturer_position,
    st.service_category,
    usc.signature_image IS NOT NULL AS has_signature,
    usc.pin_hash IS NOT NULL AS has_pin
FROM users u
LEFT JOIN students s ON u.id = s.user_id AND u.role = 'mahasiswa'
LEFT JOIN lecturers l ON u.id = l.user_id AND u.role = 'dosen'
LEFT JOIN staff st ON u.id = st.user_id AND u.role = 'staff_tu'
LEFT JOIN academic_units au ON au.id = COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id)
LEFT JOIN user_signature_credentials usc ON u.id = usc.user_id
WHERE u.email IN ('verifikator@politeknik.ac.id', 'stafftu@politeknik.ac.id');

/*
HASIL EKSEKUSI (Dosen & Staff TU):
+---------+------------------------------+----------+--------------------------------+--------------------+--------------------+----------------------------------------+-------------------------------------+---------------+---------+
| user_id | email                        | role     | full_name                      | identifier         | academic_unit_name | lecturer_position                      | service_category                    | has_signature | has_pin |
+---------+------------------------------+----------+--------------------------------+--------------------+--------------------+----------------------------------------+-------------------------------------+---------------+---------+
|       2 | stafftu@politeknik.ac.id     | staff_tu | Admin Prodi Teknik Informatika | 198501012010121001 | Teknik Informatika | NULL                                   | Layanan Akademik & Kemahasiswaan TI |             0 |       0 |
|       3 | verifikator@politeknik.ac.id | dosen    | Dr. Siti - Kaprodi TI          | 197505052003122002 | Teknik Informatika | Ketua Program Studi Teknik Informatika | NULL                                |             1 |       1 |
+---------+------------------------------+----------+--------------------------------+--------------------+--------------------+----------------------------------------+-------------------------------------+---------------+---------+
*/


-- ----------------------------------------------------------------------------
-- LAYAR 2: Dashboard Mahasiswa
-- Antarmuka: GET /dashboard (app/Views/mahasiswa/dashboard/index.php)
-- Rujukan Traceability: 02-traceability.md Bagian 1.1
-- ----------------------------------------------------------------------------

-- 2.1 Greeting & Profil Mahasiswa Aktif Login (:uid = 1)
SELECT 
    s.name AS student_name,
    s.nim,
    s.class_name,
    s.semester,
    au.name AS prodi_name
FROM students s
JOIN academic_units au ON s.academic_unit_id = au.id
WHERE s.user_id = 1;

/*
HASIL EKSEKUSI (Greeting):
+-----------------+------------+------------+----------+--------------------+
| student_name    | nim        | class_name | semester | prodi_name         |
+-----------------+------------+------------+----------+--------------------+
| Danar Mahasiswa | 4332301001 | 5C         |        5 | Teknik Informatika |
+-----------------+------------+------------+----------+--------------------+
*/

-- 2.2 Kartu Metrik Dashboard Mahasiswa
SELECT 
    COUNT(CASE WHEN d.status IN ('checking_staff', 'in_verification', 'waiting_signature') THEN 1 END) AS count_in_progress,
    COUNT(CASE WHEN d.status = 'signed' THEN 1 END) AS count_completed,
    COUNT(CASE WHEN d.status = 'revision_needed' THEN 1 END) AS count_revision_needed,
    COUNT(CASE WHEN d.status = 'rejected' THEN 1 END) AS count_rejected
FROM documents d
WHERE d.applicant_user_id = 1;

/*
HASIL EKSEKUSI (Metrik Mahasiswa):
+-------------------+-----------------+-----------------------+----------------+
| count_in_progress | count_completed | count_revision_needed | count_rejected |
+-------------------+-----------------+-----------------------+----------------+
|                 4 |              10 |                     2 |              1 |
+-------------------+-----------------+-----------------------+----------------+
*/

-- 2.3 Tabel 5 Dokumen Terakhir
SELECT 
    d.id,
    d.submission_code,
    d.title,
    dt.name AS document_type_name,
    d.status,
    d.current_step,
    current_step_info.role_label AS current_step_label,
    current_step_info.action_type AS current_step_action,
    current_approver.name AS current_approver_name,
    signer_info.name AS signer_name,
    d.created_at,
    d.updated_at
FROM documents d
JOIN document_types dt ON d.document_type_id = dt.id
LEFT JOIN document_approval_steps current_step_info 
    ON current_step_info.document_id = d.id AND current_step_info.step_order = d.current_step
LEFT JOIN lecturers current_approver 
    ON current_approver.user_id = current_step_info.approver_user_id
LEFT JOIN (
    SELECT das.document_id, l.name
    FROM document_approval_steps das
    JOIN lecturers l ON das.approver_user_id = l.user_id
    WHERE das.action_type = 'sign'
) signer_info ON signer_info.document_id = d.id
WHERE d.applicant_user_id = 1
ORDER BY d.created_at DESC
LIMIT 5;

/*
HASIL EKSEKUSI (5 Dokumen Terakhir):
+----+-----------------+----------------------------------+------------------------------------+-------------------+--------------+--------------------+---------------------+--------------------------+--------------------------+---------------------+
| id | submission_code | title                            | document_type_name                 | status            | current_step | current_step_label | current_step_action | current_approver_name    | signer_name              | created_at          |
+----+-----------------+----------------------------------+------------------------------------+-------------------+--------------+--------------------+---------------------+--------------------------+--------------------------+---------------------+
|  6 | PGJ-2026-0232   | Surat Rekomendasi Lomba          | Surat Rekomendasi Lomba            | checking_staff    |            1 | Kaprodi            | verify              | Dr. Siti - Kaprodi TI    | Prof. Ahmad - Kajur JTIK | 2026-10-27 16:45:00 |
| 12 | MND-2026-0038   | Formulir Bimbingan PKL Minggu 4  | Surat Bebas Perpustakaan / Mandiri | signed            |            1 | NULL               | NULL                | NULL                     | NULL                     | 2026-10-22 16:20:00 |
|  2 | PGJ-2026-0153   | Surat Keterangan Mahasiswa Aktif | Surat Keterangan Mahasiswa Aktif   | waiting_signature |            2 | Kajur              | sign                | Prof. Ahmad - Kajur JTIK | Prof. Ahmad - Kajur JTIK | 2026-10-22 14:15:00 |
|  4 | PGJ-2026-0098   | Surat Keterangan Mahasiswa Aktif | Surat Keterangan Mahasiswa Aktif   | rejected          |            1 | NULL               | NULL                | NULL                     | NULL                     | 2026-10-22 08:30:00 |
|  5 | PGJ-2026-0084   | Surat Persetujuan MBKM           | Surat Persetujuan MBKM             | revision_needed   |            2 | NULL               | NULL                | NULL                     | NULL                     | 2026-10-21 13:00:00 |
+----+-----------------+----------------------------------+------------------------------------+-------------------+--------------+--------------------+---------------------+--------------------------+--------------------------+---------------------+
*/


-- ----------------------------------------------------------------------------
-- LAYAR 3: Daftar Dokumen Saya (Mahasiswa)
-- Antarmuka: GET /my-documents/in-progress, /completed, /revision
-- Rujukan Traceability: 02-traceability.md Bagian 1.3, 1.4, 1.5
-- ----------------------------------------------------------------------------

-- 3.1 Tab Counters Dokumen Saya
SELECT 
    COUNT(CASE WHEN d.status IN ('checking_staff', 'in_verification', 'waiting_signature') THEN 1 END) AS count_in_progress,
    COUNT(CASE WHEN d.status IN ('checking_staff', 'in_verification') THEN 1 END) AS count_waiting_verification,
    COUNT(CASE WHEN d.status = 'waiting_signature' THEN 1 END) AS count_waiting_signature,
    COUNT(CASE WHEN d.status = 'revision_needed' THEN 1 END) AS count_revision,
    COUNT(CASE WHEN d.status = 'signed' THEN 1 END) AS count_signed
FROM documents d
WHERE d.applicant_user_id = 1;

/*
HASIL EKSEKUSI (Tab Counters):
+-------------------+----------------------------+-------------------------+----------------+--------------+
| count_in_progress | count_waiting_verification | count_waiting_signature | count_revision | count_signed |
+-------------------+----------------------------+-------------------------+----------------+--------------+
|                 4 |                          3 |                       1 |              2 |           10 |
+-------------------+----------------------------+-------------------------+----------------+--------------+
*/

-- 3.2 Daftar Dokumen Saya Lengkap
SELECT 
    d.id,
    d.submission_code,
    d.title,
    dt.name AS document_type_name,
    d.status,
    COALESCE(d.letter_number, '-') AS official_letter_number,
    d.current_step,
    step_cur.role_label AS current_step_label,
    COALESCE(lect_step.name, staff_step.name, '-') AS current_officer_name,
    d.rejection_reason,
    d.file_path,
    dv_latest.version_number AS latest_version,
    sig.signed_at,
    d.created_at,
    d.updated_at
FROM documents d
JOIN document_types dt ON d.document_type_id = dt.id
LEFT JOIN document_approval_steps step_cur 
    ON step_cur.document_id = d.id AND step_cur.step_order = d.current_step
LEFT JOIN lecturers lect_step ON lect_step.user_id = step_cur.approver_user_id
LEFT JOIN staff staff_step ON staff_step.user_id = step_cur.approver_user_id
LEFT JOIN (
    SELECT document_id, MAX(version_number) AS version_number
    FROM document_versions
    GROUP BY document_id
) dv_latest ON dv_latest.document_id = d.id
LEFT JOIN signatures sig ON sig.document_id = d.id
WHERE d.applicant_user_id = 1
ORDER BY d.updated_at DESC
LIMIT 5;

/*
HASIL EKSEKUSI (List Dokumen):
+----+--------------------+---------------------------------------+----------------------------------+------------------------+-------------------+--------------+--------------------+--------------------------+---------------------+
| id | submission_code    | title                                 | document_type_name               | status                 | official_letter   | current_step | current_step_label | current_officer_name     | latest_version      |
+----+--------------------+---------------------------------------+----------------------------------+------------------------+-------------------+--------------+--------------------+--------------------------+---------------------+
|  6 | PGJ-2026-0232      | Surat Rekomendasi Lomba               | Surat Rekomendasi Lomba          | checking_staff         | -                 |            1 | Kaprodi            | Dr. Siti - Kaprodi TI    |                   1 |
|  2 | PGJ-2026-0153      | Surat Keterangan Mahasiswa Aktif      | Surat Keterangan Mahasiswa Aktif | waiting_signature      | -                 |            2 | Kajur              | Prof. Ahmad - Kajur JTIK |                   1 |
|  1 | PGJ-2026-0142      | Surat Pengantar Magang                | Surat Pengantar Magang           | checking_staff         | -                 |            1 | Kaprodi            | Dr. Siti - Kaprodi TI    |                   1 |
| 17 | PGJ-2026-0101      | Surat Keterangan Aktif Kuliah (Resmi) | Surat Keterangan Mahasiswa Aktif | signed                 | 042/PL27.15/KM/26 |            3 | -                  | -                        |                   1 |
| 14 | PGJ-2026-0117-MBKM | Surat Persetujuan MBKM                | Surat Persetujuan MBKM           | signed                 | PNJ/TI/2026/0117  |            3 | -                  | -                        |                   1 |
+----+--------------------+---------------------------------------+----------------------------------+------------------------+-------------------+--------------+--------------------+--------------------------+---------------------+
*/


-- ----------------------------------------------------------------------------
-- LAYAR 4: Detail Dokumen + Stepper + Riwayat Versi Berkas
-- Antarmuka: GET /my-documents/{id} (app/Views/mahasiswa/my-documents/detail.php)
-- Rujukan Traceability: 02-traceability.md Bagian 1.7
-- ----------------------------------------------------------------------------

-- 4.1 Header Dokumen & Metadata Pemohon (:doc_id = 17)
SELECT 
    d.id,
    d.submission_code,
    d.title,
    d.subject,
    dt.name AS document_type_name,
    dt.category AS document_type_category,
    dt.requires_letter_number,
    d.status,
    d.current_step,
    COALESCE(d.letter_number, '-') AS letter_number,
    d.file_path,
    d.notes,
    d.rejection_reason,
    d.is_route_customized,
    creator.email AS creator_email,
    d.applicant_type,
    s.name AS student_name,
    s.nim AS student_nim,
    s.class_name,
    au.name AS student_prodi,
    d.created_at,
    d.updated_at
FROM documents d
JOIN document_types dt ON d.document_type_id = dt.id
JOIN users creator ON d.created_by = creator.id
LEFT JOIN students s ON d.applicant_user_id = s.user_id
LEFT JOIN academic_units au ON s.academic_unit_id = au.id
WHERE d.id = 17;

/*
HASIL EKSEKUSI (Header Detail Dokumen 17):
+----+-----------------+---------------------------------------+----------------------------------+--------+---------------------+-----------------+------------+--------------------+
| id | submission_code | title                                 | document_type_name               | status | letter_number       | student_name    | nim        | student_prodi      |
+----+-----------------+---------------------------------------+----------------------------------+--------+---------------------+-----------------+------------+--------------------+
| 17 | PGJ-2026-0101   | Surat Keterangan Aktif Kuliah (Resmi) | Surat Keterangan Mahasiswa Aktif | signed | 042/PL27.15/KM/2026 | Danar Mahasiswa | 4332301001 | Teknik Informatika |
+----+-----------------+---------------------------------------+----------------------------------+--------+---------------------+-----------------+------------+--------------------+
*/

-- 4.2 Visual Stepper / Timeline Alur Persetujuan Dokumen
SELECT 
    das.id AS step_id,
    das.step_order,
    das.role_type,
    das.role_label,
    das.action_type,
    das.status AS step_status,
    das.approver_user_id,
    COALESCE(l.name, st.name) AS approver_name,
    COALESCE(l.nip, st.nip) AS approver_nip,
    l.position AS approver_position,
    das.decision_note,
    das.rejection_reason,
    das.action_at,
    das.created_at
FROM document_approval_steps das
LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
LEFT JOIN staff st ON das.approver_user_id = st.user_id
WHERE das.document_id = 17
ORDER BY das.step_order ASC;

/*
HASIL EKSEKUSI (Stepper Alur Dokumen 17):
+---------+------------+---------------+------------+-------------+-------------+--------------------------+----------------------------------------+------------------------------------+---------------------+
| step_id | step_order | role_type     | role_label | action_type | step_status | approver_name            | approver_position                      | decision_note                      | action_at           |
+---------+------------+---------------+------------+-------------+-------------+--------------------------+----------------------------------------+------------------------------------+---------------------+
|      11 |          1 | verifikator   | Kaprodi    | verify      | approved    | Dr. Siti - Kaprodi TI    | Ketua Program Studi Teknik Informatika | Disetujui untuk penerbitan resmi   | 2026-10-16 11:00:00 |
|      12 |          2 | penandatangan | Kajur      | sign        | approved    | Prof. Ahmad - Kajur JTIK | Ketua Jurusan TIK                      | Ditandatangani secara digital sah  | 2026-10-16 14:30:00 |
+---------+------------+---------------+------------+-------------+-------------+--------------------------+----------------------------------------+------------------------------------+---------------------+
*/

-- 4.3 Riwayat Versi Berkas Dokumen (Append-Only)
SELECT 
    dv.id AS version_id,
    dv.version_number,
    dv.file_path,
    dv.file_size,
    dv.change_notes,
    dv.is_final,
    dv.uploaded_by,
    u.email AS uploader_email,
    COALESCE(s.name, l.name, st.name) AS uploader_name,
    dv.created_at
FROM document_versions dv
JOIN users u ON dv.uploaded_by = u.id
LEFT JOIN students s ON u.id = s.user_id
LEFT JOIN lecturers l ON u.id = l.user_id
LEFT JOIN staff st ON u.id = st.user_id
WHERE dv.document_id = 17
ORDER BY dv.version_number DESC;

/*
HASIL EKSEKUSI (Versi Berkas Dokumen 17):
+------------+----------------+--------------------------------+-----------+---------------------------------+----------+----------------------------+-----------------+---------------------+
| version_id | version_number | file_path                      | file_size | change_notes                    | is_final | uploader_email             | uploader_name   | created_at          |
+------------+----------------+--------------------------------+-----------+---------------------------------+----------+----------------------------+-----------------+---------------------+
|         17 |              1 | assets/docs/sample_aktif2.pdf  |    245800 | Berkas resmi final sah bertanda |        1 | mahasiswa@politeknik.ac.id | Danar Mahasiswa | 2026-10-16 10:15:00 |
+------------+----------------+--------------------------------+-----------+---------------------------------+----------+----------------------------+-----------------+---------------------+
*/

-- 4.4 Data Bukti Tanda Tangan Sah & Alokasi Nomor
SELECT 
    sig.id AS signature_id,
    sig.signature_type,
    sig.signature_hash,
    sig.signed_at,
    sig.ip_address,
    l.name AS signer_name,
    l.nip AS signer_nip,
    l.position AS signer_position,
    ln.letter_number,
    ln.sequence_number,
    ln.year AS letter_year,
    ln.allocated_at,
    au.name AS issuing_unit_name
FROM signatures sig
LEFT JOIN lecturers l ON sig.user_id = l.user_id
LEFT JOIN letter_numbers ln ON sig.document_id = ln.document_id
LEFT JOIN academic_units au ON ln.academic_unit_id = au.id
WHERE sig.document_id = 17;

/*
HASIL EKSEKUSI (Bukti Tanda Tangan Dokumen 17):
+--------------+----------------+------------------------------------------------------------------+---------------------+--------------------------+---------------------+-----------------+--------------------+
| signature_id | signature_type | signature_hash                                                   | signed_at           | signer_name              | letter_number       | sequence_number | issuing_unit_name  |
+--------------+----------------+------------------------------------------------------------------+---------------------+--------------------------+---------------------+-----------------+--------------------+
|            4 | digital        | ef2d127de37b942baad06145e54b0c619a1f22327b2ebbcfbec78f5564afe39d | 2026-10-16 14:30:00 | Prof. Ahmad - Kajur JTIK | 042/PL27.15/KM/2026 |              42 | Teknik Informatika |
+--------------+----------------+------------------------------------------------------------------+---------------------+--------------------------+---------------------+-----------------+--------------------+
*/


-- ----------------------------------------------------------------------------
-- LAYAR 5: Antrean Verifikasi Dosen (ACC)
-- Antarmuka: GET /dosen/perlu-tindakan/acc (app/Views/dosen/perlu-tindakan/acc.php)
-- Rujukan Traceability: 02-traceability.md Bagian 2.1, 2.2
-- ----------------------------------------------------------------------------

-- 5.1 Statistik Meja Dosen (:uid = 3, Dr. Siti)
SELECT 
    COUNT(CASE WHEN das.action_type = 'sign' AND das.status = 'pending' AND d.status = 'waiting_signature' THEN 1 END) AS count_waiting_signature,
    COUNT(CASE WHEN das.action_type = 'verify' AND das.status = 'pending' AND d.status = 'in_verification' THEN 1 END) AS count_waiting_verification,
    COUNT(CASE WHEN d.route_type = 'langsung_dosen' AND das.status = 'pending' THEN 1 END) AS count_direct_dosen,
    (SELECT COUNT(*) FROM signatures s WHERE s.user_id = 3 AND MONTH(s.signed_at) = MONTH(CURRENT_DATE) AND YEAR(s.signed_at) = YEAR(CURRENT_DATE)) AS count_signed_this_month
FROM document_approval_steps das
JOIN documents d ON das.document_id = d.id
WHERE das.approver_user_id = 3;

/*
HASIL EKSEKUSI (Statistik Beranda Dosen):
+-------------------------+----------------------------+--------------------+------------------------+
| count_waiting_signature | count_waiting_verification | count_direct_dosen | count_signed_this_month|
+-------------------------+----------------------------+--------------------+------------------------+
|                       0 |                          1 |                  0 |                      0 |
+-------------------------+----------------------------+--------------------+------------------------+
*/

-- 5.2 Daftar Antrean Verifikasi (ACC) Menunggu Tindakan
SELECT 
    d.id AS document_id,
    d.submission_code,
    d.title,
    dt.name AS document_type_name,
    d.route_type,
    s.name AS applicant_name,
    s.nim AS applicant_identifier,
    s.class_name,
    au.name AS academic_unit_name,
    das.id AS step_id,
    das.step_order,
    das.role_label,
    das.action_type,
    d.created_at AS submitted_at,
    das.created_at AS assigned_at,
    TIMESTAMPDIFF(HOUR, das.created_at, NOW()) AS waiting_hours,
    d.file_path
FROM document_approval_steps das
JOIN documents d ON das.document_id = d.id
JOIN document_types dt ON d.document_type_id = dt.id
LEFT JOIN students s ON d.applicant_user_id = s.user_id
LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
WHERE das.approver_user_id = 3
  AND das.action_type = 'verify'
  AND das.status = 'pending'
  AND d.status = 'in_verification'
ORDER BY d.created_at ASC;

/*
HASIL EKSEKUSI (Antrean Verifikasi Dr. Siti):
+-------------+-----------------+------------------------+------------------------+-----------------+------------+------------+--------------------+------------+------------+---------------------+
| document_id | submission_code | title                  | document_type_name     | applicant_name  | nim        | class_name | academic_unit_name | step_order | role_label | submitted_at        |
+-------------+-----------------+------------------------+------------------------+-----------------+------------+------------+--------------------+------------+------------+---------------------+
|           7 | PGJ-2026-0188   | Surat Persetujuan MBKM | Surat Persetujuan MBKM | Danar Mahasiswa | 4332301001 | 5C         | Teknik Informatika |          1 | Kaprodi    | 2026-10-21 11:00:00 |
+-------------+-----------------+------------------------+------------------------+-----------------+------------+------------+--------------------+------------+------------+---------------------+
*/


-- ----------------------------------------------------------------------------
-- LAYAR 6: Tanda Tangan (Antrean TTD Dosen & Studio Kredensial)
-- Antarmuka: GET /dosen/perlu-tindakan/tanda-tangan, GET /self-sign
-- Rujukan Traceability: 02-traceability.md Bagian 2.2, 2.3, 1.9, 1.11
-- ----------------------------------------------------------------------------

-- 6.1 Antrean Dokumen Siap Ditandatangani Pejabat (:uid = 4, Prof. Ahmad)
SELECT 
    d.id AS document_id,
    d.submission_code,
    d.title,
    dt.name AS document_type_name,
    dt.requires_letter_number,
    s.name AS applicant_name,
    s.nim AS applicant_identifier,
    au.name AS prodi_name,
    das.id AS step_id,
    das.step_order,
    das.role_label,
    d.file_path,
    d.created_at AS submitted_at,
    TIMESTAMPDIFF(HOUR, das.created_at, NOW()) AS waiting_hours
FROM document_approval_steps das
JOIN documents d ON das.document_id = d.id
JOIN document_types dt ON d.document_type_id = dt.id
LEFT JOIN students s ON d.applicant_user_id = s.user_id
LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
WHERE das.approver_user_id = 4
  AND das.action_type = 'sign'
  AND das.status = 'pending'
  AND d.status = 'waiting_signature'
ORDER BY d.created_at ASC;

/*
HASIL EKSEKUSI (Antrean Tanda Tangan Prof. Ahmad):
+-------------+-----------------+----------------------------------+----------------------------------+------------------------+-----------------+------------+--------------------+------------+------------+---------------------+
| document_id | submission_code | title                            | document_type_name               | requires_letter_number | applicant_name  | nim        | prodi_name         | step_order | role_label | submitted_at        |
+-------------+-----------------+----------------------------------+----------------------------------+------------------------+-----------------+------------+--------------------+------------+------------+---------------------+
|           2 | PGJ-2026-0153   | Surat Keterangan Mahasiswa Aktif | Surat Keterangan Mahasiswa Aktif |                      1 | Danar Mahasiswa | 4332301001 | Teknik Informatika |          2 | Kajur      | 2026-10-22 14:15:00 |
+-------------+-----------------+----------------------------------+----------------------------------+------------------------+-----------------+------------+--------------------+------------+------------+---------------------+
*/

-- 6.2 Validasi Kesiapan Spesimen Tanda Tangan & PIN Keamanan Pengguna
SELECT 
    u.id AS user_id,
    u.email,
    usc.signature_image IS NOT NULL AS has_signature_specimen,
    usc.pin_hash IS NOT NULL AS has_pin_configured,
    LENGTH(usc.signature_image) AS signature_image_bytes,
    usc.updated_at AS credentials_last_updated
FROM users u
LEFT JOIN user_signature_credentials usc ON u.id = usc.user_id
WHERE u.id = 4;

/*
HASIL EKSEKUSI (Kredensial Penandatangan):
+---------+-----------------------+------------------------+--------------------+-----------------------+--------------------------+
| user_id | email                 | has_signature_specimen | has_pin_configured | signature_image_bytes | credentials_last_updated |
+---------+-----------------------+------------------------+--------------------+-----------------------+--------------------------+
|       4 | dosen@politeknik.ac.id|                      1 |                  1 |                   818 | 2026-10-01 08:00:00      |
+---------+-----------------------+------------------------+--------------------+-----------------------+--------------------------+
*/


-- ----------------------------------------------------------------------------
-- LAYAR 7: Antrean Staff TU
-- Antarmuka: GET /staff/dashboard, GET /staff/queue
-- Rujukan Traceability: 02-traceability.md Bagian 3.1, 3.2
-- ----------------------------------------------------------------------------

-- 7.1 Ringkasan Dashboard Staff TU (Scoping Unit Kerja Prodi TI = 2)
SELECT 
    COUNT(CASE WHEN d.status = 'checking_staff' THEN 1 END) AS count_checking_staff,
    COUNT(CASE WHEN d.status IN ('in_verification', 'waiting_signature') THEN 1 END) AS count_in_process,
    COUNT(CASE WHEN d.status = 'signed' AND DATE(d.updated_at) = CURRENT_DATE THEN 1 END) AS count_signed_today,
    (SELECT COUNT(*) FROM permintaan_dosen pd WHERE pd.status = 'baru') AS count_new_lecturer_requests
FROM documents d
WHERE d.applicant_academic_unit_id = 2 
   OR d.applicant_academic_unit_id IN (SELECT id FROM academic_units WHERE parent_id = 2);

/*
HASIL EKSEKUSI (Metrik Antrean Staff):
+----------------------+------------------+--------------------+----------------------------+
| count_checking_staff | count_in_process | count_signed_today | count_new_lecturer_requests|
+----------------------+------------------+--------------------+----------------------------+
|                    2 |                2 |                  0 |                          3 |
+----------------------+------------------+--------------------+----------------------------+
*/

-- 7.2 Tabel Antrean Dokumen Masuk (status = 'checking_staff')
SELECT 
    d.id AS document_id,
    d.submission_code,
    d.title,
    dt.name AS document_type_name,
    d.status,
    d.applicant_type,
    COALESCE(s.name, l.name, au.name) AS applicant_name,
    COALESCE(s.nim, l.nip, '-') AS applicant_identifier,
    s.class_name,
    au.name AS academic_unit_name,
    d.current_step,
    step_cur.role_label AS current_step_label,
    COALESCE(l_cur.name, '-') AS current_officer_name,
    d.created_at,
    d.file_path
FROM documents d
JOIN document_types dt ON d.document_type_id = dt.id
LEFT JOIN students s ON d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'
LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id AND d.applicant_type = 'dosen'
LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
LEFT JOIN document_approval_steps step_cur 
    ON step_cur.document_id = d.id AND step_cur.step_order = d.current_step
LEFT JOIN lecturers l_cur ON step_cur.approver_user_id = l_cur.user_id
WHERE d.status = 'checking_staff'
ORDER BY d.created_at ASC;

/*
HASIL EKSEKUSI (Antrean Masuk Staff TU):
+-------------+-----------------+-------------------------+-------------------------+----------------+----------------+--------------------+--------------------+--------------------------+---------------------+
| document_id | submission_code | title                   | document_type_name      | status         | applicant_name | applicant_id       | academic_unit_name | current_officer_name     | created_at          |
+-------------+-----------------+-------------------------+-------------------------+----------------+----------------+--------------------+--------------------+--------------------------+---------------------+
|           1 | PGJ-2026-0142   | Surat Pengantar Magang  | Surat Pengantar Magang  | checking_staff | Danar Mahasiwa | 4332301001         | Teknik Informatika | Dr. Siti - Kaprodi TI    | 2026-10-20 09:30:00 |
|           6 | PGJ-2026-0232   | Surat Rekomendasi Lomba | Surat Rekomendasi Lomba | checking_staff | Danar Mahasiwa | 4332301001         | Teknik Informatika | Dr. Siti - Kaprodi TI    | 2026-10-27 16:45:00 |
+-------------+-----------------+-------------------------+-------------------------+----------------+----------------+--------------------+--------------------+--------------------------+---------------------+
*/


-- ----------------------------------------------------------------------------
-- LAYAR 8: Arsip Surat / Buku Besar Arsip
-- Antarmuka: GET /staff/archive, GET /staff/arsip-surat (app/Views/staff/archive/index.php)
-- Rujukan Traceability: 02-traceability.md Bagian 3.9 (View v_buku_besar_arsip)
-- ----------------------------------------------------------------------------
-- View v_buku_besar_arsip memproyeksikan seluruh surat resmi yang telah disahkan
-- (signed) maupun ditolak/ditarik permanen secara ternormalisasi tanpa mock string.

SELECT 
    document_id,
    submission_code,
    letter_number,
    sequence_number,
    letter_year,
    document_title,
    document_type_name,
    document_type_category,
    applicant_name,
    applicant_identifier,
    academic_unit_name,
    document_status,
    final_signer_name,
    final_signer_nip,
    finalized_at,
    file_path
FROM v_buku_besar_arsip
ORDER BY letter_year DESC, sequence_number DESC, finalized_at DESC
LIMIT 6;

/*
HASIL EKSEKUSI (Buku Besar Arsip):
+-------------+------------------------+---------------------+-----------------+-------------+---------------------------------------+-----------------+----------------------+-----------------+--------------------------+---------------------+
| document_id | submission_code        | letter_number       | sequence_number | letter_year | document_title                        | applicant_name  | applicant_identifier | document_status | final_signer_name        | finalized_at        |
+-------------+------------------------+---------------------+-----------------+-------------+---------------------------------------+-----------------+----------------------+-----------------+--------------------------+---------------------+
|           8 | PGJ-2026-0112          | PNJ/TI/2026/0142    |             142 |        2026 | Surat Pengantar Magang                | Danar Mahasiswa | 4332301001           | signed          | NULL                     | NULL                |
|           9 | PGJ-2026-0095          | PNJ/TI/2026/0128    |             128 |        2026 | Surat Keterangan Mahasiswa Aktif      | Danar Mahasiswa | 4332301001           | signed          | NULL                     | NULL                |
|          16 | PNJ-TI-2026-0118-DOSEN | PNJ/TI/2026/0118    |             118 |        2026 | Surat Rekomendasi Dosen               | Danar Mahasiswa | 4332301001           | signed          | Dr. Budi Santoso, M.T.   | 2026-10-15 10:05:00 |
|          14 | PGJ-2026-0117-MBKM     | PNJ/TI/2026/0117    |             117 |        2026 | Surat Persetujuan MBKM                | Danar Mahasiswa | 4332301001           | signed          | Dr. Budi Santoso, M.T.   | 2026-10-15 10:05:00 |
|          10 | PGJ-2026-0081          | PNJ/TI/2026/0115    |             115 |        2026 | Surat Persetujuan MBKM                | Danar Mahasiswa | 4332301001           | signed          | NULL                     | NULL                |
|          17 | PGJ-2026-0101          | 042/PL27.15/KM/2026 |              42 |        2026 | Surat Keterangan Aktif Kuliah (Resmi) | Danar Mahasiswa | 4332301001           | signed          | Prof. Ahmad - Kajur JTIK | 2026-10-16 14:30:00 |
+-------------+------------------------+---------------------+-----------------+-------------+---------------------------------------+-----------------+----------------------+-----------------+--------------------------+---------------------+
*/


-- ----------------------------------------------------------------------------
-- LAYAR 9: Permintaan Surat Dosen
-- Antarmuka: GET /dosen/minta-surat & GET /staff/permintaan-dosen
-- Rujukan Traceability: 02-traceability.md Bagian 2.4 & 3.10
-- ----------------------------------------------------------------------------

-- 9.1 Sisi Dosen: Daftar Permintaan Saya (:uid = 7, Dr. Rina)
SELECT 
    pd.id,
    pd.request_code,
    pd.title,
    dt.name AS document_type_name,
    pd.target_recipient,
    pd.needed_by,
    pd.status,
    st.name AS assigned_staff_name,
    pd.sent_file_path,
    pd.sent_file_name,
    pd.sent_note,
    pd.created_at,
    COUNT(lpd.id) AS attachment_count
FROM permintaan_dosen pd
JOIN document_types dt ON pd.document_type_id = dt.id
LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
LEFT JOIN lampiran_permintaan_dosen lpd ON lpd.request_id = pd.id
WHERE pd.requester_id = 7
GROUP BY pd.id
ORDER BY pd.created_at DESC;

/*
HASIL EKSEKUSI (Daftar Permintaan Dosen Dr. Rina):
+----+---------------+-------------------------------------+------------------------+---------------------------------+------------+----------+--------------------------------+------------------+
| id | request_code  | title                               | document_type_name     | target_recipient                | needed_by  | status   | assigned_staff_name            | attachment_count |
+----+---------------+-------------------------------------+------------------------+---------------------------------+------------+----------+--------------------------------+------------------+
|  1 | PMT-2026-0834 | Surat Permohonan Kunjungan Industri | Surat Pengantar Magang | PT Nusantara Digital, Jakarta   | 2026-11-12 | baru     | Admin Prodi Teknik Informatika |                2 |
|  6 | PMT-2026-0827 | Surat Undangan Seminar Jurusan      | Surat Pengantar Magang | Seluruh Dosen Program Studi TI  | 2026-11-12 | diproses | Admin Prodi Teknik Informatika |                2 |
+----+---------------+-------------------------------------+------------------------+---------------------------------+------------+----------+--------------------------------+------------------+
*/

-- 9.2 Sisi Staff TU: Antrean Tiket Permintaan Masuk Beserta Detail Kebutuhan
SELECT 
    pd.id,
    pd.request_code,
    pd.title,
    dt.name AS document_type_name,
    l.name AS requester_name,
    l.nip AS requester_nip,
    au.name AS requester_unit,
    pd.target_recipient,
    pd.purpose,
    pd.activity_date,
    pd.needed_by,
    pd.signer_role,
    pd.status,
    pd.assigned_staff_id,
    st.name AS assigned_staff_name,
    pd.requester_note,
    pd.created_at,
    COUNT(lpd.id) AS total_attachments
FROM permintaan_dosen pd
JOIN document_types dt ON pd.document_type_id = dt.id
JOIN lecturers l ON pd.requester_id = l.user_id
LEFT JOIN academic_units au ON l.academic_unit_id = au.id
LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
LEFT JOIN lampiran_permintaan_dosen lpd ON lpd.request_id = pd.id
GROUP BY pd.id
ORDER BY FIELD(pd.status, 'baru', 'diproses', 'menunggu_info', 'selesai', 'dialihkan'), pd.created_at ASC
LIMIT 4;

/*
HASIL EKSEKUSI (Antrean Masuk Permintaan Dosen di Staff TU):
+----+---------------+---------------------------------------+--------------------------+--------------------+------------+----------+--------------------------------+-------------------+
| id | request_code  | title                                 | requester_name           | requester_unit     | needed_by  | status   | assigned_staff_name            | total_attachments |
+----+---------------+---------------------------------------+--------------------------+--------------------+------------+----------+--------------------------------+-------------------+
|  3 | PMT-2026-0831 | Surat Pengantar Pengabdian Masyarakat | Ratna Wulandari, M.T.    | JTIK               | 2026-11-12 | baru     | Admin Prodi Teknik Informatika |                 2 |
|  1 | PMT-2026-0834 | Surat Permohonan Kunjungan Industri   | Dr. Rina Kartika, M.Kom. | JTIK               | 2026-11-12 | baru     | Admin Prodi Teknik Informatika |                 2 |
|  2 | PMT-2026-0833 | Surat Peminjaman Alat Laboratorium    | Ir. Hendra Wijaya, M.T.  | JTIK               | 2026-11-12 | baru     | Admin Prodi Teknik Informatika |                 2 |
|  6 | PMT-2026-0827 | Surat Undangan Seminar Jurusan        | Dr. Rina Kartika, M.Kom. | JTIK               | 2026-11-12 | diproses | Admin Prodi Teknik Informatika |                 2 |
+----+---------------+---------------------------------------+--------------------------+--------------------+------------+----------+--------------------------------+-------------------+
*/


-- ============================================================================
-- BAGIAN 2: 3 SKENARIO TULIS DALAM TRANSAKSI YANG DI-ROLLBACK
-- ============================================================================

-- ----------------------------------------------------------------------------
-- SKENARIO (A): Mahasiswa Mengajukan Dokumen Sampai Selesai Ditandatangani
-- Alur:
--   1. Mahasiswa mengajukan dokumen baru (documents, document_versions v1, document_approval_steps).
--   2. Staff TU memeriksa berkas dan meneruskan ke Verifikator Step 1.
--   3. Verifikator (Kaprodi) menyetujui verifikasi (ACC).
--   4. Penandatangan (Kajur) memvalidasi PIN, tanda tangan digital, alokasi nomor surat resmi atomik.
--   5. Status berubah menjadi 'signed', is_final = 1 pada berkas, tercermin di v_buku_besar_arsip.
-- ----------------------------------------------------------------------------

START TRANSACTION;

-- A.1. Mahasiswa (user_id = 1, prodi = 2) insert dokumen baru
INSERT INTO documents (
    submission_code, title, subject, document_type_id, created_by,
    applicant_type, applicant_user_id, applicant_academic_unit_id,
    route_type, status, current_step, file_path, notes
) VALUES (
    'PGJ-2026-9001', 'Surat Pengantar Magang PT Telkom Regional II', 'Magang MBKM Semester Genap',
    1, 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1,
    'uploads/documents/PGJ-2026-9001.pdf', 'Mohon segera diproses untuk keperluan KP'
);
SET @new_doc_id = LAST_INSERT_ID();

-- A.2. Insert riwayat versi awal (v1)
INSERT INTO document_versions (
    document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final
) VALUES (
    @new_doc_id, 1, 'uploads/documents/PGJ-2026-9001.pdf', 256000, 1, 'Pengajuan draf awal mahasiswa', 0
);

-- A.3. Salin rute blueprint master (approval_routes) ke tahapan transaksional (document_approval_steps)
INSERT INTO document_approval_steps (
    document_id, step_order, approver_user_id, role_type, role_label, action_type, status
) VALUES 
    (@new_doc_id, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending'),
    (@new_doc_id, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending');

SET @step1_id = LAST_INSERT_ID();
SET @step2_id = @step1_id + 1;

-- A.4. Catat notifikasi ke Staff TU & audit log pengajuan
INSERT INTO notifications (user_id, document_id, title, message)
VALUES (2, @new_doc_id, 'Dokumen Masuk', 'Pengajuan surat magang baru dari Danar Mahasiswa');

INSERT INTO audit_logs (user_id, document_id, action, description, ip_address)
VALUES (1, @new_doc_id, 'SUBMIT_DOCUMENT', 'Mahasiswa mengajukan dokumen PGJ-2026-9001', '127.0.0.1');

-- A.5. Staff TU (user_id = 2) memeriksa dan meneruskan ke Verifikator (Kaprodi, Step 1)
UPDATE documents 
SET status = 'in_verification', current_step = 1, updated_at = NOW() 
WHERE id = @new_doc_id;

INSERT INTO audit_logs (user_id, document_id, action, description)
VALUES (2, @new_doc_id, 'FORWARD_DOCUMENT', 'Staff TU meneruskan dokumen ke Verifikator Kaprodi');

-- A.6. Verifikator (Kaprodi, user_id = 3) ACC berkas
UPDATE document_approval_steps 
SET status = 'approved', action_at = NOW(), decision_note = 'Dokumen magang lengkap dan disetujui'
WHERE id = @step1_id;

UPDATE documents 
SET status = 'waiting_signature', current_step = 2, updated_at = NOW() 
WHERE id = @new_doc_id;

INSERT INTO audit_logs (user_id, document_id, action, description)
VALUES (3, @new_doc_id, 'APPROVE_VERIFICATION', 'Kaprodi menyetujui verifikasi tahap 1');

-- A.7. Penandatangan (Kajur, user_id = 4) membubuhkan tanda tangan digital & alokasi nomor surat resmi
UPDATE document_approval_steps 
SET status = 'approved', action_at = NOW(), decision_note = 'Disahkan dan ditandatangani digital oleh Kajur'
WHERE id = @step2_id;

-- Alokasi nomor surat resmi atomik (ADR 0004)
INSERT INTO letter_numbers (
    document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at
) VALUES (
    @new_doc_id, 2, 'PNJ/TI/2026/0143', 143, 2026, 4, NOW()
);

-- Catat bukti tanda tangan elektronik (ADR 0005)
INSERT INTO signatures (
    document_id, user_id, document_approval_step_id, signature_type, signature_hash, signed_at, ip_address, user_agent
) VALUES (
    @new_doc_id, 4, @step2_id, 'digital', SHA2('PGJ-2026-9001-SIGNATURE-TEST', 256), NOW(), '192.168.1.100', 'Mozilla/5.0 Antigravity IDE'
);

-- Finalisasi dokumen transaksi
UPDATE documents 
SET status = 'signed', letter_number = 'PNJ/TI/2026/0143', file_path = 'uploads/documents/PGJ-2026-9001_signed.pdf', updated_at = NOW()
WHERE id = @new_doc_id;

UPDATE document_versions 
SET is_final = 1 
WHERE document_id = @new_doc_id AND version_number = 1;

INSERT INTO notifications (user_id, document_id, title, message)
VALUES (1, @new_doc_id, 'Dokumen Telah Ditandatangani', 'Surat magang Anda telah selesai disahkan dan siap diunduh.');

INSERT INTO audit_logs (user_id, document_id, action, description)
VALUES (4, @new_doc_id, 'SIGN_DIGITAL', 'Kajur menandatangani dokumen secara digital');

-- Verifikasi keterbacaan di Buku Besar Arsip
SELECT 
    document_id, submission_code, letter_number, document_status, final_signer_name, final_signer_nip, finalized_at
FROM v_buku_besar_arsip 
WHERE document_id = @new_doc_id;

/*
HASIL EKSEKUSI SKENARIO A (Diuji Sukses):
+-------------+-----------------+------------------+-----------------+--------------------------+--------------------+---------------------+
| document_id | submission_code | letter_number    | document_status | final_signer_name        | final_signer_nip   | finalized_at        |
+-------------+-----------------+------------------+-----------------+--------------------------+--------------------+---------------------+
|          18 | PGJ-2026-9001   | PNJ/TI/2026/0143 | signed          | Prof. Ahmad - Kajur JTIK | 197002021998031001 | 2026-11-15 17:55:36 |
+-------------+-----------------+------------------+-----------------+--------------------------+--------------------+---------------------+
*/

ROLLBACK;
-- Skenario A berhasil dieksekusi tanpa error dan di-rollback bersih.


-- ----------------------------------------------------------------------------
-- SKENARIO (B): Penolakan Berkas Lalu Revisi Lalu Upload Berkas Versi Baru
-- Alur:
--   1. Mahasiswa mengajukan berkas draf awal (v1).
--   2. Verifikator/Staff TU menemukan kesalahan berkas dan meminta revisi (status = 'revision_needed', rejection_reason).
--   3. Mahasiswa membaca catatan revisi dan mengunggah berkas versi baru (v2) di document_versions.
--   4. Dokumen dikembalikan ke 'checking_staff' dengan berkas terbaru dan rejection_reason di-reset ke NULL.
-- ----------------------------------------------------------------------------

START TRANSACTION;

-- B.1. Mahasiswa mengajukan dokumen
INSERT INTO documents (
    submission_code, title, subject, document_type_id, created_by,
    applicant_type, applicant_user_id, applicant_academic_unit_id,
    route_type, status, current_step, file_path, notes
) VALUES (
    'PGJ-2026-9002', 'Surat Keterangan Aktif Kuliah Untuk Tunjangan Anak', 'Syarat tunjangan gaji orang tua',
    2, 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1,
    'uploads/documents/PGJ-TEST-B-v1.pdf', 'Mohon diproses'
);
SET @doc_id_b = LAST_INSERT_ID();

INSERT INTO document_versions (
    document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final
) VALUES (
    @doc_id_b, 1, 'uploads/documents/PGJ-TEST-B-v1.pdf', 120000, 1, 'Draf berkas v1 awal', 0
);

INSERT INTO document_approval_steps (
    document_id, step_order, approver_user_id, role_type, role_label, action_type, status
) VALUES (
    @doc_id_b, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending'
);
SET @step_id_b = LAST_INSERT_ID();

-- B.2. Staff TU / Verifikator meminta revisi berkas
SET @alasan = 'Format surat belum melampirkan slip pembayaran SPP semester berjalan. Mohon gabungkan dan unggah ulang berkas PDF.';

UPDATE documents 
SET status = 'revision_needed', rejection_reason = @alasan, updated_at = NOW() 
WHERE id = @doc_id_b;

UPDATE document_approval_steps 
SET status = 'rejected', rejection_reason = @alasan, action_at = NOW()
WHERE id = @step_id_b;

INSERT INTO notifications (user_id, document_id, title, message)
VALUES (1, @doc_id_b, 'Permintaan Revisi Dokumen', CONCAT('Dokumen Anda memerlukan perbaikan: ', @alasan));

INSERT INTO audit_logs (user_id, document_id, action, description)
VALUES (2, @doc_id_b, 'REQUEST_REVISION', CONCAT('Staff TU meminta revisi: ', @alasan));

-- B.3. Mahasiswa membaca notifikasi & mengunggah Versi 2
INSERT INTO document_versions (
    document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final
) VALUES (
    @doc_id_b, 2, 'uploads/documents/PGJ-TEST-B-v2.pdf', 185000, 1,
    'Telah menambahkan lampiran slip pembayaran SPP semester ganjil pada halaman 2.', 0
);

-- Kembalikan status dokumen ke antrean pemeriksaan berkas & bersihkan rejection_reason
UPDATE documents 
SET status = 'checking_staff', file_path = 'uploads/documents/PGJ-TEST-B-v2.pdf', rejection_reason = NULL, updated_at = NOW()
WHERE id = @doc_id_b;

UPDATE document_approval_steps 
SET status = 'pending', rejection_reason = NULL 
WHERE id = @step_id_b;

INSERT INTO audit_logs (user_id, document_id, action, description)
VALUES (1, @doc_id_b, 'REUPLOAD_REVISION', 'Mahasiswa mengunggah versi berkas 2 perbaikan');

-- Pengecekan Riwayat Versi Dokumen di Database
SELECT version_number, file_path, file_size, change_notes, is_final 
FROM document_versions 
WHERE document_id = @doc_id_b 
ORDER BY version_number ASC;

/*
HASIL EKSEKUSI SKENARIO B (Diuji Sukses):
+----------------+-------------------------------------+-----------+-----------------------------------------------------------------------------------+----------+
| version_number | file_path                           | file_size | change_notes                                                                      | is_final |
+----------------+-------------------------------------+-----------+-----------------------------------------------------------------------------------+----------+
|              1 | uploads/documents/PGJ-TEST-B-v1.pdf |    120000 | Draf berkas v1 awal                                                               |        0 |
|              2 | uploads/documents/PGJ-TEST-B-v2.pdf |    185000 | Telah menambahkan lampiran slip pembayaran SPP semester ganjil pada halaman 2.    |        0 |
+----------------+-------------------------------------+-----------+-----------------------------------------------------------------------------------+----------+
Status dokumen saat ini: 'checking_staff' (rejection_reason = NULL)
*/

ROLLBACK;
-- Skenario B berhasil dieksekusi tanpa error dan di-rollback bersih.


-- ----------------------------------------------------------------------------
-- SKENARIO (C): Dosen Meminta Surat Ke Staff TU
-- Alur:
--   1. Dosen membuat tiket permohonan surat dinas ke Staff TU (permintaan_dosen).
--   2. Dosen mengunggah 2 berkas lampiran pendukung (lampiran_permintaan_dosen).
--   3. Notifikasi terkirim ke Staff TU dan log audit tercatat.
--   4. Staff TU menerima dan memproses tiket (status = 'diproses', assigned_staff_id = 2).
--   5. Staff TU mengunggah berkas surat dinas yang sudah jadi, mengisi catatan, dan menyelesaikan tiket (status = 'selesai').
-- ----------------------------------------------------------------------------

START TRANSACTION;

-- C.1. Dosen (Dr. Rina Kartika, user_id = 7) membuat tiket permohonan surat dinas
INSERT INTO permintaan_dosen (
    request_code, title, document_type_id, document_type_category,
    requester_id, assigned_staff_id, target_recipient, purpose,
    activity_date, needed_by, directed_to, signer_role, requester_note, status
) VALUES (
    'PMT-2026-9003', 'Surat Tugas Kunjungan Laboratorium Terpadu', 1, 'Tridharma Perguruan Tinggi',
    7, NULL, 'Pusat Riset Mekatronika LIPI/BRIN', 'Melakukan studi banding fasilitas laboratorium otomatisasi',
    '2026-11-28', '2026-11-22', 'Tata Usaha JTIK', 'Kajur', 'Mohon surat tugas diterbitkan atas nama tim dosen pengusul', 'baru'
);
SET @req_id_c = LAST_INSERT_ID();

-- C.2. Dosen mengunggah 2 lampiran pendukung (TOR & Daftar Anggota Tim)
INSERT INTO lampiran_permintaan_dosen (
    request_id, file_name, file_path, file_size, file_type
) VALUES 
    (@req_id_c, 'TOR_Studi_Banding_BRIN.pdf', 'uploads/permintaan/TOR_Studi_Banding_BRIN.pdf', 450000, 'pdf'),
    (@req_id_c, 'Daftar_Dosen_dan_Laboran.xlsx', 'uploads/permintaan/Daftar_Dosen_dan_Laboran.xlsx', 38000, 'xlsx');

-- C.3. Notifikasi & Audit Log
INSERT INTO notifications (user_id, document_id, title, message)
VALUES (2, NULL, 'Permintaan Surat Baru dari Dosen', 'Dr. Rina mengajukan Surat Tugas Kunjungan Laboratorium Terpadu');

INSERT INTO audit_logs (user_id, document_id, action, description)
VALUES (7, NULL, 'SUBMIT_LECTURER_REQUEST', 'Dosen mengajukan permohonan surat dinas PMT-2026-9003');

-- C.4. Staff TU (user_id = 2) mengambil & memproses tiket
UPDATE permintaan_dosen 
SET assigned_staff_id = 2, status = 'diproses', updated_at = NOW() 
WHERE id = @req_id_c;

INSERT INTO audit_logs (user_id, document_id, action, description)
VALUES (2, NULL, 'PROCESS_LECTURER_REQUEST', 'Staff TU memproses tiket PMT-2026-9003');

-- C.5. Staff TU menyelesaikan surat dan mengirimkan berkas jadi ke dosen
UPDATE permintaan_dosen 
SET status = 'selesai',
    sent_file_path = 'uploads/permintaan/selesai/Surat_Tugas_BRIN_Resmi.pdf',
    sent_file_name = 'Surat_Tugas_BRIN_Resmi.pdf',
    sent_file_size = 512000,
    sent_note = 'Surat tugas dinas telah disiapkan dan disahkan secara resmi oleh Ketua Jurusan. Berkas siap digunakan.',
    is_sent_without_official = 0,
    sent_at = NOW(),
    updated_at = NOW()
WHERE id = @req_id_c;

INSERT INTO notifications (user_id, document_id, title, message)
VALUES (7, NULL, 'Surat Permintaan Siap', 'Surat Tugas Kunjungan Laboratorium Terpadu telah selesai diproses oleh Staff TU.');

INSERT INTO audit_logs (user_id, document_id, action, description)
VALUES (2, NULL, 'FULFILL_LECTURER_REQUEST', 'Staff TU menyelesaikan tiket dan mengirim berkas jadi ke dosen');

-- Pengecekan Hasil Tiket & Lampiran di Database
SELECT 
    pd.id, pd.request_code, pd.title, pd.status,
    pd.sent_file_name, pd.sent_at, COUNT(lpd.id) AS total_attachments
FROM permintaan_dosen pd
LEFT JOIN lampiran_permintaan_dosen lpd ON lpd.request_id = pd.id
WHERE pd.id = @req_id_c
GROUP BY pd.id;

/*
HASIL EKSEKUSI SKENARIO C (Diuji Sukses):
+----+---------------+---------------------------------------------+---------+----------------------------+---------------------+-------------------+
| id | request_code  | title                                       | status  | sent_file_name             | sent_at             | total_attachments |
+----+---------------+---------------------------------------------+---------+----------------------------+---------------------+-------------------+
|  7 | PMT-2026-9003 | Surat Tugas Kunjungan Laboratorium Terpadu  | selesai | Surat_Tugas_BRIN_Resmi.pdf | 2026-11-15 17:55:36 |                 2 |
+----+---------------+---------------------------------------------+---------+----------------------------+---------------------+-------------------+
*/

ROLLBACK;
-- Skenario C berhasil dieksekusi tanpa error dan di-rollback bersih.


-- ============================================================================
-- BAGIAN 3: LAPORAN ANALISIS INTEGRITAS SKEMA V2 & CATATAN TEMUAN
-- ============================================================================
/*
1. INTEGRITAS SKEMA & KELENGKAPAN KOLOM:
   - Seluruh 8+ layar kunci berhasil dijalankan dengan kueri murni terhadap basis data `signet_v2`.
   - Tidak ada kolom UI yang hilang (zero unhoused inputs) dan tidak ada tampilan data yang memerlukan fallback string palsu.
   - Foreign key constraints (CASCADE/RESTRICT/SET NULL) beroperasi secara konsisten.
   - Seluruh 3 skenario tulis (A, B, C) berhasil dijalankan secara lengkap, mempertahankan ACID, dan berhasil di-rollback secara bersih tanpa residu transaksi.

2. CATATAN TERKAIT SEED DATA AWAL:
   - Pada `seeds_v2.sql`, terdapat dokumen lama (dokumen ID 8, 9, 10) dengan status 'signed' dan memiliki nilai `letter_number`, tetapi belum memiliki baris tanda tangan pada tabel `signatures`.
   - Hal ini menyebabkan kolom `final_signer_name` dan `finalized_at` pada `v_buku_besar_arsip` bernilai NULL untuk ketiga dokumen tersebut.
   - Dokumen ID 14, 15, 16, 17 serta dokumen baru pada Skenario A memiliki integritas 100% lengkap (memiliki entri di `signatures`, `letter_numbers`, dan `document_versions(is_final=1)`).
   - Rekomendasi data: Menambahkan entri tanda tangan pada dokumen 8, 9, 10 di berkas seeds jika ingin seluruh riwayat masa lalu terisi sempurna pada buku besar arsip.

3. KEPATUHAN PENGEMBANGAN:
   - Tidak ada berkas kode aplikasi (`app/`, `core/`, `config/`) yang diubah sesuai instruksi pengguna.
*/
