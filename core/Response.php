<?php
declare(strict_types=1);

namespace Core;

class Response {
    private ?int $statusCode = null;

    public function setStatusCode(int $code): void {
        $this->statusCode = $code;
        if (!headers_sent()) {
            http_response_code($code);
        }
    }

    public function getStatusCode(): int {
        if ($this->statusCode !== null) {
            return $this->statusCode;
        }
        $current = http_response_code();
        return is_int($current) && $current >= 100 ? $current : 200;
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

    public function json(array $data, ?int $code = null): void {
        $effectiveCode = $code ?? $this->getStatusCode();
        $this->setStatusCode($effectiveCode);
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
