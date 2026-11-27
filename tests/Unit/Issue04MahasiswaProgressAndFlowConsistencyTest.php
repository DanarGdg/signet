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
}
