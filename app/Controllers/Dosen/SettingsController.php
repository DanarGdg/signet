<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Models\User;

class SettingsController extends Controller {
    public function signature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $this->render('dosen.pengaturan.tanda-tangan', [
            'title'       => 'Tanda Tangan Saya',
            'breadcrumbs' => [
                ['label' => 'Pengaturan', 'url' => '/dosen/pengaturan/tanda-tangan'],
                ['label' => 'Tanda Tangan Saya']
            ],
            'user'        => $user,
        ], 'dosen');
    }

    public function pin(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $this->render('dosen.pengaturan.keamanan-pin', [
            'title'       => 'Keamanan PIN',
            'breadcrumbs' => [
                ['label' => 'Pengaturan', 'url' => '/dosen/pengaturan/tanda-tangan'],
                ['label' => 'Keamanan PIN']
            ],
            'user'        => $user,
        ], 'dosen');
    }
}
