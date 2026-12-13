<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Helpers\AuditLog;
use App\Helpers\FileUpload;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\User;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Controller untuk Staff TU:
 * Menangani Master Data Jenis Dokumen secara permanen di database MySQL signet_v2.
 * Sesuai Desain Figma Wrapper #277:1250, #244:2, & #255:1344, ADR 0003, dan ADR 0008.
 */
class DocumentTypeController extends Controller {
    /**
     * Mengevaluasi hak akses Staff TU Jurusan untuk seluruh aksi Jenis Dokumen (HTML & AJAX).
     *
     * @return array{allowed: bool, status: int, message: string, user: array<string, mixed>|null}
     */
    private function evaluateJurusanStaffAccess(): array {
        $sessionUserId = (int) Session::get('user_id');
        if ($sessionUserId <= 0) {
            $sessionUser = auth_user();
            if (is_array($sessionUser) && !empty($sessionUser)) {
                $sessionUserId = (int) ($sessionUser['id'] ?? $sessionUser['user_id'] ?? 0);
            }
        }

        if ($sessionUserId <= 0) {
            return [
                'allowed' => false,
                'status'  => 401,
                'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
                'user'    => null,
            ];
        }

        $user = (new User())->findProfile($sessionUserId);
        if (!is_array($user) || (int) ($user['is_active'] ?? 0) !== 1) {
            return [
                'allowed' => false,
                'status'  => 401,
                'message' => 'Sesi Anda telah berakhir atau akun tidak aktif. Silakan masuk kembali.',
                'user'    => null,
            ];
        }

        if (($user['role'] ?? '') !== 'staff_tu') {
            return [
                'allowed' => false,
                'status'  => 403,
                'message' => 'Akses ditolak: Menu Jenis Dokumen hanya dapat diakses oleh Staff TU.',
                'user'    => null,
            ];
        }

        if (!User::canManageDocumentTypes($user)) {
            return [
                'allowed' => false,
                'status'  => 403,
                'message' => 'Akses ditolak: Menu Jenis Dokumen hanya dapat dikelola oleh Staff TU Jurusan.',
                'user'    => null,
            ];
        }

        if (empty($user['academic_unit_id'])) {
            return [
                'allowed' => false,
                'status'  => 403,
                'message' => 'Akses ditolak: Akun Staff TU belum terhubung ke unit akademik.',
                'user'    => null,
            ];
        }

        return [
            'allowed' => true,
            'status'  => 200,
            'message' => '',
            'user'    => $user,
        ];
    }

    /**
     * Memeriksa hak akses: Hanya Staff TU Jurusan yang boleh mengakses.
     *
     * @return array<string, mixed>
     */
    private function checkAccess(): array {
        $access = $this->evaluateJurusanStaffAccess();
        if (!$access['allowed'] || $access['user'] === null) {
            if ((int) ($access['status'] ?? 403) === 401) {
                Flash::set('danger', $access['message']);
                $this->redirect('/login');
                exit;
            }

            (new Response())->setStatusCode(403);
            $this->render('errors.403', ['message' => $access['message']], 'none');
            exit;
        }

        return $access['user'];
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
            'structuralRoles'  => $typeModel->getRouteRoleOptions(),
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

        $templateUpload = $this->validateAndStageOptionalDocxTemplate('/staff/document-types/create');
        if ($templateUpload['aborted']) {
            return;
        }

        $workflowValidationError = $this->validateWorkflowStepsAndMarkers($request);
        if ($workflowValidationError !== null) {
            Flash::set('danger', $workflowValidationError);
            $this->redirect('/staff/document-types/create');
            return;
        }

        $uploadedTemplate = $this->persistStagedDocxTemplate($templateUpload['file'], '/staff/document-types/create');
        if ($templateUpload['file'] !== null && $uploadedTemplate === null) {
            return;
        }

        $scannedPlaceholdersJson = $uploadedTemplate !== null
            ? FileUpload::extractDocxPlaceholdersJson((string) $uploadedTemplate['rel_path'])
            : null;
        $rulesPayload = $this->buildRulesPayloadWithScannedMarkers($request, $scannedPlaceholdersJson);

        try {
            $newId = $typeModel->createType(array_merge([
                'name'                => $name,
                'functional_category' => trim((string) $request->input('category', '')),
                'description'         => $description,
                'review_scope'        => $reviewScope,
                'academic_unit_id'    => $academicUnitId,
                'workflow_steps'      => (array) $request->input('workflow_steps', []),
                'workflow_actions'    => (array) $request->input('workflow_actions', []),
                'workflow_markers'    => (array) $request->input('workflow_markers', []),
            ], $rulesPayload));
        } catch (\InvalidArgumentException $e) {
            $this->cleanupStoredTemplate($uploadedTemplate);
            Flash::set('danger', $e->getMessage());
            $this->redirect('/staff/document-types/create');
            return;
        } catch (\Throwable $e) {
            $this->cleanupStoredTemplate($uploadedTemplate);
            error_log('[DocumentTypeController::store] ' . $e->getMessage());
            Flash::set('danger', 'Jenis dokumen gagal disimpan. Silakan periksa kembali data Anda.');
            $this->redirect('/staff/document-types/create');
            return;
        }

        $workflowSteps = array_values(array_filter(array_map('trim', (array) $request->input('workflow_steps', []))));
        $savedSteps = $typeModel->getApprovalRouteStepLabels($newId);
        $effectiveAfter = !empty($savedSteps) ? $savedSteps : $workflowSteps;
        $flowAfter = array_map(static fn (string $step): array => ['name' => $step, 'status' => 'added'], $effectiveAfter);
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

        // Jika ada berkas template awal yang diunggah dan valid
        if ($uploadedTemplate !== null) {
            try {
                $tmplModel = new DocumentTemplate();
                $newTemplateId = $tmplModel->createTemplate([
                    'document_type_id'    => $newId,
                    'academic_unit_id'    => $academicUnitId,
                    'name'                => $name,
                    'category_label'      => DocumentTemplate::resolveExplicitCategoryBadge((string) $request->input('category', '')),
                    'description'         => $description,
                    'file_path'           => (string) $uploadedTemplate['rel_path'],
                    'file_name'           => (string) $uploadedTemplate['file_name'],
                    'file_size_kb'        => (int) $uploadedTemplate['file_size_kb'],
                    'system_placeholders' => $scannedPlaceholdersJson,
                    'uploaded_by'         => (int) ($user['user_id'] ?? $user['id'] ?? 1),
                ]);
                AuditLog::log(
                    'CREATE_TEMPLATE',
                    "Menambahkan template surat baru melalui Jenis Dokumen: {$name} (v1.0)",
                    null,
                    (int) ($user['user_id'] ?? $user['id'] ?? 0) ?: null,
                    $academicUnitId,
                    [
                        'subtab'           => 'template',
                        'template_id'      => $newTemplateId,
                        'document_type_id' => $newId,
                        'name'             => $name,
                        'version'          => 'v1.0',
                        'file_name'        => (string) $uploadedTemplate['file_name'],
                    ]
                );
            } catch (\Throwable $e) {
                $this->cleanupStoredTemplate($uploadedTemplate);
                error_log('[DocumentTypeController::store:createTemplate] ' . $e->getMessage());
                Flash::set('danger', 'Jenis dokumen berhasil ditambahkan, tetapi berkas template gagal disimpan. Silakan unggah ulang template pada halaman edit.');
                $this->redirect('/staff/document-types/' . $newId . '/edit');
                return;
            }
        }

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
            'structuralRoles' => $typeModel->getRouteRoleOptions(),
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

        $editUrl = '/staff/document-types/' . $typeId . '/edit';
        $templateUpload = $this->validateAndStageOptionalDocxTemplate($editUrl);
        if ($templateUpload['aborted']) {
            return;
        }

        $beforeUnitId = !empty($beforeType['academic_unit_id']) ? (int) $beforeType['academic_unit_id'] : $academicUnitId;
        $existingActiveMarkers = null;
        if (!empty($beforeType['active_template'])) {
            $existingActiveMarkers = $typeModel->getActiveTemplateMarkers($typeId, $beforeUnitId);
            if ($existingActiveMarkers === []) {
                $storedActivePath = (string) ($beforeType['active_template']['file_path'] ?? '');
                if ($storedActivePath !== '' && strtolower(pathinfo($storedActivePath, PATHINFO_EXTENSION)) === 'docx') {
                    $absActivePath = rtrim(BASE_PATH, '/\\') . '/' . ltrim(str_replace('\\', '/', $storedActivePath), '/');
                    if (is_file($absActivePath)) {
                        try {
                            $existingActiveMarkers = FileUpload::extractDocxMarkers($absActivePath);
                        } catch (\Throwable $e) {
                            $existingActiveMarkers = [];
                        }
                    }
                }
            }
        }
        $workflowValidationError = $this->validateWorkflowStepsAndMarkers($request, $existingActiveMarkers);
        if ($workflowValidationError !== null) {
            Flash::set('danger', $workflowValidationError);
            $this->redirect($editUrl);
            return;
        }

        $uploadedTemplate = $this->persistStagedDocxTemplate($templateUpload['file'], $editUrl);
        if ($templateUpload['file'] !== null && $uploadedTemplate === null) {
            return;
        }

        $scannedPlaceholdersJson = $uploadedTemplate !== null
            ? FileUpload::extractDocxPlaceholdersJson((string) $uploadedTemplate['rel_path'])
            : null;
        $rulesPayload = $this->buildRulesPayloadWithScannedMarkers($request, $scannedPlaceholdersJson);

        try {
            $typeModel->updateType($typeId, array_merge([
                'name'                => $name,
                'functional_category' => trim((string) $request->input('category', '')),
                'description'         => $description,
                'review_scope'        => $reviewScope,
                'academic_unit_id'    => $academicUnitId,
                'workflow_steps'      => (array) $request->input('workflow_steps', []),
                'workflow_actions'    => (array) $request->input('workflow_actions', []),
                'workflow_markers'    => (array) $request->input('workflow_markers', []),
            ], $rulesPayload), $managedUnitIds);
        } catch (\InvalidArgumentException $e) {
            $this->cleanupStoredTemplate($uploadedTemplate);
            Flash::set('danger', $e->getMessage());
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        } catch (\Throwable $e) {
            $this->cleanupStoredTemplate($uploadedTemplate);
            error_log('[DocumentTypeController::update] ' . $e->getMessage());
            Flash::set('danger', 'Perubahan jenis dokumen gagal disimpan.');
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }

        $workflowSteps = array_values(array_filter(array_map('trim', (array) $request->input('workflow_steps', []))));
        $savedAfterSteps = $typeModel->getApprovalRouteStepLabels($typeId);
        $effectiveAfter = !empty($savedAfterSteps) ? $savedAfterSteps : $workflowSteps;
        $beforeSteps = array_map(
            static fn (string $label): array => ['name' => $label, 'status' => 'normal'],
            $beforeStepLabels
        );
        $afterSteps = array_map(static fn (string $step): array => ['name' => $step, 'status' => 'modified'], $effectiveAfter);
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

        if ($uploadedTemplate !== null) {
            $extractedPlaceholders = $scannedPlaceholdersJson;

            try {
                $tmplModel = new DocumentTemplate();
                $uploaderId = (int) ($user['user_id'] ?? $user['id'] ?? 1);
                $existingTemplateId = isset($beforeType['active_template']['id']) ? (int) $beforeType['active_template']['id'] : 0;
                if ($existingTemplateId > 0) {
                    $createdVer = $tmplModel->addAndActivateVersion($existingTemplateId, [
                        'file_path'           => (string) $uploadedTemplate['rel_path'],
                        'file_name'           => (string) $uploadedTemplate['file_name'],
                        'file_size_kb'        => (int) $uploadedTemplate['file_size_kb'],
                        'change_notes'        => 'Diperbarui melalui halaman edit Jenis Dokumen',
                        'system_placeholders' => $extractedPlaceholders,
                        'uploaded_by'         => $uploaderId,
                    ]);
                    AuditLog::log(
                        'UPLOAD_TEMPLATE_VERSION',
                        "Mengunggah versi baru template surat \"{$name}\" ({$createdVer['version_string']}) melalui edit Jenis Dokumen",
                        null,
                        $uploaderId ?: null,
                        $academicUnitId,
                        [
                            'subtab'         => 'template',
                            'template_id'    => $existingTemplateId,
                            'version_id'     => (int) $createdVer['version_id'],
                            'version_string' => (string) $createdVer['version_string'],
                            'file_name'      => (string) $uploadedTemplate['file_name'],
                        ]
                    );
                } else {
                    $createdTplId = $tmplModel->createTemplate([
                        'document_type_id'    => $typeId,
                        'academic_unit_id'    => $academicUnitId,
                        'name'                => $name,
                        'category_label'      => DocumentTemplate::resolveExplicitCategoryBadge((string) $request->input('category', '')),
                        'description'         => $description,
                        'file_path'           => (string) $uploadedTemplate['rel_path'],
                        'file_name'           => (string) $uploadedTemplate['file_name'],
                        'file_size_kb'        => (int) $uploadedTemplate['file_size_kb'],
                        'change_notes'        => 'Diunggah melalui halaman edit Jenis Dokumen',
                        'system_placeholders' => $extractedPlaceholders,
                        'uploaded_by'         => $uploaderId,
                    ]);
                    AuditLog::log(
                        'CREATE_TEMPLATE',
                        "Menambahkan template surat baru melalui edit Jenis Dokumen: {$name} (v1.0)",
                        null,
                        $uploaderId ?: null,
                        $academicUnitId,
                        [
                            'subtab'           => 'template',
                            'template_id'      => $createdTplId,
                            'document_type_id' => $typeId,
                            'name'             => $name,
                            'version'          => 'v1.0',
                            'file_name'        => (string) $uploadedTemplate['file_name'],
                        ]
                    );
                }
            } catch (\Throwable $e) {
                $this->cleanupStoredTemplate($uploadedTemplate);
                error_log('[DocumentTypeController::update:saveTemplate] ' . $e->getMessage());
                Flash::set('danger', 'Perubahan jenis dokumen tersimpan, tetapi berkas template baru gagal disimpan.');
                $this->redirect('/staff/document-types/' . $typeId . '/edit');
                return;
            }
        }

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

        $beforeType = $typeModel->getTypeWithRoute($typeId, $managedUnitIds);
        if ($beforeType === null || !$typeModel->toggleStatus($typeId, $managedUnitIds)) {
            Flash::set('danger', 'Jenis dokumen tidak ditemukan atau berada di luar kewenangan Anda.');
        } else {
            $beforeActive = (int) ($beforeType['is_active'] ?? 1);
            $afterActive = $beforeActive === 1 ? 0 : 1;
            $typeName = (string) ($beforeType['name'] ?? ('#' . $typeId));
            $statusWord = $afterActive === 1 ? 'Mengaktifkan' : 'Menonaktifkan';
            AuditLog::log(
                'TOGGLE_DOCUMENT_TYPE_STATUS',
                "{$statusWord} jenis dokumen: {$typeName}",
                null,
                (int) ($user['user_id'] ?? $user['id'] ?? 0) ?: null,
                (int) ($beforeType['academic_unit_id'] ?? $user['academic_unit_id'] ?? 0) ?: null,
                [
                    'subtab'           => 'alur_default',
                    'document_type_id' => $typeId,
                    'name'             => $typeName,
                    'is_active_before' => $beforeActive,
                    'is_active_after'  => $afterActive,
                ]
            );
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
            Flash::set('danger', 'Jenis dokumen tidak dapat dihapus karena telah digunakan pada transaksi dokumen atau tiket permintaan dosen.');
            $this->redirect('/staff/document-types');
            return;
        }

        try {
            $deleted = $typeModel->deleteType($typeId, $managedUnitIds);
            if ($deleted) {
                $typeName = (string) ($beforeType['name'] ?? ('#' . $typeId));
                AuditLog::log(
                    'DELETE_DOCUMENT_TYPE',
                    "Menghapus jenis dokumen: {$typeName}",
                    null,
                    (int) ($user['user_id'] ?? $user['id'] ?? 0) ?: null,
                    (int) ($beforeType['academic_unit_id'] ?? $user['academic_unit_id'] ?? 0) ?: null,
                    [
                        'subtab'           => 'alur_default',
                        'document_type_id' => $typeId,
                        'name'             => $typeName,
                        'code'             => (string) ($beforeType['code'] ?? ''),
                    ]
                );
                Flash::set('success', 'Jenis dokumen berhasil dihapus.');
            } else {
                Flash::set('danger', 'Gagal menghapus jenis dokumen.');
            }
        } catch (\Throwable $e) {
            error_log('[DocumentTypeController::destroy] ' . $e->getMessage());
            Flash::set('danger', 'Jenis dokumen tidak dapat dihapus karena masih memiliki keterkaitan data pada sistem.');
        }

        $this->redirect('/staff/document-types');
    }

    /**
     * Validasi alur persetujuan dan kecocokan ketat 1-ke-1 penanda tanda tangan template.
     * - Rute pejabat wajib memiliki minimal 1 langkah Tanda Tangan.
     * - Mengizinkan multi-langkah peran `Dosen` (verifikator maupun penandatangan), menolak duplikasi jabatan struktural.
     * - Memvalidasi keunikan slot `signature_marker` per langkah `Tanda Tangan`.
     * - Memblokir jika berkas `.docx` jalur pejabat tidak memuat `{{nomor_surat}}` atau jika himpunan penanda tanda tangan
     *   pada berkas `.docx` / template aktif DB / `template_markers` tidak cocok 1-ke-1 dengan himpunan `signature_marker` langkah `Tanda Tangan` (atau `{{ttd}}` untuk jalur `dosen`).
     *
     * @param Request $request
     * @param string[]|null $existingActiveTemplateMarkers Penanda dari template aktif di DB (dipakai saat edit tanpa unggah berkas baru).
     * @return string|null Pesan error jika tidak valid, null jika valid.
     */
    public function validateWorkflowStepsAndMarkers(Request $request, ?array $existingActiveTemplateMarkers = null): ?string {
        $reviewScope = strtolower(trim((string) $request->input('review_scope', '')));
        $isDirectDosen = $reviewScope === DocumentType::REVIEW_SCOPE_DOSEN;

        $workflowSteps = array_values((array) $request->input('workflow_steps', []));
        $workflowActions = array_values((array) $request->input('workflow_actions', []));
        $workflowMarkers = array_values((array) $request->input('workflow_markers', []));

        // 1. Validasi duplikasi jabatan struktural (kecualikan peran generik 'Dosen')
        if (!$isDirectDosen && !empty($workflowSteps)) {
            $seen = [];
            foreach ($workflowSteps as $rawStep) {
                $role = trim((string) $rawStep);
                if ($role === '' || $role === DocumentType::NO_TU_REVIEW_LABEL) {
                    continue;
                }
                $key = mb_strtolower($role);
                if ($key === mb_strtolower(DocumentType::ROLE_DOSEN)) {
                    continue;
                }
                if (isset($seen[$key])) {
                    return 'Alur tidak valid: jabatan ganda. Jabatan "' . $role . '" sudah ada di alur ini.';
                }
                $seen[$key] = true;
            }
        }

        // 2. Hitung himpunan slot signature_marker yang diharapkan oleh rute melalui domain helper
        if ($isDirectDosen) {
            $expectedMarkers = [DocumentType::MARKER_SINGLE_TTD];
        } else {
            $normalized = DocumentType::normalizeWorkflowRouteSteps($workflowSteps, $workflowActions, $workflowMarkers);
            if ($normalized['error'] !== null) {
                return $normalized['error'];
            }
            $expectedMarkers = $normalized['expected_markers'];
        }

        // 3. Pindai penanda pada berkas .docx yang diunggah, template aktif DB (saat edit), atau input template_markers
        $hasUploadedDocx = false;
        $sourceMarkers = [];
        $tmpTemplatePath = (string) ($_FILES['template_file']['tmp_name'] ?? '');
        if ($tmpTemplatePath !== '' && (PHP_SAPI === 'cli' ? is_file($tmpTemplatePath) : is_uploaded_file($tmpTemplatePath))) {
            $hasUploadedDocx = true;
            try {
                $sourceMarkers = FileUpload::extractDocxMarkers($tmpTemplatePath);
            } catch (\InvalidArgumentException | \RuntimeException $e) {
                return $e->getMessage();
            }
        }

        $hasDbTemplateMarkers = !$hasUploadedDocx && is_array($existingActiveTemplateMarkers) && $existingActiveTemplateMarkers !== [];
        if ($hasDbTemplateMarkers) {
            $sourceMarkers = $existingActiveTemplateMarkers;
        }

        $templateMarkersInput = trim((string) $request->input('template_markers', ''));
        if (!$hasUploadedDocx && !$hasDbTemplateMarkers && $templateMarkersInput !== '') {
            $sourceMarkers = FileUpload::extractMarkers($templateMarkersInput);
            foreach (array_filter(array_map('trim', explode(',', $templateMarkersInput))) as $rawMarker) {
                if (!in_array($rawMarker, $sourceMarkers, true)) {
                    $sourceMarkers[] = $rawMarker;
                }
            }
        }

        if ($hasUploadedDocx || $hasDbTemplateMarkers || $templateMarkersInput !== '') {
            $effectiveExpected = (!$isDirectDosen && empty($workflowSteps) && empty($expectedMarkers))
                ? ['{{ttd_1}}']
                : $expectedMarkers;
            $requireLetterNumber = $hasUploadedDocx && !$isDirectDosen;
            $markerError = DocumentType::validateDocxMarkersAgainstRoute(
                $sourceMarkers,
                $effectiveExpected,
                $requireLetterNumber
            );
            if ($markerError !== null) {
                return $markerError;
            }
        }

        if (!$isDirectDosen && !empty($workflowSteps) && empty($expectedMarkers)) {
            return 'Alur tidak valid: rute pejabat wajib memiliki minimal 1 langkah Tanda Tangan.';
        }

        return null;
    }

    /**
     * Memindai berkas .docx yang diunggah dan mengembalikan status HTTP beserta payload JSON.
     *
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function extractTemplateUploadPayload(): array {
        $file = $_FILES['template_file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [
                'status'  => 422,
                'payload' => [
                    'success' => false,
                    'error'   => 'Berkas template .docx tidak ditemukan atau gagal diunggah.',
                ],
            ];
        }

        $validation = FileUpload::validateTemplateUpload(
            $file,
            ['docx'],
            FileUpload::MAX_TEMPLATE_SIZE_BYTES,
            PHP_SAPI !== 'cli'
        );
        if (!$validation['success']) {
            return [
                'status'  => 422,
                'payload' => [
                    'success' => false,
                    'error'   => (string) ($validation['error'] ?? 'Format berkas harus .docx.'),
                ],
            ];
        }

        try {
            $markers = FileUpload::extractDocxMarkers((string) ($file['tmp_name'] ?? ''));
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
        $access = $this->evaluateJurusanStaffAccess();
        if (!$access['allowed']) {
            $response->status($access['status'])->json([
                'success' => false,
                'error'   => $access['message'],
                'message' => $access['message'],
            ]);
            return;
        }

        $result = $this->extractTemplateUploadPayload();
        $response->json($result['payload'], $result['status']);
    }

    /**
     * Memvalidasi unggahan opsional $_FILES['template_file'] (.docx) sebelum mutasi Jenis Dokumen.
     *
     * @return array{aborted: bool, file: array<string, mixed>|null}
     */
    private function validateAndStageOptionalDocxTemplate(string $redirectUrl): array {
        $templateFile = $_FILES['template_file'] ?? null;
        $hasAttempt = is_array($templateFile)
            && (int) ($templateFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (!$hasAttempt) {
            return ['aborted' => false, 'file' => null];
        }

        $validation = FileUpload::validateTemplateUpload(
            $templateFile,
            ['docx'],
            FileUpload::MAX_TEMPLATE_SIZE_BYTES,
            PHP_SAPI !== 'cli'
        );
        if (!$validation['success']) {
            Flash::set('danger', (string) ($validation['error'] ?? 'Berkas template tidak valid.'));
            $this->redirect($redirectUrl);
            return ['aborted' => true, 'file' => null];
        }

        return ['aborted' => false, 'file' => $templateFile];
    }

    /**
     * Menyimpan berkas template .docx yang telah tervalidasi ke penyimpanan non-publik.
     *
     * @param array<string, mixed>|null $templateFile
     * @return array<string, mixed>|null
     */
    private function persistStagedDocxTemplate(?array $templateFile, string $redirectUrl): ?array {
        if ($templateFile === null) {
            return null;
        }

        $uploaded = FileUpload::handleTemplateUpload(
            $templateFile,
            ['docx'],
            FileUpload::MAX_TEMPLATE_SIZE_BYTES,
            PHP_SAPI !== 'cli'
        );
        if (!$uploaded['success']) {
            Flash::set('danger', (string) ($uploaded['error'] ?? 'Gagal menyimpan berkas template ke penyimpanan.'));
            $this->redirect($redirectUrl);
            return null;
        }

        return $uploaded;
    }

    /**
     * @param array<string, mixed>|null $uploadedTemplate
     */
    private function cleanupStoredTemplate(?array $uploadedTemplate): void {
        if ($uploadedTemplate !== null && !empty($uploadedTemplate['rel_path'])) {
            FileUpload::deleteStoredFile((string) $uploadedTemplate['rel_path']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRulesPayloadWithScannedMarkers(Request $request, ?string $scannedPlaceholdersJson): array {
        $rulesPayload = $this->extractRulesPayload($request);
        if ($scannedPlaceholdersJson !== null) {
            $rulesPayload['system_placeholders'] = $scannedPlaceholdersJson;
        }
        return $rulesPayload;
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
