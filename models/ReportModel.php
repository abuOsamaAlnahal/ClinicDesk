<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class ReportModel extends BaseModel
{

    private function buildWhere(array $filters): array
    {
        $conds = [];
        $types = '';
        $params = [];

        if (!empty($filters['status'])) {
            $conds[] = 'a.status = ?';
            $types .= 's';
            $params[] = (string) $filters['status'];
        }
        if (!empty($filters['doctor_id'])) {
            $conds[] = 'a.doctor_id = ?';
            $types .= 'i';
            $params[] = (int) $filters['doctor_id'];
        }
        if (!empty($filters['patient_name'])) {
            $conds[] = 'pu.name LIKE ?';
            $types .= 's';
            $params[] = '%' . (string) $filters['patient_name'] . '%';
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

        return [$conds, $types, $params];
    }

    public function getReport(array $filters): array
    {
        [$conds, $types, $params] = $this->buildWhere($filters);
        $where = $conds === [] ? '' : ' WHERE ' . implode(' AND ', $conds);

        $sql = 'SELECT a.id, a.appt_date, a.appt_time, a.status, a.reason,
                       a.doctor_notes, a.created_at,
                       pu.name AS patient_name, pu.email AS patient_email,
                       du.name AS doctor_name, du.email AS doctor_email,
                       s.name AS specialization_name,
                       (CASE WHEN p.id IS NULL THEN 0 ELSE 1 END) AS has_prescription
                  FROM appointments a
                  JOIN users pu ON pu.id = a.patient_id
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
                  LEFT JOIN specializations s ON s.id = d.specialization_id
                  LEFT JOIN prescriptions p ON p.appointment_id = a.id'
                . $where . '
              ORDER BY a.appt_date DESC, a.appt_time DESC, a.id DESC';

        if ($types === '') {
            return $this->execute($sql)->fetch_all(MYSQLI_ASSOC);
        }
        return $this->execute($sql, $types, $params)->fetch_all(MYSQLI_ASSOC);
    }
}
