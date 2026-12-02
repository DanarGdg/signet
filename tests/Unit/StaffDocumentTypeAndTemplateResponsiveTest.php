<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__, 2);

$staffCss = file_get_contents($baseDir . '/public/css/staff.css');
assert($staffCss !== false, 'public/css/staff.css must exist');

// 1. Jenis Dokumen list (app/Views/staff/document-types/index.php)
$docTypeIndex = file_get_contents($baseDir . '/app/Views/staff/document-types/index.php');
assert($docTypeIndex !== false, 'staff/document-types/index.php must exist');
assert(
    !str_contains($docTypeIndex, 'min-width: 320px'),
    'document-types/index.php filter form must not hardcode min-width: 320px which overflows 320px viewports'
);

// Check responsive rules in staff.css for Jenis Dokumen list & form & route builder
assert(str_contains($staffCss, '@media (max-width: 992px)'), 'staff.css must have 992px breakpoint');
assert(str_contains($staffCss, '@media (max-width: 768px)'), 'staff.css must have 768px breakpoint');
assert(str_contains($staffCss, '@media (max-width: 576px)'), 'staff.css must have 576px breakpoint');

assert(str_contains($staffCss, '.tab-status-group'), 'staff.css must style .tab-status-group');
assert(str_contains($staffCss, '.route-step-card'), 'staff.css must style .route-step-card');
assert(str_contains($staffCss, '.route-step-left'), 'staff.css must style .route-step-left');
assert(str_contains($staffCss, '.route-step-select'), 'staff.css must style .route-step-select');

// Extract the responsive section at the bottom of staff.css (from @media (max-width: 992px) onwards)
$pos992 = strpos($staffCss, '@media (max-width: 992px)');
assert($pos992 !== false, 'staff.css must contain @media (max-width: 992px)');
$responsiveTail = substr($staffCss, $pos992);

// 2. Jenis Dokumen responsive rules inside media queries
assert(
    str_contains($responsiveTail, '.tab-status-group'),
    'staff.css responsive breakpoints must handle .tab-status-group wrapping'
);
assert(
    str_contains($responsiveTail, '.route-step-card'),
    'staff.css responsive breakpoints must handle .route-step-card stacking/wrapping'
);
assert(
    str_contains($responsiveTail, '.route-step-select'),
    'staff.css responsive breakpoints must handle .route-step-select width on small screens'
);
assert(
    str_contains($responsiveTail, '.doc-type-grid'),
    'staff.css responsive breakpoints must handle .doc-type-grid'
);

// 3. Template Surat & Versions responsive rules inside media queries
assert(
    str_contains($responsiveTail, '.staff-filter-bar'),
    'staff.css responsive breakpoints must handle .staff-filter-bar'
);
assert(
    str_contains($responsiveTail, '.version-card-header'),
    'staff.css responsive breakpoints must handle .version-card-header'
);
assert(
    str_contains($responsiveTail, '.version-file-strip') || str_contains($responsiveTail, '.version-file-actions'),
    'staff.css responsive breakpoints must handle version file strip and actions'
);
