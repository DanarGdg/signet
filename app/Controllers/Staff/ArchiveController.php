<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Archive;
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
    private Archive $archiveModel;
    private User $userModel;

    public function __construct() {
        $this->archiveModel = new Archive();
        $this->userModel = new User();
    }

    /**
     * Halaman Utama Arsip Surat
     */
    public function index(Request $request, Response $response): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }

        $tab = (string) $request->input('tab', 'semua');
        $search = trim((string) $request->input('search', ''));
        $year = (string) $request->input('year', '2026');
        $docType = (string) $request->input('doc_type', 'semua');
        $prodi = (string) $request->input('prodi', 'semua');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;

        $totalItems = $this->archiveModel->countArchives($tab, $search, $year, $docType, $prodi);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $archives = $this->archiveModel->getArchives($tab, $search, $year, $docType, $prodi, $perPage, $offset);
        $counts = $this->archiveModel->getCounts($year, $docType, $prodi, $search);

        $this->render('staff.archive.index', [
            'title'      => 'Arsip Surat',
            'archives'   => $archives,
            'counts'     => $counts,
            'tab'        => $tab,
            'search'     => $search,
            'year'       => $year,
            'docType'    => $docType,
            'prodi'      => $prodi,
            'user'       => $user,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $totalItems,
                'total_pages' => $totalPages,
            ],
        ], 'staff');
    }

    /**
     * Endpoint API JSON untuk memuat data Drawer sisi kanan
     */
    public function drawer(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }

        $detail = $this->archiveModel->getDetail($id);
        $response->json([
            'success' => $detail !== null,
            'data'    => $detail,
        ]);
    }
}
