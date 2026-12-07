<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;
use App\Models\DocumentType;
use App\Models\Notification;
use App\Models\StaffSubmission;
use App\Helpers\FileUpload;
use App\Helpers\Flash;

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

        $templateModel = new DocumentTemplate();
        $unitName = trim((string) ($user['unit_name'] ?? $user['academic_unit_name'] ?? ''));
        if ($unitName === '' && $unitId > 0) {
            $unitName = $templateModel->getAcademicUnitNameById($unitId) ?? '';
        }

        $paginated = $templateModel->getStaffTemplatesPaginated($search, $category, $unitId, $page, $perPage);

        $this->render('staff.templates.index', [
            'title'       => 'Template Surat',
            'breadcrumbs' => ['Template Surat' => null],
            'templates'   => $paginated['items'],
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
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id);
        if ($resolved === null) {
            return;
        }
        $templateId = $resolved['templateId'];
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

        // Cari atau hubungkan ke document_type_id yang relevan dalam lingkup unit/jurusan Staff TU
        $docTypeModel = new DocumentType();
        $scopedTypes = $docTypeModel->getActiveTypesForStaffUnit($academicUnitId);
        if ($scopedTypes === []) {
            Flash::set('danger', 'Belum ada jenis dokumen aktif pada unit akademik Anda untuk menautkan template ini.');
            $this->redirect('/staff/templates');
            return;
        }

        $docTypeId = 0;
        foreach ($scopedTypes as $dt) {
            if (stripos((string) $dt['name'], $name) !== false || stripos($name, (string) $dt['name']) !== false) {
                $docTypeId = (int) $dt['id'];
                break;
            }
        }
        if ($docTypeId <= 0) {
            $docTypeId = (int) $scopedTypes[0]['id'];
        }

        $uploaded = $this->storeUploadedTemplateFile(
            '/staff/templates',
            'Berkas template wajib diunggah. Silakan pilih file template terlebih dahulu.',
            'Gagal menyimpan berkas template ke penyimpanan.'
        );
        if ($uploaded === null) {
            return;
        }

        $systemPlaceholders = FileUpload::extractDocxPlaceholdersJson($uploaded['rel_path']);
        $templateModel = new DocumentTemplate();
        try {
            $templateModel->createTemplate([
                'document_type_id'    => $docTypeId,
                'academic_unit_id'    => $academicUnitId,
                'name'                => $name,
                'category_label'      => $categoryLabel,
                'description'         => $notes ?: 'Petunjuk pengisian untuk ' . $name,
                'file_path'           => $uploaded['rel_path'],
                'file_name'           => $uploaded['file_name'],
                'file_size_kb'        => $uploaded['file_size_kb'],
                'change_notes'        => $notes ?: 'Versi rilis perdana',
                'system_placeholders' => $systemPlaceholders,
                'uploaded_by'         => $userId,
            ]);
        } catch (\Throwable $e) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            error_log('[TemplateController::upload] ' . $e->getMessage());
            Flash::set('danger', 'Gagal menyimpan metadata template surat.');
            $this->redirect('/staff/templates');
            return;
        }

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

        $systemPlaceholders = FileUpload::extractDocxPlaceholdersJson($uploaded['rel_path']);
        $templateModel = new DocumentTemplate();

        // Simpan versi baru dan aktifkan secara atomik dalam satu transaksi DB
        try {
            $created = $templateModel->addAndActivateVersion($templateId, [
                'file_path'           => $uploaded['rel_path'],
                'file_name'           => $uploaded['file_name'],
                'file_size_kb'        => $uploaded['file_size_kb'],
                'change_notes'        => $notes,
                'system_placeholders' => $systemPlaceholders,
                'uploaded_by'         => $userId,
            ]);
            $savedVersionString = $created['version_string'];
        } catch (\Throwable $e) {
            FileUpload::deleteStoredFile($uploaded['rel_path']);
            error_log('[TemplateController::uploadVersion] ' . $e->getMessage());
            Flash::set('danger', 'Gagal menyimpan versi template baru.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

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
        $resolved = $this->resolveAuthorizedTemplate($request, $response, $id, true);
        if ($resolved === null) {
            return;
        }
        $template = $resolved['template'];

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
        bool $requireManage = false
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
        $template = $templateModel->getDetailsById($templateId, null, true);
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
     * Mengirimkan berkas template (PDF/DOCX) dengan MIME, ekstensi, dan header Content-Disposition yang akurat,
     * atau HTTP 404 jika berkas fisik hilang.
     */
    private function streamTemplateFile(
        Response $response,
        ?string $storedPath,
        string $fileName,
        string $fallbackStem = 'template-surat'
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

        $sanitizedName = $this->sanitizeDownloadFileName($fileName, $actualExt, $fallbackStem);

        $headers = [
            'Content-Type: ' . $mimeType,
            'Content-Disposition: attachment; filename="' . $sanitizedName . '"',
            'Content-Length: ' . filesize($filePath),
            'Pragma: no-cache',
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
