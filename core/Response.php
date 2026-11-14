<?php
declare(strict_types=1);

namespace Core;

class Response {
    public function setStatusCode(int $code): void {
        if (!headers_sent()) {
            http_response_code($code);
        }
    }

    /**
     * Set status code with fluent chaining
     */
    public function status(int $code): self {
        $this->setStatusCode($code);
        return $this;
    }

    public function redirect(string $url): void {
        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = base_url($url);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (!headers_sent()) {
            header('Location: ' . $url, true, 302);
        } else {
            echo "<script>window.location.href = '" . addslashes($url) . "';</script>";
        }
        exit;
    }

    public function json(array $data, int $code = 200): void {
        $this->setStatusCode($code);
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
