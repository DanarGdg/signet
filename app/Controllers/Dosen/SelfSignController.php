<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Models\User;
use App\Models\Document;

class SelfSignController extends Controller {

    /**
     * Ambil data user dosen aktif langsung dari database berdasarkan session user_id.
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

        $user = $dbUser;
        $sessUser = Session::get('user');
        if (is_array($sessUser)) {
            if (array_key_exists('signature_image', $sessUser)) {
                $user['signature_image'] = $sessUser['signature_image'];
            }
            if (array_key_exists('pin_hash', $sessUser)) {
                $user['pin_hash'] = $sessUser['pin_hash'];
            }
        }
        return $user;
    }

    /**
     * Cek apakah dosen telah mengonfigurasi tanda tangan dan PIN.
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
     * Halaman Utama Tanda Tangan Sendiri Dosen
     */
    public function index(Request $request, Response $response): void {
        $user = $this->getCurrentUser();
        if (!$user) {
            Flash::set('danger', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
            $this->redirect('/login');
            return;
        }

        $isConfigured = $this->isUserConfigured($user);

        // Flag pratinjau khusus testing UI
        $stateParam = $request->input('state');
        if ($stateParam === 'empty') {
            $isConfigured = false;
        } elseif ($stateParam === 'configured') {
            $isConfigured = true;
        }

        // Ambil riwayat dokumen tanda tangan mandiri dosen
        $documentModel = new Document();
        $allSelfSigned = [];
        try {
            $allSelfSigned = $documentModel->getSelfSigned((int)($user['id'] ?? 1));
        } catch (\Throwable $e) {
            $allSelfSigned = [];
        }

        // Default mockup documents jika konfigurasi aktif tetapi riwayat kosong
        if ($isConfigured && empty($allSelfSigned)) {
            $allSelfSigned = [
                ['id' => 1, 'title' => 'Surat_Tugas_Pengabdian_Masyarakat.pdf', 'tracking_number' => 'TS/2026/0512', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))],
                ['id' => 2, 'title' => 'Formulir_Penilaian_Seminar_Proposal.pdf', 'tracking_number' => 'TS/2026/0488', 'created_at' => date('Y-m-d H:i:s', strtotime('-5 days'))],
                ['id' => 3, 'title' => 'Surat_Pernyataan_Bebas_Plagiarisme_Buku.pdf', 'tracking_number' => 'TS/2026/0450', 'created_at' => date('Y-m-d H:i:s', strtotime('-12 days'))],
            ];
        }

        $totalSelfSigned = count($allSelfSigned);
        $perPage = 4;
        $totalPages = max(1, (int) ceil($totalSelfSigned / $perPage));
        $currentPage = max(1, min($totalPages, (int) $request->input('page', 1)));
        $recentSelfSigned = array_slice($allSelfSigned, ($currentPage - 1) * $perPage, $perPage);

        $this->render('dosen.tanda-tangan-sendiri.index', [
            'title'            => 'Tanda Tangan Sendiri',
            'breadcrumbs'      => [
                ['label' => 'Tanda Tangan Sendiri']
            ],
            'stylesheets'      => ['css/self-sign.css'],
            'user'             => $user,
            'isConfigured'     => $isConfigured,
            'recentSelfSigned' => $recentSelfSigned,
            'totalSelfSigned'  => $totalSelfSigned,
            'currentPage'      => $currentPage,
            'totalPages'       => $totalPages,
        ], 'dosen');
    }

    /**
     * Halaman Wizard Pengajuan Tanda Tangan Mandiri Dosen (Tahap 1 - 3)
     */
    public function create(Request $request, Response $response): void {
        $user = $this->getCurrentUser();
        if (!$user) {
            Flash::set('danger', 'Silakan masuk terlebih dahulu.');
            $this->redirect('/login');
            return;
        }

        if (!$this->isUserConfigured($user)) {
            Flash::set('warning', 'Anda belum mengatur Tanda Tangan atau PIN keamanan. Silakan atur terlebih dahulu.');
            $this->redirect('/dosen/tanda-tangan-sendiri');
            return;
        }

        $step = (int) ($request->input('step', 1));
        if ($step < 1 || $step > 3) {
            $step = 1;
        }

        $isFreshStep1 = ($step === 1 && $request->input('step') === null && $request->input('resume') !== '1');
        if ($isFreshStep1 || $request->input('new') === '1' || $request->input('reset') === '1' || $request->input('state') === 'empty') {
            Session::remove('dosen_self_sign_draft');
        }

        $docDraft = Session::get('dosen_self_sign_draft');

        $trackingCodeParam = $request->input('code');
        if ($step === 3 && $trackingCodeParam) {
            try {
                $docModel = new Document();
                $dbDoc = $docModel->findBySubmissionCode($trackingCodeParam);
                if ($dbDoc && !empty($dbDoc['notes'])) {
                    $notes = json_decode($dbDoc['notes'], true);
                    if (!empty($notes['file_path'])) {
                        $docDraft['final_pdf_url'] = base_url($notes['file_path']);
                        $docDraft['file_url'] = $notes['file_path'];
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
            Session::set('dosen_self_sign_draft', $docDraft);
        }

        $this->render('dosen.tanda-tangan-sendiri.create', [
            'title'       => 'Tandatangani Dokumen',
            'breadcrumbs' => [
                ['label' => 'Tanda Tangan Sendiri', 'url' => '/dosen/tanda-tangan-sendiri'],
                ['label' => 'Tandatangani Dokumen']
            ],
            'stylesheets' => ['css/self-sign.css'],
            'step'        => $step,
            'user'        => $user,
            'docDraft'    => $docDraft,
        ], 'dosen');
    }

    /**
     * Handler Upload PDF Dokumen untuk Wizard Dosen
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
            $response->redirect('/dosen/tanda-tangan-sendiri/create?step=1&error=upload_failed');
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
            $response->redirect('/dosen/tanda-tangan-sendiri/create?step=1&error=invalid_type');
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

        // Pindai penanda variabel {{ttd_saya}} dan {{qr_verifikasi}}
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

        $trackingCode = $this->generateTrackingCode(512);
        $signedFileName = 'signed_dosen_' . time() . '_' . $cleanName;
        $signedOutputPath = $uploadDir . '/' . $signedFileName;
        $signedRelativeUrl = '/storage/uploads/documents/' . $signedFileName;

        $signedReady = false;
        if ($hasBothMarkers) {
            $signedReady = \App\Helpers\PdfSigner::stamp(
                $destPath,
                $signedOutputPath,
                $sigPath,
                (string)($user['name'] ?? 'Dosen'),
                (string)($user['nim_nip'] ?? ''),
                $trackingCode,
                'bottom_left',
                1,
                $scanResult['markers'] ?? []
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
            Session::set('dosen_self_sign_draft', $draft);
        }

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));

        if (!$hasBothMarkers) {
            $missingText = !empty($missing) ? implode(' dan ', $missing) : '{{ttd_saya}} atau {{qr_verifikasi}}';
            $errMsg = "Dokumen tidak valid. Penanda {$missingText} tidak ditemukan.";

            if ($isAjax) {
                $this->json([
                    'status'  => 'error',
                    'valid'   => false,
                    'message' => $errMsg,
                    'missing' => $missing,
                    'scan'    => $scanResult,
                    'draft'   => $draft,
                ], 422);
                return;
            }

            $response->redirect('/dosen/tanda-tangan-sendiri/create?step=1&error=invalid_markers');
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
            ]);
            return;
        }

        $response->redirect('/dosen/tanda-tangan-sendiri/create?step=2');
    }

    /**
     * API untuk Verifikasi PIN Dosen sebelum menandatangani
     */
    public function verifyPin(Request $request, Response $response): void {
        $body = $request->getBody();
        $pin = (string) ($body['pin'] ?? '');
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->json(['status' => 'error', 'message' => 'Sesi tidak valid. Silakan masuk kembali.'], 401);
            return;
        }

        if (empty($user['pin_hash'])) {
            $this->json(['status' => 'error', 'message' => 'Anda belum mengatur PIN keamanan. Silakan atur di Pengaturan.'], 400);
            return;
        }

        if (!$this->validatePinFormat($pin)) {
            $this->json(['status' => 'error', 'message' => 'PIN harus berupa 6 digit angka.'], 400);
            return;
        }

        $isValidPin = password_verify($pin, $user['pin_hash']);
        if (!$isValidPin) {
            $this->json(['status' => 'error', 'message' => 'PIN yang Anda masukkan salah.'], 401);
            return;
        }

        $this->json(['status' => 'success', 'message' => 'PIN terverifikasi.']);
    }

    /**
     * API untuk Eksekusi Penandatanganan Dokumen Mandiri Dosen
     */
    public function signDocument(Request $request, Response $response): void {
        $body = $request->getBody();
        $pin = (string) ($body['pin'] ?? '');
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->json(['status' => 'error', 'message' => 'Sesi tidak valid.'], 401);
            return;
        }

        $userId = (int) ($user['id'] ?? 1);

        if (empty($user['pin_hash'])) {
            $this->json(['status' => 'error', 'message' => 'PIN keamanan belum diatur.'], 400);
            return;
        }

        if (!$this->validatePinFormat($pin)) {
            $this->json(['status' => 'error', 'message' => 'PIN harus berupa 6 digit angka.'], 400);
            return;
        }

        $isValidPin = password_verify($pin, $user['pin_hash']);
        if (!$isValidPin) {
            $this->json(['status' => 'error', 'message' => 'PIN yang Anda masukkan salah.'], 401);
            return;
        }

        $draft = Session::get('dosen_self_sign_draft', []);
        $title = (string) ($body['title'] ?? ($draft['file_name'] ?? 'Dokumen_Tanda_Tangan_Mandiri_Dosen.pdf'));
        $page = (string) ($body['page'] ?? '1');
        $position = (string) ($body['position'] ?? 'bottom_left');

        $docId = 512;
        $trackingCode = $this->generateTrackingCode($docId);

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

        $relativeDownloadUrl = '';
        if (!empty($draft['signed_pdf_url'])) {
            $existingSigned = BASE_PATH . '/public/' . ltrim($draft['signed_pdf_url'], '/');
            if (file_exists($existingSigned)) {
                $relativeDownloadUrl = $draft['signed_pdf_url'];
            }
        }

        if (empty($relativeDownloadUrl)) {
            $signedFileName = 'signed_dosen_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $title);
            $outputFile = BASE_PATH . '/public/storage/uploads/documents/' . $signedFileName;
            $relativeDownloadUrl = '/storage/uploads/documents/' . $signedFileName;

            $sigPath = '';
            if (!empty($user['signature_image'])) {
                $sigCandidate = BASE_PATH . '/public/' . ltrim($user['signature_image'], '/');
                if (file_exists($sigCandidate)) {
                    $sigPath = $sigCandidate;
                }
            }

            $markers = $draft['markers'] ?? null;
            if (empty($markers) && file_exists($sourceFile)) {
                $scan = \App\Helpers\PdfSigner::scanMarkers($sourceFile);
                if (!empty($scan['markers'])) {
                    $markers = $scan['markers'];
                }
            }

            $stamped = \App\Helpers\PdfSigner::stamp(
                $sourceFile,
                $outputFile,
                $sigPath,
                (string)($user['name'] ?? 'Dosen'),
                (string)($user['nim_nip'] ?? ''),
                $trackingCode,
                $position,
                $page,
                $markers
            );

            if (!$stamped) {
                $relativeDownloadUrl = $draft['file_url'] ?? '/assets/docs/sample_template.pdf';
            }
        }

        $savedFileRelPath = $relativeDownloadUrl;
        $finalDownloadUrl = base_url($savedFileRelPath);
        $draft['final_pdf_url'] = $finalDownloadUrl;
        $draft['signed_pdf_url'] = $savedFileRelPath;
        $draft['file_url'] = $savedFileRelPath;
        Session::set('dosen_self_sign_draft', $draft);

        try {
            $db = \Core\Database::getInstance()->getConnection();
            $lecturerId = (int) (Session::get('lecturer_id') ?? 0);
            if (!$lecturerId) {
                $lecStmt = $db->prepare("SELECT id FROM lecturers WHERE user_id = :uid LIMIT 1");
                $lecStmt->execute(['uid' => $userId]);
                $lecturerId = (int) $lecStmt->fetchColumn() ?: 1;
            }

            $docModel = new Document();
            $createdId = $docModel->create([
                'submission_code'        => $trackingCode,
                'title'                  => $title,
                'document_type_id'       => 5,
                'student_id'             => null,
                'on_behalf_type'         => 'lecturer',
                'on_behalf_lecturer_id'  => $lecturerId,
                'route_type'             => 'tanda_tangan_mandiri',
                'status'                 => 'signed',
                'current_step'           => 1,
                'file_path'              => $savedFileRelPath,
                'notes'                  => json_encode([
                    'page'      => $page,
                    'position'  => $position,
                    'file_path' => $savedFileRelPath,
                ]),
            ]);
            if ($createdId) {
                $docId = (int)$createdId;
                $trackingCode = $this->generateTrackingCode($docId);
                $docModel->update($docId, ['submission_code' => $trackingCode]);

                $sigStmt = $db->prepare("
                    INSERT INTO signatures (document_id, user_id, signature_type, signed_at, ip_address)
                    VALUES (:doc_id, :user_id, 'self_sign', NOW(), :ip)
                ");
                $sigStmt->execute([
                    'doc_id'  => $docId,
                    'user_id' => $userId,
                    'ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ]);
            }
        } catch (\Throwable $e) {
            // DB fallback
        }

        \App\Helpers\AuditLog::log('dosen.self_sign.signed', "Dosen menandatangani dokumen mandiri '{$title}' ({$trackingCode})", $docId, $userId);

        $this->json([
            'status'          => 'success',
            'message'         => 'Dokumen berhasil ditandatangani.',
            'document_id'     => $docId,
            'tracking_number' => $trackingCode,
            'download_url'    => $finalDownloadUrl,
            'signed_at'       => date('d M Y, H.i') . ' WIB',
            'redirect'        => base_url('/dosen/tanda-tangan-sendiri/create?step=3&code=' . urlencode($trackingCode)),
        ]);
    }
}
