<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian Issue 06:
 * Popover Filter Tanggal Interaktif pada Buku Besar Arsip Staff TU.
 */
class StaffArchiveDateFilterPopoverTest {
    private PDO $db;
    private DateTimeZone $tz;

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
        $this->tz = new DateTimeZone('Asia/Jakarta');
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testEffectiveDateFilteringAndPresetsAcrossDocumentStatuses',
            'testCustomDateRangeAndAutoSwitchYearToSemua',
            'testPopoverDomControlsTriggerLabelsAndQueryPropagationAcrossTabsAndPagination',
            'testTriggerLabelsWithdrawnFallbackAndModelBackwardCompatibility',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $getParams
     */
    private function renderArchiveIndexHtml(int $staffUserId, array $getParams = []): string {
        $getExport = var_export($getParams, true);
        $res = IsolatedPhpRunner::run(<<<PHP
date_default_timezone_set('Asia/Jakarta');
\$_GET = {$getExport};
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\ArchiveController();
ob_start();
\$controller->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_archive_dt_');

        if ($res['code'] !== 0) {
            throw new RuntimeException(
                "Eksekusi ArchiveController::index gagal (exit {$res['code']}): {$res['stderr']}"
            );
        }

        return $res['stdout'];
    }

    /**
     * @return array{total_surat:int, bulan_ini:int, menunggu_ttd:int, dibatalkan:int}
     */
    private function extractStatCards(string $html): array {
        $map = [
            'TOTAL SURAT'  => 'total_surat',
            'BULAN INI'    => 'bulan_ini',
            'MENUNGGU TTD' => 'menunggu_ttd',
            'DIBATALKAN'   => 'dibatalkan',
        ];
        $result = [];
        foreach ($map as $label => $key) {
            $pattern = '/' . preg_quote($label, '/') . '<\/span>\s*<span[^>]*class="staff-stat-value"[^>]*>\s*(\d+)\s*<\/span>/si';
            if (!preg_match($pattern, $html, $m)) {
                throw new RuntimeException("Kartu statistik '{$label}' tidak ditemukan pada HTML Buku Besar Arsip.");
            }
            $result[$key] = (int) $m[1];
        }
        return $result;
    }

    /**
     * @return array{semua:int, menunggu_ttd:int, selesai:int, dibatalkan:int}
     */
    private function extractTabCounts(string $html): array {
        $map = [
            'Semua'        => 'semua',
            'Menunggu TTD' => 'menunggu_ttd',
            'Selesai'      => 'selesai',
            'Dibatalkan'   => 'dibatalkan',
        ];
        $result = [];
        foreach ($map as $label => $key) {
            $pattern = '/<span>\s*' . preg_quote($label, '/') . '\s*<\/span>\s*<span[^>]*>\s*(\d+)\s*<\/span>/si';
            if (!preg_match($pattern, $html, $m)) {
                throw new RuntimeException("Badge tab '{$label}' tidak ditemukan pada HTML Buku Besar Arsip.");
            }
            $result[$key] = (int) $m[1];
        }
        return $result;
    }

    /**
     * Menyisipkan dokumen uji di Prodi TI (unit_id = 2) dengan beragam tanggal efektif
     * (finalized_at, allocated_at, updated_at, submitted_at) dan status.
     *
     * @return array{tag:string, doc_ids:array<string,int>, titles:array<string,string>, dates:array<string,string>}
     */
    private function seedDateFilterFixtures(): array {
        $today = new DateTimeImmutable('today', $this->tz);
        $currentYear = (int) $today->format('Y');
        $prevYear = $currentYear - 1;

        $dToday = $today->format('Y-m-d');
        $d4Days = $today->modify('-4 days')->format('Y-m-d');
        $d15Days = $today->modify('-15 days')->format('Y-m-d');
        $d45Days = $today->modify('-45 days')->format('Y-m-d');
        $dFirstOfMonth = $today->format('Y-m-01');
        $dPrevYear = "{$prevYear}-11-10";

        $tag = 'ARC06-' . strtoupper(substr(uniqid(), -6));
        $docIds = [];
        $titles = [];

        $insertDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, letter_number, file_path,
                created_at, updated_at
            ) VALUES (
                :code, :title, :subject, 2, 1002,
                'mahasiswa', 4002, 2,
                'pejabat', :status, 1, :letter_no, 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                :created_at, :updated_at
            ) RETURNING id
        ");

        $insertSig = $this->db->prepare("
            INSERT INTO signatures (document_id, user_id, signature_type, signed_at)
            VALUES (:doc_id, 7, 'digital', :signed_at)
        ");

        $insertLetterNo = $this->db->prepare("
            INSERT INTO letter_numbers (
                document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at
            ) VALUES (
                :doc_id, 2, :letter_no, :seq, :year, 1002, :allocated_at
            )
        ");

        $seqBase = random_int(500000, 899999);

        $specs = [
            // 1. Selesai hari ini via finalized_at (meski submitted_at 60 hari lalu -> membuktikan prioritas finalized_at)
            'signed_today' => [
                'status'       => 'signed',
                'created_at'   => $today->modify('-60 days')->format('Y-m-d') . ' 08:00:00',
                'updated_at'   => $today->modify('-60 days')->format('Y-m-d') . ' 08:00:00',
                'signed_at'    => $dToday . ' 09:30:00',
                'allocated_at' => $today->modify('-20 days')->format('Y-m-d') . ' 09:00:00',
                'letter_year'  => (int) substr($dToday, 0, 4),
            ],
            // 2. Dibatalkan (rejected) 4 hari lalu via updated_at (finalized_at NULL, allocated_at NULL)
            'rejected_4d' => [
                'status'       => 'rejected',
                'created_at'   => $today->modify('-50 days')->format('Y-m-d') . ' 08:00:00',
                'updated_at'   => $d4Days . ' 11:00:00',
                'signed_at'    => null,
                'allocated_at' => null,
                'letter_year'  => (int) substr($d4Days, 0, 4),
            ],
            // 3. Menunggu TTD 15 hari lalu via allocated_at (finalized_at NULL, updated_at 60 hari lalu)
            'waiting_15d' => [
                'status'       => 'waiting_signature',
                'created_at'   => $today->modify('-60 days')->format('Y-m-d') . ' 08:00:00',
                'updated_at'   => $today->modify('-60 days')->format('Y-m-d') . ' 08:00:00',
                'signed_at'    => null,
                'allocated_at' => $d15Days . ' 14:00:00',
                'letter_year'  => (int) substr($d15Days, 0, 4),
            ],
            // 4. Selesai 45 hari lalu via finalized_at (di luar 30d)
            'signed_45d' => [
                'status'       => 'signed',
                'created_at'   => $d45Days . ' 08:00:00',
                'updated_at'   => $d45Days . ' 08:00:00',
                'signed_at'    => $d45Days . ' 15:00:00',
                'allocated_at' => $d45Days . ' 14:00:00',
                'letter_year'  => (int) substr($d45Days, 0, 4),
            ],
            // 5. Selesai pada awal bulan ini via finalized_at
            'signed_month_start' => [
                'status'       => 'signed',
                'created_at'   => $dFirstOfMonth . ' 08:00:00',
                'updated_at'   => $dFirstOfMonth . ' 08:00:00',
                'signed_at'    => $dFirstOfMonth . ' 10:00:00',
                'allocated_at' => $dFirstOfMonth . ' 09:00:00',
                'letter_year'  => (int) substr($dFirstOfMonth, 0, 4),
            ],
            // 6. Selesai tahun lalu (prevYear-11-10) untuk uji lintas tahun & di luar tahun aktif
            'signed_prev_year' => [
                'status'       => 'signed',
                'created_at'   => $dPrevYear . ' 08:00:00',
                'updated_at'   => $dPrevYear . ' 08:00:00',
                'signed_at'    => $dPrevYear . ' 12:00:00',
                'allocated_at' => $dPrevYear . ' 11:00:00',
                'letter_year'  => $prevYear,
            ],
        ];

        $this->db->beginTransaction();
        try {
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            $idx = 0;
            foreach ($specs as $key => $spec) {
                $idx++;
                $code = "{$tag}-{$idx}";
                $title = "Arsip Tanggal {$tag} {$key}";
                $letterNo = $spec['allocated_at'] !== null ? "DT{$idx}/{$tag}/TI/{$spec['letter_year']}" : null;

                $insertDoc->execute([
                    'code'       => $code,
                    'title'      => $title,
                    'subject'    => "Subjek {$title}",
                    'status'     => $spec['status'],
                    'letter_no'  => $letterNo,
                    'created_at' => $spec['created_at'],
                    'updated_at' => $spec['updated_at'],
                ]);
                $docId = (int) $insertDoc->fetchColumn();
                $docIds[$key] = $docId;
                $titles[$key] = $title;

                if ($spec['signed_at'] !== null) {
                    $insertSig->execute([
                        'doc_id'    => $docId,
                        'signed_at' => $spec['signed_at'],
                    ]);
                }

                if ($spec['allocated_at'] !== null && $letterNo !== null) {
                    $insertLetterNo->execute([
                        'doc_id'       => $docId,
                        'letter_no'    => $letterNo,
                        'seq'          => $seqBase + $idx,
                        'year'         => $spec['letter_year'],
                        'allocated_at' => $spec['allocated_at'],
                    ]);
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [
            'tag'     => $tag,
            'doc_ids' => $docIds,
            'titles'  => $titles,
            'dates'   => [
                'today'       => $dToday,
                'd4'          => $d4Days,
                'd15'         => $d15Days,
                'd45'         => $d45Days,
                'month_start' => $dFirstOfMonth,
                'prev_year'   => $dPrevYear,
                'cur_year'    => (string) $currentYear,
                'prev_yr_str' => (string) $prevYear,
            ],
        ];
    }

    /**
     * @param int[] $docIds
     */
    private function cleanupDocs(array $docIds): void {
        if ($docIds === []) {
            return;
        }
        $in = implode(',', array_fill(0, count($docIds), '?'));
        $this->db->beginTransaction();
        try {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', true)");
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            $this->db->prepare("DELETE FROM letter_numbers WHERE document_id IN ({$in})")->execute($docIds);
            $this->db->prepare("DELETE FROM signatures WHERE document_id IN ({$in})")->execute($docIds);
            $this->db->prepare("DELETE FROM audit_logs WHERE document_id IN ({$in})")->execute($docIds);
            $this->db->prepare("DELETE FROM documents WHERE id IN ({$in})")->execute($docIds);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Slice 1: Verifikasi penyaringan tanggal efektif
     * COALESCE(finalized_at, allocated_at, updated_at, submitted_at) untuk preset
     * (semua, today, 7d, 30d, this_month), perubahan badge 4 tab, serta stabilitas 4 kartu statistik per Tahun.
     */
    public function testEffectiveDateFilteringAndPresetsAcrossDocumentStatuses(): void {
        $fx = $this->seedDateFilterFixtures();
        try {
            $tag = $fx['tag'];
            $titles = $fx['titles'];
            $curYear = $fx['dates']['cur_year'];
            $today = new DateTimeImmutable('today', $this->tz);
            $d4InThisMonth = substr($fx['dates']['d4'], 0, 7) === $today->format('Y-m');
            $d15InThisMonth = substr($fx['dates']['d15'], 0, 7) === $today->format('Y-m');
            $dMonthStartIn7d = $fx['dates']['month_start'] >= $today->modify('-6 days')->format('Y-m-d');
            $dMonthStartIn30d = $fx['dates']['month_start'] >= $today->modify('-29 days')->format('Y-m-d');
            $dMonthStartIsToday = $fx['dates']['month_start'] === $fx['dates']['today'];

            // Baseline: year = curYear, date_preset = semua
            $htmlAll = $this->renderArchiveIndexHtml(1002, [
                'year'   => $curYear,
                'search' => $tag,
            ]);
            $cardsBaseline = $this->extractStatCards($htmlAll);
            $tabsAll = $this->extractTabCounts($htmlAll);

            if ($tabsAll['semua'] !== 5 || $tabsAll['selesai'] !== 3 || $tabsAll['menunggu_ttd'] !== 1 || $tabsAll['dibatalkan'] !== 1) {
                throw new RuntimeException('Baseline tab counts pada year aktif tidak sesuai: ' . json_encode($tabsAll));
            }

            // 1. Preset: today
            $htmlToday = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => 'today',
            ]);
            $cardsToday = $this->extractStatCards($htmlToday);
            $tabsToday = $this->extractTabCounts($htmlToday);

            if ($cardsToday !== $cardsBaseline) {
                throw new RuntimeException('4 kartu statistik atas seharusnya tetap mengikuti Tahun aktif saat date_preset=today. Baseline=' . json_encode($cardsBaseline) . ', Actual=' . json_encode($cardsToday));
            }
            if (!str_contains($htmlToday, $titles['signed_today'])) {
                throw new RuntimeException('Dokumen signed_today (finalized_at hari ini meski submitted_at 60 hari lalu) harus tampil pada preset today.');
            }
            if (str_contains($htmlToday, $titles['rejected_4d']) || str_contains($htmlToday, $titles['waiting_15d']) || str_contains($htmlToday, $titles['signed_45d'])) {
                throw new RuntimeException('Dokumen 4d/15d/45d tidak boleh tampil pada preset today.');
            }
            $expectedTodaySelesai = $dMonthStartIsToday ? 2 : 1;
            if ($tabsToday['semua'] !== $expectedTodaySelesai || $tabsToday['selesai'] !== $expectedTodaySelesai || $tabsToday['menunggu_ttd'] !== 0 || $tabsToday['dibatalkan'] !== 0) {
                throw new RuntimeException('Badge 4 tab pada preset today tidak sesuai: ' . json_encode($tabsToday));
            }

            // 2. Preset: 7d
            $html7d = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => '7d',
            ]);
            $cards7d = $this->extractStatCards($html7d);
            $tabs7d = $this->extractTabCounts($html7d);

            if ($cards7d !== $cardsBaseline) {
                throw new RuntimeException('4 kartu statistik atas harus tetap per Tahun saat date_preset=7d.');
            }
            if (!str_contains($html7d, $titles['signed_today']) || !str_contains($html7d, $titles['rejected_4d'])) {
                throw new RuntimeException('Preset 7d harus menampilkan signed_today dan rejected_4d (via updated_at).');
            }
            if (str_contains($html7d, $titles['waiting_15d']) || str_contains($html7d, $titles['signed_45d'])) {
                throw new RuntimeException('Preset 7d tidak boleh menampilkan waiting_15d atau signed_45d.');
            }
            $expected7dSelesai = $dMonthStartIn7d ? 2 : 1;
            if ($tabs7d['semua'] !== ($expected7dSelesai + 1) || $tabs7d['selesai'] !== $expected7dSelesai || $tabs7d['dibatalkan'] !== 1 || $tabs7d['menunggu_ttd'] !== 0) {
                throw new RuntimeException('Badge 4 tab pada preset 7d tidak sesuai: ' . json_encode($tabs7d));
            }

            // 3. Preset: 30d
            $html30d = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => '30d',
            ]);
            $tabs30d = $this->extractTabCounts($html30d);

            if (!str_contains($html30d, $titles['signed_today']) || !str_contains($html30d, $titles['rejected_4d']) || !str_contains($html30d, $titles['waiting_15d'])) {
                throw new RuntimeException('Preset 30d harus menampilkan signed_today, rejected_4d, dan waiting_15d (via allocated_at).');
            }
            if (str_contains($html30d, $titles['signed_45d'])) {
                throw new RuntimeException('Preset 30d tidak boleh menampilkan signed_45d.');
            }
            $expected30dSelesai = $dMonthStartIn30d ? 2 : 1;
            if ($tabs30d['semua'] !== ($expected30dSelesai + 2) || $tabs30d['menunggu_ttd'] !== 1 || $tabs30d['dibatalkan'] !== 1 || $tabs30d['selesai'] !== $expected30dSelesai) {
                throw new RuntimeException('Badge 4 tab pada preset 30d tidak sesuai: ' . json_encode($tabs30d));
            }

            // 4. Preset: this_month
            $htmlMonth = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => 'this_month',
            ]);
            $tabsMonth = $this->extractTabCounts($htmlMonth);

            if (!str_contains($htmlMonth, $titles['signed_today']) || !str_contains($htmlMonth, $titles['signed_month_start'])) {
                throw new RuntimeException('Preset this_month harus menampilkan dokumen awal bulan dan hari ini.');
            }
            if (str_contains($htmlMonth, $titles['signed_45d']) || str_contains($htmlMonth, $titles['signed_prev_year'])) {
                throw new RuntimeException('Preset this_month tidak boleh menampilkan dokumen 45 hari lalu atau tahun sebelumnya.');
            }
            $expectedMonthTotal = 2 + ($d4InThisMonth ? 1 : 0) + ($d15InThisMonth ? 1 : 0);
            if ($tabsMonth['semua'] !== $expectedMonthTotal) {
                throw new RuntimeException("Badge tab Semua pada preset this_month diharapkan {$expectedMonthTotal}, didapat {$tabsMonth['semua']}.");
            }
        } finally {
            $this->cleanupDocs(array_values($fx['doc_ids']));
        }
    }

    /**
     * Slice 2: Verifikasi rentang tanggal kustom (dalam tahun aktif, rentang terbalik,
     * di luar tahun aktif, lintas tahun, serta batas terbuka) dan auto-switch Tahun -> Semua.
     */
    public function testCustomDateRangeAndAutoSwitchYearToSemua(): void {
        $fx = $this->seedDateFilterFixtures();
        try {
            $tag = $fx['tag'];
            $titles = $fx['titles'];
            $curYear = $fx['dates']['cur_year'];
            $prevYear = $fx['dates']['prev_yr_str'];
            $dToday = $fx['dates']['today'];
            $d15 = $fx['dates']['d15'];
            $d45 = $fx['dates']['d45'];

            $assertSelectedYear = static function (string $html, string $expectedYear, string $context): void {
                if (!preg_match('/<select[^>]*name="year"[^>]*>(.*?)<\/select>/si', $html, $m)) {
                    throw new RuntimeException("[{$context}] Dropdown select[name=\"year\"] tidak ditemukan.");
                }
                $pattern = '/<option[^>]*value="' . preg_quote($expectedYear, '/') . '"[^>]*selected/si';
                if (!preg_match($pattern, $m[1])) {
                    throw new RuntimeException("[{$context}] Opsi Tahun '{$expectedYear}' seharusnya terpilih (selected).");
                }
            };

            // 1. Rentang kustom dalam tahun yang sama (d45 .. d15)
            $sameYearRange = (substr($d45, 0, 4) === $curYear && substr($d15, 0, 4) === $curYear);
            $htmlRange = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => $d45,
                'date_to'     => $d15,
            ]);
            if (!str_contains($htmlRange, $titles['signed_45d']) || !str_contains($htmlRange, $titles['waiting_15d'])) {
                throw new RuntimeException('Rentang kustom d45..d15 harus menampilkan signed_45d dan waiting_15d.');
            }
            if (str_contains($htmlRange, $titles['signed_today']) || str_contains($htmlRange, $titles['rejected_4d']) || str_contains($htmlRange, $titles['signed_prev_year'])) {
                throw new RuntimeException('Rentang kustom d45..d15 tidak boleh menampilkan dokumen di luar rentang.');
            }
            if ($sameYearRange) {
                $assertSelectedYear($htmlRange, $curYear, 'rentang kustom dalam tahun aktif');
            }

            // 2. Rentang terbalik (date_from > date_to) tetap dinormalisasi dengan aman
            $htmlSwapped = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => $d15,
                'date_to'     => $d45,
            ]);
            if (!str_contains($htmlSwapped, $titles['signed_45d']) || !str_contains($htmlSwapped, $titles['waiting_15d'])) {
                throw new RuntimeException('Rentang kustom terbalik (from > to) harus dinormalisasi dan tetap menampilkan signed_45d serta waiting_15d.');
            }

            // 3. Rentang kustom di luar Tahun aktif (year=curYear, tapi tanggal di prevYear-11) -> auto-switch Tahun ke 'semua'
            $htmlOutsideYear = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => "{$prevYear}-11-01",
                'date_to'     => "{$prevYear}-11-30",
            ]);
            $assertSelectedYear($htmlOutsideYear, 'semua', 'rentang kustom di luar tahun aktif');
            if (!str_contains($htmlOutsideYear, $titles['signed_prev_year'])) {
                throw new RuntimeException('Rentang kustom di luar tahun aktif harus auto-switch Tahun ke Semua sehingga dokumen tahun sebelumnya tetap tampil.');
            }
            if (str_contains($htmlOutsideYear, $titles['signed_today'])) {
                throw new RuntimeException('Dokumen tahun berjalan tidak boleh tampil saat rentang kustom khusus tahun lalu.');
            }

            // 4. Rentang kustom melintasi >1 tahun (prevYear-11-01 .. today) -> auto-switch Tahun ke 'semua'
            $htmlCrossYear = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => "{$prevYear}-11-01",
                'date_to'     => $dToday,
            ]);
            $assertSelectedYear($htmlCrossYear, 'semua', 'rentang kustom lintas tahun');
            if (!str_contains($htmlCrossYear, $titles['signed_prev_year']) || !str_contains($htmlCrossYear, $titles['signed_today'])) {
                throw new RuntimeException('Rentang kustom lintas tahun harus menampilkan dokumen dari kedua tahun.');
            }
            $tabsCross = $this->extractTabCounts($htmlCrossYear);
            if ($tabsCross['semua'] !== 6) {
                throw new RuntimeException("Badge tab Semua pada rentang lintas tahun diharapkan 6, didapat {$tabsCross['semua']}.");
            }

            // 5. Rentang terbuka (hanya date_to dalam tahun aktif -> tetap auto-switch Tahun ke 'semua' agar dokumen pra-tahun-aktif tidak terpotong)
            $htmlOpenTo = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => '',
                'date_to'     => $d15,
            ]);
            $assertSelectedYear($htmlOpenTo, 'semua', 'rentang terbuka hanya Sampai');
            if (!str_contains($htmlOpenTo, $titles['signed_prev_year']) || !str_contains($htmlOpenTo, $titles['signed_45d']) || !str_contains($htmlOpenTo, $titles['waiting_15d'])) {
                throw new RuntimeException('Rentang terbuka date_to saja harus auto-switch Tahun ke Semua dan menampilkan dokumen tahun sebelumnya hingga date_to.');
            }
            if (str_contains($htmlOpenTo, $titles['signed_today'])) {
                throw new RuntimeException('Rentang terbuka date_to=d15 tidak boleh menampilkan dokumen hari ini.');
            }

            // 6. Rentang terbuka (hanya date_from) -> auto-switch Tahun ke 'semua'
            $htmlOpenFrom = $this->renderArchiveIndexHtml(1002, [
                'year'        => $curYear,
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => $d45,
                'date_to'     => '',
            ]);
            $assertSelectedYear($htmlOpenFrom, 'semua', 'rentang terbuka hanya Dari');
            if (!str_contains($htmlOpenFrom, $titles['signed_45d']) || !str_contains($htmlOpenFrom, $titles['signed_today'])) {
                throw new RuntimeException('Rentang terbuka date_from saja harus menampilkan dokumen dari date_from hingga hari ini.');
            }
            if (str_contains($htmlOpenFrom, $titles['signed_prev_year'])) {
                throw new RuntimeException('Rentang terbuka date_from=d45 tidak boleh menampilkan dokumen tahun sebelumnya.');
            }

            // 7. Staff TU Jurusan (user_id=1001): filter Prodi + Tanggal berjalan bersama & terbawa ke tautan tab
            $htmlJurusan = $this->renderArchiveIndexHtml(1001, [
                'year'        => $curYear,
                'search'      => $tag,
                'prodi'       => '2',
                'date_preset' => '7d',
            ]);
            if (!str_contains($htmlJurusan, $titles['signed_today']) || !str_contains($htmlJurusan, $titles['rejected_4d'])) {
                throw new RuntimeException('Staff TU Jurusan dengan filter prodi=2 dan date_preset=7d harus melihat dokumen TI dalam 7 hari terakhir.');
            }
            if (str_contains($htmlJurusan, $titles['waiting_15d'])) {
                throw new RuntimeException('Staff TU Jurusan dengan date_preset=7d tidak boleh melihat dokumen 15 hari lalu.');
            }
            if (!preg_match('/href="[^"]*\/staff\/archive\?[^"]*prodi=2[^"]*date_preset=7d[^"]*"/i', $htmlJurusan)
                && !preg_match('/href="[^"]*\/staff\/archive\?[^"]*date_preset=7d[^"]*prodi=2[^"]*"/i', $htmlJurusan)) {
                throw new RuntimeException('Tautan tab untuk Staff TU Jurusan harus membawa parameter prodi dan date_preset secara bersamaan.');
            }
        } finally {
            $this->cleanupDocs(array_values($fx['doc_ids']));
        }
    }

    /**
     * Slice 3: Verifikasi struktur DOM popover Tanggal (pemicu interaktif, 5 preset cepat,
     * input Dari & Sampai, tombol Terapkan & Reset), label pemicu ringkas, propagasi parameter
     * date_preset/date_from/date_to ke 4 tautan tab & tombol paginasi, serta kompatibilitas mundur view.
     */
    public function testPopoverDomControlsTriggerLabelsAndQueryPropagationAcrossTabsAndPagination(): void {
        // 1. Kompatibilitas mundur rendering view langsung tanpa variabel tanggal
        $renderDirect = static function (array $data): string {
            extract($data);
            ob_start();
            include BASE_PATH . '/app/Views/staff/archive/index.php';
            return ob_get_clean() ?: '';
        };

        $legacyHtml = $renderDirect([
            'archives' => [],
            'counts'   => [
                'total_surat' => 0, 'bulan_ini' => 0, 'menunggu_ttd' => 0, 'dibatalkan' => 0,
                'tab_semua' => 0, 'tab_menunggu_ttd' => 0, 'tab_selesai' => 0, 'tab_dibatalkan' => 0,
            ],
            'tab'      => 'semua',
            'search'   => '',
            'year'     => '2026',
            'docType'  => 'semua',
            'prodi'    => 'semua',
        ]);

        if (!preg_match('/<button[^>]*id="archiveDateTrigger"[^>]*>.*?Tanggal:\s*Semua.*?<\/button>/si', $legacyHtml)) {
            throw new RuntimeException('Tombol pemicu #archiveDateTrigger dengan label default "Tanggal: Semua" tidak ditemukan saat render backward-compatible.');
        }
        if (!str_contains($legacyHtml, 'id="archiveDatePopover"')) {
            throw new RuntimeException('Panel popover #archiveDatePopover tidak ditemukan.');
        }
        foreach (['Semua', 'Hari ini', '7 hari terakhir', '30 hari terakhir', 'Bulan ini'] as $presetLabel) {
            if (!str_contains($legacyHtml, $presetLabel)) {
                throw new RuntimeException("Tombol preset cepat '{$presetLabel}' tidak ditemukan pada popover Tanggal.");
            }
        }
        if (!preg_match('/<input[^>]*type="date"[^>]*name="date_from"/si', $legacyHtml) && !preg_match('/<input[^>]*name="date_from"[^>]*type="date"/si', $legacyHtml)) {
            throw new RuntimeException('Input tanggal kustom Dari (name="date_from", type="date") tidak ditemukan.');
        }
        if (!preg_match('/<input[^>]*type="date"[^>]*name="date_to"/si', $legacyHtml) && !preg_match('/<input[^>]*name="date_to"[^>]*type="date"/si', $legacyHtml)) {
            throw new RuntimeException('Input tanggal kustom Sampai (name="date_to", type="date") tidak ditemukan.');
        }
        if (!str_contains($legacyHtml, 'Terapkan') || !str_contains($legacyHtml, 'Reset')) {
            throw new RuntimeException('Tombol Terapkan dan Reset tidak ditemukan pada popover Tanggal.');
        }

        // 2. Uji label ringkas untuk preset cepat (7d) & propagasi ke 4 tab + atribut rentang teresolusi
        $html7d = $this->renderArchiveIndexHtml(1002, [
            'year'        => '2026',
            'date_preset' => '7d',
        ]);
        if (!preg_match('/<button[^>]*id="archiveDateTrigger"[^>]*>.*?Tanggal:\s*7 hari terakhir.*?<\/button>/si', $html7d)) {
            throw new RuntimeException('Label pemicu #archiveDateTrigger harus mencerminkan "Tanggal: 7 hari terakhir" saat date_preset=7d.');
        }
        $resolved7d = Archive::resolveDateFilter('7d');
        if (!str_contains($html7d, 'data-resolved-from="' . $resolved7d['from'] . '"')
            || !str_contains($html7d, 'data-resolved-to="' . $resolved7d['to'] . '"')) {
            throw new RuntimeException('Input tersembunyi #archiveDatePresetInput harus mengekspos data-resolved-from dan data-resolved-to agar pergantian Tahun tidak mereset preset tahun berjalan yang tidak berkonflik.');
        }
        foreach (['semua', 'menunggu_ttd', 'selesai', 'dibatalkan'] as $tabKey) {
            if (!preg_match('/href="[^"]*\/staff\/archive\?[^"]*date_preset=7d[^"]*tab=' . $tabKey . '[^"]*"/i', $html7d)
                && !preg_match('/href="[^"]*\/staff\/archive\?[^"]*tab=' . $tabKey . '[^"]*date_preset=7d[^"]*"/i', $html7d)) {
                throw new RuntimeException("Tautan tab '{$tabKey}' tidak membawa parameter date_preset=7d.");
            }
        }

        // 3. Uji label ringkas rentang kustom + propagasi ke 4 tab & paginasi (> 10 dokumen)
        $tag = 'ARC06PG-' . strtoupper(substr(uniqid(), -5));
        $docIds = [];
        $this->db->beginTransaction();
        try {
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            $insertDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, subject, document_type_id, created_by,
                    applicant_type, applicant_user_id, applicant_academic_unit_id,
                    route_type, status, current_step, letter_number, file_path,
                    created_at, updated_at
                ) VALUES (
                    :code, :title, :subject, 2, 1002,
                    'mahasiswa', 4002, 2,
                    'pejabat', 'signed', 1, :letter_no, 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                    '2026-11-10 09:00:00', '2026-11-10 09:00:00'
                ) RETURNING id
            ");
            $insertSig = $this->db->prepare("
                INSERT INTO signatures (document_id, user_id, signature_type, signed_at)
                VALUES (:doc_id, 7, 'digital', '2026-11-10 10:00:00')
            ");
            for ($i = 1; $i <= 12; $i++) {
                $insertDoc->execute([
                    'code'      => "{$tag}-{$i}",
                    'title'     => "Paginasi Tanggal {$tag} #{$i}",
                    'subject'   => "Subjek {$tag} #{$i}",
                    'letter_no' => "PG{$i}/{$tag}/TI/2026",
                ]);
                $id = (int) $insertDoc->fetchColumn();
                $docIds[] = $id;
                $insertSig->execute(['doc_id' => $id]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        try {
            $htmlCustom = $this->renderArchiveIndexHtml(1002, [
                'year'        => '2026',
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => '2026-11-01',
                'date_to'     => '2026-11-15',
            ]);

            if (!preg_match('/<button[^>]*id="archiveDateTrigger"[^>]*>.*?Tanggal:\s*01 Nov\s*[–-]\s*15 Nov 2026.*?<\/button>/su', $htmlCustom)) {
                throw new RuntimeException('Label pemicu #archiveDateTrigger harus menampilkan "Tanggal: 01 Nov – 15 Nov 2026" untuk rentang kustom.');
            }

            // Periksa propagasi ke 4 tautan tab status
            if (!preg_match_all('/<div[^>]*class="staff-tabs-container"[^>]*>(.*?)<\/div>/si', $htmlCustom, $tabArea)) {
                throw new RuntimeException('Kontainer tab status .staff-tabs-container tidak ditemukan.');
            }
            if (!preg_match_all('/href="([^"]+)"/i', $tabArea[1][0], $tabLinks) || count($tabLinks[1]) < 4) {
                throw new RuntimeException('Tidak ditemukan 4 tautan tab status.');
            }
            foreach ($tabLinks[1] as $href) {
                $decodedHref = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (!str_contains($decodedHref, 'date_preset=custom')
                    || !str_contains($decodedHref, 'date_from=2026-11-01')
                    || !str_contains($decodedHref, 'date_to=2026-11-15')) {
                    throw new RuntimeException("Tautan tab tidak meneruskan filter tanggal kustom: {$decodedHref}");
                }
            }

            // Periksa propagasi ke tautan paginasi (halaman 2)
            if (!preg_match('/<div[^>]*class="staff-pagination-controls"[^>]*>(.*?)<\/div>/si', $htmlCustom, $pgArea)) {
                throw new RuntimeException('Kontainer paginasi .staff-pagination-controls tidak ditemukan untuk 12 dokumen.');
            }
            if (!preg_match_all('/href="([^"]+)"/i', $pgArea[1], $pgLinks) || count($pgLinks[1]) === 0) {
                throw new RuntimeException('Tautan halaman berikutnya tidak ditemukan pada paginasi 12 dokumen.');
            }
            foreach ($pgLinks[1] as $href) {
                $decodedHref = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (!str_contains($decodedHref, 'date_preset=custom')
                    || !str_contains($decodedHref, 'date_from=2026-11-01')
                    || !str_contains($decodedHref, 'date_to=2026-11-15')
                    || !str_contains($decodedHref, 'page=2')) {
                    throw new RuntimeException("Tautan paginasi tidak meneruskan parameter filter tanggal kustom: {$decodedHref}");
                }
            }
        } finally {
            $this->cleanupDocs($docIds);
        }
    }

    /**
     * Verifikasi label pemicu ringkas untuk seluruh varian (today, 30d, this_month,
     * lintas tahun, satu tanggal, batas terbuka), status withdrawn (via updated_at),
     * dan kompatibilitas mundur pemanggilan model Archive tanpa argumen tanggal.
     */
    public function testTriggerLabelsWithdrawnFallbackAndModelBackwardCompatibility(): void {
        // 1. Cek label preset lainnya & format rentang kustom lintas tahun / terbuka
        $cases = [
            [['year' => '2026', 'date_preset' => 'today'], 'Tanggal: Hari ini'],
            [['year' => '2026', 'date_preset' => '30d'], 'Tanggal: 30 hari terakhir'],
            [['year' => '2026', 'date_preset' => 'this_month'], 'Tanggal: Bulan ini'],
            [['year' => '2026', 'date_preset' => 'custom', 'date_from' => '2025-11-01', 'date_to' => '2026-01-15'], 'Tanggal: 01 Nov 2025 – 15 Jan 2026'],
            [['year' => '2026', 'date_preset' => 'custom', 'date_from' => '2026-11-15', 'date_to' => '2026-11-15'], 'Tanggal: 15 Nov 2026'],
            [['year' => '2026', 'date_preset' => 'custom', 'date_from' => '2026-11-01', 'date_to' => ''], 'Tanggal: Mulai 01 Nov 2026'],
            [['year' => '2026', 'date_preset' => 'custom', 'date_from' => '', 'date_to' => '2026-11-15'], 'Tanggal: Sampai 15 Nov 2026'],
        ];

        foreach ($cases as [$params, $expectedLabel]) {
            $html = $this->renderArchiveIndexHtml(1002, $params);
            if (!str_contains($html, $expectedLabel)) {
                throw new RuntimeException("Label pemicu '{$expectedLabel}' tidak ditemukan untuk params " . json_encode($params));
            }
        }

        // 2. Uji dokumen berstatus withdrawn (finalized_at NULL, allocated_at NULL -> fallback updated_at)
        $tag = 'ARC06WD-' . strtoupper(substr(uniqid(), -5));
        $docIds = [];
        $this->db->beginTransaction();
        try {
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            $stmt = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, subject, document_type_id, created_by,
                    applicant_type, applicant_user_id, applicant_academic_unit_id,
                    route_type, status, current_step, file_path,
                    created_at, updated_at
                ) VALUES (
                    :code, :title, :subject, 2, 1002,
                    'mahasiswa', 4002, 2,
                    'pejabat', 'withdrawn', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                    '2026-01-10 09:00:00', '2026-08-20 14:30:00'
                ) RETURNING id
            ");
            $stmt->execute([
                'code'    => $tag,
                'title'   => "Arsip Withdrawn {$tag}",
                'subject' => "Subjek {$tag}",
            ]);
            $docIds[] = (int) $stmt->fetchColumn();
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        try {
            $htmlHit = $this->renderArchiveIndexHtml(1002, [
                'year'        => '2026',
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => '2026-08-19',
                'date_to'     => '2026-08-21',
            ]);
            if (!str_contains($htmlHit, "Arsip Withdrawn {$tag}")) {
                throw new RuntimeException('Dokumen berstatus withdrawn harus tersaring akurat berdasarkan updated_at pada rentang 2026-08-19..2026-08-21.');
            }
            $tabsHit = $this->extractTabCounts($htmlHit);
            if ($tabsHit['dibatalkan'] !== 1 || $tabsHit['semua'] !== 1) {
                throw new RuntimeException('Badge tab Dibatalkan untuk dokumen withdrawn tidak sesuai: ' . json_encode($tabsHit));
            }

            $htmlMiss = $this->renderArchiveIndexHtml(1002, [
                'year'        => '2026',
                'search'      => $tag,
                'date_preset' => 'custom',
                'date_from'   => '2026-01-09',
                'date_to'     => '2026-01-11',
            ]);
            if (str_contains($htmlMiss, "Arsip Withdrawn {$tag}")) {
                throw new RuntimeException('Dokumen withdrawn dengan updated_at 2026-08-20 tidak boleh muncul pada rentang 2026-01-09..2026-01-11.');
            }

            // 3. Kompatibilitas mundur pemanggilan model Archive tanpa argumen tanggal
            $archiveModel = new Archive();
            $legacyCount = $archiveModel->countArchives('semua', $tag, '2026');
            $legacyRows = $archiveModel->getArchives('semua', $tag, '2026');
            $legacyCounts = $archiveModel->getCounts('2026', 'semua', 'semua', $tag);
            if ($legacyCount !== 1 || count($legacyRows) !== 1 || ($legacyCounts['tab_dibatalkan'] ?? 0) !== 1) {
                throw new RuntimeException('Pemanggilan backward-compatible model Archive tanpa parameter tanggal gagal mengembalikan hasil yang diharapkan.');
            }
        } finally {
            $this->cleanupDocs($docIds);
        }
    }
}
