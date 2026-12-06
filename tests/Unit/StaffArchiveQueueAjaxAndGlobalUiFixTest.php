<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Session;
use App\Models\Archive;
use Core\Database;
use DOMDocument;
use DOMXPath;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian Tiket 07:
 * Perbaikan Buku Besar Arsip, UI/AJAX Antrean Dokumen, & Komponen Global Staff TU.
 */
class StaffArchiveQueueAjaxAndGlobalUiFixTest {
    private PDO $db;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testQueueDetailClosesStickyDecisionBarBeforeModalsSoModalsAreOutsideStackingContext',
            'testQueueIndexRendersWithoutPhpWarningsAndExcludesUndefinedDocIdModals',
            'testGlobalModalContractIsUnifiedWithoutOverwritesAndSupportsEscapeForStaffBackdrop',
            'testQueueAjaxRenderingMatchesSsrBadgesIconsTabBadgesFooterBaseUrlAndNoFakeDefaults',
            'testArchiveGetDetailAndDrawerRejectNonArchiveStatusesAndKeepSignaturesJoinDeterministic',
            'testArchiveListingOrdersNumberedSignedBeforeUnnumberedWaitingAndCancelledWithNullsLast',
            'testArchiveDraftPreviewOpensInlineAndVerificationLinksUseSubmissionCodeWhenUnnumbered',
            'testTopbarDisplaysRealStaffAcademicUnitNipLabelAndHidesAccountSettingsForStaffTu',
            'testSidebarStaffHidesDocumentTypesForKeuanganCategoryConsistentWithController',
            'testTopbarNotificationsRouteMarkReadDocumentLinksBadgeCssAndAjaxBaseUrl',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function renderView(string $relativePath, array $vars = []): string {
        extract($vars, EXTR_SKIP);
        ob_start();
        include BASE_PATH . '/' . ltrim($relativePath, '/');
        return (string) ob_get_clean();
    }

    /**
     * Seam View DOM: Pada document-queue/detail.php, .staff-decision-bar-sticky harus ditutup
     * sebelum blok include keempat modal agar tidak menjebak modal di dalam stacking context sticky bar.
     */
    public function testQueueDetailClosesStickyDecisionBarBeforeModalsSoModalsAreOutsideStackingContext(): void {
        $html = $this->renderView('app/Views/staff/document-queue/detail.php', [
            'document' => [
                'id' => 9991,
                'title' => 'Surat Keterangan Uji Modal',
                'submission_code' => 'TEST-MODAL-01',
                'status' => 'checking_staff',
                'created_at' => '2026-12-06 08:00:00',
                'subject' => 'Uji Perihal',
                'notes' => 'Catatan uji',
                'file_path' => '',
                'applicant_academic_unit_id' => 2,
            ],
            'documentType' => ['id' => 1, 'name' => 'Surat Keterangan', 'review_scope' => 'prodi'],
            'submitter' => ['name' => 'Mahasiswa Uji', 'nim' => '123456', 'academic_unit_name' => 'Teknik Informatika', 'academic_unit_id' => 2, 'class_name' => '5C'],
            'academicUnit' => ['id' => 2, 'name' => 'Teknik Informatika', 'type' => 'prodi'],
            'steps' => [
                ['id' => 1, 'step_order' => 1, 'role_type' => 'verifikator', 'role_label' => 'Kaprodi', 'action_type' => 'verify', 'status' => 'pending', 'verifier_name' => 'Bambang'],
                ['id' => 2, 'step_order' => 2, 'role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign', 'status' => 'pending', 'verifier_name' => 'Hata'],
            ],
            'defaultSteps' => [],
            'lecturersList' => [],
            'positionsList' => [],
            'versions' => [],
            'backTab' => 'needs-review',
            'pdfUrl' => base_url('/documents/preview/9991'),
            'isRevisionFromApprover' => false,
        ]);

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><body>' . $html . '</body>');
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $stickyNodes = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' staff-decision-bar-sticky ')]");
        $this->assertTrue($stickyNodes !== false && $stickyNodes->length === 1, 'Sticky decision bar tidak ditemukan pada detail.php.');

        $modalIds = ['modal-forward-doc', 'modal-reject-doc', 'modal-change-route', 'modal-upload-revision'];
        foreach ($modalIds as $modalId) {
            $modalNodes = $xpath->query("//*[@id='{$modalId}']");
            $this->assertTrue($modalNodes !== false && $modalNodes->length === 1, "Modal #{$modalId} harus terender pada detail.php.");

            $insideSticky = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' staff-decision-bar-sticky ')]//*[@id='{$modalId}']");
            $this->assertTrue(
                $insideSticky !== false && $insideSticky->length === 0,
                "Modal #{$modalId} masih terjebak di dalam .staff-decision-bar-sticky karena tag penutup hilang."
            );
        }
    }

    /**
     * Seam View Render: document-queue/index.php harus terender tanpa satu pun PHP warning/notice
     * dan tidak lagi meng-include 3 modal detail yang membutuhkan $docId.
     */
    public function testQueueIndexRendersWithoutPhpWarningsAndExcludesUndefinedDocIdModals(): void {
        $warnings = [];
        set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline) use (&$warnings): bool {
            $warnings[] = "{$errstr} ({$errfile}:{$errline})";
            return true;
        });

        try {
            $html = $this->renderView('app/Views/staff/document-queue/index.php', [
                'academicUnit' => ['id' => 2, 'name' => 'Teknik Informatika', 'type' => 'prodi'],
                'unitType' => 'prodi',
                'tab' => 'needs_review',
                'search' => '',
                'typeId' => null,
                'documentTypes' => [],
                'documents' => [],
                'counts' => [
                    'needs_review' => 0,
                    'in_progress' => 0,
                    'waiting_signature' => 0,
                    'completed' => 0,
                    'completed_today' => 0,
                    'rejected' => 0,
                ],
            ]);
        } finally {
            restore_error_handler();
        }

        $this->assertTrue(
            $warnings === [],
            'document-queue/index.php memicu PHP warning/notice: ' . implode('; ', $warnings)
        );
        $this->assertTrue(
            !str_contains($html, 'id="modal-forward-doc"')
            && !str_contains($html, 'id="modal-reject-doc"')
            && !str_contains($html, 'id="modal-change-route"'),
            'document-queue/index.php tidak boleh meng-include 3 modal detail yang bergantung pada $docId.'
        );
    }

    /**
     * Seam JS Contract: app.js, modal.js, staff-queue.js, dan detail.php harus memakai satu kontrak modal
     * (tidak saling menimpa dengan display/active terpisah, Escape menutup .staff-modal-backdrop, dan body.modal-open sinkron).
     */
    public function testGlobalModalContractIsUnifiedWithoutOverwritesAndSupportsEscapeForStaffBackdrop(): void {
        $appJs = (string) file_get_contents(BASE_PATH . '/public/js/app.js');
        $modalJs = (string) file_get_contents(BASE_PATH . '/public/js/modal.js');
        $queueJs = (string) file_get_contents(BASE_PATH . '/public/js/staff-queue.js');

        // 1. modal.js wajib menangani Escape untuk .staff-modal-backdrop.active dan .modal-overlay.active
        $this->assertTrue(
            str_contains($modalJs, '.staff-modal-backdrop.active') && str_contains($modalJs, "e.key === 'Escape'"),
            'modal.js wajib menutup .staff-modal-backdrop.active saat tombol Escape ditekan.'
        );

        // 2. app.js tidak boleh menimpa window.openModal/closeModal dengan implementasi class-only di DOMContentLoaded
        $this->assertTrue(
            !preg_match('/window\.openModal\s*=\s*function\s*\(modalId\)\s*\{\s*const modal = document\.getElementById\(modalId\);\s*if \(modal\) \{\s*modal\.classList\.add\(\'active\'\);\s*\}\s*\}/', $appJs),
            'app.js tidak boleh menimpa window.openModal dengan implementasi class-only yang melupakan style.display dan body.modal-open.'
        );
        $this->assertTrue(
            !preg_match('/window\.closeModal\s*=\s*function\s*\(modalId\)\s*\{\s*const modal = document\.getElementById\(modalId\);\s*if \(modal\) \{\s*modal\.classList\.remove\(\'active\'\);\s*\}\s*\}/', $appJs),
            'app.js tidak boleh menimpa window.closeModal dengan implementasi class-only.'
        );

        // 3. staff-queue.js tidak boleh menimpa window.closeModal dengan versi display-only
        $this->assertTrue(
            !preg_match('/window\.closeModal\s*=\s*function\s*\(modalId\)\s*\{\s*const modal = document\.getElementById\(modalId\);\s*if \(modal\) modal\.style\.display = \'none\';\s*\}/', $queueJs),
            'staff-queue.js tidak boleh menimpa window.closeModal dengan implementasi display-only yang melupakan .active dan body.modal-open.'
        );

        // 4. Jalankan simulasi DOM nyata via Node.js untuk memastikan modal dapat dibuka -> ditutup lewat Escape/backdrop -> dibuka kembali & body.modal-open sinkron
        $simScript = <<<'JS'
const listeners = { DOMContentLoaded: [], click: [], keydown: [] };
function makeClassList(initial = []) {
    const set = new Set(initial);
    return {
        add: (...c) => c.forEach(x => set.add(x)),
        remove: (...c) => c.forEach(x => set.delete(x)),
        contains: (x) => set.has(x),
        toggle: (x, force) => {
            if (force === undefined) { if (set.has(x)) { set.delete(x); return false; } set.add(x); return true; }
            if (force) { set.add(x); return true; } set.delete(x); return false;
        }
    };
}
function makeModal(id, cls) {
    return {
        id,
        style: { display: '' },
        classList: makeClassList([cls]),
        hasAttribute: () => false,
        querySelector: () => null,
        dispatchEvent: () => true,
        addEventListener: () => {}
    };
}
const staffModal = makeModal('modal-forward-doc', 'staff-modal-backdrop');
const genericModal = makeModal('generic-modal', 'modal-overlay');
const modals = { 'modal-forward-doc': staffModal, 'generic-modal': genericModal };

global.CustomEvent = class CustomEvent { constructor(name) { this.type = name; } };
global.window = global;
global.document = {
    body: { classList: makeClassList([]) },
    getElementById: (id) => modals[id] || null,
    querySelector: (sel) => {
        if (sel.includes('.modal-overlay.active') && genericModal.classList.contains('active')) return genericModal;
        if (sel.includes('.staff-modal-backdrop.active') && staffModal.classList.contains('active')) return staffModal;
        return null;
    },
    querySelectorAll: (sel) => {
        const res = [];
        if (sel.includes('.modal-overlay.active') && genericModal.classList.contains('active')) res.push(genericModal);
        if (sel.includes('.staff-modal-backdrop.active') && staffModal.classList.contains('active')) res.push(staffModal);
        return res;
    },
    addEventListener: (ev, fn) => { if (listeners[ev]) listeners[ev].push(fn); }
};
global.setTimeout = () => 0;

const fs = require('fs');
const vm = require('vm');
vm.runInThisContext(fs.readFileSync(process.argv[2], 'utf8'), { filename: 'app.js' });
vm.runInThisContext(fs.readFileSync(process.argv[3], 'utf8'), { filename: 'modal.js' });

// Trigger DOMContentLoaded like browser does AFTER both scripts load
listeners.DOMContentLoaded.forEach(fn => fn());

// 1. Open staff modal
window.openModal('modal-forward-doc');
if (staffModal.style.display !== 'flex' || !staffModal.classList.contains('active') || !document.body.classList.contains('modal-open')) {
    throw new Error('Gagal membuka modal pertama kali: ' + JSON.stringify({ display: staffModal.style.display, active: staffModal.classList.contains('active'), bodyOpen: document.body.classList.contains('modal-open') }));
}

// 2. Close via Escape
listeners.keydown.forEach(fn => fn({ key: 'Escape' }));
if (staffModal.style.display !== 'none' || staffModal.classList.contains('active') || document.body.classList.contains('modal-open')) {
    throw new Error('Escape gagal menutup .staff-modal-backdrop atau membersihkan body.modal-open.');
}

// 3. Re-open after Escape
window.openModal('modal-forward-doc');
if (staffModal.style.display !== 'flex' || !staffModal.classList.contains('active') || !document.body.classList.contains('modal-open')) {
    throw new Error('Modal gagal dibuka kembali setelah ditutup via Escape.');
}

// 4. Close via backdrop click
listeners.click.forEach(fn => fn({ target: staffModal }));
if (staffModal.style.display !== 'none' || staffModal.classList.contains('active') || document.body.classList.contains('modal-open')) {
    throw new Error('Klik backdrop gagal menutup modal atau membersihkan body.modal-open.');
}

// 5. Re-open after backdrop click
window.openModal('modal-forward-doc');
if (staffModal.style.display !== 'flex' || !staffModal.classList.contains('active') || !document.body.classList.contains('modal-open')) {
    throw new Error('Modal gagal dibuka kembali setelah ditutup via backdrop click.');
}

console.log('MODAL_CONTRACT_OK');
JS;
        $tmpScript = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_modal_contract_' . uniqid() . '.js';
        file_put_contents($tmpScript, $simScript);
        try {
            $cmd = 'node ' . escapeshellarg($tmpScript)
                . ' ' . escapeshellarg(BASE_PATH . '/public/js/app.js')
                . ' ' . escapeshellarg(BASE_PATH . '/public/js/modal.js')
                . ' 2>&1';
            $out = [];
            $code = 0;
            exec($cmd, $out, $code);
            $joined = trim(implode("\n", $out));
            $this->assertTrue($code === 0 && str_contains($joined, 'MODAL_CONTRACT_OK'), 'Simulasi kontrak modal JS gagal: ' . $joined);
        } finally {
            @unlink($tmpScript);
        }
    }

    /**
     * Seam View/JS: Render AJAX staff-queue.js harus selaras dengan SSR data-table.php:
     * 3 badge ADR-0011 tab Ditolak, tanpa nilai palsu "Teknik Informatika"/"Semester 5"/"5C",
     * tombol aksi ikon 40x40, update .staff-tab-badge, menjaga .staff-table-footer pasca pencarian kosong,
     * serta memakai base_url (meta[name="base-url"]).
     */
    public function testQueueAjaxRenderingMatchesSsrBadgesIconsTabBadgesFooterBaseUrlAndNoFakeDefaults(): void {
        $staffLayout = (string) file_get_contents(BASE_PATH . '/app/Views/layouts/staff.php');
        $this->assertTrue(
            str_contains($staffLayout, 'name="base-url"'),
            'layouts/staff.php wajib menyertakan <meta name="base-url"> agar JS memakai base_url.'
        );

        $dataTablePhp = (string) file_get_contents(BASE_PATH . '/app/Views/components/data-table.php');
        $queueJs = (string) file_get_contents(BASE_PATH . '/public/js/staff-queue.js');

        foreach (['Teknik Informatika', "'5C'", '"5C"'] as $fakeVal) {
            $this->assertTrue(
                !str_contains($queueJs, $fakeVal),
                "staff-queue.js masih mengandung nilai fallback palsu {$fakeVal}."
            );
            $this->assertTrue(
                !str_contains($dataTablePhp, $fakeVal),
                "data-table.php masih mengandung nilai fallback palsu {$fakeVal}."
            );
        }
        $this->assertTrue(
            !str_contains($queueJs, 'student_semester || 5') && !str_contains($queueJs, 'Semester ${studentSemester}'),
            'staff-queue.js masih merender nilai palsu Semester 5.'
        );
        $this->assertTrue(
            !str_contains($queueJs, 'fetch(`/api/staff/queue') && !str_contains($queueJs, 'href="/staff/queue/detail/'),
            'staff-queue.js masih menggunakan path hardcoded alih-alih base_url.'
        );

        // Simulasi eksekusi AJAX nyata pada staff-queue.js untuk tab rejected + pencarian kosong -> non-kosong
        $simScript = <<<'JS'
const fs = require('fs');
const vm = require('vm');

const listeners = {};
const elementsById = {};
const tabBadges = [
    { dataset: { tab: 'needs_review' }, textContent: '0' },
    { dataset: { tab: 'in_progress' }, textContent: '0' },
    { dataset: { tab: 'completed' }, textContent: '0' },
    { dataset: { tab: 'rejected' }, textContent: '0' }
];
const tabItems = tabBadges.map((badge, idx) => ({
    dataset: { tab: badge.dataset.tab },
    getAttribute: (attr) => attr === 'data-tab' ? badge.dataset.tab : `/signet/staff/queue/${badge.dataset.tab.replace('_', '-')}`,
    querySelector: (sel) => sel === '.staff-tab-badge' ? badge : null
}));
const statValues = [{ textContent: '0' }, { textContent: '0' }, { textContent: '0' }, { textContent: '0' }];
const statCards = statValues.map(v => ({ querySelector: () => v }));

let tableHtml = '';
let theadHtml = '';
let tbodyHtml = '';
let hasFooter = false;
let paginationInfo = null;

const theadEl = { set innerHTML(v) { theadHtml = v; }, get innerHTML() { return theadHtml; } };
const tbodyEl = { set innerHTML(v) { tbodyHtml = v; }, get innerHTML() { return tbodyHtml; } };
const tableEl = { querySelector: (sel) => sel === 'thead' ? theadEl : null };

const tableContainer = {
    style: { opacity: '1' },
    set innerHTML(v) {
        tableHtml = v;
        if (v.includes('id="staffQueueTable"')) {
            elementsById['staffQueueTable'] = tableEl;
            elementsById['queueTableBody'] = tbodyEl;
            hasFooter = v.includes('staff-table-footer');
            if (v.includes('id="tablePaginationInfo"')) {
                paginationInfo = { textContent: '' };
                elementsById['tablePaginationInfo'] = paginationInfo;
            } else {
                paginationInfo = null;
                delete elementsById['tablePaginationInfo'];
            }
        } else {
            delete elementsById['staffQueueTable'];
            delete elementsById['queueTableBody'];
            delete elementsById['tablePaginationInfo'];
            hasFooter = false;
            paginationInfo = null;
        }
    },
    get innerHTML() { return tableHtml; }
};

elementsById['queueTableContainer'] = tableContainer;
elementsById['queueTableSkeleton'] = { style: { display: 'none' } };
elementsById['queueSearchInput'] = { value: '', addEventListener: (ev, fn) => { listeners['search_' + ev] = fn; } };
elementsById['btnClearSearch'] = { style: { display: 'none' }, addEventListener: (ev, fn) => { listeners['clear_' + ev] = fn; } };
elementsById['queueTypeSelect'] = { value: '', addEventListener: (ev, fn) => { listeners['type_' + ev] = fn; } };

const fetchedUrls = [];
let nextResponse = null;

global.window = global;
global.window.location = { search: '', pathname: '/signet/staff/queue/rejected', href: '' };
global.URLSearchParams = URLSearchParams;
global.fetch = async (url) => {
    fetchedUrls.push(url);
    return { ok: true, json: async () => nextResponse };
};
global.document = {
    getElementById: (id) => elementsById[id] || null,
    querySelector: (sel) => {
        if (sel === 'meta[name="base-url"]') return { getAttribute: () => '/signet' };
        return null;
    },
    querySelectorAll: (sel) => {
        if (sel === '.staff-stat-card') return statCards;
        if (sel === '.staff-tab-item') return tabItems;
        if (sel === '.staff-tab-badge') return tabBadges;
        return [];
    },
    addEventListener: (ev, fn) => { (listeners[ev] = listeners[ev] || []).push(fn); }
};

vm.runInThisContext(fs.readFileSync(process.argv[2], 'utf8'), { filename: 'staff-queue.js' });
(listeners.DOMContentLoaded || []).forEach(fn => fn());

(async () => {
    // Step 1: Empty search result clears table container
    nextResponse = {
        success: true,
        data: [],
        total: 0,
        counts: { needs_review: 2, in_progress: 3, waiting_signature: 1, completed: 5, completed_today: 1, rejected: 4 }
    };
    listeners.type_change();
    await new Promise(r => setTimeout(r, 20));

    if (!fetchedUrls[0] || !fetchedUrls[0].startsWith('/signet/api/staff/queue?')) {
        throw new Error('fetchQueueData tidak menggunakan base-url /signet: ' + fetchedUrls[0]);
    }
    if (tabBadges[0].textContent !== '2' || tabBadges[1].textContent !== '3' || tabBadges[2].textContent !== '5' || tabBadges[3].textContent !== '4') {
        throw new Error('updateMetricCounts gagal memperbarui .staff-tab-badge: ' + JSON.stringify(tabBadges.map(b => b.textContent)));
    }

    // Step 2: Non-empty result after empty search must restore .staff-table-footer & render ADR-0011 badges + 40x40 icon actions + no fake defaults
    nextResponse = {
        success: true,
        total: 3,
        counts: { needs_review: 2, in_progress: 3, waiting_signature: 1, completed: 5, completed_today: 1, rejected: 3 },
        data: [
            { id: 101, title: 'Dok A', submission_code: 'SUB-101', status: 'revision_needed', has_rejected_step: true, student_name: 'Ani', student_nim: '111', student_prodi: null, student_class: null, student_semester: null, rejection_reason: 'Perbaiki kop' },
            { id: 102, title: 'Dok B', submission_code: 'SUB-102', status: 'revision_needed', has_rejected_step: false, student_name: 'Budi', student_nim: '222', student_prodi: 'Teknik Elektro', student_class: '3A', student_semester: 3, rejection_reason: 'Lampiran kurang' },
            { id: 103, title: 'Dok C', submission_code: 'SUB-103', status: 'rejected', has_rejected_step: false, student_name: 'Citra', student_nim: '333', student_prodi: 'Teknik Mesin', student_class: '1B', student_semester: 1, rejection_reason: 'Tidak memenuhi syarat' }
        ]
    };
    listeners.type_change();
    await new Promise(r => setTimeout(r, 20));

    if (!hasFooter || !paginationInfo || paginationInfo.textContent !== 'Menampilkan 3 dari 3 dokumen') {
        throw new Error('.staff-table-footer / #tablePaginationInfo hilang atau tidak terupdate setelah pencarian kosong.');
    }
    for (const label of ['Revisi dari Pejabat', 'Menunggu Revisi Mahasiswa', 'Ditolak Permanen']) {
        if (!tbodyHtml.includes(label)) {
            throw new Error('Badge ADR-0011 tidak ditemukan di render AJAX tab Ditolak: ' + label);
        }
    }
    if (tbodyHtml.includes('Teknik Informatika') || tbodyHtml.includes('Semester 5') || tbodyHtml.includes('5C')) {
        throw new Error('Render AJAX masih memunculkan nilai palsu Teknik Informatika/Semester 5/5C.');
    }
    if (!tbodyHtml.includes('class="staff-icon-action"') || !tbodyHtml.includes('href="/signet/staff/queue/detail/101"')) {
        throw new Error('Render AJAX tidak mempertahankan tombol aksi ikon 40x40 (.staff-icon-action) dengan base_url.');
    }
    console.log('QUEUE_AJAX_OK');
})().catch(err => {
    console.error(err.message || err);
    process.exit(1);
});
JS;
        $tmpScript = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_queue_ajax_' . uniqid() . '.js';
        file_put_contents($tmpScript, $simScript);
        try {
            $cmd = 'node ' . escapeshellarg($tmpScript)
                . ' ' . escapeshellarg(BASE_PATH . '/public/js/staff-queue.js')
                . ' 2>&1';
            $out = [];
            $code = 0;
            exec($cmd, $out, $code);
            $joined = trim(implode("\n", $out));
            $this->assertTrue($code === 0 && str_contains($joined, 'QUEUE_AJAX_OK'), 'Simulasi render AJAX staff-queue.js gagal: ' . $joined);
        } finally {
            @unlink($tmpScript);
        }
    }

    private function insertTempDocument(array $overrides = []): int {
        $defaults = [
            'submission_code' => 'T07-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)),
            'document_type_id' => 1,
            'created_by' => 1,
            'applicant_type' => 'mahasiswa',
            'applicant_user_id' => 1,
            'applicant_academic_unit_id' => 2,
            'title' => 'Dokumen Uji Tiket 07',
            'subject' => 'Perihal Uji Tiket 07',
            'route_type' => 'pejabat',
            'status' => 'checking_staff',
            'file_path' => 'storage/uploads/documents/test_t07.pdf',
            'created_at' => '2026-12-06 10:00:00',
            'updated_at' => '2026-12-06 10:00:00',
        ];
        $row = array_merge($defaults, $overrides);
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, document_type_id, created_by, applicant_type, applicant_user_id,
                applicant_academic_unit_id, title, subject, route_type, status, file_path, created_at, updated_at
            ) VALUES (
                :submission_code, :document_type_id, :created_by, :applicant_type, :applicant_user_id,
                :applicant_academic_unit_id, :title, :subject, :route_type, :status, :file_path, :created_at, :updated_at
            ) RETURNING id
        ");
        $stmt->execute($row);
        return (int) $stmt->fetchColumn();
    }

    private function cleanupTempDocuments(array $docIds): void {
        $docIds = array_values(array_filter(array_map('intval', $docIds), static fn(int $id): bool => $id > 0));
        if ($docIds === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($docIds), '?'));
        $this->db->prepare("DELETE FROM letter_numbers WHERE document_id IN ({$placeholders})")->execute($docIds);
        $this->db->prepare("DELETE FROM signatures WHERE document_id IN ({$placeholders})")->execute($docIds);
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            $this->db->prepare("DELETE FROM audit_logs WHERE document_id IN ({$placeholders})")->execute($docIds);
            $this->db->prepare("DELETE FROM documents WHERE id IN ({$placeholders})")->execute($docIds);
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }
    }

    /**
     * Seam Model & Controller (PostgreSQL nyata):
     * Archive::getDetail() dan ArchiveController::drawer() wajib menolak dokumen non-arsip
     * (draft, checking_staff, in_verification, revision_needed) dengan null / 404,
     * dan query fallback memiliki join signatures yang deterministik.
     */
    public function testArchiveGetDetailAndDrawerRejectNonArchiveStatusesAndKeepSignaturesJoinDeterministic(): void {
        $archiveModel = new Archive();
        $unitScope = ['unit_type' => 'jurusan', 'unit_id' => 1, 'jurusan_id' => 1];
        $createdIds = [];

        try {
            $nonArchiveStatuses = ['draft', 'checking_staff', 'in_verification', 'revision_needed'];
            $checkingId = 0;
            foreach ($nonArchiveStatuses as $st) {
                $docId = $this->insertTempDocument(['status' => $st]);
                $createdIds[] = $docId;
                if ($st === 'checking_staff') {
                    $checkingId = $docId;
                }

                $detail = $archiveModel->getDetail($docId, $unitScope);
                $this->assertTrue(
                    $detail === null,
                    "Archive::getDetail() membocorkan dokumen non-arsip berstatus '{$st}' (doc #{$docId}) alih-alih mengembalikan null."
                );
            }

            // Verifikasi ArchiveController::drawer() mengembalikan HTTP 404 untuk dokumen non-arsip
            $phpBody = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/staff/archive/{$checkingId}/drawer';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SESSION['user_id'] = 911;
\$_SESSION['role'] = 'staff_tu';
\$_SESSION['user'] = ['id' => 911, 'role' => 'staff_tu', 'academic_unit_id' => 1, 'academic_unit_type' => 'jurusan'];
ob_start();
register_shutdown_function(function () {
    \$body = (string) ob_get_clean();
    echo json_encode(['status' => http_response_code(), 'body' => \$body]);
});
\$ctrl = new App\\Controllers\\Staff\\ArchiveController();
\$ctrl->drawer(new Core\\Request(), new Core\\Response(), '{$checkingId}');
PHP;
            $proc = IsolatedPhpRunner::run($phpBody, '.tmp_t07_drawer_');
            $envelope = json_decode(trim($proc['stdout']), true);
            $decoded = is_array($envelope) ? json_decode((string) ($envelope['body'] ?? ''), true) : null;
            $this->assertTrue(
                is_array($envelope)
                && (int) ($envelope['status'] ?? 0) === 404
                && is_array($decoded)
                && ($decoded['success'] ?? true) === false,
                'ArchiveController::drawer() harus mengembalikan HTTP 404 JSON untuk dokumen non-arsip, didapat: ' . $proc['stdout'] . ' ' . $proc['stderr']
            );

            // Verifikasi kode fallback Archive::getDetail() membatasi status arsip & join signatures deterministik
            $archivePhp = (string) file_get_contents(BASE_PATH . '/app/Models/Archive.php');
            $this->assertTrue(
                !str_contains($archivePhp, "LEFT JOIN signatures sig ON sig.document_id = d.id AND sig.signature_type = 'digital'"),
                'Fallback Archive::getDetail() masih memakai LEFT JOIN signatures sig non-deterministik tanpa agregasi/DISTINCT ON.'
            );
        } finally {
            $this->cleanupTempDocuments($createdIds);
        }
    }

    /**
     * Seam Model (PostgreSQL nyata):
     * Archive::getArchives() harus menggunakan NULLS LAST pada ORDER BY ... DESC
     * agar surat Selesai bernomor resmi tampil di atas surat Menunggu TTD / Dibatalkan.
     */
    public function testArchiveListingOrdersNumberedSignedBeforeUnnumberedWaitingAndCancelledWithNullsLast(): void {
        $archiveModel = new Archive();
        $unitScope = ['unit_type' => 'jurusan', 'unit_id' => 1, 'jurusan_id' => 1];
        $createdIds = [];

        try {
            $signedId = $this->insertTempDocument([
                'status' => 'signed',
                'title' => 'T07 Surat Selesai Bernomor',
                'created_at' => '2099-01-10 09:00:00',
                'updated_at' => '2099-01-10 10:00:00',
            ]);
            $createdIds[] = $signedId;

            $stmtLn = $this->db->prepare("
                INSERT INTO letter_numbers (document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at)
                VALUES (:doc_id, 1, :ln, 1, 2099, 4, '2099-01-10 10:00:00')
            ");
            $stmtLn->execute([
                'doc_id' => $signedId,
                'ln' => '001/T07-JTIK/2099',
            ]);

            $waitingId = $this->insertTempDocument([
                'status' => 'waiting_signature',
                'title' => 'T07 Surat Menunggu TTD',
                'created_at' => '2099-02-10 09:00:00',
                'updated_at' => '2099-02-10 09:00:00',
            ]);
            $createdIds[] = $waitingId;

            $rejectedId = $this->insertTempDocument([
                'status' => 'rejected',
                'title' => 'T07 Surat Dibatalkan',
                'created_at' => '2099-03-10 09:00:00',
                'updated_at' => '2099-03-10 09:00:00',
            ]);
            $createdIds[] = $rejectedId;

            $rows = $archiveModel->getArchives('semua', null, '2099', 'semua', 'semua', null, 0, $unitScope);
            $this->assertTrue(count($rows) >= 3, 'Harus mengembalikan minimal 3 dokumen arsip tahun 2099.');
            $this->assertTrue(
                (int) $rows[0]['id'] === $signedId,
                "Surat Selesai bernomor resmi (#{$signedId}) seharusnya tampil pertama sebelum surat tanpa nomor, didapat #{$rows[0]['id']} ({$rows[0]['status']})."
            );

            // Pastikan submission_code & preview_url juga tersedia pada baris hasil formatArchiveRow
            $waitingRow = null;
            foreach ($rows as $r) {
                if ((int) $r['id'] === $waitingId) {
                    $waitingRow = $r;
                    break;
                }
            }
            $this->assertTrue($waitingRow !== null, 'Baris waiting_signature tidak ditemukan.');
            $this->assertTrue(
                !empty($waitingRow['submission_code']) && str_starts_with((string) $waitingRow['submission_code'], 'T07-'),
                'Archive::formatArchiveRow() harus menyertakan submission_code untuk tautan verifikasi dokumen tanpa nomor resmi.'
            );
            $this->assertTrue(
                !empty($waitingRow['preview_url']) && (str_contains((string) $waitingRow['preview_url'], '/documents/preview/') || str_contains((string) $waitingRow['preview_url'], 'inline=1')),
                'Archive::formatArchiveRow() harus menyediakan preview_url inline untuk Pratinjau Draf.'
            );
        } finally {
            $this->cleanupTempDocuments($createdIds);
        }
    }

    /**
     * Seam View & JS:
     * Pada archive/index.php, tombol Pratinjau Draf untuk dokumen menunggu_ttd harus membuka PDF secara inline,
     * dan tautan Verifikasi pada tabel serta drawer untuk dokumen tanpa Nomor Surat Resmi harus memakai submission_code.
     */
    public function testArchiveDraftPreviewOpensInlineAndVerificationLinksUseSubmissionCodeWhenUnnumbered(): void {
        $baseRow = [
            'year' => '2026',
            'category' => 'Akademik',
            'subject' => 'Perihal',
            'creator_name' => 'Pemohon Uji',
            'creator_role' => 'Mahasiswa - TI',
            'creator_nim' => '2307412001',
            'class_smt' => '5C',
            'prodi' => 'Teknik Informatika',
            'checked_by' => 'Staff TU',
            'signers' => ['Kajur'],
            'published_at' => null,
            'cancel_reason' => null,
            'cancelled_by' => null,
            'cancelled_at' => null,
            'number_taken_info' => '-',
            'file_name' => 'uji.pdf',
            'file_size' => '100 KB',
            'file_path' => 'storage/uploads/documents/uji.pdf',
            'has_action_btn' => false,
        ];

        $html = $this->renderView('app/Views/staff/archive/index.php', [
            'archives' => [
                array_merge($baseRow, [
                    'id' => 701,
                    'letter_number' => '001/JTIK/2026',
                    'submission_code' => 'SUB-DONE-701',
                    'title' => 'Surat Selesai',
                    'status' => 'selesai',
                    'status_label' => 'Selesai',
                    'download_url' => base_url('/documents/download/701'),
                    'preview_url' => base_url('/documents/preview/701'),
                ]),
                array_merge($baseRow, [
                    'id' => 702,
                    'letter_number' => '-',
                    'submission_code' => 'SUB-WAIT-702',
                    'title' => 'Surat Menunggu TTD',
                    'status' => 'menunggu_ttd',
                    'status_label' => 'Menunggu TTD',
                    'download_url' => base_url('/documents/download/702'),
                    'preview_url' => base_url('/documents/preview/702'),
                ]),
                array_merge($baseRow, [
                    'id' => 703,
                    'letter_number' => '-',
                    'submission_code' => 'SUB-CANC-703',
                    'title' => 'Surat Dibatalkan',
                    'status' => 'dibatalkan',
                    'status_label' => 'Dibatalkan',
                    'download_url' => base_url('/documents/download/703'),
                    'preview_url' => base_url('/documents/preview/703'),
                ]),
            ],
            'counts' => [
                'total_surat' => 3, 'bulan_ini' => 3, 'menunggu_ttd' => 1, 'dibatalkan' => 1,
                'tab_semua' => 3, 'tab_selesai' => 1, 'tab_menunggu_ttd' => 1, 'tab_dibatalkan' => 1,
            ],
            'tab' => 'semua',
            'search' => '',
            'year' => '2026',
            'docType' => 'semua',
            'prodi' => 'semua',
        ]);

        // 1. Tautan verifikasi pada tabel tidak pernah ?code=- dan memakai submission_code untuk menunggu_ttd & dibatalkan
        $this->assertTrue(!str_contains($html, '?code=-'), 'Tabel arsip tidak boleh membuat tautan verifikasi ?code=-.');
        $this->assertTrue(str_contains($html, '?code=001%2FJTIK%2F2026'), 'Tautan verifikasi surat selesai harus memakai letter_number.');
        $this->assertTrue(str_contains($html, '?code=SUB-WAIT-702'), 'Tautan verifikasi surat menunggu_ttd harus memakai submission_code.');
        $this->assertTrue(str_contains($html, '?code=SUB-CANC-703'), 'Tautan verifikasi surat dibatalkan harus memakai submission_code.');

        // 2. Ekstrak blok <script> dari archive/index.php dan jalankan populateDrawer di Node.js
        preg_match('/<script>(.*)<\/script>/s', $html, $matches);
        $this->assertTrue(!empty($matches[1]), 'Blok script pada archive/index.php tidak ditemukan.');

        $drawerScript = $matches[1];
        $simScript = <<<'JS'
const fs = require('fs');
const vm = require('vm');
const els = {};
function makeEl(id) {
    const attrs = {};
    return {
        id,
        textContent: '',
        innerHTML: '',
        href: '',
        style: {},
        setAttribute: (k, v) => { attrs[k] = String(v); },
        getAttribute: (k) => attrs[k] ?? null,
        removeAttribute: (k) => { delete attrs[k]; },
        appendChild: () => {},
        addEventListener: () => {}
    };
}
['dLetterNumber','dStatusBadge','dCancelBox','dDownloadBtn','dDownloadLabel','dCancelReason','dCancelBy','dHeaderSub','dSubject','dCreator','dProdi','dClass','dCheckedBy','dNumberTaken','dFile','dVerifyBtn','dTimeline'].forEach(id => { els[id] = makeEl(id); });

global.window = global;
global.document = {
    getElementById: (id) => els[id] || null,
    createElement: () => makeEl('dyn'),
    addEventListener: () => {}
};

vm.runInThisContext(fs.readFileSync(process.argv[2], 'utf8'), { filename: 'archive-drawer.js' });

// Test 1: menunggu_ttd -> Pratinjau Draf harus inline (/documents/preview/702 atau ?inline=1) dan dVerifyBtn memakai submission_code
populateDrawer({
    id: 702,
    status: 'menunggu_ttd',
    letter_number: '-',
    submission_code: 'SUB-WAIT-702',
    title: 'Surat Menunggu TTD',
    creator_name: 'Pemohon',
    download_url: '/documents/download/702',
    preview_url: '/documents/preview/702',
    timeline: []
});
if (els.dDownloadLabel.textContent !== 'Pratinjau Draf') {
    throw new Error('Label tombol menunggu_ttd harus Pratinjau Draf, didapat: ' + els.dDownloadLabel.textContent);
}
if (!els.dDownloadBtn.href.includes('/documents/preview/702') && !els.dDownloadBtn.href.includes('inline=1')) {
    throw new Error('Pratinjau Draf tidak mengarah ke pratinjau inline (/documents/preview/702 atau ?inline=1), didapat: ' + els.dDownloadBtn.href);
}
if (!els.dVerifyBtn.href.includes('code=SUB-WAIT-702') || els.dVerifyBtn.href.endsWith('code=') || els.dVerifyBtn.href.includes('code=-')) {
    throw new Error('dVerifyBtn untuk menunggu_ttd harus memakai submission_code, didapat: ' + els.dVerifyBtn.href);
}

// Test 2: dibatalkan tanpa nomor surat -> dVerifyBtn memakai submission_code
populateDrawer({
    id: 703,
    status: 'dibatalkan',
    letter_number: '-',
    submission_code: 'SUB-CANC-703',
    title: 'Surat Dibatalkan',
    creator_name: 'Pemohon',
    download_url: '/documents/download/703',
    preview_url: '/documents/preview/703',
    timeline: []
});
if (!els.dVerifyBtn.href.includes('code=SUB-CANC-703')) {
    throw new Error('dVerifyBtn untuk dibatalkan harus memakai submission_code, didapat: ' + els.dVerifyBtn.href);
}

// Test 3: selesai bernomor resmi -> download_url dan letter_number
populateDrawer({
    id: 701,
    status: 'selesai',
    letter_number: '001/JTIK/2026',
    submission_code: 'SUB-DONE-701',
    title: 'Surat Selesai',
    creator_name: 'Pemohon',
    download_url: '/documents/download/701',
    preview_url: '/documents/preview/701',
    timeline: []
});
if (!els.dDownloadBtn.href.includes('/documents/download/701')) {
    throw new Error('Unduh Dokumen Sah harus mengarah ke download_url, didapat: ' + els.dDownloadBtn.href);
}
if (!els.dVerifyBtn.href.includes('code=001%2FJTIK%2F2026')) {
    throw new Error('dVerifyBtn untuk selesai harus memakai letter_number, didapat: ' + els.dVerifyBtn.href);
}
console.log('ARCHIVE_DRAWER_OK');
JS;
        $tmpDrawer = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_drawer_src_' . uniqid() . '.js';
        $tmpSim = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_drawer_sim_' . uniqid() . '.js';
        file_put_contents($tmpDrawer, $drawerScript);
        file_put_contents($tmpSim, $simScript);
        try {
            $cmd = 'node ' . escapeshellarg($tmpSim) . ' ' . escapeshellarg($tmpDrawer) . ' 2>&1';
            $out = [];
            $code = 0;
            exec($cmd, $out, $code);
            $joined = trim(implode("\n", $out));
            $this->assertTrue($code === 0 && str_contains($joined, 'ARCHIVE_DRAWER_OK'), 'Simulasi drawer archive/index.php gagal: ' . $joined);
        } finally {
            @unlink($tmpDrawer);
            @unlink($tmpSim);
        }
    }

    /**
     * Seam View Render: Topbar menampilkan Unit Akademik asli Staff TU, label NIP:,
     * dan menyembunyikan tautan Pengaturan Akun khusus untuk staff_tu.
     */
    public function testTopbarDisplaysRealStaffAcademicUnitNipLabelAndHidesAccountSettingsForStaffTu(): void {
        $prevUser = Session::get('user');
        try {
            // 1. Staff TU Prodi selain TI
            Session::set('user', [
                'id' => 1012,
                'name' => 'Staff Elektro',
                'email' => 'tu.te@politeknik.ac.id',
                'role' => 'staff_tu',
                'academic_unit_type' => 'prodi',
                'academic_unit_name' => 'Teknik Elektro',
                'unit_name' => 'Teknik Elektro',
                'nim_nip' => '199101012018011001',
            ]);
            $htmlProdi = $this->renderView('app/Views/components/topbar.php');
            $this->assertTrue(str_contains($htmlProdi, 'Teknik Elektro'), 'Topbar harus menampilkan nama Unit Akademik asli Staff TU Prodi (Teknik Elektro).');
            $this->assertTrue(!str_contains($htmlProdi, 'Admin Prodi TI') && !str_contains($htmlProdi, 'Admin Jurusan JTIK'), 'Topbar tidak boleh men-hardcode Admin Prodi TI / Admin Jurusan JTIK.');
            $this->assertTrue(str_contains($htmlProdi, 'NIP: 199101012018011001') && !str_contains($htmlProdi, 'NIM:'), 'Topbar Staff TU harus menampilkan label NIP:, bukan NIM:.');
            $this->assertTrue(!str_contains($htmlProdi, 'Pengaturan Akun') && !str_contains($htmlProdi, '/settings/signature'), 'Topbar harus menyembunyikan tautan Pengaturan Akun untuk staff_tu.');

            // 2. Staff TU Jurusan selain JTIK
            Session::set('user', [
                'id' => 1101,
                'name' => 'Staff Jurusan Mesin',
                'email' => 'tu.jtm@politeknik.ac.id',
                'role' => 'staff_tu',
                'academic_unit_type' => 'jurusan',
                'academic_unit_name' => 'Jurusan Teknik Mesin',
                'unit_name' => 'Jurusan Teknik Mesin',
                'nim_nip' => '198802022014011002',
            ]);
            $htmlJurusan = $this->renderView('app/Views/components/topbar.php');
            $this->assertTrue(str_contains($htmlJurusan, 'Jurusan Teknik Mesin'), 'Topbar harus menampilkan nama Unit Akademik asli Staff TU Jurusan (Jurusan Teknik Mesin).');
            $this->assertTrue(!str_contains($htmlJurusan, 'Admin Jurusan JTIK'), 'Topbar tidak boleh men-hardcode Admin Jurusan JTIK.');
            $this->assertTrue(str_contains($htmlJurusan, 'NIP: 198802022014011002'), 'Topbar Staff TU Jurusan harus menampilkan label NIP:.');
            $this->assertTrue(!str_contains($htmlJurusan, 'Pengaturan Akun'), 'Topbar harus menyembunyikan tautan Pengaturan Akun untuk staff_tu jurusan.');

            // 3. Regresi: Mahasiswa tetap menampilkan NIM: dan Pengaturan Akun
            Session::set('user', [
                'id' => 1,
                'name' => 'Danar Mahasiswa',
                'email' => 'mahasiswa@politeknik.ac.id',
                'role' => 'mahasiswa',
                'nim_nip' => '4332301001',
            ]);
            $htmlMhs = $this->renderView('app/Views/components/topbar.php');
            $this->assertTrue(str_contains($htmlMhs, 'NIM: 4332301001'), 'Topbar Mahasiswa harus tetap menampilkan NIM:.');
            $this->assertTrue(str_contains($htmlMhs, 'Pengaturan Akun'), 'Topbar Mahasiswa harus tetap menampilkan tautan Pengaturan Akun.');
        } finally {
            if ($prevUser !== null) {
                Session::set('user', $prevUser);
            } else {
                Session::remove('user');
            }
        }
    }

    /**
     * Seam View Render: Sidebar Staff TU harus menyembunyikan menu Jenis Dokumen
     * untuk Staff TU berkategori Keuangan, konsisten dengan DocumentTypeController::checkAccess().
     */
    public function testSidebarStaffHidesDocumentTypesForKeuanganCategoryConsistentWithController(): void {
        $prevUser = Session::get('user');
        try {
            // 1. Admin Keuangan pada unit jurusan (seperti Maya Kartika id=912)
            Session::set('user', [
                'id' => 912,
                'name' => 'Maya Kartika',
                'role' => 'staff_tu',
                'academic_unit_type' => 'jurusan',
                'service_category' => 'Admin Keuangan',
                'unit_name' => 'Teknik Informatika & Komputer',
            ]);
            $htmlKeuangan = $this->renderView('app/Views/components/sidebar-staff.php');
            $this->assertTrue(
                !str_contains($htmlKeuangan, 'Jenis Dokumen') && !str_contains($htmlKeuangan, '/staff/document-types'),
                'Sidebar tidak boleh menampilkan menu Jenis Dokumen untuk Staff TU berkategori Keuangan.'
            );

            // 2. Staff TU Jurusan non-keuangan tetap melihat Jenis Dokumen
            Session::set('user', [
                'id' => 911,
                'name' => 'Agus Setiawan',
                'role' => 'staff_tu',
                'academic_unit_type' => 'jurusan',
                'service_category' => 'Admin Jurusan',
                'unit_name' => 'Teknik Informatika & Komputer',
            ]);
            $htmlJurusan = $this->renderView('app/Views/components/sidebar-staff.php');
            $this->assertTrue(
                str_contains($htmlJurusan, 'Jenis Dokumen') && str_contains($htmlJurusan, '/staff/document-types'),
                'Sidebar Staff TU Jurusan non-Keuangan wajib tetap menampilkan menu Jenis Dokumen.'
            );

            // 3. Staff TU Prodi tidak melihat Jenis Dokumen
            Session::set('user', [
                'id' => 910,
                'name' => 'Rina Wulandari',
                'role' => 'staff_tu',
                'academic_unit_type' => 'prodi',
                'service_category' => 'Admin Prodi',
                'unit_name' => 'Teknik Informatika',
            ]);
            $htmlProdi = $this->renderView('app/Views/components/sidebar-staff.php');
            $this->assertTrue(
                !str_contains($htmlProdi, 'Jenis Dokumen'),
                'Sidebar Staff TU Prodi tidak boleh menampilkan menu Jenis Dokumen.'
            );
        } finally {
            if ($prevUser !== null) {
                Session::set('user', $prevUser);
            } else {
                Session::remove('user');
            }
        }
    }

    /**
     * Seam Route, Controller (PostgreSQL nyata), CSS, & JS:
     * Route markRead terdaftar, NotificationController mengembalikan target_url dokumen & menandai dibaca satuan,
     * .topbar-bell-badge tersembunyi default dengan layout angka rapi, dan app.js mengirim header AJAX + base_url.
     */
    public function testTopbarNotificationsRouteMarkReadDocumentLinksBadgeCssAndAjaxBaseUrl(): void {
        // 1. Verifikasi route markRead terdaftar pada config/routes.php
        $routesPhp = (string) file_get_contents(BASE_PATH . '/config/routes.php');
        $this->assertTrue(
            str_contains($routesPhp, '/api/notifications/{id}/read') && str_contains($routesPhp, 'markRead'),
            'config/routes.php wajib mendaftarkan route POST /api/notifications/{id}/read ke NotificationController::markRead.'
        );

        // 2. Verifikasi CSS .topbar-bell-badge: display: none default & dimensi angka badge rapi
        $componentsCss = (string) file_get_contents(BASE_PATH . '/public/css/components.css');
        preg_match('/\.topbar-bell-badge\s*\{([^}]*)\}/s', $componentsCss, $badgeMatch);
        $this->assertTrue(!empty($badgeMatch[1]), 'Selector .topbar-bell-badge tidak ditemukan di components.css.');
        $badgeBlock = $badgeMatch[1];
        $this->assertTrue(str_contains($badgeBlock, 'display: none'), '.topbar-bell-badge wajib tersembunyi default (display: none).');
        $this->assertTrue(str_contains($badgeBlock, 'min-width') && str_contains($badgeBlock, 'font-size'), '.topbar-bell-badge wajib memiliki min-width dan font-size agar angka badge tampil rapi.');

        // 3. Verifikasi PostgreSQL nyata pada NotificationController::index() dan markRead()
        $notifModel = new \App\Models\Notification();
        $createdNotifIds = [];
        $createdDocIds = [];
        try {
            $queueDocId = $this->insertTempDocument(['created_by' => 1, 'status' => 'checking_staff']);
            $ownDocId = $this->insertTempDocument(['created_by' => 911, 'status' => 'in_verification']);
            $createdDocIds = [$queueDocId, $ownDocId];

            $notifQueueId = $notifModel->createNotification(911, 'Pengajuan Baru Antrean', 'Ada dokumen baru di antrean.', $queueDocId);
            $notifOwnId = $notifModel->createNotification(911, 'Update Pengajuan Saya', 'Dokumen Anda diproses.', $ownDocId);
            $notifOtherUserId = $notifModel->createNotification(2, 'Notif Staff Lain', 'Bukan milik 911.', $queueDocId);
            $createdNotifIds = [$notifQueueId, $notifOwnId, $notifOtherUserId];

            // index() untuk staff_tu 911 wajib menyertakan target_url yang tepat
            $indexProc = IsolatedPhpRunner::run(<<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/notifications';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_SESSION['user_id'] = 911;
$_SESSION['role'] = 'staff_tu';
$_SESSION['user'] = ['id' => 911, 'role' => 'staff_tu'];
ob_start();
register_shutdown_function(function () {
    $body = (string) ob_get_clean();
    echo json_encode(['status' => http_response_code(), 'body' => $body]);
});
(new App\Controllers\NotificationController())->index(new Core\Request(), new Core\Response());
PHP, '.tmp_t07_notif_idx_');
            $idxEnv = json_decode(trim($indexProc['stdout']), true);
            $idxData = is_array($idxEnv) ? json_decode((string) ($idxEnv['body'] ?? ''), true) : null;
            $this->assertTrue(is_array($idxData) && !empty($idxData['notifications']), 'NotificationController::index() gagal mengembalikan daftar notifikasi.');

            $foundQueueTarget = null;
            $foundOwnTarget = null;
            foreach ($idxData['notifications'] as $nItem) {
                if ((int) ($nItem['id'] ?? 0) === $notifQueueId) {
                    $foundQueueTarget = (string) ($nItem['target_url'] ?? '');
                }
                if ((int) ($nItem['id'] ?? 0) === $notifOwnId) {
                    $foundOwnTarget = (string) ($nItem['target_url'] ?? '');
                }
            }
            $this->assertTrue(
                $foundQueueTarget !== null && str_contains($foundQueueTarget, "/staff/queue/detail/{$queueDocId}"),
                "Notifikasi dokumen antrean wajib menyertakan target_url ke /staff/queue/detail/{$queueDocId}, didapat: " . var_export($foundQueueTarget, true)
            );
            $this->assertTrue(
                $foundOwnTarget !== null && str_contains($foundOwnTarget, "/staff/pengajuan/{$ownDocId}"),
                "Notifikasi dokumen buatan sendiri wajib menyertakan target_url ke /staff/pengajuan/{$ownDocId}, didapat: " . var_export($foundOwnTarget, true)
            );

            // markRead() untuk notif milik sendiri -> sukses & is_read=1 di DB
            $markProc = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['REQUEST_URI'] = '/api/notifications/{$notifQueueId}/read';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SESSION['user_id'] = 911;
\$_SESSION['role'] = 'staff_tu';
\$_SESSION['user'] = ['id' => 911, 'role' => 'staff_tu'];
ob_start();
register_shutdown_function(function () {
    \$body = (string) ob_get_clean();
    echo json_encode(['status' => http_response_code(), 'body' => \$body]);
});
(new App\\Controllers\\NotificationController())->markRead(new Core\\Request(), new Core\\Response(), '{$notifQueueId}');
PHP, '.tmp_t07_notif_read_');
            $markEnv = json_decode(trim($markProc['stdout']), true);
            $markData = is_array($markEnv) ? json_decode((string) ($markEnv['body'] ?? ''), true) : null;
            $this->assertTrue(
                (int) ($markEnv['status'] ?? 0) === 200 && ($markData['status'] ?? '') === 'success',
                'markRead() harus mengembalikan HTTP 200 success untuk notifikasi milik sendiri: ' . $markProc['stdout']
            );
            $stmtCheck = $this->db->prepare('SELECT is_read FROM notifications WHERE id = :id');
            $stmtCheck->execute(['id' => $notifQueueId]);
            $this->assertTrue((int) $stmtCheck->fetchColumn() === 1, 'Notifikasi tidak berubah menjadi is_read=1 di PostgreSQL.');

            // markRead() untuk notif milik pengguna lain -> ditolak 404 & tetap unread
            $otherProc = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['REQUEST_URI'] = '/api/notifications/{$notifOtherUserId}/read';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SESSION['user_id'] = 911;
\$_SESSION['role'] = 'staff_tu';
\$_SESSION['user'] = ['id' => 911, 'role' => 'staff_tu'];
ob_start();
register_shutdown_function(function () {
    \$body = (string) ob_get_clean();
    echo json_encode(['status' => http_response_code(), 'body' => \$body]);
});
(new App\\Controllers\\NotificationController())->markRead(new Core\\Request(), new Core\\Response(), '{$notifOtherUserId}');
PHP, '.tmp_t07_notif_other_');
            $otherEnv = json_decode(trim($otherProc['stdout']), true);
            $this->assertTrue((int) ($otherEnv['status'] ?? 0) === 404, 'markRead() lintas pengguna harus mengembalikan HTTP 404.');
            $stmtCheck->execute(['id' => $notifOtherUserId]);
            $this->assertTrue((int) $stmtCheck->fetchColumn() === 0, 'Notifikasi milik pengguna lain tidak boleh berubah menjadi terbaca.');
        } finally {
            if ($createdNotifIds !== []) {
                $in = implode(',', array_map('intval', $createdNotifIds));
                $this->db->exec("DELETE FROM notifications WHERE id IN ({$in})");
            }
            $this->cleanupTempDocuments($createdDocIds);
        }

        // 4. Simulasi app.js via Node.js: fetchNotificationsList, single markNotificationRead, markAllNotificationsRead (base_url + AJAX headers)
        $simScript = <<<'JS'
const fs = require('fs');
const vm = require('vm');

const calls = [];
const badge = { textContent: '', style: { display: 'none' } };
const container = { innerHTML: '' };

global.window = global;
global.document = {
    body: { classList: { add: () => {}, remove: () => {}, contains: () => false } },
    getElementById: (id) => {
        if (id === 'notifBadge') return badge;
        if (id === 'notifListContainer') return container;
        return null;
    },
    querySelector: (sel) => {
        if (sel === 'meta[name="base-url"]') return { getAttribute: () => '/signet' };
        if (sel === 'meta[name="csrf-token"]') return { getAttribute: () => 'csrf-abc' };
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
                unread_count: 1,
                notifications: [
                    { id: 55, document_id: 88, title: 'Dokumen Baru', message: 'Perlu diperiksa', is_read: 0, created_at: '2026-12-06', target_url: '/signet/staff/queue/detail/88' }
                ]
            })
        };
    }
    return { ok: true, json: async () => ({ status: 'success', unread_count: 0 }) };
};

vm.runInThisContext(fs.readFileSync(process.argv[2], 'utf8'), { filename: 'app.js' });

(async () => {
    await window.fetchNotificationsList();
    if (!calls[0] || calls[0].url !== '/signet/api/notifications') {
        throw new Error('fetchNotificationsList tidak memakai base_url /signet: ' + JSON.stringify(calls[0]));
    }
    if (!container.innerHTML.includes('/signet/staff/queue/detail/88') || !container.innerHTML.includes('markNotificationRead') || !container.innerHTML.includes("this.getAttribute('href')")) {
        throw new Error('Item notifikasi tidak menautkan ke target_url dokumen, tidak memakai this.getAttribute(href), atau tidak mendukung markNotificationRead satuan: ' + container.innerHTML);
    }

    await window.markNotificationRead(55);
    const singleCall = calls.find(c => c.url === '/signet/api/notifications/55/read');
    if (!singleCall || singleCall.opts.method !== 'POST' || !singleCall.opts.headers || singleCall.opts.headers['X-Requested-With'] !== 'XMLHttpRequest' || singleCall.opts.headers['X-CSRF-TOKEN'] !== 'csrf-abc') {
        throw new Error('markNotificationRead tidak mengirim POST dengan base_url dan header AJAX/CSRF: ' + JSON.stringify(singleCall));
    }

    await window.markAllNotificationsRead();
    const allCall = calls.find(c => c.url === '/signet/api/notifications/read-all');
    if (!allCall || allCall.opts.method !== 'POST' || !allCall.opts.headers || allCall.opts.headers['X-Requested-With'] !== 'XMLHttpRequest' || allCall.opts.headers['Accept'] !== 'application/json' || allCall.opts.headers['X-CSRF-TOKEN'] !== 'csrf-abc') {
        throw new Error('markAllNotificationsRead tidak mengirim header AJAX (X-Requested-With, Accept) & base_url: ' + JSON.stringify(allCall));
    }
    console.log('NOTIF_APP_JS_OK');
})().catch(err => {
    console.error(err.message || err);
    process.exit(1);
});
JS;
        $tmpScript = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_notif_app_' . uniqid() . '.js';
        file_put_contents($tmpScript, $simScript);
        try {
            $cmd = 'node ' . escapeshellarg($tmpScript) . ' ' . escapeshellarg(BASE_PATH . '/public/js/app.js') . ' 2>&1';
            $out = [];
            $code = 0;
            exec($cmd, $out, $code);
            $joined = trim(implode("\n", $out));
            $this->assertTrue($code === 0 && str_contains($joined, 'NOTIF_APP_JS_OK'), 'Simulasi notifikasi app.js gagal: ' . $joined);
        } finally {
            @unlink($tmpScript);
        }
    }
}
