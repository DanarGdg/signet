<?php
declare(strict_types=1);

namespace Core;

class Request {
    public function getMethod(): string {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function getPath(): string {
        $path = $_SERVER['REQUEST_URI'] ?? '/';
        $position = strpos($path, '?');
        if ($position !== false) {
            $path = substr($path, 0, $position);
        }

        // Tangani subdirektori (misal: /signet/public atau /signet)
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $scriptDir = dirname($scriptName);
        
        // Cek jika URI diawali scriptDir
        if ($scriptDir !== '/' && $scriptDir !== '\\' && strpos($path, $scriptDir) === 0) {
            $path = substr($path, strlen($scriptDir));
        }

        // Hapus juga /public jika tersisa
        if (strpos($path, '/public') === 0) {
            $path = substr($path, 7);
        }

        $path = '/' . trim($path, '/');
        return $path === '' ? '/' : $path;
    }

    public function isPost(): bool {
        return $this->getMethod() === 'POST';
    }

    public function isGet(): bool {
        return $this->getMethod() === 'GET';
    }

    public function getBody(): array {
        $body = [];
        if ($this->isGet()) {
            foreach ($_GET as $key => $value) {
                if (is_string($value)) {
                    $body[$key] = trim($value);
                } else {
                    $body[$key] = $value;
                }
            }
        }
        if ($this->isPost()) {
            $rawInput = file_get_contents('php://input');
            if (!empty($rawInput)) {
                $jsonData = json_decode($rawInput, true);
                if (is_array($jsonData)) {
                    foreach ($jsonData as $key => $value) {
                        $body[$key] = is_string($value) ? trim($value) : $value;
                    }
                }
            }
            foreach ($_POST as $key => $value) {
                if (is_string($value)) {
                    $body[$key] = trim($value);
                } else {
                    $body[$key] = $value;
                }
            }
        }
        return $body;
    }

    public function input(string $key, mixed $default = null): mixed {
        $body = $this->getBody();
        return $body[$key] ?? $default;
    }

    public function query(?string $key = null, mixed $default = null): mixed {
        if ($key === null) {
            return $_GET;
        }
        return $_GET[$key] ?? $default;
    }

    public function get(string $key, mixed $default = null): mixed {
        return $this->input($key, $default);
    }

    /**
     * Cek apakah permintaan saat ini adalah AJAX atau Fetch JSON
     */
    public function isAjax(): bool {
        $xRequestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $httpAccept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');

        return $xRequestedWith === 'xmlhttprequest' 
            || str_contains($httpAccept, 'application/json');
    }

    /**
     * Ambil data $_SERVER
     */
    public function server(string $key, mixed $default = null): mixed {
        return $_SERVER[$key] ?? $default;
    }

    /**
     * Ambil HTTP Header
     */
    public function header(string $name, mixed $default = null): mixed {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $_SERVER[$key] ?? $_SERVER[strtoupper($name)] ?? $default;
    }

    /**
     * Ambil IP Address client
     */
    public function getIp(): string {
        $ip = $_SERVER['HTTP_CLIENT_IP']
            ?? $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '127.0.0.1';

        // Jika terdapat multiple IP pada X-Forwarded-For, ambil IP pertama
        if (str_contains($ip, ',')) {
            $ip = trim(explode(',', $ip)[0]);
        }

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }

    /**
     * Alias untuk getIp()
     */
    public function ip(): string {
        return $this->getIp();
    }

    /**
     * Ambil User Agent client
     */
    public function getUserAgent(): string {
        return (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    /**
     * Alias untuk getUserAgent()
     */
    public function userAgent(): string {
        return $this->getUserAgent();
    }
}
