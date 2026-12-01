<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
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

        return !$this->documentModel->staffCanAccessDocument($documentId, (int) Session::get('user_id'));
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

        $docStatus = (string) ($doc['status'] ?? '');
        if ($docStatus === 'rejected') {
            $this->respond($request, $response, false, 'Dokumen yang sudah ditolak permanen tidak dapat diubah alurnya.', 422);
            return;
        }
        if ($docStatus === 'revision_needed') {
            $steps = $this->documentModel->getVerificationSteps($docId);
            $hasRejectedApproverStep = false;
            foreach ($steps as $st) {
                if (($st['status'] ?? '') === 'rejected' && ($st['role_type'] ?? '') !== 'staff_tu') {
                    $hasRejectedApproverStep = true;
                    break;
                }
            }
            if (!$hasRejectedApproverStep) {
                $this->respond($request, $response, false, 'Dokumen sedang menunggu revisi dari mahasiswa.', 422);
                return;
            }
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
            Flash::set('success', $msg);

            $this->respond($request, $response, true, $msg, 200, [
                'document_id'  => $docId,
                'new_status'   => $updatedDoc['status'] ?? 'in_verification',
                'current_step' => (int) ($updatedDoc['current_step'] ?? 1),
            ]);
        } catch (\Throwable $e) {
            $this->respond($request, $response, false, 'Gagal meneruskan dokumen: ' . $e->getMessage(), 422);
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

        $docStatus = (string) ($doc['status'] ?? '');
        if ($docStatus === 'rejected') {
            $this->respond($request, $response, false, 'Dokumen yang sudah ditolak permanen tidak dapat diubah alurnya.', 422);
            return;
        }
        if ($docStatus === 'revision_needed') {
            $steps = $this->documentModel->getVerificationSteps($docId);
            $hasRejectedApproverStep = false;
            foreach ($steps as $st) {
                if (($st['status'] ?? '') === 'rejected' && ($st['role_type'] ?? '') !== 'staff_tu') {
                    $hasRejectedApproverStep = true;
                    break;
                }
            }
            if (!$hasRejectedApproverStep) {
                $this->respond($request, $response, false, 'Dokumen sedang menunggu revisi dari mahasiswa.', 422);
                return;
            }
        }

        $reason = trim((string) $request->input('rejection_reason', ''));
        $rejectType = (string) $request->input('reject_type', 'revision_needed'); // 'revision_needed' or 'rejected'

        if ($reason === '') {
            $this->respond($request, $response, false, 'Alasan penolakan / catatan revisi wajib diisi.', 422);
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

            Flash::set('warning', $msg);

            $this->respond($request, $response, true, $msg, 200, [
                'document_id' => $docId,
                'new_status'  => $rejectType === 'rejected' ? 'rejected' : 'revision_needed',
                'reason'      => $reason,
            ]);
        } catch (\Throwable $e) {
            $this->respond($request, $response, false, 'Gagal memproses penolakan/revisi: ' . $e->getMessage(), 422);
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

        $docStatus = (string) ($doc['status'] ?? '');
        if ($docStatus === 'rejected') {
            $this->respond($request, $response, false, 'Dokumen yang sudah ditolak permanen tidak dapat diubah alurnya.', 422);
            return;
        }
        if ($docStatus === 'revision_needed') {
            $steps = $this->documentModel->getVerificationSteps($docId);
            $hasRejectedApproverStep = false;
            foreach ($steps as $st) {
                if (($st['status'] ?? '') === 'rejected' && ($st['role_type'] ?? '') !== 'staff_tu') {
                    $hasRejectedApproverStep = true;
                    break;
                }
            }
            if (!$hasRejectedApproverStep) {
                $this->respond($request, $response, false, 'Dokumen sedang menunggu revisi dari mahasiswa.', 422);
                return;
            }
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
                        'step_order'  => (int) $exStep['step_order'],
                        'role_label'  => (string) $exStep['role_label'],
                        'verifier_id' => !empty($exStep['verifier_id']) ? (int) $exStep['verifier_id'] : null,
                        'action_type' => in_array($act, ['verify', 'sign'], true) ? $act : 'verify',
                    ];
                }
            }
        }

        // Resolusi dosen/pejabat berbasis database
        $lecturers = $this->documentModel->getAvailableLecturers();
        $positionModel = new \App\Models\Position();
        $docUnitId = (int) ($doc['applicant_academic_unit_id'] ?? 2);
        $dbPositions = $positionModel->getPositionsForDocumentUnit($docUnitId);

        // Validasi: alur harus memiliki minimal 1 langkah penandatangan (sign)
        $hasSigner = false;
        $normalizedSteps = [];
        $order = 1;

        if (is_array($rawSteps) && !empty($rawSteps)) {
            foreach ($rawSteps as $st) {
                if (!is_array($st)) continue;
                $roleLabel = trim((string) ($st['role_label'] ?? 'Verifikator'));
                if ($roleLabel === '') $roleLabel = 'Verifikator';

                $actionType = strtolower(trim((string) ($st['action_type'] ?? 'verify')));
                if (!in_array($actionType, ['verify', 'sign'], true)) {
                    $actionType = 'verify';
                }
                if ($actionType === 'sign') {
                    $hasSigner = true;
                }

                $verifierId = !empty($st['verifier_id']) ? (int) $st['verifier_id'] : null;
                if (!$verifierId && !empty($st['approver_user_id'])) {
                    $verifierId = (int) $st['approver_user_id'];
                }

                if (!$verifierId) {
                    $lowerRole = strtolower($roleLabel);
                    foreach ($dbPositions as $pos) {
                        if (strtolower($pos['name']) === $lowerRole && !empty($pos['verifier_id'])) {
                            $verifierId = (int) $pos['verifier_id'];
                            break;
                        }
                    }
                    if (!$verifierId) {
                        foreach ($dbPositions as $pos) {
                            if (!empty($pos['verifier_id']) && (str_contains(strtolower($pos['name']), $lowerRole) || str_contains($lowerRole, strtolower($pos['name'])))) {
                                $verifierId = (int) $pos['verifier_id'];
                                break;
                            }
                        }
                    }
                    if (!$verifierId) {
                        $verifierId = !empty($lecturers[0]['user_id']) ? (int) $lecturers[0]['user_id'] : 3;
                    }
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

        if (!$hasSigner) {
            $this->respond($request, $response, false, 'Alur tidak valid: Harus terdapat minimal 1 penandatangan.', 422);
            return;
        }

        $userId = (int) Session::get('user_id');

        try {
            $cleanReason = $reason !== '' ? $reason : 'Penyesuaian oleh Staff TU';
            $this->documentModel->customizeApprovalRoute($docId, $userId, $normalizedSteps, $cleanReason);

            $updatedSteps = $this->documentModel->getVerificationSteps($docId);

            $msg = "Alur verifikasi dokumen #{$doc['submission_code']} berhasil diperbarui.";
            Flash::set('info', $msg);

            $this->respond($request, $response, true, $msg, 200, [
                'document_id' => $docId,
                'steps'       => $updatedSteps,
                'is_custom'   => 1,
                'reason'      => $cleanReason,
            ]);
        } catch (\Throwable $e) {
            $this->respond($request, $response, false, 'Gagal menyimpan perubahan alur: ' . $e->getMessage(), 500);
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

        $docStatus = (string) ($doc['status'] ?? '');
        if ($docStatus === 'rejected') {
            $this->respond($request, $response, false, 'Dokumen yang sudah ditolak permanen tidak dapat diubah alurnya.', 422);
            return;
        }
        if ($docStatus === 'revision_needed') {
            $steps = $this->documentModel->getVerificationSteps($docId);
            $hasRejectedApproverStep = false;
            foreach ($steps as $st) {
                if (($st['status'] ?? '') === 'rejected' && ($st['role_type'] ?? '') !== 'staff_tu') {
                    $hasRejectedApproverStep = true;
                    break;
                }
            }
            if (!$hasRejectedApproverStep) {
                $this->respond($request, $response, false, 'Dokumen sedang menunggu revisi dari mahasiswa.', 422);
                return;
            }
        }

        $file = $_FILES['revision_file'] ?? null;
        $note = trim((string) $request->input('revision_note', ''));

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $msg = 'Wajib memilih berkas PDF perbaikan.';
            if ($request->isAjax()) {
                $this->respond($request, $response, false, $msg, 422);
            } else {
                Flash::set('danger', $msg);
                $this->redirect('/staff/queue/detail/' . $docId);
            }
            return;
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'pdf' || (int) ($file['size'] ?? 0) > 10 * 1024 * 1024) {
            $msg = 'Format berkas harus PDF dengan ukuran maksimal 10 MB.';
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

        $userId = (int) Session::get('user_id');
        $processed = 0;

        foreach ($ids as $rawId) {
            $docId = (int) $rawId;
            $doc = $this->documentModel->find($docId);
            if (!$doc || $this->scopeDenied($docId)) continue;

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
        Flash::set('success', $msg);

        $this->respond($request, $response, true, $msg, 200, [
            'processed_count' => $processed,
            'action'          => $action,
        ]);
    }

    /**
     * Helper Respon: JSON jika AJAX / Fetch, Redirect jika form submit HTML biasa
     */
    private function respond(Request $request, Response $response, bool $success, string $message, int $statusCode = 200, array $extra = []): void {
        $isAjax = $request->isAjax();

        if ($isAjax) {
            $response->status($statusCode)->json(array_merge([
                'success' => $success,
                'message' => $message,
            ], $extra));
            return;
        }

        $this->redirect('/staff/queue/needs-review');
    }
}

