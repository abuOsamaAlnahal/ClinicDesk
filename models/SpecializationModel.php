<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class SpecializationModel extends BaseModel
{

    public function getAll(): array
    {
        $res = $this->execute('SELECT * FROM specializations ORDER BY name ASC');
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function create(string $name): int
    {
        $this->execute('INSERT INTO specializations (name) VALUES (?)', 's', [$name]);
        return $this->lastInsertId();
    }

    public function delete(int $id): bool
    {
        if (!$this->isSafeToDelete($id)) {
            return false;
        }
        return (bool) $this->execute('DELETE FROM specializations WHERE id = ?', 'i', [$id]);
    }

    public function isSafeToDelete(int $id): bool
    {
        $res = $this->execute(
            'SELECT COUNT(*) AS c FROM doctors WHERE specialization_id = ?',
            'i',
            [$id]
        );
        return ((int) ($res->fetch_assoc()['c'] ?? 0)) === 0;
    }
}
