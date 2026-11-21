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

/**
 * Controller untuk Staff TU:
 * Menangani Master Data Jenis Dokumen secara permanen di database MySQL signet_v2.
 * Sesuai Desain Figma Wrapper #277:1250, #244:2, & #255:1344, ADR 0003, dan ADR 0008.
 */
class DocumentTypeController extends Controller {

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

        $typeModel = new DocumentType();
        if ($request->input('empty') === '1' || $status === 'empty') {
            $types = [];
            $counts = ['total' => 0, 'active' => 0, 'inactive' => 0];
        } else {
            $types = $typeModel->getStaffDocumentTypes($search, $category, $status, $managedUnitIds);
            $counts = $typeModel->getStaffCounts($search, $category, $managedUnitIds);
        }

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
        ], 'staff');
    }

    public function validateTemplateUpload(Request $request, Response $response): void {
        $this->checkAccess();

        try {
            $file = $this->uploadedTemplateFile();
            if ($file === null) {
                $this->json(['success' => false, 'error' => 'Pilih berkas DOCX terlebih dahulu.'], 422);
                return;
            }

            $markers = FileUpload::extractDocxMarkers((string) $file['tmp_name']);
            $requiredMarkers = $this->requiredTemplateMarkers($request);
            $error = $this->validateWorkflowStepsAndMarkers($request);
            $missing = array_values(array_diff($requiredMarkers, $markers));

            $this->json([
                'success' => $error === null,
                'markers' => $markers,
                'required' => $requiredMarkers,
                'missing' => $missing,
                'error' => $error,
                'message' => $error === null
                    ? 'Penanda DOCX cocok dengan alur dokumen.'
                    : null,
            ], $error === null ? 200 : 422);
            return;
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 422);
            return;
        }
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

        try {
            $hasUploadedTemplate = $this->hasUploadedTemplate();
        } catch (\InvalidArgumentException $e) {
            Flash::set('danger', $e->getMessage());
            $this->redirect('/staff/document-types/create');
            return;
        }
        if (!$hasUploadedTemplate) {
            Flash::set('danger', 'Unggah template DOCX agar variabelnya dapat diperiksa dan jenis dokumen tampil di Template Dokumen mahasiswa.');
            $this->redirect('/staff/document-types/create');
            return;
        }

        $workflowValidationError = $this->validateWorkflowStepsAndMarkers($request);
        if ($workflowValidationError !== null) {
            Flash::set('danger', $workflowValidationError);
            $this->redirect('/staff/document-types/create');
            return;
        }
        $templateMarkers = $this->getTemplateMarkers($request);

        try {
            $newId = $typeModel->createType([
                'name'             => $name,
                'description'      => $description,
                'review_scope'     => $reviewScope,
                'academic_unit_id' => $academicUnitId,
                'editable_rules'  => (string) $request->input('editable_rules', ''),
                'restricted_rules' => (string) $request->input('restricted_rules', ''),
                'format_rules'    => (string) $request->input('format_rules', ''),
                'system_placeholders' => $templateMarkers,
                'workflow_steps'  => (array) $request->input('workflow_steps', []),
                'workflow_actions' => (array) $request->input('workflow_actions', []),
            ]);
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
        if ($hasUploadedTemplate) {
            try {
                $this->saveUploadedTemplate(
                    $newId,
                    $academicUnitId,
                    $name,
                    $description,
                    $templateMarkers,
                    (int) ($user['user_id'] ?? $user['id'] ?? 1)
                );
            } catch (\Throwable $e) {
                error_log('[DocumentTypeController::store template] ' . $e->getMessage());
                $typeModel->deleteType($newId, $managedUnitIds);
                Flash::set('danger', 'Template gagal disimpan. Jenis dokumen belum dibuat.');
                $this->redirect('/staff/document-types/create');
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
            'type'        => $type,
            'units'       => $typeModel->getManagedUnits((int) $user['academic_unit_id']),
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

        if ($typeModel->getTypeWithRoute($typeId, $managedUnitIds) === null) {
            Flash::set('danger', 'Jenis dokumen tidak ditemukan atau berada di luar kewenangan Anda.');
            $this->redirect('/staff/document-types');
            return;
        }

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

        try {
            $hasUploadedTemplate = $this->hasUploadedTemplate();
        } catch (\InvalidArgumentException $e) {
            Flash::set('danger', $e->getMessage());
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }
        if (!$hasUploadedTemplate
            && (new DocumentTemplate())->getActiveTemplateIdByDocumentType($typeId) === null) {
            Flash::set('danger', 'Unggah template DOCX untuk jenis dokumen ini agar dapat ditampilkan kepada mahasiswa.');
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }

        $workflowValidationError = $this->validateWorkflowStepsAndMarkers($request, $typeId);
        if ($workflowValidationError !== null) {
            Flash::set('danger', $workflowValidationError);
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }
        $templateMarkers = $this->getTemplateMarkers($request, $typeId);

        try {
            $typeModel->updateType($typeId, [
                'name'             => $name,
                'description'      => $description,
                'review_scope'     => $reviewScope,
                'academic_unit_id' => $academicUnitId,
                'editable_rules'  => (string) $request->input('editable_rules', ''),
                'restricted_rules' => (string) $request->input('restricted_rules', ''),
                'format_rules'    => (string) $request->input('format_rules', ''),
                'system_placeholders' => $templateMarkers,
                'workflow_steps'  => (array) $request->input('workflow_steps', []),
                'workflow_actions' => (array) $request->input('workflow_actions', []),
            ], $managedUnitIds);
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

        if ($hasUploadedTemplate) {
            try {
                $this->saveUploadedTemplate(
                    $typeId,
                    $academicUnitId,
                    $name,
                    $description,
                    $templateMarkers,
                    (int) ($user['user_id'] ?? $user['id'] ?? 1)
                );
            } catch (\Throwable $e) {
                error_log('[DocumentTypeController::update template] ' . $e->getMessage());
                Flash::set('danger', 'Perubahan jenis dokumen tersimpan, tetapi versi template gagal diunggah.');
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

        if ($typeModel->getTypeWithRoute($typeId, $managedUnitIds) === null) {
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
    public function validateWorkflowStepsAndMarkers(Request $request, int $documentTypeId = 0): ?string {
        $directFlow = $request->input('flow_choice') === 'dosen' || $request->input('review_scope') === 'dosen';

        $workflowSteps = (array) $request->input('workflow_steps', []);
        $workflowActions = (array) $request->input('workflow_actions', []);
        foreach ($workflowActions as $action) {
            if (!in_array($action, ['verify', 'sign'], true)) {
                return 'Alur tidak valid: tindakan langkah harus berupa Verifikasi atau Tanda Tangan.';
            }
        }
        if ($workflowSteps === [] && !$directFlow) {
            return 'Alur harus memiliki setidaknya satu langkah pemeriksaan atau persetujuan.';
        }
        if (count($workflowSteps) !== count($workflowActions)) {
            return 'Alur tidak valid: setiap langkah harus memiliki tindakan ACC atau Tanda Tangan.';
        }
        if (!empty($workflowSteps)) {
            $normalizedSteps = array_filter(array_map('trim', $workflowSteps));
            $roleCounts = array_count_values($normalizedSteps);
            foreach ($roleCounts as $role => $count) {
                if ($count > 1) {
                    return 'Alur tidak valid: jabatan ganda. Jabatan "' . $role . '" sudah ada di alur ini.';
                }
            }
        }

        try {
            $markersList = $this->getTemplateMarkers($request, $documentTypeId);
        } catch (\InvalidArgumentException $e) {
            return $e->getMessage();
        } catch (\RuntimeException $e) {
            return $e->getMessage();
        }

        $requiredMarkers = $this->requiredTemplateMarkers($request);
        foreach ($requiredMarkers as $marker) {
            if (!in_array($marker, $markersList, true)) {
                return 'Template wajib memuat penanda ' . $marker . ' sesuai alur yang dipilih.';
            }
        }

        $signerMarkers = array_values(array_filter(
            $requiredMarkers,
            static fn (string $marker): bool => preg_match('/^\{\{ttd_[a-z0-9_]+\}\}$/i', $marker) === 1
        ));
        $actualSignatureMarkers = array_values(array_filter(
            $markersList,
            static fn (string $marker): bool => preg_match('/^\{\{ttd_[a-z0-9_]+\}\}$/i', $marker) === 1
        ));
        if (!$directFlow && array_diff($actualSignatureMarkers, $signerMarkers) !== []) {
            $unexpectedMarker = array_values(array_diff($actualSignatureMarkers, $signerMarkers))[0];
            return 'Penanda tidak cocok: ' . $unexpectedMarker . ' tidak memiliki langkah Tanda Tangan yang sesuai.';
        }
        if (!$directFlow && array_diff($signerMarkers, $actualSignatureMarkers) !== []) {
            $missingMarker = array_values(array_diff($signerMarkers, $actualSignatureMarkers))[0];
            return 'Penanda tidak cocok: langkah Tanda Tangan memerlukan penanda ' . $missingMarker . '.';
        }

        return null;
    }

    /**
     * @return string[]
     */
    private function requiredTemplateMarkers(Request $request): array {
        $directFlow = $request->input('flow_choice') === 'dosen' || $request->input('review_scope') === 'dosen';
        $workflowSteps = (array) $request->input('workflow_steps', []);
        $workflowActions = (array) $request->input('workflow_actions', []);
        $requiredMarkers = ['{{nomor_surat}}', '{{qr_verifikasi}}'];

        if ($directFlow) {
            $requiredMarkers[] = DocumentType::signatureMarkerForRole('Dosen Tujuan');
        } else {
            foreach ($workflowSteps as $index => $step) {
                if (($workflowActions[$index] ?? '') === 'sign') {
                    $requiredMarkers[] = DocumentType::signatureMarkerForRole((string) $step);
                }
            }
        }

        return array_values(array_unique($requiredMarkers));
    }

    /**
     * @return string[]
     */
    private function getTemplateMarkers(Request $request, int $documentTypeId = 0): array {
        $upload = $this->uploadedTemplateFile();
        if ($upload !== null) {
            return FileUpload::extractDocxMarkers((string) $upload['tmp_name']);
        }

        if ($documentTypeId > 0) {
            $templateModel = new DocumentTemplate();
            $templateId = $templateModel->getActiveTemplateIdByDocumentType($documentTypeId);
            if ($templateId !== null) {
                $template = $templateModel->getDetailsById($templateId);
                $relativePath = (string) ($template['file_path'] ?? '');
                if ($relativePath === '' || strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)) !== 'docx') {
                    throw new \InvalidArgumentException('Template aktif harus berupa berkas DOCX yang valid.');
                }
                $templatePath = BASE_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR
                    . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relativePath, '/\\'));
                return FileUpload::extractDocxMarkers($templatePath);
            }
        }

        return FileUpload::extractMarkers((string) $request->input('template_markers', ''));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function uploadedTemplateFile(): ?array {
        $file = $_FILES['template_file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK
            || empty($file['tmp_name'])
            || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new \InvalidArgumentException('Unggahan template gagal atau tidak dapat dibaca.');
        }
        if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'docx') {
            throw new \InvalidArgumentException('Template harus berformat .docx.');
        }

        return $file;
    }

    private function hasUploadedTemplate(): bool {
        return $this->uploadedTemplateFile() !== null;
    }

    /**
     * Persist an uploaded DOCX as the first template or a new active version.
     *
     * @param string[] $markers
     */
    private function saveUploadedTemplate(
        int $documentTypeId,
        int $academicUnitId,
        string $name,
        string $description,
        array $markers,
        int $uploadedBy
    ): void {
        $file = $this->uploadedTemplateFile();
        if ($file === null) {
            return;
        }

        $templateModel = new DocumentTemplate();
        $templateId = $templateModel->getActiveTemplateIdByDocumentType($documentTypeId);
        $versionNumber = $templateId === null
            ? 1
            : (new \App\Models\DocumentTemplateVersion())->getNextVersionNumber($templateId);
        $versionString = 'v' . $versionNumber . '.0';
        $fileName = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
        if ($fileName === '') {
            throw new \RuntimeException('Nama berkas template tidak valid.');
        }
        $displayFileName = mb_substr($fileName, 0, 255);
        $uploadDir = __DIR__ . '/../../../public/storage/templates/' . $documentTypeId . '/' . bin2hex(random_bytes(8));
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new \RuntimeException('Direktori penyimpanan template tidak dapat dibuat.');
        }
        $targetPath = $uploadDir . '/' . $fileName;
        if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
            throw new \RuntimeException('Berkas template tidak dapat dipindahkan ke penyimpanan.');
        }

        $relativePath = 'storage/templates/' . $documentTypeId . '/' . basename($uploadDir) . '/' . $fileName;
        $fileSizeKb = (int) ceil((filesize($targetPath) ?: 0) / 1024);
        $encodedMarkers = json_encode($markers, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        try {
            if ($templateId === null) {
                $templateModel->createTemplate([
                    'document_type_id' => $documentTypeId,
                    'academic_unit_id' => $academicUnitId,
                    'name' => $name,
                    'description' => $description,
                    'file_path' => $relativePath,
                    'file_name' => $displayFileName,
                    'file_size_kb' => $fileSizeKb,
                    'system_placeholders' => $encodedMarkers,
                    'uploaded_by' => $uploadedBy,
                ]);
                return;
            }

            $versionModel = new \App\Models\DocumentTemplateVersion();
            $versionId = $versionModel->createVersion([
                'template_id' => $templateId,
                'version_string' => $versionString,
                'version_number' => $versionNumber,
                'file_path' => $relativePath,
                'file_name' => $displayFileName,
                'file_size_kb' => $fileSizeKb,
                'change_notes' => 'Pembaruan dari pengaturan jenis dokumen',
                'system_placeholders' => $encodedMarkers,
                'is_active' => 1,
                'uploaded_by' => $uploadedBy,
            ]);
            if (!$templateModel->activateVersion($templateId, $versionId)) {
                throw new \RuntimeException('Versi template gagal diaktifkan.');
            }
        } catch (\Throwable $e) {
            @unlink($targetPath);
            throw $e;
        }
    }

}
