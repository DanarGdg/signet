<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Models\User;

class SettingsController extends Controller {

    /**
     * Tampilan Pengaturan Tanda Tangan Saya (Spesimen TTD Dosen)
     */
    public function signature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $updatedAt = $user['credential_updated_at'] ?? null;
        $lastChangedDate = !empty($updatedAt) ? format_indo_date((string) $updatedAt) : '-';

        $this->render('dosen.pengaturan.tanda-tangan', [
            'title'           => 'Tanda Tangan Saya',
            'breadcrumbs'     => [
                ['label' => 'Pengaturan', 'url' => '/dosen/pengaturan/tanda-tangan'],
                ['label' => 'Tanda Tangan Saya']
            ],
            'stylesheets'     => ['css/pengaturan.css'],
            'scripts'         => ['js/pengaturan.js'],
            'user'            => $user,
            'hasSignature'    => !empty($user['signature_image']),
            'hasPin'          => !empty($user['pin_hash']),
            'lastChangedDate' => $lastChangedDate,
        ], 'dosen');
    }

    /**
     * Menyimpan spesimen tanda tangan dosen (Kanvas Digital atau Unggah Berkas)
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
            $this->redirect('/dosen/pengaturan/tanda-tangan');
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
                    $this->redirect('/dosen/pengaturan/tanda-tangan');
                    return;
                }

                if (strlen($imageData) > $maxBytes) {
                    Flash::set('danger', 'Ukuran gambar tanda tangan kanvas melebihi batas maksimal 2MB.');
                    $this->redirect('/dosen/pengaturan/tanda-tangan');
                    return;
                }

                $imgInfo = @getimagesizefromstring($imageData);
                if ($imgInfo === false || !isset($imageTypeToExt[$imgInfo[2] ?? 0])) {
                    Flash::set('danger', 'Data gambar tanda tangan kanvas tidak valid atau rusak. Gunakan format PNG atau JPG.');
                    $this->redirect('/dosen/pengaturan/tanda-tangan');
                    return;
                }

                $ext = $imageTypeToExt[$imgInfo[2]];
                $fileName = 'sig_dosen_' . $userId . '_' . time() . '.' . $ext;
                $destFile = $uploadDir . '/' . $fileName;

                if (file_put_contents($destFile, $imageData)) {
                    $signaturePath = 'uploads/signatures/' . $fileName;
                }
            } else {
                Flash::set('danger', 'Format data tanda tangan kanvas tidak valid. Hanya PNG atau JPG/JPEG yang diizinkan.');
                $this->redirect('/dosen/pengaturan/tanda-tangan');
                return;
            }
        }
        // 2. Opsi Unggah Berkas Gambar (khusus PNG / JPG)
        elseif ($method === 'upload' && isset($_FILES['signature_file'])) {
            $uploadError = (int) ($_FILES['signature_file']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                Flash::set('danger', 'Ukuran berkas melebihi batas maksimal 2MB.');
                $this->redirect('/dosen/pengaturan/tanda-tangan');
                return;
            }
            if ($uploadError !== UPLOAD_ERR_OK) {
                Flash::set('warning', 'Harap pilih berkas gambar tanda tangan yang valid.');
                $this->redirect('/dosen/pengaturan/tanda-tangan');
                return;
            }

            $file = $_FILES['signature_file'];
            $fileSize = (int) ($file['size'] ?? 0);
            if ($fileSize <= 0 || $fileSize > $maxBytes) {
                Flash::set('danger', 'Ukuran berkas tidak valid atau melebihi batas maksimal 2MB.');
                $this->redirect('/dosen/pengaturan/tanda-tangan');
                return;
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $fileMime = (string) ($finfo->file((string) $file['tmp_name']) ?: '');
            $imgInfo = @getimagesize((string) $file['tmp_name']);
            $imgType = is_array($imgInfo) ? ($imgInfo[2] ?? 0) : 0;

            if (!isset($mimeToExt[$fileMime]) || !isset($imageTypeToExt[$imgType])) {
                Flash::set('danger', 'Format berkas tidak didukung atau gambar rusak. Harap unggah gambar PNG atau JPG/JPEG.');
                $this->redirect('/dosen/pengaturan/tanda-tangan');
                return;
            }

            $extension = $mimeToExt[$fileMime];
            $fileName = 'sig_dosen_' . $userId . '_' . time() . '.' . $extension;
            $destFile = $uploadDir . '/' . $fileName;

            if (move_uploaded_file((string) $file['tmp_name'], $destFile)) {
                $signaturePath = 'uploads/signatures/' . $fileName;
            } else {
                Flash::set('danger', 'Gagal mengunggah berkas tanda tangan ke server.');
                $this->redirect('/dosen/pengaturan/tanda-tangan');
                return;
            }
        }

        if (!$signaturePath) {
            Flash::set('warning', 'Harap bubuhkan tanda tangan di kanvas atau pilih berkas gambar tanda tangan.');
            $this->redirect('/dosen/pengaturan/tanda-tangan');
            return;
        }

        // Hapus berkas tanda tangan lama jika ada
        if (!empty($user['signature_image'])) {
            $oldFilePath = BASE_PATH . '/public/' . ltrim($user['signature_image'], '/');
            if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }

        // Perbarui data dosen di database (mengupdate tabel lecturers)
        $userModel->updateSignature($userId, $signaturePath);

        // Perbarui data sesi tanpa menyimpan hash kata sandi
        $sessionUser = Session::get('user');
        if (is_array($sessionUser)) {
            unset($sessionUser['password']);
            $sessionUser['signature_image'] = $signaturePath;
            $sessionUser['has_signature'] = true;
            Session::set('user', $sessionUser);
        }
        Session::set('has_signature', true);

        \App\Helpers\AuditLog::log(
            'dosen.settings.signature_updated',
            "Dosen memperbarui spesimen tanda tangan digital",
            null,
            $userId,
            null,
            [
                'komponen'  => 'Spesimen Tanda Tangan Digital',
                'perubahan' => 'Spesimen tanda tangan digital dosen diperbarui',
            ]
        );

        Flash::set('success', 'Spesimen tanda tangan digital dosen berhasil disimpan!');
        $this->redirect('/dosen/pengaturan/tanda-tangan');
    }

    /**
     * Menghapus spesimen tanda tangan dosen yang tersimpan
     */
    public function deleteSignature(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId);

        if (!$user) {
            Flash::set('danger', 'Pengguna tidak ditemukan.');
            $this->redirect('/dosen/pengaturan/tanda-tangan');
            return;
        }

        $body = $request->getBody();
        if (($body['_csrf_token'] ?? '') !== Session::get('_csrf_token')) {
            Flash::set('danger', 'Validasi keamanan gagal. Silakan coba kembali.');
            $this->redirect('/dosen/pengaturan/tanda-tangan');
            return;
        }

        if (!empty($user['signature_image'])) {
            $oldFilePath = BASE_PATH . '/public/' . ltrim($user['signature_image'], '/');
            if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }

        $userModel->deleteSignature($userId);

        $sessionUser = Session::get('user');
        if (is_array($sessionUser)) {
            unset($sessionUser['password']);
            $sessionUser['signature_image'] = null;
            $sessionUser['has_signature'] = false;
            Session::set('user', $sessionUser);
        }
        Session::set('has_signature', false);

        \App\Helpers\AuditLog::log(
            'dosen.settings.signature_deleted',
            "Dosen menghapus spesimen tanda tangan digital",
            null,
            $userId,
            null,
            [
                'komponen'  => 'Spesimen Tanda Tangan Digital',
                'perubahan' => 'Spesimen tanda tangan digital dosen dihapus',
            ]
        );

        Flash::set('success', 'Spesimen tanda tangan berhasil dihapus.');
        $this->redirect('/dosen/pengaturan/tanda-tangan');
    }

    /**
     * Tampilan Pengaturan Keamanan PIN Dosen
     */
    public function pin(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $userModel = new User();
        $user = $userModel->find($userId) ?? Session::get('user');

        $oldPinError = Flash::get('old_pin_error');

        $updatedAt = $user['credential_updated_at'] ?? null;
        $lastChangedDate = !empty($updatedAt) ? format_indo_date((string) $updatedAt) : '-';

        $this->render('dosen.pengaturan.keamanan-pin', [
            'title'           => 'Keamanan PIN',
            'breadcrumbs'     => [
                ['label' => 'Pengaturan', 'url' => '/dosen/pengaturan/tanda-tangan'],
                ['label' => 'Keamanan PIN']
            ],
            'stylesheets'     => ['css/pengaturan.css'],
            'scripts'         => ['js/pengaturan.js'],
            'user'            => $user,
            'hasPin'          => !empty($user['pin_hash']),
            'lastChangedDate' => $lastChangedDate,
            'oldPinError'     => $oldPinError,
        ], 'dosen');
    }

    /**
     * Menyimpan atau memperbarui PIN keamanan 6-digit Dosen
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

        if (($body['_csrf_token'] ?? '') !== Session::get('_csrf_token')) {
            Flash::set('danger', 'Validasi keamanan gagal. Silakan coba kembali.');
            $this->redirect('/dosen/pengaturan/keamanan-pin');
            return;
        }

        $hasPin = !empty($user['pin_hash']);
        $oldPin = trim((string) ($body['old_pin'] ?? ''));
        $pin = trim((string) ($body['pin'] ?? ''));
        $pinConfirmation = trim((string) ($body['pin_confirmation'] ?? ''));

        // Cek PIN lama jika sudah ada
        if ($hasPin) {
            if ($oldPin === '' || !$userModel->verifyPin($userId, $oldPin)) {
                Flash::set('old_pin_error', 'PIN tidak sesuai.');
                $this->redirect('/dosen/pengaturan/keamanan-pin');
                return;
            }
        }

        // Validasi PIN Baru: Tepat 6 digit angka
        if (!preg_match('/^[0-9]{6}$/', $pin)) {
            Flash::set('danger', 'PIN baru harus terdiri dari tepat 6 digit angka numerik (0–9).');
            $this->redirect('/dosen/pengaturan/keamanan-pin');
            return;
        }

        if ($pin !== $pinConfirmation) {
            Flash::set('danger', 'Konfirmasi PIN tidak cocok dengan PIN baru.');
            $this->redirect('/dosen/pengaturan/keamanan-pin');
            return;
        }

        // Peringatan jika PIN terlalu sederhana (hanya digit berulang seperti 000000, 111111)
        $trivialPins = ['000000', '111111', '222222', '333333', '444444', '555555', '666666', '777777', '888888', '999999'];
        if (in_array($pin, $trivialPins, true)) {
            Flash::set('warning', 'PIN terlalu mudah ditebak. Silakan gunakan kombinasi angka yang lebih aman.');
            $this->redirect('/dosen/pengaturan/keamanan-pin');
            return;
        }

        if ($hasPin && $userModel->verifyPin($userId, $pin)) {
            Flash::set('warning', 'PIN baru tidak boleh sama dengan PIN saat ini.');
            $this->redirect('/dosen/pengaturan/keamanan-pin');
            return;
        }

        // Update PIN di user_signature_credentials
        $userModel->updatePin($userId, $pin);

        $freshUser = $userModel->find($userId);
        if (is_array($freshUser)) {
            unset($freshUser['password']);
            Session::set('user', $freshUser);
        }
        Session::set('has_pin', true);

        \App\Helpers\AuditLog::log(
            'dosen.settings.pin_updated',
            "Dosen memperbarui kode PIN keamanan 6 digit",
            null,
            $userId,
            null,
            [
                'komponen'  => 'PIN Keamanan Pengguna',
                'perubahan' => 'Kredensial PIN keamanan 6 digit diperbarui',
            ]
        );

        $actionText = $hasPin ? 'diperbarui' : 'dibuat';
        Flash::set('success', "PIN keamanan 6-digit Anda berhasil {$actionText}!");
        $this->redirect('/dosen/pengaturan/keamanan-pin');
    }
}
