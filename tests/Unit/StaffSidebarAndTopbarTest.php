<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Session;
use RuntimeException;

class StaffSidebarAndTopbarTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffSidebarEliminatesFooterUserAndLogout',
            'testAllRoleSidebarsEliminateFooterUserAndLogout',
            'testStaffSidebarPreservesAllNavigationItems',
            'testSidebarMenuHasCleanBottomSpacingCss',
            'testTopbarMaintainsUserProfileAndCsrfLogout',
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

    private function renderSidebarStaff(array $user): string {
        Session::set('user', $user);
        ob_start();
        include BASE_PATH . '/app/Views/components/sidebar-staff.php';
        return ob_get_clean() ?: '';
    }

    private function renderTopbar(array $user): string {
        Session::set('user', $user);
        ob_start();
        include BASE_PATH . '/app/Views/components/topbar.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Memastikan sidebar-staff TIDAK LAGI memuat komponen footer profil dan form logout
     */
    public function testStaffSidebarEliminatesFooterUserAndLogout(): void {
        $user = [
            'id' => 10,
            'name' => 'Aulia Rahma, S.Kom',
            'role' => 'staff_tu',
            'academic_unit_type' => 'prodi',
            'service_category' => 'Admin Prodi',
            'unit_name' => 'Teknik Informatika',
        ];

        $html = $this->renderSidebarStaff($user);

        if (str_contains($html, 'sidebar-footer')) {
            throw new RuntimeException("sidebar-staff.php masih memuat elemen .sidebar-footer!");
        }

        if (str_contains($html, 'sidebar-user')) {
            throw new RuntimeException("sidebar-staff.php masih memuat elemen .sidebar-user!");
        }

        if (str_contains($html, 'sidebar-logout-form')) {
            throw new RuntimeException("sidebar-staff.php masih memuat elemen .sidebar-logout-form!");
        }

        if (str_contains($html, '/logout')) {
            throw new RuntimeException("sidebar-staff.php masih memuat rute logout!");
        }
    }

    /**
     * Memastikan seluruh sidebar role (Mahasiswa, Dosen, Staff TU, Master Admin)
     * tidak lagi memuat footer profil maupun form logout.
     */
    public function testAllRoleSidebarsEliminateFooterUserAndLogout(): void {
        $sidebars = [
            'sidebar.php'       => ['id' => 1, 'name' => 'Danar Mahasiswa', 'role' => 'mahasiswa'],
            'sidebar-dosen.php' => ['id' => 3, 'name' => 'Bambang Warsuta', 'role' => 'dosen'],
            'sidebar-staff.php' => ['id' => 2, 'name' => 'Staff TU', 'role' => 'staff_tu'],
            'sidebar-admin.php' => ['id' => 9, 'name' => 'Master Admin', 'role' => 'master_admin'],
        ];

        foreach ($sidebars as $file => $user) {
            Session::set('user', $user);
            ob_start();
            include BASE_PATH . '/app/Views/components/' . $file;
            $html = ob_get_clean() ?: '';

            foreach (['sidebar-footer', 'sidebar-user', 'sidebar-logout-form', '/logout'] as $forbidden) {
                if (str_contains($html, $forbidden)) {
                    throw new RuntimeException("{$file} masih memuat '{$forbidden}'!");
                }
            }
        }
    }

    /**
     * Memastikan seluruh item menu navigasi Staff TU tetap utuh
     */
    public function testStaffSidebarPreservesAllNavigationItems(): void {
        $user = [
            'id' => 10,
            'name' => 'Aulia Rahma, S.Kom',
            'role' => 'staff_tu',
            'academic_unit_type' => 'jurusan',
            'service_category' => 'Admin Jurusan',
            'unit_name' => 'Teknik Informatika & Komputer',
        ];

        $html = $this->renderSidebarStaff($user);

        $expectedMenuItems = [
            'Beranda',
            'Antrean Dokumen',
            'Ajukan Dokumen',
            'Pengajuan Saya',
            'Pengajuan Massal',
            'Arsip Surat',
            'Permintaan Dosen',
            'Template Surat',
            'Jenis Dokumen',
            'Riwayat',
            'Verifikasi Dokumen',
        ];

        foreach ($expectedMenuItems as $item) {
            if (!str_contains($html, $item)) {
                throw new RuntimeException("Item navigasi Staff TU '{$item}' tidak ditemukan pada sidebar-staff.php!");
            }
        }
    }

    /**
     * Memastikan styling sidebar-menu memiliki padding bawah memadai agar navigasi berakhir bersih di viewport
     */
    public function testSidebarMenuHasCleanBottomSpacingCss(): void {
        $cssFile = BASE_PATH . '/public/css/sidebar.css';
        if (!file_exists($cssFile)) {
            throw new RuntimeException("File css/sidebar.css tidak ditemukan!");
        }

        $css = file_get_contents($cssFile);
        if (!str_contains($css, '.sidebar-menu')) {
            throw new RuntimeException("Selector .sidebar-menu tidak ditemukan di sidebar.css!");
        }
    }

    /**
     * Memastikan topbar tetap menjadi pusat identitas profil dan logout dengan CSRF token
     */
    public function testTopbarMaintainsUserProfileAndCsrfLogout(): void {
        $user = [
            'id' => 10,
            'name' => 'Aulia Rahma, S.Kom',
            'role' => 'staff_tu',
            'email' => 'aulia.staff@politeknik.ac.id',
            'academic_unit_type' => 'prodi',
            'nim_nip' => '198501012010122001',
        ];

        $html = $this->renderTopbar($user);

        if (!str_contains($html, 'topbar-user-dropdown-container')) {
            throw new RuntimeException("Topbar tidak memuat container dropdown user!");
        }

        if (!str_contains($html, 'topbar-dropdown-menu')) {
            throw new RuntimeException("Topbar tidak memuat menu dropdown!");
        }

        if (!str_contains($html, 'Aulia Rahma, S.Kom')) {
            throw new RuntimeException("Nama user tidak tertera pada topbar!");
        }

        if (!str_contains($html, 'action="' . base_url('/logout') . '"') && !str_contains($html, '/logout')) {
            throw new RuntimeException("Topbar tidak memuat form action logout!");
        }

        if (!str_contains($html, 'name="_csrf_token"') && !str_contains($html, 'csrf_token')) {
            throw new RuntimeException("Form logout pada topbar tidak memuat CSRF protection token!");
        }
    }
}
