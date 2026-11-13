<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;

use App\Models\Document;
use App\Models\User;
use Core\Database;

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
     * Teruskan dokumen ke tahap verifikator / penandatangan berikutnya
     */
    public function forward(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc) {
            $this->respond($request, $response, false, 'Dokumen tidak ditemukan.', 404);
            return;
        }

        $userId = (int) Session::get('user_id');
        $db = Database::getInstance()->getConnection();

        // Tentukan status berikutnya berdasarkan route_type & target_signer_id
        $nextStatus = 'in_verification';
        $currentStep = (int) ($doc['current_step'] ?? 1);
        
        // Cek apakah ada langkah verifikasi lanjutan di verification_steps
        $stmtSteps = $db->prepare("SELECT * FROM verification_steps WHERE document_id = :doc_id ORDER BY step_order ASC");
        $stmtSteps->execute(['doc_id' => $docId]);
        $existingSteps = $stmtSteps->fetchAll();

        if (empty($existingSteps)) {
            // Jika belum ada step, buat step dari approval_routes jika ada
            $typeId = (int) ($doc['document_type_id'] ?? 0);
            $routeStmt = $db->prepare("SELECT * FROM approval_routes WHERE document_type_id = :tid AND role_type != 'staff_tu' ORDER BY step_order ASC");
            $routeStmt->execute(['tid' => $typeId]);
            $routes = $routeStmt->fetchAll();

            if (!empty($routes)) {
                $insStmt = $db->prepare("
                    INSERT INTO verification_steps (document_id, step_order, verifier_id, role_label, action_type, status, created_at)
                    VALUES (:doc_id, :step_order, :verifier_id, :role_label, :action_type, 'pending', NOW())
                ");
                $idx = 1;
                foreach ($routes as $r) {
                    $insStmt->execute([
                        'doc_id'      => $docId,
                        'step_order'  => $idx++,
                        'verifier_id' => !empty($r['assigned_lecturer_id']) ? (int) $r['assigned_lecturer_id'] : (int) ($doc['signer_id'] ?? 1),
                        'role_label'  => $r['role_label'] ?: 'Verifikator',
                        'action_type' => $r['action_type'] ?: 'verify',
                    ]);
                }
            } else {
                $kaprodi = $db->query("SELECT l.id FROM lecturers l JOIN users u ON l.user_id = u.id WHERE u.role = 'verifikator' AND u.is_active = 1 LIMIT 1")->fetch();
                $verifierId = $kaprodi ? (int) $kaprodi['id'] : ((int) ($doc['signer_id'] ?? 1));

                $insStmt = $db->prepare("
                    INSERT INTO verification_steps (document_id, step_order, verifier_id, role_label, action_type, status, created_at)
                    VALUES (:doc_id, 1, :verifier_id, 'Kaprodi', 'verify', 'pending', NOW())
                ");
                $insStmt->execute([
                    'doc_id'      => $docId,
                    'verifier_id' => $verifierId,
                ]);
            }
            $currentStep = 1;
        } else {
            $currentStep++;
        }

        // Update dokumen
        $this->documentModel->update($docId, [
            'status'       => $nextStatus,
            'current_step' => $currentStep,
            'rejection_reason' => null,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        // Catat di audit_logs
        $this->logAction($userId, $docId, 'FORWARD_DOCUMENT', "Dokumen #{$doc['submission_code']} berhasil diperiksa dan diteruskan ke tahap verifikasi.");

        $msg = "Dokumen #{$doc['submission_code']} berhasil diteruskan ke verifikator.";
        Flash::set('success', $msg);

        $this->respond($request, $response, true, $msg, 200, [
            'document_id' => $docId,
            'new_status'  => $nextStatus,
        ]);
    }

    /**
     * Tolak atau kembalikan dokumen untuk revisi dengan alasan penolakan
     */
    public function reject(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc) {
            $this->respond($request, $response, false, 'Dokumen tidak ditemukan.', 404);
            return;
        }

        $reason = trim((string) $request->input('rejection_reason', ''));
        $rejectType = (string) $request->input('reject_type', 'revision_needed'); // 'revision_needed' or 'rejected'

        if ($reason === '') {
            $this->respond($request, $response, false, 'Alasan penolakan / catatan revisi wajib diisi.', 422);
            return;
        }

        $newStatus = in_array($rejectType, ['rejected', 'revision_needed'], true) ? $rejectType : 'revision_needed';
        $userId = (int) Session::get('user_id');

        $this->documentModel->update($docId, [
            'status'           => $newStatus,
            'rejection_reason' => $reason,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);

        $logLabel = ($newStatus === 'rejected') ? 'REJECT_DOCUMENT' : 'REQUEST_REVISION';
        $this->logAction($userId, $docId, $logLabel, "Dokumen #{$doc['submission_code']} dinyatakan {$newStatus} dengan catatan: {$reason}");

        $msg = ($newStatus === 'rejected')
            ? "Dokumen #{$doc['submission_code']} telah ditolak."
            : "Dokumen #{$doc['submission_code']} telah dikembalikan untuk revisi mahasiswa.";

        Flash::set('warning', $msg);

        $this->respond($request, $response, true, $msg, 200, [
            'document_id' => $docId,
            'new_status'  => $newStatus,
            'reason'      => $reason,
        ]);
    }

    /**
     * Ubah rantai alur verifikator atau penandatangan dokumen
     */
    public function changeRoute(Request $request, Response $response, string $id): void {
        $docId = (int) $id;
        $doc = $this->documentModel->find($docId);

        if (!$doc) {
            $this->respond($request, $response, false, 'Dokumen tidak ditemukan.', 404);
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

        // Ambil data dosen untuk resolusi nama & verifier_id jika belum terisi
        $db = Database::getInstance()->getConnection();
        $lecturers = $db->query("SELECT id, name, position FROM lecturers")->fetchAll();
        $lecturerMapByName = [];
        $lecturerMapByRole = [
            'kaprodi' => 1,
            'kajur'   => 2,
            'sekjur'  => 4,
            'koor prodi' => 1,
            'dosen pembimbing' => 3,
            'dosen penguji' => 3,
        ];
        foreach ($lecturers as $lec) {
            $lecturerMapByName[strtolower(trim($lec['name']))] = (int) $lec['id'];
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
                if (!$verifierId) {
                    $lowerRole = strtolower($roleLabel);
                    foreach ($lecturerMapByRole as $key => $vId) {
                        if (str_contains($lowerRole, $key)) {
                            $verifierId = $vId;
                            break;
                        }
                    }
                    if (!$verifierId) {
                        $verifierId = 1; // Default ke dosen/pejabat pertama
                    }
                }

                $normalizedSteps[] = [
                    'step_order'  => $order++,
                    'verifier_id' => $verifierId,
                    'role_label'  => $roleLabel,
                    'action_type' => $actionType,
                    'status'      => 'pending',
                ];
            }
        }

        if (!$hasSigner) {
            $this->respond($request, $response, false, 'Alur tidak valid: Harus terdapat minimal 1 penandatangan.', 422);
            return;
        }

        $userId = (int) Session::get('user_id');

        try {
            $db->beginTransaction();

            // Hapus langkah pending sebelumnya untuk dokumen ini
            $delStmt = $db->prepare("DELETE FROM verification_steps WHERE document_id = :doc_id AND status = 'pending'");
            $delStmt->execute(['doc_id' => $docId]);

            // Masukkan langkah-langkah alur baru
            $insStmt = $db->prepare("
                INSERT INTO verification_steps (document_id, step_order, verifier_id, role_label, action_type, status, created_at, updated_at)
                VALUES (:doc_id, :step_order, :verifier_id, :role_label, :action_type, 'pending', NOW(), NOW())
            ");

            foreach ($normalizedSteps as $nStep) {
                $insStmt->execute([
                    'doc_id'      => $docId,
                    'step_order'  => $nStep['step_order'],
                    'verifier_id' => $nStep['verifier_id'],
                    'role_label'  => $nStep['role_label'],
                    'action_type' => $nStep['action_type'],
                ]);
            }

            // Tentukan target signer baru dari langkah pertama yang bertipe 'sign'
            $newSignerId = null;
            foreach ($normalizedSteps as $nStep) {
                if ($nStep['action_type'] === 'sign' && !empty($nStep['verifier_id'])) {
                    $newSignerId = $nStep['verifier_id'];
                    break;
                }
            }

            // Update dokumen
            $cleanReason = $reason !== '' ? $reason : 'Penyesuaian oleh Staff TU';
            $updateData = [
                'is_route_customized' => 1,
                'notes'               => ($doc['notes'] ? $doc['notes'] . "\n" : '') . "[Alur Diubah]: " . $cleanReason,
                'updated_at'          => date('Y-m-d H:i:s'),
            ];
            if ($newSignerId) {
                $updateData['signer_id'] = $newSignerId;
            }
            $this->documentModel->update($docId, $updateData);

            // Audit log
            $stepDesc = implode(' -> ', array_map(function ($s) {
                return $s['role_label'] . ' (' . ($s['action_type'] === 'sign' ? 'Tanda Tangan' : 'ACC') . ')';
            }, $normalizedSteps));

            $this->logAction($userId, $docId, 'CHANGE_ROUTE', "Alur verifikasi dokumen #{$doc['submission_code']} disesuaikan: {$stepDesc}. Alasan: {$cleanReason}");

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->respond($request, $response, false, 'Gagal menyimpan perubahan alur: ' . $e->getMessage(), 500);
            return;
        }

        // Ambil data langkah yang baru untuk respons
        $updatedSteps = $this->documentModel->getVerificationSteps($docId);

        $msg = "Alur verifikasi dokumen #{$doc['submission_code']} berhasil diperbarui.";
        Flash::set('info', $msg);

        $this->respond($request, $response, true, $msg, 200, [
            'document_id' => $docId,
            'steps'       => $updatedSteps,
            'is_custom'   => 1,
            'reason'      => $cleanReason,
        ]);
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
            if (!$doc) continue;

            if ($action === 'forward') {
                $this->documentModel->update($docId, [
                    'status'       => 'in_verification',
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
                $this->logAction($userId, $docId, 'BATCH_FORWARD', "Dokumen #{$doc['submission_code']} diteruskan dalam aksi massal.");
                $processed++;
            } elseif ($action === 'reject') {
                $reason = trim((string) $request->input('rejection_reason', 'Ditolak / diminta revisi dalam peninjauan massal.'));
                $this->documentModel->update($docId, [
                    'status'           => 'revision_needed',
                    'rejection_reason' => $reason,
                    'updated_at'       => date('Y-m-d H:i:s'),
                ]);
                $this->logAction($userId, $docId, 'BATCH_REVISION', "Dokumen #{$doc['submission_code']} diminta revisi massal: {$reason}");
                $processed++;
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
     * Pencatat audit_logs
     */
    private function logAction(int $userId, int $docId, string $action, string $description): void {
        try {
            $db = Database::getInstance()->getConnection();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $stmt = $db->prepare("INSERT INTO audit_logs (user_id, document_id, action, description, ip_address) VALUES (:u, :d, :a, :desc, :ip)");
            $stmt->execute([
                'u'    => $userId,
                'd'    => $docId,
                'a'    => $action,
                'desc' => $description,
                'ip'   => $ip,
            ]);
        } catch (\Throwable $e) {
            // Abaikan kesalahan log jika kolom opsional berbeda
        }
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
