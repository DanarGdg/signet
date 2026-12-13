<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use App\Helpers\Session;
use App\Models\DosenDashboard;
use App\Models\User;
use Core\Controller;
use Core\Request;
use Core\Response;

class DashboardController extends Controller {
    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');
        $dashboard = (new DosenDashboard())->overviewForUser($userId);

        $this->render('dosen.dashboard.index', [
            'title'       => 'Beranda',
            'breadcrumbs' => [
                ['label' => 'Beranda']
            ],
            'user'        => $user,
            'stats'       => $dashboard['stats'],
            'documents'   => $dashboard['documents'],
            'olderCount'  => $dashboard['older_count'],
        ], 'dosen');
    }
}
