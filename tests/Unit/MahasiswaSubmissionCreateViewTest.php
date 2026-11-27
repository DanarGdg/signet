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
        $stmt = $this->db->prepare("INSERT INTO document_types (code, name, category, is_active) VALUES (:code, 'Test Doc Type 05', 'pejabat', 1)");
        $stmt->execute(['code' => $code]);
        $docTypeId = (int) $this->db->lastInsertId();
        $this->cleanupIds[] = ['document_types', $docTypeId];

        // No template yet -> null
        $this->assertSame(null, $docTypeModel->findActiveTemplateId($docTypeId, 1), 'Expected null when no active template exists');

        // Insert an active global template
        $uploaderId = (int) ($this->db->query("SELECT id FROM users LIMIT 1")->fetchColumn() ?: 1);
        $stmt = $this->db->prepare("INSERT INTO document_templates (document_type_id, academic_unit_id, name, version, file_path, uploaded_by, is_active) VALUES (:dt, NULL, 'Global Template', 1, '/tmp/test.docx', :uid, 1)");
        $stmt->execute(['dt' => $docTypeId, 'uid' => $uploaderId]);
        $globalTplId = (int) $this->db->lastInsertId();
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
        $this->assertTrue(str_contains($content, '/templates/'), 'Template link must point to /templates/{id}');
        $this->assertTrue(str_contains($content, 'data-flow-dosen-sub'), 'Dosen Tujuan step must have live update target');
    }
}
