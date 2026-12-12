<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

class AuditLog extends Model {
    protected string $table = 'audit_logs';
    private const MAX_INT32 = 2147483647;
    private const FLOW_MUTATION_ACTIONS_SQL = "('CUSTOMIZE_APPROVAL_ROUTE', 'customize_approval_route', 'UPDATE_FLOW', 'update_flow', 'WORKFLOW_CHANGE', 'workflow_change', 'FORWARD_DOCUMENT', 'forward_document')";
    private const SETTINGS_ACTION_CONDITION = "(a.action ILIKE 'settings.%' OR a.action ILIKE 'dosen.settings.%' OR a.action ILIKE '%config%' OR a.action ILIKE '%setting%' OR a.action ILIKE '%format%' OR a.action ILIKE '%position%' OR a.action ILIKE '%template%' OR a.action ILIKE '%document_type%' OR UPPER(COALESCE(a.action, '')) IN ('UPDATE_LETTER_FORMAT', 'UPDATE_SLA', 'POSITION_CHANGED', 'CHANGE_POSITION', 'UPDATE_POSITION', 'TEMPLATE_UPDATED'))";

    /**
     * Membaca rekam jejak aktivitas audit sistem dari tabel audit_logs dengan relasi lengkap
     */
    public function getDbAuditLogs(int $limit = 100): array {
        $stmt = $this->db->prepare("
            SELECT 
                a.id,
                a.user_id,
                a.document_id,
                a.action,
                a.description,
                a.ip_address,
                a.changes_json,
                a.created_at,
                COALESCE(st.name, l.name, s.name, adm.name, u.email, 'Sistem') AS user_name,
                u.role AS user_role,
                d.title AS doc_title,
                d.submission_code,
                d.letter_number
            FROM {$this->table} a
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff s ON u.id = s.user_id
            LEFT JOIN admins adm ON u.id = adm.user_id
            LEFT JOIN documents d ON a.document_id = d.id
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Join standar untuk menautkan log audit ke aktor, dokumen, dan Unit Akademik efektif.
     */
    private function buildStaffScopeJoins(): string {
        return "
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff s ON u.id = s.user_id
            LEFT JOIN academic_units s_au ON s.academic_unit_id = s_au.id
            LEFT JOIN admins adm ON u.id = adm.user_id
            LEFT JOIN LATERAL (
                SELECT au_adm.id
                FROM academic_units au_adm
                WHERE au_adm.admin_user_id = u.id
                ORDER BY au_adm.id ASC
                LIMIT 1
            ) au_admin ON true
            LEFT JOIN documents d ON a.document_id = d.id
            LEFT JOIN document_types dt_doc ON d.document_type_id = dt_doc.id
            LEFT JOIN students d_stu ON d.applicant_user_id = d_stu.user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers d_lect ON d.applicant_user_id = d_lect.user_id AND d.applicant_type = 'dosen'
            LEFT JOIN academic_units au_doc ON au_doc.id = COALESCE(d.applicant_academic_unit_id, d_stu.academic_unit_id, d_lect.academic_unit_id)
            LEFT JOIN academic_units au_log ON au_log.id = COALESCE(a.academic_unit_id, st.academic_unit_id, l.academic_unit_id, s.academic_unit_id, au_admin.id)
        ";
    }

    /**
     * Predikat isolasi Unit Akademik, peran, dan privasi untuk Riwayat & Log Staff TU:
     * - Mengecualikan seluruh log Master Admin (role maupun prefix action master_admin.*).
     * - Mengecualikan aktivitas privat PIN & spesimen TTD pengguna lain.
     * - Staff TU Jurusan: seluruh unit dalam Jurusan induknya.
     * - Staff TU Program Studi: unit prodi-nya + log alur dokumen/permintaan Dosen dalam Jurusan induknya.
     * - Fail-closed bila unit tidak valid (0).
     *
     * @param array<string, mixed>|null $unitScope
     * @param array<string, mixed> $bindings
     */
    private function buildStaffScopeWhere(?array $unitScope, array &$bindings): ?string {
        if ($unitScope === null) {
            return null;
        }

        $unitType = strtolower(trim((string) ($unitScope['unit_type'] ?? 'prodi')));
        $unitId = (int) ($unitScope['unit_id'] ?? 0);
        $jurusanId = (int) ($unitScope['jurusan_id'] ?? ($unitType === 'jurusan' ? $unitId : 0));
        $viewerUserId = (int) ($unitScope['viewer_user_id'] ?? $unitScope['user_id'] ?? 0);

        if ($unitType === 'jurusan') {
            if ($jurusanId <= 0) {
                return '1 = 0';
            }
            $bindings['scope_j_doc_1']     = $jurusanId;
            $bindings['scope_j_doc_2']     = $jurusanId;
            $bindings['scope_j_doc_aff_1'] = $jurusanId;
            $bindings['scope_j_doc_aff_2'] = $jurusanId;
            $bindings['scope_j_log_1']     = $jurusanId;
            $bindings['scope_j_log_2']     = $jurusanId;
            $bindings['scope_j_log_aff_1'] = $jurusanId;
            $bindings['scope_j_log_aff_2'] = $jurusanId;

            $unitClause = "(
                (
                    a.document_id IS NOT NULL
                    AND (
                        au_doc.id = :scope_j_doc_1
                        OR au_doc.parent_id = :scope_j_doc_2
                        OR (
                            d.applicant_type = 'dosen'
                            AND d_lect.id IS NOT NULL
                            AND EXISTS (
                                SELECT 1
                                FROM lecturer_affiliations la_doc
                                JOIN academic_units lau_doc ON lau_doc.id = la_doc.academic_unit_id
                                WHERE la_doc.lecturer_id = d_lect.id
                                  AND (lau_doc.id = :scope_j_doc_aff_1 OR lau_doc.parent_id = :scope_j_doc_aff_2)
                            )
                        )
                    )
                )
                OR (
                    a.document_id IS NULL
                    AND (
                        au_log.id = :scope_j_log_1
                        OR au_log.parent_id = :scope_j_log_2
                        OR (
                            l.id IS NOT NULL
                            AND EXISTS (
                                SELECT 1
                                FROM lecturer_affiliations la_log
                                JOIN academic_units lau_log ON lau_log.id = la_log.academic_unit_id
                                WHERE la_log.lecturer_id = l.id
                                  AND (lau_log.id = :scope_j_log_aff_1 OR lau_log.parent_id = :scope_j_log_aff_2)
                            )
                        )
                    )
                )
            )";
        } else {
            if ($unitId <= 0 || $jurusanId <= 0) {
                return '1 = 0';
            }
            $bindings['scope_p_doc_unit']    = $unitId;
            $bindings['scope_p_doc_j1']      = $jurusanId;
            $bindings['scope_p_doc_j2']      = $jurusanId;
            $bindings['scope_p_doc_ui_u']    = $unitId;
            $bindings['scope_p_doc_ui_j1']   = $jurusanId;
            $bindings['scope_p_doc_ui_uid']  = $viewerUserId;
            $bindings['scope_p_doc_aff_1']   = $jurusanId;
            $bindings['scope_p_doc_aff_2']   = $jurusanId;
            $bindings['scope_p_log_unit']    = $unitId;
            $bindings['scope_p_log_j1']      = $jurusanId;
            $bindings['scope_p_log_j2']      = $jurusanId;
            $bindings['scope_p_log_aff_1']   = $jurusanId;
            $bindings['scope_p_log_aff_2']   = $jurusanId;

            $unitClause = "(
                (
                    a.document_id IS NOT NULL
                    AND (
                        (d.applicant_type = 'mahasiswa' AND au_doc.id = :scope_p_doc_unit)
                        OR (
                            d.applicant_type = 'unit_internal'
                            AND (
                                au_doc.id = :scope_p_doc_ui_u
                                OR au_doc.id = :scope_p_doc_ui_j1
                                OR (:scope_p_doc_ui_uid > 0 AND d.created_by = :scope_p_doc_ui_uid)
                            )
                        )
                        OR (
                            d.applicant_type = 'dosen'
                            AND (
                                au_doc.id = :scope_p_doc_j1
                                OR au_doc.parent_id = :scope_p_doc_j2
                                OR (
                                    d_lect.id IS NOT NULL
                                    AND EXISTS (
                                        SELECT 1
                                        FROM lecturer_affiliations la_doc
                                        JOIN academic_units lau_doc ON lau_doc.id = la_doc.academic_unit_id
                                        WHERE la_doc.lecturer_id = d_lect.id
                                          AND (lau_doc.id = :scope_p_doc_aff_1 OR lau_doc.parent_id = :scope_p_doc_aff_2)
                                    )
                                )
                            )
                        )
                    )
                )
                OR (
                    a.document_id IS NULL
                    AND (
                        au_log.id = :scope_p_log_unit
                        OR (
                            a.action IN ('SUBMIT_LECTURER_REQUEST', 'CANCEL_LECTURER_REQUEST', 'FULFILL_LECTURER_REQUEST', 'REJECT_LECTURER_REQUEST')
                            AND (
                                au_log.id = :scope_p_log_j1
                                OR au_log.parent_id = :scope_p_log_j2
                                OR (
                                    l.id IS NOT NULL
                                    AND EXISTS (
                                        SELECT 1
                                        FROM lecturer_affiliations la_log
                                        JOIN academic_units lau_log ON lau_log.id = la_log.academic_unit_id
                                        WHERE la_log.lecturer_id = l.id
                                          AND (lau_log.id = :scope_p_log_aff_1 OR lau_log.parent_id = :scope_p_log_aff_2)
                                    )
                                )
                            )
                        )
                    )
                )
            )";
        }

        $bindings['scope_viewer_uid_1'] = $viewerUserId;
        $bindings['scope_viewer_uid_2'] = $viewerUserId;

        $excludeMasterAdmin = "COALESCE(u.role, '') <> 'master_admin' AND LOWER(COALESCE(a.action, '')) NOT LIKE 'master_admin.%'";
        $excludeSelfSign = "COALESCE(d.route_type, '') <> 'tanda_tangan_mandiri' AND LOWER(COALESCE(a.action, '')) NOT IN ('self_sign', 'self_sign.signed') AND LOWER(COALESCE(a.action, '')) NOT LIKE 'self_sign.%'";
        $excludeOtherPrivateCredentials = "NOT (
            (
                LOWER(COALESCE(a.action, '')) IN (
                    'settings.pin_updated',
                    'settings.signature_updated',
                    'dosen.settings.pin_updated',
                    'dosen.settings.signature_updated'
                )
                OR LOWER(COALESCE(a.action, '')) LIKE 'settings.%pin%'
                OR LOWER(COALESCE(a.action, '')) LIKE 'settings.%signature%'
                OR LOWER(COALESCE(a.action, '')) LIKE 'dosen.settings.%pin%'
                OR LOWER(COALESCE(a.action, '')) LIKE 'dosen.settings.%signature%'
            )
            AND (:scope_viewer_uid_1 <= 0 OR a.user_id IS NULL OR a.user_id <> :scope_viewer_uid_2)
        )";

        return "({$excludeMasterAdmin}) AND ({$excludeSelfSign}) AND ({$excludeOtherPrivateCredentials}) AND ({$unitClause})";
    }

    /**
     * Menghitung total rekam jejak audit nyata per tab dan per sub-filter kategori.
     * Mendukung pemanggilan getActivityLogCounts($unitScope, $periode) maupun getActivityLogCounts($periode).
     *
     * @param array<string, mixed>|string|null $unitScope
     */
    public function getActivityLogCounts(array|string|null $unitScope = null, string $periode = '30'): array {
        if (is_string($unitScope)) {
            $periode = $unitScope;
            $unitScope = null;
        }

        $bindings = [];
        $where = [];
        $scopeWhere = $this->buildStaffScopeWhere($unitScope, $bindings);
        if ($scopeWhere !== null) {
            $where[] = $scopeWhere;
        }
        if ($periode !== 'semua') {
            $days = ($periode === '7') ? 7 : (($periode === '90') ? 90 : 30);
            $where[] = "a.created_at >= NOW() - INTERVAL '{$days} days'";
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $flowActionsSql = self::FLOW_MUTATION_ACTIONS_SQL;
        $settingsCond = self::SETTINGS_ACTION_CONDITION;

        $sql = "
            SELECT 
                COUNT(CASE WHEN {$settingsCond} THEN 1 END) AS count_pengaturan,

                COUNT(CASE WHEN (
                    a.action IN {$flowActionsSql}
                ) THEN 1 END) AS count_alur,

                COUNT(CASE WHEN (
                    d.route_type = 'langsung_dosen'
                    OR a.action IN ('SUBMIT_LECTURER_REQUEST', 'CANCEL_LECTURER_REQUEST', 'FULFILL_LECTURER_REQUEST', 'REJECT_LECTURER_REQUEST')
                ) THEN 1 END) AS count_dosen,

                COUNT(CASE WHEN (
                    NOT {$settingsCond}
                ) THEN 1 END) AS count_aktivitas,

                COUNT(CASE WHEN (
                    NOT {$settingsCond}
                    AND LOWER(a.action) IN ('batch_submit_document', 'submit_document', 'batch_submission', 'create_submission_on_behalf', 'withdraw_document', 'cancel_lecturer_request', 'submit_lecturer_request')
                ) THEN 1 END) AS count_pengajuan,

                COUNT(CASE WHEN (
                    NOT {$settingsCond}
                    AND LOWER(a.action) IN ('sign_digital', 'allocate_number')
                ) THEN 1 END) AS count_nomor,

                COUNT(CASE WHEN (
                    NOT {$settingsCond}
                    AND LOWER(a.action) IN ('update_flow', 'workflow_change', 'customize_approval_route', 'forward_document')
                ) THEN 1 END) AS count_sub_alur,

                COUNT(CASE WHEN (
                    a.action IN {$flowActionsSql}
                    AND (a.document_id IS NOT NULL OR a.changes_json LIKE '%per_dokumen%')
                ) THEN 1 END) AS count_alur_per_dokumen,

                COUNT(CASE WHEN (
                    a.action IN {$flowActionsSql}
                    AND (a.document_id IS NULL AND (a.changes_json IS NULL OR a.changes_json NOT LIKE '%per_dokumen%'))
                ) THEN 1 END) AS count_alur_default

            FROM {$this->table} a
            {$this->buildStaffScopeJoins()}
            {$whereSql}
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($bindings as $key => $val) {
            $stmt->bindValue(":{$key}", $val);
        }
        $stmt->execute();
        $res = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $countAktivitas = (int)($res['count_aktivitas'] ?? 0);
        $countPengajuan = (int)($res['count_pengajuan'] ?? 0);
        $countNomor = (int)($res['count_nomor'] ?? 0);
        $countSubAlur = (int)($res['count_sub_alur'] ?? 0);
        $countPemeriksaan = max(0, $countAktivitas - ($countPengajuan + $countNomor + $countSubAlur));

        return [
            'badgeCounts' => [
                'aktivitas'  => $countAktivitas,
                'alur'       => (int)($res['count_alur'] ?? 0),
                'dosen'      => (int)($res['count_dosen'] ?? 0),
                'pengaturan' => (int)($res['count_pengaturan'] ?? 0),
            ],
            'subfilterCountsAktivitas' => [
                'semua'       => $countAktivitas,
                'pemeriksaan' => $countPemeriksaan,
                'pengajuan'   => $countPengajuan,
                'nomor'       => $countNomor,
                'alur'        => $countSubAlur,
            ],
            'subfilterCountsAlur' => [
                'per_dokumen'  => (int)($res['count_alur_per_dokumen'] ?? 0),
                'alur_default' => (int)($res['count_alur_default'] ?? 0),
            ],
        ];
    }

    /**
     * Mengambil daftar pelaku nyata yang tercatat dalam audit_logs untuk dropdown filter.
     *
     * @param array<string, mixed>|null $unitScope
     */
    public function getDistinctActors(?array $unitScope = null): array {
        $bindings = [];
        $scopeWhere = $this->buildStaffScopeWhere($unitScope, $bindings);
        $whereSql = 'WHERE u.id IS NOT NULL' . ($scopeWhere !== null ? " AND ({$scopeWhere})" : '');

        $stmt = $this->db->prepare("
            SELECT DISTINCT
                u.id AS user_id,
                COALESCE(st.name, l.name, s.name, adm.name, u.email, 'Sistem') AS name,
                u.role,
                s.service_category AS staff_service_category,
                s_au.type AS staff_unit_type
            FROM {$this->table} a
            {$this->buildStaffScopeJoins()}
            {$whereSql}
            ORDER BY name ASC, u.id ASC
        ");
        foreach ($bindings as $key => $val) {
            $stmt->bindValue(":{$key}", $val);
        }
        $stmt->execute();

        $actors = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $result = [];
        foreach ($actors as $act) {
            $name = trim((string)($act['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $result[] = [
                'user_id'    => (int) ($act['user_id'] ?? 0),
                'name'       => $name,
                'role_label' => self::formatRole(
                    $act['role'] ?? 'staff_tu',
                    $act['staff_unit_type'] ?? null,
                    $act['staff_service_category'] ?? null
                ),
            ];
        }
        return $result;
    }

    /**
     * Mengambil baris data log yang terfilter dan terpaginasi langsung via basis data.
     */
    public function getFilteredLogs(array $params): array {
        $tab = $params['tab'] ?? 'aktivitas';
        $subtab = $params['subtab'] ?? '';
        $search = trim((string)($params['search'] ?? ''));
        $periode = (string)($params['periode'] ?? '30');
        $pelaku = (string)($params['pelaku'] ?? 'all');
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = max(1, (int)($params['perPage'] ?? 7));

        $where = [];
        $bindings = [];
        $unitScope = isset($params['unitScope']) && is_array($params['unitScope']) ? $params['unitScope'] : null;

        $scopeWhere = $this->buildStaffScopeWhere($unitScope, $bindings);
        if ($scopeWhere !== null) {
            $where[] = $scopeWhere;
        }

        // 1. Klausa Tab & Subfilter
        $settingsCond = self::SETTINGS_ACTION_CONDITION;
        if ($tab === 'aktivitas') {
            $where[] = "NOT {$settingsCond}";
            
            if ($subtab === 'pengajuan') {
                $where[] = "LOWER(a.action) IN ('batch_submit_document', 'submit_document', 'batch_submission', 'create_submission_on_behalf', 'withdraw_document', 'cancel_lecturer_request', 'submit_lecturer_request')";
            } elseif ($subtab === 'nomor') {
                $where[] = "LOWER(a.action) IN ('sign_digital', 'allocate_number')";
            } elseif ($subtab === 'alur') {
                $where[] = "LOWER(a.action) IN ('update_flow', 'workflow_change', 'customize_approval_route', 'forward_document')";
            } elseif ($subtab === 'pemeriksaan') {
                $where[] = "LOWER(a.action) NOT IN ('batch_submit_document', 'submit_document', 'batch_submission', 'create_submission_on_behalf', 'withdraw_document', 'cancel_lecturer_request', 'submit_lecturer_request', 'sign_digital', 'allocate_number', 'update_flow', 'workflow_change', 'customize_approval_route', 'forward_document')";
            }
        } elseif ($tab === 'alur') {
            $where[] = "a.action IN " . self::FLOW_MUTATION_ACTIONS_SQL;

            if ($subtab === 'per_dokumen') {
                $where[] = "(a.document_id IS NOT NULL OR a.changes_json LIKE '%per_dokumen%')";
            } elseif ($subtab === 'alur_default') {
                $where[] = "(a.document_id IS NULL AND (a.changes_json IS NULL OR a.changes_json NOT LIKE '%per_dokumen%'))";
            }
        } elseif ($tab === 'dosen') {
            $where[] = "(d.route_type = 'langsung_dosen' OR a.action IN ('SUBMIT_LECTURER_REQUEST', 'CANCEL_LECTURER_REQUEST', 'FULFILL_LECTURER_REQUEST', 'REJECT_LECTURER_REQUEST'))";
        } elseif ($tab === 'pengaturan') {
            $where[] = $settingsCond;
        }

        // 2. Filter Pencarian Bebas
        if ($search !== '') {
            $escapedSearch = '%' . addcslashes(trim($search), '%_\\') . '%';
            $where[] = "(d.title ILIKE :s1 OR d.submission_code ILIKE :s2 OR d.letter_number ILIKE :s3 OR a.description ILIKE :s4 OR COALESCE(st.name, l.name, s.name, adm.name, u.email) ILIKE :s5 OR a.action ILIKE :s6 OR a.changes_json ILIKE :s7)";
            for ($i = 1; $i <= 7; $i++) {
                $bindings["s{$i}"] = $escapedSearch;
            }
        }

        // 3. Filter Pelaku (utama menggunakan user_id dengan batas INT32; fallback nama untuk kompatibilitas mundur)
        if ($pelaku !== 'all' && $pelaku !== '') {
            if (ctype_digit($pelaku)) {
                $pelakuUid = (int) $pelaku;
                if ($pelakuUid > 0 && $pelakuUid <= self::MAX_INT32) {
                    $where[] = "a.user_id = :pelaku_uid";
                    $bindings['pelaku_uid'] = $pelakuUid;
                } else {
                    $where[] = "1 = 0";
                }
            } else {
                $where[] = "COALESCE(st.name, l.name, s.name, adm.name, u.email) = :pelaku";
                $bindings['pelaku'] = $pelaku;
            }
        }

        // 4. Filter Periode Waktu
        if ($periode !== 'semua') {
            $days = ($periode === '7') ? 7 : (($periode === '90') ? 90 : 30);
            $where[] = "a.created_at >= NOW() - INTERVAL '{$days} days'";
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Hitung total baris terfilter
        $joinsSql = $this->buildStaffScopeJoins();
        $countSql = "
            SELECT COUNT(a.id)
            FROM {$this->table} a
            {$joinsSql}
            {$whereSql}
        ";
        $stmtCount = $this->db->prepare($countSql);
        foreach ($bindings as $key => $val) {
            $stmtCount->bindValue(":{$key}", $val);
        }
        $stmtCount->execute();
        $totalFiltered = (int)$stmtCount->fetchColumn();

        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        $currentPage = min($page, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        // Ambil data halaman aktif
        $dataSql = "
            SELECT 
                a.id,
                a.user_id,
                a.document_id,
                a.action,
                a.description,
                a.ip_address,
                a.changes_json,
                a.created_at,
                COALESCE(st.name, l.name, s.name, adm.name, u.email, 'Sistem') AS user_name,
                u.role AS user_role,
                s.service_category AS staff_service_category,
                s_au.type AS staff_unit_type,
                d.title AS doc_title,
                d.submission_code,
                d.letter_number,
                d.route_type,
                d.status AS doc_status,
                d.created_by AS doc_created_by,
                d.applicant_type AS doc_applicant_type,
                dt_doc.review_scope AS doc_review_scope,
                au_doc.id AS doc_unit_id,
                au_doc.parent_id AS doc_unit_parent_id,
                (SELECT l2.name FROM document_approval_steps das2 JOIN users u2 ON das2.approver_user_id = u2.id JOIN lecturers l2 ON u2.id = l2.user_id WHERE das2.document_id = d.id AND (das2.action_type = 'sign' OR das2.step_order = 1) ORDER BY (CASE WHEN das2.action_type = 'sign' THEN 0 ELSE 1 END) ASC, das2.step_order ASC, das2.id ASC LIMIT 1) AS dosen_tujuan
            FROM {$this->table} a
            {$joinsSql}
            {$whereSql}
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmtData = $this->db->prepare($dataSql);
        foreach ($bindings as $key => $val) {
            $stmtData->bindValue(":{$key}", $val);
        }
        $stmtData->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtData->execute();
        $rawRows = $stmtData->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $formatted = [];
        foreach ($rawRows as $row) {
            $dtInfo = self::formatIndonesianDate($row['created_at'] ?? '');
            $actInfo = self::mapAction($row['action'] ?? '', $row['description'] ?? '');

            $cData = !empty($row['changes_json']) ? json_decode($row['changes_json'], true) : null;
            $fallbackDocTitle = (is_array($cData) && !empty($cData['name']))
                ? (string) $cData['name']
                : ((is_array($cData) && !empty($cData['document_type_name'])) ? (string) $cData['document_type_name'] : '-');

            $item = [
                'id'                    => (int)$row['id'],
                'waktu_tanggal'         => $dtInfo['date'],
                'waktu_jam'             => $dtInfo['time'],
                'created_at'            => $row['created_at'] ?? '',
                'pelaku_name'           => !empty($row['user_name']) ? $row['user_name'] : 'Sistem',
                'pelaku_role'           => !empty($row['user_role'])
                    ? self::formatRole(
                        $row['user_role'],
                        $row['staff_unit_type'] ?? null,
                        $row['staff_service_category'] ?? null
                    )
                    : 'Sistem',
                'aktivitas_label'       => $actInfo['label'],
                'aktivitas_badge_class' => $actInfo['class'],
                'kategori'              => $actInfo['category'],
                'dokumen_title'         => !empty($row['doc_title']) ? $row['doc_title'] : $fallbackDocTitle,
                'no_dokumen'            => !empty($row['letter_number']) ? $row['letter_number'] : (!empty($row['submission_code']) ? $row['submission_code'] : '-'),
                'catatan'               => !empty($row['description']) ? $row['description'] : '-',
                'ip_address'            => !empty($row['ip_address']) ? $row['ip_address'] : '-',
                'doc_id'                => $row['document_id'] ? (int)$row['document_id'] : null,
                'doc_url'               => self::resolveAuthorizedDocUrl($row, $unitScope),
            ];

            // Tab Alur: bedah changes_json atau parse deskripsi
            if ($tab === 'alur') {
                $flowBefore = [];
                $flowAfter = [];
                $alasan = '-';
                $flowSubtab = 'per_dokumen';

                if (!empty($row['changes_json'])) {
                    $cData = json_decode($row['changes_json'], true);
                    if (is_array($cData)) {
                        if (!empty($cData['flow_before'])) {
                            $flowBefore = self::normalizeFlowSteps($cData['flow_before']);
                        }
                        if (!empty($cData['flow_after'])) {
                            $flowAfter = self::normalizeFlowSteps($cData['flow_after']);
                        }
                        if (!empty($cData['alasan'])) {
                            $alasan = $cData['alasan'];
                        } elseif (!empty($cData['reason'])) {
                            $alasan = $cData['reason'];
                        }
                        if (!empty($cData['subtab'])) {
                            $flowSubtab = $cData['subtab'];
                        }
                    }
                }

                if (empty($flowAfter) && !empty($row['description'])) {
                    if (preg_match('/alasan:\s*(.*)$/i', $row['description'], $mReason)) {
                        $alasan = trim($mReason[1]);
                    }
                    if (preg_match('/alur:\s*(.*?)(?:\.\s*alasan:|$)/i', $row['description'], $mFlow)) {
                        $steps = array_map('trim', explode('->', $mFlow[1]));
                        foreach ($steps as $stName) {
                            $cleanSt = trim(preg_replace('/\s*\(.*?\)/', '', $stName));
                            if ($cleanSt !== '') {
                                $flowAfter[] = ['name' => $cleanSt, 'status' => 'normal'];
                            }
                        }
                    }
                }

                $item['subtab'] = $flowSubtab;
                $item['flow_before'] = $flowBefore;
                $item['flow_after'] = $flowAfter;
                $item['alasan'] = $alasan;
            }

            // Tab Dosen: nama dosen penerima & status badge
            if ($tab === 'dosen') {
                $item['dosen_tujuan'] = !empty($row['dosen_tujuan']) ? $row['dosen_tujuan'] : '-';
                $docStatus = $row['doc_status'] ?? null;
                if (empty($docStatus)) {
                    $item['status'] = '-';
                    $item['status_class'] = 'badge-submit';
                } else {
                    $statusMap = match ($docStatus) {
                        'signed'            => ['status' => 'Selesai', 'class' => 'badge-revision'],
                        'waiting_signature' => ['status' => 'Menunggu TTD', 'class' => 'badge-flow-change'],
                        'in_verification'   => ['status' => 'Terkirim', 'class' => 'badge-forward'],
                        'rejected'          => ['status' => 'Ditolak', 'class' => 'badge-reject'],
                        'withdrawn'         => ['status' => 'Ditarik', 'class' => 'badge-submit'],
                        default             => ['status' => 'Diproses', 'class' => 'badge-submit'],
                    };
                    $item['status'] = $statusMap['status'];
                    $item['status_class'] = $statusMap['class'];
                }
            }

            // Tab Pengaturan: komponen, perubahan, alasan
            if ($tab === 'pengaturan') {
                $actLower = strtolower($row['action'] ?? '');
                $changesData = !empty($row['changes_json']) ? json_decode($row['changes_json'], true) : null;
                $komponen = (is_array($changesData) && !empty($changesData['komponen']))
                    ? (string)$changesData['komponen']
                    : match (true) {
                        str_contains($actLower, 'pin') => 'PIN Keamanan Pengguna',
                        str_contains($actLower, 'signature') => 'Spesimen Tanda Tangan Digital',
                        str_contains($actLower, 'format') || str_contains($actLower, 'letter_number') => 'Format Penomoran Surat Otomatis',
                        str_contains($actLower, 'position') || str_contains($actLower, 'jabatan') => 'Pengaturan Jabatan & Approval',
                        str_contains($actLower, 'sla') => 'Batas Waktu Review (SLA)',
                        str_contains($actLower, 'template') => 'Template Dokumen Resmi',
                        default => ucwords(str_replace(['_', '.'], ' ', $row['action'] ?? 'Konfigurasi Sistem')),
                    };
                $perubahan = (is_array($changesData) && !empty($changesData['perubahan']))
                    ? (string)$changesData['perubahan']
                    : (!empty($row['description']) ? $row['description'] : '-');
                $alasan = '-';
                if (is_array($changesData) && !empty($changesData['alasan'])) {
                    $alasan = (string)$changesData['alasan'];
                }
                $item['komponen'] = $komponen;
                $item['perubahan'] = $perubahan;
                $item['alasan'] = $alasan;
            }

            $formatted[] = $item;
        }

        return [
            'logs'          => $formatted,
            'totalFiltered' => $totalFiltered,
            'totalPages'    => $totalPages,
            'currentPage'   => $currentPage,
            'perPage'       => $perPage,
        ];
    }

    /**
     * Memetakan peran pengguna ke sebutan peran UI yang konsisten.
     */
    public static function formatRole(string $role, ?string $unitType = null, ?string $serviceCategory = null): string {
        $normalizedRole = strtolower(trim($role));
        if ($normalizedRole === 'staff_tu') {
            $staffProfile = [
                'role' => 'staff_tu',
                'academic_unit_type' => $unitType,
                'service_category' => $serviceCategory,
            ];
            if (User::isStaffKeuangan($staffProfile)) {
                return 'Staff TU Keuangan';
            }
            return User::isStaffJurusanLevel($staffProfile)
                ? 'Staff TU Jurusan'
                : 'Staff TU Program Studi';
        }

        return match ($normalizedRole) {
            'master_admin', 'admin' => 'Master Admin',
            'verifikator'           => 'Kaprodi',
            'penandatangan'         => 'Pimpinan Jurusan',
            'mahasiswa'             => 'Mahasiswa',
            'dosen'                 => 'Dosen',
            default                 => ucwords(str_replace('_', ' ', $role)),
        };
    }

    /**
     * Memetakan nama action di audit_logs ke UI label, badge class, dan kategori.
     */
    public static function mapAction(string $action, string $desc = ''): array {
        $act = strtolower(trim($action));
        return match ($act) {
            'batch_submit_document', 'submit_document', 'batch_submission', 'create_submission_on_behalf' => [
                'label'    => 'Mengajukan',
                'class'    => 'badge-submit',
                'category' => 'pengajuan',
                'title'    => 'Pengajuan Dokumen'
            ],
            'self_sign', 'self_sign.signed' => [
                'label'    => 'TTD Mandiri',
                'class'    => 'badge-submit',
                'category' => 'pengajuan',
                'title'    => 'Tanda Tangan Mandiri'
            ],
            'check_document', 'verify_forward', 'forward', 'approve_verification' => [
                'label'    => ($act === 'approve_verification') ? 'Menyetujui' : (($act === 'check_document') ? 'Memeriksa' : 'Meneruskan'),
                'class'    => 'badge-forward',
                'category' => 'pemeriksaan',
                'title'    => 'Pemeriksaan Berkas'
            ],
            'update_flow', 'workflow_change', 'customize_approval_route' => [
                'label'    => 'Mengubah Alur',
                'class'    => 'badge-flow-change',
                'category' => 'alur',
                'title'    => 'Penyesuaian Alur'
            ],
            'forward_document' => [
                'label'    => 'Meneruskan',
                'class'    => 'badge-flow-change',
                'category' => 'alur',
                'title'    => 'Penyesuaian Alur'
            ],
            'upload_revision', 'reupload_revision' => [
                'label'    => 'Mengunggah perbaikan',
                'class'    => 'badge-revision',
                'category' => 'pemeriksaan',
                'title'    => 'Perbaikan Berkas'
            ],
            'reject_document', 'reject', 'return_for_revision', 'request_revision' => [
                'label'    => ($act === 'return_for_revision' || $act === 'request_revision') ? 'Minta Revisi' : 'Menolak',
                'class'    => 'badge-reject',
                'category' => 'pemeriksaan',
                'title'    => 'Surat Pengajuan Mahasiswa'
            ],
            'withdraw_document', 'cancel_lecturer_request' => [
                'label'    => 'Menarik Pengajuan',
                'class'    => 'badge-withdraw',
                'category' => 'pengajuan',
                'title'    => 'Surat Pengajuan'
            ],
            'sign_digital', 'allocate_number' => [
                'label'    => ($act === 'sign_digital') ? 'Tanda Tangan' : 'Nomor Terbit',
                'class'    => 'badge-number',
                'category' => 'nomor',
                'title'    => 'Surat Resmi Institusi'
            ],
            'submit_lecturer_request' => [
                'label'    => 'Minta Surat',
                'class'    => 'badge-lecturer',
                'category' => 'pengajuan',
                'title'    => 'Permohonan Surat Dosen'
            ],
            'fulfill_lecturer_request' => [
                'label'    => 'Kirim Surat',
                'class'    => 'badge-revision',
                'category' => 'pemeriksaan',
                'title'    => 'Surat Dinas Dosen'
            ],
            'reject_lecturer_request' => [
                'label'    => 'Menolak Permintaan',
                'class'    => 'badge-reject',
                'category' => 'pemeriksaan',
                'title'    => 'Tiket Permintaan Dosen'
            ],
            'document.downloaded' => [
                'label'    => 'Mengunduh',
                'class'    => 'badge-forward',
                'category' => 'pemeriksaan',
                'title'    => 'Unduh Berkas'
            ],
            'auth.login', 'login' => [
                'label'    => 'Masuk Sistem',
                'class'    => 'badge-forward',
                'category' => 'pemeriksaan',
                'title'    => 'Sesi Pengguna'
            ],
            'auth.logout', 'logout' => [
                'label'    => 'Keluar Sistem',
                'class'    => 'badge-withdraw',
                'category' => 'pemeriksaan',
                'title'    => 'Sesi Pengguna'
            ],
            default => [
                'label'    => ucwords(str_replace(['_', '.'], ' ', $action)),
                'class'    => 'badge-submit',
                'category' => 'pemeriksaan',
                'title'    => 'Dokumen Akademik'
            ]
        };
    }

    /**
     * Menentukan URL sah untuk tombol "Buka Dokumen" pada modal detail log sesuai lingkup ADR-0018.
     * Mengembalikan null jika dokumen berada di luar lingkup antrean/arsip Staff TU agar tidak memicu HTTP 403.
     *
     * @param array<string, mixed> $row
     * @param array<string, mixed>|null $unitScope
     */
    private static function resolveAuthorizedDocUrl(array $row, ?array $unitScope): ?string {
        $docId = (int) ($row['document_id'] ?? 0);
        if ($docId <= 0) {
            return null;
        }

        $routeType = strtolower(trim((string) ($row['route_type'] ?? '')));
        if ($routeType === 'tanda_tangan_mandiri' || $routeType === 'langsung_dosen') {
            return null;
        }

        $docStatus = strtolower(trim((string) ($row['doc_status'] ?? '')));
        $docCreatedBy = (int) ($row['doc_created_by'] ?? 0);
        $viewerUserId = (int) ($unitScope['viewer_user_id'] ?? $unitScope['user_id'] ?? 0);

        // 1. Dokumen yang dibuat sendiri oleh Staff TU login -> /staff/pengajuan/{id}
        if ($viewerUserId > 0 && $docCreatedBy === $viewerUserId) {
            return base_url('/staff/pengajuan/' . $docId);
        }

        // 2. Dokumen pada status Arsip -> /staff/archive?year=semua&search={code}
        if (in_array($docStatus, Archive::ARCHIVE_STATUSES, true)) {
            $searchKey = trim((string) ($row['submission_code'] ?? ''));
            if ($searchKey === '') {
                $searchKey = trim((string) ($row['letter_number'] ?? ''));
            }
            if ($searchKey !== '' && $searchKey !== '-') {
                return base_url('/staff/archive?year=semua&search=' . rawurlencode($searchKey));
            }
            return base_url('/staff/archive?year=semua');
        }

        // 3. Dokumen antrean aktif -> hanya izinkan /staff/queue/detail/{id} jika sesuai lingkup ketat ADR-0018
        if ($unitScope === null) {
            return base_url('/staff/queue/detail/' . $docId);
        }

        $unitType = strtolower(trim((string) ($unitScope['unit_type'] ?? 'prodi')));
        $unitId = (int) ($unitScope['unit_id'] ?? 0);
        $jurusanId = (int) ($unitScope['jurusan_id'] ?? ($unitType === 'jurusan' ? $unitId : 0));
        $reviewScope = strtolower(trim((string) ($row['doc_review_scope'] ?? '')));
        $docApplicantType = strtolower(trim((string) ($row['doc_applicant_type'] ?? '')));
        $docUnitId = (int) ($row['doc_unit_id'] ?? 0);
        $docUnitParentId = (int) ($row['doc_unit_parent_id'] ?? 0);

        if ($unitType === 'jurusan') {
            $inJurusan = ($jurusanId > 0) && ($docUnitId === $jurusanId || $docUnitParentId === $jurusanId);
            $matchesJurusanQueue = ($reviewScope === 'jurusan')
                || ($reviewScope === 'dosen' && in_array($docApplicantType, ['dosen', 'unit_internal'], true));
            if ($inJurusan && $matchesJurusanQueue) {
                return base_url('/staff/queue/detail/' . $docId);
            }
            return null;
        }

        $inProdi = ($unitId > 0) && ($docUnitId === $unitId);
        $matchesProdiQueue = ($reviewScope === 'prodi')
            || ($reviewScope === 'dosen' && $docApplicantType === 'mahasiswa');
        if ($inProdi && $matchesProdiQueue) {
            return base_url('/staff/queue/detail/' . $docId);
        }

        return null;
    }

    /**
     * Memformat tanggal ke sebutan Indonesia secara akurat dalam WIB (Asia/Jakarta).
     */
    public static function formatIndonesianDate(string $timestamp): array {
        $tz = new DateTimeZone('Asia/Jakarta');
        $trimmed = trim($timestamp);
        if ($trimmed !== '') {
            $ts = strtotime($trimmed);
            $dt = $ts !== false
                ? (new DateTimeImmutable('@' . $ts))->setTimezone($tz)
                : new DateTimeImmutable('now', $tz);
        } else {
            $dt = new DateTimeImmutable('now', $tz);
        }

        $day = $dt->format('j');
        $monthNum = (int) $dt->format('n');
        $year = $dt->format('Y');
        $time = $dt->format('H.i');

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthName = $months[$monthNum] ?? $dt->format('F');

        return [
            'date' => "{$day} {$monthName} {$year}",
            'time' => $time,
        ];
    }

    /**
     * Menstandarkan struktur step alur agar selalu memiliki 'name' dan 'status'.
     */
    public static function normalizeFlowSteps(array $steps): array {
        $normalized = [];
        foreach ($steps as $step) {
            if (is_string($step)) {
                $normalized[] = ['name' => $step, 'status' => 'normal'];
            } elseif (is_array($step)) {
                $normalized[] = [
                    'name'   => $step['name'] ?? $step['role_label'] ?? 'Pemeriksa',
                    'status' => $step['status'] ?? 'normal',
                ];
            }
        }
        return $normalized;
    }

    /**
     * Menambahkan catatan peristiwa audit baru (append-only)
     */
    public function logActivity(
        ?int $userId,
        ?int $documentId,
        string $action,
        ?string $description = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?string $changesJson = null
    ): bool {
        $stmt = $this->db->prepare("
            CALL sp_log_audit(
                p_action       => :action,
                p_audit_id     => NULL,
                p_description  => :description,
                p_document_id  => :document_id,
                p_user_id      => :user_id,
                p_ip_address   => :ip_address,
                p_changes_json => :changes_json,
                p_user_agent   => :user_agent
            )
        ");
        return $stmt->execute([
            'user_id'      => $userId,
            'document_id'  => $documentId,
            'action'       => $action,
            'description'  => $description,
            'ip_address'   => $ipAddress,
            'user_agent'   => $userAgent,
            'changes_json' => $changesJson,
        ]);
    }
}
