<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\PermintaanDosen;
use App\Models\User;
use App\Helpers\Session;

class MintaSuratController extends Controller {
    private PermintaanDosen $requestModel;
    private User $userModel;

    public function __construct() {
        $this->requestModel = new PermintaanDosen();
        $this->userModel = new User();
    }

    /**
     * Halaman index daftar permintaan surat dosen (Figma #521:1009 & #518:2)
     */
    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $tab = (string) $request->input('tab', 'aktif');
        $search = trim((string) $request->input('search', ''));

        // Ambil data spesifik dosen pengaju
        $requests = $this->requestModel->getListByRequester($userId, $tab, $search);
        if ($request->input('empty') === '1') {
            $requests = [];
        }
        $counts = $this->requestModel->getCountsByRequester($userId);

        $this->render('dosen.minta-surat.index', [
            'title'    => 'Minta Surat',
            'user'     => $user,
            'requests' => $requests,
            'counts'   => $counts,
            'tab'      => $tab,
            'search'   => $search,
        ], 'dosen');
    }
}
