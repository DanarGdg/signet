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

    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $limit = max(1, min(20, (int) $request->query('limit', 5)));
        $notifications = $this->model->getRecentByUser($userId, $limit);
        $unreadCount = $this->model->getUnreadCount($userId);

        $this->json([
            'status'        => 'success',
            'unread_count'  => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markAllRead(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $this->model->markAllAsRead($userId);
        $this->json(['status' => 'success']);
    }
}
