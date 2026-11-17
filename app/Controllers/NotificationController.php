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
     * Endpoint API untuk mengambil daftar notifikasi pengguna yang sedang login
     */
    public function index(Request $request, Response $response): void {
        $userId = (int) (Session::get('user_id') ?? (Session::get('user')['id'] ?? 0));
        $limit = max(1, min(50, (int) $request->query('limit', 10)));
        $notifications = $this->model->getRecentByUser($userId, $limit);
        $unreadCount = $this->model->getUnreadCount($userId);

        $this->json([
            'status'        => 'success',
            'unread_count'  => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Endpoint API untuk menandai semua notifikasi pengguna telah dibaca
     */
    public function markAllRead(Request $request, Response $response): void {
        $userId = (int) (Session::get('user_id') ?? (Session::get('user')['id'] ?? 0));
        $this->model->markAllAsRead($userId);
        $this->json([
            'status'  => 'success',
            'message' => 'Semua notifikasi telah ditandai sebagai dibaca.',
        ]);
    }

    /**
     * Endpoint API untuk menandai satu notifikasi telah dibaca
     */
    public function markRead(Request $request, Response $response, string $id): void {
        $userId = (int) (Session::get('user_id') ?? (Session::get('user')['id'] ?? 0));
        $success = $this->model->markAsRead((int)$id, $userId);
        $this->json([
            'status'  => $success ? 'success' : 'error',
            'message' => $success ? 'Notifikasi telah ditandai dibaca.' : 'Gagal memperbarui notifikasi.',
        ]);
    }
}
