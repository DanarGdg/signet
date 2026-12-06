<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class PermintaanDosen extends Model {
    protected string $table = 'permintaan_dosen';
    private const MAX_INT32 = 2147483647;
    public const ALLOWED_TABS = ['semua_aktif', 'baru', 'diproses', 'menunggu_info', 'selesai', 'dialihkan', 'semua'];

    public static function normalizeTab(?string $tab): string {
        $normalized = strtolower(trim((string) ($tab ?? '')));
        return in_array($normalized, self::ALLOWED_TABS, true) ? $normalized : 'semua_aktif';
    }

    /**
     * Membangun klausa WHERE dan parameter filter untuk daftar Permintaan Dosen.
     *
     * @return array{where: string, params: array<string, mixed>}
     */
    private function buildListWhere(string $tab = 'semua_aktif', ?string $search = null, ?string $docType = null): array {
        $tab = self::normalizeTab($tab);
        $where = ' WHERE 1=1';
        $params = [];

        if ($tab === 'semua_aktif') {
            $where .= " AND pd.status IN ('baru', 'diproses', 'menunggu_info')";
        } elseif ($tab !== 'semua') {
            $where .= ' AND pd.status = :tab';
            $params['tab'] = $tab;
        }

        if ($search !== null && trim($search) !== '') {
            $escaped = '%' . addcslashes(trim($search), '%_\\') . '%';
            $where .= ' AND (pd.title ILIKE :search1 OR pd.request_code ILIKE :search2 OR l.name ILIKE :search3)';
            $params['search1'] = $escaped;
            $params['search2'] = $escaped;
            $params['search3'] = $escaped;
        }

        if ($docType !== null && trim($docType) !== '' && strtolower(trim($docType)) !== 'semua') {
            $docTypeTrimmed = trim($docType);
            if (ctype_digit($docTypeTrimmed) && (int) $docTypeTrimmed > 0 && (int) $docTypeTrimmed <= self::MAX_INT32) {
                $where .= ' AND pd.document_type_id = :doc_type_id';
                $params['doc_type_id'] = (int) $docTypeTrimmed;
            } else {
                $escapedDoc = '%' . addcslashes($docTypeTrimmed, '%_\\') . '%';
                $where .= ' AND (dt.name ILIKE :docType OR pd.title ILIKE :docTypeTitle)';
                $params['docType'] = $escapedDoc;
                $params['docTypeTitle'] = $escapedDoc;
            }
        }

        return ['where' => $where, 'params' => $params];
    }

    /**
     * Mengambil daftar jenis dokumen relevan untuk dropdown filter Permintaan Dosen.
     *
     * @return array<int, array{id:int, name:string}>
     */
    public function getAvailableDocumentTypes(): array {
        $sql = "
            SELECT DISTINCT dt.id, dt.name
            FROM document_types dt
            WHERE (dt.is_active = 1 AND COALESCE(dt.category, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen'))
               OR EXISTS (SELECT 1 FROM {$this->table} pd WHERE pd.document_type_id = dt.id)
            ORDER BY dt.name ASC
        ";
        $stmt = $this->db->query($sql);
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        return array_map(static fn(array $r): array => [
            'id'   => (int) $r['id'],
            'name' => (string) $r['name'],
        ], $rows);
    }

    /**
     * Menghitung total tiket permintaan dosen untuk paginasi basis data nyata.
     */
    public function countList(string $tab = 'semua_aktif', ?string $search = null, ?string $docType = null): int {
        $filter = $this->buildListWhere($tab, $search, $docType);
        $sql = "
            SELECT COUNT(*)
            FROM {$this->table} pd
            JOIN document_types dt ON pd.document_type_id = dt.id
            JOIN lecturers l ON pd.requester_id = l.user_id
        " . $filter['where'];

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil daftar tiket antrean permintaan dosen untuk sisi Staff TU
     * Rujukan Query: 04-screen-queries.sql Layar 9.2 (baris 677-705)
     */
    public function getList(
        string $tab = 'semua_aktif',
        ?string $search = null,
        ?string $docType = null,
        ?int $limit = null,
        int $offset = 0
    ): array {
        $filter = $this->buildListWhere($tab, $search, $docType);
        $sql = "
            SELECT 
                pd.id,
                pd.request_code,
                pd.title,
                dt.name AS document_type_name,
                pd.document_type_category,
                l.name AS requester_name,
                l.nip AS requester_nip,
                au.name AS requester_unit,
                pd.target_recipient,
                pd.purpose,
                pd.activity_date,
                pd.needed_by,
                pd.directed_to,
                pd.signer_role,
                pd.status,
                pd.assigned_staff_id,
                st.name AS assigned_staff_name,
                pd.requester_note,
                pd.sent_file_path,
                pd.sent_file_name,
                pd.sent_file_size,
                pd.sent_at,
                pd.sent_note,
                pd.is_sent_without_official,
                pd.created_at,
                pd.updated_at,
                (SELECT COUNT(*) FROM lampiran_permintaan_dosen lpd WHERE lpd.request_id = pd.id) AS attachments_count,
                (SELECT lpd2.file_name FROM lampiran_permintaan_dosen lpd2 WHERE lpd2.request_id = pd.id ORDER BY lpd2.id ASC LIMIT 1) AS first_attachment_name
            FROM {$this->table} pd
            JOIN document_types dt ON pd.document_type_id = dt.id
            JOIN lecturers l ON pd.requester_id = l.user_id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
            {$filter['where']}
            ORDER BY CASE pd.status WHEN 'baru' THEN 1 WHEN 'diproses' THEN 2 WHEN 'menunggu_info' THEN 3 WHEN 'selesai' THEN 4 WHEN 'dialihkan' THEN 5 ELSE 6 END, pd.created_at ASC
        ";

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . max(0, (int) $offset);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil counter untuk metric cards dan tabs pada antarmuka Staff TU
     */
    public function getCounts(): array {
        $sql = "
            SELECT 
                COUNT(CASE WHEN status = 'baru' THEN 1 END) AS baru,
                COUNT(CASE WHEN status = 'diproses' THEN 1 END) AS diproses,
                COUNT(CASE WHEN status = 'menunggu_info' THEN 1 END) AS menunggu_info,
                COUNT(CASE WHEN status = 'selesai' THEN 1 END) AS selesai,
                COUNT(CASE WHEN status = 'dialihkan' THEN 1 END) AS dialihkan,
                COUNT(CASE WHEN status IN ('baru', 'diproses', 'menunggu_info') THEN 1 END) AS semua_aktif,
                COUNT(CASE WHEN status = 'selesai' AND (
                    (sent_at IS NOT NULL AND EXTRACT(MONTH FROM sent_at) = EXTRACT(MONTH FROM CURRENT_DATE) AND EXTRACT(YEAR FROM sent_at) = EXTRACT(YEAR FROM CURRENT_DATE))
                    OR (sent_at IS NULL AND EXTRACT(MONTH FROM updated_at) = EXTRACT(MONTH FROM CURRENT_DATE) AND EXTRACT(YEAR FROM updated_at) = EXTRACT(YEAR FROM CURRENT_DATE))
                ) THEN 1 END) AS selesai_bulan_ini
            FROM {$this->table}
        ";
        $stmt = $this->db->query($sql);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'baru'              => (int) ($res['baru'] ?? 0),
            'diproses'          => (int) ($res['diproses'] ?? 0),
            'menunggu_info'     => (int) ($res['menunggu_info'] ?? 0),
            'selesai'           => (int) ($res['selesai'] ?? 0),
            'dialihkan'         => (int) ($res['dialihkan'] ?? 0),
            'semua_aktif'       => (int) ($res['semua_aktif'] ?? 0),
            'selesai_bulan_ini' => (int) ($res['selesai_bulan_ini'] ?? 0),
        ];
    }

    /**
     * Mengambil rincian detail tiket permintaan berdasarkan ID atau Request Code
     */
    public function getDetail(int|string $id): ?array {
        $idStr = trim((string) $id);
        if ($idStr === '') {
            return null;
        }
        $isNumeric = is_int($id) || ctype_digit($idStr);
        if ($isNumeric) {
            $numId = (int) $idStr;
            if ($numId <= 0 || $numId > self::MAX_INT32) {
                return null;
            }
            $whereClause = 'pd.id = :id';
            $params = ['id' => $numId];
        } else {
            if (is_numeric($idStr)) {
                return null;
            }
            $whereClause = 'pd.request_code = :code';
            $params = ['code' => $idStr];
        }

        $sql = "
            SELECT 
                pd.*,
                dt.name AS document_type_name,
                l.name AS requester_name,
                l.nip AS requester_nip,
                au.name AS requester_unit,
                st.name AS assigned_staff_name,
                NULLIF(rd.letter_number, '') AS document_number,
                NULLIF(rd.submission_code, '') AS related_submission_code
            FROM {$this->table} pd
            JOIN document_types dt ON pd.document_type_id = dt.id
            JOIN lecturers l ON pd.requester_id = l.user_id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
            LEFT JOIN documents rd ON pd.related_document_id = rd.id
            WHERE {$whereClause}
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return null;
        }

        $lampiranModel = new LampiranPermintaanDosen();
        $item['attachments'] = $lampiranModel->getByRequestId((int)$item['id']);
        $item['attachments_count'] = count($item['attachments']);

        // Ambil data pengajuan resmi terkait jika ada (ADR 0007 / Figma Frame #300:18308)
        $item['related_document'] = null;
        if (!empty($item['related_document_id'])) {
            $docStmt = $this->db->prepare("
                SELECT 
                    d.id,
                    d.submission_code,
                    d.title,
                    d.status,
                    d.created_at,
                    d.current_step,
                    dt.name AS document_type_name
                FROM documents d
                LEFT JOIN document_types dt ON d.document_type_id = dt.id
                WHERE d.id = :doc_id
                LIMIT 1
            ");
            $docStmt->execute(['doc_id' => (int)$item['related_document_id']]);
            $doc = $docStmt->fetch(PDO::FETCH_ASSOC);
            if ($doc) {
                $item['related_document'] = $doc;
                // Sinkronisasi status selesai jika dokumen resmi telah ditandatangani (ADR 0007)
                if ($doc['status'] === 'signed' && $item['status'] === 'diproses') {
                    $this->db->prepare("UPDATE {$this->table} SET status = 'selesai', updated_at = NOW() WHERE id = :id")->execute(['id' => $item['id']]);
                    $item['status'] = 'selesai';
                }
            }
        }

        return $item;
    }

    /**
     * Mengambil daftar permintaan khusus untuk dosen yang sedang login
     * Rujukan Query: 04-screen-queries.sql Layar 9.1 (baris 644-666)
     */
    public function getListByRequester(int $requesterId, string $tab = 'aktif', ?string $search = null): array {
        $sql = "
            SELECT 
                pd.*,
                dt.name AS document_type_name,
                l.name AS requester_name,
                l.nip AS requester_nip,
                au.name AS requester_unit,
                st.name AS assigned_staff_name,
                NULLIF(rd.letter_number, '') AS document_number,
                NULLIF(rd.submission_code, '') AS related_submission_code,
                (SELECT COUNT(*) FROM lampiran_permintaan_dosen lpd WHERE lpd.request_id = pd.id) AS attachments_count,
                (SELECT lpd2.file_name FROM lampiran_permintaan_dosen lpd2 WHERE lpd2.request_id = pd.id ORDER BY lpd2.id ASC LIMIT 1) AS first_attachment_name
            FROM {$this->table} pd
            JOIN document_types dt ON pd.document_type_id = dt.id
            JOIN lecturers l ON pd.requester_id = l.user_id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
            LEFT JOIN documents rd ON pd.related_document_id = rd.id
            WHERE pd.requester_id = :requester_id
        ";
        $params = ['requester_id' => $requesterId];

        if ($tab === 'aktif') {
            $sql .= " AND pd.status IN ('baru', 'diproses', 'menunggu_info')";
        } elseif ($tab === 'selesai') {
            $sql .= " AND pd.status = 'selesai'";
        } elseif ($tab === 'ditolak') {
            $sql .= " AND pd.status IN ('dialihkan', 'ditolak')";
        }

        if (!empty($search)) {
            $escaped = '%' . addcslashes(trim($search), '%_\\') . '%';
            $sql .= " AND (pd.title ILIKE :search1 OR pd.request_code ILIKE :search2)";
            $params['search1'] = $escaped;
            $params['search2'] = $escaped;
        }

        $sql .= " ORDER BY pd.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Hitung total per status khusus dosen yang sedang login
     */
    public function getCountsByRequester(int $requesterId): array {
        $sql = "
            SELECT 
                COUNT(CASE WHEN status IN ('baru', 'diproses', 'menunggu_info') THEN 1 END) AS aktif,
                COUNT(CASE WHEN status = 'selesai' THEN 1 END) AS selesai,
                COUNT(CASE WHEN status IN ('dialihkan', 'ditolak') THEN 1 END) AS ditolak
            FROM {$this->table}
            WHERE requester_id = :requester_id
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['requester_id' => $requesterId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'aktif'   => (int) ($res['aktif'] ?? 0),
            'selesai' => (int) ($res['selesai'] ?? 0),
            'ditolak' => (int) ($res['ditolak'] ?? 0),
        ];
    }

    /**
     * Membuat tiket permohonan surat dinas baru dari Dosen
     * Rujukan Skenario C.1 - C.3 (04-screen-queries.sql baris 951-976)
     */
    public function createRequest(array $data): array {
        $year = date('Y');
        $userId = (int) ($data['user_id'] ?? 7);

        // Alokasi kode tiket PMT-YYYY-XXXX berurutan
        $seqStmt = $this->db->prepare("SELECT request_code FROM {$this->table} WHERE request_code LIKE :pattern");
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

        $docTypeId = (int) ($data['document_type_id'] ?? 1);
        if ($docTypeId <= 0) {
            $docTypeId = 1;
        }

        // Ambil nama jenis dokumen jika kategori tidak disediakan
        $category = $data['document_type_category'] ?? null;
        if (empty($category)) {
            $dtStmt = $this->db->prepare("SELECT category FROM document_types WHERE id = :id LIMIT 1");
            $dtStmt->execute(['id' => $docTypeId]);
            $category = $dtStmt->fetchColumn() ?: 'Kegiatan';
        }

        $sql = "
            INSERT INTO {$this->table} (
                request_code, title, document_type_id, document_type_category,
                requester_id, assigned_staff_id, target_recipient, purpose,
                activity_date, needed_by, directed_to, signer_role, requester_note,
                status, created_at, updated_at
            ) VALUES (
                :request_code, :title, :document_type_id, :document_type_category,
                :requester_id, NULL, :target_recipient, :purpose,
                :activity_date, :needed_by, :directed_to, :signer_role, :requester_note,
                'baru', NOW(), NOW()
            )
            RETURNING id
        ";

        $stmt = $this->db->prepare($sql);
        $title = $data['title'] ?? 'Surat Permintaan';
        $stmt->execute([
            'request_code'           => $requestCode,
            'title'                  => $title,
            'document_type_id'       => $docTypeId,
            'document_type_category' => $category,
            'requester_id'           => $userId,
            'target_recipient'       => $data['target_recipient'] ?? '',
            'purpose'                => $data['purpose'] ?? '',
            'activity_date'          => !empty($data['activity_date']) ? $data['activity_date'] : null,
            'needed_by'              => !empty($data['needed_by']) ? $data['needed_by'] : date('Y-m-d', strtotime('+7 days')),
            'directed_to'            => $data['directed_to'] ?? 'Admin Prodi Teknik Informatika',
            'signer_role'            => $data['signer_role'] ?? 'Biar Staff TU yang menentukan',
            'requester_note'         => $data['requester_note'] ?? null,
        ]);

        $newId = (int) $stmt->fetchColumn();

        // Cari staff TU penerima notifikasi default (users.id = 2)
        $staffStmt = $this->db->query("SELECT user_id FROM staff LIMIT 1");
        $staffUserId = (int) ($staffStmt ? $staffStmt->fetchColumn() : 2) ?: 2;

        // Notifikasi ke Staff TU
        $notifSql = "INSERT INTO notifications (user_id, document_id, title, message) VALUES (:uid, NULL, :title, :msg)";
        $notifStmt = $this->db->prepare($notifSql);
        $notifStmt->execute([
            'uid'   => $staffUserId,
            'title' => 'Permintaan Surat Baru dari Dosen',
            'msg'   => "Dosen mengajukan permohonan surat dinas {$title} ({$requestCode})",
        ]);

        // Audit Log Dosen
        $auditSql = "INSERT INTO audit_logs (user_id, document_id, action, description) VALUES (:uid, NULL, 'SUBMIT_LECTURER_REQUEST', :desc)";
        $auditStmt = $this->db->prepare($auditSql);
        $auditStmt->execute([
            'uid'  => $userId,
            'desc' => "Dosen mengajukan permohonan surat dinas {$requestCode}",
        ]);

        return [
            'id'           => $newId,
            'request_code' => $requestCode,
        ];
    }

    /**
     * Membatalkan permohonan dinas dosen (hanya jika berstatus 'baru')
     */
    public function cancelRequest(int $id, int $userId, string $reason = 'Dibatalkan oleh dosen pemohon'): bool {
        $checkStmt = $this->db->prepare("SELECT id, request_code, status FROM {$this->table} WHERE id = :id AND requester_id = :uid LIMIT 1");
        $checkStmt->execute(['id' => $id, 'uid' => $userId]);
        $row = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || ($row['status'] ?? '') !== 'baru') {
            return false;
        }

        $sql = "
            UPDATE {$this->table}
            SET status = 'dialihkan',
                cancel_reason = :reason,
                updated_at = NOW()
            WHERE id = :id AND requester_id = :uid AND status = 'baru'
        ";
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            'reason' => $reason,
            'id'     => $id,
            'uid'    => $userId,
        ]);

        if ($ok) {
            $auditSql = "INSERT INTO audit_logs (user_id, document_id, action, description) VALUES (:uid, NULL, 'CANCEL_LECTURER_REQUEST', :desc)";
            $this->db->prepare($auditSql)->execute([
                'uid'  => $userId,
                'desc' => "Dosen membatalkan tiket permohonan surat " . ($row['request_code'] ?? (string)$id),
            ]);
        }

        return $ok;
    }

    /**
     * Menyelesaikan tiket permohonan dosen dan mengirimkan berkas jadi langsung
     * Rujukan Skenario C.5 (04-screen-queries.sql baris 986-1002)
     */
    public function sendDirectly(int $id, array $data, ?int $staffUserId = null): bool {
        $detailStmt = $this->db->prepare("SELECT id, request_code, title, requester_id, assigned_staff_id FROM {$this->table} WHERE id = :id LIMIT 1");
        $detailStmt->execute(['id' => $id]);
        $ticket = $detailStmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            return false;
        }

        $staffId = $staffUserId ?: (int) ($ticket['assigned_staff_id'] ?? 2) ?: 2;
        $requesterId = (int) $ticket['requester_id'];

        $sql = "
            UPDATE {$this->table}
            SET status = 'selesai',
                assigned_staff_id = :staff_id,
                is_sent_without_official = :is_sent_without_official,
                sent_file_name = :file_name,
                sent_file_path = :file_path,
                sent_file_size = :file_size,
                sent_note = :sent_note,
                sent_at = NOW(),
                updated_at = NOW()
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            'id'                       => $id,
            'staff_id'                 => $staffId,
            'is_sent_without_official' => (int) ($data['is_sent_without_official'] ?? 1),
            'file_name'                => $data['file_name'] ?? 'Surat_Dinas_Final.pdf',
            'file_path'                => $data['file_path'] ?? 'uploads/permintaan_dosen/selesai/Surat_Dinas_Final.pdf',
            'file_size'                => (int) ($data['file_size'] ?? 198000),
            'sent_note'                => $data['sent_note'] ?? null,
        ]);

        if ($ok) {
            // Notifikasi ke Dosen Pemohon
            $notifSql = "INSERT INTO notifications (user_id, document_id, title, message) VALUES (:uid, NULL, :title, :msg)";
            $this->db->prepare($notifSql)->execute([
                'uid'   => $requesterId,
                'title' => 'Surat Permintaan Siap',
                'msg'   => "Permintaan surat '{$ticket['title']}' ({$ticket['request_code']}) telah selesai diproses oleh Staff TU.",
            ]);

            // Audit Log Staff TU
            $auditSql = "INSERT INTO audit_logs (user_id, document_id, action, description) VALUES (:uid, NULL, 'FULFILL_LECTURER_REQUEST', :desc)";
            $this->db->prepare($auditSql)->execute([
                'uid'  => $staffId,
                'desc' => "Staff TU menyelesaikan tiket {$ticket['request_code']} dan mengirim berkas jadi ke dosen",
            ]);
        }

        return $ok;
    }

    /**
     * Menolak/mengalihkan tiket permintaan dosen dengan alasan tertentu
     */
    public function rejectRequest(int $id, string $reason, ?int $staffUserId = null): bool {
        $detailStmt = $this->db->prepare("SELECT id, request_code, title, requester_id, assigned_staff_id FROM {$this->table} WHERE id = :id LIMIT 1");
        $detailStmt->execute(['id' => $id]);
        $ticket = $detailStmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            return false;
        }

        $staffId = $staffUserId ?: (int) ($ticket['assigned_staff_id'] ?? 2) ?: 2;
        $requesterId = (int) $ticket['requester_id'];

        $sql = "
            UPDATE {$this->table}
            SET status = 'dialihkan',
                assigned_staff_id = :staff_id,
                cancel_reason = :reason,
                updated_at = NOW()
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            'id'       => $id,
            'staff_id' => $staffId,
            'reason'   => $reason,
        ]);

        if ($ok) {
            // Notifikasi in-app ke dosen pemohon
            $notifSql = "INSERT INTO notifications (user_id, document_id, title, message) VALUES (:uid, NULL, :title, :msg)";
            $this->db->prepare($notifSql)->execute([
                'uid'   => $requesterId,
                'title' => 'Permintaan Surat Dialihkan / Ditolak',
                'msg'   => "Permintaan surat '{$ticket['title']}' ({$ticket['request_code']}) ditolak oleh Staff TU dengan alasan: {$reason}",
            ]);

            // Audit log Staff TU
            $auditSql = "INSERT INTO audit_logs (user_id, document_id, action, description) VALUES (:uid, NULL, 'REJECT_LECTURER_REQUEST', :desc)";
            $this->db->prepare($auditSql)->execute([
                'uid'  => $staffId,
                'desc' => "Staff TU menolak tiket {$ticket['request_code']}: {$reason}",
            ]);
        }

        return $ok;
    }

    /**
     * Tambahkan lampiran berkas untuk permintaan dosen
     */
    public function addAttachment(int $requestId, array $fileData): int {
        $lampiranModel = new LampiranPermintaanDosen();
        return $lampiranModel->addAttachment($requestId, $fileData);
    }

    /**
     * Menghapus permintaan surat beserta lampirannya
     */
    public function deleteRequest(int $id): bool {
        $lampiranModel = new LampiranPermintaanDosen();
        $lampiranModel->deleteByRequestId($id);

        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
