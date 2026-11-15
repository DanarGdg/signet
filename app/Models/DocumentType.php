<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentType extends Model {
    protected string $table = 'document_types';

    /**
     * Mengambil daftar seluruh jenis dokumen yang aktif
     * Jika $academicUnitId disediakan, memfilter sesuai prodi mahasiswa atau berlaku umum.
     */
    public function getActiveTypes(?int $academicUnitId = null): array {
        if ($academicUnitId !== null && $academicUnitId > 0) {
            $stmt = $this->db->prepare("
                SELECT * FROM {$this->table}
                WHERE is_active = 1
                  AND (academic_unit_id IS NULL OR academic_unit_id = :unit_id OR academic_unit_id = 1)
                ORDER BY name ASC
            ");
            $stmt->execute(['unit_id' => $academicUnitId]);
            return $stmt->fetchAll();
        }
        $stmt = $this->db->query("SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    /**
     * Mengambil jenis dokumen berdasarkan ID beserta detail rute approval-nya
     */
    public function getTypeWithRoute(int $id): ?array {
        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            WHERE dt.id = :id
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $res = $stmt->fetch();
        if (!$res) {
            return null;
        }

        $res['id'] = (int) $res['id'];
        $res['is_active'] = (int) ($res['is_active'] ?? 1);
        $res['category_badge'] = DocumentTemplate::resolveCategoryBadge((string)$res['name'], (string)$res['category']);
        $res['flow_type'] = ($res['category'] === 'langsung_dosen' || $res['category'] === 'tanda_tangan_mandiri') ? 'direct_lecturer' : 'steps';

        // Ambil info pemeriksa dari approval_routes
        $stmtRoute = $this->db->prepare("
            SELECT * FROM approval_routes 
            WHERE document_type_id = :dt_id AND role_type = 'staff_tu'
            ORDER BY step_order ASC LIMIT 1
        ");
        $stmtRoute->execute(['dt_id' => $id]);
        $tuRoute = $stmtRoute->fetch();
        $res['examiner'] = ($res['flow_type'] === 'direct_lecturer') ? '-' : ($tuRoute['role_label'] ?? 'Admin Prodi');

        return $res;
    }

    /**
     * Mengambil daftar dosen/penandatangan yang tersedia per unit akademik
     * untuk tampilan dropdown "Dosen Tujuan" (jalur langsung_dosen / lainnya).
     * Alias l.user_id AS id agar dropdown mengarahkan ke users.id untuk tahapan approval.
     */
    public function getSignersByUnit(int $academicUnitId): array {
        $sql = "
            SELECT l.user_id AS id, l.id AS lecturer_id, l.user_id, l.name, l.nip AS nim_nip, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen'
              AND (l.academic_unit_id = :unit_id OR l.academic_unit_id = 1)
              AND u.is_active = 1
            ORDER BY l.name ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['unit_id' => $academicUnitId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil semua dosen/penandatangan lintas unit (fallback untuk "Lainnya")
     */
    public function getAllSigners(): array {
        $sql = "
            SELECT l.user_id AS id, l.id AS lecturer_id, l.user_id, l.name, l.nip AS nim_nip, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen'
              AND u.is_active = 1
            ORDER BY l.name ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil staff TU yang bertugas di unit akademik tertentu
     */
    public function getStaffByUnit(int $academicUnitId): ?array {
        $sql = "
            SELECT st.id, st.user_id, st.name, st.nip AS nim_nip, au.name AS unit_name
            FROM staff st
            JOIN users u ON u.id = st.user_id
            LEFT JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu'
              AND (st.academic_unit_id = :unit_id OR st.academic_unit_id = 2 OR st.academic_unit_id = 1)
              AND u.is_active = 1
            ORDER BY (st.academic_unit_id = :exact_unit) DESC
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['unit_id' => $academicUnitId, 'exact_unit' => $academicUnitId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Mengambil daftar master jenis dokumen untuk Staff TU dari database permanen MySQL.
     */
    public function getStaffDocumentTypes(?string $search = null, ?string $category = null, ?string $status = null): array {
        $sql = "
            SELECT dt.*,
                   au.name AS unit_name,
                   tmpl.id AS template_id,
                   tmpl.file_path AS template_file_path,
                   tmpl.version AS template_version_num,
                   tmpl.updated_at AS template_updated_at,
                   dtv.version_string AS template_version_string
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            LEFT JOIN document_templates tmpl ON tmpl.document_type_id = dt.id AND tmpl.is_active = 1
            LEFT JOIN document_template_versions dtv ON dtv.template_id = tmpl.id AND dtv.is_active = 1
            WHERE 1=1
        ";

        $params = [];
        if (!empty($search)) {
            $sql .= " AND (dt.name LIKE :search_name OR dt.code LIKE :search_code OR dt.description LIKE :search_desc)";
            $params['search_name'] = "%{$search}%";
            $params['search_code'] = "%{$search}%";
            $params['search_desc'] = "%{$search}%";
        }

        $sql .= " ORDER BY dt.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Ambil seluruh approval_routes yang relevan sekaligus
        $routesStmt = $this->db->query("SELECT * FROM approval_routes ORDER BY document_type_id ASC, step_order ASC");
        $allRoutes = $routesStmt->fetchAll();
        $routesByDocType = [];
        foreach ($allRoutes as $r) {
            $routesByDocType[(int)$r['document_type_id']][] = $r;
        }

        $items = [];
        foreach ($rows as $row) {
            $docId = (int) $row['id'];
            $name = (string) $row['name'];
            $catBadge = DocumentTemplate::resolveCategoryBadge($name, (string)$row['category']);

            if (!empty($category) && $category !== 'semua' && $category !== 'Semua') {
                if (strtolower($catBadge) !== strtolower($category)) {
                    continue;
                }
            }

            $isActive = (int) ($row['is_active'] ?? 1);
            $st = strtolower((string) $status);
            if ($st === 'active' || $st === 'aktif') {
                if ($isActive !== 1) continue;
            } elseif ($st === 'inactive' || $st === 'nonaktif') {
                if ($isActive !== 0) continue;
            }

            // Alur persetujuan
            $isDirect = ($row['category'] === 'langsung_dosen' || $row['category'] === 'tanda_tangan_mandiri');
            $flowType = $isDirect ? 'direct_lecturer' : 'steps';
            $routes = $routesByDocType[$docId] ?? [];

            $examiner = '-';
            $flowSteps = [];
            $signaturesCount = 0;
            $accCount = 0;

            if ($isDirect) {
                $examiner = '-';
                $flowSteps = [];
                $flowSubtext = '';
                $signaturesCount = 1;
            } elseif (!empty($routes)) {
                foreach ($routes as $route) {
                    $rType = $route['role_type'] ?? '';
                    $rAction = $route['action_type'] ?? '';
                    $rLabel = $route['role_label'] ?? 'Pejabat';

                    if ($rType === 'staff_tu') {
                        $examiner = $rLabel ?: 'Admin Prodi';
                        $flowSteps[] = ['label' => 'Periksa', 'type' => 'periksa'];
                    } elseif ($rAction === 'sign') {
                        $signaturesCount++;
                        $flowSteps[] = ['label' => $rLabel, 'type' => 'ttd'];
                    } else {
                        $accCount++;
                        $flowSteps[] = ['label' => $rLabel, 'type' => 'acc'];
                    }
                }

                if ($signaturesCount > 0 && $accCount > 0) {
                    $flowSubtext = $signaturesCount . ' tanda tangan • ' . $accCount . ' ACC';
                } elseif ($signaturesCount > 1) {
                    $flowSubtext = $signaturesCount . ' tanda tangan';
                } elseif ($signaturesCount === 1) {
                    $flowSubtext = '1 tanda tangan';
                } else {
                    $flowSubtext = '';
                }
            } else {
                $examiner = 'Admin Prodi';
                $flowSteps = [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kaprodi', 'type' => 'acc'],
                    ['label' => 'Kajur', 'type' => 'ttd'],
                ];
                $flowSubtext = '1 tanda tangan • 1 ACC';
                $signaturesCount = 1;
            }

            // Template info
            $templateVer = $row['template_version_string'] ?: (!empty($row['template_version_num']) ? 'v' . $row['template_version_num'] . '.0' : 'v2.1');
            $templateDate = DocumentTemplateVersion::formatIndonesianDate($row['template_updated_at'] ?? $row['created_at']);

            $items[] = [
                'id'               => $docId,
                'name'             => $name,
                'code'             => $row['code'],
                'category'         => $row['category'],
                'category_badge'   => $catBadge,
                'description'      => $row['description'] ?? '',
                'examiner'         => $examiner,
                'flow_type'        => $flowType,
                'flow_steps'       => $flowSteps,
                'flow_subtext'     => $flowSubtext,
                'signatures_count' => $signaturesCount,
                'template_version' => $templateVer,
                'template_date'    => $templateDate,
                'is_active'        => $isActive,
            ];
        }

        return $items;
    }

    /**
     * Menghitung total data jenis dokumen untuk pill status tabs.
     */
    public function getStaffCounts(?string $search = null, ?string $category = null): array {
        $all = $this->getStaffDocumentTypes($search, $category, 'all');
        $total = count($all);
        $active = 0;
        $inactive = 0;
        foreach ($all as $item) {
            if ((int) $item['is_active'] === 1) {
                $active++;
            } else {
                $inactive++;
            }
        }
        return [
            'total'    => $total,
            'active'   => $active,
            'inactive' => $inactive,
        ];
    }

    /**
     * Membuat jenis dokumen baru secara permanen di basis data.
     */
    public function createType(array $data): int {
        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $flowDest = trim((string) ($data['flow_destination'] ?? 'tu'));
        $examiner = trim((string) ($data['examiner'] ?? 'Admin Prodi'));
        $academicUnitId = isset($data['academic_unit_id']) ? (int) $data['academic_unit_id'] : 1;

        // Tentukan kategori DB enum
        $categoryEnum = ($flowDest === 'direct_lecturer') ? 'langsung_dosen' : 'pejabat';
        $requiresLetterNumber = ($categoryEnum === 'pejabat') ? 1 : 0;

        // Buat kode alfanumerik unik jika tidak disediakan
        $code = trim((string) ($data['code'] ?? ''));
        if (empty($code)) {
            $prefix = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $name));
            $prefix = substr($prefix, 0, 8) ?: 'DOC';
            $code = $prefix . '-' . rand(100, 999);
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO {$this->table} (
                    name, code, category, academic_unit_id, requires_letter_number,
                    description, is_active, created_at, updated_at
                ) VALUES (
                    :name, :code, :category, :academic_unit_id, :requires_letter_number,
                    :description, 1, NOW(), NOW()
                )
            ");
            $stmt->execute([
                'name'                   => $name,
                'code'                   => $code,
                'category'               => $categoryEnum,
                'academic_unit_id'       => $academicUnitId,
                'requires_letter_number' => $requiresLetterNumber,
                'description'            => $description,
            ]);

            $newId = (int) $this->db->lastInsertId();

            // Jika alur pejabat / antrean TU, pasang approval_routes standar
            if ($categoryEnum === 'pejabat') {
                $routeStmt = $this->db->prepare("
                    INSERT INTO approval_routes (
                        document_type_id, step_order, role_type, role_label, action_type, assigned_user_id
                    ) VALUES (?, ?, ?, ?, ?, ?)
                ");
                $routeStmt->execute([$newId, 1, 'staff_tu', $examiner ?: 'Admin Prodi', 'verify', null]);
                $routeStmt->execute([$newId, 2, 'verifikator', 'Kaprodi', 'verify', 3]);
                $routeStmt->execute([$newId, 3, 'penandatangan', 'Kajur', 'sign', 4]);
            }

            $this->db->commit();
            return $newId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Memperbarui informasi jenis dokumen di basis data.
     */
    public function updateType(int $id, array $data): bool {
        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $flowDest = trim((string) ($data['flow_destination'] ?? 'tu'));
        $examiner = trim((string) ($data['examiner'] ?? 'Admin Prodi'));

        $categoryEnum = ($flowDest === 'direct_lecturer') ? 'langsung_dosen' : 'pejabat';
        $requiresLetterNumber = ($categoryEnum === 'pejabat') ? 1 : 0;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                UPDATE {$this->table}
                SET name = :name,
                    category = :category,
                    requires_letter_number = :requires_letter_number,
                    description = :description,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                'name'                   => $name,
                'category'               => $categoryEnum,
                'requires_letter_number' => $requiresLetterNumber,
                'description'            => $description,
                'id'                     => $id,
            ]);

            // Sesuaikan approval_routes
            if ($categoryEnum === 'pejabat') {
                // Periksa apakah sudah ada route
                $chk = $this->db->prepare("SELECT COUNT(*) FROM approval_routes WHERE document_type_id = :dt_id");
                $chk->execute(['dt_id' => $id]);
                if ((int)$chk->fetchColumn() === 0) {
                    $ins = $this->db->prepare("
                        INSERT INTO approval_routes (document_type_id, step_order, role_type, role_label, action_type, assigned_user_id)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $ins->execute([$id, 1, 'staff_tu', $examiner ?: 'Admin Prodi', 'verify', null]);
                    $ins->execute([$id, 2, 'verifikator', 'Kaprodi', 'verify', 3]);
                    $ins->execute([$id, 3, 'penandatangan', 'Kajur', 'sign', 4]);
                } else {
                    $updRoute = $this->db->prepare("
                        UPDATE approval_routes 
                        SET role_label = :examiner 
                        WHERE document_type_id = :dt_id AND role_type = 'staff_tu'
                    ");
                    $updRoute->execute(['examiner' => $examiner, 'dt_id' => $id]);
                }
            } else {
                // Hapus route jika beralih ke langsung_dosen
                $delRoute = $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :dt_id");
                $delRoute->execute(['dt_id' => $id]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Membalik status aktif/nonaktif jenis dokumen.
     */
    public function toggleStatus(int $id): bool {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} 
            SET is_active = NOT is_active, 
                updated_at = NOW() 
            WHERE id = :id
        ");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Memeriksa apakah jenis dokumen telah digunakan pada transaksi dokumen.
     */
    public function hasTransactions(int $id): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM documents WHERE document_type_id = :id");
        $stmt->execute(['id' => $id]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    /**
     * Menghapus jenis dokumen dengan pencegahan hapus (integrity guard)
     * jika jenis dokumen sedang digunakan di tabel documents.
     */
    public function deleteType(int $id): bool {
        if ($this->hasTransactions($id)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $delRoutes = $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :id");
            $delRoutes->execute(['id' => $id]);

            $delType = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
            $delType->execute(['id' => $id]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
