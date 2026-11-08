<?php
declare(strict_types=1);

namespace Core;

class Router {
    protected array $routes = [];

    public function get(string $path, array|callable $callback, array $middleware = []): void {
        $this->addRoute('GET', $path, $callback, $middleware);
    }

    public function post(string $path, array|callable $callback, array $middleware = []): void {
        $this->addRoute('POST', $path, $callback, $middleware);
    }

    public function getRoutes(): array {
        return $this->routes;
    }

    protected function addRoute(string $method, string $path, array|callable $callback, array $middleware = []): void {
        $normalizedPath = $this->normalizePath($path);
        $this->routes[$method][$normalizedPath] = [
            'callback'   => $callback,
            'middleware' => $middleware,
        ];
    }

    protected function normalizePath(string $path): string {
        $path = '/' . trim($path, '/');
        return $path === '' ? '/' : $path;
    }

    public function resolve(Request $request, Response $response): void {
        $method = $request->getMethod();
        $path = $this->normalizePath($request->getPath());

        foreach ($this->routes[$method] ?? [] as $routePath => $route) {
            // Konversi placeholder {param} menjadi regex match
            $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $routePath);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $path, $matches)) {
                array_shift($matches); // Hilangkan match pertama (full path)

                // Eksekusi Middleware
                foreach ($route['middleware'] as $mw) {
                    Middleware::execute($mw);
                }

                $callback = $route['callback'];

                // Callback fungsi anonim
                if (is_callable($callback)) {
                    call_user_func_array($callback, array_merge([$request, $response], $matches));
                    return;
                }

                // Callback Controller & Method [ControllerClass, 'methodName']
                if (is_array($callback)) {
                    [$controllerClass, $action] = $callback;
                    if (class_exists($controllerClass)) {
                        $controller = new $controllerClass();
                        if (method_exists($controller, $action)) {
                            call_user_func_array([$controller, $action], array_merge([$request, $response], $matches));
                            return;
                        }
                    }
                }
            }
        }

        // Tampilkan 404 jika route tidak cocok
        $response->setStatusCode(404);
        $error404 = BASE_PATH . '/app/Views/errors/404.php';
        if (file_exists($error404)) {
            require_once $error404;
        } else {
            echo "<h1>404 Halaman Tidak Ditemukan</h1><p>Halaman yang Anda tuju tidak tersedia.</p>";
        }
        exit;
    }
}
