<?php

declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class MasterAdminPenggunaDosenUiTest
{
    private string $baseDir;

    public function __construct()
    {
        $this->baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
    }

    public function runAll(): array
    {
        $results = [];
        $methods = [
            'testControllerRemovesProdiFilterAndPassesUnitsWithOccupancy',
            'testViewRendersJurusanOnlyHomebaseConditionalKaprodiAndCheckboxes',
            'testCssHasAffiliationCheckboxAndHiddenRules',
            'testJsSyntaxAndLecturerModalLogic',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertContains(string $haystack, string $needle, string $message): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (missing: {$needle})");
        }
    }

    private function assertNotContains(string $haystack, string $needle, string $message): void
    {
        if (str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (unexpected: {$needle})");
        }
    }

    private function readFileOrFail(string $relativePath): string
    {
        $fullPath = $this->baseDir . '/' . $relativePath;
        if (!is_file($fullPath)) {
            throw new RuntimeException("File not found: {$fullPath}");
        }
        $content = file_get_contents($fullPath);
        if ($content === false) {
            throw new RuntimeException("Unable to read file: {$fullPath}");
        }
        return $content;
    }

    public function testControllerRemovesProdiFilterAndPassesUnitsWithOccupancy(): void
    {
        $controller = $this->readFileOrFail('app/Controllers/Admin/AdminController.php');
        $start = strpos($controller, 'public function penggunaDosen(');
        $end = strpos($controller, 'public function penggunaStaff(');
        $this->assertTrue($start !== false && $end !== false && $end > $start, 'Could not locate penggunaDosen method');

        $methodBody = substr($controller, $start, $end - $start);
        $this->assertNotContains($methodBody, "input('prodi_id'", 'penggunaDosen must not filter by prodi_id');
        $this->assertContains($methodBody, "getAllUsersWithProfiles('dosen', \$jurusanId", 'penggunaDosen must query dosen by jurusanId only');
        $this->assertContains($methodBody, 'getActiveUnitsWithLecturerRoleStatus()', 'penggunaDosen must pass units with position occupancy');
    }

    public function testViewRendersJurusanOnlyHomebaseConditionalKaprodiAndCheckboxes(): void
    {
        $units = [
            [
                'id' => 1,
                'name' => 'Jurusan Teknik Informatika dan Komputer',
                'code' => 'JTIK',
                'type' => 'jurusan',
                'parent_id' => null,
                'has_kajur' => 1,
                'kajur_lecturer_id' => 10,
                'has_sekjur' => 0,
                'sekjur_lecturer_id' => 0,
                'has_kaprodi' => 0,
                'kaprodi_lecturer_id' => 0,
            ],
            [
                'id' => 2,
                'name' => 'Jurusan Teknik Elektro',
                'code' => 'JTE',
                'type' => 'jurusan',
                'parent_id' => null,
                'has_kajur' => 0,
                'kajur_lecturer_id' => 0,
                'has_sekjur' => 0,
                'sekjur_lecturer_id' => 0,
                'has_kaprodi' => 0,
                'kaprodi_lecturer_id' => 0,
            ],
            [
                'id' => 11,
                'name' => 'D4 Teknik Informatika',
                'code' => 'TI',
                'type' => 'prodi',
                'parent_id' => 1,
                'has_kajur' => 0,
                'kajur_lecturer_id' => 0,
                'has_sekjur' => 0,
                'sekjur_lecturer_id' => 0,
                'has_kaprodi' => 1,
                'kaprodi_lecturer_id' => 20,
            ],
        ];
        $jurusans = [
            ['id' => 1, 'name' => 'Jurusan Teknik Informatika dan Komputer', 'code' => 'JTIK', 'lecturer_count' => 1],
        ];
        $selectedJurusan = $units[0];
        $currentJurusanId = 1;
        $users = [
            [
                'id' => 3,
                'lecturer_id' => 20,
                'name' => 'Bambang Warsuta',
                'email' => 'verifikator@politeknik.ac.id',
                'nim_nip' => '19800101',
                'nidn' => '00112233',
                'academic_unit_id' => 1,
                'unit_name' => 'Jurusan Teknik Informatika dan Komputer',
                'position' => 'Kaprodi',
                'structural_position_name' => 'Kaprodi',
                'structural_position_unit_id' => 11,
                'structural_position_unit_name' => 'D4 Teknik Informatika',
                'lecturer_affiliation_ids' => '1,2',
                'lecturer_affiliations_text' => "Jurusan Teknik Informatika dan Komputer\nJurusan Teknik Elektro",
                'is_active' => 1,
            ],
        ];
        $pagination = ['page' => 1, 'pages' => 1, 'total' => 1, 'items' => $users];
        $totalDosen = 1;
        $currentStatus = 'semua';
        $currentSearch = '';
        $returnTo = '/admin/pengguna/dosen/1';

        ob_start();
        include $this->baseDir . '/app/Views/admin/pengguna-dosen.php';
        $html = (string) ob_get_clean();

        $this->assertNotContains($html, 'name="prodi_id"', 'Filter Program Studi dropdown must be removed');
        $this->assertNotContains($html, 'Filter Program Studi', 'Filter Program Studi label must be removed');
        $this->assertContains($html, 'Prodi: D4 Teknik Informatika', 'Table must display Prodi led by Kaprodi');
        $this->assertContains($html, 'Sekretaris Jurusan', 'Structured position dropdown must include Sekretaris Jurusan');
        $this->assertContains($html, 'id="addDosenPositionProdi" name="position_prodi_id"', 'Add modal must have conditional position_prodi_id');
        $this->assertContains($html, 'id="editDosenPositionProdi" name="position_prodi_id"', 'Edit modal must have conditional position_prodi_id');
        $this->assertContains($html, 'type="checkbox"', 'Affiliations must use checkboxes');
        $this->assertNotContains($html, '<select class="admin-form-select" id="addDosenAffiliations"', 'Add modal must not use select multiple for affiliations');
        $this->assertNotContains($html, '<select class="admin-form-select" id="editDosenAffiliations"', 'Edit modal must not use select multiple for affiliations');

        // Ensure #addDosenUnit and #editUserUnit do not contain Prodi options
        $addUnitStart = strpos($html, 'id="addDosenUnit"');
        $addUnitEnd = strpos($html, '</select>', (int) $addUnitStart);
        $addUnitHtml = substr($html, (int) $addUnitStart, $addUnitEnd - (int) $addUnitStart);
        $this->assertNotContains($addUnitHtml, 'D4 Teknik Informatika', 'Add homebase unit select must only list jurusan');

        $editUnitStart = strpos($html, 'id="editUserUnit"');
        $editUnitEnd = strpos($html, '</select>', (int) $editUnitStart);
        $editUnitHtml = substr($html, (int) $editUnitStart, $editUnitEnd - (int) $editUnitStart);
        $this->assertNotContains($editUnitHtml, 'D4 Teknik Informatika', 'Edit homebase unit select must only list jurusan');
    }

    public function testCssHasAffiliationCheckboxAndHiddenRules(): void
    {
        $css = $this->readFileOrFail('public/css/admin-pengguna.css');
        $this->assertContains($css, '.admin-affiliation-checkbox-list', 'CSS must style affiliation checkbox list');
        $this->assertContains($css, '.admin-checkbox-item[hidden]', 'CSS must respect hidden attribute on checkbox items');
        $this->assertContains($css, '.admin-form-group--full', 'CSS must support full-width form group');
    }

    public function testJsSyntaxAndLecturerModalLogic(): void
    {
        $jsPath = $this->baseDir . '/public/js/admin-pengguna.js';
        $output = [];
        $code = 0;
        exec('node --check ' . escapeshellarg($jsPath) . ' 2>&1', $output, $code);
        $this->assertTrue($code === 0, 'JS syntax check failed: ' . implode("\n", $output));

        $js = $this->readFileOrFail('public/js/admin-pengguna.js');
        $this->assertContains($js, 'syncLecturerPositionFields', 'JS must sync conditional position_prodi_id and slot availability');
        $this->assertContains($js, 'structural_position_unit_id', 'JS must prefill Kaprodi prodi from structural_position_unit_id');
        $this->assertContains($js, 'data-affiliation-item', 'JS must toggle checkbox affiliation items');
    }
}
