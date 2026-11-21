<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\DocumentTypeController;
use Core\Request;
use RuntimeException;

class StaffDocumentTypeValidationAndMismatchTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffCssContainsPlaceholderMismatchBannerRules',
            'testStaffCssContainsInvalidRouteCardAndBannerRules',
            'testViewsRenderPlaceholderMismatchAndInvalidRouteComponents',
            'testViewsContainJsValidationGuards',
            'testControllerRejectsDuplicateRolesAndMismatchedPlaceholders',
            'testWorkflowValidationRequiresBaseAndSignerMarkersForNoTuFlow',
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

    private function renderCreateView(array $data = []): string {
        $units = $data['units'] ?? [
            ['id' => 501, 'name' => 'Jurusan Teknik Komputer', 'code' => 'JTK', 'type' => 'jurusan'],
            ['id' => 5011, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];
        $defaultUnitId = $data['defaultUnitId'] ?? 501;
        $defaultUnitType = $data['defaultUnitType'] ?? 'jurusan';

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/create.php';
        return ob_get_clean() ?: '';
    }

    private function renderEditView(array $data = []): string {
        $type = $data['type'] ?? [
            'id'                  => 2,
            'name'                => 'Surat Pengantar Magang / PKL',
            'category'            => 'Magang',
            'category_badge'      => 'Magang',
            'description'         => 'Surat pengantar kegiatan magang.',
            'review_scope'        => 'prodi',
            'academic_unit_id'    => 501,
            'academic_unit_name'  => 'Jurusan Teknik Komputer',
        ];
        $units = $data['units'] ?? [
            ['id' => 501, 'name' => 'Jurusan Teknik Komputer', 'code' => 'JTK', 'type' => 'jurusan'],
            ['id' => 5011, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/edit.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Memastikan public/css/staff.css memuat aturan CSS untuk banner peringatan Penanda tidak cocok (Figma Frame #257:1820):
     * - Latar belakang kuning lembut rgba(255, 224, 139, 0.3)
     * - Border 1px solid #F59E0B
     * - Sudut border-radius 8px
     * - Teks monospaced untuk tag penanda
     */
    public function testStaffCssContainsPlaceholderMismatchBannerRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("Berkas public/css/staff.css tidak ditemukan.");
        }

        $css = file_get_contents($cssPath) ?: '';

        if (!str_contains($css, '.route-mismatch-banner') && !str_contains($css, '.placeholder-mismatch-banner')) {
            throw new RuntimeException("Kelas CSS '.route-mismatch-banner' atau '.placeholder-mismatch-banner' belum didefinisikan pada public/css/staff.css.");
        }

        if (!preg_match('/(\.route-mismatch-banner|\.placeholder-mismatch-banner)[^{]*\{[^}]*255,\s*224,\s*139/si', $css)) {
            throw new RuntimeException("Aturan banner mismatch harus memiliki latar belakang rgba(255, 224, 139, 0.3).");
        }

        if (!preg_match('/(\.route-mismatch-banner|\.placeholder-mismatch-banner)[^{]*\{[^}]*#F59E0B/si', $css)) {
            throw new RuntimeException("Aturan banner mismatch harus memiliki border '#F59E0B'.");
        }

        if (!preg_match('/(\.route-mismatch-banner|\.placeholder-mismatch-banner)[^{]*\{[^}]*border-radius:\s*8px/si', $css)) {
            throw new RuntimeException("Aturan banner mismatch harus memiliki border-radius '8px'.");
        }

        if (!preg_match('/(\.route-mismatch-banner|\.placeholder-mismatch-banner)[^}]*monospace/si', $css)) {
            throw new RuntimeException("Aturan banner mismatch harus memuat styling teks monospaced untuk tag penanda.");
        }
    }

    /**
     * Memastikan public/css/staff.css memuat aturan CSS untuk kartu error Alur tidak valid (Figma Frame #257:1924):
     * - Kartu langkah bersorot border merah #FECACA atau #9110D440, latar belakang #FEF2F2
     * - Pesan error / status banner "Alur tidak valid: jabatan ganda." dengan badge "Error"
     */
    public function testStaffCssContainsInvalidRouteCardAndBannerRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        $css = file_get_contents($cssPath) ?: '';

        if (!preg_match('/(\.route-step-card\.error|\.route-step-card-error)[^{]*\{[^}]*#FEF2F2/si', $css)) {
            throw new RuntimeException("Kartu langkah alur error harus berlatar '#FEF2F2'.");
        }

        if (!preg_match('/(\.route-step-card\.error|\.route-step-card-error)[^{]*\{[^}]*(#FECACA|#9110D440)/si', $css)) {
            throw new RuntimeException("Kartu langkah alur error harus memiliki border '#FECACA' atau '#9110D440'.");
        }

        if (!str_contains($css, '.route-invalid-banner')) {
            throw new RuntimeException("Kelas CSS '.route-invalid-banner' belum didefinisikan pada public/css/staff.css.");
        }

        if (!preg_match('/\.route-invalid-banner[^{]*\{[^}]*#FEF2F2/si', $css)) {
            throw new RuntimeException("Aturan '.route-invalid-banner' harus berlatar '#FEF2F2'.");
        }

        if (!preg_match('/\.route-invalid-banner[^{]*\{[^}]*#FECACA/si', $css)) {
            throw new RuntimeException("Aturan '.route-invalid-banner' harus memiliki border '#FECACA'.");
        }

        if (!str_contains($css, '.badge-route-error')) {
            throw new RuntimeException("Kelas CSS '.badge-route-error' belum didefinisikan pada public/css/staff.css.");
        }

        if (!preg_match('/\.badge-route-error[^{]*\{[^}]*#EF4444/si', $css)) {
            throw new RuntimeException("Aturan '.badge-route-error' harus memiliki latar belakang merah (#EF4444).");
        }
    }

    /**
     * Memastikan view create dan edit me-render komponen visual banner peringatan penanda tidak cocok
     * dan kartu/banner error alur tidak valid (Figma #257:1820 & #257:1924)
     */
    public function testViewsRenderPlaceholderMismatchAndInvalidRouteComponents(): void {
        $createHtml = $this->renderCreateView();
        $editHtml = $this->renderEditView();

        foreach (['create' => $createHtml, 'edit' => $editHtml] as $viewName => $html) {
            // 1. Banner mismatch penanda
            if (!str_contains($html, 'route-mismatch-banner') && !str_contains($html, 'placeholder-mismatch-banner')) {
                throw new RuntimeException("View {$viewName} tidak memuat container banner mismatch penanda.");
            }
            if (!str_contains($html, 'Penanda tidak cocok:')) {
                throw new RuntimeException("View {$viewName} tidak memuat teks 'Penanda tidak cocok:'.");
            }
            if (!str_contains($html, '{{ttd_kajur}}')) {
                throw new RuntimeException("View {$viewName} tidak memuat penanda monospaced '{{ttd_kajur}}'.");
            }
            if (!str_contains($html, 'tidak ada langkah Tanda Tangan untuk Kajur')) {
                throw new RuntimeException("View {$viewName} tidak memuat pesan deskriptif langkah tanda tangan yang hilang.");
            }

            // 2. Kartu error alur tidak valid & pesan jabatan ganda
            if (!str_contains($html, 'Jabatan sudah ada di alur ini.')) {
                throw new RuntimeException("View {$viewName} tidak memuat pesan 'Jabatan sudah ada di alur ini.'.");
            }
            if (!str_contains($html, 'Alur tidak valid: jabatan ganda.')) {
                throw new RuntimeException("View {$viewName} tidak memuat banner status 'Alur tidak valid: jabatan ganda.'.");
            }
            if (!str_contains($html, 'badge-route-error') || !str_contains($html, 'Error')) {
                throw new RuntimeException("View {$viewName} tidak memuat badge 'Error' pada banner alur tidak valid.");
            }
        }
    }

    /**
     * Memastikan script JavaScript pada view menyediakan validasi di sisi client untuk mencegah submit
     * jika alur memiliki jabatan ganda atau konflik penanda
     */
    public function testViewsContainJsValidationGuards(): void {
        $createHtml = $this->renderCreateView();
        $editHtml = $this->renderEditView();

        foreach (['create' => $createHtml, 'edit' => $editHtml] as $viewName => $html) {
            if (!preg_match('/validateWorkflow|validateRouteSteps|checkDuplicateRoles/i', $html)) {
                throw new RuntimeException("View {$viewName} tidak memiliki fungsi JavaScript untuk memvalidasi alur dan mencegah duplikasi jabatan.");
            }
        }
    }

    /**
     * Memastikan controller DocumentTypeController menolak penyimpanan form jika terdapat alur ganda
     * atau penanda template yang tidak cocok
     */
    public function testControllerRejectsDuplicateRolesAndMismatchedPlaceholders(): void {
        $controllerFile = BASE_PATH . '/app/Controllers/Staff/DocumentTypeController.php';
        if (!file_exists($controllerFile)) {
            throw new RuntimeException("Berkas DocumentTypeController.php tidak ditemukan.");
        }

        $code = file_get_contents($controllerFile) ?: '';

        // Controller harus memiliki logika validasi duplikasi jabatan alur
        if (!preg_match('/jabatan ganda|duplikasi jabatan|array_unique/i', $code)) {
            throw new RuntimeException("DocumentTypeController belum mengimplementasikan validasi alur tidak valid / jabatan ganda.");
        }

        // Controller harus memiliki logika validasi penanda tidak cocok
        if (!preg_match('/penanda tidak cocok|ttd_kajur|scanMarkers|scanPdfMarkers|templateMarkers/i', $code)) {
            throw new RuntimeException("DocumentTypeController belum mengimplementasikan validasi konflik penanda template.");
        }
    }

    public function testWorkflowValidationRequiresBaseAndSignerMarkersForNoTuFlow(): void {
        $controller = new DocumentTypeController();
        $previousPost = $_POST;
        $previousFiles = $_FILES;
        $previousMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_FILES = [];

        try {
            $_POST = [
                'review_scope' => 'none',
                'workflow_steps' => ['Kajur', 'Kaprodi'],
                'workflow_actions' => ['sign', 'verify'],
                'template_markers' => '{{nomor_surat}}, {{qr_verifikasi}}, {{ttd_kajur}}',
            ];
            if ($controller->validateWorkflowStepsAndMarkers(new Request()) !== null) {
                throw new RuntimeException('Alur tanpa pemeriksaan TU dengan penanda wajib harus valid.');
            }

            $_POST['template_markers'] = '{{nomor_surat}}, {{qr_verifikasi}}';
            $missingSigner = $controller->validateWorkflowStepsAndMarkers(new Request());
            if (!is_string($missingSigner) || !str_contains($missingSigner, '{{ttd_kajur}}')) {
                throw new RuntimeException('Alur yang memiliki langkah Tanda Tangan harus mewajibkan penanda TTD terkait.');
            }

            $_POST['workflow_actions'] = ['verify', 'verify'];
            $_POST['template_markers'] = '{{nomor_surat}}, {{qr_verifikasi}}, {{ttd_kajur}}';
            $unexpectedSigner = $controller->validateWorkflowStepsAndMarkers(new Request());
            if (!is_string($unexpectedSigner) || !str_contains($unexpectedSigner, 'tidak memiliki langkah Tanda Tangan')) {
                throw new RuntimeException('Penanda TTD tanpa langkah Tanda Tangan harus ditolak.');
            }

            $_POST = [
                'flow_choice' => 'dosen',
                'review_scope' => 'dosen',
                'template_markers' => '',
            ];
            $missingBase = $controller->validateWorkflowStepsAndMarkers(new Request());
            if (!is_string($missingBase) || !str_contains($missingBase, '{{nomor_surat}}')) {
                throw new RuntimeException('Alur langsung ke dosen tetap wajib memuat penanda dasar.');
            }

            $_POST['template_markers'] = '{{nomor_surat}}, {{qr_verifikasi}}';
            $missingLecturerMarker = $controller->validateWorkflowStepsAndMarkers(new Request());
            if (!is_string($missingLecturerMarker) || !str_contains($missingLecturerMarker, '{{ttd_dosen_tujuan}}')) {
                throw new RuntimeException('Alur langsung ke dosen wajib memuat penanda tanda tangan dosen tujuan.');
            }
        } finally {
            $_POST = $previousPost;
            $_FILES = $previousFiles;
            if ($previousMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $previousMethod;
            }
        }
    }
}
