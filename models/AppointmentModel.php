<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class AppointmentModel extends BaseModel
{

    private function buildFilterClauses(array $filters): array
    {
        $conds = [];
        $types = '';
        $params = [];

        if (!empty($filters['status'])) {
            $conds[] = 'a.status = ?';
            $types .= 's';
            $params[] = (string) $filters['status'];
        }
        if (!empty($filters['date'])) {
            $conds[] = 'a.appt_date = ?';
            $types .= 's';
            $params[] = (string) $filters['date'];
        }
        if (!empty($filters['from'])) {
            $conds[] = 'a.appt_date >= ?';
            $types .= 's';
            $params[] = (string) $filters['from'];
        }
        if (!empty($filters['to'])) {
            $conds[] = 'a.appt_date <= ?';
            $types .= 's';
            $params[] = (string) $filters['to'];
        }
        if (!empty($filters['doctor_id'])) {
            $conds[] = 'a.doctor_id = ?';
            $types .= 'i';
            $params[] = (int) $filters['doctor_id'];
        }
        if (!empty($filters['patient_id'])) {
            $conds[] = 'a.patient_id = ?';
            $types .= 'i';
            $params[] = (int) $filters['patient_id'];
        }
        if (!empty($filters['patient_name'])) {
            $conds[] = 'pu.name LIKE ?';
            $types .= 's';
            $params[] = '%' . (string) $filters['patient_name'] . '%';
        }

        return [$conds, $types, $params];
    }

    public function book(array $data): bool
    {
        $doctorId = (int) ($data['doctor_id'] ?? 0);
        $date     = (string) ($data['appt_date'] ?? '');
        $time     = (string) ($data['appt_time'] ?? '');

        if ($this->hasConflict($doctorId, $date, $time)) {
            return false;
        }

        $sql = 'INSERT INTO appointments (patient_id, doctor_id, appt_date, appt_time, status, reason)
                VALUES (?, ?, ?, ?, ?, ?)';
        $params = [
            (int) ($data['patient_id'] ?? 0),
            $doctorId,
            $date,
            $time,
            (string) ($data['status'] ?? 'pending'),
            isset($data['reason']) ? (string) $data['reason'] : null,
        ];
        return (bool) $this->execute($sql, 'iissss', $params);
    }

    public function hasConflict(int $doctorId, string $date, string $time): bool
    {
        $res = $this->execute(
            'SELECT 1 FROM appointments WHERE doctor_id = ? AND appt_date = ? AND appt_time = ? LIMIT 1',
            'iss',
            [$doctorId, $date, $time]
        );
        return $res->num_rows > 0;
    }

    public function getByPatient(int $patientId, int $offset, array $filters): array
    {
        [$conds, $types, $params] = $this->buildFilterClauses($filters);
        $conds[] = 'a.patient_id = ?';
        $types .= 'i';
        $params[] = $patientId;

        $sql = 'SELECT a.*, du.name AS doctor_name, s.name AS specialization_name
                  FROM appointments a
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
                  LEFT JOIN specializations s ON s.id = d.specialization_id
                 WHERE ' . implode(' AND ', $conds) . '
              ORDER BY a.appt_date DESC, a.appt_time DESC
                 LIMIT ? OFFSET ?';
        $types .= 'ii';
        $params[] = ITEMS_PER_PAGE;
        $params[] = max(0, $offset);

        $res = $this->execute($sql, $types, $params);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function getByDoctor(int $doctorId, int $offset, array $filters): array
    {
        [$conds, $types, $params] = $this->buildFilterClauses($filters);
        $conds[] = 'a.doctor_id = ?';
        $types .= 'i';
        $params[] = $doctorId;

        $sql = 'SELECT a.*, pu.name AS patient_name, pu.phone AS patient_phone
                  FROM appointments a
                  JOIN users pu ON pu.id = a.patient_id
                 WHERE ' . implode(' AND ', $conds) . '
              ORDER BY a.appt_date DESC, a.appt_time DESC
                 LIMIT ? OFFSET ?';
        $types .= 'ii';
        $params[] = ITEMS_PER_PAGE;
        $params[] = max(0, $offset);

        $res = $this->execute($sql, $types, $params);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function getTodayByDoctor(int $doctorId): array
    {
        $sql = 'SELECT a.*, pu.name AS patient_name, pu.phone AS patient_phone
                  FROM appointments a
                  JOIN users pu ON pu.id = a.patient_id
                 WHERE a.doctor_id = ? AND a.appt_date = CURDATE()
              ORDER BY a.appt_time ASC';
        $res = $this->execute($sql, 'i', [$doctorId]);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function getAll(int $offset, array $filters): array
    {
        [$conds, $types, $params] = $this->buildFilterClauses($filters);
        $where = $conds === [] ? '' : ' WHERE ' . implode(' AND ', $conds);

        $sql = 'SELECT a.*, pu.name AS patient_name, du.name AS doctor_name,
                       s.name AS specialization_name
                  FROM appointments a
                  JOIN users pu ON pu.id = a.patient_id
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
                  LEFT JOIN specializations s ON s.id = d.specialization_id'
                . $where . '
              ORDER BY a.appt_date DESC, a.appt_time DESC
                 LIMIT ? OFFSET ?';
        $types .= 'ii';
        $params[] = ITEMS_PER_PAGE;
        $params[] = max(0, $offset);

        $res = $this->execute($sql, $types, $params);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function countFiltered(string $scope, int $scopeId, array $filters): int
    {
        [$conds, $types, $params] = $this->buildFilterClauses($filters);

        if ($scope === 'patient') {
            $conds[] = 'a.patient_id = ?';
            $types .= 'i';
            $params[] = $scopeId;
        } elseif ($scope === 'doctor') {
            $conds[] = 'a.doctor_id = ?';
            $types .= 'i';
            $params[] = $scopeId;
        }

        $where = $conds === [] ? '' : ' WHERE ' . implode(' AND ', $conds);
        $join = !empty($filters['patient_name']) ? ' JOIN users pu ON pu.id = a.patient_id' : '';
        $res = $this->execute('SELECT COUNT(*) AS c FROM appointments a' . $join . $where, $types, $params);
        return (int) ($res->fetch_assoc()['c'] ?? 0);
    }

    public function updateStatus(int $id, string $status, string $notes = ''): bool
    {
        if ($notes !== '') {
            return (bool) $this->execute(
                'UPDATE appointments SET status = ?, doctor_notes = ? WHERE id = ?',
                'ssi',
                [$status, $notes, $id]
            );
        }
        return (bool) $this->execute(
            'UPDATE appointments SET status = ? WHERE id = ?',
            'si',
            [$status, $id]
        );
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT a.*, pu.name AS patient_name, du.name AS doctor_name,
                       s.name AS specialization_name
                  FROM appointments a
                  JOIN users pu ON pu.id = a.patient_id
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
                  LEFT JOIN specializations s ON s.id = d.specialization_id
                 WHERE a.id = ? LIMIT 1';
        $res = $this->execute($sql, 'i', [$id]);
        $row = $res->fetch_assoc();
        return $row ?: null;
    }
}
