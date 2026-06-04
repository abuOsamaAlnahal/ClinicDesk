<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

abstract class BaseModel
{

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    protected function execute(string $sql, string $types = '', array $params = []): mysqli_result|bool
    {
        return $this->db->query($sql, $types, $params);
    }

    protected function lastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }
}
