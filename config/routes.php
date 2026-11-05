<?php
declare(strict_types=1);

/** @var \Core\Router $router */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\TemplateController;
use App\Controllers\Mahasiswa\MyDocumentController;
use App\Controllers\Mahasiswa\SubmissionController;

// === Halaman Publik & Auth ===
$router->get('/', [AuthController::class, 'loginForm']);
$router->get('/login', [AuthController::class, 'loginForm'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/register', [AuthController::class, 'registerForm'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

// === Dashboard ===
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);

// === Template Dokumen (Fase 2) ===
$router->get('/templates', [TemplateController::class, 'index'], ['auth']);
$router->get('/templates/{id}', [TemplateController::class, 'detail'], ['auth']);
$router->get('/templates/{id}/download', [TemplateController::class, 'download'], ['auth']);

// === Dokumen Saya — Role Mahasiswa (Fase 4 Modular) ===
$router->get('/my-documents/in-progress', [MyDocumentController::class, 'inProgress'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/revision', [MyDocumentController::class, 'revision'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/completed', [MyDocumentController::class, 'completed'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/self-signed', [MyDocumentController::class, 'selfSigned'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/{id}', [MyDocumentController::class, 'detail'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/{id}/download', [MyDocumentController::class, 'download'], ['auth', 'role:mahasiswa']);
$router->post('/my-documents/{id}/reupload', [MyDocumentController::class, 'reupload'], ['auth', 'role:mahasiswa']);

// === Pengajuan Dokumen — Role Mahasiswa (Fase 3) ===
$router->get('/submissions/create', [SubmissionController::class, 'create'], ['auth', 'role:mahasiswa']);
$router->post('/submissions/store', [SubmissionController::class, 'store'], ['auth', 'role:mahasiswa']);
$router->get('/submissions/{id}/success', [SubmissionController::class, 'success'], ['auth', 'role:mahasiswa']);

// === Placeholder Rute Mahasiswa Lainnya ===

$router->get('/self-sign', function($req, $res) {
    (new DashboardController())->render('mahasiswa.dashboard.index', ['title' => 'Tanda Tangan Mandiri (Segera Hadir)'], 'app');
}, ['auth']);

$router->get('/verification', function($req, $res) {
    (new DashboardController())->render('mahasiswa.dashboard.index', ['title' => 'Verifikasi Dokumen (Segera Hadir)'], 'app');
}, ['auth']);

$router->get('/settings/signature', function($req, $res) {
    (new DashboardController())->render('mahasiswa.dashboard.index', ['title' => 'Pengaturan Tanda Tangan (Segera Hadir)'], 'app');
}, ['auth']);
