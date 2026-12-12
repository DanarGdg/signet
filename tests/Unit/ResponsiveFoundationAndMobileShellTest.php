<?php

declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class ResponsiveFoundationAndMobileShellTest
{
    private string $root;

    public function __construct()
    {
        $this->root = dirname(__DIR__, 2);
    }

    private function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function readResponsiveCss(): string
    {
        $responsiveCss = file_get_contents($this->root . '/public/css/responsive.css');
        $this->assertTrue($responsiveCss !== false, 'public/css/responsive.css harus dapat dibaca');
        return $responsiveCss;
    }

    public function runAll(): array
    {
        $tests = [
            'testRoleLayoutsLoadResponsiveCssAfterModuleStylesheets',
            'testPublicLayoutHasResponsiveClasses',
            'testAppJsHandlesMobileSidebarDrawerBackdropScrollLockAndEscape',
            'testResponsiveCssHasFourBreakpointsAndNoConflictingAuthCardPadding',
            'testTopbarTightensSpacingAndPreservesBreadcrumbEllipsisOnSmallScreens',
            'testUltrawideContentAreaBoundsPreserveStandardDesktopLayout',
            'testCoarsePointerTouchTargetsMeetMinimum44pxWithoutAffectingDesktop',
            'testPublicLayoutLoadsResponsiveCssAfterLandingCss',
            'testPublicNavbarSwitchesToHamburgerAtTabletBreakpoint992px',
            'testAuthStylesUseDynamicViewportHeightAndCompactMobileTopbar',
            'testVerificationViewsAndStylesSupportSmallMobileStacking',
        ];

        $results = [];
        foreach ($tests as $test) {
            $this->$test();
            $results[$test] = ['passed' => true];
        }

        return $results;
    }

    public function testRoleLayoutsLoadResponsiveCssAfterModuleStylesheets(): void
    {
        $roleLayouts = [
            'app/Views/layouts/app.php',
            'app/Views/layouts/staff.php',
            'app/Views/layouts/dosen.php',
            'app/Views/layouts/admin.php',
        ];

        foreach ($roleLayouts as $layoutPath) {
            $content = file_get_contents($this->root . '/' . $layoutPath);
            $this->assertTrue($content !== false, "Layout {$layoutPath} harus dapat dibaca");

            $stylesheetsPos = strpos($content, '$stylesheets');
            $responsivePos = strpos($content, "asset('css/responsive.css')");

            $this->assertTrue($stylesheetsPos !== false, "{$layoutPath} harus memiliki loop \$stylesheets");
            $this->assertTrue($responsivePos !== false, "{$layoutPath} harus memuat css/responsive.css");
            $this->assertTrue(
                $responsivePos > $stylesheetsPos,
                "{$layoutPath} harus memuat css/responsive.css setelah \$stylesheets"
            );
        }
    }

    public function testPublicLayoutHasResponsiveClasses(): void
    {
        $publicLayout = file_get_contents($this->root . '/app/Views/layouts/public.php');
        $this->assertTrue($publicLayout !== false, 'public.php harus dapat dibaca');
        $this->assertTrue(strpos($publicLayout, 'public-layout') !== false, 'public.php harus memiliki class public-layout');
        $this->assertTrue(strpos($publicLayout, 'public-navbar') !== false, 'public.php harus memiliki class public-navbar');
        $this->assertTrue(strpos($publicLayout, 'public-main') !== false, 'public.php harus memiliki class public-main');
        $this->assertTrue(strpos($publicLayout, 'public-footer') !== false, 'public.php harus memiliki class public-footer');
    }

    public function testAppJsHandlesMobileSidebarDrawerBackdropScrollLockAndEscape(): void
    {
        $appJs = file_get_contents($this->root . '/public/js/app.js');
        $this->assertTrue($appJs !== false, 'public/js/app.js harus dapat dibaca');
        $this->assertTrue(strpos($appJs, 'window.openMobileSidebar') !== false, 'app.js harus mendefinisikan window.openMobileSidebar');
        $this->assertTrue(strpos($appJs, 'window.closeMobileSidebar') !== false, 'app.js harus mendefinisikan window.closeMobileSidebar');
        $this->assertTrue(strpos($appJs, 'window.toggleMobileSidebar') !== false, 'app.js harus mendefinisikan window.toggleMobileSidebar');
        $this->assertTrue(strpos($appJs, 'sidebarBackdrop') !== false, 'app.js harus mengelola #sidebarBackdrop');
        $this->assertTrue(strpos($appJs, 'sidebar-open') !== false, 'app.js harus mengunci gulir tubuh dengan class sidebar-open');
        $this->assertTrue(strpos($appJs, "e.key === 'Escape'") !== false, 'app.js harus menutup sidebar saat tombol Escape ditekan');
        $this->assertTrue(strpos($appJs, "sidebar.querySelectorAll('a[href]')") !== false, 'app.js harus menutup sidebar saat tautan menu diklik');
    }

    public function testResponsiveCssHasFourBreakpointsAndNoConflictingAuthCardPadding(): void
    {
        $responsiveCss = file_get_contents($this->root . '/public/css/responsive.css');
        $this->assertTrue($responsiveCss !== false, 'public/css/responsive.css harus dapat dibaca');
        $this->assertTrue(strpos($responsiveCss, '@media (max-width: 1200px)') !== false, 'responsive.css harus memiliki breakpoint 1200px');
        $this->assertTrue(strpos($responsiveCss, '@media (max-width: 992px)') !== false, 'responsive.css harus memiliki breakpoint 992px');
        $this->assertTrue(strpos($responsiveCss, '@media (max-width: 768px)') !== false, 'responsive.css harus memiliki breakpoint 768px');
        $this->assertTrue(strpos($responsiveCss, '@media (max-width: 576px)') !== false, 'responsive.css harus memiliki breakpoint 576px');
        $this->assertTrue(strpos($responsiveCss, 'body.sidebar-open') !== false, 'responsive.css harus mengunci overflow pada body.sidebar-open');
        $this->assertTrue(strpos($responsiveCss, '.notif-dropdown-menu') !== false, 'responsive.css harus mengatur lebar responsif .notif-dropdown-menu');
        $this->assertTrue(strpos($responsiveCss, '.breadcrumb-current') !== false, 'responsive.css harus mengatur elipsis pada .breadcrumb-current');
        $this->assertTrue(strpos($responsiveCss, '.public-header') !== false, 'responsive.css harus mengatur .public-header');
        $this->assertTrue(strpos($responsiveCss, '.public-main') !== false, 'responsive.css harus mengatur .public-main');
        $landingCss = file_get_contents($this->root . '/public/css/landing.css') ?: '';
        $this->assertTrue(strpos($landingCss, '.public-footer') !== false, 'landing.css harus mengatur .public-footer');
        $this->assertTrue(strpos($responsiveCss, '.auth-card {') === false, 'responsive.css tidak boleh menimpa padding .auth-card');
    }

    public function testTopbarTightensSpacingAndPreservesBreadcrumbEllipsisOnSmallScreens(): void
    {
        $responsiveCss = $this->readResponsiveCss();
        $this->assertTrue(
            strpos($responsiveCss, '.topbar-right') !== false,
            'responsive.css harus merapatkan jarak .topbar-right pada layar <= 576px'
        );
        $this->assertTrue(
            strpos($responsiveCss, '.topbar-avatar') !== false,
            'responsive.css harus menyesuaikan ukuran .topbar-avatar pada layar kecil'
        );
        $this->assertTrue(
            strpos($responsiveCss, '.topbar-user-trigger') !== false,
            'responsive.css harus merapatkan padding/gap .topbar-user-trigger pada layar kecil'
        );
        $this->assertTrue(
            strpos($responsiveCss, 'max-height: calc(100dvh') !== false,
            'responsive.css harus membatasi tinggi dropdown notifikasi berdasarkan 100dvh pada layar kecil'
        );
    }

    public function testUltrawideContentAreaBoundsPreserveStandardDesktopLayout(): void
    {
        $responsiveCss = $this->readResponsiveCss();
        $this->assertTrue(
            strpos($responsiveCss, '@media (min-width: 1600px)') !== false,
            'responsive.css harus membatasi aturan ultrawide pada @media (min-width: 1600px) agar desktop 1280px-1440px identik'
        );
        $this->assertTrue(
            strpos($responsiveCss, 'max-width: 1440px') !== false,
            'responsive.css harus membatasi konten umum ultrawide hingga 1440px terpusat'
        );
        $this->assertTrue(
            strpos($responsiveCss, 'max-width: 1600px') !== false,
            'responsive.css harus memberi batas hingga 1600px untuk halaman tabel padat di layar ultrawide'
        );
    }

    public function testCoarsePointerTouchTargetsMeetMinimum44pxWithoutAffectingDesktop(): void
    {
        $responsiveCss = $this->readResponsiveCss();
        $this->assertTrue(
            strpos($responsiveCss, '@media (pointer: coarse)') !== false,
            'responsive.css harus mendefinisikan blok @media (pointer: coarse) terpisah untuk target sentuh'
        );
        $this->assertTrue(
            strpos($responsiveCss, 'min-width: 44px') !== false && strpos($responsiveCss, 'min-height: 44px') !== false,
            'responsive.css harus memastikan kontrol shell dan tutup modal minimal 44x44px pada perangkat sentuh'
        );
    }

    public function testPublicLayoutLoadsResponsiveCssAfterLandingCss(): void
    {
        $publicLayout = file_get_contents($this->root . '/app/Views/layouts/public.php');
        $this->assertTrue($publicLayout !== false, 'app/Views/layouts/public.php harus dapat dibaca');

        $landingPos = strpos($publicLayout, "asset('css/landing.css')");
        $responsivePos = strpos($publicLayout, "asset('css/responsive.css')");

        $this->assertTrue($landingPos !== false, 'public.php harus memuat css/landing.css');
        $this->assertTrue($responsivePos !== false, 'public.php harus memuat css/responsive.css');
        $this->assertTrue(
            $responsivePos > $landingPos,
            'public.php harus memuat css/responsive.css setelah css/landing.css agar aturan responsif tidak tertimpa'
        );

        $responsiveCss = $this->readResponsiveCss();
        $this->assertTrue(
            preg_match('/\.public-layout\s*\{[^}]*background-color\s*:\s*var\(--bg-content\)/s', $responsiveCss) !== 1,
            'responsive.css tidak boleh menimpa warna latar putih .public-layout dengan var(--bg-content)'
        );
    }

    public function testPublicNavbarSwitchesToHamburgerAtTabletBreakpoint992px(): void
    {
        $landingCss = file_get_contents($this->root . '/public/css/landing.css');
        $this->assertTrue($landingCss !== false, 'public/css/landing.css harus dapat dibaca');

        $this->assertTrue(
            preg_match('/@media\s*\(max-width:\s*992px\)\s*\{[^@]*\.public-nav-toggle\s*\{[^}]*display:\s*inline-flex/s', $landingCss) === 1,
            'landing.css harus mengaktifkan tombol hamburger .public-nav-toggle mulai dari @media (max-width: 992px)'
        );
        $this->assertTrue(
            preg_match('/@media\s*\(max-width:\s*576px\)\s*\{[^@]*\.public-container\s*\{/s', $landingCss) === 1,
            'landing.css harus memiliki penyesuaian jarak tepi .public-container dan tipografi pada @media (max-width: 576px)'
        );
    }

    public function testAuthStylesUseDynamicViewportHeightAndCompactMobileTopbar(): void
    {
        $authCss = file_get_contents($this->root . '/public/css/auth.css');
        $this->assertTrue($authCss !== false, 'public/css/auth.css harus dapat dibaca');

        $this->assertTrue(
            preg_match('/\.auth-wrapper\s*\{[^}]*min-height:\s*100vh;[^}]*min-height:\s*100dvh;/s', $authCss) === 1,
            'auth.css harus menetapkan min-height: 100dvh dengan fallback 100vh pada .auth-wrapper'
        );
        $this->assertTrue(
            preg_match('/@media\s*\(max-width:\s*576px\)\s*\{[^@]*\.auth-topbar\s*\{/s', $authCss) === 1,
            'auth.css harus menyesuaikan .auth-topbar pada layar <= 576px agar tautan kembali dan bantuan tidak berdesakan'
        );
        $this->assertTrue(
            preg_match('/@media\s*\(max-width:\s*576px\)\s*\{[^@]*\.auth-captcha-modal\s*\{/s', $authCss) === 1,
            'auth.css harus menyesuaikan .auth-captcha-modal pada layar <= 576px agar muat di viewport kecil'
        );
    }

    public function testVerificationViewsAndStylesSupportSmallMobileStacking(): void
    {
        $portalVerifView = file_get_contents($this->root . '/app/Views/mahasiswa/verification/index.php');
        $this->assertTrue($portalVerifView !== false, 'app/Views/mahasiswa/verification/index.php harus dapat dibaca');

        $this->assertTrue(
            strpos($portalVerifView, 'verif-timeline-row') !== false,
            'Halaman verifikasi portal harus menggunakan class verif-timeline-row agar baris jenjang pengesahan membungkus rapi di layar kecil'
        );

        $responsiveCss = $this->readResponsiveCss();
        $this->assertTrue(
            strpos($responsiveCss, '.verif-timeline-row') !== false,
            'responsive.css harus mengatur penataan responsif .verif-timeline-row pada layar <= 576px'
        );
    }
}
