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
            $newId = $typeModel->createType([
                'name'             => $name,
                'description'      => $description,
                'review_scope'     => $reviewScope,
                'academic_unit_id' => $academicUnitId,
                'editable_rules'  => (string) $request->input('editable_rules', ''),
                'restricted_rules' => (string) $request->input('restricted_rules', ''),
                'format_rules'    => (string) $request->input('format_rules', ''),
                'system_placeholders' => FileUpload::extractMarkers((string) $request->input('template_markers', '')),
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
                'system_placeholders' => json_encode(
                    FileUpload::extractMarkers((string) $request->input('template_markers', '')),
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ),
                'uploaded_by'      => (int) ($user['user_id'] ?? $user['id'] ?? 1),
            ]);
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

        $workflowValidationError = $this->validateWorkflowStepsAndMarkers($request);
        if ($workflowValidationError !== null) {
            Flash::set('danger', $workflowValidationError);
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }

        try {
            $typeModel->updateType($typeId, [
                'name'             => $name,
                'description'      => $description,
                'review_scope'     => $reviewScope,
                'academic_unit_id' => $academicUnitId,
                'editable_rules'  => (string) $request->input('editable_rules', ''),
                'restricted_rules' => (string) $request->input('restricted_rules', ''),
                'format_rules'    => (string) $request->input('format_rules', ''),
                'system_placeholders' => FileUpload::extractMarkers((string) $request->input('template_markers', '')),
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
    public function validateWorkflowStepsAndMarkers(Request $request): ?string {
        if ($request->input('flow_choice') === 'dosen' || $request->input('review_scope') === 'dosen') {
            return null;
        }

        $workflowSteps = (array) $request->input('workflow_steps', []);
        $workflowActions = (array) $request->input('workflow_actions', []);
        foreach ($workflowActions as $action) {
            if (!in_array($action, ['verify', 'sign'], true)) {
                return 'Alur tidak valid: tindakan langkah harus berupa Verifikasi atau Tanda Tangan.';
            }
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

        // Periksa penanda template (markers) menggunakan FileUpload::extractMarkers
        $templateMarkers = trim((string) $request->input('template_markers', ''));
        $markersList = FileUpload::extractMarkers($templateMarkers);
        foreach (array_filter(array_map('trim', explode(',', $templateMarkers))) as $rawMarker) {
            if (!in_array($rawMarker, $markersList, true)) {
                $markersList[] = $rawMarker;
            }
        }

        if (!empty($_FILES['template_file']['tmp_name']) && is_uploaded_file($_FILES['template_file']['tmp_name'])) {
            $content = @file_get_contents($_FILES['template_file']['tmp_name']) ?: '';
            $fileMarkers = FileUpload::extractMarkers($content);
            $markersList = array_values(array_unique(array_merge($markersList, $fileMarkers)));
        }

        if (in_array('{{ttd_kajur}}', $markersList, true) || in_array('ttd_kajur', $markersList, true)) {
            $hasKajurSigner = false;
            foreach ($workflowSteps as $step) {
                if (stripos($step, 'Kajur') !== false) {
                    $hasKajurSigner = true;
                    break;
                }
            }
            // Jika ada langkah yang ditentukan dan tidak ada langkah Tanda Tangan Kajur
            if (!empty($workflowSteps) && !$hasKajurSigner) {
                return 'Penanda tidak cocok: {{ttd_kajur}} ada di template tetapi tidak ada langkah Tanda Tangan untuk Kajur.';
            }
        }

        return null;
    }
}
