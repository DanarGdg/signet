<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\FileUpload;
use App\Helpers\Flash;
use App\Helpers\PdfSigner;
use App\Helpers\Session;
use App\Models\Document;
use App\Services\DocumentWorkflow;
use Core\Controller;
use Core\Request;
use Core\Response;

class VerificationController extends Controller {
    /**
     * Tampilan utama Verifikasi Dokumen Publik / Mahasiswa
     */
    public function index(Request $request, Response $response): void {
        $body = $request->getBody();
        $code = trim((string) ($body['code'] ?? ''));
        if ($code === '' && isset($_GET['code'])) {
            $code = trim((string) $_GET['code']);
        }

        $tab = $this->normalizeTab((string) ($body['tab'] ?? ($_GET['tab'] ?? 'code')));

        $pdfFilename = '';
        $isFileVerified = false;
        $document = null;
        $verificationSteps = [];
        $signatures = [];
        $statusType = null;
        $searched = false;
        $isPrototypeValid = false;
        $emptyError = (string) ($body['empty'] ?? ($_GET['empty'] ?? '')) === '1';

        if ($code !== '') {
            $searched = true;
            $documentModel = new Document();
            $document = $documentModel->verifyPublicDocument($code);

            if ($document) {
                $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
                $signatures = $documentModel->getSignatures((int) $document['id']);
                $statusType = $this->determineStatusType($document);
            } elseif ($code === '012/PNJ/AKD/2026') {
                $isPrototypeValid = true;
                $statusType = 'valid_prototype';
            } else {
                $statusType = 'not_found';
            }
        }

        $this->renderVerificationView([
            'searched'          => $searched,
            'searchCode'        => $code,
            'activeTab'         => $tab,
            'pdfFilename'       => $pdfFilename,
            'isFileVerified'    => $isFileVerified,
            'document'          => $document,
            'verificationSteps' => $verificationSteps,
            'signatures'        => $signatures,
            'statusType'        => $statusType,
            'emptyError'        => $emptyError,
            'isPrototypeValid'  => $isPrototypeValid,
        ]);
    }

    /**
     * Memproses pengecekan verifikasi dari formulir POST (kode teks atau unggah berkas PDF)
     */
    public function check(Request $request, Response $response): void {
        $body = $request->getBody();
        $code = trim((string) ($body['code'] ?? ''));
        $tab = $this->normalizeTab((string) ($body['tab'] ?? 'code'));

        $pdfFilename = '';
        $isFileVerified = false;
        $uploadedSha256 = null;
        $uploadError = isset($_FILES['document_file'])
            ? (int) ($_FILES['document_file']['error'] ?? UPLOAD_ERR_NO_FILE)
            : UPLOAD_ERR_NO_FILE;
        if ($uploadError !== UPLOAD_ERR_NO_FILE && $uploadError !== UPLOAD_ERR_OK) {
            Flash::set('danger', FileUpload::mapUploadError($uploadError, 'berkas PDF', '10 MB'));
            $this->redirect('/verification?tab=upload');
            return;
        }
        $hasUpload = isset($_FILES['document_file']) && $uploadError === UPLOAD_ERR_OK;

        $document = null;

        if ($hasUpload) {
            $file = $_FILES['document_file'];
            $pdfCheck = FileUpload::validatePdfFile(
                (string) ($file['tmp_name'] ?? ''),
                (string) ($file['name'] ?? ''),
                (int) ($file['size'] ?? 0),
                FileUpload::MAX_SIZE_BYTES
            );
            if (!$pdfCheck['success']) {
                $errMsg = ($pdfCheck['error_code'] ?? '') === 'size_exceeded'
                    ? 'Ukuran berkas PDF melebihi batas maksimal 10 MB.'
                    : 'Hanya berkas berformat PDF yang dapat diverifikasi keasliannya.';
                Flash::set('danger', $errMsg);
                $this->redirect('/verification?tab=upload');
                return;
            }
        }

        if ($code === '' && !$hasUpload) {
            if ((string) Session::get('role', 'guest') === 'guest') {
                $this->redirect($tab === 'upload' ? '/verifikasi?empty=1&tab=upload' : '/verifikasi?empty=1');
                return;
            }
            Flash::set('warning', 'Harap masukkan Kode Pengajuan, kode QR, Nomor Surat Resmi, atau unggah berkas dokumen PDF.');
            $this->redirect($tab === 'upload' ? '/verification?tab=upload' : '/verification');
            return;
        }

        $documentModel = new Document();

        if ($hasUpload) {
            $file = $_FILES['document_file'];
            $tmpPath = (string) ($file['tmp_name'] ?? '');
            $tab = 'upload';
            $pdfFilename = basename((string) ($file['name'] ?? ''));
            $uploadedSha256 = hash_file('sha256', $tmpPath) ?: null;

            // Jika kode tidak diketik manual, ekstrak Kode Pengajuan / Nomor Surat Resmi dari isi/QR PDF
            if ($code === '') {
                foreach (PdfSigner::extractVerificationCodes($tmpPath) as $candidate) {
                    $matched = $documentModel->verifyPublicDocument($candidate);
                    if ($matched !== null) {
                        $document = $matched;
                        $code = $this->resolveDocumentCode($matched, $candidate);
                        break;
                    }
                }

                // Fallback: cocokkan langsung berdasarkan SHA-256 berkas jika PDF tidak memiliki teks terekstrak
                if ($document === null && $uploadedSha256 !== null) {
                    $matchedByHash = $documentModel->verifyPublicDocument($uploadedSha256);
                    if ($matchedByHash !== null) {
                        $document = $matchedByHash;
                        $code = $this->resolveDocumentCode($matchedByHash);
                    }
                }
            }
        }

        if ($document === null && $code !== '') {
            $document = $documentModel->verifyPublicDocument($code);
        }

        $verificationSteps = [];
        $signatures = [];
        $statusType = 'not_found';
        $isPrototypeValid = false;

        if ($document !== null) {
            $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
            $signatures = $documentModel->getSignatures((int) $document['id']);
            $statusType = $this->determineStatusType($document);

            if ($hasUpload && $uploadedSha256 !== null && ($document['status'] ?? '') === 'signed') {
                $canonicalSha256 = $this->resolveCanonicalSignedSha256($document);
                if ($canonicalSha256 === null) {
                    $isFileVerified = false;
                    $statusType = 'unverifiable_integrity';
                } elseif (hash_equals(strtolower($canonicalSha256), strtolower($uploadedSha256))) {
                    $isFileVerified = true;
                } else {
                    $isFileVerified = false;
                    $statusType = 'tampered';
                }
            }
        } elseif ($code === '012/PNJ/AKD/2026' && !$hasUpload) {
            $isPrototypeValid = true;
            $statusType = 'valid_prototype';
        }

        $this->renderVerificationView([
            'searched'          => true,
            'searchCode'        => $code,
            'activeTab'         => $tab,
            'pdfFilename'       => $pdfFilename,
            'isFileVerified'    => $isFileVerified,
            'document'          => $document,
            'verificationSteps' => $verificationSteps,
            'signatures'        => $signatures,
            'statusType'        => $statusType,
            'emptyError'        => false,
            'isPrototypeValid'  => $isPrototypeValid,
        ]);
    }

    private function normalizeTab(string $tab): string {
        $clean = trim($tab);
        return in_array($clean, ['code', 'upload'], true) ? $clean : 'code';
    }

    private function resolveDocumentCode(array $document, string $fallback = ''): string {
        if (!empty($document['letter_number']) && $document['letter_number'] !== '-') {
            return (string) $document['letter_number'];
        }
        return (string) ($document['submission_code'] ?? $fallback);
    }

    /**
     * Menghitung atau mengambil hash SHA-256 berkas PDF final yang sah dari penyimpanan/basis data.
     */
    private function resolveCanonicalSignedSha256(array $document): ?string {
        $relPaths = array_filter([
            (string) ($document['final_file_path'] ?? ''),
            (string) ($document['file_path'] ?? ''),
        ]);

        foreach ($relPaths as $relPath) {
            $absPath = DocumentWorkflow::resolveStoredFilePath($relPath);
            if ($absPath !== null) {
                $fileHash = hash_file('sha256', $absPath);
                if (is_string($fileHash) && $fileHash !== '') {
                    return $fileHash;
                }
            }
        }

        $recordedHash = trim((string) ($document['signature_hash'] ?? ''));
        if ($recordedHash !== '' && preg_match('/^[a-f0-9]{64}$/i', $recordedHash) === 1) {
            return $recordedHash;
        }

        return null;
    }

    /**
     * Merender tampilan verifikasi publik dengan layout sesuai peran sesi aktif.
     */
    private function renderVerificationView(array $data): void {
        $userRole = (string) Session::get('role', 'guest');
        $layout = match ($userRole) {
            'dosen'        => 'dosen',
            'staff_tu'     => 'staff',
            'master_admin' => 'admin',
            'mahasiswa'    => 'app',
            default        => 'public',
        };

        $isPublic = ($layout === 'public');

        $this->render('mahasiswa.verification.index', array_merge([
            'title'           => 'Verifikasi Dokumen',
            'activeMenu'      => 'verifikasi',
            'isLandingView'   => $isPublic,
            'isPublicLanding' => $isPublic,
            'breadcrumbs'     => [
                ['label' => 'Verifikasi Dokumen']
            ],
        ], $data), $layout);
    }

    /**
     * Menentukan klasifikasi tipe status dokumen untuk tampilan visual hasil verifikasi
     */
    private function determineStatusType(array $document): string {
        $status = $document['status'] ?? '';
        $routeType = $document['route_type'] ?? '';
        $signatureType = $document['signature_type'] ?? '';

        if ($status === 'signed') {
            if ($routeType === 'langsung_dosen') {
                return 'valid_lecturer';
            }
            if ($routeType === 'tanda_tangan_mandiri' || $signatureType === 'self_sign' || $signatureType === 'mandiri') {
                return 'valid_self_sign';
            }
            return 'valid_official';
        }

        if (in_array($status, ['checking_staff', 'in_verification', 'waiting_signature'], true)) {
            return 'in_progress';
        }

        if ($status === 'rejected') {
            return 'rejected';
        }

        if ($status === 'withdrawn') {
            return 'withdrawn';
        }

        return 'not_found';
    }
}
