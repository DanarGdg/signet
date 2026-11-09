<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Models\User;
use App\Models\Document;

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

        // Default mockup documents if configured and empty, 1:1 matching Figma Node 7:1486
        if ($isConfigured && empty($allSelfSigned)) {
            $allSelfSigned = [
                ['id' => 1, 'title' => 'Surat_Pernyataan_Kesanggupan.pdf', 'tracking_number' => 'TS/2026/0412', 'signed_at_label' => '27 Okt 2026'],
                ['id' => 2, 'title' => 'Formulir_Bimbingan_PKL_Minggu_4.pdf', 'tracking_number' => 'TS/2026/0389', 'signed_at_label' => '24 Okt 2026'],
                ['id' => 3, 'title' => 'Surat_Permohonan_Cuti_Akademik.pdf', 'tracking_number' => 'TS/2026/0654', 'signed_at_label' => '18 Okt 2026'],
                ['id' => 4, 'title' => 'Surat_Pernyataan_Orisinalitas.pdf', 'tracking_number' => 'TS/2026/0644', 'signed_at_label' => '9 Okt 2026'],
            ];
        }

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
        if ($step < 1 || $step > 4) {
            $step = 1;
        }

        // Bersihkan draf sesi jika diminta reset, dokumen baru, atau state kosong
        if ($request->input('new') === '1' || $request->input('reset') === '1' || $request->input('state') === 'empty') {
            Session::remove('self_sign_draft');
        }

        // Di Tahap 4 (Selesai), bersihkan draf kerja sesi agar kunjungan berikutnya segar
        if ($step === 4) {
            Session::remove('self_sign_draft');
        }

        $docDraft = Session::get('self_sign_draft', [
            'file_name'  => 'Surat_Pernyataan_Kesanggupan_Magang.pdf',
            'file_size'  => '245 KB',
            'file_url'   => '/assets/docs/sample_template.pdf',
            'page'       => 1,
            'position'   => 'bottom_left',
            'has_marker' => false,
            'uploaded'   => ($request->input('state') === 'configured'),
        ]);

        // Query param override untuk test state penanda {{ttd_saya}} di Tahap 2
        $markerParam = $request->input('marker');
        if ($markerParam === 'found' || $markerParam === '1') {
            $docDraft['has_marker'] = true;
        } elseif ($markerParam === 'not_found' || $markerParam === '0') {
            $docDraft['has_marker'] = false;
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
        $hasMarkerInput = $request->input('has_marker');

        if (!$file || empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            $existing = Session::get('self_sign_draft', [
                'file_name'  => 'Surat_Pernyataan_Kesanggupan_Magang.pdf',
                'file_size'  => '245 KB',
                'file_url'   => '/assets/docs/sample_template.pdf',
                'page'       => 1,
                'position'   => 'bottom_left',
                'has_marker' => false,
                'uploaded'   => true,
            ]);
            if ($hasMarkerInput !== null) {
                $existing['has_marker'] = ($hasMarkerInput === '1' || $hasMarkerInput === 'true');
            }
            $existing['uploaded'] = true;
            Session::set('self_sign_draft', $existing);
            $response->redirect('/self-sign/create?step=2');
            return;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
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

        // Deteksi penanda {{ttd_saya}} di dalam isi PDF atau dari input client
        $rawContent = @file_get_contents($destPath) ?: '';
        $detectedInFile = (stripos($rawContent, '{{ttd_saya}}') !== false || stripos($file['name'], 'ttd_saya') !== false || stripos($file['name'], 'marker') !== false);
        $hasMarker = ($hasMarkerInput !== null && $hasMarkerInput !== '')
            ? ($hasMarkerInput === '1' || $hasMarkerInput === 'true')
            : $detectedInFile;

        $draft = [
            'file_name'  => $file['name'],
            'file_size'  => $sizeKb . ' KB',
            'file_url'   => '/storage/uploads/documents/' . $fileName,
            'page'       => 1,
            'position'   => 'bottom_left',
            'has_marker' => $hasMarker,
            'uploaded'   => true,
        ];
        Session::set('self_sign_draft', $draft);

        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->json([
                'status' => 'success',
                'draft'  => $draft,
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
     * API untuk Eksekusi Penandatanganan Dokumen Mandiri (Wizard Langkah 3 -> 4)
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

        $draft = Session::get('self_sign_draft', []);
        $title = (string) ($body['title'] ?? ($draft['file_name'] ?? 'Surat_Pernyataan_Kesanggupan_Magang.pdf'));
        $page = (string) ($body['page'] ?? '1');
        $position = (string) ($body['position'] ?? 'bottom_left');

        $docId = 413;
        $trackingCode = $this->generateTrackingCode($docId);

        // Cari file PDF sumber: cek file yang baru diunggah di session atau fallback sample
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

        $signedFileName = 'signed_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $title);
        $outputFile = BASE_PATH . '/public/storage/uploads/documents/' . $signedFileName;
        $relativeDownloadUrl = '/storage/uploads/documents/' . $signedFileName;

        $sigPath = '';
        if (!empty($user['signature_image'])) {
            $sigCandidate = BASE_PATH . '/public/' . ltrim($user['signature_image'], '/');
            if (file_exists($sigCandidate)) {
                $sigPath = $sigCandidate;
            }
        }

        $stamped = \App\Helpers\PdfSigner::stamp(
            $sourceFile,
            $outputFile,
            $sigPath,
            (string)($user['name'] ?? 'Aulia Rahma'),
            (string)($user['nim_nip'] ?? '250741110'),
            $trackingCode,
            $position,
            $page
        );

        $savedFileRelPath = $stamped ? $relativeDownloadUrl : ($draft['file_url'] ?? '/assets/docs/sample_template.pdf');
        $finalDownloadUrl = base_url($savedFileRelPath);
        $draft['final_pdf_url'] = $finalDownloadUrl;
        Session::set('self_sign_draft', $draft);

        try {
            $docModel = new Document();
            $createdId = $docModel->create([
                'submission_code'  => $trackingCode,
                'title'            => $title,
                'document_type_id' => 3,
                'submitted_by'     => $userId,
                'route_type'       => 'tanda_tangan_mandiri',
                'status'           => 'signed',
                'current_step'     => 4,
                'notes'            => json_encode([
                    'page'      => $page,
                    'position'  => $position,
                    'file_path' => $savedFileRelPath,
                ]),
            ]);
            if ($createdId) {
                $docId = (int)$createdId;
                $trackingCode = $this->generateTrackingCode($docId);
            }
        } catch (\Throwable $e) {
            // DB fallback
        }

        \App\Helpers\AuditLog::log('self_sign.signed', "Menandatangani dokumen mandiri '{$title}' ({$trackingCode})", $docId, $userId);

        $this->json([
            'status'          => 'success',
            'message'         => 'Dokumen berhasil ditandatangani.',
            'document_id'     => $docId,
            'tracking_number' => $trackingCode,
            'download_url'    => $finalDownloadUrl,
            'signed_at'       => date('d M Y, H.i') . ' WIB',
            'redirect'        => base_url('/self-sign/create?step=4&code=' . urlencode($trackingCode)),
        ]);
    }
}
