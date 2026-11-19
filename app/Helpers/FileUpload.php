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
     * Validasi dan simpan file PDF yang diupload.
     *
     * @param array  $file  Entry dari $_FILES (misal: $_FILES['document'])
     * @return array ['success' => bool, 'path' => string|null, 'size' => int|null, 'error' => string|null]
     */
    public static function handlePdfUpload(array $file): array {
        // 1. Cek upload error PHP
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $msg = match($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimum.',
                UPLOAD_ERR_PARTIAL                        => 'File hanya terunggah sebagian. Coba lagi.',
                UPLOAD_ERR_NO_FILE                        => 'Tidak ada berkas yang dipilih.',
                default                                   => 'Terjadi kesalahan saat mengunggah berkas.',
            };
            return ['success' => false, 'path' => null, 'size' => null, 'error' => $msg];
        }

        // 2. Validasi ukuran (maks 10 MB)
        if ($file['size'] > self::MAX_SIZE_BYTES) {
            $sizeMb = round($file['size'] / 1024 / 1024, 1);
            return [
                'success' => false, 'path' => null, 'size' => null,
                'error'   => "Ukuran file ({$sizeMb} MB) melebihi batas maksimum 10 MB.",
            ];
        }

        // 3. Validasi MIME type (harus PDF)
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if ($mimeType !== 'application/pdf') {
            return [
                'success' => false, 'path' => null, 'size' => null,
                'error'   => 'Berkas yang diunggah bukan PDF. Pastikan format file adalah .pdf.',
            ];
        }

        // 4. Validasi ekstensi
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            return [
                'success' => false, 'path' => null, 'size' => null,
                'error'   => 'Ekstensi file harus .pdf.',
            ];
        }

        // 5. Buat direktori jika belum ada
        $uploadDir = rtrim(BASE_PATH, '/') . '/' . self::UPLOAD_DIR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // 6. Generate nama file unik
        $uniqueName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.pdf';
        $destPath   = $uploadDir . '/' . $uniqueName;
        $relPath    = self::UPLOAD_DIR . '/' . $uniqueName;

        // 7. Pindahkan file
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return [
                'success' => false, 'path' => null, 'size' => null,
                'error'   => 'Gagal menyimpan berkas. Silakan coba lagi.',
            ];
        }

        // Sinkronisasi otomatis ke public/storage/uploads/documents untuk direct web server static delivery
        $publicDir = rtrim(BASE_PATH, '/') . '/public/' . self::UPLOAD_DIR;
        if (!is_dir($publicDir)) {
            @mkdir($publicDir, 0755, true);
        }
        @copy($destPath, $publicDir . '/' . $uniqueName);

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
    public static function scanPdfMarkers(string $filePath): array {
        $markers = [
            '{{nomor_surat}}',
            '{{ttd_kaprodi}}',
            '{{ttd_kajur}}',
            '{{qr_verifikasi}}',
        ];

        if (!file_exists($filePath)) {
            return ['found' => 0, 'total' => count($markers), 'markers' => []];
        }

        // Baca sebagai teks (PDF bisa mengandung plaintext placeholder)
        $content = file_get_contents($filePath);
        $found   = [];

        foreach ($markers as $marker) {
            if (str_contains($content, $marker)) {
                $found[] = $marker;
            }
        }

        return [
            'found'   => count($found),
            'total'   => count($markers),
            'markers' => $found,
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

        $uploadDir = rtrim(BASE_PATH, '/') . '/' . self::UPLOAD_DIR;
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $uniqueName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.pdf';
        $destPath   = $uploadDir . '/' . $uniqueName;
        $relPath    = self::UPLOAD_DIR . '/' . $uniqueName;

        if (!@copy($sourceFile, $destPath)) {
            return ['success' => false, 'path' => null, 'size' => null, 'error' => 'Gagal menduplikasi berkas ke penyimpanan dokumen.'];
        }

        $publicDir = rtrim(BASE_PATH, '/') . '/public/' . self::UPLOAD_DIR;
        if (!is_dir($publicDir)) {
            @mkdir($publicDir, 0755, true);
        }
        @copy($destPath, $publicDir . '/' . $uniqueName);

        return [
            'success' => true,
            'path'    => $relPath,
            'size'    => filesize($destPath) ?: 102400,
            'error'   => null,
        ];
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
}

