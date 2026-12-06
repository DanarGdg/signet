<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentType;
use App\Models\DocumentTemplate;
use App\Helpers\Flash;
use App\Helpers\FileUpload;
use App\Helpers\AuditLog;

/**
 * Controller untuk Staff TU:
 * Menangani Master Data Jenis Dokumen secara permanen di database MySQL signet_v2.
 * Sesuai Desain Figma Wrapper #277:1250, #244:2, & #255:1344, ADR 0003, dan ADR 0008.
 */
class DocumentTypeController extends Controller {
    public const TTD_MARKER_ROLE_MAP = [
        'kajur' => 'Kajur',
        'kaprodi' => 'Kaprodi',
        'sekjur' => 'Sekretaris Jurusan',
        'sekretaris_jurusan' => 'Sekretaris Jurusan',
    ];

    /**
     * Memeriksa hak akses: Hanya Staff TU berkategori Admin Jurusan yang boleh mengakses.
     *
     * @return array<string, mixed>
     */
    private function checkAccess(): array {
        $user = auth_user();
        if (($user['role'] ?? '') !== 'staff_tu') {
            Flash::set('danger', 'Akses ditolak: Menu Jenis Dokumen hanya dapat diakses oleh Staff TU.');
            $this->redirect('/staff/dashboard');
            exit;
        }

        $serviceCat = (string) ($user['service_category'] ?? $user['staff_service_category'] ?? '');
        $unitType = (string) ($user['academic_unit_type'] ?? '');
        $isJurusanAdmin = (stripos($serviceCat, 'Jurusan') !== false)
            || ($unitType === 'jurusan' && stripos($serviceCat, 'Keuangan') === false && stripos($serviceCat, 'Prodi') === false);

        if (!$isJurusanAdmin) {
            Flash::set('danger', 'Akses ditolak: Menu Jenis Dokumen hanya dapat dikelola oleh Admin Jurusan.');
            $this->redirect('/staff/dashboard');
            exit;
        }

        if (empty($user['academic_unit_id'])) {
            Flash::set('danger', 'Akses ditolak: Akun Staff TU belum terhubung ke unit akademik.');
            $this->redirect('/staff/dashboard');
            exit;
        }

        return $user;
    }

    /**
     * Daftar master jenis dokumen (Figma #277:1250 & #244:2)
     */
    public function index(Request $request, Response $response): void {
        $user = $this->checkAccess();
        $managedUnitIds = (new DocumentType())->getManagedUnitIds((int) $user['academic_unit_id']);

        $search = $request->input('search');
        $category = $request->input('category');
        $status = $request->input('status', 'all');
        $perPage = 10;
        $requestedPage = max(1, (int) $request->input('page', 1));

        $typeModel = new DocumentType();
        $allFilteredTypes = $typeModel->getStaffDocumentTypes($search, $category, $status, $managedUnitIds);
        $filteredCount = count($allFilteredTypes);
        $totalPages = max(1, (int) ceil($filteredCount / $perPage));
        $currentPage = min($requestedPage, $totalPages);
        $types = array_slice($allFilteredTypes, ($currentPage - 1) * $perPage, $perPage);
        $counts = $typeModel->getStaffCounts($search, $category, $managedUnitIds);

        $this->render('staff.document-types.index', [
            'title'         => 'Jenis Dokumen',
            'breadcrumbs'   => ['Jenis Dokumen' => null],
            'types'         => $types,
            'search'        => $search,
            'category'      => $category ?? 'Semua',
            'status'        => $status,
            'totalCount'    => $counts['total'],
            'activeCount'   => $counts['active'],
            'inactiveCount' => $counts['inactive'],
            'filteredCount' => $filteredCount,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'perPage'       => $perPage,
        ], 'staff');
    }

    /**
     * Form tambah jenis dokumen baru (Figma #255:1344)
     */
    public function create(Request $request, Response $response): void {
        $user = $this->checkAccess();
        $typeModel = new DocumentType();

        $this->render('staff.document-types.create', [
            'title'       => 'Tambah Jenis Dokumen',
            'breadcrumbs' => [
                ['label' => 'Jenis Dokumen', 'url' => '/staff/document-types'],
                ['label' => 'Tambah jenis Dokumen', 'url' => null],
            ],
            'units'            => $typeModel->getManagedUnits((int) $user['academic_unit_id']),
            'defaultUnitId'    => (int) $user['academic_unit_id'],
            'defaultUnitType'  => (string) ($user['academic_unit_type'] ?? 'jurusan'),
            'structuralRoles'  => $typeModel->getStructuralRoleOptions(),
        ], 'staff');
    }

    /**
     * Simpan jenis dokumen baru permanen di database MySQL.
     */
    public function store(Request $request, Response $response): void {
        $user = $this->checkAccess();
        $typeModel = new DocumentType();
        $managedUnitIds = $typeModel->getManagedUnitIds((int) $user['academic_unit_id']);

        $name = trim((string) $request->input('name', ''));
        $description = trim((string) $request->input('description', ''));
        $reviewScope = trim((string) $request->input('review_scope', ''));
        $academicUnitId = (int) $request->input('academic_unit_id', 0);

        if ($academicUnitId <= 0) {
            $academicUnitId = (int) $user['academic_unit_id'];
        }

        if (empty($name)) {
            Flash::set('danger', 'Nama jenis dokumen wajib diisi.');
            $this->redirect('/staff/document-types/create');
            return;
        }

        if (!in_array($academicUnitId, $managedUnitIds, true)) {
            Flash::set('danger', 'Unit pemilik jenis dokumen berada di luar kewenangan Anda.');
            $this->redirect('/staff/document-types/create');
            return;
        }

        $workflowValidationError = $this->validateWorkflowStepsAndMarkers($request);
        if ($workflowValidationError !== null) {
            Flash::set('danger', $workflowValidationError);
            $this->redirect('/staff/document-types/create');
            return;
        }

        try {
            $newId = $typeModel->createType(array_merge([
                'name'                => $name,
                'functional_category' => trim((string) $request->input('category', '')),
                'description'         => $description,
                'review_scope'        => $reviewScope,
                'academic_unit_id'    => $academicUnitId,
                'workflow_steps'      => (array) $request->input('workflow_steps', []),
                'workflow_actions'    => (array) $request->input('workflow_actions', []),
            ], $this->extractRulesPayload($request)));
        } catch (\InvalidArgumentException $e) {
            Flash::set('danger', $e->getMessage());
            $this->redirect('/staff/document-types/create');
            return;
        } catch (\Throwable $e) {
            error_log('[DocumentTypeController::store] ' . $e->getMessage());
            Flash::set('danger', 'Jenis dokumen gagal disimpan. Silakan periksa kembali data Anda.');
            $this->redirect('/staff/document-types/create');
            return;
        }

        // Jika ada berkas template awal yang diunggah
        if (!empty($_FILES['template_file']['tmp_name']) && is_uploaded_file($_FILES['template_file']['tmp_name'])) {
            $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
            $origName = basename((string) $_FILES['template_file']['name']);
            $fileName = $origName ?: ('template-' . $slug . '-v1.0.docx');
            $uploadDir = __DIR__ . '/../../../public/storage/templates';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $targetPath = $uploadDir . '/' . $fileName;
            move_uploaded_file($_FILES['template_file']['tmp_name'], $targetPath);
            $fileSizeKb = (int) ceil(filesize($targetPath) / 1024);

            $tmplModel = new DocumentTemplate();
            $tmplModel->createTemplate([
                'document_type_id' => $newId,
                'academic_unit_id' => $academicUnitId,
                'name'             => $name,
                'description'      => $description,
                'file_path'        => 'storage/templates/' . $fileName,
                'file_name'        => $fileName,
                'file_size_kb'     => $fileSizeKb ?: 45,
                'uploaded_by'      => (int) ($user['user_id'] ?? $user['id'] ?? 1),
            ]);
        }

        $workflowSteps = array_values(array_filter(array_map('trim', (array) $request->input('workflow_steps', []))));
        $savedSteps = $typeModel->getApprovalRouteStepLabels($newId);
        $effectiveAfter = !empty($savedSteps) ? $savedSteps : $workflowSteps;
        $flowAfter = array_map(static fn(string $step): array => ['name' => $step, 'status' => 'added'], $effectiveAfter);
        AuditLog::log(
            'UPDATE_FLOW',
            "Menambahkan jenis dokumen & rute persetujuan default: {$name}",
            null,
            (int) ($user['user_id'] ?? $user['id'] ?? 0) ?: null,
            $academicUnitId,
            [
                'subtab'           => 'alur_default',
                'document_type_id' => $newId,
                'name'             => $name,
                'flow_before'      => [],
                'flow_after'       => $flowAfter,
                'alasan'           => 'Penambahan master jenis dokumen dan rute persetujuan default',
            ]
        );

        Flash::set('success', 'Jenis dokumen "' . $name . '" berhasil ditambahkan.');
        $this->redirect('/staff/document-types');
    }

    /**
     * Form edit jenis dokumen (Figma #253:625)
     */
    public function edit(Request $request, Response $response, string $id): void {
        $user = $this->checkAccess();
        $typeId = (int) $id;
        $typeModel = new DocumentType();
        $managedUnitIds = $typeModel->getManagedUnitIds((int) $user['academic_unit_id']);
        $type = $typeModel->getTypeWithRoute($typeId, $managedUnitIds);

        if (!$type) {
            Flash::set('danger', 'Jenis dokumen tidak ditemukan atau berada di luar kewenangan Anda.');
            $this->redirect('/staff/document-types');
            return;
        }

        $docName = $type['name'] ?? 'Surat Pengantar Magang';

        $this->render('staff.document-types.edit', [
            'title'       => $docName,
            'breadcrumbs' => [
                ['label' => 'Jenis Dokumen', 'url' => '/staff/document-types'],
                ['label' => $docName, 'url' => null],
            ],
            'type'            => $type,
            'units'           => $typeModel->getManagedUnits((int) $user['academic_unit_id']),
            'structuralRoles' => $typeModel->getStructuralRoleOptions(),
        ], 'staff');
    }

    /**
     * Perbarui data jenis dokumen di MySQL.
     */
    public function update(Request $request, Response $response, string $id): void {
        $user = $this->checkAccess();
        $typeId = (int) $id;
        $typeModel = new DocumentType();
        $managedUnitIds = $typeModel->getManagedUnitIds((int) $user['academic_unit_id']);

        $beforeType = $typeModel->getTypeWithRoute($typeId, $managedUnitIds);
        if ($beforeType === null) {
            Flash::set('danger', 'Jenis dokumen tidak ditemukan atau berada di luar kewenangan Anda.');
            $this->redirect('/staff/document-types');
            return;
        }
        $beforeStepLabels = $typeModel->getApprovalRouteStepLabels($typeId);

        $name = trim((string) $request->input('name', ''));
        $description = trim((string) $request->input('description', ''));
        $reviewScope = trim((string) $request->input('review_scope', ''));
        $academicUnitId = (int) $request->input('academic_unit_id', 0);

        if (empty($name)) {
            Flash::set('danger', 'Nama jenis dokumen wajib diisi.');
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }

        if ($academicUnitId <= 0 || !in_array($academicUnitId, $managedUnitIds, true)) {
            Flash::set('danger', 'Unit pemilik jenis dokumen berada di luar kewenangan Anda.');
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }

        $workflowValidationError = $this->validateWorkflowStepsAndMarkers($request);
        if ($workflowValidationError !== null) {
            Flash::set('danger', $workflowValidationError);
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }

        try {
            $typeModel->updateType($typeId, array_merge([
                'name'                => $name,
                'functional_category' => trim((string) $request->input('category', '')),
                'description'         => $description,
                'review_scope'        => $reviewScope,
                'academic_unit_id'    => $academicUnitId,
                'workflow_steps'      => (array) $request->input('workflow_steps', []),
                'workflow_actions'    => (array) $request->input('workflow_actions', []),
            ], $this->extractRulesPayload($request)), $managedUnitIds);
        } catch (\InvalidArgumentException $e) {
            Flash::set('danger', $e->getMessage());
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        } catch (\Throwable $e) {
            error_log('[DocumentTypeController::update] ' . $e->getMessage());
            Flash::set('danger', 'Perubahan jenis dokumen gagal disimpan.');
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }

        $workflowSteps = array_values(array_filter(array_map('trim', (array) $request->input('workflow_steps', []))));
        $savedAfterSteps = $typeModel->getApprovalRouteStepLabels($typeId);
        $effectiveAfter = !empty($savedAfterSteps) ? $savedAfterSteps : $workflowSteps;
        $beforeSteps = array_map(
            static fn(string $label): array => ['name' => $label, 'status' => 'normal'],
            $beforeStepLabels
        );
        $afterSteps = array_map(static fn(string $step): array => ['name' => $step, 'status' => 'modified'], $effectiveAfter);
        AuditLog::log(
            'UPDATE_FLOW',
            "Memperbarui jenis dokumen & rute persetujuan default: {$name}",
            null,
            (int) ($user['user_id'] ?? $user['id'] ?? 0) ?: null,
            $academicUnitId,
            [
                'subtab'           => 'alur_default',
                'document_type_id' => $typeId,
                'name'             => $name,
                'flow_before'      => $beforeSteps,
                'flow_after'       => $afterSteps,
                'alasan'           => 'Pembaruan konfigurasi jenis dokumen dan rute persetujuan default',
            ]
        );

        Flash::set('success', 'Perubahan jenis dokumen "' . $name . '" berhasil disimpan.');
        $this->redirect('/staff/document-types');
    }

    /**
     * Toggle status aktif/nonaktif di MySQL.
     */
    public function toggleStatus(Request $request, Response $response, string $id): void {
        $user = $this->checkAccess();
        $typeId = (int) $id;
        $typeModel = new DocumentType();
        $managedUnitIds = $typeModel->getManagedUnitIds((int) $user['academic_unit_id']);

        if (!$typeModel->toggleStatus($typeId, $managedUnitIds)) {
            Flash::set('danger', 'Jenis dokumen tidak ditemukan atau berada di luar kewenangan Anda.');
        } else {
            Flash::set('success', 'Status jenis dokumen berhasil diperbarui.');
        }

        $this->redirect('/staff/document-types');
    }

    /**
     * Hapus jenis dokumen dengan pencegahan hapus jika telah digunakan.
     */
    public function destroy(Request $request, Response $response, string $id): void {
        $user = $this->checkAccess();
        $typeId = (int) $id;
        $typeModel = new DocumentType();
        $managedUnitIds = $typeModel->getManagedUnitIds((int) $user['academic_unit_id']);

        $beforeType = $typeModel->getTypeWithRoute($typeId, $managedUnitIds);
        if ($beforeType === null) {
            Flash::set('danger', 'Jenis dokumen tidak ditemukan atau berada di luar kewenangan Anda.');
            $this->redirect('/staff/document-types');
            return;
        }

        if ($typeModel->hasTransactions($typeId)) {
            Flash::set('danger', 'Jenis dokumen tidak dapat dihapus karena telah digunakan pada dokumen transaksi.');
            $this->redirect('/staff/document-types');
            return;
        }

        $deleted = $typeModel->deleteType($typeId, $managedUnitIds);
        if ($deleted) {
            Flash::set('success', 'Jenis dokumen berhasil dihapus.');
        } else {
            Flash::set('danger', 'Gagal menghapus jenis dokumen.');
        }

        $this->redirect('/staff/document-types');
    }

    /**
     * Validasi alur persetujuan dan kompatibilitas penanda template (Figma Frame #257:1637).
     * Mencegah penyimpanan jika terdapat jabatan ganda atau konflik penanda template.
     *
     * @param Request $request
     * @return string|null Pesan error jika tidak valid, null jika valid.
     */
    public function validateWorkflowStepsAndMarkers(Request $request): ?string {
        $workflowSteps = (array) $request->input('workflow_steps', []);
        if (!empty($workflowSteps)) {
            $seen = [];
            foreach ($workflowSteps as $rawStep) {
                $role = trim((string) $rawStep);
                if ($role === '') {
                    continue;
                }
                $key = mb_strtolower($role);
                if (isset($seen[$key])) {
                    return 'Alur tidak valid: jabatan ganda. Jabatan "' . $role . '" sudah ada di alur ini.';
                }
                $seen[$key] = true;
            }
        }

        // Periksa penanda template (markers) menggunakan FileUpload::extractMarkers
        $templateMarkers = trim((string) $request->input('template_markers', ''));
        $markersList = FileUpload::extractMarkers($templateMarkers);
        foreach (array_filter(array_map('trim', explode(',', $templateMarkers))) as $rawMarker) {
            if (!in_array($rawMarker, $markersList, true)) {
                $markersList[] = $rawMarker;
            }
        }

        if (!empty($_FILES['template_file']['tmp_name']) && is_uploaded_file($_FILES['template_file']['tmp_name'])) {
            try {
                $fileMarkers = FileUpload::extractDocxMarkers($_FILES['template_file']['tmp_name']);
                $markersList = array_values(array_unique(array_merge($markersList, $fileMarkers)));
            } catch (\InvalidArgumentException | \RuntimeException $e) {
                return $e->getMessage();
            }
        }

        $workflowActions = (array) $request->input('workflow_actions', []);
        if (!empty($workflowSteps)) {
            foreach ($markersList as $marker) {
                $normalized = mb_strtolower(trim((string) $marker, "{}\t\n\r "));
                if (!str_starts_with($normalized, 'ttd_')) {
                    continue;
                }
                $roleSlug = substr($normalized, 4);
                if ($roleSlug === '') {
                    continue;
                }
                $expectedRole = self::TTD_MARKER_ROLE_MAP[$roleSlug] ?? ucwords(str_replace('_', ' ', $roleSlug));

                $hasSigner = false;
                foreach ($workflowSteps as $idx => $step) {
                    $action = strtolower(trim((string) ($workflowActions[$idx] ?? 'sign')));
                    if ($action !== 'sign') {
                        continue;
                    }
                    if (stripos((string) $step, $expectedRole) !== false) {
                        $hasSigner = true;
                        break;
                    }
                }
                if (!$hasSigner) {
                    $formattedMarker = '{{' . $normalized . '}}';
                    return 'Penanda tidak cocok: ' . $formattedMarker . ' ada di template tetapi tidak ada langkah Tanda Tangan untuk ' . $expectedRole . '.';
                }
            }
        }

        return null;
    }

    /**
     * Memindai berkas .docx yang diunggah dan mengembalikan status HTTP beserta payload JSON.
     *
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function extractTemplateUploadPayload(): array {
        if (empty($_FILES['template_file']) || ($_FILES['template_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [
                'status'  => 422,
                'payload' => [
                    'success' => false,
                    'error'   => 'Berkas template .docx tidak ditemukan atau gagal diunggah.',
                ],
            ];
        }

        $tmpPath = (string) ($_FILES['template_file']['tmp_name'] ?? '');
        $origName = (string) ($_FILES['template_file']['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext !== 'docx') {
            return [
                'status'  => 422,
                'payload' => [
                    'success' => false,
                    'error'   => 'Format berkas harus .docx.',
                ],
            ];
        }

        try {
            $markers = FileUpload::extractDocxMarkers($tmpPath);
            return [
                'status'  => 200,
                'payload' => [
                    'success' => true,
                    'markers' => $markers,
                ],
            ];
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return [
                'status'  => 422,
                'payload' => [
                    'success' => false,
                    'error'   => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * Endpoint AJAX untuk memindai berkas .docx yang diunggah dan mengembalikan daftar penanda sistem.
     */
    public function validateTemplateUpload(Request $request, Response $response): void {
        $result = $this->extractTemplateUploadPayload();
        $response->json($result['payload'], $result['status']);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractRulesPayload(Request $request): array {
        return [
            'editable_rules'      => $request->input('editable_rules', ''),
            'restricted_rules'    => $request->input('restricted_rules', ''),
            'format_rules'        => $request->input('format_rules', ''),
            'system_placeholders' => $request->input('template_markers', ''),
        ];
    }
}
