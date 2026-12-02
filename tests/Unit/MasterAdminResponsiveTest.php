<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__, 2);

// 1. Beranda Master Admin (public/css/admin-beranda.css & app/Views/admin/beranda.php)
$berandaCss = file_get_contents($baseDir . '/public/css/admin-beranda.css');
assert($berandaCss !== false, 'public/css/admin-beranda.css must exist');
assert(str_contains($berandaCss, '@media (max-width: 992px)'), 'admin-beranda.css must have 992px breakpoint');
assert(str_contains($berandaCss, '@media (max-width: 768px)'), 'admin-beranda.css must have 768px breakpoint');
assert(str_contains($berandaCss, '@media (max-width: 576px)'), 'admin-beranda.css must have 576px breakpoint');
assert(str_contains($berandaCss, 'repeat(2,'), 'admin-beranda.css .admin-stats-grid must drop to 2 columns at <= 992px');
assert(str_contains($berandaCss, '.admin-attention-item'), 'admin-beranda.css must style .admin-attention-item');

$berandaView = file_get_contents($baseDir . '/app/Views/admin/beranda.php');
assert($berandaView !== false, 'app/Views/admin/beranda.php must exist');
assert(str_contains($berandaView, 'admin-table-responsive'), 'beranda.php summary table must be wrapped in .admin-table-responsive');

// 2. Unit Akademik: Jurusan & Program Studi (admin-jurusan.css, admin-prodi.css, admin-global.css)
$jurusanCss = file_get_contents($baseDir . '/public/css/admin-jurusan.css');
assert($jurusanCss !== false, 'public/css/admin-jurusan.css must exist');
assert(str_contains($jurusanCss, '@media (max-width: 768px)'), 'admin-jurusan.css must have 768px breakpoint');

$prodiCss = file_get_contents($baseDir . '/public/css/admin-prodi.css');
assert($prodiCss !== false, 'public/css/admin-prodi.css must exist');
assert(str_contains($prodiCss, '@media (max-width: 768px)'), 'admin-prodi.css must have 768px breakpoint');

$jurusanView = file_get_contents($baseDir . '/app/Views/admin/jurusan-prodi.php');
assert($jurusanView !== false, 'app/Views/admin/jurusan-prodi.php must exist');
assert(str_contains($jurusanView, 'admin-table-responsive'), 'jurusan-prodi.php table must be wrapped in .admin-table-responsive');

$prodiView = file_get_contents($baseDir . '/app/Views/admin/program-studi.php');
assert($prodiView !== false, 'app/Views/admin/program-studi.php must exist');
assert(str_contains($prodiView, 'admin-table-responsive'), 'program-studi.php table must be wrapped in .admin-table-responsive');

// 3. Pengguna: Mahasiswa, Dosen, Staff TU (public/css/admin-pengguna.css & public/css/admin-global.css)
$penggunaCss = file_get_contents($baseDir . '/public/css/admin-pengguna.css');
assert($penggunaCss !== false, 'public/css/admin-pengguna.css must exist');
assert(str_contains($penggunaCss, '@media (max-width: 768px)'), 'admin-pengguna.css must have 768px breakpoint');
assert(str_contains($penggunaCss, '@media (max-width: 576px)'), 'admin-pengguna.css must have 576px breakpoint');
assert(str_contains($penggunaCss, 'min-width: 40px') || str_contains($penggunaCss, 'min-height: 40px'), 'admin-pengguna.css action buttons must have >= 40px touch target');

$globalCss = file_get_contents($baseDir . '/public/css/admin-global.css');
assert($globalCss !== false, 'public/css/admin-global.css must exist');
assert(str_contains($globalCss, '@media (max-width: 768px)'), 'admin-global.css must have 768px breakpoint');
assert(str_contains($globalCss, '@media (max-width: 576px)'), 'admin-global.css must have 576px breakpoint');

// 4. Log Audit Master Admin (public/css/admin-audit.css & app/Views/admin/log-audit.php)
$auditCss = file_get_contents($baseDir . '/public/css/admin-audit.css');
assert($auditCss !== false, 'public/css/admin-audit.css must exist');
assert(str_contains($auditCss, '@media (max-width: 768px)'), 'admin-audit.css must have 768px breakpoint');
assert(str_contains($auditCss, '@media (max-width: 576px)'), 'admin-audit.css must have 576px breakpoint');

$auditView = file_get_contents($baseDir . '/app/Views/admin/log-audit.php');
assert($auditView !== false, 'app/Views/admin/log-audit.php must exist');
assert(str_contains($auditView, 'admin-table-responsive'), 'log-audit.php table must be wrapped in .admin-table-responsive');

echo "ALL_ASSERTIONS_PASSED\n";
