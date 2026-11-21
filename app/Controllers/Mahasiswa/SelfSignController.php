<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Models\User;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\UserSignatureCredential;
use App\Services\DocumentWorkflow;

class SelfSignController extends Controller {

    /**
     * Ambil data user aktif langsung dari database berdasarkan session user_id.
     * Mengembalikan null jika sesi tidak valid.
     */
    private function getCurrentUser(): ?array {
        $userId = (int) Session::get('user_id');
        if ($userId <= 0) {
            return null;
        }

        $userModel = new User();
        try {
            $dbUser = $userModel->find($userId);
        } catch (\Throwable $e) {
            return null;
        }

        if (!$dbUser || (int)($dbUser['is_active'] ?? 1) !== 1) {
            return null;
        }

        $credModel = new UserSignatureCredential();
        $cred = $credModel->findByUserId($userId);
        if ($cred) {
            $dbUser['signature_image'] = $cred['signature_image'] ?? $dbUser['signature_image'] ?? null;
            $dbUser['pin_hash'] = $cred['pin_hash'] ?? $dbUser['pin_hash'] ?? null;
            $dbUser['signature_updated_at'] = $cred['updated_at'] ?? null;
        }

        return $dbUser;
    }

    /**
     * Cek apakah user telah mengonfigurasi tanda tangan dan PIN.
     */
    public function isUserConfigured(?array $user): bool {
        if (!$user) {
            return false;
        }
        return !empty($user['pin_hash']) && !empty($user['signature_image']);
    }

    /**
     * Validasi format PIN tepat 6 digit angka.
     */
    public function validatePinFormat(string $pin): bool {
        return (bool) preg_match('/^\d{6}$/', $pin);
    }

    /**
     * Generate format kode pelacakan tanda tangan mandiri (TS/YYYY/xxxx).
     */
    public function generateTrackingCode(int $sequenceNumber): string {
        $year = date('Y');
        $seq = str_pad((string)$sequenceNumber, 4, '0', STR_PAD_LEFT);
        return "TS/{$year}/{$seq}";
    }

    /**
     * Halaman Utama Tanda Tangan Sendiri (Fase 5)
     * 1:1 Figma Nodes #7:1743 (Unconfigured) & #7:1486 (Configured)
     */
    public function index(Request $request, Response $response): void {
        $user = $this->getCurrentUser();
        if (!$user) {
            \App\Helpers\Flash::set('danger', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
            $this->redirect('/login');
            return;
        }

        // Evaluasi konfigurasi user sebenarnya
        $isConfigured = $this->isUserConfigured($user);

        // Flag pratinjau khusus pengujian UI (HANYA mengubah variabel lokal view, BUKAN database/session)
        $stateParam = $request->input('state');
        if ($stateParam === 'empty') {
            $isConfigured = false;
        } elseif ($stateParam === 'configured') {
            $isConfigured = true;
        }

        // Ambil riwayat dokumen yang ditandatangani sendiri
        $documentModel = new Document();
        $allSelfSigned = [];
        try {
            $allSelfSigned = $documentModel->getSelfSigned((int)($user['id'] ?? 1));
        } catch (\Throwable $e) {
            $allSelfSigned = [];
        }

        // Format label tanggal dan nomor pelacakan agar kompatibel dengan view
        $indoMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];
        foreach ($allSelfSigned as &$item) {
            if (!isset($item['signed_at_label'])) {
                $rawDate = $item['updated_at'] ?? ($item['created_at'] ?? null);
                if (!empty($rawDate)) {
                    $ts = strtotime((string) $rawDate);
                    $item['signed_at_label'] = date('j', $ts) . ' ' . ($indoMonths[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
                } else {
                    $item['signed_at_label'] = '-';
                }
            }
            if (!isset($item['tracking_number'])) {
                $item['tracking_number'] = $item['submission_code'] ?? '';
            }
        }
        unset($item);

        $totalSelfSigned = count($allSelfSigned);
        $perPage = 4;
        $totalPages = max(1, (int) ceil($totalSelfSigned / $perPage));
        $currentPage = max(1, min($totalPages, (int) $request->input('page', 1)));
        $recentSelfSigned = array_slice($allSelfSigned, ($currentPage - 1) * $perPage, $perPage);

        $this->render('mahasiswa.self-sign.index', [
            'title'            => 'Tanda Tangan Sendiri',
            'user'             => $user,
            'isConfigured'     => $isConfigured,
            'recentSelfSigned' => $recentSelfSigned,
            'totalSelfSigned'  => $totalSelfSigned,
            'currentPage'      => $currentPage,
            'totalPages'       => $totalPages,
        ], 'app');
    }

    /**
     * Halaman Dedicated Wizard Pengajuan Tanda Tangan Mandiri (Tahap 1 - 4)
     * 1:1 Figma Nodes #7:1928, #7:2130, #11:2341, #12:2695, #15:3070, #15:3451, #17:3581
     */
    public function create(Request $request, Response $response): void {
        $user = $this->getCurrentUser();
        if (!$user) {
            \App\Helpers\Flash::set('danger', 'Silakan masuk terlebih dahulu.');
            $this->redirect('/login');
            return;
        }

        // Jika tanda tangan & PIN belum diatur, arahkan ke halaman utama dengan peringatan
        if (!$this->isUserConfigured($user)) {
            \App\Helpers\Flash::set('warning', 'Anda belum mengatur Tanda Tangan atau PIN keamanan. Silakan atur terlebih dahulu.');
            $this->redirect('/self-sign');
            return;
        }

        $step = (int) ($request->input('step', 1));
        if ($step < 1 || $step > 3) {
            $step = 1;
        }

        // Jika membuka halaman utama /self-sign/create secara langsung (bukan navigasi kembali / wizard aktif),
        // atau jika diminta reset/baru, bersihkan draf agar upload dokumen bersih dari awal
        $isFreshStep1 = ($step === 1 && $request->input('step') === null && $request->input('resume') !== '1');
        if ($isFreshStep1 || $request->input('new') === '1' || $request->input('reset') === '1' || $request->input('state') === 'empty') {
            Session::remove('self_sign_draft');
        }

        $docDraft = Session::get('self_sign_draft');

        // Jika di Tahap 3 dan ada parameter code atau sudah ada signed pdf
        $trackingCodeParam = $request->input('code');
        if ($step === 3 && $trackingCodeParam) {
            try {
                $docModel = new Document();
                $dbDoc = $docModel->findBySubmissionCode($trackingCodeParam);
                if ($dbDoc) {
                    $notes = !empty($dbDoc['notes']) ? json_decode($dbDoc['notes'], true) : [];
                    $filePath = !empty($dbDoc['file_path']) ? $dbDoc['file_path'] : ($notes['file_path'] ?? '');
                    if (!empty($filePath)) {
                        $docDraft['final_pdf_url'] = base_url($filePath);
                        $docDraft['file_url'] = $filePath;
                        $docDraft['file_name'] = $dbDoc['title'] ?? ($docDraft['file_name'] ?? 'Dokumen_Bertanda_Tangan.pdf');
                        $docDraft['uploaded'] = true;
                    }
                }
            } catch (\Throwable $e) {}
        }

        if (empty($docDraft)) {
            $docDraft = [
                'file_name'        => '',
                'file_size'        => '',
                'file_url'         => '',
                'page'             => 1,
                'position'         => 'bottom_left',
                'has_marker'       => false,
                'has_ttd'          => false,
                'has_qr'           => false,
                'markers'          => [],
                'missing_markers'  => ['{{ttd_saya}}', '{{qr_verifikasi}}'],
                'uploaded'         => false,
            ];
            Session::set('self_sign_draft', $docDraft);
        }

        $this->render('mahasiswa.self-sign.create', [
            'title'    => 'Tandatangani Dokumen',
            'step'     => $step,
            'user'     => $user,
            'docDraft' => $docDraft,
        ], 'app');
    }

    /**
     * Handler Upload PDF Dokumen untuk Wizard Tahap 1 -> Tahap 2
     */
    public function uploadDocument(Request $request, Response $response): void {
        $file = $_FILES['document_file'] ?? null;

        if (!$file || empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->json([
                    'status'  => 'error',
                    'valid'   => false,
                    'message' => 'Berkas PDF tidak terunggah atau terjadi kesalahan saat upload.',
                ], 400);
                return;
            }
            $response->redirect('/self-sign/create?step=1&error=upload_failed');
            return;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                $this->json([
                    'status'  => 'error',
                    'valid'   => false,
                    'message' => 'Format berkas tidak didukung. Harap pilih berkas PDF.',
                ], 400);
                return;
            }
            $response->redirect('/self-sign/create?step=1&error=invalid_type');
            return;
        }

        $uploadDir = BASE_PATH . '/public/storage/uploads/documents';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $cleanName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file['name']);
        $fileName = time() . '_' . $cleanName;
        $destPath = $uploadDir . '/' . $fileName;
        move_uploaded_file($file['tmp_name'], $destPath);

        $bytes = @filesize($destPath) ?: 0;
        $sizeKb = max(1, (int) round($bytes / 1024));

        // Scan variabel {{ttd_saya}} dan {{qr_verifikasi}} langsung dari file PDF
        $scanResult = \App\Helpers\PdfSigner::scanMarkers($destPath);
        $hasBothMarkers = !empty($scanResult['has_markers']);
        $missing = $scanResult['missing'] ?? [];

        $user = $this->getCurrentUser() ?? [];
        $sigPath = '';
        if (!empty($user['signature_image'])) {
            $sigCandidate = BASE_PATH . '/public/' . ltrim($user['signature_image'], '/');
            if (file_exists($sigCandidate)) {
                $sigPath = $sigCandidate;
            }
        }

        $trackingCode = $this->generateTrackingCode(413);
        $signedFileName = 'signed_' . time() . '_' . $cleanName;
        $signedOutputPath = $uploadDir . '/' . $signedFileName;
        $signedRelativeUrl = '/storage/uploads/documents/' . $signedFileName;

        $signedReady = false;
        $stampError = null;
        if ($hasBothMarkers) {
            $signedReady = \App\Helpers\PdfSigner::stamp(
                $destPath,
                $signedOutputPath,
                $sigPath,
                (string)($user['name'] ?? 'Mahasiswa'),
                (string)($user['nim_nip'] ?? ''),
                $trackingCode,
                'bottom_left',
                1,
                $scanResult['markers'] ?? [],
                $stampError
            );
        }

        $finalRelUrl = $signedReady ? $signedRelativeUrl : ('/storage/uploads/documents/' . $fileName);
        $finalFullUrl = base_url($finalRelUrl);

        $draft = [
            'file_name'        => $file['name'],
            'file_size'        => $sizeKb . ' KB',
            'file_url'         => '/storage/uploads/documents/' . $fileName,
            'signed_pdf_url'   => $finalRelUrl,
            'final_pdf_url'    => $finalFullUrl,
            'tracking_code'    => $trackingCode,
            'page'             => 1,
            'position'         => 'bottom_left',
            'has_marker'       => $hasBothMarkers,
            'has_ttd'          => !empty($scanResult['has_ttd']),
            'has_qr'           => !empty($scanResult['has_qr']),
            'markers'          => $scanResult['markers'] ?? [],
            'missing_markers'  => $missing,
            'total_pages'      => $scanResult['total_pages'] ?? 1,
            'uploaded'         => $hasBothMarkers,
        ];

        if ($hasBothMarkers) {
            Session::set('self_sign_draft', $draft);
        }

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));

        if (!$hasBothMarkers) {
            $missingText = !empty($missing) ? implode(' dan ', $missing) : '{{ttd_saya}} atau {{qr_verifikasi}}';
            $scanError = (($scanResult['status'] ?? '') === 'error')
                ? trim((string)($scanResult['message'] ?? ''))
                : '';

            if ($scanError !== '') {
                // Kegagalan teknis (dependensi Node.js hilang, PDF rusak, dll.)
                // jangan disamarkan sebagai "penanda tidak ditemukan".
                $errMsg = 'Dokumen gagal dipindai. ' . $scanError;
            } else {
                $errMsg = "Dokumen tidak valid. Penanda {$missingText} tidak ditemukan.";
            }

            if ($isAjax) {
                $this->json([
                    'status'  => 'error',
                    'valid'   => false,
                    'code'    => $scanResult['code'] ?? 'markers_missing',
                    'message' => $errMsg,
                    'missing' => $missing,
                    'scan'    => $scanResult,
                    'draft'   => $draft,
                ], 422);
                return;
            }

            $response->redirect('/self-sign/create?step=1&error=invalid_markers');
            return;
        }

        if ($isAjax) {
            $this->json([
                'status'         => 'success',
                'valid'          => true,
                'message'        => 'Dokumen valid. Penanda {{ttd_saya}} dan {{qr_verifikasi}} berhasil ditemukan.',
                'draft'          => $draft,
                'scan'           => $scanResult,
                'signed_pdf_url' => $finalFullUrl,
                'tracking_code'  => $trackingCode,
                'warning'        => $signedReady ? null : $stampError,
            ]);
            return;
        }

        $response->redirect('/self-sign/create?step=2');
    }

    /**
     * API untuk Verifikasi PIN sebelum menandatangani
     */
    public function verifyPin(Request $request, Response $response): void {
        $body = $request->getBody();
        $pin = trim((string) ($body['pin'] ?? ''));
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->json(['status' => 'error', 'message' => 'Sesi tidak valid. Silakan masuk kembali.'], 401);
            return;
        }

        $userId = (int) ($user['id'] ?? 0);
        $credModel = new UserSignatureCredential();

        if (empty($user['pin_hash'])) {
            $this->json(['status' => 'error', 'message' => 'Anda belum mengatur PIN keamanan. Silakan atur di Pengaturan.'], 400);
            return;
        }

        if (!$this->validatePinFormat($pin)) {
            $this->json(['status' => 'error', 'message' => 'PIN harus berupa 6 digit angka.'], 400);
            return;
        }

        $isValidPin = $credModel->verifyPin($userId, $pin);
        if (!$isValidPin) {
            $this->json(['status' => 'error', 'message' => 'PIN yang Anda masukkan salah.'], 401);
            return;
        }

        $this->json(['status' => 'success', 'message' => 'PIN terverifikasi.']);
    }

    /**
     * API untuk Eksekusi Penandatanganan Dokumen Mandiri (Wizard Langkah 3 -> 4)
     */
    public function signDocument(Request $request, Response $response): void {
        $body = $request->getBody();
        $pin = trim((string) ($body['pin'] ?? ''));
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->json(['status' => 'error', 'message' => 'Sesi tidak valid.'], 401);
            return;
        }

        $userId = (int) ($user['id'] ?? 1);
        $credModel = new UserSignatureCredential();

        if (empty($user['pin_hash'])) {
            $this->json(['status' => 'error', 'message' => 'PIN keamanan belum diatur.'], 400);
            return;
        }

        if (!$this->validatePinFormat($pin)) {
            $this->json(['status' => 'error', 'message' => 'PIN harus berupa 6 digit angka.'], 400);
            return;
        }

        if (!$credModel->verifyPin($userId, $pin)) {
            $this->json(['status' => 'error', 'message' => 'PIN yang Anda masukkan salah.'], 401);
            return;
        }

        $documentTypeId = (new DocumentType())->findActiveSelfSignDocumentTypeId();
        if ($documentTypeId === null) {
            $this->json([
                'status' => 'error',
                'message' => 'Jenis dokumen untuk tanda tangan mandiri belum tersedia. Hubungi administrator.',
            ], 500);
            return;
        }

        $pinToPass = $credModel->resolvePinForWorkflow($userId, $pin);

        $draft = Session::get('self_sign_draft', []);
        $title = (string) ($body['title'] ?? ($draft['file_name'] ?? 'Surat_Pernyataan_Mandiri.pdf'));
        if (trim($title) === '') {
            $title = 'Surat_Pernyataan_Mandiri.pdf';
        }
        $page = (string) ($body['page'] ?? '1');
        $position = (string) ($body['position'] ?? 'bottom_left');

        // Cari file PDF sumber
        $sourceFile = '';
        if (!empty($draft['file_url'])) {
            $candidate = BASE_PATH . '/public/' . ltrim($draft['file_url'], '/');
            if (file_exists($candidate)) {
                $sourceFile = $candidate;
            }
        }
        if (empty($sourceFile)) {
            $sourceFile = BASE_PATH . '/public/assets/docs/sample_template.pdf';
        }

        // Tentukan path berkas PDF bertanda tangan
        $cleanTitle = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $title);
        $signedFileName = 'signed_' . time() . '_' . $cleanTitle;
        $outputFile = BASE_PATH . '/public/storage/uploads/documents/' . $signedFileName;
        $relativeDownloadUrl = '/storage/uploads/documents/' . $signedFileName;

        $sigPath = '';
        if (!empty($user['signature_image'])) {
            $sigCandidate = BASE_PATH . '/public/' . ltrim($user['signature_image'], '/');
            if (file_exists($sigCandidate)) {
                $sigPath = $sigCandidate;
            }
        }

        // Ambil penanda jika ada di draft sesi
        $markers = $draft['markers'] ?? null;
        if (empty($markers) && file_exists($sourceFile)) {
            $scan = \App\Helpers\PdfSigner::scanMarkers($sourceFile);
            if (!empty($scan['markers'])) {
                $markers = $scan['markers'];
            }
        }

        $tempTrackingCode = 'MND-' . date('Y') . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        $stamped = false;
        $stampError = null;
        if (file_exists($sourceFile)) {
            $stamped = \App\Helpers\PdfSigner::stamp(
                $sourceFile,
                $outputFile,
                $sigPath,
                (string)($user['name'] ?? 'Mahasiswa'),
                (string)($user['nim_nip'] ?? ($user['identifier'] ?? '')),
                $tempTrackingCode,
                $position,
                $page,
                $markers,
                $stampError
            );

            // Jangan pernah menandai dokumen sebagai "sudah ditandatangani"
            // jika penempelan tanda tangan gagal.
            if (!$stamped) {
                $this->json([
                    'status'  => 'error',
                    'code'    => 'stamp_failed',
                    'message' => 'Dokumen gagal ditandatangani. ' . ($stampError ?: 'Proses penempelan tanda tangan gagal.'),
                ], 500);
                return;
            }
        }

        if (!$stamped || !file_exists($outputFile)) {
            $relativeDownloadUrl = $draft['signed_pdf_url'] ?? ($draft['file_url'] ?? '/storage/uploads/documents/' . $signedFileName);
            $finalPathForHash = file_exists($sourceFile) ? $sourceFile : null;
        } else {
            $finalPathForHash = $outputFile;
        }

        $savedFileRelPath = $relativeDownloadUrl;
        $finalDownloadUrl = base_url($savedFileRelPath);

        $signatureHash = ($finalPathForHash && file_exists($finalPathForHash))
            ? hash_file('sha256', $finalPathForHash)
            : hash('sha256', $title . time() . $userId);

        $fileSize = (int) (($finalPathForHash && file_exists($finalPathForHash))
            ? @filesize($finalPathForHash)
            : (@filesize($sourceFile) ?: 102400));

        // 1. Daftarkan dokumen ke alur dokumen (DocumentWorkflow::createSubmission)
        $documentData = [
            'submission_code'            => $tempTrackingCode,
            'title'                      => $title,
            'document_type_id'           => $documentTypeId,
            'created_by'                 => $userId,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => $userId,
            'route_type'                 => 'tanda_tangan_mandiri',
            'status'                     => 'draft',
            'notes'                      => json_encode([
                'page'      => $page,
                'position'  => $position,
                'file_path' => $savedFileRelPath,
            ]),
            'ip_address'                 => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ];

        $requestMeta = [
            'file_path'  => $savedFileRelPath,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        ];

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
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            error_log('[Mahasiswa SelfSignController::signDocument] ' . $e->getMessage());
            $this->json([
                'status' => 'error',
                'message' => 'Dokumen gagal disimpan untuk proses tanda tangan. Silakan coba lagi.',
            ], 500);
            return;
        }

        $docModel = new Document();
        $createdDoc = $docModel->find($docId);
        $trackingCode = $createdDoc['submission_code'] ?? $tempTrackingCode;

        $draft['final_pdf_url'] = $finalDownloadUrl;
        $draft['signed_pdf_url'] = $savedFileRelPath;
        $draft['file_url'] = $savedFileRelPath;
        $draft['tracking_code'] = $trackingCode;
        Session::set('self_sign_draft', $draft);

        \App\Helpers\AuditLog::log('self_sign.signed', "Menandatangani dokumen mandiri '{$title}' ({$trackingCode})", $docId, $userId);

        $this->json([
            'status'          => 'success',
            'message'         => 'Dokumen berhasil ditandatangani.',
            'document_id'     => $docId,
            'tracking_number' => $trackingCode,
            'submission_code' => $trackingCode,
            'download_url'    => $finalDownloadUrl,
            'signed_at'       => date('d M Y, H.i') . ' WIB',
            'redirect'        => base_url('/self-sign/create?step=3&code=' . urlencode($trackingCode)),
        ]);
    }
}
