<?php
declare(strict_types=1);

namespace App\Services;

use Core\Database;
use App\Helpers\PdfSigner;
use App\Helpers\Session;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use App\Models\UserSignatureCredential;

/**
 * Layanan bersama Tanda Tangan Mandiri untuk Dosen dan Mahasiswa.
 * Menyatukan pemeriksaan sesi, Kredensial Penandatanganan, resolusi Jenis Dokumen,
 * validasi berkas PDF, dan eksekusi stamping + persistensi transaksi.
 */
class SelfSignService {
    private User $userModel;
    private UserSignatureCredential $credModel;
    private DocumentType $docTypeModel;

    public function __construct() {
        $this->userModel = new User();
        $this->credModel = new UserSignatureCredential();
        $this->docTypeModel = new DocumentType();
    }

    /**
     * Ambil data pengguna aktif dari basis data beserta kredensial tanda tangan.
     */
    public function getAuthenticatedUser(): ?array {
        $userId = (int) Session::get('user_id');
        if ($userId <= 0) {
            return null;
        }

        try {
            $dbUser = $this->userModel->find($userId);
        } catch (\Throwable $e) {
            return null;
        }

        if (!$dbUser || (int) ($dbUser['is_active'] ?? 1) !== 1) {
            return null;
        }

        $cred = $this->credModel->findByUserId($userId);
        if ($cred) {
            $dbUser['signature_image'] = $cred['signature_image'] ?? $dbUser['signature_image'] ?? null;
            $dbUser['pin_hash'] = $cred['pin_hash'] ?? $dbUser['pin_hash'] ?? null;
            $dbUser['signature_updated_at'] = $cred['updated_at'] ?? null;
        }

        return $dbUser;
    }

    /**
     * Periksa apakah pengguna memiliki PIN aktif dan berkas spesimen tanda tangan nyata.
     */
    public function isUserConfigured(?array $user): bool {
        if (!$user || empty($user['pin_hash']) || empty($user['signature_image'])) {
            return false;
        }

        $sigVal = trim((string) $user['signature_image']);
        if ($sigVal === '' || $sigVal === 'storage/uploads/signatures/sample-preview.png') {
            return false;
        }

        if (str_starts_with($sigVal, 'http://') || str_starts_with($sigVal, 'https://') || str_starts_with($sigVal, 'data:')) {
            return true;
        }

        return is_file(BASE_PATH . '/public/' . ltrim($sigVal, '/'));
    }

    /**
     * Validasi format PIN tepat 6 digit angka.
     */
    public function validatePinFormat(string $pin): bool {
        return (bool) preg_match('/^\d{6}$/', $pin);
    }

    /**
     * Validasi dan verifikasi PIN pengguna. Mengembalikan array error atau null jika valid.
     *
     * @return array{http_status: int, message: string}|null
     */
    public function verifyUserPin(int $userId, array $user, string $pin): ?array {
        if (empty($user['pin_hash'])) {
            return [
                'http_status' => 400,
                'message'     => 'Anda belum mengatur PIN keamanan. Silakan atur di Pengaturan.',
            ];
        }

        if (!$this->validatePinFormat($pin)) {
            return [
                'http_status' => 400,
                'message'     => 'PIN harus berupa 6 digit angka.',
            ];
        }

        if (!$this->credModel->verifyPin($userId, $pin)) {
            return [
                'http_status' => 401,
                'message'     => 'PIN yang Anda masukkan salah.',
            ];
        }

        return null;
    }

    /**
     * Selesaikan nilai PIN untuk diteruskan ke DocumentWorkflow.
     */
    public function resolvePinForWorkflow(int $userId, string $pin): string {
        return $this->credModel->resolvePinForWorkflow($userId, $pin);
    }

    /**
     * Selesaikan Jenis Dokumen aktif berkategori tanda_tangan_mandiri dari basis data.
     */
    public function resolveActiveSelfSignDocumentType(): ?array {
        return $this->docTypeModel->findActiveSelfSignType();
    }

    /**
     * Hasilkan Kode Pengajuan mandiri dinamis (MND-YYYY-XXXX).
     */
    public function generateKodePengajuan(): string {
        return 'MND-' . date('Y') . '-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Validasi berkas PDF yang diunggah pada wizard Tanda Tangan Mandiri.
     *
     * @return array{http_status: int, error_code: string, message: string}|null
     */
    public function validateUploadedPdf(?array $file): ?array {
        if (!$file || empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [
                'http_status' => 400,
                'error_code'  => 'upload_failed',
                'message'     => 'Berkas PDF tidak terunggah atau terjadi kesalahan saat upload.',
            ];
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            return [
                'http_status' => 400,
                'error_code'  => 'invalid_type',
                'message'     => 'Format berkas tidak didukung. Harap pilih berkas PDF.',
            ];
        }

        return null;
    }

    /**
     * Resolusi path fisik berkas PDF sumber dari URL/path tersimpan di draf.
     */
    public function resolveSourcePdfPath(?string $fileUrl): string {
        if ($fileUrl === null || trim($fileUrl) === '') {
            return '';
        }

        $resolved = resolve_stored_file_path($fileUrl);
        if ($resolved !== null && is_file($resolved)) {
            return $resolved;
        }

        $candidate = BASE_PATH . '/public/' . ltrim($fileUrl, '/');
        return is_file($candidate) ? $candidate : '';
    }

    /**
     * Pastikan direktori unggahan dokumen tersedia dan kembalikan path absolutnya.
     */
    private function ensureUploadDirectory(): string {
        $uploadDir = BASE_PATH . '/public/storage/uploads/documents';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        return $uploadDir;
    }

    /**
     * Jalankan stamping PDF dan bersihkan berkas output bila gagal.
     *
     * @param array<string, mixed> $options
     * @return array{ok: bool, error: ?string}
     */
    private function stampPdfWithCleanup(
        string $sourcePdfPath,
        string $outputPdfPath,
        array $options,
        string $fallbackMessage
    ): array {
        $stampError = null;
        $stamped = PdfSigner::stamp($sourcePdfPath, $outputPdfPath, $options, $stampError);
        if (!$stamped || !is_file($outputPdfPath)) {
            if (is_file($outputPdfPath)) {
                @unlink($outputPdfPath);
            }
            return [
                'ok'    => false,
                'error' => $stampError ?: $fallbackMessage,
            ];
        }

        return ['ok' => true, 'error' => null];
    }

    /**
     * Proses unggahan berkas PDF wizard: validasi, simpan, pindai penanda, dan buat pratinjau bertanda tangan.
     *
     * @return array<string, mixed>
     */
    public function processUploadedPdf(array $user, ?array $file, string $outputPrefix = 'signed_', string $defaultSignerLabel = 'Pengguna'): array {
        $fileError = $this->validateUploadedPdf($file);
        if ($fileError !== null) {
            return [
                'ok'          => false,
                'http_status' => $fileError['http_status'],
                'error_code'  => $fileError['error_code'],
                'message'     => $fileError['message'],
            ];
        }

        $uploadDir = $this->ensureUploadDirectory();

        $cleanName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', (string) $file['name']);
        $fileName = time() . '_' . $cleanName;
        $destPath = $uploadDir . '/' . $fileName;
        if (!move_uploaded_file((string) $file['tmp_name'], $destPath)) {
            return [
                'ok'          => false,
                'http_status' => 500,
                'error_code'  => 'upload_write_failed',
                'message'     => 'Gagal menyimpan berkas PDF yang diunggah ke penyimpanan.',
            ];
        }

        return $this->scanAndPreparePreview(
            $user,
            $destPath,
            (string) $file['name'],
            '/storage/uploads/documents/' . $fileName,
            $outputPrefix,
            $defaultSignerLabel
        );
    }

    /**
     * Pindai penanda {{ttd}} (wajib) dan {{qr_verifikasi}} (opsional) pada berkas PDF,
     * lalu buat pratinjau bertanda tangan.
     *
     * @return array<string, mixed>
     */
    public function scanAndPreparePreview(
        array $user,
        string $sourcePdfPath,
        string $originalFileName,
        string $relativeFileUrl,
        string $outputPrefix = 'signed_',
        string $defaultSignerLabel = 'Pengguna'
    ): array {
        $uploadDir = $this->ensureUploadDirectory();
        $cleanName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $originalFileName);
        $bytes = @filesize($sourcePdfPath) ?: 0;
        $sizeKb = max(1, (int) round($bytes / 1024));

        $scanResult = PdfSigner::scanMarkers($sourcePdfPath, ['{{ttd}}', '{{qr_verifikasi}}']);
        $hasTtd = !empty($scanResult['has_ttd']);
        $hasQr = !empty($scanResult['has_qr']);
        $missing = [];
        if (!$hasTtd) {
            $missing[] = '{{ttd}}';
        }

        $kodePengajuan = $this->generateKodePengajuan();
        $draft = [
            'file_name'       => $originalFileName,
            'file_size'       => $sizeKb . ' KB',
            'file_url'        => $relativeFileUrl,
            'signed_pdf_url'  => '',
            'final_pdf_url'   => '',
            'tracking_code'   => $kodePengajuan,
            'page'            => 1,
            'position'        => 'bottom_left',
            'has_marker'      => $hasTtd,
            'has_ttd'         => $hasTtd,
            'has_qr'          => $hasQr,
            'markers'         => $scanResult['markers'] ?? [],
            'missing_markers' => $missing,
            'total_pages'     => $scanResult['total_pages'] ?? 1,
            'uploaded'        => $hasTtd,
        ];

        if (!$hasTtd) {
            return [
                'ok'          => false,
                'http_status' => 422,
                'error_code'  => 'invalid_markers',
                'message'     => 'Dokumen tidak valid. Penanda {{ttd}} tidak ditemukan.',
                'missing'     => $missing,
                'scan'        => $scanResult,
                'draft'       => $draft,
            ];
        }

        $sigPath = $this->resolveSignatureImagePath($user);
        $signedFileName = $outputPrefix . time() . '_' . $cleanName;
        $signedOutputPath = $uploadDir . '/' . $signedFileName;
        $signedRelativeUrl = '/storage/uploads/documents/' . $signedFileName;

        $stampResult = $this->stampPdfWithCleanup(
            $sourcePdfPath,
            $signedOutputPath,
            [
                'signature_image' => $sigPath,
                'signer_name'     => (string) ($user['name'] ?? $defaultSignerLabel),
                'signer_nim'      => (string) ($user['nim_nip'] ?? ''),
                'tracking_code'   => $kodePengajuan,
                'position'        => 'bottom_left',
                'target_page'     => 1,
                'markers'         => $scanResult['markers'] ?? [],
            ],
            'Gagal membuat pratinjau dokumen bertanda tangan.'
        );

        if (!$stampResult['ok']) {
            return [
                'ok'          => false,
                'http_status' => 500,
                'error_code'  => 'stamp_failed',
                'message'     => $stampResult['error'],
            ];
        }

        $finalFullUrl = base_url($signedRelativeUrl);
        $draft['signed_pdf_url'] = $signedRelativeUrl;
        $draft['final_pdf_url'] = $finalFullUrl;

        return [
            'ok'             => true,
            'draft'          => $draft,
            'scan'           => $scanResult,
            'signed_pdf_url' => $finalFullUrl,
            'tracking_code'  => $kodePengajuan,
        ];
    }

    /**
     * Resolusi path fisik berkas gambar spesimen tanda tangan pengguna.
     */
    public function resolveSignatureImagePath(array $user): string {
        if (empty($user['signature_image'])) {
            return '';
        }

        $sigCandidate = BASE_PATH . '/public/' . ltrim((string) $user['signature_image'], '/');
        return is_file($sigCandidate) ? $sigCandidate : '';
    }

    /**
     * Lakukan stamping PDF dan simpan dokumen mandiri ke basis data secara ketat.
     * Jika berkas sumber tidak ada, jenis dokumen tidak ditemukan, atau stamping gagal,
     * transaksi dibatalkan dan error dikembalikan tanpa fallback ke berkas draf/contoh.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function stampAndPersist(array $params): array {
        $user = $params['user'] ?? [];
        $userId = (int) ($params['user_id'] ?? 0);
        $applicantType = (string) ($params['applicant_type'] ?? 'mahasiswa');
        $pinToPass = (string) ($params['pin_for_workflow'] ?? '');
        $title = (string) ($params['title'] ?? 'Dokumen_Tanda_Tangan_Mandiri.pdf');
        $sourceFile = (string) ($params['source_file'] ?? '');
        $page = (string) ($params['page'] ?? '1');
        $position = (string) ($params['position'] ?? 'bottom_left');
        $markers = $params['markers'] ?? null;
        $trackingCode = (string) ($params['tracking_code'] ?? '');
        $outputPrefix = (string) ($params['output_prefix'] ?? 'signed_');

        if ($sourceFile === '' || !is_file($sourceFile)) {
            return [
                'ok'          => false,
                'http_status' => 422,
                'message'     => 'Berkas PDF sumber tidak ditemukan. Silakan unggah ulang dokumen Anda.',
            ];
        }

        $selfSignType = $this->resolveActiveSelfSignDocumentType();
        if (!$selfSignType) {
            return [
                'ok'          => false,
                'http_status' => 422,
                'message'     => 'Jenis dokumen tanda tangan mandiri aktif tidak ditemukan di sistem.',
            ];
        }
        $documentTypeId = (int) $selfSignType['id'];

        $uploadDir = $this->ensureUploadDirectory();

        $cleanTitle = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $title);
        $signedFileName = $outputPrefix . time() . '_' . $cleanTitle;
        $outputFile = $uploadDir . '/' . $signedFileName;
        $savedFileRelPath = '/storage/uploads/documents/' . $signedFileName;

        $sigPath = $this->resolveSignatureImagePath($user);

        if (empty($markers)) {
            $scan = PdfSigner::scanMarkers($sourceFile, ['{{ttd}}', '{{qr_verifikasi}}']);
            if (!empty($scan['markers'])) {
                $markers = $scan['markers'];
            }
        }

        if ($trackingCode === '' || !str_starts_with($trackingCode, 'MND-')) {
            $trackingCode = $this->generateKodePengajuan();
        }

        $stampResult = $this->stampPdfWithCleanup(
            $sourceFile,
            $outputFile,
            [
                'signature_image' => $sigPath,
                'signer_name'     => (string) ($user['name'] ?? ucfirst($applicantType)),
                'signer_nim'      => (string) ($user['nim_nip'] ?? ($user['identifier'] ?? '')),
                'tracking_code'   => $trackingCode,
                'position'        => $position,
                'target_page'     => $page,
                'markers'         => $markers,
            ],
            'Gagal membubuhkan tanda tangan pada berkas PDF. Proses penandatanganan dibatalkan.'
        );

        if (!$stampResult['ok']) {
            return [
                'ok'          => false,
                'http_status' => 500,
                'message'     => $stampResult['error'],
            ];
        }

        $signatureHash = (string) hash_file('sha256', $outputFile);
        $fileSize = (int) filesize($outputFile);

        $documentData = [
            'submission_code'   => $trackingCode,
            'title'             => $title,
            'document_type_id'  => $documentTypeId,
            'created_by'        => $userId,
            'applicant_type'    => $applicantType,
            'applicant_user_id' => $userId,
            'route_type'        => 'tanda_tangan_mandiri',
            'status'            => 'draft',
            'notes'             => json_encode([
                'page'      => $page,
                'position'  => $position,
                'file_path' => $savedFileRelPath,
            ]),
            'ip_address'        => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ];

        $requestMeta = [
            'file_path'  => $savedFileRelPath,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        ];

        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            if (is_file($outputFile)) {
                @unlink($outputFile);
            }
            return [
                'ok'          => false,
                'http_status' => 500,
                'message'     => 'Koneksi database tidak tersedia.',
            ];
        }

        $startedTx = !$db->inTransaction();
        if ($startedTx) {
            $db->beginTransaction();
        }

        try {
            $docId = DocumentWorkflow::createSubmission(
                $documentData,
                [],
                $userId,
                $savedFileRelPath,
                $fileSize
            );

            DocumentWorkflow::executeSelfSign(
                $docId,
                $userId,
                $pinToPass,
                $signatureHash,
                $requestMeta
            );

            if ($startedTx && $db->inTransaction()) {
                $db->commit();
            }
        } catch (\Throwable $e) {
            if ($startedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            if (is_file($outputFile)) {
                @unlink($outputFile);
            }
            return [
                'ok'          => false,
                'http_status' => ($e instanceof \InvalidArgumentException) ? 422 : 500,
                'message'     => $e->getMessage() ?: 'Gagal menyimpan pengesahan tanda tangan mandiri.',
            ];
        }

        $docModel = new Document();
        $createdDoc = $docModel->find($docId);
        $finalTrackingCode = $createdDoc['submission_code'] ?? $trackingCode;

        return [
            'ok'               => true,
            'document_id'      => $docId,
            'tracking_code'    => $finalTrackingCode,
            'saved_rel_path'   => $savedFileRelPath,
            'final_pdf_url'    => base_url($savedFileRelPath),
        ];
    }
}
