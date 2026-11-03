<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Models\User;
use App\Models\Document;

class DashboardController extends Controller {
    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        // State check: apakah mahasiswa sudah mengatur PIN dan Spesimen Tanda Tangan
        $isConfigured = !empty($user['pin_hash']) && !empty($user['signature_image']);

        // Ambil dokumen aktivitas terbaru
        $documentModel = new Document();
        $recentDocuments = $documentModel->getRecentByUser($userId, 5);

        $this->render('dashboard.index', [
            'title'           => 'Beranda',
            'user'            => $user,
            'isConfigured'    => $isConfigured,
            'recentDocuments' => $recentDocuments,
        ], 'app');
    }
}
