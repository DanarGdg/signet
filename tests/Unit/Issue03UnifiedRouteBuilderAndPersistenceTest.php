<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\DocumentTypeController;
use App\Models\DocumentType;
use Core\Request;
use RuntimeException;

class Issue03UnifiedRouteBuilderAndPersistenceTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testCreateAndEditViewsHaveOnlyTambahLangkahButton',
            'testRouteBuilderHasStructuralRolesAndActionSelectors',
            'testRouteBuilderSupportsDirectLecturerLockAndRealtimePreview',
            'testControllerRejectsDuplicateRolesCaseInsensitively',
            'testCreateAndUpdatePersistCustomApprovalRoutesInDatabase',
            'testEditViewRendersLoadedApprovalRoutesAndActiveTemplateMetadata',
            'testClientSubmissionRouteRejectsRouteWithoutSignStep',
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

    private function renderCreateView(): string {
        $units = [
            ['id' => 501, 'name' => 'Jurusan Teknik Komputer', 'code' => 'JTK', 'type' => 'jurusan'],
            ['id' => 5011, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];
        $defaultUnitId = 501;
        $defaultUnitType = 'jurusan';

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/create.php';
        return ob_get_clean() ?: '';
    }

    private function renderEditView(array $type): string {
        $units = [
            ['id' => 501, 'name' => 'Jurusan Teknik Komputer', 'code' => 'JTK', 'type' => 'jurusan'],
            ['id' => 5011, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/edit.php';
        return ob_get_clean() ?: '';
    }

    public function testCreateAndEditViewsHaveOnlyTambahLangkahButton(): void {
        $createHtml = $this->renderCreateView();
        $editHtml = $this->renderEditView([
            'id' => 1,
            'name' => 'Surat Uji',
            'review_scope' => 'prodi',
            'academic_unit_id' => 501,
            'approval_routes' => [],
        ]);

        foreach (['create' => $createHtml, 'edit' => $editHtml] as $label => $html) {
            if (strpos($html, 'Tambah Penandatangan') !== false) {
                throw new RuntimeException("Tombol 'Tambah Penandatangan' masih ada di view {$label}.");
            }
            if (strpos($html, 'Tambah Langkah') === false) {
                throw new RuntimeException("Tombol 'Tambah Langkah' tidak ditemukan di view {$label}.");
            }
        }
    }

    public function testRouteBuilderHasStructuralRolesAndActionSelectors(): void {
        $html = $this->renderCreateView();
        foreach (['Kaprodi', 'Kajur', 'Sekretaris Jurusan', 'Verifikasi (ACC)', 'Tanda Tangan'] as $token) {
            if (strpos($html, $token) === false) {
                throw new RuntimeException("Opsi '{$token}' tidak ditemukan pada route builder.");
            }
        }
    }

    public function testRouteBuilderSupportsDirectLecturerLockAndRealtimePreview(): void {
        $html = $this->renderCreateView();
        if (strpos($html, 'Dosen Tujuan (dipilih mahasiswa)') === false) {
            throw new RuntimeException('Langkah terkunci Dosen Tujuan (dipilih mahasiswa) tidak ditemukan.');
        }
        if (strpos($html, 'renderPreviewTimeline') === false) {
            throw new RuntimeException('Fungsi real-time renderPreviewTimeline tidak ditemukan.');
        }
    }

    public function testControllerRejectsDuplicateRolesCaseInsensitively(): void {
        $prevMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $prevPost = $_POST;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'workflow_steps' => ['Admin Prodi', 'Kaprodi', 'kaprodi'],
            'template_markers' => '{{nomor_surat}}',
        ];
        try {
            $controller = new DocumentTypeController();
            $req = new Request();
            $err = $controller->validateWorkflowStepsAndMarkers($req);
            if ($err === null || stripos($err, 'jabatan ganda') === false) {
                throw new RuntimeException('Controller harus menolak jabatan ganda (case-insensitive).');
            }
        } finally {
            if ($prevMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $prevMethod;
            }
            $_POST = $prevPost;
        }
    }

    public function testCreateAndUpdatePersistCustomApprovalRoutesInDatabase(): void {
        $model = new DocumentType();
        $units = $model->getManagedUnits(1);
        $unitId = !empty($units) ? (int) $units[0]['id'] : 1;

        $newId = $model->createType([
            'name' => 'Dokumen Uji Rute Kustom ' . uniqid(),
            'description' => 'Uji persistensi rute persetujuan',
            'review_scope' => 'jurusan',
            'academic_unit_id' => $unitId,
            'workflow_steps' => ['Admin Jurusan', 'Sekretaris Jurusan', 'Kajur'],
            'workflow_actions' => ['verify', 'verify', 'sign'],
        ]);

        try {
            $loaded = $model->getTypeWithRoute($newId);
            if ($loaded === null) {
                throw new RuntimeException('Dokumen baru tidak ditemukan.');
            }
            $routes = $loaded['approval_routes'] ?? [];
            if (count($routes) !== 3) {
                throw new RuntimeException('Jumlah langkah approval_routes harus 3, ditemukan ' . count($routes));
            }
            if ($routes[1]['role_label'] !== 'Sekretaris Jurusan' || $routes[1]['action_type'] !== 'verify') {
                throw new RuntimeException('Langkah ke-2 tidak sesuai: ' . json_encode($routes[1]));
            }
            if ($routes[2]['role_label'] !== 'Kajur' || $routes[2]['action_type'] !== 'sign') {
                throw new RuntimeException('Langkah ke-3 tidak sesuai: ' . json_encode($routes[2]));
            }

            // Update rute menjadi langsung ke dosen
            $model->updateType($newId, [
                'name' => $loaded['name'],
                'description' => $loaded['description'],
                'review_scope' => 'dosen',
                'academic_unit_id' => $unitId,
                'workflow_steps' => [],
                'workflow_actions' => [],
            ]);
            $updated = $model->getTypeWithRoute($newId);
            if (!empty($updated['approval_routes'])) {
                throw new RuntimeException('Rute untuk Langsung ke dosen seharusnya kosong.');
            }
        } finally {
            $model->deleteType($newId);
        }
    }

    public function testEditViewRendersLoadedApprovalRoutesAndActiveTemplateMetadata(): void {
        $html = $this->renderEditView([
            'id' => 99,
            'name' => 'Surat Uji Edit',
            'review_scope' => 'jurusan',
            'academic_unit_id' => 501,
            'active_template' => [
                'file_name' => 'template-uji-persisten.docx',
                'file_size_kb' => 128,
            ],
            'approval_routes' => [
                ['role_type' => 'staff_tu', 'role_label' => 'Admin Jurusan', 'action_type' => 'verify'],
                ['role_type' => 'verifikator', 'role_label' => 'Sekretaris Jurusan', 'action_type' => 'verify'],
                ['role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign'],
            ],
        ]);

        if (strpos($html, 'template-uji-persisten.docx') === false || strpos($html, '128 KB') === false) {
            throw new RuntimeException('Metadata active_template tidak dirender di edit.php.');
        }
        if (strpos($html, 'Sekretaris Jurusan') === false) {
            throw new RuntimeException('Langkah approval_routes dari database tidak dirender di edit.php.');
        }
    }

    public function testClientSubmissionRouteRejectsRouteWithoutSignStep(): void {
        $jsPath = BASE_PATH . '/public/js/staff-submission.js';
        $js = file_get_contents($jsPath);
        if ($js === false) {
            throw new RuntimeException('public/js/staff-submission.js tidak ditemukan.');
        }

        if (strpos($js, "state.steps.some(function (s) { return s.action === 'sign'; })") === false
            || strpos($js, 'Tambahkan minimal 1 langkah Tanda Tangan.') === false) {
            throw new RuntimeException('Validasi klien pada staff-submission.js harus menolak alur tanpa langkah Tanda Tangan.');
        }

        $batchViewPath = BASE_PATH . '/app/Views/staff/batch-submission/index.php';
        $batchView = file_get_contents($batchViewPath);
        if ($batchView === false) {
            throw new RuntimeException('app/Views/staff/batch-submission/index.php tidak ditemukan.');
        }

        if (!preg_match('/function\s+isWorkflowValid\s*\(\)\s*\{[^}]*currentWorkflowSteps\.some\(\s*step\s*=>\s*step\.action\s*===\s*[\'"]sign[\'"]\s*\)/s', $batchView)
            || strpos($batchView, 'Tambahkan minimal 1 langkah Tanda Tangan pada alur pengajuan.') === false) {
            throw new RuntimeException('isWorkflowValid() dan banner validasi di batch-submission/index.php harus menolak alur tanpa langkah sign.');
        }
    }
}
