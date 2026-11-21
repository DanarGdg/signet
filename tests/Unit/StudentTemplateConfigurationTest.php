<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StudentTemplateConfigurationTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        foreach ([
            'testTemplateIndexStartsWithSearchAndOmitsDocumentTypeCards',
            'testTemplateIndexShowsLoadMoreForAvailableTemplates',
            'testTemplateDetailRendersConfiguredRulesMarkersAndWorkflow',
            'testSubmissionShowsTheSameConfiguredRulesAndMarkers',
            'testStaffFormCanConfigureRulesAndRendersSavedWorkflow',
            'testDocxPreviewAssetsAreAvailableAsStaticFiles',
        ] as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }
        return $results;
    }

    private function render(string $view, array $data): string {
        extract($data, EXTR_SKIP);
        ob_start();
        include BASE_PATH . '/app/Views/' . $view . '.php';
        return ob_get_clean() ?: '';
    }

    private function testTemplateIndexStartsWithSearchAndOmitsDocumentTypeCards(): void {
        $html = $this->render('mahasiswa/templates/index', [
            'templates' => [],
            'currentSearch' => '',
            'currentCategory' => 'semua',
        ]);

        if (str_contains($html, 'Jenis Dokumen Jurusan dan Prodi')) {
            throw new RuntimeException('Halaman template masih menampilkan kartu daftar jenis dokumen.');
        }
        if (strpos($html, 'Template Dokumen') > strpos($html, 'id="searchInput"')) {
            throw new RuntimeException('Pencarian tidak muncul setelah heading halaman.');
        }
        if (!str_contains($html, 'category-pills') || !str_contains($html, 'template-grid')) {
            throw new RuntimeException('Kategori dan area kartu template harus tetap tersedia.');
        }
    }

    private function testTemplateIndexShowsLoadMoreForAvailableTemplates(): void {
        $html = $this->render('mahasiswa/templates/index', [
            'templates' => [[
                'id' => 17,
                'name' => 'Surat Pengantar Magang',
                'updated_at' => '2026-01-15',
                'type_category' => 'Magang',
                'type_description' => 'Template resmi magang.',
                'description' => '',
                'review_scope' => 'none',
                'approval_flow_steps' => [],
                'version' => '1.0',
            ]],
            'currentSearch' => '',
            'currentCategory' => 'semua',
        ]);

        foreach (['Template diperbarui oleh admin prodi', 'id="templateResultCount"', 'id="loadMoreTemplates"'] as $expected) {
            if (!str_contains($html, $expected)) {
                throw new RuntimeException("Halaman template belum merender komponen Figma '{$expected}'.");
            }
        }
    }

    private function testTemplateDetailRendersConfiguredRulesMarkersAndWorkflow(): void {
        $html = $this->render('mahasiswa/templates/detail', [
            'template' => [
                'id' => 17,
                'document_type_id' => 42,
                'name' => 'Surat Kegiatan Khusus',
                'type_category' => 'Kegiatan',
                'version' => 'v3.0',
                'updated_at' => '2026-01-15',
                'file_name' => 'surat-kegiatan.docx',
                'file_path' => 'storage/templates/surat-kegiatan.docx',
                'unit_name' => 'Jurusan Informatika',
                'review_scope' => 'jurusan',
                'editable_rules' => ['Nama peserta dan tujuan kegiatan'],
                'restricted_rules' => ['Kop surat institusi'],
                'format_rules' => ['Kertas A4'],
                'system_placeholders' => ['{{nomor_surat}}', '{{qr_verifikasi}}'],
                'approval_steps' => [
                    ['label' => 'Admin Jurusan', 'badge' => 'Periksa'],
                    ['label' => 'Ketua Jurusan', 'badge' => 'Tanda Tangan'],
                ],
            ],
        ]);

        foreach ([
            'Nama peserta dan tujuan kegiatan',
            'Kop surat institusi',
            'Kertas A4',
            '{{nomor_surat}}',
            '{{qr_verifikasi}}',
            'Admin Jurusan',
            'Ketua Jurusan',
        ] as $expected) {
            if (!str_contains($html, $expected)) {
                throw new RuntimeException("Konfigurasi template '{$expected}' tidak tampil di halaman detail.");
            }
        }
        if (str_contains($html, 'sample_template.pdf') || !str_contains($html, '/submissions/create?type=42')) {
            throw new RuntimeException('Detail harus memakai template aktual dan tautan pengajuan berdasarkan jenis dokumen.');
        }
        if (
            !str_contains($html, 'id="docxPreviewStage"')
            || !str_contains($html, 'window.docx.renderAsync')
            || !str_contains($html, '/vendor/jszip.min.js')
            || !str_contains($html, '/vendor/docx-preview.min.js')
        ) {
            throw new RuntimeException('Detail DOCX harus menampilkan pratinjau berkas template yang aktif.');
        }
    }

    private function testSubmissionShowsTheSameConfiguredRulesAndMarkers(): void {
        $html = $this->render('mahasiswa/submissions/create', [
            'documentTypes' => [],
            'selectedTypeId' => 42,
            'selectedType' => [
                'id' => 42,
                'code' => 'TEST-DOC',
                'name' => 'Surat Kegiatan Khusus',
                'category' => 'pejabat',
                'review_scope' => 'jurusan',
                'academic_unit_name' => 'Jurusan Informatika',
                'academic_unit_type' => 'jurusan',
                'description' => 'Petunjuk dari Admin Jurusan.',
                'editable_rules' => ['Nama peserta dan tujuan kegiatan'],
                'restricted_rules' => ['Kop surat institusi'],
                'format_rules' => ['Kertas A4'],
            ],
            'routeSteps' => [
                ['label' => 'Diperiksa TU', 'sub' => 'Admin Jurusan', 'type' => 'current', 'badge' => 'Periksa'],
                ['label' => 'Ketua Jurusan', 'sub' => 'Jurusan Informatika', 'type' => 'pending', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'type' => 'end', 'badge' => null],
            ],
            'systemPlaceholders' => ['{{nomor_surat}}', '{{qr_verifikasi}}'],
            'allSigners' => [],
            'assignedStaff' => null,
            'errors' => [],
            'oldInput' => [],
        ]);

        foreach ([
            'Petunjuk dari Admin Jurusan.',
            'Nama peserta dan tujuan kegiatan',
            'Kop surat institusi',
            'Kertas A4',
            '{{nomor_surat}}',
            '{{qr_verifikasi}}',
            'Ketua Jurusan',
        ] as $expected) {
            if (!str_contains($html, $expected)) {
                throw new RuntimeException("Konfigurasi pengajuan '{$expected}' tidak tampil.");
            }
        }
    }

    private function testStaffFormCanConfigureRulesAndRendersSavedWorkflow(): void {
        $units = [
            ['id' => 501, 'name' => 'Jurusan Informatika', 'code' => 'JI', 'type' => 'jurusan'],
            ['id' => 5011, 'name' => 'Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];
        $createHtml = $this->render('staff/document-types/create', [
            'units' => $units,
            'defaultUnitId' => 501,
            'defaultUnitType' => 'jurusan',
        ]);
        foreach (['name="editable_rules"', 'name="restricted_rules"', 'name="format_rules"', 'name="workflow_actions[]"'] as $field) {
            if (!str_contains($createHtml, $field)) {
                throw new RuntimeException("Form Admin Jurusan tidak menyediakan konfigurasi '{$field}'.");
            }
        }

        $editHtml = $this->render('staff/document-types/edit', [
            'units' => $units,
            'type' => [
                'id' => 12,
                'name' => 'Surat Kegiatan Khusus',
                'category' => 'Kegiatan',
                'description' => 'Petunjuk.',
                'review_scope' => 'jurusan',
                'academic_unit_id' => 501,
                'academic_unit_name' => 'Jurusan Informatika',
                'editable_rules' => ['Data peserta'],
                'restricted_rules' => ['Kop surat'],
                'format_rules' => ['Kertas A4'],
                'system_placeholders' => ['{{nomor_surat}}'],
                'approval_routes' => [
                    ['role_type' => 'staff_tu', 'role_label' => 'Admin Jurusan', 'action_type' => 'verify'],
                    ['role_type' => 'verifikator', 'role_label' => 'Wakil Direktur', 'action_type' => 'verify'],
                    ['role_type' => 'penandatangan', 'role_label' => 'Ketua Jurusan', 'action_type' => 'sign'],
                ],
            ],
        ]);
        foreach (['Data peserta', 'Kop surat', 'Kertas A4', 'Wakil Direktur', 'Ketua Jurusan', 'value="sign"'] as $expected) {
            if (!str_contains($editHtml, $expected)) {
                throw new RuntimeException("Form edit tidak merender konfigurasi tersimpan '{$expected}'.");
            }
        }
    }

    private function testDocxPreviewAssetsAreAvailableAsStaticFiles(): void {
        $assets = [
            'public/vendor/jszip.min.js' => 'JSZip',
            'public/vendor/docx-preview.min.js' => 'renderAsync',
            'public/vendor/jszip-LICENSE.txt' => 'MIT License',
            'public/vendor/docx-preview-LICENSE.txt' => 'Apache License',
        ];

        foreach ($assets as $path => $expected) {
            $content = file_get_contents(BASE_PATH . '/' . $path);
            if ($content === false) {
                throw new RuntimeException("Aset pratinjau DOCX '{$path}' tidak tersedia.");
            }
            if (!str_contains($content, $expected)) {
                throw new RuntimeException("Aset pratinjau DOCX '{$path}' tidak lengkap.");
            }
        }
    }
}
