<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\Submission;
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
        $documentTypes = (new DocumentType())->getActiveTypesForStudent($academicUnitId);

        $this->render('mahasiswa.templates.index', [
            'title'           => 'Template Dokumen',
            'templates'       => $templates,
            'documentTypes'   => $documentTypes,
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

        $submissionModel = new Submission();
        $docTypeId = (int) ($template['document_type_id'] ?? 1);
        $approvalRoutes = $submissionModel->getDefaultApprovalRoutes($docTypeId);
        $routeSteps = $submissionModel->getDefaultRouteStepsForDisplay($docTypeId, $template);

        $this->render('mahasiswa.templates.detail', [
            'title'          => $template['name'],
            'template'       => $template,
            'approvalRoutes' => $approvalRoutes,
            'routeSteps'     => $routeSteps,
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
            $fallback = BASE_PATH . '/public/assets/docs/sample_template.pdf';
            if (file_exists($fallback)) {
                $targetFilePath = $fallback;
            }
        }

        // Fallback teks jika berkas fisik PDF belum tersedia
        if (!$targetFilePath || !file_exists($targetFilePath)) {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $template['name']) . '_v' . ($template['version'] ?? '1') . '.txt';
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
            echo "========================================================\n";
            echo "POLITEKNIK NEGERI BATAM - TEMPLATE RESMI ELEKTRONIK\n";
            echo "========================================================\n\n";
            echo "Nama Dokumen  : " . $template['name'] . "\n";
            echo "Versi         : v" . ($template['version'] ?? '1.0') . "\n";
            echo "Unit Akademik : " . ($template['unit_name'] ?? 'Teknik Informatika') . "\n";
            echo "Kategori      : " . ($template['type_category'] ?? 'Akademik') . "\n\n";
            echo "INSTRUKSI PENGGUNAAN:\n";
            echo "1. Isi bagian bertanda [ ] dengan identitas Anda.\n";
            echo "2. JANGAN mengubah format penanda {{nomor_surat}}, {{ttd_kaprodi}}, dan {{qr_verifikasi}}.\n";
            echo "3. Simpan dokumen sebagai format PDF sebelum diajukan ke SIGNET.\n";
            exit;
        }

        $fileName = basename($targetFilePath);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if ($ext !== 'pdf' && $ext !== 'docx') {
            $fileName .= '.pdf';
            $mimeType = 'application/pdf';
        } else {
            $mimeType = ($ext === 'docx') 
                ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' 
                : 'application/pdf';
        }

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Content-Length: ' . filesize($targetFilePath));
        if (ob_get_level()) {
            ob_end_clean();
        }
        readfile($targetFilePath);
        exit;
    }
}
