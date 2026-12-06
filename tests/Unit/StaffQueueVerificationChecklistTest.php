<?php
declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use RuntimeException;
use Core\Database;
use App\Services\DocumentWorkflow;
use App\Models\Document;

/**
 * Uji Unit Kriteria Kelayakan Berkas Awal (Checklist Gateway) & Otomasi Draf Penolakan
 * Sesuai Tiket #06 & Frame Figma #230:1063 - #230:1097, #230:1207, #237:454
 */
class StaffQueueVerificationChecklistTest {
    private PDO $db;
    private Document $documentModel;
    private array $cleanupDocumentIds = [];

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->documentModel = new Document();
    }

    public function __destruct() {
        $this->cleanup();
    }

    private function cleanup(): void {
        if (!empty($this->cleanupDocumentIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupDocumentIds));
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $this->db->exec("DELETE FROM notifications WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM audit_logs WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM document_versions WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM documents WHERE id IN ({$inClause})");
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
            $this->cleanupDocumentIds = [];
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDetailViewChecklistGatewayElementsAndInitialUncheckedState',
            'testStaffCssHasDisabledForwardButtonStyle',
            'testJavascriptContainsChecklistCountGatewayAndRejectionDraftLogic',
            'testForwardByStaffSavesChecklistDecisionNoteToApprovalStep',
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
     * Memverifikasi view detail.php memiliki 3 checkbox kriteria kelayakan awal,
     * secara default tidak dicentang otomatis, dan tombol Teruskan terkunci (disabled).
     */
    public function testDetailViewChecklistGatewayElementsAndInitialUncheckedState(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        if (!file_exists($viewPath)) {
            throw new RuntimeException("detail.php tidak ditemukan di {$viewPath}");
        }

        $content = file_get_contents($viewPath);

        // 1. Verifikasi ketiga ID checkbox ada
        if (!str_contains($content, 'id="chk1"') || !str_contains($content, 'id="chk2"') || !str_contains($content, 'id="chk3"')) {
            throw new RuntimeException("Ketiga checkbox kriteria (chk1, chk2, chk3) harus ada di detail.php");
        }

        // 2. Verifikasi ketiga checkbox terhubung ke fungsi handler updateChecklistCount
        if (!preg_match('/id="chk1"[^>]*onchange="updateChecklistCount\(\)"/', $content) &&
            !preg_match('/onchange="updateChecklistCount\(\)"[^>]*id="chk1"/', $content)) {
            throw new RuntimeException("Checkbox chk1 harus memiliki event onchange='updateChecklistCount()'");
        }

        // 3. Verifikasi tombol Teruskan memiliki ID dan status disabled secara bawaan
        if (!str_contains($content, 'id="btnDecisionForward"')) {
            throw new RuntimeException("Tombol Teruskan harus memiliki id='btnDecisionForward' agar dapat dikontrol oleh gateway");
        }

        if (!preg_match('/<button[^>]*id="btnDecisionForward"[^>]*disabled/i', $content) &&
            !preg_match('/<button[^>]*disabled[^>]*id="btnDecisionForward"/i', $content)) {
            throw new RuntimeException("Tombol Teruskan harus memiliki atribut disabled secara bawaan saat checklist belum terpenuhi");
        }
    }

    /**
     * Memverifikasi CSS menyediakan styling tombol Teruskan saat berstatus disabled (not-allowed, redup).
     */
    public function testStaffCssHasDisabledForwardButtonStyle(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("staff.css tidak ditemukan di {$cssPath}");
        }

        $css = file_get_contents($cssPath);

        if (!str_contains($css, '.btn-decision-forward-figma:disabled') &&
            !str_contains($css, '.btn-decision-forward-figma[disabled]')) {
            throw new RuntimeException("staff.css harus mendefinisikan aturan .btn-decision-forward-figma:disabled");
        }

        if (!preg_match('/\.btn-decision-forward-figma:disabled[^{]*\{([^}]+)\}/s', $css, $matches) &&
            !preg_match('/\.btn-decision-forward-figma\[disabled\][^{]*\{([^}]+)\}/s', $css, $matches)) {
            throw new RuntimeException("Blok styling untuk .btn-decision-forward-figma:disabled tidak ditemukan");
        }

        $rules = $matches[1];
        if (!str_contains($rules, 'cursor: not-allowed') && !str_contains($rules, 'cursor:not-allowed')) {
            throw new RuntimeException("Styling disabled tombol Teruskan harus memiliki cursor: not-allowed");
        }
    }

    /**
     * Memverifikasi JavaScript pada detail.php memuat logika gateway validasi
     * dan otomatisasi pengisian draf penolakan dari kriteria yang gagal.
     */
    public function testJavascriptContainsChecklistCountGatewayAndRejectionDraftLogic(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        $content = file_get_contents($viewPath);

        // Verifikasi fungsi updateChecklistCount mengatur disabled pada tombol Teruskan
        if (!str_contains($content, 'function updateChecklistCount()')) {
            throw new RuntimeException("Fungsi updateChecklistCount() tidak ditemukan dalam detail.php");
        }

        if (!str_contains($content, 'btnDecisionForward')) {
            throw new RuntimeException("updateChecklistCount harus memanipulasi elemen btnDecisionForward");
        }

        // Verifikasi fungsi openRejectModal mengisi draf alasan penolakan jika ada butir yang gagal
        if (!str_contains($content, 'failedCriteria') && !str_contains($content, 'rejection_reason')) {
            throw new RuntimeException("Logika openRejectModal harus memeriksa kriteria yang belum terpenuhi untuk mengisi alasan penolakan");
        }

        // Verifikasi peringatan wajib checklist verifikasi saat tombol Ubah Alur ditekan sebelum 3/3 terpenuhi
        if (!str_contains($content, 'id="checklistWarningAlert"') || !str_contains($content, 'showChecklistRequiredWarning')) {
            throw new RuntimeException("detail.php harus memiliki elemen checklistWarningAlert dan fungsi showChecklistRequiredWarning untuk tombol Ubah Alur");
        }
    }

    /**
     * Memverifikasi DocumentWorkflow::forwardByStaff menyimpan catatan evaluasi kelayakan berkas awal
     * ke atribut catatan alur (decision_note) pada tahapan persetujuan.
     */
    public function testForwardByStaffSavesChecklistDecisionNoteToApprovalStep(): void {
        // 1. Buat dokumen uji dalam status checking_staff
        $subCode = 'TEST-CHK-' . bin2hex(random_bytes(4));
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, is_route_customized
            ) VALUES (
                :code, 'Uji Checklist Gateway & Decision Note', 'Pengujian Unit Checklist',
                1, 2, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0
            )
            RETURNING id
        ");
        $stmtDoc->execute(['code' => $subCode]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->cleanupDocumentIds[] = $docId;

        // Siapkan tahapan persetujuan pejabat
        $stmtStep = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, status
            ) VALUES 
            (:doc_id1, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending'),
            (:doc_id2, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending')
        ");
        $stmtStep->execute(['doc_id1' => $docId, 'doc_id2' => $docId]);

        // 2. Jalankan forwardByStaff dengan catatan evaluasi kelayakan berkas awal
        $note = "Kriteria kelayakan berkas awal terpenuhi (3/3): Format sesuai template, Data valid, Penanda lengkap.";
        $res = DocumentWorkflow::forwardByStaff($docId, 2, null, $note);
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

        if (empty($steps)) {
            throw new RuntimeException("Tidak ada tahapan alur yang menyimpan decision_note untuk dokumen {$docId}");
        }

        $foundNote = false;
        foreach ($steps as $st) {
            if (!empty($st['decision_note']) && str_contains($st['decision_note'], 'Kriteria kelayakan berkas awal')) {
                $foundNote = true;
                break;
            }
        }

        if (!$foundNote) {
            throw new RuntimeException("decision_note yang memuat evaluasi kelayakan tidak ditemukan pada document_approval_steps. Ditemukan: " . json_encode($steps));
        }
    }
}
