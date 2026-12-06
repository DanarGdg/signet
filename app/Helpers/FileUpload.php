<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * FileUpload Helper — Menangani validasi & penyimpanan file PDF yang diunggah mahasiswa.
 */
class FileUpload {
    /** Ukuran maksimum berkas PDF dokumen dalam byte (10 MB) */
    const MAX_SIZE_BYTES = 10 * 1024 * 1024;

    /** Ukuran maksimum berkas template surat dalam byte (5 MB) */
    const MAX_TEMPLATE_SIZE_BYTES = 5 * 1024 * 1024;

    /** Direktori penyimpanan berkas dokumen relatif dari BASE_PATH */
    const UPLOAD_DIR = 'storage/uploads/documents';

    /** Direktori penyimpanan berkas template relatif dari BASE_PATH (di luar public/) */
    const TEMPLATE_UPLOAD_DIR = 'storage/templates';

    /** MIME type yang diterima untuk dokumen Word (.docx) sebelum verifikasi struktur arsip */
    private const ALLOWED_DOCX_MIMES = [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];

    /**
     * Validate an uploaded PDF without moving it, so callers can inspect its
     * template markers before persisting the file.
     *
     * @param array<string, mixed> $file
     * @return array{success: bool, error: string|null}
     */
    public static function validatePdfUpload(array $file): array {
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_OK) {
            $msg = match($uploadError) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimum.',
                UPLOAD_ERR_PARTIAL                        => 'File hanya terunggah sebagian. Coba lagi.',
                UPLOAD_ERR_NO_FILE                        => 'Tidak ada berkas yang dipilih.',
                default                                   => 'Terjadi kesalahan saat mengunggah berkas.',
            };
            return ['success' => false, 'error' => $msg];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['success' => false, 'error' => 'Berkas unggahan tidak dapat dibaca. Silakan pilih ulang berkas.'];
        }

        return self::validatePdfFile(
            $tmpName,
            (string) ($file['name'] ?? ''),
            (int) ($file['size'] ?? 0),
            self::MAX_SIZE_BYTES
        );
    }

    /**
     * Memvalidasi berkas fisik PDF (ekstensi .pdf, ukuran, tipe MIME nyata, dan header %PDF-).
     *
     * @return array{success: bool, size: ?int, error: ?string}
     */
    public static function validatePdfFile(
        string $filePath,
        string $originalName,
        int $reportedSize = 0,
        int $maxSizeBytes = self::MAX_SIZE_BYTES
    ): array {
        if ($filePath === '' || !is_file($filePath)) {
            return ['success' => false, 'size' => null, 'error' => 'Berkas PDF tidak ditemukan atau tidak dapat dibaca.'];
        }

        $actualSize = @filesize($filePath);
        $size = ($actualSize !== false && $actualSize > 0) ? (int) $actualSize : $reportedSize;
        if ($size <= 0) {
            return ['success' => false, 'size' => null, 'error' => 'Berkas PDF kosong atau tidak dapat dibaca.'];
        }
        if ($size > $maxSizeBytes) {
            $sizeMb = round($size / 1024 / 1024, 1);
            $maxMb = $maxSizeBytes / (1024 * 1024);
            $maxMbLabel = (floor($maxMb) == $maxMb) ? (string) (int) $maxMb : number_format($maxMb, 1);
            return [
                'success' => false,
                'size'    => null,
                'error'   => "Ukuran file ({$sizeMb} MB) melebihi batas maksimum {$maxMbLabel} MB.",
            ];
        }

        $extension = strtolower(pathinfo(basename(str_replace('\\', '/', $originalName)), PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            return ['success' => false, 'size' => null, 'error' => 'Ekstensi file harus .pdf.'];
        }

        $mimeType = self::detectFileMimeType($filePath);
        if ($mimeType === null) {
            return ['success' => false, 'size' => null, 'error' => 'Pemeriksaan format PDF tidak tersedia pada server.'];
        }

        $header = (string) @file_get_contents($filePath, false, null, 0, 5);
        if ($mimeType !== 'application/pdf' || $header !== '%PDF-') {
            return [
                'success' => false,
                'size'    => null,
                'error'   => 'Berkas yang diunggah bukan PDF. Pastikan format file adalah .pdf.',
            ];
        }

        return ['success' => true, 'size' => $size, 'error' => null];
    }

    /**
     * Validasi dan simpan file PDF yang diupload.
     *
     * @param array  $file  Entry dari $_FILES (misal: $_FILES['document'])
     * @return array ['success' => bool, 'path' => string|null, 'size' => int|null, 'error' => string|null]
     */
    public static function handlePdfUpload(array $file): array {
        $validation = self::validatePdfUpload($file);
        if (!$validation['success']) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => $validation['error']];
        }

        $fileName = self::safeFileName((string) ($file['name'] ?? ''), true);
        $relativeDirectory = self::UPLOAD_DIR . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(6));
        $uploadDir = rtrim(BASE_PATH, '/') . '/' . $relativeDirectory;
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Direktori penyimpanan berkas tidak dapat dibuat.'];
        }

        $destPath = $uploadDir . '/' . $fileName;
        $relPath = $relativeDirectory . '/' . $fileName;

        // 7. Pindahkan file
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return [
                'success' => false, 'path' => null, 'size' => null,
                'error'   => 'Gagal menyimpan berkas. Silakan coba lagi.',
            ];
        }

        // Sinkronisasi otomatis ke public/storage/uploads/documents untuk direct web server static delivery
        $publicDir = rtrim(BASE_PATH, '/') . '/public/' . $relativeDirectory;
        if (!is_dir($publicDir)) {
            @mkdir($publicDir, 0755, true);
        }
        @copy($destPath, $publicDir . '/' . $fileName);

        return [
            'success' => true,
            'path'    => $relPath,
            'size'    => $file['size'],
            'error'   => null,
        ];
    }

    /**
     * Memvalidasi unggahan berkas template (.docx / .pdf sesuai jenis aksi):
     * error PHP, ekstensi, ukuran maksimum, tipe MIME nyata, dan struktur arsip/header berkas.
     *
     * @param array<string, mixed> $file Entry dari $_FILES
     * @param string[] $allowedExtensions Daftar ekstensi yang diizinkan (mis. ['docx'] atau ['docx', 'pdf'])
     * @return array{success: bool, extension: ?string, size: ?int, error: ?string}
     */
    public static function validateTemplateUpload(
        array $file,
        array $allowedExtensions = ['docx'],
        int $maxSizeBytes = self::MAX_TEMPLATE_SIZE_BYTES,
        bool $requireUploadedFile = true
    ): array {
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_OK) {
            $msg = match ($uploadError) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas template melebihi batas maksimum yang diizinkan.',
                UPLOAD_ERR_PARTIAL                        => 'Berkas template hanya terunggah sebagian. Silakan coba lagi.',
                UPLOAD_ERR_NO_FILE                        => 'Berkas template wajib diunggah.',
                default                                   => 'Terjadi kesalahan saat mengunggah berkas template.',
            };
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => $msg];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas template unggahan tidak ditemukan atau tidak dapat dibaca.'];
        }
        if ($requireUploadedFile && !is_uploaded_file($tmpName)) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas template unggahan tidak valid. Silakan pilih ulang berkas.'];
        }
        $probe = @fopen($tmpName, 'rb');
        if ($probe === false) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas template unggahan tidak dapat dibaca.'];
        }
        fclose($probe);

        $normalizedAllowed = array_values(array_unique(array_filter(array_map(
            static fn(string $ext): string => ltrim(strtolower(trim($ext)), '.'),
            $allowedExtensions
        ))));
        if ($normalizedAllowed === []) {
            $normalizedAllowed = ['docx'];
        }

        $origName = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
        $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, $normalizedAllowed, true)) {
            $allowedLabel = implode(' atau ', array_map(static fn(string $e): string => '.' . $e, $normalizedAllowed));
            return [
                'success'   => false,
                'extension' => null,
                'size'      => null,
                'error'     => "Format berkas template tidak diizinkan. Gunakan berkas {$allowedLabel}.",
            ];
        }

        $actualSize = @filesize($tmpName);
        $size = ($actualSize !== false) ? (int) $actualSize : (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas template kosong atau tidak dapat dibaca.'];
        }
        if ($size > $maxSizeBytes) {
            $maxMb = $maxSizeBytes / (1024 * 1024);
            $maxMbLabel = (floor($maxMb) == $maxMb) ? (string) (int) $maxMb : number_format($maxMb, 1);
            return [
                'success'   => false,
                'extension' => null,
                'size'      => null,
                'error'     => "Ukuran berkas template melebihi batas maksimum {$maxMbLabel} MB.",
            ];
        }

        if ($extension === 'pdf') {
            $pdfCheck = self::validatePdfFile($tmpName, $origName, $size, $maxSizeBytes);
            if (!$pdfCheck['success']) {
                return [
                    'success'   => false,
                    'extension' => null,
                    'size'      => null,
                    'error'     => 'Berkas yang diunggah bukan PDF yang valid.',
                ];
            }
        } elseif ($extension === 'docx') {
            $mimeType = self::detectFileMimeType($tmpName);
            if ($mimeType === null) {
                return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Pemeriksaan format berkas tidak tersedia pada server.'];
            }
            if (!in_array($mimeType, self::ALLOWED_DOCX_MIMES, true)) {
                return [
                    'success'   => false,
                    'extension' => null,
                    'size'      => null,
                    'error'     => 'Berkas yang diunggah bukan dokumen Word (.docx) yang valid.',
                ];
            }
            try {
                self::extractDocxMarkers($tmpName);
            } catch (\InvalidArgumentException | \RuntimeException $e) {
                return [
                    'success'   => false,
                    'extension' => null,
                    'size'      => null,
                    'error'     => $e->getMessage(),
                ];
            }
        }

        return [
            'success'   => true,
            'extension' => $extension,
            'size'      => $size,
            'error'     => null,
        ];
    }

    /**
     * Memvalidasi dan menyimpan berkas template ke direktori storage/templates (di luar public/)
     * dengan nama berkas unik yang aman sehingga tidak menimpa berkas lain maupun dapat dieksekusi langsung.
     *
     * @param array<string, mixed> $file Entry dari $_FILES
     * @param string[] $allowedExtensions Daftar ekstensi yang diizinkan
     * @return array{success: bool, rel_path: ?string, file_name: ?string, file_size_kb: ?int, error: ?string}
     */
    public static function handleTemplateUpload(
        array $file,
        array $allowedExtensions = ['docx'],
        int $maxSizeBytes = self::MAX_TEMPLATE_SIZE_BYTES,
        bool $requireUploadedFile = true
    ): array {
        $validation = self::validateTemplateUpload($file, $allowedExtensions, $maxSizeBytes, $requireUploadedFile);
        if (!$validation['success']) {
            return [
                'success'      => false,
                'rel_path'     => null,
                'file_name'    => null,
                'file_size_kb' => null,
                'error'        => $validation['error'],
            ];
        }

        $ext = (string) $validation['extension'];
        $size = (int) $validation['size'];
        $origName = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
        $displayFileName = self::safeFileName($origName);
        if (strtolower(pathinfo($displayFileName, PATHINFO_EXTENSION)) !== $ext) {
            $displayFileName = pathinfo($displayFileName, PATHINFO_FILENAME) . '.' . $ext;
        }

        $stemSlug = strtolower((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', pathinfo($displayFileName, PATHINFO_FILENAME)));
        $stemSlug = trim(substr($stemSlug, 0, 80), '-_');
        if ($stemSlug === '') {
            $stemSlug = 'template';
        }
        $storedFileName = $stemSlug . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

        $uploadDir = rtrim(BASE_PATH, '/') . '/' . self::TEMPLATE_UPLOAD_DIR;
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return [
                'success'      => false,
                'rel_path'     => null,
                'file_name'    => null,
                'file_size_kb' => null,
                'error'        => 'Direktori penyimpanan template tidak dapat dibuat.',
            ];
        }

        $targetPath = $uploadDir . '/' . $storedFileName;
        $tmpName = (string) $file['tmp_name'];
        $moved = $requireUploadedFile ? @move_uploaded_file($tmpName, $targetPath) : @copy($tmpName, $targetPath);
        if (!$moved) {
            return [
                'success'      => false,
                'rel_path'     => null,
                'file_name'    => null,
                'file_size_kb' => null,
                'error'        => 'Gagal menyimpan berkas template ke penyimpanan.',
            ];
        }

        return [
            'success'      => true,
            'rel_path'     => self::TEMPLATE_UPLOAD_DIR . '/' . $storedFileName,
            'file_name'    => $displayFileName,
            'file_size_kb' => max(1, (int) ceil($size / 1024)),
            'error'        => null,
        ];
    }

    private static function detectFileMimeType(string $filePath): ?string {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $filePath);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return $mime;
                }
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($filePath);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
        return null;
    }

    /**
     * Scan isi PDF apakah mengandung penanda template sistem ({{nomor_surat}}, {{ttd_*}}, dsb.)
     * Catatan: tanpa library PDF, kita cek raw bytes PDF untuk string placeholder.
     *
     * @param string $filePath Path lengkap ke file
     * @return array ['found' => int, 'total' => int, 'markers' => array]
     */
    public static function scanPdfMarkers(string $filePath, array $requiredMarkers = []): array {
        $requiredMarkers = $requiredMarkers !== []
            ? array_values(array_unique($requiredMarkers))
            : ['{{nomor_surat}}', '{{qr_verifikasi}}'];
        $scan = PdfSigner::scanMarkers($filePath, $requiredMarkers);
        if (($scan['status'] ?? '') !== 'success') {
            return [
                'success' => false,
                'found' => 0,
                'total' => count($requiredMarkers),
                'markers' => [],
                'missing' => $requiredMarkers,
                'hidden' => [],
                'verified' => false,
                'error' => (string) ($scan['message'] ?? 'Pemeriksaan penanda PDF gagal.'),
            ];
        }

        $found = [];
        $hidden = [];
        foreach ($requiredMarkers as $marker) {
            $key = substr((string) $marker, 2, -2);
            if (!empty($scan['markers'][$key])) {
                $found[] = $marker;
            } elseif (in_array($marker, (array) ($scan['hidden_markers'] ?? []), true)) {
                $hidden[] = $marker;
            }
        }
        $missing = array_values(array_diff($requiredMarkers, $found));

        return [
            'success' => $missing === [],
            'found' => count($found),
            'total' => count($requiredMarkers),
            'markers' => $found,
            'missing' => $missing,
            'hidden' => $hidden,
            'verified' => true,
            'error' => $missing === []
                ? null
                : 'Penanda sistem berikut tidak ditemukan secara terlihat atau tertutup pada PDF: ' . implode(', ', $missing) . '.',
        ];
    }

    /**
     * Format ukuran file ke tampilan human-readable (KB/MB)
     */
    public static function formatSize(int $bytes): string {
        if ($bytes >= 1024 * 1024) {
            return round($bytes / 1024 / 1024, 1) . ' MB';
        }
        return round($bytes / 1024) . ' KB';
    }

    /**
     * Salin berkas fisik PDF yang sudah ada (misal dari lampiran permintaan dosen)
     * ke dalam penyimpanan dokumen resmi (storage/uploads/documents) dengan pemeriksaan
     * realpath() containment pada direktori penyimpanan yang diizinkan dan validasi format PDF nyata.
     *
     * @param string $sourceRelativePath Path relatif berkas sumber di dalam direktori penyimpanan yang diizinkan
     * @return array ['success' => bool, 'path' => string|null, 'size' => int|null, 'error' => string|null]
     */
    public static function copyExistingFileToDocumentStorage(string $sourceRelativePath): array {
        $rawPath = trim($sourceRelativePath);
        if ($rawPath === '' || str_contains($rawPath, "\0")) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Path berkas sumber tidak valid.'];
        }

        // Tolak path absolut (drive Windows / UNC) atau segmen path traversal (..)
        if (
            preg_match('/^[a-zA-Z]:[\\\\\/]/', $rawPath) === 1
            || str_starts_with($rawPath, '\\\\')
            || preg_match('~(^|[\\\\/])\.\.($|[\\\\/])~', $rawPath) === 1
        ) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Path berkas sumber berada di luar direktori penyimpanan yang diizinkan.'];
        }

        $cleanPath = ltrim(str_replace('\\', '/', $rawPath), '/');
        $allowedRoots = self::allowedExistingStorageRoots();
        if ($allowedRoots === []) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Direktori penyimpanan sumber tidak tersedia.'];
        }

        $candidates = [
            rtrim(BASE_PATH, '/\\') . '/' . $cleanPath,
            rtrim(BASE_PATH, '/\\') . '/public/' . $cleanPath,
            rtrim(BASE_PATH, '/\\') . '/storage/' . $cleanPath,
        ];

        $sourceFile = null;
        $foundOutsideAllowed = false;
        $excludedRoots = self::excludedExistingStorageRoots();
        foreach ($candidates as $candidate) {
            $realCandidate = realpath($candidate);
            if ($realCandidate === false || !is_file($realCandidate)) {
                continue;
            }
            if (
                self::isPathInsideAllowedRoots($realCandidate, $allowedRoots)
                && !self::isPathInsideAllowedRoots($realCandidate, $excludedRoots)
            ) {
                $sourceFile = $realCandidate;
                break;
            }
            $foundOutsideAllowed = true;
        }

        if ($sourceFile === null) {
            $err = $foundOutsideAllowed
                ? 'Path berkas sumber berada di luar direktori penyimpanan yang diizinkan.'
                : 'Berkas sumber tidak ditemukan pada direktori penyimpanan yang diizinkan.';
            return ['success' => false, 'path' => null, 'size' => null, 'error' => $err];
        }

        // Wajib berformat PDF valid (ekstensi, ukuran, MIME nyata, dan header %PDF-)
        $pdfCheck = self::validatePdfFile($sourceFile, basename($sourceFile), 0, self::MAX_SIZE_BYTES);
        if (!$pdfCheck['success']) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => $pdfCheck['error'] ?? 'Berkas sumber bukan dokumen PDF yang valid.'];
        }
        $sourceSize = (int) $pdfCheck['size'];

        $fileName = self::safeFileName(basename(str_replace('\\', '/', $sourceFile)), true);
        $relativeDirectory = self::UPLOAD_DIR . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(6));
        $uploadDir = rtrim(BASE_PATH, '/') . '/' . $relativeDirectory;
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Direktori penyimpanan berkas tidak dapat dibuat.'];
        }

        $destPath = $uploadDir . '/' . $fileName;
        $relPath = $relativeDirectory . '/' . $fileName;

        if (!@copy($sourceFile, $destPath)) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Gagal menduplikasi berkas ke penyimpanan dokumen.'];
        }

        $publicDir = rtrim(BASE_PATH, '/') . '/public/' . $relativeDirectory;
        if (!is_dir($publicDir)) {
            @mkdir($publicDir, 0755, true);
        }
        @copy($destPath, $publicDir . '/' . $fileName);

        return [
            'success' => true,
            'path'    => $relPath,
            'size'    => filesize($destPath) ?: (int) $sourceSize,
            'error'   => null,
        ];
    }

    /**
     * Daftar direktori kanonik yang diizinkan sebagai sumber penyalinan berkas praisi.
     *
     * @return string[]
     */
    private static function allowedExistingStorageRoots(): array {
        $base = rtrim(BASE_PATH, '/\\');
        $rawRoots = [
            $base . '/storage/uploads',
            $base . '/public/storage/uploads',
            $base . '/public/uploads/permintaan_dosen',
            $base . '/public/uploads/lr',
        ];
        $roots = [];
        foreach ($rawRoots as $dir) {
            $real = realpath($dir);
            if ($real !== false && is_dir($real)) {
                $roots[] = rtrim(str_replace('\\', '/', $real), '/') . '/';
            }
        }
        return array_values(array_unique($roots));
    }

    /**
     * Subdirektori penyimpanan dokumen resmi yang dikecualikan dari penyalinan berkas praisi
     * agar dokumen resmi lintas unit tidak pernah dapat disalin ulang lewat copyExistingFileToDocumentStorage().
     *
     * @return string[]
     */
    private static function excludedExistingStorageRoots(): array {
        $base = rtrim(BASE_PATH, '/\\');
        $rawRoots = [
            $base . '/' . self::UPLOAD_DIR,
            $base . '/public/' . self::UPLOAD_DIR,
        ];
        $roots = [];
        foreach ($rawRoots as $dir) {
            $real = realpath($dir);
            if ($real !== false && is_dir($real)) {
                $roots[] = rtrim(str_replace('\\', '/', $real), '/') . '/';
            }
        }
        return array_values(array_unique($roots));
    }

    /**
     * @param string[] $allowedRoots
     */
    private static function isPathInsideAllowedRoots(string $realFilePath, array $allowedRoots): bool {
        $normalizedFile = str_replace('\\', '/', $realFilePath);
        $caseInsensitive = DIRECTORY_SEPARATOR === '\\';
        foreach ($allowedRoots as $root) {
            if ($caseInsensitive) {
                if (stripos($normalizedFile, $root) === 0) {
                    return true;
                }
            } elseif (str_starts_with($normalizedFile, $root)) {
                return true;
            }
        }
        return false;
    }

    private static function safeFileName(string $name, bool $requirePdf = false): string {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]/u', '_', $name) ?? '';
        $name = trim($name, ". \t\n\r\0\x0B");
        if ($name === '') {
            $name = 'dokumen.pdf';
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        if ($requirePdf && strtolower($extension) !== 'pdf') {
            $extension = 'pdf';
        }
        $stem = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 180, 'UTF-8');
        if (preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])$/i', $stem) === 1) {
            $stem = '_' . $stem;
        }

        $safeStem = $stem !== '' ? $stem : 'dokumen';
        return $extension !== '' ? $safeStem . '.' . $extension : $safeStem;
    }

    /**
     * Ekstraksi seluruh tag penanda sistem ({{marker_name}}) dari konten string atau berkas.
     *
     * @param string $content Konten teks atau string
     * @return array Daftar unik tag penanda yang ditemukan (e.g. ['{{nomor_surat}}', '{{ttd_kajur}}'])
     */
    public static function extractMarkers(string $content): array {
        if (empty($content)) {
            return [];
        }
        if (preg_match_all('/\{\{([a-zA-Z0-9_]+)\}\}/', $content, $matches)) {
            return array_values(array_unique($matches[0]));
        }
        return [];
    }

    /**
     * Extract system markers from the Word document and its headers/footers.
     *
     * @return string[]
     */
    public static function extractDocxMarkers(string $filePath): array {
        if (!is_file($filePath)) {
            throw new \InvalidArgumentException('Berkas template Word tidak dapat dibaca.');
        }
        $probe = @fopen($filePath, 'rb');
        if ($probe === false) {
            throw new \InvalidArgumentException('Berkas template Word tidak dapat dibaca.');
        }
        fclose($probe);

        if (class_exists(\ZipArchive::class)) {
            $archive = new \ZipArchive();
            if ($archive->open($filePath) !== true) {
                throw new \InvalidArgumentException('Berkas template bukan DOCX yang valid.');
            }

            $xmlParts = [];
            $totalSize = 0;
            $hasDocument = false;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $name = (string) $archive->getNameIndex($index);
                if (!preg_match('~^word/(document|header\d*|footer\d*|footnotes|endnotes)\.xml$~i', $name)) {
                    continue;
                }
                $stat = $archive->statIndex($index);
                $totalSize += (int) ($stat['size'] ?? 0);
                if ($totalSize > 20 * 1024 * 1024) {
                    $archive->close();
                    throw new \InvalidArgumentException('Konten XML template melebihi batas ukuran yang diizinkan.');
                }
                $content = $archive->getFromIndex($index);
                if (is_string($content)) {
                    $xmlParts[] = $content;
                    $hasDocument = $hasDocument || preg_match('~^word/document\.xml$~i', $name) === 1;
                }
            }
            $archive->close();
            if (!$hasDocument) {
                throw new \InvalidArgumentException('Berkas template bukan DOCX yang valid.');
            }
        } elseif (class_exists(\PharData::class)) {
            $pharPath = $filePath;
            $tempZipCopy = null;
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if ($ext !== 'zip' && $ext !== 'docx') {
                $tempDir = dirname($filePath);
                if (!is_dir($tempDir) || !is_writable($tempDir)) {
                    $tempDir = rtrim(BASE_PATH, '/') . '/storage';
                }
                $tempZipCopy = $tempDir . '/.docx_scan_' . bin2hex(random_bytes(6)) . '.zip';
                if (!@copy($filePath, $tempZipCopy)) {
                    throw new \InvalidArgumentException('Berkas template Word tidak dapat dibaca.');
                }
                $pharPath = $tempZipCopy;
            }
            $archive = null;
            $iterator = null;
            try {
                $archive = new \PharData($pharPath);
                $xmlParts = [];
                $totalSize = 0;
                $hasDocument = false;
                $iterator = new \RecursiveIteratorIterator($archive);
                foreach ($iterator as $entry) {
                    $name = str_replace('\\', '/', (string) $entry->getPathname());
                    if (!preg_match('~/word/(document|header\d*|footer\d*|footnotes|endnotes)\.xml$~i', $name)) {
                        continue;
                    }
                    $totalSize += (int) $entry->getSize();
                    if ($totalSize > 20 * 1024 * 1024) {
                        throw new \InvalidArgumentException('Konten XML template melebihi batas ukuran yang diizinkan.');
                    }
                    $content = $entry->getContent();
                    $xmlParts[] = $content;
                    $hasDocument = $hasDocument || preg_match('~/word/document\.xml$~i', $name) === 1;
                }
                if (!$hasDocument) {
                    throw new \InvalidArgumentException('Berkas template bukan DOCX yang valid.');
                }
            } catch (\InvalidArgumentException $e) {
                throw $e;
            } catch (\Exception $e) {
                throw new \InvalidArgumentException('Berkas template bukan DOCX yang valid.', 0, $e);
            } finally {
                unset($iterator, $archive);
                if ($tempZipCopy !== null && is_file($tempZipCopy)) {
                    @unlink($tempZipCopy);
                }
            }
        } else {
            throw new \RuntimeException('Ekstensi PHP ZipArchive atau PharData diperlukan untuk memeriksa template DOCX.');
        }

        if ($xmlParts === []) {
            throw new \InvalidArgumentException('Berkas template tidak memiliki konten Word yang valid.');
        }

        $text = preg_replace('/<\/w:p>/i', "\n", implode("\n", $xmlParts));
        $text = preg_replace('/<[^>]+>/', '', $text ?? '');
        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return self::extractMarkers($text);
    }
}

