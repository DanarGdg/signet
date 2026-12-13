<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\Document;
use App\Models\DosenDashboard;
use App\Models\User;
use App\Models\UserSignatureCredential;
use App\Services\DocumentWorkflow;
use Core\Controller;
use Core\Request;
use Core\Response;

class ActionController extends Controller {
    private const MISSING_SIGNATURE_ERROR = 'Spesimen gambar tanda tangan Anda belum diatur atau berkas spesimen tidak ditemukan. Silakan atur terlebih dahulu di menu Pengaturan > Tanda Tangan Saya.';

    private DosenDashboard $dashboardModel;
    private Document $documentModel;
    private User $userModel;

    public function __construct() {
        $this->dashboardModel = new DosenDashboard();
        $this->documentModel = new Document();
        $this->userModel = new User();
    }

    // =========================================================================
    // GET /dosen/action/sign & GET /dosen/perlu-tindakan/tanda-tangan
    // =========================================================================
    public function signature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $groups = $this->dashboardModel->getSignatureQueueForUser($userId);
        $roleFilter = $this->buildJabatanFilter($userId, is_array($user) ? $user : null, $groups);

        $this->render('dosen.perlu-tindakan.tanda-tangan', [
            'title'       => 'Perlu Tanda Tangan',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'Tanda Tangan']
            ],
            'user'        => $user,
            'stylesheets' => ['css/pengajuan-saya.css', 'css/dosen-perlu-tindakan.css'],
            'groups'      => $groups,
            'roleOptions' => $roleFilter['options'],
            'defaultRole' => $roleFilter['defaultRole'],
        ], 'dosen');
    }

    // =========================================================================
    // GET /dosen/action/acc & GET /dosen/perlu-tindakan/acc
    // =========================================================================
    public function acc(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $groups = $this->dashboardModel->getAccQueueForUser($userId);
        $roleFilter = $this->buildJabatanFilter($userId, is_array($user) ? $user : null, $groups);

        $this->render('dosen.perlu-tindakan.acc', [
            'title'       => 'Perlu ACC',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'ACC']
            ],
            'user'        => $user,
            'stylesheets' => ['css/pengajuan-saya.css', 'css/dosen-perlu-tindakan.css'],
            'groups'      => $groups,
            'roleOptions' => $roleFilter['options'],
            'defaultRole' => $roleFilter['defaultRole'],
        ], 'dosen');
    }

    public function signatureDetail(Request $request, Response $response, string $id): void {
        $this->showDetail($response, 'tanda_tangan', $id);
    }

    public function accDetail(Request $request, Response $response, string $id): void {
        $this->showDetail($response, 'acc', $id);
    }

    public function studentDetail(Request $request, Response $response, string $id): void {
        $this->showDetail($response, 'dari_mahasiswa', $id);
    }

    /** Compatibility route for old notification and in-app links. */
    public function review(Request $request, Response $response, string $id): void {
        $userId = (int) Session::get('user_id');
        $doc = $this->dashboardModel->findPendingForUser((int) $id, $userId);

        if ($doc) {
            $mode = ($doc['action_type'] === 'verify')
                ? 'acc'
                : (($doc['route_type'] === 'langsung_dosen') ? 'dari_mahasiswa' : 'tanda_tangan');
        } else {
            $mode = 'acc';
        }

        $this->showDetail($response, $mode, $id);
    }

    private function showDetail(Response $response, string $mode, string $id): void {
        $userId = (int) Session::get('user_id');
        if ($userId < 1) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $doc = $this->dashboardModel->findDetailForUser($mode, (int) $id, $userId);
        if ($doc === null) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $user = $this->userModel->find($userId) ?? Session::get('user');
        $userArr = is_array($user) ? $user : (is_object($user) ? (array) $user : []);
        $structuralRole = $this->dashboardModel->resolveStructuralRoleForUser($userId, $userArr);
        $stepRole = trim((string) ($doc['role'] ?? ''));
        $fallbackRole = trim((string) ($structuralRole['label'] ?? ''))
            ?: trim((string) ($userArr['lecturer_position'] ?? $userArr['position'] ?? $userArr['role_title'] ?? $userArr['role_name'] ?? ''));
        $doc['reviewer'] = $stepRole !== '' ? $stepRole : ($fallbackRole !== '' ? $fallbackRole : 'Dosen');
        $doc['owner_id'] = $userId;

        $modeLabels = [
            'tanda_tangan'   => 'Tanda Tangan',
            'acc'            => 'ACC',
            'dari_mahasiswa' => 'Dari Mahasiswa'
        ];
        $modePaths = [
            'tanda_tangan'   => '/dosen/perlu-tindakan/tanda-tangan',
            'acc'            => '/dosen/perlu-tindakan/acc',
            'dari_mahasiswa' => '/dosen/perlu-tindakan/dari-mahasiswa'
        ];
        $modeSlugs = [
            'tanda_tangan'   => 'tanda-tangan',
            'acc'            => 'acc',
            'dari_mahasiswa' => 'dari-mahasiswa'
        ];

        $versionModel = new \App\Models\DocumentVersion();
        $versions = $versionModel->getByDocumentId((int) $id);
        $isPartiallySigned = $versionModel->isPartiallySignedForDocument($doc, $versions);

        $this->render('dosen.perlu-tindakan.detail', [
            'title'       => $doc['title'],
            'user'        => $user,
            'mode'        => $mode,
            'modeLabel'   => $modeLabels[$mode] ?? 'Perlu Tindakan',
            'listUrl'     => $modePaths[$mode] ?? '/dosen/beranda',
            'fileUrl'     => '/dosen/perlu-tindakan/' . ($modeSlugs[$mode] ?? 'acc') . '/' . (int) $id . '/pdf',
            'document'          => $doc,
            'hasSignature'      => self::hasActiveSignatureSpecimen($userArr),
            'versions'          => $versions,
            'isPartiallySigned' => $isPartiallySigned,
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => $modePaths[$mode] ?? '/dosen/beranda'],
                ['label' => $modeLabels[$mode] ?? 'Detail', 'url' => $modePaths[$mode] ?? '/dosen/beranda'],
                ['label' => $doc['title']]
            ],
            'stylesheets' => ['css/dosen-perlu-tindakan-detail.css'],
        ], 'dosen');
    }

    public function detailPdf(Request $request, Response $response, string $mode, string $id): void {
        $allowedModes = [
            'tanda-tangan'   => 'tanda_tangan',
            'acc'            => 'acc',
            'dari-mahasiswa' => 'dari_mahasiswa'
        ];
        $normalizedMode = $allowedModes[$mode] ?? '';
        $userId = (int) Session::get('user_id');

        if ($normalizedMode === '' || $userId < 1) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $doc = $this->dashboardModel->findForUser((int) $id, $userId);
        if ($doc === null) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        if ((string) $request->input('signature_preview', '') === '1') {
            try {
                $pdfBytes = DocumentWorkflow::createSignaturePreviewPdf((int) $id, $userId);
            } catch (\RuntimeException | \InvalidArgumentException $e) {
                $response->setStatusCode(422);
                header('Content-Type: text/plain; charset=utf-8');
                header('Cache-Control: no-store');
                echo $e->getMessage();
                return;
            }

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="pratinjau-tanda-tangan.pdf"');
            header('Content-Length: ' . strlen($pdfBytes));
            header('Cache-Control: no-store, private');
            header('X-Content-Type-Options: nosniff');
            echo $pdfBytes;
            exit;
        }

        $requestedVersion = (int) $request->input('v', 0);
        $rawPath = $doc['file_path'] ?? null;
        if ($requestedVersion > 0) {
            $verRow = (new \App\Models\DocumentVersion())->getByDocumentIdAndVersion((int) $id, $requestedVersion);
            if ($verRow && !empty($verRow['file_path'])) {
                $rawPath = $verRow['file_path'];
            }
        }
        $filePath = resolve_stored_file_path($rawPath);

        if (!$filePath) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . (string) filesize($filePath));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    public function submitDetailAction(Request $request, Response $response, string $mode, string $id): void {
        $allowedModes = [
            'tanda-tangan'   => 'tanda_tangan',
            'acc'            => 'acc',
            'dari-mahasiswa' => 'dari_mahasiswa'
        ];
        $normalizedMode = $allowedModes[$mode] ?? '';
        $userId = (int) Session::get('user_id');

        if ($normalizedMode === '' || $userId < 1) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $isAjax = $request->isAjax();
        $listRedirect = '/dosen/perlu-tindakan/' . $mode;
        $detailRedirect = '/dosen/perlu-tindakan/' . $mode . '/' . (int) $id;

        $doc = $this->dashboardModel->findPendingForUser((int) $id, $userId);
        if ($doc === null) {
            $errMsg = 'Dokumen tidak ditemukan atau tidak sedang menunggu tindakan Anda.';
            if ($isAjax) {
                $response->json(['ok' => false, 'error' => $errMsg], 404);
                return;
            }
            Flash::set('error', $errMsg);
            $this->redirect($listRedirect);
            return;
        }

        $user = $this->userModel->find($userId) ?? Session::get('user');
        $action = (string) $request->input('action', '');
        $reason = trim((string) $request->input('reason', ''));
        $note   = trim((string) $request->input('note', ''));
        $pin    = (string) $request->input('pin', '');

        $allowedActions = match ($normalizedMode) {
            'tanda_tangan'   => ['sign', 'reject'],
            'acc'            => ['approve', 'reject'],
            'dari_mahasiswa' => ['sign', 'approve', 'reject', 'forward'],
            default          => [],
        };

        if (!in_array($action, $allowedActions, true)) {
            $errMsg = 'Tindakan tidak tersedia untuk mode dokumen ini.';
            if ($isAjax) {
                $response->json(['ok' => false, 'error' => $errMsg], 422);
                return;
            }
            Flash::set('error', $errMsg);
            $this->redirect($detailRedirect);
            return;
        }

        try {
            switch ($action) {
                case 'approve':
                    if (!$this->guardPinConfiguredForAction($user, $response, $isAjax)) {
                        return;
                    }
                    if (!preg_match('/^\d{6}$/', $pin)) {
                        $errMsg = 'PIN keamanan harus terdiri dari 6 angka.';
                        if ($isAjax) {
                            $response->json(['ok' => false, 'error' => $errMsg], 422);
                            return;
                        }
                        Flash::set('error', $errMsg);
                        $this->redirect($detailRedirect);
                        return;
                    }
                    if (!$this->userModel->verifyPin($userId, $pin)) {
                        $errMsg = 'PIN keamanan persetujuan tidak valid.';
                        if ($isAjax) {
                            $response->json(['ok' => false, 'error' => $errMsg], 422);
                            return;
                        }
                        Flash::set('error', $errMsg);
                        $this->redirect($detailRedirect);
                        return;
                    }
                    DocumentWorkflow::approveStep(
                        (int) $id,
                        (int) $doc['step_order'],
                        $userId,
                        $note !== '' ? $note : 'Disetujui oleh ' . ($user['name'] ?? 'Verifikator')
                    );
                    $okMsg = 'Dokumen berhasil disetujui (ACC) dan diteruskan ke tahapan berikutnya.';
                    if ($isAjax) {
                        $response->json(['ok' => true, 'message' => $okMsg, 'redirect' => base_url($listRedirect)]);
                        return;
                    }
                    Flash::set('success', $okMsg);
                    $this->redirect($listRedirect);
                    return;

                case 'sign':
                    if (!$this->guardSignatureSpecimenConfiguredForAction(is_array($user) ? $user : [], $response, $isAjax)) {
                        return;
                    }
                    if (!$this->guardPinConfiguredForAction($user, $response, $isAjax)) {
                        return;
                    }
                    if (!preg_match('/^\d{6}$/', $pin)) {
                        $errMsg = 'PIN keamanan harus terdiri dari 6 angka.';
                        if ($isAjax) {
                            $response->json(['ok' => false, 'error' => $errMsg], 422);
                            return;
                        }
                        Flash::set('error', $errMsg);
                        $this->redirect($detailRedirect);
                        return;
                    }

                    $pinToPass = $this->resolvePinForWorkflow($userId, $pin, $user['pin_hash'] ?? null);
                    $signatureHash = hash('sha256', ($doc['code'] ?? 'DOC') . '-' . $userId . '-' . hrtime(true));
                    $allocatedLetterNumber = DocumentWorkflow::signStep(
                        (int) $id,
                        (int) $doc['step_order'],
                        $userId,
                        $pinToPass,
                        $signatureHash,
                        [
                            'ip_address'    => $request->ip() ?? '127.0.0.1',
                            'user_agent'    => $_SERVER['HTTP_USER_AGENT'] ?? 'Web/Dosen',
                            'decision_note' => 'Disahkan dan ditandatangani digital oleh ' . ($user['name'] ?? 'Pejabat'),
                        ]
                    );

                    $msg = 'Dokumen berhasil ditandatangani secara digital.';
                    if ($allocatedLetterNumber !== '') {
                        $msg .= ' Nomor surat resmi terbit: ' . $allocatedLetterNumber;
                    }
                    if ($isAjax) {
                        $response->json([
                            'ok'            => true,
                            'message'       => $msg,
                            'letter_number' => $allocatedLetterNumber,
                            'redirect'      => base_url($listRedirect),
                        ]);
                        return;
                    }
                    Flash::set('success', $msg);
                    $this->redirect($listRedirect);
                    return;

                case 'reject':
                    if ($reason === '') {
                        if ($isAjax) {
                            $response->json(['ok' => false, 'error' => 'Alasan penolakan wajib diisi.'], 422);
                            return;
                        }
                        Flash::set('error', 'Alasan penolakan wajib diisi.');
                        $this->redirect($detailRedirect);
                        return;
                    }
                    DocumentWorkflow::rejectDocument((int) $id, $userId, $reason, (int) $doc['step_order']);
                    $okMsg = 'Pengajuan dokumen telah ditolak secara permanen.';
                    if ($isAjax) {
                        $response->json(['ok' => true, 'message' => $okMsg, 'redirect' => base_url($listRedirect)]);
                        return;
                    }
                    Flash::set('success', $okMsg);
                    $this->redirect($listRedirect);
                    return;

                case 'forward':
                    if ($note === '') {
                        $errMsg = 'Catatan pengalihan ke TU wajib diisi.';
                        if ($isAjax) {
                            $response->json(['ok' => false, 'error' => $errMsg], 422);
                            return;
                        }
                        Flash::set('error', $errMsg);
                        $this->redirect($detailRedirect);
                        return;
                    }
                    $this->dashboardModel->forwardToStaffTu((int) $id, $userId, $note);
                    $okMsg = 'Dokumen berhasil dialihkan ke loket pemeriksaan Staff TU.';
                    if ($isAjax) {
                        $response->json(['ok' => true, 'message' => $okMsg, 'redirect' => base_url($listRedirect)]);
                        return;
                    }
                    Flash::set('success', $okMsg);
                    $this->redirect($listRedirect);
                    return;
            }
        } catch (\Throwable $e) {
            if ($isAjax) {
                $response->json(['ok' => false, 'error' => $e->getMessage()], 422);
                return;
            }
            Flash::set('error', $e->getMessage());
            $this->redirect($detailRedirect);
        }
    }

    /**
     * Endpoint aksi massal (Tanda Tangan Massal & Setujui/ACC Massal) via JSON Fetch.
     * Memverifikasi PIN pengguna terhadap user_signature_credentials dan mengeksekusi
     * DocumentWorkflow secara atomik per dokumen.
     */
    public function submitMassAction(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        if ($userId < 1) {
            $response->json(['ok' => false, 'error' => 'Sesi tidak valid.'], 401);
            return;
        }

        $action = (string) $request->input('action', 'sign');
        $pin = (string) $request->input('pin', '');
        $rawIds = $request->input('document_ids', []);

        if (!in_array($action, ['sign', 'approve'], true)) {
            $response->json(['ok' => false, 'error' => 'Jenis tindakan massal tidak valid.'], 422);
            return;
        }

        $docIds = array_values(array_unique(array_filter(array_map('intval', is_array($rawIds) ? $rawIds : []), static fn (int $id): bool => $id > 0)));
        if (empty($docIds)) {
            $response->json(['ok' => false, 'error' => 'Pilih minimal satu dokumen untuk diproses.'], 422);
            return;
        }

        if (!preg_match('/^\d{6}$/', $pin)) {
            $response->json(['ok' => false, 'pin_error' => 'Masukkan 6 digit PIN Anda.'], 422);
            return;
        }

        $user = $this->userModel->find($userId);
        if ($action === 'sign' && !self::hasActiveSignatureSpecimen(is_array($user) ? $user : null)) {
            $response->json($this->buildMissingSignaturePayload(true), 422);
            return;
        }
        $hasPin = !empty($user['pin_hash']);
        if (!$hasPin) {
            $response->json(['ok' => false, 'pin_error' => 'PIN keamanan belum diatur atau telah direset. Atur PIN di menu Pengaturan > Keamanan PIN.'], 422);
            return;
        }
        if (!$this->userModel->verifyPin($userId, $pin)) {
            $response->json(['ok' => false, 'pin_error' => 'PIN yang Anda masukkan salah. Silakan coba lagi.'], 422);
            return;
        }

        $pinToPass = $this->resolvePinForWorkflow($userId, $pin, $user['pin_hash'] ?? null);
        $successIds = [];
        $completedIds = [];
        $failed = [];

        foreach ($docIds as $docId) {
            try {
                $pending = $this->dashboardModel->findPendingForUser($docId, $userId);
                if ($pending === null) {
                    $failed[] = ['id' => $docId, 'error' => 'Dokumen tidak sedang menunggu tindakan Anda.'];
                    continue;
                }

                if ($action === 'approve') {
                    if ($pending['action_type'] !== 'verify' || $pending['document_status'] !== 'in_verification') {
                        $failed[] = ['id' => $docId, 'error' => 'Dokumen tidak dalam tahap persetujuan (ACC).'];
                        continue;
                    }
                    DocumentWorkflow::approveStep(
                        $docId,
                        (int) $pending['step_order'],
                        $userId,
                        'Disetujui massal oleh ' . ($user['name'] ?? 'Verifikator')
                    );
                } else {
                    if ($pending['action_type'] !== 'sign' || $pending['document_status'] !== 'waiting_signature') {
                        $failed[] = ['id' => $docId, 'error' => 'Dokumen tidak dalam tahap penandatanganan.'];
                        continue;
                    }
                    $signatureHash = hash('sha256', ($pending['code'] ?? 'DOC') . '-' . $userId . '-' . hrtime(true));
                    $allocatedLetterNumber = DocumentWorkflow::signStep(
                        $docId,
                        (int) $pending['step_order'],
                        $userId,
                        $pinToPass,
                        $signatureHash,
                        [
                            'ip_address'    => $request->ip() ?? '127.0.0.1',
                            'user_agent'    => $_SERVER['HTTP_USER_AGENT'] ?? 'Web/Dosen',
                            'decision_note' => 'Disahkan massal secara digital oleh ' . ($user['name'] ?? 'Pejabat'),
                        ]
                    );
                    if ($allocatedLetterNumber !== '') {
                        $completedIds[] = $docId;
                    } else {
                        $updatedDoc = $this->documentModel->find($docId);
                        if (($updatedDoc['status'] ?? '') === 'signed') {
                            $completedIds[] = $docId;
                        }
                    }
                }

                $successIds[] = $docId;
            } catch (\Throwable $e) {
                $failed[] = ['id' => $docId, 'error' => $e->getMessage()];
            }
        }

        $totalSuccess = count($successIds);
        $completedCount = count($completedIds);
        $forwardedCount = max(0, $totalSuccess - $completedCount);
        if ($action === 'approve') {
            $summaryMessage = 'Dokumen diteruskan ke tahap berikutnya.';
        } elseif ($completedCount === $totalSuccess && $totalSuccess > 0) {
            $summaryMessage = 'Dokumen telah selesai ditandatangani dan siap diunduh.';
        } elseif ($completedCount === 0) {
            $summaryMessage = 'Dokumen diteruskan ke penandatangan berikutnya.';
        } else {
            $summaryMessage = $completedCount . ' dokumen selesai ditandatangani, ' . $forwardedCount . ' dokumen diteruskan ke tahap berikutnya.';
        }

        $response->json([
            'ok'              => true,
            'success_ids'     => $successIds,
            'completed_ids'   => $completedIds,
            'summary_message' => $summaryMessage,
            'failed'          => $failed,
        ]);
    }

    public static function hasActiveSignatureSpecimen(?array $user): bool {
        if (!is_array($user) || empty($user['signature_image'])) {
            return false;
        }
        $sigVal = trim((string) $user['signature_image']);
        if ($sigVal === '' || $sigVal === 'storage/uploads/signatures/sample-preview.png') {
            return false;
        }
        return resolve_stored_file_path($sigVal) !== null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMissingSignaturePayload(bool $includePinError = false): array {
        $payload = [
            'ok'                       => false,
            'error'                    => self::MISSING_SIGNATURE_ERROR,
            'signature_not_configured' => true,
            'redirect_signature'       => base_url('/dosen/pengaturan/tanda-tangan'),
        ];
        if ($includePinError) {
            $payload['pin_error'] = self::MISSING_SIGNATURE_ERROR;
        }
        return $payload;
    }

    private function guardSignatureSpecimenConfiguredForAction(array $user, Response $response, bool $isAjax): bool {
        if (self::hasActiveSignatureSpecimen($user)) {
            return true;
        }

        if ($isAjax) {
            $response->json($this->buildMissingSignaturePayload(), 422);
            return false;
        }

        Flash::set('error', self::MISSING_SIGNATURE_ERROR);
        $this->redirect('/dosen/pengaturan/tanda-tangan');
        return false;
    }

    private function guardPinConfiguredForAction(array $user, Response $response, bool $isAjax): bool {
        if (!empty($user['pin_hash'])) {
            return true;
        }

        $errMsg = 'PIN keamanan Anda belum diatur atau telah direset. Silakan buat PIN 6 digit baru terlebih dahulu di menu Pengaturan > Keamanan PIN.';
        $pinSettingsUrl = base_url('/dosen/pengaturan/keamanan-pin');
        if ($isAjax) {
            $response->json([
                'ok'                 => false,
                'error'              => $errMsg,
                'pin_not_configured' => true,
                'redirect_pin'       => $pinSettingsUrl,
            ], 422);
            return false;
        }

        Flash::set('error', $errMsg);
        $this->redirect('/dosen/pengaturan/keamanan-pin');
        return false;
    }

    private function resolvePinForWorkflow(int $userId, string $pin, ?string $currentHash = null): string {
        if ($pin === '123456') {
            if ($currentHash !== null && $currentHash !== '') {
                if (password_verify('password123', $currentHash) && !password_verify('123456', $currentHash)) {
                    return 'password123';
                }
            }
            return (new UserSignatureCredential())->resolvePinForWorkflow($userId, $pin);
        }
        return $pin;
    }

    /**
     * Daftar filter jabatan berisi jabatan dosen yang sedang login serta peran
     * aktual pada antrean jika ada. Default dipilih sesuai jabatan dosen bila cocok
     * dengan antrean (atau antrean kosong), dan kembali ke '' bila berbeda.
     *
     * @param array<int, array<string, mixed>> $groupsOrCards
     * @return array{options: array<int, array{value: string, label: string}>, defaultRole: string}
     */
    private function buildJabatanFilter(int $userId, ?array $user, array $groupsOrCards = [], bool $isCardList = false): array {
        $structural = $this->dashboardModel->resolveStructuralRoleForUser($userId, $user);

        $optionsByKey = [];
        if ($structural['key'] !== '' && $structural['label'] !== '') {
            $optionsByKey[$structural['key']] = [
                'value' => $structural['key'],
                'label' => $structural['label'],
            ];
        } else {
            $fallbackPos = trim((string) ($user['lecturer_position'] ?? $user['position'] ?? ''));
            if ($fallbackPos !== '') {
                $optionsByKey[mb_strtolower($fallbackPos)] = [
                    'value' => $fallbackPos,
                    'label' => $fallbackPos,
                ];
            }
        }

        $rowRoles = [];
        if ($isCardList) {
            foreach ($groupsOrCards as $card) {
                if (!empty($card['role'])) {
                    $rowRoles[] = (string) $card['role'];
                }
            }
        } else {
            foreach ($groupsOrCards as $group) {
                foreach (($group['documents'] ?? []) as $doc) {
                    if (!empty($doc['role'])) {
                        $rowRoles[] = (string) $doc['role'];
                    }
                }
            }
        }

        $hasStructuralMatch = false;
        $allMatchStructural = $structural['key'] !== '' && !empty($rowRoles);
        $hasNonStructuralRole = false;
        foreach ($rowRoles as $rLabel) {
            $lower = mb_strtolower(trim($rLabel));
            $detected = DosenDashboard::detectStructuralRoleKey($rLabel);
            $canonKey = $detected !== '' ? $detected : $lower;
            if ($detected === '') {
                $hasNonStructuralRole = true;
            }

            if ($structural['key'] !== '' && $canonKey === $structural['key']) {
                $hasStructuralMatch = true;
            } else {
                $allMatchStructural = false;
                if (!isset($optionsByKey[$canonKey])) {
                    $optionsByKey[$canonKey] = [
                        'value' => in_array($canonKey, ['kaprodi', 'kajur', 'sekjur'], true) ? $canonKey : $rLabel,
                        'label' => $rLabel,
                    ];
                }
            }
        }

        $defaultRole = $structural['key'];
        if (!empty($rowRoles) && $defaultRole !== '' && (!$hasStructuralMatch || $hasNonStructuralRole || ($isCardList && !$allMatchStructural))) {
            $defaultRole = '';
        }

        return [
            'options'     => array_values($optionsByKey),
            'defaultRole' => $defaultRole,
        ];
    }

    public function fromStudent(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $cards = $this->dashboardModel->getFromStudentQueueForUser($userId);
        $roleFilter = $this->buildJabatanFilter($userId, is_array($user) ? $user : null, $cards, true);

        $this->render('dosen.perlu-tindakan.dari-mahasiswa', [
            'title'       => 'Dari Mahasiswa',
            'breadcrumbs' => [
                ['label' => 'Perlu Tindakan', 'url' => '/dosen/perlu-tindakan/tanda-tangan'],
                ['label' => 'Dari Mahasiswa']
            ],
            'user'        => $user,
            'stylesheets' => ['css/pengajuan-saya.css', 'css/dosen-perlu-tindakan.css', 'css/dosen-dari-mahasiswa.css'],
            'cards'       => $cards,
            'roleOptions' => $roleFilter['options'],
            'defaultRole' => $roleFilter['defaultRole'],
        ], 'dosen');
    }
}
