<?php
declare(strict_types=1);

/** @var \Core\Router $router */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;

// === Halaman Publik & Auth ===
$router->get('/', [AuthController::class, 'loginForm']);
$router->get('/login', [AuthController::class, 'loginForm'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/register', [AuthController::class, 'registerForm'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

// === Dashboard (Protected Route untuk Semua Pengguna Terautentikasi) ===
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);

// === Template Dokumen (Fase 2) ===
$router->get('/templates', [App\Controllers\TemplateController::class, 'index'], ['auth']);
$router->get('/templates/{id}', [App\Controllers\TemplateController::class, 'detail'], ['auth']);
$router->get('/templates/{id}/download', [App\Controllers\TemplateController::class, 'download'], ['auth']);

$router->get('/submissions/create', function($req, $res) {
    (new DashboardController())->render('dashboard.index', ['title' => 'Ajukan Dokumen (Segera Hadir)'], 'app');
}, ['auth']);

$router->get('/self-sign', function($req, $res) {
    (new DashboardController())->render('dashboard.index', ['title' => 'Tanda Tangan Mandiri (Segera Hadir)'], 'app');
}, ['auth']);

$router->get('/my-documents/in-progress', function($req, $res) {
    (new DashboardController())->render('dashboard.index', ['title' => 'Dokumen Saya (Segera Hadir)'], 'app');
}, ['auth']);

$router->get('/verification', function($req, $res) {
    (new DashboardController())->render('dashboard.index', ['title' => 'Verifikasi Dokumen (Segera Hadir)'], 'app');
}, ['auth']);

$router->get('/settings/signature', function($req, $res) {
    (new DashboardController())->render('dashboard.index', ['title' => 'Pengaturan Tanda Tangan (Segera Hadir)'], 'app');
}, ['auth']);
