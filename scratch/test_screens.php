<?php
// Scratch script to test 8+ screens SELECT queries and 3 write scenarios on signet_v2

$pdo = new PDO('mysql:host=127.0.0.1;dbname=signet_v2;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

echo "Connected successfully to signet_v2\n";

function runQuery($pdo, $title, $sql, $params = []) {
    echo "========================================================\n";
    echo "TEST: $title\n";
    echo "========================================================\n";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    echo "Rows returned: " . count($rows) . "\n";
    if (count($rows) > 0) {
        print_r(array_slice($rows, 0, 3)); // show first 3 rows
    }
    echo "\n";
    return $rows;
}

// ----------------------------------------------------------------------------
// Screen 1: Login per Role & Profil Sesi
// ----------------------------------------------------------------------------
$sql_login = "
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
WHERE u.email = :email AND u.is_active = 1;
";

runQuery($pdo, "Screen 1 - Login Mahasiswa", $sql_login, ['email' => 'mahasiswa@politeknik.ac.id']);
runQuery($pdo, "Screen 1 - Login Dosen Verifikator", $sql_login, ['email' => 'verifikator@politeknik.ac.id']);
runQuery($pdo, "Screen 1 - Login Staff TU", $sql_login, ['email' => 'stafftu@politeknik.ac.id']);

// ----------------------------------------------------------------------------
// Screen 2: Dashboard Mahasiswa
// ----------------------------------------------------------------------------
$sql_dash_student = "
SELECT s.name, s.nim, s.class_name, s.semester, au.name AS prodi_name
FROM students s
JOIN academic_units au ON s.academic_unit_id = au.id
WHERE s.user_id = :uid;
";
runQuery($pdo, "Screen 2 - Dashboard Greeting Mahasiswa", $sql_dash_student, ['uid' => 1]);

$sql_dash_metrics = "
SELECT 
    COUNT(CASE WHEN d.status IN ('checking_staff', 'in_verification', 'waiting_signature') THEN 1 END) AS count_in_progress,
    COUNT(CASE WHEN d.status = 'signed' THEN 1 END) AS count_completed,
    COUNT(CASE WHEN d.status = 'revision_needed' THEN 1 END) AS count_revision_needed,
    COUNT(CASE WHEN d.status = 'rejected' THEN 1 END) AS count_rejected
FROM documents d
WHERE d.applicant_user_id = :uid;
";
runQuery($pdo, "Screen 2 - Dashboard Metrik Mahasiswa", $sql_dash_metrics, ['uid' => 1]);

$sql_dash_recent = "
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
WHERE d.applicant_user_id = :uid
ORDER BY d.created_at DESC
LIMIT 5;
";
runQuery($pdo, "Screen 2 - 5 Dokumen Terakhir Mahasiswa", $sql_dash_recent, ['uid' => 1]);

// ----------------------------------------------------------------------------
// Screen 3: Daftar Dokumen Saya
// ----------------------------------------------------------------------------
$sql_my_docs_tabs = "
SELECT 
    COUNT(CASE WHEN d.status IN ('checking_staff', 'in_verification', 'waiting_signature') THEN 1 END) AS count_in_progress,
    COUNT(CASE WHEN d.status IN ('checking_staff', 'in_verification') THEN 1 END) AS count_waiting_verification,
    COUNT(CASE WHEN d.status = 'waiting_signature' THEN 1 END) AS count_waiting_signature,
    COUNT(CASE WHEN d.status = 'revision_needed' THEN 1 END) AS count_revision,
    COUNT(CASE WHEN d.status = 'signed' THEN 1 END) AS count_signed
FROM documents d
WHERE d.applicant_user_id = :uid;
";
runQuery($pdo, "Screen 3 - Tab Counter Dokumen Saya", $sql_my_docs_tabs, ['uid' => 1]);

$sql_my_docs_list = "
SELECT 
    d.id,
    d.submission_code,
    d.title,
    dt.name AS document_type_name,
    d.status,
    d.letter_number,
    d.current_step,
    step_cur.role_label AS current_step_label,
    COALESCE(lect_step.name, staff_step.name) AS current_officer_name,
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
WHERE d.applicant_user_id = :uid
ORDER BY d.updated_at DESC;
";
runQuery($pdo, "Screen 3 - List Dokumen Saya", $sql_my_docs_list, ['uid' => 1]);

// ----------------------------------------------------------------------------
// Screen 4: Detail Dokumen + Stepper
// ----------------------------------------------------------------------------
$doc_id = 8; // PGJ-2026-0112 (signed) or doc 1 (checking_staff)
$sql_doc_detail = "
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
    d.letter_number,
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
WHERE d.id = :doc_id;
";
runQuery($pdo, "Screen 4 - Detail Dokumen Header", $sql_doc_detail, ['doc_id' => $doc_id]);

$sql_doc_stepper = "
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
WHERE das.document_id = :doc_id
ORDER BY das.step_order ASC;
";
runQuery($pdo, "Screen 4 - Visual Stepper Alur Dokumen", $sql_doc_stepper, ['doc_id' => $doc_id]);

$sql_doc_versions = "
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
WHERE dv.document_id = :doc_id
ORDER BY dv.version_number DESC;
";
runQuery($pdo, "Screen 4 - Riwayat Versi Berkas Dokumen", $sql_doc_versions, ['doc_id' => $doc_id]);

// ----------------------------------------------------------------------------
// Screen 5: Antrean Verifikasi Dosen (ACC)
// ----------------------------------------------------------------------------
$sql_dosen_stats = "
SELECT 
    COUNT(CASE WHEN das.action_type = 'sign' AND das.status = 'pending' AND d.status = 'waiting_signature' THEN 1 END) AS count_waiting_signature,
    COUNT(CASE WHEN das.action_type = 'verify' AND das.status = 'pending' AND d.status = 'in_verification' THEN 1 END) AS count_waiting_verification,
    COUNT(CASE WHEN d.route_type = 'langsung_dosen' AND das.status = 'pending' THEN 1 END) AS count_direct_dosen,
    (SELECT COUNT(*) FROM signatures s WHERE s.user_id = :uid AND MONTH(s.signed_at) = MONTH(CURRENT_DATE) AND YEAR(s.signed_at) = YEAR(CURRENT_DATE)) AS count_signed_this_month
FROM document_approval_steps das
JOIN documents d ON das.document_id = d.id
WHERE das.approver_user_id = :uid;
";
runQuery($pdo, "Screen 5 - Statistik Beranda Dosen", $sql_dosen_stats, ['uid' => 3]); // Dr. Siti

$sql_dosen_acc_queue = "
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
WHERE das.approver_user_id = :uid
  AND das.action_type = 'verify'
  AND das.status = 'pending'
  AND d.status = 'in_verification'
ORDER BY d.created_at ASC;
";
runQuery($pdo, "Screen 5 - Antrean Verifikasi (ACC) Dosen", $sql_dosen_acc_queue, ['uid' => 3]);

// ----------------------------------------------------------------------------
// Screen 6: Tanda Tangan (Antrean TTD Dosen & Studio Kredensial)
// ----------------------------------------------------------------------------
$sql_sign_queue = "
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
WHERE das.approver_user_id = :uid
  AND das.action_type = 'sign'
  AND das.status = 'pending'
  AND d.status = 'waiting_signature'
ORDER BY d.created_at ASC;
";
runQuery($pdo, "Screen 6 - Antrean Tanda Tangan Dosen", $sql_sign_queue, ['uid' => 4]); // Prof Ahmad

$sql_user_credentials = "
SELECT 
    u.id AS user_id,
    u.email,
    usc.signature_image IS NOT NULL AS has_signature_specimen,
    usc.pin_hash IS NOT NULL AS has_pin_configured,
    LENGTH(usc.signature_image) AS signature_image_bytes,
    usc.updated_at AS credentials_last_updated
FROM users u
LEFT JOIN user_signature_credentials usc ON u.id = usc.user_id
WHERE u.id = :uid;
";
runQuery($pdo, "Screen 6 - Kredensial Tanda Tangan & PIN", $sql_user_credentials, ['uid' => 4]);

// ----------------------------------------------------------------------------
// Screen 7: Antrean Staff TU
// ----------------------------------------------------------------------------
$sql_staff_metrics = "
SELECT 
    COUNT(CASE WHEN d.status = 'checking_staff' THEN 1 END) AS count_checking_staff,
    COUNT(CASE WHEN d.status IN ('in_verification', 'waiting_signature') THEN 1 END) AS count_in_process,
    COUNT(CASE WHEN d.status = 'signed' AND DATE(d.updated_at) = CURRENT_DATE THEN 1 END) AS count_signed_today,
    (SELECT COUNT(*) FROM permintaan_dosen pd WHERE pd.status = 'baru') AS count_new_lecturer_requests
FROM documents d
WHERE d.applicant_academic_unit_id = :unit_id 
   OR d.applicant_academic_unit_id IN (SELECT id FROM academic_units WHERE parent_id = :unit_id);
";
runQuery($pdo, "Screen 7 - Metrik Dashboard Staff TU", $sql_staff_metrics, ['unit_id' => 2]); // TI prodi

$sql_staff_queue = "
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
";
runQuery($pdo, "Screen 7 - Tabel Antrean Masuk Staff TU", $sql_staff_queue);

// ----------------------------------------------------------------------------
// Screen 8: Arsip Surat (Buku Besar Arsip)
// ----------------------------------------------------------------------------
$sql_archive = "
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
LIMIT 5;
";
runQuery($pdo, "Screen 8 - Buku Besar Arsip Surat (View v_buku_besar_arsip)", $sql_archive);

// ----------------------------------------------------------------------------
// Screen 9: Permintaan Surat Dosen
// ----------------------------------------------------------------------------
$sql_pmt_dosen = "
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
WHERE pd.requester_id = :uid
GROUP BY pd.id
ORDER BY pd.created_at DESC;
";
runQuery($pdo, "Screen 9 - Tiket Permintaan Sisi Dosen", $sql_pmt_dosen, ['uid' => 7]); // Dr. Rina

$sql_pmt_staff = "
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
    pd.created_at
FROM permintaan_dosen pd
JOIN document_types dt ON pd.document_type_id = dt.id
JOIN lecturers l ON pd.requester_id = l.user_id
LEFT JOIN academic_units au ON l.academic_unit_id = au.id
LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
ORDER BY FIELD(pd.status, 'baru', 'diproses', 'menunggu_info', 'selesai', 'dialihkan'), pd.created_at ASC
LIMIT 5;
";
runQuery($pdo, "Screen 9 - Antrean Permintaan Dosen Sisi Staff TU", $sql_pmt_staff);
