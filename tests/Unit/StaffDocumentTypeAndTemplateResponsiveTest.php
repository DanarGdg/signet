<?php

declare(strict_types=1);

namespace Tests\Unit;

class StaffDocumentTypeAndTemplateResponsiveTest
{
    public function runAll(): array
    {
        $results = [];
        $methods = [
            'testJenisDokumenListHasNoHardcoded320pxMinWidthAndUsesTableResponsive',
            'testTemplateSuratListUsesTableResponsive',
            'testStaffCssHasResponsiveRulesForJenisDokumenAndRouteBuilder',
            'testStaffCssHasResponsiveRulesForTemplateSuratAndVersions',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'message' => 'OK'];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'message' => $e->getMessage()];
            }
        }

        return $results;
    }

    public function testJenisDokumenListHasNoHardcoded320pxMinWidthAndUsesTableResponsive(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $docTypeIndex = file_get_contents($baseDir . '/app/Views/staff/document-types/index.php');
        if ($docTypeIndex === false) {
            throw new \RuntimeException('staff/document-types/index.php must exist');
        }
        if (str_contains($docTypeIndex, 'min-width: 320px')) {
            throw new \RuntimeException('document-types/index.php filter form must not hardcode min-width: 320px');
        }
        if (!str_contains($docTypeIndex, 'table-responsive')) {
            throw new \RuntimeException('document-types/index.php must use .table-responsive wrapper');
        }
    }

    public function testTemplateSuratListUsesTableResponsive(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $templateIndex = file_get_contents($baseDir . '/app/Views/staff/templates/index.php');
        if ($templateIndex === false) {
            throw new \RuntimeException('staff/templates/index.php must exist');
        }
        if (!str_contains($templateIndex, 'table-responsive')) {
            throw new \RuntimeException('templates/index.php must use .table-responsive wrapper');
        }
    }

    public function testStaffCssHasResponsiveRulesForJenisDokumenAndRouteBuilder(): void
    {
        $responsiveTail = $this->getResponsiveTail();

        foreach (['.tab-status-group', '.route-step-card', '.route-pill-select', '.doc-type-grid'] as $selector) {
            if (!str_contains($responsiveTail, $selector)) {
                throw new \RuntimeException("staff.css responsive breakpoints must handle {$selector}");
            }
        }
    }

    public function testStaffCssHasResponsiveRulesForTemplateSuratAndVersions(): void
    {
        $responsiveTail = $this->getResponsiveTail();

        foreach (['.staff-filter-bar', '.version-card-header', '.version-file-strip', '.version-actions-row'] as $selector) {
            if (!str_contains($responsiveTail, $selector)) {
                throw new \RuntimeException("staff.css responsive breakpoints must handle {$selector}");
            }
        }
    }

    private function getResponsiveTail(): string
    {
        $baseDir = dirname(__DIR__, 2);
        $staffCss = file_get_contents($baseDir . '/public/css/staff.css');
        if ($staffCss === false) {
            throw new \RuntimeException('public/css/staff.css must exist');
        }

        $pos992 = strpos($staffCss, '@media (max-width: 992px)');
        if ($pos992 === false) {
            throw new \RuntimeException('staff.css must contain @media (max-width: 992px)');
        }

        return substr($staffCss, $pos992);
    }
}
