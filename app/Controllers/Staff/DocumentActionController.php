<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;

/**
 * Controller Placeholder untuk Developer 2:
 * Menangani Aksi Teruskan Dokumen, Tolak/Revisi Dokumen, dan Ubah Alur Verifikasi.
 * Sesuai Desain Figma Frame #233:2174, #236:2, dan #237:454.
 */
class DocumentActionController extends Controller {

    /**
     * Teruskan dokumen ke tahap verifikator / penandatangan berikutnya
     */
    public function forward(Request $request, Response $response, string $id): void {
        // TODO: Dev 2 implementasi update verification step dan status dokumen
        Flash::set('success', "Dokumen #{$id} berhasil diteruskan ke tahap berikutnya.");
        $this->redirect('/staff/queue/needs-review');
    }

    /**
     * Tolak atau kembalikan dokumen untuk revisi dengan alasan penolakan
     */
    public function reject(Request $request, Response $response, string $id): void {
        $reason = trim((string) $request->input('rejection_reason', ''));
        // TODO: Dev 2 implementasi pencatatan alasan penolakan dan update status menjadi 'rejected' / 'revision_needed'
        Flash::set('warning', "Dokumen #{$id} telah ditolak/diminta revisi.");
        $this->redirect('/staff/queue/needs-review');
    }

    /**
     * Ubah rantai alur verifikator atau penandatangan dokumen
     */
    public function changeRoute(Request $request, Response $response, string $id): void {
        // TODO: Dev 2 implementasi penataan ulang alur approval_routes / verification_steps
        Flash::set('info', "Alur verifikasi dokumen #{$id} berhasil diperbarui.");
        $this->redirect('/staff/queue/needs-review');
    }
}
