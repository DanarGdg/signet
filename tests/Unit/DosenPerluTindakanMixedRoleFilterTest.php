<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Dosen\ActionController;
use App\Models\DocumentType;
use App\Models\DosenDashboard;
use App\Models\User;
use App\Services\DocumentWorkflow;
use App\Services\StudentProposedFlowService;
use Core\Database;
use PDO;
use ReflectionMethod;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

/**
 * Regresi bug: dokumen SYS-LAINNYA (atau pejabat lain) dengan peran 'Dosen'
 * tersembunyi di halaman /dosen/perlu-tindakan/tanda-tangan (dan /acc) milik
 * pejabat struktural (mis. Kaprodi) karena dropdown Jabatan terkunci default ke
 * jabatan struktural meski antrean berisi peran campuran.
 */
class DosenPerluTindakanMixedRoleFilterTest {
    private PDO $db;
    private array $cleanupDocIds = [];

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
            'testSignaturePageDefaultsToAllRolesWhenKaprodiHasSysLainnyaAsDosen',
            'testAccQueueDefaultsToAllRolesWhenMixedStructuralAndDosenRolesExist',
            'testBuildJabatanFilterDoesNotCollapseSekretarisJurusanIntoKajur',
            'testBuildJabatanFilterKeepsStructuralDefaultWhenAllRowsMatchStructural',
        ];

        foreach ($methods as $method) {
            try {
                $this->cleanupDocIds = [];
                $this->$method();
                $this->cleanup();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->cleanup();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'];
            }
        }

        return $results;
    }

    private function cleanup(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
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

    private function invokeBuildJabatanFilter(int $userId, ?array $user, array $groups, bool $isCardList = false): array {
        $ctrl = new ActionController();
        $ref = new ReflectionMethod($ctrl, 'buildJabatanFilter');
        $ref->setAccessible(true);
        return (array) $ref->invoke($ctrl, $userId, $user, $groups, $isCardList);
    }

    public function testSignaturePageDefaultsToAllRolesWhenKaprodiHasSysLainnyaAsDosen(): void {
        $bambangId = 3; // Kaprodi TI (sudah memiliki antrean Kaprodi pada seed)
        $budiId = 5;    // Dosen JTIK
        $studentId = 1; // Mahasiswa TI (prodi_id = 2)
        $prodiId = 2;

        $docType = (new DocumentType())->findActiveLainnyaType();
        $this->assertTrue($docType !== null, 'SYS-LAINNYA wajib tersedia.');

        $flow = (new StudentProposedFlowService())->validateAndBuildRouteSteps($prodiId, [
            ['type' => 'dosen', 'user_id' => $budiId],
            ['type' => 'dosen', 'user_id' => $bambangId],
        ]);
        $this->assertTrue($flow['success'] === true, 'Usulan alur 2 dosen harus valid.');

        $docId = DocumentWorkflow::createSubmission([
            'title'                      => 'Uji Regresi Antrean TTD Bambang Lainnya',
            'subject'                    => 'Uji Regresi Antrean TTD Bambang Lainnya',
            'document_type_id'           => (int) $docType['id'],
            'created_by'                 => $studentId,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => $studentId,
            'applicant_academic_unit_id' => $prodiId,
            'route_type'                 => 'pejabat',
            'status'                     => 'checking_staff',
            'current_step'               => 0,
            'has_letter_number_marker'   => 0,
        ], $flow['steps'], $studentId, 'storage/uploads/dummy.pdf', 100);
        $this->cleanupDocIds[] = $docId;

        $code = (string) $this->db->query("SELECT submission_code FROM documents WHERE id = {$docId}")->fetchColumn();

        // Staff TU meneruskan & Penandatangan 1 selesai menandatangani -> giliran Bambang (step 2, role 'Dosen')
        $this->db->prepare("UPDATE document_approval_steps SET status = 'approved' WHERE document_id = :d AND step_order IN (0, 1)")
            ->execute(['d' => $docId]);
        $this->db->prepare("UPDATE documents SET status = 'waiting_signature', current_step = 2 WHERE id = :d")
            ->execute(['d' => $docId]);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SESSION['user_id'] = {$bambangId};
\$_SESSION['role'] = 'dosen';
\$_SESSION['user'] = (new App\Models\User())->find({$bambangId});
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/dosen/perlu-tindakan/tanda-tangan';
ob_start();
(new App\Controllers\Dosen\ActionController())->signature(new Core\Request(), new Core\Response());
echo ob_get_clean();
PHP);
        $html = (string) ($res['stdout'] ?? '');

        $this->assertTrue(str_contains($html, $code), "HTML /dosen/perlu-tindakan/tanda-tangan harus memuat {$code}.");
        $this->assertTrue(
            !str_contains($html, '<option value="kaprodi" selected>'),
            'Dropdown Jabatan tidak boleh mengunci default ke "kaprodi" saat antrean juga berisi dokumen berperan "Dosen" (SYS-LAINNYA), agar dokumen tidak tersembunyi.'
        );
        $this->assertTrue(
            str_contains($html, '<option value="kaprodi">') && str_contains($html, '<option value="Dosen">'),
            'Dropdown Jabatan tetap harus menyediakan opsi Kaprodi dan Dosen.'
        );
    }

    public function testAccQueueDefaultsToAllRolesWhenMixedStructuralAndDosenRolesExist(): void {
        $bambangId = 3;
        $user = (new User())->find($bambangId);
        $groups = [
            [
                'key'       => 'rec-lomba',
                'name'      => 'Surat Rekomendasi Lomba',
                'documents' => [['id' => 1, 'role' => 'Kaprodi']],
            ],
            [
                'key'       => 'sys-lainnya',
                'name'      => 'Pengajuan Bebas Template (Lainnya)',
                'documents' => [['id' => 2, 'role' => 'Dosen']],
            ],
        ];

        $filter = $this->invokeBuildJabatanFilter($bambangId, $user, $groups, false);
        $this->assertSame('', $filter['defaultRole'], 'defaultRole pada antrean ACC/TTD campuran (Kaprodi + Dosen) harus kosong (Semua Jabatan).');
    }

    public function testBuildJabatanFilterDoesNotCollapseSekretarisJurusanIntoKajur(): void {
        $hendraId = 6; // Sekretaris Jurusan
        $user = (new User())->find($hendraId);
        $groups = [
            [
                'key'       => 'sys-lainnya',
                'name'      => 'Pengajuan Bebas Template (Lainnya)',
                'documents' => [['id' => 10, 'role' => 'Sekretaris Jurusan']],
            ],
        ];

        $filter = $this->invokeBuildJabatanFilter($hendraId, $user, $groups, false);
        $values = array_map(static fn (array $opt): string => (string) $opt['value'], $filter['options']);
        $this->assertTrue(
            !in_array('kajur', $values, true),
            'Peran Sekretaris Jurusan tidak boleh salah dikelompokkan sebagai kajur.'
        );
        $this->assertTrue(
            in_array('sekjur', $values, true),
            'Opsi Sekretaris Jurusan harus dikenali sebagai "sekjur" agar cocok dengan normalizeRoleKey di JS.'
        );
    }

    public function testBuildJabatanFilterKeepsStructuralDefaultWhenAllRowsMatchStructural(): void {
        $bambangId = 3;
        $user = (new User())->find($bambangId);
        $groups = [
            [
                'key'       => 'sp-magang',
                'name'      => 'Surat Pengantar Magang',
                'documents' => [
                    ['id' => 1, 'role' => 'Kaprodi'],
                    ['id' => 2, 'role' => 'Kaprodi TI'],
                ],
            ],
        ];

        $filter = $this->invokeBuildJabatanFilter($bambangId, $user, $groups, false);
        $this->assertSame('kaprodi', $filter['defaultRole'], 'Jika seluruh baris cocok dengan jabatan struktural, defaultRole tetap kaprodi.');
    }
}
