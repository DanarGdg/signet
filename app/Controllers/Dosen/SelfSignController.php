<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Models\User;

class SelfSignController extends Controller {
    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $this->render('dosen.tanda-tangan-sendiri.index', [
            'title'       => 'Tanda Tangan Sendiri',
            'breadcrumbs' => [
                ['label' => 'Tanda Tangan Sendiri']
            ],
            'user'        => $user,
        ], 'dosen');
    }
}
