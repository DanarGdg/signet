<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;
use App\Models\DocumentType;
use App\Models\StaffSubmission;
use App\Helpers\FileUpload;
use App\Helpers\Flash;

/**
 * Controller untuk Staff TU:
 * Menangani Manajemen Template Surat Staff TU (Upload, Histori Versi, dan Aktivasi Versi Berkas).
 * Sesuai Desain Figma Wrapper #276:414 & #268:794, ADR 0003, dan ADR 0008.
 */
class TemplateController extends Controller {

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

        $templateModel = new DocumentTemplate();
        $unitName = trim((string) ($user['unit_name'] ?? $user['academic_unit_name'] ?? ''));
        if ($unitName === '' && $unitId > 0) {
            $unitName = $templateModel->getAcademicUnitNameById($unitId) ?? '';
        }

        $paginated = $templateModel->getStaffTemplatesPaginated($search, $category, $unitId, $page, $perPage);
        $templates = array_map(static function (array $tpl) use ($templateModel, $unitId): array {
            $tpl['can_manage'] = $templateModel->staffCanManageTemplate((int) ($tpl['id'] ?? 0), $unitId);
            return $tpl;
        }, $paginated['items']);

        $this->render('staff.templates.index', [
            'title'       => 'Template Surat',
            'breadcrumbs' => ['Template Surat' => null],
            'templates'   => $templates,
            'search'      => $search,
            'category'    => $category ?? 'Semua',
            'unitName'    => $unitName,
            'pagination'  => [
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
        $templateId = (int) $id;
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $templateId);
        if ($resolved === null) {
            return;
        }
        $template = $resolved['template'];
        $templateModel = new DocumentTemplate();
        $versions = $templateModel->getVersions($templateId);
        $canManageTemplate = $templateModel->staffCanManageTemplate($templateId, $resolved['staff_unit_id']);

        $this->render('staff.templates.versions', [
            'title'             => 'Riwayat Versi',
            'breadcrumbs'       => [
                ['label' => 'Template Surat', 'url' => '/staff/templates'],
                ['label' => 'Riwayat Versi', 'url' => null],
            ],
            'template'          => $template,
            'versions'          => $versions,
            'templateId'        => $templateId,
            'canManageTemplate' => $canManageTemplate,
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

        $name = trim((string) $request->input('name', ''));
        $category = trim((string) $request->input('category', 'Undangan'));
        $notes = trim((string) $request->input('notes', ''));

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

        // Cari atau hubungkan ke document_type_id yang relevan
        $docTypeModel = new DocumentType();
        $allTypes = $docTypeModel->getActiveTypes();
        $docTypeId = 1;
        foreach ($allTypes as $dt) {
            if (stripos($dt['name'], $name) !== false || stripos($name, $dt['name']) !== false) {
                $docTypeId = (int) $dt['id'];
                break;
            }
        }

        $uploaded = $this->storeUploadedTemplateFile(
            '/staff/templates',
            'Berkas template wajib diunggah. Silakan pilih file template terlebih dahulu.',
            'Gagal menyimpan berkas template ke penyimpanan.'
        );
        if ($uploaded === null) {
            return;
        }

        $templateModel = new DocumentTemplate();
        try {
            $templateModel->createTemplate([
                'document_type_id' => $docTypeId,
                'academic_unit_id' => $academicUnitId,
                'name'             => $name,
                'description'      => $notes ?: 'Petunjuk pengisian untuk ' . $name,
                'file_path'        => $uploaded['rel_path'],
                'file_name'        => $uploaded['file_name'],
                'file_size_kb'     => $uploaded['file_size_kb'],
                'change_notes'     => $notes ?: 'Versi rilis perdana',
                'uploaded_by'      => $userId,
            ]);
        } catch (\Throwable $e) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            error_log('[TemplateController::upload] ' . $e->getMessage());
            Flash::set('danger', 'Gagal menyimpan metadata template surat.');
            $this->redirect('/staff/templates');
            return;
        }

        Flash::set('success', 'Template surat "' . $name . '" (v1.0) berhasil ditambahkan.');
        $this->redirect('/staff/templates');
    }

    /**
     * Unggah versi baru template surat (Modal Unggah Versi Baru - Figma #281:4669)
     */
    public function uploadVersion(Request $request, Response $response, string $id): void {
        $templateId = (int) $id;
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $templateId, isDownload: false, requireManage: true);
        if ($resolved === null) {
            return;
        }
        $user = $resolved['user'];
        $template = $resolved['template'];

        $notes = trim((string) $request->input('change_notes', ''));
        $versionString = trim((string) $request->input('version_string', ''));

        if (empty($notes)) {
            Flash::set('danger', 'Catatan perubahan wajib diisi sebelum mengunggah versi baru.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

        $templateModel = new DocumentTemplate();
        $verModel = new DocumentTemplateVersion();
        $nextNum = $verModel->getNextVersionNumber($templateId);
        if (empty($versionString)) {
            $versionString = 'v' . $nextNum . '.0';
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

        // Simpan versi baru dan jadikan aktif
        try {
            $newVersionId = $verModel->createVersion([
                'template_id'    => $templateId,
                'version_string' => $versionString,
                'version_number' => $nextNum,
                'file_path'      => $uploaded['rel_path'],
                'file_name'      => $uploaded['file_name'],
                'file_size_kb'   => $uploaded['file_size_kb'],
                'change_notes'   => $notes,
                'is_active'      => 1,
                'uploaded_by'    => $userId,
            ]);

            // Aktifkan versi ini di master template
            $templateModel->activateVersion($templateId, $newVersionId);
        } catch (\Throwable $e) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            error_log('[TemplateController::uploadVersion] ' . $e->getMessage());
            Flash::set('danger', 'Gagal menyimpan versi template baru.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

        Flash::set('success', 'Versi baru (' . $versionString . ') berhasil diunggah dan dijadikan versi aktif.');
        $this->redirect('/staff/templates/' . $templateId . '/versions');
    }

    /**
     * Jadikan versi tertentu sebagai versi aktif (Figma #268:936)
     */
    public function activateVersion(Request $request, Response $response, string $id, string $versionId): void {
        $templateId = (int) $id;
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $templateId, isDownload: false, requireManage: true);
        if ($resolved === null) {
            return;
        }

        $verId = (int) $versionId;

        $templateModel = new DocumentTemplate();
        $success = $templateModel->activateVersion($templateId, $verId);

        if ($success) {
            Flash::set('success', 'Versi berhasil diaktifkan sebagai acuan template resmi.');
        } else {
            Flash::set('danger', 'Gagal mengaktifkan versi template.');
        }

        $this->redirect('/staff/templates/' . $templateId . '/versions');
    }

    /**
     * Download template berkas aktif
     */
    public function download(Request $request, Response $response, string $id): void {
        $templateId = (int) $id;
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $templateId, true);
        if ($resolved === null) {
            return;
        }
        $template = $resolved['template'];

        $fileName = $template['file_name'] ?? basename((string) ($template['file_path'] ?? '')) ?: 'template-surat.docx';
        $this->streamDocxFile($response, $template['file_path'] ?? null, (string) $fileName);
    }

    /**
     * Download versi template tertentu
     */
    public function downloadVersion(Request $request, Response $response, string $id, string $versionId): void {
        $templateId = (int) $id;
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $templateId, true);
        if ($resolved === null) {
            return;
        }

        $verModel = new DocumentTemplateVersion();
        $ver = $verModel->findById((int) $versionId);

        if (!$ver || (int) ($ver['template_id'] ?? 0) !== $templateId) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $fileName = $ver['file_name'] ?? ('template-surat-v' . $versionId . '.docx');
        $this->streamDocxFile($response, $ver['file_path'] ?? null, (string) $fileName);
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
     * Memastikan pengguna berhak mengakses/mengelola template dalam lingkup unit akademiknya (ADR-0010 & ADR-0013).
     *
     * @return array{user: array<string, mixed>, template: array<string, mixed>, staff_unit_id: int}|null
     */
    private function resolveAuthorizedTemplate(
        Request $request,
        Response $response,
        int $templateId,
        bool $isDownload = false,
        bool $requireManage = false
    ): ?array {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return null;
        }

        $templateModel = new DocumentTemplate();
        $template = $templateModel->getDetailsById($templateId);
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
        $allowed = $requireManage
            ? $templateModel->staffCanManageTemplate($templateId, $staffUnitId)
            : $templateModel->staffCanAccessTemplate($templateId, $staffUnitId);

        if (!$allowed) {
            $response->setStatusCode(403);
            if ($isDownload) {
                $this->render('errors.403', [], 'none');
            } else {
                Flash::set(
                    'danger',
                    $requireManage
                        ? 'Akses ditolak: Anda tidak berwenang memodifikasi atau mengaktifkan versi template ini.'
                        : 'Akses ditolak: Template berada di luar lingkup unit akademik Anda.'
                );
                $this->redirect('/staff/templates');
            }
            return null;
        }

        return [
            'user'          => $user,
            'template'      => $template,
            'staff_unit_id' => $staffUnitId,
        ];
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

        $uploaded = FileUpload::handleTemplateUpload($file, ['docx', 'pdf']);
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
     * Mengirimkan berkas template DOCX jika tersedia di penyimpanan, atau HTTP 404 jika hilang.
     */
    private function streamDocxFile(Response $response, ?string $storedPath, string $fileName): void {
        $filePath = resolve_stored_file_path($storedPath);
        if (!$filePath) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . basename($fileName) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Pragma: no-cache');
        header('Expires: 0');
        readfile($filePath);
        exit;
    }
}
