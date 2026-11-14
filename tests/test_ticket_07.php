<?php
/**
 * Test Ticket 07: Tabel Riwayat Tindakan Dokumen Dosen & Filter Audit Trail
 */

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/core/Model.php';
require_once BASE_PATH . '/core/Database.php';
require_once BASE_PATH . '/core/Controller.php';
require_once BASE_PATH . '/core/Request.php';
require_once BASE_PATH . '/core/Response.php';
require_once BASE_PATH . '/core/Router.php';
require_once BASE_PATH . '/app/Helpers/Session.php';
require_once BASE_PATH . '/app/Models/User.php';
require_once BASE_PATH . '/app/Models/Document.php';
require_once BASE_PATH . '/app/Controllers/Dosen/RiwayatController.php';

echo "=== Menjalankan Pengujian Ticket 07 ===\n\n";

$passed = 0;
$failed = 0;

function assertTest(bool $condition, string $message, &$passed, &$failed): void {
    if ($condition) {
        echo "[PASS] $message\n";
        $passed++;
    } else {
        echo "[FAIL] $message\n";
        $failed++;
    }
}

// 1. Controller & Method exist
assertTest(
    class_exists(\App\Controllers\Dosen\RiwayatController::class),
    'App\Controllers\Dosen\RiwayatController class exists',
    $passed,
    $failed
);
assertTest(
    method_exists(\App\Controllers\Dosen\RiwayatController::class, 'index'),
    'RiwayatController::index() method exists',
    $passed,
    $failed
);

// 2. Route registration check
$routesContent = file_get_contents(BASE_PATH . '/config/routes.php');
assertTest(
    strpos($routesContent, "'/dosen/riwayat'") !== false && strpos($routesContent, 'RiwayatController::class') !== false,
    'Route GET /dosen/riwayat is registered to RiwayatController::class in config/routes.php',
    $passed,
    $failed
);

// 3. Document::getAuditHistoryForLecturer check
$docModel = new \App\Models\Document();
assertTest(
    method_exists($docModel, 'getAuditHistoryForLecturer'),
    'Document::getAuditHistoryForLecturer() method exists',
    $passed,
    $failed
);

// 4. Query audit trail for dosen user_id = 4
$userId = 4;
$historyAll = $docModel->getAuditHistoryForLecturer($userId, null, 'all', 1, 10);
assertTest(
    isset($historyAll['items']) && is_array($historyAll['items']) && $historyAll['total'] > 0,
    'Audit history query returns items for dosen (total: ' . $historyAll['total'] . ')',
    $passed,
    $failed
);

// 5. Keyword filter check (search 'Pengantar')
$historySearch = $docModel->getAuditHistoryForLecturer($userId, 'Pengantar', 'all', 1, 10);
$allMatchPengantar = true;
foreach ($historySearch['items'] as $item) {
    if (stripos($item['document_title'], 'Pengantar') === false && stripos($item['submission_code'], 'Pengantar') === false) {
        $allMatchPengantar = false;
        break;
    }
}
assertTest(
    $historySearch['total'] > 0 && $allMatchPengantar,
    'Keyword search filter accurately filters documents containing query',
    $passed,
    $failed
);

// 6. Period filter check ('30_days')
$history30Days = $docModel->getAuditHistoryForLecturer($userId, null, '30_days', 1, 10);
assertTest(
    $history30Days['total'] >= 0,
    'Period filter (30_days) executes without error (count: ' . $history30Days['total'] . ')',
    $passed,
    $failed
);

// 7. Verify 10 columns data structure in query result
$firstItem = $historyAll['items'][0] ?? [];
$requiredKeys = [
    'submission_code', 'document_title', 'requester_name', 'requester_nim',
    'prodi_name', 'semester_class', 'action_type', 'action_label',
    'role_name', 'letter_number', 'action_time'
];
$hasAllKeys = true;
foreach ($requiredKeys as $key) {
    if (!array_key_exists($key, $firstItem)) {
        $hasAllKeys = false;
        break;
    }
}
assertTest(
    $hasAllKeys,
    'Returned rows contain all required 10-column data fields for audit trail',
    $passed,
    $failed
);

// 8. View file existence
$viewFile = BASE_PATH . '/app/Views/dosen/riwayat/index.php';
assertTest(
    file_exists($viewFile),
    'View app/Views/dosen/riwayat/index.php exists',
    $passed,
    $failed
);

// 9. View contains authentic empty state & icons
$viewContent = file_get_contents($viewFile);
assertTest(
    strpos($viewContent, 'Belum ada riwayat.') !== false && strpos($viewContent, '#E6F4F8') !== false,
    'View contains authentic empty state circular icon (#E6F4F8) and text matching Figma #537:6428',
    $passed,
    $failed
);

// 10. View contains authentic badge SVGs & action buttons
assertTest(
    strpos($viewContent, 'Ditandatangani') !== false &&
    strpos($viewContent, 'Disetujui (ACC)') !== false &&
    strpos($viewContent, 'Dialihkan ke TU') !== false &&
    strpos($viewContent, 'Ditolak') !== false,
    'View supports all 4 action badges: Ditandatangani, Disetujui (ACC), Dialihkan ke TU, and Ditolak',
    $passed,
    $failed
);

echo "\nPengujian Selesai: $passed passed, $failed failed.\n";
if ($failed === 0) {
    echo "SEMUA TEST TICKET 07 BERHASIL!\n";
} else {
    exit(1);
}
