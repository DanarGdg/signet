<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Controller Placeholder untuk Developer 4:
 * Menangani Log dan Riwayat Aktivitas Sistem (Audit Trail).
 * Sesuai Desain Figma Wrapper #328:2.
 */
class ActivityLogController extends Controller {

    /**
     * Halaman tabel riwayat dan log aktivitas
     */
    public function index(Request $request, Response $response): void {
        $logs = [];

        $this->render('staff.activity-logs.index', [
            'title' => 'Riwayat & Log',
            'logs'  => $logs,
        ], 'staff');
    }
}
