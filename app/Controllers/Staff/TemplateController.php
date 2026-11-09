<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;

/**
 * Controller Placeholder untuk Developer 3:
 * Menangani Manajemen Template Surat Staff TU (Upload, Histori Versi, dan Validasi Penanda).
 * Sesuai Desain Figma Wrapper #276:2.
 */
class TemplateController extends Controller {

    /**
     * Katalog template surat Staff TU
     */
    public function index(Request $request, Response $response): void {
        $templateModel = new DocumentTemplate();
        $templates = $templateModel->all();

        $this->render('staff.templates.index', [
            'title'     => 'Template Surat',
            'templates' => $templates,
        ], 'staff');
    }

    /**
     * Upload template dokumen versi baru
     */
    public function upload(Request $request, Response $response): void {
        // TODO: Dev 3 validasi file Word/PDF dan penanda placeholder wajib (nomor_surat, qr, ttd)
        $this->redirect('/staff/templates');
    }

    /**
     * Tampilkan riwayat versi template
     */
    public function versions(Request $request, Response $response, string $id): void {
        // TODO: Dev 3 ambil riwayat versi template dari document_templates
        $this->render('staff.templates.history-modal', [
            'title'      => 'Riwayat Versi Template',
            'templateId' => $id,
        ], 'staff');
    }
}
