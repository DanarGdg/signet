<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Helpers\AuditLog;
use App\Helpers\FileUpload;
use App\Helpers\Flash;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;
use App\Models\DocumentType;
use App\Models\Notification;
use App\Models\StaffSubmission;
use App\Models\User;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Controller untuk Staff TU:
 * Menangani Manajemen Template Surat Staff TU (Upload, Histori Versi, dan Aktivasi Versi Berkas).
 * Sesuai Desain Figma Wrapper #276:414 & #268:794, ADR 0003, dan ADR 0008.
 */
class TemplateController extends Controller {
    private const MAX_INT32 = 2147483647;

    /**
     * Katalog template surat Staff TU (Figma #276:414)
     */
    public function index(Request $request, Response $response): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }

        $search = $request->input('search');
        $category = $request->input('category');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;

        $unitId = $this->resolveStaffUnitId($user);
        $isStaffKeuangan = User::isStaffKeuangan($user);

        $templateModel = new DocumentTemplate();
        $unitName = trim((string) ($user['unit_name'] ?? $user['academic_unit_name'] ?? ''));
        if ($unitName === '' && $unitId > 0) {
            $unitName = $templateModel->getAcademicUnitNameById($unitId) ?? '';
        }

        $paginated = $templateModel->getStaffTemplatesPaginated($search, $category, $unitId, $page, $perPage, $isStaffKeuangan);

        $eligibleDocTypes = [];
        if (!$isStaffKeuangan && $unitId > 0) {
            $eligibleDocTypes = $this->getEligiblePejabatDocTypes($unitId);
        }

        $this->render('staff.templates.index', [
            'title'             => 'Template Surat',
            'breadcrumbs'       => ['Template Surat' => null],
            'templates'         => $paginated['items'],
            'search'            => $search,
            'category'          => $category ?? 'Semua',
            'unitName'          => $unitName,
            'canCreateTemplate' => !$isStaffKeuangan,
            'eligibleDocTypes'  => $eligibleDocTypes,
            'pagination'        => [
                'page'        => $paginated['page'],
                'per_page'    => $paginated['per_page'],
                'total'       => $paginated['total'],
                'total_pages' => $paginated['total_pages'],
            ],
        ], 'staff');
    }

    /**
     * Tampilkan riwayat versi update template surat (Figma #268:794)
     */
    public function versions(Request $request, Response $response, string $id): void {
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id);
        if ($resolved === null) {
            return;
        }
        $templateId = $resolved['templateId'];
        $template = $resolved['template'];
        $templateModel = new DocumentTemplate();
        $versions = $templateModel->getVersions($templateId);
        $isStaffKeuangan = User::isStaffKeuangan($resolved['user']);
        $canEditTemplate = $templateModel->staffCanEditTemplate($templateId, $resolved['staff_unit_id'], $isStaffKeuangan);

        $this->render('staff.templates.versions', [
            'title'             => 'Riwayat Versi',
            'breadcrumbs'       => [
                ['label' => 'Template Surat', 'url' => '/staff/templates'],
                ['label' => 'Riwayat Versi', 'url' => null],
            ],
            'template'          => $template,
            'versions'          => $versions,
            'templateId'        => $templateId,
            'canManageTemplate' => $canEditTemplate,
            'canEditTemplate'   => $canEditTemplate,
        ], 'staff');
    }

    /**
     * Tambah template surat baru (Modal Tambah Template - Figma #278:2380)
     */
    public function upload(Request $request, Response $response): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }
        if (User::isStaffKeuangan($user)) {
            $this->renderKeuanganReadOnlyForbidden($response);
            return;
        }

        $name = trim((string) $request->input('name', ''));
        $category = trim((string) $request->input('category', ''));
        $notes = trim((string) $request->input('notes', ''));
        $categoryLabel = DocumentTemplate::resolveExplicitCategoryBadge($category);

        if (empty($name)) {
            Flash::set('danger', 'Nama template surat tidak boleh kosong.');
            $this->redirect('/staff/templates');
            return;
        }

        $userId = (int) $user['id'];
        $academicUnitId = $this->resolveStaffUnitId($user);
        if ($academicUnitId <= 0) {
            Flash::set('danger', 'Unit akademik akun Staff TU belum terkonfigurasi.');
            $this->redirect('/staff/templates');
            return;
        }

        // Wajib pilih Jenis Dokumen (jalur pejabat) secara eksplisit dalam cakupan unit Staff TU
        $requestedDocTypeId = (int) $request->input('document_type_id', 0);
        if ($requestedDocTypeId <= 0) {
            Flash::set('danger', 'Jenis dokumen wajib dipilih sebelum menyimpan template surat.');
            $this->redirect('/staff/templates');
            return;
        }

        $eligibleTypes = $this->getEligiblePejabatDocTypes($academicUnitId);
        $selectedDocType = null;
        foreach ($eligibleTypes as $dt) {
            if ((int) ($dt['id'] ?? 0) === $requestedDocTypeId) {
                $selectedDocType = $dt;
                break;
            }
        }
        if ($selectedDocType === null) {
            Flash::set('danger', 'Jenis dokumen tidak valid atau berada di luar cakupan unit akademik Anda.');
            $this->redirect('/staff/templates');
            return;
        }
        $docTypeId = (int) $selectedDocType['id'];

        $uploaded = $this->storeUploadedTemplateFile(
            '/staff/templates',
            'Berkas template wajib diunggah. Silakan pilih file template terlebih dahulu.',
            'Gagal menyimpan berkas template ke penyimpanan.'
        );
        if ($uploaded === null) {
            return;
        }

        $markerError = $this->validateUploadedTemplateDocxMarkers($uploaded['rel_path'], $selectedDocType);
        if ($markerError !== null) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            Flash::set('danger', $markerError);
            $this->redirect('/staff/templates');
            return;
        }

        $previewPdf = $this->storeOptionalPreviewPdfFile('/staff/templates');
        if ($previewPdf === false) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            return;
        }
        $previewPdfPath = is_array($previewPdf) ? $previewPdf['rel_path'] : null;

        if ($categoryLabel === null && !empty($selectedDocType['category_badge'])) {
            $categoryLabel = DocumentTemplate::resolveExplicitCategoryBadge((string) $selectedDocType['category_badge']);
        }

        $systemPlaceholders = FileUpload::extractDocxPlaceholdersJson($uploaded['rel_path']);
        $templateModel = new DocumentTemplate();
        try {
            $newTemplateId = $templateModel->createTemplate([
                'document_type_id'    => $docTypeId,
                'academic_unit_id'    => $academicUnitId,
                'name'                => $name,
                'category_label'      => $categoryLabel,
                'description'         => $notes ?: 'Petunjuk pengisian untuk ' . $name,
                'file_path'           => $uploaded['rel_path'],
                'preview_pdf_path'    => $previewPdfPath,
                'file_name'           => $uploaded['file_name'],
                'file_size_kb'        => $uploaded['file_size_kb'],
                'change_notes'        => $notes ?: 'Versi rilis perdana',
                'system_placeholders' => $systemPlaceholders,
                'uploaded_by'         => $userId,
            ]);
        } catch (\Throwable $e) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            if ($previewPdfPath !== null) {
                FileUpload::deleteStoredFile($previewPdfPath);
            }
            error_log('[TemplateController::upload] ' . $e->getMessage());
            Flash::set('danger', 'Gagal menyimpan metadata template surat.');
            $this->redirect('/staff/templates');
            return;
        }

        AuditLog::log(
            'CREATE_TEMPLATE',
            "Menambahkan template surat baru: {$name} (v1.0)",
            null,
            $userId,
            $academicUnitId,
            [
                'subtab'           => 'template',
                'template_id'      => $newTemplateId,
                'document_type_id' => $docTypeId,
                'name'             => $name,
                'version'          => 'v1.0',
                'file_name'        => $uploaded['file_name'],
            ]
        );

        if ((string) $request->input('notify_staff', '') === '1') {
            $this->notifyTemplateScopeStaff(
                $templateModel,
                $academicUnitId,
                $userId,
                'Template Surat Baru Ditambahkan',
                'Template surat "' . $name . '" (v1.0) telah ditambahkan dan siap digunakan.'
            );
        }

        Flash::set('success', 'Template surat "' . $name . '" (v1.0) berhasil ditambahkan.');
        $this->redirect('/staff/templates');
    }

    /**
     * Unggah versi baru template surat (Modal Unggah Versi Baru - Figma #281:4669)
     */
    public function uploadVersion(Request $request, Response $response, string $id): void {
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id, false, true);
        if ($resolved === null) {
            return;
        }
        $templateId = $resolved['templateId'];
        $user = $resolved['user'];
        $template = $resolved['template'];

        $notes = trim((string) $request->input('change_notes', ''));

        if (empty($notes)) {
            Flash::set('danger', 'Catatan perubahan wajib diisi sebelum mengunggah versi baru.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

        $userId = (int) $user['id'];

        $uploaded = $this->storeUploadedTemplateFile(
            '/staff/templates/' . $templateId . '/versions',
            'Berkas template versi baru wajib diunggah.',
            'Gagal menyimpan berkas versi template ke penyimpanan.'
        );
        if ($uploaded === null) {
            return;
        }

        $docTypeId = (int) ($template['document_type_id'] ?? 0);
        if ($docTypeId > 0) {
            $docType = (new DocumentType())->find($docTypeId);
            if (is_array($docType)) {
                $markerError = $this->validateUploadedTemplateDocxMarkers($uploaded['rel_path'], $docType);
                if ($markerError !== null) {
                    FileUpload::deleteStoredFile($uploaded['rel_path']);
                    Flash::set('danger', $markerError);
                    $this->redirect('/staff/templates/' . $templateId . '/versions');
                    return;
                }
            }
        }

        $previewPdf = $this->storeOptionalPreviewPdfFile('/staff/templates/' . $templateId . '/versions');
        if ($previewPdf === false) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            return;
        }
        $previewPdfPath = is_array($previewPdf) ? $previewPdf['rel_path'] : null;

        $systemPlaceholders = FileUpload::extractDocxPlaceholdersJson($uploaded['rel_path']);
        $templateModel = new DocumentTemplate();

        // Simpan versi baru dan aktifkan secara atomik dalam satu transaksi DB
        try {
            $created = $templateModel->addAndActivateVersion($templateId, [
                'file_path'           => $uploaded['rel_path'],
                'preview_pdf_path'    => $previewPdfPath,
                'file_name'           => $uploaded['file_name'],
                'file_size_kb'        => $uploaded['file_size_kb'],
                'change_notes'        => $notes,
                'system_placeholders' => $systemPlaceholders,
                'uploaded_by'         => $userId,
            ]);
            $savedVersionString = $created['version_string'];
            $savedVersionId = (int) $created['version_id'];
        } catch (\Throwable $e) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            if ($previewPdfPath !== null) {
                FileUpload::deleteStoredFile($previewPdfPath);
            }
            error_log('[TemplateController::uploadVersion] ' . $e->getMessage());
            Flash::set('danger', 'Gagal menyimpan versi template baru.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

        $auditUnitId = !empty($template['academic_unit_id'])
            ? (int) $template['academic_unit_id']
            : (int) $resolved['staff_unit_id'];
        $tplDisplayName = trim((string) ($template['name'] ?? 'Template Surat'));
        AuditLog::log(
            'UPLOAD_TEMPLATE_VERSION',
            "Mengunggah versi baru template surat \"{$tplDisplayName}\" ({$savedVersionString})",
            null,
            $userId,
            $auditUnitId ?: null,
            [
                'subtab'         => 'template',
                'template_id'    => $templateId,
                'version_id'     => $savedVersionId,
                'version_string' => $savedVersionString,
                'file_name'      => $uploaded['file_name'],
                'change_notes'   => $notes,
            ]
        );

        if ((string) $request->input('notify_staff', '') === '1') {
            $notifyUnitId = !empty($template['academic_unit_id'])
                ? (int) $template['academic_unit_id']
                : (int) $resolved['staff_unit_id'];
            $tplDisplayName = trim((string) ($template['name'] ?? 'Template Surat'));
            $this->notifyTemplateScopeStaff(
                $templateModel,
                $notifyUnitId,
                $userId,
                'Versi Baru Template Surat Tersedia',
                'Template surat "' . $tplDisplayName . '" diperbarui ke ' . $savedVersionString . '. Catatan: ' . $notes
            );
        }

        Flash::set('success', 'Versi baru (' . $savedVersionString . ') berhasil diunggah dan dijadikan versi aktif.');
        $this->redirect('/staff/templates/' . $templateId . '/versions');
    }

    /**
     * Jadikan versi tertentu sebagai versi aktif (Figma #268:936)
     */
    public function activateVersion(Request $request, Response $response, string $id, string $versionId): void {
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id, false, true);
        if ($resolved === null) {
            return;
        }
        $templateId = $resolved['templateId'];

        $verId = $this->parsePositiveInt32Id($versionId);
        if ($verId === null) {
            Flash::set('danger', 'ID versi template tidak valid.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

        $templateModel = new DocumentTemplate();
        $success = $templateModel->activateVersion($templateId, $verId);

        if ($success) {
            $verRow = (new DocumentTemplateVersion())->findById($verId);
            $verLabel = (string) ($verRow['version_string'] ?? ('#' . $verId));
            $tplName = trim((string) ($resolved['template']['name'] ?? 'Template Surat'));
            $auditUnitId = !empty($resolved['template']['academic_unit_id'])
                ? (int) $resolved['template']['academic_unit_id']
                : (int) $resolved['staff_unit_id'];
            AuditLog::log(
                'ACTIVATE_TEMPLATE_VERSION',
                "Mengaktifkan versi {$verLabel} pada template surat \"{$tplName}\"",
                null,
                (int) ($resolved['user']['id'] ?? 0) ?: null,
                $auditUnitId ?: null,
                [
                    'subtab'         => 'template',
                    'template_id'    => $templateId,
                    'version_id'     => $verId,
                    'version_string' => $verLabel,
                ]
            );
            Flash::set('success', 'Versi berhasil diaktifkan sebagai acuan template resmi.');
        } else {
            Flash::set('danger', 'Gagal mengaktifkan versi template.');
        }

        $this->redirect('/staff/templates/' . $templateId . '/versions');
    }

    /**
     * Memperbarui metadata template surat (Nama, Jenis Dokumen, Kategori, Petunjuk, Status, dan PDF Pratinjau opsional).
     */
    public function update(Request $request, Response $response, string $id): void {
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id, false, true);
        if ($resolved === null) {
            return;
        }
        $templateId = $resolved['templateId'];
        $user = $resolved['user'];
        $template = $resolved['template'];
        $staffUnitId = (int) $resolved['staff_unit_id'];

        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            Flash::set('danger', 'Nama template surat tidak boleh kosong.');
            $this->redirect('/staff/templates');
            return;
        }

        $requestedDocTypeId = (int) $request->input('document_type_id', (int) ($template['document_type_id'] ?? 0));
        $templateUnitId = !empty($template['academic_unit_id']) ? (int) $template['academic_unit_id'] : 0;
        $templateUnitType = strtolower(trim((string) ($template['academic_unit_type'] ?? '')));
        $scopeUnitId = $templateUnitId > 0 ? $templateUnitId : $staffUnitId;
        $eligibleTypes = $this->getEligiblePejabatDocTypes($scopeUnitId);
        if ($templateUnitType === 'jurusan' && $templateUnitId > 0) {
            $eligibleTypes = array_values(array_filter(
                $eligibleTypes,
                static fn (array $dt): bool => empty($dt['academic_unit_id']) || (int) $dt['academic_unit_id'] === $templateUnitId
            ));
        }
        $selectedDocType = null;
        foreach ($eligibleTypes as $dt) {
            if ((int) ($dt['id'] ?? 0) === $requestedDocTypeId) {
                $selectedDocType = $dt;
                break;
            }
        }
        if ($selectedDocType === null && $requestedDocTypeId === (int) ($template['document_type_id'] ?? 0)) {
            $existingType = (new DocumentType())->find($requestedDocTypeId) ?: null;
            if ($existingType !== null) {
                $existingTypeUnitId = !empty($existingType['academic_unit_id']) ? (int) $existingType['academic_unit_id'] : null;
                if ($templateUnitType !== 'jurusan' || $existingTypeUnitId === null || $existingTypeUnitId === $templateUnitId) {
                    $selectedDocType = $existingType;
                }
            }
        }
        if ($selectedDocType === null) {
            $response->setStatusCode(403);
            Flash::set(
                'danger',
                $templateUnitType === 'jurusan'
                    ? 'Akses ditolak: Template tingkat jurusan hanya dapat menggunakan Jenis Dokumen berlingkup jurusan terkait atau global.'
                    : 'Jenis dokumen tidak valid atau berada di luar cakupan unit akademik Anda.'
            );
            $this->redirect('/staff/templates');
            return;
        }

        $category = trim((string) $request->input('category', ''));
        $categoryLabel = DocumentTemplate::resolveExplicitCategoryBadge($category);
        if ($categoryLabel === null && !empty($selectedDocType['category_badge'])) {
            $categoryLabel = DocumentTemplate::resolveExplicitCategoryBadge((string) $selectedDocType['category_badge']);
        }
        $description = trim((string) $request->input('description', ''));
        $templateModel = new DocumentTemplate();
        $canToggleActive = $templateModel->staffCanToggleTemplateActive(
            $templateId,
            $staffUnitId,
            User::isStaffKeuangan($user)
        );
        $currentIsActive = (int) ($template['is_active'] ?? 1);
        $rawIsActive = $request->input('is_active', null);
        if ($rawIsActive === null) {
            $isActive = $currentIsActive;
        } else {
            $requestedIsActive = (string) $rawIsActive === '1' ? 1 : 0;
            if (!$canToggleActive && $requestedIsActive !== $currentIsActive) {
                $response->setStatusCode(403);
                Flash::set('danger', 'Akses ditolak: Anda tidak berwenang mengubah status aktif/nonaktif template tingkat jurusan.');
                $this->redirect('/staff/templates');
                return;
            }
            $isActive = $requestedIsActive;
        }

        $previewPdf = $this->storeOptionalPreviewPdfFile('/staff/templates');
        if ($previewPdf === false) {
            return;
        }

        $updateData = [
            'name'             => $name,
            'document_type_id' => (int) $selectedDocType['id'],
            'category_label'   => $categoryLabel,
            'description'      => $description !== '' ? $description : ('Petunjuk pengisian untuk ' . $name),
            'is_active'        => $isActive,
            'uploaded_by'      => (int) $user['id'],
        ];

        $oldPreviewPath = trim((string) ($template['preview_pdf_path'] ?? ''));
        $newPreviewPath = is_array($previewPdf) ? $previewPdf['rel_path'] : null;
        if ($newPreviewPath !== null) {
            $updateData['preview_pdf_path'] = $newPreviewPath;
        }

        try {
            $templateModel->updateTemplateMetadata($templateId, $updateData);
        } catch (\Throwable $e) {
            if ($newPreviewPath !== null) {
                FileUpload::deleteStoredFile($newPreviewPath);
            }
            error_log('[TemplateController::update] ' . $e->getMessage());
            Flash::set('danger', 'Gagal memperbarui template surat.');
            $this->redirect('/staff/templates');
            return;
        }

        if ($newPreviewPath !== null && $oldPreviewPath !== '' && $oldPreviewPath !== $newPreviewPath) {
            FileUpload::deleteStoredFile($oldPreviewPath);
        }

        $auditUnitId = !empty($template['academic_unit_id']) ? (int) $template['academic_unit_id'] : $staffUnitId;
        AuditLog::log(
            'UPDATE_TEMPLATE',
            "Memperbarui template surat: {$name}",
            null,
            (int) $user['id'],
            $auditUnitId ?: null,
            [
                'subtab'           => 'template',
                'template_id'      => $templateId,
                'document_type_id' => (int) $selectedDocType['id'],
                'name'             => $name,
                'is_active'        => $isActive,
                'preview_updated'  => $newPreviewPath !== null,
            ]
        );

        Flash::set('success', 'Template surat "' . $name . '" berhasil diperbarui.');
        $this->redirect('/staff/templates');
    }

    /**
     * Menghapus template surat beserta riwayat versi dan berkas fisiknya yang tidak dirujuk template lain.
     */
    public function delete(Request $request, Response $response, string $id): void {
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id, false, true, true);
        if ($resolved === null) {
            return;
        }
        $templateId = $resolved['templateId'];
        $user = $resolved['user'];
        $template = $resolved['template'];
        $staffUnitId = (int) $resolved['staff_unit_id'];

        $templateModel = new DocumentTemplate();
        try {
            $deleted = $templateModel->deleteTemplate($templateId);
        } catch (\Throwable $e) {
            error_log('[TemplateController::delete] ' . $e->getMessage());
            Flash::set('danger', 'Gagal menghapus template surat karena masih terkait dengan data lain.');
            $this->redirect('/staff/templates');
            return;
        }

        if ($deleted === null) {
            Flash::set('danger', 'Template surat tidak ditemukan.');
            $this->redirect('/staff/templates');
            return;
        }

        foreach ($deleted['paths'] as $path) {
            FileUpload::deleteStoredFile($path);
        }

        $tplName = $deleted['name'] !== '' ? $deleted['name'] : (string) ($template['name'] ?? 'Template Surat');
        $auditUnitId = !empty($template['academic_unit_id']) ? (int) $template['academic_unit_id'] : $staffUnitId;
        AuditLog::log(
            'DELETE_TEMPLATE',
            "Menghapus template surat: {$tplName}",
            null,
            (int) $user['id'],
            $auditUnitId ?: null,
            [
                'subtab'      => 'template',
                'template_id' => $templateId,
                'name'        => $tplName,
            ]
        );

        Flash::set('success', 'Template surat "' . $tplName . '" berhasil dihapus.');
        $this->redirect('/staff/templates');
    }

    /**
     * Pratinjau PDF template berkas aktif (inline)
     */
    public function preview(Request $request, Response $response, string $id): void {
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id, true);
        if ($resolved === null) {
            return;
        }
        $template = $resolved['template'];

        $previewPath = trim((string) ($template['preview_pdf_path'] ?? ''));
        $primaryPath = trim((string) ($template['file_path'] ?? ''));

        $targetPath = null;
        if ($previewPath !== '' && resolve_stored_file_path($previewPath) !== null) {
            $targetPath = $previewPath;
        } elseif ($primaryPath !== '' && strtolower(pathinfo($primaryPath, PATHINFO_EXTENSION)) === 'pdf') {
            $targetPath = $primaryPath;
        }

        if ($targetPath === null) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $fileName = trim((string) ($template['preview_pdf_name'] ?? ''));
        if ($fileName === '') {
            $fileName = basename($targetPath);
        }
        $this->streamTemplateFile($response, $targetPath, $fileName, 'preview-template', true);
    }

    /**
     * Download template berkas aktif (default DOCX/file utama, atau PDF jika ?format=pdf)
     */
    public function download(Request $request, Response $response, string $id): void {
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id, true);
        if ($resolved === null) {
            return;
        }
        $template = $resolved['template'];
        $requestedFormat = strtolower(trim((string) $request->input('format', '')));

        if ($requestedFormat === 'pdf') {
            $previewPath = trim((string) ($template['preview_pdf_path'] ?? ''));
            $primaryPath = trim((string) ($template['file_path'] ?? ''));
            $targetPath = ($previewPath !== '' && resolve_stored_file_path($previewPath) !== null)
                ? $previewPath
                : (strtolower(pathinfo($primaryPath, PATHINFO_EXTENSION)) === 'pdf' ? $primaryPath : '');
            $fileName = $targetPath !== '' ? basename($targetPath) : 'template-surat.pdf';
            $this->streamTemplateFile($response, $targetPath !== '' ? $targetPath : null, $fileName, 'template-surat');
            return;
        }

        $storedPath = isset($template['file_path']) ? (string) $template['file_path'] : null;
        $fileName = trim((string) ($template['file_name'] ?? ''));
        if ($fileName === '' && $storedPath !== null) {
            $fileName = basename($storedPath);
        }
        $this->streamTemplateFile($response, $storedPath, $fileName, 'template-surat');
    }

    /**
     * Download versi template tertentu
     */
    public function downloadVersion(Request $request, Response $response, string $id, string $versionId): void {
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id, true);
        if ($resolved === null) {
            return;
        }
        $templateId = $resolved['templateId'];
        $verId = $this->parsePositiveInt32Id($versionId);
        if ($verId === null) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $verModel = new DocumentTemplateVersion();
        $ver = $verModel->findById($verId);

        if (!$ver || (int) ($ver['template_id'] ?? 0) !== $templateId) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $storedPath = isset($ver['file_path']) ? (string) $ver['file_path'] : null;
        $fileName = trim((string) ($ver['file_name'] ?? ''));
        $this->streamTemplateFile($response, $storedPath, $fileName, 'template-surat-v' . $versionId);
    }

    private function renderKeuanganReadOnlyForbidden(Response $response): void {
        $response->setStatusCode(403);
        $this->render('errors.403', [
            'message' => 'Akses ditolak: Staff TU Keuangan hanya memiliki akses lihat dan unduh pada Template Surat.',
        ], 'none');
    }

    /**
     * Daftar Jenis Dokumen aktif bertipe pejabat dalam cakupan unit Staff TU untuk dropdown Tambah Template.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getEligiblePejabatDocTypes(int $academicUnitId): array {
        $docTypeModel = new DocumentType();
        $scoped = $docTypeModel->getActiveTypesForStaffUnit($academicUnitId);
        $eligible = [];
        foreach ($scoped as $dt) {
            if (DocumentType::resolveCategory($dt) !== DocumentType::CATEGORY_PEJABAT) {
                continue;
            }
            $dt['category_badge'] = !empty($dt['functional_category'])
                ? (string) $dt['functional_category']
                : DocumentTemplate::resolveCategoryBadge((string) ($dt['name'] ?? ''), (string) ($dt['category'] ?? ''));
            $dt['academic_unit_type'] = !empty($dt['academic_unit_id'])
                ? strtolower(trim((string) ($dt['academic_unit_type'] ?? '')))
                : 'global';
            $eligible[] = $dt;
        }
        return $eligible;
    }

    /**
     * Memvalidasi penanda sistem berkas .docx yang diunggah terhadap rute Jenis Dokumen terkait
     * (kecocokan 1-ke-1 penanda {{ttd_*}} per ADR-0016 & kewajiban {{nomor_surat}} untuk jalur pejabat).
     *
     * @param array<string, mixed> $docType
     */
    private function validateUploadedTemplateDocxMarkers(string $relativePath, array $docType): ?string {
        if (strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)) !== 'docx') {
            return null;
        }
        $absPath = rtrim(BASE_PATH, '/\\') . '/' . ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!is_file($absPath)) {
            return 'Berkas template .docx tidak ditemukan untuk pemindaian penanda.';
        }

        try {
            $sourceMarkers = FileUpload::extractDocxMarkers($absPath);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return $e->getMessage();
        }

        $docTypeModel = new DocumentType();
        $expectedSigMarkers = $docTypeModel->getExpectedSignatureMarkers($docType);
        $isPejabat = DocumentType::resolveCategory($docType) === DocumentType::CATEGORY_PEJABAT;
        $requireLetterNumber = $isPejabat || !empty($docType['requires_letter_number']);

        return DocumentType::validateDocxMarkersAgainstRoute(
            $sourceMarkers,
            $expectedSigMarkers,
            $requireLetterNumber
        );
    }

    /**
     * Menyelesaikan ID Unit Akademik Staff TU (fail-closed: 0 jika belum terhubung).
     *
     * @param array<string, mixed> $user
     */
    private function resolveStaffUnitId(array $user): int {
        $unitId = isset($user['academic_unit_id']) ? (int) $user['academic_unit_id'] : 0;
        if ($unitId > 0) {
            return $unitId;
        }
        $ctx = (new StaffSubmission())->staffContext((int) ($user['id'] ?? 0));
        return (int) ($ctx['unit_id'] ?? 0);
    }

    /**
     * Memastikan ID template valid (INT32) dan pengguna berhak mengakses/mengelola template
     * dalam lingkup unit akademiknya (ADR-0010 & ADR-0013).
     *
     * @return array{user: array<string, mixed>, template: array<string, mixed>, templateId: int, staff_unit_id: int}|null
     */
    private function resolveAuthorizedTemplate(
        Request $request,
        Response $response,
        string|int $rawId,
        bool $isDownload = false,
        bool $requireManage = false,
        bool $requireDelete = false
    ): ?array {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return null;
        }

        $templateId = $this->parsePositiveInt32Id((string) $rawId);
        if ($templateId === null) {
            if ($isDownload) {
                $response->setStatusCode(404);
                $this->render('errors.404', [], 'none');
            } else {
                Flash::set('danger', 'ID template tidak valid.');
                $this->redirect('/staff/templates');
            }
            return null;
        }

        $templateModel = new DocumentTemplate();
        $template = $templateModel->getDetailsById($templateId, null, $isDownload);
        if (!$template) {
            if ($isDownload) {
                $response->setStatusCode(404);
                $this->render('errors.404', [], 'none');
            } else {
                Flash::set('danger', 'Template tidak ditemukan.');
                $this->redirect('/staff/templates');
            }
            return null;
        }

        $staffUnitId = $this->resolveStaffUnitId($user);
        $isStaffKeuangan = User::isStaffKeuangan($user);
        if (($requireManage || $requireDelete) && $isStaffKeuangan) {
            $this->renderKeuanganReadOnlyForbidden($response);
            return null;
        }

        if ($requireDelete) {
            $allowed = $templateModel->staffCanDeleteTemplate($templateId, $staffUnitId, $isStaffKeuangan);
        } elseif ($requireManage) {
            $allowed = $templateModel->staffCanEditTemplate($templateId, $staffUnitId, $isStaffKeuangan);
        } else {
            $allowed = $templateModel->staffCanAccessTemplate($templateId, $staffUnitId);
        }

        if (!$allowed) {
            $response->setStatusCode(403);
            if ($isDownload) {
                $this->render('errors.403', [], 'none');
            } else {
                Flash::set(
                    'danger',
                    $requireDelete
                        ? 'Akses ditolak: Anda tidak berwenang menghapus template ini.'
                        : ($requireManage
                            ? 'Akses ditolak: Anda tidak berwenang memodifikasi atau mengaktifkan versi template ini.'
                            : 'Akses ditolak: Template berada di luar lingkup unit akademik Anda.')
                );
                $this->redirect('/staff/templates');
            }
            return null;
        }

        return [
            'user'          => $user,
            'template'      => $template,
            'templateId'    => $templateId,
            'staff_unit_id' => $staffUnitId,
        ];
    }

    private function parsePositiveInt32Id(string $raw): ?int {
        $trimmed = trim($raw);
        if ($trimmed === '' || !ctype_digit($trimmed)) {
            return null;
        }
        $val = (int) $trimmed;
        if ($val <= 0 || $val > self::MAX_INT32) {
            return null;
        }
        return $val;
    }

    /**
     * Memvalidasi dan menyimpan berkas template unggahan (.docx / .pdf) ke penyimpanan non-publik
     * dengan nama berkas unik yang aman.
     *
     * @return array{rel_path:string, file_name:string, file_size_kb:int}|null
     */
    private function storeUploadedTemplateFile(string $redirectUrl, string $emptyMsg, string $failMsg): ?array {
        $file = $_FILES['template_file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Flash::set('danger', $emptyMsg);
            $this->redirect($redirectUrl);
            return null;
        }

        $uploaded = FileUpload::handleTemplateUpload(
            $file,
            ['docx', 'pdf'],
            FileUpload::MAX_TEMPLATE_SIZE_BYTES,
            PHP_SAPI !== 'cli'
        );
        if (!$uploaded['success']) {
            Flash::set('danger', (string) ($uploaded['error'] ?? $failMsg));
            $this->redirect($redirectUrl);
            return null;
        }

        return [
            'rel_path'     => (string) $uploaded['rel_path'],
            'file_name'    => (string) $uploaded['file_name'],
            'file_size_kb' => (int) $uploaded['file_size_kb'],
        ];
    }

    /**
     * Memvalidasi dan menyimpan berkas pratinjau PDF opsional ($_FILES['preview_pdf_file']).
     * Mengembalikan null jika tidak ada berkas yang diunggah, array hasil jika berhasil,
     * atau false jika unggahan gagal validasi (flash & redirect sudah diset).
     *
     * @return array{rel_path:string, file_name:string, file_size_kb:int}|null|false
     */
    private function storeOptionalPreviewPdfFile(string $redirectUrl): array|null|false {
        $file = $_FILES['preview_pdf_file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $uploaded = FileUpload::handleTemplateUpload(
            $file,
            ['pdf'],
            FileUpload::MAX_TEMPLATE_SIZE_BYTES,
            PHP_SAPI !== 'cli'
        );
        if (!$uploaded['success']) {
            Flash::set('danger', 'Pratinjau PDF tidak valid: ' . (string) ($uploaded['error'] ?? 'Gagal mengunggah berkas PDF.'));
            $this->redirect($redirectUrl);
            return false;
        }

        return [
            'rel_path'     => (string) $uploaded['rel_path'],
            'file_name'    => (string) $uploaded['file_name'],
            'file_size_kb' => (int) $uploaded['file_size_kb'],
        ];
    }

    /**
     * Mengirimkan berkas template (PDF/DOCX) dengan MIME, ekstensi, dan header Content-Disposition yang akurat,
     * atau HTTP 404 jika berkas fisik hilang.
     */
    private function streamTemplateFile(
        Response $response,
        ?string $storedPath,
        string $fileName,
        string $fallbackStem = 'template-surat',
        bool $inline = false
    ): void {
        $filePath = resolve_stored_file_path($storedPath);
        if (!$filePath) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $actualExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $descriptor = DocumentTemplate::describeFileExtension($actualExt);
        $mimeType = $descriptor['mime_type'];
        $disposition = ($inline && $descriptor['inline_preview']) ? 'inline' : 'attachment';

        $sanitizedName = $this->sanitizeDownloadFileName($fileName, $actualExt, $fallbackStem);

        $headers = [
            'Content-Type: ' . $mimeType,
            'Content-Disposition: ' . $disposition . '; filename="' . $sanitizedName . '"',
            'Content-Length: ' . filesize($filePath),
            'Pragma: ' . ($disposition === 'inline' ? 'public' : 'no-cache'),
            'Expires: 0',
        ];

        $this->emitFileResponse($filePath, $headers);
    }

    /**
     * Membersihkan nama berkas untuk header Content-Disposition dan menyelaraskan ekstensi aktual berkas.
     */
    private function sanitizeDownloadFileName(string $rawName, string $actualExt, string $fallbackStem): string {
        $base = basename(str_replace('\\', '/', $rawName));
        $clean = (string) preg_replace('/[\x00-\x1F\x7F"\\\\\/;]+/', '', $base);
        $clean = trim($clean, ". \t\n\r\0\x0B");

        if ($clean === '') {
            $clean = $fallbackStem . ($actualExt !== '' ? '.' . $actualExt : '');
        } elseif ($actualExt !== '') {
            $nameExt = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
            if ($nameExt === '') {
                $clean .= '.' . $actualExt;
            } elseif (in_array($actualExt, ['pdf', 'docx'], true) && $nameExt !== $actualExt) {
                $stem = pathinfo($clean, PATHINFO_FILENAME);
                $clean = ($stem !== '' ? $stem : $fallbackStem) . '.' . $actualExt;
            }
        }

        return $clean !== '' ? $clean : ($fallbackStem . ($actualExt !== '' ? '.' . $actualExt : ''));
    }

    /**
     * Mengirim notifikasi in-app ke rekan Staff TU dalam lingkup akses template ketika checkbox notify_staff aktif.
     */
    private function notifyTemplateScopeStaff(
        DocumentTemplate $templateModel,
        int $academicUnitId,
        int $actorUserId,
        string $title,
        string $message
    ): void {
        try {
            $recipientIds = $templateModel->getStaffUserIdsInTemplateNotificationScope($academicUnitId, $actorUserId);
            if ($recipientIds === []) {
                return;
            }
            $notifModel = new Notification();
            foreach ($recipientIds as $recipientId) {
                $notifModel->createNotification($recipientId, $title, $message, null);
            }
        } catch (\Throwable $e) {
            error_log('[TemplateController::notifyTemplateScopeStaff] ' . $e->getMessage());
        }
    }

    /**
     * @param string[] $headers
     */
    protected function emitFileResponse(string $filePath, array $headers): void {
        if (ob_get_level()) {
            ob_end_clean();
        }
        foreach ($headers as $header) {
            header($header);
        }
        readfile($filePath);
        exit;
    }
}
