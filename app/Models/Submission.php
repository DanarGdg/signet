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

    /**
     * Menyiapkan array langkah alur untuk visualisasi stepper di antarmuka pengajuan (create.php).
     */
    public function getDefaultRouteStepsForDisplay(int $documentTypeId, ?array $docType = null): array {
        $category = $docType['category'] ?? 'pejabat';

        if ($category === 'langsung_dosen') {
            return [
                ['label' => 'Dosen Tujuan', 'sub' => 'Menunggu pemilihan dosen', 'type' => 'current', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh',     'type' => 'end',     'badge' => null],
            ];
        }

        if ($category === 'tanda_tangan_mandiri') {
            return [
                ['label' => 'Tanda Tangan Mandiri', 'sub' => 'Mahasiswa',                   'type' => 'current', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai',              'sub' => 'Dokumen sah bertanda tangan', 'type' => 'end',     'badge' => null],
            ];
        }

        // Jalur pejabat (default)
        $reviewScope = (string) ($docType['review_scope'] ?? 'prodi');
        $examinerLabel = match ($reviewScope) {
            'jurusan' => 'Admin Jurusan',
            'keuangan' => 'Admin Keuangan',
            default => 'Admin Prodi',
        };
        $steps = in_array($reviewScope, ['prodi', 'jurusan', 'keuangan'], true)
            ? [['label' => 'Diperiksa TU', 'sub' => $examinerLabel, 'type' => 'current', 'badge' => 'Periksa']]
            : [];

        $approvalRoutes = $this->getDefaultApprovalRoutes($documentTypeId);
        if (!empty($approvalRoutes)) {
            foreach ($approvalRoutes as $ar) {
                $sub = match($ar['role_type']) {
                    'penandatangan' => $reviewScope === 'jurusan' ? 'Jurusan ' . ($docType['academic_unit_name'] ?? '') : 'Jurusan Anda',
                    default         => $reviewScope === 'jurusan'
                        ? ($docType['academic_unit_name'] ?? 'Jurusan')
                        : (($docType['academic_unit_type'] ?? '') === 'jurusan' ? 'Prodi Anda' : ($docType['academic_unit_name'] ?? 'Prodi')),
                };
                $badge = ($ar['action_type'] === 'sign') ? 'Tanda Tangan' : 'ACC';
                $steps[] = [
                    'label' => $ar['role_label'],
                    'sub'   => $sub,
                    'type'  => 'pending',
                    'badge' => $badge,
                ];
            }
        } else {
            $steps[] = ['label' => 'Kajur', 'sub' => $reviewScope === 'jurusan' ? 'Jurusan ' . ($docType['academic_unit_name'] ?? '') : 'Jurusan Anda', 'type' => 'pending', 'badge' => 'Tanda Tangan'];
            $steps[] = ['label' => 'Kaprodi', 'sub' => ($docType['academic_unit_type'] ?? '') === 'jurusan' ? 'Prodi Anda' : ($docType['academic_unit_name'] ?? 'Prodi'), 'type' => 'pending', 'badge' => 'ACC'];
        }

        $steps[] = ['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null];

        return $steps;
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
