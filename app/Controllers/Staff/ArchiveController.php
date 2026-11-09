<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Document;

/**
 * Menangani Modul Arsip Surat & Slide-over Drawer Detail.
 */
class ArchiveController extends Controller {

    /**
     * Halaman Arsip Surat
     */
    public function index(Request $request, Response $response): void {
        $docModel = new Document();
        // TODO: Dev 4 ambil dokumen yang statusnya 'signed' atau 'rejected' untuk arsip
        $archives = [];

        $this->render('staff.archive.index', [
            'title'    => 'Arsip Surat',
            'archives' => $archives,
        ], 'staff');
    }

    /**
     * Data detail untuk Slide-over Drawer sisi kanan
     */
    public function drawer(Request $request, Response $response, string $id): void {
        // TODO: Dev 4 kembalikan partial HTML atau JSON untuk drawer detail surat
        $this->render('staff.archive.detail-drawer', [
            'documentId' => $id,
        ], 'staff');
    }
}
