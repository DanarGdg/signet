<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Document extends Model {
    protected string $table = 'documents';

    /**
     * Mengambil daftar dokumen terbaru yang diajukan oleh pengguna tertentu.
     */
    public function getRecentByUser(int $userId, int $limit = 5): array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name,
                   staff.name AS assigned_staff_name,
                   signer.name AS target_signer_name,
                   submitter_unit.code AS prodi_code
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            JOIN users submitter ON d.submitted_by = submitter.id
            LEFT JOIN academic_units submitter_unit ON submitter.academic_unit_id = submitter_unit.id
            WHERE d.submitted_by = :user_id
              AND d.route_type IN ('pejabat', 'langsung_dosen')
            ORDER BY d.created_at DESC
            LIMIT :limit
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Mencari dokumen lengkap untuk verifikasi keabsahan berdasarkan kode registrasi / nomor surat / nama file.
     */
    public function findForVerification(string $code): ?array {
        $cleanCode = trim($code);
        if ($cleanCode === '') {
            return null;
        }

        // Variasi kode untuk pencarian fleksibel (misal PNJ-TI-2026-0117-4M8Q -> PNJ/TI/2026/0117)
        $codeNoSuffix = preg_replace('/-[A-Z0-9]{4}$/i', '', $cleanCode);
        $slashCode = str_replace('-', '/', $cleanCode);
        $slashNoSuffix = str_replace('-', '/', $codeNoSuffix);
        $hyphenCode = str_replace('/', '-', $cleanCode);

        $sql = "
            SELECT d.*,
                   dt.name AS document_type_name,
                   dt.category AS document_type_category,
                   sub.name AS submitter_name,
                   sub.nim_nip AS submitter_nim,
                   sub.email AS submitter_email,
                   sub_unit.name AS submitter_unit,
                   signer.name AS signer_name,
                   signer.nim_nip AS signer_nip,
                   signer.role AS signer_role,
                   signer.signature_image AS signer_signature,
                   signer_unit.name AS signer_unit,
                   staff.name AS staff_name
            FROM {$this->table} d
            LEFT JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users sub ON d.submitted_by = sub.id
            LEFT JOIN academic_units sub_unit ON sub.academic_unit_id = sub_unit.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            LEFT JOIN academic_units signer_unit ON signer.academic_unit_id = signer_unit.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            WHERE d.submission_code IN (:c1, :c2, :c3, :c4, :c5)
               OR d.letter_number IN (:c6, :c7, :c8, :c9, :c10)
               OR d.title LIKE :code_like
            ORDER BY d.id DESC
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'c1' => $cleanCode,
            'c2' => $codeNoSuffix,
            'c3' => $slashCode,
            'c4' => $slashNoSuffix,
            'c5' => $hyphenCode,
            'c6' => $cleanCode,
            'c7' => $codeNoSuffix,
            'c8' => $slashCode,
            'c9' => $slashNoSuffix,
            'c10' => $hyphenCode,
            'code_like' => '%' . $cleanCode . '%'
        ]);

        $doc = $stmt->fetch();
        return $doc ?: null;
    }

    /**
     * Mengambil riwayat verifikasi berjenjang untuk dokumen tertentu.
     */
    public function getVerificationSteps(int $documentId): array {
        $sql = "
            SELECT vs.*,
                   u.name AS verifier_name,
                   u.role AS verifier_role,
                   u.nim_nip AS verifier_nip,
                   au.name AS verifier_unit
            FROM verification_steps vs
            JOIN users u ON vs.verifier_id = u.id
            LEFT JOIN academic_units au ON u.academic_unit_id = au.id
            WHERE vs.document_id = :doc_id
            ORDER BY vs.step_order ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil riwayat tanda tangan digital untuk dokumen tertentu.
     */
    public function getSignatures(int $documentId): array {
        $sql = "
            SELECT s.*,
                   u.name AS signer_name,
                   u.role AS signer_role,
                   u.nim_nip AS signer_nip,
                   u.signature_image,
                   au.name AS signer_unit
            FROM signatures s
            JOIN users u ON s.signer_id = u.id
            LEFT JOIN academic_units au ON u.academic_unit_id = au.id
            WHERE s.document_id = :doc_id
            ORDER BY s.signed_at ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil dokumen berstatus aktif (Dalam Proses)
     */
    public function getInProgress(int $userId, string $status = 'all', ?string $search = null, ?int $typeId = null): array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name,
                   dt.category AS document_category,
                   staff.name AS assigned_staff_name,
                   signer.name AS target_signer_name,
                   CASE 
                       WHEN d.route_type = 'tanda_tangan_mandiri' THEN 1
                       WHEN d.route_type = 'langsung_dosen' THEN 3
                       ELSE 5
                   END AS total_steps
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            WHERE d.submitted_by = :user_id
              AND d.status IN ('submitted', 'checking_staff', 'in_verification', 'waiting_signature')
        ";
        $params = ['user_id' => $userId];

        if ($status !== 'all') {
            $statusMap = [
                'submitted'          => 'submitted',
                'checking_staff'     => 'checking_staff',
                'in_verification'   => 'in_verification',
                'waiting_signature' => 'waiting_signature',
            ];
            if (isset($statusMap[$status])) {
                $sql .= " AND d.status = :status";
                $params['status'] = $statusMap[$status];
            }
        }

        if (!empty($search)) {
            $sql .= " AND (d.title LIKE :search OR d.submission_code LIKE :search)";
            $params['search'] = "%{$search}%";
        }

        if (!empty($typeId)) {
            $sql .= " AND d.document_type_id = :type_id";
            $params['type_id'] = $typeId;
        }

        $sql .= " ORDER BY d.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Menghitung jumlah dokumen per tab status Dalam Proses
     */
    public function getStatusCounts(int $userId): array {
        $sql = "
            SELECT status, COUNT(*) as total
            FROM {$this->table}
            WHERE submitted_by = :user_id
              AND status IN ('submitted', 'checking_staff', 'in_verification', 'waiting_signature')
            GROUP BY status
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();

        $counts = [
            'all'               => 0,
            'submitted'         => 0,
            'checking_staff'    => 0,
            'in_verification'   => 0,
            'waiting_signature' => 0,
        ];

        foreach ($rows as $row) {
            $st = $row['status'];
            $cnt = (int) $row['total'];
            $counts['all'] += $cnt;
            if (isset($counts[$st])) {
                $counts[$st] = $cnt;
            }
        }
        return $counts;
    }

    /**
     * Mengambil dokumen berstatus perlu revisi
     */
    public function getRevisions(int $userId, ?string $filterRole = 'all', ?string $search = null): array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name,
                   staff.name AS assigned_staff_name,
                   signer.name AS target_signer_name,
                   COALESCE(signer.name, staff.name, 'Admin') AS rejected_by_name,
                   d.updated_at AS rejected_at,
                   CASE 
                       WHEN d.route_type = 'tanda_tangan_mandiri' THEN 1
                       WHEN d.route_type = 'langsung_dosen' THEN 4
                       ELSE 5
                   END AS total_steps
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            WHERE d.submitted_by = :user_id
              AND d.status = 'revision_needed'
        ";
        $params = ['user_id' => $userId];

        if ($filterRole === 'pemeriksa') {
            $sql .= " AND d.current_step <= 2";
        } elseif ($filterRole === 'pejabat') {
            $sql .= " AND d.current_step > 2";
        }

        if (!empty($search)) {
            $sql .= " AND (d.title LIKE :search OR d.submission_code LIKE :search)";
            $params['search'] = "%{$search}%";
        }

        $sql .= " ORDER BY d.updated_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Menghitung total dokumen revisi per filter
     */
    public function getRevisionCounts(int $userId): array {
        $sql = "
            SELECT 
                COUNT(*) AS total_all,
                SUM(CASE WHEN current_step <= 2 THEN 1 ELSE 0 END) AS total_pemeriksa,
                SUM(CASE WHEN current_step > 2 THEN 1 ELSE 0 END) AS total_pejabat
            FROM {$this->table}
            WHERE submitted_by = :user_id
              AND status = 'revision_needed'
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $res = $stmt->fetch();
        return [
            'all'       => (int) ($res['total_all'] ?? 0),
            'pemeriksa' => (int) ($res['total_pemeriksa'] ?? 0),
            'pejabat'   => (int) ($res['total_pejabat'] ?? 0),
        ];
    }

    /**
     * Mengambil dokumen selesai / sah
     */
    public function getCompleted(int $userId, ?string $category = 'semua', ?string $search = null, ?string $period = 'all', ?int $typeId = null): array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name,
                   dt.category AS document_category,
                   staff.name AS assigned_staff_name,
                   signer.name AS target_signer_name
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            WHERE d.submitted_by = :user_id
              AND d.status = 'signed'
              AND d.route_type != 'tanda_tangan_mandiri'
        ";
        $params = ['user_id' => $userId];

        if (!empty($category) && $category !== 'semua') {
            $sql .= " AND (dt.category = :category OR dt.name LIKE :cat_search)";
            $params['category'] = $category;
            $params['cat_search'] = "%{$category}%";
        }

        if (!empty($period) && $period !== 'all') {
            if ($period === '30_days') {
                $sql .= " AND d.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            } elseif ($period === 'older') {
                $sql .= " AND d.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
            }
        }

        if (!empty($typeId)) {
            $sql .= " AND d.document_type_id = :type_id";
            $params['type_id'] = $typeId;
        }

        if (!empty($search)) {
            $sql .= " AND (d.title LIKE :search OR d.submission_code LIKE :search OR d.letter_number LIKE :search)";
            $params['search'] = "%{$search}%";
        }

        $sql .= " ORDER BY d.updated_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil dokumen tanda tangan mandiri
     */
    public function getSelfSigned(int $userId, ?string $period = 'all', ?string $search = null): array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            WHERE d.submitted_by = :user_id
              AND d.route_type = 'tanda_tangan_mandiri'
        ";
        $params = ['user_id' => $userId];

        if ($period === '30_days') {
            $sql .= " AND d.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($period === 'older') {
            $sql .= " AND d.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
        }

        if (!empty($search)) {
            $sql .= " AND (d.title LIKE :search OR d.submission_code LIKE :search)";
            $params['search'] = "%{$search}%";
        }

        $sql .= " ORDER BY d.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil detail lengkap dokumen beserta data relasi unit, user, dan jenis dokumen
     */
    public function getDetailById(int $documentId, int $userId): ?array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name,
                   dt.category AS document_category,
                   dt.requires_letter_number,
                   u.name AS submitter_name,
                   u.nim_nip AS submitter_nim,
                   au.name AS unit_name,
                   staff.name AS assigned_staff_name,
                   signer.name AS target_signer_name,
                   COALESCE(signer.name, staff.name, 'Kaprodi Teknik Informatika') AS rejected_by_name,
                   d.updated_at AS rejected_at,
                   CASE 
                       WHEN d.route_type = 'tanda_tangan_mandiri' THEN 1
                       WHEN d.route_type = 'langsung_dosen' THEN 3
                       ELSE 5
                   END AS total_steps
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            JOIN users u ON d.submitted_by = u.id
            LEFT JOIN academic_units au ON u.academic_unit_id = au.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            WHERE d.id = :id AND d.submitted_by = :user_id
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentId, 'user_id' => $userId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Menyimpan berkas perbaikan revisi dari mahasiswa
     */
    public function submitRevision(int $documentId, int $userId, string $filePath, int $fileSize, ?string $notes = null): bool {
        $this->db->beginTransaction();
        try {
            $sqlVer = "SELECT COALESCE(MAX(version_number), 1) + 1 AS next_ver FROM document_versions WHERE document_id = :doc_id";
            $stmtVer = $this->db->prepare($sqlVer);
            $stmtVer->execute(['doc_id' => $documentId]);
            $nextVer = (int) $stmtVer->fetchColumn();

            $sqlIns = "
                INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final)
                VALUES (:doc_id, :ver, :path, :size, :user_id, :notes, 0)
            ";
            $stmtIns = $this->db->prepare($sqlIns);
            $stmtIns->execute([
                'doc_id'   => $documentId,
                'ver'      => $nextVer,
                'path'     => $filePath,
                'size'     => $fileSize,
                'user_id'  => $userId,
                'notes'    => $notes,
            ]);

            $sqlUp = "
                UPDATE {$this->table}
                SET status = 'checking_staff', 
                    current_step = 2, 
                    rejection_reason = NULL,
                    updated_at = NOW()
                WHERE id = :id AND submitted_by = :user_id
            ";
            $stmtUp = $this->db->prepare($sqlUp);
            $stmtUp->execute(['id' => $documentId, 'user_id' => $userId]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }
}
