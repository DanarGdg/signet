<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;

/**
 * Pengendali halaman publik / landing page SIGNET.
 */
class LandingController extends Controller {

    /**
     * Halaman Beranda publik SIGNET.
     */
    public function index(Request $request, Response $response): void {
        if (Session::has('user')) {
            $this->redirect(home_url_for_role((string) Session::get('role')));
            return;
        }

        $this->renderLanding('landing.index', [
            'title'      => 'Beranda',
            'activeMenu' => 'beranda',
        ]);
    }

    /**
     * Halaman Layanan SIGNET.
     */
    public function layanan(Request $request, Response $response): void {
        $this->renderLanding('landing.layanan', [
            'title'      => 'Layanan',
            'activeMenu' => 'layanan',
        ]);
    }

    /**
     * Halaman Panduan penggunaan SIGNET.
     */
    public function panduan(Request $request, Response $response): void {
        $this->renderLanding('landing.panduan', [
            'title'      => 'Panduan',
            'activeMenu' => 'panduan',
        ]);
    }

    /**
     * Halaman Tentang SIGNET.
     */
    public function tentang(Request $request, Response $response): void {
        $this->renderLanding('landing.tentang', [
            'title'      => 'Tentang',
            'activeMenu' => 'tentang',
        ]);
    }

    /**
     * Halaman Bantuan & FAQ SIGNET.
     */
    public function bantuan(Request $request, Response $response): void {
        $this->renderLanding('landing.bantuan', [
            'title'      => 'Bantuan',
            'activeMenu' => 'bantuan',
        ]);
    }

    /**
     * Merender view landing dengan layout publik penuh tanpa container wrapper tambahan.
     */
    private function renderLanding(string $view, array $data): void {
        $this->render($view, array_merge($data, [
            'isLandingView' => true,
        ]), 'public');
    }
}
