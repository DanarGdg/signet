<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * Jembatan PHP -> Node.js untuk memindai penanda dan menempelkan tanda tangan
 * pada PDF.
 *
 * Sebelumnya kegagalan di sisi Node.js (dependensi belum terpasang, Node tidak
 * ada, PDF rusak) semuanya dilaporkan sebagai "tidak dapat mengekstrak teks
 * penanda", sehingga penyebab sebenarnya tidak pernah terlihat. Sekarang
 * setiap kegagalan punya kode dan pesan tersendiri.
 */
class PdfSigner {
    /** Versi Node.js minimum yang dibutuhkan pdf2json 4.x. */
    private const MIN_NODE_VERSION = '22.23.2';

    /** Modul yang wajib ada di node_modules agar scanner/stamper bisa jalan. */
    private const REQUIRED_MODULES = ['pdf2json', 'pdf-lib', 'qrcode', 'pngjs'];

    /**
     * Pindai file PDF untuk mencari penanda {{ttd}}, {{ttd_*}}, {{qr_verifikasi}}, dan {{nomor_surat}}.
     * Mengembalikan struktur array informasi penanda, koordinat, dan status kelengkapan.
     *
     * @param string[] $expectedMarkers
     * @param array{strict_ttd?: bool} $options
     */
    public static function scanMarkers(string $pdfPath, array $expectedMarkers = [], array $options = []): array {
        if (!file_exists($pdfPath)) {
            return self::failure('File dokumen PDF tidak ditemukan.', 'file_not_found');
        }

        if ($expectedMarkers !== []) {
            if (count($expectedMarkers) > 30) {
                return self::failure('Jumlah penanda PDF melebihi batas yang diizinkan.', 'invalid_markers');
            }
            foreach ($expectedMarkers as $marker) {
                if (!is_string($marker) || preg_match('/^\{\{[a-zA-Z0-9_]+\}\}$/', $marker) !== 1) {
                    return self::failure('Format penanda PDF tidak valid.', 'invalid_markers');
                }
            }
            $expectedMarkers = array_values(array_unique($expectedMarkers));
        }

        $scriptPath = BASE_PATH . '/bin/scan_markers.js';
        if (!file_exists($scriptPath)) {
            return self::failure('Script scanner penanda tidak ditemukan (bin/scan_markers.js).', 'script_missing');
        }

        $preflight = self::preflight();
        if ($preflight !== null) {
            return $preflight;
        }

        $args = [$scriptPath, $pdfPath];
        if ($expectedMarkers !== []) {
            $encodedMarkers = json_encode($expectedMarkers, JSON_UNESCAPED_UNICODE);
            if ($encodedMarkers === false) {
                return self::failure('Daftar penanda PDF tidak dapat diproses.', 'invalid_markers');
            }
            $args[] = 'base64:' . base64_encode($encodedMarkers);
        }
        if (!empty($options['strict_ttd'])) {
            $args[] = '--strict-ttd';
        }
        $result = self::runNode($args);
        $payload = self::decodeJson($result['stdout']);

        if ($payload === null) {
            $detail = self::shortError($result['stderr']);
            $message = 'Gagal memindai penanda pada PDF';
            $message .= $detail !== '' ? ': ' . $detail : '.';
            return self::failure($message, 'scan_failed');
        }

        if (($payload['status'] ?? '') === 'error') {
            return self::failure(
                (string)($payload['message'] ?? 'Gagal memindai penanda pada PDF.'),
                (string)($payload['code'] ?? 'scan_failed'),
                $payload
            );
        }

        $payload['markers'] = is_array($payload['markers'] ?? null) ? $payload['markers'] : [];
        $payload['missing'] = is_array($payload['missing'] ?? null) ? $payload['missing'] : [];
        $payload['orphan_markers'] = is_array($payload['orphan_markers'] ?? null) ? $payload['orphan_markers'] : [];
        $payload['has_ttd'] = !empty($payload['has_ttd']);
        $payload['has_qr'] = !empty($payload['has_qr']);
        $payload['has_nomor_surat'] = !empty($payload['has_nomor_surat']);
        $payload['has_markers'] = !empty($payload['has_markers']);

        return $payload;
    }

    /**
     * Memindai himpunan penanda tanda tangan aktual ({{ttd}}, {{ttd_1}}, {{ttd_2}}, {{ttd_*}}, dst.)
     * secara dinamis dari teks PDF, memisahkan penanda yang masih tampak (visible) dan yang sudah tertutup stempel (hidden_markers).
     *
     * @param string[] $extraCandidates Dipertahankan untuk kompatibilitas pemanggil lama (tidak membatasi hasil)
     * @return array{status: string, markers: string[], hidden_markers: string[], message?: string, code?: string}
     */
    public static function discoverSignatureMarkers(string $pdfPath, array $extraCandidates = []): array {
        if (!file_exists($pdfPath)) {
            return [
                'status'         => 'error',
                'code'           => 'file_not_found',
                'message'        => 'File dokumen PDF tidak ditemukan.',
                'markers'        => [],
                'hidden_markers' => [],
            ];
        }

        $scriptPath = BASE_PATH . '/bin/scan_markers.js';
        if (!file_exists($scriptPath)) {
            return [
                'status'         => 'error',
                'code'           => 'script_missing',
                'message'        => 'Script scanner penanda tidak ditemukan (bin/scan_markers.js).',
                'markers'        => [],
                'hidden_markers' => [],
            ];
        }

        $preflight = self::preflight();
        if ($preflight !== null) {
            return [
                'status'         => 'error',
                'code'           => (string) ($preflight['code'] ?? 'preflight_failed'),
                'message'        => (string) ($preflight['message'] ?? 'Dependensi Node.js belum siap.'),
                'markers'        => [],
                'hidden_markers' => [],
            ];
        }

        $result = self::runNode([$scriptPath, $pdfPath, '--discover-ttd']);
        $payload = self::decodeJson($result['stdout']);

        if ($payload === null || ($payload['status'] ?? '') === 'error') {
            $detail = $payload['message'] ?? self::shortError($result['stderr']);
            return [
                'status'         => 'error',
                'code'           => (string) ($payload['code'] ?? 'scan_failed'),
                'message'        => $detail !== '' ? (string) $detail : 'Gagal memindai penanda tanda tangan pada PDF.',
                'markers'        => [],
                'hidden_markers' => [],
            ];
        }

        $found = [];
        foreach (($payload['markers'] ?? []) as $key => $info) {
            if ($info === null) {
                continue;
            }
            $keyStr = (string) $key;
            if ($keyStr === 'ttd' || str_starts_with($keyStr, 'ttd_')) {
                $found[] = '{{' . $keyStr . '}}';
            }
        }

        $hidden = [];
        foreach (($payload['hidden_markers'] ?? []) as $token) {
            $tokenStr = trim((string) $token);
            if ($tokenStr !== '' && !in_array($tokenStr, $found, true)) {
                $hidden[] = $tokenStr;
            }
        }

        return [
            'status'         => 'success',
            'markers'        => $found,
            'hidden_markers' => array_values(array_unique($hidden)),
        ];
    }

    /**
     * Stempel tanda tangan dan QR code langsung ke file PDF.
     * Mendukung penempatan pada koordinat penanda variabel jika tersedia.
     *
     * @param array{
     *     signature_image?: string,
     *     signer_name?: string,
     *     signer_nim?: string,
     *     tracking_code?: string,
     *     position?: string,
     *     target_page?: string|int,
     *     markers?: array|null,
     *     letter_number?: string,
     *     verify_url?: string|null
     * } $options Opsi stamping PDF
     * @param string|null $error Diisi pesan kegagalan bila return value false.
     */
    public static function stamp(
        string $sourcePdfPath,
        string $outputPdfPath,
        array $options = [],
        ?string &$error = null
    ): bool {
        $error = null;

        if (!file_exists($sourcePdfPath)) {
            $error = 'File sumber PDF tidak ditemukan.';
            return false;
        }

        $scriptPath = BASE_PATH . '/bin/stamp_pdf.js';
        if (!file_exists($scriptPath)) {
            $error = 'Script penempel tanda tangan tidak ditemukan (bin/stamp_pdf.js).';
            return false;
        }

        $preflight = self::preflight();
        if ($preflight !== null) {
            $error = (string)($preflight['message'] ?? 'Dependensi Node.js belum siap.');
            return false;
        }

        $outputDir = dirname($outputPdfPath);
        if (!is_dir($outputDir) && !@mkdir($outputDir, 0777, true) && !is_dir($outputDir)) {
            $error = 'Folder tujuan dokumen tidak dapat dibuat.';
            return false;
        }

        $signatureImagePath = (string) ($options['signature_image'] ?? '');
        $signerName         = (string) ($options['signer_name'] ?? 'Penandatangan');
        $signerNim          = (string) ($options['signer_nim'] ?? '');
        $trackingCode       = (string) ($options['tracking_code'] ?? '');
        $position           = (string) ($options['position'] ?? 'bottom_left');
        $targetPage         = (string) ($options['target_page'] ?? 'last');
        $markers            = $options['markers'] ?? null;
        $letterNumber       = (string) ($options['letter_number'] ?? '');
        $verifyUrl          = $options['verify_url'] ?? null;

        $sigArg = (!empty($signatureImagePath) && file_exists($signatureImagePath)) ? $signatureImagePath : 'none';

        $markerArg = '';
        if (!empty($markers) && is_array($markers)) {
            $encoded = json_encode($markers, JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                $error = 'Data penanda tidak dapat dibaca.';
                return false;
            }
            $markerArg = 'base64:' . base64_encode($encoded);
        }

        $resolvedVerifyUrl = trim((string) $verifyUrl);
        if ($resolvedVerifyUrl === '') {
            $resolvedVerifyUrl = QrCodeHelper::formatQrPayload(
                $trackingCode,
                $letterNumber !== '' ? $letterNumber : null
            );
        }

        $result = self::runNode([
            $scriptPath,
            $sourcePdfPath,
            $outputPdfPath,
            $sigArg,
            $signerName,
            $signerNim,
            $trackingCode,
            $position,
            $targetPage,
            $markerArg,
            $letterNumber,
            $resolvedVerifyUrl,
        ]);

        clearstatcache(true, $outputPdfPath);
        $written = file_exists($outputPdfPath) && filesize($outputPdfPath) > 0;

        if ($result['code'] !== 0 || !$written) {
            $detail = self::shortError($result['stderr']);
            $error = $detail !== '' ? $detail : 'Proses penempelan tanda tangan gagal.';
            if (file_exists($outputPdfPath)) {
                @unlink($outputPdfPath);
            }
            return false;
        }

        return true;
    }

    /**
     * Ekstrak seluruh teks dari file PDF menggunakan Node.js (pdf2json).
     *
     * @return array{status: string, text: string, lines: string[], message?: string, code?: string}
     */
    public static function extractText(string $pdfPath): array {
        if (!file_exists($pdfPath)) {
            return ['status' => 'error', 'code' => 'file_not_found', 'message' => 'File dokumen PDF tidak ditemukan.', 'text' => '', 'lines' => []];
        }

        $scriptPath = BASE_PATH . '/bin/extract_pdf_text.js';
        if (!file_exists($scriptPath)) {
            return ['status' => 'error', 'code' => 'script_missing', 'message' => 'Script ekstraksi PDF tidak ditemukan.', 'text' => '', 'lines' => []];
        }

        $preflight = self::preflight();
        if ($preflight !== null) {
            return [
                'status'  => 'error',
                'code'    => (string) ($preflight['code'] ?? 'preflight_failed'),
                'message' => (string) ($preflight['message'] ?? 'Dependensi Node.js belum siap.'),
                'text'    => '',
                'lines'   => [],
            ];
        }

        $result = self::runNode([$scriptPath, $pdfPath]);
        $payload = self::decodeJson($result['stdout']);

        if ($payload === null || ($payload['status'] ?? '') !== 'ok') {
            return [
                'status'  => 'error',
                'code'    => (string) ($payload['code'] ?? 'extract_failed'),
                'message' => (string) ($payload['message'] ?? 'Gagal mengekstrak teks PDF.'),
                'text'    => '',
                'lines'   => [],
            ];
        }

        return [
            'status' => 'ok',
            'text'   => (string) ($payload['text'] ?? ''),
            'lines'  => is_array($payload['lines'] ?? null) ? $payload['lines'] : [],
        ];
    }

    /**
     * Ekstrak kandidat Kode Pengajuan, Nomor Surat Resmi, atau parameter ?code=
     * dari isi teks / tautan verifikasi di dalam PDF.
     *
     * @return string[] Daftar kandidat kode unik terurut berdasarkan prioritas
     */
    public static function extractVerificationCodes(string $pdfPath): array {
        $candidates = [];
        $extracted = self::extractText($pdfPath);
        $combinedText = (string) ($extracted['text'] ?? '');

        // Sertakan pembacaan mentah terbatas untuk menangkap URI annotation (/verification?code=...)
        $rawContent = @file_get_contents($pdfPath);
        if (is_string($rawContent) && $rawContent !== '') {
            $combinedText .= "\n" . $rawContent;
        }

        if ($combinedText === '') {
            return [];
        }

        // 1. Prioritas tertinggi: tautan QR/URI /verification?code=... atau /verifikasi?code=...
        if (preg_match_all('/(?:verification|verifikasi)\?code=([^\s&"\'\)\]>\\\\]+)/i', $combinedText, $urlMatches)) {
            foreach ($urlMatches[1] as $rawCode) {
                $decoded = trim(urldecode($rawCode));
                if ($decoded !== '') {
                    $candidates[] = $decoded;
                }
            }
        }

        // 2. Kode Pengajuan terstruktur (PGJ-..., MND-..., PNJ-..., DOC-...)
        if (preg_match_all('/\b((?:PGJ|MND|PNJ|DOC)(?:-[A-Z0-9]+){2,})\b/i', $combinedText, $codeMatches)) {
            foreach ($codeMatches[1] as $match) {
                $candidates[] = trim($match);
            }
        }

        // 3. Nomor Surat Resmi berformat garis miring (boleh diawali angka seperti 0001/..., mengandung huruf di salah satu segmen, minimal 3 segmen)
        if (preg_match_all('/\b(?=[A-Z0-9.\-\/]*[A-Z])[A-Z0-9.\-]+\/[A-Z0-9.\-]+\/[A-Z0-9.\-]+(?:\/[A-Z0-9.\-]+)*\b/i', $combinedText, $letterMatches)) {
            foreach ($letterMatches[1] ?? $letterMatches[0] as $match) {
                $clean = trim($match);
                // Abaikan MIME type atau path umum
                if (
                    stripos($clean, 'application/') === 0
                    || stripos($clean, 'storage/') === 0
                    || stripos($clean, 'text/') === 0
                    || stripos($clean, 'image/') === 0
                ) {
                    continue;
                }
                $candidates[] = $clean;
            }
        }

        return array_values(array_unique(array_filter($candidates, static fn (string $c): bool => $c !== '')));
    }

    // -----------------------------------------------------------------------
    // Pemeriksaan lingkungan
    // -----------------------------------------------------------------------

    /**
     * @return array|null Null bila siap, atau payload kegagalan.
     */
    private static function preflight(): ?array {
        $version = self::nodeVersion();

        if ($version === null) {
            return self::failure(
                'Node.js tidak ditemukan di PATH. Pasang Node.js versi ' . self::MIN_NODE_VERSION . ' atau lebih baru.',
                'node_missing'
            );
        }

        if (version_compare($version, self::MIN_NODE_VERSION, '<')) {
            return self::failure(
                sprintf(
                    'Node.js versi %s terlalu lama. Diperlukan versi %s atau lebih baru.',
                    $version,
                    self::MIN_NODE_VERSION
                ),
                'node_outdated'
            );
        }

        $missing = self::missingModules();
        if ($missing !== []) {
            return self::failure(
                'Dependensi Node.js belum terpasang (' . implode(', ', $missing) . '). '
                . 'Jalankan "npm ci" di direktori proyek.',
                'deps_missing'
            );
        }

        return null;
    }

    private static function nodeVersion(): ?string {
        $output = [];
        $code = 1;
        @exec('node --version 2>&1', $output, $code);

        if ($code !== 0 || $output === []) {
            return null;
        }

        return preg_match('/v?(\d+\.\d+\.\d+)/', (string)$output[0], $matches) ? $matches[1] : null;
    }

    /**
     * @return string[] Nama modul yang belum terpasang.
     */
    private static function missingModules(): array {
        $base = rtrim(BASE_PATH, '/\\') . DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR;
        $missing = [];

        foreach (self::REQUIRED_MODULES as $module) {
            if (!is_dir($base . $module)) {
                $missing[] = $module;
            }
        }

        return $missing;
    }

    // -----------------------------------------------------------------------
    // Eksekusi & parsing
    // -----------------------------------------------------------------------

    /**
     * Jalankan Node.js dan pisahkan stdout (JSON) dari stderr (peringatan).
     *
     * @param string[] $args
     * @return array{stdout: string, stderr: string, code: int}
     */
    private static function runNode(array $args): array {
        $command = 'node';
        foreach ($args as $arg) {
            $command .= ' ' . escapeshellarg($arg);
        }

        $errFile = @tempnam(sys_get_temp_dir(), 'signet_node_');
        if ($errFile !== false) {
            $command .= ' 2>' . escapeshellarg($errFile);
        }

        $stdout = [];
        $code = 1;
        @exec($command, $stdout, $code);

        $stderr = '';
        if ($errFile !== false) {
            if (file_exists($errFile)) {
                $stderr = (string)@file_get_contents($errFile);
                @unlink($errFile);
            }
        }

        return [
            'stdout' => implode("\n", $stdout),
            'stderr' => $stderr,
            'code'   => $code,
        ];
    }

    private static function decodeJson(string $raw): ?array {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        for ($i = count($lines) - 1; $i >= 0; $i--) {
            $line = trim($lines[$i]);
            if ($line === '' || $line[0] !== '{') {
                continue;
            }

            $decoded = json_decode($line, true);
            if (self::isSignetPayload($decoded)) {
                return $decoded;
            }
        }

        $decoded = json_decode($raw, true);
        return self::isSignetPayload($decoded) ? $decoded : null;
    }

    private static function isSignetPayload(mixed $decoded): bool {
        return is_array($decoded)
            && (isset($decoded['status']) || array_key_exists('has_markers', $decoded));
    }

    private static function shortError(string $stderr): string {
        $text = trim($stderr);
        if ($text === '') {
            return '';
        }

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $filtered = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, 'Warning:')) {
                continue;
            }
            $filtered[] = $line;
        }

        $text = implode(' ', $filtered);
        if ($text === '') {
            return '';
        }

        return mb_substr($text, 0, 300);
    }

    private static function failure(string $message, string $code = 'error', array $extra = []): array {
        return array_merge([
            'status'      => 'error',
            'code'        => $code,
            'has_markers' => false,
            'has_ttd'     => false,
            'has_qr'      => false,
            'markers'     => [],
            'missing'     => ['{{ttd}}'],
            'total_pages' => 0,
            'message'     => $message,
        ], $extra);
    }
}
