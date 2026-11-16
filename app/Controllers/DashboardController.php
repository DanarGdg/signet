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
        $role = (string) Session::get('role', 'mahasiswa');
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        // Modular role-based routing
        if ($role === 'master_admin') {
            $this->redirect(home_url_for_role($role));
            return;
        } elseif ($role === 'staff_tu') {
            $this->redirect(home_url_for_role($role));
            return;
        } elseif (in_array($role, ['dosen', 'verifikator', 'penandatangan'], true)) {
            $this->redirect(home_url_for_role($role));
            return;
        }

        // State check: apakah mahasiswa sudah mengatur PIN dan Spesimen Tanda Tangan
        $isConfigured = !empty($user['pin_hash']) && !empty($user['signature_image']);

        // Parameter pembantu pengujian UI/UX Figma
        $stateParam = $request->input('state');
        if ($stateParam === 'empty') {
            $isConfigured = false;
        } elseif ($stateParam === 'configured') {
            $isConfigured = true;
        }

        // Ambil dokumen aktivitas terbaru
        $documentModel = new Document();
        $recentDocuments = $documentModel->getRecentByUser($userId, 5);

        $this->render('mahasiswa.dashboard.index', [
            'title'           => 'Beranda',
            'user'            => $user,
            'isConfigured'    => $isConfigured,
            'recentDocuments' => $recentDocuments,
        ], 'app');
    }
}
