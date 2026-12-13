<?php

declare(strict_types=1);

namespace Tests\Unit;

require_once __DIR__ . '/../../app/Helpers/Flash.php';

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('asset')) {
    function asset(string $path): string {
        return '/' . ltrim($path, '/');
    }
}
if (!function_exists('url')) {
    function url(string $path = ''): string {
        return '/' . ltrim($path, '/');
    }
}
if (!function_exists('base_url')) {
    function base_url(?string $path = ''): string {
        return '/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="test">';
    }
}

class DosenPerluTindakanTimelineTest {
    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new \RuntimeException("Assertion failed: {$message}");
        }
    }

    public function runAll(): array {
        try {
            $this->testTimelineStepNumberingAndModelContract();
            return ['testTimelineStepNumberingAndModelContract' => ['passed' => true, 'error' => null]];
        } catch (\Throwable $e) {
            return [
                'testTimelineStepNumberingAndModelContract' => [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ],
            ];
        }
    }

    public function testTimelineStepNumberingAndModelContract(): void {
        $doc = [
            'id'               => 101,
            'title'            => 'Surat Keterangan Aktif',
            'code'             => 'DOC-2026-101',
            'category'         => 'Akademik',
            'applicant'        => 'Budi Santoso',
            'applicant_nim'    => '244107020001',
            'applicant_prodi'  => 'D4 Teknik Informatika',
            'submitted_date'   => '27 Nov 2026',
            'submitted_time'   => '10:00',
            'checked_by'       => 'Staff TU',
            'checked_date'     => '27 Nov 2026',
            'document_status'  => 'pending',
            'status'           => 'Perlu TTD',
            'route_type'       => 'pejabat',
            'action_needed'    => 'sign',
            'file_path'        => 'storage/uploads/test.pdf',
            'notes'            => '',
            'is_urgent'        => false,
            'current_step'     => 1,
            'timeline'         => [
                [
                    'label'       => 'Diajukan',
                    'name'        => 'Budi Santoso',
                    'state'       => 'done',
                    'action_type' => 'submit',
                ],
                [
                    'label'       => 'Kajur',
                    'name'        => 'Dr. Ahmad',
                    'state'       => 'active',
                    'action_type' => 'verify',
                ],
                [
                    'label'       => 'Dekan',
                    'name'        => 'Prof. Siti',
                    'state'       => 'pending',
                    'action_type' => 'sign',
                ],
                [
                    'label'       => 'Selesai',
                    'name'        => 'Dokumen dapat diunduh',
                    'state'       => 'pending',
                    'action_type' => 'done',
                ],
            ],
        ];

        $document = $doc;
        $mode = 'sign';
        $listUrl = '/dosen/perlu-tindakan';
        $isStudent = false;
        $flowIntro = 'Alur persetujuan dokumen.';

        ob_start();
        include __DIR__ . '/../../app/Views/dosen/perlu-tindakan/detail.php';
        $html = (string) ob_get_clean();

        // 1. Flag SVG must not be present anywhere in detail.php output
        $this->assertTrue(strpos($html, 'M4 15s1-1 4-1') === false, 'Flag SVG should be replaced with checklist SVG');

        // 2. Pending step at index 2 (Dekan) should be numbered "2" in both card and modal
        $this->assertTrue(preg_match('/<span class="dptd-step-dot">\s*2\s*<\/span>/', $html) === 1, 'Pending step after active step 1 should be numbered 2');

        // 3. Selesai node (pending) should render checklist SVG, not number 3
        $this->assertTrue(preg_match('/<span class="dptd-step-dot">\s*3\s*<\/span>/', $html) === 0, 'Selesai node should not render a step number');

        // 4. DosenDashboard.php must not force-insert Diperiksa TU on route_type === pejabat
        $modelSource = file_get_contents(__DIR__ . '/../../app/Models/DosenDashboard.php');
        $this->assertTrue($modelSource !== false, 'DosenDashboard.php should be readable');
        $this->assertTrue(strpos($modelSource, "if (\$doc['route_type'] === 'pejabat')") === false, 'DosenDashboard should not force-insert Diperiksa TU');
    }
}
