<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * FileUpload Helper — Menangani validasi & penyimpanan file PDF yang diunggah mahasiswa.
 */
class FileUpload {
    /** Ukuran maksimum dalam byte (10 MB) */
    const MAX_SIZE_BYTES = 10 * 1024 * 1024;

    /** Direktori penyimpanan relatif dari BASE_PATH */
    const UPLOAD_DIR = 'storage/uploads/documents';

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
        $isReadableSource = $tmpName !== '' && (is_uploaded_file($tmpName) || (PHP_SAPI === 'cli' && is_file($tmpName) && is_readable($tmpName)));
        if (!$isReadableSource) {
            return ['success' => false, 'error' => 'Berkas unggahan tidak dapat dibaca. Silakan pilih ulang berkas.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            return ['success' => false, 'error' => 'Berkas PDF kosong atau tidak dapat dibaca.'];
        }
        if ($size > self::MAX_SIZE_BYTES) {
            $sizeMb = round($size / 1024 / 1024, 1);
            return [
                'success' => false,
                'error' => "Ukuran file ({$sizeMb} MB) melebihi batas maksimum 10 MB.",
            ];
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            return ['success' => false, 'error' => 'Ekstensi file harus .pdf.'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return ['success' => false, 'error' => 'Pemeriksaan format PDF tidak tersedia pada server.'];
        }
        $mimeType = finfo_file($finfo, $tmpName);
        finfo_close($finfo);
        $handle = @fopen($tmpName, 'rb');
        $magicBytes = $handle !== false ? (string) fread($handle, 5) : '';
        if ($handle !== false) {
            fclose($handle);
        }
        if ($mimeType !== 'application/pdf' || $magicBytes !== '%PDF-') {
            return [
                'success' => false,
                'error' => 'Berkas yang diunggah bukan PDF yang valid (MIME/header PDF tidak sesuai).',
            ];
        }

        return ['success' => true, 'error' => null];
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
     * Salin berkas fisik yang sudah ada (misal dari lampiran permintaan dosen)
     * ke dalam penyimpanan dokumen resmi (storage/uploads/documents).
     *
     * @param string $sourceRelativePath Path relatif berkas sumber (di bawah BASE_PATH atau BASE_PATH/public)
     * @return array ['success' => bool, 'path' => string|null, 'size' => int|null, 'error' => string|null]
     */
    public static function copyExistingFileToDocumentStorage(string $sourceRelativePath): array {
        $rawPath = trim($sourceRelativePath);
        if (empty($rawPath)) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Path berkas sumber tidak valid.'];
        }

        $cleanPath = ltrim($rawPath, '/\\');
        $cand1 = BASE_PATH . '/' . $cleanPath;
        $cand2 = BASE_PATH . '/public/' . $cleanPath;
        $sourceFile = file_exists($cand1) && is_file($cand1) ? $cand1 : (file_exists($cand2) && is_file($cand2) ? $cand2 : null);

        if (!$sourceFile) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Berkas sumber tidak ditemukan pada disk.'];
        }

        $fileName = self::safeFileName(basename(str_replace('\\', '/', $sourceRelativePath)));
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
            'size'    => filesize($destPath) ?: 102400,
            'error'   => null,
        ];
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
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new \InvalidArgumentException('Berkas template Word tidak dapat dibaca.');
        }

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
            try {
                $archive = new \PharData($filePath);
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
     * Hapus berkas tersimpan dari disk (baik di BASE_PATH maupun public/) dan opsional bersihkan subfolder kosong.
     */
    public static function deleteStoredFile(string $relativePath, bool $pruneEmptySubdir = false): void {
        $normalized = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($normalized === '') {
            return;
        }

        $protectedDirs = [
            realpath(BASE_PATH . '/public/storage/uploads') ?: (BASE_PATH . '/public/storage/uploads'),
            realpath(BASE_PATH . '/public/storage/uploads/documents') ?: (BASE_PATH . '/public/storage/uploads/documents'),
            realpath(BASE_PATH . '/storage/uploads') ?: (BASE_PATH . '/storage/uploads'),
            realpath(BASE_PATH . '/storage/uploads/documents') ?: (BASE_PATH . '/storage/uploads/documents'),
            realpath(BASE_PATH . '/public/uploads') ?: (BASE_PATH . '/public/uploads'),
            realpath(BASE_PATH . '/public/uploads/documents') ?: (BASE_PATH . '/public/uploads/documents'),
        ];

        foreach ([BASE_PATH . '/' . $normalized, BASE_PATH . '/public/' . $normalized] as $absPath) {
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

