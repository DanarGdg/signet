<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

/**
 * StaffSubmission - kueri untuk halaman Ajukan Dokumen (Staff TU).
 * Berkas: app/Models/StaffSubmission.php
 *
 * Memakai skema v2 (signet_schema.sql): staff_assignments, positions, position_holders,
 * v_current_position_holders, templates, documents, document_versions, document_steps, notifications.
 *
 * ASUMSI: Core\Model menyediakan koneksi PDO di $this->db.
 * Jika proyek memakai nama lain (mis. Database::getInstance()), ubah HANYA method pdo() di bawah.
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
        return implode(',', array_fill(0, count($ids), '?'));
    }

    /**
     * Konteks Staff TU: penugasan aktif, unit, dan cakupan (jurusan + prodi di bawahnya).
     * @return array{staff_role:string, unit_id:int, unit_name:string, jurusan_id:int, unit_ids:int[]}|null
     */
    public function staffContext(int $userId): ?array {
        $a = $this->one(
            "SELECT sa.staff_role, au.id, au.type, au.parent_id, au.name
               FROM staff_assignments sa
               JOIN academic_units au ON au.id = sa.academic_unit_id
              WHERE sa.user_id = ? AND sa.is_active = 1
              ORDER BY sa.id ASC LIMIT 1",
            [$userId]
        );
        if ($a === null) {
            return null;
        }

        $jurusanId = $a['type'] === 'jurusan' ? (int) $a['id'] : (int) $a['parent_id'];
        $unitIds   = [$jurusanId];
        foreach ($this->rows("SELECT id FROM academic_units WHERE parent_id = ? AND is_active = 1", [$jurusanId]) as $r) {
            $unitIds[] = (int) $r['id'];
        }

        return [
            'staff_role' => (string) $a['staff_role'],
            'unit_id'    => (int) $a['id'],
            'unit_name'  => (string) $a['name'],
            'jurusan_id' => $jurusanId,
            'unit_ids'   => array_values(array_unique($unitIds)),
        ];
    }

    /** Jabatan yang boleh dipilih di alur, lengkap dengan pemegang saat ini. */
    public function positionsFor(array $unitIds): array {
        $rows = $this->rows(
            "SELECT p.id, pt.code, pt.name AS type_name, au.name AS unit_name,
                    h.user_id AS holder_user_id, u.name AS holder_name, h.is_acting
               FROM positions p
               JOIN position_types pt ON pt.id = p.position_type_id
               JOIN academic_units au ON au.id = p.academic_unit_id
               LEFT JOIN v_current_position_holders h ON h.position_id = p.id
               LEFT JOIN users u ON u.id = h.user_id
              WHERE p.academic_unit_id IN (" . self::marks($unitIds) . ")
              ORDER BY au.type DESC, pt.id ASC",
            $unitIds
        );

        $short = ['kaprodi' => 'Kaprodi', 'sekjur' => 'Sekretaris', 'kajur' => 'Kajur'];

        return array_map(static function (array $r) use ($short): array {
            $role   = $short[$r['code']] ?? $r['type_name'];
            $holder = $r['holder_name']
                ? $r['holder_name'] . ((int) $r['is_acting'] === 1 ? ' (Plt.)' : '')
                : null;

            return [
                'id'             => (int) $r['id'],
                'label'          => $role . ' ' . $r['unit_name'],
                'short_role'     => $role,
                'unit_name'      => $r['unit_name'],
                'holder_name'    => $holder,
                'holder_user_id' => $r['holder_user_id'] !== null ? (int) $r['holder_user_id'] : null,
                'marker'         => 'ttd_' . $r['code'],
            ];
        }, $rows);
    }

    public function internalTemplates(int $jurusanId): array {
        $rows = $this->rows(
            "SELECT id, name FROM templates
              WHERE scope = 'internal' AND academic_unit_id = ? AND is_active = 1
              ORDER BY name ASC",
            [$jurusanId]
        );

        return array_map(static fn(array $r): array => [
            'id'          => (int) $r['id'],
            'name'        => (string) $r['name'],
            'scope_label' => 'Internal',
        ], $rows);
    }

    /** ID versi terkini template internal milik jurusan ini, atau null bila tidak valid. */
    public function currentTemplateVersionId(int $templateId, int $jurusanId): ?int {
        $r = $this->one(
            "SELECT tv.id FROM templates t
               JOIN template_versions tv ON tv.template_id = t.id AND tv.is_current = 1
              WHERE t.id = ? AND t.scope = 'internal' AND t.is_active = 1 AND t.academic_unit_id = ?",
            [$templateId, $jurusanId]
        );
        return $r ? (int) $r['id'] : null;
    }

    /** Pencarian pemohon (mahasiswa/dosen) dalam cakupan jurusan Staff TU. */
    public function searchApplicants(string $type, array $unitIds, string $q = '', int $limit = 20): array {
        [$where, $params] = $this->applicantWhere($type, $unitIds);

        if ($q !== '') {
            $like     = '%' . addcslashes($q, '%_\\') . '%';
            $where   .= " AND (u.name LIKE ? OR u.identity_number LIKE ?)";
            $params[] = $like;
            $params[] = $like;
        }

        $rows = $this->rows(
            "SELECT u.id, u.name, u.identity_number, au.name AS unit_name
               FROM users u LEFT JOIN academic_units au ON au.id = u.academic_unit_id
              WHERE {$where} ORDER BY u.name ASC LIMIT " . (int) $limit,
            $params
        );

        return array_map([$this, 'applicantPayload'], $rows);
    }

    public function findApplicant(int $id, string $type, array $unitIds): ?array {
        if ($id <= 0 || !in_array($type, ['mahasiswa', 'dosen'], true)) {
            return null;
        }
        [$where, $params] = $this->applicantWhere($type, $unitIds);
        $row = $this->one(
            "SELECT u.id, u.name, u.identity_number, au.name AS unit_name
               FROM users u LEFT JOIN academic_units au ON au.id = u.academic_unit_id
              WHERE {$where} AND u.id = ? LIMIT 1",
            array_merge($params, [$id])
        );
        return $row ? $this->applicantPayload($row) : null;
    }

    /** @return array{0:string, 1:array} */
    private function applicantWhere(string $type, array $unitIds): array {
        $in = self::marks($unitIds);

        if ($type === 'dosen') {
            return [
                "u.role = 'dosen' AND u.is_active = 1 AND (u.academic_unit_id IN ($in)
                  OR u.id IN (SELECT user_id FROM lecturer_affiliations WHERE academic_unit_id IN ($in)))",
                array_merge($unitIds, $unitIds),
            ];
        }

        return ["u.role = 'mahasiswa' AND u.is_active = 1 AND u.academic_unit_id IN ($in)", $unitIds];
    }

    private function applicantPayload(array $r): array {
        return [
            'id'   => (int) $r['id'],
            'name' => (string) $r['name'],
            'meta' => $r['identity_number'] . ($r['unit_name'] ? ' · ' . $r['unit_name'] : ''),
        ];
    }

    /**
     * Simpan pengajuan Staff TU dalam satu transaksi.
     *
     * @param array $doc     kolom documents (title, template_version_id, academic_unit_id, submitter_id,
     *                       on_behalf_type, on_behalf_user_id, status)
     * @param array $steps   [['position_id'=>int,'action'=>'sign|approve','marker'=>?string], ...]
     * @param array $version ['file_path'=>string,'file_hash'=>?string,'note'=>?string]
     * @param array $notify  ['user_id'=>int,'type'=>string,'title'=>string]
     * @return array{id:int, code:string}|null
     */
    public function createDocument(array $doc, array $steps, array $version, array $notify): ?array {
        $pdo = $this->pdo();

        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                "INSERT INTO documents
                   (code, title, kind, template_version_id, academic_unit_id, submitter_id,
                    on_behalf_type, on_behalf_user_id, status, route_customized, submitted_at)
                 VALUES (?, ?, 'staff_submission', ?, ?, ?, ?, ?, ?, 0, NOW())"
            )->execute([
                'TMP-' . bin2hex(random_bytes(8)),
                $doc['title'],
                $doc['template_version_id'],
                $doc['academic_unit_id'],
                $doc['submitter_id'],
                $doc['on_behalf_type'],
                $doc['on_behalf_user_id'],
                $doc['status'],
            ]);
            $id   = (int) $pdo->lastInsertId();
            $code = sprintf('PGJ-%s-%05d', date('Y'), $id);
            $pdo->prepare("UPDATE documents SET code = ? WHERE id = ?")->execute([$code, $id]);

            $pdo->prepare(
                "INSERT INTO document_versions (document_id, version_no, version_type, file_path, file_hash, note, created_by)
                 VALUES (?, 1, 'original', ?, ?, ?, ?)"
            )->execute([$id, $version['file_path'], $version['file_hash'], $version['note'], $doc['submitter_id']]);

            $insStep = $pdo->prepare(
                "INSERT INTO document_steps (document_id, step_order, action, position_id, marker_key, status)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($steps as $i => $s) {
                $insStep->execute([
                    $id, $i + 1, $s['action'], $s['position_id'],
                    $s['action'] === 'sign' ? $s['marker'] : null,
                    $i === 0 ? 'active' : 'pending',
                ]);
            }

            $pdo->prepare(
                "INSERT INTO notifications (user_id, document_id, type, title, body) VALUES (?, ?, ?, ?, ?)"
            )->execute([
                $notify['user_id'], $id, $notify['type'], $notify['title'],
                mb_substr($code . ' · ' . $doc['title'], 0, 500),
            ]);

            $pdo->commit();
            return ['id' => $id, 'code' => $code];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[StaffSubmission::create] ' . $e->getMessage());
            return null;
        }
    }
}
