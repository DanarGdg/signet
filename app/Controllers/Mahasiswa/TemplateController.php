<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;
use App\Helpers\Session;
use App\Helpers\Flash;

class TemplateController extends Controller {
    public function index(Request $request, Response $response): void {
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);

        $search = trim((string) $request->input('search', ''));
        $category = trim((string) $request->input('category', 'semua'));

        $templateModel = new DocumentTemplate();
        $templates = $templateModel->getTemplatesForUser($academicUnitId, $search, $category);
        $this->render('mahasiswa.templates.index', [
            'title'           => 'Template Dokumen',
            'templates'       => $templates,
            'currentSearch'   => $search,
            'currentCategory' => $category,
        ], 'app');
    }

    public function detail(Request $request, Response $response, string $id): void {
        $templateModel = new DocumentTemplate();
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);
        $template = $templateModel->getDetailsById((int) $id, $academicUnitId);

        if (!$template) {
            Flash::set('danger', 'Template dokumen tidak ditemukan.');
            $this->redirect('/templates');
            return;
        }

        $this->render('mahasiswa.templates.detail', [
            'title'    => $template['name'],
            'template' => $template,
        ], 'app');
    }

    public function download(Request $request, Response $response, string $id): void {
        $templateModel = new DocumentTemplate();
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);
        $template = $templateModel->getDetailsById((int) $id, $academicUnitId);

        if (!$template) {
            Flash::set('danger', 'Template tidak ditemukan.');
            $this->redirect('/templates');
            return;
        }

        $targetFilePath = null;
        if (!empty($template['file_path'])) {
            $relPath = ltrim($template['file_path'], '/\\');
            $candidate1 = BASE_PATH . '/' . $relPath;
            $candidate2 = BASE_PATH . '/public/' . $relPath;

            if (file_exists($candidate1) && is_readable($candidate1)) {
                $targetFilePath = $candidate1;
            } elseif (file_exists($candidate2) && is_readable($candidate2)) {
                $targetFilePath = $candidate2;
            }
        }

        if (!$targetFilePath || !file_exists($targetFilePath)) {
            Flash::set('danger', 'Berkas template aktif tidak tersedia. Silakan hubungi Admin Jurusan.');
            $this->redirect('/templates');
            return;
        }

        $fileName = basename(str_replace(
            '\\',
            '/',
            (string) ($template['file_name'] ?? basename($targetFilePath))
        ));
        if ($fileName === '') {
            $fileName = basename($targetFilePath);
        }
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $contentType = $extension === 'pdf'
            ? 'application/pdf'
            : ($extension === 'docx'
                ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                : 'application/octet-stream');
        $disposition = $extension === 'pdf' && $request->input('inline') === '1' ? 'inline' : 'attachment';
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $fileName) ?: 'template.' . $extension;

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: ' . $disposition . '; filename="' . $fallbackName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Content-Length: ' . filesize($targetFilePath));
        if (ob_get_level()) {
            ob_end_clean();
        }
        readfile($targetFilePath);
        exit;
    }

}
