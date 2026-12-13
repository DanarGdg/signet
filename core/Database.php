<?php
declare(strict_types=1);

namespace Core;

use PDO;
use PDOException;

class Database {
    private static ?Database $instance = null;
    private ?PDO $connection = null;

    private function __construct() {
        $config = require BASE_PATH . '/config/database.php';

        $charset = $config['charset'] ?? 'UTF8';
        $dsn = sprintf(
            "%s:host=%s;port=%d;dbname=%s;options='--client_encoding=%s'",
            $config['driver'],
            $config['host'],
            $config['port'],
            $config['database'],
            $charset
        );

        try {
            $this->connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );
        } catch (PDOException $e) {
            $this->connection = null;
            error_log('Koneksi Database Gagal: ' . $e->getMessage());
        }
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): ?PDO {
        return $this->connection;
    }

    // Mencegah cloning dan unserialize singleton
    private function __clone() {
    }
    public function __wakeup() {
        throw new \Exception("Tidak dapat melakukan unserialize singleton Database.");
    }
}
