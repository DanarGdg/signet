<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Document extends Model {
    protected string $table = 'documents';

    /**
     * Mengambil metrik ringkasan dokumen untuk dashboard mahasiswa (Layar 2, Query 2.2).
     */
    public function getDashboardMetrics(int $userId): array {
        $sql = "
            SELECT 
                COUNT(CASE WHEN d.status IN ('checking_staff', 'in_verification', 'waiting_signature') THEN 1 END) AS count_in_progress,
                COUNT(CASE WHEN d.status = 'signed' AND d.route_type <> 'tanda_tangan_mandiri' THEN 1 END) AS count_completed,
                COUNT(CASE WHEN d.status = 'rejected' THEN 1 END) AS count_rejected
            FROM {$this->table} d
            WHERE d.applicant_user_id = :user_id
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch() ?: [];

        $rejectedCount = (int) ($row['count_rejected'] ?? 0);

        return [
            'count_in_progress'     => (int) ($row['count_in_progress'] ?? 0),
            'count_completed'       => (int) ($row['count_completed'] ?? 0),
            'count_revision_needed' => 0,
            'count_rejected'        => $rejectedCount,
            'in_progress'           => (int) ($row['count_in_progress'] ?? 0),
            'completed'             => (int) ($row['count_completed'] ?? 0),
            'revision'              => $rejectedCount,
            'revision_needed'       => 0,
            'action_needed'         => 0,
            'rejected'              => $rejectedCount,
        ];
    }

    /**
     * Helper SQL untuk menyusun ekspresi kolom `assigned_staff_name` ("Posisi Saat Ini")
     * secara konsisten antara tabel Beranda, Dalam Proses, dan Detail Dokumen.
     */
    private function buildAssignedStaffNameSql(bool $includeRejectedStep = false): string {
        $tuRoleLabelExpr = "
            CASE
                WHEN dt.review_scope = 'jurusan' THEN
                    TRIM(CONCAT('Admin Jurusan ',
                        CASE
                            WHEN COALESCE(CASE WHEN au.type = 'jurusan' THEN au.name ELSE au_parent.name END, dt_au.name, au.name, '') LIKE 'Jurusan %'
                            THEN SUBSTRING(COALESCE(CASE WHEN au.type = 'jurusan' THEN au.name ELSE au_parent.name END, dt_au.name, au.name, ''), 9)
                            ELSE COALESCE(CASE WHEN au.type = 'jurusan' THEN au.name ELSE au_parent.name END, dt_au.name, au.name, '')
                        END
                    ))
                ELSE
                    TRIM(CONCAT('Admin Prodi ', COALESCE(au.name, dt_au.name, '')))
            END
        ";

        if (!$includeRejectedStep) {
            return "
                CASE
                    WHEN d.status = 'checking_staff' THEN {$tuRoleLabelExpr}
                    ELSE COALESCE(lect_step.name, staff_step.name, step_cur.role_label, '-')
                END AS assigned_staff_name
            ";
        }

        return "
            CASE
                WHEN d.status = 'checking_staff' THEN {$tuRoleLabelExpr}
                WHEN d.status = 'rejected' THEN
                    CASE
                        WHEN step_rej.role_type = 'staff_tu' AND lect_rej.user_id IS NULL AND staff_rej.user_id IS NULL THEN {$tuRoleLabelExpr}
                        ELSE COALESCE(lect_rej.name, staff_rej.name, step_rej.role_label, lect_step.name, staff_step.name, step_cur.role_label, '-')
                    END
                ELSE COALESCE(lect_step.name, staff_step.name, step_cur.role_label, '-')
            END AS assigned_staff_name
        ";
    }

    /**
     * Membangun klausa LEFT JOIN subquery penandatangan teragregasi per dokumen
     * agar dokumen dengan beberapa langkah TTD tidak terduplikasi pada daftar.
     */
    private function buildSignerInfoJoinSql(): string {
        return "
            LEFT JOIN (
                SELECT das.document_id,
                       STRING_AGG(
                           COALESCE(l.name, st.name),
                           ', '
                           ORDER BY das.step_order ASC
                       ) AS name
                FROM document_approval_steps das
                LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
                LEFT JOIN staff st ON das.approver_user_id = st.user_id
                WHERE das.action_type = 'sign'
                GROUP BY das.document_id
            ) signer_info ON signer_info.document_id = d.id
        ";
    }

    /**
     * Mengambil daftar dokumen terbaru yang diajukan oleh mahasiswa tertentu (Layar 2, Query 2.3).
     */
    public function getRecentByUser(int $userId, int $limit = 5): array {
        $progressSql = $this->buildProgressSelectSql();
        $assignedStaffSql = $this->buildAssignedStaffNameSql(true);
        $signerInfoSql = $this->buildSignerInfoJoinSql();
        $sql = "
            SELECT 
                d.id,
                d.submission_code,
                d.submission_code AS tracking_number,
                d.title,
                dt.name AS document_type_name,
                d.status,
                d.route_type,
                d.current_step,
                {$progressSql},
                COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
                step_cur.role_label AS current_step_label,
                step_cur.action_type AS current_step_action,
                {$assignedStaffSql},
                COALESCE(signer_info.name, '-') AS target_signer_name,
                d.created_at,
                d.updated_at
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users u_app ON d.applicant_user_id = u_app.id
            LEFT JOIN students s_app ON u_app.id = s_app.user_id
            LEFT JOIN lecturers l_app ON u_app.id = l_app.user_id
            LEFT JOIN staff sf_app ON u_app.id = sf_app.user_id
            LEFT JOIN academic_units au ON au.id = COALESCE(d.applicant_academic_unit_id, s_app.academic_unit_id, l_app.academic_unit_id, sf_app.academic_unit_id)
            LEFT JOIN academic_units au_parent ON au.parent_id = au_parent.id
            LEFT JOIN academic_units dt_au ON dt.academic_unit_id = dt_au.id
            LEFT JOIN document_approval_steps step_cur 
                ON step_cur.document_id = d.id
               AND (
                   (d.status = 'checking_staff' AND step_cur.step_order = 0)
                   OR (d.status != 'checking_staff' AND step_cur.step_order = d.current_step)
               )
            LEFT JOIN lecturers lect_step 
                ON lect_step.user_id = step_cur.approver_user_id
            LEFT JOIN staff staff_step 
                ON staff_step.user_id = step_cur.approver_user_id
            LEFT JOIN document_approval_steps step_rej
                ON step_rej.id = (
                    SELECT das_r.id
                    FROM document_approval_steps das_r
                    WHERE das_r.document_id = d.id AND das_r.status = 'rejected'
                    ORDER BY das_r.step_order ASC
                    LIMIT 1
                )
            LEFT JOIN lecturers lect_rej ON lect_rej.user_id = step_rej.approver_user_id
            LEFT JOIN staff staff_rej ON staff_rej.user_id = step_rej.approver_user_id
            {$signerInfoSql}
            LEFT JOIN letter_numbers ln ON d.id = ln.document_id
            WHERE d.applicant_user_id = :user_id
              AND (d.status != 'draft' OR d.created_by = :user_id_draft)
            ORDER BY d.created_at DESC
            LIMIT :limit
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':user_id_draft', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Memverifikasi keabsahan dokumen persuratan institusi pada antarmuka publik
     * melalui pencarian submission_code, letter_number, atau signature_hash terhadap basis data signet_v2.
     *
     * @param string $code
     * @return array|null
     */
    public function verifyPublicDocument(string $code): ?array {
        $cleanCode = trim($code);
        if ($cleanCode === '') {
            return null;
        }

        // Jika input berupa URL verifikasi penuh (/verification?code=... atau /verifikasi?code=...), ekstrak parameter code
        if (stripos($cleanCode, 'verification?code=') !== false || stripos($cleanCode, 'verifikasi?code=') !== false) {
            $parsedUrl = parse_url($cleanCode);
            if (!empty($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);
                if (!empty($queryParams['code'])) {
                    $cleanCode = trim((string) $queryParams['code']);
                }
            }
        }

        $codeNoSuffix = preg_replace('/-[A-Z0-9]{4}$/i', '', $cleanCode);
        $slashCode = str_replace('-', '/', $cleanCode);
        $slashNoSuffix = str_replace('-', '/', $codeNoSuffix);
        $hyphenCode = str_replace('/', '-', $cleanCode);
        $cleanLower = strtolower($cleanCode);

        $sql = "
            SELECT d.id,
                   d.submission_code,
                   d.submission_code AS tracking_number,
                   d.title,
                   d.subject,
                   d.document_type_id,
                   d.applicant_user_id,
                   d.applicant_type,
                   d.applicant_academic_unit_id,
                   d.route_type,
                   d.status,
                   d.current_step,
                   d.file_path,
                   d.notes,
                   d.created_at,
                   d.updated_at,
                   dt.name AS document_type_name,
                   dt.category AS document_type_category,
                   COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
                   CASE
                       WHEN d.applicant_type = 'unit_internal' THEN COALESCE(au_sub.name, sf.name, '-')
                       ELSE COALESCE(s.name, l.name, sf.name, '-')
                   END AS submitter_name,
                   COALESCE(s.nim, l.nip, sf.nip, '-') AS submitter_nim,
                   COALESCE(su.email, '-') AS submitter_email,
                   COALESCE(au_sub.name, '-') AS submitter_unit,
                   au_sub.type AS submitter_unit_type,
                   au_parent.name AS submitter_parent_unit,
                   COALESCE(signer.name, sig_l.name, s.name, l.name, '-') AS signer_name,
                   COALESCE(signer.nip, sig_l.nip, s.nim, l.nip, '-') AS signer_nip,
                   COALESCE(signer.position, '-') AS signer_role,
                   COALESCE(usc_signer.signature_image, usc_sig.signature_image) AS signer_signature,
                   COALESCE(signer_au.name, au_sub.name) AS signer_unit,
                   COALESCE(st.name, '-') AS staff_name,
                   COALESCE(das_tu_staff.name, das_tu_user.email, '-') AS verifier_staff_name,
                   dv_final.file_path AS final_file_path,
                   COALESCE(sig_final.signature_hash, sig.signature_hash) AS signature_hash,
                   COALESCE(sig_final.signed_at, sig.signed_at, d.updated_at) AS signed_at,
                   COALESCE(sig_final.signature_type, sig.signature_type) AS signature_type
            FROM {$this->table} d
            LEFT JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users su ON d.applicant_user_id = su.id
            LEFT JOIN students s ON su.id = s.user_id
            LEFT JOIN lecturers l ON su.id = l.user_id
            LEFT JOIN staff sf ON su.id = sf.user_id
            LEFT JOIN academic_units au_sub ON COALESCE(d.applicant_academic_unit_id, s.academic_unit_id, l.academic_unit_id, sf.academic_unit_id) = au_sub.id
            LEFT JOIN academic_units au_parent ON au_sub.parent_id = au_parent.id
            LEFT JOIN letter_numbers ln ON d.id = ln.document_id
            LEFT JOIN (
                SELECT dv1.document_id, dv1.file_path
                FROM document_versions dv1
                JOIN (
                    SELECT document_id, MAX(version_number) AS max_ver
                    FROM document_versions
                    WHERE is_final = 1
                    GROUP BY document_id
                ) dv2 ON dv1.document_id = dv2.document_id AND dv1.version_number = dv2.max_ver
            ) dv_final ON d.id = dv_final.document_id
            LEFT JOIN (
                SELECT d1.document_id, d1.approver_user_id
                FROM document_approval_steps d1
                JOIN (
                    SELECT document_id, MAX(id) AS max_id
                    FROM document_approval_steps
                    WHERE step_order = 0 OR role_type = 'staff_tu'
                    GROUP BY document_id
                ) d2 ON d1.id = d2.max_id
            ) das_tu ON d.id = das_tu.document_id
            LEFT JOIN staff das_tu_staff ON das_tu.approver_user_id = das_tu_staff.user_id
            LEFT JOIN users das_tu_user ON das_tu.approver_user_id = das_tu_user.id
            LEFT JOIN signatures sig ON d.id = sig.document_id
            LEFT JOIN (
                SELECT s1.*
                FROM signatures s1
                JOIN (
                    SELECT document_id, MAX(id) AS max_id
                    FROM signatures
                    GROUP BY document_id
                ) s2 ON s1.id = s2.max_id
            ) sig_final ON d.id = sig_final.document_id
            LEFT JOIN lecturers sig_l ON COALESCE(sig_final.user_id, sig.user_id) = sig_l.user_id
            LEFT JOIN user_signature_credentials usc_sig ON COALESCE(sig_final.user_id, sig.user_id) = usc_sig.user_id
            LEFT JOIN document_approval_steps das_sign ON das_sign.document_id = d.id AND das_sign.action_type = 'sign'
            LEFT JOIN lecturers signer ON das_sign.approver_user_id = signer.user_id
            LEFT JOIN academic_units signer_au ON signer.academic_unit_id = signer_au.id
            LEFT JOIN user_signature_credentials usc_signer ON das_sign.approver_user_id = usc_signer.user_id
            LEFT JOIN staff st ON d.created_by = st.user_id
            WHERE d.submission_code IN (:c1, :c2, :c3, :c4, :c5)
               OR d.letter_number IN (:c6, :c7, :c8, :c9, :c10)
               OR ln.letter_number IN (:c11, :c12, :c13, :c14, :c15)
               OR sig.signature_hash = :c_hash
               OR LOWER(sig.signature_hash) = :c_hash_lower
            ORDER BY d.id DESC
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'c1'            => $cleanCode,
            'c2'            => $codeNoSuffix,
            'c3'            => $slashCode,
            'c4'            => $slashNoSuffix,
            'c5'            => $hyphenCode,
            'c6'            => $cleanCode,
            'c7'            => $codeNoSuffix,
            'c8'            => $slashCode,
            'c9'            => $slashNoSuffix,
            'c10'           => $hyphenCode,
            'c11'           => $cleanCode,
            'c12'           => $codeNoSuffix,
            'c13'           => $slashCode,
            'c14'           => $slashNoSuffix,
            'c15'           => $hyphenCode,
            'c_hash'        => $cleanCode,
            'c_hash_lower'  => $cleanLower,
        ]);

        $doc = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $doc ?: null;
    }

    /**
     * Backward-compatibility wrapper untuk pencarian verifikasi dokumen.
     */
    public function findForVerification(string $code): ?array {
        return $this->verifyPublicDocument($code);
    }

    /**
     * Mengambil riwayat verifikasi berjenjang untuk dokumen tertentu (Layar 4, Stepper v2).
     */
    public function getVerificationSteps(int $documentId): array {
        $sql = "
            SELECT das.id,
                   das.document_id,
                   das.step_order,
                   das.approver_user_id AS verifier_id,
                   das.role_type,
                   das.role_label,
                   das.action_type,
                   das.signature_marker,
                   CASE 
                       WHEN das.status = 'pending' AND das.role_type = 'staff_tu' AND d.status = 'checking_staff' THEN 'active'
                       WHEN das.status = 'pending' AND das.step_order = d.current_step AND d.status IN ('in_verification', 'waiting_signature') THEN 'active'
                       ELSE das.status 
                   END AS status,
                   das.status AS raw_status,
                   das.decision_note AS notes,
                   das.rejection_reason,
                   das.action_at,
                   das.created_at,
                   COALESCE(l.name, st.name, u.email, '-') AS verifier_name,
                   l.position AS verifier_position,
                   COALESCE(l.nip, st.nip, '-') AS verifier_nip,
                   au.name AS verifier_unit
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            LEFT JOIN users u ON das.approver_user_id = u.id
            LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
            LEFT JOIN staff st ON das.approver_user_id = st.user_id
            LEFT JOIN academic_units au ON COALESCE(l.academic_unit_id, st.academic_unit_id) = au.id
            WHERE das.document_id = :doc_id
            ORDER BY das.step_order ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil riwayat tanda tangan digital untuk dokumen tertentu (Layar 4, Query 4.4).
     */
    public function getSignatures(int $documentId): array {
        $sql = "
            SELECT s.*,
                   COALESCE(l.name, st.name, sf.name, 'Penandatangan') AS signer_name,
                   u.role AS signer_role,
                   COALESCE(l.nip, st.nim, sf.nip, '-') AS signer_nip,
                   usc.signature_image AS signature_image,
                   au.name AS signer_unit,
                   ln.letter_number,
                   ln.sequence_number,
                   ln.year AS letter_year,
                   ln.allocated_at
            FROM signatures s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN staff sf ON u.id = sf.user_id
            LEFT JOIN academic_units au ON COALESCE(l.academic_unit_id, st.academic_unit_id, sf.academic_unit_id) = au.id
            LEFT JOIN user_signature_credentials usc ON u.id = usc.user_id
            LEFT JOIN letter_numbers ln ON s.document_id = ln.document_id
            WHERE s.document_id = :doc_id
            ORDER BY s.signed_at ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil tahapan alur persetujuan terformat untuk Stepper Timeline View Detail Dokumen.
     */
    public function getApprovalSteps(int $documentId, int $currentStep = 1, string $rawStatus = ''): array {
        $sql = "
            SELECT 
                das.id AS step_id,
                das.step_order,
                das.role_type,
                das.role_label,
                das.action_type,
                das.status AS raw_step_status,
                das.approver_user_id,
                COALESCE(l.name, st.name) AS approver_name,
                COALESCE(l.nip, st.nip) AS approver_nip,
                l.position AS approver_position,
                dt.review_scope,
                das.decision_note,
                das.rejection_reason,
                das.action_at,
                das.created_at
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
            LEFT JOIN staff st ON das.approver_user_id = st.user_id
            WHERE das.document_id = :doc_id
            ORDER BY das.step_order ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['doc_id' => $documentId]);
        $rawSteps = $stmt->fetchAll();

        $steps = [];
        $terminalOrHalted = ['signed', 'rejected', 'withdrawn'];
        foreach ($rawSteps as $st) {
            $stepOrder = (int) $st['step_order'];
            $isStaffTu = ($st['role_type'] === 'staff_tu' || $stepOrder === 0);

            if ($isStaffTu) {
                $action = 'review';
            } else {
                $action = match ($st['action_type']) {
                    'verify' => 'approve',
                    'sign'   => 'sign',
                    default  => $st['action_type'] === 'review' ? 'review' : 'approve',
                };
            }

            if ($st['raw_step_status'] === 'approved') {
                $viewStatus = 'done';
            } elseif ($st['raw_step_status'] === 'rejected') {
                $viewStatus = 'rejected';
            } else {
                if (in_array($rawStatus, ['rejected', 'withdrawn'], true)) {
                    $viewStatus = 'stopped';
                } elseif (in_array($rawStatus, $terminalOrHalted, true)) {
                    $viewStatus = 'pending';
                } elseif ($isStaffTu) {
                    $viewStatus = ($rawStatus === 'checking_staff') ? 'active' : 'pending';
                } elseif ($rawStatus !== 'checking_staff' && $stepOrder === $currentStep) {
                    $viewStatus = 'active';
                } else {
                    $viewStatus = 'pending';
                }
            }

            $steps[] = [
                'step_order'    => (int) $st['step_order'],
                'action'        => $action,
                'status'        => $viewStatus,
                'reviewer_type' => $isStaffTu ? (($st['review_scope'] ?? '') === 'jurusan' ? 'admin_jurusan' : 'admin_prodi') : null,
                'role_label'    => $st['role_label'],
                'position_name' => $st['role_label'],
                'holder_name'   => $st['approver_name'],
                'actor_name'    => $st['approver_name'],
                'assigned_name' => $st['approver_name'],
                'acted_at'      => $st['action_at'],
                'note'          => $st['decision_note'],
                'approver_nip'  => $st['approver_nip'],
            ];
        }
        return $steps;
    }

    /**
     * Mengambil dokumen berstatus aktif (Dalam Proses) (Layar 3, Query 3.2).
     */
    private function buildProgressSelectSql(): string {
        return "
            CASE
                WHEN d.route_type = 'tanda_tangan_mandiri' THEN 1
                ELSE (SELECT COUNT(*) FROM document_approval_steps das_cnt WHERE das_cnt.document_id = d.id)
            END AS total_steps,
            CASE
                WHEN d.route_type = 'tanda_tangan_mandiri' THEN 1
                WHEN d.status = 'checking_staff' THEN 1
                WHEN d.status = 'signed' THEN (SELECT COUNT(*) FROM document_approval_steps das_cnt WHERE das_cnt.document_id = d.id)
                WHEN d.status IN ('rejected', 'withdrawn') THEN (
                    SELECT COUNT(*) FROM document_approval_steps das_pos
                    WHERE das_pos.document_id = d.id
                      AND das_pos.step_order <= COALESCE(
                          (SELECT MIN(das_r.step_order) FROM document_approval_steps das_r WHERE das_r.document_id = d.id AND das_r.status = 'rejected'),
                          d.current_step
                      )
                )
                ELSE (
                    SELECT COUNT(*) FROM document_approval_steps das_pos
                    WHERE das_pos.document_id = d.id AND das_pos.step_order <= d.current_step
                )
            END AS current_step_display
        ";
    }

    /**
     * Ekspresi SQL untuk menentukan apakah dokumen ditolak oleh pejabat non-Staff TU
     * (Verifikator/Penandatangan) atau oleh pemeriksa awal Staff TU (ADR-0020).
     */
    private function buildRejectedByPejabatConditionSql(): string {
        return "(
            EXISTS(
                SELECT 1
                FROM document_approval_steps das_pej
                WHERE das_pej.document_id = d.id
                  AND das_pej.status = 'rejected'
                  AND das_pej.role_type != 'staff_tu'
            )
            OR (
                NOT EXISTS(
                    SELECT 1
                    FROM document_approval_steps das_any_rej
                    WHERE das_any_rej.document_id = d.id
                      AND das_any_rej.status = 'rejected'
                )
                AND (d.current_step > 1 OR d.route_type = 'langsung_dosen')
            )
        )";
    }

    /**
     * Mengambil dokumen dalam proses (Layar 2).
     */
    public function getInProgress(int $userId, string $status = 'all', ?string $search = null, ?int $typeId = null): array {
        $progressSql = $this->buildProgressSelectSql();
        $assignedStaffSql = $this->buildAssignedStaffNameSql(false);
        $signerInfoSql = $this->buildSignerInfoJoinSql();
        $sql = "
            SELECT d.id, 
                   d.submission_code,
                   d.submission_code AS tracking_number,
                   d.title,
                   dt.name AS document_type_name,
                   dt.category AS document_category,
                   d.status,
                   d.current_step,
                   {$progressSql},
                   (d.route_type = 'langsung_dosen') AS is_direct_to_lecturer,
                   {$assignedStaffSql},
                   COALESCE(signer_info.name, '-') AS target_signer_name,
                   d.created_at,
                   d.updated_at
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users u_app ON d.applicant_user_id = u_app.id
            LEFT JOIN students s_app ON u_app.id = s_app.user_id
            LEFT JOIN lecturers l_app ON u_app.id = l_app.user_id
            LEFT JOIN staff sf_app ON u_app.id = sf_app.user_id
            LEFT JOIN academic_units au ON au.id = COALESCE(d.applicant_academic_unit_id, s_app.academic_unit_id, l_app.academic_unit_id, sf_app.academic_unit_id)
            LEFT JOIN academic_units au_parent ON au.parent_id = au_parent.id
            LEFT JOIN academic_units dt_au ON dt.academic_unit_id = dt_au.id
            LEFT JOIN document_approval_steps step_cur 
                ON step_cur.document_id = d.id
               AND (
                   (d.status = 'checking_staff' AND step_cur.step_order = 0)
                   OR (d.status != 'checking_staff' AND step_cur.step_order = d.current_step)
               )
            LEFT JOIN lecturers lect_step ON lect_step.user_id = step_cur.approver_user_id
            LEFT JOIN staff staff_step ON staff_step.user_id = step_cur.approver_user_id
            {$signerInfoSql}
            WHERE d.applicant_user_id = :user_id
              AND d.status IN ('checking_staff', 'in_verification', 'waiting_signature')
        ";
        $params = ['user_id' => $userId];

        if ($status !== 'all') {
            $statusMap = [
                'submitted'         => 'checking_staff',
                'checking_staff'    => 'checking_staff',
                'in_verification'   => 'in_verification',
                'waiting_signature' => 'waiting_signature',
            ];
            if (isset($statusMap[$status])) {
                $sql .= " AND d.status = :status";
                $params['status'] = $statusMap[$status];
            }
        }

        if (!empty($search)) {
            $sql .= " AND (d.title ILIKE :search_title OR d.submission_code ILIKE :search_code)";
            $params['search_title'] = "%{$search}%";
            $params['search_code']  = "%{$search}%";
        }

        if (!empty($typeId)) {
            $sql .= " AND d.document_type_id = :type_id";
            $params['type_id'] = $typeId;
        }

        $sql .= " ORDER BY d.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Menghitung jumlah dokumen per tab status Dalam Proses (Layar 3, Query 3.1).
     */
    public function getStatusCounts(int $userId): array {
        $sql = "
            SELECT 
                COUNT(CASE WHEN d.status IN ('checking_staff', 'in_verification', 'waiting_signature') THEN 1 END) AS count_all,
                COUNT(CASE WHEN d.status = 'checking_staff' THEN 1 END) AS count_checking_staff,
                COUNT(CASE WHEN d.status = 'in_verification' THEN 1 END) AS count_in_verification,
                COUNT(CASE WHEN d.status = 'waiting_signature' THEN 1 END) AS count_waiting_signature
            FROM {$this->table} d
            WHERE d.applicant_user_id = :user_id
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch() ?: [];

        $all = (int) ($row['count_all'] ?? 0);
        $checking = (int) ($row['count_checking_staff'] ?? 0);
        $inVerif = (int) ($row['count_in_verification'] ?? 0);
        $waitingSign = (int) ($row['count_waiting_signature'] ?? 0);

        return [
            'all'               => $all,
            'submitted'         => $checking,
            'checking_staff'    => $checking,
            'in_verification'   => $inVerif,
            'waiting_signature' => $waitingSign,
        ];
    }

    /**
     * Mengambil dokumen berstatus ditolak permanen (Layar 3 & 4 — ADR-0020).
     */
    public function getRevisions(int $userId, ?string $filterRole = 'all', ?string $search = null): array {
        $progressSql = $this->buildProgressSelectSql();
        $isPejabatSql = $this->buildRejectedByPejabatConditionSql();
        $sql = "
            SELECT d.id, 
                   d.submission_code,
                   d.submission_code AS tracking_number,
                   d.title,
                   dt.name AS document_type_name,
                   d.status,
                   d.current_step,
                   {$progressSql},
                   COALESCE(lect_rej.name, staff_rej.name, das_rej.role_label, 'Admin Prodi') AS rejected_by_name,
                   COALESCE(lect_rej.name, staff_rej.name, das_rej.role_label, 'Admin Prodi') AS assigned_staff_name,
                   COALESCE(das_rej.action_at, d.updated_at) AS rejected_at,
                   d.rejection_reason,
                   d.file_path,
                   d.created_at,
                   d.updated_at
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN document_approval_steps das_rej 
                ON das_rej.id = COALESCE(
                    (SELECT das_r.id FROM document_approval_steps das_r WHERE das_r.document_id = d.id AND das_r.status = 'rejected' ORDER BY das_r.step_order ASC LIMIT 1),
                    (SELECT das_c.id FROM document_approval_steps das_c WHERE das_c.document_id = d.id AND das_c.step_order = d.current_step LIMIT 1)
                )
            LEFT JOIN lecturers lect_rej ON lect_rej.user_id = das_rej.approver_user_id
            LEFT JOIN staff staff_rej ON staff_rej.user_id = das_rej.approver_user_id
            WHERE d.applicant_user_id = :user_id
              AND d.status = 'rejected'
        ";
        $params = ['user_id' => $userId];

        if ($filterRole === 'pemeriksa') {
            $sql .= " AND NOT {$isPejabatSql}";
        } elseif ($filterRole === 'pejabat') {
            $sql .= " AND {$isPejabatSql}";
        }

        if (!empty($search)) {
            $sql .= " AND (d.title ILIKE :search_title OR d.submission_code ILIKE :search_code)";
            $params['search_title'] = "%{$search}%";
            $params['search_code']  = "%{$search}%";
        }

        $sql .= " ORDER BY d.updated_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Menghitung total dokumen ditolak per filter tab (Oleh Pemeriksa vs Oleh Pejabat).
     */
    public function getRevisionCounts(int $userId): array {
        $isPejabatSql = $this->buildRejectedByPejabatConditionSql();
        $sql = "
            SELECT 
                COUNT(*) AS total_all,
                SUM(CASE WHEN NOT {$isPejabatSql} THEN 1 ELSE 0 END) AS total_pemeriksa,
                SUM(CASE WHEN {$isPejabatSql} THEN 1 ELSE 0 END) AS total_pejabat
            FROM {$this->table} d
            WHERE d.applicant_user_id = :user_id
              AND d.status = 'rejected'
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $res = $stmt->fetch() ?: [];
        return [
            'all'       => (int) ($res['total_all'] ?? 0),
            'pemeriksa' => (int) ($res['total_pemeriksa'] ?? 0),
            'pejabat'   => (int) ($res['total_pejabat'] ?? 0),
        ];
    }

    /**
     * Mengambil dokumen selesai / disahkan (Layar 3).
     */
    public function getCompleted(int $userId, ?string $category = 'semua', ?string $search = null, ?string $period = 'all', ?int $typeId = null): array {
        $signerInfoSql = $this->buildSignerInfoJoinSql();
        $sql = "
            SELECT d.id, 
                   d.submission_code,
                   d.submission_code AS tracking_number,
                   d.title,
                   dt.name AS document_type_name,
                   dt.category AS document_category,
                   tpl_cat.category_label AS template_category_label,
                   COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
                   COALESCE(verifier_info.name, '-') AS assigned_staff_name,
                   COALESCE(signer_info.name, '-') AS target_signer_name,
                   d.created_at,
                   d.updated_at
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN (
                SELECT document_type_id, MAX(category_label) AS category_label
                FROM document_templates
                WHERE is_active = 1 AND category_label IS NOT NULL
                GROUP BY document_type_id
            ) tpl_cat ON tpl_cat.document_type_id = dt.id
            LEFT JOIN letter_numbers ln ON d.id = ln.document_id
            {$signerInfoSql}
            LEFT JOIN (
                SELECT das_v.document_id,
                       STRING_AGG(
                           COALESCE(lect_v.name, staff_v.name),
                           ', '
                           ORDER BY das_v.step_order ASC
                       ) AS name
                FROM document_approval_steps das_v
                LEFT JOIN lecturers lect_v ON lect_v.user_id = das_v.approver_user_id
                LEFT JOIN staff staff_v ON staff_v.user_id = das_v.approver_user_id
                WHERE das_v.action_type = 'verify'
                  AND das_v.role_type != 'staff_tu'
                GROUP BY das_v.document_id
            ) verifier_info ON verifier_info.document_id = d.id
            WHERE d.applicant_user_id = :user_id
              AND d.status = 'signed'
              AND d.route_type != 'tanda_tangan_mandiri'
        ";
        $params = ['user_id' => $userId];

        if (!empty($period) && $period !== 'all') {
            if ($period === '30_days') {
                $sql .= " AND d.created_at >= NOW() - INTERVAL '30 days'";
            } elseif ($period === 'older') {
                $sql .= " AND d.created_at < NOW() - INTERVAL '30 days'";
            }
        }

        if (!empty($typeId)) {
            $sql .= " AND d.document_type_id = :type_id";
            $params['type_id'] = $typeId;
        }

        if (!empty($search)) {
            $sql .= " AND (
                d.title ILIKE :search_title
                OR d.submission_code ILIKE :search_code
                OR COALESCE(d.letter_number, '') ILIKE :search_letter
                OR COALESCE(ln.letter_number, '') ILIKE :search_ln_letter
            )";
            $params['search_title']     = "%{$search}%";
            $params['search_code']      = "%{$search}%";
            $params['search_letter']    = "%{$search}%";
            $params['search_ln_letter'] = "%{$search}%";
        }

        $sql .= " ORDER BY d.updated_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $normalizedCat = strtolower(trim((string) ($category ?? 'semua')));
        if ($normalizedCat !== '' && $normalizedCat !== 'semua') {
            $rows = array_values(array_filter($rows, static function (array $row) use ($normalizedCat): bool {
                $badge = DocumentTemplate::resolveCategoryBadge(
                    (string) ($row['document_type_name'] ?? ''),
                    (string) ($row['document_category'] ?? ''),
                    isset($row['template_category_label']) ? (string) $row['template_category_label'] : null
                );
                return strtolower($badge) === $normalizedCat
                    || strtolower((string) ($row['document_category'] ?? '')) === $normalizedCat;
            }));
        }

        return $rows;
    }

    /**
     * Mengambil dokumen tanda tangan mandiri yang telah disahkan (Layar 3).
     */
    public function getSelfSigned(int $userId, ?string $period = 'all', ?string $search = null, ?int $typeId = null): array {
        $sql = "
            SELECT d.id, 
                   d.submission_code,
                   d.submission_code AS tracking_number,
                   d.title,
                   d.document_type_id,
                   dt.name AS document_type_name,
                   COALESCE(ln.letter_number, d.letter_number, d.submission_code) AS letter_number,
                   d.status,
                   d.file_path,
                   latest_ver.file_size,
                   d.created_at,
                   d.updated_at
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN letter_numbers ln ON d.id = ln.document_id
            LEFT JOIN (
                SELECT dv1.document_id, dv1.file_size
                FROM document_versions dv1
                JOIN (
                    SELECT document_id, MAX(version_number) AS max_v
                    FROM document_versions
                    GROUP BY document_id
                ) dv2 ON dv1.document_id = dv2.document_id AND dv1.version_number = dv2.max_v
            ) latest_ver ON d.id = latest_ver.document_id
            WHERE d.applicant_user_id = :user_id
              AND d.route_type = 'tanda_tangan_mandiri'
              AND d.status = 'signed'
        ";
        $params = ['user_id' => $userId];

        if ($period === '30_days') {
            $sql .= " AND d.created_at >= NOW() - INTERVAL '30 days'";
        } elseif ($period === 'older') {
            $sql .= " AND d.created_at < NOW() - INTERVAL '30 days'";
        }

        if (!empty($typeId)) {
            $sql .= " AND d.document_type_id = :type_id";
            $params['type_id'] = $typeId;
        }

        if (!empty($search)) {
            $sql .= " AND (d.title ILIKE :search_title OR d.submission_code ILIKE :search_code)";
            $params['search_title'] = "%{$search}%";
            $params['search_code']  = "%{$search}%";
        }

        $sql .= " ORDER BY d.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil detail lengkap dokumen beserta data relasi unit, user, dan jenis dokumen (Layar 4, Query 4.1).
     */
    public function getDetailById(int $documentId, int $userId): ?array {
        $sql = "
            SELECT d.id, 
                   d.submission_code,
                   d.submission_code AS tracking_number,
                   d.submission_code AS code,
                   d.title,
                   d.subject,
                   dt.name AS document_type_name,
                   dt.category AS document_type_category,
                   dt.category AS document_category,
                   dt.requires_letter_number,
                   d.status AS raw_status,
                   d.current_step,
                   COALESCE(ln.letter_number, d.letter_number) AS letter_number,
                   COALESCE(ln.letter_number, d.letter_number) AS document_number,
                   COALESCE(NULLIF(d.file_path, ''), latest_ver.file_path) AS file_path,
                   CASE
                       WHEN NULLIF(d.file_path, '') IS NOT NULL AND d.file_path IS DISTINCT FROM latest_ver.file_path
                           THEN NULL
                       ELSE latest_ver.file_size
                   END AS file_size,
                   latest_ver.version_number,
                   d.notes,
                   d.rejection_reason,
                   d.rejection_reason AS reject_reason,
                   d.is_route_customized,
                   d.is_route_customized AS route_customized,
                   d.route_type,
                   d.created_by,
                   d.applicant_type,
                   d.applicant_user_id,
                   d.applicant_user_id AS student_id,
                   COALESCE(s.name, l.name, sf.name, 'Mahasiswa') AS student_name,
                   COALESCE(s.name, l.name, sf.name, 'Mahasiswa') AS submitter_name,
                   COALESCE(s.nim, l.nip, sf.nip, '-') AS student_nim,
                   COALESCE(s.nim, l.nip, sf.nip, '-') AS submitter_nim,
                   s.class_name,
                   s.semester,
                   au.name AS prodi_name,
                   au.name AS unit_name,
                   au.name AS student_prodi,
                   CASE WHEN au.type = 'jurusan' THEN au.name ELSE au_parent.name END AS jurusan_name,
                   COALESCE(sig.signed_at, d.updated_at) AS completed_at,
                   d.created_at,
                   d.created_at AS submitted_at,
                   d.updated_at
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users u ON d.applicant_user_id = u.id
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff sf ON u.id = sf.user_id
            LEFT JOIN academic_units au ON COALESCE(s.academic_unit_id, l.academic_unit_id, sf.academic_unit_id, d.applicant_academic_unit_id) = au.id
            LEFT JOIN academic_units au_parent ON au.parent_id = au_parent.id
            LEFT JOIN letter_numbers ln ON d.id = ln.document_id
            LEFT JOIN (
                SELECT document_id, MAX(signed_at) AS signed_at
                FROM signatures
                GROUP BY document_id
            ) sig ON d.id = sig.document_id
            LEFT JOIN (
                SELECT dv1.document_id, dv1.file_path, dv1.file_size, dv1.version_number
                FROM document_versions dv1
                JOIN (
                    SELECT document_id, MAX(version_number) AS max_v
                    FROM document_versions
                    GROUP BY document_id
                ) dv2 ON dv1.document_id = dv2.document_id AND dv1.version_number = dv2.max_v
            ) latest_ver ON d.id = latest_ver.document_id
            WHERE d.id = :id AND ((d.applicant_user_id = :uid AND d.status != 'draft') OR d.created_by = :uid2)
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentId, 'uid' => $userId, 'uid2' => $userId]);
        $doc = $stmt->fetch();
        if (!$doc) {
            return null;
        }

        // Mapping status v2 untuk konsumsi view detail (signetStatusBadge & alur)
        $statusMap = [
            'draft'             => 'draft',
            'checking_staff'    => 'under_review',
            'in_verification'   => 'awaiting_approval',
            'waiting_signature' => 'awaiting_signature',
            'signed'            => 'completed',
            'rejected'          => 'rejected',
            'withdrawn'         => 'withdrawn',
        ];
        $doc['status'] = $statusMap[$doc['raw_status']] ?? $doc['raw_status'];

        $redirectStmt = $this->db->prepare("
            SELECT COALESCE(l.name, u.email, 'Dosen') AS actor_name,
                   al.description,
                   al.created_at
            FROM audit_logs al
            JOIN users u ON u.id = al.user_id
            LEFT JOIN lecturers l ON l.user_id = u.id
            WHERE al.document_id = :doc_id
              AND al.action = 'FORWARD_DOCUMENT'
              AND u.role = 'dosen'
            ORDER BY al.id DESC
            LIMIT 1
        ");
        $redirectStmt->execute(['doc_id' => $documentId]);
        $redirectRow = $redirectStmt->fetch(\PDO::FETCH_ASSOC);

        if ($redirectRow) {
            $desc = (string) ($redirectRow['description'] ?? '');
            $prefix = 'Dosen mengalihkan dokumen ke Staff TU: ';
            $reason = str_starts_with($desc, $prefix) ? trim(substr($desc, strlen($prefix))) : $desc;
            $doc['redirected_to_tu']    = true;
            $doc['redirect_actor_name'] = (string) ($redirectRow['actor_name'] ?? 'Dosen');
            $doc['redirect_reason']     = $reason;
            $doc['redirected_at']       = $redirectRow['created_at'] ?? null;
        } elseif (str_contains((string) ($doc['notes'] ?? ''), '[Dialihkan ke TU oleh Dosen]:')) {
            $doc['redirected_to_tu'] = true;
            if (preg_match('/\[Dialihkan ke TU oleh Dosen\]:\s*(.+)$/m', (string) $doc['notes'], $m)) {
                $doc['redirect_reason'] = trim($m[1]);
            }
        }

        if (($doc['raw_status'] ?? '') === 'withdrawn') {
            $withdrawStmt = $this->db->prepare("
                SELECT COALESCE(st.name, l.name, u.email, 'Staff TU') AS actor_name,
                       al.description,
                       al.created_at
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id
                LEFT JOIN staff st ON st.user_id = u.id
                LEFT JOIN lecturers l ON l.user_id = u.id
                WHERE al.document_id = :doc_id
                  AND al.action = 'WITHDRAW_DOCUMENT'
                ORDER BY al.id DESC
                LIMIT 1
            ");
            $withdrawStmt->execute(['doc_id' => $documentId]);
            $withdrawRow = $withdrawStmt->fetch(\PDO::FETCH_ASSOC);

            $doc['withdrawn_at'] = $withdrawRow['created_at'] ?? ($doc['updated_at'] ?? null);
            $doc['withdrawn_reason'] = trim((string) ($doc['rejection_reason'] ?? '')) !== ''
                ? (string) $doc['rejection_reason']
                : (string) ($withdrawRow['description'] ?? '');
            if ($withdrawRow && !empty($withdrawRow['actor_name'])) {
                $doc['withdrawn_by_name'] = (string) $withdrawRow['actor_name'];
            }
        }

        return $doc;
    }

    /**
     * Klausa cakupan jenis dokumen untuk Staff TU Jurusan (ADR-0018):
     * hanya mencakup review_scope 'jurusan' milik Jurusan itu sendiri atau global (NULL),
     * serta dokumen Pengalihan ke Staff TU dengan Subjek Pemohon Dosen/Unit Kelembagaan.
     *
     * @param array<string, int> $params
     */
    private function jurusanReviewScopeClause(int $jurusanUnitId, array &$params): string {
        $params['scope_owner_unit'] = $jurusanUnitId;

        return "(
                    (
                        dt.review_scope = 'jurusan'
                        AND (
                            dt.academic_unit_id = :scope_owner_unit
                            OR dt.academic_unit_id IS NULL
                        )
                    )
                    OR (
                        d.route_type = 'pejabat'
                        AND dt.review_scope = 'dosen'
                        AND d.applicant_type IN ('dosen', 'unit_internal')
                    )
                )";
    }

    /**
     * Klausa cakupan jenis dokumen untuk Staff TU Program Studi (ADR-0018):
     * mencakup review_scope 'prodi' milik Prodi itu sendiri, global (NULL), Jurusan induknya,
     * serta dokumen Pengalihan ke Staff TU dengan Subjek Pemohon Mahasiswa.
     *
     * @param array<string, int> $params
     */
    private function prodiReviewScopeClause(int $prodiUnitId, array &$params): string {
        $params['scope_owner_unit']    = $prodiUnitId;
        $params['scope_parent_lookup'] = $prodiUnitId;

        return "(
                    (
                        dt.review_scope = 'prodi'
                        AND (
                            dt.academic_unit_id = :scope_owner_unit
                            OR dt.academic_unit_id IS NULL
                            OR dt.academic_unit_id = (
                                SELECT parent_id FROM academic_units
                                WHERE id = :scope_parent_lookup AND type = 'prodi'
                            )
                        )
                    )
                    OR (
                        d.route_type = 'pejabat'
                        AND dt.review_scope = 'dosen'
                        AND d.applicant_type = 'mahasiswa'
                    )
                )";
    }

    /**
     * Predikat tunggal kewenangan Staff TU atas sebuah dokumen.
     *
     * Aturan (lihat review_scope pada document_types):
     * - prodi  : hanya dokumen mahasiswa Prodi tersebut, dengan jenis milik Prodi/Jurusan induknya/global.
     * - jurusan: hanya jenis milik Jurusan tersebut, untuk mahasiswa Jurusan itu atau Prodi anaknya.
     * - dosen  : tidak pernah menjadi kewenangan Staff TU (kecuali bila sudah dialihkan oleh dosen ke jalur pejabat).
     *
     * @param array<string, int> $params
     */
    private function staffScopePredicate(string $unitType, int $academicUnitId, array &$params): string {
        if ($academicUnitId <= 0) {
            return ' AND 1 = 0';
        }

        $effectiveUnit = 'COALESCE(d.applicant_academic_unit_id, s.academic_unit_id, l.academic_unit_id)';

        $params['scope_applicant_unit'] = $academicUnitId;

        if (strtolower($unitType) === 'jurusan') {
            $params['scope_parent_unit'] = $academicUnitId;
            $dtScopeClause = $this->jurusanReviewScopeClause($academicUnitId, $params);
            return " AND {$dtScopeClause}
                      AND (
                          {$effectiveUnit} = :scope_applicant_unit
                          OR {$effectiveUnit} IN (
                              SELECT child.id FROM academic_units child
                              WHERE child.parent_id = :scope_parent_unit
                          )
                      )";
        }

        $dtScopeClause = $this->prodiReviewScopeClause($academicUnitId, $params);
        return " AND {$dtScopeClause}
                  AND {$effectiveUnit} = :scope_applicant_unit";
    }

    /**
     * Cari dokumen berdasarkan Kode Pengajuan (submission_code).
     */
    public function findBySubmissionCode(string $submissionCode): ?array {
        $code = trim($submissionCode);
        if ($code === '') {
            return null;
        }
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE submission_code = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Memeriksa apakah pengguna ditugaskan sebagai verifikator/penandatangan pada tahapan persetujuan dokumen.
     */
    public function userIsAssignedApprover(int $documentId, int $userId): bool {
        if ($documentId <= 0 || $userId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare("
            SELECT 1 FROM document_approval_steps
            WHERE document_id = :doc_id AND approver_user_id = :uid
            LIMIT 1
        ");
        $stmt->execute(['doc_id' => $documentId, 'uid' => $userId]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Memeriksa apakah Dosen pernah mengalihkan dokumen ini ke Staff TU (Pengalihan ke Staff TU, ADR-0014).
     */
    public function userForwardedDocumentToStaff(int $documentId, int $userId): bool {
        if ($documentId <= 0 || $userId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare("
            SELECT 1 FROM audit_logs
            WHERE document_id = :doc_id
              AND user_id = :uid
              AND action = 'FORWARD_DOCUMENT'
            LIMIT 1
        ");
        $stmt->execute(['doc_id' => $documentId, 'uid' => $userId]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Memeriksa apakah dokumen berada dalam kewenangan Staff TU yang login.
     *
     * Selaras dengan ADR-0010, ADR-0013, dan Archive::buildUnitScopeClause():
     * - Pembuat dokumen (created_by) selalu diizinkan (early return).
     * - Untuk pratinjau/unduhan ($enforceQueueScope = false):
     *   - Dokumen arsip (signed/rejected/withdrawn/waiting_signature) dengan Subjek Pemohon Dosen
     *     atau unit_internal dalam Jurusan induk, maupun Subjek Pemohon Mahasiswa prodi sendiri
     *     (atau prodi anak bagi Staff TU Jurusan), dapat diakses tanpa dibatasi review_scope.
     * - Untuk pemeriksaan/mutasi antrean ($enforceQueueScope = true) atau status non-arsip:
     *   - Isolasi unit prodi dan predikat review_scope tetap ditegakkan secara ketat.
     */
    public function staffCanAccessDocument(int $documentId, int $staffUserId, bool $enforceQueueScope = false): bool {
        if ($documentId <= 0 || $staffUserId <= 0) {
            return false;
        }

        // 1. Staff TU pembuat dokumen selalu memiliki hak akses (early return, misal pratinjau draf surat dari tiket dosen/internal)
        $stmtCreator = $this->db->prepare("
            SELECT 1 FROM {$this->table}
            WHERE id = :doc_id AND created_by = :staff_user_id
            LIMIT 1
        ");
        $stmtCreator->execute(['doc_id' => $documentId, 'staff_user_id' => $staffUserId]);
        if ($stmtCreator->fetchColumn() !== false) {
            return true;
        }

        $unitInfo = $this->resolveStaffUnitInfo($staffUserId);
        if ($unitInfo === null) {
            return false;
        }

        $unitType  = $unitInfo['unit_type'];
        $unitId    = $unitInfo['unit_id'];
        $jurusanId = $unitInfo['jurusan_id'];

        $params = ['doc_id' => $documentId];
        $archiveStatusesSql = "d.status IN ('signed', 'rejected', 'withdrawn', 'waiting_signature')";
        $queueStatusesSql   = "d.status IN ('submitted', 'checking_staff')";

        if ($unitType === 'jurusan') {
            if ($jurusanId <= 0) {
                return false;
            }
            $params['scope_jurusan_id_1'] = $jurusanId;
            $params['scope_jurusan_id_2'] = $jurusanId;

            $jurusanReviewScope = $this->jurusanReviewScopeClause($jurusanId, $params);
            $scopeCondition = $enforceQueueScope
                ? $jurusanReviewScope
                : "(({$archiveStatusesSql} OR (d.applicant_type IN ('dosen', 'unit_internal') AND NOT ({$queueStatusesSql}) AND dt.review_scope != 'dosen')) OR ({$jurusanReviewScope}))";

            $accessPredicate = "
                (au_scope.id = :scope_jurusan_id_1 OR au_scope.parent_id = :scope_jurusan_id_2)
                AND ({$scopeCondition})
            ";
        } else {
            if ($unitId <= 0 || $jurusanId <= 0) {
                return false;
            }

            $params['scope_unit_id'] = $unitId;
            $prodiReviewScope = $this->prodiReviewScopeClause($unitId, $params);

            if ($enforceQueueScope) {
                $accessPredicate = "
                    au_scope.id = :scope_unit_id
                    AND ({$prodiReviewScope})
                ";
            } else {
                $params['scope_non_mhs_unit_id'] = $unitId;
                $params['scope_jurusan_id_1']    = $jurusanId;
                $params['scope_jurusan_id_2']    = $jurusanId;
                $accessPredicate = "
                    (
                        {$archiveStatusesSql}
                        AND (
                            (d.applicant_type = 'mahasiswa' AND au_scope.id = :scope_non_mhs_unit_id)
                            OR (
                                d.applicant_type IN ('dosen', 'unit_internal')
                                AND (au_scope.id = :scope_jurusan_id_1 OR au_scope.parent_id = :scope_jurusan_id_2)
                            )
                        )
                    )
                    OR (
                        d.applicant_type IN ('dosen', 'unit_internal')
                        AND NOT ({$queueStatusesSql})
                        AND dt.review_scope != 'dosen'
                        AND au_scope.id = :scope_non_mhs_unit_id
                    )
                    OR (
                        au_scope.id = :scope_unit_id
                        AND ({$prodiReviewScope})
                    )
                ";
            }
        }

        // Rekan Staff TU dalam Jurusan induk yang sama dapat mengakses/pratinjau dokumen resmi
        // yang tertaut ke Tiket Permintaan Dosen (tidak berlaku untuk lingkup antrean pemeriksaan ketat).
        if (!$enforceQueueScope && $jurusanId > 0) {
            $linkedPredicate = PermintaanDosen::buildTargetUnitScopePredicate([$jurusanId], $params, 'pd', 'req_l', 'linked_req_jurusan');
            $accessPredicate = "({$accessPredicate}) OR EXISTS (
                SELECT 1
                FROM permintaan_dosen pd
                JOIN lecturers req_l ON req_l.user_id = pd.requester_id
                WHERE pd.related_document_id = d.id
                  AND {$linkedPredicate}
            )";
        }

        $sql = "
            SELECT d.id
            FROM {$this->table} d
            JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN students s ON s.user_id = d.applicant_user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON l.user_id = d.applicant_user_id AND d.applicant_type = 'dosen'
            LEFT JOIN academic_units au_scope ON au_scope.id = COALESCE(d.applicant_academic_unit_id, s.academic_unit_id, l.academic_unit_id)
            WHERE d.id = :doc_id
              AND d.route_type NOT IN ('tanda_tangan_mandiri', 'langsung_dosen')
              AND d.status != 'draft'
              AND ({$accessPredicate})
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Menyelesaikan unit efektif dan Jurusan induk Staff TU, atau null bila tidak terhubung/tidak aktif.
     *
     * @return array{unit_id:int, unit_type:string, jurusan_id:int}|null
     */
    private function resolveStaffUnitInfo(int $staffUserId): ?array {
        $stmt = $this->db->prepare("
            SELECT au.id AS unit_id, au.type AS unit_type, au.parent_id
            FROM staff st
            JOIN users u ON u.id = st.user_id
            JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE st.user_id = :uid AND u.role = 'staff_tu' AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->execute(['uid' => $staffUserId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            // Dukungan ADR 0009: unit dapat menunjuk admin_user_id tanpa baris staff.
            $stmt = $this->db->prepare("
                SELECT au.id AS unit_id, au.type AS unit_type, au.parent_id
                FROM academic_units au
                JOIN users u ON u.id = au.admin_user_id
                WHERE au.admin_user_id = :uid AND u.role = 'staff_tu' AND u.is_active = 1
                LIMIT 1
            ");
            $stmt->execute(['uid' => $staffUserId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        }

        if (!$row) {
            return null;
        }

        $unitType = strtolower(trim((string) ($row['unit_type'] ?? '')));
        if (!in_array($unitType, ['prodi', 'jurusan'], true)) {
            return null;
        }

        $unitId = (int) ($row['unit_id'] ?? 0);
        $jurusanId = $unitType === 'jurusan' ? $unitId : (int) ($row['parent_id'] ?? 0);

        return [
            'unit_id'    => $unitId,
            'unit_type'  => $unitType,
            'jurusan_id' => $jurusanId,
        ];
    }

    /**
     * Label peran pemohon yang ramah pengguna berdasarkan applicant_type.
     */
    public static function applicantRoleLabel(string $applicantType): string {
        return match ($applicantType) {
            'dosen'     => 'Dosen',
            'mahasiswa' => 'Mahasiswa',
            default     => 'Pemohon',
        };
    }

    /**
     * Menormalisasi parameter tab antrean Staff TU ke daftar whitelist yang sah.
     */
    public static function normalizeStaffQueueTab(string $tab): string {
        $allowed = ['needs_review', 'in_progress', 'completed', 'rejected'];
        return in_array($tab, $allowed, true) ? $tab : 'needs_review';
    }

    /**
     * Membangun klausa WHERE bersama dan parameter untuk getStaffQueue() serta countStaffQueue().
     *
     * @return array{sql: string, params: array<string, mixed>}
     */
    private function buildStaffQueueWhere(int $academicUnitId, string $unitType, string $tab, ?string $search, ?int $typeId, ?int $excludeCreatedBy): array {
        $normalizedTab = self::normalizeStaffQueueTab($tab);
        $sql = '';
        $params = [];

        if ($excludeCreatedBy !== null) {
            $sql .= " AND (d.created_by IS NULL OR d.created_by != :exclude_created_by)";
            $params['exclude_created_by'] = $excludeCreatedBy;
        }

        $sql .= $this->staffScopePredicate($unitType, $academicUnitId, $params);

        if ($normalizedTab === 'needs_review') {
            $sql .= " AND d.status = 'checking_staff'";
        } elseif ($normalizedTab === 'in_progress') {
            $sql .= " AND d.status IN ('in_verification', 'waiting_signature')";
        } elseif ($normalizedTab === 'completed') {
            $sql .= " AND d.status = 'signed'";
        } elseif ($normalizedTab === 'rejected') {
            $sql .= " AND d.status = 'rejected'";
        }

        if ($search !== null && trim($search) !== '') {
            $escapedSearch = '%' . addcslashes(trim($search), '%_\\') . '%';
            $sql .= " AND (d.title ILIKE :s1 OR d.submission_code ILIKE :s2 OR s.name ILIKE :s3 OR l.name ILIKE :s4 OR s.nim ILIKE :s5 OR l.nip ILIKE :s6)";
            $params['s1'] = $escapedSearch;
            $params['s2'] = $escapedSearch;
            $params['s3'] = $escapedSearch;
            $params['s4'] = $escapedSearch;
            $params['s5'] = $escapedSearch;
            $params['s6'] = $escapedSearch;
        }

        if (!empty($typeId)) {
            $sql .= " AND d.document_type_id = :type_id";
            $params['type_id'] = $typeId;
        }

        return ['sql' => $sql, 'params' => $params];
    }

    /**
     * Menghitung total antrean dokumen untuk paginasi Staff TU.
     */
    public function countStaffQueue(int $academicUnitId, string $unitType = 'prodi', string $tab = 'needs_review', ?string $search = null, ?int $typeId = null, ?int $excludeCreatedBy = null): int {
        $where = $this->buildStaffQueueWhere($academicUnitId, $unitType, $tab, $search, $typeId, $excludeCreatedBy);
        $sql = "
            SELECT COUNT(*)
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id AND d.applicant_type = 'dosen'
            WHERE 1=1
            {$where['sql']}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($where['params']);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil antrean dokumen untuk Staff TU berdasarkan unit akademik & tab status (v2).
     */
    public function getStaffQueue(int $academicUnitId, string $unitType = 'prodi', string $tab = 'needs_review', ?string $search = null, ?int $typeId = null, ?int $excludeCreatedBy = null, ?int $limit = null, int $offset = 0, string $sort = 'newest'): array {
        $progressSql = $this->buildProgressSelectSql();
        $where = $this->buildStaffQueueWhere($academicUnitId, $unitType, $tab, $search, $typeId, $excludeCreatedBy);
        $orderDir = ($sort === 'oldest') ? 'ASC' : 'DESC';

        $sql = "
            SELECT 
                d.id,
                d.submission_code,
                d.submission_code AS tracking_number,
                d.title,
                dt.name AS document_type_name,
                d.status,
                d.route_type,
                d.current_step,
                {$progressSql},
                d.applicant_type,
                COALESCE(s.name, l.name, au.name, 'Pemohon') AS student_name,
                COALESCE(s.name, l.name, au.name, 'Pemohon') AS applicant_name,
                COALESCE(s.nim, l.nip, '-') AS student_nim,
                COALESCE(s.nim, l.nip, '-') AS applicant_identifier,
                s.semester AS student_semester,
                COALESCE(s.class_name, '-') AS student_class,
                COALESCE(au.name, '-') AS student_prodi,
                COALESCE(au.name, '-') AS academic_unit_name,
                COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
                d.rejection_reason,
                d.file_path,
                d.created_at,
                d.updated_at
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id AND d.applicant_type = 'dosen'
            LEFT JOIN academic_units au ON au.id = COALESCE(d.applicant_academic_unit_id, s.academic_unit_id, l.academic_unit_id)
            LEFT JOIN letter_numbers ln ON d.id = ln.document_id
            WHERE 1=1
            {$where['sql']}
            ORDER BY d.created_at {$orderDir}, d.id {$orderDir}
        ";

        $params = $where['params'];
        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT :q_limit OFFSET :q_offset";
        }

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val, is_int($val) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        if ($limit !== null && $limit > 0) {
            $stmt->bindValue(':q_limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':q_offset', max(0, $offset), \PDO::PARAM_INT);
        }
        $stmt->execute();
        $documents = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($documents)) {
            return [];
        }

        $docIds = array_column($documents, 'id');
        $stepsByDoc = [];
        $hasStaffTuByDoc = [];
        if (!empty($docIds)) {
            $inPlaceholders = implode(',', array_fill(0, count($docIds), '?'));
            $tuStmt = $this->db->prepare("
                SELECT DISTINCT document_id
                FROM document_approval_steps
                WHERE document_id IN ($inPlaceholders)
                  AND role_type = 'staff_tu'
            ");
            $tuStmt->execute($docIds);
            while ($tuRow = $tuStmt->fetch(\PDO::FETCH_ASSOC)) {
                $hasStaffTuByDoc[(int)$tuRow['document_id']] = true;
            }

            $stepSql = "
                SELECT das.id,
                       das.document_id,
                       das.step_order,
                       das.approver_user_id AS verifier_id,
                       das.role_type,
                       das.role_label,
                       das.action_type,
                       CASE 
                           WHEN das.status = 'pending' AND das.step_order = d.current_step AND d.status IN ('in_verification', 'waiting_signature') THEN 'active'
                           ELSE das.status 
                       END AS status,
                       das.status AS raw_status,
                       das.decision_note AS notes,
                       das.rejection_reason,
                       das.action_at,
                       das.created_at,
                       COALESCE(l.name, st.name, 'Pejabat') AS verifier_name,
                       l.position AS verifier_position,
                       COALESCE(l.nip, st.nip, '-') AS verifier_nip,
                       au.name AS verifier_unit
                FROM document_approval_steps das
                JOIN documents d ON das.document_id = d.id
                LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
                LEFT JOIN staff st ON das.approver_user_id = st.user_id
                LEFT JOIN academic_units au ON COALESCE(l.academic_unit_id, st.academic_unit_id) = au.id
                WHERE das.document_id IN ($inPlaceholders)
                  AND das.step_order > 0
                  AND das.role_type != 'staff_tu'
                ORDER BY das.step_order ASC
            ";
            $stepStmt = $this->db->prepare($stepSql);
            $stepStmt->execute($docIds);
            while ($stepRow = $stepStmt->fetch(\PDO::FETCH_ASSOC)) {
                $stepsByDoc[(int)$stepRow['document_id']][] = $stepRow;
            }
        }

        foreach ($documents as &$doc) {
            $docId = (int)$doc['id'];
            $docSteps = $stepsByDoc[$docId] ?? [];
            $doc['has_staff_tu_step'] = !empty($hasStaffTuByDoc[$docId]);
            $doc['steps'] = $docSteps;
            $doc['approval_steps'] = $docSteps;
        }
        unset($doc);

        return $documents;
    }

    /**
     * Menghitung counter antrean dokumen Staff TU untuk 4 tab dan stat cards (v2).
     */
    public function getStaffQueueCounts(int $academicUnitId, string $unitType = 'prodi', ?int $excludeCreatedBy = null): array {
        $sql = "
            SELECT d.status, COUNT(*) AS total
            FROM {$this->table} d
            LEFT JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id AND d.applicant_type = 'dosen'
            WHERE 1=1
        ";
        $params = [];

        if ($excludeCreatedBy !== null) {
            $sql .= " AND (d.created_by IS NULL OR d.created_by != :exclude_created_by)";
            $params['exclude_created_by'] = $excludeCreatedBy;
        }

        $sql .= $this->staffScopePredicate($unitType, $academicUnitId, $params);


        $sql .= " GROUP BY d.status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $counts = [
            'needs_review'      => 0,
            'in_progress'       => 0,
            'completed'         => 0,
            'rejected'          => 0,
            'waiting_signature' => 0,
            'completed_today'   => 0,
        ];

        foreach ($rows as $row) {
            $st = $row['status'];
            $cnt = (int) $row['total'];

            if ($st === 'checking_staff') {
                $counts['needs_review'] += $cnt;
            } elseif (in_array($st, ['in_verification', 'waiting_signature'], true)) {
                $counts['in_progress'] += $cnt;
                if ($st === 'waiting_signature') {
                    $counts['waiting_signature'] += $cnt;
                }
            } elseif ($st === 'signed') {
                $counts['completed'] += $cnt;
            } elseif ($st === 'rejected') {
                $counts['rejected'] += $cnt;
            }
        }

        // Selesai hari ini
        $sqlToday = "
            SELECT COUNT(*) FROM {$this->table} d
            JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id AND d.applicant_type = 'dosen'
            WHERE d.status = 'signed' AND DATE(d.updated_at) = CURRENT_DATE
        ";
        $paramsToday = [];
        if ($excludeCreatedBy !== null) {
            $sqlToday .= " AND (d.created_by IS NULL OR d.created_by != :exclude_created_by)";
            $paramsToday['exclude_created_by'] = $excludeCreatedBy;
        }

        $sqlToday .= $this->staffScopePredicate($unitType, $academicUnitId, $paramsToday);

        $stmtToday = $this->db->prepare($sqlToday);
        $stmtToday->execute($paramsToday);
        $counts['completed_today'] = (int) $stmtToday->fetchColumn();

        return $counts;
    }

    /**
     * Ringkasan Dashboard Staff TU (Layar 7, Query 7.1).
     * Mengecualikan dokumen buatan sendiri ($excludeCreatedBy) agar sinkron dengan Antrean Dokumen,
     * menghitung Tiket Permintaan Dosen baru untuk Unit Akademik milik Staff TU yang sedang login
     * (`scope=mine`, dengan fallback homebase dosen bila target_academic_unit_id NULL) agar cocok 1:1
     * dengan daftar default halaman Permintaan Dosen, dan fail-closed bila unit <= 0.
     */
    public function getStaffDashboardStats(
        int $academicUnitId,
        string $unitType = 'prodi',
        ?int $excludeCreatedBy = null,
        ?int $jurusanId = null
    ): array {
        $zeroStats = [
            'count_checking_staff'        => 0,
            'count_in_process'            => 0,
            'count_waiting_signature'     => 0,
            'count_signed_today'          => 0,
            'count_waiting_over_2_days'   => 0,
            'count_new_lecturer_requests' => 0,
        ];

        if ($academicUnitId <= 0) {
            return $zeroStats;
        }

        $effectiveJurusanId = 0;
        if ($jurusanId !== null && $jurusanId > 0) {
            $effectiveJurusanId = $jurusanId;
        } elseif (strtolower(trim($unitType)) === 'jurusan') {
            $effectiveJurusanId = $academicUnitId;
        } else {
            $stmtParent = $this->db->prepare("SELECT parent_id FROM academic_units WHERE id = :uid LIMIT 1");
            $stmtParent->execute(['uid' => $academicUnitId]);
            $parentVal = $stmtParent->fetchColumn();
            if ($parentVal !== false && (int) $parentVal > 0) {
                $effectiveJurusanId = (int) $parentVal;
            }
        }

        $params = [];
        $scopeSql = $this->staffScopePredicate($unitType, $academicUnitId, $params);
        $excludeCreatedSql = '';
        if ($excludeCreatedBy !== null && $excludeCreatedBy > 0) {
            $excludeCreatedSql = ' AND (d.created_by IS NULL OR d.created_by != :exclude_created_by)';
            $params['exclude_created_by'] = $excludeCreatedBy;
        }

        if ($effectiveJurusanId > 0) {
            $reqPredicate = PermintaanDosen::buildTargetUnitScopePredicate([$effectiveJurusanId], $params, 'pd', 'req_l', 'req_jurusan');
            $params['req_staff_unit_id'] = $academicUnitId;
            $lecturerRequestsSql = "(
                SELECT COUNT(*)
                FROM permintaan_dosen pd
                JOIN lecturers req_l ON req_l.user_id = pd.requester_id
                WHERE pd.status = 'baru'
                  AND {$reqPredicate}
                  AND COALESCE(pd.target_academic_unit_id, req_l.academic_unit_id) = :req_staff_unit_id
            )";
        } else {
            $lecturerRequestsSql = '0';
        }

        $sql = "
            SELECT 
                COUNT(CASE WHEN d.status = 'checking_staff' THEN 1 END) AS count_checking_staff,
                COUNT(CASE WHEN d.status IN ('in_verification', 'waiting_signature') THEN 1 END) AS count_in_process,
                COUNT(CASE WHEN d.status = 'waiting_signature' THEN 1 END) AS count_waiting_signature,
                COUNT(CASE WHEN d.status = 'signed' AND DATE(d.updated_at) = CURRENT_DATE THEN 1 END) AS count_signed_today,
                COUNT(CASE WHEN d.status = 'checking_staff' AND d.created_at < NOW() - INTERVAL '2 days' THEN 1 END) AS count_waiting_over_2_days,
                {$lecturerRequestsSql} AS count_new_lecturer_requests
            FROM {$this->table} d
            JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id AND d.applicant_type = 'dosen'
            WHERE 1=1
            {$excludeCreatedSql}
            {$scopeSql}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch(\PDO::FETCH_ASSOC);

        return [
            'count_checking_staff'        => (int) ($res['count_checking_staff'] ?? 0),
            'count_in_process'            => (int) ($res['count_in_process'] ?? 0),
            'count_waiting_signature'     => (int) ($res['count_waiting_signature'] ?? 0),
            'count_signed_today'          => (int) ($res['count_signed_today'] ?? 0),
            'count_waiting_over_2_days'   => (int) ($res['count_waiting_over_2_days'] ?? 0),
            'count_new_lecturer_requests' => (int) ($res['count_new_lecturer_requests'] ?? 0),
        ];
    }

    /**
     * Tabel Dokumen Terlama Menunggu Pemeriksaan Staff TU (Layar 7, Query 7.2).
     * Mengecualikan dokumen buatan sendiri ($excludeCreatedBy) dan fail-closed bila unit <= 0.
     */
    public function getOldestStaffQueueDocuments(
        int $academicUnitId,
        string $unitType = 'prodi',
        int $limit = 5,
        ?int $excludeCreatedBy = null
    ): array {
        if ($academicUnitId <= 0) {
            return [];
        }

        $params = [];
        $scopeSql = $this->staffScopePredicate($unitType, $academicUnitId, $params);
        $excludeCreatedSql = '';
        if ($excludeCreatedBy !== null && $excludeCreatedBy > 0) {
            $excludeCreatedSql = ' AND (d.created_by IS NULL OR d.created_by != :exclude_created_by)';
            $params['exclude_created_by'] = $excludeCreatedBy;
        }

        $sql = "
            SELECT 
                d.id,
                d.submission_code,
                d.title,
                d.document_type_id,
                dt.name AS document_type_name,
                d.route_type,
                COALESCE(s.name, l.name, au.name, 'Pemohon') AS applicant_name,
                COALESCE(s.nim, l.nip, '-') AS applicant_nim,
                d.created_at,
                FLOOR(EXTRACT(EPOCH FROM (NOW() - d.created_at)) / 86400)::int AS waiting_days,
                FLOOR(EXTRACT(EPOCH FROM (NOW() - d.created_at)) / 3600)::int AS waiting_hours
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id AND d.applicant_type = 'dosen'
            LEFT JOIN academic_units au ON au.id = COALESCE(d.applicant_academic_unit_id, s.academic_unit_id, l.academic_unit_id)
            WHERE d.status = 'checking_staff'
            {$excludeCreatedSql}
            {$scopeSql}
            ORDER BY d.created_at ASC
            LIMIT :lim
        ";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, (int) $value, \PDO::PARAM_INT);
        }
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [];
        }

        $docIds = array_column($rows, 'id');
        $stepsByDoc = [];
        if (!empty($docIds)) {
            $inPlaceholders = implode(',', array_fill(0, count($docIds), '?'));
            $stepSql = "
                SELECT das.document_id, das.step_order, das.role_type, das.role_label, das.status
                FROM document_approval_steps das
                WHERE das.document_id IN ($inPlaceholders)
                ORDER BY das.document_id, das.step_order ASC
            ";
            $stepStmt = $this->db->prepare($stepSql);
            $stepStmt->execute($docIds);
            while ($stepRow = $stepStmt->fetch(\PDO::FETCH_ASSOC)) {
                $stepsByDoc[(int)$stepRow['document_id']][] = $stepRow;
            }
        }

        $result = [];
        foreach ($rows as $r) {
            $docId = (int) $r['id'];
            $days = (int) $r['waiting_days'];
            $hours = (int) $r['waiting_hours'];
            $waiting = $days > 0 ? "{$days} hari" : "{$hours} jam";

            // Bangun alur persetujuan dinamis murni dari document_approval_steps
            $flow = [];
            foreach ($stepsByDoc[$docId] ?? [] as $s) {
                $isStaffTu = ($s['role_type'] ?? '') === 'staff_tu';
                $roleLabel = $isStaffTu ? 'Periksa' : trim((string)($s['role_label'] ?? ''));
                if ($roleLabel === '') {
                    $roleLabel = ($s['role_type'] === 'penandatangan') ? 'Penandatangan' : 'Verifikator';
                }
                $flow[] = [
                    'label'      => $roleLabel,
                    'is_current' => $isStaffTu,
                    'status'     => $isStaffTu ? 'active' : ($s['status'] ?? 'pending'),
                ];
            }

            $result[] = [
                'id'      => $docId,
                'code'    => $r['submission_code'],
                'title'   => $r['title'],
                'direct'  => ($r['route_type'] === 'langsung_dosen'),
                'name'    => $r['applicant_name'],
                'nim'     => $r['applicant_nim'],
                'flow'    => $flow,
                'waiting' => $waiting,
            ];
        }

        return $result;
    }

    /**
     * Resolusi profil subjek pemohon dokumen (Mahasiswa, Dosen, atau Unit Internal).
     * Mencocokkan tepat berdasarkan users.id tanpa tabrakan primary key tabel profil (s.id / l.id)
     * serta selalu menyertakan academic_unit_id.
     */
    public function resolveSubmitter(array $doc): array {
        $applicantType = $doc['applicant_type'] ?? 'mahasiswa';
        $applicantUserId = (int) ($doc['applicant_user_id'] ?? ($doc['student_id'] ?? 0));

        if ($applicantType === 'mahasiswa' && $applicantUserId > 0) {
            $stmt = $this->db->prepare("
                SELECT s.id, s.user_id, s.name, s.nim, s.entry_year, s.class_name,
                       s.class_name AS class, s.semester, s.phone, s.academic_unit_id, u.email,
                       au.name AS academic_unit_name, au.code AS academic_unit_code,
                       'student' AS owner_type
                FROM students s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN academic_units au ON s.academic_unit_id = au.id
                WHERE s.user_id = :uid
                LIMIT 1
            ");
            $stmt->execute(['uid' => $applicantUserId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        }

        if ($applicantType === 'dosen' && $applicantUserId > 0) {
            $stmt = $this->db->prepare("
                SELECT l.id, l.user_id, l.name, l.nip AS nim, l.nip, l.position,
                       l.academic_unit_id, '-' AS class, '-' AS class_name, u.email,
                       au.name AS academic_unit_name, au.code AS academic_unit_code,
                       'lecturer' AS owner_type
                FROM lecturers l
                LEFT JOIN users u ON l.user_id = u.id
                LEFT JOIN academic_units au ON l.academic_unit_id = au.id
                WHERE l.user_id = :uid
                LIMIT 1
            ");
            $stmt->execute(['uid' => $applicantUserId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        }

        $unitId = (int) ($doc['applicant_academic_unit_id'] ?? 0);
        $unitRow = null;
        if ($unitId > 0) {
            $stmtAu = $this->db->prepare("SELECT name, code FROM academic_units WHERE id = :id LIMIT 1");
            $stmtAu->execute(['id' => $unitId]);
            $unitRow = $stmtAu->fetch(\PDO::FETCH_ASSOC) ?: null;
        }

        return [
            'id'                 => 0,
            'user_id'            => $applicantUserId,
            'name'               => $unitRow ? ('Internal ' . $unitRow['name']) : 'Internal Unit',
            'nim'                => '-',
            'class'              => '-',
            'class_name'         => '-',
            'email'              => null,
            'academic_unit_id'   => $unitId > 0 ? $unitId : null,
            'academic_unit_name' => $unitRow['name'] ?? null,
            'academic_unit_code' => $unitRow['code'] ?? null,
            'owner_type'         => 'internal',
        ];
    }

    /**
     * Ambil rute default berdasarkan jenis dokumen (v2: assigned_user_id).
     */
    public function getDefaultApprovalSteps(int $documentTypeId): array {
        $stmt = $this->db->prepare("
            SELECT ar.step_order, ar.role_label, ar.action_type, ar.signature_marker, 'pending' AS status,
                   ar.assigned_user_id AS verifier_id,
                   l.name AS verifier_name, l.position AS verifier_position, au.name AS verifier_unit
            FROM approval_routes ar
            LEFT JOIN lecturers l ON ar.assigned_user_id = l.user_id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            WHERE ar.document_type_id = :type_id AND ar.role_type != 'staff_tu'
            ORDER BY ar.step_order ASC
        ");
        $stmt->execute(['type_id' => $documentTypeId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Resolusi ID Jurusan induk dari suatu unit akademik (jurusan itu sendiri atau parent_id prodi).
     */
    public function resolveParentJurusanId(int $unitId): int {
        if ($unitId <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare("SELECT id, type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $unitId]);
        $unit = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$unit) {
            return 0;
        }
        return strtolower((string) ($unit['type'] ?? '')) === 'jurusan'
            ? (int) $unit['id']
            : (int) ($unit['parent_id'] ?? 0);
    }

    /**
     * Menyelesaikan ID unit cakupan Jurusan induk untuk daftar pejabat Ubah Alur (ADR-0013 §3).
     * Fail-closed (mengembalikan 0) bila unit tidak terhubung ke Jurusan yang valid.
     */
    public function resolveOfficialScopeJurusanId(array $doc, ?int $staffUnitId = null, ?array $submitter = null): int {
        $resolvedSubmitter = $submitter ?? $this->resolveSubmitter($doc);
        $docUnitId = (int) ($doc['applicant_academic_unit_id'] ?? ($resolvedSubmitter['academic_unit_id'] ?? 0));
        $primaryUnitId = ($staffUnitId !== null && $staffUnitId > 0) ? $staffUnitId : $docUnitId;
        return $this->resolveParentJurusanId($primaryUnitId);
    }

    /**
     * Ambil daftar dosen/pejabat aktif yang tersedia untuk dropdown penyesuaian rute.
     * Selalu dibatasi pada Dosen aktif dalam Jurusan induk yang sama (termasuk afiliasi lintas prodi)
     * dan fail-closed (mengembalikan []) bila $unitId <= 0 atau tidak valid.
     */
    public function getAvailableLecturers(int $unitId = 0): array {
        $jurusanId = $this->resolveParentJurusanId($unitId);
        if ($jurusanId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT DISTINCT l.id, l.user_id, l.name, l.position, l.academic_unit_id, au.name AS academic_unit_name
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            WHERE u.role = 'dosen'
              AND u.is_active = 1
              AND (
                  au.id = :jid1
                  OR au.parent_id = :jid2
                  OR EXISTS (
                      SELECT 1
                      FROM lecturer_affiliations la
                      JOIN academic_units lau ON lau.id = la.academic_unit_id
                      WHERE la.lecturer_id = l.id
                        AND (lau.id = :jid3 OR lau.parent_id = :jid4)
                  )
              )
            ORDER BY l.id ASC
        ");
        $stmt->execute([
            'jid1' => $jurusanId,
            'jid2' => $jurusanId,
            'jid3' => $jurusanId,
            'jid4' => $jurusanId,
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Kustomisasi alur persetujuan dokumen secara dinamis oleh Staff TU (ADR 0003).
     * Menjaga langkah yang sudah berstatus approved tanpa tabrakan unique constraint (SQLSTATE 23505),
     * serta menyinkronkan status dokumen (in_verification <-> waiting_signature) saat dokumen sedang berjalan.
     */
    public function customizeApprovalRoute(int $documentId, int $actorUserId, array $normalizedSteps, string $reason): void {
        $db = $this->db;
        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $docStmt = $db->prepare("SELECT * FROM {$this->table} WHERE id = :id FOR UPDATE");
            $docStmt->execute(['id' => $documentId]);
            $doc = $docStmt->fetch(\PDO::FETCH_ASSOC);
            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            $docStatus = (string) ($doc['status'] ?? '');
            $isRunning = in_array($docStatus, ['in_verification', 'waiting_signature'], true);
            $isAllowed = in_array($docStatus, ['checking_staff', 'submitted'], true)
                || $isRunning;
            if (!$isAllowed) {
                throw new \RuntimeException("Dokumen berstatus '{$docStatus}' tidak dapat diubah alurnya.");
            }

            // Ambil langkah alur sebelum diubah (terkunci) untuk menjaga langkah approved & jejak audit
            $oldStepsStmt = $db->prepare("
                SELECT id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status
                FROM document_approval_steps
                WHERE document_id = :doc_id
                ORDER BY step_order ASC
                FOR UPDATE
            ");
            $oldStepsStmt->execute(['doc_id' => $documentId]);
            $rawOldSteps = $oldStepsStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $flowBefore = [];
            $approvedSteps = [];
            $approvedStepIds = [];
            $maxApprovedOrder = 0;
            $hasApprovedSigner = false;
            $hasStaffTuStep = false;
            $staffTuLabel = 'Staff TU (Pemeriksaan Awal)';

            foreach ($rawOldSteps as $st) {
                $flowBefore[] = [
                    'name'   => $st['role_label'] ?? 'Pemeriksa',
                    'status' => 'normal',
                ];
                $stRoleType = (string) ($st['role_type'] ?? '');
                $stOrder = (int) ($st['step_order'] ?? 0);
                if ($stRoleType === 'staff_tu' || $stOrder === 0) {
                    $hasStaffTuStep = true;
                    $staffTuLabel = (string) ($st['role_label'] ?? $staffTuLabel);
                    continue;
                }
                if (($st['status'] ?? '') === 'approved') {
                    $approvedSteps[] = $st;
                    $approvedStepIds[(int) $st['id']] = true;
                    if ($stOrder > $maxApprovedOrder) {
                        $maxApprovedOrder = $stOrder;
                    }
                    if (($st['action_type'] ?? '') === 'sign') {
                        $hasApprovedSigner = true;
                    }
                }
            }

            // Saring hanya langkah pending baru yang akan disisipkan setelah langkah approved
            $pendingSteps = [];
            $hasPendingSigner = false;
            foreach ($normalizedSteps as $nStep) {
                if (!is_array($nStep)) {
                    continue;
                }
                if (($nStep['role_type'] ?? '') === 'staff_tu') {
                    continue;
                }
                if (array_key_exists('step_order', $nStep) && (int) $nStep['step_order'] === 0) {
                    continue;
                }
                if (($nStep['status'] ?? '') === 'approved' || !empty($nStep['is_locked'])) {
                    continue;
                }
                if (!empty($nStep['id']) && isset($approvedStepIds[(int) $nStep['id']])) {
                    continue;
                }

                $actionType = strtolower(trim((string) ($nStep['action_type'] ?? 'verify')));
                if (!in_array($actionType, ['verify', 'sign'], true)) {
                    $actionType = 'verify';
                }
                if ($actionType === 'sign') {
                    $hasPendingSigner = true;
                }

                $pendingSteps[] = [
                    'verifier_id' => !empty($nStep['verifier_id'])
                        ? (int) $nStep['verifier_id']
                        : (!empty($nStep['approver_user_id']) ? (int) $nStep['approver_user_id'] : null),
                    'role_type'   => $nStep['role_type'] ?? ($actionType === 'sign' ? 'penandatangan' : 'verifikator'),
                    'role_label'  => trim((string) ($nStep['role_label'] ?? '')) !== '' ? trim((string) $nStep['role_label']) : 'Pemeriksa',
                    'action_type' => $actionType,
                    'signature_marker' => ($actionType === 'sign' && trim((string) ($nStep['signature_marker'] ?? '')) !== '')
                        ? trim((string) ($nStep['signature_marker'] ?? ''))
                        : null,
                ];
            }

            if (empty($pendingSteps)) {
                throw new \InvalidArgumentException('Alur tidak valid: Harus terdapat minimal 1 langkah persetujuan aktif.');
            }
            if (!$hasPendingSigner && !$hasApprovedSigner) {
                throw new \InvalidArgumentException('Alur tidak valid: Harus terdapat minimal 1 penandatangan.');
            }

            // Hapus langkah pending atau rejected sebelumnya untuk dokumen ini (pertahankan baris staff_tu & approved)
            $delStmt = $db->prepare("DELETE FROM document_approval_steps WHERE document_id = :doc_id AND status IN ('pending', 'rejected') AND role_type != 'staff_tu'");
            $delStmt->execute(['doc_id' => $documentId]);

            // Masukkan langkah-langkah pending baru mulai setelah max step_order yang sudah approved
            $insStmt = $db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at, updated_at
                ) VALUES (
                    :doc_id, :step_order, :approver_uid, :role_type, :role_label, :action_type, :signature_marker, 'pending', NOW(), NOW()
                )
            ");

            $flowAfter = [];
            if ($hasStaffTuStep) {
                $flowAfter[] = ['name' => $staffTuLabel, 'status' => 'normal'];
            }
            foreach ($approvedSteps as $apStep) {
                $flowAfter[] = ['name' => $apStep['role_label'] ?? 'Pemeriksa', 'status' => 'normal'];
            }

            $nextOrder = $maxApprovedOrder + 1;
            $firstPendingOrder = $nextOrder;
            foreach ($pendingSteps as $pStep) {
                $insStmt->execute([
                    'doc_id'           => $documentId,
                    'step_order'       => $nextOrder++,
                    'approver_uid'     => $pStep['verifier_id'],
                    'role_type'        => $pStep['role_type'],
                    'role_label'       => $pStep['role_label'],
                    'action_type'      => $pStep['action_type'],
                    'signature_marker' => $pStep['signature_marker'],
                ]);

                $flowAfter[] = [
                    'name'   => $pStep['role_label'],
                    'status' => 'normal',
                ];
            }

            // Update dokumen dan sinkronkan status bila dokumen sedang berjalan (in_verification <-> waiting_signature)
            $cleanReason = $reason !== '' ? $reason : 'Penyesuaian oleh Staff TU';
            $targetStatus = $isRunning
                ? (($pendingSteps[0]['action_type'] === 'sign') ? 'waiting_signature' : 'in_verification')
                : $docStatus;
            $targetStep = $isRunning ? $firstPendingOrder : (int) ($doc['current_step'] ?? 1);

            $updDoc = $db->prepare("
                UPDATE {$this->table}
                SET status = :target_status,
                    current_step = :target_step,
                    is_route_customized = 1,
                    notes = CASE WHEN notes IS NOT NULL AND notes != '' THEN CONCAT(notes, E'\n[Alur Diubah]: ', CAST(:reason AS TEXT)) ELSE CONCAT('[Alur Diubah]: ', CAST(:reason2 AS TEXT)) END,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'target_status' => $targetStatus,
                'target_step'   => $targetStep,
                'reason'        => $cleanReason,
                'reason2'       => $cleanReason,
                'id'            => $documentId,
            ]);

            // Catat di audit_logs beserta changes_json
            $allForDesc = array_merge($approvedSteps, $pendingSteps);
            $stepDesc = implode(' -> ', array_map(function ($s) {
                return ($s['role_label'] ?? 'Pemeriksa') . ' (' . (($s['action_type'] ?? 'verify') === 'sign' ? 'Tanda Tangan' : 'ACC') . ')';
            }, $allForDesc));

            $changesJson = json_encode([
                'flow_before' => $flowBefore,
                'flow_after'  => $flowAfter,
                'alasan'      => $cleanReason,
                'subtab'      => 'per_dokumen',
            ], JSON_UNESCAPED_UNICODE);

            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, changes_json, created_at)
                VALUES (:u, :d, 'CUSTOMIZE_APPROVAL_ROUTE', :desc, :ip, :changes_json, NOW())
            ");
            $stmtAudit->execute([
                'u'            => $actorUserId,
                'd'            => $documentId,
                'desc'         => "Staff TU menyesuaikan alur: {$stepDesc}. Alasan: {$cleanReason}",
                'ip'           => $ip,
                'changes_json' => $changesJson,
            ]);

            if (!$isNested) {
                $db->commit();
            }
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mengambil riwayat audit tindakan dokumen dosen (tanda tangan, acc, tolak, dialihkan)
     * untuk halaman /dosen/riwayat (Figma #537:5111 & #537:6005).
     *
     * @param int $userId
     * @param string|null $keyword
     * @param string $period '30_days', '3_months', 'this_year', 'all'
     * @param int $page
     * @param int $perPage
     * @return array ['items' => array, 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getAuditHistoryForLecturer(
        int $userId,
        ?string $keyword = null,
        string $period = '30_days',
        int $page = 1,
        int $perPage = 10
    ): array {
        $params = [
            'user_id_1' => $userId,
            'user_id_2' => $userId,
            'user_id_3' => $userId,
            'user_id_4' => $userId,
        ];

        // Base subquery: gabungan tanda tangan, persetujuan/penolakan tahapan, dan pengalihan
        $subquery = "
            SELECT 
                sig.document_id,
                'signed' AS action_type,
                'Ditandatangani' AS action_label,
                CASE
                    WHEN sig.signature_type = 'self_sign' THEN 'Tanda Tangan Mandiri'
                    ELSE COALESCE(das.role_label, 'Pejabat')
                END AS role_name,
                sig.signed_at AS action_time,
                sig.signed_at AS sort_time
            FROM signatures sig
            LEFT JOIN document_approval_steps das ON sig.document_approval_step_id = das.id
            WHERE sig.user_id = :user_id_1

            UNION ALL

            SELECT 
                das.document_id,
                CASE 
                    WHEN das.status = 'rejected' THEN 'rejected'
                    WHEN das.action_type = 'sign' THEN 'signed'
                    ELSE 'acc'
                END AS action_type,
                CASE 
                    WHEN das.status = 'rejected' THEN 'Ditolak'
                    WHEN das.action_type = 'sign' THEN 'Ditandatangani'
                    ELSE 'Disetujui (ACC)'
                END AS action_label,
                das.role_label AS role_name,
                COALESCE(das.action_at, das.updated_at, das.created_at) AS action_time,
                COALESCE(das.action_at, das.updated_at, das.created_at) AS sort_time
            FROM document_approval_steps das
            WHERE das.approver_user_id = :user_id_2
              AND das.status IN ('approved', 'rejected')
              AND NOT EXISTS (
                  SELECT 1 FROM signatures sig2 
                  WHERE sig2.document_approval_step_id = das.id 
                    AND sig2.user_id = :user_id_3
              )

            UNION ALL

            SELECT 
                al.document_id,
                'redirected' AS action_type,
                'Dialihkan ke TU' AS action_label,
                'Dosen' AS role_name,
                al.created_at AS action_time,
                al.created_at AS sort_time
            FROM audit_logs al
            WHERE al.user_id = :user_id_4
              AND al.action = 'FORWARD_DOCUMENT'
              AND al.document_id IS NOT NULL
        ";

        $whereConditions = [];

        // Filter periode
        if ($period === '30_days') {
            $whereConditions[] = "t.sort_time >= NOW() - INTERVAL '30 days'";
        } elseif ($period === '3_months') {
            $whereConditions[] = "t.sort_time >= NOW() - INTERVAL '3 months'";
        } elseif ($period === 'this_year') {
            $whereConditions[] = "EXTRACT(YEAR FROM t.sort_time) = EXTRACT(YEAR FROM NOW())";
        }
        // 'all' tidak membatasi rentang tanggal

        // Filter kata kunci
        if ($keyword !== null && trim($keyword) !== '') {
            $kw = '%' . trim($keyword) . '%';
            $whereConditions[] = "(
                d.submission_code ILIKE :kw1 
                OR d.title ILIKE :kw2 
                OR d.letter_number ILIKE :kw3 
                OR s.name ILIKE :kw4 
                OR s.nim ILIKE :kw5
                OR l.name ILIKE :kw6
                OR l.nip ILIKE :kw7
            )";
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
            $params['kw5'] = $kw;
            $params['kw6'] = $kw;
            $params['kw7'] = $kw;
        }

        $whereSql = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

        // Hitung total
        $countSql = "
            SELECT COUNT(*) 
            FROM ({$subquery}) t
            JOIN documents d ON t.document_id = d.id
            LEFT JOIN users u_app ON d.applicant_user_id = u_app.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id
            LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
            {$whereSql}
        ";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Pagination
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages && $total > 0) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $itemsSql = "
            SELECT 
                d.id AS document_id,
                d.submission_code,
                d.title AS document_title,
                d.letter_number,
                d.file_path,
                d.route_type,
                d.status AS document_status,
                COALESCE(s.name, l.name, u_app.email, 'Pemohon') AS requester_name,
                COALESCE(s.nim, l.nip, '-') AS requester_nim,
                COALESCE(au.name, au_s.name, au_l.name, '-') AS prodi_name,
                CASE 
                    WHEN s.class_name IS NOT NULL AND TRIM(s.class_name) != '' AND s.semester IS NOT NULL THEN CONCAT('Smt ', s.semester, ' · ', TRIM(s.class_name))
                    WHEN s.class_name IS NOT NULL AND TRIM(s.class_name) != '' THEN TRIM(s.class_name)
                    ELSE '-'
                END AS semester_class,
                t.action_type,
                t.action_label,
                CASE
                    WHEN d.route_type = 'tanda_tangan_mandiri' THEN 'Tanda Tangan Mandiri'
                    ELSE t.role_name
                END AS role_name,
                t.action_time,
                t.sort_time
            FROM ({$subquery}) t
            JOIN documents d ON t.document_id = d.id
            LEFT JOIN users u_app ON d.applicant_user_id = u_app.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id
            LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
            LEFT JOIN academic_units au_s ON s.academic_unit_id = au_s.id
            LEFT JOIN academic_units au_l ON l.academic_unit_id = au_l.id
            {$whereSql}
            ORDER BY t.sort_time DESC
            LIMIT :per_page OFFSET :offset
        ";

        $itemsStmt = $this->db->prepare($itemsSql);
        foreach ($params as $k => $v) {
            $itemsStmt->bindValue(':' . $k, $v);
        }
        $itemsStmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $itemsStmt->bindValue(':per_page', $perPage, \PDO::PARAM_INT);
        $itemsStmt->execute();
        $items = $itemsStmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }
}
