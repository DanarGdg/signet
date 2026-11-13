<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\ArsipSurat;
use App\Models\User;
use App\Helpers\Session;

/**
 * Controller untuk Halaman Arsip Surat Staff TU & Panel Drawer Detail
 * Sesuai Desain Figma:
 * - FULL: ARSIP SURAT
 * - POV: ARSIP SURAT
 * - FULL: ARSIP SURAT - PANEL DETAIL SURAT
 * - FULL: ARSIP SURAT - SURAT DIBATALKAN
 * - POV: ARSIP SURAT - EMPTY
 */
class ArchiveController extends Controller {
    private ArsipSurat $archiveModel;
    private User $userModel;

    public function __construct() {
        $this->archiveModel = new ArsipSurat();
        $this->userModel = new User();
    }

    /**
     * Halaman Utama Arsip Surat
     */
    public function index(Request $request, Response $response): void {
        $tab = (string) $request->input('tab', 'semua');
        $search = trim((string) $request->input('search', ''));
        $year = (string) $request->input('year', '2026');
        $docType = (string) $request->input('doc_type', 'semua');
        $prodi = (string) $request->input('prodi', 'semua');

        $archives = $this->archiveModel->getArchives($tab, $search, $year, $docType, $prodi);
        $counts = $this->archiveModel->getCounts($year, $docType, $prodi, $search);

        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $this->render('staff.archive.index', [
            'title'    => 'Arsip Surat',
            'archives' => $archives,
            'counts'   => $counts,
            'tab'      => $tab,
            'search'   => $search,
            'year'     => $year,
            'docType'  => $docType,
            'prodi'    => $prodi,
            'user'     => $user,
        ], 'staff');
    }

    /**
     * Endpoint API JSON untuk memuat data Drawer sisi kanan
     */
    public function drawer(Request $request, Response $response, string $id): void {
        $detail = $this->archiveModel->getDetail($id);
        $response->json([
            'success' => $detail !== null,
            'data'    => $detail,
        ]);
    }
}
