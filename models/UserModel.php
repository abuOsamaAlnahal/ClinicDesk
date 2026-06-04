<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class UserModel extends BaseModel
{
    public function findById(int $id): ?array
    {
        $res = $this->execute('SELECT * FROM users WHERE id = ? LIMIT 1', 'i', [$id]);
        $row = $res->fetch_assoc();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $res = $this->execute('SELECT * FROM users WHERE email = ? LIMIT 1', 's', [$email]);
        $row = $res->fetch_assoc();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO users (name, email, password, role, phone, avatar, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?)';
        $params = [
            (string) ($data['name'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['password'] ?? ''),
            (string) ($data['role'] ?? 'patient'),
            isset($data['phone']) ? (string) $data['phone'] : null,
            isset($data['avatar']) ? (string) $data['avatar'] : null,
            isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ];
        $this->execute($sql, 'ssssssi', $params);
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $allowed = [
            'name'   => 's',
            'phone'  => 's',
            'avatar' => 's',
        ];

        $set = [];
        $types = '';
        $params = [];
        foreach ($allowed as $col => $type) {
            if (array_key_exists($col, $data)) {
                $set[] = "$col = ?";
                $types .= $type;
                if ($type === 'i') {
                    $params[] = (int) $data[$col];
                } else {
                    $params[] = $data[$col] === null ? null : (string) $data[$col];
                }
            }
        }

        if ($set === []) {
            return false;
        }

        $types .= 'i';
        $params[] = $id;
        $sql = 'UPDATE users SET ' . implode(', ', $set) . ' WHERE id = ?';
        return (bool) $this->execute($sql, $types, $params);
    }

    public function updatePassword(int $id, string $newHash): bool
    {
        return (bool) $this->execute(
            'UPDATE users SET password = ? WHERE id = ?',
            'si',
            [$newHash, $id]
        );
    }

    private function listFilters(string $role, string $search): array
    {
        $conds = [];
        $types = '';
        $params = [];

        if ($role !== '') {
            $conds[] = 'role = ?';
            $types .= 's';
            $params[] = $role;
        }
        if ($search !== '') {
            $conds[] = '(name LIKE ? OR email LIKE ?)';
            $types .= 'ss';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $where = $conds === [] ? '' : ' WHERE ' . implode(' AND ', $conds);
        return [$where, $types, $params];
    }

    public function getAllPaginated(int $offset, string $role = '', string $search = ''): array
    {
        [$where, $types, $params] = $this->listFilters($role, $search);

        $sql = 'SELECT * FROM users' . $where . ' ORDER BY id DESC LIMIT ? OFFSET ?';
        $types .= 'ii';
        $params[] = ITEMS_PER_PAGE;
        $params[] = max(0, $offset);

        $res = $this->execute($sql, $types, $params);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function countAll(string $role = '', string $search = ''): int
    {
        [$where, $types, $params] = $this->listFilters($role, $search);

        $res = $this->execute('SELECT COUNT(*) AS c FROM users' . $where, $types, $params);
        return (int) ($res->fetch_assoc()['c'] ?? 0);
    }

    public function toggleActive(int $id): bool
    {
        return (bool) $this->execute(
            'UPDATE users SET is_active = 1 - is_active WHERE id = ?',
            'i',
            [$id]
        );
    }
}
