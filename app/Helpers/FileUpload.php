<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * FileUpload Helper — Validasi dan penyimpanan terpusat untuk unggahan berkas PDF dokumen,
 * template surat (.docx/.pdf), ekstraksi penanda sistem, serta penyalinan berkas praisi
 * dengan pembatasan direktori kanonik (realpath containment).
 */
class FileUpload {
    /** Ukuran maksimum berkas PDF dokumen dalam byte (10 MB) */
    public const MAX_SIZE_BYTES = 10 * 1024 * 1024;

    /** Ukuran maksimum berkas template surat dalam byte (5 MB) */
    public const MAX_TEMPLATE_SIZE_BYTES = 5 * 1024 * 1024;

    /** Direktori penyimpanan berkas dokumen relatif dari BASE_PATH */
    public const UPLOAD_DIR = 'storage/uploads/documents';

    /** Direktori penyimpanan berkas template relatif dari BASE_PATH (di luar public/) */
    public const TEMPLATE_UPLOAD_DIR = 'storage/templates';

    /** Direktori penyimpanan berkas surat terkirim langsung pada Tiket Permintaan Dosen (di luar public/) */
    public const LECTURER_SENT_UPLOAD_DIR = 'storage/uploads/permintaan_dosen/selesai';

    /** Direktori penyimpanan berkas lampiran Tiket Permintaan Dosen (di luar public/) */
    public const LECTURER_ATTACHMENT_UPLOAD_DIR = 'storage/uploads/permintaan_dosen';

    /** Batas maksimum jumlah berkas lampiran per Tiket Permintaan Dosen */
    public const MAX_LECTURER_ATTACHMENTS = 5;

    /** Ekstensi yang diizinkan untuk Lampiran Permintaan Dosen */
    private const ALLOWED_LECTURER_ATTACHMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];

    /** MIME type yang diterima untuk dokumen Word (.docx) sebelum verifikasi struktur arsip */
    private const ALLOWED_DOCX_MIMES = [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];

    /** MIME type yang diterima untuk dokumen Word legacy (.doc) sebelum verifikasi header OLE2 */
    private const ALLOWED_DOC_MIMES = [
        'application/msword',
        'application/vnd.ms-office',
        'application/octet-stream',
        'application/cdfv2',
        'application/x-ole-storage',
    ];

    /** MIME type yang diterima untuk dokumen Excel (.xlsx) sebelum verifikasi struktur arsip */
    private const ALLOWED_XLSX_MIMES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];

    /** MIME type yang diterima untuk dokumen Excel legacy (.xls) sebelum verifikasi header OLE2 */
    private const ALLOWED_XLS_MIMES = [
        'application/vnd.ms-excel',
        'application/vnd.ms-office',
        'application/octet-stream',
        'application/cdfv2',
        'application/x-ole-storage',
    ];

    /** Magic bytes 8-byte OLE2 Compound File Binary Format (.doc / .xls) */
    private const OLE2_MAGIC_HEADER = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    /**
     * Memetakan kode error PHP upload ($_FILES['...']['error']) ke pesan ramah pengguna.
     */
    public static function mapUploadError(
        int $uploadError,
        string $subject = 'berkas',
        ?string $maxSizeHint = null
    ): string {
        $sizeMsg = $maxSizeHint !== null
            ? "Ukuran {$subject} melebihi batas maksimal {$maxSizeHint}."
            : "Ukuran {$subject} melebihi batas maksimum.";

        return match ($uploadError) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $sizeMsg,
            UPLOAD_ERR_PARTIAL                        => ucfirst($subject) . ' hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_FILE                        => "Tidak ada {$subject} yang dipilih.",
            default                                   => "Terjadi kesalahan saat mengunggah {$subject}.",
        };
    }

    /**
     * Mengekstrak penanda sistem ({{...}}) dari berkas DOCX tersimpan (path relatif terhadap BASE_PATH)
     * menjadi JSON array string, atau null jika bukan DOCX / tidak ada penanda.
     */
    public static function extractDocxPlaceholdersJson(string $relativePath): ?string {
        if (strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)) !== 'docx') {
            return null;
        }
        $absPath = rtrim(BASE_PATH, '/\\') . '/' . ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!is_file($absPath)) {
            return null;
        }
        try {
            $detected = self::extractDocxMarkers($absPath);
            return $detected !== [] ? json_encode($detected, JSON_UNESCAPED_UNICODE) : null;
        } catch (\Throwable $e) {
            error_log('[FileUpload::extractDocxPlaceholdersJson] ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Validate an uploaded PDF without moving it, so callers can inspect its
     * template markers before persisting the file.
     *
     * @param array<string, mixed> $file
     * @return array{success: bool, error: string|null, error_code?: string|null}
     */
    public static function validatePdfUpload(array $file): array {
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_OK) {
            return [
                'success'    => false,
                'error'      => self::mapUploadError($uploadError, 'file'),
                'error_code' => in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'size_exceeded'
                    : 'upload_error',
            ];
        }

        $extension = strtolower(pathinfo(basename(str_replace('\\', '/', (string) ($file['name'] ?? ''))), PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            return ['success' => false, 'error' => 'Ekstensi file harus .pdf.', 'error_code' => 'invalid_extension'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $isReadableSource = $tmpName !== '' && (is_uploaded_file($tmpName) || (PHP_SAPI === 'cli' && is_file($tmpName) && is_readable($tmpName)));
        if (!$isReadableSource) {
            return ['success' => false, 'error' => 'Berkas unggahan tidak dapat dibaca. Silakan pilih ulang berkas.', 'error_code' => 'unreadable'];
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
     * @return array{success: bool, size: ?int, error: ?string, error_code: ?string}
     */
    public static function validatePdfFile(
        string $filePath,
        string $originalName,
        int $reportedSize = 0,
        int $maxSizeBytes = self::MAX_SIZE_BYTES
    ): array {
        $extension = strtolower(pathinfo(basename(str_replace('\\', '/', $originalName)), PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            return ['success' => false, 'size' => null, 'error' => 'Ekstensi file harus .pdf.', 'error_code' => 'invalid_extension'];
        }

        if ($filePath === '' || !is_file($filePath)) {
            return ['success' => false, 'size' => null, 'error' => 'Berkas PDF tidak ditemukan atau tidak dapat dibaca.', 'error_code' => 'unreadable'];
        }
        $actualSize = @filesize($filePath);
        $size = ($actualSize !== false && $actualSize > 0) ? (int) $actualSize : $reportedSize;
        if ($size <= 0) {
            return ['success' => false, 'size' => null, 'error' => 'Berkas PDF kosong atau tidak dapat dibaca.', 'error_code' => 'empty'];
        }
        if ($size > $maxSizeBytes) {
            $sizeMb = round($size / 1024 / 1024, 1);
            $maxMbLabel = self::formatMaxMbLabel($maxSizeBytes);
            return [
                'success'    => false,
                'size'       => null,
                'error'      => "Ukuran file ({$sizeMb} MB) melebihi batas maksimum {$maxMbLabel} MB.",
                'error_code' => 'size_exceeded',
            ];
        }

        $mimeType = self::detectFileMimeType($filePath);
        if ($mimeType === null) {
            return ['success' => false, 'size' => null, 'error' => 'Pemeriksaan format PDF tidak tersedia pada server.', 'error_code' => 'server_error'];
        }

        $header = (string) @file_get_contents($filePath, false, null, 0, 5);
        if ($mimeType !== 'application/pdf' || $header !== '%PDF-') {
            return [
                'success'    => false,
                'size'       => null,
                'error'      => 'Berkas yang diunggah bukan PDF yang valid (MIME/header PDF tidak sesuai).',
                'error_code' => 'invalid_mime',
            ];
        }

        return ['success' => true, 'size' => $size, 'error' => null, 'error_code' => null];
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
            return [
                'success'   => false,
                'extension' => null,
                'size'      => null,
                'error'     => self::mapUploadError($uploadError, 'berkas template'),
            ];
        }

        $normalizedAllowed = array_values(array_unique(array_filter(array_map(
            static fn (string $ext): string => ltrim(strtolower(trim($ext)), '.'),
            $allowedExtensions
        ))));
        if ($normalizedAllowed === []) {
            $normalizedAllowed = ['docx'];
        }

        $origName = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
        $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, $normalizedAllowed, true)) {
            $allowedLabel = implode(' atau ', array_map(static fn (string $e): string => '.' . $e, $normalizedAllowed));
            return [
                'success'   => false,
                'extension' => null,
                'size'      => null,
                'error'     => "Format berkas template tidak diizinkan. Gunakan berkas {$allowedLabel}.",
            ];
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

        $actualSize = @filesize($tmpName);
        $size = ($actualSize !== false) ? (int) $actualSize : (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas template kosong atau tidak dapat dibaca.'];
        }
        if ($size > $maxSizeBytes) {
            $maxMbLabel = self::formatMaxMbLabel($maxSizeBytes);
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

    /**
     * Memvalidasi unggahan berkas surat hasil kirim langsung untuk Tiket Permintaan Dosen:
     * error PHP, ekstensi (PDF/DOC/DOCX), ukuran maksimal 10 MB, MIME nyata, dan struktur/magic bytes berkas.
     *
     * @param array<string, mixed> $file Entry dari $_FILES
     * @return array{success: bool, extension: ?string, size: ?int, error: ?string}
     */
    public static function validateLecturerSentFileUpload(
        array $file,
        int $maxSizeBytes = self::MAX_SIZE_BYTES,
        bool $requireUploadedFile = true
    ): array {
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_OK) {
            $maxMbLabel = self::formatMaxMbLabel($maxSizeBytes) . ' MB';
            $errorMsg = $uploadError === UPLOAD_ERR_NO_FILE
                ? 'Berkas surat hasil wajib diunggah sebelum dikirim ke dosen.'
                : self::mapUploadError($uploadError, 'berkas surat hasil', $maxMbLabel);
            return [
                'success'   => false,
                'extension' => null,
                'size'      => null,
                'error'     => $errorMsg,
            ];
        }

        $origName = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
        $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'docx', 'doc'], true)) {
            return [
                'success'   => false,
                'extension' => null,
                'size'      => null,
                'error'     => 'Format berkas surat hasil harus berupa PDF, DOC, atau DOCX.',
            ];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas surat hasil tidak ditemukan atau tidak dapat dibaca.'];
        }
        if ($requireUploadedFile && !is_uploaded_file($tmpName)) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas unggahan tidak valid. Silakan pilih ulang berkas.'];
        }
        $probe = @fopen($tmpName, 'rb');
        if ($probe === false) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas surat hasil tidak dapat dibaca.'];
        }
        fclose($probe);

        $actualSize = @filesize($tmpName);
        $size = ($actualSize !== false) ? (int) $actualSize : (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Berkas surat hasil kosong atau tidak dapat dibaca.'];
        }
        if ($size > $maxSizeBytes) {
            $maxMbLabel = self::formatMaxMbLabel($maxSizeBytes);
            return [
                'success'   => false,
                'extension' => null,
                'size'      => null,
                'error'     => "Ukuran berkas surat hasil melebihi batas maksimal {$maxMbLabel} MB.",
            ];
        }

        if ($extension === 'pdf') {
            $pdfCheck = self::validatePdfFile($tmpName, $origName, $size, $maxSizeBytes);
            if (!$pdfCheck['success']) {
                return [
                    'success'   => false,
                    'extension' => null,
                    'size'      => null,
                    'error'     => $pdfCheck['error'] ?? 'Berkas yang diunggah bukan PDF yang valid.',
                ];
            }
        } elseif ($extension === 'docx') {
            $mimeType = self::detectFileMimeType($tmpName);
            if ($mimeType === null) {
                return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Pemeriksaan format berkas tidak tersedia pada server.'];
            }
            if (!in_array(strtolower($mimeType), self::ALLOWED_DOCX_MIMES, true)) {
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
                    'error'     => 'Berkas yang diunggah bukan dokumen Word (.docx) yang valid.',
                ];
            }
        } elseif ($extension === 'doc') {
            $mimeType = self::detectFileMimeType($tmpName);
            if ($mimeType === null) {
                return ['success' => false, 'extension' => null, 'size' => null, 'error' => 'Pemeriksaan format berkas tidak tersedia pada server.'];
            }
            $header = (string) @file_get_contents($tmpName, false, null, 0, 8);
            if (!in_array(strtolower($mimeType), self::ALLOWED_DOC_MIMES, true) || $header !== self::OLE2_MAGIC_HEADER) {
                return [
                    'success'   => false,
                    'extension' => null,
                    'size'      => null,
                    'error'     => 'Berkas yang diunggah bukan dokumen Word (.doc) yang valid.',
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
     * Memvalidasi dan menyimpan berkas surat kirim langsung ke storage/uploads/permintaan_dosen/selesai
     * (di luar public/) dengan izin direktori aman 0755 dan nama berkas unik.
     *
     * @param array<string, mixed> $file Entry dari $_FILES
     * @return array{success: bool, rel_path: ?string, file_name: ?string, file_size: ?int, error: ?string}
     */
    public static function handleLecturerSentFileUpload(
        array $file,
        bool $requireUploadedFile = true
    ): array {
        $validation = self::validateLecturerSentFileUpload($file, self::MAX_SIZE_BYTES, $requireUploadedFile);
        if (!$validation['success']) {
            return [
                'success'   => false,
                'rel_path'  => null,
                'file_name' => null,
                'file_size' => null,
                'error'     => $validation['error'],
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
            $stemSlug = 'surat_hasil';
        }
        $storedFileName = $stemSlug . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

        $uploadDir = rtrim(BASE_PATH, '/\\') . '/' . self::LECTURER_SENT_UPLOAD_DIR;
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return [
                'success'   => false,
                'rel_path'  => null,
                'file_name' => null,
                'file_size' => null,
                'error'     => 'Direktori penyimpanan berkas surat hasil tidak dapat dibuat.',
            ];
        }

        $targetPath = $uploadDir . '/' . $storedFileName;
        $tmpName = (string) $file['tmp_name'];
        $moved = $requireUploadedFile ? @move_uploaded_file($tmpName, $targetPath) : @copy($tmpName, $targetPath);
        if (!$moved) {
            return [
                'success'   => false,
                'rel_path'  => null,
                'file_name' => null,
                'file_size' => null,
                'error'     => 'Gagal menyimpan berkas surat hasil ke penyimpanan.',
            ];
        }

        return [
            'success'   => true,
            'rel_path'  => self::LECTURER_SENT_UPLOAD_DIR . '/' . $storedFileName,
            'file_name' => $displayFileName,
            'file_size' => (int) (filesize($targetPath) ?: $size),
            'error'     => null,
        ];
    }

    /**
     * Memvalidasi seluruh unggahan Lampiran Permintaan Dosen (maksimal 5 berkas, <= 10 MB,
     * ekstensi pdf/doc/docx/xls/xlsx, MIME nyata, dan tanda tangan/struktur berkas)
     * sebelum tiket dibuat di basis data.
     *
     * @param array<string, mixed> $filesInput Struktur $_FILES['attachments']
     * @return array{
     *     success: bool,
     *     files: list<array{orig_name: string, tmp_name: string, size: int, extension: string}>,
     *     error: ?string
     * }
     */
    public static function validateLecturerAttachments(
        array $filesInput,
        int $maxFiles = self::MAX_LECTURER_ATTACHMENTS,
        int $maxSizeBytes = self::MAX_SIZE_BYTES,
        ?bool $requireUploadedFile = null
    ): array {
        $entries = self::normalizeUploadedFilesList($filesInput);
        if ($entries === []) {
            return ['success' => true, 'files' => [], 'error' => null];
        }

        if (count($entries) > $maxFiles) {
            return [
                'success' => false,
                'files'   => [],
                'error'   => "Maksimal {$maxFiles} berkas lampiran yang diperbolehkan.",
            ];
        }

        $mustBeUploaded = $requireUploadedFile ?? (PHP_SAPI !== 'cli');
        $maxMbLabel = self::formatMaxMbLabel($maxSizeBytes);
        $maxMbHint = $maxMbLabel . ' MB';
        $validated = [];

        foreach ($entries as $entry) {
            $uploadError = (int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE);
            $rawName = (string) ($entry['name'] ?? '');
            $origName = basename(str_replace('\\', '/', $rawName));

            if ($uploadError !== UPLOAD_ERR_OK) {
                return [
                    'success' => false,
                    'files'   => [],
                    'error'   => self::mapUploadError($uploadError, 'lampiran', $maxMbHint),
                ];
            }

            $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if ($origName === '' || !in_array($extension, self::ALLOWED_LECTURER_ATTACHMENT_EXTENSIONS, true)) {
                $label = $origName !== '' ? "\"{$origName}\" " : '';
                return [
                    'success' => false,
                    'files'   => [],
                    'error'   => "Format lampiran {$label}tidak didukung. Hanya PDF, DOC, DOCX, XLS, atau XLSX yang diperbolehkan.",
                ];
            }

            $tmpName = (string) ($entry['tmp_name'] ?? '');
            $isReadable = $tmpName !== '' && is_file($tmpName) && is_readable($tmpName)
                && ($mustBeUploaded ? is_uploaded_file($tmpName) : true);
            if (!$isReadable) {
                return [
                    'success' => false,
                    'files'   => [],
                    'error'   => "Berkas lampiran \"{$origName}\" tidak ditemukan atau tidak dapat dibaca. Silakan pilih ulang berkas.",
                ];
            }

            $probe = @fopen($tmpName, 'rb');
            if ($probe === false) {
                return [
                    'success' => false,
                    'files'   => [],
                    'error'   => "Berkas lampiran \"{$origName}\" tidak dapat dibaca.",
                ];
            }
            fclose($probe);

            $actualSize = @filesize($tmpName);
            $size = ($actualSize !== false) ? (int) $actualSize : (int) ($entry['size'] ?? 0);
            if ($size <= 0) {
                return [
                    'success' => false,
                    'files'   => [],
                    'error'   => "Berkas lampiran \"{$origName}\" kosong atau tidak dapat dibaca.",
                ];
            }
            if ($size > $maxSizeBytes) {
                $sizeMb = round($size / 1024 / 1024, 1);
                return [
                    'success' => false,
                    'files'   => [],
                    'error'   => "Ukuran lampiran \"{$origName}\" ({$sizeMb} MB) melebihi batas maksimal {$maxMbLabel} MB.",
                ];
            }

            if ($extension === 'pdf') {
                $pdfCheck = self::validatePdfFile($tmpName, $origName, $size, $maxSizeBytes);
                if (!$pdfCheck['success']) {
                    return [
                        'success' => false,
                        'files'   => [],
                        'error'   => $pdfCheck['error'] ?? "Lampiran \"{$origName}\" bukan dokumen PDF yang valid.",
                    ];
                }
            } else {
                $formatError = self::validateNonPdfAttachmentFormat($tmpName, $origName, $extension);
                if ($formatError !== null) {
                    return ['success' => false, 'files' => [], 'error' => $formatError];
                }
            }

            $validated[] = [
                'orig_name' => $origName,
                'tmp_name'  => $tmpName,
                'size'      => $size,
                'extension' => $extension,
            ];
        }

        return [
            'success' => true,
            'files'   => $validated,
            'error'   => null,
        ];
    }

    /**
     * Memvalidasi kecocokan MIME nyata dan tanda tangan/struktur arsip untuk lampiran non-PDF.
     */
    private static function validateNonPdfAttachmentFormat(string $tmpName, string $origName, string $extension): ?string {
        $mimeType = self::detectFileMimeType($tmpName);
        if ($mimeType === null) {
            return 'Pemeriksaan format berkas tidak tersedia pada server.';
        }
        $normalizedMime = strtolower($mimeType);

        $ooxmlRules = [
            'docx' => [
                'mimes' => self::ALLOWED_DOCX_MIMES,
                'entry' => 'word/document.xml',
                'label' => 'Word (.docx)',
            ],
            'xlsx' => [
                'mimes' => self::ALLOWED_XLSX_MIMES,
                'entry' => 'xl/workbook.xml',
                'label' => 'Excel (.xlsx)',
            ],
        ];
        if (isset($ooxmlRules[$extension])) {
            $rule = $ooxmlRules[$extension];
            if (!in_array($normalizedMime, $rule['mimes'], true) || !self::validateZipContainsEntry($tmpName, [$rule['entry']])) {
                return "Lampiran \"{$origName}\" bukan dokumen {$rule['label']} yang valid (MIME/struktur arsip tidak sesuai).";
            }
            return null;
        }

        $ole2Rules = [
            'doc' => ['mimes' => self::ALLOWED_DOC_MIMES, 'label' => 'Word (.doc)'],
            'xls' => ['mimes' => self::ALLOWED_XLS_MIMES, 'label' => 'Excel (.xls)'],
        ];
        if (isset($ole2Rules[$extension])) {
            $rule = $ole2Rules[$extension];
            $header = (string) @file_get_contents($tmpName, false, null, 0, 8);
            if (!in_array($normalizedMime, $rule['mimes'], true) || $header !== self::OLE2_MAGIC_HEADER) {
                return "Lampiran \"{$origName}\" bukan dokumen {$rule['label']} yang valid (MIME/header OLE2 tidak sesuai).";
            }
            return null;
        }

        return "Format lampiran \"{$origName}\" tidak didukung.";
    }

    /**
     * Menyimpan daftar Lampiran Permintaan Dosen yang sudah tervalidasi ke
     * storage/uploads/permintaan_dosen (di luar public/). Jika terjadi kegagalan
     * di tengah batch, seluruh berkas yang sempat ditulis dalam batch ini dihapus.
     *
     * @param list<array{orig_name: string, tmp_name: string, size: int, extension: string}> $validatedFiles
     * @return array{
     *     success: bool,
     *     stored: list<array{file_name: string, file_path: string, file_size: int, file_type: string}>,
     *     error: ?string
     * }
     */
    public static function storeLecturerAttachments(array $validatedFiles, ?bool $requireUploadedFile = null): array {
        if ($validatedFiles === []) {
            return ['success' => true, 'stored' => [], 'error' => null];
        }

        $uploadDir = rtrim(BASE_PATH, '/\\') . '/' . self::LECTURER_ATTACHMENT_UPLOAD_DIR;
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return [
                'success' => false,
                'stored'  => [],
                'error'   => 'Direktori penyimpanan lampiran tidak dapat dibuat.',
            ];
        }

        $mustBeUploaded = $requireUploadedFile ?? (PHP_SAPI !== 'cli');
        $stored = [];

        foreach ($validatedFiles as $item) {
            $origName = (string) ($item['orig_name'] ?? 'lampiran');
            $ext = strtolower((string) ($item['extension'] ?? pathinfo($origName, PATHINFO_EXTENSION)));
            $tmpName = (string) ($item['tmp_name'] ?? '');
            $size = (int) ($item['size'] ?? 0);

            $safeBase = self::safeFileName($origName);
            if (strtolower(pathinfo($safeBase, PATHINFO_EXTENSION)) !== $ext) {
                $safeBase = pathinfo($safeBase, PATHINFO_FILENAME) . '.' . $ext;
            }
            $slugName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $safeBase) ?? $safeBase;
            $storedFileName = time() . '_' . bin2hex(random_bytes(6)) . '_' . $slugName;
            $targetPath = $uploadDir . '/' . $storedFileName;
            $relPath = self::LECTURER_ATTACHMENT_UPLOAD_DIR . '/' . $storedFileName;

            if (is_uploaded_file($tmpName)) {
                $ok = @move_uploaded_file($tmpName, $targetPath);
            } elseif (!$mustBeUploaded) {
                $ok = @copy($tmpName, $targetPath);
            } else {
                $ok = false;
            }

            if (!$ok) {
                foreach ($stored as $prev) {
                    self::deleteStoredFile($prev['file_path']);
                }
                return [
                    'success' => false,
                    'stored'  => [],
                    'error'   => "Gagal menyimpan berkas lampiran \"{$origName}\" ke penyimpanan.",
                ];
            }

            $stored[] = [
                'file_name' => $origName,
                'file_path' => $relPath,
                'file_size' => (int) (@filesize($targetPath) ?: $size),
                'file_type' => $ext,
            ];
        }

        return [
            'success' => true,
            'stored'  => $stored,
            'error'   => null,
        ];
    }

    /**
     * Menormalisasi input $_FILES multi-file maupun single-file.
     * Hanya mengabaikan entri kosong (error === UPLOAD_ERR_NO_FILE dan name === '').
     *
     * @param array<string, mixed> $filesInput
     * @return list<array{name: string, tmp_name: string, error: int, size: int}>
     */
    private static function normalizeUploadedFilesList(array $filesInput): array {
        if ($filesInput === [] || !array_key_exists('name', $filesInput)) {
            return [];
        }

        $entries = [];
        if (is_array($filesInput['name'])) {
            foreach ($filesInput['name'] as $idx => $rawName) {
                $name = (string) $rawName;
                $error = (int) ($filesInput['error'][$idx] ?? UPLOAD_ERR_NO_FILE);
                $tmpName = (string) ($filesInput['tmp_name'][$idx] ?? '');
                $size = (int) ($filesInput['size'][$idx] ?? 0);

                if ($error === UPLOAD_ERR_NO_FILE && trim($name) === '') {
                    continue;
                }

                $entries[] = [
                    'name'     => $name,
                    'tmp_name' => $tmpName,
                    'error'    => $error,
                    'size'     => $size,
                ];
            }
        } else {
            $name = (string) ($filesInput['name'] ?? '');
            $error = (int) ($filesInput['error'] ?? UPLOAD_ERR_NO_FILE);
            $tmpName = (string) ($filesInput['tmp_name'] ?? '');
            $size = (int) ($filesInput['size'] ?? 0);

            if (!($error === UPLOAD_ERR_NO_FILE && trim($name) === '')) {
                $entries[] = [
                    'name'     => $name,
                    'tmp_name' => $tmpName,
                    'error'    => $error,
                    'size'     => $size,
                ];
            }
        }

        return $entries;
    }

    /**
     * Memeriksa apakah berkas adalah arsip ZIP valid yang memuat minimal satu
     * dari daftar jalur entri yang diharapkan (misal word/document.xml atau xl/workbook.xml).
     *
     * @param string[] $expectedAnyPaths
     */
    private static function validateZipContainsEntry(string $filePath, array $expectedAnyPaths): bool {
        $normalizedTargets = array_map(
            static fn (string $p): string => strtolower(ltrim(str_replace('\\', '/', $p), '/')),
            $expectedAnyPaths
        );

        if (class_exists(\ZipArchive::class)) {
            $archive = new \ZipArchive();
            if ($archive->open($filePath) !== true) {
                return false;
            }
            $found = false;
            for ($i = 0; $i < $archive->numFiles; $i++) {
                $entryName = strtolower(ltrim(str_replace('\\', '/', (string) $archive->getNameIndex($i)), '/'));
                if (in_array($entryName, $normalizedTargets, true)) {
                    $found = true;
                    break;
                }
            }
            $archive->close();
            return $found;
        }

        if (class_exists(\PharData::class)) {
            $pharPath = $filePath;
            $tempZipCopy = null;
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if ($ext !== 'zip') {
                $tempDir = dirname($filePath);
                if (!is_dir($tempDir) || !is_writable($tempDir)) {
                    $tempDir = sys_get_temp_dir();
                }
                if (!is_dir($tempDir) || !is_writable($tempDir)) {
                    $tempDir = rtrim(BASE_PATH, '/') . '/storage';
                }
                $tempZipCopy = rtrim($tempDir, '/\\') . '/.zip_check_' . bin2hex(random_bytes(6)) . '.zip';
                if (!@copy($filePath, $tempZipCopy)) {
                    return false;
                }
                $pharPath = $tempZipCopy;
            }

            $archive = null;
            $iterator = null;
            try {
                $archive = new \PharData($pharPath);
                $prefix = 'phar://' . str_replace('\\', '/', $pharPath) . '/';
                $iterator = new \RecursiveIteratorIterator($archive);
                foreach ($iterator as $entry) {
                    $fullPath = str_replace('\\', '/', (string) $entry->getPathname());
                    $relPath = str_starts_with(strtolower($fullPath), strtolower($prefix))
                        ? substr($fullPath, strlen($prefix))
                        : $fullPath;
                    $relNormalized = strtolower(ltrim($relPath, '/'));
                    if (in_array($relNormalized, $normalizedTargets, true)) {
                        return true;
                    }
                }
                return false;
            } catch (\Throwable $e) {
                return false;
            } finally {
                unset($iterator, $archive);
                if ($tempZipCopy !== null && is_file($tempZipCopy)) {
                    @unlink($tempZipCopy);
                }
            }
        }

        return false;
    }

    /**
     * Menyelesaikan jalur berkas fisik yang terkurung secara kanonik di dalam direktori yang diizinkan.
     * Menolak path absolut, null byte, maupun segmen traversal (..).
     *
     * @param string[] $allowedDirectories Daftar direktori absolut yang diizinkan
     */
    public static function resolveContainedFilePath(?string $storedPath, array $allowedDirectories): ?string {
        $rawPath = trim((string) $storedPath);
        if ($rawPath === '' || str_contains($rawPath, "\0")) {
            return null;
        }
        if (
            preg_match('/^[a-zA-Z]:[\\\\\/]/', $rawPath) === 1
            || str_starts_with($rawPath, '\\\\')
            || preg_match('~(^|[\\\\/])\.\.($|[\\\\/])~', $rawPath) === 1
        ) {
            return null;
        }

        $allowedRoots = self::resolveCanonicalDirectories($allowedDirectories);
        if ($allowedRoots === []) {
            return null;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $rawPath), '/');
        $base = rtrim(BASE_PATH, '/\\');
        $candidates = [
            $base . '/' . $cleanPath,
            $base . '/public/' . $cleanPath,
            $base . '/storage/' . $cleanPath,
        ];

        foreach ($candidates as $candidate) {
            $realCandidate = realpath($candidate);
            if (
                $realCandidate !== false
                && is_file($realCandidate)
                && is_readable($realCandidate)
                && self::isPathInsideAllowedRoots($realCandidate, $allowedRoots)
            ) {
                return $realCandidate;
            }
        }

        return null;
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
     *
     * @param string $filePath Path lengkap ke file
     * @param string[] $requiredMarkers Daftar penanda wajib
     * @param array{strict_ttd?: bool} $options Opsi pemindaian (misal strict_ttd untuk mode ketat 1-ke-1)
     * @return array<string, mixed>
     */
    public static function scanPdfMarkers(string $filePath, array $requiredMarkers = [], array $options = []): array {
        $strictTtd = !empty($options['strict_ttd']);
        $requiredMarkers = $requiredMarkers !== []
            ? array_values(array_unique($requiredMarkers))
            : ['{{nomor_surat}}', '{{qr_verifikasi}}'];
        $scan = PdfSigner::scanMarkers($filePath, $requiredMarkers, ['strict_ttd' => $strictTtd]);
        if (($scan['status'] ?? '') !== 'success') {
            return [
                'success' => false,
                'found' => 0,
                'total' => count($requiredMarkers),
                'markers' => [],
                'missing' => $requiredMarkers,
                'hidden' => [],
                'orphan_markers' => [],
                'has_nomor_surat' => false,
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
        $orphanMarkers = $strictTtd && is_array($scan['orphan_markers'] ?? null)
            ? array_values($scan['orphan_markers'])
            : [];
        $hasNomorSurat = !empty($scan['has_nomor_surat']);

        $errorParts = [];
        if ($missing !== []) {
            $errorParts[] = 'Penanda sistem berikut tidak ditemukan secara terlihat atau tertutup pada PDF: ' . implode(', ', $missing) . '.';
        }
        if ($orphanMarkers !== []) {
            $errorParts[] = 'Ditemukan penanda tanda tangan yatim yang tidak sesuai daftar penandatangan: ' . implode(', ', $orphanMarkers) . '.';
        }

        return [
            'success' => $missing === [] && $orphanMarkers === [],
            'found' => count($found),
            'total' => count($requiredMarkers),
            'markers' => $found,
            'missing' => $missing,
            'hidden' => $hidden,
            'orphan_markers' => $orphanMarkers,
            'has_nomor_surat' => $hasNomorSurat,
            'verified' => true,
            'error' => $errorParts === [] ? null : implode(' ', $errorParts),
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
     * Menghitung jumlah halaman berkas PDF secara dinamis (minimal 1 jika berkas tidak tersedia).
     */
    public static function countPdfPages(?string $relativeOrAbsPath): int {
        $raw = trim((string) ($relativeOrAbsPath ?? ''));
        if ($raw === '') {
            return 1;
        }
        $absPath = is_file($raw)
            ? $raw
            : (function_exists('resolve_stored_file_path') ? resolve_stored_file_path($raw) : null);
        if ($absPath === null || !is_file($absPath)) {
            return 1;
        }

        if (class_exists(\setasign\Fpdi\Fpdi::class)) {
            try {
                $fpdi = new \setasign\Fpdi\Fpdi();
                $count = $fpdi->setSourceFile($absPath);
                if ($count > 0) {
                    return (int) $count;
                }
            } catch (\Throwable $e) {
                // Fallback ke inspeksi konten PDF
            }
        }

        $content = @file_get_contents($absPath);
        if (is_string($content) && $content !== '') {
            if (preg_match_all('/\/Type\s*\/Page\b(?!s)/', $content, $matches) && !empty($matches[0])) {
                return max(1, count($matches[0]));
            }
        }

        return 1;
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

    private static function formatMaxMbLabel(int $maxSizeBytes): string {
        $maxMb = $maxSizeBytes / (1024 * 1024);
        return (floor($maxMb) == $maxMb) ? (string) (int) $maxMb : number_format($maxMb, 1);
    }

    /**
     * Daftar direktori kanonik yang diizinkan sebagai sumber penyalinan berkas praisi.
     *
     * @return string[]
     */
    private static function allowedExistingStorageRoots(): array {
        $base = rtrim(BASE_PATH, '/\\');
        return self::resolveCanonicalDirectories([
            $base . '/storage/uploads',
            $base . '/public/storage/uploads',
            $base . '/public/uploads/permintaan_dosen',
            $base . '/public/uploads/lr',
        ]);
    }

    /**
     * Subdirektori penyimpanan dokumen resmi yang dikecualikan dari penyalinan berkas praisi
     * agar dokumen resmi lintas unit tidak pernah dapat disalin ulang lewat copyExistingFileToDocumentStorage().
     *
     * @return string[]
     */
    private static function excludedExistingStorageRoots(): array {
        $base = rtrim(BASE_PATH, '/\\');
        return self::resolveCanonicalDirectories([
            $base . '/' . self::UPLOAD_DIR,
            $base . '/public/' . self::UPLOAD_DIR,
        ]);
    }

    /**
     * @param string[] $directories
     * @return string[]
     */
    private static function resolveCanonicalDirectories(array $directories): array {
        $roots = [];
        foreach ($directories as $dir) {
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
     * @return array Daftar unik tag penanda yang ditemukan (e.g. ['{{nomor_surat}}', '{{ttd_1}}'])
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

    /**
     * Hapus berkas tersimpan dari disk (baik di BASE_PATH maupun public/) secara aman
     * dan opsional bersihkan subfolder kosong.
     */
    public static function deleteStoredFile(?string $relativePath, bool $pruneEmptySubdir = false): void {
        $normalized = ltrim(str_replace('\\', '/', trim((string) $relativePath)), '/');
        if ($normalized === '' || str_contains($normalized, '..')) {
            return;
        }

        $base = rtrim(BASE_PATH, '/\\');
        $protectedDirs = [
            realpath($base . '/public/storage/uploads') ?: ($base . '/public/storage/uploads'),
            realpath($base . '/public/storage/uploads/documents') ?: ($base . '/public/storage/uploads/documents'),
            realpath($base . '/storage/uploads') ?: ($base . '/storage/uploads'),
            realpath($base . '/storage/uploads/documents') ?: ($base . '/storage/uploads/documents'),
            realpath($base . '/public/uploads') ?: ($base . '/public/uploads'),
            realpath($base . '/public/uploads/documents') ?: ($base . '/public/uploads/documents'),
        ];

        $paths = [$base . '/' . $normalized];
        if (!str_starts_with($normalized, 'public/')) {
            $paths[] = $base . '/public/' . $normalized;
        }

        foreach ($paths as $absPath) {
            if (!is_file($absPath)) {
                continue;
            }
            @unlink($absPath);
            if ($pruneEmptySubdir) {
                $dir = dirname($absPath);
                $realDir = realpath($dir) ?: $dir;
                if (is_dir($dir) && !in_array($realDir, $protectedDirs, true)) {
                    $entries = @scandir($dir);
                    if (is_array($entries) && count(array_diff($entries, ['.', '..'])) === 0) {
                        @rmdir($dir);
                    }
                }
            }
        }
    }
}
