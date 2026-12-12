<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Archive;
use App\Models\StaffSubmission;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Controller untuk Halaman Arsip Surat Staff TU & Panel Drawer Detail
 * Sesuai Desain Figma:
 * - FULL: ARSIP SURAT
 * - POV: ARSIP SURAT
 * - FULL: ARSIP SURAT - PANEL DETAIL SURAT
 * - FULL: ARSIP SURAT - SURAT DIBATALKAN
 * - POV: ARSIP SURAT - EMPTY
 */
class ArchiveController extends Controller {
    private const MAX_INT32 = 2147483647;
    private Archive $archiveModel;
    private StaffSubmission $staffSubmissionModel;

    public function __construct() {
        $this->archiveModel = new Archive();
        $this->staffSubmissionModel = new StaffSubmission();
    }

    /**
     * Mengambil konteks unit Staff TU (fail-closed bila tidak terpetakan ke Unit Akademik).
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function resolveUnitScope(array $user): array {
        $ctx = $this->staffSubmissionModel->staffContext((int) ($user['id'] ?? 0));
        if ($ctx !== null) {
            return $ctx;
        }

        return [
            'unit_type'         => 'prodi',
            'unit_id'           => 0,
            'unit_name'         => '',
            'jurusan_id'        => 0,
            'jurusan_name'      => '',
            'doc_type_unit_ids' => [],
        ];
    }

    /**
     * Halaman Utama Arsip Surat
     */
    public function index(Request $request, Response $response): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }

        $unitScope = $this->resolveUnitScope($user);
        $isJurusan = strtolower(trim((string) ($unitScope['unit_type'] ?? ''))) === 'jurusan';
        $isUnitUnmapped = ((int) ($unitScope['unit_id'] ?? 0)) <= 0;

        $requestPath = $request->getPath();
        $archiveBasePath = str_contains($requestPath, '/staff/arsip-surat') ? '/staff/arsip-surat' : '/staff/archive';

        $tab = Archive::normalizeTab((string) $request->input('tab', 'semua'));
        $search = trim((string) $request->input('search', ''));
        $defaultYear = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y');
        $rawYear = trim((string) $request->input('year', $defaultYear));
        if (strtolower($rawYear) === 'semua') {
            $year = 'semua';
        } elseif (preg_match('/^\d{4}$/', $rawYear)) {
            $year = $rawYear;
        } else {
            $year = $defaultYear;
        }
        $docType = trim((string) $request->input('doc_type', 'semua'));
        if ($docType === '') {
            $docType = 'semua';
        }
        $prodi = $isJurusan ? trim((string) $request->input('prodi', 'semua')) : 'semua';
        if ($prodi === '') {
            $prodi = 'semua';
        }
        $dateFilter = Archive::resolveDateFilter(
            (string) $request->input('date_preset', ''),
            (string) $request->input('date_from', ''),
            (string) $request->input('date_to', '')
        );
        $year = Archive::adjustYearForDateFilter($year, $dateFilter);

        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;

        $docTypeUnitIds = (array) ($unitScope['doc_type_unit_ids'] ?? []);
        $documentTypes = $this->archiveModel->getFilterDocumentTypes($docTypeUnitIds, $unitScope);
        $prodiOptions = $isJurusan
            ? $this->archiveModel->getActiveProdiByJurusan((int) ($unitScope['jurusan_id'] ?? 0))
            : [];

        $totalItems = $this->archiveModel->countArchives($tab, $search, $year, $docType, $prodi, $unitScope, $dateFilter);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $archives = $this->archiveModel->getArchives($tab, $search, $year, $docType, $prodi, $perPage, $offset, $unitScope, $dateFilter);
        $counts = $this->archiveModel->getCounts($year, $docType, $prodi, $search, $unitScope, $dateFilter);
        $yearOptions = $this->archiveModel->getAvailableYears($unitScope);
        if ($year !== 'semua' && !in_array($year, $yearOptions, true)) {
            $yearOptions[] = $year;
            rsort($yearOptions, SORT_NUMERIC);
        }

        $this->render('staff.archive.index', [
            'title'            => 'Arsip Surat',
            'archives'         => $archives,
            'counts'           => $counts,
            'tab'              => $tab,
            'search'           => $search,
            'year'             => $year,
            'defaultYear'      => $defaultYear,
            'yearOptions'      => $yearOptions,
            'archiveBasePath'  => $archiveBasePath,
            'isUnitUnmapped'   => $isUnitUnmapped,
            'docType'          => $docType,
            'prodi'            => $prodi,
            'datePreset'       => $dateFilter['preset'],
            'dateFrom'         => $dateFilter['input_from'],
            'dateTo'           => $dateFilter['input_to'],
            'dateResolvedFrom' => (string) ($dateFilter['from'] ?? ''),
            'dateResolvedTo'   => (string) ($dateFilter['to'] ?? ''),
            'documentTypes'    => $documentTypes,
            'prodiOptions'     => $prodiOptions,
            'showProdiFilter'  => $isJurusan,
            'unitType'         => (string) ($unitScope['unit_type'] ?? 'prodi'),
            'academicUnitName' => (string) ($unitScope['unit_name'] ?? ''),
            'jurusanName'      => (string) ($unitScope['jurusan_name'] ?? ''),
            'user'             => $user,
            'pagination'       => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $totalItems,
                'total_pages' => $totalPages,
            ],
        ], 'staff');
    }

    /**
     * Endpoint API JSON untuk memuat data Drawer sisi kanan
     */
    public function drawer(Request $request, Response $response, string $id): void {
        $user = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($user === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id <= 0 || (int) $id > self::MAX_INT32) {
            $response->json([
                'success' => false,
                'message' => 'Dokumen arsip tidak ditemukan.',
                'data'    => null,
            ], 404);
            return;
        }

        $unitScope = $this->resolveUnitScope($user);
        $detail = $this->archiveModel->getDetail($id, $unitScope);
        if ($detail === null) {
            $response->json([
                'success' => false,
                'message' => 'Dokumen arsip tidak ditemukan atau berada di luar cakupan unit Anda.',
                'data'    => null,
            ], 404);
            return;
        }

        $response->json([
            'success' => true,
            'data'    => $detail,
        ]);
    }
}
