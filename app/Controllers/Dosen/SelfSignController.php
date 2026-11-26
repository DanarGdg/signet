<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Helpers\PdfSigner;
use App\Models\Document;
use App\Services\SelfSignService;

class SelfSignController extends Controller {
    private SelfSignService $service;

    public function __construct() {
        $this->service = new SelfSignService();
    }

    private function getCurrentUser(): ?array {
        return $this->service->getAuthenticatedUser();
    }

    public function isUserConfigured(?array $user): bool {
        return $this->service->isUserConfigured($user);
    }

    public function validatePinFormat(string $pin): bool {
        return $this->service->validatePinFormat($pin);
    }

    public function generateTrackingCode(int $sequenceNumber): string {
        $year = date('Y');
        $seq = str_pad((string) $sequenceNumber, 4, '0', STR_PAD_LEFT);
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

        $documentModel = new Document();
        $allSelfSigned = [];
        try {
            $allSelfSigned = $documentModel->getSelfSigned((int) ($user['id'] ?? 0));
        } catch (\Throwable $e) {
            $allSelfSigned = [];
        }

        foreach ($allSelfSigned as &$item) {
            if (!isset($item['signed_at_label'])) {
                $ts = !empty($item['created_at']) ? strtotime($item['created_at']) : time();
                $item['signed_at_label'] = date('j M Y', $ts);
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
        if ($isFreshStep1 || $request->input('new') === '1' || $request->input('reset') === '1') {
            Session::remove('dosen_self_sign_draft');
        }

        $docDraft = Session::get('dosen_self_sign_draft');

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
            } catch (\Throwable $e) {
            }
        }

        if (empty($docDraft)) {
            $docDraft = [
                'file_name'       => '',
                'file_size'       => '',
                'file_url'        => '',
                'page'            => 1,
                'position'        => 'bottom_left',
                'has_marker'      => false,
                'has_ttd'         => false,
                'has_qr'          => false,
                'markers'         => [],
                'missing_markers' => ['{{ttd_saya}}', '{{qr_verifikasi}}'],
                'uploaded'        => false,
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
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));

        $user = $this->getCurrentUser();
        if (!$user) {
            if ($isAjax) {
                $this->json(['status' => 'error', 'valid' => false, 'message' => 'Sesi tidak valid. Silakan masuk kembali.'], 401);
                return;
            }
            Flash::set('danger', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
            $this->redirect('/login');
            return;
        }

        $result = $this->service->processUploadedPdf($user, $_FILES['document_file'] ?? null, 'signed_dosen_', 'Dosen');
        if (!$result['ok']) {
            if ($isAjax) {
                $payload = [
                    'status'  => 'error',
                    'valid'   => false,
                    'message' => $result['message'],
                ];
                if (isset($result['missing'])) {
                    $payload['missing'] = $result['missing'];
                    $payload['scan'] = $result['scan'];
                    $payload['draft'] = $result['draft'];
                }
                $this->json($payload, (int) $result['http_status']);
                return;
            }
            $response->redirect('/dosen/tanda-tangan-sendiri/create?step=1&error=' . ($result['error_code'] ?? 'upload_failed'));
            return;
        }

        Session::set('dosen_self_sign_draft', $result['draft']);

        if ($isAjax) {
            $this->json([
                'status'         => 'success',
                'valid'          => true,
                'message'        => 'Dokumen valid. Penanda {{ttd_saya}} dan {{qr_verifikasi}} berhasil ditemukan.',
                'draft'          => $result['draft'],
                'scan'           => $result['scan'],
                'signed_pdf_url' => $result['signed_pdf_url'],
                'tracking_code'  => $result['tracking_code'],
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
        $pin = trim((string) ($body['pin'] ?? ''));
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->json(['status' => 'error', 'message' => 'Sesi tidak valid. Silakan masuk kembali.'], 401);
            return;
        }

        $pinError = $this->service->verifyUserPin((int) ($user['id'] ?? 0), $user, $pin);
        if ($pinError !== null) {
            $this->json(['status' => 'error', 'message' => $pinError['message']], $pinError['http_status']);
            return;
        }

        $this->json(['status' => 'success', 'message' => 'PIN terverifikasi.']);
    }

    /**
     * API untuk Eksekusi Penandatanganan Dokumen Mandiri Dosen
     */
    public function signDocument(Request $request, Response $response): void {
        $body = $request->getBody();
        $pin = trim((string) ($body['pin'] ?? ''));
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->json(['status' => 'error', 'message' => 'Sesi tidak valid.'], 401);
            return;
        }

        $userId = (int) ($user['id'] ?? 0);
        $pinError = $this->service->verifyUserPin($userId, $user, $pin);
        if ($pinError !== null) {
            $this->json(['status' => 'error', 'message' => $pinError['message']], $pinError['http_status']);
            return;
        }

        $draft = Session::get('dosen_self_sign_draft', []);
        $title = trim((string) ($body['title'] ?? ($draft['file_name'] ?? '')));
        if ($title === '') {
            $title = 'Dokumen_Tanda_Tangan_Mandiri_Dosen.pdf';
        }

        $sourceFile = $this->service->resolveSourcePdfPath($draft['file_url'] ?? null);

        $result = $this->service->stampAndPersist([
            'user'             => $user,
            'user_id'          => $userId,
            'applicant_type'   => 'dosen',
            'pin_for_workflow' => $this->service->resolvePinForWorkflow($userId, $pin),
            'title'            => $title,
            'source_file'      => $sourceFile,
            'page'             => (string) ($body['page'] ?? '1'),
            'position'         => (string) ($body['position'] ?? 'bottom_left'),
            'markers'          => $draft['markers'] ?? null,
            'tracking_code'    => (string) ($draft['tracking_code'] ?? ''),
            'output_prefix'    => 'signed_dosen_',
        ]);

        if (!$result['ok']) {
            $this->json(['status' => 'error', 'message' => $result['message']], (int) ($result['http_status'] ?? 500));
            return;
        }

        $trackingCode = $result['tracking_code'];
        $draft['final_pdf_url'] = $result['final_pdf_url'];
        $draft['signed_pdf_url'] = $result['saved_rel_path'];
        $draft['file_url'] = $result['saved_rel_path'];
        $draft['tracking_code'] = $trackingCode;
        Session::set('dosen_self_sign_draft', $draft);

        \App\Helpers\AuditLog::log('dosen.self_sign.signed', "Dosen menandatangani dokumen mandiri '{$title}' ({$trackingCode})", (int) $result['document_id'], $userId);

        $this->json([
            'status'          => 'success',
            'message'         => 'Dokumen berhasil ditandatangani.',
            'document_id'     => $result['document_id'],
            'tracking_number' => $trackingCode,
            'submission_code' => $trackingCode,
            'download_url'    => $result['final_pdf_url'],
            'signed_at'       => date('d M Y, H.i') . ' WIB',
            'redirect'        => base_url('/dosen/tanda-tangan-sendiri/create?step=3&code=' . urlencode($trackingCode)),
        ]);
    }
}
