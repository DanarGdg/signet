<?php
declare(strict_types=1);

namespace Core;

class Controller {
    public function render(string $view, array $data = [], string $layout = 'app'): void {
        extract($data);

        $viewPath = BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewPath)) {
            die("File view [{$view}] tidak ditemukan di {$viewPath}");
        }

        ob_start();
        include $viewPath;
        $content = ob_get_clean();

        if ($layout === 'none') {
            echo $content;
            return;
        }

        $layoutPath = BASE_PATH . '/app/Views/layouts/' . $layout . '.php';
        if (!file_exists($layoutPath)) {
            echo $content;
            return;
        }

        include $layoutPath;
    }

    public function json(array $data, int $code = 200): void {
        (new Response())->json($data, $code);
    }

    public function redirect(string $url): void {
        (new Response())->redirect($url);
    }

    public function flash(string $type, string $message): void {
        \App\Helpers\Flash::set($type, $message);
    }

    /**
     * Memastikan pengguna memiliki sesi login aktif dan peran yang sesuai.
     * Mengembalikan data user dari basis data, atau null jika ditolak (sudah mengirim respon 401/403/redirect).
     */
    protected function requireAuthenticatedRole(Request $request, Response $response, string $requiredRole): ?array {
        $userId = (int) \App\Helpers\Session::get('user_id');
        $user = $userId > 0 ? (new \App\Models\User())->find($userId) : null;
        $isAjax = $request->isAjax()
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_contains($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '', 'XMLHttpRequest');

        if ($userId <= 0 || !$user || (int) ($user['is_active'] ?? 0) !== 1) {
            \App\Helpers\Session::destroy();
            if ($isAjax) {
                $response->json(['success' => false, 'message' => 'Sesi Anda telah berakhir atau akun tidak aktif. Silakan masuk kembali.'], 401);
                return null;
            }
            \App\Helpers\Session::start();
            \App\Helpers\Flash::set('danger', 'Sesi Anda telah berakhir atau akun tidak aktif. Silakan masuk kembali.');
            $response->redirect('/login');
            return null;
        }

        if ((string) ($user['role'] ?? '') !== $requiredRole) {
            if ($isAjax) {
                $response->json(['success' => false, 'message' => 'Akses ditolak untuk peran Anda.'], 403);
                return null;
            }
            $response->setStatusCode(403);
            \App\Helpers\Flash::set('danger', 'Akses ditolak: Anda tidak memiliki hak akses ke halaman ini.');
            $response->redirect('/login');
            return null;
        }

        return $user;
    }
}
