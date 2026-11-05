<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Models\User;

class SettingsController extends Controller {

    /**
     * Halaman Pengaturan > Tanda Tangan Saya (Node 68:3477)
     */
    public function signature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        if (!$user) {
            $user = [
                'id' => 1,
                'name' => 'Aulia Rahma',
                'email' => 'aulia.rahma@mhsw.pnj.ac.id',
                'nim_nip' => '250741110',
                'role' => 'mahasiswa',
                'unit_name' => 'Teknik Informatika',
                'signature_image' => null,
                'pin_hash' => null,
            ];
        }

        $this->render('settings.signature', [
            'title' => 'Pengaturan Tanda Tangan',
            'user'  => $user,
        ], 'app');
    }

    /**
     * Halaman Pengaturan > Keamanan PIN (Node 68:4601 / 71:5443)
     */
    public function pin(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        if (!$user) {
            $user = [
                'id' => 1,
                'name' => 'Aulia Rahma',
                'email' => 'aulia.rahma@mhsw.pnj.ac.id',
                'nim_nip' => '250741110',
                'role' => 'mahasiswa',
                'unit_name' => 'Teknik Informatika',
                'signature_image' => null,
                'pin_hash' => null,
            ];
        }

        $this->render('settings.pin', [
            'title' => 'Keamanan PIN',
            'user'  => $user,
        ], 'app');
    }

    /**
     * Delegasi simpan tanda tangan ke SelfSignController
     */
    public function saveSignature(Request $request, Response $response): void {
        (new SelfSignController())->saveSignature($request, $response);
    }

    /**
     * Delegasi simpan PIN ke SelfSignController
     */
    public function savePin(Request $request, Response $response): void {
        (new SelfSignController())->savePin($request, $response);
    }
}

