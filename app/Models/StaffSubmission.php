<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\DocumentWorkflow;
use Core\Model;
use PDO;

/**
 * StaffSubmission - kueri dan operasi untuk modul Staff TU v2:
 *   - Form Buat Pengajuan Atas Nama (/staff/submissions/create, store, applicants)
 *   - Pengajuan Saya (/staff/pengajuan-saya/*, detail, tarik)
 *   - Pengajuan Massal (/staff/batch/*)
 *
 * Mengikuti skema v2 (3NF, ADR 0001, ADR 0002, ADR 0003, ADR 0004).
 */
class StaffSubmission extends Model {
    private function pdo(): PDO {
        return $this->db;
    }

    /** @return array<int, array<string, mixed>> */
    private function rows(string $sql, array $params = []): array {
        $st = $this->pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|null */
    private function one(string $sql, array $params = []): ?array {
        $st = $this->pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    private static function marks(array $ids): string {
        return implode(',', array_fill(0, max(1, count($ids)), '?'));
    }

    /**
     * Konteks Staff TU: data staff, unit, dan pemisahan cakupan unit sesuai ADR-0013:
     *   - doc_type_unit_ids: prodi sendiri + jurusan induk (Staff TU Program Studi) atau jurusan + semua prodi anak (Staff TU Jurusan)
     *   - student_unit_ids:  prodi sendiri saja (Staff TU Program Studi) atau jurusan + semua prodi anak (Staff TU Jurusan)
     *   - jurusan_unit_ids:  jurusan induk + seluruh prodi anak (bersama untuk kedua tingkat Staff TU)
     *   - unit_ids:          alias kompatibilitas mundur untuk jurusan_unit_ids
     *
     * @return array{staff_id:int, name:string, nip:string, service_category:?string,
     *               unit_id:int, unit_name:string, unit_type:string,
     *               jurusan_id:int, jurusan_name:string,
     *               doc_type_unit_ids:int[], student_unit_ids:int[],
     *               jurusan_unit_ids:int[], unit_ids:int[]}|null
     */
    public function staffContext(int $userId): ?array {
        $a = $this->one(
            "SELECT st.id AS staff_id, COALESCE(st.name, u.email) AS name, COALESCE(st.nip, '-') AS nip, st.service_category,
                    au.id AS unit_id, au.name AS unit_name, au.type AS unit_type, au.parent_id,
                    parent_au.name AS parent_unit_name
               FROM staff st
               JOIN academic_units au ON au.id = st.academic_unit_id
               LEFT JOIN academic_units parent_au ON parent_au.id = au.parent_id
               JOIN users u ON u.id = st.user_id
              WHERE st.user_id = ?
                AND u.is_active = 1
                AND u.role = 'staff_tu'
              LIMIT 1",
            [$userId]
        );
        if ($a === null) {
            // Cek jika ditugaskan sebagai admin prodi pada academic_units.admin_user_id
            $a = $this->one(
                "SELECT COALESCE(st.id, 0) AS staff_id,
                        COALESCE(st.name, adm.name, l.name, s.name, u.email) AS name,
                        COALESCE(st.nip, adm.nip, l.nip, s.nim, '-') AS nip,
                        COALESCE(st.service_category, 'prodi') AS service_category,
                        au.id AS unit_id, au.name AS unit_name, au.type AS unit_type, au.parent_id,
                        parent_au.name AS parent_unit_name
                   FROM academic_units au
                   LEFT JOIN academic_units parent_au ON parent_au.id = au.parent_id
                   JOIN users u ON au.admin_user_id = u.id
                   LEFT JOIN staff st ON st.user_id = u.id
                   LEFT JOIN admins adm ON adm.user_id = u.id
                   LEFT JOIN lecturers l ON l.user_id = u.id
                   LEFT JOIN students s ON s.user_id = u.id
                  WHERE u.id = ?
                    AND u.is_active = 1
                    AND u.role = 'staff_tu'
                  LIMIT 1",
                [$userId]
            );
        }
        if ($a === null) {
            // Cek jika terhubung langsung via users.academic_unit_id
            $a = $this->one(
                "SELECT COALESCE(st.id, 0) AS staff_id,
                        COALESCE(st.name, adm.name, l.name, s.name, u.email) AS name,
                        COALESCE(st.nip, adm.nip, l.nip, s.nim, '-') AS nip,
                        COALESCE(st.service_category, 'jurusan') AS service_category,
                        au.id AS unit_id, au.name AS unit_name, au.type AS unit_type, au.parent_id,
                        parent_au.name AS parent_unit_name
                   FROM users u
                   LEFT JOIN staff st ON st.user_id = u.id
                   LEFT JOIN admins adm ON adm.user_id = u.id
                   LEFT JOIN lecturers l ON l.user_id = u.id
                   LEFT JOIN students s ON s.user_id = u.id
                   JOIN academic_units au ON au.id = COALESCE(st.academic_unit_id, l.academic_unit_id, s.academic_unit_id)
                   LEFT JOIN academic_units parent_au ON parent_au.id = au.parent_id
                  WHERE u.id = ?
                    AND u.is_active = 1
                    AND u.role = 'staff_tu'
                  LIMIT 1",
                [$userId]
            );
        }
        if ($a === null) {
            return null;
        }

        $unitId      = (int) $a['unit_id'];
        $unitType    = (string) $a['unit_type'];
        $isJurusan   = strtolower(trim($unitType)) === 'jurusan';
        $jurusanId   = $isJurusan ? $unitId : (int) ($a['parent_id'] ?? $unitId);
        $jurusanName = $isJurusan
            ? (string) $a['unit_name']
            : (string) ($a['parent_unit_name'] ?? $a['unit_name']);

        $jurusanUnitIds = [$jurusanId];
        foreach ($this->rows("SELECT id FROM academic_units WHERE parent_id = ? ORDER BY id ASC", [$jurusanId]) as $r) {
            $jurusanUnitIds[] = (int) $r['id'];
        }
        $jurusanUnitIds = array_values(array_unique($jurusanUnitIds));

        $docTypeUnitIds = $isJurusan
            ? $jurusanUnitIds
            : array_values(array_unique([$unitId, $jurusanId]));
        $studentUnitIds = $isJurusan
            ? $jurusanUnitIds
            : [$unitId];

        return [
            'staff_id'          => (int) $a['staff_id'],
            'name'              => (string) $a['name'],
            'nip'               => (string) $a['nip'],
            'service_category'  => $a['service_category'] !== null ? (string) $a['service_category'] : null,
            'unit_id'           => $unitId,
            'unit_name'         => (string) $a['unit_name'],
            'unit_type'         => $unitType,
            'jurusan_id'        => $jurusanId,
            'jurusan_name'      => $jurusanName,
            'doc_type_unit_ids' => $docTypeUnitIds,
            'student_unit_ids'  => $studentUnitIds,
            'jurusan_unit_ids'  => $jurusanUnitIds,
            'unit_ids'          => $jurusanUnitIds,
        ];
    }

    /** Jenis dokumen aktif berkategori pejabat dalam cakupan unit Staff TU (ADR-0013). */
    public function documentTypes(array $unitIds): array {
        $units = $unitIds ?: [0];
        $hiddenCodes = DocumentType::HIDDEN_SYSTEM_CODES;
        $rows  = $this->rows(
            "SELECT id, name, code, category, requires_letter_number
               FROM document_types
              WHERE is_active = 1
                AND category = ?
                AND COALESCE(code, '') NOT IN (" . self::marks($hiddenCodes) . ")
                AND (academic_unit_id IS NULL OR academic_unit_id IN (" . self::marks($units) . "))
              ORDER BY name ASC",
            array_merge([DocumentType::CATEGORY_PEJABAT], $hiddenCodes, $units)
        );

        return array_map(static fn (array $r): array => [
            'id'                     => (int) $r['id'],
            'name'                   => (string) $r['name'],
            'code'                   => (string) $r['code'],
            'category'               => (string) $r['category'],
            'requires_letter_number' => (int) ($r['requires_letter_number'] ?? 1),
        ], $rows);
    }

    /** Template opsional untuk jenis dokumen terpilih. */
    public function templatesFor(int $documentTypeId, array $unitIds): array {
        if ($documentTypeId <= 0) {
            return [];
        }
        $units = $unitIds ?: [0];
        $rows  = $this->rows(
            "SELECT id, name, document_type_id, version
               FROM document_templates
              WHERE document_type_id = ? AND is_active = 1
                AND (academic_unit_id IS NULL OR academic_unit_id IN (" . self::marks($units) . "))
              ORDER BY name ASC",
            array_merge([$documentTypeId], $units)
        );

        return array_map(static fn (array $r): array => [
            'id'               => (int) $r['id'],
            'name'             => (string) $r['name'],
            'document_type_id' => (int) $r['document_type_id'],
            'version'          => (int) $r['version'],
        ], $rows);
    }

    /**
     * Pejabat (dosen) yang boleh dipilih pada alur, dalam cakupan unit jurusan induk.
     * Memprioritaskan jabatan struktural aktif di tabel `positions` dalam cakupan unit,
     * serta menyertakan dosen lintas jurusan melalui `lecturer_affiliations`.
     */
    public function positionsFor(array $unitIds): array {
        $units = $unitIds ?: [0];
        $marks = self::marks($units);
        $params = array_merge($units, $units, $units);
        $rows  = $this->rows(
            "SELECT l.id, l.user_id, l.name, l.position,
                    p.name AS structural_position_name,
                    COALESCE(p.academic_unit_id, l.academic_unit_id) AS academic_unit_id,
                    COALESCE(p_au.name, au.name) AS unit_name,
                    COALESCE(p_au.type, au.type) AS unit_type,
                    u.role
               FROM lecturers l
               JOIN users u ON u.id = l.user_id
               JOIN academic_units au ON au.id = l.academic_unit_id
               LEFT JOIN LATERAL (
                   SELECT pos.id, pos.name, pos.academic_unit_id
                     FROM positions pos
                    WHERE pos.lecturer_id = l.id
                      AND pos.status IN ('definitif', 'plt')
                      AND pos.academic_unit_id IN ({$marks})
                    ORDER BY pos.id DESC
                    LIMIT 1
               ) p ON TRUE
               LEFT JOIN academic_units p_au ON p_au.id = p.academic_unit_id
              WHERE u.is_active = 1
                AND (
                    l.academic_unit_id IN ({$marks})
                    OR p.id IS NOT NULL
                    OR EXISTS (
                        SELECT 1
                          FROM lecturer_affiliations la
                         WHERE la.lecturer_id = l.id
                           AND la.academic_unit_id IN ({$marks})
                    )
                )
              ORDER BY COALESCE(p_au.type, au.type) DESC, l.name ASC",
            $params
        );

        return array_map(static function (array $r): array {
            $position = self::resolveStructuralPositionLabel(
                (string) ($r['position'] ?? ''),
                (string) ($r['structural_position_name'] ?? ''),
                DocumentType::ROLE_DOSEN
            );

            $structuralRole = DocumentType::classifyStructuralRole($position);
            $isSigner = $structuralRole === 'kajur';

            return [
                'id'               => (int) $r['id'],
                'label'            => format_position_with_unit($position, (string) $r['unit_name']),
                'short_role'       => $position,
                'unit_name'        => (string) $r['unit_name'],
                'academic_unit_id' => (int) $r['academic_unit_id'],
                'holder_name'      => (string) $r['name'],
                'holder_user_id'   => (int) $r['user_id'],
                'action_hint'      => $isSigner ? 'sign' : 'verify',
                'is_structural'    => $structuralRole !== null,
            ];
        }, $rows);
    }

    /**
     * Daftar Jabatan Struktural yang terisi aktif (status definitif/plt dengan pejabat dosen aktif)
     * dalam cakupan unit jurusan induk (Kajur, Sekretaris Jurusan, seluruh Kaprodi di bawah jurusan induk).
     * Dipakai bersama oleh Ajukan Dokumen satuan dan Pengajuan Massal (ADR-0013 #3, ADR-0016).
     *
     * @param int[] $unitIds
     * @return array<int, array<string, mixed>>
     */
    public function structuralPositionsFor(array $unitIds): array {
        $units = self::normalizeUnitIds($unitIds);
        if ($units === []) {
            return [];
        }
        $marks = self::marks($units);
        $rows = $this->rows(
            "SELECT p.id AS structural_position_id,
                    p.name AS position_name,
                    p.status,
                    p.academic_unit_id,
                    au.name AS unit_name,
                    au.type AS unit_type,
                    l.id AS lecturer_id,
                    l.user_id,
                    l.name AS lecturer_name
               FROM positions p
               JOIN academic_units au ON au.id = p.academic_unit_id AND au.is_active = 1
               JOIN lecturers l ON l.id = p.lecturer_id
               JOIN users u ON u.id = l.user_id AND u.role = 'dosen' AND u.is_active = 1
              WHERE p.academic_unit_id IN ({$marks})
                AND p.status IN ('definitif', 'plt')
                AND p.lecturer_id IS NOT NULL
              ORDER BY (CASE WHEN au.type = 'jurusan' THEN 1 ELSE 2 END) ASC,
                       (CASE
                            WHEN LOWER(p.name) LIKE '%ketua%' OR LOWER(p.name) LIKE '%kajur%' THEN 1
                            WHEN LOWER(p.name) LIKE '%sekretaris%' OR LOWER(p.name) LIKE '%sekjur%' THEN 2
                            ELSE 3
                        END) ASC,
                       au.name ASC,
                       p.id ASC",
            $units
        );

        return array_map(static function (array $r): array {
            $positionName = trim((string) ($r['position_name'] ?? ''));
            $unitName = trim((string) ($r['unit_name'] ?? ''));
            $structuralRole = DocumentType::classifyStructuralRole($positionName);

            return [
                'structural_position_id' => (int) $r['structural_position_id'],
                'position_id'            => (int) $r['lecturer_id'],
                'name'                   => $positionName,
                'short_role'             => $positionName,
                'label'                  => format_position_with_unit($positionName, $unitName),
                'unit_name'              => $unitName,
                'unit_type'              => (string) ($r['unit_type'] ?? ''),
                'academic_unit_id'       => (int) $r['academic_unit_id'],
                'holder_name'            => (string) $r['lecturer_name'],
                'holder_user_id'         => (int) $r['user_id'],
                'status'                 => (string) $r['status'],
                'action_hint'            => $structuralRole === 'kajur' ? 'sign' : 'verify',
                'is_structural'          => true,
            ];
        }, $rows);
    }

    /**
     * Daftar seluruh Dosen aktif dalam cakupan unit jurusan induk
     * (homebase pada jurusan/prodi induk, Afiliasi Mengajar lintas jurusan sesuai ADR-0017,
     * atau sedang mengemban jabatan struktural aktif di jurusan induk), terurut alfabetis.
     *
     * @param int[] $unitIds
     * @return array<int, array<string, mixed>>
     */
    public function availableLecturersFor(array $unitIds): array {
        $units = self::normalizeUnitIds($unitIds);
        if ($units === []) {
            return [];
        }
        $marks = self::marks($units);
        $params = array_merge($units, $units, $units);
        $rows = $this->rows(
            "SELECT DISTINCT l.id, l.user_id, l.name, l.nip,
                    l.academic_unit_id,
                    au.name AS unit_name
               FROM lecturers l
               JOIN users u ON u.id = l.user_id AND u.role = 'dosen' AND u.is_active = 1
               LEFT JOIN academic_units au ON au.id = l.academic_unit_id
              WHERE l.academic_unit_id IN ({$marks})
                 OR EXISTS (
                     SELECT 1
                       FROM lecturer_affiliations la
                      WHERE la.lecturer_id = l.id
                        AND la.academic_unit_id IN ({$marks})
                 )
                 OR EXISTS (
                     SELECT 1
                       FROM positions pos
                      WHERE pos.lecturer_id = l.id
                        AND pos.status IN ('definitif', 'plt')
                        AND pos.academic_unit_id IN ({$marks})
                 )
              ORDER BY l.name ASC, l.id ASC",
            $params
        );

        $lecturers = array_map(static fn (array $r): array => [
            'id'               => (int) $r['id'],
            'lecturer_id'      => (int) $r['id'],
            'user_id'          => (int) $r['user_id'],
            'name'             => (string) $r['name'],
            'nip'              => (string) ($r['nip'] ?? ''),
            'unit_name'        => (string) ($r['unit_name'] ?? ''),
            'academic_unit_id' => (int) ($r['academic_unit_id'] ?? 0),
        ], $rows);

        usort($lecturers, static function (array $a, array $b): int {
            $cmp = strcmp(mb_strtolower($a['name']), mb_strtolower($b['name']));
            return $cmp !== 0 ? $cmp : ($a['id'] <=> $b['id']);
        });

        return $lecturers;
    }

    /**
     * Memperkaya daftar langkah (mis. dari Rute Persetujuan Default) dengan `structural_position_id`
     * dan `approver_user_id` agar modal Tambah Langkah mengenali jabatan struktural & personil yang sudah terpakai.
     *
     * @param array<int, array<string, mixed>> $steps
     * @param array<int, array<string, mixed>> $structuralPositions
     * @return array<int, array<string, mixed>>
     */
    public function enrichStepsWithStructuralPositions(array $steps, array $structuralPositions): array {
        $structByUser = [];
        foreach ($structuralPositions as $sp) {
            $uid = (int) ($sp['holder_user_id'] ?? 0);
            if ($uid > 0) {
                $structByUser[$uid][] = $sp;
            }
        }

        foreach ($steps as &$step) {
            $roleLabel = trim((string) ($step['role_label'] ?? ($step['short_role'] ?? '')));
            $holderUserId = (int) ($step['holder_user_id'] ?? ($step['approver_user_id'] ?? 0));
            $unitId = (int) ($step['academic_unit_id'] ?? 0);
            $step['approver_user_id'] = $holderUserId > 0 ? $holderUserId : null;
            $step['lecturer_id'] = (int) ($step['lecturer_id'] ?? ($step['position_id'] ?? 0)) ?: null;

            if (strcasecmp($roleLabel, DocumentType::ROLE_DOSEN) === 0) {
                $step['structural_position_id'] = null;
                $step['is_structural'] = false;
                continue;
            }

            if (!empty($step['structural_position_id'])) {
                $step['structural_position_id'] = (int) $step['structural_position_id'];
                $step['is_structural'] = true;
                continue;
            }

            $stepRoleKey = DocumentType::classifyStructuralRole($roleLabel);
            $matched = null;

            // 1. Cocokkan berdasar holder_user_id + peran struktural (+ unit bila sama)
            if ($holderUserId > 0 && !empty($structByUser[$holderUserId])) {
                foreach ($structByUser[$holderUserId] as $sp) {
                    $spRoleKey = DocumentType::classifyStructuralRole((string) ($sp['name'] ?? ''));
                    if ($stepRoleKey !== null && $spRoleKey === $stepRoleKey) {
                        if ($unitId > 0 && (int) $sp['academic_unit_id'] === $unitId) {
                            $matched = $sp;
                            break;
                        }
                        if ($matched === null) {
                            $matched = $sp;
                        }
                    }
                }
                if ($matched === null && count($structByUser[$holderUserId]) === 1 && $stepRoleKey !== null) {
                    $matched = $structByUser[$holderUserId][0];
                }
            }

            // 2. Fallback: cocokkan berdasar unit + peran struktural
            if ($matched === null && $stepRoleKey !== null && $unitId > 0) {
                foreach ($structuralPositions as $sp) {
                    if ((int) $sp['academic_unit_id'] === $unitId
                        && DocumentType::classifyStructuralRole((string) ($sp['name'] ?? '')) === $stepRoleKey) {
                        $matched = $sp;
                        break;
                    }
                }
            }

            if ($matched !== null) {
                $step['structural_position_id'] = (int) $matched['structural_position_id'];
                $step['is_structural'] = true;
            } else {
                $step['structural_position_id'] = null;
                $step['is_structural'] = false;
            }
        }
        unset($step);

        return $steps;
    }

    /**
     * Membaca JSON langkah dari formulir Staff TU (mendukung payload 2-tahap baru
     * `structural_position_id` / `lecturer_id` / `approver_user_id` maupun payload legacy `position_id`).
     *
     * @return array<int, array{
     *     structural_position_id:?int,
     *     lecturer_id:?int,
     *     approver_user_id:?int,
     *     position_id:int,
     *     action:string,
     *     role_label:?string,
     *     signature_marker:?string
     * }>
     */
    public function decodeRouteSteps(string $json): array {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }

        $steps = [];
        foreach ($data as $row) {
            if (!is_array($row)
                || !isset($row['action'])
                || !in_array($row['action'], ['sign', 'approve', 'verify'], true)) {
                return [];
            }

            $hasStructId = array_key_exists('structural_position_id', $row) && $row['structural_position_id'] !== null && $row['structural_position_id'] !== '';
            $hasLecturerId = array_key_exists('lecturer_id', $row) && $row['lecturer_id'] !== null && $row['lecturer_id'] !== '';
            $hasApproverId = array_key_exists('approver_user_id', $row) && $row['approver_user_id'] !== null && $row['approver_user_id'] !== '';
            $hasPosId = array_key_exists('position_id', $row) && $row['position_id'] !== null && $row['position_id'] !== '';

            if ($hasStructId && !is_numeric($row['structural_position_id'])) {
                return [];
            }
            if ($hasLecturerId && !is_numeric($row['lecturer_id'])) {
                return [];
            }
            if ($hasApproverId && !is_numeric($row['approver_user_id'])) {
                return [];
            }
            if ($hasPosId && !is_numeric($row['position_id'])) {
                return [];
            }

            $structId = $hasStructId ? (int) $row['structural_position_id'] : null;
            $lecturerId = $hasLecturerId ? (int) $row['lecturer_id'] : null;
            $approverUserId = $hasApproverId ? (int) $row['approver_user_id'] : null;
            $posId = $hasPosId ? (int) $row['position_id'] : 0;

            if (($structId === null || $structId <= 0)
                && ($lecturerId === null || $lecturerId <= 0)
                && ($approverUserId === null || $approverUserId <= 0)
                && $posId <= 0) {
                return [];
            }

            $action = $row['action'] === 'sign' ? 'sign' : 'approve';
            $rawRoleLabel = isset($row['role_label']) ? trim((string) $row['role_label']) : '';
            $rawMarker = isset($row['signature_marker']) ? strtolower(trim((string) $row['signature_marker'])) : '';

            $steps[] = [
                'structural_position_id' => ($structId !== null && $structId > 0) ? $structId : null,
                'lecturer_id'            => ($lecturerId !== null && $lecturerId > 0) ? $lecturerId : null,
                'approver_user_id'       => ($approverUserId !== null && $approverUserId > 0) ? $approverUserId : null,
                'position_id'            => $posId,
                'action'                 => $action,
                'role_label'             => $rawRoleLabel !== '' ? $rawRoleLabel : null,
                'signature_marker'       => ($action === 'sign' && $rawMarker !== '') ? $rawMarker : null,
            ];
        }

        return $steps;
    }

    /**
     * Memvalidasi dan menormalisasi langkah alur terhadap daftar Jabatan Struktural aktif
     * serta daftar Dosen aktif dalam cakupan unit jurusan induk.
     * Menolak jabatan kosong, jabatan/dosen luar cakupan, duplikasi jabatan struktural,
     * dan duplikasi personil (`approver_user_id`) lintas jabatan & dosen.
     *
     * @param array<int, array<string, mixed>> $rawSteps
     * @param array<int, array<string, mixed>> $structuralPositions
     * @param array<int, array<string, mixed>> $availableLecturers
     * @return array{error:?string, steps:array<int, array<string, mixed>>}
     */
    public function validateAndResolveRouteSteps(
        array $rawSteps,
        array $structuralPositions,
        array $availableLecturers,
        int $maxSteps = 8
    ): array {
        if ($rawSteps === []) {
            return ['error' => 'Alur harus memiliki minimal 1 langkah.', 'steps' => []];
        }
        if (count($rawSteps) > $maxSteps) {
            return ['error' => 'Alur maksimal ' . $maxSteps . ' langkah.', 'steps' => []];
        }
        if (!in_array('sign', array_column($rawSteps, 'action'), true)) {
            return ['error' => 'Tambahkan minimal 1 langkah Tanda Tangan.', 'steps' => []];
        }

        $structById = [];
        $structByLecturerId = [];
        foreach ($structuralPositions as $sp) {
            $spId = (int) ($sp['structural_position_id'] ?? 0);
            if ($spId > 0) {
                $structById[$spId] = $sp;
                $lecId = (int) ($sp['position_id'] ?? 0);
                if ($lecId > 0) {
                    $structByLecturerId[$lecId][] = $sp;
                }
            }
        }

        $lecturerById = [];
        $lecturerByUserId = [];
        foreach ($availableLecturers as $lec) {
            $lecId = (int) ($lec['id'] ?? 0);
            $uid = (int) ($lec['user_id'] ?? 0);
            if ($lecId > 0) {
                $lecturerById[$lecId] = $lec;
            }
            if ($uid > 0) {
                $lecturerByUserId[$uid] = $lec;
            }
        }

        $usedStructuralIds = [];
        $usedApproverUserIds = [];
        $usedMarkers = [];
        $resolved = [];

        foreach ($rawSteps as $step) {
            $structId = !empty($step['structural_position_id']) ? (int) $step['structural_position_id'] : null;
            $lecturerId = !empty($step['lecturer_id']) ? (int) $step['lecturer_id'] : null;
            $approverUserId = !empty($step['approver_user_id']) ? (int) $step['approver_user_id'] : null;
            $posId = (int) ($step['position_id'] ?? 0);
            $action = ($step['action'] ?? '') === 'sign' ? 'sign' : 'approve';
            $rawRoleLabel = isset($step['role_label']) ? trim((string) $step['role_label']) : '';
            $marker = ($action === 'sign' && !empty($step['signature_marker'])) ? (string) $step['signature_marker'] : null;

            $isExplicitDosen = strcasecmp($rawRoleLabel, DocumentType::ROLE_DOSEN) === 0;

            $resolvedStep = null;

            if ($structId !== null) {
                // Langkah berbasis Jabatan Struktural eksplisit
                if (!isset($structById[$structId])) {
                    return [
                        'error' => 'Jabatan struktural tidak valid, sedang kosong, atau berada di luar cakupan jurusan Anda.',
                        'steps' => [],
                    ];
                }
                if (isset($usedStructuralIds[$structId])) {
                    return [
                        'error' => 'Jabatan struktural yang sama tidak boleh muncul lebih dari sekali dalam alur.',
                        'steps' => [],
                    ];
                }
                $sp = $structById[$structId];
                $holderUserId = (int) ($sp['holder_user_id'] ?? 0);
                if ($holderUserId <= 0 || trim((string) ($sp['holder_name'] ?? '')) === '') {
                    return [
                        'error' => 'Jabatan ' . ($sp['label'] ?? '') . ' belum memiliki pemegang.',
                        'steps' => [],
                    ];
                }
                if (isset($usedApproverUserIds[$holderUserId])) {
                    return [
                        'error' => 'Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu dokumen.',
                        'steps' => [],
                    ];
                }

                $usedStructuralIds[$structId] = true;
                $usedApproverUserIds[$holderUserId] = true;

                $resolvedStep = [
                    'structural_position_id' => $structId,
                    'lecturer_id'            => (int) $sp['position_id'],
                    'position_id'            => (int) $sp['position_id'],
                    'approver_user_id'       => $holderUserId,
                    'holder_user_id'         => $holderUserId,
                    'holder_name'            => (string) $sp['holder_name'],
                    'unit_name'              => (string) $sp['unit_name'],
                    'academic_unit_id'       => (int) $sp['academic_unit_id'],
                    'role_label'             => (string) $sp['short_role'],
                    'short_role'             => (string) $sp['short_role'],
                    'label'                  => (string) $sp['label'],
                    'action'                 => $action,
                    'signature_marker'       => $marker,
                    'is_structural'          => true,
                ];
            } elseif ($isExplicitDosen || $lecturerId !== null || $approverUserId !== null) {
                // Langkah fungsional Dosen (atau pemilihan personil eksplisit)
                $lec = null;
                if ($approverUserId !== null && isset($lecturerByUserId[$approverUserId])) {
                    $lec = $lecturerByUserId[$approverUserId];
                } elseif ($lecturerId !== null && isset($lecturerById[$lecturerId])) {
                    $lec = $lecturerById[$lecturerId];
                } elseif ($posId > 0 && isset($lecturerById[$posId])) {
                    $lec = $lecturerById[$posId];
                }

                if ($lec === null) {
                    return [
                        'error' => 'Dosen yang dipilih tidak valid atau berada di luar cakupan jurusan Anda.',
                        'steps' => [],
                    ];
                }
                if ($approverUserId !== null && (int) $lec['user_id'] !== $approverUserId) {
                    return [
                        'error' => 'Identitas dosen pada langkah alur tidak konsisten.',
                        'steps' => [],
                    ];
                }
                if ($lecturerId !== null && (int) $lec['id'] !== $lecturerId) {
                    return [
                        'error' => 'Identitas dosen pada langkah alur tidak konsisten.',
                        'steps' => [],
                    ];
                }

                $targetUserId = (int) $lec['user_id'];
                if (isset($usedApproverUserIds[$targetUserId])) {
                    return [
                        'error' => 'Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu dokumen.',
                        'steps' => [],
                    ];
                }
                $usedApproverUserIds[$targetUserId] = true;

                $resolvedStep = [
                    'structural_position_id' => null,
                    'lecturer_id'            => (int) $lec['id'],
                    'position_id'            => (int) $lec['id'],
                    'approver_user_id'       => $targetUserId,
                    'holder_user_id'         => $targetUserId,
                    'holder_name'            => (string) $lec['name'],
                    'unit_name'              => (string) ($lec['unit_name'] ?? ''),
                    'academic_unit_id'       => (int) ($lec['academic_unit_id'] ?? 0),
                    'role_label'             => DocumentType::ROLE_DOSEN,
                    'short_role'             => DocumentType::ROLE_DOSEN,
                    'label'                  => DocumentType::ROLE_DOSEN,
                    'action'                 => $action,
                    'signature_marker'       => $marker,
                    'is_structural'          => false,
                ];
            } else {
                // Kompatibilitas mundur payload legacy: hanya mengirim position_id (lecturers.id) + action
                if ($posId <= 0 || !isset($lecturerById[$posId])) {
                    return [
                        'error' => 'Ada jabatan atau dosen yang tidak valid untuk jurusan ini.',
                        'steps' => [],
                    ];
                }
                $lec = $lecturerById[$posId];
                $targetUserId = (int) $lec['user_id'];
                if (isset($usedApproverUserIds[$targetUserId])) {
                    return [
                        'error' => 'Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu dokumen.',
                        'steps' => [],
                    ];
                }

                $matchedSp = null;
                $rawRoleKey = $rawRoleLabel !== '' ? DocumentType::classifyStructuralRole($rawRoleLabel) : null;
                if (!empty($structByLecturerId[$posId])) {
                    foreach ($structByLecturerId[$posId] as $candidateSp) {
                        if ($rawRoleKey === null || DocumentType::classifyStructuralRole((string) $candidateSp['name']) === $rawRoleKey) {
                            $matchedSp = $candidateSp;
                            break;
                        }
                    }
                    if ($matchedSp === null && $rawRoleLabel === '') {
                        $matchedSp = $structByLecturerId[$posId][0];
                    }
                }

                if ($matchedSp !== null) {
                    $matchedSpId = (int) $matchedSp['structural_position_id'];
                    if (isset($usedStructuralIds[$matchedSpId])) {
                        return [
                            'error' => 'Jabatan struktural yang sama tidak boleh muncul lebih dari sekali dalam alur.',
                            'steps' => [],
                        ];
                    }
                    $usedStructuralIds[$matchedSpId] = true;
                }
                $usedApproverUserIds[$targetUserId] = true;

                $finalRoleLabel = $rawRoleLabel !== ''
                    ? $rawRoleLabel
                    : ($matchedSp !== null ? (string) $matchedSp['short_role'] : DocumentType::ROLE_DOSEN);

                $resolvedStep = [
                    'structural_position_id' => $matchedSp !== null ? (int) $matchedSp['structural_position_id'] : null,
                    'lecturer_id'            => (int) $lec['id'],
                    'position_id'            => (int) $lec['id'],
                    'approver_user_id'       => $targetUserId,
                    'holder_user_id'         => $targetUserId,
                    'holder_name'            => (string) $lec['name'],
                    'unit_name'              => $matchedSp !== null ? (string) $matchedSp['unit_name'] : (string) ($lec['unit_name'] ?? ''),
                    'academic_unit_id'       => $matchedSp !== null ? (int) $matchedSp['academic_unit_id'] : (int) ($lec['academic_unit_id'] ?? 0),
                    'role_label'             => $finalRoleLabel,
                    'short_role'             => $finalRoleLabel,
                    'label'                  => $matchedSp !== null ? (string) $matchedSp['label'] : DocumentType::ROLE_DOSEN,
                    'action'                 => $action,
                    'signature_marker'       => $marker,
                    'is_structural'          => $matchedSp !== null,
                ];
            }

            if ($marker !== null) {
                if (preg_match(DocumentType::NUMBERED_TTD_PATTERN, $marker) !== 1) {
                    return [
                        'error' => 'Slot penanda ' . $marker . ' tidak valid. Gunakan format bernomor seperti {{ttd_1}}, {{ttd_2}}, dst.',
                        'steps' => [],
                    ];
                }
                if (isset($usedMarkers[$marker])) {
                    return [
                        'error' => 'Slot penanda ' . $marker . ' dipilih oleh lebih dari satu langkah Tanda Tangan.',
                        'steps' => [],
                    ];
                }
                $usedMarkers[$marker] = true;
            }

            $resolved[] = $resolvedStep;
        }

        return ['error' => null, 'steps' => $resolved];
    }

    /**
     * Alur default dari approval_routes untuk jenis dokumen tertentu v2.
     * Langkah staff_tu dilewati; verifier_id diambil dari lecturers.id.
     * Parameter cakupan unit bersifat opsional agar kompatibel mundur.
     *
     * @param int[]|null $unitIds
     */
    public function defaultStepsFor(
        int $documentTypeId,
        ?array $unitIds = null,
        ?int $preferredUnitId = null,
        ?int $jurusanId = null
    ): array {
        if ($documentTypeId <= 0) {
            return [];
        }

        $scopedUnits = null;
        if ($unitIds !== null) {
            $scopedUnits = self::normalizeUnitIds($unitIds);
            if ($scopedUnits === []) {
                return [];
            }
        }

        $rows = $this->rows(
            "SELECT ar.step_order, ar.role_type, ar.role_label, ar.action_type,
                    ar.assigned_user_id, ar.signature_marker,
                    l.id AS lecturer_id, l.name AS lecturer_name, l.position AS lecturer_position,
                    l.academic_unit_id AS lecturer_unit_id,
                    au.name AS lecturer_unit,
                    u.is_active AS lecturer_active
               FROM approval_routes ar
               LEFT JOIN lecturers l ON l.user_id = ar.assigned_user_id
               LEFT JOIN users u ON u.id = l.user_id
               LEFT JOIN academic_units au ON au.id = l.academic_unit_id
              WHERE ar.document_type_id = ? AND ar.role_type <> 'staff_tu'
              ORDER BY ar.step_order ASC",
            [$documentTypeId]
        );

        $signRawMarkers = [];
        foreach ($rows as $rowItem) {
            if (($rowItem['action_type'] ?? '') === 'sign') {
                $signRawMarkers[] = $rowItem['signature_marker'] ?? null;
            }
        }
        $resolvedSignMarkers = DocumentType::assignNumberedSignatureMarkers($signRawMarkers);
        $signMarkerIdx = 0;
        $usedLecturerIds = [];

        $steps = [];
        foreach ($rows as $r) {
            $assignedUserId = $r['assigned_user_id'] !== null ? (int) $r['assigned_user_id'] : 0;
            $lecturerId     = $r['lecturer_id'] !== null ? (int) $r['lecturer_id'] : 0;
            $lecturerUnitId = $r['lecturer_unit_id'] !== null ? (int) $r['lecturer_unit_id'] : 0;
            $isActive       = (int) ($r['lecturer_active'] ?? 0) === 1;
            $inScope        = $scopedUnits === null || in_array($lecturerUnitId, $scopedUnits, true);
            $roleLabelRaw   = trim((string) ($r['role_label'] ?? ''));
            $isGenericDosen = strcasecmp($roleLabelRaw, DocumentType::ROLE_DOSEN) === 0;
            $needsProdiMatch = !$isGenericDosen
                && $preferredUnitId !== null
                && $preferredUnitId > 0
                && $jurusanId !== null
                && $preferredUnitId !== $jurusanId
                && DocumentType::classifyStructuralRole($roleLabelRaw) === 'kaprodi'
                && $lecturerUnitId !== $preferredUnitId;

            if ($lecturerId <= 0 || !$isActive || !$inScope || $needsProdiMatch) {
                $fallback = $isGenericDosen
                    ? $this->resolveFallbackDosenLecturer($scopedUnits, $usedLecturerIds, $preferredUnitId)
                    : $this->resolveFallbackStepLecturer(
                        $roleLabelRaw,
                        (string) ($r['role_type'] ?? ''),
                        $scopedUnits,
                        $preferredUnitId,
                        $jurusanId
                    );
                if ($fallback !== null) {
                    $lecturerId             = (int) $fallback['id'];
                    $assignedUserId         = (int) $fallback['user_id'];
                    $lecturerUnitId         = (int) ($fallback['academic_unit_id'] ?? 0);
                    $r['lecturer_name']     = $fallback['name'];
                    $r['lecturer_position'] = $fallback['position'];
                    $r['lecturer_unit']     = $fallback['unit_name'];
                } elseif ($lecturerId <= 0 || !$isActive || !$inScope) {
                    if (($r['action_type'] ?? '') === 'sign') {
                        $signMarkerIdx++;
                    }
                    continue;
                }
            }

            if ($lecturerId > 0) {
                $usedLecturerIds[] = $lecturerId;
            }

            $label = $roleLabelRaw;
            if ($label === '') {
                $label = trim((string) ($r['lecturer_position'] ?? '')) ?: 'Verifikator';
            }

            $isSign = ($r['action_type'] ?? '') === 'sign';
            $signatureMarker = $isSign ? ($resolvedSignMarkers[$signMarkerIdx++] ?? null) : null;

            $steps[] = [
                'position_id'      => $lecturerId,
                'verifier_id'      => $lecturerId,
                'label'            => format_position_with_unit($label, (string) ($r['lecturer_unit'] ?? '')),
                'short_role'       => $label,
                'unit_name'        => (string) ($r['lecturer_unit'] ?? ''),
                'academic_unit_id' => $lecturerUnitId,
                'holder_name'      => (string) ($r['lecturer_name'] ?? ''),
                'holder_user_id'   => $assignedUserId,
                'action'           => $isSign ? 'sign' : 'approve',
                'action_type'      => $isSign ? 'sign' : 'verify',
                'role_label'       => $label,
                'signature_marker' => $signatureMarker,
            ];
        }

        return $steps;
    }

    /**
     * Resolusi fallback dosen aktif dalam cakupan jurusan induk untuk langkah berlabel `Dosen`
     * pada Rute Persetujuan Default, menghindari duplikasi personil bila ada > 1 langkah `Dosen`.
     *
     * @param int[]|null $scopedUnits
     * @param int[] $excludeLecturerIds
     * @return array<string, mixed>|null
     */
    private function resolveFallbackDosenLecturer(
        ?array $scopedUnits,
        array $excludeLecturerIds = [],
        ?int $preferredUnitId = null
    ): ?array {
        $sql = "SELECT l.id, l.user_id, l.name, l.position, l.academic_unit_id, au.name AS unit_name
                  FROM lecturers l
                  JOIN users u ON u.id = l.user_id
                  LEFT JOIN academic_units au ON au.id = l.academic_unit_id
                 WHERE u.is_active = 1";
        $params = [];

        if ($scopedUnits !== null) {
            $in = self::marks($scopedUnits);
            $sql .= " AND (
                l.academic_unit_id IN ({$in})
                OR EXISTS (
                    SELECT 1 FROM lecturer_affiliations la
                     WHERE la.lecturer_id = l.id
                       AND la.academic_unit_id IN ({$in})
                )
            )";
            $params = array_merge($params, $scopedUnits, $scopedUnits);
        }

        if ($excludeLecturerIds !== []) {
            $sql .= " AND l.id NOT IN (" . self::marks($excludeLecturerIds) . ")";
            $params = array_merge($params, $excludeLecturerIds);
        }

        // Prioritaskan dosen non-struktural terlebih dahulu, lalu unit prioritas bila ada
        $sql .= " ORDER BY CASE
                    WHEN LOWER(COALESCE(l.position, '')) LIKE '%kajur%'
                      OR LOWER(COALESCE(l.position, '')) LIKE '%ketua jurusan%'
                      OR LOWER(COALESCE(l.position, '')) LIKE '%kaprodi%'
                      OR LOWER(COALESCE(l.position, '')) LIKE '%ketua prodi%'
                      OR LOWER(COALESCE(l.position, '')) LIKE '%ketua program studi%'
                      OR LOWER(COALESCE(l.position, '')) LIKE '%sekjur%'
                      OR LOWER(COALESCE(l.position, '')) LIKE '%sekretaris jurusan%'
                    THEN 1 ELSE 0 END ASC";
        if ($preferredUnitId !== null && $preferredUnitId > 0) {
            $sql .= ", CASE WHEN l.academic_unit_id = ? THEN 0 ELSE 1 END ASC";
            $params[] = $preferredUnitId;
        }
        $sql .= ", l.id ASC LIMIT 1";

        return $this->one($sql, $params);
    }

    /**
     * Resolusi fallback pejabat aktif untuk langkah default approval_routes berdasarkan peran & cakupan unit.
     *
     * @param int[]|null $scopedUnits
     * @return array<string, mixed>|null
     */
    private function resolveFallbackStepLecturer(
        string $roleLabel,
        string $roleType,
        ?array $scopedUnits,
        ?int $preferredUnitId,
        ?int $jurusanId
    ): ?array {
        $roleKey = DocumentType::classifyStructuralRole($roleLabel)
            ?? ($roleType === 'penandatangan' ? 'kajur' : 'kaprodi');
        $patternsByRole = [
            'kaprodi' => ['%kaprodi%', '%ketua prodi%', '%ketua program studi%', '%kepala prodi%', '%kepala program studi%'],
            'kajur'   => ['%kajur%', '%ketua jurusan%', '%kepala jurusan%'],
            'sekjur'  => ['%sekjur%', '%sekretaris jurusan%'],
        ];
        $patterns     = $patternsByRole[$roleKey];
        $priorityUnit = $roleKey === 'kaprodi' ? $preferredUnitId : ($jurusanId ?? $preferredUnitId);

        // 1. Prioritaskan tabel positions berdasarkan academic_unit_id penugasan struktural
        $posLikeClauses = implode(' OR ', array_fill(0, count($patterns), 'LOWER(p.name) LIKE ?'));
        $posSql = "SELECT l.id, l.user_id, l.name, l.position,
                          p.name AS structural_position_name,
                          p.academic_unit_id, au.name AS unit_name
                     FROM positions p
                     JOIN lecturers l ON l.id = p.lecturer_id
                     JOIN users u ON u.id = l.user_id
                     LEFT JOIN academic_units au ON au.id = p.academic_unit_id
                    WHERE u.is_active = 1
                      AND p.status IN ('definitif', 'plt')
                      AND ({$posLikeClauses})";
        $posParams = $patterns;

        if ($scopedUnits !== null) {
            $posSql .= " AND p.academic_unit_id IN (" . self::marks($scopedUnits) . ")";
            $posParams = array_merge($posParams, $scopedUnits);
        }

        if ($priorityUnit !== null && $priorityUnit > 0) {
            $posSql .= " ORDER BY CASE WHEN p.academic_unit_id = ? THEN 0 ELSE 1 END, p.id ASC LIMIT 1";
            $posParams[] = $priorityUnit;
        } else {
            $posSql .= " ORDER BY p.id ASC LIMIT 1";
        }

        $posHit = $this->one($posSql, $posParams);
        if ($posHit !== null) {
            $posHit['position'] = self::resolveStructuralPositionLabel(
                (string) ($posHit['position'] ?? ''),
                (string) ($posHit['structural_position_name'] ?? ''),
                'Dosen'
            );
            return $posHit;
        }

        // 2. Fallback ke kolom teks lecturers.position (termasuk lecturer_affiliations)
        $likeClauses = implode(' OR ', array_fill(0, count($patterns), 'LOWER(l.position) LIKE ?'));
        $sql = "SELECT l.id, l.user_id, l.name, l.position, l.academic_unit_id, au.name AS unit_name
                  FROM lecturers l
                  JOIN users u ON u.id = l.user_id
                  LEFT JOIN academic_units au ON au.id = l.academic_unit_id
                 WHERE u.is_active = 1
                   AND ({$likeClauses})";
        $params = $patterns;

        if ($scopedUnits !== null) {
            $marks = self::marks($scopedUnits);
            $sql .= " AND (l.academic_unit_id IN ({$marks}) OR EXISTS (
                          SELECT 1 FROM lecturer_affiliations la
                           WHERE la.lecturer_id = l.id AND la.academic_unit_id IN ({$marks})
                      ))";
            $params = array_merge($params, $scopedUnits, $scopedUnits);
        }

        if ($priorityUnit !== null && $priorityUnit > 0) {
            $sql .= " ORDER BY CASE WHEN l.academic_unit_id = ? THEN 0 ELSE 1 END, l.id ASC LIMIT 1";
            $params[] = $priorityUnit;
        } else {
            $sql .= " ORDER BY l.id ASC LIMIT 1";
        }

        return $this->one($sql, $params);
    }

    private static function resolveStructuralPositionLabel(
        string $lecturerPosition,
        string $structuralPositionName,
        string $fallback = 'Dosen'
    ): string {
        $lecturerPos = trim($lecturerPosition);
        $structPos   = trim($structuralPositionName);
        if ($structPos !== '') {
            $structRole = DocumentType::classifyStructuralRole($structPos);
            $lecRole    = DocumentType::classifyStructuralRole($lecturerPos);
            return ($lecturerPos !== '' && $structRole !== null && $lecRole === $structRole)
                ? $lecturerPos
                : $structPos;
        }
        return $lecturerPos !== '' ? $lecturerPos : $fallback;
    }

    /**
     * Pencarian pemohon dalam cakupan unit Staff TU (ADR-0013).
     * @param string $type mahasiswa|dosen|internal
     */
    public function searchApplicants(
        string $type,
        array $unitIds,
        string $q = '',
        int $limit = 20,
        ?string $unitLabelOverride = null
    ): array {
        if ($type === 'internal') {
            return [];
        }

        [$sql, $params] = $this->applicantQuery($type, $unitIds);

        if ($q !== '') {
            $like     = '%' . addcslashes($q, '%_\\') . '%';
            $sql     .= " AND (t.name ILIKE ? OR t.identity ILIKE ? OR (t.secondary_identity <> '' AND t.secondary_identity ILIKE ?))";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= " ORDER BY t.name ASC LIMIT " . max(1, min(100, $limit));
        $rows = $this->rows($sql, $params);

        return array_map(
            fn (array $r): array => $this->formatApplicantRow($r, $type, $unitLabelOverride),
            $rows
        );
    }

    public function findApplicant(
        int $id,
        string $type,
        array $unitIds,
        ?string $unitLabelOverride = null
    ): ?array {
        if ($id <= 0 || !in_array($type, ['mahasiswa', 'dosen'], true)) {
            return null;
        }

        [$sql, $params] = $this->applicantQuery($type, $unitIds);
        $sql     .= " AND t.user_id = ? LIMIT 1";
        $params[] = $id;

        $row = $this->one($sql, $params);
        if ($row === null) {
            return null;
        }

        return $this->formatApplicantRow($row, $type, $unitLabelOverride);
    }

    /**
     * Cakupan ID unit pemohon dari staffContext sesuai ADR-0013.
     *
     * @param array<string, mixed> $ctx
     * @return int[]
     */
    public function applicantScopeForContext(array $ctx, string $subjectType): array {
        return $subjectType === 'mahasiswa'
            ? (array) ($ctx['student_unit_ids'] ?? [])
            : (array) ($ctx['jurusan_unit_ids'] ?? []);
    }

    /**
     * Label unit pengganti untuk subtitle dropdown pemohon sesuai ADR-0013:
     *   - Staff TU Program Studi pada subjek Dosen: nama Jurusan induk
     *   - Staff TU Jurusan atau subjek selain Dosen: null (tampilkan nama Unit Akademik asli)
     *
     * @param array<string, mixed> $ctx
     */
    public function applicantUnitLabelForContext(array $ctx, string $subjectType): ?string {
        if ($subjectType !== 'dosen') {
            return null;
        }
        if (strtolower(trim((string) ($ctx['unit_type'] ?? ''))) === 'jurusan') {
            return null;
        }
        $jurusanName = trim((string) ($ctx['jurusan_name'] ?? ''));
        return $jurusanName !== '' ? $jurusanName : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id:int, user_id:int, name:string, meta:string, type:string, academic_unit_id:int}
     */
    private function formatApplicantRow(array $row, string $type, ?string $unitLabelOverride): array {
        $override  = ($unitLabelOverride !== null && trim($unitLabelOverride) !== '')
            ? trim($unitLabelOverride)
            : null;
        $unitLabel = $override ?? (string) ($row['unit_name'] ?? '');

        return [
            'id'               => (int) $row['user_id'],
            'user_id'          => (int) $row['user_id'],
            'name'             => (string) $row['name'],
            'meta'             => (string) $row['identity'] . ($unitLabel !== '' ? ' — ' . $unitLabel : ''),
            'type'             => $type,
            'academic_unit_id' => (int) $row['academic_unit_id'],
        ];
    }

    /** @return array{0:string, 1:array} */
    private function applicantQuery(string $type, array $unitIds): array {
        $units = $unitIds ?: [0];
        $in    = self::marks($units);

        if ($type === 'dosen') {
            return [
                "SELECT t.id, t.user_id, t.name, t.identity, t.secondary_identity, t.academic_unit_id, au.name AS unit_name
                   FROM (
                        SELECT l.id, l.user_id, l.name, l.nip AS identity, COALESCE(l.nidn, '') AS secondary_identity, l.academic_unit_id
                          FROM lecturers l
                          JOIN users u ON u.id = l.user_id
                         WHERE u.is_active = 1
                   ) t
                   JOIN academic_units au ON au.id = t.academic_unit_id
                  WHERE (
                        t.academic_unit_id IN ($in)
                        OR EXISTS (
                            SELECT 1
                              FROM lecturer_affiliations la
                             WHERE la.lecturer_id = t.id
                               AND la.academic_unit_id IN ($in)
                        )
                  )",
                array_merge($units, $units),
            ];
        }

        return [
            "SELECT t.id, t.user_id, t.name, t.identity, t.secondary_identity, t.academic_unit_id, au.name AS unit_name
               FROM (
                    SELECT s.id, s.user_id, s.name, s.nim AS identity, '' AS secondary_identity, s.academic_unit_id
                      FROM students s
                      JOIN users u ON u.id = s.user_id
                     WHERE u.is_active = 1
               ) t
               JOIN academic_units au ON au.id = t.academic_unit_id
              WHERE t.academic_unit_id IN ($in)",
            $units,
        ];
    }

    /**
     * Simpan pengajuan Staff TU melalui DocumentWorkflow (ADR 0002 & ADR 0004).
     */
    public function createDocument(array $doc, array $steps, array $version): ?array {
        try {
            $uploaderUserId = (int) ($doc['submitter_user_id'] ?? 2);
            $filePath       = (string) ($version['file_path'] ?? '');
            $fileSize       = (int) ($version['file_size'] ?? 100000);

            $routeSteps = [];
            foreach (array_values($steps) as $i => $s) {
                $rawMarker = isset($s['signature_marker']) ? trim((string) $s['signature_marker']) : '';
                $routeSteps[] = [
                    'step_order'       => $i + 1,
                    'approver_user_id' => isset($s['approver_user_id']) ? (int) $s['approver_user_id'] : null,
                    'role_type'        => $s['role_type'] ?? ($s['action_type'] === 'sign' ? 'penandatangan' : 'verifikator'),
                    'role_label'       => $s['role_label'] ?? 'Pemeriksa',
                    'action_type'      => $s['action_type'] ?? 'verify',
                    'signature_marker' => $rawMarker !== '' ? $rawMarker : null,
                ];
            }

            $docData = [
                'title'                      => $doc['title'],
                'subject'                    => $doc['subject'] ?? null,
                'document_type_id'           => (int) $doc['document_type_id'],
                'created_by'                 => $uploaderUserId,
                'applicant_type'             => $doc['applicant_type'] ?? 'mahasiswa',
                'applicant_user_id'          => $doc['applicant_user_id'] ?? null,
                'applicant_academic_unit_id' => $doc['applicant_academic_unit_id'] ?? null,
                'route_type'                 => $doc['route_type'] ?? 'pejabat',
                'status'                     => $doc['status'] ?? 'in_verification',
                'current_step'               => (int) ($doc['current_step'] ?? 1),
                'has_letter_number_marker'   => !empty($doc['has_letter_number_marker']) ? 1 : 0,
                'notes'                      => $doc['notes'] ?? null,
                'change_notes'               => $version['note'] ?? 'Pengajuan Staff TU',
            ];

            $docId = DocumentWorkflow::createSubmission(
                $docData,
                $routeSteps,
                $uploaderUserId,
                $filePath,
                $fileSize
            );

            $created = $this->one("SELECT id, submission_code FROM documents WHERE id = ?", [$docId]);
            return [
                'id'   => $docId,
                'code' => $created ? $created['submission_code'] : sprintf('PGJ-%s-%04d', date('Y'), $docId),
            ];
        } catch (\Throwable $e) {
            error_log('[StaffSubmission::createDocument] ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Bangun klausa WHERE dan parameter untuk daftar/hitung Pengajuan Saya.
     *
     * @return array{0:string, 1:array<int, mixed>}
     */
    private function buildStaffSubmissionsWhere(
        int $staffUserId,
        string $tab,
        string $search = '',
        string $ownerKey = 'all'
    ): array {
        $where  = "d.created_by = ?";
        $params = [$staffUserId];

        switch ($tab) {
            case 'dalam_proses':
                $where .= " AND d.status IN ('in_verification', 'waiting_signature', 'checking_staff', 'draft')";
                break;
            case 'perlu_revisi':
            case 'ditolak':
                $where .= " AND d.status = 'rejected'";
                break;
            case 'selesai':
                $where .= " AND d.status = 'signed'";
                break;
            case 'ditarik':
                $where .= " AND d.status = 'withdrawn'";
                break;
        }

        if ($search !== '') {
            $like     = '%' . addcslashes($search, '%_\\') . '%';
            $where   .= " AND (d.title ILIKE ? OR d.submission_code ILIKE ?)";
            $params[] = $like;
            $params[] = $like;
        }

        if ($ownerKey === 'student') {
            $where .= " AND d.applicant_type = 'mahasiswa'";
        } elseif ($ownerKey === 'lecturer') {
            $where .= " AND d.applicant_type = 'dosen'";
        } elseif ($ownerKey === 'internal') {
            $where .= " AND d.applicant_type = 'unit_internal'";
        }

        return [$where, $params];
    }

    /**
     * Mengambil daftar dokumen yang dibuat oleh staff tertentu untuk tab Pengajuan Saya.
     *
     * @param int $staffUserId Akun staff (users.id)
     * @param string $tab 'dalam_proses'|'perlu_revisi'|'selesai'|'ditarik'
     * @param string $search Keyword pencarian
     * @param string $ownerKey Filter atas_nama ('all'|'student'|'lecturer'|'internal')
     */
    public function getSubmissionsByStaff(
        int $staffUserId,
        string $tab,
        string $search = '',
        string $ownerKey = 'all',
        ?int $limit = null,
        int $offset = 0
    ): array {
        [$where, $params] = $this->buildStaffSubmissionsWhere($staffUserId, $tab, $search, $ownerKey);

        $limitClause = '';
        if ($limit !== null && $limit > 0) {
            $limitVal    = max(1, $limit);
            $offsetVal   = max(0, $offset);
            $limitClause = " LIMIT {$limitVal} OFFSET {$offsetVal}";
        }

        $sql = "
            SELECT 
                d.id,
                d.submission_code AS code,
                d.title,
                d.subject,
                d.document_type_id,
                dt.name AS document_type_name,
                d.created_by,
                d.applicant_type,
                d.applicant_user_id,
                d.applicant_academic_unit_id,
                d.route_type,
                d.status,
                d.current_step,
                d.letter_number AS official_no,
                d.rejection_reason,
                d.notes,
                d.created_at,
                d.updated_at,
                DATE(d.created_at) AS date,
                COALESCE(s.name, l.name) AS applicant_name,
                s.nim AS student_nim,
                l.nip AS lecturer_nip
            FROM documents d
            JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN students s ON s.user_id = d.applicant_user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON l.user_id = d.applicant_user_id AND d.applicant_type = 'dosen'
            WHERE {$where}
            ORDER BY d.id DESC{$limitClause}
        ";

        $docs = $this->rows($sql, $params);
        if (empty($docs)) {
            return [];
        }

        $docIds = array_column($docs, 'id');
        $stepsByDoc = $this->getApprovalStepsForDocs($docIds);

        $result = [];
        foreach ($docs as $d) {
            $id = (int) $d['id'];
            $docSteps = $stepsByDoc[$id] ?? [];

            $owner = match ($d['applicant_type']) {
                'unit_internal' => 'internal',
                'dosen'         => 'lecturer',
                default         => 'student',
            };

            $isMass = $this->isMassSubmission($d);

            // Susun steps alur
            $stepsFormatted = [];
            $activeAction = 'verify';
            $signers = [];
            $rejectedStep = null;

            foreach ($docSteps as $st) {
                $stOrder  = (int) $st['step_order'];
                $stStatus = (string) $st['status'];
                $stAction = (string) $st['action_type'];

                $state = 'pending';
                $isCheckingStaff = ($d['status'] === 'checking_staff');
                $isStepActive = $isCheckingStaff
                    ? (($st['role_type'] ?? '') === 'staff_tu' || $stOrder === 0)
                    : ($stOrder === (int) $d['current_step'] && in_array($d['status'], ['in_verification', 'waiting_signature'], true));

                if ($stStatus === 'approved') {
                    $state = 'done';
                } elseif ($stStatus === 'rejected') {
                    $state = ($tab === 'ditarik' || $d['status'] === 'withdrawn') ? 'cancelled' : 'rejected';
                    $rejectedStep = $st;
                } elseif ($isStepActive) {
                    $state = 'active';
                    $activeAction = $stAction === 'sign' ? 'sign' : 'verify';
                }

                if (($tab === 'ditarik' || $d['status'] === 'withdrawn') && $state !== 'done') {
                    $state = 'cancelled';
                }

                $stepsFormatted[] = [
                    'label'  => $st['role_label'],
                    'state'  => $state,
                    'action' => $stAction === 'sign' ? 'sign' : 'verify',
                ];

                if ($stAction === 'sign' && $stStatus === 'approved') {
                    $signers[] = $st['role_label'];
                }
            }

            if (empty($signers)) {
                foreach ($docSteps as $st) {
                    if ($st['action_type'] === 'sign') {
                        $signers[] = $st['role_label'];
                    }
                }
            }

            // Tentukan status badge
            $statusKey = $d['status'];
            if ($tab === 'dalam_proses') {
                if ($d['status'] === 'draft') {
                    $statusKey = 'draft';
                } elseif ($d['status'] === 'waiting_signature') {
                    $statusKey = 'waiting_signature';
                } else {
                    $statusKey = ($activeAction === 'sign') ? 'waiting_signature' : 'waiting_verification';
                }
            }

            $createdTs = $this->safeTimestamp($d['created_at'] ?? null);
            $item = [
                'id'                 => $id,
                'title'              => $d['title'],
                'code'               => $d['code'],
                'date'               => $d['date'] ?: ($createdTs !== null ? date('Y-m-d', $createdTs) : ''),
                'mass'               => $isMass,
                'owner'              => $owner,
                'owner_name'         => $d['applicant_name'],
                'owner_nim'          => $d['student_nim'],
                'steps'              => $stepsFormatted,
                'status'             => $statusKey,
                'official_no'        => $d['official_no'] ?? '-',
                'signers'            => array_values(array_unique($signers)),
                'completed_at'       => $d['updated_at'],
                'withdrawn_at'       => $d['updated_at'],
                'reason'             => $d['rejection_reason'] ?? '',
                'rejected_by'        => $rejectedStep['role_label'] ?? 'Pemeriksa',
                'rejected_at'        => $rejectedStep['action_at'] ?? $d['updated_at'],
            ];

            $result[] = $item;
        }

        return $result;
    }

    /**
     * Hitung total dokumen per tab (opsional dengan filter search dan atas_nama).
     */
    public function countSubmissionsByStaff(
        int $staffUserId,
        string $tab,
        string $search = '',
        string $ownerKey = 'all'
    ): int {
        [$where, $params] = $this->buildStaffSubmissionsWhere($staffUserId, $tab, $search, $ownerKey);
        $row = $this->one("SELECT COUNT(*) AS total FROM documents d WHERE {$where}", $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Ambil data lengkap satu pengajuan untuk halaman detail (/staff/pengajuan/{id}).
     *
     * Secara default hanya pembuat dokumen (`created_by`) yang diizinkan.
     * Bila `$colleagueJurusanUnitIds` diberikan (mis. halaman detail read-only untuk rekan Staff TU),
     * rekan Staff TU dalam cakupan Jurusan induk yang sama juga dapat membuka pengajuan resmi
     * yang tertaut ke Tiket Permintaan Dosen (`permintaan_dosen.related_document_id`).
     *
     * @param int[]|null $colleagueJurusanUnitIds
     */
    public function findSubmissionDetail(
        int $id,
        int $staffUserId,
        ?array $colleagueJurusanUnitIds = null
    ): ?array {
        $whereClause = 'd.id = ? AND d.created_by = ?';
        $params = [$id, $staffUserId];

        if ($colleagueJurusanUnitIds !== null) {
            $units = self::normalizeUnitIds($colleagueJurusanUnitIds);
            if ($units !== []) {
                $params = [$id, $staffUserId];
                $reqPredicate = PermintaanDosen::buildTargetUnitScopePredicate($units, $params, 'pd', 'req_l', null);
                $whereClause = "d.id = ? AND (
                    d.created_by = ?
                    OR (
                        d.status != 'draft'
                        AND EXISTS (
                            SELECT 1
                              FROM permintaan_dosen pd
                              JOIN lecturers req_l ON req_l.user_id = pd.requester_id
                             WHERE pd.related_document_id = d.id
                               AND {$reqPredicate}
                        )
                    )
                )";
            }
        }

        $d = $this->one(
            "SELECT 
                d.id,
                d.submission_code AS code,
                d.title,
                d.subject,
                d.document_type_id,
                dt.name AS document_type_name,
                d.created_by,
                d.applicant_type,
                d.applicant_user_id,
                d.applicant_academic_unit_id,
                d.route_type,
                d.status,
                d.current_step,
                d.file_path,
                d.letter_number AS official_no,
                d.rejection_reason,
                d.notes,
                d.created_at,
                d.updated_at,
                COALESCE(s.name, l.name) AS applicant_name,
                s.nim AS student_nim,
                l.nip AS lecturer_nip,
                stf.name AS staff_name
            FROM documents d
            JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN students s ON s.user_id = d.applicant_user_id AND d.applicant_type = 'mahasiswa'
            LEFT JOIN lecturers l ON l.user_id = d.applicant_user_id AND d.applicant_type = 'dosen'
            LEFT JOIN staff stf ON stf.user_id = d.created_by
            WHERE {$whereClause}
            LIMIT 1",
            $params
        );

        if (!$d) {
            return null;
        }

        // Ambil versi berkas terbaru
        $ver = $this->one(
            "SELECT version_number, file_path, file_size FROM document_versions WHERE document_id = ? ORDER BY version_number DESC LIMIT 1",
            [$id]
        );
        $currentVersion = (int) ($ver['version_number'] ?? 1);
        $filePath = !empty($d['file_path']) ? (string) $d['file_path'] : (string) ($ver['file_path'] ?? '');
        $fileSize = (int) ($ver['file_size'] ?? 48000);
        if (!empty($d['file_path']) && $d['file_path'] !== ($ver['file_path'] ?? '') && function_exists('resolve_stored_file_path')) {
            $abs = resolve_stored_file_path((string) $d['file_path']);
            if ($abs !== null && is_file($abs)) {
                $sz = @filesize($abs);
                if ($sz !== false && $sz > 0) {
                    $fileSize = (int) $sz;
                }
            }
        }

        // Ambil langkah-langkah approval beserta unit jabatan struktural (hanya bila role_label cocok dengan jabatan aktif, bukan langkah fungsional 'Dosen')
        $steps = $this->rows(
            "SELECT das.*,
                    l.name AS approver_name,
                    COALESCE(pos_au.name, au.name) AS unit_name,
                    COALESCE(pos_au.type, au.type) AS unit_type
               FROM document_approval_steps das
               LEFT JOIN lecturers l ON l.user_id = das.approver_user_id
               LEFT JOIN LATERAL (
                   SELECT p.academic_unit_id
                     FROM positions p
                    WHERE p.lecturer_id = l.id
                      AND p.status IN ('definitif', 'plt')
                      AND LOWER(TRIM(das.role_label)) != 'dosen'
                      AND LOWER(TRIM(das.role_label)) NOT LIKE 'dosen %'
                      AND LOWER(TRIM(das.role_label)) LIKE '%' || LOWER(TRIM(p.name)) || '%'
                    ORDER BY p.id ASC
                    LIMIT 1
               ) pos_match ON true
               LEFT JOIN academic_units pos_au ON pos_au.id = pos_match.academic_unit_id
               LEFT JOIN academic_units au ON au.id = l.academic_unit_id
              WHERE das.document_id = ?
              ORDER BY das.step_order ASC",
            [$id]
        );

        // Petakan status view (ADR-0020: penolakan selalu permanen)
        $viewStatus = match ($d['status']) {
            'rejected'  => 'ditolak',
            'signed'    => 'selesai',
            'withdrawn' => 'ditarik',
            default     => 'dalam_proses',
        };

        $ownerType = match ($d['applicant_type']) {
            'unit_internal' => 'internal',
            'dosen'         => 'lecturer',
            default         => 'student',
        };

        $atasNama = match ($ownerType) {
            'internal' => 'Surat Internal Jurusan',
            'lecturer' => 'Dosen: ' . ($d['applicant_name'] ?? '-'),
            default    => 'Mahasiswa: ' . ($d['applicant_name'] ?? '-') . (!empty($d['student_nim']) ? ' (' . $d['student_nim'] . ')' : ''),
        };

        $jenis = match ($ownerType) {
            'internal' => 'Surat Internal',
            'lecturer' => 'Surat Dosen',
            default    => 'Surat Mahasiswa',
        };

        // Bangun timeline steps
        $staffName = $d['staff_name'] ?? 'Staff TU';
        $timelineSteps = [[
            'label' => 'Diajukan',
            'state' => 'done',
            'sub'   => $staffName . ' (Staff TU)',
            'chip'  => null,
            'date'  => $this->formatIndoDate($d['created_at'] ?? null, 'long_date') ?? '-',
        ]];

        $activeApproverName = 'Pejabat Terkait';
        $activeAction = 'verify';
        $signedBy = null;
        $rejectedData = null;

        $defaultRejectionFallback = 'Pengajuan ditolak secara permanen.';

        foreach ($steps as $st) {
            $stOrder  = (int) $st['step_order'];
            $stStatus = (string) $st['status'];
            $stAction = (string) $st['action_type'];
            $isSign   = $stAction === 'sign';

            $state = 'pending';
            $isCheckingStaff = ($d['status'] === 'checking_staff');
            $isStepActive = $viewStatus === 'dalam_proses' && (
                $isCheckingStaff
                    ? (($st['role_type'] ?? '') === 'staff_tu' || $stOrder === 0)
                    : ($stOrder === (int) $d['current_step'])
            );

            if ($stStatus === 'approved') {
                $state = 'done';
                if ($isSign && $signedBy === null) {
                    $signedBy = $st['role_label'];
                }
            } elseif ($stStatus === 'rejected') {
                $state = 'rejected';
                $rejectedData = [
                    'by'     => format_position_with_unit((string) $st['role_label'], (string) ($st['unit_name'] ?? '')),
                    'date'   => $this->formatIndoDate($st['action_at'] ?? null, 'short_datetime')
                        ?? $this->formatIndoDate($d['updated_at'] ?? null, 'short_date')
                        ?? '-',
                    'reason' => $st['rejection_reason'] ?: ($d['rejection_reason'] ?: $defaultRejectionFallback),
                ];
            } elseif ($isStepActive) {
                $state = 'active';
                $activeApproverName = $st['role_label'];
                $activeAction       = $isSign ? 'sign' : 'verify';
            }

            if ($viewStatus === 'ditarik' && $stStatus !== 'approved') {
                $state = 'stopped';
            } elseif ($viewStatus === 'ditolak' && $stStatus === 'pending') {
                $state = 'stopped';
            }

            $approverName = trim((string) ($st['approver_name'] ?? ''));
            $unitFormatted = !empty($st['unit_name'])
                ? format_unit_label((string) $st['unit_name'], ($st['unit_type'] ?? '') === 'jurusan' ? 'Jurusan' : 'Prodi')
                : '';
            if ($approverName !== '' && $unitFormatted !== '') {
                $stepSub = $approverName . ' — ' . $unitFormatted;
            } elseif ($approverName !== '') {
                $stepSub = $approverName;
            } elseif ($unitFormatted !== '') {
                $stepSub = $unitFormatted;
            } else {
                $stepSub = (string) ($st['role_label'] ?? '-');
            }

            $timelineSteps[] = [
                'label'  => $st['role_label'],
                'state'  => $state,
                'sub'    => $stepSub,
                'chip'   => $isSign ? 'Tanda Tangan' : 'Verifikasi',
                'signed' => $isSign && $stStatus === 'approved',
                'date'   => $this->formatIndoDate($st['action_at'] ?? null, 'long_date'),
            ];
        }

        if ($signedBy === null) {
            $sigRow = $this->one(
                "SELECT COALESCE(l.position, l.name, u.email, 'Penandatangan') AS signer_label
                   FROM signatures sig
                   LEFT JOIN lecturers l ON l.user_id = sig.user_id
                   LEFT JOIN users u ON u.id = sig.user_id
                  WHERE sig.document_id = ?
                  ORDER BY sig.signed_at ASC, sig.id ASC
                  LIMIT 1",
                [$id]
            );
            if ($sigRow !== null && !empty($sigRow['signer_label'])) {
                $signedBy = (string) $sigRow['signer_label'];
            }
        }

        if ($rejectedData === null && $viewStatus === 'ditolak') {
            $rejectedData = [
                'by'     => 'Pemeriksa Dokumen',
                'date'   => $this->formatIndoDate($d['updated_at'] ?? null, 'short_datetime') ?? '-',
                'reason' => $d['rejection_reason'] ?: $defaultRejectionFallback,
            ];
        }

        $withdrawnData = null;
        if ($viewStatus === 'ditarik') {
            $withdrawnData = [
                'by'     => $staffName . ' (Pembuat Dokumen)',
                'date'   => $this->formatIndoDate($d['updated_at'] ?? null, 'long_date') ?? '-',
                'reason' => $d['rejection_reason'] ?: 'Ditarik oleh pembuat dokumen.',
            ];
        }

        $isMass = $this->isMassSubmission($d);

        $slug = match ($viewStatus) {
            'ditolak'   => 'ditolak',
            'selesai'   => 'selesai',
            'ditarik'   => 'ditarik',
            default     => 'dalam-proses',
        };

        $isCreator = ((int) $d['created_by'] === $staffUserId);
        $linkedReqRow = $this->one(
            "SELECT id FROM permintaan_dosen WHERE related_document_id = ? ORDER BY id DESC LIMIT 1",
            [$id]
        );
        $linkedRequestId = $linkedReqRow !== null ? (int) $linkedReqRow['id'] : null;

        $listUrl = (!$isCreator && $linkedRequestId !== null)
            ? '/staff/permintaan-dosen/' . $linkedRequestId
            : '/staff/pengajuan-saya/' . $slug;

        return [
            'id'                => (int) $d['id'],
            'is_creator'        => $isCreator,
            'linked_request_id' => $linkedRequestId,
            'status'            => $viewStatus,
            'raw_status'        => (string) $d['status'],
            'version_number'    => $currentVersion,
            'next_version'      => $currentVersion + 1,
            'title'             => $d['title'],
            'code'              => $d['code'],
            'mass'              => $isMass,
            'submitted_label'   => $this->formatIndoDate($d['created_at'] ?? null, 'long_date') ?? '-',
            'file'              => [
                'name'       => basename($filePath),
                'size'       => round($fileSize / 1024) . ' KB',
                'path'       => $filePath,
                'page_count' => \App\Helpers\FileUpload::countPdfPages($filePath),
            ],
            'template'          => $d['document_type_name'],
            'jenis'             => $jenis,
            'atas_nama'         => $atasNama,
            'diajukan_oleh'     => $staffName,
            'nomor_sah'         => $d['official_no'],
            'active'            => [
                'name'   => $activeApproverName,
                'action' => $activeAction,
            ],
            'steps'             => $timelineSteps,
            'final'             => [
                'label' => 'Selesai & Terbit',
                'sub'   => 'Dokumen resmi siap untuk diunduh',
                'state' => $viewStatus === 'selesai' ? 'done' : 'pending',
                'date'  => $viewStatus === 'selesai' ? $this->formatIndoDate($d['updated_at'] ?? null, 'short_datetime') : null,
            ],
            'signed_by'         => $signedBy,
            'rejected'          => $rejectedData,
            'withdrawn'         => $withdrawnData,
            'sidebar'           => $isCreator ? $slug : 'permintaan-dosen',
            'list_url'          => $listUrl,
        ];
    }

    /**
     * Ambil data pengajuan asal milik Staff TU (perlu revisi / ditarik) untuk pengisian ulang formulir (?from=).
     *
     * @return array{id:int, title:string, document_type_id:int, subject_type:string,
     *               applicant_id:int, notes:string, route_steps:array<int, array{position_id:int, action:string}>}|null
     */
    public function findResubmissionSource(int $documentId, int $staffUserId): ?array {
        if ($documentId <= 0 || $staffUserId <= 0) {
            return null;
        }

        $doc = $this->one(
            "SELECT id, title, document_type_id, applicant_type, applicant_user_id, notes
               FROM documents
              WHERE id = ? AND created_by = ? AND status IN ('rejected', 'withdrawn')
              LIMIT 1",
            [$documentId, $staffUserId]
        );

        if ($doc === null) {
            return null;
        }

        $stepRows = $this->rows(
            "SELECT das.action_type, das.role_label, das.signature_marker, l.id AS lecturer_id
               FROM document_approval_steps das
               JOIN lecturers l ON l.user_id = das.approver_user_id
              WHERE das.document_id = ?
                AND das.role_type != 'staff_tu'
                AND das.step_order > 0
              ORDER BY das.step_order ASC",
            [$documentId]
        );

        $routeSteps = [];
        foreach ($stepRows as $row) {
            $lecturerId = (int) ($row['lecturer_id'] ?? 0);
            if ($lecturerId <= 0) {
                continue;
            }
            $action = ($row['action_type'] ?? '') === 'sign' ? 'sign' : 'approve';
            $stepItem = [
                'position_id' => $lecturerId,
                'action'      => $action,
            ];
            $roleLabel = trim((string) ($row['role_label'] ?? ''));
            if ($roleLabel !== '') {
                $stepItem['role_label'] = $roleLabel;
            }
            $sigMarker = trim((string) ($row['signature_marker'] ?? ''));
            if ($action === 'sign' && $sigMarker !== '') {
                $stepItem['signature_marker'] = $sigMarker;
            }
            $routeSteps[] = $stepItem;
        }

        $subjectType = match ((string) ($doc['applicant_type'] ?? '')) {
            'dosen'         => 'dosen',
            'unit_internal' => 'internal',
            default         => 'mahasiswa',
        };

        return [
            'id'               => (int) $doc['id'],
            'title'            => (string) $doc['title'],
            'document_type_id' => (int) $doc['document_type_id'],
            'subject_type'     => $subjectType,
            'applicant_id'     => $doc['applicant_user_id'] !== null ? (int) $doc['applicant_user_id'] : 0,
            'notes'            => (string) ($doc['notes'] ?? ''),
            'route_steps'      => $routeSteps,
        ];
    }

    /**
     * Resolusi akun dosen / penandatangan target (berdasarkan users.id atau lecturers.id).
     */
    public function resolveSignerUser(int $targetSignerId): array {
        $row = $this->one(
            "SELECT l.id AS lecturer_id, l.user_id, l.name, l.position, au.name AS unit_name
               FROM lecturers l
               JOIN users u ON u.id = l.user_id
               LEFT JOIN academic_units au ON au.id = l.academic_unit_id
              WHERE (l.id = ? OR l.user_id = ?) AND u.is_active = 1
              LIMIT 1",
            [$targetSignerId, $targetSignerId]
        );

        if ($row) {
            return [
                'user_id'    => (int) $row['user_id'],
                'role_label' => (string) ($row['position'] ?: 'Kajur'),
                'name'       => (string) $row['name'],
            ];
        }

        // Fallback default Kajur
        $fallback = $this->one(
            "SELECT l.id AS lecturer_id, l.user_id, l.name, l.position
               FROM lecturers l
               JOIN users u ON u.id = l.user_id
              WHERE u.is_active = 1 AND l.position LIKE '%Kajur%'
              LIMIT 1"
        );

        return [
            'user_id'    => (int) ($fallback['user_id'] ?? 4),
            'role_label' => (string) ($fallback['position'] ?? 'Kajur'),
            'name'       => (string) ($fallback['name'] ?? 'Ketua Jurusan'),
        ];
    }

    /**
     * Helper untuk pencarian mahasiswa berdasarkan NIM (batch submission).
     * Parameter cakupan unit bersifat opsional agar kompatibel mundur.
     *
     * @param int[]|null $unitIds
     */
    public function findStudentByNim(string $nim, ?array $unitIds = null): ?array {
        $trimmedNim = trim($nim);
        if ($trimmedNim === '') {
            return null;
        }

        $sql = "SELECT s.id AS student_id, s.user_id, s.name, s.nim, s.academic_unit_id
                  FROM students s
                  JOIN users u ON u.id = s.user_id
                 WHERE s.nim = ? AND u.is_active = 1";
        $params = [$trimmedNim];

        if ($unitIds !== null) {
            $cleanUnits = self::normalizeUnitIds($unitIds);
            if ($cleanUnits === []) {
                return null;
            }
            $sql .= " AND s.academic_unit_id IN (" . self::marks($cleanUnits) . ")";
            $params = array_merge($params, $cleanUnits);
        }

        $sql .= " LIMIT 1";
        return $this->one($sql, $params);
    }

    /**
     * Resolusi langkah persetujuan per mahasiswa untuk Pengajuan Massal berdasarkan unit akademik mahasiswa.
     *
     * Ketika $remapKaprodiByStudentUnit bernilai true (mis. Staff TU Jurusan mengelola banyak prodi dalam satu batch),
     * langkah Kaprodi dipetakan otomatis ke Kaprodi prodi masing-masing mahasiswa. Ketika false (Staff TU Program Studi),
     * pilihan pejabat Kaprodi eksplisit dari Staff TU dipertahankan tanpa ditimpa diam-diam.
     *
     * @param array<int, array<string, mixed>> $routeSteps
     * @param array<int, array<string, mixed>> $positions map position_id => position row (wajib menyertakan academic_unit_id)
     * @param array<string, mixed> $student
     * @return array<int, array<string, mixed>>
     */
    public function resolveRouteForStudent(
        array $routeSteps,
        array $positions,
        array $student,
        bool $remapKaprodiByStudentUnit = true
    ): array {
        $studentUnitId = (int) ($student['academic_unit_id'] ?? 0);
        $studentUnit = $studentUnitId > 0
            ? $this->one("SELECT id, type, parent_id FROM academic_units WHERE id = ? LIMIT 1", [$studentUnitId])
            : null;
        if ($studentUnit === null) {
            throw new \RuntimeException('unit akademik mahasiswa tidak ditemukan.');
        }

        $resolvedSteps = [];
        foreach ($routeSteps as $step) {
            $roleLabel = (string) ($step['role_label'] ?? '');
            $roleKey   = DocumentType::classifyStructuralRole($roleLabel);
            $targetUnitId = null;
            if ($roleKey === 'kaprodi' && $remapKaprodiByStudentUnit) {
                if (($studentUnit['type'] ?? '') !== 'prodi') {
                    throw new \RuntimeException('Prodi mahasiswa tidak tersedia untuk menentukan Kaprodi.');
                }
                $targetUnitId = $studentUnitId;
            } elseif ($roleKey === 'kajur') {
                $targetUnitId = ($studentUnit['type'] ?? '') === 'jurusan'
                    ? $studentUnitId
                    : (int) ($studentUnit['parent_id'] ?? 0);
            }

            $position = $positions[(int) ($step['position_id'] ?? 0)] ?? null;
            if ($targetUnitId !== null) {
                $matchingPositions = array_values(array_filter(
                    $positions,
                    static fn (array $candidate): bool =>
                        (int) ($candidate['academic_unit_id'] ?? 0) === $targetUnitId
                        && self::positionMatchesRole($roleLabel, (string) ($candidate['short_role'] ?? ''))
                ));
                if (count($matchingPositions) !== 1) {
                    throw new \RuntimeException('pejabat aktif ' . $roleLabel . ' tidak tersedia pada unit mahasiswa.');
                }
                $position = $matchingPositions[0];
            } elseif ($position === null && !empty($step['approver_user_id']) && !empty($step['position_id'])) {
                $position = [
                    'id'             => (int) $step['position_id'],
                    'holder_user_id' => (int) $step['approver_user_id'],
                    'holder_name'    => (string) ($step['holder_name'] ?? ''),
                    'short_role'     => $roleLabel !== '' ? $roleLabel : DocumentType::ROLE_DOSEN,
                ];
            }

            if ($position === null) {
                throw new \RuntimeException('pejabat alur tidak tersedia dalam cakupan unit Anda.');
            }

            $resolvedRoleLabel = $targetUnitId !== null
                ? (string) $position['short_role']
                : (strcasecmp($roleLabel, DocumentType::ROLE_DOSEN) === 0
                    ? DocumentType::ROLE_DOSEN
                    : ($roleLabel !== '' ? $roleLabel : (string) $position['short_role']));

            $actionType = (string) $step['action_type'];
            $rawMarker = isset($step['signature_marker']) ? strtolower(trim((string) $step['signature_marker'])) : '';
            $resolvedSteps[] = [
                'step_order'       => (int) $step['step_order'],
                'position_id'      => (int) $position['id'],
                'approver_user_id' => (int) $position['holder_user_id'],
                'holder_name'      => (string) ($position['holder_name'] ?? ($step['holder_name'] ?? '')),
                'role_type'        => (string) $step['role_type'],
                'role_label'       => $resolvedRoleLabel,
                'action_type'      => $actionType,
                'signature_marker' => ($actionType === 'sign' && $rawMarker !== '') ? $rawMarker : null,
            ];
        }

        return $resolvedSteps;
    }

    /**
     * @param array<int, mixed> $unitIds
     * @return int[]
     */
    private static function normalizeUnitIds(array $unitIds): array {
        return array_values(array_unique(array_filter(
            array_map('intval', $unitIds),
            static fn (int $id): bool => $id > 0
        )));
    }

    private static function positionMatchesRole(string $role, string $position): bool {
        $roleKey = DocumentType::classifyStructuralRole($role);
        if ($roleKey !== null) {
            return DocumentType::classifyStructuralRole($position) === $roleKey;
        }
        return strtolower(trim($role)) === strtolower(trim($position));
    }

    /**
     * Helper: Ambil approval steps untuk sekumpulan dokumen.
     * @param int[] $docIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function getApprovalStepsForDocs(array $docIds): array {
        if (empty($docIds)) {
            return [];
        }

        $in = self::marks($docIds);
        $rows = $this->rows(
            "SELECT das.*, l.name AS approver_name
               FROM document_approval_steps das
               LEFT JOIN lecturers l ON l.user_id = das.approver_user_id
              WHERE das.document_id IN ($in)
              ORDER BY das.document_id ASC, das.step_order ASC",
            $docIds
        );

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r['document_id']][] = $r;
        }

        return $grouped;
    }

    /**
     * Memastikan Tiket Permintaan Dosen ada dan berasal dari dosen dalam cakupan Jurusan Staff TU.
     *
     * @param int[] $jurusanUnitIds
     */
    public function isAuthorizedLecturerRequest(int $requestId, array $jurusanUnitIds): bool {
        if ($requestId <= 0) {
            return false;
        }

        $units = array_values(array_unique(array_filter(
            array_map('intval', $jurusanUnitIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($units === []) {
            return false;
        }

        $params = [$requestId];
        $reqPredicate = PermintaanDosen::buildTargetUnitScopePredicate($units, $params, 'pd', 'l', null);
        $row = $this->one(
            "SELECT pd.id
               FROM permintaan_dosen pd
               JOIN lecturers l ON l.user_id = pd.requester_id
              WHERE pd.id = ?
                AND {$reqPredicate}
              LIMIT 1",
            $params
        );

        return $row !== null;
    }

    /**
     * Memverifikasi bahwa prefilled_file_path terdaftar sebagai Lampiran Permintaan Dosen
     * milik tiket yang sah dalam cakupan Jurusan Staff TU, lalu mengembalikan path kanonik DB.
     *
     * @param int[] $jurusanUnitIds
     */
    public function findAuthorizedRequestAttachmentPath(
        int $requestId,
        string $requestedPath,
        array $jurusanUnitIds
    ): ?string {
        $normalizedRequested = ltrim(str_replace('\\', '/', trim($requestedPath)), '/');
        if ($normalizedRequested === '' || !$this->isAuthorizedLecturerRequest($requestId, $jurusanUnitIds)) {
            return null;
        }

        $rows = $this->rows(
            'SELECT file_path FROM lampiran_permintaan_dosen WHERE request_id = ?',
            [$requestId]
        );
        foreach ($rows as $row) {
            $storedPath = (string) ($row['file_path'] ?? '');
            $normalizedStored = ltrim(str_replace('\\', '/', trim($storedPath)), '/');
            if ($normalizedStored !== '' && hash_equals($normalizedStored, $normalizedRequested)) {
                return $storedPath;
            }
        }

        return null;
    }

    /**
     * Deteksi eksplisit pengajuan massal berdasarkan subject atau catatan batch (bukan em-dash judul).
     *
     * @param array<string, mixed> $doc
     */
    private function isMassSubmission(array $doc): bool {
        if (trim((string) ($doc['subject'] ?? '')) === 'Pengajuan Massal') {
            return true;
        }

        $notes = trim((string) ($doc['notes'] ?? ''));
        return str_starts_with($notes, 'Pengajuan massal oleh Staff TU');
    }

    private function safeTimestamp(?string $date): ?int {
        if ($date === null || trim($date) === '') {
            return null;
        }
        $ts = strtotime($date);
        return $ts === false ? null : $ts;
    }

    /**
     * Format tanggal ke bahasa Indonesia ('long_date' | 'short_date' | 'short_datetime') via format_indo_date().
     */
    private function formatIndoDate(?string $date, string $style = 'long_date'): ?string {
        $withTime   = $style === 'short_datetime';
        $shortMonth = $style === 'short_date' || $style === 'short_datetime';
        $formatted  = format_indo_date($date, $withTime, $shortMonth);
        return $formatted === '-' ? null : $formatted;
    }
}
