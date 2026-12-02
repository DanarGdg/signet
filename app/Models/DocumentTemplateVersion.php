<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentTemplateVersion extends Model {
    protected string $table = 'document_template_versions';

    /**
     * Format tanggal timestamp MySQL ke format tanggal Indonesia (cth: 12 Oktober 2026)
     */
    public static function formatIndonesianDate(?string $timestamp): string {
        if (empty($timestamp)) {
            return date('d F Y');
        }
        $time = strtotime($timestamp);
        if ($time === false) {
            return (string) $timestamp;
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $day = date('j', $time);
        $month = (int) date('n', $time);
        $year = date('Y', $time);

        return $day . ' ' . ($months[$month] ?? date('F', $time)) . ' ' . $year;
    }

    /**
     * Mengambil seluruh versi template berkas berdasarkan ID master template.
     */
    public function getVersionsByTemplateId(int $templateId): array {
        $sql = "
            SELECT dtv.*,
                   COALESCE(st.name, lt.name, stu.name, u.email, 'Staf TU') AS uploader_name
            FROM {$this->table} dtv
            LEFT JOIN users u ON dtv.uploaded_by = u.id
            LEFT JOIN staff st ON st.user_id = u.id
            LEFT JOIN lecturers lt ON lt.user_id = u.id
            LEFT JOIN students stu ON stu.user_id = u.id
            WHERE dtv.template_id = :template_id
            ORDER BY dtv.version_number DESC, dtv.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['template_id' => $templateId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['template_id'] = (int) $row['template_id'];
            $row['version_number'] = (int) $row['version_number'];
            $row['file_size_kb'] = (int) ($row['file_size_kb'] ?? 0);
            $row['is_active'] = (int) ($row['is_active'] ?? 0);
            $row['created_at_formatted'] = self::formatIndonesianDate($row['created_at'] ?? null);
            if (empty($row['file_name']) && !empty($row['file_path'])) {
                $row['file_name'] = basename($row['file_path']);
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Mengambil detail satu versi berdasarkan ID.
     */
    public function findById(int $versionId): ?array {
        $sql = "
            SELECT dtv.*,
                   COALESCE(st.name, lt.name, stu.name, u.email, 'Staf TU') AS uploader_name
            FROM {$this->table} dtv
            LEFT JOIN users u ON dtv.uploaded_by = u.id
            LEFT JOIN staff st ON st.user_id = u.id
            LEFT JOIN lecturers lt ON lt.user_id = u.id
            LEFT JOIN students stu ON stu.user_id = u.id
            WHERE dtv.id = :id
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $versionId]);
        $res = $stmt->fetch();
        if (!$res) {
            return null;
        }

        $res['id'] = (int) $res['id'];
        $res['template_id'] = (int) $res['template_id'];
        $res['version_number'] = (int) $res['version_number'];
        $res['file_size_kb'] = (int) ($res['file_size_kb'] ?? 0);
        $res['is_active'] = (int) ($res['is_active'] ?? 0);
        $res['created_at_formatted'] = self::formatIndonesianDate($res['created_at'] ?? null);
        if (empty($res['file_name']) && !empty($res['file_path'])) {
            $res['file_name'] = basename($res['file_path']);
        }

        return $res;
    }

    /**
     * Mengambil versi aktif dari suatu template.
     */
    public function getActiveVersion(int $templateId): ?array {
        $sql = "
            SELECT * FROM {$this->table}
            WHERE template_id = :template_id AND is_active = 1
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['template_id' => $templateId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Menghitung nomor versi urut integer berikutnya untuk template ini.
     */
    public function getNextVersionNumber(int $templateId): int {
        $stmt = $this->db->prepare("SELECT COALESCE(MAX(version_number), 0) + 1 AS next_ver FROM {$this->table} WHERE template_id = :template_id");
        $stmt->execute(['template_id' => $templateId]);
        $row = $stmt->fetch();
        return (int) ($row['next_ver'] ?? 1);
    }

    /**
     * Menyimpan rekaman riwayat versi baru.
     */
    public function createVersion(array $data): int {
        $templateId = (int) $data['template_id'];
        $versionNumber = (int) ($data['version_number'] ?? $this->getNextVersionNumber($templateId));
        $versionString = (string) ($data['version_string'] ?? ('v' . $versionNumber . '.0'));
        $filePath = (string) ($data['file_path'] ?? '');
        $fileName = (string) ($data['file_name'] ?? basename($filePath));
        $fileSizeKb = (int) ($data['file_size_kb'] ?? 0);
        $changeNotes = (string) ($data['change_notes'] ?? '');
        $systemPlaceholders = isset($data['system_placeholders']) ? (string) $data['system_placeholders'] : null;
        $isActive = (int) ($data['is_active'] ?? 0);
        $uploadedBy = (int) ($data['uploaded_by'] ?? (auth_user()['id'] ?? 1));

        $sql = "
            INSERT INTO {$this->table} (
                template_id, version_string, version_number, file_path, file_name,
                file_size_kb, change_notes, system_placeholders, is_active, uploaded_by, created_at
            ) VALUES (
                :template_id, :version_string, :version_number, :file_path, :file_name,
                :file_size_kb, :change_notes, :system_placeholders, :is_active, :uploaded_by, NOW()
            )
            RETURNING id
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'template_id'         => $templateId,
            'version_string'      => $versionString,
            'version_number'      => $versionNumber,
            'file_path'           => $filePath,
            'file_name'           => $fileName,
            'file_size_kb'        => $fileSizeKb,
            'change_notes'        => $changeNotes,
            'system_placeholders' => $systemPlaceholders,
            'is_active'           => $isActive,
            'uploaded_by'         => $uploadedBy,
        ]);

        return (int) $stmt->fetchColumn();
    }
}
