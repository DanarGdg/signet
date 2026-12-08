<?php

declare(strict_types=1);

namespace Tests\Unit;

class MahasiswaAjukanDanDokumenSayaResponsiveTest
{
    private string $baseDir;

    public function __construct()
    {
        $this->baseDir = dirname(__DIR__, 2);
    }

    public function runAll(): array
    {
        return [
            'ajukan_dokumen_responsive' => $this->testAjukanDokumenResponsive(),
            'dokumen_saya_tabs_responsive' => $this->testDokumenSayaTabsResponsive(),
            'modal_revisi_dokumen_responsive' => $this->testModalRevisiDokumenResponsive(),
            'detail_dokumen_saya_responsive' => $this->testDetailDokumenSayaResponsive(),
        ];
    }

    private function testAjukanDokumenResponsive(): array
    {
        $createView = file_get_contents($this->baseDir . '/app/Views/mahasiswa/submissions/create.php');
        if ($createView === false) {
            return ['passed' => false, 'message' => 'submissions/create.php not found'];
        }

        $passed = str_contains($createView, '@media (max-width: 992px)')
            && str_contains($createView, '.sf-layout { flex-direction: column; align-items: stretch; }')
            && str_contains($createView, '.sf-side { width: 100%; }')
            && str_contains($createView, '@media (max-width: 576px)')
            && str_contains($createView, '.sf-footer { flex-direction: column-reverse; align-items: stretch; }');

        return ['passed' => $passed, 'message' => $passed ? 'OK' : 'Missing responsive rules in submissions/create.php'];
    }

    private function testDokumenSayaTabsResponsive(): array
    {
        $tabs = [
            'in-progress.php',
            'revision.php',
            'completed.php',
            'self-signed.php',
        ];

        foreach ($tabs as $tab) {
            $content = file_get_contents($this->baseDir . '/app/Views/mahasiswa/my-documents/' . $tab);
            if ($content === false) {
                return ['passed' => false, 'message' => "$tab not found"];
            }
            if (!str_contains($content, 'min(280px, 100%)') || !str_contains($content, 'class="table-responsive"')) {
                return ['passed' => false, 'message' => "$tab missing responsive search or table-responsive"];
            }
        }

        return ['passed' => true, 'message' => 'OK'];
    }

    private function testModalRevisiDokumenResponsive(): array
    {
        $modalPath = $this->baseDir . '/app/Views/mahasiswa/my-documents/partials/modal-reupload.php';
        $revisionView = file_get_contents($this->baseDir . '/app/Views/mahasiswa/my-documents/revision.php');
        if ($revisionView === false) {
            return ['passed' => false, 'message' => 'revision.php not found'];
        }

        // ADR-0020: modal unggah ulang dihapus; halaman Ditolak tetap responsif tanpa modal reupload
        $passed = !file_exists($modalPath)
            && !str_contains($revisionView, 'modal-reupload.php')
            && str_contains($revisionView, 'Ditolak Permanen');

        return ['passed' => $passed, 'message' => $passed ? 'OK' : 'modal-reupload.php harus dihapus dan revision.php harus merender Ditolak Permanen'];
    }

    private function testDetailDokumenSayaResponsive(): array
    {
        $detail = file_get_contents($this->baseDir . '/app/Views/mahasiswa/my-documents/detail.php');
        $responsiveCss = file_get_contents($this->baseDir . '/public/css/responsive.css');
        if ($detail === false || $responsiveCss === false) {
            return ['passed' => false, 'message' => 'detail.php or responsive.css not found'];
        }

        $passed = str_contains($detail, '.detail-grid { display: grid; grid-template-columns: 1.2fr 1fr;')
            && str_contains($detail, 'class="pdf-preview-actions"')
            && str_contains($detail, 'id="studentDocOpenPdfBtn"')
            && str_contains($detail, 'id="studentDocDownloadPdfBtn"')
            && str_contains($detail, 'target="_blank" rel="noopener"')
            && str_contains($responsiveCss, '#studentDocVersionSelect {')
            && str_contains($responsiveCss, '.student-doc-preview-box {');

        return ['passed' => $passed, 'message' => $passed ? 'OK' : 'Missing PDF action bar or responsive CSS in detail.php / responsive.css'];
    }
}
