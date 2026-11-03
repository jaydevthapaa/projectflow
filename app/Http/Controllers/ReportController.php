<?php

namespace App\Http\Controllers;

use App\Exports\Reports\ReportExcelExport;
use App\Http\Requests\Reports\ReportFilterRequest;
use App\Services\Reports\ReportExportFormatter;
use App\Services\Reports\ReportQueryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const PDF_ROW_LIMIT = 2000;

    public function __construct(private readonly ReportQueryService $reports)
    {
    }

    public function index(): View
    {
        $this->reports->authorize(request()->user());

        return view('reports.index');
    }

    public function projects(ReportFilterRequest $request): View
    {
        return $this->renderReport('projects', $request);
    }

    public function employees(ReportFilterRequest $request): View
    {
        return $this->renderReport('employees', $request);
    }

    public function departments(ReportFilterRequest $request): View
    {
        return $this->renderReport('departments', $request);
    }

    public function export(
        ReportFilterRequest $request,
        string $report,
        string $format
    ): SymfonyResponse {
        abort_unless(in_array($report, ReportQueryService::REPORTS, true), 404);
        abort_unless(in_array($format, ['csv', 'xlsx', 'pdf'], true), 404);

        $filters = $request->validated();
        $user = $request->user();
        $query = $this->reports->query($report, $filters, $user);
        $filename = ReportExportFormatter::filename($report, $format);

        if ($format === 'xlsx') {
            return Excel::download(
                new ReportExcelExport($report, $filters, $user->getKey()),
                $filename
            );
        }

        if ($format === 'csv') {
            return $this->streamCsv($query, $report, $filename);
        }

        $rowCount = (clone $query)->count();
        if ($rowCount > self::PDF_ROW_LIMIT) {
            return back()->withErrors([
                'export' => 'PDF exports are limited to '.number_format(self::PDF_ROW_LIMIT).' rows. Use CSV or Excel for larger reports.',
            ])->withInput();
        }

        $rows = $query->limit(self::PDF_ROW_LIMIT)->get();

        return Pdf::loadView('reports.exports.pdf', [
            'title' => $this->reportTitle($report),
            'headings' => ReportExportFormatter::headings($report),
            'rows' => $rows->map(fn ($row) => ReportExportFormatter::row($report, $row)),
            'filters' => $filters,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape')->download($filename);
    }

    private function renderReport(string $report, ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        $query = $this->reports->query($report, $filters, $request->user());

        // Charts use every row in the filtered aggregate report, not just the
        // current 25-row pagination page. The query returns one aggregate row
        // per project, employee, or department rather than raw task records.
        $chartRows = (clone $query)->get();
        $chartData = $this->buildChartData($report, $chartRows);

        $rows = $query->paginate(25)->withQueryString();
        $options = $this->reports->filterOptions($request->user());

        return view('reports.'.$report, [
            'rows' => $rows,
            'chartRows' => $chartRows,
            'chartData' => $chartData,
            'filters' => $filters,
            'projects' => $options['projects'],
            'departments' => $options['departments'],
            'reportTitle' => $this->reportTitle($report),
            'reportType' => $report,
        ]);
    }

    /**
     * Prepare chart series from the same filtered and authorized aggregate rows
     * used by the report table. No additional reporting queries are introduced.
     */
    private function buildChartData(string $report, Collection $rows): array
    {
        return match ($report) {
            'projects' => $this->projectChartData($rows),
            'employees' => $this->employeeChartData($rows),
            'departments' => $this->departmentChartData($rows),
            default => [],
        };
    }

    private function projectChartData(Collection $rows): array
    {
        $completed = (int) $rows->sum(fn ($row) => (int) $row->completed_tasks);
        // In the report query, pending_tasks includes overdue tasks.
        $pending = (int) $rows->sum(fn ($row) => (int) $row->pending_tasks);

        return [
            'taskStatus' => [
                'type' => 'doughnut',
                'labels' => ['Completed', 'Pending (includes overdue)'],
                'datasets' => [[
                    'label' => 'Tasks',
                    'data' => [$completed, $pending],
                    'backgroundColor' => ['#10B981', '#6366F1'],
                    'borderWidth' => 0,
                ]],
                'unit' => 'tasks',
            ],
            'completionByProject' => [
                'type' => 'bar',
                'indexAxis' => 'y',
                'labels' => $rows->pluck('project_name')->values()->all(),
                'datasets' => [[
                    'label' => 'Completion rate',
                    'data' => $rows->map(fn ($row) => (int) $row->total_tasks > 0
                        ? round(((float) $row->completed_tasks / (int) $row->total_tasks) * 100, 2)
                        : 0)->values()->all(),
                    'backgroundColor' => '#6366F1',
                    'borderRadius' => 5,
                    'borderSkipped' => false,
                ]],
                'unit' => 'percent',
                'max' => 100,
                'axisLabel' => 'Completion (%)',
            ],
        ];
    }

    private function employeeChartData(Collection $rows): array
    {
        return [
            'workloadByEmployee' => [
                'type' => 'bar',
                'indexAxis' => 'y',
                'labels' => $rows->map(fn ($row) => $row->employee_name.' — '.($row->department_name ?? 'Unassigned'))->values()->all(),
                'datasets' => [
                    [
                        'label' => 'Active tasks',
                        'data' => $rows->map(fn ($row) => (int) $row->active_tasks)->values()->all(),
                        'backgroundColor' => '#6366F1',
                        'borderRadius' => 4,
                    ],
                    [
                        'label' => 'Completed tasks',
                        'data' => $rows->map(fn ($row) => (int) $row->completed_tasks)->values()->all(),
                        'backgroundColor' => '#10B981',
                        'borderRadius' => 4,
                    ],
                    [
                        'label' => 'Overdue tasks (subset of active)',
                        'data' => $rows->map(fn ($row) => (int) $row->overdue_tasks)->values()->all(),
                        'backgroundColor' => '#F43F5E',
                        'borderRadius' => 4,
                    ],
                ],
                'unit' => 'tasks',
                'axisLabel' => 'Number of tasks',
            ],
            'hoursByEmployee' => [
                'type' => 'bar',
                'indexAxis' => 'y',
                'labels' => $rows->map(fn ($row) => $row->employee_name)->values()->all(),
                'datasets' => [[
                    'label' => 'Hours logged',
                    'data' => $rows->map(fn ($row) => round((float) $row->hours_logged, 2))->values()->all(),
                    'backgroundColor' => '#0EA5E9',
                    'borderRadius' => 5,
                ]],
                'unit' => 'hours',
                'axisLabel' => 'Hours',
            ],
        ];
    }

    private function departmentChartData(Collection $rows): array
    {
        return [
            'tasksByDepartment' => [
                'type' => 'bar',
                'indexAxis' => 'y',
                'labels' => $rows->pluck('department_name')->values()->all(),
                'datasets' => [
                    [
                        'label' => 'Total tasks',
                        'data' => $rows->map(fn ($row) => (int) $row->total_tasks)->values()->all(),
                        'backgroundColor' => '#6366F1',
                        'borderRadius' => 4,
                    ],
                    [
                        'label' => 'Completed tasks',
                        'data' => $rows->map(fn ($row) => (int) $row->completed_tasks)->values()->all(),
                        'backgroundColor' => '#10B981',
                        'borderRadius' => 4,
                    ],
                    [
                        'label' => 'Overdue tasks',
                        'data' => $rows->map(fn ($row) => (int) $row->overdue_tasks)->values()->all(),
                        'backgroundColor' => '#F43F5E',
                        'borderRadius' => 4,
                    ],
                ],
                'unit' => 'tasks',
                'axisLabel' => 'Number of tasks',
            ],
            'completionByDepartment' => [
                'type' => 'bar',
                'indexAxis' => 'y',
                'labels' => $rows->pluck('department_name')->values()->all(),
                'datasets' => [[
                    'label' => 'Completion rate',
                    'data' => $rows->map(fn ($row) => round((float) $row->completion_rate, 2))->values()->all(),
                    'backgroundColor' => '#10B981',
                    'borderRadius' => 5,
                ]],
                'unit' => 'percent',
                'max' => 100,
                'axisLabel' => 'Completion (%)',
            ],
        ];
    }

    private function streamCsv(Builder $query, string $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $report): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            // UTF-8 BOM helps desktop Excel identify UTF-8 CSV exports.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ReportExportFormatter::headings($report), ',', '"', '');

            $chunkColumn = match ($report) {
                'projects' => 'p.id',
                'employees' => 'u.id',
                'departments' => 'd.id',
            };

            (clone $query)->reorder()->chunkById(500, function ($chunk) use ($output, $report): void {
                foreach ($chunk as $row) {
                    $values = ReportExportFormatter::row($report, $row);
                    $values = array_map(function ($value) {
                        if (is_string($value) && preg_match('/^[\s]*[=+@\-]/u', $value)) {
                            return "'".$value;
                        }

                        return $value;
                    }, $values);

                    fputcsv($output, $values, ',', '"', '');
                }
            }, $chunkColumn, 'id');

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function reportTitle(string $report): string
    {
        return match ($report) {
            'projects' => 'Project Report',
            'employees' => 'Employee Workload Report',
            'departments' => 'Department Report',
            default => 'Report',
        };
    }
}
