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
        ?int $userId = null
    ): void {
        try {
            $db = Database::getInstance()->getConnection();
            $effectiveUserId = $userId ?? ((int) Session::get('user_id') ?: null);
            $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            
            // Ambil IP pertama jika melalui proxy
            if (str_contains($ipAddress, ',')) {
                $ipAddress = trim(explode(',', $ipAddress)[0]);
            }

            $stmt = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, created_at)
                VALUES (:user_id, :doc_id, :action, :desc, :ip, NOW())
            ");
            $stmt->execute([
                'user_id' => $effectiveUserId,
                'doc_id'  => $documentId,
                'action'  => $action,
                'desc'    => $description,
                'ip'      => substr($ipAddress, 0, 45),
            ]);
        } catch (\Throwable $e) {
            error_log("[SIGNET AuditLog Error] " . $e->getMessage());
        }
    }
}
