<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

/**
 * DosenDashboard - statistik, antrean, dan telaah dokumen untuk modul Dosen v2.
 *
 * Mengacu pada:
 * - docs/db-redesign/04-screen-queries.sql (Layar 5 & Layar 6)
 * - ADR 0001 (Konsolidasi Peran Dosen)
 * - ADR 0004 & 0005 (Workflow & Kredensial Tanda Tangan)
 */
class DosenDashboard extends Model {
    /**
     * Mengambil ringkasan metrik kartu beranda, 5 dokumen prioritas teratas,
     * serta jumlah dokumen terlama (> 2 hari).
     *
     * @return array{stats: array<string, int>, documents: array<int, array<string, mixed>>, older_count: int}
     */
    public function overviewForUser(int $userId): array {
        // 1. Ringkasan Metrik (Layar 5.1)
        $statSql = "
            SELECT 
                COALESCE(COUNT(CASE WHEN d.route_type != 'langsung_dosen' AND das.action_type = 'sign' AND das.status = 'pending' AND d.status = 'waiting_signature' THEN 1 END), 0) AS count_waiting_signature,
                COALESCE(COUNT(CASE WHEN d.route_type != 'langsung_dosen' AND das.action_type = 'verify' AND das.status = 'pending' AND d.status = 'in_verification' THEN 1 END), 0) AS count_waiting_verification,
                COALESCE(COUNT(CASE WHEN d.route_type = 'langsung_dosen' AND das.status = 'pending' AND d.status IN ('in_verification', 'waiting_signature') THEN 1 END), 0) AS count_direct_dosen
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            WHERE das.approver_user_id = :uid
              AND das.step_order = d.current_step
        ";
        $statStmt = $this->db->prepare($statSql);
        $statStmt->execute(['uid' => $userId]);
        $statRow = $statStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Hitung tanda tangan bulan ini
        $signedStmt = $this->db->prepare("
            SELECT COUNT(*) 
            FROM signatures 
            WHERE user_id = :uid 
              AND EXTRACT(MONTH FROM signed_at) = EXTRACT(MONTH FROM CURRENT_DATE) 
              AND EXTRACT(YEAR FROM signed_at) = EXTRACT(YEAR FROM CURRENT_DATE)
        ");
        $signedStmt->execute(['uid' => $userId]);
        $signedThisMonth = (int) $signedStmt->fetchColumn();

        $stats = [
            'signature' => (int) ($statRow['count_waiting_signature'] ?? 0),
            'approval'  => (int) ($statRow['count_waiting_verification'] ?? 0),
            'students'  => (int) ($statRow['count_direct_dosen'] ?? 0),
            'completed' => $signedThisMonth,
        ];

        // 2. Daftar 5 Dokumen Prioritas yang Menunggu Tindakan Dosen
        $docSql = "
            SELECT 
                d.id,
                d.submission_code,
                d.title,
                d.route_type,
                COALESCE(s.name, l.name, u.email, 'Internal') AS applicant,
                das.role_label,
                CASE WHEN das.action_type = 'verify' THEN 'ACC' ELSE 'Tanda tangan' END AS action_label,
                das.action_type,
                d.created_at,
                FLOOR(EXTRACT(EPOCH FROM (NOW() - d.created_at)) / 86400)::int AS waiting_days
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            LEFT JOIN users u ON d.applicant_user_id = u.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id
            WHERE das.approver_user_id = :uid
              AND das.status = 'pending'
              AND das.step_order = d.current_step
              AND (
                  (d.route_type = 'langsung_dosen' AND d.status IN ('in_verification', 'waiting_signature'))
                  OR (
                      d.route_type != 'langsung_dosen'
                      AND (
                          (das.action_type = 'verify' AND d.status = 'in_verification')
                          OR (das.action_type = 'sign' AND d.status = 'waiting_signature')
                      )
                  )
              )
            ORDER BY d.created_at ASC
            LIMIT 5
        ";
        $docStmt = $this->db->prepare($docSql);
        $docStmt->execute(['uid' => $userId]);
        $documents = $docStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($documents as &$doc) {
            $doc['id'] = (int) $doc['id'];
            $doc['waiting_days'] = (int) $doc['waiting_days'];
            if (($doc['route_type'] ?? '') === 'langsung_dosen') {
                $doc['action_url'] = '/dosen/perlu-tindakan/dari-mahasiswa/' . $doc['id'];
            } else {
                $doc['action_url'] = ($doc['action_type'] === 'verify')
                    ? '/dosen/perlu-tindakan/acc/' . $doc['id']
                    : '/dosen/perlu-tindakan/tanda-tangan/' . $doc['id'];
            }
        }
        unset($doc);

        // 3. Dokumen Terlama (> 2 hari)
        $olderStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            WHERE das.approver_user_id = :uid
              AND das.status = 'pending'
              AND das.step_order = d.current_step
              AND (
                  (d.route_type = 'langsung_dosen' AND d.status IN ('in_verification', 'waiting_signature'))
                  OR (
                      d.route_type != 'langsung_dosen'
                      AND (
                          (das.action_type = 'verify' AND d.status = 'in_verification')
                          OR (das.action_type = 'sign' AND d.status = 'waiting_signature')
                      )
                  )
              )
              AND d.created_at < NOW() - INTERVAL '2 days'
        ");
        $olderStmt->execute(['uid' => $userId]);
        $olderCount = (int) $olderStmt->fetchColumn();

        return [
            'stats'       => $stats,
            'documents'   => $documents,
            'older_count' => $olderCount,
        ];
    }

    /**
     * Mengambil antrean dokumen yang memerlukan persetujuan (ACC) dari user dosen.
     * Dikelompokkan per jenis dokumen.
     *
     * @return array<int, array{key: string, name: string, documents: array<int, array<string, mixed>>}>
     */
    public function getAccQueueForUser(int $userId): array {
        $sql = "
            SELECT 
                d.id,
                d.submission_code AS code,
                d.title,
                dt.name AS document_type_name,
                dt.code AS document_type_code,
                COALESCE(s.name, l.name, u.email, 'Pemohon') AS applicant,
                COALESCE(s.nim, l.nip, '-') AS applicant_identifier,
                s.class_name,
                au.name AS academic_unit_name,
                das.id AS step_id,
                das.step_order,
                das.role_label AS role,
                d.route_type,
                d.current_step,
                d.status,
                d.created_at,
                FLOOR(EXTRACT(EPOCH FROM (NOW() - d.created_at)) / 86400)::int AS waiting_days
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users u ON d.applicant_user_id = u.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id
            LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
            WHERE das.approver_user_id = :uid
              AND das.action_type = 'verify'
              AND das.status = 'pending'
              AND das.step_order = d.current_step
              AND d.route_type != 'langsung_dosen'
              AND d.status = 'in_verification'
            ORDER BY dt.name ASC, d.created_at ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->groupQueueRows($rows);
    }

    /**
     * Mengambil antrean dokumen yang siap ditandatangani oleh pejabat / dosen.
     * Dikelompokkan per jenis dokumen.
     *
     * @return array<int, array{key: string, name: string, documents: array<int, array<string, mixed>>}>
     */
    public function getSignatureQueueForUser(int $userId): array {
        $sql = "
            SELECT 
                d.id,
                d.submission_code AS code,
                d.title,
                dt.name AS document_type_name,
                dt.code AS document_type_code,
                COALESCE(s.name, l.name, u.email, 'Pemohon') AS applicant,
                COALESCE(s.nim, l.nip, '-') AS applicant_identifier,
                s.class_name,
                au.name AS academic_unit_name,
                das.id AS step_id,
                das.step_order,
                das.role_label AS role,
                d.route_type,
                d.current_step,
                d.status,
                d.created_at,
                FLOOR(EXTRACT(EPOCH FROM (NOW() - d.created_at)) / 86400)::int AS waiting_days
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users u ON d.applicant_user_id = u.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id
            LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
            WHERE das.approver_user_id = :uid
              AND das.action_type = 'sign'
              AND das.status = 'pending'
              AND das.step_order = d.current_step
              AND d.route_type != 'langsung_dosen'
              AND d.status = 'waiting_signature'
            ORDER BY dt.name ASC, d.created_at ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->groupQueueRows($rows);
    }

    /**
     * Mengelompokkan baris antrean per jenis dokumen (document_type_name).
     */
    private function groupQueueRows(array $rows): array {
        $grouped = [];

        foreach ($rows as $row) {
            $typeName = $row['document_type_name'];
            $typeKey = strtolower(trim((string) preg_replace('/[^A-Za-z0-9-]+/', '-', $row['document_type_code'] ?: $typeName), '-'));

            if (!isset($grouped[$typeName])) {
                $grouped[$typeName] = [
                    'key'       => $typeKey,
                    'name'      => $typeName,
                    'documents' => [],
                ];
            }

            $unitSuffix = trim((string) ($row['academic_unit_name'] ?? ''));
            $applicantMeta = !empty($row['class_name'])
                ? ($row['applicant_identifier'] . ' · ' . $row['class_name'])
                : ($unitSuffix !== '' ? ($row['applicant_identifier'] . ' · ' . $unitSuffix) : (string) $row['applicant_identifier']);

            $steps = $this->getApprovalStepsForDocument((int) $row['id'], (int) $row['current_step']);

            $grouped[$typeName]['documents'][] = [
                'id'             => (int) $row['id'],
                'code'           => $row['code'],
                'applicant'      => $row['applicant'],
                'applicant_meta' => $applicantMeta,
                'role'           => $row['role'],
                'waiting_days'   => (int) $row['waiting_days'],
                'steps'          => $steps,
            ];
        }

        return array_values($grouped);
    }

    /**
     * Mengambil alur langkah persetujuan dokumen untuk visualisasi status step.
     */
    public function getApprovalStepsForDocument(int $documentId, int $currentStep): array {
        $stmt = $this->db->prepare("
            SELECT step_order, role_label, action_type, status
            FROM document_approval_steps
            WHERE document_id = :doc_id
            ORDER BY step_order ASC
        ");
        $stmt->execute(['doc_id' => $documentId]);
        $rawSteps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $steps = [
            ['label' => 'Diajukan', 'state' => 'done']
        ];

        foreach ($rawSteps as $s) {
            $state = 'pending';
            if ($s['status'] === 'approved') {
                $state = 'done';
            } elseif ($s['status'] === 'pending') {
                $state = ((int) $s['step_order'] === $currentStep) ? 'active' : 'pending';
            } elseif ($s['status'] === 'rejected') {
                $state = 'rejected';
            }
            $steps[] = [
                'label' => $s['role_label'],
                'state' => $state,
            ];
        }

        return $steps;
    }

    /**
     * Mengambil daftar kartu dokumen pengajuan langsung dari mahasiswa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFromStudentQueueForUser(int $userId): array {
        $sql = "
            SELECT 
                d.id,
                d.submission_code AS code,
                d.title,
                COALESCE(s.name, u.email, 'Mahasiswa') AS applicant,
                COALESCE(s.nim, '-') AS nim,
                COALESCE(s.class_name, '-') AS class,
                'Langsung ke dosen' AS route_label,
                d.created_at,
                FLOOR(EXTRACT(EPOCH FROM (NOW() - d.created_at)) / 3600)::int AS waiting_hours,
                das.role_label AS role,
                das.step_order,
                d.current_step
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            LEFT JOIN users u ON d.applicant_user_id = u.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id
            WHERE das.approver_user_id = :uid
              AND das.status = 'pending'
              AND das.step_order = d.current_step
              AND d.route_type = 'langsung_dosen'
              AND d.status IN ('in_verification', 'waiting_signature')
            ORDER BY d.created_at ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cards = [];
        foreach ($rows as $row) {
            $cards[] = [
                'id'              => (int) $row['id'],
                'title'           => $row['title'],
                'code'            => $row['code'],
                'applicant'       => $row['applicant'],
                'nim'             => $row['nim'],
                'class'           => $row['class'],
                'route_label'     => $row['route_label'],
                'submitted_label' => $this->formatIndoDate((string) $row['created_at']),
                'waiting_hours'   => (int) $row['waiting_hours'],
                'role'            => $row['role'],
                'steps'           => $this->getApprovalStepsForDocument((int) $row['id'], (int) $row['current_step']),
            ];
        }

        return $cards;
    }

    /**
     * Mengambil detail dokumen untuk telaah berkas dosen, dengan pemeriksaan wewenang akun dosen.
     */
    public function findDetailForUser(string $mode, int $documentId, int $userId): ?array {
        $sql = "
            SELECT 
                d.id,
                d.submission_code AS code,
                d.title,
                d.subject,
                d.route_type,
                d.status AS document_status,
                d.status AS raw_status,
                d.current_step,
                d.file_path,
                d.letter_number,
                d.created_at,
                dt.name AS document_type,
                dt.review_scope,
                COALESCE(s.name, l.name, u.email, 'Pemohon') AS applicant,
                COALESCE(s.nim, l.nip, '') AS nim,
                COALESCE(s.class_name, '') AS class,
                au.name AS prodi_name,
                das.id AS step_id,
                das.step_order,
                das.role_label AS role,
                das.action_type,
                das.status AS step_status,
                das.decision_note,
                FLOOR(EXTRACT(EPOCH FROM (NOW() - d.created_at)) / 86400)::int AS waiting_days,
                FLOOR(EXTRACT(EPOCH FROM (NOW() - d.created_at)) / 3600)::int AS waiting_hours
            FROM documents d
            JOIN document_types dt ON d.document_type_id = dt.id
            JOIN document_approval_steps das ON das.document_id = d.id
            LEFT JOIN users u ON d.applicant_user_id = u.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id
            LEFT JOIN lecturers l ON d.applicant_user_id = l.user_id
            LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
            WHERE d.id = :id
              AND d.status != 'draft'
              AND das.approver_user_id = :uid
            ORDER BY CASE WHEN das.status = 'pending' THEN 0 ELSE 1 END, das.step_order ASC
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentId, 'uid' => $userId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$doc) {
            return null;
        }

        $doc['id'] = (int) $doc['id'];
        $doc['waiting_days'] = (int) $doc['waiting_days'];
        $doc['waiting_hours'] = (int) $doc['waiting_hours'];

        // Format tanggal Indonesia
        $doc['submitted_date'] = $this->formatIndoDate($doc['created_at']);

        // Format applicant_meta
        $metaParts = [];
        if (!empty($doc['nim'])) {
            $metaParts[] = $doc['nim'];
        }
        if (!empty($doc['class'])) {
            $metaParts[] = $doc['class'];
        } elseif (!empty($doc['prodi_name'])) {
            $metaParts[] = $doc['prodi_name'];
        }
        $doc['applicant_meta'] = implode(' · ', $metaParts);

        // Status badge UI & kelayakan aksi
        $rawDocStatus = (string) ($doc['document_status'] ?? '');
        $isTerminalDoc = in_array($rawDocStatus, ['signed', 'rejected', 'withdrawn'], true);
        $isStepCurrent = !$isTerminalDoc
            && ($doc['step_status'] ?? '') === 'pending'
            && (int) ($doc['step_order'] ?? 0) === (int) ($doc['current_step'] ?? -1);
        $doc['can_take_action'] = $isStepCurrent && match ($mode) {
            'acc'            => $rawDocStatus === 'in_verification' && ($doc['action_type'] ?? '') === 'verify',
            'tanda_tangan'   => $rawDocStatus === 'waiting_signature' && ($doc['action_type'] ?? '') === 'sign',
            'dari_mahasiswa' => ($doc['route_type'] ?? '') === 'langsung_dosen' && in_array($rawDocStatus, ['in_verification', 'waiting_signature'], true),
            default          => false,
        };

        $doc['status'] = match ($rawDocStatus) {
            'signed'    => 'Selesai',
            'rejected'  => 'Ditolak',
            'withdrawn' => 'Ditarik',
            default     => match ($mode) {
                'acc'            => 'Menunggu Verifikasi',
                'tanda_tangan'   => 'Menunggu TTD',
                'dari_mahasiswa' => 'Menunggu Tindakan Dosen',
                default          => 'Menunggu Tindakan',
            },
        };

        // Pemeriksaan TU dari audit_logs jika ada
        $auditStmt = $this->db->prepare("
            SELECT COALESCE(st.name, l.name, u.email, 'Staff TU') AS name, al.created_at, al.description
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            LEFT JOIN staff st ON al.user_id = st.user_id
            LEFT JOIN lecturers l ON al.user_id = l.user_id
            WHERE al.document_id = :doc_id 
              AND al.action = 'FORWARD_DOCUMENT'
            ORDER BY al.id DESC 
            LIMIT 1
        ");
        $auditStmt->execute(['doc_id' => $documentId]);
        $audit = $auditStmt->fetch(PDO::FETCH_ASSOC);

        $doc['checked_by']   = $audit['name'] ?? 'Staff TU';
        $doc['checked_date'] = !empty($audit['created_at']) ? $this->formatIndoDate($audit['created_at']) : $doc['submitted_date'];
        $rawAuditDesc = trim((string) ($audit['description'] ?? ''));
        if ($rawAuditDesc === '' || $rawAuditDesc === 'Staff TU meneruskan dokumen.') {
            $doc['check_note'] = '';
        } elseif (str_starts_with($rawAuditDesc, 'Staff TU meneruskan dokumen: ')) {
            $doc['check_note'] = trim(substr($rawAuditDesc, strlen('Staff TU meneruskan dokumen: ')));
        } else {
            $doc['check_note'] = $rawAuditDesc;
        }

        // Timeline alur dokumen
        $allStepsStmt = $this->db->prepare("
            SELECT 
                das.step_order,
                das.approver_user_id,
                das.role_label,
                das.action_type,
                das.status,
                COALESCE(l.name, st.name, u.email, das.role_label) AS approver_name
            FROM document_approval_steps das
            LEFT JOIN users u ON das.approver_user_id = u.id
            LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
            LEFT JOIN staff st ON das.approver_user_id = st.user_id
            WHERE das.document_id = :doc_id
            ORDER BY das.step_order ASC
        ");
        $allStepsStmt->execute(['doc_id' => $documentId]);
        $allSteps = $allStepsStmt->fetchAll(PDO::FETCH_ASSOC);

        $timeline = [];
        $timeline[] = [
            'label'           => 'Diajukan',
            'name'            => $doc['applicant'],
            'state'           => 'done',
            'action_type'     => 'submit',
            'is_current_user' => false,
        ];

        foreach ($allSteps as $st) {
            $state = 'pending';
            if ($st['status'] === 'approved') {
                $state = 'done';
            } elseif ($st['status'] === 'pending') {
                $state = (!$isTerminalDoc && (int) $st['step_order'] === (int) $doc['current_step']) ? 'active' : 'pending';
            } elseif ($st['status'] === 'rejected') {
                $state = 'rejected';
            }

            $timeline[] = [
                'label'            => $st['role_label'],
                'name'             => $st['approver_name'],
                'state'            => $state,
                'action_type'      => $st['action_type'],
                'approver_user_id' => (int) ($st['approver_user_id'] ?? 0),
                'is_current_user'  => ((int) ($st['approver_user_id'] ?? 0) === $userId),
            ];
        }

        $timeline[] = [
            'label'           => 'Selesai',
            'name'            => 'Dokumen dapat diunduh',
            'state'           => ($doc['document_status'] === 'signed' ? 'done' : 'pending'),
            'action_type'     => 'done',
            'is_current_user' => false,
        ];

        $doc['timeline'] = $timeline;

        return $doc;
    }

    /**
     * Mencari langkah pending dokumen untuk approver user tertentu sebelum submit tindakan.
     */
    public function findPendingForUser(int $documentId, int $userId): ?array {
        $sql = "
            SELECT 
                d.id,
                d.submission_code AS code,
                d.title,
                d.route_type,
                d.status AS document_status,
                d.status AS raw_status,
                d.current_step,
                d.file_path,
                das.id AS step_id,
                das.step_order,
                das.role_label,
                das.action_type,
                das.status AS step_status
            FROM documents d
            JOIN document_approval_steps das ON das.document_id = d.id
            WHERE d.id = :id
              AND d.status != 'draft'
              AND das.approver_user_id = :uid
              AND das.status = 'pending'
              AND das.step_order = d.current_step
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentId, 'uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Memeriksa keberadaan dokumen untuk pengunduhan / pratinjau PDF bagi dosen yang bersangkutan.
     */
    public function findForUser(int $documentId, int $userId): ?array {
        $sql = "
            SELECT 
                d.id,
                d.title,
                d.file_path,
                d.status
            FROM documents d
            WHERE d.id = :id
              AND d.status != 'draft'
              AND EXISTS (
                  SELECT 1 FROM document_approval_steps das 
                  WHERE das.document_id = d.id AND das.approver_user_id = :uid
              )
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentId, 'uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Mengalihkan dokumen pengajuan langsung dari mahasiswa ke antrean Staff TU.
     */
    public function forwardToStaffTu(int $documentId, int $actorUserId, string $note): bool {
        $isNested = $this->db->inTransaction();
        if (!$isNested) {
            $this->db->beginTransaction();
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $docStmt = $this->db->prepare("
                SELECT d.id, d.applicant_type, d.applicant_user_id, d.created_by, d.applicant_academic_unit_id,
                       COALESCE(s.academic_unit_id, d.applicant_academic_unit_id, l.academic_unit_id) AS effective_unit_id
                FROM documents d
                LEFT JOIN students s ON s.user_id = d.applicant_user_id AND d.applicant_type = 'mahasiswa'
                LEFT JOIN lecturers l ON l.user_id = d.applicant_user_id AND d.applicant_type = 'dosen'
                WHERE d.id = :id
                LIMIT 1
            ");
            $docStmt->execute(['id' => $documentId]);
            $docRow = $docStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $actorStmt = $this->db->prepare("
                SELECT COALESCE(l.name, u.email, 'Dosen') AS actor_name
                FROM users u
                LEFT JOIN lecturers l ON l.user_id = u.id
                WHERE u.id = :uid
                LIMIT 1
            ");
            $actorStmt->execute(['uid' => $actorUserId]);
            $actorName = (string) ($actorStmt->fetchColumn() ?: 'Dosen');

            $upd = $this->db->prepare("
                UPDATE documents 
                SET route_type = 'pejabat',
                    status = 'checking_staff',
                    current_step = 0,
                    notes = CASE 
                        WHEN notes IS NOT NULL AND notes != '' 
                        THEN CONCAT(notes, E'\n[Dialihkan ke TU oleh Dosen]: ', CAST(:note AS TEXT)) 
                        ELSE CONCAT('[Dialihkan ke TU oleh Dosen]: ', CAST(:note2 AS TEXT)) 
                    END,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $upd->execute([
                'note'  => $note,
                'note2' => $note,
                'id'    => $documentId,
            ]);

            // Hapus langkah dosen tujuan lama dan sisipkan langkah aktif Staff TU (step_order = 0)
            $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id AND role_type != 'staff_tu'")
                ->execute(['id' => $documentId]);

            $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                ) VALUES (
                    :doc_id, 0, NULL, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending', NOW()
                )
                ON CONFLICT (document_id, step_order) DO UPDATE SET
                    status = 'pending',
                    approver_user_id = NULL,
                    rejection_reason = NULL,
                    decision_note = NULL,
                    action_at = NULL
            ")->execute(['doc_id' => $documentId]);

            // Audit log
            $audit = $this->db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'FORWARD_DOCUMENT', :desc, NOW())
            ");
            $audit->execute([
                'uid'    => $actorUserId,
                'doc_id' => $documentId,
                'desc'   => "Dosen mengalihkan dokumen ke Staff TU: {$note}",
            ]);

            // Notifikasi eksklusif ke satu tingkat antrean sesuai ADR-0018:
            // Mahasiswa -> hanya Staff TU Prodi asal; Dosen/Unit Kelembagaan -> hanya Staff TU Jurusan induk.
            $applicantType = strtolower(trim((string) ($docRow['applicant_type'] ?? 'mahasiswa')));
            $unitId = (int) ($docRow['effective_unit_id'] ?? 0);
            $staffUserIds = [];
            if ($unitId > 0) {
                $targetUnitId = $unitId;
                if ($applicantType !== 'mahasiswa') {
                    $jurStmt = $this->db->prepare("
                        SELECT CASE WHEN au.type = 'prodi' THEN au.parent_id ELSE au.id END
                        FROM academic_units au
                        WHERE au.id = :unit_id
                        LIMIT 1
                    ");
                    $jurStmt->execute(['unit_id' => $unitId]);
                    $targetUnitId = (int) ($jurStmt->fetchColumn() ?: 0);
                }
                if ($targetUnitId > 0) {
                    $staffStmt = $this->db->prepare("
                        SELECT st.user_id
                        FROM staff st
                        JOIN users u ON u.id = st.user_id
                        WHERE u.role = 'staff_tu'
                          AND u.is_active = 1
                          AND st.academic_unit_id = :unit_id
                    ");
                    $staffStmt->execute(['unit_id' => $targetUnitId]);
                    $staffUserIds = array_map('intval', $staffStmt->fetchAll(PDO::FETCH_COLUMN));
                }
            }

            $notif = $this->db->prepare("
                INSERT INTO notifications (user_id, document_id, title, message, created_at)
                VALUES (:uid, :doc_id, :title, :msg, NOW())
            ");
            foreach (array_unique($staffUserIds) as $stfUid) {
                $notif->execute([
                    'uid'    => $stfUid,
                    'doc_id' => $documentId,
                    'title'  => 'Dokumen Masuk dari Pengalihan Dosen',
                    'msg'    => "Dokumen dialihkan ke loket Staff TU oleh {$actorName}: {$note}",
                ]);
            }

            // Notifikasi ke Mahasiswa (pemohon / pembuat dokumen)
            $applicantUid = (int) ($docRow['applicant_user_id'] ?? $docRow['created_by'] ?? 0);
            if ($applicantUid > 0) {
                $notif->execute([
                    'uid'    => $applicantUid,
                    'doc_id' => $documentId,
                    'title'  => 'Dokumen Dialihkan ke Staff TU',
                    'msg'    => "Pengajuan Anda dialihkan ke Staff TU oleh {$actorName}: {$note}",
                ]);
            }

            if (!$isNested) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mengenali kunci jabatan struktural kanonik ('kaprodi' | 'sekjur' | 'kajur') dari label jabatan.
     */
    public static function detectStructuralRoleKey(string $text): string {
        $t = mb_strtolower(trim($text));
        if ($t === '') {
            return '';
        }
        if (
            str_contains($t, 'kaprodi')
            || str_contains($t, 'kepala program studi')
            || str_contains($t, 'ketua program studi')
            || str_contains($t, 'ketua prodi')
            || str_contains($t, 'kepala prodi')
        ) {
            return 'kaprodi';
        }
        if (
            str_contains($t, 'sekjur')
            || str_contains($t, 'sekretaris jurusan')
        ) {
            return 'sekjur';
        }
        if (
            str_contains($t, 'kajur')
            || str_contains($t, 'kepala jurusan')
            || str_contains($t, 'ketua jurusan')
        ) {
            return 'kajur';
        }
        return '';
    }

    /**
     * Mengenali jabatan struktural dosen saat ini (kaprodi / sekjur / kajur) untuk default filter.
     *
     * @return array{key: string, label: string}
     */
    public function resolveStructuralRoleForUser(int $userId, ?array $user = null): array {
        $formatLabel = static function (string $key, string $unitCode = '', string $unitType = ''): string {
            if ($key === 'kaprodi') {
                return ($unitCode !== '' && ($unitType === '' || $unitType === 'prodi'))
                    ? 'Kaprodi ' . $unitCode
                    : 'Kaprodi';
            }
            if ($key === 'sekjur') {
                return ($unitCode !== '' && ($unitType === '' || $unitType === 'jurusan'))
                    ? 'Sekjur ' . $unitCode
                    : 'Sekjur';
            }
            if ($key === 'kajur') {
                return ($unitCode !== '' && ($unitType === '' || $unitType === 'jurusan'))
                    ? 'Kajur ' . $unitCode
                    : 'Kajur';
            }
            return '';
        };

        // 1. Prioritaskan tabel positions berdasarkan p.lecturer_id = l.id (lintas unit prodi/jurusan)
        if ($userId > 0) {
            $stmt = $this->db->prepare("
                SELECT p.name, au.code AS unit_code, au.type AS unit_type
                FROM positions p
                JOIN lecturers l ON p.lecturer_id = l.id
                JOIN academic_units au ON p.academic_unit_id = au.id
                WHERE l.user_id = :uid
                  AND p.status != 'kosong'
                ORDER BY p.id ASC
            ");
            $stmt->execute(['uid' => $userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $rowKey = self::detectStructuralRoleKey((string) ($row['name'] ?? ''));
                if ($rowKey !== '') {
                    return [
                        'key'   => $rowKey,
                        'label' => $formatLabel(
                            $rowKey,
                            trim((string) ($row['unit_code'] ?? '')),
                            trim((string) ($row['unit_type'] ?? ''))
                        ),
                    ];
                }
            }
        }

        // 2. Fallback ke kolom teks lecturers.position jika belum tercatat di tabel positions
        $positionText = (string) ($user['lecturer_position'] ?? $user['position'] ?? '');
        $unitCode = trim((string) ($user['academic_unit_code'] ?? $user['unit_code'] ?? ''));
        $unitType = trim((string) ($user['academic_unit_type'] ?? ''));

        $key = self::detectStructuralRoleKey($positionText);
        if ($key !== '') {
            return ['key' => $key, 'label' => $formatLabel($key, $unitCode, $unitType)];
        }

        return ['key' => '', 'label' => ''];
    }

    /**
     * Format tanggal string ke format Indonesia (cth: 21 Oktober 2026).
     */
    private function formatIndoDate(string $dateTimeStr): string {
        $timestamp = strtotime($dateTimeStr);
        if (!$timestamp) {
            return $dateTimeStr;
        }

        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $d = date('j', $timestamp);
        $m = $bulanIndo[(int) date('n', $timestamp)] ?? date('F', $timestamp);
        $y = date('Y', $timestamp);

        return "{$d} {$m} {$y}";
    }
}
