<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Controller Placeholder untuk Developer 4:
 * Menangani Permintaan Berkas / Surat dari Dosen.
 * Sesuai Desain Figma Wrapper #296:13961.
 */
class LecturerRequestController extends Controller {

    /**
     * Dashboard permintaan dosen
     */
    public function index(Request $request, Response $response): void {
        $requests = [];

        $this->render('staff.lecturer-requests.index', [
            'title'    => 'Permintaan Dosen',
            'requests' => $requests,
        ], 'staff');
    }

    /**
     * Detail rincian permintaan dosen
     */
    public function detail(Request $request, Response $response, string $id): void {
        $this->render('staff.lecturer-requests.detail', [
            'title'     => 'Detail Permintaan Dosen',
            'requestId' => $id,
        ], 'staff');
    }

    /**
     * Kirim respon dan lampirkan hasil surat langsung ke dosen
     */
    public function send(Request $request, Response $response, string $id): void {
        // TODO: Dev 4 upload berkas balasan dan update status permintaan dosen
        $this->redirect('/staff/lecturer-requests');
    }
}
