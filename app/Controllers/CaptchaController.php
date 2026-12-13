<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\CaptchaService;
use Core\Controller;
use Core\Request;
use Core\Response;

class CaptchaController extends Controller {
    private CaptchaService $captchaService;

    public function __construct(?CaptchaService $captchaService = null) {
        $this->captchaService = $captchaService ?? new CaptchaService();
    }

    /**
     * Membuat tantangan CAPTCHA baru dan mengembalikan 3 opsi publik + URL gambar PNG.
     */
    public function challenge(Request $request, Response $response): void {
        $this->sendNoCacheHeaders();
        $challenge = $this->captchaService->generateChallenge();

        $response->json([
            'ok'        => true,
            'options'   => $challenge['options'],
            'image_url' => base_url('/captcha/image?t=' . $challenge['token']),
        ], 200);
    }

    /**
     * Mengirimkan gambar PNG terdistorsi dari kode CAPTCHA yang sedang aktif di sesi.
     */
    public function image(Request $request, Response $response): void {
        $png = $this->captchaService->renderCurrentChallengePng();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        if (!headers_sent()) {
            $this->sendNoCacheHeaders();
            header('Content-Type: image/png');
            header('X-Content-Type-Options: nosniff');
            header('Content-Length: ' . strlen($png));
        }

        echo $png;
        exit;
    }

    /**
     * Memverifikasi pilihan CAPTCHA pengguna terhadap sesi; otomatis regenerate jika salah.
     */
    public function verify(Request $request, Response $response): void {
        $this->sendNoCacheHeaders();
        $choice = (string) $request->input('choice', '');
        $result = $this->captchaService->verifyChoice($choice);

        if ($result['verified']) {
            $response->json([
                'ok'       => true,
                'verified' => true,
            ], 200);
        }

        $response->json([
            'ok'        => false,
            'verified'  => false,
            'message'   => 'Kode tidak cocok. Silakan pilih kode yang sesuai dengan gambar baru.',
            'options'   => $result['options'] ?? [],
            'image_url' => base_url('/captcha/image?t=' . ($result['token'] ?? '')),
        ], 422);
    }

    private function sendNoCacheHeaders(): void {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }
    }
}
