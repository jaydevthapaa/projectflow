<?php

namespace App\Services\Reports;

class ReportExportFormatter
{
    public static function headings(string $report): array
    {
        return match ($report) {
            'projects' => [
                'Project', 'Status', 'Manager', 'Start date', 'End date',
                'Total tasks', 'Completed', 'Pending', 'Overdue',
                'Average completion time (hours)',
            ],
            'employees' => [
                'Employee', 'Department', 'Active tasks',
                'Completed tasks', 'Overdue tasks', 'Hours logged',
            ],
            'departments' => [
                'Department', 'Employees', 'Projects', 'Tasks',
                'Completed tasks', 'Overdue tasks', 'Completion rate (%)',
                'Overdue rate (%)',
            ],
            default => throw new \InvalidArgumentException('Unknown report type.'),
        };
    }

    public static function row(string $report, object $row): array
    {
        return match ($report) {
            'projects' => [
                $row->project_name,
                $row->project_status,
                $row->manager_name,
                $row->start_date,
                $row->end_date,
                (int) $row->total_tasks,
                (int) $row->completed_tasks,
                (int) $row->pending_tasks,
                (int) $row->overdue_tasks,
                $row->average_completion_hours === null
                    ? null
                    : round((float) $row->average_completion_hours, 2),
            ],
            'employees' => [
                $row->employee_name,
                $row->department_name,
                (int) $row->active_tasks,
                (int) $row->completed_tasks,
                (int) $row->overdue_tasks,
                round((float) $row->hours_logged, 2),
            ],
            'departments' => [
                $row->department_name,
                (int) $row->employees_count,
                (int) $row->projects_count,
                (int) $row->total_tasks,
                (int) $row->completed_tasks,
                (int) $row->overdue_tasks,
                round((float) $row->completion_rate, 2),
                round((float) $row->overdue_rate, 2),
            ],
            default => throw new \InvalidArgumentException('Unknown report type.'),
        };
    }

    public static function filename(string $report, string $extension): string
    {
        return 'projectflow-'.$report.'-report-'.now()->format('Ymd-His').'.'.$extension;
    }
}
