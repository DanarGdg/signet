<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;
use App\Helpers\Flash;
use App\Helpers\Session;

/**
 * Controller untuk Developer 3:
 * Menangani Manajemen Template Surat Staff TU (Upload, Histori Versi, dan Validasi Penanda).
 * Sesuai Desain Figma Wrapper #276:414 & #268:794.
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
        
        $template = null;
        $baselines = $templateModel->getBaselineTemplates();
        foreach ($baselines as $b) {
            if ($b['id'] === $templateId) {
                $template = $b;
                break;
            }
        }
        if (!$template) {
            $template = [
                'id' => $templateId,
                'name' => 'Surat Pengantar Magang',
                'file_name' => 'template-surat-pengantar-magang-v2.1.docx',
                'version' => 'v2.1',
                'category_badge' => 'Magang',
            ];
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

        // Simpan ke session untuk persistensi interaktif
        if (!isset($_SESSION['staff_custom_templates'])) {
            $_SESSION['staff_custom_templates'] = [];
        }
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        $_SESSION['staff_custom_templates'][] = [
            'id' => count($_SESSION['staff_custom_templates']) + 10,
            'name' => $name,
            'category_badge' => $category ?: 'Undangan',
            'is_new' => true,
            'file_name' => 'template-' . trim($slug, '-') . '-v1.0.docx',
            'version' => 'v1.0',
            'placeholders_count' => 3,
            'updated_at_formatted' => '12 Oktober 2026',
            'uploader_name' => Session::get('user')['name'] ?? 'Dewi Lestari',
        ];

        Flash::set('success', 'Template surat "' . $name . '" (v1.0) berhasil ditambahkan.');
        $this->redirect('/staff/templates');
    }

    /**
     * Unggah versi baru template surat (Modal Unggah Versi Baru - Figma #281:4669)
     */
    public function uploadVersion(Request $request, Response $response, string $id): void {
        $templateId = (int) $id;
        $notes = trim((string) $request->input('change_notes', ''));
        $versionNumber = trim((string) $request->input('version_string', 'v2.2'));

        if (empty($notes)) {
            Flash::set('danger', 'Catatan perubahan wajib diisi sebelum mengunggah versi baru.');
            $this->redirect('/staff/templates/' . $templateId . '/versions');
            return;
        }

        $templateModel = new DocumentTemplate();
        $currentVersions = $templateModel->getVersions($templateId);
        foreach ($currentVersions as &$cv) {
            $cv['is_active'] = 0;
        }
        unset($cv);

        array_unshift($currentVersions, [
            'id' => count($currentVersions) + 105,
            'template_id' => $templateId,
            'version_string' => $versionNumber,
            'is_active' => 1,
            'created_at_formatted' => '12 Oktober 2026',
            'uploader_name' => Session::get('user')['name'] ?? 'Dewi Lestari',
            'change_notes' => $notes,
            'file_name' => 'template-surat-pengantar-magang-' . $versionNumber . '.docx',
            'file_size_kb' => 51,
        ]);

        $_SESSION['staff_template_versions'][$templateId] = $currentVersions;

        Flash::set('success', 'Versi baru (' . $versionNumber . ') berhasil diunggah dan dijadikan versi aktif.');
        $this->redirect('/staff/templates/' . $templateId . '/versions');
    }

    /**
     * Jadikan versi tertentu sebagai versi aktif (Figma #268:936)
     */
    public function activateVersion(Request $request, Response $response, string $id, string $versionId): void {
        $templateId = (int) $id;
        $verId = (int) $versionId;

        $templateModel = new DocumentTemplate();
        $currentVersions = $templateModel->getVersions($templateId);
        foreach ($currentVersions as &$cv) {
            $cv['is_active'] = ((int) $cv['id'] === $verId) ? 1 : 0;
        }
        unset($cv);

        $_SESSION['staff_template_versions'][$templateId] = $currentVersions;

        Flash::set('success', 'Versi berhasil diaktifkan sebagai acuan template resmi.');
        $this->redirect('/staff/templates/' . $templateId . '/versions');
    }

    /**
     * Download template berkas
     */
    public function download(Request $request, Response $response, string $id): void {
        $templateId = (int) $id;
        $templateModel = new DocumentTemplate();
        $template = $templateModel->getDetailsById($templateId);
        
        $filename = $template['file_name'] ?? 'template-surat.docx';
        
        // Simulasikan file download jika tidak ada fisik di server
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo "SIGNET TEMPLATE FILE CONTENT: " . ($template['name'] ?? 'Template Surat');
        exit;
    }

    /**
     * Download versi template tertentu
     */
    public function downloadVersion(Request $request, Response $response, string $id, string $versionId): void {
        $filename = 'template-surat-v' . $versionId . '.docx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo "SIGNET TEMPLATE VERSION DOWNLOAD";
        exit;
    }
}
