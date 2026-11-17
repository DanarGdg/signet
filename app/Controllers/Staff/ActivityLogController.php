<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\AuditLog;

/**
 * ActivityLogController
 * Menangani Halaman Riwayat dan Log Aktivitas Sistem (Audit Trail) Staff TU.
 * Sesuai Desain Figma:
 * - FULL: RIWAYAT DAN LOG (Tab Log Aktivitas)
 * - FULL: RIWAYAT DAN LOG > LOG ALUR (Tab Log Alur)
 * - POV: RIWAYAT DAN LOG
 */
class ActivityLogController extends Controller {
    private AuditLog $auditLogModel;

    public function __construct() {
        $this->auditLogModel = new AuditLog();
    }

    /**
     * Halaman tabel riwayat dan log aktivitas
     */
    public function index(Request $request, Response $response): void {
        $tab = $request->get('tab', 'aktivitas');
        if (!in_array($tab, ['aktivitas', 'alur', 'dosen', 'pengaturan'], true)) {
            $tab = 'aktivitas';
        }

        $subtab = (string)$request->get('subtab', '');
        if ($tab === 'aktivitas' && empty($subtab)) {
            $subtab = 'semua';
        } elseif ($tab === 'alur' && empty($subtab)) {
            $subtab = 'per_dokumen';
        }

        $search = trim((string)$request->get('q', ''));
        $periode = (string)$request->get('periode', '30');
        $pelaku = (string)$request->get('pelaku', 'all');
        $prodi = (string)$request->get('prodi', 'all');
        $page = max(1, (int)$request->get('page', 1));
        $perPage = 7;

        // Ambil data log terintegrasi (database + seeded records)
        $allData = $this->getAllAuditData();

        // Hitung total untuk badge tab utama
        $badgeCounts = [
            'aktivitas'  => count($allData['aktivitas']),
            'alur'       => count($allData['alur']),
            'dosen'      => count($allData['dosen']),
            'pengaturan' => count($allData['pengaturan']),
        ];

        // Hitung total untuk sub-filter kategori aktivitas
        $subfilterCountsAktivitas = [
            'semua'       => count($allData['aktivitas']),
            'pemeriksaan' => count(array_filter($allData['aktivitas'], fn($i) => ($i['kategori'] ?? '') === 'pemeriksaan')),
            'pengajuan'   => count(array_filter($allData['aktivitas'], fn($i) => ($i['kategori'] ?? '') === 'pengajuan')),
            'nomor'       => count(array_filter($allData['aktivitas'], fn($i) => ($i['kategori'] ?? '') === 'nomor')),
            'alur'        => count(array_filter($allData['aktivitas'], fn($i) => ($i['kategori'] ?? '') === 'alur')),
        ];

        // Hitung total untuk sub-tab alur
        $subfilterCountsAlur = [
            'per_dokumen'  => count(array_filter($allData['alur'], fn($i) => ($i['subtab'] ?? '') === 'per_dokumen')),
            'alur_default' => count(array_filter($allData['alur'], fn($i) => ($i['subtab'] ?? '') === 'alur_default')),
        ];

        // Dapatkan data untuk tab yang sedang aktif
        $activeDataset = $allData[$tab] ?? [];

        // Terapkan Filter Subtab / Kategori
        if ($tab === 'aktivitas' && $subtab !== 'semua') {
            $activeDataset = array_filter($activeDataset, fn($item) => ($item['kategori'] ?? '') === $subtab);
        } elseif ($tab === 'alur' && !empty($subtab)) {
            $activeDataset = array_filter($activeDataset, fn($item) => ($item['subtab'] ?? '') === $subtab);
        }

        // Terapkan Filter Pencarian (q)
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $activeDataset = array_filter($activeDataset, function($item) use ($needle) {
                $searchable = implode(' ', [
                    $item['dokumen_title'] ?? '',
                    $item['no_dokumen'] ?? '',
                    $item['pelaku_name'] ?? '',
                    $item['catatan'] ?? '',
                    $item['alasan'] ?? '',
                    $item['komponen'] ?? '',
                    $item['aktivitas_label'] ?? '',
                ]);
                return str_contains(mb_strtolower($searchable), $needle);
            });
        }

        // Terapkan Filter Pelaku
        if ($pelaku !== 'all') {
            $activeDataset = array_filter($activeDataset, function($item) use ($pelaku) {
                return str_contains(mb_strtolower($item['pelaku_name'] ?? ''), mb_strtolower($pelaku));
            });
        }

        // Terapkan Filter Periode
        if ($periode !== 'semua') {
            $days = ($periode === '7') ? 7 : (($periode === '30') ? 30 : 90);
            $cutoff = strtotime("-{$days} days");
            $activeDataset = array_filter($activeDataset, function($item) use ($cutoff) {
                if (empty($item['created_at'])) return true;
                $itemTime = strtotime($item['created_at']);
                return $itemTime === false || $itemTime >= $cutoff;
            });
        }

        $totalFiltered = count($activeDataset);
        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        $currentPage = min($page, $totalPages);
        $offset = ($currentPage - 1) * $perPage;
        $paginatedLogs = array_slice($activeDataset, $offset, $perPage);

        $this->render('staff.activity-logs.index', [
            'title'                   => 'Riwayat dan Log',
            'tab'                     => $tab,
            'subtab'                  => $subtab,
            'search'                  => $search,
            'periode'                 => $periode,
            'pelaku'                  => $pelaku,
            'prodi'                   => $prodi,
            'badgeCounts'             => $badgeCounts,
            'subfilterCountsAktivitas'=> $subfilterCountsAktivitas,
            'subfilterCountsAlur'     => $subfilterCountsAlur,
            'logs'                    => $paginatedLogs,
            'totalFiltered'           => $totalFiltered,
            'currentPage'             => $currentPage,
            'totalPages'              => $totalPages,
            'perPage'                 => $perPage,
            'startRow'                => $totalFiltered > 0 ? ($offset + 1) : 0,
            'endRow'                  => min($offset + $perPage, $totalFiltered),
        ], 'staff');
    }

    /**
     * Mengumpulkan semua dataset audit logs (database asli digabung data seed Figma).
     */
    private function getAllAuditData(): array {
        $dbLogs = $this->getDbAuditLogs();
        $seedData = $this->getFigmaSeedData();

        // Gabungkan live db logs ke aktivitas jika ada
        $aktivitas = array_merge($dbLogs, $seedData['aktivitas']);
        
        // Urutkan berdasarkan created_at DESC
        usort($aktivitas, function($a, $b) {
            return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
        });

        return [
            'aktivitas'  => $aktivitas,
            'alur'       => $seedData['alur'],
            'dosen'      => $seedData['dosen'],
            'pengaturan' => $seedData['pengaturan'],
        ];
    }

    /**
     * Membaca log nyata dari tabel audit_logs di database
     */
    private function getDbAuditLogs(): array {
        try {
            $rows = $this->auditLogModel->getDbAuditLogs(100);

            $formatted = [];
            foreach ($rows as $row) {
                // Konversi action ke badge & label
                $actInfo = $this->mapAction($row['action'] ?? '', $row['description'] ?? '');

                // Format tanggal
                $dt = !empty($row['created_at']) ? strtotime($row['created_at']) : time();
                $dateFormatted = date('j F Y', $dt);
                $clockFormatted = date('H.i', $dt);

                $formatted[] = [
                    'id'                   => (int)$row['id'],
                    'waktu_tanggal'        => $dateFormatted,
                    'waktu_jam'            => $clockFormatted,
                    'created_at'           => $row['created_at'] ?? date('Y-m-d H:i:s'),
                    'pelaku_name'          => $row['user_name'] ?? 'Staff TU',
                    'pelaku_role'          => $this->formatRole($row['user_role'] ?? 'staff_tu'),
                    'aktivitas_label'      => $actInfo['label'],
                    'aktivitas_badge_class'=> $actInfo['class'],
                    'kategori'             => $actInfo['category'],
                    'dokumen_title'        => $row['doc_title'] ?? ($actInfo['title'] ?? 'Dokumen Pengajuan'),
                    'no_dokumen'           => $row['letter_number'] ?: ($row['submission_code'] ?: 'PGJ-2026-0000'),
                    'catatan'              => $row['description'] ?: 'Aktivitas sistem tercatat.',
                    'ip_address'           => $row['ip_address'] ?? '127.0.0.1',
                    'doc_id'               => $row['document_id'] ? (int)$row['document_id'] : null,
                ];
            }
            return $formatted;
        } catch (\Throwable $e) {
            error_log("[ActivityLogController Error] " . $e->getMessage());
            return [];
        }
    }

    /**
     * Memetakan nama action di audit_logs ke UI label, badge class, dan kategori
     */
    private function mapAction(string $action, string $desc): array {
        $act = strtolower($action);
        switch ($act) {
            case 'batch_submit_document':
            case 'submit_document':
            case 'self_sign':
                return [
                    'label'    => ($act === 'self_sign') ? 'TTD Mandiri' : 'Mengajukan',
                    'class'    => 'badge-submit',
                    'category' => 'pengajuan',
                    'title'    => 'Pengajuan Dokumen'
                ];
            case 'check_document':
            case 'verify_forward':
            case 'forward':
            case 'approve_verification':
                return [
                    'label'    => ($act === 'approve_verification') ? 'Menyetujui' : (($act === 'check_document') ? 'Memeriksa' : 'Meneruskan'),
                    'class'    => 'badge-forward',
                    'category' => 'pemeriksaan',
                    'title'    => 'Pemeriksaan Berkas'
                ];
            case 'update_flow':
            case 'workflow_change':
            case 'customize_approval_route':
            case 'forward_document':
                return [
                    'label'    => ($act === 'customize_approval_route') ? 'Mengubah alur' : 'Meneruskan',
                    'class'    => 'badge-flow-change',
                    'category' => 'alur',
                    'title'    => 'Penyesuaian Alur'
                ];
            case 'upload_revision':
            case 'reupload_revision':
                return [
                    'label'    => 'Mengunggah perbaikan',
                    'class'    => 'badge-revision',
                    'category' => 'pemeriksaan',
                    'title'    => 'Perbaikan Berkas'
                ];
            case 'reject_document':
            case 'reject':
                return [
                    'label'    => 'Menolak',
                    'class'    => 'badge-reject',
                    'category' => 'pemeriksaan',
                    'title'    => 'Surat Pengajuan Mahasiswa'
                ];
            case 'withdraw_document':
            case 'cancel_lecturer_request':
                return [
                    'label'    => 'Menarik Pengajuan',
                    'class'    => 'badge-withdraw',
                    'category' => 'pengajuan',
                    'title'    => 'Surat Persetujuan MBKM'
                ];
            case 'sign_digital':
            case 'allocate_number':
                return [
                    'label'    => ($act === 'sign_digital') ? 'Tanda Tangan' : 'Nomor Terbit',
                    'class'    => 'badge-number',
                    'category' => 'nomor',
                    'title'    => 'Surat Resmi Institusi'
                ];
            case 'submit_lecturer_request':
                return [
                    'label'    => 'Minta Surat',
                    'class'    => 'badge-lecturer',
                    'category' => 'pengajuan',
                    'title'    => 'Permohonan Surat Dosen'
                ];
            case 'fulfill_lecturer_request':
                return [
                    'label'    => 'Kirim Surat',
                    'class'    => 'badge-revision',
                    'category' => 'pemeriksaan',
                    'title'    => 'Surat Dinas Dosen'
                ];
            case 'document.downloaded':
                return [
                    'label'    => 'Mengunduh',
                    'class'    => 'badge-forward',
                    'category' => 'pemeriksaan',
                    'title'    => 'Unduh Berkas'
                ];
            case 'auth.login':
            case 'login':
                return [
                    'label'    => 'Masuk Sistem',
                    'class'    => 'badge-forward',
                    'category' => 'pemeriksaan',
                    'title'    => 'Sesi Pengguna'
                ];
            case 'auth.logout':
            case 'logout':
                return [
                    'label'    => 'Keluar Sistem',
                    'class'    => 'badge-withdraw',
                    'category' => 'pemeriksaan',
                    'title'    => 'Sesi Pengguna'
                ];
            default:
                return [
                    'label'    => ucwords(str_replace(['_', '.'], ' ', $action)),
                    'class'    => 'badge-submit',
                    'category' => 'pemeriksaan',
                    'title'    => 'Dokumen Akademik'
                ];
        }
    }

    private function formatRole(string $role): string {
        return match ($role) {
            'staff_tu'       => 'Admin Prodi',
            'verifikator'    => 'Kaprodi',
            'penandatangan'  => 'Pimpinan Jurusan',
            'mahasiswa'      => 'Mahasiswa',
            'admin'          => 'Admin Jurusan',
            default          => ucwords(str_replace('_', ' ', $role))
        };
    }

    /**
     * Data master seed audit trail presisi sesuai Figma Wrapper #328:2
     */
    private function getFigmaSeedData(): array {
        return [
            // TAB 1: Log Aktivitas
            'aktivitas' => [
                [
                    'id'                   => 101,
                    'waktu_tanggal'        => '6 November 2026',
                    'waktu_jam'            => '09.12',
                    'created_at'           => '2026-11-06 09:12:00',
                    'pelaku_name'          => 'Nadia Putri',
                    'pelaku_role'          => 'Admin Prodi',
                    'aktivitas_label'      => 'Meneruskan',
                    'aktivitas_badge_class'=> 'badge-forward',
                    'kategori'             => 'pemeriksaan',
                    'dokumen_title'        => 'Surat Rekomendasi Magang',
                    'no_dokumen'           => 'PGJ-2026-0153',
                    'catatan'              => 'Lolos pemeriksaan, berkas administrasi dan IPK memenuhi syarat.',
                    'ip_address'           => '192.168.1.105',
                ],
                [
                    'id'                   => 102,
                    'waktu_tanggal'        => '6 November 2026',
                    'waktu_jam'            => '09.12',
                    'created_at'           => '2026-11-06 09:12:00',
                    'pelaku_name'          => 'Nadia Putri',
                    'pelaku_role'          => 'Admin Prodi',
                    'aktivitas_label'      => 'Mengubah alur',
                    'aktivitas_badge_class'=> 'badge-flow-change',
                    'kategori'             => 'alur',
                    'dokumen_title'        => 'Surat Pengantar Magang',
                    'no_dokumen'           => 'PGJ-2026-0153',
                    'catatan'              => 'Kaprodi: Tanda Tangan menjadi persetujuan verifikasi saja.',
                    'ip_address'           => '192.168.1.105',
                ],
                [
                    'id'                   => 103,
                    'waktu_tanggal'        => '6 November 2026',
                    'waktu_jam'            => '09.12',
                    'created_at'           => '2026-11-06 09:12:00',
                    'pelaku_name'          => 'Dewi Lestari',
                    'pelaku_role'          => 'Admin Prodi',
                    'aktivitas_label'      => 'Mengunggah perbaikan',
                    'aktivitas_badge_class'=> 'badge-revision',
                    'kategori'             => 'pemeriksaan',
                    'dokumen_title'        => 'Surat Keterangan Lulus (SKL)',
                    'no_dokumen'           => 'PGJ-2026-0153',
                    'catatan'              => 'Versi 2: format tanggal dirapikan sesuai pedoman wisuda.',
                    'ip_address'           => '192.168.1.108',
                ],
                [
                    'id'                   => 104,
                    'waktu_tanggal'        => '6 November 2026',
                    'waktu_jam'            => '09.12',
                    'created_at'           => '2026-11-06 09:12:00',
                    'pelaku_name'          => 'Kaylay',
                    'pelaku_role'          => 'Admin Jurusan',
                    'aktivitas_label'      => 'Mengirim ke Dosen',
                    'aktivitas_badge_class'=> 'badge-lecturer',
                    'kategori'             => 'pengajuan',
                    'dokumen_title'        => 'Surat Keterangan Mahasiswa Aktif',
                    'no_dokumen'           => 'PGJ-2026-0153',
                    'catatan'              => 'Dikirim langsung ke Dr. Rina untuk pengesahan beasiswa mendesak.',
                    'ip_address'           => '192.168.1.102',
                ],
                [
                    'id'                   => 105,
                    'waktu_tanggal'        => '6 November 2026',
                    'waktu_jam'            => '09.12',
                    'created_at'           => '2026-11-06 09:12:00',
                    'pelaku_name'          => 'Rudi Hartono',
                    'pelaku_role'          => 'Admin Keuangan',
                    'aktivitas_label'      => 'Menolak',
                    'aktivitas_badge_class'=> 'badge-reject',
                    'kategori'             => 'pemeriksaan',
                    'dokumen_title'        => 'Surat Pengantar Magang',
                    'no_dokumen'           => 'PGJ-2026-0153',
                    'catatan'              => 'Berkas sulit dibaca, scan kuitansi pembayaran SPP terpotong.',
                    'ip_address'           => '192.168.1.114',
                ],
                [
                    'id'                   => 106,
                    'waktu_tanggal'        => '6 November 2026',
                    'waktu_jam'            => '09.12',
                    'created_at'           => '2026-11-06 09:12:00',
                    'pelaku_name'          => 'Nadia Putri',
                    'pelaku_role'          => 'Admin Prodi',
                    'aktivitas_label'      => 'Mengajukan',
                    'aktivitas_badge_class'=> 'badge-submit',
                    'kategori'             => 'pengajuan',
                    'dokumen_title'        => 'Surat Keterangan Mahasiswa Aktif',
                    'no_dokumen'           => 'PGJ-2026-0153',
                    'catatan'              => 'Pengajuan massal 10 dokumen mahasiswa beasiswa KIP-K.',
                    'ip_address'           => '192.168.1.105',
                ],
                [
                    'id'                   => 107,
                    'waktu_tanggal'        => '6 November 2026',
                    'waktu_jam'            => '09.12',
                    'created_at'           => '2026-11-06 09:12:00',
                    'pelaku_name'          => 'Maya Sari',
                    'pelaku_role'          => 'Admin Prodi',
                    'aktivitas_label'      => 'Menarik Pengajuan',
                    'aktivitas_badge_class'=> 'badge-withdraw',
                    'kategori'             => 'pengajuan',
                    'dokumen_title'        => 'Surat Persetujuan MBKM',
                    'no_dokumen'           => 'PGJ-2026-0153',
                    'catatan'              => 'Salah Berkas, mahasiswa mengunggah formulir MBKM mandiri bukan studi independen.',
                    'ip_address'           => '192.168.1.110',
                ],
                [
                    'id'                   => 108,
                    'waktu_tanggal'        => '5 November 2026',
                    'waktu_jam'            => '15.40',
                    'created_at'           => '2026-11-05 15:40:00',
                    'pelaku_name'          => 'Dewi Lestari',
                    'pelaku_role'          => 'Admin Prodi',
                    'aktivitas_label'      => 'Alokasi Nomor',
                    'aktivitas_badge_class'=> 'badge-number',
                    'kategori'             => 'nomor',
                    'dokumen_title'        => 'Surat Tugas Sidang Tugas Akhir',
                    'no_dokumen'           => '089/PL.12/TU-JTIK/2026',
                    'catatan'              => 'Penetapan nomor registrasi surat tugas dosen penguji.',
                    'ip_address'           => '192.168.1.108',
                ],
                [
                    'id'                   => 109,
                    'waktu_tanggal'        => '5 November 2026',
                    'waktu_jam'            => '14.10',
                    'created_at'           => '2026-11-05 14:10:00',
                    'pelaku_name'          => 'Aulia Rahma',
                    'pelaku_role'          => 'Admin Jurusan',
                    'aktivitas_label'      => 'Alokasi Nomor',
                    'aktivitas_badge_class'=> 'badge-number',
                    'kategori'             => 'nomor',
                    'dokumen_title'        => 'Surat Pengantar Magang BUMN',
                    'no_dokumen'           => '090/PL.12/TU-JTIK/2026',
                    'catatan'              => 'Nomor surat keluar telah disinkronisasi dengan buku agenda.',
                    'ip_address'           => '192.168.1.100',
                ],
                [
                    'id'                   => 110,
                    'waktu_tanggal'        => '4 November 2026',
                    'waktu_jam'            => '11.05',
                    'created_at'           => '2026-11-04 11:05:00',
                    'pelaku_name'          => 'Nadia Putri',
                    'pelaku_role'          => 'Admin Prodi',
                    'aktivitas_label'      => 'Mengubah alur',
                    'aktivitas_badge_class'=> 'badge-flow-change',
                    'kategori'             => 'alur',
                    'dokumen_title'        => 'Surat Keterangan Lulus (SKL)',
                    'no_dokumen'           => 'PGJ-2026-0142',
                    'catatan'              => 'Penambahan penandatanganan Kajur atas permintaan perusahaan.',
                    'ip_address'           => '192.168.1.105',
                ],
            ],

            // TAB 2: Log Alur (Visual Before -> After comparison)
            'alur' => [
                [
                    'id'            => 201,
                    'waktu_tanggal' => '6 November 2026',
                    'waktu_jam'     => '09.12',
                    'created_at'    => '2026-11-06 09:12:00',
                    'pelaku_name'   => 'Nadia Putri',
                    'pelaku_role'   => 'Admin Prodi',
                    'dokumen_title' => 'Surat Rekomendasi Magang',
                    'no_dokumen'    => 'PGJ-2026-0153',
                    'subtab'        => 'per_dokumen',
                    'flow_before'   => [
                        ['name' => 'Periksa', 'status' => 'normal'],
                        ['name' => 'Kaprodi', 'status' => 'normal'],
                        ['name' => 'Kajur', 'status' => 'normal'],
                    ],
                    'flow_after'    => [
                        ['name' => 'Periksa', 'status' => 'normal'],
                        ['name' => 'Kaprodi', 'status' => 'modified'],
                        ['name' => 'Kajur', 'status' => 'normal'],
                    ],
                    'alasan'        => 'Kaprodi hanya perlu menyetujui untuk diteruskan ke Kajur.',
                    'catatan'       => 'Perubahan kewenangan Kaprodi dari TTD basah/elektronik menjadi verifikasi persetujuan paraf.',
                    'ip_address'    => '192.168.1.105',
                ],
                [
                    'id'            => 202,
                    'waktu_tanggal' => '6 November 2026',
                    'waktu_jam'     => '09.12',
                    'created_at'    => '2026-11-06 09:12:00',
                    'pelaku_name'   => 'Nadia Putri',
                    'pelaku_role'   => 'Admin Prodi',
                    'dokumen_title' => 'Surat Pengantar Magang',
                    'no_dokumen'    => 'PGJ-2026-0153',
                    'subtab'        => 'per_dokumen',
                    'flow_before'   => [
                        ['name' => 'Periksa', 'status' => 'normal'],
                        ['name' => 'Kaprodi', 'status' => 'normal'],
                        ['name' => 'Kajur', 'status' => 'normal'],
                    ],
                    'flow_after'    => [
                        ['name' => 'Periksa', 'status' => 'normal'],
                        ['name' => 'Kajur', 'status' => 'normal'],
                    ],
                    'alasan'        => 'Persetujuan Kaprodi sudah dilampirkan via nota dinas internal terpisah.',
                    'catatan'       => 'Bypass verifikator Kaprodi karena sudah diverifikasi secara manual pada rapat prodi.',
                    'ip_address'    => '192.168.1.105',
                ],
                [
                    'id'            => 203,
                    'waktu_tanggal' => '6 November 2026',
                    'waktu_jam'     => '09.12',
                    'created_at'    => '2026-11-06 09:12:00',
                    'pelaku_name'   => 'Dewi Lestari',
                    'pelaku_role'   => 'Admin Prodi',
                    'dokumen_title' => 'Surat Keterangan Lulus (SKL)',
                    'no_dokumen'    => 'PGJ-2026-0153',
                    'subtab'        => 'per_dokumen',
                    'flow_before'   => [
                        ['name' => 'Periksa', 'status' => 'normal'],
                        ['name' => 'Kaprodi', 'status' => 'normal'],
                    ],
                    'flow_after'    => [
                        ['name' => 'Periksa', 'status' => 'normal'],
                        ['name' => 'Kaprodi', 'status' => 'normal'],
                        ['name' => 'Kajur', 'status' => 'added'],
                    ],
                    'alasan'        => 'Perusahaan tujuan meminta tanda tangan pimpinan tingkat jurusan.',
                    'catatan'       => 'Penambahan tanda tangan Ketua Jurusan JTIK sebagai pengesah akhir.',
                    'ip_address'    => '192.168.1.108',
                ],
                [
                    'id'            => 204,
                    'waktu_tanggal' => '4 November 2026',
                    'waktu_jam'     => '14.20',
                    'created_at'    => '2026-11-04 14:20:00',
                    'pelaku_name'   => 'Aulia Rahma',
                    'pelaku_role'   => 'Admin Jurusan',
                    'dokumen_title' => 'Alur Standar Surat Aktif Kuliah',
                    'no_dokumen'    => 'DEF-ROUT-01',
                    'subtab'        => 'alur_default',
                    'flow_before'   => [
                        ['name' => 'Staff TU', 'status' => 'normal'],
                        ['name' => 'Kaprodi', 'status' => 'normal'],
                        ['name' => 'Kajur', 'status' => 'normal'],
                    ],
                    'flow_after'    => [
                        ['name' => 'Staff TU', 'status' => 'normal'],
                        ['name' => 'Kajur', 'status' => 'normal'],
                    ],
                    'alasan'        => 'Penyederhanaan alur layanan mandiri mahasiswa untuk mempercepat SLA penerbitan 1 hari kerja.',
                    'catatan'       => 'Pembaruan konfigurasi alur default template permohonan surat aktif.',
                    'ip_address'    => '192.168.1.100',
                ],
                [
                    'id'            => 205,
                    'waktu_tanggal' => '3 November 2026',
                    'waktu_jam'     => '11.35',
                    'created_at'    => '2026-11-03 11:35:00',
                    'pelaku_name'   => 'Aulia Rahma',
                    'pelaku_role'   => 'Admin Jurusan',
                    'dokumen_title' => 'Alur Standar Bebas Tanggungan Lab',
                    'no_dokumen'    => 'DEF-ROUT-04',
                    'subtab'        => 'alur_default',
                    'flow_before'   => [
                        ['name' => 'Kepala Lab', 'status' => 'normal'],
                        ['name' => 'Kaprodi', 'status' => 'normal'],
                    ],
                    'flow_after'    => [
                        ['name' => 'Kepala Lab', 'status' => 'normal'],
                        ['name' => 'Staff TU', 'status' => 'added'],
                        ['name' => 'Kaprodi', 'status' => 'normal'],
                    ],
                    'alasan'        => 'Pemberkasan bukti pengembalian alat wajib diverifikasi fisik oleh Staff TU.',
                    'catatan'       => 'Menambahkan pos pemeriksaan fisik alat sebelum berkas ditandatangani Kaprodi.',
                    'ip_address'    => '192.168.1.100',
                ],
            ],

            // TAB 3: Dokumen Langsung ke Dosen
            'dosen' => [
                [
                    'id'            => 301,
                    'waktu_tanggal' => '6 November 2026',
                    'waktu_jam'     => '09.12',
                    'created_at'    => '2026-11-06 09:12:00',
                    'pelaku_name'   => 'Kaylay',
                    'pelaku_role'   => 'Admin Jurusan',
                    'dokumen_title' => 'Surat Keterangan Mahasiswa Aktif',
                    'no_dokumen'    => 'PGJ-2026-0153',
                    'dosen_tujuan'  => 'Dr. Rina Setyowati, M.Kom',
                    'status'        => 'Menunggu TTD',
                    'status_class'  => 'badge-flow-change',
                    'catatan'       => 'Dikirim langsung ke Dr. Rina untuk pengesahan beasiswa mendesak mahasiswa tingkat akhir.',
                    'ip_address'    => '192.168.1.102',
                ],
                [
                    'id'            => 302,
                    'waktu_tanggal' => '5 November 2026',
                    'waktu_jam'     => '13.45',
                    'created_at'    => '2026-11-05 13:45:00',
                    'pelaku_name'   => 'Nadia Putri',
                    'pelaku_role'   => 'Admin Prodi',
                    'dokumen_title' => 'Formulir Bimbingan Skripsi Tahap 1',
                    'no_dokumen'    => 'PGJ-2026-0148',
                    'dosen_tujuan'  => 'Prof. Ahmad Fauzi, Ph.D',
                    'status'        => 'Terkirim',
                    'status_class'  => 'badge-forward',
                    'catatan'       => 'Permintaan tanda tangan logbook bimbingan mahasiswa bimbingan langsung.',
                    'ip_address'    => '192.168.1.105',
                ],
                [
                    'id'            => 303,
                    'waktu_tanggal' => '4 November 2026',
                    'waktu_jam'     => '10.20',
                    'created_at'    => '2026-11-04 10:20:00',
                    'pelaku_name'   => 'Dewi Lestari',
                    'pelaku_role'   => 'Admin Prodi',
                    'dokumen_title' => 'Lembar Pengesahan Laporan Magang',
                    'no_dokumen'    => 'PGJ-2026-0139',
                    'dosen_tujuan'  => 'Ir. Hendra Wijaya, M.T.',
                    'status'        => 'Selesai',
                    'status_class'  => 'badge-revision',
                    'catatan'       => 'Sudah diverifikasi dan ditandatangani oleh dosen pembimbing lapangan.',
                    'ip_address'    => '192.168.1.108',
                ],
            ],

            // TAB 4: Pengaturan (Audit Trail Konfigurasi Sistem)
            'pengaturan' => [
                [
                    'id'            => 401,
                    'waktu_tanggal' => '4 November 2026',
                    'waktu_jam'     => '16.00',
                    'created_at'    => '2026-11-04 16:00:00',
                    'pelaku_name'   => 'Aulia Rahma',
                    'pelaku_role'   => 'Admin Jurusan',
                    'komponen'      => 'Format Penomoran Surat Otomatis',
                    'perubahan'     => 'Mengubah format nomor surat keluar dari /TU-TI/ menjadi /TU-JTIK/ untuk standarisasi.',
                    'alasan'        => 'Kesesuaian dengan Statuta Politeknik dan Restrukturisasi Jurusan.',
                    'ip_address'    => '192.168.1.100',
                ],
                [
                    'id'            => 402,
                    'waktu_tanggal' => '3 November 2026',
                    'waktu_jam'     => '11.15',
                    'created_at'    => '2026-11-03 11:15:00',
                    'pelaku_name'   => 'Aulia Rahma',
                    'pelaku_role'   => 'Admin Jurusan',
                    'komponen'      => 'Template Dokumen SKL',
                    'perubahan'     => 'Pembaruan placeholder tanggal kelulusan dan penambahan kode QR validasi digital.',
                    'alasan'        => 'Persiapan Wisuda Periode Genap 2026.',
                    'ip_address'    => '192.168.1.100',
                ],
                [
                    'id'            => 403,
                    'waktu_tanggal' => '2 November 2026',
                    'waktu_jam'     => '09.30',
                    'created_at'    => '2026-11-02 09:30:00',
                    'pelaku_name'   => 'Nadia Putri',
                    'pelaku_role'   => 'Admin Prodi',
                    'komponen'      => 'Batas Waktu Review (SLA)',
                    'perubahan'     => 'Mengubah masa aktif peringatan antrean dari 48 jam menjadi 24 jam.',
                    'alasan'        => 'Meningkatkan kecepatan respons verifikasi permohonan surat.',
                    'ip_address'    => '192.168.1.105',
                ],
            ]
        ];
    }
}
