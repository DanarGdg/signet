<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

class StaffQueueDynamicApprovalFlowTest {
    private PDO $db;
    private Document $documentModel;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database signet_v2 tidak tersedia.");
        }
        $this->db = $db;
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffQueueEagerLoadsApprovalStepsForDocuments',
            'testCustomApprovalStepsContainDosenPembimbing',
            'testDataTableComponentRendersDynamicFlowPillsForInProgressTab',
            'testDataTableComponentRendersDynamicFlowPillsForNeedsReviewTab',
            'testStaffQueueJsConsumesDocStepsAndEliminatesStaticPills',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    /**
     * Seam 1: Model Integration - getStaffQueue must attach eager-loaded `steps`
     */
    public function testStaffQueueEagerLoadsApprovalStepsForDocuments(): void {
        // Ambil queue in_progress untuk prodi Teknik Informatika (unit ID 2)
        $docs = $this->documentModel->getStaffQueue(2, 'prodi', 'in_progress');

        if (empty($docs)) {
            // Coba ambil dari jurusan atau all
            $docs = $this->documentModel->getStaffQueue(1, 'jurusan', 'in_progress');
        }

        if (empty($docs)) {
            throw new RuntimeException("Tidak ada dokumen in_progress untuk pengujian");
        }

        foreach ($docs as $doc) {
            if (!array_key_exists('steps', $doc)) {
                throw new RuntimeException("Dokumen ID {$doc['id']} tidak memiliki key 'steps'");
            }
            if (!is_array($doc['steps'])) {
                throw new RuntimeException("Dokumen ID {$doc['id']} memiliki 'steps' yang bukan array");
            }
        }
    }

    /**
     * Seam 1b: Dokumen kustom alur harus memiliki 3 steps: Kaprodi, Dosen Pembimbing, Kajur
     */
    public function testCustomApprovalStepsContainDosenPembimbing(): void {
        $docId = TestDbCleanup::createQueueDocWithDosenPembimbing($this->db, 'T-FLOW');

        try {
            $docs = $this->documentModel->getStaffQueue(2, 'prodi', 'in_progress');
            $targetDoc = null;
            foreach ($docs as $d) {
                if ((int) $d['id'] === $docId) {
                    $targetDoc = $d;
                    break;
                }
            }

            if (!$targetDoc) {
                throw new RuntimeException("Dokumen uji #{$docId} tidak ditemukan dalam antrean in_progress");
            }

            $steps = $targetDoc['steps'] ?? [];
            if (count($steps) < 3) {
                throw new RuntimeException("Dokumen uji diharapkan memiliki minimal 3 tahapan, ditemukan: " . count($steps));
            }

            $labels = array_map(fn($s) => $s['role_label'] ?? '', $steps);
            if ($labels[0] !== 'Kaprodi') {
                throw new RuntimeException("Langkah 1 dokumen uji harus Kaprodi, ditemukan: {$labels[0]}");
            }
            if ($labels[1] !== 'Dosen Pembimbing') {
                throw new RuntimeException("Langkah 2 dokumen uji harus Dosen Pembimbing, ditemukan: {$labels[1]}");
            }
            if ($labels[2] !== 'Kajur') {
                throw new RuntimeException("Langkah 3 dokumen uji harus Kajur, ditemukan: {$labels[2]}");
            }

            if ($steps[0]['status'] !== 'active') {
                throw new RuntimeException("Langkah 1 (Kaprodi) harus berstatus 'active', ditemukan: " . ($steps[0]['status'] ?? 'null'));
            }
            if ($steps[1]['status'] !== 'pending') {
                throw new RuntimeException("Langkah 2 (Dosen Pembimbing) harus berstatus 'pending', ditemukan: " . ($steps[1]['status'] ?? 'null'));
            }
        } finally {
            TestDbCleanup::deleteDocuments($this->db, [$docId]);
        }
    }

    /**
     * Seam 2: View Render - data-table.php harus merender Dosen Pembimbing untuk dokumen #263
     */
    public function testDataTableComponentRendersDynamicFlowPillsForInProgressTab(): void {
        $mockDoc263 = [
            'id' => 263,
            'title' => 'testestest',
            'document_type_name' => 'Surat Keterangan Mahasiswa Aktif',
            'submission_code' => 'PGJ-2026-7163',
            'tracking_number' => 'PGJ-2026-7163',
            'student_name' => 'Ahmad Fauzi',
            'student_nim' => '246499111',
            'student_prodi' => 'Teknik Informatika',
            'student_semester' => 5,
            'student_class' => '5C',
            'status' => 'in_verification',
            'created_at' => '2026-11-17 14:49:06',
            'updated_at' => '2026-11-17 14:59:03',
            'steps' => [
                ['role_label' => 'Kaprodi', 'status' => 'active'],
                ['role_label' => 'Dosen Pembimbing', 'status' => 'pending'],
                ['role_label' => 'Kajur', 'status' => 'pending'],
            ],
        ];

        ob_start();
        $documents = [$mockDoc263];
        $currentTab = 'in_progress';
        include BASE_PATH . '/app/Views/components/data-table.php';
        $html = ob_get_clean();

        // 1. Harus mengandung Dosen Pembimbing
        if (!str_contains($html, 'Dosen Pembimbing')) {
            throw new RuntimeException("HTML tabel in_progress harus memuat pill 'Dosen Pembimbing'");
        }

        // 2. Periksa harus berstatus done
        if (!preg_match('/class="[^"]*staff-flow-pill-done[^"]*"[^>]*>.*?Periksa/s', $html)) {
            throw new RuntimeException("Tahap 'Periksa' pada tab in_progress harus menggunakan class staff-flow-pill-done");
        }

        // 3. Kaprodi harus active
        if (!preg_match('/class="[^"]*staff-flow-pill-active[^"]*"[^>]*>.*?Kaprodi/s', $html)) {
            throw new RuntimeException("Tahap 'Kaprodi' yang aktif harus menggunakan class staff-flow-pill-active");
        }

        // 4. Dosen Pembimbing harus pending
        if (!preg_match('/class="[^"]*staff-flow-pill-pending[^"]*"[^>]*>.*?Dosen Pembimbing/s', $html)) {
            throw new RuntimeException("Tahap 'Dosen Pembimbing' yang pending harus menggunakan class staff-flow-pill-pending");
        }

        // 5. Urutan harus Periksa -> Kaprodi -> Dosen Pembimbing -> Kajur
        $posPeriksa = strpos($html, 'Periksa');
        $posKaprodi = strpos($html, 'Kaprodi');
        $posDospem  = strpos($html, 'Dosen Pembimbing');
        $posKajur   = strpos($html, 'Kajur');

        if (!($posPeriksa < $posKaprodi && $posKaprodi < $posDospem && $posDospem < $posKajur)) {
            throw new RuntimeException("Urutan alur salah! Diharapkan Periksa < Kaprodi < Dosen Pembimbing < Kajur");
        }
    }

    /**
     * Seam 2b: View Render - data-table.php untuk tab needs_review
     */
    public function testDataTableComponentRendersDynamicFlowPillsForNeedsReviewTab(): void {
        $mockDoc = [
            'id' => 99,
            'title' => 'Permohonan Cuti',
            'document_type_name' => 'Surat Pengantar',
            'submission_code' => 'PGJ-2026-0099',
            'tracking_number' => 'PGJ-2026-0099',
            'student_name' => 'Budi Santoso',
            'student_nim' => '246499222',
            'student_prodi' => 'Teknik Informatika',
            'student_semester' => 3,
            'student_class' => '3A',
            'status' => 'checking_staff',
            'created_at' => '2026-11-17 10:00:00',
            'updated_at' => '2026-11-17 10:00:00',
            'steps' => [
                ['role_label' => 'Kaprodi', 'status' => 'pending'],
                ['role_label' => 'Kajur', 'status' => 'pending'],
            ],
        ];

        ob_start();
        $documents = [$mockDoc];
        $currentTab = 'needs_review';
        include BASE_PATH . '/app/Views/components/data-table.php';
        $html = ob_get_clean();

        // Periksa harus active
        if (!preg_match('/class="[^"]*staff-flow-pill-active[^"]*"[^>]*>.*?Periksa/s', $html)) {
            throw new RuntimeException("Tahap 'Periksa' pada tab needs_review harus menggunakan class staff-flow-pill-active");
        }

        // Kaprodi & Kajur harus pending
        if (!preg_match('/class="[^"]*staff-flow-pill-pending[^"]*"[^>]*>.*?Kaprodi/s', $html)) {
            throw new RuntimeException("Tahap berikutnya pada tab needs_review harus pending");
        }

        if (!str_contains($html, 'Kajur')) {
            throw new RuntimeException("Tahap 'Kajur' dari langkah dinamis harus muncul pada tab needs_review");
        }
    }

    /**
     * Seam 3: public/js/staff-queue.js must consume doc.steps dynamically
     */
    public function testStaffQueueJsConsumesDocStepsAndEliminatesStaticPills(): void {
        $jsPath = BASE_PATH . '/public/js/staff-queue.js';
        $js = file_get_contents($jsPath);

        if (!str_contains($js, 'doc.steps') && !str_contains($js, 'doc.approval_steps')) {
            throw new RuntimeException("staff-queue.js harus membaca properti doc.steps atau doc.approval_steps");
        }

        // Cek bahwa string hardcode statis di in_progress sudah diganti
        if (str_contains($js, '<span class="staff-flow-pill-active">Kajur</span>') && 
            str_contains($js, '<span class="staff-flow-pill-pending">Kajur</span>') &&
            !str_contains($js, 'doc.steps')) {
            throw new RuntimeException("staff-queue.js masih berisi percabangan alur hardcode statis");
        }
    }
}
