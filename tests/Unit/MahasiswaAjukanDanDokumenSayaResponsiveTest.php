<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__, 2);

// 1. Ajukan Dokumen (submissions/create.php)
$createView = file_get_contents($baseDir . '/app/Views/mahasiswa/submissions/create.php');
assert($createView !== false, 'submissions/create.php must exist');
assert(str_contains($createView, '@media (max-width: 992px)'), 'submissions/create.php must have 992px breakpoint');
assert(str_contains($createView, '.sf-layout { flex-direction: column; align-items: stretch; }'), 'sf-layout must stack at <=992px');
assert(str_contains($createView, '.sf-side { width: 100%; }'), 'sf-side must be 100% at <=992px');
assert(str_contains($createView, '@media (max-width: 576px)'), 'submissions/create.php must have 576px breakpoint');
assert(str_contains($createView, '.sf-footer { flex-direction: column-reverse; align-items: stretch; }'), 'sf-footer must stack at <=576px');

// 2. Dokumen Saya 4 tabs
$tabs = [
    'in-progress.php',
    'revision.php',
    'completed.php',
    'self-signed.php',
];
foreach ($tabs as $tab) {
    $content = file_get_contents($baseDir . '/app/Views/mahasiswa/my-documents/' . $tab);
    assert($content !== false, "$tab must exist");
    assert(str_contains($content, 'min(280px, 100%)'), "$tab search bar must use min(280px, 100%)");
    assert(str_contains($content, 'class="table-responsive"'), "$tab table wrapper must have table-responsive class");
}

// 3. Modal Reupload
$modal = file_get_contents($baseDir . '/app/Views/mahasiswa/my-documents/partials/modal-reupload.php');
assert($modal !== false, 'modal-reupload.php must exist');
assert(str_contains($modal, '100dvh'), 'modal-reupload.php must use 100dvh safe bounds');
assert(str_contains($modal, 'overflow-y: auto'), 'modal-reupload.php must allow vertical scrolling');

// 4. Detail Dokumen Saya
$detail = file_get_contents($baseDir . '/app/Views/mahasiswa/my-documents/detail.php');
assert($detail !== false, 'detail.php must exist');
assert(str_contains($detail, '.detail-grid { display: grid; grid-template-columns: 1.2fr 1fr;'), 'detail.php must have 2-col detail-grid');
assert(str_contains($detail, '#studentDocVersionSelect { min-width: 0 !important; width: 100% !important; }'), 'detail.php must scale version select on mobile');
assert(str_contains($detail, '.student-doc-preview-box { height: 55dvh !important; min-height: 360px !important; }'), 'detail.php must scale PDF preview on mobile');
