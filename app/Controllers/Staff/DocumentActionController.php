<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\FileUpload;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Models\Document;
use App\Services\DocumentWorkflow;

/**
 * Controller untuk Penanganan Aksi Teruskan Dokumen, Tolak/Revisi Dokumen, dan Ubah Alur Verifikasi.
 * Sesuai Desain Figma Frame #233:2174, #236:2, dan #237:454.
 */
class DocumentActionController extends Controller {
    private Document $documentModel;

    public function __construct() {
        $this->documentModel = new Document();
    }

    /**
     * Menolak mutasi dokumen yang berada di luar cakupan unit Staff TU.
     * Rute controller ini khusus staff_tu; peran lain tidak dibatasi di sini.
     */
    private function scopeDenied(int $documentId): bool {
        if ((string) Session::get('role') !== 'staff_tu') {
            return false;
        }

        return !$this->documentModel->staffCanAccessDocument($documentId, (int) Session::get('user_id'), enforceQueueScope: true);
    }

    /**
     * Memuat dokumen dan menegakkan isolasi cakupan antrean Staff TU (404 jika tidak ada, 403 jika lintas lingkup).
     */
    private function findAuthorizedDocumentOrFail(Request $request, Response $response, int $docId): ?array {
        $doc = $this->documentModel->find($docId);
        if (!$doc) {
            $this->respond($request, $response, false, 'Dokumen tidak ditemukan.', 404);
            return null;
        }

        if ($this->scopeDenied($docId)) {
            $msg = 'Akses ditolak. Dokumen berada di luar lingkup antrean unit Anda.';
            if ($request->isAjax()) {
                $this->respond($request, $response, false, $msg, 403);
            } else {
                $response->setStatusCode(403);
                $this->render('errors.403', [], 'none');
            }
            return null;
        }

        return $doc;
    }

    /**
     * Teruskan dokumen ke tahap verifikator / penandatangan berikutnya
     */
    public function forward(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->findAuthorizedDocumentOrFail($request, $response, $docId);
        if ($doc === null) {
            return;
        }

        if (!$this->ensureStaffCanMutateDocument($request, $response, $doc)) {
            return;
        }

        $userId = (int) Session::get('user_id');
        $note = trim((string) ($request->input('forward_note') ?? $request->input('decision_note') ?? ''));

        $requiredCriteria = ['template_format', 'applicant_data', 'system_markers'];
        $rawCriteria = $request->input('eligibility_criteria', []);
        if (is_string($rawCriteria)) {
            $decodedCriteria = json_decode($rawCriteria, true);
            $rawCriteria = is_array($decodedCriteria) ? $decodedCriteria : [];
        }
        $confirmedCriteria = [];
        if (is_array($rawCriteria)) {
            foreach ($rawCriteria as $item) {
                $key = trim((string) $item);
                if (in_array($key, $requiredCriteria, true) && !in_array($key, $confirmedCriteria, true)) {
                    $confirmedCriteria[] = $key;
                }
            }
        }
        if (count($confirmedCriteria) !== count($requiredCriteria)) {
            $this->respond(
                $request,
                $response,
                false,
                'Harap centang seluruh Kriteria Kelayakan Berkas Awal (3/3) sebelum meneruskan dokumen.',
                422,
                [],
                'danger',
                '/staff/queue/detail/' . $docId
            );
            return;
        }

        $rawSteps = $request->input('steps');
        $hasInjectedSteps = false;
        if (is_string($rawSteps)) {
            $trimmedSteps = trim($rawSteps);
            if ($trimmedSteps !== '' && $trimmedSteps !== '[]') {
                $hasInjectedSteps = true;
            }
        } elseif (is_array($rawSteps) && !empty($rawSteps)) {
            $hasInjectedSteps = true;
        }
        if ($hasInjectedSteps) {
            $this->respond(
                $request,
                $response,
                false,
                'Perubahan alur tidak dapat dikirim melalui aksi Teruskan. Simpan perubahan melalui Ubah Alur terlebih dahulu.',
                422,
                [],
                'danger',
                '/staff/queue/detail/' . $docId
            );
            return;
        }

        try {
            DocumentWorkflow::forwardByStaff(
                $docId,
                $userId,
                null,
                $note !== '' ? $note : null,
                $confirmedCriteria
            );

            $updatedDoc = $this->documentModel->find($docId);
            $msg = "Dokumen #{$doc['submission_code']} berhasil diteruskan.";

            $this->respond($request, $response, true, $msg, 200, [
                'document_id'  => $docId,
                'new_status'   => $updatedDoc['status'] ?? 'in_verification',
                'current_step' => (int) ($updatedDoc['current_step'] ?? 1),
            ], 'success');
        } catch (\Throwable $e) {
            $this->respond($request, $response, false, 'Gagal meneruskan dokumen: ' . $e->getMessage(), 422, [], 'danger', '/staff/queue/detail/' . $docId);
        }
    }

    /**
     * Tolak dokumen secara permanen dengan alasan penolakan (ADR-0020)
     */
    public function reject(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->findAuthorizedDocumentOrFail($request, $response, $docId);
        if ($doc === null) {
            return;
        }

        if (!$this->ensureStaffCanMutateDocument($request, $response, $doc)) {
            return;
        }

        $reason = trim((string) $request->input('rejection_reason', ''));
        $rejectType = trim((string) $request->input('reject_type', 'rejected'));

        if ($rejectType !== '' && $rejectType !== 'rejected') {
            $this->respond(
                $request,
                $response,
                false,
                'Opsi Minta Revisi sudah tidak tersedia. Setiap penolakan dokumen bersifat permanen.',
                422,
                [],
                'danger',
                '/staff/queue/detail/' . $docId
            );
            return;
        }

        if ($reason === '') {
            $this->respond($request, $response, false, 'Alasan penolakan wajib diisi.', 422, [], 'danger', '/staff/queue/detail/' . $docId);
            return;
        }

        $userId = (int) Session::get('user_id');

        try {
            $activeStep = ($doc['status'] ?? '') === 'checking_staff'
                ? 0
                : (int) ($doc['current_step'] ?? 1);
            DocumentWorkflow::rejectDocument($docId, $userId, $reason, $activeStep);
            $msg = "Dokumen #{$doc['submission_code']} telah ditolak secara permanen.";

            $this->respond($request, $response, true, $msg, 200, [
                'document_id' => $docId,
                'new_status'  => 'rejected',
                'reason'      => $reason,
            ], 'warning');
        } catch (\Throwable $e) {
            $this->respond($request, $response, false, 'Gagal memproses penolakan dokumen: ' . $e->getMessage(), 422, [], 'danger', '/staff/queue/detail/' . $docId);
        }
    }

    /**
     * Ubah rantai alur verifikator atau penandatangan dokumen
     */
    public function changeRoute(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->findAuthorizedDocumentOrFail($request, $response, $docId);
        if ($doc === null) {
            return;
        }

        if (!$this->ensureStaffCanMutateDocument($request, $response, $doc, allowInProgressRouteChange: true)) {
            return;
        }

        $reason = trim((string) $request->input('route_change_reason', ''));
        $rawSteps = $request->input('steps', []);
        if (is_string($rawSteps)) {
            $decoded = json_decode($rawSteps, true);
            if (is_array($decoded)) {
                $rawSteps = $decoded;
            }
        }

        // Fallback jika dikirim via format form input lawas (step_action)
        if (empty($rawSteps)) {
            $stepActions = $request->input('step_action', []);
            if (is_array($stepActions) && !empty($stepActions)) {
                $existing = $this->documentModel->getVerificationSteps($docId);
                $rawSteps = [];
                foreach ($existing as $exStep) {
                    $stId = (int) $exStep['id'];
                    $act = $stepActions[$stId] ?? ($exStep['action_type'] ?? 'verify');
                    $rawSteps[] = [
                        'id'               => $stId,
                        'step_order'       => (int) $exStep['step_order'],
                        'role_type'        => (string) ($exStep['role_type'] ?? ''),
                        'role_label'       => (string) $exStep['role_label'],
                        'verifier_id'      => !empty($exStep['verifier_id']) ? (int) $exStep['verifier_id'] : null,
                        'action_type'      => in_array($act, ['verify', 'sign'], true) ? $act : 'verify',
                        'signature_marker' => $exStep['signature_marker'] ?? null,
                        'status'           => (string) ($exStep['raw_status'] ?? $exStep['status'] ?? 'pending'),
                    ];
                }
            }
        }

        // ADR-0013 §3: Resolusi dosen/pejabat aktif terbatas pada Jurusan induk yang sama (fail-closed, tanpa fallback unit 2 / user 3)
        $userId = (int) Session::get('user_id');
        $staffCtx = (new \App\Models\StaffSubmission())->staffContext($userId);
        $submitter = $this->documentModel->resolveSubmitter($doc);
        $docUnitId = (int) ($doc['applicant_academic_unit_id'] ?? ($submitter['academic_unit_id'] ?? ($staffCtx['unit_id'] ?? 0)));
        $staffUnitId = (int) ($staffCtx['unit_id'] ?? 0);
        $positionsScopeUnitId = $this->documentModel->resolveOfficialScopeJurusanId($doc, $staffUnitId, $submitter);

        $lecturers = $positionsScopeUnitId > 0 ? $this->documentModel->getAvailableLecturers($positionsScopeUnitId) : [];
        $positionModel = new \App\Models\Position();
        $dbPositions = $positionsScopeUnitId > 0 ? $positionModel->getPositionsForDocumentUnit($positionsScopeUnitId) : [];

        $allowedLecturerIds = [];
        foreach ($lecturers as $lec) {
            if (!empty($lec['user_id'])) {
                $allowedLecturerIds[(int) $lec['user_id']] = true;
            }
        }
        foreach ($dbPositions as $pos) {
            if (empty($pos['is_functional']) && !empty($pos['verifier_id'])) {
                $allowedLecturerIds[(int) $pos['verifier_id']] = true;
            }
        }

        // Cek apakah sudah terdapat langkah approved (tetap dipertahankan dan ikut dihitung untuk syarat penandatangan)
        $existingSteps = $this->documentModel->getVerificationSteps($docId);
        $hasApprovedSigner = false;
        $approvedStepIds = [];
        $existingMarkerById = [];
        $usedSignMarkers = [];
        $approvedSignMarkers = [];
        $usedStructuralPositions = [];
        foreach ($existingSteps as $exStep) {
            if (($exStep['role_type'] ?? '') === 'staff_tu' || (int) ($exStep['step_order'] ?? 0) === 0) {
                continue;
            }
            $exId = (int) ($exStep['id'] ?? 0);
            if ($exId > 0 && !empty($exStep['signature_marker'])) {
                $existingMarkerById[$exId] = trim((string) $exStep['signature_marker']);
            }
            if (($exStep['raw_status'] ?? $exStep['status'] ?? '') === 'approved') {
                $approvedStepIds[$exId] = true;
                if (($exStep['action_type'] ?? '') === 'sign') {
                    $hasApprovedSigner = true;
                    $approvedMarker = trim((string) ($exStep['signature_marker'] ?? ''));
                    if ($approvedMarker !== '') {
                        $usedSignMarkers[$approvedMarker] = true;
                        $approvedSignMarkers[] = $approvedMarker;
                    }
                }
                $exRoleLabel = trim((string) ($exStep['role_label'] ?? ''));
                if (!$this->isFunctionalRoleLabel($exRoleLabel)) {
                    $exMatched = $positionModel->matchStructuralPosition($dbPositions, 0, 0, $exRoleLabel, $docUnitId);
                    if ($exMatched !== null && empty($exMatched['is_functional']) && !empty($exMatched['position_id'])) {
                        $usedStructuralPositions['pos:' . (int) $exMatched['position_id']] = true;
                    }
                }
            }
        }

        // Pindai penanda pada berkas PDF aktif (bila tersedia di disk) untuk mengetahui slot visible & hidden
        $visiblePdfSignMarkers = [];
        $hiddenPdfSignMarkers = [];
        $hasPdfSignMarkers = false;
        $absPdfPath = \App\Services\DocumentWorkflow::resolveStoredFilePath((string) ($doc['file_path'] ?? ''));
        if ($absPdfPath !== null && is_file($absPdfPath)) {
            $scan = \App\Helpers\PdfSigner::discoverSignatureMarkers($absPdfPath);
            if (($scan['status'] ?? '') === 'success') {
                foreach (($scan['markers'] ?? []) as $token) {
                    $visiblePdfSignMarkers[$token] = true;
                    $hasPdfSignMarkers = true;
                }
                foreach (($scan['hidden_markers'] ?? []) as $token) {
                    $hiddenPdfSignMarkers[$token] = true;
                    $hasPdfSignMarkers = true;
                }
            }
        }

        // Validasi: alur harus memiliki minimal 1 langkah aktif dan minimal 1 penandatangan (sign)
        $hasSigner = $hasApprovedSigner;
        $normalizedSteps = [];
        $order = 1;
        $nextAutoMarkerIndex = 1;

        if (is_array($rawSteps) && !empty($rawSteps)) {
            foreach ($rawSteps as $st) {
                if (!is_array($st)) {
                    continue;
                }
                if (($st['role_type'] ?? '') === 'staff_tu' || (array_key_exists('step_order', $st) && (int) $st['step_order'] === 0)) {
                    continue;
                }
                if (($st['status'] ?? '') === 'approved' || !empty($st['is_locked']) || (!empty($st['id']) && isset($approvedStepIds[(int) $st['id']]))) {
                    continue;
                }

                $roleLabel = trim((string) ($st['role_label'] ?? 'Verifikator'));
                if ($roleLabel === '') {
                    $roleLabel = 'Verifikator';
                }

                $actionType = strtolower(trim((string) ($st['action_type'] ?? 'verify')));
                if (!in_array($actionType, ['verify', 'sign'], true)) {
                    $actionType = 'verify';
                }
                if ($actionType === 'sign') {
                    $hasSigner = true;
                }

                $positionId = !empty($st['position_id']) ? (int) $st['position_id'] : 0;
                $stepUnitId = !empty($st['academic_unit_id']) ? (int) $st['academic_unit_id'] : 0;
                $explicitVerifierId = !empty($st['verifier_id'])
                    ? (int) $st['verifier_id']
                    : (!empty($st['approver_user_id']) ? (int) $st['approver_user_id'] : null);

                $isFunctionalRole = $this->isFunctionalRoleLabel($roleLabel);
                if ($isFunctionalRole) {
                    // ADR-0016 §4 & GLOSSARY.md: peran fungsional dosen dinormalisasi ke 'Dosen'
                    $roleLabel = 'Dosen';
                }
                $matchedPos = $isFunctionalRole
                    ? null
                    : $positionModel->matchStructuralPosition($dbPositions, $positionId, $stepUnitId, $roleLabel, $docUnitId);
                $verifierId = null;

                // Bila position_id eksplisit diberikan tetapi tidak ditemukan di cakupan Jurusan -> tolak tegas (jangan fallback ke nama!)
                if ($positionId > 0 && $matchedPos === null) {
                    $this->respond($request, $response, false, "Posisi struktural yang dipilih berada di luar cakupan Jurusan ini.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                    return;
                }

                // Bila academic_unit_id eksplisit diberikan bersama peran non-fungsional tetapi tidak cocok dengan posisi unit tersebut -> tolak tegas
                if ($stepUnitId > 0 && !$isFunctionalRole && $matchedPos === null) {
                    $this->respond($request, $response, false, "Unit posisi struktural untuk {$roleLabel} tidak ditemukan dalam cakupan Jurusan ini.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                    return;
                }

                if ($matchedPos !== null && empty($matchedPos['is_functional'])) {
                    // Tolak duplikasi jabatan struktural (kecuali peran fungsional Dosen yang boleh ganda)
                    if (!empty($matchedPos['position_id'])) {
                        $posKey = 'pos:' . (int) $matchedPos['position_id'];
                        if (isset($usedStructuralPositions[$posKey])) {
                            $this->respond($request, $response, false, "Jabatan struktural {$roleLabel} tidak boleh diduplikasi dalam satu alur dokumen.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                            return;
                        }
                        $usedStructuralPositions[$posKey] = true;
                    }

                    // Posisi struktural: prioritaskan pejabat definitif pada posisi/unit yang cocok
                    if ($positionId > 0 || $stepUnitId > 0 || $explicitVerifierId === null) {
                        $verifierId = !empty($matchedPos['verifier_id']) ? (int) $matchedPos['verifier_id'] : null;
                    } else {
                        $verifierId = $explicitVerifierId;
                    }
                    if ($verifierId === null || !isset($allowedLecturerIds[$verifierId])) {
                        $this->respond($request, $response, false, "Pejabat aktif untuk posisi {$roleLabel} tidak tersedia dalam cakupan Jurusan ini.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                        return;
                    }
                } else {
                    if ($explicitVerifierId === null || !isset($allowedLecturerIds[$explicitVerifierId])) {
                        $this->respond($request, $response, false, "Pejabat/Dosen untuk tahap {$roleLabel} wajib dipilih dari daftar Dosen aktif dalam Jurusan yang sama.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                        return;
                    }
                    $verifierId = $explicitVerifierId;
                }

                $signatureMarker = null;
                if ($actionType === 'sign') {
                    $rawMarker = trim((string) ($st['signature_marker'] ?? ''));
                    if ($rawMarker !== '') {
                        if (preg_match('/^\{\{ttd(?:_[a-zA-Z0-9_]+)?\}\}$/', $rawMarker) !== 1) {
                            $this->respond($request, $response, false, "Format slot penanda tanda tangan tidak valid: {$rawMarker}.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                            return;
                        }
                        if (isset($usedSignMarkers[$rawMarker])) {
                            $this->respond($request, $response, false, "Slot penanda {$rawMarker} tidak boleh digunakan oleh lebih dari satu langkah tanda tangan.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                            return;
                        }
                        $signatureMarker = $rawMarker;
                    } else {
                        $stepId = !empty($st['id']) ? (int) $st['id'] : 0;
                        $preserved = ($stepId > 0
                            && isset($existingMarkerById[$stepId])
                            && !isset($usedSignMarkers[$existingMarkerById[$stepId]])
                            && !isset($hiddenPdfSignMarkers[$existingMarkerById[$stepId]]))
                            ? $existingMarkerById[$stepId]
                            : '';
                        if ($preserved !== '') {
                            $signatureMarker = $preserved;
                        } else {
                            $assignedFromVisible = '';
                            if ($hasPdfSignMarkers && !empty($visiblePdfSignMarkers)) {
                                foreach (array_keys($visiblePdfSignMarkers) as $visMarker) {
                                    if (!isset($usedSignMarkers[$visMarker]) && !isset($hiddenPdfSignMarkers[$visMarker])) {
                                        $assignedFromVisible = $visMarker;
                                        break;
                                    }
                                }
                            }
                            if ($assignedFromVisible !== '') {
                                $signatureMarker = $assignedFromVisible;
                            } else {
                                while (isset($usedSignMarkers['{{ttd_' . $nextAutoMarkerIndex . '}}'])
                                    || isset($hiddenPdfSignMarkers['{{ttd_' . $nextAutoMarkerIndex . '}}'])) {
                                    $nextAutoMarkerIndex++;
                                }
                                $signatureMarker = '{{ttd_' . $nextAutoMarkerIndex . '}}';
                                $nextAutoMarkerIndex++;
                            }
                        }
                    }

                    // Validasi langkah pending terhadap slot PDF yang masih visible (langkah approved tidak divalidasi ulang)
                    if ($hasPdfSignMarkers && !isset($visiblePdfSignMarkers[$signatureMarker])) {
                        if (isset($hiddenPdfSignMarkers[$signatureMarker])) {
                            $this->respond($request, $response, false, "Slot penanda {$signatureMarker} pada berkas PDF sudah terpakai/tertutup dan tidak dapat digunakan untuk langkah pending.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                            return;
                        }
                        $this->respond($request, $response, false, "Slot penanda {$signatureMarker} tidak ditemukan atau tidak lagi terlihat pada berkas PDF aktif.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                        return;
                    }

                    $usedSignMarkers[$signatureMarker] = true;
                }

                $normalizedSteps[] = [
                    'step_order'       => $order++,
                    'verifier_id'      => $verifierId,
                    'role_type'        => ($actionType === 'sign') ? 'penandatangan' : 'verifikator',
                    'role_label'       => $roleLabel,
                    'action_type'      => $actionType,
                    'signature_marker' => $signatureMarker,
                    'status'           => 'pending',
                ];
            }
        }

        if (empty($normalizedSteps)) {
            $this->respond($request, $response, false, 'Alur tidak valid: Harus terdapat minimal 1 langkah persetujuan aktif.', 422, [], 'danger', '/staff/queue/detail/' . $docId);
            return;
        }

        if (!$hasSigner) {
            $this->respond($request, $response, false, 'Alur tidak valid: Harus terdapat minimal 1 penandatangan.', 422, [], 'danger', '/staff/queue/detail/' . $docId);
            return;
        }

        // Validasi ketat kecocokan 1-ke-1 terhadap slot penanda aktual pada berkas PDF aktif (ADR-0016)
        $pendingSignMarkers = [];
        foreach ($normalizedSteps as $nStep) {
            if (($nStep['action_type'] ?? '') === 'sign' && !empty($nStep['signature_marker'])) {
                $pendingSignMarkers[] = (string) $nStep['signature_marker'];
            }
        }
        $isRunningDocument = in_array((string) ($doc['status'] ?? ''), ['in_verification', 'waiting_signature'], true);
        try {
            DocumentWorkflow::validatePdfSignatureMarkers(
                (string) ($doc['file_path'] ?? ''),
                $pendingSignMarkers,
                $approvedSignMarkers,
                requireAllPdfMarkersBound: $isRunningDocument,
                failClosedOnMissingPdf: false
            );
        } catch (\RuntimeException $e) {
            $this->respond($request, $response, false, $e->getMessage(), 422, [], 'danger', '/staff/queue/detail/' . $docId);
            return;
        }

        try {
            $cleanReason = $reason !== '' ? $reason : 'Penyesuaian oleh Staff TU';
            $this->documentModel->customizeApprovalRoute($docId, $userId, $normalizedSteps, $cleanReason);

            $updatedDoc = $this->documentModel->find($docId);
            $updatedSteps = $this->documentModel->getVerificationSteps($docId);

            $msg = "Alur verifikasi dokumen #{$doc['submission_code']} berhasil diperbarui.";

            $this->respond($request, $response, true, $msg, 200, [
                'document_id'  => $docId,
                'steps'        => $updatedSteps,
                'new_status'   => $updatedDoc['status'] ?? ($doc['status'] ?? null),
                'current_step' => (int) ($updatedDoc['current_step'] ?? ($doc['current_step'] ?? 1)),
                'is_custom'    => 1,
                'reason'       => $cleanReason,
            ], 'info', '/staff/queue/detail/' . $docId);
        } catch (\InvalidArgumentException $e) {
            $this->respond($request, $response, false, $e->getMessage(), 422, [], 'danger', '/staff/queue/detail/' . $docId);
        } catch (\Throwable $e) {
            $this->respond($request, $response, false, 'Gagal menyimpan perubahan alur: ' . $e->getMessage(), 500, [], 'danger', '/staff/queue/detail/' . $docId);
        }
    }

    private function isFunctionalRoleLabel(string $roleLabel): bool {
        $normalized = strtolower(trim($roleLabel));
        return $normalized === 'dosen' || str_starts_with($normalized, 'dosen ');
    }

    /**
     * Staff TU mengunggah versi berkas perbaikan (v2/berikutnya) pada tahap pemeriksaan awal.
     */
    public function uploadRevision(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->findAuthorizedDocumentOrFail($request, $response, $docId);
        if ($doc === null) {
            return;
        }

        if (!$this->ensureStaffCanMutateDocument($request, $response, $doc)) {
            return;
        }

        $file = $_FILES['revision_file'] ?? null;
        $note = trim((string) $request->input('revision_note', ''));

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $msg = 'Wajib memilih berkas PDF perbaikan.';
            if ($request->isAjax()) {
                $this->respond($request, $response, false, $msg, 422);
            } else {
                Flash::set('danger', $msg);
                $this->redirect('/staff/queue/detail/' . $docId);
            }
            return;
        }

        $validation = FileUpload::validatePdfUpload($file);
        if (!$validation['success']) {
            $validationError = (string) ($validation['error'] ?? 'Format berkas harus PDF dengan ukuran maksimal 10 MB.');
            if ($request->isAjax()) {
                $this->respond($request, $response, false, $validationError, 422);
            } else {
                Flash::set('danger', $validationError);
                $this->redirect('/staff/queue/detail/' . $docId);
            }
            return;
        }

        $uploadDir = BASE_PATH . '/storage/uploads/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $destName = 'doc_' . $docId . '_staff_rev_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $destPath = $uploadDir . $destName;
        $relPath  = 'storage/uploads/documents/' . $destName;

        if (!move_uploaded_file((string) $file['tmp_name'], $destPath)) {
            $msg = 'Gagal menyimpan berkas unggahan perbaikan.';
            if ($request->isAjax()) {
                $this->respond($request, $response, false, $msg, 500);
            } else {
                Flash::set('danger', $msg);
                $this->redirect('/staff/queue/detail/' . $docId);
            }
            return;
        }

        $userId = (int) Session::get('user_id');

        try {
            $newVersion = DocumentWorkflow::uploadStaffRevision(
                $docId,
                $userId,
                $relPath,
                (int) $file['size'],
                $note !== '' ? $note : null
            );

            $updatedDoc = $this->documentModel->find($docId);
            $msg = "Perbaikan berkas (v{$newVersion}) berhasil disimpan dan siap diteruskan.";
            if ($request->isAjax()) {
                $this->respond($request, $response, true, $msg, 200, [
                    'document_id'              => $docId,
                    'version'                  => $newVersion,
                    'file_path'                => $relPath,
                    'has_letter_number_marker' => (int) ($updatedDoc['has_letter_number_marker'] ?? 0),
                ]);
            } else {
                Flash::set('success', $msg);
                $this->redirect('/staff/queue/detail/' . $docId);
            }
        } catch (\Throwable $e) {
            @unlink($destPath);
            $msg = 'Gagal menyimpan perbaikan berkas: ' . $e->getMessage();
            if ($request->isAjax()) {
                $this->respond($request, $response, false, $msg, 422);
            } else {
                Flash::set('danger', $msg);
                $this->redirect('/staff/queue/detail/' . $docId);
            }
        }
    }

    /**
     * Mengembalikan pesan penolakan bila status dokumen tidak mengizinkan mutasi Staff TU,
     * atau null bila dokumen sah untuk diproses.
     */
    private function resolveStaffMutationDenialReason(array $doc, bool $allowInProgressRouteChange = false): ?string {
        $docId = (int) ($doc['id'] ?? 0);
        $docStatus = (string) ($doc['status'] ?? '');

        if ($docStatus === 'signed') {
            return 'Dokumen yang sudah ditandatangani (sah) tidak dapat diubah.';
        }
        if ($docStatus === 'withdrawn') {
            return 'Dokumen yang telah ditarik tidak dapat diproses.';
        }
        if ($docStatus === 'rejected') {
            return 'Dokumen yang sudah ditolak permanen tidak dapat diubah alurnya.';
        }
        if (in_array($docStatus, ['in_verification', 'waiting_signature'], true)) {
            return $allowInProgressRouteChange
                ? null
                : 'Dokumen sudah berada pada tahap persetujuan pejabat dan tidak dapat dimutasi dari antrean Staff TU.';
        }
        if (!in_array($docStatus, ['checking_staff', 'submitted'], true)) {
            return 'Status dokumen saat ini tidak mengizinkan aksi tersebut.';
        }

        return null;
    }

    /**
     * Memastikan dokumen berada pada status yang sah untuk dimutasi oleh Staff TU.
     */
    private function ensureStaffCanMutateDocument(Request $request, Response $response, array $doc, bool $allowInProgressRouteChange = false): bool {
        $denialReason = $this->resolveStaffMutationDenialReason($doc, $allowInProgressRouteChange);
        if ($denialReason !== null) {
            $docId = (int) ($doc['id'] ?? 0);
            $redirectTo = $docId > 0 ? ('/staff/queue/detail/' . $docId) : '/staff/queue/needs-review';
            $this->respond($request, $response, false, $denialReason, 422, [], 'danger', $redirectTo);
            return false;
        }

        return true;
    }

    /**
     * Helper Respon: JSON jika AJAX / Fetch (tanpa meninggalkan flash basi),
     * Redirect + pesan Flash yang jelas (danger saat gagal) jika form submit HTML biasa.
     */
    private function respond(
        Request $request,
        Response $response,
        bool $success,
        string $message,
        int $statusCode = 200,
        array $extra = [],
        ?string $flashType = null,
        ?string $redirectTo = null
    ): void {
        $isAjax = $request->isAjax();

        if ($isAjax) {
            $response->status($statusCode)->json(array_merge([
                'success' => $success,
                'message' => $message,
            ], $extra));
            return;
        }

        $effectiveFlashType = $flashType ?? ($success ? 'success' : 'danger');
        if ($message !== '') {
            Flash::set($effectiveFlashType, $message);
        }

        $this->redirect($redirectTo ?? '/staff/queue/needs-review');
    }
}

