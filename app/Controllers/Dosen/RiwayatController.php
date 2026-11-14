<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Document;
use App\Models\User;
use App\Helpers\Session;

class RiwayatController extends Controller {
    private Document $documentModel;
    private User $userModel;

    public function __construct() {
        $this->documentModel = new Document();
        $this->userModel = new User();
    }

    /**
     * Halaman index tabel riwayat tindakan dokumen dosen (Figma #537:5111 & #537:6005)
     */
    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $search = trim((string) ($request->input('q') ?? $request->input('search') ?? ''));
        $period = (string) ($request->input('periode') ?? $request->input('period') ?? '30_days');
        if (!in_array($period, ['30_days', '3_months', 'this_year', 'all'], true)) {
            $period = '30_days';
        }
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;

        // Ambil data riwayat audit
        if ($request->input('empty') === '1') {
            $history = [
                'items'       => [],
                'total'       => 0,
                'page'        => 1,
                'per_page'    => $perPage,
                'total_pages' => 1,
            ];
        } else {
            $history = $this->documentModel->getAuditHistoryForLecturer(
                $userId,
                $search !== '' ? $search : null,
                $period,
                $page,
                $perPage
            );
        }

        $this->render('dosen.riwayat.index', [
            'title'       => 'Riwayat',
            'user'        => $user,
            'items'       => $history['items'],
            'total'       => $history['total'],
            'page'        => $history['page'],
            'perPage'     => $history['per_page'],
            'totalPages'  => $history['total_pages'],
            'search'      => $search,
            'period'      => $period,
        ], 'dosen');
    }
}
