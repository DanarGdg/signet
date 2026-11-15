<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Document extends Model {
    protected string $table = 'documents';

    /**
     * Mengambil daftar dokumen terbaru yang diajukan oleh mahasiswa tertentu.
     */
    public function getRecentByUser(int $userId, int $limit = 5): array {
        $sql = "
            SELECT d.*,
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name,
                   COALESCE(st.name, '-') AS assigned_staff_name,
                   l.name AS target_signer_name,
                   au.code AS prodi_code
            FROM {$this->table} d
            JOIN students s ON d.student_id = s.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN lecturers l ON d.signer_id = l.id
            LEFT JOIN academic_units au ON au.id = s.academic_unit_id
            WHERE s.user_id = :user_id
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
                   COALESCE(s.name, ol.name, 'Internal Jurusan') AS submitter_name,
                   COALESCE(s.nim, ol.nip, '-') AS submitter_nim,
                   COALESCE(su.email, lu.email) AS submitter_email,
                   COALESCE(su_au.name, lu_au.name, 'Jurusan Teknik Informatika dan Komputer') AS submitter_unit,
                   signer.name AS signer_name,
                   signer.nip AS signer_nip,
                   signer.position AS signer_role,
                   signer.signature_image AS signer_signature,
                   signer_au.name AS signer_unit,
                   st.name AS staff_name
            FROM {$this->table} d
            LEFT JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN students s ON d.student_id = s.id
            LEFT JOIN users su ON s.user_id = su.id
            LEFT JOIN academic_units su_au ON s.academic_unit_id = su_au.id
            LEFT JOIN lecturers ol ON d.on_behalf_lecturer_id = ol.id
            LEFT JOIN users lu ON ol.user_id = lu.id
            LEFT JOIN academic_units lu_au ON ol.academic_unit_id = lu_au.id
            LEFT JOIN lecturers signer ON d.signer_id = signer.id
            LEFT JOIN academic_units signer_au ON signer.academic_unit_id = signer_au.id
            LEFT JOIN staff st ON d.staff_id = st.id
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
                   l.name AS verifier_name,
                   l.position AS verifier_position,
                   u.role AS verifier_role,
                   l.nip AS verifier_nip,
                   au.name AS verifier_unit
            FROM verification_steps vs
            LEFT JOIN lecturers l ON vs.verifier_id = l.id
            LEFT JOIN users u ON l.user_id = u.id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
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
                   COALESCE(l.name, st.name, 'Penandatangan') AS signer_name,
                   u.role AS signer_role,
                   COALESCE(l.nip, st.nim, '-') AS signer_nip,
                   COALESCE(l.signature_image, st.signature_image) AS signature_image,
                   au.name AS signer_unit
            FROM signatures s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN academic_units au ON COALESCE(l.academic_unit_id, st.academic_unit_id) = au.id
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
                   COALESCE(st.name, '-') AS assigned_staff_name,
                   l.name AS target_signer_name,
                   CASE 
                       WHEN d.route_type = 'tanda_tangan_mandiri' THEN 1
                       WHEN d.route_type = 'langsung_dosen' THEN 2
                       ELSE 4
                   END AS total_steps
            FROM {$this->table} d
            JOIN students s ON d.student_id = s.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN lecturers l ON d.signer_id = l.id
            WHERE s.user_id = :user_id
              AND d.status IN ('checking_staff', 'in_verification', 'waiting_signature')
        ";
        $params = ['user_id' => $userId];

        if ($status !== 'all') {
            $statusMap = [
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
            $sql .= " AND (d.title LIKE :search_title OR d.submission_code LIKE :search_code)";
            $params['search_title'] = "%{$search}%";
            $params['search_code']  = "%{$search}%";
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
            SELECT d.status, COUNT(*) as total
            FROM {$this->table} d
            JOIN students s ON d.student_id = s.id
            WHERE s.user_id = :user_id
              AND d.status IN ('checking_staff', 'in_verification', 'waiting_signature')
            GROUP BY d.status
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();

        $counts = [
            'all'               => 0,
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
                   COALESCE(st.name, '-') AS assigned_staff_name,
                   l.name AS target_signer_name,
                   COALESCE(l.name, st.name, 'Admin') AS rejected_by_name,
                   d.updated_at AS rejected_at,
                   CASE 
                       WHEN d.route_type = 'tanda_tangan_mandiri' THEN 1
                       WHEN d.route_type = 'langsung_dosen' THEN 4
                       ELSE 5
                   END AS total_steps
            FROM {$this->table} d
            JOIN students s ON d.student_id = s.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN lecturers l ON d.signer_id = l.id
            WHERE s.user_id = :user_id
              AND d.status = 'revision_needed'
        ";
        $params = ['user_id' => $userId];

        if ($filterRole === 'pemeriksa') {
            $sql .= " AND d.current_step <= 2";
        } elseif ($filterRole === 'pejabat') {
            $sql .= " AND d.current_step > 2";
        }

        if (!empty($search)) {
            $sql .= " AND (d.title LIKE :search_title OR d.submission_code LIKE :search_code)";
            $params['search_title'] = "%{$search}%";
            $params['search_code']  = "%{$search}%";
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
                SUM(CASE WHEN d.current_step <= 2 THEN 1 ELSE 0 END) AS total_pemeriksa,
                SUM(CASE WHEN d.current_step > 2 THEN 1 ELSE 0 END) AS total_pejabat
            FROM {$this->table} d
            JOIN students s ON d.student_id = s.id
            WHERE s.user_id = :user_id
              AND d.status = 'revision_needed'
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
                   COALESCE(st.name, '-') AS assigned_staff_name,
                   l.name AS target_signer_name
            FROM {$this->table} d
            JOIN students s ON d.student_id = s.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN lecturers l ON d.signer_id = l.id
            WHERE s.user_id = :user_id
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
            $sql .= " AND (d.title LIKE :search_title OR d.submission_code LIKE :search_code OR d.letter_number LIKE :search_letter)";
            $params['search_title']  = "%{$search}%";
            $params['search_code']   = "%{$search}%";
            $params['search_letter'] = "%{$search}%";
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
            LEFT JOIN students s ON d.student_id = s.id
            LEFT JOIN lecturers l ON d.on_behalf_lecturer_id = l.id
            JOIN document_types dt ON d.document_type_id = dt.id
            WHERE (s.user_id = :uid1 OR l.user_id = :uid2)
              AND d.route_type = 'tanda_tangan_mandiri'
        ";
        $params = [
            'uid1' => $userId,
            'uid2' => $userId,
        ];

        if ($period === '30_days') {
            $sql .= " AND d.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($period === 'older') {
            $sql .= " AND d.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
        }

        if (!empty($search)) {
            $sql .= " AND (d.title LIKE :search_title OR d.submission_code LIKE :search_code)";
            $params['search_title'] = "%{$search}%";
            $params['search_code']  = "%{$search}%";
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
                   COALESCE(s.name, ol.name, 'Internal Jurusan') AS submitter_name,
                   COALESCE(s.nim, ol.nip, '-') AS submitter_nim,
                   au.name AS unit_name,
                   COALESCE(st.name, '-') AS assigned_staff_name,
                   l.name AS target_signer_name,
                   COALESCE(l.name, st.name, 'Kaprodi Teknik Informatika') AS rejected_by_name,
                   d.updated_at AS rejected_at,
                   CASE 
                       WHEN d.route_type = 'tanda_tangan_mandiri' THEN 1
                       WHEN d.route_type = 'langsung_dosen' THEN 3
                       ELSE 5
                   END AS total_steps,
                   latest_ver.file_path,
                   latest_ver.file_size,
                   latest_ver.version_number
            FROM {$this->table} d
            JOIN students s ON d.student_id = s.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN lecturers ol ON d.on_behalf_lecturer_id = ol.id
            LEFT JOIN academic_units au ON au.id = s.academic_unit_id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN lecturers l ON d.signer_id = l.id
            LEFT JOIN (
                SELECT dv1.document_id, dv1.file_path, dv1.file_size, dv1.version_number
                FROM document_versions dv1
                JOIN (
                    SELECT document_id, MAX(version_number) AS max_v
                    FROM document_versions
                    GROUP BY document_id
                ) dv2 ON dv1.document_id = dv2.document_id AND dv1.version_number = dv2.max_v
            ) latest_ver ON d.id = latest_ver.document_id
            WHERE d.id = :id AND s.user_id = :user_id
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
                UPDATE {$this->table} d
                JOIN students s ON d.student_id = s.id
                SET d.status = 'checking_staff', 
                    d.current_step = 2, 
                    d.rejection_reason = NULL,
                    d.updated_at = NOW()
                WHERE d.id = :id AND s.user_id = :user_id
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

    /**
     * Mengambil antrean dokumen untuk Staff TU berdasarkan unit akademik & tab status
     */
    public function getStaffQueue(int $academicUnitId, string $unitType = 'prodi', string $tab = 'needs_review', ?string $search = null, ?int $typeId = null): array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   COALESCE(s.name, ol.name, 'Internal Jurusan') AS student_name, 
                   COALESCE(s.nim, ol.nip, '-') AS student_nim, 
                   s.semester AS student_semester,
                   COALESCE(s.class_name, '-') AS student_class,
                   eu.name AS student_prodi,
                   dt.name AS document_type_name,
                   l.name AS target_signer_name
            FROM {$this->table} d
            LEFT JOIN students s ON d.student_id = s.id
            LEFT JOIN lecturers ol ON d.on_behalf_lecturer_id = ol.id
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN lecturers l ON d.signer_id = l.id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN academic_units eu ON eu.id = COALESCE(s.academic_unit_id, ol.academic_unit_id, st.academic_unit_id)
            WHERE 1=1
        ";
        $params = [];

        // Filter unit akademik (unit efektif: mahasiswa / dosen atas nama / staff pengaju)
        if ($unitType === 'prodi') {
            $sql .= " AND eu.id = :unit_id";
            $params['unit_id'] = $academicUnitId;
        } else {
            // Jurusan: unit itu sendiri atau prodi anaknya
            $sql .= " AND (eu.id = :unit_id1 OR eu.parent_id = :unit_id2)";
            $params['unit_id1'] = $academicUnitId;
            $params['unit_id2'] = $academicUnitId;
        }

        // Filter per Tab Status
        if ($tab === 'needs_review') {
            $sql .= " AND d.status = 'checking_staff'";
        } elseif ($tab === 'in_progress') {
            $sql .= " AND d.status IN ('in_verification', 'waiting_signature')";
        } elseif ($tab === 'completed') {
            $sql .= " AND d.status = 'signed'";
        } elseif ($tab === 'rejected') {
            $sql .= " AND d.status IN ('rejected', 'revision_needed')";
        }

        if (!empty($search)) {
            $sql .= " AND (d.title LIKE :s1 OR d.submission_code LIKE :s2
                           OR COALESCE(s.name, ol.name, 'Internal Jurusan') LIKE :s3
                           OR COALESCE(s.nim, ol.nip, '') LIKE :s4)";
            $params['s1'] = "%{$search}%";
            $params['s2'] = "%{$search}%";
            $params['s3'] = "%{$search}%";
            $params['s4'] = "%{$search}%";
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
     * Menghitung counter antrean dokumen Staff TU untuk 4 tab dan stat cards
     */
    public function getStaffQueueCounts(int $academicUnitId, string $unitType = 'prodi'): array {
        $sql = "
            SELECT d.status, COUNT(*) as total
            FROM {$this->table} d
            LEFT JOIN students s ON d.student_id = s.id
            LEFT JOIN lecturers ol ON d.on_behalf_lecturer_id = ol.id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN academic_units eu ON eu.id = COALESCE(s.academic_unit_id, ol.academic_unit_id, st.academic_unit_id)
            WHERE 1=1
        ";
        $params = [];

        if ($unitType === 'prodi') {
            $sql .= " AND eu.id = :unit_id";
            $params['unit_id'] = $academicUnitId;
        } else {
            $sql .= " AND (eu.id = :unit_id1 OR eu.parent_id = :unit_id2)";
            $params['unit_id1'] = $academicUnitId;
            $params['unit_id2'] = $academicUnitId;
        }

        $sql .= " GROUP BY d.status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $counts = [
            'needs_review'      => 0,
            'in_progress'       => 0,
            'completed'         => 0,
            'rejected'          => 0,
            'waiting_signature' => 0,
            'completed_today'   => 0,
        ];

        foreach ($rows as $row) {
            $st = $row['status'];
            $cnt = (int) $row['total'];

            if ($st === 'checking_staff') {
                $counts['needs_review'] += $cnt;
            } elseif (in_array($st, ['in_verification', 'waiting_signature'])) {
                $counts['in_progress'] += $cnt;
                if ($st === 'waiting_signature') {
                    $counts['waiting_signature'] += $cnt;
                }
            } elseif ($st === 'signed') {
                $counts['completed'] += $cnt;
            } elseif (in_array($st, ['rejected', 'revision_needed'])) {
                $counts['rejected'] += $cnt;
            }
        }

        // Hitung selesai hari ini
        $sqlToday = "
            SELECT COUNT(*) FROM {$this->table} d
            LEFT JOIN students s ON d.student_id = s.id
            LEFT JOIN lecturers ol ON d.on_behalf_lecturer_id = ol.id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN academic_units eu ON eu.id = COALESCE(s.academic_unit_id, ol.academic_unit_id, st.academic_unit_id)
            WHERE d.status = 'signed' AND DATE(d.updated_at) = CURDATE()
        ";
        $paramsToday = [];
        if ($unitType === 'prodi') {
            $sqlToday .= " AND eu.id = :unit_id";
            $paramsToday['unit_id'] = $academicUnitId;
        } else {
            $sqlToday .= " AND (eu.id = :unit_id1 OR eu.parent_id = :unit_id2)";
            $paramsToday['unit_id1'] = $academicUnitId;
            $paramsToday['unit_id2'] = $academicUnitId;
        }
        $stmtToday = $this->db->prepare($sqlToday);
        $stmtToday->execute($paramsToday);
        $counts['completed_today'] = (int) $stmtToday->fetchColumn();

        return $counts;
    }

    /**
     * Mengambil riwayat audit tindakan dokumen dosen (tanda tangan, acc, tolak, dialihkan)
     * untuk halaman /dosen/riwayat (Figma #537:5111 & #537:6005).
     *
     * @param int $userId
     * @param string|null $keyword
     * @param string $period '30_days', '3_months', 'this_year', 'all'
     * @param int $page
     * @param int $perPage
     * @return array ['items' => array, 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getAuditHistoryForLecturer(
        int $userId,
        ?string $keyword = null,
        string $period = '30_days',
        int $page = 1,
        int $perPage = 10
    ): array {
        // Cari lecturer_id jika ada
        $stmtL = $this->db->prepare("SELECT id FROM lecturers WHERE user_id = :uid LIMIT 1");
        $stmtL->execute(['uid' => $userId]);
        $lecturerId = (int) ($stmtL->fetchColumn() ?: 0);

        $params = [
            'user_id_1' => $userId,
            'lecturer_id_1' => $lecturerId,
            'user_id_2' => $userId,
        ];

        // Base subquery
        $subquery = "
            SELECT 
                sig.document_id,
                'signed' AS action_type,
                'Ditandatangani' AS action_label,
                COALESCE(vs.role_label, 'Kaprodi TI') AS role_name,
                sig.signed_at AS action_time,
                sig.signed_at AS sort_time
            FROM signatures sig
            LEFT JOIN verification_steps vs ON (vs.document_id = sig.document_id AND vs.action_type = 'sign')
            WHERE sig.user_id = :user_id_1

            UNION ALL

            SELECT 
                vs.document_id,
                CASE 
                    WHEN vs.status = 'rejected' THEN 'rejected'
                    WHEN vs.action_type = 'sign' THEN 'signed'
                    WHEN vs.rejection_reason LIKE '%alihkan%' OR vs.rejection_reason LIKE '%TU%' THEN 'redirected'
                    ELSE 'acc'
                END AS action_type,
                CASE 
                    WHEN vs.status = 'rejected' THEN 'Ditolak'
                    WHEN vs.action_type = 'sign' THEN 'Ditandatangani'
                    WHEN vs.rejection_reason LIKE '%alihkan%' OR vs.rejection_reason LIKE '%TU%' THEN 'Dialihkan ke TU'
                    ELSE 'Disetujui (ACC)'
                END AS action_label,
                COALESCE(vs.role_label, 'Kaprodi TI') AS role_name,
                COALESCE(vs.verified_at, vs.updated_at, vs.created_at) AS action_time,
                COALESCE(vs.verified_at, vs.updated_at, vs.created_at) AS sort_time
            FROM verification_steps vs
            WHERE vs.verifier_id = :lecturer_id_1
              AND vs.status IN ('approved', 'rejected')
              AND NOT EXISTS (
                  SELECT 1 FROM signatures sig2 
                  WHERE sig2.document_id = vs.document_id 
                    AND sig2.user_id = :user_id_2
              )
        ";

        $whereConditions = [];

        // Filter periode
        if ($period === '30_days') {
            $whereConditions[] = "t.sort_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($period === '3_months') {
            $whereConditions[] = "t.sort_time >= DATE_SUB(NOW(), INTERVAL 3 MONTH)";
        } elseif ($period === 'this_year') {
            $whereConditions[] = "YEAR(t.sort_time) = YEAR(NOW())";
        }
        // 'all' tidak membatasi rentang tanggal

        // Filter kata kunci
        if ($keyword !== null && trim($keyword) !== '') {
            $kw = '%' . trim($keyword) . '%';
            $whereConditions[] = "(
                d.submission_code LIKE :kw1 
                OR d.title LIKE :kw2 
                OR d.letter_number LIKE :kw3 
                OR s.name LIKE :kw4 
                OR s.nim LIKE :kw5
            )";
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
            $params['kw5'] = $kw;
        }

        $whereSql = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

        // Hitung total
        $countSql = "
            SELECT COUNT(*) 
            FROM ({$subquery}) t
            JOIN documents d ON t.document_id = d.id
            LEFT JOIN students s ON d.student_id = s.id
            LEFT JOIN academic_units au ON s.academic_unit_id = au.id
            {$whereSql}
        ";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Pagination
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages && $total > 0) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $itemsSql = "
            SELECT 
                d.id AS document_id,
                d.submission_code,
                d.title AS document_title,
                d.letter_number,
                d.file_path,
                d.status AS document_status,
                s.name AS requester_name,
                s.nim AS requester_nim,
                COALESCE(au.name, 'Teknik Informatika') AS prodi_name,
                CONCAT('TI - ', COALESCE(s.class_name, '3C')) AS semester_class,
                t.action_type,
                t.action_label,
                t.role_name,
                t.action_time,
                t.sort_time
            FROM ({$subquery}) t
            JOIN documents d ON t.document_id = d.id
            LEFT JOIN students s ON d.student_id = s.id
            LEFT JOIN academic_units au ON s.academic_unit_id = au.id
            {$whereSql}
            ORDER BY t.sort_time DESC
            LIMIT :offset, :per_page
        ";

        $itemsStmt = $this->db->prepare($itemsSql);
        foreach ($params as $k => $v) {
            $itemsStmt->bindValue(':' . $k, $v);
        }
        $itemsStmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $itemsStmt->bindValue(':per_page', $perPage, \PDO::PARAM_INT);
        $itemsStmt->execute();
        $items = $itemsStmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }
}


