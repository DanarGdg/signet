<?php
declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Models\Notification;

class NotificationController extends Controller {
    private Notification $model;

    public function __construct() {
        $this->model = new Notification();
    }

    /**
     * Memvalidasi sesi pengguna aktif; mengembalikan ['user_id' => int, 'role' => string] atau null (sudah mengirim 401).
     *
     * @return array{user_id: int, role: string}|null
     */
    private function resolveSessionContext(Response $response): ?array {
        $sessionUser = Session::get('user');
        $userId = (int) (Session::get('user_id') ?? (is_array($sessionUser) ? ($sessionUser['id'] ?? 0) : 0));
        if ($userId <= 0) {
            $response->json([
                'status'  => 'error',
                'message' => 'Sesi Anda telah berakhir.',
            ], 401);
            return null;
        }

        $role = (string) (Session::get('role') ?? (is_array($sessionUser) ? ($sessionUser['role'] ?? '') : ''));
        return ['user_id' => $userId, 'role' => $role];
    }

    private function resolveTargetUrl(array $notification, string $role, int $userId): ?string {
        $docId = (int) ($notification['document_id'] ?? 0);
        if ($docId <= 0) {
            $notificationSummary = trim((string) (($notification['title'] ?? '') . ' ' . ($notification['message'] ?? '')));
            if ($notificationSummary !== '' && preg_match('/\bpin\b/i', $notificationSummary) === 1) {
                if ($role === 'dosen') {
                    return base_url('/dosen/pengaturan/keamanan-pin');
                }
                if ($role === 'mahasiswa') {
                    return base_url('/settings/pin');
                }
            }
            return null;
        }

        if ($role === 'staff_tu') {
            $docCreatedBy = (int) ($notification['document_created_by'] ?? 0);
            if ($docCreatedBy > 0 && $docCreatedBy === $userId) {
                return base_url('/staff/pengajuan/' . $docId);
            }
            return base_url('/staff/queue/detail/' . $docId);
        }

        if ($role === 'mahasiswa') {
            return base_url('/my-documents/' . $docId);
        }

        if ($role === 'dosen') {
            return base_url('/dosen/perlu-tindakan/dokumen/' . $docId);
        }

        return null;
    }

    /**
     * Endpoint API untuk mengambil daftar notifikasi pengguna yang sedang login
     */
    public function index(Request $request, Response $response): void {
        $ctx = $this->resolveSessionContext($response);
        if ($ctx === null) {
            return;
        }

        $userId = $ctx['user_id'];
        $role = $ctx['role'];
        $limit = max(1, min(50, (int) $request->query('limit', 10)));
        $rawNotifications = $this->model->getRecentByUser($userId, $limit);
        $notifications = array_map(function (array $item) use ($role, $userId): array {
            $item['target_url'] = $this->resolveTargetUrl($item, $role, $userId);
            unset($item['document_created_by']);
            return $item;
        }, $rawNotifications);
        $unreadCount = $this->model->getUnreadCount($userId);

        $response->json([
            'status'        => 'success',
            'unread_count'  => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Endpoint API untuk menandai semua notifikasi pengguna telah dibaca
     */
    public function markAllRead(Request $request, Response $response): void {
        $ctx = $this->resolveSessionContext($response);
        if ($ctx === null) {
            return;
        }

        $this->model->markAllAsRead($ctx['user_id']);
        $response->json([
            'status'       => 'success',
            'unread_count' => 0,
            'message'      => 'Semua notifikasi telah ditandai sebagai dibaca.',
        ]);
    }

    /**
     * Endpoint API untuk menandai satu notifikasi telah dibaca
     */
    public function markRead(Request $request, Response $response, string $id): void {
        $ctx = $this->resolveSessionContext($response);
        if ($ctx === null) {
            return;
        }

        $userId = $ctx['user_id'];
        $notifId = (int) $id;
        $success = $this->model->markAsRead($notifId, $userId);
        if (!$success) {
            $response->json([
                'status'  => 'error',
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
            return;
        }

        $response->json([
            'status'       => 'success',
            'unread_count' => $this->model->getUnreadCount($userId),
            'message'      => 'Notifikasi telah ditandai dibaca.',
        ]);
    }
}
