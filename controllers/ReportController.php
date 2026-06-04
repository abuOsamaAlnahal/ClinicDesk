<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once MODELS_PATH . '/ReportModel.php';
require_once MODELS_PATH . '/DoctorModel.php';

class ReportController
{
    private const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];

    private ReportModel $reports;
    private DoctorModel $doctors;

    public function __construct()
    {
        $this->reports = new ReportModel();
        $this->doctors = new DoctorModel();
    }

    public function index(): void
    {
        Auth::requireRole('admin');

        [$filters, $filterValues, $warnings, $valid] = $this->collectFilters();
        foreach ($warnings as $w) {
            set_flash('error', $w);
        }

        $user        = Auth::currentUser();
        $rows        = $valid ? $this->reports->getReport($filters) : [];
        $statusCounts = $this->statusCounts($rows);
        $doctorsList = $this->doctors->getAll();

        require VIEWS_PATH . '/reports/index.php';
    }

    public function exportCsv(): void
    {
        Auth::requireRole('admin');

        [$filters, , , $valid] = $this->collectFilters();
        if (!$valid) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Invalid report filters.';
            exit;
        }
        $rows = $this->reports->getReport($filters);

        $filename = 'clinicdesk_appointments_report_' . date('Ymd_His') . '.csv';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, no-store');

        $out = fopen('php://output', 'w');

        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'ID', 'Patient Name', 'Patient Email', 'Doctor Name', 'Doctor Email',
            'Specialization', 'Date', 'Time', 'Status', 'Reason', 'Doctor Notes',
            'Prescription', 'Created At',
        ]);

        foreach ($rows as $r) {
            fputcsv($out, array_map([$this, 'csvCell'], [
                (string) $r['id'],
                (string) ($r['patient_name'] ?? ''),
                (string) ($r['patient_email'] ?? ''),
                (string) ($r['doctor_name'] ?? ''),
                (string) ($r['doctor_email'] ?? ''),
                (string) ($r['specialization_name'] ?? ''),
                (string) ($r['appt_date'] ?? ''),
                (string) ($r['appt_time'] ?? ''),
                (string) ($r['status'] ?? ''),
                (string) ($r['reason'] ?? ''),
                (string) ($r['doctor_notes'] ?? ''),
                ((int) ($r['has_prescription'] ?? 0) === 1) ? 'Yes' : 'No',
                (string) ($r['created_at'] ?? ''),
            ]));
        }

        fclose($out);
        exit;
    }

    private function collectFilters(): array
    {
        $filters  = [];
        $values   = ['status' => '', 'doctor_id' => '', 'patient_name' => '', 'start_date' => '', 'end_date' => ''];
        $warnings = [];
        $valid    = true;

        $status = sanitize($_GET['status'] ?? '');
        if ($status !== '') {
            if (in_array($status, self::STATUSES, true)) {
                $filters['status'] = $status;
                $values['status']  = $status;
            } else {
                $warnings[] = 'Invalid status filter was ignored.';
            }
        }

        $doctorId = (int) ($_GET['doctor_id'] ?? 0);
        if ($doctorId > 0) {
            if ($this->doctors->findById($doctorId) !== null) {
                $filters['doctor_id'] = $doctorId;
                $values['doctor_id']  = (string) $doctorId;
            } else {
                $warnings[] = 'Selected doctor was not found; filter ignored.';
            }
        }

        $patientName = sanitize($_GET['patient_name'] ?? '');
        if ($patientName !== '') {
            $filters['patient_name'] = $patientName;
            $values['patient_name']  = $patientName;
        }

        $start = sanitize($_GET['start_date'] ?? $_GET['date_from'] ?? '');
        $end   = sanitize($_GET['end_date'] ?? $_GET['date_to'] ?? '');
        $values['start_date'] = $start;
        $values['end_date'] = $end;

        if (!$this->isValidDate($start) || !$this->isValidDate($end)) {
            $warnings[] = 'Start date and end date are required.';
            $valid = false;
        } elseif ($start > $end) {
            $warnings[] = 'Start date must be before or equal to end date.';
            $valid = false;
        } else {
            $filters['from'] = $start;
            $filters['to'] = $end;
        }

        return [$filters, $values, $warnings, $valid];
    }

    private function isValidDate(string $date): bool
    {
        if ($date === '') {
            return false;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    private function csvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }
        return $value;
    }

    private function statusCounts(array $rows): array
    {
        $counts = ['pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }
        return $counts;
    }
}
