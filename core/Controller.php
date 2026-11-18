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

    public function flash(string $key, mixed $value): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'][$key] = $value;
    }
}
