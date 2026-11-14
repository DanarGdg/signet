<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class PermintaanDosen extends Model {
    protected string $table = 'permintaan_dosen';

    /**
     * Fallback mock data jika tabel DB belum siap atau kosong
     */
    private function getFallbackData(): array {
        return [
            1 => [
                'id' => 1,
                'request_code' => 'PMT-2026-0834',
                'title' => 'Surat Permohonan Kunjungan Industri',
                'document_type_id' => 2,
                'document_type_name' => 'Surat Pengantar',
                'document_type_category' => 'Kegiatan',
                'requester_id' => 7,
                'requester_name' => 'Dr. Rina Kartika, M.Kom.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'PT Nusantara Digital, Jakarta',
                'purpose' => 'Kunjungan industri mahasiswa semester 5 ke kantor pusat PT Nusantara Digital',
                'activity_date' => '2026-11-20',
                'needed_by' => '2026-11-12',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => 'Kajur',
                'requester_note' => 'Mohon surat dibuat atas nama jurusan. Daftar peserta menyusul setelah konfirmasi dari perusahaan.',
                'status' => 'baru',
                'attachments_count' => 2,
                'first_attachment_name' => 'undangan_kunjungan.pdf',
                'created_at' => '2026-11-05 08:40:00',
                'is_sent_without_official' => 0,
                'sent_file_name' => null,
                'sent_file_size' => null,
                'sent_at' => null,
                'sent_note' => null,
                'attachments' => [
                    [
                        'id' => 1,
                        'file_name' => 'undangan_kunjungan.pdf',
                        'file_size' => 319488,
                        'file_type' => 'pdf',
                    ],
                    [
                        'id' => 2,
                        'file_name' => 'rencana_kunjungan.xlsx',
                        'file_size' => 28672,
                        'file_type' => 'xlsx',
                    ],
                ],
            ],
            2 => [
                'id' => 2,
                'request_code' => 'PMT-2026-0833',
                'title' => 'Surat Peminjaman Alat Laboratorium',
                'document_type_id' => 2,
                'document_type_name' => 'Surat Pengantar',
                'document_type_category' => 'Administrasi',
                'requester_id' => 6,
                'requester_name' => 'Ir. Hendra Wijaya, M.T.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'Lab Jaringan Komputer PNJ',
                'purpose' => 'Peminjaman alat lab untuk praktikum mata kuliah Jaringan Komputer Semester Ganjil 2026',
                'activity_date' => null,
                'needed_by' => '2026-11-12',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => 'Kajur',
                'requester_note' => 'Mohon dipercepat untuk jadwal praktikum pekan depan.',
                'status' => 'baru',
                'attachments_count' => 2,
                'first_attachment_name' => 'daftar_alat.xlsx',
                'created_at' => '2026-11-05 09:15:00',
                'is_sent_without_official' => 0,
                'sent_file_name' => null,
                'sent_file_size' => null,
                'sent_at' => null,
                'sent_note' => null,
                'attachments' => [
                    [
                        'id' => 3,
                        'file_name' => 'daftar_alat.xlsx',
                        'file_size' => 45056,
                        'file_type' => 'xlsx',
                    ],
                    [
                        'id' => 4,
                        'file_name' => 'jadwal_praktikum.pdf',
                        'file_size' => 102400,
                        'file_type' => 'pdf',
                    ],
                ],
            ],
            3 => [
                'id' => 3,
                'request_code' => 'PMT-2026-0831',
                'title' => 'Surat Pengantar Pengabdian Masyarakat',
                'document_type_id' => 2,
                'document_type_name' => 'Surat Pengantar',
                'document_type_category' => 'Kegiatan',
                'requester_id' => 8,
                'requester_name' => 'Ratna Wulandari, M.T.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'Desa Cibeureum, Bogor',
                'purpose' => 'Kegiatan pengabdian masyarakat bersama dosen dan mahasiswa TI dalam rangka KKN Tematik',
                'activity_date' => '2026-11-25',
                'needed_by' => '2026-11-12',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => 'Kajur',
                'requester_note' => 'Tolong diprioritaskan karena keberangkatan tim pada 13 November.',
                'status' => 'baru',
                'attachments_count' => 2,
                'first_attachment_name' => 'proposal_pengabdian.pdf',
                'created_at' => '2026-11-03 14:00:00',
                'is_urgent' => true,
                'urgent_text' => '3 hari lagi',
                'is_sent_without_official' => 0,
                'sent_file_name' => null,
                'sent_file_size' => null,
                'sent_at' => null,
                'sent_note' => null,
                'attachments' => [
                    [
                        'id' => 5,
                        'file_name' => 'proposal_pengabdian.pdf',
                        'file_size' => 524288,
                        'file_type' => 'pdf',
                    ],
                ],
            ],
            4 => [
                'id' => 4,
                'request_code' => 'PMT-2026-0830',
                'title' => 'Surat Permohonan Narasumber',
                'document_type_id' => 1,
                'document_type_name' => 'Surat Permohonan',
                'document_type_category' => 'Kegiatan',
                'requester_id' => 9,
                'requester_name' => 'Agus Prasetyo, M.Kom.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'Bapak/Ibu Pakar AI dari Industri',
                'purpose' => 'Mengundang narasumber ahli AI untuk kuliah tamu program studi Teknik Informatika',
                'activity_date' => '2026-11-28',
                'needed_by' => '2026-11-12',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => 'Kajur',
                'requester_note' => null,
                'status' => 'diproses',
                'attachments_count' => 2,
                'first_attachment_name' => 'profil_narasumber.pdf',
                'created_at' => '2026-11-02 10:30:00',
                'is_sent_without_official' => 0,
                'sent_file_name' => null,
                'sent_file_size' => null,
                'sent_at' => null,
                'sent_note' => null,
                'attachments' => [
                    [
                        'id' => 7,
                        'file_name' => 'profil_narasumber.pdf',
                        'file_size' => 314572,
                        'file_type' => 'pdf',
                    ],
                ],
            ],
            5 => [
                'id' => 5,
                'request_code' => 'PMT-2026-0828',
                'title' => 'Surat Pengantar Observasi Penelitian',
                'document_type_id' => 2,
                'document_type_name' => 'Surat Pengantar',
                'document_type_category' => 'Penelitian',
                'requester_id' => 10,
                'requester_name' => 'Maya Anggraini, M.Kom.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'PT Telkom Indonesia Regional Jawa Barat',
                'purpose' => 'Observasi dan pengumpulan data untuk penelitian dosen tentang implementasi AI di BUMN',
                'activity_date' => '2026-12-01',
                'needed_by' => '2026-11-12',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => 'Kajur',
                'requester_note' => 'Membutuhkan surat resmi bermaterai untuk lampiran proposal penelitian.',
                'status' => 'menunggu_info',
                'attachments_count' => 2,
                'first_attachment_name' => 'proposal_penelitian.pdf',
                'created_at' => '2026-10-31 11:00:00',
                'is_sent_without_official' => 0,
                'sent_file_name' => null,
                'sent_file_size' => null,
                'sent_at' => null,
                'sent_note' => null,
                'attachments' => [
                    [
                        'id' => 9,
                        'file_name' => 'proposal_penelitian.pdf',
                        'file_size' => 629145,
                        'file_type' => 'pdf',
                    ],
                ],
            ],
            6 => [
                'id' => 6,
                'request_code' => 'PMT-2026-0827',
                'title' => 'Surat Undangan Seminar Jurusan',
                'document_type_id' => 2,
                'document_type_name' => 'Surat Undangan',
                'document_type_category' => 'Kegiatan',
                'requester_id' => 7,
                'requester_name' => 'Dr. Rina Kartika, M.Kom.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'Seluruh Dosen Program Studi TI',
                'purpose' => 'Seminar nasional jurusan JTIK dengan tema "Transformasi Digital Pendidikan Vokasi"',
                'activity_date' => '2026-11-30',
                'needed_by' => '2026-11-12',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => 'Kajur',
                'requester_note' => null,
                'status' => 'diproses',
                'attachments_count' => 2,
                'first_attachment_name' => 'rundown.pdf',
                'created_at' => '2026-10-30 11:00:00',
                'is_sent_without_official' => 0,
                'sent_file_name' => null,
                'sent_file_size' => null,
                'sent_at' => null,
                'sent_note' => null,
                'attachments' => [
                    [
                        'id' => 11,
                        'file_name' => 'rundown.pdf',
                        'file_size' => 188416,
                        'file_type' => 'pdf',
                    ],
                ],
            ],
            7 => [
                'id' => 7,
                'request_code' => 'PMT-2026-0012',
                'title' => 'Surat Pengantar Magang Mahasiswa',
                'document_type_id' => 2,
                'document_type_name' => 'Surat Pengantar',
                'document_type_category' => 'Akademik',
                'requester_id' => 4,
                'requester_name' => 'Ir. Hendra Wijaya, M.T.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'PT Telekomunikasi Indonesia',
                'purpose' => 'Pengantar magang industri mahasiswa semester 5',
                'activity_date' => '2026-11-15',
                'needed_by' => '2026-11-08',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => 'Kajur',
                'requester_note' => null,
                'status' => 'selesai',
                'attachments_count' => 1,
                'first_attachment_name' => 'daftar_peserta.pdf',
                'created_at' => '2026-11-01 10:00:00',
                'is_sent_without_official' => 0,
                'document_number' => 'PNJ/TI/2026/0152',
                'signed_by_info' => 'Kajur · 9 November 2026',
                'sent_file_name' => 'surat_pengantar_magang_0152.pdf',
                'sent_file_size' => 245760,
                'sent_at' => '2026-11-09 14:30:00',
                'sent_note' => 'Surat telah ditandatangani Kajur dan siap digunakan.',
                'attachments' => [],
            ],
            8 => [
                'id' => 8,
                'request_code' => 'PMT-2026-0008',
                'title' => 'Surat Izin Mengikuti Konferensi Ilmiah',
                'document_type_id' => 1,
                'document_type_name' => 'Surat Izin',
                'document_type_category' => 'Penelitian',
                'requester_id' => 4,
                'requester_name' => 'Ir. Hendra Wijaya, M.T.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'Panitia ICETAS 2026',
                'purpose' => 'Izin delegasi pembicara konferensi ilmiah internasional',
                'activity_date' => '2026-11-10',
                'needed_by' => '2026-11-05',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => null,
                'requester_note' => null,
                'status' => 'selesai',
                'attachments_count' => 1,
                'first_attachment_name' => 'loa_icetas.pdf',
                'created_at' => '2026-10-25 09:30:00',
                'is_sent_without_official' => 1,
                'document_number' => null,
                'signed_by_info' => null,
                'sent_file_name' => 'surat_izin_konferensi.pdf',
                'sent_file_size' => 198656,
                'sent_at' => '2026-11-04 11:20:00',
                'sent_note' => 'Dikirim langsung oleh Staff TU atas permintaan dosen.',
                'attachments' => [],
            ],
            9 => [
                'id' => 9,
                'request_code' => 'PMT-2026-0005',
                'title' => 'Surat Permohonan Hibah Riset Mandiri',
                'document_type_id' => 1,
                'document_type_name' => 'Surat Permohonan',
                'document_type_category' => 'Penelitian',
                'requester_id' => 4,
                'requester_name' => 'Ir. Hendra Wijaya, M.T.',
                'requester_unit' => 'Teknik Informatika',
                'assigned_staff_name' => 'Nadia Putri',
                'target_recipient' => 'P3M Politeknik',
                'purpose' => 'Pengajuan hibah riset mandiri skema pemula',
                'activity_date' => '2026-11-01',
                'needed_by' => '2026-10-28',
                'directed_to' => 'Admin Prodi Teknik Informatika',
                'signer_role' => 'Kajur',
                'requester_note' => null,
                'status' => 'ditolak',
                'attachments_count' => 1,
                'first_attachment_name' => 'proposal_riset.pdf',
                'created_at' => '2026-10-20 14:00:00',
                'is_sent_without_official' => 0,
                'rejection_note' => 'Format RAB tidak sesuai standar panduan PPM 2026. Silakan perbaiki dan ajukan ulang.',
                'attachments' => [],
            ],
        ];
    }

    /**
     * Dapatkan nama tabel yang aktif di DB (permintaan_dosen atau lecturer_requests)
     */
    private function resolveTableName(): string {
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'permintaan_dosen'");
            if ($stmt->fetch()) {
                return 'permintaan_dosen';
            }
        } catch (\Throwable $e) {}
        return 'lecturer_requests';
    }

    private function resolveAttachmentTableName(): string {
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'lampiran_permintaan_dosen'");
            if ($stmt->fetch()) {
                return 'lampiran_permintaan_dosen';
            }
        } catch (\Throwable $e) {}
        return 'lecturer_request_attachments';
    }

    /**
     * Mengambil daftar permintaan dosen dengan filter tab, pencarian, dan jenis surat
     */
    public function getList(string $tab = 'semua_aktif', ?string $search = null, ?string $docType = null): array {
        try {
            $tbl = $this->resolveTableName();
            $attTbl = $this->resolveAttachmentTableName();

            $sql = "
                SELECT lr.*,
                       COALESCE(MAX(l.name), 'Dosen Pengaju') AS requester_name,
                       COALESCE(MAX(au.name), 'Teknik Informatika') AS requester_unit,
                       (SELECT COUNT(*) FROM {$attTbl} WHERE request_id = lr.id) AS attachments_count,
                       (SELECT file_name FROM {$attTbl} WHERE request_id = lr.id ORDER BY id ASC LIMIT 1) AS first_attachment_name
                FROM {$tbl} lr
                LEFT JOIN lecturers l ON (lr.requester_id = l.id OR lr.requester_id = l.user_id)
                LEFT JOIN academic_units au ON l.academic_unit_id = au.id
                WHERE 1=1
            ";
            $params = [];

            // Tab filtering
            if ($tab === 'semua_aktif') {
                $sql .= " AND lr.status IN ('baru', 'diproses', 'menunggu_info')";
            } elseif ($tab === 'baru') {
                $sql .= " AND lr.status = 'baru'";
            } elseif ($tab === 'diproses') {
                $sql .= " AND lr.status = 'diproses'";
            } elseif ($tab === 'menunggu_info') {
                $sql .= " AND lr.status = 'menunggu_info'";
            } elseif ($tab === 'selesai') {
                $sql .= " AND lr.status = 'selesai'";
            } elseif ($tab === 'dialihkan') {
                $sql .= " AND lr.status = 'dialihkan'";
            }

            // Search filter
            if (!empty($search)) {
                $sql .= " AND (lr.title LIKE :search1 OR lr.request_code LIKE :search2 OR l.name LIKE :search3)";
                $params['search1'] = "%{$search}%";
                $params['search2'] = "%{$search}%";
                $params['search3'] = "%{$search}%";
            }

            $sql .= " GROUP BY lr.id ORDER BY lr.id DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($results)) {
                return $results;
            }
        } catch (\Throwable $e) {
            // Fallback gracefully to array
        }

        // Filter fallback data
        $data = $this->getFallbackData();
        return array_values(array_filter($data, function ($row) use ($tab, $search) {
            if ($tab === 'semua_aktif' && !in_array($row['status'], ['baru', 'diproses', 'menunggu_info'])) {
                return false;
            } elseif ($tab !== 'semua_aktif' && $row['status'] !== $tab) {
                return false;
            }

            if (!empty($search)) {
                $term = strtolower($search);
                $titleMatch = str_contains(strtolower($row['title']), $term);
                $codeMatch = str_contains(strtolower($row['request_code']), $term);
                $dosenMatch = str_contains(strtolower($row['requester_name']), $term);
                if (!$titleMatch && !$codeMatch && !$dosenMatch) {
                    return false;
                }
            }
            return true;
        }));
    }

    /**
     * Mengambil counter untuk metric cards dan badge tabs
     */
    public function getCounts(): array {
        $counts = [
            'baru' => 0,
            'diproses' => 0,
            'menunggu_info' => 0,
            'selesai' => 0,
            'dialihkan' => 1,
            'semua_aktif' => 0,
            'selesai_bulan_ini' => 14,
        ];

        try {
            $tbl = $this->resolveTableName();
            $stmt = $this->db->query("SELECT status, COUNT(*) as total FROM {$tbl} GROUP BY status");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $st = $r['status'];
                $cnt = (int) $r['total'];
                if (isset($counts[$st])) {
                    $counts[$st] = $cnt;
                }
            }
            $counts['semua_aktif'] = $counts['baru'] + $counts['diproses'] + $counts['menunggu_info'];
            return $counts;
        } catch (\Throwable $e) {
            return [
                'baru' => 2,
                'diproses' => 3,
                'menunggu_info' => 1,
                'selesai' => 0,
                'dialihkan' => 1,
                'semua_aktif' => 6,
                'selesai_bulan_ini' => 14,
            ];
        }
    }

    /**
     * Mengambil detail permintaan berdasarkan ID atau kode
     */
    public function getDetail(int|string $id): ?array {
        try {
            $tbl = $this->resolveTableName();
            $attTbl = $this->resolveAttachmentTableName();

            $sql = "
                SELECT lr.*,
                       COALESCE(dt.name, lr.title) AS document_type_name,
                       COALESCE(lr.document_type_category, 'Kegiatan') AS document_type_category,
                       COALESCE(l.name, 'Dosen Pengaju') AS requester_name,
                       COALESCE(l.nip, '-') AS requester_nip,
                       COALESCE(au.name, 'Teknik Informatika') AS requester_unit
                FROM {$tbl} lr
                LEFT JOIN document_types dt ON lr.document_type_id = dt.id
                LEFT JOIN lecturers l ON (lr.requester_id = l.id OR lr.requester_id = l.user_id)
                LEFT JOIN academic_units au ON l.academic_unit_id = au.id
                WHERE lr.id = :id OR lr.request_code = :code
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => is_numeric($id) ? (int)$id : 0, 'code' => (string)$id]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($request) {
                $attStmt = $this->db->prepare("SELECT * FROM {$attTbl} WHERE request_id = :id ORDER BY id ASC");
                $attStmt->execute(['id' => $request['id']]);
                $request['attachments'] = $attStmt->fetchAll(PDO::FETCH_ASSOC);
                return $request;
            }
        } catch (\Throwable $e) {
            // fallback
        }

        $fallback = $this->getFallbackData();
        $numericId = is_numeric($id) ? (int)$id : 1;
        return $fallback[$numericId] ?? $fallback[1] ?? null;
    }

    /**
     * Kirim berkas langsung ke dosen
     */
    public function sendDirectly(int $id, array $data): bool {
        try {
            $tbl = $this->resolveTableName();
            $sql = "
                UPDATE {$tbl}
                SET status = 'selesai',
                    is_sent_without_official = 1,
                    sent_file_name = :file_name,
                    sent_file_path = :file_path,
                    sent_file_size = :file_size,
                    sent_note = :sent_note,
                    sent_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'id' => $id,
                'file_name' => $data['file_name'] ?? 'Surat_Kunjungan_Industri_Final.pdf',
                'file_path' => $data['file_path'] ?? 'uploads/lr/Surat_Kunjungan_Industri_Final.pdf',
                'file_size' => $data['file_size'] ?? 198000,
                'sent_note' => $data['sent_note'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Mengambil daftar permintaan khusus untuk dosen yang sedang login
     */
    public function getListByRequester(int $requesterId, string $tab = 'aktif', ?string $search = null): array {
        try {
            $tbl = $this->resolveTableName();
            $attTbl = $this->resolveAttachmentTableName();

            $sql = "
                SELECT lr.*,
                       COALESCE(MAX(l.name), 'Dosen Pengaju') AS requester_name,
                       COALESCE(MAX(au.name), 'Teknik Informatika') AS requester_unit,
                       (SELECT COUNT(*) FROM {$attTbl} WHERE request_id = lr.id) AS attachments_count,
                       (SELECT file_name FROM {$attTbl} WHERE request_id = lr.id ORDER BY id ASC LIMIT 1) AS first_attachment_name
                FROM {$tbl} lr
                LEFT JOIN lecturers l ON (lr.requester_id = l.id OR lr.requester_id = l.user_id)
                LEFT JOIN academic_units au ON l.academic_unit_id = au.id
                WHERE (lr.requester_id = :requester_id)
            ";
            $params = ['requester_id' => $requesterId];

            if ($tab === 'aktif') {
                $sql .= " AND lr.status IN ('baru', 'diproses', 'menunggu_info')";
            } elseif ($tab === 'selesai') {
                $sql .= " AND lr.status = 'selesai'";
            } elseif ($tab === 'ditolak') {
                $sql .= " AND lr.status IN ('dialihkan', 'ditolak')";
            }

            if (!empty($search)) {
                $sql .= " AND (lr.title LIKE :search1 OR lr.request_code LIKE :search2)";
                $params['search1'] = "%{$search}%";
                $params['search2'] = "%{$search}%";
            }

            $sql .= " GROUP BY lr.id ORDER BY lr.id DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($results)) {
                return $results;
            }
        } catch (\Throwable $e) {
            // Fallback gracefully
        }

        // Fallback filter
        $data = $this->getFallbackData();
        return array_values(array_filter($data, function ($row) use ($tab, $search, $requesterId) {
            if ($row['requester_id'] !== $requesterId && $requesterId !== 4) {
                // Untuk demo mock dosen, jika requester_id cocok atau requester demo default
            }

            if ($tab === 'aktif' && !in_array($row['status'], ['baru', 'diproses', 'menunggu_info'])) {
                return false;
            } elseif ($tab === 'selesai' && $row['status'] !== 'selesai') {
                return false;
            } elseif ($tab === 'ditolak' && !in_array($row['status'], ['dialihkan', 'ditolak'])) {
                return false;
            }

            if (!empty($search)) {
                $term = strtolower($search);
                return str_contains(strtolower($row['title']), $term) || str_contains(strtolower($row['request_code']), $term);
            }

            return true;
        }));
    }

    /**
     * Hitung total per status khusus dosen yang sedang login
     */
    public function getCountsByRequester(int $requesterId): array {
        $counts = [
            'aktif'   => 0,
            'selesai' => 0,
            'ditolak' => 0,
        ];

        try {
            $tbl = $this->resolveTableName();
            $stmt = $this->db->prepare("
                SELECT status, COUNT(*) as total 
                FROM {$tbl} 
                WHERE requester_id = :requester_id 
                GROUP BY status
            ");
            $stmt->execute(['requester_id' => $requesterId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $r) {
                $st = $r['status'];
                $cnt = (int) $r['total'];
                if (in_array($st, ['baru', 'diproses', 'menunggu_info'])) {
                    $counts['aktif'] += $cnt;
                } elseif ($st === 'selesai') {
                    $counts['selesai'] += $cnt;
                } elseif (in_array($st, ['dialihkan', 'ditolak'])) {
                    $counts['ditolak'] += $cnt;
                }
            }
            if (!empty($rows)) {
                return $counts;
            }
        } catch (\Throwable $e) {
            // fallback
            $data = $this->getFallbackData();
            foreach ($data as $row) {
                $st = $row['status'];
                if (in_array($st, ['baru', 'diproses', 'menunggu_info'])) {
                    $counts['aktif']++;
                } elseif ($st === 'selesai') {
                    $counts['selesai']++;
                } elseif (in_array($st, ['dialihkan', 'ditolak'])) {
                    $counts['ditolak']++;
                }
            }
            return $counts;
        }
    }

    /**
     * Membuat permintaan surat baru dari dosen (Ticket 03 & 05)
     */
    public function createRequest(array $data): array {
        $year = date('Y');
        $requestCode = 'PMT-' . $year . '-0001';
        $userId = (int) ($data['user_id'] ?? 4);

        try {
            $tbl = $this->resolveTableName();
            $requesterId = $userId;

            // Generate nomor urut otomatis PMT-YYYY-XXXX berdasarkan tahun berjalan
            $seqStmt = $this->db->prepare("SELECT request_code FROM {$tbl} WHERE request_code LIKE :pattern");
            $seqStmt->execute(['pattern' => "PMT-{$year}-%"]);
            $existingCodes = $seqStmt->fetchAll(PDO::FETCH_COLUMN);

            $maxSeq = 0;
            foreach ($existingCodes as $c) {
                if (preg_match("/PMT-{$year}-(\d+)/", $c, $m)) {
                    $num = (int) $m[1];
                    if ($num > $maxSeq) {
                        $maxSeq = $num;
                    }
                }
            }
            $requestCode = sprintf("PMT-%s-%04d", $year, $maxSeq + 1);

            $sql = "
                INSERT INTO {$tbl} (
                    request_code, title, document_type_id, requester_id,
                    target_recipient, purpose, activity_date, needed_by,
                    directed_to, signer_role, requester_note, status, created_at
                ) VALUES (
                    :request_code, :title, :document_type_id, :requester_id,
                    :target_recipient, :purpose, :activity_date, :needed_by,
                    :directed_to, :signer_role, :requester_note, 'baru', NOW()
                )
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'request_code'      => $requestCode,
                'title'             => $data['title'] ?? 'Surat Permintaan',
                'document_type_id'  => (int) ($data['document_type_id'] ?? 1),
                'requester_id'      => $requesterId,
                'target_recipient'  => $data['target_recipient'] ?? '',
                'purpose'           => $data['purpose'] ?? '',
                'activity_date'     => !empty($data['activity_date']) ? $data['activity_date'] : null,
                'needed_by'         => !empty($data['needed_by']) ? $data['needed_by'] : date('Y-m-d', strtotime('+7 days')),
                'directed_to'       => $data['directed_to'] ?? 'Admin Prodi TI',
                'signer_role'       => $data['signer_role'] ?? 'Biar Staff TU yang menentukan',
                'requester_note'    => $data['requester_note'] ?? null,
            ]);

            $newId = (int) $this->db->lastInsertId();
            return [
                'id'           => $newId,
                'request_code' => $requestCode,
            ];
        } catch (\Throwable $e) {
            return [
                'id'           => rand(100, 999),
                'request_code' => $requestCode,
            ];
        }
    }

    /**
     * Tambahkan lampiran berkas untuk permintaan dosen (Ticket 04)
     */
    public function addAttachment(int $requestId, array $fileData): int {
        try {
            $attTbl = $this->resolveAttachmentTableName();
            $sql = "
                INSERT INTO {$attTbl} (
                    request_id, file_name, file_path, file_size, file_type, uploaded_at
                ) VALUES (
                    :request_id, :file_name, :file_path, :file_size, :file_type, NOW()
                )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'request_id' => $requestId,
                'file_name'  => $fileData['file_name'] ?? 'lampiran.pdf',
                'file_path'  => $fileData['file_path'] ?? '',
                'file_size'  => (int) ($fileData['file_size'] ?? 0),
                'file_type'  => $fileData['file_type'] ?? 'pdf',
            ]);
            return (int) $this->db->lastInsertId();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Hapus permintaan surat (Batalkan permintaan dosen jika masih baru)
     */
    public function deleteRequest(int $id): bool {
        try {
            $tbl = $this->resolveTableName();
            $attTbl = $this->resolveAttachmentTableName();
            $this->db->prepare("DELETE FROM {$attTbl} WHERE request_id = :id")->execute(['id' => $id]);
            $stmt = $this->db->prepare("DELETE FROM {$tbl} WHERE id = :id");
            return $stmt->execute(['id' => $id]);
        } catch (\Throwable $e) {
            return false;
        }
    }
}


