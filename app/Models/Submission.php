<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use App\Services\DocumentWorkflow;

/**
 * Model Submission
 * Bertanggung jawab atas penyiapan data master jenis dokumen, rute default,
 * serta delegasi penyimpanan dokumen pengajuan ke DocumentWorkflow.
 */
class Submission extends Model {
    protected string $table = 'documents';

    /**
     * Mengambil rantai tahapan persetujuan default dari approval_routes (v2),
     * tidak termasuk pemeriksaan awal staff_tu (karena staff_tu memeriksa di checking_staff).
     */
    public function getDefaultApprovalRoutes(int $documentTypeId): array {
        $sql = "
            SELECT step_order, assigned_user_id AS approver_user_id, role_type, role_label, action_type
            FROM approval_routes
            WHERE document_type_id = :type_id AND role_type != 'staff_tu'
            ORDER BY step_order ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['type_id' => $documentTypeId]);
        $rows = $stmt->fetchAll();

        $steps = [];
        $order = 1;
        foreach ($rows as $r) {
            $steps[] = [
                'step_order'       => $order++,
                'approver_user_id' => !empty($r['approver_user_id']) ? (int) $r['approver_user_id'] : null,
                'role_type'        => $r['role_type'] ?? 'verifikator',
                'role_label'       => $r['role_label'] ?? 'Pemeriksa',
                'action_type'      => $r['action_type'] ?? 'verify',
            ];
        }
        return $steps;
    }

    private static function extractCategory(?array $docType): string {
        return strtolower(trim((string) ($docType['category'] ?? ($docType['type_category'] ?? 'pejabat'))));
    }

    /**
     * Langkah tampilan standar untuk jalur non-pejabat (langsung_dosen / tanda_tangan_mandiri).
     * Mengembalikan null untuk jalur pejabat agar diteruskan ke pembacaan approval_routes.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private static function resolveNonPejabatDisplaySteps(string $category): ?array {
        if ($category === 'langsung_dosen') {
            return [
                ['label' => 'Dosen Tujuan', 'sub' => 'Menunggu pemilihan dosen', 'type' => 'current', 'badge' => 'Tanda Tangan', 'is_dosen_target' => true],
                ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh',     'type' => 'end',     'badge' => null],
            ];
        }

        if ($category === 'tanda_tangan_mandiri') {
            return [
                ['label' => 'Tanda Tangan Mandiri', 'sub' => 'Mahasiswa',                   'type' => 'current', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai',              'sub' => 'Dokumen sah bertanda tangan', 'type' => 'end',     'badge' => null],
            ];
        }

        return null;
    }

    /**
     * Menyusun langkah pemeriksaan awal Staff TU hanya untuk Lingkup Pemeriksaan prodi/jurusan.
     *
     * @return array<string, mixed>|null
     */
    private static function buildTuReviewStep(string $reviewScope, ?array $assignedStaff = null): ?array {
        if (!in_array($reviewScope, ['prodi', 'jurusan'], true)) {
            return null;
        }

        $examinerLabel = $reviewScope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi';
        if (!empty($assignedStaff['name'])) {
            $staffUnit = !empty($assignedStaff['unit_name']) ? $assignedStaff['unit_name'] : $examinerLabel;
            $staffSub  = $assignedStaff['name'] . "\n" . $staffUnit;
        } else {
            $staffSub = $examinerLabel;
        }

        return ['label' => 'Diperiksa TU', 'sub' => $staffSub, 'type' => 'current', 'badge' => 'Periksa'];
    }

    /**
     * Membangun daftar langkah alur dari data Jenis Dokumen dan Rute Persetujuan Default
     * tanpa query DB dan tanpa fallback hardcoded Kaprodi -> Kajur.
     *
     * @param array<string, mixed> $docType
     * @param array<int, array<string, mixed>> $approvalRoutes
     * @return array<int, array<string, mixed>>
     */
    public static function buildDisplayStepsFromApprovalRoutes(array $docType, array $approvalRoutes = []): array {
        $nonPejabatSteps = self::resolveNonPejabatDisplaySteps(self::extractCategory($docType));
        if ($nonPejabatSteps !== null) {
            return $nonPejabatSteps;
        }

        $reviewScope = strtolower(trim((string) ($docType['review_scope'] ?? 'prodi')));
        $unitName = trim((string) ($docType['academic_unit_name'] ?? $docType['unit_name'] ?? ''));
        $steps = [];

        $tuStep = self::buildTuReviewStep($reviewScope);
        if ($tuStep !== null) {
            $steps[] = $tuStep;
        }

        foreach ($approvalRoutes as $ar) {
            if (($ar['role_type'] ?? '') === 'staff_tu') {
                continue;
            }
            $label = trim((string) ($ar['role_label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $isSign = ($ar['action_type'] ?? '') === 'sign' || ($ar['role_type'] ?? '') === 'penandatangan';
            $steps[] = [
                'label' => $label,
                'sub'   => (string) ($ar['sub'] ?? $unitName),
                'type'  => $steps === [] ? 'current' : 'pending',
                'badge' => $isSign ? 'Tanda Tangan' : 'Verifikasi',
            ];
        }

        $steps[] = ['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null];
        return $steps;
    }

    /**
     * Menyiapkan array langkah alur untuk visualisasi stepper di antarmuka pengajuan (create.php).
     */
    public function getDefaultRouteStepsForDisplay(
        int $documentTypeId,
        ?array $docType = null,
        ?int $academicUnitId = null,
        ?array $assignedStaff = null
    ): array {
        $nonPejabatSteps = self::resolveNonPejabatDisplaySteps(self::extractCategory($docType));
        if ($nonPejabatSteps !== null) {
            return $nonPejabatSteps;
        }

        // Jalur pejabat (default)
        $reviewScope = strtolower(trim((string) ($docType['review_scope'] ?? 'prodi')));
        $steps = [];
        $tuStep = self::buildTuReviewStep($reviewScope, $assignedStaff);
        if ($tuStep !== null) {
            $steps[] = $tuStep;
        }

        $unitNames = $this->resolveAcademicUnitNames($academicUnitId, $docType);
        $approvalRoutes = $this->getDefaultApprovalRoutes($documentTypeId);
        foreach ($approvalRoutes as $ar) {
            $roleLabel = (string) ($ar['role_label'] ?? '');
            $roleType  = (string) ($ar['role_type'] ?? 'verifikator');
            $isSign    = ($ar['action_type'] ?? '') === 'sign' || $roleType === 'penandatangan';

            if (stripos($roleLabel, 'kaprodi') !== false) {
                $unitScope = 'prodi';
                $officialRole = 'prodi';
            } elseif (
                stripos($roleLabel, 'sekretaris jurusan') !== false
                || stripos($roleLabel, 'sekjur') !== false
            ) {
                $unitScope = 'jurusan';
                $officialRole = 'sekjur';
            } elseif (stripos($roleLabel, 'kajur') !== false) {
                $unitScope = 'jurusan';
                $officialRole = 'jurusan';
            } else {
                $unitScope = $isSign ? 'jurusan' : ($reviewScope === 'jurusan' ? 'jurusan' : 'prodi');
                $officialRole = $unitScope;
            }
            $fallbackUnit = $unitScope === 'jurusan' ? $unitNames['jurusan_label'] : $unitNames['prodi_label'];

            $official = $this->resolveOfficialForDisplay(
                $unitScope === 'jurusan' ? $unitNames['jurusan_id'] : $unitNames['prodi_id'],
                $officialRole,
                !empty($ar['approver_user_id']) ? (int) $ar['approver_user_id'] : null
            );

            $sub = $official !== null
                ? $official['name'] . "\n" . ($official['unit_name'] ?: $fallbackUnit)
                : $fallbackUnit;

            $badge = ($ar['action_type'] === 'sign') ? 'Tanda Tangan' : 'Verifikasi';
            $steps[] = [
                'label' => $ar['role_label'],
                'sub'   => $sub,
                'type'  => $steps === [] ? 'current' : 'pending',
                'badge' => $badge,
            ];
        }

        $steps[] = ['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null];

        return $steps;
    }

    private function resolveAcademicUnitNames(?int $academicUnitId, ?array $docType): array {
        $prodiId = $academicUnitId && $academicUnitId > 0 ? $academicUnitId : 0;
        $jurusanId = 0;
        $rawUnitName = trim((string) ($docType['academic_unit_name'] ?? ''));
        $prodiName = ($docType['academic_unit_type'] ?? '') === 'jurusan'
            ? 'Prodi Anda'
            : ($rawUnitName !== '' ? $rawUnitName : 'Prodi');
        if (($docType['review_scope'] ?? '') === 'jurusan' && $rawUnitName !== '') {
            $jurusanName = preg_match('/^jurusan\b/i', $rawUnitName) ? $rawUnitName : 'Jurusan ' . $rawUnitName;
        } else {
            $jurusanName = 'Jurusan Anda';
        }

        if ($prodiId > 0) {
            $stmt = $this->db->prepare("SELECT id, name, type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $prodiId]);
            $unit = $stmt->fetch();
            if ($unit) {
                if (($unit['type'] ?? '') === 'jurusan') {
                    $jurusanId = (int) $unit['id'];
                    $jurusanName = (string) $unit['name'];
                } else {
                    $prodiName = (string) $unit['name'];
                    if (!empty($unit['parent_id'])) {
                        $jurusanId = (int) $unit['parent_id'];
                        $pStmt = $this->db->prepare("SELECT name FROM academic_units WHERE id = :id LIMIT 1");
                        $pStmt->execute(['id' => $jurusanId]);
                        $pName = $pStmt->fetchColumn();
                        if ($pName !== false) {
                            $jurusanName = (string) $pName;
                        }
                    }
                }
            }
        }

        return [
            'prodi_id'      => $prodiId,
            'jurusan_id'    => $jurusanId,
            'prodi_label'   => $prodiName,
            'jurusan_label' => $jurusanName,
        ];
    }

    private function resolveOfficialForDisplay(int $unitId, string $roleUnit, ?int $assignedUserId): ?array {
        if ($unitId > 0) {
            if ($roleUnit === 'prodi') {
                $positionCondition = "(LOWER(l.position) LIKE '%kaprodi%' OR LOWER(l.position) LIKE '%ketua prodi%' OR LOWER(l.position) LIKE '%ketua program studi%')";
                $legacyPositionCondition = "(p.name LIKE '%Kaprodi%' OR p.name LIKE '%Ketua Program Studi%')";
            } elseif ($roleUnit === 'sekjur') {
                $positionCondition = "(LOWER(l.position) LIKE '%sekjur%' OR LOWER(l.position) LIKE '%sekretaris jurusan%')";
                $legacyPositionCondition = "(p.name LIKE '%Sekjur%' OR p.name LIKE '%Sekretaris Jurusan%')";
            } else {
                $positionCondition = "(LOWER(l.position) LIKE '%kajur%' OR LOWER(l.position) LIKE '%ketua jurusan%')";
                $legacyPositionCondition = "(p.name LIKE '%Kajur%' OR p.name LIKE '%Ketua Jurusan%')";
            }

            $stmt = $this->db->prepare("
                SELECT l.name, au.name AS unit_name
                FROM lecturers l
                JOIN users u ON u.id = l.user_id
                LEFT JOIN academic_units au ON au.id = l.academic_unit_id
                WHERE l.academic_unit_id = :unit_id
                  AND u.role = 'dosen'
                  AND u.is_active = 1
                  AND {$positionCondition}
                ORDER BY l.id DESC
                LIMIT 1
            ");
            $stmt->execute(['unit_id' => $unitId]);
            $row = $stmt->fetch();
            if ($row && !empty($row['name'])) {
                return ['name' => (string) $row['name'], 'unit_name' => (string) ($row['unit_name'] ?? '')];
            }

            $legacyStmt = $this->db->prepare("
                SELECT l.name, au.name AS unit_name
                FROM positions p
                JOIN lecturers l ON l.id = p.lecturer_id
                JOIN users u ON u.id = l.user_id
                LEFT JOIN academic_units au ON au.id = p.academic_unit_id
                WHERE p.academic_unit_id = :unit_id
                  AND {$legacyPositionCondition}
                  AND p.status IN ('definitif', 'plt')
                  AND u.role = 'dosen'
                  AND u.is_active = 1
                ORDER BY p.id DESC
                LIMIT 1
            ");
            $legacyStmt->execute(['unit_id' => $unitId]);
            $legacyRow = $legacyStmt->fetch();
            if ($legacyRow && !empty($legacyRow['name'])) {
                return ['name' => (string) $legacyRow['name'], 'unit_name' => (string) ($legacyRow['unit_name'] ?? '')];
            }
        }

        if ($assignedUserId !== null && $assignedUserId > 0) {
            $uStmt = $this->db->prepare("
                SELECT COALESCE(l.name, s.name, u.email) AS name, au.name AS unit_name
                FROM users u
                LEFT JOIN lecturers l ON l.user_id = u.id
                LEFT JOIN staff s ON s.user_id = u.id
                LEFT JOIN academic_units au ON au.id = COALESCE(l.academic_unit_id, s.academic_unit_id)
                WHERE u.id = :uid AND u.is_active = 1
                LIMIT 1
            ");
            $uStmt->execute(['uid' => $assignedUserId]);
            $uRow = $uStmt->fetch();
            if ($uRow && !empty($uRow['name'])) {
                return ['name' => (string) $uRow['name'], 'unit_name' => (string) ($uRow['unit_name'] ?? '')];
            }
        }

        return null;
    }

    /**
     * Mengambil data dokumen pengajuan untuk validasi hak revisi mahasiswa.
     */
    public function findDocumentForRevision(int $documentId, int $userId): ?array {
        $sql = "
            SELECT d.*, dt.name AS document_type_name
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            WHERE d.id = :id AND (d.applicant_user_id = :user_id OR d.created_by = :user_id)
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Membuat dokumen baru (pengajuan) dengan mendelegasikan ke DocumentWorkflow::createSubmission.
     */
    public function createSubmission(array $data, string $filePath, int $fileSize): ?int {
        $userId = (int) ($data['user_id'] ?? ($data['submitted_by'] ?? ($data['applicant_user_id'] ?? 1)));
        $routeType = $data['route_type'] ?? 'pejabat';
        $typeId = (int) ($data['document_type_id'] ?? 1);

        $routeSteps = [];
        if ($routeType === 'langsung_dosen') {
            $signerId = !empty($data['signer_id']) ? (int) $data['signer_id'] : (!empty($data['target_signer_id']) ? (int) $data['target_signer_id'] : null);
            if ($signerId) {
                $routeSteps = [
                    [
                        'step_order'       => 1,
                        'approver_user_id' => $signerId,
                        'role_type'        => 'penandatangan',
                        'role_label'       => 'Dosen Tujuan',
                        'action_type'      => 'sign',
                    ]
                ];
            }
        } elseif ($routeType === 'pejabat') {
            $routeSteps = $this->getDefaultApprovalRoutes($typeId);
        }

        try {
            return DocumentWorkflow::createSubmission(
                $data,
                $routeSteps,
                $userId,
                $filePath,
                $fileSize
            );
        } catch (\Throwable $e) {
            error_log('[Submission::createSubmission] Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Mengambil data dokumen yang baru diajukan (untuk halaman sukses / detail).
     */
    public function getSubmittedDocument(int $documentId): ?array {
        $sql = "
            SELECT d.*,
                   d.submission_code AS tracking_number,
                   d.applicant_user_id AS submitted_by,
                   COALESCE(s.name, u.email) AS submitter_name,
                   dt.name           AS document_type_name,
                   dt.category       AS route_category,
                   au.name           AS academic_unit_name
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users u ON d.applicant_user_id = u.id
            LEFT JOIN students s ON s.user_id = u.id
            LEFT JOIN academic_units au ON d.applicant_academic_unit_id = au.id
            WHERE d.id = :id
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
