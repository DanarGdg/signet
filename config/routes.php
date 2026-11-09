<?php
declare(strict_types=1);

/** @var \Core\Router $router */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\TemplateController;
use App\Controllers\SettingsController;
use App\Controllers\VerificationController;
use App\Controllers\Mahasiswa\MyDocumentController;
use App\Controllers\Mahasiswa\SubmissionController;
use App\Controllers\SelfSignController;

// === Halaman Publik & Auth ===
$router->get('/', [AuthController::class, 'loginForm']);
$router->get('/login', [AuthController::class, 'loginForm'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest', 'csrf']);
$router->get('/register', [AuthController::class, 'registerForm'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest', 'csrf']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);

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
$router->post('/my-documents/{id}/reupload', [MyDocumentController::class, 'reupload'], ['auth', 'role:mahasiswa', 'csrf']);

// === Pengajuan Dokumen — Role Mahasiswa (Fase 3) ===
$router->get('/submissions/create', [SubmissionController::class, 'create'], ['auth', 'role:mahasiswa']);
$router->post('/submissions/store', [SubmissionController::class, 'store'], ['auth', 'role:mahasiswa', 'csrf']);
$router->get('/submissions/{id}/success', [SubmissionController::class, 'success'], ['auth', 'role:mahasiswa']);

// === Tanda Tangan Sendiri / Mandiri (Fase 5) ===
$router->get('/self-sign', [SelfSignController::class, 'index'], ['auth', 'role:mahasiswa']);
$router->get('/self-sign/create', [SelfSignController::class, 'create'], ['auth', 'role:mahasiswa']);
$router->post('/self-sign/upload', [SelfSignController::class, 'uploadDocument'], ['auth', 'role:mahasiswa', 'csrf']);
$router->post('/self-sign/verify-pin', [SelfSignController::class, 'verifyPin'], ['auth', 'role:mahasiswa', 'csrf']);
$router->post('/self-sign/sign', [SelfSignController::class, 'signDocument'], ['auth', 'role:mahasiswa', 'csrf']);

// === Verifikasi Dokumen (Fase 6) ===
$router->get('/verification', [VerificationController::class, 'index'], ['auth']);
$router->post('/verification/check', [VerificationController::class, 'check'], ['auth', 'csrf']);

// === Pengaturan Tanda Tangan & PIN (Fase 6) ===
$router->get('/settings/signature', [SettingsController::class, 'signature'], ['auth']);
$router->post('/settings/signature/save', [SettingsController::class, 'saveSignature'], ['auth', 'csrf']);
$router->post('/settings/signature/delete', [SettingsController::class, 'deleteSignature'], ['auth', 'csrf']);
$router->get('/settings/pin', [SettingsController::class, 'pin'], ['auth']);
$router->post('/settings/pin/save', [SettingsController::class, 'savePin'], ['auth', 'csrf']);

// === API Notifikasi Topbar (Phase C) ===
$router->get('/api/notifications', [\App\Controllers\NotificationController::class, 'index'], ['auth']);
$router->post('/api/notifications/read-all', [\App\Controllers\NotificationController::class, 'markAllRead'], ['auth', 'csrf']);

