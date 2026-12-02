<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class Issue04MahasiswaProgressAndFlowConsistencyTest {
    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        if (!class_exists(\App\Helpers\Session::class)) {
            require_once BASE_PATH . '/app/Helpers/Session.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDashboardViewRendersCanonicalProgressByStatusWithoutHardcodedFour',
            'testInProgressAndRevisionViewsUseCurrentStepDisplayWithoutHardcodedFallbacks',
            'testDetailViewRendersCheckingStaffAndClosingChecklistWithoutNumber',
            'testDetailViewRendersTandaTanganMandiriStepAndGreenChecklist',
            'testModelResolvesCheckingStaffPositionAsAdminProdiOrJurusanNotStepOneLecturer',
            'testMultiSignerDocumentDoesNotDuplicateRowsInInProgressRecentOrCompleted',
            'testStaffQueueSearchAndCompletedVerifyLinkAndTuRevisionFilter',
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

    private function renderView(string $relativePath, array $data): string {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include BASE_PATH . '/' . ltrim($relativePath, '/');
        } finally {
            $out = (string) ob_get_clean();
        }
        return $out;
    }

    public function testDashboardViewRendersCanonicalProgressByStatusWithoutHardcodedFour(): void {
        $html = $this->renderView('app/Views/mahasiswa/dashboard/index.php', [
            'user'            => ['name' => 'Budi Santoso'],
            'isConfigured'    => true,
            'metrics'         => ['in_progress' => 1, 'completed' => 1, 'action_needed' => 1],
            'recentDocuments' => [
                [
                    'id'                   => 101,
                    'title'                => 'Surat Pengantar PKL',
                    'tracking_number'      => 'PGJ-2026-0232',
                    'letter_number'        => null,
                    'created_at'           => '2026-11-20 09:00:00',
                    'assigned_staff_name'  => 'Staff TU',
                    'target_signer_name'   => 'Kajur',
                    'status'               => 'checking_staff',
                    'current_step'         => 1,
                    'current_step_display' => 1,
                    'total_steps'          => 2,
                ],
                [
                    'id'                   => 102,
                    'title'                => 'Pakta Integritas Mandiri',
                    'tracking_number'      => 'MND-2026-0038',
                    'letter_number'        => 'MND/2026/0038',
                    'created_at'           => '2026-11-19 10:00:00',
                    'assigned_staff_name'  => 'Budi Santoso',
                    'target_signer_name'   => 'Budi Santoso',
                    'status'               => 'signed',
                    'current_step'         => 1,
                    'current_step_display' => 1,
                    'total_steps'          => 1,
                ],
                [
                    'id'                   => 103,
                    'title'                => 'Surat Izin Penelitian',
                    'tracking_number'      => 'PGJ-2026-0199',
                    'letter_number'        => null,
                    'created_at'           => '2026-11-18 11:00:00',
                    'assigned_staff_name'  => 'Kaprodi',
                    'target_signer_name'   => 'Kajur',
                    'status'               => 'revision_needed',
                    'current_step'         => 2,
                    'current_step_display' => 2,
                    'total_steps'          => 3,
                ],
            ],
        ]);

        if (str_contains($html, 'dari 4')) {
            throw new RuntimeException('Dashboard view must not render hardcoded "dari 4".');
        }
        if (!str_contains($html, 'Langkah 1 dari 2')) {
            throw new RuntimeException('Expected "Langkah 1 dari 2" for PGJ-2026-0232.');
        }
        if (!str_contains($html, 'Selesai (1 dari 1)')) {
            throw new RuntimeException('Expected "Selesai (1 dari 1)" for MND-2026-0038.');
        }
        if (!str_contains($html, 'Berhenti di langkah 2 dari 3')) {
            throw new RuntimeException('Expected "Berhenti di langkah 2 dari 3" for revision_needed.');
        }
    }

    public function testInProgressAndRevisionViewsUseCurrentStepDisplayWithoutHardcodedFallbacks(): void {
        $inProgressHtml = $this->renderView('app/Views/mahasiswa/my-documents/in-progress.php', [
            'documents' => [[
                'id'                   => 101,
                'title'                => 'Surat Pengantar PKL',
                'tracking_number'      => 'PGJ-2026-0232',
                'created_at'           => '2026-11-20 09:00:00',
                'assigned_staff_name'  => 'Staff TU',
                'target_signer_name'   => 'Kajur',
                'status'               => 'checking_staff',
                'current_step'         => 1,
                'current_step_display' => 1,
                'total_steps'          => 2,
            ]],
            'counts'        => ['all' => 1, 'checking_staff' => 1, 'in_verification' => 0, 'waiting_signature' => 0],
            'documentTypes' => [],
            'currentStatus' => 'all',
            'currentSearch' => '',
            'currentType'   => null,
        ]);

        if (!str_contains($inProgressHtml, 'Langkah 1 dari 2')) {
            throw new RuntimeException('In-progress view did not render "Langkah 1 dari 2".');
        }

        $revisionHtml = $this->renderView('app/Views/mahasiswa/my-documents/revision.php', [
            'documents' => [[
                'id'                   => 103,
                'title'                => 'Surat Izin Penelitian',
                'tracking_number'      => 'PGJ-2026-0199',
                'created_at'           => '2026-11-18 11:00:00',
                'rejected_by_name'     => 'Staff TU',
                'rejected_at'          => '2026-11-19 08:00:00',
                'rejection_reason'     => 'Berkas kurang lengkap',
                'status'               => 'revision_needed',
                'current_step'         => 1,
                'current_step_display' => 1,
                'total_steps'          => 2,
            ]],
            'counts'        => ['all' => 1, 'pemeriksa' => 1, 'pejabat' => 0],
            'currentFilter' => 'all',
            'currentSearch' => '',
        ]);

        if (!str_contains($revisionHtml, 'Berhenti di langkah 1 dari 2')) {
            throw new RuntimeException('Revision view did not render "Berhenti di langkah 1 dari 2".');
        }
    }

    public function testDetailViewRendersCheckingStaffAndClosingChecklistWithoutNumber(): void {
        $html = $this->renderView('app/Views/mahasiswa/my-documents/detail.php', [
            'doc' => [
                'id'              => 101,
                'title'           => 'Surat Pengantar PKL',
                'code'            => 'PGJ-2026-0232',
                'tracking_number' => 'PGJ-2026-0232',
                'raw_status'      => 'checking_staff',
                'status'          => 'checking_staff',
                'route_type'      => 'alur_resmi',
                'submitted_at'    => '2026-11-20 09:00:00',
                'created_at'      => '2026-11-20 09:00:00',
                'updated_at'      => '2026-11-20 09:00:00',
                'unit_name'       => 'Teknik Informatika',
            ],
            'steps' => [
                [
                    'step_order'    => 1,
                    'action'        => 'review',
                    'reviewer_type' => 'admin_prodi',
                    'actor_name'    => 'Staff TU',
                    'status'        => 'active',
                ],
                [
                    'step_order'    => 2,
                    'action'        => 'sign',
                    'position_name' => 'Kajur',
                    'holder_name'   => 'Dr. Kajur',
                    'status'        => 'pending',
                ],
            ],
            'versions'         => [],
            'activeVersion'    => null,
            'adminVersion'     => null,
            'studentVersion'   => null,
            'hasAdminRevision' => false,
            'pdfUrl'           => '/my-documents/101/download',
            'breadcrumbs'      => [],
        ]);

        if (!str_contains($html, 'Staff TU') || !str_contains($html, 'Dr. Kajur') || !str_contains($html, 'Selesai &amp; Terbit')) {
            throw new RuntimeException('Detail view missing expected steps or closing node.');
        }
        // Closing node Selesai & Terbit must use ✓, never step number 3
        if (preg_match('/<div[^>]*>\s*3\s*<\/div>\s*<div>\s*<div[^>]*>Selesai &amp; Terbit/s', $html)) {
            throw new RuntimeException('Closing node Selesai & Terbit must not display step number.');
        }
    }

    public function testDetailViewRendersTandaTanganMandiriStepAndGreenChecklist(): void {
        $html = $this->renderView('app/Views/mahasiswa/my-documents/detail.php', [
            'doc' => [
                'id'              => 102,
                'title'           => 'Pakta Integritas Mandiri',
                'code'            => 'MND-2026-0038',
                'tracking_number' => 'MND-2026-0038',
                'raw_status'      => 'signed',
                'status'          => 'signed',
                'route_type'      => 'tanda_tangan_mandiri',
                'student_name'    => 'Budi Santoso',
                'submitted_at'    => '2026-11-19 10:00:00',
                'completed_at'    => '2026-11-19 10:05:00',
                'created_at'      => '2026-11-19 10:00:00',
                'updated_at'      => '2026-11-19 10:05:00',
                'unit_name'       => 'Teknik Informatika',
            ],
            'steps'            => [],
            'versions'         => [],
            'activeVersion'    => null,
            'adminVersion'     => null,
            'studentVersion'   => null,
            'hasAdminRevision' => false,
            'pdfUrl'           => '/my-documents/102/download',
            'breadcrumbs'      => [],
        ]);

        if (!str_contains($html, 'Tanda Tangan Mandiri') || !str_contains($html, 'Budi Santoso')) {
            throw new RuntimeException('Detail view did not render Tanda Tangan Mandiri step with applicant name.');
        }
        if (!str_contains($html, 'Selesai &amp; Terbit')) {
            throw new RuntimeException('Detail view did not render Selesai & Terbit closing node.');
        }
    }

    public function testModelResolvesCheckingStaffPositionAsAdminProdiOrJurusanNotStepOneLecturer(): void {
        require_once BASE_PATH . '/core/Database.php';
        require_once BASE_PATH . '/core/Model.php';
        require_once BASE_PATH . '/app/Models/Document.php';

        $db = \Core\Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Database connection is required for model consistency test.');
        }

        $model = new \App\Models\Document();
        $db->beginTransaction();
        try {
            $prodiTypeId = (int) $db->query("SELECT id FROM document_types WHERE review_scope = 'prodi' AND is_active = 1 LIMIT 1")->fetchColumn();
            $jurusanTypeId = (int) $db->query("SELECT id FROM document_types WHERE review_scope = 'jurusan' AND is_active = 1 LIMIT 1")->fetchColumn();
            if ($prodiTypeId <= 0 || $jurusanTypeId <= 0) {
                throw new RuntimeException('Active prodi and jurusan document_types fixtures are required.');
            }

            // 1. Dokumen checking_staff lingkup prodi (unit 2 = Teknik Informatika) dengan step_order=1 Kaprodi (user 3)
            $insDoc = $db->prepare("
                INSERT INTO documents (
                    submission_code, title, subject, document_type_id, created_by,
                    applicant_type, applicant_user_id, applicant_academic_unit_id,
                    route_type, status, current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, :title, :subject, :type_id, 1,
                    'mahasiswa', 1, 2,
                    'pejabat', :status, 1, 'storage/uploads/test.pdf', NOW(), NOW()
                )
                RETURNING id
            ");
            $insStep = $db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                ) VALUES (
                    :doc_id, :step_order, :approver_uid, :role_type, :role_label, :action_type, :status, NOW()
                )
            ");

            $prodiCode = 'TST-PRODI-' . random_int(1000, 9999);
            $insDoc->execute([
                'code' => $prodiCode,
                'title' => 'Uji Konsistensi Prodi',
                'subject' => 'Uji Konsistensi Prodi',
                'type_id' => $prodiTypeId,
                'status' => 'checking_staff',
            ]);
            $prodiDocId = (int) $insDoc->fetchColumn();
            $insStep->execute([
                'doc_id' => $prodiDocId, 'step_order' => 0, 'approver_uid' => null,
                'role_type' => 'staff_tu', 'role_label' => 'Staff TU (Pemeriksaan Awal)',
                'action_type' => 'verify', 'status' => 'pending',
            ]);
            $insStep->execute([
                'doc_id' => $prodiDocId, 'step_order' => 1, 'approver_uid' => 3,
                'role_type' => 'penandatangan', 'role_label' => 'Kaprodi',
                'action_type' => 'sign', 'status' => 'pending',
            ]);

            // 2. Dokumen checking_staff lingkup jurusan (unit 2 -> induk 1 = Jurusan Teknik Informatika dan Komputer)
            $jurusanCode = 'TST-JUR-' . random_int(1000, 9999);
            $insDoc->execute([
                'code' => $jurusanCode,
                'title' => 'Uji Konsistensi Jurusan',
                'subject' => 'Uji Konsistensi Jurusan',
                'type_id' => $jurusanTypeId,
                'status' => 'checking_staff',
            ]);
            $jurusanDocId = (int) $insDoc->fetchColumn();
            $insStep->execute([
                'doc_id' => $jurusanDocId, 'step_order' => 0, 'approver_uid' => null,
                'role_type' => 'staff_tu', 'role_label' => 'Staff TU (Pemeriksaan Awal)',
                'action_type' => 'verify', 'status' => 'pending',
            ]);
            $insStep->execute([
                'doc_id' => $jurusanDocId, 'step_order' => 1, 'approver_uid' => 4,
                'role_type' => 'penandatangan', 'role_label' => 'Kajur',
                'action_type' => 'sign', 'status' => 'pending',
            ]);

            $inProgress = $model->getInProgress(1, 'all', null, null);
            $byId = [];
            foreach ($inProgress as $row) {
                $byId[(int) $row['id']] = $row;
            }

            if (($byId[$prodiDocId]['assigned_staff_name'] ?? '') !== 'Admin Prodi Teknik Informatika') {
                throw new RuntimeException('Expected Admin Prodi Teknik Informatika in getInProgress, got: ' . ($byId[$prodiDocId]['assigned_staff_name'] ?? 'NULL'));
            }
            if (($byId[$jurusanDocId]['assigned_staff_name'] ?? '') !== 'Admin Jurusan Teknik Informatika dan Komputer') {
                throw new RuntimeException('Expected Admin Jurusan Teknik Informatika dan Komputer in getInProgress, got: ' . ($byId[$jurusanDocId]['assigned_staff_name'] ?? 'NULL'));
            }

            // Pastikan getRecentByUser konsisten
            $recent = $model->getRecentByUser(1, 5);
            $recentById = [];
            foreach ($recent as $row) {
                $recentById[(int) $row['id']] = $row;
            }
            if (($recentById[$prodiDocId]['assigned_staff_name'] ?? '') !== 'Admin Prodi Teknik Informatika') {
                throw new RuntimeException('Expected Admin Prodi Teknik Informatika in getRecentByUser, got: ' . ($recentById[$prodiDocId]['assigned_staff_name'] ?? 'NULL'));
            }

            // Pastikan getApprovalSteps mengembalikan reviewer_type yang tepat
            $prodiSteps = $model->getApprovalSteps($prodiDocId, 1, 'checking_staff');
            $jurusanSteps = $model->getApprovalSteps($jurusanDocId, 1, 'checking_staff');
            if (($prodiSteps[0]['reviewer_type'] ?? '') !== 'admin_prodi') {
                throw new RuntimeException('Expected reviewer_type admin_prodi for prodi scope.');
            }
            if (($jurusanSteps[0]['reviewer_type'] ?? '') !== 'admin_jurusan') {
                throw new RuntimeException('Expected reviewer_type admin_jurusan for jurusan scope.');
            }

            // Setelah diteruskan TU ke waiting_signature (current_step = 1), harus menampilkan nama pejabat langkah 1
            $db->prepare("UPDATE documents SET status = 'waiting_signature' WHERE id = :id")->execute(['id' => $prodiDocId]);
            $afterForward = $model->getInProgress(1, 'all', $prodiCode, null);
            $lecturerName = (string) $db->query("SELECT name FROM lecturers WHERE user_id = 3 LIMIT 1")->fetchColumn();
            if (($afterForward[0]['assigned_staff_name'] ?? '') !== $lecturerName) {
                throw new RuntimeException("Expected {$lecturerName} after TU forward, got: " . ($afterForward[0]['assigned_staff_name'] ?? 'NULL'));
            }
        } finally {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }
    }

    public function testMultiSignerDocumentDoesNotDuplicateRowsInInProgressRecentOrCompleted(): void {
        $db = \Core\Database::getInstance()->getConnection();
        if (!$db) {
            throw new RuntimeException('DB connection unavailable.');
        }

        $lecturers = $db->query("SELECT user_id, name FROM lecturers ORDER BY id ASC LIMIT 2")->fetchAll(\PDO::FETCH_ASSOC);
        if (count($lecturers) < 2) {
            return;
        }

        $model = new \App\Models\Document();
        $db->beginTransaction();
        try {
            $code = 'TST-MULTI-' . substr(uniqid('', true), -6);
            $stmtMultiDoc = $db->prepare("
                INSERT INTO documents (
                    submission_code, title, document_type_id, created_by,
                    applicant_type, applicant_user_id, applicant_academic_unit_id,
                    route_type, status, current_step, created_at, updated_at
                ) VALUES (
                    :code, 'Uji Multi Penandatangan', 2, 1,
                    'mahasiswa', 1, 2,
                    'pejabat', 'checking_staff', 1, NOW(), NOW()
                )
                RETURNING id
            ");
            $stmtMultiDoc->execute(['code' => $code]);
            $docId = (int) $stmtMultiDoc->fetchColumn();

            $stepStmt = $db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, status
                ) VALUES (:doc_id, :ord, :uid, 'penandatangan', :lbl, 'sign', 'pending')
            ");
            $stepStmt->execute(['doc_id' => $docId, 'ord' => 1, 'uid' => (int) $lecturers[0]['user_id'], 'lbl' => 'Kaprodi']);
            $stepStmt->execute(['doc_id' => $docId, 'ord' => 2, 'uid' => (int) $lecturers[1]['user_id'], 'lbl' => 'Kajur']);

            $expectedSigner = $lecturers[0]['name'] . ', ' . $lecturers[1]['name'];

            $inProgress = $model->getInProgress(1, 'all', $code, null);
            if (count($inProgress) !== 1) {
                throw new RuntimeException('Expected exactly 1 row in getInProgress, got ' . count($inProgress));
            }
            if (($inProgress[0]['target_signer_name'] ?? '') !== $expectedSigner) {
                throw new RuntimeException("Expected '{$expectedSigner}' in getInProgress, got '" . ($inProgress[0]['target_signer_name'] ?? '') . "'");
            }

            $recent = array_values(array_filter(
                $model->getRecentByUser(1, 20),
                static fn (array $r): bool => (int) ($r['id'] ?? 0) === $docId
            ));
            if (count($recent) !== 1) {
                throw new RuntimeException('Expected exactly 1 row in getRecentByUser, got ' . count($recent));
            }

            $db->prepare("UPDATE documents SET status = 'signed' WHERE id = :id")->execute(['id' => $docId]);
            $completed = $model->getCompleted(1, 'semua', $code, 'all', null);
            if (count($completed) !== 1) {
                throw new RuntimeException('Expected exactly 1 row in getCompleted, got ' . count($completed));
            }
            if (($completed[0]['target_signer_name'] ?? '') !== $expectedSigner) {
                throw new RuntimeException("Expected '{$expectedSigner}' in getCompleted, got '" . ($completed[0]['target_signer_name'] ?? '') . "'");
            }
        } finally {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }
    }

    public function testStaffQueueSearchAndCompletedVerifyLinkAndTuRevisionFilter(): void {
        $model = new \App\Models\Document();
        $rows = $model->getStaffQueue(2, 'prodi', 'needs_review', 'PGJ-2026', null, null);
        if (!is_array($rows)) {
            throw new RuntimeException('getStaffQueue with search must return an array without PDO HY093 error.');
        }

        $completedView = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/my-documents/completed.php');
        if ($completedView === false || str_contains($completedView, "'/verify/'")) {
            throw new RuntimeException('completed.php must not link to /verify/ (404).');
        }
        if (!str_contains($completedView, "'/verification?code='")) {
            throw new RuntimeException('completed.php must link to /verification?code=.');
        }

        $dosenDetailView = file_get_contents(BASE_PATH . '/app/Views/dosen/perlu-tindakan/detail.php');
        if ($dosenDetailView === false || str_contains($dosenDetailView, 'Bagian yang diisi mahasiswa') || str_contains($dosenDetailView, 'dptd-preview-footer') || str_contains($dosenDetailView, 'dptd-ready') || str_contains($dosenDetailView, 'dptd-banner')) {
            throw new RuntimeException('dosen/perlu-tindakan/detail.php must omit removed footer, banner, and readiness elements.');
        }
    }
}
