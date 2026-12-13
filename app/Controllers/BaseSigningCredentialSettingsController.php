<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\AuditLog;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\User;
use Core\Controller;
use Core\Request;
use Core\Response;
use finfo;

/**
 * Controller dasar bersama untuk Pengaturan Kredensial Penandatanganan
 * (spesimen tanda tangan visual dan PIN keamanan 6 digit) milik Mahasiswa dan Dosen.
 */
abstract class BaseSigningCredentialSettingsController extends Controller {
    private const MAX_SIGNATURE_BYTES = 2 * 1024 * 1024;

    /** @var array<string, string> */
    private const MIME_TO_EXTENSION = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
    ];

    /** @var array<int, string> */
    private const IMAGE_TYPE_TO_EXTENSION = [
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_JPEG => 'jpg',
    ];

    /** @var list<string> */
    private const TRIVIAL_PINS = [
        '000000',
        '111111',
        '222222',
        '333333',
        '444444',
        '555555',
        '666666',
        '777777',
        '888888',
        '999999',
    ];

    /**
     * Mengembalikan konfigurasi rute, tampilan, pesan, dan log audit per peran.
     *
     * @return array{
     *     layout: string,
     *     signatureView: string,
     *     pinView: string,
     *     signatureRoute: string,
     *     pinRoute: string,
     *     signatureFilePrefix: string,
     *     signatureSavedFlash: string,
     *     auditSignatureUpdatedAction: string,
     *     auditSignatureUpdatedDescription: string,
     *     auditSignatureUpdatedChange: string,
     *     auditSignatureDeletedAction: string,
     *     auditSignatureDeletedDescription: string,
     *     auditSignatureDeletedChange: string,
     *     auditPinUpdatedAction: string,
     *     auditPinUpdatedDescription: string,
     *     auditPinUpdatedChange: string|null
     * }
     */
    abstract protected function getRoleConfig(): array;

    /**
     * Menampilkan halaman pengaturan spesimen tanda tangan.
     */
    public function signature(Request $request, Response $response): void {
        $config = $this->getRoleConfig();
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $updatedAt = is_array($user) ? ($user['credential_updated_at'] ?? null) : null;
        $lastChangedDate = !empty($updatedAt) ? format_indo_date((string) $updatedAt) : '-';

        $this->render($config['signatureView'], [
            'title'           => 'Tanda Tangan Saya',
            'breadcrumbs'     => [
                ['label' => 'Pengaturan', 'url' => $config['signatureRoute']],
                ['label' => 'Tanda Tangan Saya'],
            ],
            'stylesheets'     => ['css/pengaturan.css'],
            'scripts'         => ['js/pengaturan.js'],
            'user'            => $user,
            'hasSignature'    => is_array($user) && !empty($user['signature_image']),
            'hasPin'          => is_array($user) && !empty($user['pin_hash']),
            'lastChangedDate' => $lastChangedDate,
        ], $config['layout']);
    }

    /**
     * Menyimpan spesimen tanda tangan melalui kanvas digital atau unggah berkas gambar.
     */
    public function saveSignature(Request $request, Response $response): void {
        $config = $this->getRoleConfig();
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId);

        if (!$user) {
            Flash::set('danger', 'Sesi pengguna tidak valid.');
            $this->redirect('/login');
            return;
        }

        $body = $request->getBody();
        if (!$this->isValidCsrfToken($body)) {
            Flash::set('danger', 'Validasi keamanan gagal. Silakan coba kembali.');
            $this->redirect($config['signatureRoute']);
            return;
        }

        $uploadDir = BASE_PATH . '/public/uploads/signatures';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $signaturePath = null;
        $method = (string) ($body['signature_method'] ?? 'canvas');

        if ($method === 'canvas' && !empty($body['signature_data'])) {
            $canvasResult = $this->storeSignatureFromCanvas(
                (string) $body['signature_data'],
                $userId,
                $uploadDir,
                $config['signatureFilePrefix']
            );
            if ($canvasResult['errorType'] !== null && $canvasResult['errorMessage'] !== null) {
                Flash::set($canvasResult['errorType'], $canvasResult['errorMessage']);
                $this->redirect($config['signatureRoute']);
                return;
            }
            $signaturePath = $canvasResult['path'];
        } elseif ($method === 'upload' && isset($_FILES['signature_file']) && is_array($_FILES['signature_file'])) {
            $uploadResult = $this->storeSignatureFromUpload(
                $_FILES['signature_file'],
                $userId,
                $uploadDir,
                $config['signatureFilePrefix']
            );
            if ($uploadResult['errorType'] !== null && $uploadResult['errorMessage'] !== null) {
                Flash::set($uploadResult['errorType'], $uploadResult['errorMessage']);
                $this->redirect($config['signatureRoute']);
                return;
            }
            $signaturePath = $uploadResult['path'];
        }

        if ($signaturePath === null) {
            Flash::set('warning', 'Harap bubuhkan tanda tangan di kanvas atau pilih berkas gambar tanda tangan.');
            $this->redirect($config['signatureRoute']);
            return;
        }

        $this->removeSignatureFile(isset($user['signature_image']) ? (string) $user['signature_image'] : null);
        $userModel->updateSignature($userId, $signaturePath);
        $this->syncSignatureSession($signaturePath, true);

        AuditLog::log(
            $config['auditSignatureUpdatedAction'],
            $config['auditSignatureUpdatedDescription'],
            null,
            $userId,
            null,
            [
                'komponen'  => 'Spesimen Tanda Tangan Digital',
                'perubahan' => $config['auditSignatureUpdatedChange'],
            ]
        );

        Flash::set('success', $config['signatureSavedFlash']);
        $this->redirect($config['signatureRoute']);
    }

    /**
     * Menghapus spesimen tanda tangan yang tersimpan.
     */
    public function deleteSignature(Request $request, Response $response): void {
        $config = $this->getRoleConfig();
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId);

        if (!$user) {
            Flash::set('danger', 'Pengguna tidak ditemukan.');
            $this->redirect($config['signatureRoute']);
            return;
        }

        $body = $request->getBody();
        if (!$this->isValidCsrfToken($body)) {
            Flash::set('danger', 'Validasi keamanan gagal. Silakan coba kembali.');
            $this->redirect($config['signatureRoute']);
            return;
        }

        $this->removeSignatureFile(isset($user['signature_image']) ? (string) $user['signature_image'] : null);
        $userModel->deleteSignature($userId);
        $this->syncSignatureSession(null, false);

        AuditLog::log(
            $config['auditSignatureDeletedAction'],
            $config['auditSignatureDeletedDescription'],
            null,
            $userId,
            null,
            [
                'komponen'  => 'Spesimen Tanda Tangan Digital',
                'perubahan' => $config['auditSignatureDeletedChange'],
            ]
        );

        Flash::set('success', 'Spesimen tanda tangan berhasil dihapus.');
        $this->redirect($config['signatureRoute']);
    }

    /**
     * Menampilkan halaman pengaturan keamanan PIN 6 digit.
     */
    public function pin(Request $request, Response $response): void {
        $config = $this->getRoleConfig();
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $oldPinError = Flash::get('old_pin_error');

        $updatedAt = is_array($user) ? ($user['credential_updated_at'] ?? null) : null;
        $lastChangedDate = !empty($updatedAt) ? format_indo_date((string) $updatedAt) : '-';

        $this->render($config['pinView'], [
            'title'           => 'Keamanan PIN',
            'breadcrumbs'     => [
                ['label' => 'Pengaturan', 'url' => $config['signatureRoute']],
                ['label' => 'Keamanan PIN'],
            ],
            'stylesheets'     => ['css/pengaturan.css'],
            'scripts'         => ['js/pengaturan.js'],
            'user'            => $user,
            'hasPin'          => is_array($user) && !empty($user['pin_hash']),
            'lastChangedDate' => $lastChangedDate,
            'oldPinError'     => $oldPinError,
        ], $config['layout']);
    }

    /**
     * Menyimpan atau memperbarui PIN keamanan 6 digit.
     */
    public function savePin(Request $request, Response $response): void {
        $config = $this->getRoleConfig();
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId);

        if (!$user) {
            Flash::set('danger', 'Sesi pengguna tidak valid.');
            $this->redirect('/login');
            return;
        }

        $body = $request->getBody();
        if (!$this->isValidCsrfToken($body)) {
            Flash::set('danger', 'Validasi keamanan gagal. Silakan coba kembali.');
            $this->redirect($config['pinRoute']);
            return;
        }

        $hasPin = !empty($user['pin_hash']);
        $oldPin = trim((string) ($body['old_pin'] ?? ''));
        $pin = trim((string) ($body['pin'] ?? ''));
        $pinConfirmation = trim((string) ($body['pin_confirmation'] ?? ''));

        if ($hasPin && ($oldPin === '' || !$userModel->verifyPin($userId, $oldPin))) {
            Flash::set('old_pin_error', 'PIN tidak sesuai.');
            $this->redirect($config['pinRoute']);
            return;
        }

        if (!preg_match('/^[0-9]{6}$/', $pin)) {
            Flash::set('danger', 'PIN baru harus terdiri dari tepat 6 digit angka numerik (0–9).');
            $this->redirect($config['pinRoute']);
            return;
        }

        if ($pin !== $pinConfirmation) {
            Flash::set('danger', 'Konfirmasi PIN tidak cocok dengan PIN baru.');
            $this->redirect($config['pinRoute']);
            return;
        }

        if (in_array($pin, self::TRIVIAL_PINS, true)) {
            Flash::set('warning', 'PIN terlalu mudah ditebak. Silakan gunakan kombinasi angka yang lebih aman.');
            $this->redirect($config['pinRoute']);
            return;
        }

        if ($hasPin && $userModel->verifyPin($userId, $pin)) {
            Flash::set('warning', 'PIN baru tidak boleh sama dengan PIN saat ini.');
            $this->redirect($config['pinRoute']);
            return;
        }

        $userModel->updatePin($userId, $pin);
        $this->syncFreshUserPinSession($userModel, $userId);

        $actionText = $hasPin ? 'diperbarui' : 'dibuat';
        $auditChange = $config['auditPinUpdatedChange'] ?? "PIN keamanan 6 digit {$actionText}";

        AuditLog::log(
            $config['auditPinUpdatedAction'],
            $config['auditPinUpdatedDescription'],
            null,
            $userId,
            null,
            [
                'komponen'  => 'PIN Keamanan Pengguna',
                'perubahan' => $auditChange,
            ]
        );

        Flash::set('success', "PIN keamanan 6-digit Anda berhasil {$actionText}!");
        $this->redirect($config['pinRoute']);
    }

    /**
     * Memvalidasi kecocokan token CSRF dari payload formulir terhadap sesi aktif.
     *
     * @param array<string, mixed> $body
     */
    private function isValidCsrfToken(array $body): bool {
        $submitted = $body['_csrf_token'] ?? '';
        $expected = Session::get('_csrf_token');

        return is_string($submitted) && is_string($expected) && $expected !== '' && hash_equals($expected, $submitted);
    }

    /**
     * Memvalidasi dan menyimpan gambar spesimen tanda tangan dari payload kanvas base64.
     *
     * @return array{path: ?string, errorType: ?string, errorMessage: ?string}
     */
    private function storeSignatureFromCanvas(string $dataUrl, int $userId, string $uploadDir, string $filePrefix): array {
        if (!preg_match('/^data:image\/(png|jpeg|jpg);base64,/i', $dataUrl)) {
            return [
                'path'         => null,
                'errorType'    => 'danger',
                'errorMessage' => 'Format data tanda tangan kanvas tidak valid. Hanya PNG atau JPG/JPEG yang diizinkan.',
            ];
        }

        $commaPos = strpos($dataUrl, ',');
        $encoded = $commaPos !== false ? substr($dataUrl, $commaPos + 1) : '';
        $imageData = base64_decode($encoded, true);

        if ($imageData === false || $imageData === '') {
            return [
                'path'         => null,
                'errorType'    => 'danger',
                'errorMessage' => 'Gagal memproses data gambar tanda tangan kanvas.',
            ];
        }

        if (strlen($imageData) > self::MAX_SIGNATURE_BYTES) {
            return [
                'path'         => null,
                'errorType'    => 'danger',
                'errorMessage' => 'Ukuran gambar tanda tangan kanvas melebihi batas maksimal 2MB.',
            ];
        }

        $imgInfo = @getimagesizefromstring($imageData);
        $imgType = is_array($imgInfo) ? (int) ($imgInfo[2] ?? 0) : 0;
        if (!isset(self::IMAGE_TYPE_TO_EXTENSION[$imgType])) {
            return [
                'path'         => null,
                'errorType'    => 'danger',
                'errorMessage' => 'Data gambar tanda tangan kanvas tidak valid atau rusak. Gunakan format PNG atau JPG.',
            ];
        }

        $ext = self::IMAGE_TYPE_TO_EXTENSION[$imgType];
        $fileName = $filePrefix . $userId . '_' . time() . '.' . $ext;
        $destFile = $uploadDir . '/' . $fileName;

        if (!file_put_contents($destFile, $imageData)) {
            return ['path' => null, 'errorType' => null, 'errorMessage' => null];
        }

        return [
            'path'         => 'uploads/signatures/' . $fileName,
            'errorType'    => null,
            'errorMessage' => null,
        ];
    }

    /**
     * Memvalidasi dan menyimpan berkas gambar spesimen tanda tangan yang diunggah.
     *
     * @param array<string, mixed> $file
     * @return array{path: ?string, errorType: ?string, errorMessage: ?string}
     */
    private function storeSignatureFromUpload(array $file, int $userId, string $uploadDir, string $filePrefix): array {
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            return [
                'path'         => null,
                'errorType'    => 'danger',
                'errorMessage' => 'Ukuran berkas melebihi batas maksimal 2MB.',
            ];
        }

        if ($uploadError !== UPLOAD_ERR_OK) {
            return [
                'path'         => null,
                'errorType'    => 'warning',
                'errorMessage' => 'Harap pilih berkas gambar tanda tangan yang valid.',
            ];
        }

        $fileSize = (int) ($file['size'] ?? 0);
        if ($fileSize <= 0 || $fileSize > self::MAX_SIGNATURE_BYTES) {
            return [
                'path'         => null,
                'errorType'    => 'danger',
                'errorMessage' => 'Ukuran berkas tidak valid atau melebihi batas maksimal 2MB.',
            ];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $fileMime = (string) ($finfo->file($tmpName) ?: '');
        $imgInfo = @getimagesize($tmpName);
        $imgType = is_array($imgInfo) ? (int) ($imgInfo[2] ?? 0) : 0;

        if (!isset(self::MIME_TO_EXTENSION[$fileMime]) || !isset(self::IMAGE_TYPE_TO_EXTENSION[$imgType])) {
            return [
                'path'         => null,
                'errorType'    => 'danger',
                'errorMessage' => 'Format berkas tidak didukung atau gambar rusak. Harap unggah gambar PNG atau JPG/JPEG.',
            ];
        }

        $extension = self::MIME_TO_EXTENSION[$fileMime];
        $fileName = $filePrefix . $userId . '_' . time() . '.' . $extension;
        $destFile = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($tmpName, $destFile)) {
            return [
                'path'         => null,
                'errorType'    => 'danger',
                'errorMessage' => 'Gagal mengunggah berkas tanda tangan ke server.',
            ];
        }

        return [
            'path'         => 'uploads/signatures/' . $fileName,
            'errorType'    => null,
            'errorMessage' => null,
        ];
    }

    /**
     * Menghapus berkas spesimen tanda tangan lama dari direktori publik jika tersedia.
     */
    private function removeSignatureFile(?string $relativePath): void {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        $oldFilePath = BASE_PATH . '/public/' . ltrim($relativePath, '/');
        if (file_exists($oldFilePath) && is_file($oldFilePath)) {
            @unlink($oldFilePath);
        }
    }

    /**
     * Memperbarui status spesimen tanda tangan di sesi tanpa menyimpan hash kata sandi.
     */
    private function syncSignatureSession(?string $signaturePath, bool $hasSignature): void {
        $sessionUser = Session::get('user');
        if (is_array($sessionUser)) {
            unset($sessionUser['password']);
            $sessionUser['signature_image'] = $signaturePath;
            $sessionUser['has_signature'] = $hasSignature;
            Session::set('user', $sessionUser);
        }
        Session::set('has_signature', $hasSignature);
    }

    /**
     * Memperbarui sesi pengguna setelah perubahan PIN tanpa menyimpan hash kata sandi.
     */
    private function syncFreshUserPinSession(User $userModel, int $userId): void {
        $freshUser = $userModel->find($userId);
        if (is_array($freshUser)) {
            unset($freshUser['password']);
            Session::set('user', $freshUser);
        }
        Session::set('has_pin', true);
    }
}
