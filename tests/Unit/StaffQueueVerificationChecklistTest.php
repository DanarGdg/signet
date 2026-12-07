<?php
declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use RuntimeException;
use Core\Database;
use App\Services\DocumentWorkflow;
use App\Models\Document;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Uji Unit Kriteria Kelayakan Berkas Awal (Checklist Gateway) & Otomasi Draf Penolakan
 * Sesuai Tiket #06 & Frame Figma #230:1063 - #230:1097, #230:1207, #237:454
 */
class StaffQueueVerificationChecklistTest {
    private PDO $db;
    private Document $documentModel;
    private array $cleanupDocumentIds = [];
    private array $cleanupFiles = [];

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->documentModel = new Document();
    }

    public function __destruct() {
        $this->cleanup();
    }

    private function cleanup(): void {
        if (!empty($this->cleanupDocumentIds)) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocumentIds);
            $this->cleanupDocumentIds = [];
        }
        foreach ($this->cleanupFiles as $file) {
            if (is_string($file) && $file !== '' && file_exists($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    private function createTestPdfWithMarker(string $marker = '{{ttd_kajur}}'): string {
        $rel = 'storage/uploads/documents/test_chk_' . bin2hex(random_bytes(4)) . '.pdf';
        $abs = BASE_PATH . '/public/' . $rel;
        if (!is_dir(dirname($abs))) {
            mkdir(dirname($abs), 0755, true);
        }
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $outEsc = str_replace('\\', '/', $abs);
        $markerJson = json_encode($marker, JSON_UNESCAPED_UNICODE);
        $js = <<<JS
const fs = require('fs');
const { PDFDocument, StandardFonts } = require('{$pdfLibPath}');
(async () => {
    const doc = await PDFDocument.create();
    const page = doc.addPage([595, 842]);
    const font = await doc.embedFont(StandardFonts.Helvetica);
    page.drawText('Dokumen Uji Checklist', { x: 60, y: 760, size: 11, font });
    page.drawText({$markerJson}, { x: 100, y: 620, size: 11, font });
    fs.writeFileSync('{$outEsc}', await doc.save());
})().catch((err) => { console.error(err); process.exit(1); });
JS;
        $tmpJs = BASE_PATH . '/storage/.tmp_chk_pdf_' . bin2hex(random_bytes(4)) . '.cjs';
        file_put_contents($tmpJs, $js);
        try {
            exec('node ' . escapeshellarg($tmpJs) . ' 2>&1', $lines, $exitCode);
            if ($exitCode !== 0) {
                throw new RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $lines));
            }
        } finally {
            @unlink($tmpJs);
        }
        $this->cleanupFiles[] = $abs;
        return $rel;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDetailViewHasNoInlineChecklistAndForwardButtonIsEnabled',
            'testStaffCssHasDisabledForwardSubmitButtonStyle',
            'testJavascriptContainsModalChecklistGatewayResetAndCleanRejectModal',
            'testForwardByStaffSavesChecklistDecisionNoteAndEligibilityAuditLog',
            'testForwardEndpointRejectsIncompleteEligibilityCriteria',
            'testForwardEndpointAcceptsCompleteEligibilityCriteriaAndLogsAudit',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        $this->cleanup();
        return $results;
    }

    /**
     * Memverifikasi detail.php tidak lagi merender kartu inline Kriteria Kelayakan Berkas Awal,
     * tombol Teruskan utama aktif sejak awal, dan forward-modal.php memuat 3 checkbox + catatan pemeriksa
     * serta tombol kirim Teruskan terkunci (disabled) secara bawaan.
     */
    public function testDetailViewHasNoInlineChecklistAndForwardButtonIsEnabled(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        $modalPath = BASE_PATH . '/app/Views/staff/document-queue/modals/forward-modal.php';
        if (!file_exists($viewPath) || !file_exists($modalPath)) {
            throw new RuntimeException("detail.php atau forward-modal.php tidak ditemukan.");
        }

        $detailContent = file_get_contents($viewPath);
        $modalContent = file_get_contents($modalPath);

        // 1. Kartu inline checklist tidak lagi ada di detail.php
        if (str_contains($detailContent, 'id="checklistCard"') || str_contains($detailContent, 'id="checklistWarningAlert"')) {
            throw new RuntimeException("Kartu inline #checklistCard dan #checklistWarningAlert harus dihapus dari detail.php");
        }

        // 2. Tombol Teruskan utama (#btnDecisionForward) aktif sejak halaman dimuat (tidak disabled)
        if (!str_contains($detailContent, 'id="btnDecisionForward"')) {
            throw new RuntimeException("Tombol Teruskan harus memiliki id='btnDecisionForward'");
        }
        if (preg_match('/<button[^>]*id="btnDecisionForward"[^>]*\bdisabled\b/i', $detailContent) ||
            preg_match('/<button[^>]*\bdisabled\b[^>]*id="btnDecisionForward"/i', $detailContent)) {
            throw new RuntimeException("Tombol #btnDecisionForward tidak boleh memiliki atribut disabled secara bawaan");
        }

        // 3. Ketiga checkbox kriteria, badge, dan catatan pemeriksa ada di forward-modal.php
        if (!str_contains($modalContent, 'Kriteria Kelayakan Berkas Awal')) {
            throw new RuntimeException("forward-modal.php harus memuat bagian Kriteria Kelayakan Berkas Awal");
        }
        if (!str_contains($modalContent, 'id="chk1"') || !str_contains($modalContent, 'id="chk2"') || !str_contains($modalContent, 'id="chk3"')) {
            throw new RuntimeException("Ketiga checkbox kriteria (chk1, chk2, chk3) harus ada di forward-modal.php");
        }
        if (!str_contains($modalContent, 'id="checklistBadge"') || !str_contains($modalContent, 'id="inspectorNotes"')) {
            throw new RuntimeException("forward-modal.php harus memuat #checklistBadge dan #inspectorNotes");
        }

        // 4. Tombol kirim Teruskan di dalam modal (#btnSubmitForward) harus disabled secara bawaan
        if (!preg_match('/<button[^>]*id="btnSubmitForward"[^>]*\bdisabled\b/i', $modalContent) &&
            !preg_match('/<button[^>]*\bdisabled\b[^>]*id="btnSubmitForward"/i', $modalContent)) {
            throw new RuntimeException("Tombol #btnSubmitForward di dalam modal harus memiliki atribut disabled secara bawaan");
        }
    }

    /**
     * Memverifikasi CSS menyediakan styling tombol kirim modal saat berstatus disabled (not-allowed, redup).
     */
    public function testStaffCssHasDisabledForwardSubmitButtonStyle(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("staff.css tidak ditemukan di {$cssPath}");
        }

        $css = file_get_contents($cssPath);

        if (!preg_match('/\.btn-staff-submit-primary:disabled[^{]*\{([^}]+)\}/s', $css, $matches)) {
            throw new RuntimeException("Blok styling untuk .btn-staff-submit-primary:disabled tidak ditemukan di staff.css");
        }

        $rules = $matches[1];
        if (!str_contains($rules, 'cursor: not-allowed') && !str_contains($rules, 'cursor:not-allowed')) {
            throw new RuntimeException("Styling disabled tombol kirim modal harus memiliki cursor: not-allowed");
        }
    }

    /**
     * Memverifikasi JavaScript pada detail.php mengontrol #btnSubmitForward melalui checklist modal,
     * mereset status centang saat openForwardModal, membebaskan Ubah Alur, dan memutus dependensi openRejectModal.
     */
    public function testJavascriptContainsModalChecklistGatewayResetAndCleanRejectModal(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        $content = file_get_contents($viewPath);

        // 1. updateEligibilityCriteriaCount / updateChecklistCount mengontrol btnSubmitForward
        if (!str_contains($content, 'function updateChecklistCount()')) {
            throw new RuntimeException("Fungsi updateChecklistCount() tidak ditemukan dalam detail.php");
        }
        if (!preg_match('/function\s+updateEligibilityCriteriaCount\s*\([^)]*\)\s*\{[\s\S]*btnSubmitForward/s', $content)) {
            throw new RuntimeException("updateEligibilityCriteriaCount() harus mengontrol tombol #btnSubmitForward di dalam modal");
        }

        // 2. openForwardModal mereset chk1, chk2, chk3 dan inspectorNotes
        if (!preg_match('/function\s+openForwardModal\s*\([^)]*\)\s*\{[\s\S]*chk1[\s\S]*\.checked\s*=\s*false/s', $content)) {
            throw new RuntimeException("openForwardModal() harus mereset status centang chk1..chk3 ke false setiap kali modal dibuka");
        }

        // 3. startForwardFlow tidak boleh memblokir berdasarkan checklistWarningAlert atau chk1..chk3
        if (str_contains($content, 'showChecklistRequiredWarning')) {
            throw new RuntimeException("showChecklistRequiredWarning() harus dihapus karena Ubah Alur dan Teruskan tidak lagi diblokir checklist inline");
        }

        // 4. openRejectModal tidak boleh bergantung pada chk1/chk2/chk3 atau failedCriteria
        if (preg_match('/function\s+openRejectModal\s*\([^)]*\)\s*\{[\s\S]*?(?:chk1|chk2|chk3|failedCriteria)/s', $content)) {
            throw new RuntimeException("openRejectModal() tidak boleh bergantung pada chk1/chk2/chk3 atau failedCriteria");
        }
    }

    /**
     * Memverifikasi DocumentWorkflow::forwardByStaff menyimpan catatan evaluasi kelayakan berkas awal
     * ke decision_note dan mencatat konfirmasi kelayakan beserta catatan pemeriksa ke audit_logs.
     */
    public function testForwardByStaffSavesChecklistDecisionNoteAndEligibilityAuditLog(): void {
        $pdfRel = $this->createTestPdfWithMarker('{{ttd_kajur}}');

        // 1. Buat dokumen uji dalam status checking_staff
        $subCode = 'TEST-CHK-' . bin2hex(random_bytes(4));
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, is_route_customized, file_path
            ) VALUES (
                :code, 'Uji Checklist Gateway & Decision Note', 'Pengujian Unit Checklist',
                1, 2, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0, :file_path
            )
            RETURNING id
        ");
        $stmtDoc->execute([
            'code'      => $subCode,
            'file_path' => $pdfRel,
        ]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->cleanupDocumentIds[] = $docId;

        // Siapkan tahapan persetujuan pejabat (sesuai marker {{ttd_kajur}} atau {{ttd}} di test_draft.pdf)
        $stmtStep = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status
            ) VALUES 
            (:doc_id1, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending'),
            (:doc_id2, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_kajur}}', 'pending')
        ");
        $stmtStep->execute(['doc_id1' => $docId, 'doc_id2' => $docId]);

        // 2. Jalankan forwardByStaff dengan catatan evaluasi & konfirmasi 3/3 kriteria kelayakan
        $note = "Format tanggal sudah dirapikan.";
        $criteria = ['template_format', 'applicant_data', 'system_markers'];
        $res = DocumentWorkflow::forwardByStaff($docId, 2, null, $note, $criteria);
        if (!$res) {
            throw new RuntimeException("forwardByStaff gagal dieksekusi");
        }

        // 3. Verifikasi decision_note tersimpan pada tahapan alur (document_approval_steps)
        $stmtCheck = $this->db->prepare("
            SELECT * FROM document_approval_steps
            WHERE document_id = :doc_id AND (role_type = 'staff_tu' OR decision_note IS NOT NULL)
        ");
        $stmtCheck->execute(['doc_id' => $docId]);
        $steps = $stmtCheck->fetchAll(PDO::FETCH_ASSOC);

        $foundNote = false;
        foreach ($steps as $st) {
            if (!empty($st['decision_note']) && str_contains($st['decision_note'], 'Format tanggal sudah dirapikan')) {
                $foundNote = true;
                break;
            }
        }
        if (!$foundNote) {
            throw new RuntimeException("decision_note tidak ditemukan pada document_approval_steps. Ditemukan: " . json_encode($steps));
        }

        // 4. Verifikasi Log Audit mencatat konfirmasi kelayakan & catatan pemeriksa
        $stmtAudit = $this->db->prepare("
            SELECT action, description, changes_json
            FROM audit_logs
            WHERE document_id = :doc_id AND action = 'FORWARD_DOCUMENT'
            ORDER BY id DESC LIMIT 1
        ");
        $stmtAudit->execute(['doc_id' => $docId]);
        $audit = $stmtAudit->fetch(PDO::FETCH_ASSOC);
        if (!$audit) {
            throw new RuntimeException("Entri audit_logs FORWARD_DOCUMENT tidak ditemukan untuk dokumen {$docId}");
        }
        if (!str_contains((string) ($audit['description'] ?? ''), 'Kriteria Kelayakan Berkas Awal')) {
            throw new RuntimeException("Deskripsi audit_logs harus mencatat konfirmasi Kriteria Kelayakan Berkas Awal. Got: " . ($audit['description'] ?? ''));
        }
        $changes = json_decode((string) ($audit['changes_json'] ?? '{}'), true);
        if (!is_array($changes) || count($changes['eligibility_criteria'] ?? []) !== 3) {
            throw new RuntimeException("changes_json pada audit_logs harus menyimpan 3 eligibility_criteria. Got: " . ($audit['changes_json'] ?? ''));
        }
    }

    /**
     * Memverifikasi endpoint DocumentActionController::forward() menolak permintaan
     * jika Kriteria Kelayakan Berkas Awal tidak dikirim lengkap 3/3 (HTTP 422).
     */
    public function testForwardEndpointRejectsIncompleteEligibilityCriteria(): void {
        $pdfRel = $this->createTestPdfWithMarker('{{ttd_kajur}}');
        $subCode = 'TEST-FWD-VAL-' . bin2hex(random_bytes(4));
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, is_route_customized, file_path
            ) VALUES (
                :code, 'Uji Validasi Endpoint Teruskan', 'Pengujian Validasi Server',
                1, 2, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0, :file_path
            )
            RETURNING id
        ");
        $stmtDoc->execute(['code' => $subCode, 'file_path' => $pdfRel]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->cleanupDocumentIds[] = $docId;

        $stmtStep = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status
            ) VALUES 
            (:doc_id1, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending'),
            (:doc_id2, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_kajur}}', 'pending')
        ");
        $stmtStep->execute(['doc_id1' => $docId, 'doc_id2' => $docId]);

        $invalidPayloads = [
            'empty' => [],
            'partial_2_of_3' => ['template_format', 'applicant_data'],
            'duplicate_3' => ['template_format', 'template_format', 'template_format'],
        ];

        foreach ($invalidPayloads as $label => $criteria) {
            $postJson = json_encode([
                'forward_note' => 'Catatan uji ' . $label,
                'eligibility_criteria' => $criteria,
            ]);
            $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = json_decode('{$postJson}', true);
\\App\\Helpers\\Session::set('user_id', 2);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->forward(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_t04_fwd_inv_');

            $json = json_decode(trim($res['stdout']), true);
            if (!is_array($json) || ($json['success'] ?? true) !== false || !str_contains($res['stderr'], 'HTTP_CODE=422')) {
                throw new RuntimeException("Payload '{$label}' harus ditolak HTTP 422 oleh forward(). Out: {$res['stdout']} Err: {$res['stderr']}");
            }
            $status = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
            if ($status !== 'checking_staff') {
                throw new RuntimeException("Status dokumen tidak boleh berubah saat validasi gagal (got '{$status}').");
            }
        }
    }

    /**
     * Memverifikasi endpoint DocumentActionController::forward() menerima konfirmasi 3/3 kriteria,
     * meneruskan dokumen ke in_verification, dan mencatat konfirmasi kelayakan + catatan ke Log Audit.
     */
    public function testForwardEndpointAcceptsCompleteEligibilityCriteriaAndLogsAudit(): void {
        $pdfRel = $this->createTestPdfWithMarker('{{ttd_kajur}}');
        $subCode = 'TEST-FWD-OK-' . bin2hex(random_bytes(4));
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, is_route_customized, file_path
            ) VALUES (
                :code, 'Uji Sukses Endpoint Teruskan', 'Pengujian Sukses Server',
                1, 2, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0, :file_path
            )
            RETURNING id
        ");
        $stmtDoc->execute(['code' => $subCode, 'file_path' => $pdfRel]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->cleanupDocumentIds[] = $docId;

        $stmtStep = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status
            ) VALUES 
            (:doc_id1, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending'),
            (:doc_id2, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_kajur}}', 'pending')
        ");
        $stmtStep->execute(['doc_id1' => $docId, 'doc_id2' => $docId]);

        $postJson = json_encode([
            'forward_note' => 'Berkas rapi sesuai SOP',
            'eligibility_criteria' => ['template_format', 'applicant_data', 'system_markers'],
        ]);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = json_decode('{$postJson}', true);
\\App\\Helpers\\Session::set('user_id', 2);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->forward(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_t04_fwd_ok_');

        $json = json_decode(trim($res['stdout']), true);
        if (!is_array($json) || ($json['success'] ?? false) !== true || !str_contains($res['stderr'], 'HTTP_CODE=200')) {
            throw new RuntimeException("forward() harus sukses HTTP 200 dengan 3/3 kriteria lengkap. Out: {$res['stdout']} Err: {$res['stderr']}");
        }

        $status = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
        if ($status !== 'in_verification') {
            throw new RuntimeException("Status dokumen harus berubah ke 'in_verification' (got '{$status}').");
        }

        $stmtAudit = $this->db->prepare("
            SELECT description, changes_json
            FROM audit_logs
            WHERE document_id = :doc_id AND action = 'FORWARD_DOCUMENT'
            ORDER BY id DESC LIMIT 1
        ");
        $stmtAudit->execute(['doc_id' => $docId]);
        $audit = $stmtAudit->fetch(PDO::FETCH_ASSOC);
        if (!$audit) {
            throw new RuntimeException("Log Audit FORWARD_DOCUMENT harus tercatat.");
        }
        $desc = (string) ($audit['description'] ?? '');
        if (!str_contains($desc, 'Kriteria Kelayakan Berkas Awal') || !str_contains($desc, 'Berkas rapi sesuai SOP')) {
            throw new RuntimeException("Deskripsi Log Audit harus mencatat kelayakan dan catatan pemeriksa. Got: {$desc}");
        }
        $changes = json_decode((string) ($audit['changes_json'] ?? '{}'), true);
        if (!is_array($changes) || count($changes['eligibility_criteria'] ?? []) !== 3) {
            throw new RuntimeException("changes_json Log Audit harus memuat 3 eligibility_criteria. Got: " . ($audit['changes_json'] ?? ''));
        }
    }
}
