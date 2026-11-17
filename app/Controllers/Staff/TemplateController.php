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

        // Penanganan berkas upload
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        $slug = trim($slug, '-');
        $fileName = 'template-' . $slug . '-v1.0.docx';
        $uploadDir = __DIR__ . '/../../../public/storage/templates';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $targetPath = $uploadDir . '/' . $fileName;
        $relPath = 'storage/templates/' . $fileName;
        $fileSizeKb = 45;

        if (!empty($_FILES['template_file']['tmp_name']) && is_uploaded_file($_FILES['template_file']['tmp_name'])) {
            $origName = basename((string) $_FILES['template_file']['name']);
            if (!empty($origName)) {
                $fileName = $origName;
            }
            $targetPath = $uploadDir . '/' . $fileName;
            move_uploaded_file($_FILES['template_file']['tmp_name'], $targetPath);
            $fileSizeKb = (int) ceil(filesize($targetPath) / 1024);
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
            'file_name'        => $fileName,
            'file_size_kb'     => $fileSizeKb ?: 45,
            'change_notes'     => $notes ?: 'Versi rilis perdana',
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

        // Penanganan berkas upload
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $template['name']));
        $slug = trim($slug, '-');
        $fileName = 'template-' . $slug . '-' . $versionString . '.docx';
        $uploadDir = __DIR__ . '/../../../public/storage/templates';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $targetPath = $uploadDir . '/' . $fileName;
        $relPath = 'storage/templates/' . $fileName;
        $fileSizeKb = 48;

        if (!empty($_FILES['template_file']['tmp_name']) && is_uploaded_file($_FILES['template_file']['tmp_name'])) {
            $origName = basename((string) $_FILES['template_file']['name']);
            if (!empty($origName)) {
                $fileName = $origName;
            }
            $targetPath = $uploadDir . '/' . $fileName;
            move_uploaded_file($_FILES['template_file']['tmp_name'], $targetPath);
            $fileSizeKb = (int) ceil(filesize($targetPath) / 1024);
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
            'file_name'      => $fileName,
            'file_size_kb'   => $fileSizeKb ?: 48,
            'change_notes'   => $notes,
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
