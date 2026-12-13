<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Session;

class CaptchaService {
    public const SESSION_CODE_KEY = '_captcha_code';
    public const SESSION_OPTIONS_KEY = '_captcha_options';
    public const SESSION_ISSUED_AT_KEY = '_captcha_issued_at';
    public const SESSION_VERIFIED_AT_KEY = '_captcha_verified_at';

    // Karakter mudah dibaca (tanpa 0/O atau 1/I)
    private const CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const CODE_LENGTH = 5;
    private const CHALLENGE_TTL_SECONDS = 300;
    private const VERIFIED_TTL_SECONDS = 300;

    /**
     * Membuat tantangan CAPTCHA baru di sesi dan mengembalikan opsi publik + token cache-buster.
     *
     * @return array{options: list<string>, token: string}
     */
    public function generateChallenge(): array {
        $code = $this->randomCode(self::CODE_LENGTH);
        $options = $this->buildOptions($code);
        $now = time();

        Session::set(self::SESSION_CODE_KEY, $code);
        Session::set(self::SESSION_OPTIONS_KEY, $options);
        Session::set(self::SESSION_ISSUED_AT_KEY, $now);
        Session::remove(self::SESSION_VERIFIED_AT_KEY);

        return [
            'options' => $options,
            'token'   => bin2hex(random_bytes(8)),
        ];
    }

    /**
     * Memverifikasi pilihan pengguna terhadap kode yang tersimpan di sesi.
     * Jika salah atau kedaluwarsa, tantangan lama langsung dihanguskan dan diganti baru.
     *
     * @return array{verified: bool, options?: list<string>, token?: string}
     */
    public function verifyChoice(string $choice): array {
        $expected = Session::get(self::SESSION_CODE_KEY);
        $issuedAt = Session::get(self::SESSION_ISSUED_AT_KEY);
        $normalized = strtoupper(trim($choice));

        $isFresh = is_string($expected)
            && $expected !== ''
            && is_int($issuedAt)
            && (time() - $issuedAt) <= self::CHALLENGE_TTL_SECONDS;

        if ($isFresh && $normalized !== '' && hash_equals($expected, $normalized)) {
            Session::set(self::SESSION_VERIFIED_AT_KEY, time());
            Session::remove(self::SESSION_CODE_KEY);
            Session::remove(self::SESSION_OPTIONS_KEY);
            Session::remove(self::SESSION_ISSUED_AT_KEY);

            return ['verified' => true];
        }

        $next = $this->generateChallenge();

        return [
            'verified' => false,
            'options'  => $next['options'],
            'token'    => $next['token'],
        ];
    }

    /**
     * Memeriksa apakah sesi saat ini memiliki verifikasi CAPTCHA yang masih aktif.
     */
    public function isVerified(): bool {
        $verifiedAt = Session::get(self::SESSION_VERIFIED_AT_KEY);
        if (!is_int($verifiedAt)) {
            return false;
        }

        return (time() - $verifiedAt) <= self::VERIFIED_TTL_SECONDS;
    }

    /**
     * Memvalidasi lalu langsung mengonsumsi status verifikasi CAPTCHA (sekali pakai).
     */
    public function consumeVerification(): bool {
        $valid = $this->isVerified();

        Session::remove(self::SESSION_VERIFIED_AT_KEY);
        Session::remove(self::SESSION_CODE_KEY);
        Session::remove(self::SESSION_OPTIONS_KEY);
        Session::remove(self::SESSION_ISSUED_AT_KEY);

        return $valid;
    }

    /**
     * Merender gambar PNG untuk kode tantangan yang sedang aktif di sesi.
     */
    public function renderCurrentChallengePng(): string {
        $code = Session::get(self::SESSION_CODE_KEY);
        $issuedAt = Session::get(self::SESSION_ISSUED_AT_KEY);

        if (
            !is_string($code)
            || $code === ''
            || !is_int($issuedAt)
            || (time() - $issuedAt) > self::CHALLENGE_TTL_SECONDS
        ) {
            $this->generateChallenge();
            $code = (string) Session::get(self::SESSION_CODE_KEY, 'K7M4P');
        }

        return $this->renderPng($code);
    }

    /**
     * Menghasilkan biner PNG terdistorsi dengan rotasi karakter, noise, garis pengganggu, dan wave warp.
     */
    public function renderPng(string $code, int $width = 280, int $height = 84): string {
        if (!extension_loaded('gd')) {
            throw new \RuntimeException('Ekstensi PHP GD dibutuhkan untuk merender gambar CAPTCHA.');
        }

        $img = imagecreatetruecolor($width, $height);
        if ($img === false) {
            throw new \RuntimeException('Gagal membuat kanvas gambar CAPTCHA.');
        }

        if (function_exists('imageantialias')) {
            @imageantialias($img, true);
        }

        // Latar belakang gradien lembut sesuai palet SIGNET (#E6F4F8 -> #D4ECF4)
        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / max(1, $height - 1);
            $r = (int) round(234 - ($ratio * 20));
            $g = (int) round(246 - ($ratio * 10));
            $b = (int) round(250 - ($ratio * 6));
            $rowColor = imagecolorallocate($img, $r, $g, $b);
            if ($rowColor !== false) {
                imageline($img, 0, $y, $width - 1, $y, $rowColor);
            }
        }

        // Garis latar pengganggu tipis
        $bgLineColors = [
            imagecolorallocate($img, 180, 217, 230),
            imagecolorallocate($img, 158, 205, 221),
            imagecolorallocate($img, 195, 224, 235),
        ];
        for ($i = 0; $i < 8; $i++) {
            $col = $bgLineColors[$i % count($bgLineColors)];
            if ($col === false) {
                continue;
            }
            imageline(
                $img,
                random_int(0, $width - 1),
                random_int(0, $height - 1),
                random_int(0, $width - 1),
                random_int(0, $height - 1),
                $col
            );
        }

        // Noise titik latar belakang
        $dotColors = [
            imagecolorallocate($img, 122, 180, 198),
            imagecolorallocate($img, 96, 162, 184),
            imagecolorallocate($img, 162, 206, 220),
        ];
        for ($i = 0; $i < 220; $i++) {
            $col = $dotColors[$i % count($dotColors)];
            if ($col === false) {
                continue;
            }
            imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $col);
        }

        // Gambar tiap karakter dengan rotasi & variasi posisi
        $fontPath = $this->resolveFontPath();
        $textPalette = [
            [0, 81, 104],   // #005168
            [0, 99, 126],   // #00637E
            [11, 58, 83],   // #0B3A53
            [10, 77, 104],  // #0A4D68
            [11, 31, 58],   // #0B1F3A
        ];
        $shadowColor = imagecolorallocate($img, 168, 210, 224);

        $chars = str_split($code);
        $charCount = max(1, count($chars));
        $paddingX = 24;
        $slotWidth = (int) floor(($width - ($paddingX * 2)) / $charCount);

        foreach ($chars as $idx => $ch) {
            $rgb = $textPalette[random_int(0, count($textPalette) - 1)];
            $textColor = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
            if ($textColor === false) {
                continue;
            }

            if ($fontPath !== null && function_exists('imagettftext')) {
                $fontSize = random_int(25, 29);
                $angle = random_int(-18, 18);
                $x = $paddingX + ($idx * $slotWidth) + random_int(2, 10);
                $y = (int) round($height * 0.68) + random_int(-6, 7);

                if ($shadowColor !== false) {
                    imagettftext($img, $fontSize, $angle, $x + 2, $y + 2, $shadowColor, $fontPath, $ch);
                }
                imagettftext($img, $fontSize, $angle, $x, $y, $textColor, $fontPath, $ch);
            } else {
                $this->drawFallbackRotatedChar(
                    $img,
                    $ch,
                    $paddingX + ($idx * $slotWidth) + random_int(2, 8),
                    (int) round($height * 0.22) + random_int(-4, 6),
                    $rgb
                );
            }
        }

        // Kurva sinusoidal pengganggu di depan karakter (mempersulit segmentasi OCR)
        $fgCurveColors = [
            imagecolorallocate($img, 76, 154, 178),
            imagecolorallocate($img, 108, 174, 194),
        ];
        for ($c = 0; $c < 2; $c++) {
            $col = $fgCurveColors[$c % count($fgCurveColors)];
            if ($col === false) {
                continue;
            }
            $amp = random_int(5, 11);
            $freq = random_int(14, 24) / 1000.0;
            $phase = random_int(0, 628) / 100.0;
            $baseY = random_int(22, $height - 22);

            $prevX = 0;
            $prevY = (int) round($baseY + sin($phase) * $amp);
            for ($x = 4; $x < $width; $x += 4) {
                $curY = (int) round($baseY + sin(($x * $freq) + $phase) * $amp);
                imageline($img, $prevX, $prevY, $x, $curY, $col);
                $prevX = $x;
                $prevY = $curY;
            }
        }

        // Distorsi gelombang halus (wave warp) di seluruh gambar
        $warped = $this->applyWaveDistortion($img, $width, $height);
        imagedestroy($img);

        ob_start();
        imagepng($warped, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($warped);

        return $binary;
    }

    private function randomCode(int $length): string {
        $chars = self::CHARSET;
        $maxIdx = strlen($chars) - 1;
        $code = '';

        while (strlen($code) < $length) {
            $ch = $chars[random_int(0, $maxIdx)];
            if (!str_contains($code, $ch)) {
                $code .= $ch;
            }
        }

        return $code;
    }

    /**
     * Membangun 3 opsi (1 benar + 2 pengecoh mirip) lalu mengacak urutannya.
     *
     * @return list<string>
     */
    private function buildOptions(string $code): array {
        $list = [$code];
        $len = strlen($code);

        if ($len >= 4) {
            $decoy1 = $this->swapTwoChars($code, 1, 2);
            if (!in_array($decoy1, $list, true)) {
                $list[] = $decoy1;
            }

            $decoy2 = $this->swapTwoChars($code, 0, $len - 1);
            if (!in_array($decoy2, $list, true)) {
                $list[] = $decoy2;
            }
        }

        while (count($list) < 3) {
            $extra = $this->randomCode(strlen($code));
            if (!in_array($extra, $list, true)) {
                $list[] = $extra;
            }
        }

        for ($i = count($list) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
        }

        return $list;
    }

    private function swapTwoChars(string $str, int $i, int $j): string {
        $arr = str_split($str);
        [$arr[$i], $arr[$j]] = [$arr[$j], $arr[$i]];

        return implode('', $arr);
    }

    private function resolveFontPath(): ?string {
        $candidates = [
            // Windows
            'C:\\Windows\\Fonts\\arialbd.ttf',
            'C:\\Windows\\Fonts\\verdanab.ttf',
            'C:\\Windows\\Fonts\\segoeuib.ttf',
            'C:\\Windows\\Fonts\\consolab.ttf',
            'C:\\Windows\\Fonts\\arial.ttf',
            // Linux
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/truetype/freefont/FreeSansBold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            // macOS
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
            '/Library/Fonts/Arial Bold.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Fallback jika tidak ada file TTF di sistem: render font bawaan GD lalu perbesar & rotasi.
     *
     * @param array{0: int, 1: int, 2: int} $rgb
     */
    private function drawFallbackRotatedChar(\GdImage $canvas, string $ch, int $destX, int $destY, array $rgb): void {
        $glyph = imagecreatetruecolor(18, 22);
        if ($glyph === false) {
            return;
        }
        $transparent = imagecolorallocate($glyph, 255, 0, 255);
        $fg = imagecolorallocate($glyph, $rgb[0], $rgb[1], $rgb[2]);
        if ($transparent === false || $fg === false) {
            imagedestroy($glyph);
            return;
        }

        imagefill($glyph, 0, 0, $transparent);
        imagecolortransparent($glyph, $transparent);
        imagestring($glyph, 5, 4, 3, $ch, $fg);

        $scaled = imagescale($glyph, 36, 44, IMG_NEAREST_NEIGHBOUR);
        imagedestroy($glyph);
        if ($scaled === false) {
            return;
        }

        $rotated = imagerotate($scaled, (float) random_int(-16, 16), $transparent);
        imagedestroy($scaled);
        if ($rotated === false) {
            return;
        }
        imagecolortransparent($rotated, $transparent);
        imagecopy($canvas, $rotated, $destX, $destY, 0, 0, imagesx($rotated), imagesy($rotated));
        imagedestroy($rotated);
    }

    private function applyWaveDistortion(\GdImage $src, int $width, int $height): \GdImage {
        $dst = imagecreatetruecolor($width, $height);
        if ($dst === false) {
            return $src;
        }

        $bg = imagecolorallocate($dst, 224, 242, 248);
        if ($bg !== false) {
            imagefill($dst, 0, 0, $bg);
        }

        $ampX = 2.0;
        $ampY = 2.4;
        $periodX = (float) random_int(65, 95);
        $periodY = (float) random_int(55, 85);
        $phaseX = random_int(0, 628) / 100.0;
        $phaseY = random_int(0, 628) / 100.0;

        for ($y = 0; $y < $height; $y++) {
            $offsetX = sin(($y / $periodY) * 2.0 * M_PI + $phaseY) * $ampX;
            for ($x = 0; $x < $width; $x++) {
                $offsetY = sin(($x / $periodX) * 2.0 * M_PI + $phaseX) * $ampY;
                $srcX = (int) round($x + $offsetX);
                $srcY = (int) round($y + $offsetY);

                if ($srcX >= 0 && $srcX < $width && $srcY >= 0 && $srcY < $height) {
                    $color = imagecolorat($src, $srcX, $srcY);
                    if ($color !== false) {
                        imagesetpixel($dst, $x, $y, $color);
                    }
                }
            }
        }

        return $dst;
    }
}
