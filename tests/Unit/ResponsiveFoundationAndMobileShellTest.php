<?php

declare(strict_types=1);

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__, 2);

// 1. Seluruh tata letak peran memuat responsive.css setelah $stylesheets
$roleLayouts = [
    'app/Views/layouts/app.php',
    'app/Views/layouts/staff.php',
    'app/Views/layouts/dosen.php',
    'app/Views/layouts/admin.php',
];

foreach ($roleLayouts as $layoutPath) {
    $content = file_get_contents($root . '/' . $layoutPath);
    assert_true($content !== false, "Layout {$layoutPath} harus dapat dibaca");

    $stylesheetsPos = strpos($content, '$stylesheets');
    $responsivePos = strpos($content, "asset('css/responsive.css')");

    assert_true($stylesheetsPos !== false, "{$layoutPath} harus memiliki loop \$stylesheets");
    assert_true($responsivePos !== false, "{$layoutPath} harus memuat css/responsive.css");
    assert_true(
        $responsivePos > $stylesheetsPos,
        "{$layoutPath} harus memuat css/responsive.css setelah \$stylesheets"
    );
}

// 2. Tata letak publik memiliki kelas responsif untuk header, main, dan footer
$publicLayout = file_get_contents($root . '/app/Views/layouts/public.php');
assert_true($publicLayout !== false, 'public.php harus dapat dibaca');
assert_true(strpos($publicLayout, 'public-layout') !== false, 'public.php harus memiliki class public-layout');
assert_true(strpos($publicLayout, 'public-header') !== false, 'public.php harus memiliki class public-header');
assert_true(strpos($publicLayout, 'public-main') !== false, 'public.php harus memiliki class public-main');
assert_true(strpos($publicLayout, 'public-footer') !== false, 'public.php harus memiliki class public-footer');

// 3. app.js menangani openMobileSidebar, closeMobileSidebar, backdrop, body scroll lock, Escape, dan klik tautan
$appJs = file_get_contents($root . '/public/js/app.js');
assert_true($appJs !== false, 'public/js/app.js harus dapat dibaca');
assert_true(strpos($appJs, 'window.openMobileSidebar') !== false, 'app.js harus mendefinisikan window.openMobileSidebar');
assert_true(strpos($appJs, 'window.closeMobileSidebar') !== false, 'app.js harus mendefinisikan window.closeMobileSidebar');
assert_true(strpos($appJs, 'window.toggleMobileSidebar') !== false, 'app.js harus mendefinisikan window.toggleMobileSidebar');
assert_true(strpos($appJs, 'sidebarBackdrop') !== false, 'app.js harus mengelola #sidebarBackdrop');
assert_true(strpos($appJs, 'sidebar-open') !== false, 'app.js harus mengunci gulir tubuh dengan class sidebar-open');
assert_true(strpos($appJs, "e.key === 'Escape'") !== false, 'app.js harus menutup sidebar saat tombol Escape ditekan');
assert_true(strpos($appJs, "sidebar.querySelectorAll('a[href]')") !== false, 'app.js harus menutup sidebar saat tautan menu diklik');

// 4. responsive.css memiliki 4 breakpoint standar, kunci gulir, elipsis breadcrumb, popover notifikasi aman, dan tata letak publik
$responsiveCss = file_get_contents($root . '/public/css/responsive.css');
assert_true($responsiveCss !== false, 'public/css/responsive.css harus dapat dibaca');
assert_true(strpos($responsiveCss, '@media (max-width: 1200px)') !== false, 'responsive.css harus memiliki breakpoint 1200px');
assert_true(strpos($responsiveCss, '@media (max-width: 992px)') !== false, 'responsive.css harus memiliki breakpoint 992px');
assert_true(strpos($responsiveCss, '@media (max-width: 768px)') !== false, 'responsive.css harus memiliki breakpoint 768px');
assert_true(strpos($responsiveCss, '@media (max-width: 576px)') !== false, 'responsive.css harus memiliki breakpoint 576px');
assert_true(strpos($responsiveCss, 'body.sidebar-open') !== false, 'responsive.css harus mengunci overflow pada body.sidebar-open');
assert_true(strpos($responsiveCss, '.notif-dropdown-menu') !== false, 'responsive.css harus mengatur lebar responsif .notif-dropdown-menu');
assert_true(strpos($responsiveCss, '.breadcrumb-current') !== false, 'responsive.css harus mengatur elipsis pada .breadcrumb-current');
assert_true(strpos($responsiveCss, '.public-header') !== false, 'responsive.css harus mengatur .public-header');
assert_true(strpos($responsiveCss, '.public-main') !== false, 'responsive.css harus mengatur .public-main');
assert_true(strpos($responsiveCss, '.public-footer') !== false, 'responsive.css harus mengatur .public-footer');
