<?php
declare(strict_types=1);

/** @var \Core\Router $router */

use App\Controllers\AuthController;
use App\Controllers\CaptchaController;
use App\Controllers\DashboardController;
use App\Controllers\Dosen\ActionController as DosenActionController;
use App\Controllers\Dosen\DashboardController as DosenDashboardController;
use App\Controllers\Dosen\MintaSuratController;
use App\Controllers\Dosen\RiwayatController;
use App\Controllers\Dosen\SelfSignController as DosenSelfSignController;
use App\Controllers\Dosen\SettingsController as DosenSettingsController;
use App\Controllers\LandingController;
use App\Controllers\Mahasiswa\MyDocumentController;
use App\Controllers\Mahasiswa\SelfSignController;
use App\Controllers\Mahasiswa\SubmissionController;
use App\Controllers\Mahasiswa\TemplateController;
use App\Controllers\SettingsController;
use App\Controllers\VerificationController;

// === Halaman Publik & Auth ===
$router->get('/', [LandingController::class, 'index']);
$router->get('/beranda', [LandingController::class, 'index']);
$router->get('/layanan', [LandingController::class, 'layanan']);
$router->get('/panduan', [LandingController::class, 'panduan']);
$router->get('/tentang', [LandingController::class, 'tentang']);
$router->get('/bantuan', [LandingController::class, 'bantuan']);
$router->get('/login', [AuthController::class, 'loginForm'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest', 'csrf']);
$router->get('/captcha/challenge', [CaptchaController::class, 'challenge'], ['guest']);
$router->get('/captcha/image', [CaptchaController::class, 'image'], ['guest']);
$router->post('/captcha/verify', [CaptchaController::class, 'verify'], ['guest', 'csrf']);
$router->get('/forgot-password', [AuthController::class, 'forgotPasswordForm'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'forgotPasswordSubmit'], ['guest', 'csrf']);
$router->get('/register', [AuthController::class, 'registerForm'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest', 'csrf']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);

// === Dashboard ===
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);

// === Template Dokumen (Fase 2) ===
$router->get('/templates', [TemplateController::class, 'index'], ['auth']);
$router->get('/templates/{id}', [TemplateController::class, 'detail'], ['auth']);
$router->get('/templates/{id}/preview', [TemplateController::class, 'preview'], ['auth']);
$router->get('/templates/{id}/download', [TemplateController::class, 'download'], ['auth']);

// === Dokumen Saya — Role Mahasiswa (Fase 4 Modular) ===
$router->get('/my-documents/in-progress', [MyDocumentController::class, 'inProgress'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/rejected', [MyDocumentController::class, 'rejected'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/revision', [MyDocumentController::class, 'rejected'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/completed', [MyDocumentController::class, 'completed'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/self-signed', [MyDocumentController::class, 'selfSigned'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/{id}', [MyDocumentController::class, 'detail'], ['auth', 'role:mahasiswa']);
$router->get('/my-documents/{id}/download', [MyDocumentController::class, 'download'], ['auth', 'role:mahasiswa']);

// === Pengajuan Dokumen — Role Mahasiswa (Fase 3) ===
$router->get('/submissions/create', [SubmissionController::class, 'create'], ['auth', 'role:mahasiswa']);
$router->post('/submissions/validate-upload', [SubmissionController::class, 'validateUpload'], ['auth', 'role:mahasiswa', 'csrf']);
$router->post('/submissions/store', [SubmissionController::class, 'store'], ['auth', 'role:mahasiswa', 'csrf']);

// === Tanda Tangan Sendiri / Mandiri (Fase 5) ===
$router->get('/self-sign', [SelfSignController::class, 'index'], ['auth', 'role:mahasiswa']);
$router->get('/self-sign/create', [SelfSignController::class, 'create'], ['auth', 'role:mahasiswa']);
$router->get('/self-sign/draft-preview', [SelfSignController::class, 'previewDraft'], ['auth', 'role:mahasiswa']);
$router->post('/self-sign/upload', [SelfSignController::class, 'uploadDocument'], ['auth', 'role:mahasiswa', 'csrf']);
$router->post('/self-sign/verify-pin', [SelfSignController::class, 'verifyPin'], ['auth', 'role:mahasiswa', 'csrf']);
$router->post('/self-sign/sign', [SelfSignController::class, 'signDocument'], ['auth', 'role:mahasiswa', 'csrf']);

// === Verifikasi Dokumen (Fase 6) ===
$router->get('/verification', [VerificationController::class, 'index']);
$router->post('/verification/check', [VerificationController::class, 'check'], ['csrf']);
$router->get('/verifikasi', [VerificationController::class, 'index']);
$router->post('/verifikasi/check', [VerificationController::class, 'check'], ['csrf']);

// === Pengaturan Tanda Tangan & PIN (Fase 6) ===
$router->get('/settings/signature', [SettingsController::class, 'signature'], ['auth', 'role:mahasiswa']);
$router->post('/settings/signature/save', [SettingsController::class, 'saveSignature'], ['auth', 'role:mahasiswa', 'csrf']);
$router->post('/settings/signature/delete', [SettingsController::class, 'deleteSignature'], ['auth', 'role:mahasiswa', 'csrf']);
$router->get('/settings/pin', [SettingsController::class, 'pin'], ['auth', 'role:mahasiswa']);
$router->post('/settings/pin/save', [SettingsController::class, 'savePin'], ['auth', 'role:mahasiswa', 'csrf']);

// === API Notifikasi Topbar (Phase C) ===
$router->get('/api/notifications', [\App\Controllers\NotificationController::class, 'index'], ['auth']);
$router->post('/api/notifications/read-all', [\App\Controllers\NotificationController::class, 'markAllRead'], ['auth', 'csrf']);
$router->post('/api/notifications/{id}/read', [\App\Controllers\NotificationController::class, 'markRead'], ['auth', 'csrf']);

// === Modul Staff TU (Rute Terdaftar untuk 4 Developer) ===
$router->get('/staff/queue', [\App\Controllers\Staff\DocumentQueueController::class, 'index'], ['auth', 'role:staff_tu']);
$router->get('/staff/queue/needs-review', [\App\Controllers\Staff\DocumentQueueController::class, 'needsReview'], ['auth', 'role:staff_tu']);
$router->get('/staff/queue/in-progress', [\App\Controllers\Staff\DocumentQueueController::class, 'inProgress'], ['auth', 'role:staff_tu']);
$router->get('/staff/queue/completed', [\App\Controllers\Staff\DocumentQueueController::class, 'completed'], ['auth', 'role:staff_tu']);
$router->get('/staff/queue/rejected', [\App\Controllers\Staff\DocumentQueueController::class, 'rejected'], ['auth', 'role:staff_tu']);
$router->get('/staff/dashboard', [\App\Controllers\Staff\BerandaController::class, 'index'], ['auth', 'role:staff_tu']);
$router->get('/staff/submissions/create', [\App\Controllers\Staff\SubmissionController::class, 'create'], ['auth', 'role:staff_tu']);
$router->post('/staff/submissions/validate-pdf', [\App\Controllers\Staff\SubmissionController::class, 'validatePdf'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/submissions/store', [\App\Controllers\Staff\SubmissionController::class, 'store'], ['auth', 'role:staff_tu', 'csrf']);
$router->get('/staff/submissions/applicants', [\App\Controllers\Staff\SubmissionController::class, 'applicants'], ['auth', 'role:staff_tu']);

// Modul Staff TU - Pengajuan Saya & Detail
$router->get('/staff/queue/detail/{id}', [\App\Controllers\Staff\DocumentQueueController::class, 'detail'], ['auth', 'role:staff_tu']);
$router->get('/staff/queue/verify/{id}', [\App\Controllers\Staff\DocumentQueueController::class, 'detail'], ['auth', 'role:staff_tu']);
$router->get('/documents/download/{id}', [\App\Controllers\Staff\DocumentQueueController::class, 'download'], ['auth']);
$router->get('/documents/preview/{id}', [\App\Controllers\Staff\DocumentQueueController::class, 'preview'], ['auth']);
$router->get('/document/download/{id}', [\App\Controllers\Staff\DocumentQueueController::class, 'download'], ['auth']);
$router->get('/document/preview/{id}', [\App\Controllers\Staff\DocumentQueueController::class, 'preview'], ['auth']);

// Modul Pengajuan Saya (Staff TU)
$router->get('/staff/pengajuan-saya/dalam-proses', [\App\Controllers\Staff\PengajuanSayaController::class, 'inProgress'], ['auth', 'role:staff_tu']);
$router->get('/staff/pengajuan-saya/ditolak', [\App\Controllers\Staff\PengajuanSayaController::class, 'rejected'], ['auth', 'role:staff_tu']);
$router->get('/staff/pengajuan-saya/perlu-revisi', [\App\Controllers\Staff\PengajuanSayaController::class, 'rejected'], ['auth', 'role:staff_tu']);
$router->get('/staff/pengajuan-saya/selesai', [\App\Controllers\Staff\PengajuanSayaController::class, 'completed'], ['auth', 'role:staff_tu']);
$router->get('/staff/pengajuan-saya/ditarik', [\App\Controllers\Staff\PengajuanSayaController::class, 'withdrawn'], ['auth', 'role:staff_tu']);
$router->get('/staff/pengajuan/{id}', [\App\Controllers\Staff\PengajuanSayaController::class, 'detail'], ['auth', 'role:staff_tu']);
$router->post('/staff/pengajuan/{id}/tarik', [\App\Controllers\Staff\PengajuanSayaController::class, 'withdraw'], ['auth', 'role:staff_tu', 'csrf']);

// API Endpoints for interactive staff queue
$router->get('/api/staff/queue', [\App\Controllers\Staff\DocumentQueueController::class, 'apiQueue'], ['auth', 'role:staff_tu']);
$router->get('/api/staff/documents/{id}', [\App\Controllers\Staff\DocumentQueueController::class, 'apiDetail'], ['auth', 'role:staff_tu']);

$router->post('/staff/documents/{id}/forward', [\App\Controllers\Staff\DocumentActionController::class, 'forward'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/documents/{id}/reject', [\App\Controllers\Staff\DocumentActionController::class, 'reject'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/documents/{id}/change-route', [\App\Controllers\Staff\DocumentActionController::class, 'changeRoute'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/documents/{id}/upload-revision', [\App\Controllers\Staff\DocumentActionController::class, 'uploadRevision'], ['auth', 'role:staff_tu', 'csrf']);
$router->get('/staff/batch', [\App\Controllers\Staff\BatchSubmissionController::class, 'index'], ['auth', 'role:staff_tu']);
$router->post('/staff/batch/validate', [\App\Controllers\Staff\BatchSubmissionController::class, 'validate'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/batch/upload', [\App\Controllers\Staff\BatchSubmissionController::class, 'upload'], ['auth', 'role:staff_tu', 'csrf']);
$router->get('/staff/batch/result', [\App\Controllers\Staff\BatchSubmissionController::class, 'result'], ['auth', 'role:staff_tu']);

$router->get('/staff/document-types', [\App\Controllers\Staff\DocumentTypeController::class, 'index'], ['auth', 'role:staff_tu']);
$router->get('/staff/document-types/create', [\App\Controllers\Staff\DocumentTypeController::class, 'create'], ['auth', 'role:staff_tu']);
$router->post('/staff/document-types/validate-template', [\App\Controllers\Staff\DocumentTypeController::class, 'validateTemplateUpload'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/document-types/store', [\App\Controllers\Staff\DocumentTypeController::class, 'store'], ['auth', 'role:staff_tu', 'csrf']);
$router->get('/staff/document-types/{id}/edit', [\App\Controllers\Staff\DocumentTypeController::class, 'edit'], ['auth', 'role:staff_tu']);
$router->post('/staff/document-types/{id}/update', [\App\Controllers\Staff\DocumentTypeController::class, 'update'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/document-types/{id}/delete', [\App\Controllers\Staff\DocumentTypeController::class, 'destroy'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/document-types/{id}/toggle-status', [\App\Controllers\Staff\DocumentTypeController::class, 'toggleStatus'], ['auth', 'role:staff_tu', 'csrf']);

$router->get('/staff/templates', [\App\Controllers\Staff\TemplateController::class, 'index'], ['auth', 'role:staff_tu']);
$router->post('/staff/templates/upload', [\App\Controllers\Staff\TemplateController::class, 'upload'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/templates/{id}/update', [\App\Controllers\Staff\TemplateController::class, 'update'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/templates/{id}/delete', [\App\Controllers\Staff\TemplateController::class, 'delete'], ['auth', 'role:staff_tu', 'csrf']);
$router->get('/staff/templates/{id}/versions', [\App\Controllers\Staff\TemplateController::class, 'versions'], ['auth', 'role:staff_tu']);
$router->post('/staff/templates/{id}/versions/upload', [\App\Controllers\Staff\TemplateController::class, 'uploadVersion'], ['auth', 'role:staff_tu', 'csrf']);
// Alias kompatibilitas untuk rute kanonik /staff/templates/{id}/versions/upload
$router->post('/staff/templates/{id}/upload-version', [\App\Controllers\Staff\TemplateController::class, 'uploadVersion'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/templates/{id}/versions/{versionId}/activate', [\App\Controllers\Staff\TemplateController::class, 'activateVersion'], ['auth', 'role:staff_tu', 'csrf']);
$router->get('/staff/templates/{id}/preview', [\App\Controllers\Staff\TemplateController::class, 'preview'], ['auth', 'role:staff_tu']);
$router->get('/staff/templates/{id}/download', [\App\Controllers\Staff\TemplateController::class, 'download'], ['auth', 'role:staff_tu']);
$router->get('/staff/templates/{id}/versions/{versionId}/download', [\App\Controllers\Staff\TemplateController::class, 'downloadVersion'], ['auth', 'role:staff_tu']);

// 8. Arsip Surat
$router->get('/staff/archive', [\App\Controllers\Staff\ArchiveController::class, 'index'], ['auth', 'role:staff_tu']);
$router->get('/staff/archive/{id}/drawer', [\App\Controllers\Staff\ArchiveController::class, 'drawer'], ['auth', 'role:staff_tu']);
$router->get('/staff/arsip-surat', [\App\Controllers\Staff\ArchiveController::class, 'index'], ['auth', 'role:staff_tu']);
$router->get('/staff/arsip-surat/{id}/drawer', [\App\Controllers\Staff\ArchiveController::class, 'drawer'], ['auth', 'role:staff_tu']);
// 9. Permintaan Dosen
$router->get('/staff/permintaan-dosen', [\App\Controllers\Staff\PermintaanDosenController::class, 'index'], ['auth', 'role:staff_tu']);
$router->get('/staff/permintaan-dosen/{id}/lampiran/{attachmentId}/download', [\App\Controllers\Staff\PermintaanDosenController::class, 'downloadAttachment'], ['auth', 'role:staff_tu']);
$router->get('/staff/permintaan-dosen/{id}/sent-file/download', [\App\Controllers\Staff\PermintaanDosenController::class, 'downloadSentFile'], ['auth', 'role:staff_tu']);
$router->get('/staff/permintaan-dosen/{id}', [\App\Controllers\Staff\PermintaanDosenController::class, 'detail'], ['auth', 'role:staff_tu']);
$router->post('/staff/permintaan-dosen/{id}/send', [\App\Controllers\Staff\PermintaanDosenController::class, 'send'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/permintaan-dosen/{id}/reject', [\App\Controllers\Staff\PermintaanDosenController::class, 'reject'], ['auth', 'role:staff_tu', 'csrf']);
$router->get('/staff/lecturer-requests', [\App\Controllers\Staff\PermintaanDosenController::class, 'index'], ['auth', 'role:staff_tu']);
$router->get('/staff/lecturer-requests/{id}/lampiran/{attachmentId}/download', [\App\Controllers\Staff\PermintaanDosenController::class, 'downloadAttachment'], ['auth', 'role:staff_tu']);
$router->get('/staff/lecturer-requests/{id}/sent-file/download', [\App\Controllers\Staff\PermintaanDosenController::class, 'downloadSentFile'], ['auth', 'role:staff_tu']);
$router->get('/staff/lecturer-requests/{id}', [\App\Controllers\Staff\PermintaanDosenController::class, 'detail'], ['auth', 'role:staff_tu']);
$router->post('/staff/lecturer-requests/{id}/send', [\App\Controllers\Staff\PermintaanDosenController::class, 'send'], ['auth', 'role:staff_tu', 'csrf']);
$router->post('/staff/lecturer-requests/{id}/reject', [\App\Controllers\Staff\PermintaanDosenController::class, 'reject'], ['auth', 'role:staff_tu', 'csrf']);
$router->get('/staff/logs', [\App\Controllers\Staff\ActivityLogController::class, 'index'], ['auth', 'role:staff_tu']);

// === Modul Dosen ===
// 1. Beranda
$router->get('/dosen/beranda', [DosenDashboardController::class, 'index'], ['auth', 'role:dosen']);
$router->get('/dosen', [DosenDashboardController::class, 'index'], ['auth', 'role:dosen']);
$router->get('/dosen/dashboard', [DosenDashboardController::class, 'index'], ['auth', 'role:dosen']);

// 2. Perlu Tindakan
$router->get('/dosen/action/sign', [DosenActionController::class, 'signature'], ['auth', 'role:dosen']);
$router->get('/dosen/action/acc', [DosenActionController::class, 'acc'], ['auth', 'role:dosen']);
$router->get('/dosen/perlu-tindakan/tanda-tangan', [DosenActionController::class, 'signature'], ['auth', 'role:dosen']);
$router->get('/dosen/perlu-tindakan/acc', [DosenActionController::class, 'acc'], ['auth', 'role:dosen']);
$router->get('/dosen/perlu-tindakan/tanda-tangan/{id}', [DosenActionController::class, 'signatureDetail'], ['auth', 'role:dosen']);
$router->get('/dosen/perlu-tindakan/acc/{id}', [DosenActionController::class, 'accDetail'], ['auth', 'role:dosen']);
$router->get('/dosen/perlu-tindakan/dari-mahasiswa/{id}', [DosenActionController::class, 'studentDetail'], ['auth', 'role:dosen']);
$router->get('/dosen/perlu-tindakan/{mode}/{id}/pdf', [DosenActionController::class, 'detailPdf'], ['auth', 'role:dosen']);
$router->post('/dosen/perlu-tindakan/{mode}/{id}/tindakan', [DosenActionController::class, 'submitDetailAction'], ['auth', 'role:dosen', 'csrf']);
$router->get('/dosen/perlu-tindakan/dokumen/{id}', [DosenActionController::class, 'review'], ['auth', 'role:dosen']);
$router->get('/dosen/perlu-tindakan/dari-mahasiswa', [DosenActionController::class, 'fromStudent'], ['auth', 'role:dosen']);
$router->post('/dosen/perlu-tindakan/massal', [DosenActionController::class, 'submitMassAction'], ['auth', 'role:dosen', 'csrf']);

// 3. Minta Surat (Tiket 01 - 06)
$router->get('/dosen/minta-surat', [MintaSuratController::class, 'index'], ['auth', 'role:dosen']);
$router->get('/dosen/minta-surat/create', [MintaSuratController::class, 'create'], ['auth', 'role:dosen']);
$router->get('/dosen/minta-surat/{id}/lampiran/{attachmentId}/download', [MintaSuratController::class, 'downloadAttachment'], ['auth', 'role:dosen']);
$router->get('/dosen/minta-surat/{id}/download', [MintaSuratController::class, 'download'], ['auth', 'role:dosen']);
$router->get('/dosen/minta-surat/{id}', [MintaSuratController::class, 'detail'], ['auth', 'role:dosen']);
$router->post('/dosen/minta-surat', [MintaSuratController::class, 'store'], ['auth', 'role:dosen', 'csrf']);
$router->post('/dosen/minta-surat/store', [MintaSuratController::class, 'store'], ['auth', 'role:dosen', 'csrf']);
$router->post('/dosen/minta-surat/{id}/cancel', [MintaSuratController::class, 'cancel'], ['auth', 'role:dosen', 'csrf']);

// 4. Riwayat Tindakan Dokumen Dosen (Tiket 07)
$router->get('/dosen/riwayat', [RiwayatController::class, 'index'], ['auth', 'role:dosen']);

// 5. Tanda Tangan Sendiri
$router->get('/dosen/tanda-tangan-sendiri', [DosenSelfSignController::class, 'index'], ['auth', 'role:dosen']);
$router->get('/dosen/tanda-tangan-sendiri/create', [DosenSelfSignController::class, 'create'], ['auth', 'role:dosen']);
$router->get('/dosen/tanda-tangan-sendiri/draft-preview', [DosenSelfSignController::class, 'previewDraft'], ['auth', 'role:dosen']);
$router->post('/dosen/tanda-tangan-sendiri/upload', [DosenSelfSignController::class, 'uploadDocument'], ['auth', 'role:dosen', 'csrf']);
$router->post('/dosen/tanda-tangan-sendiri/verify-pin', [DosenSelfSignController::class, 'verifyPin'], ['auth', 'role:dosen', 'csrf']);
$router->post('/dosen/tanda-tangan-sendiri/sign', [DosenSelfSignController::class, 'signDocument'], ['auth', 'role:dosen', 'csrf']);

// 6. Pengaturan
$router->get('/dosen/pengaturan/tanda-tangan', [DosenSettingsController::class, 'signature'], ['auth', 'role:dosen']);
$router->post('/dosen/pengaturan/tanda-tangan/save', [DosenSettingsController::class, 'saveSignature'], ['auth', 'role:dosen', 'csrf']);
$router->post('/dosen/pengaturan/tanda-tangan/delete', [DosenSettingsController::class, 'deleteSignature'], ['auth', 'role:dosen', 'csrf']);
$router->get('/dosen/pengaturan/keamanan-pin', [DosenSettingsController::class, 'pin'], ['auth', 'role:dosen']);
$router->post('/dosen/pengaturan/keamanan-pin/save', [DosenSettingsController::class, 'savePin'], ['auth', 'role:dosen', 'csrf']);

// =========================================================================
// === Modul Master Admin (Figma MASTER ADMIN Section 1) ===
// =========================================================================
use App\Controllers\Admin\AdminController;

// 1. Beranda
$router->get('/admin', [AdminController::class, 'index'], ['auth', 'role:master_admin']);
$router->get('/admin/dashboard', [AdminController::class, 'index'], ['auth', 'role:master_admin']);
$router->get('/admin/beranda', [AdminController::class, 'beranda'], ['auth', 'role:master_admin']);

// 2. Jurusan dan Prodi
$router->get('/admin/jurusan-prodi', [AdminController::class, 'jurusanProdi'], ['auth', 'role:master_admin']);
$router->post('/admin/jurusan/store', [AdminController::class, 'storeJurusan'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/jurusan/{id}/update', [AdminController::class, 'updateJurusan'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/jurusan/{id}/delete', [AdminController::class, 'deleteJurusan'], ['auth', 'role:master_admin', 'csrf']);

// 3. Program Studi (Frame Master Admin — Program studi)
$router->get('/admin/program-studi', [AdminController::class, 'programStudi'], ['auth', 'role:master_admin']);
$router->post('/admin/prodi/store', [AdminController::class, 'storeProdi'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/prodi/{id}/update', [AdminController::class, 'updateProdi'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/prodi/{id}/delete', [AdminController::class, 'deleteProdi'], ['auth', 'role:master_admin', 'csrf']);

// 4. Pengguna (halaman per peran; Staff TU tetap satu daftar)
$router->get('/admin/pengguna', [AdminController::class, 'pengguna'], ['auth', 'role:master_admin']);
$router->get('/admin/pengguna/mahasiswa', [AdminController::class, 'penggunaMahasiswa'], ['auth', 'role:master_admin']);
$router->get('/admin/pengguna/mahasiswa/{jurusanId}', [AdminController::class, 'penggunaMahasiswa'], ['auth', 'role:master_admin']);
$router->get('/admin/pengguna/mahasiswa/{jurusanId}/{prodiId}', [AdminController::class, 'penggunaMahasiswa'], ['auth', 'role:master_admin']);
$router->get('/admin/pengguna/dosen', [AdminController::class, 'penggunaDosen'], ['auth', 'role:master_admin']);
$router->get('/admin/pengguna/dosen/{jurusanId}', [AdminController::class, 'penggunaDosen'], ['auth', 'role:master_admin']);
$router->get('/admin/pengguna/staff', [AdminController::class, 'penggunaStaff'], ['auth', 'role:master_admin']);
$router->get('/admin/pengguna/staff/{jurusanId}', [AdminController::class, 'penggunaStaff'], ['auth', 'role:master_admin']);
$router->post('/admin/pengguna/store', [AdminController::class, 'storePengguna'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/pengguna/{id}/update', [AdminController::class, 'updatePengguna'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/pengguna/{id}/reset-password', [AdminController::class, 'resetPasswordPengguna'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/pengguna/{id}/reset-pin', [AdminController::class, 'resetPinPengguna'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/pengguna/{id}/toggle-status', [AdminController::class, 'toggleStatusPengguna'], ['auth', 'role:master_admin', 'csrf']);
$router->post('/admin/pengguna/{id}/delete', [AdminController::class, 'deletePengguna'], ['auth', 'role:master_admin', 'csrf']);

// API Pendukung Form Master Admin
$router->get('/admin/api/prodi-by-jurusan/{id}', [AdminController::class, 'apiProdiByJurusan'], ['auth', 'role:master_admin']);
$router->get('/admin/api/prodis', [AdminController::class, 'apiAllProdis'], ['auth', 'role:master_admin']);
$router->get('/admin/api/staff-prodi', [AdminController::class, 'apiStaffOptions'], ['auth', 'role:master_admin']);

// 6. Log Audit
$router->get('/admin/log-audit', [AdminController::class, 'logAudit'], ['auth', 'role:master_admin']);
