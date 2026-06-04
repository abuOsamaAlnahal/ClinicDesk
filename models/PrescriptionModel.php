<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class PrescriptionModel extends BaseModel
{

    private function selectWithJoins(): string
    {
        return 'SELECT p.*, a.patient_id, a.doctor_id, a.appt_date, a.appt_time,
                       a.status AS appt_status,
                       pu.name AS patient_name, du.name AS doctor_name,
                       s.name AS specialization_name
                  FROM prescriptions p
                  JOIN appointments a ON a.id = p.appointment_id
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
                  JOIN users pu ON pu.id = a.patient_id
                  LEFT JOIN specializations s ON s.id = d.specialization_id';
    }

    public function findByAppointmentId(int $apptId): ?array
    {
        $res = $this->execute(
            'SELECT * FROM prescriptions WHERE appointment_id = ? LIMIT 1',
            'i',
            [$apptId]
        );
        $row = $res->fetch_assoc();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $sql = $this->selectWithJoins() . ' WHERE p.id = ? LIMIT 1';
        $res = $this->execute($sql, 'i', [$id]);
        $row = $res->fetch_assoc();
        return $row ?: null;
    }

    public function getByDoctor(int $doctorProfileId): array
    {
        $sql = $this->selectWithJoins() . ' WHERE a.doctor_id = ? ORDER BY p.created_at DESC';
        $res = $this->execute($sql, 'i', [$doctorProfileId]);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function getAll(): array
    {
        $sql = $this->selectWithJoins() . ' ORDER BY p.created_at DESC';
        $res = $this->execute($sql);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO prescriptions (appointment_id, diagnosis, medications, notes, file_path)
                VALUES (?, ?, ?, ?, ?)';
        $params = [
            (int) ($data['appointment_id'] ?? 0),
            (string) ($data['diagnosis'] ?? ''),
            (string) ($data['medications'] ?? ''),
            isset($data['notes']) ? (string) $data['notes'] : null,
            isset($data['file_path']) ? (string) $data['file_path'] : null,
        ];
        $this->execute($sql, 'issss', $params);
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $allowed = [
            'diagnosis'   => 's',
            'medications' => 's',
            'notes'       => 's',
            'file_path'   => 's',
        ];

        $set = [];
        $types = '';
        $params = [];
        foreach ($allowed as $col => $type) {
            if (array_key_exists($col, $data)) {
                $set[] = "$col = ?";
                $types .= $type;
                $params[] = $data[$col] === null ? null : (string) $data[$col];
            }
        }

        if ($set === []) {
            return false;
        }

        $types .= 'i';
        $params[] = $id;
        $sql = 'UPDATE prescriptions SET ' . implode(', ', $set) . ' WHERE id = ?';
        return (bool) $this->execute($sql, $types, $params);
    }

    public function getByPatient(int $patientId): array
    {
        $sql = 'SELECT p.*, a.appt_date, a.appt_time, du.name AS doctor_name
                  FROM prescriptions p
                  JOIN appointments a ON a.id = p.appointment_id
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
                 WHERE a.patient_id = ?
              ORDER BY p.created_at DESC';
        $res = $this->execute($sql, 'i', [$patientId]);
        return $res->fetch_all(MYSQLI_ASSOC);
    }
}
