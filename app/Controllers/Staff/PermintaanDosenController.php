<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\PermintaanDosen;
use App\Models\User;
use App\Helpers\Session;

class PermintaanDosenController extends Controller {
    private PermintaanDosen $requestModel;
    private User $userModel;

    public function __construct() {
        $this->requestModel = new PermintaanDosen();
        $this->userModel = new User();
    }

    /**
     * Dashboard daftar permintaan dosen
     */
    public function index(Request $request, Response $response): void {
        $tab = (string) $request->input('tab', 'semua_aktif');
        $search = trim((string) $request->input('search', ''));
        $docType = (string) $request->input('doc_type', 'semua');

        $requests = $this->requestModel->getList($tab, $search, $docType);
        $counts = $this->requestModel->getCounts();

        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $this->render('staff.permintaan-dosen.index', [
            'title'     => 'Permintaan Dosen',
            'requests'  => $requests,
            'counts'    => $counts,
            'tab'       => $tab,
            'search'    => $search,
            'docType'   => $docType,
            'user'      => $user,
        ], 'staff');
    }

    /**
     * Detail rincian permintaan dosen
     */
    public function detail(Request $request, Response $response, string $id): void {
        $item = $this->requestModel->getDetail($id);

        if (!$item) {
            $this->redirect('/staff/permintaan-dosen');
            return;
        }

        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $this->render('staff.permintaan-dosen.detail', [
            'title'     => 'Detail Permintaan Dosen',
            'item'      => $item,
            'requestId' => $id,
            'user'      => $user,
        ], 'staff');
    }

    /**
     * Kirim respon dan lampirkan hasil surat langsung ke dosen
     */
    public function send(Request $request, Response $response, string $id): void {
        $note = (string) $request->input('note', '');
        $fileName = (string) $request->input('file_name', 'Surat_Kunjungan_Industri_Final.pdf');

        $numericId = is_numeric($id) ? (int)$id : 1;
        $this->requestModel->sendDirectly($numericId, [
            'file_name' => $fileName,
            'sent_note' => $note,
        ]);

        $this->redirect('/staff/permintaan-dosen/' . $id);
    }
}

