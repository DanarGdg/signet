<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class AuditLog extends Model {
    protected string $table = 'audit_logs';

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
     * Menghitung total rekam jejak audit nyata per tab dan per sub-filter kategori.
     */
    public function getActivityLogCounts(string $periode = '30'): array {
        $periodeWhere = '';
        if ($periode !== 'semua') {
            $days = ($periode === '7') ? 7 : (($periode === '90') ? 90 : 30);
            $periodeWhere = "WHERE a.created_at >= NOW() - INTERVAL '{$days} days'";
        }

        $sql = "
            SELECT 
                COUNT(CASE WHEN (
                    a.action LIKE 'settings.%' OR a.action LIKE 'dosen.settings.%' OR a.action LIKE '%config%' OR a.action LIKE '%setting%' OR a.action LIKE '%format%' OR a.action LIKE '%position%' OR a.action LIKE '%template%' OR a.action IN ('UPDATE_LETTER_FORMAT', 'UPDATE_SLA', 'POSITION_CHANGED', 'CHANGE_POSITION', 'UPDATE_POSITION', 'TEMPLATE_UPDATED')
                ) THEN 1 END) AS count_pengaturan,

                COUNT(CASE WHEN (
                    a.action IN ('CUSTOMIZE_APPROVAL_ROUTE', 'customize_approval_route', 'UPDATE_FLOW', 'update_flow', 'WORKFLOW_CHANGE', 'workflow_change', 'FORWARD_DOCUMENT', 'forward_document')
                ) THEN 1 END) AS count_alur,

                COUNT(CASE WHEN (
                    d.route_type = 'langsung_dosen'
                    OR a.action IN ('SUBMIT_LECTURER_REQUEST', 'CANCEL_LECTURER_REQUEST', 'FULFILL_LECTURER_REQUEST')
                ) THEN 1 END) AS count_dosen,

                COUNT(CASE WHEN (
                    NOT (a.action LIKE 'settings.%' OR a.action LIKE 'dosen.settings.%' OR a.action LIKE '%config%' OR a.action LIKE '%setting%' OR a.action LIKE '%format%' OR a.action LIKE '%position%' OR a.action LIKE '%template%' OR a.action IN ('UPDATE_LETTER_FORMAT', 'UPDATE_SLA', 'POSITION_CHANGED', 'CHANGE_POSITION', 'UPDATE_POSITION', 'TEMPLATE_UPDATED'))
                ) THEN 1 END) AS count_aktivitas,

                COUNT(CASE WHEN (
                    NOT (a.action LIKE 'settings.%' OR a.action LIKE 'dosen.settings.%' OR a.action LIKE '%config%' OR a.action LIKE '%setting%' OR a.action LIKE '%format%' OR a.action LIKE '%position%' OR a.action LIKE '%template%' OR a.action IN ('UPDATE_LETTER_FORMAT', 'UPDATE_SLA', 'POSITION_CHANGED', 'CHANGE_POSITION', 'UPDATE_POSITION', 'TEMPLATE_UPDATED'))
                    AND LOWER(a.action) IN ('batch_submit_document', 'submit_document', 'batch_submission', 'create_submission_on_behalf', 'self_sign', 'self_sign.signed', 'withdraw_document', 'cancel_lecturer_request', 'submit_lecturer_request')
                ) THEN 1 END) AS count_pengajuan,

                COUNT(CASE WHEN (
                    NOT (a.action LIKE 'settings.%' OR a.action LIKE 'dosen.settings.%' OR a.action LIKE '%config%' OR a.action LIKE '%setting%' OR a.action LIKE '%format%' OR a.action LIKE '%position%' OR a.action LIKE '%template%' OR a.action IN ('UPDATE_LETTER_FORMAT', 'UPDATE_SLA', 'POSITION_CHANGED', 'CHANGE_POSITION', 'UPDATE_POSITION', 'TEMPLATE_UPDATED'))
                    AND LOWER(a.action) IN ('sign_digital', 'allocate_number')
                ) THEN 1 END) AS count_nomor,

                COUNT(CASE WHEN (
                    NOT (a.action LIKE 'settings.%' OR a.action LIKE 'dosen.settings.%' OR a.action LIKE '%config%' OR a.action LIKE '%setting%' OR a.action LIKE '%format%' OR a.action LIKE '%position%' OR a.action LIKE '%template%' OR a.action IN ('UPDATE_LETTER_FORMAT', 'UPDATE_SLA', 'POSITION_CHANGED', 'CHANGE_POSITION', 'UPDATE_POSITION', 'TEMPLATE_UPDATED'))
                    AND LOWER(a.action) IN ('update_flow', 'workflow_change', 'customize_approval_route', 'forward_document')
                ) THEN 1 END) AS count_sub_alur,

                COUNT(CASE WHEN (
                    a.action IN ('CUSTOMIZE_APPROVAL_ROUTE', 'customize_approval_route', 'UPDATE_FLOW', 'update_flow', 'WORKFLOW_CHANGE', 'workflow_change', 'FORWARD_DOCUMENT', 'forward_document')
                    AND (a.document_id IS NOT NULL OR a.changes_json LIKE '%per_dokumen%')
                ) THEN 1 END) AS count_alur_per_dokumen,

                COUNT(CASE WHEN (
                    a.action IN ('CUSTOMIZE_APPROVAL_ROUTE', 'customize_approval_route', 'UPDATE_FLOW', 'update_flow', 'WORKFLOW_CHANGE', 'workflow_change', 'FORWARD_DOCUMENT', 'forward_document')
                    AND (a.document_id IS NULL AND (a.changes_json IS NULL OR a.changes_json NOT LIKE '%per_dokumen%'))
                ) THEN 1 END) AS count_alur_default

            FROM {$this->table} a
            LEFT JOIN documents d ON a.document_id = d.id
            {$periodeWhere}
        ";

        $res = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];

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
     */
    public function getDistinctActors(): array {
        $stmt = $this->db->query("
            SELECT DISTINCT
                COALESCE(st.name, l.name, s.name, adm.name, u.email, 'Sistem') AS name,
                u.role,
                s.service_category AS staff_service_category,
                s_au.type AS staff_unit_type
            FROM {$this->table} a
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff s ON u.id = s.user_id
            LEFT JOIN academic_units s_au ON s.academic_unit_id = s_au.id
            LEFT JOIN admins adm ON u.id = adm.user_id
            WHERE u.id IS NOT NULL
            ORDER BY name ASC
        ");

        $actors = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $result = [];
        foreach ($actors as $act) {
            $name = trim((string)($act['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $result[] = [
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

        // 1. Klausa Tab & Subfilter
        if ($tab === 'aktivitas') {
            $where[] = "NOT (a.action LIKE 'settings.%' OR a.action LIKE 'dosen.settings.%' OR a.action LIKE '%config%' OR a.action LIKE '%setting%' OR a.action LIKE '%format%' OR a.action LIKE '%position%' OR a.action LIKE '%template%' OR a.action IN ('UPDATE_LETTER_FORMAT', 'UPDATE_SLA', 'POSITION_CHANGED', 'CHANGE_POSITION', 'UPDATE_POSITION', 'TEMPLATE_UPDATED'))";
            
            if ($subtab === 'pengajuan') {
                $where[] = "LOWER(a.action) IN ('batch_submit_document', 'submit_document', 'batch_submission', 'create_submission_on_behalf', 'self_sign', 'self_sign.signed', 'withdraw_document', 'cancel_lecturer_request', 'submit_lecturer_request')";
            } elseif ($subtab === 'nomor') {
                $where[] = "LOWER(a.action) IN ('sign_digital', 'allocate_number')";
            } elseif ($subtab === 'alur') {
                $where[] = "LOWER(a.action) IN ('update_flow', 'workflow_change', 'customize_approval_route', 'forward_document')";
            } elseif ($subtab === 'pemeriksaan') {
                $where[] = "LOWER(a.action) NOT IN ('batch_submit_document', 'submit_document', 'batch_submission', 'create_submission_on_behalf', 'self_sign', 'self_sign.signed', 'withdraw_document', 'cancel_lecturer_request', 'submit_lecturer_request', 'sign_digital', 'allocate_number', 'update_flow', 'workflow_change', 'customize_approval_route', 'forward_document')";
            }
        } elseif ($tab === 'alur') {
            $where[] = "a.action IN ('CUSTOMIZE_APPROVAL_ROUTE', 'customize_approval_route', 'UPDATE_FLOW', 'update_flow', 'WORKFLOW_CHANGE', 'workflow_change', 'FORWARD_DOCUMENT', 'forward_document')";

            if ($subtab === 'per_dokumen') {
                $where[] = "(a.document_id IS NOT NULL OR a.changes_json LIKE '%per_dokumen%')";
            } elseif ($subtab === 'alur_default') {
                $where[] = "(a.document_id IS NULL AND (a.changes_json IS NULL OR a.changes_json NOT LIKE '%per_dokumen%'))";
            }
        } elseif ($tab === 'dosen') {
            $where[] = "(d.route_type = 'langsung_dosen' OR a.action IN ('SUBMIT_LECTURER_REQUEST', 'CANCEL_LECTURER_REQUEST', 'FULFILL_LECTURER_REQUEST'))";
        } elseif ($tab === 'pengaturan') {
            $where[] = "(a.action LIKE 'settings.%' OR a.action LIKE 'dosen.settings.%' OR a.action LIKE '%config%' OR a.action LIKE '%setting%' OR a.action LIKE '%format%' OR a.action LIKE '%position%' OR a.action LIKE '%template%' OR a.action IN ('UPDATE_LETTER_FORMAT', 'UPDATE_SLA', 'POSITION_CHANGED', 'CHANGE_POSITION', 'UPDATE_POSITION', 'TEMPLATE_UPDATED'))";
        }

        // 2. Filter Pencarian Bebas
        if ($search !== '') {
            $where[] = "(d.title ILIKE :s1 OR d.submission_code ILIKE :s2 OR d.letter_number ILIKE :s3 OR a.description ILIKE :s4 OR COALESCE(st.name, l.name, s.name, adm.name, u.email) ILIKE :s5 OR a.action ILIKE :s6 OR a.changes_json ILIKE :s7)";
            for ($i = 1; $i <= 7; $i++) {
                $bindings["s{$i}"] = "%{$search}%";
            }
        }

        // 3. Filter Pelaku
        if ($pelaku !== 'all' && $pelaku !== '') {
            $where[] = "COALESCE(st.name, l.name, s.name, adm.name, u.email) = :pelaku";
            $bindings['pelaku'] = $pelaku;
        }

        // 4. Filter Periode Waktu
        if ($periode !== 'semua') {
            $days = ($periode === '7') ? 7 : (($periode === '90') ? 90 : 30);
            $where[] = "a.created_at >= NOW() - INTERVAL '{$days} days'";
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Hitung total baris terfilter
        $countSql = "
            SELECT COUNT(a.id)
            FROM {$this->table} a
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff s ON u.id = s.user_id
            LEFT JOIN admins adm ON u.id = adm.user_id
            LEFT JOIN documents d ON a.document_id = d.id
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
                (SELECT l2.name FROM document_approval_steps das2 JOIN users u2 ON das2.approver_user_id = u2.id JOIN lecturers l2 ON u2.id = l2.user_id WHERE das2.document_id = d.id AND (das2.action_type = 'sign' OR das2.step_order = 1) ORDER BY (CASE WHEN das2.action_type = 'sign' THEN 0 ELSE 1 END) ASC, das2.step_order ASC, das2.id ASC LIMIT 1) AS dosen_tujuan
            FROM {$this->table} a
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff s ON u.id = s.user_id
            LEFT JOIN academic_units s_au ON s.academic_unit_id = s_au.id
            LEFT JOIN admins adm ON u.id = adm.user_id
            LEFT JOIN documents d ON a.document_id = d.id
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
                        'revision_needed'   => ['status' => 'Perlu Revisi', 'class' => 'badge-revision'],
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
            $cat = strtolower(trim((string) ($serviceCategory ?? '')));
            $uType = strtolower(trim((string) ($unitType ?? '')));
            if (str_contains($cat, 'jurusan') || ($uType === 'jurusan' && !str_contains($cat, 'prodi'))) {
                return 'Staff TU Jurusan';
            }
            return 'Staff TU Program Studi';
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
            'update_flow', 'workflow_change', 'customize_approval_route', 'forward_document' => [
                'label'    => ($act === 'customize_approval_route') ? 'Mengubah alur' : 'Meneruskan',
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
     * Memformat tanggal ke sebutan Indonesia (contoh: 17 November 2026).
     */
    public static function formatIndonesianDate(string $timestamp): array {
        $dt = !empty($timestamp) ? strtotime($timestamp) : time();
        $day = date('j', $dt);
        $monthNum = (int)date('n', $dt);
        $year = date('Y', $dt);
        $time = date('H.i', $dt);

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthName = $months[$monthNum] ?? date('F', $dt);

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
