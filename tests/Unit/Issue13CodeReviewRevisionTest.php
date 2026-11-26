<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentTemplate;
use Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class Issue13CodeReviewRevisionTest {
    private PDO $db;

    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDocumentTemplateComputesDynamicPlaceholdersCountFromDatabase',
            'testStaffQueueDetailAndModalsRemoveHardcodedSamplesAndPejabatTerm',
            'testArchiveAndTemplatesReuseSharedPaginationPartial',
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

    private function renderView(string $relativePath, array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/' . $relativePath;
        return ob_get_clean() ?: '';
    }

    public function testDocumentTemplateComputesDynamicPlaceholdersCountFromDatabase(): void {
        $model = new DocumentTemplate();
        $rows = $model->getStaffTemplates();
        if (empty($rows)) {
            throw new RuntimeException("Tidak ada template aktif di basis data untuk diuji.");
        }

        // Ambil satu template dengan system_placeholders di document_template_versions atau document_types
        $stmt = $this->db->query("
            SELECT dt.id,
                   dtv.system_placeholders AS ver_ph,
                   dty.system_placeholders AS type_ph
            FROM document_templates dt
            LEFT JOIN document_template_versions dtv ON dtv.template_id = dt.id AND dtv.is_active = 1
            LEFT JOIN document_types dty ON dt.document_type_id = dty.id
            WHERE dt.is_active = 1
        ");
        $dbMap = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $raw = !empty($r['ver_ph']) ? $r['ver_ph'] : ($r['type_ph'] ?? '');
            $decoded = $raw !== '' ? json_decode((string) $raw, true) : null;
            $dbMap[(int) $r['id']] = is_array($decoded) ? count($decoded) : 0;
        }

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $expected = $dbMap[$id] ?? 0;
            if ((int) $row['placeholders_count'] !== $expected) {
                throw new RuntimeException("placeholders_count untuk template #{$id} adalah {$row['placeholders_count']}, seharusnya {$expected} sesuai DB.");
            }
        }
    }

    public function testStaffQueueDetailAndModalsRemoveHardcodedSamplesAndPejabatTerm(): void {
        $html = $this->renderView('app/Views/staff/document-queue/detail.php', [
            'document'     => ['id' => 701, 'status' => 'submitted'],
            'submitter'    => [],
            'academicUnit' => [],
            'steps'        => [
                ['role_label' => null, 'action_type' => 'verify', 'status' => 'pending', 'verifier_name' => null],
            ],
            'positions'    => [],
            'lecturers'    => [],
            'backTab'      => 'waiting',
            'pdfUrl'       => '/uploads/test.pdf',
        ]);

        foreach (['Dimas Prakoso', '4332301001', 'PGJ-2026-0142', 'PGJ-2026-0000', 'PGJ-2026-0156', 'Teknik Informatika', 'Surat Pengantar Magang', 'Surat Rekomendasi Lomba', 'PT Nusantara Digital', '5 November', 'Admin Prodi'] as $sample) {
            if (str_contains($html, $sample)) {
                throw new RuntimeException("Nilai sampel hardcoded '{$sample}' masih ditemukan pada detail antrean / modal.");
            }
        }

        if (preg_match('/\bpejabat\b/i', $html)) {
            throw new RuntimeException("Istilah non-glossary 'pejabat' masih ditemukan di tampilan detail antrean Staff TU.");
        }
    }

    public function testArchiveAndTemplatesReuseSharedPaginationPartial(): void {
        $archiveSource = file_get_contents(BASE_PATH . '/app/Views/staff/archive/index.php') ?: '';
        $templatesSource = file_get_contents(BASE_PATH . '/app/Views/staff/templates/index.php') ?: '';

        if (!str_contains($archiveSource, 'pengajuan-saya/partials/pagination.php')) {
            throw new RuntimeException("View Buku Besar Arsip belum menggunakan partial paginasi bersama.");
        }
        if (!str_contains($templatesSource, 'pengajuan-saya/partials/pagination.php')) {
            throw new RuntimeException("View Katalog Templat belum menggunakan partial paginasi bersama.");
        }
    }
}
