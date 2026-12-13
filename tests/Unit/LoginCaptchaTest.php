<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Session;
use App\Services\CaptchaService;
use RuntimeException;

class LoginCaptchaTest
{
    private string $root;

    public function __construct()
    {
        $this->root = dirname(__DIR__, 2);
    }

    private function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function resetSession(): void
    {
        $_SESSION = [];
    }

    /**
     * @return array<string, array{passed: bool}>
     */
    public function runAll(): array
    {
        $tests = [
            'testGenerateChallengeStoresFiveCharCodeAndThreeUniqueOptions',
            'testRenderPngProducesValidNonEmptyPngImage',
            'testWrongChoiceRegeneratesChallengeAndKeepsUnverified',
            'testCorrectChoiceMarksVerifiedAndConsumeIsOneTimeOnly',
            'testExpiredChallengeAndVerificationAreRejected',
            'testLoginViewUsesServerImageCaptchaWithoutStaticText',
            'testHttpCaptchaEndpointsAndLoginEnforcement',
        ];

        $results = [];
        foreach ($tests as $test) {
            $this->resetSession();
            $this->$test();
            $results[$test] = ['passed' => true];
        }

        return $results;
    }

    public function testGenerateChallengeStoresFiveCharCodeAndThreeUniqueOptions(): void
    {
        $service = new CaptchaService();
        $challenge = $service->generateChallenge();

        $code = Session::get(CaptchaService::SESSION_CODE_KEY);
        $this->assertTrue(is_string($code) && strlen($code) === 5, 'Kode CAPTCHA di sesi harus 5 karakter.');
        $this->assertTrue(preg_match('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{5}$/', $code) === 1, 'Kode CAPTCHA tidak boleh mengandung karakter ambigu 0/O/1/I.');

        $options = $challenge['options'] ?? [];
        $this->assertTrue(count($options) === 3, 'Harus ada tepat 3 pilihan opsi.');
        $this->assertTrue(count(array_unique($options)) === 3, 'Ketiga opsi harus unik.');
        $this->assertTrue(in_array($code, $options, true), 'Kode target di sesi harus termasuk di antara 3 opsi.');
        $this->assertTrue(!array_key_exists('code', $challenge) && !array_key_exists('answer', $challenge), 'Payload publik challenge tidak boleh membocorkan kunci jawaban.');
    }

    public function testRenderPngProducesValidNonEmptyPngImage(): void
    {
        $service = new CaptchaService();
        $service->generateChallenge();
        $png = $service->renderCurrentChallengePng();

        $this->assertTrue(strlen($png) > 500, 'Ukuran PNG CAPTCHA terlalu kecil / kosong.');
        $this->assertTrue(str_starts_with($png, "\x89PNG\r\n\x1a\n"), 'Output harus memiliki signature PNG yang valid.');

        $info = @getimagesizefromstring($png);
        $this->assertTrue(is_array($info), 'getimagesizefromstring harus mengenali gambar PNG.');
        $this->assertTrue(($info[0] ?? 0) === 280 && ($info[1] ?? 0) === 84, 'Dimensi PNG CAPTCHA harus 280x84.');
        $this->assertTrue(($info[2] ?? 0) === IMAGETYPE_PNG, 'Tipe gambar harus IMAGETYPE_PNG.');
    }

    public function testWrongChoiceRegeneratesChallengeAndKeepsUnverified(): void
    {
        $service = new CaptchaService();
        $initial = $service->generateChallenge();
        $initialCode = (string) Session::get(CaptchaService::SESSION_CODE_KEY);

        $wrongOption = null;
        foreach ($initial['options'] as $opt) {
            if ($opt !== $initialCode) {
                $wrongOption = $opt;
                break;
            }
        }
        $this->assertTrue(is_string($wrongOption), 'Harus ada minimal satu opsi pengecoh.');

        $result = $service->verifyChoice($wrongOption);
        $this->assertTrue($result['verified'] === false, 'Pilihan salah harus gagal diverifikasi.');
        $this->assertTrue(!$service->isVerified(), 'Sesi harus tetap belum terverifikasi saat pilihan salah.');
        $this->assertTrue(isset($result['options']) && count($result['options']) === 3, 'Pilihan salah harus langsung mengembalikan 3 opsi baru.');
        $this->assertTrue(isset($result['token']) && $result['token'] !== $initial['token'], 'Token gambar harus diperbarui setelah jawaban salah.');
        $this->assertTrue(is_string(Session::get(CaptchaService::SESSION_CODE_KEY)), 'Kode tantangan baru harus tersimpan di sesi.');
    }

    public function testCorrectChoiceMarksVerifiedAndConsumeIsOneTimeOnly(): void
    {
        $service = new CaptchaService();
        $service->generateChallenge();
        $code = (string) Session::get(CaptchaService::SESSION_CODE_KEY);

        $result = $service->verifyChoice(strtolower($code));
        $this->assertTrue($result['verified'] === true, 'Pilihan benar harus lolos verifikasi (case-insensitive).');
        $this->assertTrue($service->isVerified(), 'Sesi harus bertanda terverifikasi.');
        $this->assertTrue(!Session::has(CaptchaService::SESSION_CODE_KEY), 'Kode tantangan aktif harus dihapus setelah berhasil diverifikasi.');

        $this->assertTrue($service->consumeVerification() === true, 'Konsumsi pertama harus berhasil.');
        $this->assertTrue($service->isVerified() === false, 'Setelah dikonsumsi, status verifikasi harus habis.');
        $this->assertTrue($service->consumeVerification() === false, 'Konsumsi kedua tidak boleh berhasil (sekali pakai).');
    }

    public function testExpiredChallengeAndVerificationAreRejected(): void
    {
        $service = new CaptchaService();
        $service->generateChallenge();
        $code = (string) Session::get(CaptchaService::SESSION_CODE_KEY);

        // Simulasikan tantangan kedaluwarsa (> 5 menit)
        Session::set(CaptchaService::SESSION_ISSUED_AT_KEY, time() - 360);
        $expiredResult = $service->verifyChoice($code);
        $this->assertTrue($expiredResult['verified'] === false, 'Tantangan yang kedaluwarsa harus ditolak.');

        // Simulasikan status verifikasi kedaluwarsa (> 5 menit)
        Session::set(CaptchaService::SESSION_VERIFIED_AT_KEY, time() - 360);
        $this->assertTrue($service->isVerified() === false, 'Verifikasi yang kedaluwarsa tidak boleh dianggap valid.');
        $this->assertTrue($service->consumeVerification() === false, 'consumeVerification harus menolak verifikasi kedaluwarsa.');
    }

    public function testLoginViewUsesServerImageCaptchaWithoutStaticText(): void
    {
        $loginView = file_get_contents($this->root . '/app/Views/auth/login.php');
        $this->assertTrue($loginView !== false, 'app/Views/auth/login.php harus dapat dibaca.');

        $this->assertTrue(!str_contains($loginView, 'captchaTargetCode'), 'Elemen teks statis #captchaTargetCode tidak boleh ada lagi.');
        $this->assertTrue(!str_contains($loginView, '>K7M4<'), 'Teks statis K7M4 tidak boleh ada lagi di login.php.');
        $this->assertTrue(str_contains($loginView, 'id="captchaChallengeImg"'), 'Modal harus memuat <img> #captchaChallengeImg.');
        $this->assertTrue(str_contains($loginView, 'id="captchaRefreshBtn"'), 'Modal harus menyediakan tombol refresh #captchaRefreshBtn.');
        $this->assertTrue(str_contains($loginView, '/captcha/challenge'), 'Script login harus mengambil challenge dari /captcha/challenge.');
        $this->assertTrue(str_contains($loginView, '/captcha/verify'), 'Script login harus memverifikasi pilihan ke /captcha/verify.');
    }

    public function testHttpCaptchaEndpointsAndLoginEnforcement(): void
    {
        $port = random_int(18400, 18999);
        $baseUrl = 'http://127.0.0.1:' . $port;
        $publicDir = $this->root . DIRECTORY_SEPARATOR . 'public';

        $cmd = sprintf('php -S 127.0.0.1:%d -t %s', $port, escapeshellarg($publicDir));
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = proc_open($cmd, $descriptors, $pipes, $this->root);
        $this->assertTrue(is_resource($proc), 'Gagal menjalankan PHP built-in server sementara.');

        try {
            $ready = false;
            for ($i = 0; $i < 25; $i++) {
                $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
                if (is_resource($fp)) {
                    fclose($fp);
                    $ready = true;
                    break;
                }
                usleep(100000);
            }
            $this->assertTrue($ready, 'Server sementara tidak siap menerima koneksi.');

            // 1. Buka /login untuk mendapatkan PHPSESSID dan CSRF token
            $loginGet = $this->httpRequest($baseUrl . '/login', 'GET');
            $this->assertTrue($loginGet['code'] === 200, 'GET /login harus mengembalikan HTTP 200.');
            preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', $loginGet['headers'], $sm);
            $sessId = (string) ($sm[1] ?? '');
            preg_match('/name="_csrf_token"\s+value="([^"]+)"/i', $loginGet['body'], $cm);
            $csrf = (string) ($cm[1] ?? '');
            $this->assertTrue($sessId !== '' && $csrf !== '', 'Harus memperoleh PHPSESSID dan CSRF token dari /login.');

            // 2. Panggil GET /captcha/challenge
            $challengeResp = $this->httpRequest($baseUrl . '/captcha/challenge', 'GET', $sessId, [
                'Accept: application/json',
                'X-Requested-With: XMLHttpRequest',
            ]);
            $this->assertTrue($challengeResp['code'] === 200, 'GET /captcha/challenge harus mengembalikan HTTP 200.');
            $this->assertTrue(stripos($challengeResp['headers'], 'no-store') !== false, 'GET /captcha/challenge harus menyertakan Cache-Control: no-store.');
            $challengeData = json_decode($challengeResp['body'], true);
            $this->assertTrue(
                is_array($challengeData)
                && ($challengeData['ok'] ?? false) === true
                && is_array($challengeData['options'] ?? null)
                && count($challengeData['options']) === 3
                && is_string($challengeData['image_url'] ?? null),
                'Respon JSON /captcha/challenge harus berisi ok=true, 3 options, dan image_url.'
            );

            // 3. Panggil GET /captcha/image
            $imgResp = $this->httpRequest($baseUrl . '/captcha/image', 'GET', $sessId);
            $this->assertTrue($imgResp['code'] === 200, 'GET /captcha/image harus mengembalikan HTTP 200.');
            $this->assertTrue(stripos($imgResp['headers'], 'Content-Type: image/png') !== false, 'GET /captcha/image harus mengembalikan Content-Type: image/png.');
            $this->assertTrue(str_starts_with($imgResp['body'], "\x89PNG\r\n\x1a\n"), 'Body /captcha/image harus berupa PNG valid.');

            // 4. POST /login langsung tanpa verifikasi CAPTCHA harus ditolak kembali ke /login
            $loginPost = $this->httpRequest(
                $baseUrl . '/login',
                'POST',
                $sessId,
                ['Content-Type: application/x-www-form-urlencoded'],
                http_build_query([
                    'identifier'  => 'admin@pnj.ac.id',
                    'password'    => '123456',
                    '_csrf_token' => $csrf,
                ])
            );
            $this->assertTrue($loginPost['code'] === 302, 'POST /login tanpa CAPTCHA harus redirect 302.');
            $this->assertTrue(preg_match('/Location:\s*[^\r\n]*\/login/i', $loginPost['headers']) === 1, 'POST /login tanpa CAPTCHA harus diarahkan kembali ke /login.');

            // 5. Pastikan pesan flash CAPTCHA muncul saat halaman /login dimuat ulang
            $loginAfter = $this->httpRequest($baseUrl . '/login', 'GET', $sessId);
            $this->assertTrue(str_contains($loginAfter['body'], 'Silakan selesaikan verifikasi CAPTCHA terlebih dahulu.'), 'Flash error CAPTCHA harus tampil pada /login.');
        } finally {
            foreach ($pipes as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }
            @proc_terminate($proc);
            @proc_close($proc);
        }
    }

    /**
     * @param list<string> $headers
     * @return array{code: int, headers: string, body: string}
     */
    private function httpRequest(string $url, string $method, string $sessId = '', array $headers = [], ?string $body = null): array
    {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CUSTOMREQUEST  => $method,
        ];
        if ($sessId !== '') {
            $opts[CURLOPT_COOKIE] = 'PHPSESSID=' . $sessId;
        }
        if ($headers !== []) {
            $opts[CURLOPT_HTTPHEADER] = $headers;
        }
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        $raw = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        return [
            'code'    => $code,
            'headers' => substr($raw, 0, $headerSize),
            'body'    => substr($raw, $headerSize),
        ];
    }
}
