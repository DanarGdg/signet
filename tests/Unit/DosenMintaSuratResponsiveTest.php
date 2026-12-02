<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__, 2);

// 1. Halaman Daftar Minta Surat (app/Views/dosen/minta-surat/index.php)
$indexView = file_get_contents($baseDir . '/app/Views/dosen/minta-surat/index.php');
assert($indexView !== false, 'dosen/minta-surat/index.php must exist');
assert(str_contains($indexView, '@media (max-width: 768px)'), 'index.php must use 768px breakpoint');
assert(str_contains($indexView, '@media (max-width: 576px)'), 'index.php must use 576px breakpoint');
assert(str_contains($indexView, 'minta-surat-status-col'), 'index.php must have class for status indicator column');

// 2. Halaman Buat Minta Surat (app/Views/dosen/minta-surat/create.php)
$createView = file_get_contents($baseDir . '/app/Views/dosen/minta-surat/create.php');
assert($createView !== false, 'dosen/minta-surat/create.php must exist');
assert(str_contains($createView, '@media (max-width: 992px)'), 'create.php must use 992px breakpoint');
assert(str_contains($createView, '@media (max-width: 768px)'), 'create.php must use 768px breakpoint');
assert(str_contains($createView, '@media (max-width: 576px)'), 'create.php must use 576px breakpoint');
assert(str_contains($createView, 'minta-surat-sticky-bar'), 'create.php must have class for sticky bottom action bar');
assert(str_contains($createView, 'minta-surat-form-col'), 'create.php must have class for main form column');
assert(str_contains($createView, 'minta-surat-help-col'), 'create.php must have class for help side column');

// 3. Halaman Detail Minta Surat (app/Views/dosen/minta-surat/detail.php)
$detailView = file_get_contents($baseDir . '/app/Views/dosen/minta-surat/detail.php');
assert($detailView !== false, 'dosen/minta-surat/detail.php must exist');
assert(str_contains($detailView, '@media (max-width: 992px)'), 'detail.php must use 992px breakpoint');
assert(str_contains($detailView, '@media (max-width: 576px)'), 'detail.php must use 576px breakpoint');
assert(str_contains($detailView, 'minta-surat-detail-tracker'), 'detail.php must have class for right tracker column');
assert(str_contains($detailView, 'minta-surat-kv-row'), 'detail.php must have class for key-value rows');
