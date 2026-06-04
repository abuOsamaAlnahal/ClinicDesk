<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/UserModel.php';

class DoctorModel extends BaseModel
{
    private const MAX_FEE    = 999999.99;
    private const VALID_DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    private function selectWithJoins(): string
    {
        return 'SELECT d.*, u.name AS user_name, u.email AS user_email,
                       u.phone AS user_phone, u.avatar AS user_avatar,
                       u.is_active AS user_is_active,
                       s.name AS specialization_name
                  FROM doctors d
                  JOIN users u ON u.id = d.user_id
                  LEFT JOIN specializations s ON s.id = d.specialization_id';
    }

    public function findByUserId(int $userId): ?array
    {
        $sql = $this->selectWithJoins() . ' WHERE d.user_id = ? LIMIT 1';
        $res = $this->execute($sql, 'i', [$userId]);
        $row = $res->fetch_assoc();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $sql = $this->selectWithJoins() . ' WHERE d.id = ? LIMIT 1';
        $res = $this->execute($sql, 'i', [$id]);
        $row = $res->fetch_assoc();
        return $row ?: null;
    }

    public function countAll(): int
    {
        $res = $this->execute('SELECT COUNT(*) AS c FROM doctors');
        return (int) ($res->fetch_assoc()['c'] ?? 0);
    }

    public function getAll(): array
    {
        $sql = $this->selectWithJoins() . ' ORDER BY u.name ASC';
        $res = $this->execute($sql);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function getAllPaginated(int $offset): array
    {
        $sql = $this->selectWithJoins() . ' ORDER BY u.name ASC LIMIT ? OFFSET ?';
        $res = $this->execute($sql, 'ii', [ITEMS_PER_PAGE, max(0, $offset)]);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO doctors (user_id, specialization_id, bio, consultation_fee, available_days, photo)
                VALUES (?, ?, ?, ?, ?, ?)';
        $params = [
            (int) ($data['user_id'] ?? 0),
            (int) ($data['specialization_id'] ?? 0),
            isset($data['bio']) ? (string) $data['bio'] : null,
            (float) ($data['consultation_fee'] ?? 0),
            (string) ($data['available_days'] ?? 'Sun,Mon,Tue,Wed,Thu'),
            isset($data['photo']) ? (string) $data['photo'] : null,
        ];
        $this->execute($sql, 'iisdss', $params);
        return $this->lastInsertId();
    }

    public function update(int $doctorId, array $data): bool
    {
        $allowed = [
            'specialization_id' => 'i',
            'bio'               => 's',
            'consultation_fee'  => 'd',
            'available_days'    => 's',
            'photo'             => 's',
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
                } elseif ($type === 'd') {
                    $params[] = (float) $data[$col];
                } else {
                    $params[] = $data[$col] === null ? null : (string) $data[$col];
                }
            }
        }

        if ($set === []) {
            return false;
        }

        $types .= 'i';
        $params[] = $doctorId;
        $sql = 'UPDATE doctors SET ' . implode(', ', $set) . ' WHERE id = ?';
        return (bool) $this->execute($sql, $types, $params);
    }

    public function getAvailableDays(int $doctorId): array
    {
        $res = $this->execute('SELECT available_days FROM doctors WHERE id = ? LIMIT 1', 'i', [$doctorId]);
        $row = $res->fetch_assoc();
        if (!$row) {
            return [];
        }
        $days = trim((string) $row['available_days']);
        if ($days === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $days)), static fn ($d) => $d !== ''));
    }

    public function isSafeToDelete(int $id): bool
    {
        $res = $this->execute(
            'SELECT COUNT(*) AS c FROM appointments WHERE doctor_id = ?',
            'i',
            [$id]
        );
        return ((int) ($res->fetch_assoc()['c'] ?? 0)) === 0;
    }

    public function delete(int $id): bool
    {
        if (!$this->isSafeToDelete($id)) {
            return false;
        }
        return (bool) $this->execute('DELETE FROM doctors WHERE id = ?', 'i', [$id]);
    }

    public function validateProfile(array $input): array
    {
        $specId = (int) ($input['specialization_id'] ?? 0);
        $validIds = array_map(
            static fn ($r) => (int) $r['id'],
            $this->execute('SELECT id FROM specializations')->fetch_all(MYSQLI_ASSOC)
        );
        if ($specId <= 0 || !in_array($specId, $validIds, true)) {
            return ['error' => 'Please select a valid specialization.'];
        }

        $feeRaw = trim((string) ($input['consultation_fee'] ?? ''));
        if ($feeRaw === '' || !is_numeric($feeRaw)) {
            return ['error' => 'Consultation fee is required and must be a number.'];
        }
        $fee = (float) $feeRaw;
        if ($fee < 0 || $fee > self::MAX_FEE) {
            return ['error' => 'Consultation fee must be between 0 and 999999.99.'];
        }

        $postedDays = $input['available_days'] ?? [];
        if (!is_array($postedDays) || $postedDays === []) {
            return ['error' => 'Please select at least one available day.'];
        }
        foreach ($postedDays as $day) {
            if (!in_array($day, self::VALID_DAYS, true)) {
                return ['error' => 'An invalid day was selected.'];
            }
        }
        $orderedDays = array_values(array_filter(
            self::VALID_DAYS,
            static fn ($d) => in_array($d, $postedDays, true)
        ));
        if ($orderedDays === []) {
            return ['error' => 'Please select at least one available day.'];
        }

        $bio = trim((string) ($input['bio'] ?? ''));

        return ['data' => [
            'specialization_id' => $specId,
            'consultation_fee'  => $fee,
            'available_days'    => implode(',', $orderedDays),
            'bio'               => $bio === '' ? null : $bio,
        ]];
    }

    public function createWithUser(array $userData, array $profileData): int
    {
        $userModel = new UserModel();
        $this->db->beginTransaction();
        try {
            $userId = $userModel->create($userData);
            $profileData['user_id'] = $userId;
            $this->create($profileData);
            $this->db->commit();
            return $userId;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
