<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Models\User;

class ActionController extends Controller {
    public function signature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $this->render('dosen.perlu-tindakan.tanda-tangan', [
            'title'       => 'Perlu Tanda Tangan',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'Tanda Tangan']
            ],
            'user'        => $user,
        ], 'dosen');
    }

    public function acc(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $this->render('dosen.perlu-tindakan.acc', [
            'title'       => 'Perlu ACC',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'ACC']
            ],
            'user'        => $user,
        ], 'dosen');
    }

    public function fromStudent(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $this->render('dosen.perlu-tindakan.dari-mahasiswa', [
            'title'       => 'Dari Mahasiswa',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'Dari Mahasiswa']
            ],
            'user'        => $user,
        ], 'dosen');
    }
}
