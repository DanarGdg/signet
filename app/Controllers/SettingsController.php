<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Models\User;

class SettingsController extends Controller {

    /**
     * Tampilan Pengaturan Tanda Tangan Saya (Spesimen TTD)
     */
    public function signature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $updatedAt = $user['credential_updated_at'] ?? null;
        $lastChangedDate = !empty($updatedAt) ? format_indo_date((string) $updatedAt) : '-';

        $this->render('mahasiswa.settings.signature', [
            'title'           => 'Tanda Tangan Saya',
            'breadcrumbs'     => [
                ['label' => 'Pengaturan', 'url' => '/settings/signature'],
                ['label' => 'Tanda Tangan Saya']
            ],
            'stylesheets'     => ['css/pengaturan.css'],
            'scripts'         => ['js/pengaturan.js'],
            'user'            => $user,
            'hasSignature'    => !empty($user['signature_image']),
            'hasPin'          => !empty($user['pin_hash']),
            'lastChangedDate' => $lastChangedDate,
        ], 'app');
    }

    /**
     * Menyimpan spesimen tanda tangan (baik melalui Canvas Digital maupun Unggah Berkas Gambar)
     */
    public function saveSignature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId);

        if (!$user) {
            Flash::set('danger', 'Sesi pengguna tidak valid.');
            $this->redirect('/login');
            return;
        }

        // Verifikasi CSRF token
        $body = $request->getBody();
        if (($body['_csrf_token'] ?? '') !== Session::get('_csrf_token')) {
            Flash::set('danger', 'Validasi keamanan gagal. Silakan coba kembali.');
            $this->redirect('/settings/signature');
            return;
        }

        $uploadDir = BASE_PATH . '/public/uploads/signatures';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $signaturePath = null;
        $method = $body['signature_method'] ?? 'canvas';

        // 1. Opsi Gambar Langsung via Canvas (khusus PNG / JPG, maks 2 MB)
        $maxBytes = 2 * 1024 * 1024;
        $mimeToExt = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
        ];
        $imageTypeToExt = [
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_JPEG => 'jpg',
        ];

        if ($method === 'canvas' && !empty($body['signature_data'])) {
            $dataUrl = (string) $body['signature_data'];
            if (preg_match('/^data:image\/(png|jpeg|jpg);base64,/i', $dataUrl)) {
                $encoded = substr($dataUrl, strpos($dataUrl, ',') + 1);
                $imageData = base64_decode($encoded, true);

                if ($imageData === false || $imageData === '') {
                    Flash::set('danger', 'Gagal memproses data gambar tanda tangan kanvas.');
                    $this->redirect('/settings/signature');
                    return;
                }

                if (strlen($imageData) > $maxBytes) {
                    Flash::set('danger', 'Ukuran gambar tanda tangan kanvas melebihi batas maksimal 2MB.');
                    $this->redirect('/settings/signature');
                    return;
                }

                $imgInfo = @getimagesizefromstring($imageData);
                if ($imgInfo === false || !isset($imageTypeToExt[$imgInfo[2] ?? 0])) {
                    Flash::set('danger', 'Data gambar tanda tangan kanvas tidak valid atau rusak. Gunakan format PNG atau JPG.');
                    $this->redirect('/settings/signature');
                    return;
                }

                $ext = $imageTypeToExt[$imgInfo[2]];
                $fileName = 'sig_' . $userId . '_' . time() . '.' . $ext;
                $destFile = $uploadDir . '/' . $fileName;

                if (file_put_contents($destFile, $imageData)) {
                    $signaturePath = 'uploads/signatures/' . $fileName;
                }
            } else {
                Flash::set('danger', 'Format data tanda tangan kanvas tidak valid. Hanya PNG atau JPG/JPEG yang diizinkan.');
                $this->redirect('/settings/signature');
                return;
            }
        }
        // 2. Opsi Unggah Berkas Gambar (khusus PNG / JPG)
        elseif ($method === 'upload' && isset($_FILES['signature_file'])) {
            $uploadError = (int) ($_FILES['signature_file']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                Flash::set('danger', 'Ukuran berkas melebihi batas maksimal 2MB.');
                $this->redirect('/settings/signature');
                return;
            }
            if ($uploadError !== UPLOAD_ERR_OK) {
                Flash::set('warning', 'Harap pilih berkas gambar tanda tangan yang valid.');
                $this->redirect('/settings/signature');
                return;
            }

            $file = $_FILES['signature_file'];
            $fileSize = (int) ($file['size'] ?? 0);
            if ($fileSize <= 0 || $fileSize > $maxBytes) {
                Flash::set('danger', 'Ukuran berkas tidak valid atau melebihi batas maksimal 2MB.');
                $this->redirect('/settings/signature');
                return;
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $fileMime = (string) ($finfo->file((string) $file['tmp_name']) ?: '');
            $imgInfo = @getimagesize((string) $file['tmp_name']);
            $imgType = is_array($imgInfo) ? ($imgInfo[2] ?? 0) : 0;

            if (!isset($mimeToExt[$fileMime]) || !isset($imageTypeToExt[$imgType])) {
                Flash::set('danger', 'Format berkas tidak didukung atau gambar rusak. Harap unggah gambar PNG atau JPG/JPEG.');
                $this->redirect('/settings/signature');
                return;
            }

            $extension = $mimeToExt[$fileMime];
            $fileName = 'sig_' . $userId . '_' . time() . '.' . $extension;
            $destFile = $uploadDir . '/' . $fileName;

            if (move_uploaded_file((string) $file['tmp_name'], $destFile)) {
                $signaturePath = 'uploads/signatures/' . $fileName;
            } else {
                Flash::set('danger', 'Gagal mengunggah berkas tanda tangan ke server.');
                $this->redirect('/settings/signature');
                return;
            }
        }

        if (!$signaturePath) {
            Flash::set('warning', 'Harap bubuhkan tanda tangan di kanvas atau pilih berkas gambar tanda tangan.');
            $this->redirect('/settings/signature');
            return;
        }

        // Hapus berkas tanda tangan lama jika ada
        if (!empty($user['signature_image'])) {
            $oldFilePath = BASE_PATH . '/public/' . ltrim($user['signature_image'], '/');
            if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }

        // Perbarui data pengguna di database
        $userModel->updateSignature($userId, $signaturePath);

        // Perbarui data sesi pengguna tanpa menyimpan hash kata sandi
        $sessionUser = Session::get('user');
        if (is_array($sessionUser)) {
            unset($sessionUser['password']);
            $sessionUser['signature_image'] = $signaturePath;
            $sessionUser['has_signature'] = true;
            Session::set('user', $sessionUser);
        }
        Session::set('has_signature', true);

        \App\Helpers\AuditLog::log(
            'settings.signature_updated',
            "Memperbarui spesimen tanda tangan digital",
            null,
            $userId,
            null,
            [
                'komponen'  => 'Spesimen Tanda Tangan Digital',
                'perubahan' => 'Spesimen tanda tangan digital diperbarui',
            ]
        );

        Flash::set('success', 'Spesimen tanda tangan digital berhasil disimpan!');
        $this->redirect('/settings/signature');
    }

    /**
     * Menghapus spesimen tanda tangan yang tersimpan
     */
    public function deleteSignature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId);

        if (!$user) {
            Flash::set('danger', 'Pengguna tidak ditemukan.');
            $this->redirect('/settings/signature');
            return;
        }

        // Verifikasi CSRF token
        $body = $request->getBody();
        if (($body['_csrf_token'] ?? '') !== Session::get('_csrf_token')) {
            Flash::set('danger', 'Validasi keamanan gagal. Silakan coba kembali.');
            $this->redirect('/settings/signature');
            return;
        }

        // Hapus file fisik
        if (!empty($user['signature_image'])) {
            $oldFilePath = BASE_PATH . '/public/' . ltrim($user['signature_image'], '/');
            if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }

        // Reset kolom di database
        $userModel->deleteSignature($userId);

        // Reset di sesi tanpa menyimpan hash kata sandi
        $sessionUser = Session::get('user');
        if (is_array($sessionUser)) {
            unset($sessionUser['password']);
            $sessionUser['signature_image'] = null;
            $sessionUser['has_signature'] = false;
            Session::set('user', $sessionUser);
        }
        Session::set('has_signature', false);

        \App\Helpers\AuditLog::log(
            'settings.signature_deleted',
            "Menghapus spesimen tanda tangan digital",
            null,
            $userId,
            null,
            [
                'komponen'  => 'Spesimen Tanda Tangan Digital',
                'perubahan' => 'Spesimen tanda tangan digital dihapus',
            ]
        );

        Flash::set('success', 'Spesimen tanda tangan berhasil dihapus.');
        $this->redirect('/settings/signature');
    }

    /**
     * Tampilan Pengaturan Keamanan PIN
     */
    public function pin(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $oldPinError = Flash::get('old_pin_error');

        $updatedAt = $user['credential_updated_at'] ?? null;
        $lastChangedDate = !empty($updatedAt) ? format_indo_date((string) $updatedAt) : '-';

        $this->render('mahasiswa.settings.pin', [
            'title'           => 'Keamanan PIN',
            'breadcrumbs'     => [
                ['label' => 'Pengaturan', 'url' => '/settings/signature'],
                ['label' => 'Keamanan PIN']
            ],
            'stylesheets'     => ['css/pengaturan.css'],
            'scripts'         => ['js/pengaturan.js'],
            'user'            => $user,
            'hasPin'          => !empty($user['pin_hash']),
            'lastChangedDate' => $lastChangedDate,
            'oldPinError'     => $oldPinError,
        ], 'app');
    }

    /**
     * Menyimpan atau memperbarui PIN keamanan 6-digit
     */
    public function savePin(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId);

        if (!$user) {
            Flash::set('danger', 'Sesi pengguna tidak valid.');
            $this->redirect('/login');
            return;
        }

        $body = $request->getBody();

        // Verifikasi CSRF token
        if (($body['_csrf_token'] ?? '') !== Session::get('_csrf_token')) {
            Flash::set('danger', 'Validasi keamanan gagal. Silakan coba kembali.');
            $this->redirect('/settings/pin');
            return;
        }

        $hasPin = !empty($user['pin_hash']);
        $oldPin = trim((string) ($body['old_pin'] ?? ''));
        $pin = trim((string) ($body['pin'] ?? ''));
        $pinConfirmation = trim((string) ($body['pin_confirmation'] ?? ''));

        // Jika sudah punya PIN sebelumnya, cek kebenaran PIN lama
        if ($hasPin) {
            if ($oldPin === '' || !$userModel->verifyPin($userId, $oldPin)) {
                Flash::set('old_pin_error', 'PIN tidak sesuai.');
                $this->redirect('/settings/pin');
                return;
            }
        }

        // Validasi PIN Baru: Harus tepat 6 digit angka
        if (!preg_match('/^[0-9]{6}$/', $pin)) {
            Flash::set('danger', 'PIN baru harus terdiri dari tepat 6 digit angka numerik (0–9).');
            $this->redirect('/settings/pin');
            return;
        }

        // Validasi Konfirmasi PIN
        if ($pin !== $pinConfirmation) {
            Flash::set('danger', 'Konfirmasi PIN tidak cocok dengan PIN baru.');
            $this->redirect('/settings/pin');
            return;
        }

        // Peringatan jika PIN terlalu sederhana (hanya digit berulang seperti 000000, 111111)
        $trivialPins = ['000000', '111111', '222222', '333333', '444444', '555555', '666666', '777777', '888888', '999999'];
        if (in_array($pin, $trivialPins, true)) {
            Flash::set('warning', 'PIN terlalu mudah ditebak. Silakan gunakan kombinasi angka yang lebih aman.');
            $this->redirect('/settings/pin');
            return;
        }

        // Cek agar PIN baru berbeda dari PIN lama
        if ($hasPin && $userModel->verifyPin($userId, $pin)) {
            Flash::set('warning', 'PIN baru tidak boleh sama dengan PIN saat ini.');
            $this->redirect('/settings/pin');
            return;
        }

        // Update PIN di database
        $userModel->updatePin($userId, $pin);

        // Update data sesi tanpa pernah menyimpan hash kata sandi
        $freshUser = $userModel->find($userId);
        if (is_array($freshUser)) {
            unset($freshUser['password']);
            Session::set('user', $freshUser);
        }
        Session::set('has_pin', true);

        $actionText = $hasPin ? 'diperbarui' : 'dibuat';
        \App\Helpers\AuditLog::log(
            'settings.pin_updated',
            "Memperbarui kode PIN keamanan 6 digit",
            null,
            $userId,
            null,
            [
                'komponen'  => 'PIN Keamanan Pengguna',
                'perubahan' => "PIN keamanan 6 digit {$actionText}",
            ]
        );

        Flash::set('success', "PIN keamanan 6-digit Anda berhasil {$actionText}!");
        $this->redirect('/settings/pin');
    }
}
