<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

/**
 * StaffSubmission - kueri untuk halaman Ajukan Dokumen (Staff TU).
 * Berkas: app/Models/StaffSubmission.php
 *
 * Mengikuti database/schema.sql + database/seeds.sql:
 *   staff, academic_units, document_types, document_templates,
 *   documents, document_versions, verification_steps, notifications.
 *
 * Catatan "atas nama":
 *   documents.on_behalf_type = student | lecturer | internal
 *   documents.student_id           -> students.id (atas nama mahasiswa)
 *   documents.on_behalf_lecturer_id -> lecturers.id (atas nama dosen)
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
     * Konteks Staff TU: data staff, unit, dan cakupan (jurusan + prodi di bawahnya).
     *
     * @return array{staff_id:int, name:string, nip:string, service_category:?string,
     *               unit_id:int, unit_name:string, unit_type:string,
     *               jurusan_id:int, unit_ids:int[]}|null
     */
    public function staffContext(int $userId): ?array {
        $a = $this->one(
            "SELECT st.id AS staff_id, st.name, st.nip, st.service_category,
                    au.id AS unit_id, au.name AS unit_name, au.type AS unit_type, au.parent_id
               FROM staff st
               JOIN academic_units au ON au.id = st.academic_unit_id
              WHERE st.user_id = ?
              LIMIT 1",
            [$userId]
        );
        if ($a === null) {
            return null;
        }

        $jurusanId = $a['unit_type'] === 'jurusan' ? (int) $a['unit_id'] : (int) $a['parent_id'];
        $unitIds   = [$jurusanId];
        foreach ($this->rows("SELECT id FROM academic_units WHERE parent_id = ?", [$jurusanId]) as $r) {
            $unitIds[] = (int) $r['id'];
        }

        return [
            'staff_id'         => (int) $a['staff_id'],
            'name'             => (string) $a['name'],
            'nip'              => (string) $a['nip'],
            'service_category' => $a['service_category'] !== null ? (string) $a['service_category'] : null,
            'unit_id'          => (int) $a['unit_id'],
            'unit_name'        => (string) $a['unit_name'],
            'unit_type'        => (string) $a['unit_type'],
            'jurusan_id'       => $jurusanId,
            'unit_ids'         => array_values(array_unique($unitIds)),
        ];
    }

    /** Jenis dokumen aktif dalam cakupan unit Staff TU. */
    public function documentTypes(array $unitIds): array {
        $units = $unitIds ?: [0];
        $rows  = $this->rows(
            "SELECT id, name, code, category
               FROM document_types
              WHERE is_active = 1 AND academic_unit_id IN (" . self::marks($units) . ")
              ORDER BY name ASC",
            $units
        );

        return array_map(static fn(array $r): array => [
            'id'       => (int) $r['id'],
            'name'     => (string) $r['name'],
            'code'     => (string) $r['code'],
            'category' => (string) $r['category'],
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
                AND academic_unit_id IN (" . self::marks($units) . ")
              ORDER BY name ASC",
            array_merge([$documentTypeId], $units)
        );

        return array_map(static fn(array $r): array => [
            'id'               => (int) $r['id'],
            'name'             => (string) $r['name'],
            'document_type_id' => (int) $r['document_type_id'],
            'version'          => (int) $r['version'],
        ], $rows);
    }

    /**
     * Pejabat (dosen) yang boleh dipilih pada alur, dalam cakupan unit.
     * id yang dikembalikan adalah lecturers.id (sesuai verification_steps.verifier_id).
     */
    public function positionsFor(array $unitIds): array {
        $units = $unitIds ?: [0];
        $rows  = $this->rows(
            "SELECT l.id, l.user_id, l.name, l.position, au.name AS unit_name, u.role
               FROM lecturers l
               JOIN users u ON u.id = l.user_id
               JOIN academic_units au ON au.id = l.academic_unit_id
              WHERE u.is_active = 1 AND u.role IN ('verifikator', 'penandatangan')
                AND l.academic_unit_id IN (" . self::marks($units) . ")
              ORDER BY au.type DESC, l.name ASC",
            $units
        );

        return array_map(static function (array $r): array {
            $position = trim((string) ($r['position'] ?? ''));
            if ($position === '') {
                $position = $r['role'] === 'verifikator' ? 'Verifikator' : 'Penandatangan';
            }

            return [
                'id'             => (int) $r['id'],
                'label'          => $position . ' ' . $r['unit_name'],
                'short_role'     => $position,
                'unit_name'      => (string) $r['unit_name'],
                'holder_name'    => (string) $r['name'],
                'holder_user_id' => (int) $r['user_id'],
                'action_hint'    => $r['role'] === 'verifikator' ? 'verify' : 'sign',
                'marker'         => 'ttd_' . preg_replace('/[^a-z0-9]+/', '_', strtolower($position)),
            ];
        }, $rows);
    }

    /**
     * Alur default dari approval_routes untuk jenis dokumen tertentu.
     * Langkah staff_tu dilewati; verifier_id diambil dari lecturers.id.
     */
    public function defaultStepsFor(int $documentTypeId): array {
        if ($documentTypeId <= 0) {
            return [];
        }

        $rows = $this->rows(
            "SELECT ar.step_order, ar.role_type, ar.role_label, ar.action_type,
                    ar.assigned_lecturer_id,
                    l.name AS lecturer_name, l.position AS lecturer_position,
                    au.name AS lecturer_unit, u.role AS lecturer_role
               FROM approval_routes ar
               LEFT JOIN lecturers l ON l.id = ar.assigned_lecturer_id
               LEFT JOIN users u ON u.id = l.user_id
               LEFT JOIN academic_units au ON au.id = l.academic_unit_id
              WHERE ar.document_type_id = ? AND ar.role_type <> 'staff_tu'
              ORDER BY ar.step_order ASC",
            [$documentTypeId]
        );

        $steps = [];
        foreach ($rows as $r) {
            $verifierId = $r['assigned_lecturer_id'] !== null ? (int) $r['assigned_lecturer_id'] : 0;

            if ($verifierId <= 0) {
                // Fallback: ambil dosen aktif pertama dengan role sesuai role_type.
                $fallback = $this->one(
                    "SELECT l.id, l.name, l.position, au.name AS unit_name, u.role
                       FROM lecturers l
                       JOIN users u ON u.id = l.user_id
                       LEFT JOIN academic_units au ON au.id = l.academic_unit_id
                      WHERE u.is_active = 1 AND u.role = ?
                      ORDER BY l.id ASC LIMIT 1",
                    [(string) $r['role_type']]
                );
                if ($fallback === null) {
                    continue;
                }
                $verifierId = (int) $fallback['id'];
                $r['lecturer_name']     = $fallback['name'];
                $r['lecturer_position'] = $fallback['position'];
                $r['lecturer_unit']     = $fallback['unit_name'];
            }

            $label = trim((string) ($r['role_label'] ?? ''));
            if ($label === '') {
                $label = trim((string) ($r['lecturer_position'] ?? '')) ?: 'Verifikator';
            }

            $steps[] = [
                'position_id'    => $verifierId,
                'verifier_id'    => $verifierId,
                'label'          => $label . (($r['lecturer_unit'] ?? '') !== '' ? ' ' . $r['lecturer_unit'] : ''),
                'short_role'     => $label,
                'unit_name'      => (string) ($r['lecturer_unit'] ?? ''),
                'holder_name'    => (string) ($r['lecturer_name'] ?? ''),
                'holder_user_id' => null,
                'action'         => $r['action_type'] === 'sign' ? 'sign' : 'approve',
                'action_type'    => $r['action_type'] === 'sign' ? 'sign' : 'verify',
                'role_label'     => $label,
                'marker'         => 'ttd_' . preg_replace('/[^a-z0-9]+/', '_', strtolower($label)),
            ];
        }

        return $steps;
    }

    /**
     * Pencarian pemohon dalam cakupan jurusan Staff TU.
     * @param string $type mahasiswa|dosen|internal
     */
    public function searchApplicants(string $type, array $unitIds, string $q = '', int $limit = 20): array {
        if ($type === 'internal') {
            return [];
        }

        [$sql, $params] = $this->applicantQuery($type, $unitIds);

        if ($q !== '') {
            $like      = '%' . addcslashes($q, '%_\\') . '%';
            $sql      .= " AND (t.name LIKE ? OR t.identity LIKE ?)";
            $params[]  = $like;
            $params[]  = $like;
        }

        $sql .= " ORDER BY t.name ASC LIMIT " . max(1, min(100, $limit));
        $rows = $this->rows($sql, $params);

        return array_map(static fn(array $r): array => [
            'id'   => (int) $r['id'],
            'name' => (string) $r['name'],
            'meta' => (string) $r['identity'] . (($r['unit_name'] ?? '') !== '' ? ' — ' . $r['unit_name'] : ''),
            'type' => $type,
        ], $rows);
    }

    public function findApplicant(int $id, string $type, array $unitIds): ?array {
        if ($id <= 0 || !in_array($type, ['mahasiswa', 'dosen'], true)) {
            return null;
        }

        [$sql, $params] = $this->applicantQuery($type, $unitIds);
        $sql   .= " AND t.id = ? LIMIT 1";
        $params[] = $id;

        $row = $this->one($sql, $params);
        if ($row === null) {
            return null;
        }

        return [
            'id'   => (int) $row['id'],
            'name' => (string) $row['name'],
            'meta' => (string) $row['identity'] . (($row['unit_name'] ?? '') !== '' ? ' — ' . $row['unit_name'] : ''),
            'type' => $type,
        ];
    }

    /** @return array{0:string, 1:array} */
    private function applicantQuery(string $type, array $unitIds): array {
        $units = $unitIds ?: [0];
        $in    = self::marks($units);

        if ($type === 'dosen') {
            return [
                "SELECT t.id, t.name, t.identity, au.name AS unit_name
                   FROM (
                        SELECT l.id, l.name, l.nip AS identity, l.academic_unit_id
                          FROM lecturers l
                          JOIN users u ON u.id = l.user_id
                         WHERE u.is_active = 1
                   ) t
                   JOIN academic_units au ON au.id = t.academic_unit_id
                  WHERE t.academic_unit_id IN ($in)",
                $units,
            ];
        }

        return [
            "SELECT t.id, t.name, t.identity, au.name AS unit_name
               FROM (
                    SELECT s.id, s.name, s.nim AS identity, s.academic_unit_id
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
     * Simpan pengajuan Staff TU dalam satu transaksi.
     *
     * @param array $doc     title, subject, document_type_id, student_id, staff_id,
     *                       signer_id, on_behalf_type, on_behalf_lecturer_id,
     *                       route_type, status, current_step, notes, submitter_user_id
     * @param array $steps   [['verifier_id'=>int,'role_label'=>string,'action_type'=>'verify|sign'], ...]
     * @param array $version ['file_path'=>string,'file_size'=>int,'note'=>?string]
     * @return array{id:int, code:string}|null
     */
    public function createDocument(array $doc, array $steps, array $version): ?array {
        $pdo = $this->pdo();

        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                "INSERT INTO documents
                   (submission_code, title, subject, document_type_id, student_id, staff_id,
                    signer_id, on_behalf_type, on_behalf_lecturer_id, route_type,
                    status, current_step, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                'TMP-' . bin2hex(random_bytes(8)),
                $doc['title'],
                $doc['subject'] ?? null,
                $doc['document_type_id'],
                $doc['student_id'] ?? null,
                $doc['staff_id'] ?? null,
                $doc['signer_id'] ?? null,
                $doc['on_behalf_type'],
                $doc['on_behalf_lecturer_id'] ?? null,
                $doc['route_type'],
                $doc['status'],
                $doc['current_step'],
                $doc['notes'] ?? null,
            ]);

            $id   = (int) $pdo->lastInsertId();
            $code = sprintf('PGJ-%s-%04d', date('Y'), $id);
            $pdo->prepare("UPDATE documents SET submission_code = ? WHERE id = ?")->execute([$code, $id]);

            $pdo->prepare(
                "INSERT INTO document_versions
                   (document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final)
                 VALUES (?, 1, ?, ?, ?, ?, 0)"
            )->execute([
                $id,
                $version['file_path'],
                $version['file_size'],
                $doc['submitter_user_id'],
                $version['note'] ?? 'Pengajuan Staff TU',
            ]);

            $insStep = $pdo->prepare(
                "INSERT INTO verification_steps
                   (document_id, step_order, verifier_id, role_label, action_type, status)
                 VALUES (?, ?, ?, ?, ?, 'pending')"
            );
            foreach (array_values($steps) as $i => $s) {
                $insStep->execute([
                    $id,
                    $i + 1,
                    $s['verifier_id'],
                    $s['role_label'],
                    $s['action_type'],
                ]);
            }

            // Notifikasi ke verifikator pertama (bila ada).
            $firstUserId = null;
            if (!empty($steps)) {
                $firstUserId = $this->one(
                    "SELECT user_id FROM lecturers WHERE id = ? LIMIT 1",
                    [(int) $steps[0]['verifier_id']]
                )['user_id'] ?? null;
            }
            $notifyUserId = $firstUserId !== null ? (int) $firstUserId : (int) $doc['submitter_user_id'];

            $pdo->prepare(
                "INSERT INTO notifications (user_id, document_id, title, message, is_read)
                 VALUES (?, ?, ?, ?, 0)"
            )->execute([
                $notifyUserId,
                $id,
                'Pengajuan dokumen baru',
                mb_substr($code . ' — ' . $doc['title'], 0, 500),
            ]);

            $pdo->commit();
            return ['id' => $id, 'code' => $code];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[StaffSubmission::createDocument] ' . $e->getMessage());
            return null;
        }
    }
}
