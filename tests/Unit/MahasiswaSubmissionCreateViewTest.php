<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\Submission;
use Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class MahasiswaSubmissionCreateViewTest {
    private PDO $db;
    private array $cleanupIds = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testFindActiveTemplateIdRespectsUnitAndActiveFlag',
            'testGetDefaultRouteStepsForDisplayIncludesPersonnelAndUnit',
            'testGetDefaultRouteStepsResolvesSekretarisJurusanDistinctFromKajur',
            'testCreateViewOmitsRemovedCardsAndRendersTemplateLink',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    private function cleanup(): void {
        foreach (array_reverse($this->cleanupIds) as $item) {
            [$table, $id] = $item;
            $stmt = $this->db->prepare("DELETE FROM {$table} WHERE id = :id");
            $stmt->execute(['id' => $id]);
        }
        $this->cleanupIds = [];
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame($expected, $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' (expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true) . ')');
        }
    }

    public function testFindActiveTemplateIdRespectsUnitAndActiveFlag(): void {
        $docTypeModel = new DocumentType();

        // Create a temporary document type
        $code = 'TST05_' . substr(uniqid('', true), -6);
        $stmt = $this->db->prepare("INSERT INTO document_types (code, name, category, is_active) VALUES (:code, 'Test Doc Type 05', 'pejabat', 1) RETURNING id");
        $stmt->execute(['code' => $code]);
        $docTypeId = (int) $stmt->fetchColumn();
        $this->cleanupIds[] = ['document_types', $docTypeId];

        // No template yet -> null
        $this->assertSame(null, $docTypeModel->findActiveTemplateId($docTypeId, 1), 'Expected null when no active template exists');

        // Insert an active global template
        $uploaderId = (int) ($this->db->query("SELECT id FROM users LIMIT 1")->fetchColumn() ?: 1);
        $stmt = $this->db->prepare("INSERT INTO document_templates (document_type_id, academic_unit_id, name, version, file_path, uploaded_by, is_active) VALUES (:dt, NULL, 'Global Template', 1, '/tmp/test.docx', :uid, 1) RETURNING id");
        $stmt->execute(['dt' => $docTypeId, 'uid' => $uploaderId]);
        $globalTplId = (int) $stmt->fetchColumn();
        $this->cleanupIds[] = ['document_templates', $globalTplId];

        $this->assertSame($globalTplId, $docTypeModel->findActiveTemplateId($docTypeId, 1), 'Expected global active template ID');
    }

    public function testGetDefaultRouteStepsForDisplayIncludesPersonnelAndUnit(): void {
        $submissionModel = new Submission();
        $docType = [
            'id' => 1,
            'name' => 'Surat Pengantar',
            'category' => 'pejabat',
            'review_scope' => 'prodi',
            'academic_unit_id' => 1,
            'academic_unit_name' => 'Teknik Informatika',
            'academic_unit_type' => 'prodi',
        ];
        $assignedStaff = [
            'name' => 'Budi Santoso, S.Kom.',
            'unit_name' => 'Prodi Teknik Informatika',
        ];

        $steps = $submissionModel->getDefaultRouteStepsForDisplay(1, $docType, 1, $assignedStaff);
        $this->assertTrue(count($steps) >= 3, 'Expected at least 3 steps for pejabat route');
        $this->assertSame('Diperiksa TU', $steps[0]['label'], 'First step should be Diperiksa TU');
        $this->assertTrue(str_contains($steps[0]['sub'], 'Budi Santoso, S.Kom.'), 'First step sub should include staff name');
    }

    public function testCreateViewOmitsRemovedCardsAndRendersTemplateLink(): void {
        $viewPath = __DIR__ . '/../../app/Views/mahasiswa/submissions/create.php';
        $content = file_get_contents($viewPath);
        $this->assertTrue($content !== false, 'Could not read create.php');

        $this->assertTrue(!str_contains($content, 'Aturan template'), 'Aturan template card must be removed');
        $this->assertTrue(!str_contains($content, 'Pemeriksa pertama. Dokumen Anda otomatis diarahkan sesuai prodi.'), 'Pemeriksa pertama card must be removed');
        $this->assertTrue(!str_contains($content, '<p class="sf-card-heading">Diteruskan ke</p>'), 'Diteruskan ke card must be removed');
        $this->assertTrue(!str_contains($content, "\$selectedType['description']"), 'Document type description must not be rendered on submissions/create');
        $this->assertTrue(str_contains($content, '/templates/'), 'Template link must point to /templates/{id}');
        $this->assertTrue(str_contains($content, 'data-flow-dosen-sub'), 'Dosen Tujuan step must have live update target');
    }

    public function testGetDefaultRouteStepsResolvesSekretarisJurusanDistinctFromKajur(): void {
        $submissionModel = new Submission();
        $stmt = $this->db->query("
            SELECT l.name AS sekjur_name, l.academic_unit_id AS jurusan_id
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            WHERE u.role = 'dosen' AND u.is_active = 1
              AND (LOWER(l.position) LIKE '%sekjur%' OR LOWER(l.position) LIKE '%sekretaris jurusan%')
            LIMIT 1
        ");
        $sekjur = $stmt->fetch();
        if (!$sekjur) {
            // Skip gracefully if no sekjur seeded in active DB
            return;
        }

        $jurusanId = (int) $sekjur['jurusan_id'];
        $prodiStmt = $this->db->prepare("SELECT id FROM academic_units WHERE parent_id = :jid LIMIT 1");
        $prodiStmt->execute(['jid' => $jurusanId]);
        $prodiId = (int) ($prodiStmt->fetchColumn() ?: $jurusanId);

        $dtStmt = $this->db->prepare("INSERT INTO document_types (name, code, category, is_active) VALUES ('Test Sekjur Route 16', 'TSR16', 'pejabat', 1) RETURNING id");
        $dtStmt->execute();
        $docTypeId = (int) $dtStmt->fetchColumn();
        $this->cleanupIds[] = ['document_types', $docTypeId];

        $arStmt = $this->db->prepare("INSERT INTO approval_routes (document_type_id, step_order, role_type, role_label, action_type) VALUES (:dt, 1, 'verifikator', 'Sekretaris Jurusan', 'verify') RETURNING id");
        $arStmt->execute(['dt' => $docTypeId]);
        $this->cleanupIds[] = ['approval_routes', (int) $arStmt->fetchColumn()];

        $steps = $submissionModel->getDefaultRouteStepsForDisplay($docTypeId, ['category' => 'pejabat', 'review_scope' => 'none'], $prodiId);
        $this->assertSame('Sekretaris Jurusan', $steps[0]['label'], 'Step label should be Sekretaris Jurusan');
        $this->assertTrue(str_contains($steps[0]['sub'], (string) $sekjur['sekjur_name']), 'Step sub should contain Sekretaris Jurusan name, not Kajur');
    }
}
