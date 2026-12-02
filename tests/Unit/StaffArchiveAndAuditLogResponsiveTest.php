<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__, 2);

// 1. Buku Besar Arsip (app/Views/staff/archive/index.php)
$archiveView = file_get_contents($baseDir . '/app/Views/staff/archive/index.php');
assert($archiveView !== false, 'staff/archive/index.php must exist');

// 4 -> 2 -> 1 metric grid
assert(str_contains($archiveView, '@media (max-width: 992px)'), 'Archive view must have 992px breakpoint');
assert(str_contains($archiveView, '@media (max-width: 576px)'), 'Archive view must have 576px breakpoint');
assert(str_contains($archiveView, '.staff-stats-grid'), 'Archive view must style .staff-stats-grid');

// Safe scroll wrapper for archive table
assert(
    str_contains($archiveView, 'class="table-responsive"') || str_contains($archiveView, 'overflow-x: auto'),
    'Archive table must be in a safe horizontal scroll wrapper'
);

// Drawer responsiveness: 100vw & 100dvh at <= 576px, key-value stacking, footer button wrapping
assert(str_contains($archiveView, '100vw'), 'Archive drawer must use 100vw on <= 576px');
assert(str_contains($archiveView, '100dvh'), 'Archive drawer must use 100dvh');
assert(str_contains($archiveView, 'archive-kv-row'), 'Archive drawer key-value rows must use .archive-kv-row class for responsive stacking');
assert(str_contains($archiveView, 'archive-drawer-footer-actions'), 'Archive drawer footer actions must use .archive-drawer-footer-actions class');

// 2. Log Audit Staff TU (public/css/activity-logs.css & app/Views/staff/activity-logs/index.php)
$activityCss = file_get_contents($baseDir . '/public/css/activity-logs.css');
assert($activityCss !== false, 'public/css/activity-logs.css must exist');

assert(str_contains($activityCss, '@media (max-width: 992px)'), 'activity-logs.css must have 992px breakpoint');
assert(str_contains($activityCss, '@media (max-width: 576px)'), 'activity-logs.css must have 576px breakpoint');
assert(str_contains($activityCss, '.activity-main-tabs'), 'activity-logs.css must style .activity-main-tabs');
assert(str_contains($activityCss, 'min(280px, 100%)') || str_contains($activityCss, 'min-width: 0'), 'activity-logs.css filter inputs must be flexible on mobile');

$activityView = file_get_contents($baseDir . '/app/Views/staff/activity-logs/index.php');
assert($activityView !== false, 'staff/activity-logs/index.php must exist');
assert(
    str_contains($activityView, 'table-responsive') || str_contains($activityCss, 'overflow-x: auto'),
    'Activity logs table must be wrapped in a safe scroll container'
);

echo "ALL_ASSERTIONS_PASSED\n";
