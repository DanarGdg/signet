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
            'dashboard_dan_mydocs_tanpa_inline_lock' => $this->testDashboardDanMydocsTanpaInlineLock(),
            'ajukan_dokumen_responsive' => $this->testAjukanDokumenResponsive(),
            'dokumen_saya_tabs_responsive' => $this->testDokumenSayaTabsResponsive(),
            'modal_revisi_dokumen_responsive' => $this->testModalRevisiDokumenResponsive(),
            'detail_dokumen_saya_responsive' => $this->testDetailDokumenSayaResponsive(),
            'template_dan_tanda_tangan_mandiri_responsive' => $this->testTemplateDanTandaTanganMandiriResponsive(),
        ];
    }

    private function testDashboardDanMydocsTanpaInlineLock(): array
    {
        $dashboard = file_get_contents($this->baseDir . '/app/Views/mahasiswa/dashboard/index.php');
        $responsiveCss = file_get_contents($this->baseDir . '/public/css/responsive.css');
        if ($dashboard === false || $responsiveCss === false) {
            return ['passed' => false, 'message' => 'dashboard/index.php or responsive.css not found'];
        }

        if (str_contains($dashboard, '<h1 style="font-size: 32px;')
            || str_contains($dashboard, 'class="card recent-docs-card" style="padding: 24px;')
            || !str_contains($dashboard, 'class="dashboard-title"')
        ) {
            return ['passed' => false, 'message' => 'dashboard/index.php still locks title or card padding via inline style'];
        }

        $tabs = ['in-progress.php', 'revision.php', 'completed.php', 'self-signed.php'];
        foreach ($tabs as $tab) {
            $content = file_get_contents($this->baseDir . '/app/Views/mahasiswa/my-documents/' . $tab);
            if ($content === false) {
                return ['passed' => false, 'message' => "$tab not found"];
            }
            if (str_contains($content, '<h1 style="font-size: 32px;')
                || str_contains($content, 'class="card" style="padding: 24px;')
                || !str_contains($content, 'class="mydocs-title"')
                || !str_contains($content, 'mydocs-cta')
            ) {
                return ['passed' => false, 'message' => "$tab still locks title, CTA, or card padding via inline style"];
            }
        }

        $hasCss = str_contains($responsiveCss, '.mydocs-title')
            && str_contains($responsiveCss, '.mydocs-cta')
            && str_contains($responsiveCss, '.mydocs-table-card')
            && str_contains($responsiveCss, '.dashboard-title');

        return ['passed' => $hasCss, 'message' => $hasCss ? 'OK' : 'responsive.css missing dashboard/mydocs responsive classes'];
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
            && str_contains($createView, '.sf-footer { flex-direction: column-reverse; align-items: stretch; }')
            && str_contains($createView, '.sf-flow-builder-row {')
            && str_contains($createView, 'flex-wrap: wrap;')
            && str_contains($createView, '.sf-flow-select {')
            && str_contains($createView, 'flex: 1 1 100%;')
            && str_contains($createView, '.sf-flow-icon-btn {');

        return ['passed' => $passed, 'message' => $passed ? 'OK' : 'Missing responsive rules (including Usulan Alur builder) in submissions/create.php'];
    }

    private function testDokumenSayaTabsResponsive(): array
    {
        $tabs = [
            'in-progress.php',
            'revision.php',
            'completed.php',
            'self-signed.php',
        ];

        $responsiveCss = file_get_contents($this->baseDir . '/public/css/responsive.css');
        if ($responsiveCss === false) {
            return ['passed' => false, 'message' => 'responsive.css not found'];
        }

        foreach ($tabs as $tab) {
            $content = file_get_contents($this->baseDir . '/app/Views/mahasiswa/my-documents/' . $tab);
            if ($content === false) {
                return ['passed' => false, 'message' => "$tab not found"];
            }
            if (!str_contains($content, 'min(280px, 100%)') || !str_contains($content, 'class="table-responsive"')) {
                return ['passed' => false, 'message' => "$tab missing responsive search or table-responsive"];
            }
            if (preg_match('/<select\b[^>]*style="[^"]*width:\s*\d+px/i', $content) === 1) {
                return ['passed' => false, 'message' => "$tab still has fixed-width inline select style"];
            }
            if ($tab !== 'revision.php' && (!str_contains($content, 'mydocs-filter-group') || !str_contains($content, 'mydocs-filter-select'))) {
                return ['passed' => false, 'message' => "$tab missing responsive filter classes"];
            }
        }

        if (!str_contains($responsiveCss, '.mydocs-filter-group') || !str_contains($responsiveCss, '.mydocs-filter-select')) {
            return ['passed' => false, 'message' => 'responsive.css missing mydocs filter rules'];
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
            && !str_contains($detail, 'class="info-value" style="max-width: 60%;"')
            && str_contains($responsiveCss, '#studentDocVersionSelect {')
            && str_contains($responsiveCss, '.student-doc-preview-box {')
            && preg_match('/@media\s*\(max-width:\s*768px\)\s*\{(?:(?!@media).)*?\.student-doc-preview-box\s*\{[^}]*dvh/s', $responsiveCss) === 1
            && str_contains($responsiveCss, '.student-doc-detail .info-row');

        return ['passed' => $passed, 'message' => $passed ? 'OK' : 'Missing PDF action bar, <=768px dvh preview, or <=576px stacked metadata in detail.php / responsive.css'];
    }

    private function testTemplateDanTandaTanganMandiriResponsive(): array
    {
        $wizard = file_get_contents($this->baseDir . '/app/Views/mahasiswa/self-sign/create.php');
        if ($wizard !== false && str_contains($wizard, 'self-sign-create-page.php')) {
            $sharedWizard = file_get_contents($this->baseDir . '/app/Views/components/self-sign-create-page.php');
            $wizard = $sharedWizard !== false ? ($wizard . "\n" . $sharedWizard) : false;
        }
        $selfSignCss = file_get_contents($this->baseDir . '/public/css/self-sign.css');
        $templateDetail = file_get_contents($this->baseDir . '/app/Views/mahasiswa/templates/detail.php');
        $responsiveCss = file_get_contents($this->baseDir . '/public/css/responsive.css');
        $pengaturanCss = file_get_contents($this->baseDir . '/public/css/pengaturan.css');
        if ($wizard === false || $selfSignCss === false || $templateDetail === false || $responsiveCss === false || $pengaturanCss === false) {
            return ['passed' => false, 'message' => 'Required Tanda Tangan Mandiri, template detail, or Kredensial Penandatanganan files not found'];
        }

        $wizardOk = !str_contains($wizard, 'margin-left: 16px;')
            && str_contains($wizard, 'class="wizard-file-card-actions"')
            && str_contains($selfSignCss, '.wizard-file-card-actions')
            && str_contains($selfSignCss, 'margin-left: 0')
            && preg_match('/\.selfsign-table\s*\{[^}]*min-width:\s*\d+px/s', $selfSignCss) === 1
            && preg_match('/\.pdf-viewer-frame\s*\{[^}]*dvh/s', $selfSignCss) === 1;

        $templateOk = preg_match('/<nav[^>]*flex-wrap:\s*wrap/i', $templateDetail) === 1
            && preg_match('/\.template-preview-iframe\s*\{[^}]*60dvh/s', $responsiveCss) === 1
            && preg_match('/\.template-preview-iframe\s*\{[^}]*55dvh/s', $responsiveCss) === 1;

        $kredensialOk = str_contains($pengaturanCss, 'grid-template-columns: repeat(6, minmax(0, 1fr))')
            && str_contains($pengaturanCss, 'touch-action: none');

        $passed = $wizardOk && $templateOk && $kredensialOk;
        return ['passed' => $passed, 'message' => $passed ? 'OK' : 'Missing responsive polish on Tanda Tangan Mandiri, template detail, or Kredensial Penandatanganan'];
    }
}
