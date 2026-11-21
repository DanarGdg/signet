<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Helpers\Flash;
use App\Models\Document;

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

        $tab = trim((string) ($body['tab'] ?? ($_GET['tab'] ?? 'code')));
        $tab = in_array($tab, ['code', 'upload'], true) ? $tab : 'code';
        $pdfFilename = '';
        $isFileVerified = false;

        $document = null;
        $verificationSteps = [];
        $signatures = [];
        $statusType = null;
        $searched = false;

        $documentModel = new Document();

        if ($code !== '') {
            $searched = true;
            $document = $documentModel->verifyPublicDocument($code);

            if ($document) {
                $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
                $signatures = $documentModel->getSignatures((int) $document['id']);
                $statusType = $this->determineStatusType($document);
                if (($document['status'] ?? '') === 'signed'
                    && !$documentModel->documentFileMatchesHash($document, (string) ($document['signature_hash'] ?? ''))
                ) {
                    $statusType = 'integrity_unverified';
                }
            } else {
                $statusType = 'not_found';
            }
        }

        $userRole = (string) Session::get('role', 'guest');
        $layout = in_array($userRole, ['dosen', 'verifikator', 'penandatangan'], true)
            ? 'dosen'
            : ($userRole === 'staff_tu' ? 'staff' : 'app');

        $this->render('mahasiswa.verification.index', [
            'title'             => 'Verifikasi Dokumen',
            'breadcrumbs'       => [
                ['label' => 'Verifikasi Dokumen']
            ],
            'searched'          => $searched,
            'searchCode'        => $code,
            'activeTab'         => $tab,
            'pdfFilename'       => $pdfFilename,
            'isFileVerified'    => $isFileVerified,
            'document'          => $document,
            'verificationSteps' => $verificationSteps,
            'signatures'        => $signatures,
            'statusType'        => $statusType,
        ], $layout);
    }

    /**
     * Memproses pengecekan verifikasi dari formulir POST (kode teks atau unggah berkas PDF)
     */
    public function check(Request $request, Response $response): void {
        $body = $request->getBody();
        $code = trim((string) ($body['code'] ?? ''));
        $tab = trim((string) ($body['tab'] ?? 'code'));
        $tab = in_array($tab, ['code', 'upload'], true) ? $tab : 'code';
        $pdfFilename = '';
        $isFileVerified = false;
        $isTampered = false;
        $isReferenceMismatch = false;
        $uploadHash = null;
        $document = null;
        $documentModel = new Document();

        $uploadedFile = $_FILES['document_file'] ?? null;
        if (is_array($uploadedFile) && ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $file = $uploadedFile;
            if ((int) ($file['size'] ?? 0) > 10 * 1024 * 1024) {
                Flash::set('danger', 'Ukuran berkas PDF tidak boleh lebih dari 10 MB.');
                $this->redirect('/verification?tab=upload');
                return;
            }

            $fileMime = mime_content_type($file['tmp_name']);
            if ($fileMime !== 'application/pdf' || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf') {
                Flash::set('danger', 'Hanya berkas PDF yang valid yang dapat diverifikasi.');
                $this->redirect('/verification?tab=upload');
                return;
            }

            $uploadHash = hash_file('sha256', $file['tmp_name']);
            if (!is_string($uploadHash)) {
                Flash::set('danger', 'Berkas PDF tidak dapat dihitung fingerprint SHA-256-nya.');
                $this->redirect('/verification?tab=upload');
                return;
            }

            $tab = 'upload';
            $pdfFilename = basename((string) $file['name']);
            $referenceDocument = $code !== ''
                ? $documentModel->verifyPublicDocument($code)
                : null;
            $matchedDocument = $documentModel->findSignedDocumentByFileHash($uploadHash);
            if ($matchedDocument !== null) {
                $document = $matchedDocument;
                $isFileVerified = true;
                if ($code !== '') {
                    $isReferenceMismatch = $referenceDocument === null
                        || (int) $referenceDocument['id'] !== (int) $matchedDocument['id'];
                } else {
                    $code = (string) ($matchedDocument['letter_number'] ?? $matchedDocument['submission_code']);
                }
            } elseif ($referenceDocument !== null) {
                if (($referenceDocument['status'] ?? '') === 'signed') {
                    $document = $referenceDocument;
                    $isTampered = true;
                }
            }
        } elseif ($tab === 'upload' && is_array($uploadedFile) && ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            Flash::set('danger', 'Unggahan PDF gagal diproses. Silakan pilih ulang berkas.');
            $this->redirect('/verification?tab=upload');
            return;
        } elseif ($code === '') {
            Flash::set('warning', 'Masukkan kode dokumen atau unggah berkas PDF untuk memeriksa keasliannya.');
            $this->redirect('/verification');
            return;
        }

        if ($tab !== 'upload' && $code !== '') {
            $document = $documentModel->verifyPublicDocument($code);
        }

        if ($code === '' && $pdfFilename === '') {
            Flash::set('warning', 'Masukkan kode dokumen atau unggah berkas PDF untuk memeriksa keasliannya.');
            $this->redirect('/verification');
            return;
        }

        if ($tab === 'upload' && $uploadHash === null && $code !== '') {
            $document = $documentModel->verifyPublicDocument($code);
        }

        $verificationSteps = [];
        $signatures = [];
        $statusType = 'not_found';
        if ($document !== null) {
            $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
            $signatures = $documentModel->getSignatures((int) $document['id']);
            $statusType = $isReferenceMismatch
                ? 'reference_mismatch'
                : ($isTampered
                    ? 'tampered'
                    : $this->determineStatusType($document));
            if ($uploadHash === null
                && ($document['status'] ?? '') === 'signed'
                && !$documentModel->documentFileMatchesHash($document, (string) ($document['signature_hash'] ?? ''))
            ) {
                $statusType = 'integrity_unverified';
            }
        } elseif ($isTampered) {
            $statusType = 'tampered';
        }

        $userRole = (string) Session::get('role', 'guest');
        $layout = in_array($userRole, ['dosen', 'verifikator', 'penandatangan'], true)
            ? 'dosen'
            : ($userRole === 'staff_tu' ? 'staff' : 'app');

        $this->render('mahasiswa.verification.index', [
            'title'             => 'Verifikasi Dokumen',
            'breadcrumbs'       => [
                ['label' => 'Verifikasi Dokumen']
            ],
            'searched'          => true,
            'searchCode'        => $code,
            'activeTab'         => $tab,
            'pdfFilename'       => $pdfFilename,
            'isFileVerified'    => $isFileVerified,
            'document'          => $document,
            'verificationSteps' => $verificationSteps,
            'signatures'        => $signatures,
            'statusType'        => $statusType,
        ], $layout);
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

        if ($status === 'revision_needed') {
            return 'revision_needed';
        }

        if ($status === 'rejected') {
            return 'rejected';
        }

        return 'not_found';
    }
}
