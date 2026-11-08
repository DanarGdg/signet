<?php
declare(strict_types=1);

/** @var \Core\Router $router */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\TemplateController;
use App\Controllers\SettingsController;
use App\Controllers\VerificationController;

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
$router->get('/templates', [TemplateController::class, 'index'], ['auth']);
$router->get('/templates/{id}', [TemplateController::class, 'detail'], ['auth']);
$router->get('/templates/{id}/download', [TemplateController::class, 'download'], ['auth']);

// === Placeholder Alur Mahasiswa (Fase 3-5) ===
$router->get('/submissions/create', function($req, $res) {
    (new DashboardController())->render('dashboard.index', ['title' => 'Ajukan Dokumen (Segera Hadir)'], 'app');
}, ['auth']);

$router->get('/self-sign', function($req, $res) {
    (new DashboardController())->render('dashboard.index', ['title' => 'Tanda Tangan Mandiri (Segera Hadir)'], 'app');
}, ['auth']);

$router->get('/my-documents/in-progress', function($req, $res) {
    (new DashboardController())->render('dashboard.index', ['title' => 'Dokumen Saya (Segera Hadir)'], 'app');
}, ['auth']);

// === Verifikasi Dokumen (Fase 6) ===
$router->get('/verification', [VerificationController::class, 'index'], ['auth']);
$router->post('/verification/check', [VerificationController::class, 'check'], ['auth']);

// === Pengaturan Tanda Tangan & PIN (Fase 6) ===
$router->get('/settings/signature', [SettingsController::class, 'signature'], ['auth']);
$router->post('/settings/signature/save', [SettingsController::class, 'saveSignature'], ['auth']);
$router->post('/settings/signature/delete', [SettingsController::class, 'deleteSignature'], ['auth']);
$router->get('/settings/pin', [SettingsController::class, 'pin'], ['auth']);
$router->post('/settings/pin/save', [SettingsController::class, 'savePin'], ['auth']);
