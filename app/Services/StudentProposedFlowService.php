<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\DocumentType;
use Core\Database;
use PDO;
use RuntimeException;

/**
 * Layanan opsi penerima unit dan validasi Usulan Alur Mahasiswa
 * untuk Pengajuan Bebas Template (SYS-LAINNYA / ADR-0021).
 */
class StudentProposedFlowService {
    public const MIN_PENANDATANGAN = 1;
    public const MAX_PENANDATANGAN = 5;

    private PDO $db;
    private DocumentType $docTypeModel;

    public function __construct() {
        $conn = Database::getInstance()->getConnection();
        if ($conn === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $conn;
        $this->docTypeModel = new DocumentType();
    }

    /**
     * Mengambil daftar penerima sah bagi mahasiswa pada unit akademik tertentu:
     * - Jabatan Struktural aktif (berpejabat aktif) pada Prodi sendiri dan Jurusan induknya.
     * - Dosen aktif pada lingkup Jurusan induk (termasuk Afiliasi Mengajar).
     *
     * @return array{
     *   structural_positions: array<int, array<string, mixed>>,
     *   lecturers: array<int, array<string, mixed>>
     * }
     */
    public function getRecipientOptions(int $academicUnitId): array {
        if ($academicUnitId <= 0) {
            return ['structural_positions' => [], 'lecturers' => []];
        }

        $unitStmt = $this->db->prepare(
            "SELECT id, type, parent_id FROM academic_units WHERE id = :id AND is_active = 1 LIMIT 1"
        );
        $unitStmt->execute(['id' => $academicUnitId]);
        $unit = $unitStmt->fetch();
        if (!$unit) {
            return ['structural_positions' => [], 'lecturers' => []];
        }

        return [
            'structural_positions' => $this->fetchActiveStructuralPositions($unit),
            'lecturers'            => $this->docTypeModel->getSignersByUnit($academicUnitId),
        ];
    }

    /**
     * Memvalidasi daftar Usulan Alur Mahasiswa (1-5 Penandatangan) dan
     * membangun struktur langkah persetujuan bernomor {{ttd_1}}..{{ttd_n}}.
     *
     * @param array<int, array<string, mixed>> $proposedEntries
     * @return array{success: bool, steps: array<int, array<string, mixed>>, error: ?string}
     */
    public function validateAndBuildRouteSteps(int $academicUnitId, array $proposedEntries): array {
        if ($academicUnitId <= 0) {
            return $this->fail('Unit akademik mahasiswa tidak valid.');
        }

        $count = count($proposedEntries);
        if ($count < self::MIN_PENANDATANGAN || $count > self::MAX_PENANDATANGAN) {
            return $this->fail(sprintf(
                'Usulan alur harus berisi minimal %d dan maksimal %d penandatangan.',
                self::MIN_PENANDATANGAN,
                self::MAX_PENANDATANGAN
            ));
        }

        $options = $this->getRecipientOptions($academicUnitId);
        $positionsById = [];
        foreach ($options['structural_positions'] as $pos) {
            $positionsById[(int) $pos['position_id']] = $pos;
        }
        $lecturersByUserId = [];
        foreach ($options['lecturers'] as $lect) {
            $uid = (int) ($lect['user_id'] ?? $lect['id'] ?? 0);
            if ($uid > 0) {
                $lecturersByUserId[$uid] = $lect;
            }
        }

        $steps = [];
        $usedPositionIds = [];
        $usedUserIds = [];
        $order = 1;

        foreach ($proposedEntries as $entry) {
            if (!is_array($entry)) {
                return $this->fail('Format entri usulan alur tidak valid.');
            }

            $actionType = isset($entry['action_type']) ? strtolower(trim((string) $entry['action_type'])) : 'sign';
            $roleType = isset($entry['role_type']) ? strtolower(trim((string) $entry['role_type'])) : 'penandatangan';
            if ($actionType !== 'sign' || $roleType !== 'penandatangan') {
                return $this->fail('Formulir mahasiswa hanya mendukung langkah Penandatangan (tidak menerima Verifikator/ACC).');
            }

            $type = strtolower(trim((string) ($entry['type'] ?? '')));
            if ($type === 'structural') {
                $positionId = (int) ($entry['position_id'] ?? 0);
                if ($positionId <= 0 || !isset($positionsById[$positionId])) {
                    return $this->fail('Jabatan struktural tidak valid, sedang kosong, atau berada di luar cakupan unit Anda.');
                }
                if (isset($usedPositionIds[$positionId])) {
                    return $this->fail('Jabatan struktural yang sama tidak boleh dipilih lebih dari satu kali.');
                }
                $usedPositionIds[$positionId] = true;
                $pos = $positionsById[$positionId];
                $approverUserId = (int) $pos['approver_user_id'];
                $roleLabel = (string) $pos['name'];
            } elseif ($type === 'dosen') {
                $userId = (int) ($entry['user_id'] ?? 0);
                if ($userId <= 0 || !isset($lecturersByUserId[$userId])) {
                    return $this->fail('Dosen yang dipilih tidak aktif atau berada di luar cakupan jurusan induk Anda.');
                }
                $approverUserId = $userId;
                $roleLabel = DocumentType::ROLE_DOSEN;
            } else {
                return $this->fail('Tipe penerima usulan alur tidak dikenali.');
            }

            if (isset($usedUserIds[$approverUserId])) {
                return $this->fail('Personil penandatangan yang sama tidak boleh dipilih lebih dari satu kali dalam satu dokumen.');
            }
            $usedUserIds[$approverUserId] = true;

            $steps[] = [
                'step_order'       => $order,
                'approver_user_id' => $approverUserId,
                'role_type'        => 'penandatangan',
                'role_label'       => $roleLabel,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_' . $order . '}}',
            ];
            $order++;
        }

        return [
            'success' => true,
            'steps'   => $steps,
            'error'   => null,
        ];
    }

    /**
     * @return array{success: bool, steps: array<int, array<string, mixed>>, error: string}
     */
    private function fail(string $error): array {
        return ['success' => false, 'steps' => [], 'error' => $error];
    }

    /**
     * @param array<string, mixed> $unit
     * @return array<int, array<string, mixed>>
     */
    private function fetchActiveStructuralPositions(array $unit): array {
        $targetUnitIds = [(int) $unit['id']];
        if (($unit['type'] ?? '') === 'prodi' && !empty($unit['parent_id'])) {
            $targetUnitIds[] = (int) $unit['parent_id'];
        }
        $targetUnitIds = array_values(array_unique($targetUnitIds));

        $placeholders = implode(',', array_fill(0, count($targetUnitIds), '?'));
        $sql = "
            SELECT p.id AS position_id,
                   p.name,
                   p.academic_unit_id,
                   p.status,
                   au.name AS unit_name,
                   au.code AS unit_code,
                   au.type AS unit_type,
                   l.id AS lecturer_id,
                   l.user_id AS approver_user_id,
                   l.name AS holder_name,
                   l.nip AS holder_nip
            FROM positions p
            JOIN academic_units au ON au.id = p.academic_unit_id AND au.is_active = 1
            JOIN lecturers l ON l.id = p.lecturer_id
            JOIN users u ON u.id = l.user_id AND u.role = 'dosen' AND u.is_active = 1
            WHERE p.academic_unit_id IN ({$placeholders})
              AND p.status IN ('definitif', 'plt')
              AND p.lecturer_id IS NOT NULL
            ORDER BY (CASE WHEN au.type = 'prodi' THEN 1 ELSE 2 END) ASC, p.id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($targetUnitIds);
        $rows = $stmt->fetchAll() ?: [];

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'position_id'      => (int) $row['position_id'],
                'name'             => (string) $row['name'],
                'academic_unit_id' => (int) $row['academic_unit_id'],
                'status'           => (string) $row['status'],
                'unit_name'        => (string) $row['unit_name'],
                'unit_code'        => (string) ($row['unit_code'] ?? ''),
                'unit_type'        => (string) $row['unit_type'],
                'lecturer_id'      => (int) $row['lecturer_id'],
                'approver_user_id' => (int) $row['approver_user_id'],
                'holder_name'      => (string) $row['holder_name'],
                'holder_nip'       => (string) ($row['holder_nip'] ?? ''),
            ];
        }

        return $result;
    }
}
