<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Session;
use RuntimeException;

class StaffGlobalCssLayoutAndGlossaryTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testAlertErrorStyledInComponentsCss',
            'testStaffLayoutRendersScriptsAndIsolatesActivityLogsCss',
            'testAppJsHasSingleMobileSidebarHelpersAndSafeShowLoading',
            'testUnitAndPositionHelpersPreventDuplicatePrefixesAndUnits',
            'testStaffViewsComplyWithGlossaryTerminology',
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

    private function assert(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testAlertErrorStyledInComponentsCss(): void {
        $css = file_get_contents(BASE_PATH . '/public/css/components.css') ?: '';
        $this->assert(
            str_contains($css, '.alert-error'),
            'public/css/components.css harus mendefinisikan gaya .alert-error'
        );

        \App\Helpers\Flash::set('error', 'Terjadi kesalahan validasi');
        ob_start();
        include BASE_PATH . '/app/Views/components/alert.php';
        $alertHtml = ob_get_clean() ?: '';
        $this->assert(
            str_contains($alertHtml, 'class="alert alert-error"') && str_contains($alertHtml, 'Terjadi kesalahan validasi'),
            'components/alert.php harus merender alert-error untuk Flash::set(error)'
        );
    }

    public function testStaffLayoutRendersScriptsAndIsolatesActivityLogsCss(): void {
        Session::set('user', [
            'id' => 1,
            'name' => 'Staff TU Test',
            'role' => 'staff_tu',
            'academic_unit_type' => 'prodi',
            'unit_name' => 'Teknik Informatika',
        ]);

        $title = 'Test';
        $content = '<div>Konten</div>';
        $scripts = ['js/test-page-script.js'];
        $stylesheets = [];

        ob_start();
        include BASE_PATH . '/app/Views/layouts/staff.php';
        $html = ob_get_clean() ?: '';

        $this->assert(
            str_contains($html, 'js/test-page-script.js'),
            'layouts/staff.php harus merender daftar $scripts opsional'
        );
        $this->assert(
            !str_contains($html, 'css/activity-logs.css'),
            'layouts/staff.php tidak boleh memuat activity-logs.css secara global'
        );

        $activityController = file_get_contents(BASE_PATH . '/app/Controllers/Staff/ActivityLogController.php') ?: '';
        $this->assert(
            str_contains($activityController, 'css/activity-logs.css'),
            'ActivityLogController harus memuat css/activity-logs.css lewat $stylesheets'
        );

        $activityCss = file_get_contents(BASE_PATH . '/public/css/activity-logs.css') ?: '';
        $this->assert(
            preg_match('/\.staff-activity-logs-page\s+\.staff-table\b/', $activityCss) === 1
            && preg_match('/\.staff-activity-logs-page\s+\.staff-doc-title\b/', $activityCss) === 1
            && preg_match('/\.staff-activity-logs-page\s+\.staff-user-name\b/', $activityCss) === 1,
            'activity-logs.css harus men-scope .staff-table, .staff-doc-title, dan .staff-user-name di bawah .staff-activity-logs-page'
        );

        $activityView = file_get_contents(BASE_PATH . '/app/Views/staff/activity-logs/index.php') ?: '';
        $this->assert(
            str_contains($activityView, 'staff-activity-logs-page'),
            'activity-logs/index.php harus memiliki class pembungkus staff-activity-logs-page'
        );
    }

    public function testAppJsHasSingleMobileSidebarHelpersAndSafeShowLoading(): void {
        $js = file_get_contents(BASE_PATH . '/public/js/app.js') ?: '';

        $this->assert(
            substr_count($js, 'window.toggleMobileSidebar =') === 1,
            'app.js harus memiliki tepat satu definisi window.toggleMobileSidebar'
        );
        $this->assert(
            substr_count($js, 'window.closeMobileSidebar =') === 1,
            'app.js harus memiliki tepat satu definisi window.closeMobileSidebar'
        );
        $this->assert(
            str_contains($js, "classList.add('sidebar-open')") && str_contains($js, 'aria-expanded'),
            'app.js harus mempertahankan scroll lock (sidebar-open) dan aria-expanded'
        );
        $this->assert(
            !str_contains($js, '${message}'),
            'window.showLoading() di app.js tidak boleh menyisipkan ${message} mentah ke innerHTML'
        );
    }

    public function testUnitAndPositionHelpersPreventDuplicatePrefixesAndUnits(): void {
        $this->assert(
            function_exists('format_unit_label') && function_exists('format_position_with_unit'),
            'Helper format_unit_label dan format_position_with_unit harus tersedia di app/Helpers/functions.php'
        );

        $this->assert(
            format_unit_label('Jurusan Teknik Informatika dan Komputer', 'Jurusan') === 'Jurusan Teknik Informatika dan Komputer',
            'format_unit_label tidak boleh menghasilkan Jurusan Jurusan'
        );
        $this->assert(
            format_unit_label('Jurusan Teknik Informatika dan Komputer', 'Prodi') === 'Jurusan Teknik Informatika dan Komputer',
            'format_unit_label tidak boleh menghasilkan Prodi Jurusan'
        );
        $this->assert(
            format_unit_label('Teknik Informatika', 'Prodi') === 'Prodi Teknik Informatika',
            'format_unit_label harus menambahkan prefiks jika belum ada'
        );
        $this->assert(
            format_position_with_unit('Kepala Program Studi Teknik Informatika', 'Teknik Informatika') === 'Kepala Program Studi Teknik Informatika',
            'format_position_with_unit tidak boleh menggandakan nama unit pada jabatan'
        );
        $this->assert(
            format_position_with_unit('Ketua Jurusan', 'Jurusan Teknik Informatika') === 'Ketua Jurusan Teknik Informatika',
            'format_position_with_unit tidak boleh menghasilkan Ketua Jurusan Jurusan'
        );

        $user = [
            'id' => 2,
            'name' => 'Budi Santoso',
            'role' => 'staff_tu',
            'academic_unit_type' => 'jurusan',
            'unit_name' => 'Jurusan Teknik Informatika dan Komputer',
        ];
        $stats = [];
        $quickActions = [];
        $banners = [];
        $oldestDocuments = [];
        ob_start();
        include BASE_PATH . '/app/Views/staff/beranda/index.php';
        $berandaHtml = ob_get_clean() ?: '';

        $this->assert(
            !str_contains($berandaHtml, 'Jurusan Jurusan'),
            'beranda/index.php tidak boleh menampilkan prefiks ganda Jurusan Jurusan'
        );
    }

    public function testStaffViewsComplyWithGlossaryTerminology(): void {
        $sidebar = file_get_contents(BASE_PATH . '/app/Views/components/sidebar-staff.php') ?: '';
        $this->assert(!str_contains($sidebar, 'Pengajuan Masal'), 'sidebar-staff.php tidak boleh mengandung typo Pengajuan Masal');
        $this->assert(str_contains($sidebar, 'Pengajuan Massal'), 'sidebar-staff.php harus menggunakan Pengajuan Massal');

        foreach (['dalam-proses.php', 'ditarik.php', 'selesai.php'] as $file) {
            $content = file_get_contents(BASE_PATH . '/app/Views/staff/pengajuan-saya/' . $file) ?: '';
            $this->assert(!str_contains($content, 'Pengajuan Masal'), $file . ' tidak boleh mengandung Pengajuan Masal');
            $this->assert(!str_contains($content, 'No. Pengajuan'), $file . ' harus mengganti No. Pengajuan ke Kode Pengajuan');
            $this->assert(str_contains($content, 'Kode Pengajuan'), $file . ' harus mengandung Kode Pengajuan');
        }

        $beranda = file_get_contents(BASE_PATH . '/app/Views/staff/beranda/index.php') ?: '';
        $this->assert(!str_contains($beranda, 'No. Pengajuan'), 'beranda/index.php harus menggunakan Kode Pengajuan');
        $this->assert(str_contains($beranda, 'Kode Pengajuan'), 'beranda/index.php harus mengandung Kode Pengajuan');
        $this->assert(str_contains($beranda, 'NIM / NIP'), 'beranda/index.php harus menampilkan kolom NIM / NIP');

        $dataTable = file_get_contents(BASE_PATH . '/app/Views/components/data-table.php') ?: '';
        $this->assert(!str_contains($dataTable, 'NO. PENGAJUAN'), 'data-table.php harus menggunakan KODE PENGAJUAN');
        $this->assert(str_contains($dataTable, 'KODE PENGAJUAN'), 'data-table.php harus mengandung KODE PENGAJUAN');

        $staffQueueJs = file_get_contents(BASE_PATH . '/public/js/staff-queue.js') ?: '';
        $this->assert(!str_contains($staffQueueJs, 'NO. PENGAJUAN'), 'staff-queue.js harus menggunakan KODE PENGAJUAN');
        $this->assert(str_contains($staffQueueJs, 'KODE PENGAJUAN'), 'staff-queue.js harus mengandung KODE PENGAJUAN');

        $activityLogs = file_get_contents(BASE_PATH . '/app/Views/staff/activity-logs/index.php') ?: '';
        $this->assert(!str_contains($activityLogs, 'NO. PENGAJUAN'), 'activity-logs/index.php harus menggunakan KODE PENGAJUAN');
        $this->assert(str_contains($activityLogs, 'KODE PENGAJUAN'), 'activity-logs/index.php harus mengandung KODE PENGAJUAN');

        $queueDetail = file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/detail.php') ?: '';
        $forwardModal = file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/modals/forward-modal.php') ?: '';
        $this->assert(
            !str_contains(strtolower($queueDetail), 'checklist verifikasi'),
            'document-queue/detail.php tidak boleh menggunakan istilah Checklist verifikasi'
        );
        $this->assert(
            str_contains($queueDetail . "\n" . $forwardModal, 'Kriteria Kelayakan Berkas Awal'),
            'document-queue/detail.php + forward-modal.php harus menggunakan istilah Kriteria Kelayakan Berkas Awal'
        );
        $this->assert(
            str_contains($queueDetail, "'NIP'") || str_contains($queueDetail, '"NIP"'),
            'document-queue/detail.php harus mendukung label NIP untuk pemohon Dosen'
        );
    }
}
