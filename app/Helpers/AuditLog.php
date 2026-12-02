<?php
declare(strict_types=1);

namespace App\Helpers;

use Core\Database;

/**
 * AuditLog Helper — Pencatatan rekam jejak aktivitas pengguna untuk kepatuhan hukum.
 */
class AuditLog {
    /**
     * Catat aksi ke tabel audit_logs.
     * Dibuat non-blocking (kegagalan log tidak membatalkan transaksi utama).
     */
    public static function log(
        string $action,
        ?string $description = null,
        ?int $documentId = null,
        ?int $userId = null,
        ?int $academicUnitId = null,
        ?array $changes = null
    ): void {
        try {
            $db = Database::getInstance()->getConnection();
            $effectiveUserId = $userId ?? ((int) Session::get('user_id') ?: null);
            $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            
            // Ambil IP pertama jika melalui proxy
            if (str_contains($ipAddress, ',')) {
                $ipAddress = trim(explode(',', $ipAddress)[0]);
            }

            $changesJson = $changes !== null
                ? json_encode($changes, JSON_UNESCAPED_UNICODE)
                : null;

            $stmt = $db->prepare("
                CALL sp_log_audit(
                    p_action           => :action,
                    p_audit_id         => NULL,
                    p_description      => :desc,
                    p_document_id      => :doc_id,
                    p_user_id          => :user_id,
                    p_ip_address       => :ip,
                    p_academic_unit_id => :unit_id,
                    p_changes_json     => :changes_json
                )
            ");
            $stmt->execute([
                'user_id'      => $effectiveUserId,
                'doc_id'       => $documentId,
                'action'       => $action,
                'desc'         => $description,
                'ip'           => substr($ipAddress, 0, 45),
                'unit_id'      => $academicUnitId,
                'changes_json' => $changesJson,
            ]);
        } catch (\Throwable $e) {
            error_log("[SIGNET AuditLog Error] " . $e->getMessage());
        }
    }

    /**
     * Mengambil daftar log audit lengkap untuk Master Admin
     */
    public static function getLogs(?string $search = null, ?int $unitId = null, ?string $role = null, ?string $action = null, ?string $startDate = null, ?string $endDate = null): array {
        try {
            $db = Database::getInstance()->getConnection();
            $sql = "
                SELECT al.*,
                       u.email, u.role,
                       COALESCE(s.name, l.name, st.name, adm.name, 'Sistem') AS user_name,
                       au.name AS unit_name,
                       au.code AS unit_code
                FROM audit_logs al
                LEFT JOIN users u ON al.user_id = u.id
                LEFT JOIN students s ON u.id = s.user_id
                LEFT JOIN lecturers l ON u.id = l.user_id
                LEFT JOIN staff st ON u.id = st.user_id
                LEFT JOIN admins adm ON u.id = adm.user_id
                LEFT JOIN academic_units au ON COALESCE(al.academic_unit_id, s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) = au.id
                WHERE 1=1
            ";
            $params = [];

            if (!empty($search)) {
                $sql .= " AND (al.action ILIKE :s1 OR al.description ILIKE :s2 OR s.name ILIKE :s3 OR l.name ILIKE :s4 OR st.name ILIKE :s5 OR adm.name ILIKE :s6 OR u.email ILIKE :s7)";
                for ($i = 1; $i <= 7; $i++) {
                    $params["s$i"] = "%$search%";
                }
            }

            if ($unitId !== null && $unitId > 0) {
                $sql .= " AND (au.id = :unit_id OR au.parent_id = :unit_id)";
                $params['unit_id'] = $unitId;
            }

            if (!empty($role) && $role !== 'semua') {
                $sql .= " AND u.role = :role";
                $params['role'] = $role;
            }

            if (!empty($action) && $action !== 'semua') {
                $sql .= " AND al.action = :act";
                $params['act'] = $action;
            }

            if (!empty($startDate)) {
                $sql .= " AND DATE(al.created_at) >= :start_date";
                $params['start_date'] = $startDate;
            }

            if (!empty($endDate)) {
                $sql .= " AND DATE(al.created_at) <= :end_date";
                $params['end_date'] = $endDate;
            }

            $sql .= " ORDER BY al.created_at DESC LIMIT 100";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            error_log("[SIGNET AuditLog Error] " . $e->getMessage());
            return [];
        }
    }

    /**
     * Daftar aksi unik untuk filter halaman Log Audit.
     */
    public static function getActions(): array {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->query("SELECT DISTINCT action FROM audit_logs WHERE action <> '' ORDER BY action ASC");
            return $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            error_log("[SIGNET AuditLog Error] " . $e->getMessage());
            return [];
        }
    }
}
