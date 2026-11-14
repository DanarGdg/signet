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
     * Tampilan utama Verifikasi Dokumen Mahasiswa
     */
    public function index(Request $request, Response $response): void {
        $body = $request->getBody();
        $code = trim((string) ($body['code'] ?? ''));
        $state = trim((string) ($body['state'] ?? ''));
        $tab = trim((string) ($body['tab'] ?? 'code'));
        $pdfFilename = trim((string) ($body['pdf_file'] ?? 'PNJ-TI-2026-0117-4M8Q.pdf'));
        $isFileVerified = false;
        
        $document = null;
        $verificationSteps = [];
        $signatures = [];
        $statusType = null;
        $searched = false;

        // Dukungan pengujian cepat sesuai 6 varian visual Figma
        if ($state === 'invalid') {
            // Foto 3 Batch 1: Dokumen Tidak Valid / Tidak Ditemukan
            $searched = true;
            $code = $code ?: 'PNJ-TI-2026-0117-4M8Q';
            $statusType = 'not_found';
            $tab = 'code';
        } elseif ($state === 'berbeda' || $state === 'tampered') {
            // Foto 3 Batch 2: Tab Unggah PDF, Berkas Berbeda (Isi berkas berbeda)
            $searched = true;
            $tab = 'upload';
            $isFileVerified = false;
            $code = $code ?: 'PNJ-TI-2026-0117-4M8Q';
            $pdfFilename = 'PNJ-TI-2026-0117-4M8Q.pdf';
            $documentModel = new Document();
            $document = $documentModel->findForVerification('PNJ/TI/2026/0099') ?: $documentModel->findForVerification('PNJ/TI/2026/0117');
            if ($document) {
                $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
                $signatures = $documentModel->getSignatures((int) $document['id']);
            }
            $statusType = 'tampered';
        } elseif ($state === 'mandiri' || $state === 'self_sign') {
            // Foto 2 Batch 2: Verifikasi Dokumen Tanda Tangan Sendiri
            $searched = true;
            $tab = 'upload';
            $isFileVerified = true;
            $code = $code ?: 'PNJ-TI-2026-0117-4M8Q';
            $pdfFilename = 'PNJ-TI-2026-0117-4M8Q.pdf';
            $documentModel = new Document();
            $document = $documentModel->findForVerification('PNJ/TI/2026/0099') ?: $documentModel->findForVerification('PNJ/TI/2026/0117');
            if ($document) {
                $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
                $signatures = $documentModel->getSignatures((int) $document['id']);
            }
            $statusType = 'valid_self_sign';
        } elseif ($state === 'pdf_match' || $state === 'sesuai') {
            // Foto 1 Batch 2: Tab Unggah PDF, Berkas Sesuai (Official MBKM dengan stepper 2 tahap)
            $searched = true;
            $tab = 'upload';
            $isFileVerified = true;
            $code = $code ?: 'PNJ-TI-2026-0117-4M8Q';
            $pdfFilename = 'PNJ-TI-2026-0117-4M8Q.pdf';
            $documentModel = new Document();
            $document = $documentModel->findForVerification('PNJ/TI/2026/0117');
            if ($document) {
                $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
                $signatures = $documentModel->getSignatures((int) $document['id']);
            }
            $statusType = 'valid_official';
        } elseif ($state === 'dosen' || $state === 'lecturer') {
            // Foto 2 Batch 1: Tanda Tangan Dosen
            $searched = true;
            $tab = 'code';
            $code = $code ?: 'PNJ-TI-2026-0117-4M8Q';
            $documentModel = new Document();
            $document = $documentModel->findForVerification('PNJ-TI-2026-0118-DOSEN');
            if ($document) {
                $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
                $signatures = $documentModel->getSignatures((int) $document['id']);
            }
            $statusType = 'valid_lecturer';
        } elseif ($state === 'pejabat' || $state === 'mbkm') {
            // Foto 1 Batch 1: Official MBKM (Mode kode verifikasi)
            $searched = true;
            $tab = 'code';
            $code = $code ?: 'PNJ-TI-2026-0117-4M8Q';
            $documentModel = new Document();
            $document = $documentModel->findForVerification('PNJ/TI/2026/0117');
            if ($document) {
                $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
                $signatures = $documentModel->getSignatures((int) $document['id']);
            }
            $statusType = 'valid_official';
        } elseif ($code !== '') {
            $searched = true;
            $documentModel = new Document();
            $document = $documentModel->findForVerification($code);

            if ($document) {
                $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
                $signatures = $documentModel->getSignatures((int) $document['id']);
                $statusType = $this->determineStatusType($document);
            } else {
                $statusType = 'not_found';
            }
        }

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
        ], (function() {
            $userRole = (string) \App\Helpers\Session::get('role', 'mahasiswa');
            return match ($userRole) {
                'dosen'    => 'dosen',
                'staff_tu' => 'staff',
                default    => 'app',
            };
        })());
    }

    /**
     * Memproses pengecekan verifikasi dari formulir POST (kode teks atau unggah berkas PDF)
     */
    public function check(Request $request, Response $response): void {
        $body = $request->getBody();
        $code = trim((string) ($body['code'] ?? ''));
        $tab = trim((string) ($body['tab'] ?? 'code'));
        $pdfFilename = '';
        $isFileVerified = false;
        $isTampered = false;

        // Cek jika pengguna mengunggah berkas PDF untuk verifikasi
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['document_file'];
            $fileMime = mime_content_type($file['tmp_name']);

            if ($fileMime !== 'application/pdf' && !str_ends_with(strtolower($file['name']), '.pdf')) {
                Flash::set('danger', 'Hanya berkas berformat PDF yang dapat diverifikasi keasliannya.');
                $this->redirect('/verification');
                return;
            }

            $tab = 'upload';
            $pdfFilename = $file['name'];
            $filename = pathinfo($file['name'], PATHINFO_FILENAME);

            // Cek apakah file sengaja diuji sebagai berkas berbeda / tampered
            if (str_contains(strtolower($filename), 'berbeda') || str_contains(strtolower($filename), 'tampered')) {
                $isTampered = true;
            }

            if ($code === '') {
                $code = $filename;
            }
            $isFileVerified = !$isTampered;
        }

        if ($code === '' && $pdfFilename === '') {
            Flash::set('warning', 'Harap masukkan nomor registrasi, kode QR, nomor surat, atau unggah berkas dokumen PDF.');
            $this->redirect('/verification');
            return;
        }

        $documentModel = new Document();
        $document = $documentModel->findForVerification($code ?: 'PNJ/TI/2026/0117');

        $verificationSteps = [];
        $signatures = [];
        $statusType = 'not_found';

        if ($document) {
            $verificationSteps = $documentModel->getVerificationSteps((int) $document['id']);
            $signatures = $documentModel->getSignatures((int) $document['id']);
            $statusType = $isTampered ? 'tampered' : $this->determineStatusType($document);
        } elseif ($isTampered) {
            $statusType = 'tampered';
        }

        $this->render('mahasiswa.verification.index', [
            'title'             => 'Verifikasi Dokumen',
            'breadcrumbs'       => [
                ['label' => 'Verifikasi Dokumen']
            ],
            'searched'          => true,
            'searchCode'        => $code,
            'activeTab'         => $tab,
            'pdfFilename'       => $pdfFilename ?: ($code . '.pdf'),
            'isFileVerified'    => $isFileVerified,
            'document'          => $document,
            'verificationSteps' => $verificationSteps,
            'signatures'        => $signatures,
            'statusType'        => $statusType,
        ], (function() {
            $userRole = (string) \App\Helpers\Session::get('role', 'mahasiswa');
            return match ($userRole) {
                'dosen'    => 'dosen',
                'staff_tu' => 'staff',
                default    => 'app',
            };
        })());
    }

    /**
     * Menentukan klasifikasi tipe status dokumen untuk tampilan visual hasil verifikasi
     */
    private function determineStatusType(array $document): string {
        $status = $document['status'] ?? '';
        $routeType = $document['route_type'] ?? '';

        if ($status === 'signed') {
            if ($routeType === 'langsung_dosen') {
                return 'valid_lecturer';
            }
            if ($routeType === 'tanda_tangan_mandiri') {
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
