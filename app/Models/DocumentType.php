<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class DocumentType extends Model {
    protected string $table = 'document_types';

    private const REVIEW_SCOPES = ['prodi', 'jurusan', 'keuangan', 'none', 'dosen'];

    public static function signatureMarkerForRole(string $role): string {
        $normalizedRole = strtolower($role);
        if (str_contains($normalizedRole, 'kajur') || str_contains($normalizedRole, 'ketua jurusan')) {
            return '{{ttd_kajur}}';
        }
        if (str_contains($normalizedRole, 'kaprodi') || str_contains($normalizedRole, 'ketua prodi') || str_contains($normalizedRole, 'ketua program studi')) {
            return '{{ttd_kaprodi}}';
        }

        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', trim($role)));
        return '{{ttd_' . trim($slug, '_') . '}}';
    }

    /**
     * Mengambil daftar seluruh jenis dokumen yang aktif.
     * Bila unit diberikan, gunakan aturan visibilitas mahasiswa (Prodi + Jurusan induk).
     */
    public function getActiveTypes(?int $academicUnitId = null): array {
        if ($academicUnitId !== null && $academicUnitId > 0) {
            return $this->getActiveTypesForStudent($academicUnitId);
        }
        $stmt = $this->db->query("SELECT * FROM {$this->table} WHERE is_active = 1 AND code <> 'SYS-LAINNYA-DOSEN' ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    /**
     * Jenis dokumen yang boleh diajukan oleh mahasiswa pada Prodi tertentu.
     *
     * Aturan:
     * - tipe milik Prodi  : hanya terlihat oleh Prodi tersebut
     * - tipe milik Jurusan: terlihat oleh seluruh Prodi anak, termasuk jika pemeriksaan awalnya di Prodi
     * - tipe global (NULL): terlihat oleh semua
     */
    public function getActiveTypesForStudent(int $prodiId): array {
        $visibility = $this->studentVisibilitySql($prodiId);

        $stmt = $this->db->prepare($visibility['sql'] . " ORDER BY dt.name ASC");
        $stmt->execute($visibility['params']);
        return array_map([$this, 'decodeTemplateRules'], $stmt->fetchAll());
    }

    /**
     * Mengambil satu jenis dokumen aktif yang boleh diajukan mahasiswa Prodi tersebut.
     * Mengembalikan null untuk tipe nonaktif, tipe unit lain, atau tipe lintas Jurusan.
     */
    public function findActiveTypeForStudent(int $typeId, int $prodiId): ?array {
        if ($typeId <= 0 || $prodiId <= 0) {
            return null;
        }

        $visibility = $this->studentVisibilitySql($prodiId);
        $sql = $visibility['sql'] . " AND dt.id = :type_id LIMIT 1";
        $params = $visibility['params'];
        $params['type_id'] = $typeId;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->decodeTemplateRules($row) : null;
    }

    /**
     * Jenis sistem tersembunyi untuk pengajuan "Lainnya" langsung ke dosen.
     */
    public function findActiveFallbackDosenType(): ?array {
        $stmt = $this->db->prepare("
            SELECT dt.*, au.name AS academic_unit_name, au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.code = 'SYS-LAINNYA-DOSEN'
              AND dt.is_active = 1
              AND dt.review_scope = 'dosen'
            LIMIT 1
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Resolve the document type used to persist self-sign submissions.
     * Older installations may not have a dedicated self-sign type, so use the
     * existing system-only direct-to-lecturer type as a valid foreign-key target.
     */
    public function findActiveSelfSignDocumentTypeId(): ?int {
        $stmt = $this->db->query("
            SELECT id
            FROM {$this->table}
            WHERE category = 'tanda_tangan_mandiri' AND is_active = 1
            ORDER BY id ASC
            LIMIT 1
        ");
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $fallback = $this->findActiveFallbackDosenType();
        return $fallback ? (int) $fallback['id'] : null;
    }

    /**
     * Predikat SQL visibilitas jenis dokumen untuk mahasiswa.
     *
     * @return array{sql: string, params: array<string, int>}
     */
    private function studentVisibilitySql(int $prodiId): array {
        $parentId = $this->resolveParentJurusanId($prodiId);

        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.is_active = 1
              AND dt.code <> 'SYS-LAINNYA-DOSEN'
              AND (
                  dt.academic_unit_id IS NULL
                  OR dt.academic_unit_id = :prodi_id
        ";
        $params = ['prodi_id' => $prodiId];

        if ($parentId !== null) {
            $sql .= " OR (au.type = 'jurusan' AND dt.academic_unit_id = :parent_jurusan_id)";
            $params['parent_jurusan_id'] = $parentId;
        }

        $sql .= ")";
        return ['sql' => $sql, 'params' => $params];
    }

    private function resolveParentJurusanId(int $prodiId): ?int {
        if ($prodiId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT parent_id
            FROM academic_units
            WHERE id = :id AND type = 'prodi'
            LIMIT 1
        ");
        $stmt->execute(['id' => $prodiId]);
        $parentId = $stmt->fetchColumn();

        return ($parentId !== false && $parentId !== null) ? (int) $parentId : null;
    }

    /**
     * Mengambil jenis dokumen berdasarkan ID beserta detail rute approval-nya.
     * Jika $managedUnitIds diberikan, tipe di luar unit tersebut dianggap tidak ada.
     */
    public function getTypeWithRoute(int $id, ?array $managedUnitIds = null): ?array {
        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            WHERE dt.id = :id
        ";
        $params = ['id' => $id];
        $sql .= $this->managedUnitFilter($managedUnitIds, $params);
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch();
        if (!$res) {
            return null;
        }

        $res['id'] = (int) $res['id'];
        $res['is_active'] = (int) ($res['is_active'] ?? 1);
        $res['academic_unit_id'] = isset($res['academic_unit_id']) ? (int) $res['academic_unit_id'] : null;
        $res['review_scope'] = (string) ($res['review_scope'] ?? 'prodi');
        $res['category_badge'] = DocumentTemplate::resolveCategoryBadge((string) $res['name'], (string) $res['category']);
        $res['flow_type'] = $this->isDirectFlow($res) ? 'direct_lecturer' : 'steps';
        $res['examiner'] = match ($res['review_scope']) {
            'dosen', 'none' => '-',
            'jurusan' => 'Admin Jurusan',
            'keuangan' => 'Admin Keuangan',
            default => 'Admin Prodi',
        };
        $res = $this->decodeTemplateRules($res);
        $routeStmt = $this->db->prepare("
            SELECT step_order, role_type, role_label, action_type
            FROM approval_routes
            WHERE document_type_id = :id
            ORDER BY step_order ASC
        ");
        $routeStmt->execute(['id' => $id]);
        $res['approval_routes'] = $routeStmt->fetchAll(PDO::FETCH_ASSOC);

        return $res;
    }

    /**
     * Mengambil daftar penanda dari versi template yang sedang aktif.
     *
     * @return string[]
     */
    public function getActiveTemplateMarkers(int $documentTypeId): array {
        $stmt = $this->db->prepare("
            SELECT dt.system_placeholders AS type_placeholders,
                   dtv.system_placeholders AS version_placeholders
            FROM {$this->table} dt
            LEFT JOIN document_templates tmpl
              ON tmpl.document_type_id = dt.id AND tmpl.is_active = 1
            LEFT JOIN document_template_versions dtv
              ON dtv.template_id = tmpl.id AND dtv.is_active = 1
            WHERE dt.id = :document_type_id
            ORDER BY dtv.created_at DESC, dtv.id DESC, tmpl.updated_at DESC, tmpl.id DESC
            LIMIT 1
        ");
        $stmt->execute(['document_type_id' => $documentTypeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        foreach (['version_placeholders', 'type_placeholders'] as $source) {
            $value = $row[$source] ?? null;
            if (!is_string($value) || trim($value) === '') {
                continue;
            }
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('strval', $decoded), static fn (string $marker): bool => $marker !== ''));
            }
            return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $value) ?: [])));
        }

        return [];
    }

    /**
     * Mengambil daftar dosen tujuan yang valid untuk mahasiswa pada unit tertentu.
     * Mencakup Prodi mahasiswa dan Jurusan induknya; tidak memakai unit hard-code.
     */
    public function getSignersByUnit(int $academicUnitId): array {
        $sql = "
            SELECT l.user_id AS id, l.id AS lecturer_id, l.user_id, l.name, l.nip AS nim_nip,
                   l.academic_unit_id, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen'
              AND u.is_active = 1
              AND (
                  l.academic_unit_id = :unit_exact
                  OR l.academic_unit_id = (
                      SELECT parent_id FROM academic_units
                      WHERE id = :unit_parent_lookup AND type = 'prodi'
                      LIMIT 1
                  )
                  OR EXISTS (
                      SELECT 1 FROM academic_units child
                      WHERE child.parent_id = :unit_child_lookup
                        AND child.id = l.academic_unit_id
                  )
                  OR EXISTS (
                      SELECT 1
                      FROM lecturer_affiliations la
                      JOIN academic_units affiliated_unit ON affiliated_unit.id = la.academic_unit_id
                      WHERE la.lecturer_id = l.id
                        AND affiliated_unit.is_active = 1
                        AND (
                            affiliated_unit.id = :affiliation_exact
                            OR affiliated_unit.parent_id = :affiliation_student_parent
                            OR affiliated_unit.id = (
                                SELECT parent_id FROM academic_units
                                WHERE id = :affiliation_parent_lookup AND type = 'prodi'
                                LIMIT 1
                            )
                        )
                  )
              )
            GROUP BY l.user_id, l.id, l.name, l.nip, l.academic_unit_id, au.name
            ORDER BY l.name ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'unit_exact' => $academicUnitId,
            'unit_parent_lookup' => $academicUnitId,
            'unit_child_lookup' => $academicUnitId,
            'affiliation_exact' => $academicUnitId,
            'affiliation_student_parent' => $academicUnitId,
            'affiliation_parent_lookup' => $academicUnitId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil semua dosen/penandatangan lintas unit (fallback untuk "Lainnya").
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
     * Mengambil Staff TU aktif yang bertugas tepat pada unit pemeriksa.
     */
    public function getStaffByUnit(int $academicUnitId, ?string $serviceCategory = null): ?array {
        $sql = "
            SELECT st.id, st.user_id, st.name, st.nip AS nim_nip, st.academic_unit_id,
                   au.name AS unit_name
            FROM staff st
            JOIN users u ON u.id = st.user_id
            LEFT JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu'
              AND u.is_active = 1
              AND st.academic_unit_id = :unit_exact
        ";
        $params = ['unit_exact' => $academicUnitId];
        if ($serviceCategory !== null && $serviceCategory !== '') {
            $sql .= " AND st.service_category = :service_category";
            $params['service_category'] = $serviceCategory;
        }
        $sql .= "
            ORDER BY st.id ASC
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Daftar unit yang boleh dikelola seorang Staff TU.
     * Admin Jurusan mengelola Jurusan-nya dan seluruh Prodi anak.
     */
    public function getManagedUnitIds(int $staffUnitId): array {
        $ids = [$staffUnitId];

        $stmt = $this->db->prepare("
            SELECT id FROM academic_units
            WHERE parent_id = :parent_id AND type = 'prodi'
            ORDER BY id ASC
        ");
        $stmt->execute(['parent_id' => $staffUnitId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $childId) {
            $ids[] = (int) $childId;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Unit yang dapat dipilih saat mengelola jenis dokumen (Jurusan + Prodi anak).
     */
    public function getManagedUnits(int $staffUnitId): array {
        $ids = $this->getManagedUnitIds($staffUnitId);
        if ($ids === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $unitId) {
            $key = 'unit_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $unitId;
        }

        $stmt = $this->db->prepare("
            SELECT id, name, code, type, parent_id
            FROM academic_units
            WHERE id IN (" . implode(', ', $placeholders) . ")
              AND is_active = 1
            ORDER BY FIELD(type, 'jurusan', 'prodi'), name ASC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil daftar master jenis dokumen untuk Staff TU dari database permanen MySQL.
     */
    public function getStaffDocumentTypes(
        ?string $search = null,
        ?string $category = null,
        ?string $status = null,
        ?array $managedUnitIds = null
    ): array {
        $sql = "
            SELECT dt.*,
                   au.name AS unit_name,
                   au.type AS unit_type,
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

        $sql .= $this->managedUnitFilter($managedUnitIds, $params);
        $sql .= " ORDER BY dt.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Ambil seluruh approval_routes yang relevan sekaligus
        $routesStmt = $this->db->query("SELECT * FROM approval_routes ORDER BY document_type_id ASC, step_order ASC");
        $allRoutes = $routesStmt->fetchAll();
        $routesByDocType = [];
        foreach ($allRoutes as $r) {
            $routesByDocType[(int) $r['document_type_id']][] = $r;
        }

        $items = [];
        foreach ($rows as $row) {
            $docId = (int) $row['id'];
            $name = (string) $row['name'];
            $catBadge = DocumentTemplate::resolveCategoryBadge($name, (string) $row['category']);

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
            $isDirect = $this->isDirectFlow($row);
            $flowType = $isDirect ? 'direct_lecturer' : 'steps';
            $routes = $routesByDocType[$docId] ?? [];
            $reviewScope = (string) ($row['review_scope'] ?? 'prodi');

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
                        if (!in_array($reviewScope, ['prodi', 'jurusan', 'keuangan'], true)) {
                            continue;
                        }
                        $examiner = match ($reviewScope) {
                            'jurusan' => 'Admin Jurusan',
                            'keuangan' => 'Admin Keuangan',
                            default => 'Admin Prodi',
                        };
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
                $examiner = match ($reviewScope) {
                    'jurusan' => 'Admin Jurusan',
                    'keuangan' => 'Admin Keuangan',
                    'none', 'dosen' => '-',
                    default => 'Admin Prodi',
                };
                $flowSteps = in_array($reviewScope, ['prodi', 'jurusan', 'keuangan'], true)
                    ? [['label' => 'Periksa', 'type' => 'periksa']]
                    : [];
                $flowSteps[] = ['label' => 'Kajur', 'type' => 'ttd'];
                $flowSteps[] = ['label' => 'Kaprodi', 'type' => 'acc'];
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
                'review_scope'     => $reviewScope,
                'academic_unit_id' => isset($row['academic_unit_id']) ? (int) $row['academic_unit_id'] : null,
                'unit_name'        => $row['unit_name'] ?? null,
                'unit_type'        => $row['unit_type'] ?? null,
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
    public function getStaffCounts(?string $search = null, ?string $category = null, ?array $managedUnitIds = null): array {
        $all = $this->getStaffDocumentTypes($search, $category, 'all', $managedUnitIds);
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
        $academicUnitId = isset($data['academic_unit_id']) ? (int) $data['academic_unit_id'] : 0;
        if ($academicUnitId <= 0) {
            throw new \InvalidArgumentException('Unit pemilik jenis dokumen wajib dipilih.');
        }

        $unit = $this->findAcademicUnit($academicUnitId);
        if ($unit === null) {
            throw new \InvalidArgumentException('Unit pemilik jenis dokumen tidak ditemukan.');
        }

        $reviewScope = $this->resolveReviewScope($data, $unit);
        $this->assertScopeMatchesUnit($reviewScope, $unit);

        $categoryEnum = $reviewScope === 'dosen' ? 'langsung_dosen' : 'pejabat';
        $requiresLetterNumber = $categoryEnum === 'pejabat' ? 1 : 0;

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
                    name, code, category, review_scope, academic_unit_id, requires_letter_number,
                    description, editable_rules, restricted_rules, format_rules, system_placeholders,
                    is_active, created_at, updated_at
                ) VALUES (
                    :name, :code, :category, :review_scope, :academic_unit_id, :requires_letter_number,
                    :description, :editable_rules, :restricted_rules, :format_rules, :system_placeholders,
                    1, NOW(), NOW()
                )
            ");
            $rules = $this->encodeTemplateRules($data);
            $stmt->execute([
                'name'                   => $name,
                'code'                   => $code,
                'category'               => $categoryEnum,
                'review_scope'           => $reviewScope,
                'academic_unit_id'       => $academicUnitId,
                'requires_letter_number' => $requiresLetterNumber,
                'description'            => $description,
                'editable_rules'         => $rules['editable_rules'],
                'restricted_rules'       => $rules['restricted_rules'],
                'format_rules'           => $rules['format_rules'],
                'system_placeholders'    => $rules['system_placeholders'],
            ]);

            $newId = (int) $this->db->lastInsertId();

            $this->replaceApprovalRoutes($newId, $reviewScope, (array) ($data['workflow_steps'] ?? []), (array) ($data['workflow_actions'] ?? []));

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
    public function updateType(int $id, array $data, ?array $managedUnitIds = null): bool {
        if (!$this->isManagedBy($id, $managedUnitIds)) {
            return false;
        }

        $current = $this->find($id);
        if (!$current) {
            return false;
        }

        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $academicUnitId = isset($data['academic_unit_id'])
            ? (int) $data['academic_unit_id']
            : (int) ($current['academic_unit_id'] ?? 0);

        if ($academicUnitId <= 0) {
            throw new \InvalidArgumentException('Unit pemilik jenis dokumen wajib dipilih.');
        }

        $unit = $this->findAcademicUnit($academicUnitId);
        if ($unit === null) {
            throw new \InvalidArgumentException('Unit pemilik jenis dokumen tidak ditemukan.');
        }

        $reviewScope = $this->resolveReviewScope($data, $unit);
        $this->assertScopeMatchesUnit($reviewScope, $unit);

        $categoryEnum = $reviewScope === 'dosen' ? 'langsung_dosen' : 'pejabat';
        $requiresLetterNumber = $categoryEnum === 'pejabat' ? 1 : 0;

        $this->db->beginTransaction();
        try {
            $rules = $this->encodeTemplateRules($data);
            $stmt = $this->db->prepare("
                UPDATE {$this->table}
                SET name = :name,
                    category = :category,
                    review_scope = :review_scope,
                    academic_unit_id = :academic_unit_id,
                    requires_letter_number = :requires_letter_number,
                    description = :description,
                    editable_rules = :editable_rules,
                    restricted_rules = :restricted_rules,
                    format_rules = :format_rules,
                    system_placeholders = :system_placeholders,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                'name'                   => $name,
                'category'               => $categoryEnum,
                'review_scope'           => $reviewScope,
                'academic_unit_id'       => $academicUnitId,
                'requires_letter_number' => $requiresLetterNumber,
                'description'            => $description,
                'editable_rules'         => $rules['editable_rules'],
                'restricted_rules'       => $rules['restricted_rules'],
                'format_rules'           => $rules['format_rules'],
                'system_placeholders'    => $rules['system_placeholders'],
                'id'                     => $id,
            ]);

            $this->replaceApprovalRoutes($id, $reviewScope, (array) ($data['workflow_steps'] ?? []), (array) ($data['workflow_actions'] ?? []));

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
    public function toggleStatus(int $id, ?array $managedUnitIds = null): bool {
        $sql = "
            UPDATE {$this->table}
            SET is_active = NOT is_active,
                updated_at = NOW()
            WHERE id = :id
        ";
        $params = ['id' => $id];
        $sql .= $this->managedUnitFilter($managedUnitIds, $params);
        $sql = str_replace('dt.academic_unit_id', 'academic_unit_id', $sql);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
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
    public function deleteType(int $id, ?array $managedUnitIds = null): bool {
        if (!$this->isManagedBy($id, $managedUnitIds)) {
            return false;
        }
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

    private function isDirectFlow(array $row): bool {
        $scope = (string) ($row['review_scope'] ?? 'prodi');
        $category = (string) ($row['category'] ?? 'pejabat');
        return $scope === 'dosen' || $category === 'langsung_dosen' || $category === 'tanda_tangan_mandiri';
    }

    private function findAcademicUnit(int $unitId): ?array {
        $stmt = $this->db->prepare("
            SELECT id, type, parent_id
            FROM academic_units
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $unitId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function resolveReviewScope(array $data, array $unit): string {
        $scope = strtolower(trim((string) ($data['review_scope'] ?? '')));

        if ($scope === '') {
            $flowDestination = strtolower(trim((string) ($data['flow_destination'] ?? '')));
            if ($flowDestination === 'direct_lecturer') {
                $scope = 'dosen';
            } else {
                $scope = ($unit['type'] ?? '') === 'jurusan' ? 'jurusan' : 'prodi';
            }
        }

        if (!in_array($scope, self::REVIEW_SCOPES, true)) {
            throw new \InvalidArgumentException('Tingkat pemeriksaan tidak valid.');
        }

        return $scope;
    }

    private function assertScopeMatchesUnit(string $scope, array $unit): void {
        $unitType = (string) ($unit['type'] ?? '');
        if ($scope === 'prodi' && !in_array($unitType, ['prodi', 'jurusan'], true)) {
            throw new \InvalidArgumentException('Jenis dokumen dengan pemeriksaan Prodi harus dimiliki oleh Prodi atau Jurusan.');
        }
        if ($scope === 'jurusan' && $unitType !== 'jurusan') {
            throw new \InvalidArgumentException('Jenis dokumen dengan pemeriksaan Jurusan harus dimiliki oleh Jurusan.');
        }
        if ($scope === 'keuangan' && $unitType !== 'jurusan') {
            throw new \InvalidArgumentException('Pemeriksaan Admin Keuangan harus dimiliki oleh Jurusan.');
        }
    }

    private function replaceApprovalRoutes(int $typeId, string $reviewScope, array $stepLabels, array $actions): void {
        $existingStmt = $this->db->prepare("
            SELECT role_label, action_type, assigned_user_id
            FROM approval_routes
            WHERE document_type_id = :id
        ");
        $existingStmt->execute(['id' => $typeId]);
        $existingAssignments = [];
        foreach ($existingStmt->fetchAll(PDO::FETCH_ASSOC) as $existingRoute) {
            $key = strtolower((string) $existingRoute['role_label']) . '|' . (string) $existingRoute['action_type'];
            $existingAssignments[$key] = $existingRoute['assigned_user_id'];
        }

        $delete = $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :id");
        $delete->execute(['id' => $typeId]);

        if ($reviewScope === 'dosen') {
            return;
        }

        $labels = array_values(array_filter(array_map(
            static fn ($label): string => trim((string) $label),
            $stepLabels
        ), static fn (string $label): bool => $label !== ''));
        $actions = array_values($actions);
        if ($labels === []) {
            $labels = ['Kajur', 'Kaprodi'];
            $actions = ['sign', 'verify'];
        }

        $insert = $this->db->prepare("
            INSERT INTO approval_routes (
                document_type_id, step_order, role_type, role_label, action_type, assigned_user_id
            ) VALUES (:document_type_id, :step_order, :role_type, :role_label, :action_type, :assigned_user_id)
        ");
        $order = 1;
        if (in_array($reviewScope, ['prodi', 'jurusan', 'keuangan'], true)) {
            $reviewerLabel = match ($reviewScope) {
                'jurusan' => 'Admin Jurusan',
                'keuangan' => 'Admin Keuangan',
                default => 'Admin Prodi',
            };
            $insert->execute([
                'document_type_id' => $typeId,
                'step_order' => $order++,
                'role_type' => 'staff_tu',
                'role_label' => $reviewerLabel,
                'action_type' => 'verify',
                'assigned_user_id' => null,
            ]);
        }

        foreach ($labels as $index => $label) {
            $action = ($actions[$index] ?? '') === 'sign' ? 'sign' : 'verify';
            $assignmentKey = strtolower($label) . '|' . $action;
            $insert->execute([
                'document_type_id' => $typeId,
                'step_order' => $order++,
                'role_type' => $action === 'sign' ? 'penandatangan' : 'verifikator',
                'role_label' => mb_substr($label, 0, 100),
                'action_type' => $action,
                'assigned_user_id' => $existingAssignments[$assignmentKey] ?? null,
            ]);
        }
    }

    /**
     * Decode the persisted editing guidance for view and student consumers.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function decodeTemplateRules(array $row): array {
        foreach (['editable_rules', 'restricted_rules', 'format_rules', 'system_placeholders'] as $field) {
            $value = $row[$field] ?? null;
            if (is_array($value)) {
                continue;
            }
            $decoded = is_string($value) ? json_decode($value, true) : null;
            $row[$field] = is_array($decoded)
                ? array_values(array_filter(array_map('strval', $decoded), static fn (string $item): bool => trim($item) !== ''))
                : [];
        }
        return $row;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string|null>
     */
    private function encodeTemplateRules(array $data): array {
        $result = [];
        foreach (['editable_rules', 'restricted_rules', 'format_rules', 'system_placeholders'] as $field) {
            $value = $data[$field] ?? [];
            $items = is_array($value)
                ? $value
                : (preg_split('/\r\n|\r|\n/', (string) $value) ?: []);
            $items = array_values(array_unique(array_filter(array_map(
                static fn ($item): string => trim((string) $item),
                $items
            ), static fn (string $item): bool => $item !== '')));
            $result[$field] = $items === [] ? null : json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        return $result;
    }

    /**
     * @param array<string, mixed> $params
     */
    private function managedUnitFilter(?array $managedUnitIds, array &$params): string {
        if ($managedUnitIds === null || $managedUnitIds === []) {
            return '';
        }

        $placeholders = [];
        foreach (array_values(array_unique(array_map('intval', $managedUnitIds))) as $index => $unitId) {
            $key = 'managed_unit_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $unitId;
        }

        return ' AND dt.academic_unit_id IN (' . implode(', ', $placeholders) . ')';
    }

    private function isManagedBy(int $typeId, ?array $managedUnitIds): bool {
        if ($managedUnitIds === null || $managedUnitIds === []) {
            return true;
        }

        $params = ['id' => $typeId];
        $filter = $this->managedUnitFilter($managedUnitIds, $params);
        $filter = str_replace('dt.academic_unit_id', 'academic_unit_id', $filter);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE id = :id" . $filter);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }
}
