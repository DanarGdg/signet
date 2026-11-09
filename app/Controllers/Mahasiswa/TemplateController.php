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
        $template = $templateModel->getDetailsById((int) $id);

        if (!$template) {
            Flash::set('danger', 'Template dokumen tidak ditemukan.');
            $this->redirect('/templates');
        }

        $this->render('mahasiswa.templates.detail', [
            'title'    => $template['name'],
            'template' => $template,
        ], 'app');
    }

    public function download(Request $request, Response $response, string $id): void {
        $templateModel = new DocumentTemplate();
        $template = $templateModel->getDetailsById((int) $id);

        if (!$template) {
            Flash::set('danger', 'Template tidak ditemukan.');
            $this->redirect('/templates');
        }

        $filePath = BASE_PATH . '/' . ltrim($template['file_path'] ?? '', '/');

        // Fallback jika file fisik di storage belum diunggah
        if (empty($template['file_path']) || !file_exists($filePath)) {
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

        header('Content-Description: File Transfer');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Content-Length: ' . filesize($filePath));
        if (ob_get_level()) {
            ob_end_clean();
        }
        readfile($filePath);
        exit;
    }
}
