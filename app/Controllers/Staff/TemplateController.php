<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;
use App\Models\DocumentType;
use App\Helpers\Flash;
use App\Helpers\FileUpload;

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
        $search = $request->input('search');
        $category = $request->input('category');

        $templateModel = new DocumentTemplate();
        $templates = $templateModel->getStaffTemplates($search, $category);

        $this->render('staff.templates.index', [
            'title'       => 'Template Surat',
            'breadcrumbs' => ['Template Surat' => null],
            'templates'   => $templates,
            'search'      => $search,
            'category'    => $category ?? 'Semua',
        ], 'staff');
    }

    /**
     * Tampilkan riwayat versi update template surat (Figma #268:794)
     */
    public function versions(Request $request, Response $response, string $id): void {
        $templateId = (int) $id;
        $templateModel = new DocumentTemplate();
        $template = $templateModel->getDetailsById($templateId);

        if (!$template) {
            Flash::set('danger', 'Template tidak ditemukan.');
            $this->redirect('/staff/templates');
            return;
        }

        $versions = $templateModel->getVersions($templateId);

        $this->render('staff.templates.versions', [
            'title'       => 'Riwayat Versi',
            'breadcrumbs' => [
                ['label' => 'Template Surat', 'url' => '/staff/templates'],
                ['label' => 'Riwayat Versi', 'url' => null],
            ],
            'template'    => $template,
            'versions'    => $versions,
            'templateId'  => $templateId,
        ], 'staff');
    }

    /**
     * Tambah template surat baru (Modal Tambah Template - Figma #278:2380)
     */
    public function upload(Request $request, Response $response): void {
        $name = trim((string) $request->input('name', ''));
        $category = trim((string) $request->input('category', 'Undangan'));
        $notes = trim((string) $request->input('notes', ''));

        if (empty($name)) {
            Flash::set('danger', 'Nama template surat tidak boleh kosong.');
            $this->redirect('/staff/templates');
            return;
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        $academicUnitId = isset($user['academic_unit_id']) ? (int) $user['academic_unit_id'] : 2;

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

        try {
            $systemMarkers = $this->validateUploadedTemplateMarkers($docTypeId);
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            Flash::set('danger', $e->getMessage());
            $this->redirect('/staff/templates');
            return;
        }

        // Penanganan berkas upload
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        $slug = trim($slug, '-');
        $fileName = 'template-' . $slug . '-v1.0.docx';
        $uploadRoot = __DIR__ . '/../../../public/storage/templates';
        if (!is_dir($uploadRoot) && !mkdir($uploadRoot, 0755, true) && !is_dir($uploadRoot)) {
            Flash::set('danger', 'Direktori penyimpanan template tidak dapat dibuat.');
            $this->redirect('/staff/templates');
            return;
        }
        $uploadDir = $uploadRoot;
        $targetPath = $uploadDir . '/' . $fileName;
        $relPath = 'storage/templates/' . $fileName;
        $fileSizeKb = 45;
        $displayFileName = $fileName;

        if ($systemMarkers !== null) {
            $file = $this->uploadedTemplateFile();
            $fileName = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
            if ($fileName === '') {
                Flash::set('danger', 'Nama berkas template tidak valid.');
                $this->redirect('/staff/templates');
                return;
            }
            $displayFileName = mb_substr($fileName, 0, 255);
            $uploadDir = $uploadRoot . '/' . $docTypeId . '/' . bin2hex(random_bytes(8));
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                Flash::set('danger', 'Direktori penyimpanan template tidak dapat dibuat.');
                $this->redirect('/staff/templates');
                return;
            }
            $targetPath = $uploadDir . '/' . $fileName;
            $relPath = 'storage/templates/' . $docTypeId . '/' . basename($uploadDir) . '/' . $fileName;
            if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
                Flash::set('danger', 'Berkas template tidak dapat dipindahkan ke penyimpanan.');
                $this->redirect('/staff/templates');
                return;
            }
            $fileSizeKb = (int) ceil((filesize($targetPath) ?: 0) / 1024);
        } else {
            // Buat berkas dummy jika tidak diunggah agar unduhan selalu valid
            if (!file_exists($targetPath)) {
                file_put_contents($targetPath, "SIGNET TEMPLATE DOCX: " . $name);
            }
        }

        $templateModel = new DocumentTemplate();
        $templateModel->createTemplate([
            'document_type_id' => $docTypeId,
            'academic_unit_id' => $academicUnitId,
            'name'             => $name,
            'description'      => $notes ?: 'Petunjuk pengisian untuk ' . $name,
            'file_path'        => $relPath,
            'file_name'        => $displayFileName,
            'file_size_kb'     => $fileSizeKb ?: 45,
            'change_notes'     => $notes ?: 'Versi rilis perdana',
            'system_placeholders' => $systemMarkers === null
                ? null
                : json_encode($systemMarkers, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'uploaded_by'      => $userId,
        ]);

        Flash::set('success', 'Template surat "' . $name . '" (v1.0) berhasil ditambahkan.');
        $this->redirect('/staff/templates');
    }

    /**
     * Unggah versi baru template surat (Modal Unggah Versi Baru - Figma #281:4669)
     */
    public function uploadVersion(Request $request, Response $response, string $id): void {
        $templateId = (int) $id;
        $notes = trim((string) $request->input('change_notes', ''));
        $versionString = trim((string) $request->input('version_string', ''));

        if (empty($notes)) {
            Flash::set('danger', 'Catatan perubahan wajib diisi sebelum mengunggah versi baru.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

        $templateModel = new DocumentTemplate();
        $template = $templateModel->getDetailsById($templateId);
        if (!$template) {
            Flash::set('danger', 'Template tidak ditemukan.');
            $this->redirect('/staff/templates');
            return;
        }

        $verModel = new DocumentTemplateVersion();
        $nextNum = $verModel->getNextVersionNumber($templateId);
        if (empty($versionString)) {
            $versionString = 'v' . $nextNum . '.0';
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            $systemMarkers = $this->validateUploadedTemplateMarkers((int) ($template['document_type_id'] ?? 0));
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            Flash::set('danger', $e->getMessage());
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

        // Penanganan berkas upload
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $template['name']));
        $slug = trim($slug, '-');
        $fileName = 'template-' . $slug . '-' . $versionString . '.docx';
        $uploadRoot = __DIR__ . '/../../../public/storage/templates';
        if (!is_dir($uploadRoot) && !mkdir($uploadRoot, 0755, true) && !is_dir($uploadRoot)) {
            Flash::set('danger', 'Direktori penyimpanan template tidak dapat dibuat.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }
        $uploadDir = $uploadRoot;
        $targetPath = $uploadDir . '/' . $fileName;
        $relPath = 'storage/templates/' . $fileName;
        $fileSizeKb = 48;
        $displayFileName = $fileName;

        if ($systemMarkers !== null) {
            $file = $this->uploadedTemplateFile();
            $fileName = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
            if ($fileName === '') {
                Flash::set('danger', 'Nama berkas template tidak valid.');
                $this->redirect('/staff/templates/' . $templateId . '/versions');
                return;
            }
            $displayFileName = mb_substr($fileName, 0, 255);
            $uploadDir = $uploadRoot . '/' . $templateId . '/' . bin2hex(random_bytes(8));
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                Flash::set('danger', 'Direktori penyimpanan template tidak dapat dibuat.');
                $this->redirect('/staff/templates/' . $templateId . '/versions');
                return;
            }
            $targetPath = $uploadDir . '/' . $fileName;
            $relPath = 'storage/templates/' . $templateId . '/' . basename($uploadDir) . '/' . $fileName;
            if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
                Flash::set('danger', 'Berkas template tidak dapat dipindahkan ke penyimpanan.');
                $this->redirect('/staff/templates/' . $templateId . '/versions');
                return;
            }
            $fileSizeKb = (int) ceil((filesize($targetPath) ?: 0) / 1024);
        } else {
            if (!file_exists($targetPath)) {
                file_put_contents($targetPath, "SIGNET TEMPLATE VERSION DOCX: " . $template['name'] . " " . $versionString);
            }
        }

        // Simpan versi baru dan jadikan aktif
        $newVersionId = $verModel->createVersion([
            'template_id'    => $templateId,
            'version_string' => $versionString,
            'version_number' => $nextNum,
            'file_path'      => $relPath,
            'file_name'      => $displayFileName,
            'file_size_kb'   => $fileSizeKb ?: 48,
            'change_notes'   => $notes,
            'system_placeholders' => $systemMarkers === null
                ? null
                : json_encode($systemMarkers, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'is_active'      => 1,
            'uploaded_by'    => $userId,
        ]);

        // Aktifkan versi ini di master template
        $templateModel->activateVersion($templateId, $newVersionId);

        Flash::set('success', 'Versi baru (' . $versionString . ') berhasil diunggah dan dijadikan versi aktif.');
        $this->redirect('/staff/templates/' . $templateId . '/versions');
    }

    /**
     * Jadikan versi tertentu sebagai versi aktif (Figma #268:936)
     */
    public function activateVersion(Request $request, Response $response, string $id, string $versionId): void {
        $templateId = (int) $id;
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
     * Validate markers in an uploaded DOCX against the assigned document workflow.
     *
     * @return string[]|null Null when no file was selected.
     */
    private function validateUploadedTemplateMarkers(int $documentTypeId): ?array {
        $file = $this->uploadedTemplateFile();
        if ($file === null) {
            return null;
        }

        $markers = FileUpload::extractDocxMarkers((string) $file['tmp_name']);
        $documentType = (new DocumentType())->getTypeWithRoute($documentTypeId);
        if ($documentType === null) {
            throw new \InvalidArgumentException('Jenis dokumen template tidak ditemukan.');
        }

        $required = ['{{nomor_surat}}', '{{qr_verifikasi}}'];
        $signerMarkers = [];
        if (($documentType['review_scope'] ?? '') !== 'dosen') {
            foreach (($documentType['approval_routes'] ?? []) as $route) {
                if (($route['role_type'] ?? '') !== 'staff_tu' && ($route['action_type'] ?? '') === 'sign') {
                    $signerMarkers[] = $this->signatureMarkerForRole((string) ($route['role_label'] ?? ''));
                }
            }
            $required = array_merge($required, $signerMarkers);
        }

        foreach (array_unique($required) as $marker) {
            if (!in_array($marker, $markers, true)) {
                throw new \InvalidArgumentException('Template wajib memuat penanda ' . $marker . ' sesuai alur yang dipilih.');
            }
        }

        if (($documentType['review_scope'] ?? '') !== 'dosen') {
            $actualSignatures = array_values(array_filter(
                $markers,
                static fn (string $marker): bool => preg_match('/^\{\{ttd_[a-z0-9_]+\}\}$/i', $marker) === 1
            ));
            $unexpectedSignatures = array_diff($actualSignatures, $signerMarkers);
            if ($unexpectedSignatures !== []) {
                throw new \InvalidArgumentException('Penanda ' . reset($unexpectedSignatures) . ' tidak sesuai dengan alur Tanda Tangan.');
            }
        }

        return $markers;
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

    private function signatureMarkerForRole(string $role): string {
        $normalized = strtolower($role);
        if (str_contains($normalized, 'kajur') || str_contains($normalized, 'ketua jurusan')) {
            return '{{ttd_kajur}}';
        }
        if (str_contains($normalized, 'kaprodi') || str_contains($normalized, 'ketua prodi') || str_contains($normalized, 'ketua program studi')) {
            return '{{ttd_kaprodi}}';
        }

        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', trim($role)));
        return '{{ttd_' . trim($slug, '_') . '}}';
    }

    /**
     * Download template berkas aktif
     */
    public function download(Request $request, Response $response, string $id): void {
        $templateId = (int) $id;
        $templateModel = new DocumentTemplate();
        $template = $templateModel->getDetailsById($templateId);

        if (!$template) {
            Flash::set('danger', 'Template tidak ditemukan.');
            $this->redirect('/staff/templates');
            return;
        }

        $filePath = __DIR__ . '/../../../public/' . ltrim((string)$template['file_path'], '/');
        $fileName = $template['file_name'] ?? basename((string)$template['file_path']) ?? 'template-surat.docx';

        if (file_exists($filePath)) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Content-Length: ' . filesize($filePath));
            header('Pragma: no-cache');
            header('Expires: 0');
            readfile($filePath);
            exit;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo "SIGNET TEMPLATE FILE CONTENT: " . ($template['name'] ?? 'Template Surat');
        exit;
    }

    /**
     * Download versi template tertentu
     */
    public function downloadVersion(Request $request, Response $response, string $id, string $versionId): void {
        $verModel = new DocumentTemplateVersion();
        $ver = $verModel->findById((int) $versionId);

        $fileName = $ver['file_name'] ?? ('template-surat-v' . $versionId . '.docx');
        $filePath = !empty($ver['file_path']) ? (__DIR__ . '/../../../public/' . ltrim((string)$ver['file_path'], '/')) : null;

        if ($filePath && file_exists($filePath)) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Content-Length: ' . filesize($filePath));
            header('Pragma: no-cache');
            header('Expires: 0');
            readfile($filePath);
            exit;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo "SIGNET TEMPLATE VERSION DOWNLOAD: " . $fileName;
        exit;
    }
}
