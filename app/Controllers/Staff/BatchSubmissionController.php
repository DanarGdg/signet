<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;

/**
 * Controller Placeholder untuk Developer 2:
 * Menangani Pengajuan Masal (Batch Submission).
 * Sesuai Desain Figma Wrapper #289:10643.
 */
class BatchSubmissionController extends Controller {

    /**
     * Halaman form pengajuan masal & dropzone file
     */
    public function index(Request $request, Response $response): void {
        $this->render('staff.batch-submission.index', [
            'title' => 'Pengajuan Masal',
        ], 'staff');
    }

    /**
     * Proses batch upload berkas
     */
    public function upload(Request $request, Response $response): void {
        // TODO: Dev 2 implementasi pemrosesan multi-upload berkas atau data CSV
        $this->redirect('/staff/batch/result');
    }

    /**
     * Halaman laporan hasil batch upload
     */
    public function result(Request $request, Response $response): void {
        $this->render('staff.batch-submission.result', [
            'title' => 'Hasil Pengajuan Masal',
        ], 'staff');
    }
}
