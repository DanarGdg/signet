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

    public function runAll(): array
    {
        $tests = [
            'testRoleLayoutsLoadResponsiveCssAfterModuleStylesheets',
            'testPublicLayoutHasResponsiveClasses',
            'testAppJsHandlesMobileSidebarDrawerBackdropScrollLockAndEscape',
            'testResponsiveCssHasFourBreakpointsAndNoConflictingAuthCardPadding',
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
}
