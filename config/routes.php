<?php
declare(strict_types=1);

/** @var \Core\Router $router */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\TemplateController;
use App\Controllers\Mahasiswa\MyDocumentController;
use App\Controllers\Mahasiswa\SubmissionController;
use App\Controllers\SelfSignController;
use App\Controllers\SettingsController;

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

// === Tanda Tangan Sendiri / Mandiri (Fase 5) ===
$router->get('/self-sign', [SelfSignController::class, 'index'], ['auth']);
$router->get('/self-sign/create', [SelfSignController::class, 'create'], ['auth']);
$router->post('/self-sign/upload', [SelfSignController::class, 'uploadDocument'], ['auth']);
$router->post('/self-sign/save-signature', [SelfSignController::class, 'saveSignature'], ['auth']);
$router->post('/self-sign/save-pin', [SelfSignController::class, 'savePin'], ['auth']);
$router->post('/self-sign/verify-pin', [SelfSignController::class, 'verifyPin'], ['auth']);
$router->post('/self-sign/sign', [SelfSignController::class, 'signDocument'], ['auth']);

// === Pengaturan Tanda Tangan & PIN (Fase 6 Linkage) ===
$router->get('/settings/signature', [SettingsController::class, 'signature'], ['auth']);
$router->post('/settings/signature/save', [SettingsController::class, 'saveSignature'], ['auth']);
$router->get('/settings/pin', [SettingsController::class, 'pin'], ['auth']);
$router->post('/settings/pin/save', [SettingsController::class, 'savePin'], ['auth']);

$router->get('/verification', function($req, $res) {
    (new DashboardController())->render('mahasiswa.dashboard.index', ['title' => 'Verifikasi Dokumen (Segera Hadir)'], 'app');
}, ['auth']);
