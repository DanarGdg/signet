<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\PdfSigner;
use RuntimeException;
use Throwable;

class StudentPdfValidationAndBatchUploadTest {
    public function runAll(): array {
        $results = [];
        $methods = [
            'testScanMarkersHandlesMissingFileSafely',
            'testStudentSubmissionRoutesAndControllerEndpointsExist',
            'testBatchSubmissionControllerHasRealProgressAndVerificationMethods',
            'testStudentSubmissionViewContainsAjaxValidationHook',
            'testSelfSignViewHandlesScanErrorSafely',
            'testUserGetStudentsWithUnitIdExecutesWithoutPdoException',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    public function testScanMarkersHandlesMissingFileSafely(): void {
        $scan = PdfSigner::scanMarkers('/path/to/missing_file.pdf');
        if (($scan['status'] ?? '') !== 'error' || ($scan['code'] ?? '') !== 'file_not_found') {
            throw new RuntimeException('PdfSigner::scanMarkers harus menangani berkas tidak ditemukan secara aman tanpa crash.');
        }
    }

    public function testStudentSubmissionRoutesAndControllerEndpointsExist(): void {
        $routes = file_get_contents(BASE_PATH . '/config/routes.php');
        $controller = file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php');

        if ($routes === false || !str_contains($routes, '/submissions/validate-upload')) {
            throw new RuntimeException('Route /submissions/validate-upload harus terdaftar pada config/routes.php.');
        }

        if ($controller === false || !str_contains($controller, 'public function validateUpload(')) {
            throw new RuntimeException('SubmissionController harus memiliki method validateUpload().');
        }

        if (!str_contains($controller, 'requiredMarkersForType(')) {
            throw new RuntimeException('SubmissionController harus memindai penanda variabel template wajib.');
        }
    }

    public function testBatchSubmissionControllerHasRealProgressAndVerificationMethods(): void {
        $routes = file_get_contents(BASE_PATH . '/config/routes.php');
        $controller = file_get_contents(BASE_PATH . '/app/Controllers/Staff/BatchSubmissionController.php');
        $view = file_get_contents(BASE_PATH . '/app/Views/staff/batch-submission/index.php');

        if ($routes === false || !str_contains($routes, '/staff/batch/validate')) {
            throw new RuntimeException('Route /staff/batch/validate harus terdaftar pada config/routes.php.');
        }

        if ($controller === false || !str_contains($controller, 'public function validate(')) {
            throw new RuntimeException('BatchSubmissionController harus memiliki method validate().');
        }

        if ($view === false || !str_contains($view, 'new XMLHttpRequest()') || !str_contains($view, 'xhr.upload.onprogress')) {
            throw new RuntimeException('Halaman batch upload staf TU harus mengimplementasikan progress bar riil via XMLHttpRequest onprogress.');
        }
    }

    public function testStudentSubmissionViewContainsAjaxValidationHook(): void {
        $view = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/submissions/create.php');
        $js = file_get_contents(BASE_PATH . '/public/js/file-upload.js');

        if ($view === false || !str_contains($view, 'data-validate-upload-url')) {
            throw new RuntimeException('Form pengajuan mahasiswa harus memiliki data-validate-upload-url.');
        }

        if ($js === false || !str_contains($js, 'validatePdfMarkers(')) {
            throw new RuntimeException('Script file-upload.js harus memvalidasi penanda PDF via AJAX.');
        }
    }

    public function testSelfSignViewHandlesScanErrorSafely(): void {
        $mhsView = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/self-sign/create.php');
        $dosenView = file_get_contents(BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/create.php');

        foreach (['Mahasiswa' => $mhsView, 'Dosen' => $dosenView] as $role => $content) {
            if ($content === false || !str_contains($content, 'scanFailed') || !str_contains($content, 'Pemindaian Gagal')) {
                throw new RuntimeException("Form tanda tangan mandiri {$role} harus menangani status kegagalan pemindaian dengan banner deskriptif.");
            }
        }
    }

    public function testUserGetStudentsWithUnitIdExecutesWithoutPdoException(): void {
        $userModel = new \App\Models\User();

        // 1. Uji tanpa filter unit (null)
        $all = $userModel->getStudents(null);
        if (!is_array($all)) {
            throw new RuntimeException('User::getStudents(null) harus mengembalikan array data mahasiswa.');
        }

        // 2. Uji dengan ID unit prodi (cth: 2 = Teknik Informatika)
        $byProdi = $userModel->getStudents(2);
        if (!is_array($byProdi)) {
            throw new RuntimeException('User::getStudents(2) harus mengembalikan array mahasiswa prodi.');
        }

        // 3. Uji dengan ID unit jurusan (cth: 1 = JTIK)
        $byJurusan = $userModel->getStudents(1);
        if (!is_array($byJurusan)) {
            throw new RuntimeException('User::getStudents(1) harus mengembalikan array mahasiswa jurusan.');
        }
    }
}
