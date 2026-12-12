<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Notification;
use Core\Database;
use PDO;
use Tests\Support\IsolatedPhpRunner;

class DosenNotificationDropdownUnificationTest {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function runAll(): array {
        $methods = [
            'testDosenLayoutAndTopbarUseStandardDropdownWithoutDrawerAssets',
            'testDosenNotificationApiResolvesDocumentAndPinTargetUrlsAndMarksRead',
            'testSharedAppJsNotificationDropdownHandlesDosenItemReadAndTargetUrlNavigation',
        ];

        $results = [];
        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => ''];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }
        return $results;
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    /**
     * @return array{status: int, body: array<string, mixed>|null, raw: string}
     */
    private function invokeDosenNotificationEndpoint(string $method, string $uri, string $controllerCall, string $prefix): array {
        $code = sprintf(
            "\$_SERVER['REQUEST_METHOD'] = %s;\n"
            . "\$_SERVER['REQUEST_URI'] = %s;\n"
            . "\$_SERVER['HTTP_ACCEPT'] = 'application/json';\n"
            . "\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';\n"
            . "\$_SESSION['user_id'] = 3;\n"
            . "\$_SESSION['role'] = 'dosen';\n"
            . "\$_SESSION['user'] = ['id' => 3, 'role' => 'dosen'];\n"
            . "ob_start();\n"
            . "register_shutdown_function(function () {\n"
            . "    \$body = (string) ob_get_clean();\n"
            . "    echo json_encode(['status' => http_response_code(), 'body' => \$body]);\n"
            . "});\n"
            . "%s",
            var_export($method, true),
            var_export($uri, true),
            $controllerCall
        );

        $proc = IsolatedPhpRunner::run($code, $prefix);
        $env = json_decode(trim($proc['stdout']), true);
        $body = is_array($env) ? json_decode((string) ($env['body'] ?? ''), true) : null;
        return [
            'status' => (int) ($env['status'] ?? 0),
            'body' => is_array($body) ? $body : null,
            'raw' => $proc['stdout'],
        ];
    }

    public function testDosenLayoutAndTopbarUseStandardDropdownWithoutDrawerAssets(): void {
        $dosenLayout = (string) file_get_contents(BASE_PATH . '/app/Views/layouts/dosen.php');
        $topbarView = (string) file_get_contents(BASE_PATH . '/app/Views/components/topbar.php');

        // Layout Dosen tidak boleh memuat aset atau flag laci notifikasi khusus Dosen
        $this->assertTrue(
            !str_contains($dosenLayout, 'dosen-notification-drawer'),
            'app/Views/layouts/dosen.php masih mereferensikan aset dosen-notification-drawer.'
        );
        $this->assertTrue(
            !str_contains($dosenLayout, 'layoutDosenNotifications'),
            'app/Views/layouts/dosen.php masih mengaktifkan flag $layoutDosenNotifications.'
        );

        // Topbar tidak boleh memiliki percabangan kondisional laci Dosen
        $this->assertTrue(
            !str_contains($topbarView, 'layoutDosenNotifications')
            && !str_contains($topbarView, 'openDosenNotificationDrawer')
            && !str_contains($topbarView, 'dosenNotifTrigger')
            && !str_contains($topbarView, 'dosenNotifDrawer'),
            'app/Views/components/topbar.php masih memiliki percabangan atau markup laci notifikasi khusus Dosen.'
        );

        // Topbar wajib memiliki dropdown notifikasi standar
        $this->assertTrue(
            str_contains($topbarView, 'toggleNotificationDropdown')
            && str_contains($topbarView, 'id="notifDropdown"')
            && str_contains($topbarView, 'id="notifListContainer"')
            && str_contains($topbarView, 'markAllNotificationsRead'),
            'app/Views/components/topbar.php wajib menyediakan dropdown notifikasi standar.'
        );

        // File laci notifikasi khusus Dosen harus sudah dihapus
        $obsoleteFiles = [
            BASE_PATH . '/app/Views/components/dosen-notification-drawer.php',
            BASE_PATH . '/public/css/dosen-notification-drawer.css',
            BASE_PATH . '/public/js/dosen-notification-drawer.js',
        ];
        foreach ($obsoleteFiles as $file) {
            $this->assertTrue(!file_exists($file), 'File laci notifikasi usang masih ada: ' . $file);
        }

        // Render penuh layout Dosen dengan sesi peran dosen
        $renderProc = IsolatedPhpRunner::run(<<<'PHP'
$_SESSION['user_id'] = 3;
$_SESSION['role'] = 'dosen';
$_SESSION['user'] = [
    'id' => 3,
    'role' => 'dosen',
    'name' => 'Bambang Warsuta',
    'email' => 'verifikator@politeknik.ac.id',
    'unit_name' => 'Kaprodi TI',
    'identifier' => '197801012005011001',
];
$title = 'Beranda Dosen';
$breadcrumbs = [['label' => 'Beranda', 'url' => '/dosen/dashboard']];
$content = '<div id="dosen-dummy-content">OK</div>';
ob_start();
include BASE_PATH . '/app/Views/layouts/dosen.php';
$html = (string) ob_get_clean();
echo json_encode(['html' => $html]);
PHP, '.tmp_t06_dosen_layout_');

        $env = json_decode(trim($renderProc['stdout']), true);
        $html = (string) ($env['html'] ?? '');
        $this->assertTrue($html !== '', 'Gagal merender layout Dosen: ' . $renderProc['stdout'] . ' ' . $renderProc['stderr']);
        $this->assertTrue(str_contains($html, 'id="notifDropdown"'), 'Hasil render layout Dosen tidak memiliki #notifDropdown.');
        $this->assertTrue(str_contains($html, 'id="notifListContainer"'), 'Hasil render layout Dosen tidak memiliki #notifListContainer.');
        $this->assertTrue(str_contains($html, 'toggleNotificationDropdown(event)'), 'Hasil render layout Dosen tidak memanggil toggleNotificationDropdown(event).');
        $this->assertTrue(str_contains($html, 'markAllNotificationsRead()'), 'Hasil render layout Dosen tidak memanggil markAllNotificationsRead().');
        $this->assertTrue(str_contains($html, 'js/app.js'), 'Hasil render layout Dosen tidak memuat js/app.js.');
        $this->assertTrue(
            !str_contains($html, 'dosenNotifDrawer')
            && !str_contains($html, 'dosenNotifOverlay')
            && !str_contains($html, 'dosen-notification-drawer'),
            'Hasil render layout Dosen masih mengandung residu drawer notifikasi khusus Dosen.'
        );
    }

    public function testDosenNotificationApiResolvesDocumentAndPinTargetUrlsAndMarksRead(): void {
        $dosenUserId = 3;
        $notifModel = new Notification();
        $createdNotifIds = [];
        $createdDocId = 0;
        $preExistingUnreadIds = $this->db->query(
            "SELECT id FROM notifications WHERE user_id = {$dosenUserId} AND is_read = 0"
        )->fetchAll(PDO::FETCH_COLUMN) ?: [];

        try {
            $docTypeId = (int) $this->db->query('SELECT id FROM document_types ORDER BY id ASC LIMIT 1')->fetchColumn();
            $this->assertTrue($docTypeId > 0, 'Tabel document_types kosong.');

            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_user_id, status, current_step, file_path, created_at, updated_at)
                VALUES (:code, :title, :doc_type_id, 1, 1, 'waiting_signature', 1, 'uploads/documents/test_notif_dosen.pdf', NOW(), NOW())
                RETURNING id
            ");
            $stmtDoc->execute([
                'code' => 'TEST-T06-' . uniqid(),
                'title' => 'Uji Notifikasi Dosen T06',
                'doc_type_id' => $docTypeId,
            ]);
            $createdDocId = (int) $stmtDoc->fetchColumn();

            $this->db->prepare("
                INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at)
                VALUES (:doc_id, 1, :uid, 'penandatangan', 'Kaprodi', 'sign', 'pending', NOW())
            ")->execute([
                'doc_id' => $createdDocId,
                'uid'    => $dosenUserId,
            ]);

            $docNotifId = $notifModel->createNotification(
                $dosenUserId,
                'Dokumen Menunggu Tanda Tangan',
                'Ada dokumen baru menunggu tanda tangan Anda.',
                $createdDocId
            );
            $pinNotifId = $notifModel->createNotification(
                $dosenUserId,
                'PIN Kredensial Direset',
                'PIN tanda tangan Anda telah direset oleh Master Admin. Silakan atur ulang PIN baru Anda.',
                null
            );
            $otherNonDocNotifId = $notifModel->createNotification(
                $dosenUserId,
                'Informasi Sistem',
                'Pemeliharaan sistem dijadwalkan akhir pekan ini.',
                null
            );
            $createdNotifIds = [$docNotifId, $pinNotifId, $otherNonDocNotifId];

            $idxRes = $this->invokeDosenNotificationEndpoint(
                'GET',
                '/api/notifications',
                '(new App\\Controllers\\NotificationController())->index(new Core\\Request(), new Core\\Response());',
                '.tmp_t06_dosen_notif_idx_'
            );
            $idxData = $idxRes['body'];
            $this->assertTrue(
                is_array($idxData) && ($idxData['status'] ?? '') === 'success' && !empty($idxData['notifications']),
                'NotificationController::index() untuk dosen gagal: ' . $idxRes['raw']
            );

            $foundDoc = null;
            $foundPin = null;
            $foundOther = null;
            foreach ($idxData['notifications'] as $item) {
                $id = (int) ($item['id'] ?? 0);
                if ($id === $docNotifId) {
                    $foundDoc = $item;
                } elseif ($id === $pinNotifId) {
                    $foundPin = $item;
                } elseif ($id === $otherNonDocNotifId) {
                    $foundOther = $item;
                }
            }

            $this->assertTrue(
                $foundDoc !== null && str_ends_with((string) ($foundDoc['target_url'] ?? ''), '/dosen/perlu-tindakan/dokumen/' . $createdDocId),
                'Notifikasi dokumen Dosen wajib mengarah ke /dosen/perlu-tindakan/dokumen/' . $createdDocId . ', didapat: ' . var_export($foundDoc['target_url'] ?? null, true)
            );
            $this->assertTrue(
                $foundPin !== null && str_ends_with((string) ($foundPin['target_url'] ?? ''), '/dosen/pengaturan/keamanan-pin'),
                'Notifikasi reset PIN Dosen wajib mengarah ke /dosen/pengaturan/keamanan-pin, didapat: ' . var_export($foundPin['target_url'] ?? null, true)
            );
            $this->assertTrue(
                $foundOther !== null && array_key_exists('target_url', $foundOther) && $foundOther['target_url'] === null,
                'Notifikasi non-dokumen non-PIN harus memiliki target_url null, didapat: ' . var_export($foundOther['target_url'] ?? 'MISSING', true)
            );

            // Tandai satu notifikasi sebagai dibaca
            $markRes = $this->invokeDosenNotificationEndpoint(
                'POST',
                "/api/notifications/{$pinNotifId}/read",
                "(new App\\Controllers\\NotificationController())->markRead(new Core\\Request(), new Core\\Response(), '{$pinNotifId}');",
                '.tmp_t06_dosen_notif_read_'
            );
            $markData = $markRes['body'];
            $this->assertTrue(
                $markRes['status'] === 200 && ($markData['status'] ?? '') === 'success',
                'markRead() untuk Dosen gagal: ' . $markRes['raw']
            );

            $stmtRead = $this->db->prepare('SELECT is_read FROM notifications WHERE id = :id');
            $stmtRead->execute(['id' => $pinNotifId]);
            $this->assertTrue((int) $stmtRead->fetchColumn() === 1, 'Notifikasi PIN Dosen tidak berubah menjadi is_read=1.');

            $stmtRead->execute(['id' => $docNotifId]);
            $this->assertTrue((int) $stmtRead->fetchColumn() === 0, 'Notifikasi lain tidak boleh ikut berubah saat tandai dibaca per item.');

            // Tandai semua dibaca
            $markAllRes = $this->invokeDosenNotificationEndpoint(
                'POST',
                '/api/notifications/read-all',
                '(new App\\Controllers\\NotificationController())->markAllRead(new Core\\Request(), new Core\\Response());',
                '.tmp_t06_dosen_notif_read_all_'
            );
            $markAllData = $markAllRes['body'];
            $this->assertTrue(
                $markAllRes['status'] === 200 && ($markAllData['unread_count'] ?? -1) === 0,
                'markAllRead() untuk Dosen gagal: ' . $markAllRes['raw']
            );
        } finally {
            if ($createdNotifIds !== []) {
                $in = implode(',', array_map('intval', $createdNotifIds));
                $this->db->exec("DELETE FROM notifications WHERE id IN ({$in})");
            }
            if ($preExistingUnreadIds !== []) {
                $restoreIn = implode(',', array_map('intval', $preExistingUnreadIds));
                $this->db->exec("UPDATE notifications SET is_read = 0 WHERE id IN ({$restoreIn})");
            }
            if ($createdDocId > 0) {
                $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $createdDocId]);
            }
        }
    }

    public function testSharedAppJsNotificationDropdownHandlesDosenItemReadAndTargetUrlNavigation(): void {
        $simScript = <<<'JS'
const fs = require('fs');
const vm = require('vm');

const calls = [];
const badge = { textContent: '', style: { display: 'none' } };
const container = { innerHTML: '' };
const locationObj = { href: 'http://localhost/dosen/dashboard' };

global.window = global;
global.window.location = locationObj;
global.document = {
    body: { classList: { add: () => {}, remove: () => {}, contains: () => false } },
    getElementById: (id) => {
        if (id === 'notifBadge') return badge;
        if (id === 'notifListContainer') return container;
        return null;
    },
    querySelector: (sel) => {
        if (sel === 'meta[name="base-url"]') return { getAttribute: () => '' };
        if (sel === 'meta[name="csrf-token"]') return { getAttribute: () => 'csrf-dosen' };
        return null;
    },
    querySelectorAll: () => [],
    addEventListener: () => {}
};
global.fetch = async (url, opts = {}) => {
    calls.push({ url, opts });
    if (String(url).endsWith('/api/notifications')) {
        return {
            ok: true,
            json: async () => ({
                unread_count: 2,
                notifications: [
                    { id: 101, document_id: 42, title: 'Dokumen Baru', message: 'Perlu TTD.', is_read: 0, created_at: '2026-12-07', target_url: '/dosen/perlu-tindakan/dokumen/42' },
                    { id: 102, document_id: null, title: 'PIN Direset', message: 'Atur ulang PIN Anda.', is_read: 0, created_at: '2026-12-07', target_url: '/dosen/pengaturan/keamanan-pin' }
                ]
            })
        };
    }
    return { ok: true, json: async () => ({ status: 'success', unread_count: 1 }) };
};

vm.runInThisContext(fs.readFileSync(process.argv[2], 'utf8'), { filename: 'app.js' });

(async () => {
    await window.fetchNotificationsList();
    if (!container.innerHTML.includes('/dosen/perlu-tindakan/dokumen/42')
        || !container.innerHTML.includes('/dosen/pengaturan/keamanan-pin')
        || !container.innerHTML.includes('Tandai dibaca')
        || !container.innerHTML.includes('Lihat Detail')) {
        throw new Error('Dropdown notifikasi gagal merender item Dosen dengan target_url dan tombol Tandai dibaca / Lihat Detail.');
    }

    await window.handleNotificationItemClick({ preventDefault: () => {} }, 102, '/dosen/pengaturan/keamanan-pin', false);
    const pinReadCall = calls.find(c => c.url === '/api/notifications/102/read');
    if (!pinReadCall || pinReadCall.opts.method !== 'POST') {
        throw new Error('handleNotificationItemClick tidak menandai item PIN sebagai dibaca sebelum navigasi.');
    }
    if (locationObj.href !== '/dosen/pengaturan/keamanan-pin') {
        throw new Error('handleNotificationItemClick tidak menavigasi ke target_url PIN: ' + locationObj.href);
    }
    console.log('DOSEN_NOTIF_APP_JS_OK');
})().catch(err => {
    console.error(err.message || err);
    process.exit(1);
});
JS;

        $tmpScript = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_dosen_notif_' . uniqid() . '.js';
        file_put_contents($tmpScript, $simScript);
        try {
            $cmd = 'node ' . escapeshellarg($tmpScript) . ' ' . escapeshellarg(BASE_PATH . '/public/js/app.js') . ' 2>&1';
            $out = [];
            $exit = 0;
            exec($cmd, $out, $exit);
            $joined = implode("\n", $out);
            $this->assertTrue($exit === 0 && str_contains($joined, 'DOSEN_NOTIF_APP_JS_OK'), 'Simulasi app.js Dosen gagal: ' . $joined);
        } finally {
            @unlink($tmpScript);
        }
    }
}
