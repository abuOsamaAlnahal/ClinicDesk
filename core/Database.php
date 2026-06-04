<?php
declare(strict_types=1);

class Database
{

    private static ?Database $instance = null;

    private mysqli $conn;

    private function __construct()
    {
        $configFile = defined('DB_CONFIG_FILE')
            ? DB_CONFIG_FILE
            : dirname(__DIR__) . '/config/database.php';

        if (!is_file($configFile)) {

            throw new RuntimeException('Database configuration is missing.');
        }

        $config = require $configFile;
        if (!is_array($config)) {
            throw new RuntimeException('Database configuration is invalid.');
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        try {
            $this->conn = new mysqli(
                (string) ($config['host'] ?? 'localhost'),
                (string) ($config['user'] ?? 'root'),
                (string) ($config['pass'] ?? ''),
                (string) ($config['name'] ?? ''),
                (int) ($config['port'] ?? 3306)
            );
        } catch (\Throwable $e) {
            throw new RuntimeException('Database connection failed.');
        }

        if ($this->conn->connect_errno) {
            throw new RuntimeException('Database connection failed.');
        }

        $charset = (string) ($config['charset'] ?? 'utf8mb4');
        if (!$this->conn->set_charset($charset)) {
            throw new RuntimeException('Failed to set database charset.');
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function query(string $sql, string $types = '', array $params = []): mysqli_result|bool
    {
        $stmt = $this->conn->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException('Failed to prepare database statement.');
        }

        if ($types !== '' && $params !== []) {

            if (!$stmt->bind_param($types, ...$params)) {
                $stmt->close();
                throw new RuntimeException('Failed to bind database parameters.');
            }
        }

        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Failed to execute database query.');
        }

        $result = $stmt->get_result();
        $stmt->close();

        return $result === false ? true : $result;
    }

    public function lastInsertId(): int|string
    {
        return $this->conn->insert_id;
    }

    public function beginTransaction(): void
    {
        $this->conn->begin_transaction();
    }

    public function commit(): void
    {
        $this->conn->commit();
    }

    public function rollback(): void
    {
        $this->conn->rollback();
    }

    private function __clone() {}
    public function __wakeup(): void
    {
        throw new RuntimeException('Cannot unserialize a singleton.');
    }
}
