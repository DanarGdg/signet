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
     * Teruskan dokumen ke tahap verifikator / penandatangan berikutnya
     */
    public function forward(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc || $this->scopeDenied($docId)) {
            $this->respond($request, $response, false, 'Dokumen tidak ditemukan.', 404);
            return;
        }

        if (!$this->ensureStaffCanMutateDocument($request, $response, $doc)) {
            return;
        }

        $userId = (int) Session::get('user_id');
        $note = trim((string) ($request->input('forward_note') ?? $request->input('decision_note') ?? ''));
        $rawSteps = $request->input('steps');
        if (is_string($rawSteps)) {
            $decoded = json_decode($rawSteps, true);
            if (is_array($decoded)) {
                $rawSteps = $decoded;
            }
        }

        try {
            DocumentWorkflow::forwardByStaff(
                $docId,
                $userId,
                is_array($rawSteps) && !empty($rawSteps) ? $rawSteps : null,
                $note !== '' ? $note : null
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
     * Tolak atau kembalikan dokumen untuk revisi dengan alasan penolakan
     */
    public function reject(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc || $this->scopeDenied($docId)) {
            $this->respond($request, $response, false, 'Dokumen tidak ditemukan.', 404);
            return;
        }

        if (!$this->ensureStaffCanMutateDocument($request, $response, $doc)) {
            return;
        }

        $reason = trim((string) $request->input('rejection_reason', ''));
        $rejectType = (string) $request->input('reject_type', 'revision_needed'); // 'revision_needed' or 'rejected'

        if ($reason === '') {
            $this->respond($request, $response, false, 'Alasan penolakan / catatan revisi wajib diisi.', 422, [], 'danger', '/staff/queue/detail/' . $docId);
            return;
        }

        $userId = (int) Session::get('user_id');

        try {
            if ($rejectType === 'rejected') {
                $activeStep = (($doc['status'] ?? '') === 'checking_staff') ? 0 : (int) ($doc['current_step'] ?? 1);
                DocumentWorkflow::rejectDocument($docId, $userId, $reason, $activeStep);
                $msg = "Dokumen #{$doc['submission_code']} telah ditolak.";
            } else {
                DocumentWorkflow::returnForRevisionByStaff($docId, $userId, $reason);
                $msg = "Dokumen #{$doc['submission_code']} telah dikembalikan untuk revisi mahasiswa.";
            }

            $this->respond($request, $response, true, $msg, 200, [
                'document_id' => $docId,
                'new_status'  => $rejectType === 'rejected' ? 'rejected' : 'revision_needed',
                'reason'      => $reason,
            ], 'warning');
        } catch (\Throwable $e) {
            $this->respond($request, $response, false, 'Gagal memproses penolakan/revisi: ' . $e->getMessage(), 422, [], 'danger', '/staff/queue/detail/' . $docId);
        }
    }

    /**
     * Ubah rantai alur verifikator atau penandatangan dokumen
     */
    public function changeRoute(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc || $this->scopeDenied($docId)) {
            $this->respond($request, $response, false, 'Dokumen tidak ditemukan.', 404);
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
                        'id'          => $stId,
                        'step_order'  => (int) $exStep['step_order'],
                        'role_type'   => (string) ($exStep['role_type'] ?? ''),
                        'role_label'  => (string) $exStep['role_label'],
                        'verifier_id' => !empty($exStep['verifier_id']) ? (int) $exStep['verifier_id'] : null,
                        'action_type' => in_array($act, ['verify', 'sign'], true) ? $act : 'verify',
                        'status'      => (string) ($exStep['raw_status'] ?? $exStep['status'] ?? 'pending'),
                    ];
                }
            }
        }

        // ADR-0013 §3: Resolusi dosen/pejabat aktif terbatas pada Jurusan induk yang sama (tanpa fallback unit 2 / user 3)
        $userId = (int) Session::get('user_id');
        $staffCtx = (new \App\Models\StaffSubmission())->staffContext($userId);
        $submitter = $this->documentModel->resolveSubmitter($doc);
        $docUnitId = (int) ($doc['applicant_academic_unit_id'] ?? ($submitter['academic_unit_id'] ?? ($staffCtx['unit_id'] ?? 0)));
        $staffUnitId = (int) ($staffCtx['unit_id'] ?? 0);
        $parentJurusanId = $this->documentModel->resolveParentJurusanId($staffUnitId > 0 ? $staffUnitId : $docUnitId);
        $positionsScopeUnitId = $parentJurusanId > 0 ? $parentJurusanId : $docUnitId;

        $lecturers = $this->documentModel->getAvailableLecturers($positionsScopeUnitId);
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
        foreach ($existingSteps as $exStep) {
            if (($exStep['role_type'] ?? '') === 'staff_tu' || (int) ($exStep['step_order'] ?? 0) === 0) {
                continue;
            }
            if (($exStep['raw_status'] ?? $exStep['status'] ?? '') === 'approved') {
                $approvedStepIds[(int) $exStep['id']] = true;
                if (($exStep['action_type'] ?? '') === 'sign') {
                    $hasApprovedSigner = true;
                }
            }
        }

        // Validasi: alur harus memiliki minimal 1 langkah aktif dan minimal 1 penandatangan (sign)
        $hasSigner = $hasApprovedSigner;
        $normalizedSteps = [];
        $order = 1;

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

                $matchedPos = $this->matchStructuralPosition($dbPositions, $positionId, $stepUnitId, $roleLabel, $docUnitId);
                $verifierId = null;

                // Bila position_id eksplisit diberikan tetapi tidak ditemukan di cakupan Jurusan -> tolak tegas (jangan fallback ke nama!)
                if ($positionId > 0 && $matchedPos === null) {
                    $this->respond($request, $response, false, "Posisi struktural yang dipilih berada di luar cakupan Jurusan ini.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                    return;
                }

                // Bila academic_unit_id eksplisit diberikan bersama peran non-fungsional tetapi tidak cocok dengan posisi unit tersebut -> tolak tegas
                $isFunctionalRole = str_contains(strtolower($roleLabel), 'pembimbing') || str_contains(strtolower($roleLabel), 'penguji');
                if ($stepUnitId > 0 && !$isFunctionalRole && $matchedPos === null) {
                    $this->respond($request, $response, false, "Unit posisi struktural untuk {$roleLabel} tidak ditemukan dalam cakupan Jurusan ini.", 422, [], 'danger', '/staff/queue/detail/' . $docId);
                    return;
                }

                if ($matchedPos !== null && empty($matchedPos['is_functional'])) {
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

                $normalizedSteps[] = [
                    'step_order'   => $order++,
                    'verifier_id'  => $verifierId,
                    'role_type'    => ($actionType === 'sign') ? 'penandatangan' : 'verifikator',
                    'role_label'   => $roleLabel,
                    'action_type'  => $actionType,
                    'status'       => 'pending',
                ];
            }
        }

        if (empty($normalizedSteps)) {
            $this->respond($request, $response, false, 'Alur tidak valid: Harus terdapat minimal 1 langkah persetujuan aktif.', 422);
            return;
        }

        if (!$hasSigner) {
            $this->respond($request, $response, false, 'Alur tidak valid: Harus terdapat minimal 1 penandatangan.', 422);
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

    /**
     * Staff TU mengunggah versi berkas perbaikan (v2/berikutnya) pada tahap pemeriksaan awal.
     */
    public function uploadRevision(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc || $this->scopeDenied($docId)) {
            $this->respond($request, $response, false, 'Dokumen tidak ditemukan.', 404);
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

        $pdfCheck = FileUpload::validatePdfUpload($file);
        if (!$pdfCheck['success']) {
            $msg = (string) ($pdfCheck['error'] ?? 'Format berkas harus PDF dengan ukuran maksimal 10 MB.');
            if ($request->isAjax()) {
                $this->respond($request, $response, false, $msg, 422);
            } else {
                Flash::set('danger', $msg);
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

            $msg = "Perbaikan berkas (v{$newVersion}) berhasil disimpan dan siap diteruskan.";
            if ($request->isAjax()) {
                $this->respond($request, $response, true, $msg, 200, [
                    'document_id' => $docId,
                    'version'     => $newVersion,
                    'file_path'   => $relPath,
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
     * Batch Action: Proses banyak dokumen sekaligus (Teruskan / Tolak massal)
     */
    public function batchAction(Request $request, Response $response): void {
        $action = (string) $request->input('action', 'forward');
        $ids = $request->input('document_ids', []);

        if (!is_array($ids) || empty($ids)) {
            $this->respond($request, $response, false, 'Pilih setidaknya satu dokumen.', 422);
            return;
        }

        if (!in_array($action, ['forward', 'reject'], true)) {
            $this->respond($request, $response, false, 'Aksi massal tidak valid.', 422);
            return;
        }

        $userId = (int) Session::get('user_id');
        $processed = 0;

        foreach ($ids as $rawId) {
            $docId = (int) $rawId;
            $doc = $this->documentModel->find($docId);
            if (!$doc || $this->scopeDenied($docId)) continue;
            if ($this->resolveStaffMutationDenialReason($doc, false) !== null) continue;

            try {
                if ($action === 'forward') {
                    DocumentWorkflow::forwardByStaff($docId, $userId, null, 'Aksi massal oleh Staff TU');
                    $processed++;
                } elseif ($action === 'reject') {
                    $reason = trim((string) $request->input('rejection_reason', 'Ditolak / diminta revisi dalam peninjauan massal.'));
                    DocumentWorkflow::returnForRevisionByStaff($docId, $userId, $reason);
                    $processed++;
                }
            } catch (\Throwable $e) {
                // Lewati dokumen yang gagal diproses dalam batch
            }
        }

        $msg = "{$processed} dokumen berhasil diproses.";

        $this->respond($request, $response, true, $msg, 200, [
            'processed_count' => $processed,
            'action'          => $action,
        ], 'success');
    }

    /**
     * Mencocokkan langkah Ubah Alur ke master posisi struktural berdasarkan
     * position_id, academic_unit_id, kode unit pada label, atau nama posisi.
     *
     * @param array<int, array<string, mixed>> $dbPositions
     * @return array<string, mixed>|null
     */
    private function matchStructuralPosition(
        array $dbPositions,
        int $positionId,
        int $stepUnitId,
        string $roleLabel,
        int $preferredUnitId
    ): ?array {
        $structural = array_values(array_filter(
            $dbPositions,
            static fn(array $p): bool => empty($p['is_functional'])
        ));

        // 1. Cocokkan langsung berdasarkan position_id (jika eksplisit diberikan, jangan fallback ke nama!)
        if ($positionId > 0) {
            foreach ($structural as $pos) {
                if ((int) ($pos['position_id'] ?? 0) === $positionId) {
                    return $pos;
                }
            }
            return null;
        }

        // Ekstrak nama dasar dan kode unit opsional, misal "Kaprodi (TMD)"
        $baseLabel = $roleLabel;
        $labelUnitCode = '';
        if (preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/', $roleLabel, $m)) {
            $baseLabel = trim($m[1]);
            $labelUnitCode = strtolower(trim($m[2]));
        }
        $lowerBase = strtolower($baseLabel);
        $lowerFull = strtolower($roleLabel);

        // 2. Cocokkan berdasarkan academic_unit_id + nama posisi (jika eksplisit diberikan, jangan fallback ke unit lain!)
        if ($stepUnitId > 0) {
            foreach ($structural as $pos) {
                $posName = strtolower((string) ($pos['name'] ?? ''));
                if ((int) ($pos['academic_unit_id'] ?? 0) === $stepUnitId
                    && ($posName === $lowerBase || $posName === $lowerFull || str_contains($posName, $lowerBase) || str_contains($lowerBase, $posName))) {
                    return $pos;
                }
            }
            return null;
        }

        // 3. Cocokkan berdasarkan nama posisi + kode unit dari label "Kaprodi (TMD)"
        if ($labelUnitCode !== '') {
            foreach ($structural as $pos) {
                $posName = strtolower((string) ($pos['name'] ?? ''));
                $posCode = strtolower((string) ($pos['unit_code'] ?? ''));
                if ($posCode === $labelUnitCode && ($posName === $lowerBase || str_contains($posName, $lowerBase) || str_contains($lowerBase, $posName))) {
                    return $pos;
                }
            }
        }

        // 4. Cocokkan nama posisi eksak (prioritaskan unit dokumen jika ada beberapa Kaprodi)
        $exactMatches = [];
        foreach ($structural as $pos) {
            $posName = strtolower((string) ($pos['name'] ?? ''));
            if ($posName === $lowerBase || $posName === $lowerFull) {
                $exactMatches[] = $pos;
            }
        }
        if (!empty($exactMatches)) {
            if ($preferredUnitId > 0) {
                foreach ($exactMatches as $pos) {
                    if ((int) ($pos['academic_unit_id'] ?? 0) === $preferredUnitId) {
                        return $pos;
                    }
                }
            }
            return $exactMatches[0];
        }

        return null;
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
        if ($docStatus === 'revision_needed') {
            return $this->documentModel->isRevisionFromApprover($docId, $docStatus)
                ? null
                : 'Dokumen sedang menunggu revisi dari mahasiswa.';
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

