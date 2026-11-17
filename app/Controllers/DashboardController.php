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

        // Modular role-based routing (4 peran mutlak: master_admin, staff_tu, dosen, mahasiswa)
        if ($role === 'master_admin') {
            $this->redirect('/admin/beranda');
            return;
        } elseif ($role === 'staff_tu') {
            $this->redirect('/staff/dashboard');
            return;
        } elseif ($role === 'dosen') {
            $this->redirect('/dosen/beranda');
            return;
        }

        // State check: apakah mahasiswa sudah mengatur PIN dan Spesimen Tanda Tangan
        $isConfigured = (!empty($user['pin_hash']) || !empty($user['has_pin'])) && (!empty($user['signature_image']) || !empty($user['has_signature']));

        // Parameter pembantu pengujian UI/UX Figma
        $stateParam = $request->input('state');
        if ($stateParam === 'empty') {
            $isConfigured = false;
        } elseif ($stateParam === 'configured') {
            $isConfigured = true;
        }

        // Ambil dokumen aktivitas terbaru dan metrik dashboard
        $documentModel = new Document();
        try {
            $metrics = $documentModel->getDashboardMetrics($userId);
            $recentDocuments = $documentModel->getRecentByUser($userId, 5);
        } catch (\Throwable $e) {
            $metrics = ['in_progress' => 0, 'completed' => 0, 'action_needed' => 0, 'total' => 0];
            $recentDocuments = [];
        }

        $this->render('mahasiswa.dashboard.index', [
            'title'           => 'Beranda',
            'user'            => $user,
            'isConfigured'    => $isConfigured,
            'metrics'         => $metrics,
            'counts'          => $metrics,
            'stats'           => $metrics,
            'recentDocuments' => $recentDocuments,
        ], 'app');
    }
}
