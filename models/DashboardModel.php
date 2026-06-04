<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class DashboardModel extends BaseModel
{

    public function adminCounts(): array
    {
        $sql = 'SELECT
                  (SELECT COUNT(*) FROM users) AS total_users,
                  (SELECT COUNT(*) FROM appointments) AS total_appointments,
                  (SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE()) AS appointments_today,
                  (SELECT COUNT(*) FROM appointments WHERE status = "pending") AS pending_appointments,
                  (SELECT COUNT(*) FROM appointments WHERE status = "completed") AS completed_appointments,
                  (SELECT COUNT(*) FROM prescriptions) AS total_prescriptions';
        return array_map('intval', $this->execute($sql)->fetch_assoc() ?? []);
    }

    public function usersByRole(): array
    {
        $res = $this->execute('SELECT role, COUNT(*) AS total FROM users GROUP BY role');
        $out = [];
        foreach ($res->fetch_all(MYSQLI_ASSOC) as $row) {
            $out[(string) $row['role']] = (int) $row['total'];
        }
        return $out;
    }

    public function appointmentsThisWeekByStatus(): array
    {
        $res = $this->execute(
            'SELECT status, COUNT(*) AS total
               FROM appointments
              WHERE WEEK(appt_date) = WEEK(NOW())
                AND YEAR(appt_date) = YEAR(NOW())
              GROUP BY status'
        );
        $out = ['pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0];
        foreach ($res->fetch_all(MYSQLI_ASSOC) as $row) {
            $out[(string) $row['status']] = (int) $row['total'];
        }
        return $out;
    }

    public function adminLatestAppointments(int $limit): array
    {
        $sql = 'SELECT a.id, a.appt_date, a.appt_time, a.status,
                       pu.name AS patient_name, du.name AS doctor_name
                  FROM appointments a
                  JOIN users pu ON pu.id = a.patient_id
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
              ORDER BY a.created_at DESC, a.id DESC
                 LIMIT ?';
        return $this->execute($sql, 'i', [$limit])->fetch_all(MYSQLI_ASSOC);
    }

    public function doctorCounts(int $doctorProfileId): array
    {
        $sql = 'SELECT
                  (SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appt_date = CURDATE()) AS today_count,
                  (SELECT COUNT(*) FROM appointments WHERE doctor_id = ?
                     AND MONTH(appt_date) = MONTH(CURDATE())
                     AND YEAR(appt_date) = YEAR(CURDATE())) AS month_count,
                  (SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = "pending") AS pending_count,
                  (SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = "confirmed") AS confirmed_count,
                  (SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = "completed") AS completed_count,
                  (SELECT COUNT(*) FROM prescriptions p
                     JOIN appointments a ON a.id = p.appointment_id
                    WHERE a.doctor_id = ?) AS prescriptions_count';
        $row = $this->execute($sql, 'iiiiii', array_fill(0, 6, $doctorProfileId))->fetch_assoc() ?? [];
        return array_map('intval', $row);
    }

    public function doctorToday(int $doctorProfileId): array
    {
        $sql = 'SELECT a.id, a.appt_time, a.status, a.reason, pu.name AS patient_name
                  FROM appointments a
                  JOIN users pu ON pu.id = a.patient_id
                 WHERE a.doctor_id = ? AND a.appt_date = CURDATE()
              ORDER BY a.appt_time ASC';
        return $this->execute($sql, 'i', [$doctorProfileId])->fetch_all(MYSQLI_ASSOC);
    }

    public function doctorUpcoming(int $doctorProfileId, int $limit): array
    {
        $sql = 'SELECT a.id, a.appt_date, a.appt_time, a.status, pu.name AS patient_name
                  FROM appointments a
                  JOIN users pu ON pu.id = a.patient_id
                 WHERE a.doctor_id = ? AND a.appt_date >= CURDATE() AND a.status <> "cancelled"
              ORDER BY a.appt_date ASC, a.appt_time ASC
                 LIMIT ?';
        return $this->execute($sql, 'ii', [$doctorProfileId, $limit])->fetch_all(MYSQLI_ASSOC);
    }

    public function patientCounts(int $patientId): array
    {
        $sql = 'SELECT
                  (SELECT COUNT(*) FROM appointments WHERE patient_id = ?) AS total,
                  (SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = "pending") AS pending,
                  (SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = "confirmed") AS confirmed,
                  (SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = "completed") AS completed,
                  (SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = "cancelled") AS cancelled,
                  (SELECT COUNT(*) FROM prescriptions p
                     JOIN appointments a ON a.id = p.appointment_id
                    WHERE a.patient_id = ?) AS prescriptions';
        $row = $this->execute($sql, 'iiiiii', array_fill(0, 6, $patientId))->fetch_assoc() ?? [];
        return array_map('intval', $row);
    }

    public function patientUpcoming(int $patientId, int $limit): array
    {
        $sql = 'SELECT a.id, a.appt_date, a.appt_time, a.status,
                       du.name AS doctor_name, s.name AS specialization_name
                  FROM appointments a
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
                  LEFT JOIN specializations s ON s.id = d.specialization_id
                 WHERE a.patient_id = ? AND a.appt_date >= CURDATE() AND a.status <> "cancelled"
              ORDER BY a.appt_date ASC, a.appt_time ASC
                 LIMIT ?';
        return $this->execute($sql, 'ii', [$patientId, $limit])->fetch_all(MYSQLI_ASSOC);
    }

    public function patientRecentPrescriptions(int $patientId, int $limit): array
    {
        $sql = 'SELECT p.id, p.diagnosis, p.file_path, p.created_at,
                       a.appt_date, du.name AS doctor_name
                  FROM prescriptions p
                  JOIN appointments a ON a.id = p.appointment_id
                  JOIN doctors d ON d.id = a.doctor_id
                  JOIN users du ON du.id = d.user_id
                 WHERE a.patient_id = ?
              ORDER BY p.created_at DESC
                 LIMIT ?';
        return $this->execute($sql, 'ii', [$patientId, $limit])->fetch_all(MYSQLI_ASSOC);
    }
}
