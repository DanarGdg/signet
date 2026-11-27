<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class Archive extends Model {
    protected string $table = 'v_buku_besar_arsip';

    /**
     * Membangun klausa WHERE dan parameter filter untuk query arsip.
     *
     * @return array{where: string, params: array<string, mixed>}
     */
    private function buildFilterWhere(
        string $tab = 'semua',
        ?string $search = null,
        ?string $year = '2026',
        ?string $docType = 'semua',
        ?string $prodi = 'semua'
    ): array {
        $where = " WHERE 1=1";
        $params = [];

        // 1. Tab filter
        if ($tab === 'selesai') {
            $where .= " AND a.document_status = 'signed'";
        } elseif ($tab === 'dibatalkan') {
            $where .= " AND a.document_status IN ('rejected', 'withdrawn')";
        } elseif ($tab === 'menunggu_ttd') {
            $where .= " AND a.document_status = 'waiting_signature'";
        }

        // 2. Year filter
        if (!empty($year) && $year !== 'semua') {
            $where .= " AND a.letter_year = :year";
            $params['year'] = (int) $year;
        }

        // 3. Document Type filter
        if (!empty($docType) && $docType !== 'semua') {
            $docLower = strtolower($docType);
            if ($docLower === 'keterangan') {
                $where .= " AND (LOWER(a.document_title) LIKE '%keterangan%' OR LOWER(a.document_type_name) LIKE '%keterangan%')";
            } elseif ($docLower === 'pengantar') {
                $where .= " AND (LOWER(a.document_title) LIKE '%pengantar%' OR LOWER(a.document_type_name) LIKE '%pengantar%')";
            } elseif ($docLower === 'rekomendasi') {
                $where .= " AND (LOWER(a.document_title) LIKE '%rekomendasi%' OR LOWER(a.document_type_name) LIKE '%rekomendasi%')";
            } elseif ($docLower === 'mbkm') {
                $where .= " AND (LOWER(a.document_title) LIKE '%mbkm%' OR LOWER(a.document_type_name) LIKE '%mbkm%')";
            } elseif ($docLower === 'internal') {
                $where .= " AND (LOWER(a.document_title) LIKE '%laboratorium%' OR LOWER(a.document_title) LIKE '%peminjaman%' OR LOWER(a.document_type_category) = 'internal')";
            } elseif ($docLower === 'akademik') {
                $where .= " AND (LOWER(a.document_title) LIKE '%lulus%' OR LOWER(a.document_type_category) = 'akademik')";
            } else {
                $where .= " AND LOWER(CONCAT_WS(' ', a.document_title, a.document_type_name)) LIKE :docType";
                $params['docType'] = '%' . $docLower . '%';
            }
        }

        // 4. Academic Unit / Prodi filter
        if (!empty($prodi) && $prodi !== 'semua') {
            $prodiLower = strtolower($prodi);
            if ($prodiLower === 'ti') {
                $where .= " AND (a.academic_unit_code = 'TI' OR LOWER(a.academic_unit_name) LIKE '%informatika%')";
            } elseif ($prodiLower === 'tmd') {
                $where .= " AND (a.academic_unit_code = 'TMD' OR LOWER(a.academic_unit_name) LIKE '%multimedia%')";
            } elseif ($prodiLower === 'rks') {
                $where .= " AND (a.academic_unit_code = 'RKS' OR LOWER(a.academic_unit_name) LIKE '%keamanan%')";
            } else {
                $where .= " AND LOWER(CONCAT_WS(' ', a.academic_unit_name, a.academic_unit_code)) LIKE :prodi";
                $params['prodi'] = '%' . $prodiLower . '%';
            }
        }

        // 5. Search keyword filter
        if (!empty($search)) {
            $where .= " AND LOWER(CONCAT_WS(' ', a.document_title, a.letter_number, a.submission_code, a.applicant_name, a.applicant_identifier, a.document_subject)) LIKE :search";
            $params['search'] = '%' . strtolower($search) . '%';
        }

        return ['where' => $where, 'params' => $params];
    }

    /**
     * Menghitung total arsip surat berdasarkan filter aktif untuk paginasi server.
     */
    public function countArchives(
        string $tab = 'semua',
        ?string $search = null,
        ?string $year = '2026',
        ?string $docType = 'semua',
        ?string $prodi = 'semua'
    ): int {
        $filter = $this->buildFilterWhere($tab, $search, $year, $docType, $prodi);
        $sql = "SELECT COUNT(*) FROM {$this->table} a" . $filter['where'];
        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil daftar arsip surat berdasarkan filter yang aktif dari database view v_buku_besar_arsip
     */
    public function getArchives(
        string $tab = 'semua',
        ?string $search = null,
        ?string $year = '2026',
        ?string $docType = 'semua',
        ?string $prodi = 'semua',
        ?int $limit = null,
        int $offset = 0
    ): array {
        $filter = $this->buildFilterWhere($tab, $search, $year, $docType, $prodi);
        $sql = "SELECT a.*, stu.class_name, stu.semester 
                FROM {$this->table} a
                LEFT JOIN students stu ON a.applicant_user_id = stu.user_id AND a.applicant_type = 'mahasiswa'"
            . $filter['where']
            . " ORDER BY a.letter_year DESC, a.sequence_number DESC, a.finalized_at DESC, a.document_id DESC";

        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . max(0, (int) $offset);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn($row) => $this->formatArchiveRow($row), $rows);
    }

    /**
     * Menghitung metrik ringkasan kartu dan tab arsip dari database v2
     */
    public function getCounts(
        ?string $year = '2026',
        ?string $docType = 'semua',
        ?string $prodi = 'semua',
        ?string $search = null
    ): array {
        // Tab counts dihitung berdasarkan filter dropdown/search aktif
        $tabSemua = $this->countArchives('semua', $search, $year, $docType, $prodi);
        $tabMenunggu = $this->countArchives('menunggu_ttd', $search, $year, $docType, $prodi);
        $tabSelesai = $this->countArchives('selesai', $search, $year, $docType, $prodi);
        $tabDibatalkan = $this->countArchives('dibatalkan', $search, $year, $docType, $prodi);

        // Card statistics (berdasarkan filter tahun aktif)
        $yearFilter = (!empty($year) && $year !== 'semua') ? (int)$year : null;

        $totalSql = "SELECT COUNT(*) FROM {$this->table}";
        $monthSql = "SELECT COUNT(*) FROM {$this->table} WHERE (MONTH(finalized_at) = MONTH(CURRENT_DATE()) AND YEAR(finalized_at) = YEAR(CURRENT_DATE())) OR (finalized_at IS NULL AND MONTH(submitted_at) = MONTH(CURRENT_DATE()) AND YEAR(submitted_at) = YEAR(CURRENT_DATE()))";
        $cancelSql = "SELECT COUNT(*) FROM {$this->table} WHERE document_status IN ('rejected', 'withdrawn')";
        $waitingSql = "SELECT COUNT(*) FROM {$this->table} WHERE document_status = 'waiting_signature'";

        $params = [];
        if ($yearFilter !== null) {
            $totalSql .= " WHERE letter_year = :year";
            $monthSql .= " AND letter_year = :year";
            $cancelSql .= " AND letter_year = :year";
            $waitingSql .= " AND letter_year = :year";
            $params['year'] = $yearFilter;
        }

        $stmtTotal = $this->db->prepare($totalSql);
        $stmtTotal->execute($params);
        $totalSurat = (int)$stmtTotal->fetchColumn();

        $stmtMonth = $this->db->prepare($monthSql);
        $stmtMonth->execute($params);
        $bulanIni = (int)$stmtMonth->fetchColumn();

        $stmtCancel = $this->db->prepare($cancelSql);
        $stmtCancel->execute($params);
        $dibatalkan = (int)$stmtCancel->fetchColumn();

        $stmtWaiting = $this->db->prepare($waitingSql);
        $stmtWaiting->execute($params);
        $menungguTtd = (int)$stmtWaiting->fetchColumn();

        return [
            'total_surat'      => $totalSurat,
            'bulan_ini'        => $bulanIni,
            'menunggu_ttd'     => $menungguTtd,
            'dibatalkan'       => $dibatalkan,
            'tab_semua'        => $tabSemua,
            'tab_menunggu_ttd' => $tabMenunggu,
            'tab_selesai'      => $tabSelesai,
            'tab_dibatalkan'   => $tabDibatalkan,
        ];
    }

    /**
     * Mengambil rincian arsip surat untuk panel drawer
     */
    public function getDetail(int|string $id): ?array {
        $docId = (int)$id;

        // 1. Ambil proyeksi utama dari v_buku_besar_arsip digabung dengan data mahasiswa
        $stmt = $this->db->prepare("
            SELECT a.*, stu.class_name, stu.semester 
            FROM {$this->table} a
            LEFT JOIN students stu ON a.applicant_user_id = stu.user_id AND a.applicant_type = 'mahasiswa'
            WHERE a.document_id = :id 
            LIMIT 1
        ");
        $stmt->execute(['id' => $docId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Jika dokumen belum masuk status final atau query view tidak menemukan, fallback ke tabel documents langsung
        if (!$row) {
            $stmtFallback = $this->db->prepare("
                SELECT 
                    d.id AS document_id,
                    d.submission_code,
                    COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
                    ln.sequence_number,
                    COALESCE(ln.year, YEAR(d.created_at)) AS letter_year,
                    d.title AS document_title,
                    d.subject AS document_subject,
                    dt.name AS document_type_name,
                    dt.category AS document_type_category,
                    d.applicant_type,
                    d.applicant_user_id,
                    stu.class_name,
                    stu.semester,
                    CASE 
                        WHEN d.applicant_type = 'mahasiswa' THEN stu.name
                        WHEN d.applicant_type = 'dosen' THEN lect.name
                        WHEN d.applicant_type = 'unit_internal' THEN au_doc.name
                        ELSE COALESCE(stu.name, lect.name, creator.email)
                    END AS applicant_name,
                    CASE 
                        WHEN d.applicant_type = 'mahasiswa' THEN stu.nim
                        WHEN d.applicant_type = 'dosen' THEN lect.nip
                        ELSE '-'
                    END AS applicant_identifier,
                    au_doc.name AS academic_unit_name,
                    au_doc.code AS academic_unit_code,
                    d.route_type,
                    d.status AS document_status,
                    d.file_path,
                    signer_u.name AS final_signer_name,
                    signer_u.nip AS final_signer_nip,
                    sig.signed_at AS finalized_at,
                    ln.allocated_at,
                    d.rejection_reason,
                    d.created_at AS submitted_at,
                    d.updated_at
                FROM documents d
                LEFT JOIN document_types dt ON d.document_type_id = dt.id
                LEFT JOIN academic_units au_doc ON d.applicant_academic_unit_id = au_doc.id
                LEFT JOIN users creator ON d.created_by = creator.id
                LEFT JOIN students stu ON d.applicant_user_id = stu.user_id
                LEFT JOIN lecturers lect ON d.applicant_user_id = lect.user_id
                LEFT JOIN letter_numbers ln ON ln.document_id = d.id
                LEFT JOIN (
                    SELECT s1.document_id, s1.user_id, s1.signed_at, l.name, l.nip
                    FROM signatures s1
                    JOIN lecturers l ON s1.user_id = l.user_id
                    WHERE s1.id = (
                        SELECT MAX(s2.id) 
                        FROM signatures s2 
                        WHERE s2.document_id = s1.document_id
                    )
                ) signer_u ON signer_u.document_id = d.id
                LEFT JOIN signatures sig ON sig.document_id = d.id AND sig.signature_type = 'digital'
                WHERE d.id = :id
                LIMIT 1
            ");
            $stmtFallback->execute(['id' => $docId]);
            $row = $stmtFallback->fetch(PDO::FETCH_ASSOC);
        }

        if (!$row) {
            return null;
        }

        $formatted = $this->formatArchiveRow($row);

        // 2. Ambil riwayat kronologis tahapan verifikasi / tanda tangan
        $stmtSteps = $this->db->prepare("
            SELECT das.*, 
                   COALESCE(l.name, s.name, u.email, das.role_label) AS approver_name
            FROM document_approval_steps das
            LEFT JOIN users u ON das.approver_user_id = u.id
            LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
            LEFT JOIN staff s ON das.approver_user_id = s.user_id
            WHERE das.document_id = :doc_id
            ORDER BY das.step_order ASC
        ");
        $stmtSteps->execute(['doc_id' => $docId]);
        $steps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);

        $timeline = [];

        // Tahap Diajukan
        $subDate = !empty($row['submitted_at']) ? date('j M Y, H.i', strtotime($row['submitted_at'])) : '-';
        $timeline[] = [
            'title'  => 'Diajukan',
            'desc'   => ($row['applicant_name'] ?? 'Pemohon') . ' · ' . $subDate,
            'status' => 'done',
        ];

        // Tahapan Pemeriksaan & Approval
        if (!empty($steps)) {
            $hasStaffTuStep = false;
            foreach ($steps as $s) {
                if ($s['role_type'] === 'staff_tu' || (int)$s['step_order'] === 0) {
                    $hasStaffTuStep = true;
                    break;
                }
            }

            // Jika belum ada record eksplisit staff_tu tapi dokumen sudah masuk proses verifikasi/selesai
            if (!$hasStaffTuStep && $row['document_status'] !== 'checking_staff' && $row['document_status'] !== 'draft') {
                $timeline[] = [
                    'title'  => 'Diperiksa TU',
                    'desc'   => $formatted['checked_by'] . ' · Pemeriksaan berkas',
                    'status' => 'done',
                ];
            }

            foreach ($steps as $step) {
                // Tampilkan langkah staff_tu
                if (($step['role_type'] === 'staff_tu' || (int)$step['step_order'] === 0) && $hasStaffTuStep) {
                    $timeText = !empty($step['action_at']) ? ' · ' . date('j M Y, H.i', strtotime($step['action_at'])) : '';
                    $noteText = !empty($step['decision_note']) ? ' · "' . $step['decision_note'] . '"' : '';
                    $timeline[] = [
                        'title'  => 'Diperiksa TU',
                        'desc'   => ($step['approver_name'] ?? $formatted['checked_by']) . ' · Pemeriksaan berkas' . $timeText . $noteText,
                        'status' => 'done',
                    ];
                    continue;
                }

                $actLabel = ($step['action_type'] === 'sign') ? 'Tanda Tangan' : 'Verifikasi/ACC';
                $timeText = !empty($step['action_at']) ? ' · ' . date('j M Y, H.i', strtotime($step['action_at'])) : '';
                $noteText = !empty($step['decision_note']) ? ' · "' . $step['decision_note'] . '"' : '';

                $stepStatus = match ($step['status']) {
                    'approved'    => 'done',
                    'rejected'    => 'rejected',
                    'in_progress' => 'current',
                    default       => 'pending',
                };

                // Jika dokumen menunggu ttd dan langkah ini sign pending, set sebagai status aktif 'current'
                if ($row['document_status'] === 'waiting_signature' && $step['action_type'] === 'sign' && $step['status'] === 'pending') {
                    $stepStatus = 'current';
                }

                $timeline[] = [
                    'title'  => $step['role_label'] ?: ucfirst($step['role_type'] ?? 'Pemeriksa'),
                    'desc'   => ($step['approver_name'] ?? 'Pemeriksa') . ' · ' . $actLabel . $timeText . $noteText,
                    'status' => $stepStatus,
                ];
            }
        } else {
            // Dokumen riwayat lama tanpa document_approval_steps: Reconstruct from signatures table & staff TU!
            $timeline[] = [
                'title'  => 'Diperiksa TU',
                'desc'   => $formatted['checked_by'] . ' · Pemeriksaan berkas',
                'status' => 'done',
            ];

            $stmtSigs = $this->db->prepare("
                SELECT sig.*, 
                       COALESCE(l.name, s.name, u.email, 'Penandatangan') AS signer_name,
                       (
                           SELECT p.name 
                           FROM positions p 
                           WHERE p.lecturer_id = l.id 
                           LIMIT 1
                       ) AS position_name
                FROM signatures sig
                LEFT JOIN users u ON sig.user_id = u.id
                LEFT JOIN lecturers l ON sig.user_id = l.user_id
                LEFT JOIN staff s ON sig.user_id = s.user_id
                WHERE sig.document_id = :doc_id
                ORDER BY sig.signed_at ASC
            ");
            $stmtSigs->execute(['doc_id' => $docId]);
            $signatures = $stmtSigs->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($signatures)) {
                foreach ($signatures as $sig) {
                    $sigTitle = $sig['position_name'] ?: ($sig['signature_type'] === 'self_sign' ? 'Tanda Tangan Mandiri' : 'Penandatangan');
                    $sigDate = !empty($sig['signed_at']) ? ' · ' . date('j M Y, H.i', strtotime($sig['signed_at'])) : '';
                    $timeline[] = [
                        'title'  => $sigTitle,
                        'desc'   => $sig['signer_name'] . ' · Tanda Tangan' . $sigDate,
                        'status' => 'done',
                    ];
                }
            } elseif ($row['document_status'] === 'signed') {
                $signerName = $row['final_signer_name'] ?? 'Pejabat Penandatangan';
                $finDate = !empty($row['finalized_at']) ? ' · ' . date('j M Y, H.i', strtotime($row['finalized_at'])) : '';
                $timeline[] = [
                    'title'  => 'Penandatangan',
                    'desc'   => $signerName . ' · Tanda Tangan' . $finDate,
                    'status' => 'done',
                ];
            }
        }

        // Tahap Akhir
        if ($row['document_status'] === 'signed') {
            $finDate = !empty($row['finalized_at']) 
                ? date('j M Y, H.i', strtotime($row['finalized_at'])) 
                : (!empty($row['updated_at']) ? date('j M Y, H.i', strtotime($row['updated_at'])) : '-');
            $timeline[] = [
                'title'  => 'Selesai',
                'desc'   => $finDate,
                'status' => 'done',
            ];
        } elseif (in_array($row['document_status'], ['rejected', 'withdrawn'], true)) {
            $timeline[] = [
                'title'  => 'Dibatalkan',
                'desc'   => ($formatted['cancel_reason'] ?: 'Pengajuan ditolak/dibatalkan') . (!empty($formatted['cancelled_at']) ? ' · ' . $formatted['cancelled_at'] : ''),
                'status' => 'rejected',
            ];
        }

        $formatted['timeline'] = $timeline;
        $formatted['final_signer_name'] = $row['final_signer_name'] ?? null;
        $formatted['final_signer_nip'] = $row['final_signer_nip'] ?? null;
        $formatted['finalized_at'] = $row['finalized_at'] ?? null;
        $formatted['allocated_at'] = $row['allocated_at'] ?? null;
        $formatted['sequence_number'] = $row['sequence_number'] ?? null;

        return $formatted;
    }

    /**
     * Memetakan baris v_buku_besar_arsip ke bentuk data yang presisi untuk tampilan index & drawer
     */
    private function formatArchiveRow(array $row): array {
        $status = match ($row['document_status']) {
            'signed'            => 'selesai',
            'waiting_signature' => 'menunggu_ttd',
            'rejected',
            'withdrawn'         => 'dibatalkan',
            default             => 'selesai',
        };

        $statusLabel = match ($row['document_status']) {
            'signed'            => 'Selesai',
            'waiting_signature' => 'Menunggu TTD',
            'rejected'          => 'Dibatalkan',
            'withdrawn'         => 'Ditarik',
            default             => ucfirst($row['document_status'] ?? ''),
        };

        $formattedPublishedAt = null;
        if (!empty($row['finalized_at'])) {
            $formattedPublishedAt = date('j F Y', strtotime($row['finalized_at']));
        } elseif (!empty($row['allocated_at'])) {
            $formattedPublishedAt = date('j F Y', strtotime($row['allocated_at']));
        }

        $signers = [];
        if (!empty($row['final_signer_name'])) {
            $signers[] = $row['final_signer_name'];
        } else {
            $signers[] = 'Staff TU';
        }

        $fileName = !empty($row['file_path']) ? basename($row['file_path']) : 'dokumen.pdf';
        $fileSize = '0 KB';
        if (!empty($row['file_path'])) {
            $fullPath = BASE_PATH . '/public/' . ltrim($row['file_path'], '/');
            if (!file_exists($fullPath)) {
                $fullPath = BASE_PATH . '/' . ltrim($row['file_path'], '/');
            }
            if (file_exists($fullPath)) {
                $bytes = filesize($fullPath);
                $fileSize = round($bytes / 1024) . ' KB';
            }
        }
        if ($fileSize === '0 KB' && !empty($row['document_id'])) {
            $stmtVer = $this->db->prepare("SELECT file_size, file_path FROM document_versions WHERE document_id = :doc_id ORDER BY version_number DESC LIMIT 1");
            $stmtVer->execute(['doc_id' => (int)$row['document_id']]);
            $ver = $stmtVer->fetch(PDO::FETCH_ASSOC);
            if ($ver) {
                if (!empty($ver['file_size'])) {
                    $fileSize = round($ver['file_size'] / 1024) . ' KB';
                }
                if (!empty($ver['file_path']) && $fileName === 'dokumen.pdf') {
                    $fileName = basename($ver['file_path']);
                }
            }
        }

        $numberTakenInfo = '-';
        if (!empty($row['allocated_at'])) {
            $numberTakenInfo = date('j F Y', strtotime($row['allocated_at'])) . ' WIB oleh sistem';
        } elseif ($row['document_status'] === 'waiting_signature') {
            $numberTakenInfo = 'Menunggu penyelesaian tanda tangan';
        } elseif (in_array($row['document_status'], ['rejected', 'withdrawn'], true)) {
            $numberTakenInfo = 'Tidak dialokasikan (Dokumen dibatalkan)';
        } elseif (!empty($row['letter_number']) && $row['letter_number'] !== '-') {
            $numberTakenInfo = 'Tercatat di sistem';
        }

        // Resolusi Kelas & Semester riil (Eager loaded dari view v_buku_besar_arsip)
        $classSmt = '-';
        if (($row['applicant_type'] ?? '') === 'mahasiswa') {
            if (!empty($row['class_name'])) {
                $classSmt = (string)$row['class_name'];
            } else {
                $classSmt = 'Mahasiswa';
            }
        } elseif (($row['applicant_type'] ?? '') === 'dosen') {
            $classSmt = 'Dosen';
        } elseif (($row['applicant_type'] ?? '') === 'unit_internal') {
            $classSmt = 'Unit Internal';
        }

        // Resolusi Nama Staff TU Pemeriksa Awal (Eager loaded dari view v_buku_besar_arsip)
        $checkedBy = !empty($row['initial_checked_by']) ? $row['initial_checked_by'] : null;
        if (empty($checkedBy) && !empty($row['document_id'])) {
            $stmtCheckTu = $this->db->prepare("
                SELECT COALESCE(s.name, u.email, das.role_label) AS staff_name
                FROM document_approval_steps das
                LEFT JOIN users u ON das.approver_user_id = u.id
                LEFT JOIN staff s ON das.approver_user_id = s.user_id
                WHERE das.document_id = :doc_id 
                  AND (das.role_type = 'staff_tu' OR das.step_order = 0)
                LIMIT 1
            ");
            $stmtCheckTu->execute(['doc_id' => (int)$row['document_id']]);
            $tuStep = $stmtCheckTu->fetch(PDO::FETCH_ASSOC);
            if (!empty($tuStep['staff_name'])) {
                $checkedBy = $tuStep['staff_name'];
            } else {
                $stmtUnitStaff = $this->db->prepare("
                    SELECT s.name 
                    FROM staff s 
                    JOIN documents d ON d.applicant_academic_unit_id = s.academic_unit_id 
                    WHERE d.id = :doc_id 
                    LIMIT 1
                ");
                $stmtUnitStaff->execute(['doc_id' => (int)$row['document_id']]);
                $unitStaff = $stmtUnitStaff->fetch(PDO::FETCH_ASSOC);
                if (!empty($unitStaff['name'])) {
                    $checkedBy = $unitStaff['name'];
                }
            }
        }

        if (empty($checkedBy)) {
            $stmtDefStaff = $this->db->query("SELECT name FROM staff ORDER BY id ASC LIMIT 1");
            $defStaff = $stmtDefStaff->fetch(PDO::FETCH_ASSOC);
            $checkedBy = $defStaff['name'] ?? 'Staff TU';
        }

        // Resolusi Data Pembatalan / Penolakan
        $cancelledBy = null;
        $cancelledAt = null;
        $cancelReason = $row['rejection_reason'] ?? null;

        if (in_array($row['document_status'], ['rejected', 'withdrawn'], true)) {
            if ($row['document_status'] === 'withdrawn') {
                $cancelledBy = $row['applicant_name'] ?? 'Pemohon';
                $cancelledAt = !empty($row['updated_at']) ? date('j M Y', strtotime($row['updated_at'])) : date('j M Y');
                if (empty($cancelReason)) {
                    $cancelReason = 'Ditarik kembali oleh pemohon.';
                }
            } else {
                if (!empty($row['document_id'])) {
                    $stmtRejector = $this->db->prepare("
                        SELECT COALESCE(l.name, s.name, u.email, das.role_label) AS rejector_name, 
                               das.action_at, das.rejection_reason
                        FROM document_approval_steps das
                        LEFT JOIN users u ON das.approver_user_id = u.id
                        LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
                        LEFT JOIN staff s ON das.approver_user_id = s.user_id
                        WHERE das.document_id = :doc_id AND das.status = 'rejected'
                        ORDER BY das.step_order DESC
                        LIMIT 1
                    ");
                    $stmtRejector->execute(['doc_id' => (int)$row['document_id']]);
                    $rej = $stmtRejector->fetch(PDO::FETCH_ASSOC);
                    
                    $cancelledBy = $rej['rejector_name'] ?? $checkedBy;
                    $cancelledAt = !empty($rej['action_at']) 
                        ? date('j M Y', strtotime($rej['action_at'])) 
                        : (!empty($row['updated_at']) ? date('j M Y', strtotime($row['updated_at'])) : date('j M Y'));
                    if (!empty($rej['rejection_reason'])) {
                        $cancelReason = $rej['rejection_reason'];
                    }
                }
                if (empty($cancelledBy)) {
                    $cancelledBy = $checkedBy;
                }
                if (empty($cancelledAt)) {
                    $cancelledAt = !empty($row['updated_at']) ? date('j M Y', strtotime($row['updated_at'])) : date('j M Y');
                }
            }
        }

        $creatorRole = match ($row['applicant_type'] ?? '') {
            'dosen'         => 'Dosen - ' . ($row['academic_unit_code'] ?? 'JTIK'),
            'unit_internal' => 'Unit Internal - ' . ($row['academic_unit_code'] ?? 'JTIK'),
            default         => 'Mahasiswa - ' . ($row['academic_unit_code'] ?? 'TI'),
        };

        return [
            'id'                => (int)$row['document_id'],
            'letter_number'     => $row['letter_number'],
            'year'              => (string)($row['letter_year'] ?? ''),
            'title'             => $row['document_title'],
            'category'          => ucwords(str_replace('_', ' ', $row['document_type_category'] ?? $row['document_type_name'] ?? 'Surat')),
            'subject'           => $row['document_subject'] ?? $row['document_title'],
            'creator_name'      => $row['applicant_name'] ?? 'Pemohon',
            'creator_role'      => $creatorRole,
            'creator_nim'       => $row['applicant_identifier'] ?? '-',
            'class_smt'         => $classSmt,
            'prodi'             => $row['academic_unit_name'] ?? 'Teknik Informatika',
            'checked_by'        => $checkedBy,
            'signers'           => $signers,
            'published_at'      => $formattedPublishedAt,
            'status'            => $status,
            'status_label'      => $statusLabel,
            'cancel_reason'     => $cancelReason,
            'cancelled_by'      => $cancelledBy,
            'cancelled_at'      => $cancelledAt,
            'number_taken_info' => $numberTakenInfo,
            'file_name'         => $fileName,
            'file_size'         => $fileSize,
            'file_path'         => $row['file_path'],
            'download_url'      => base_url('/documents/download/' . $row['document_id']),
            'has_action_btn'    => false,
        ];
    }
}
