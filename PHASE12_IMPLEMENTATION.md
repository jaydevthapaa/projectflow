# ProjectFlow Phase 12 – Reports and Exports

## Scope

Phase 12 adds three report pages, shared date/project/department filters, CSV/Excel/PDF exports, aggregate query services, report permissions, and Pest coverage.

## Reports

### Project report
- Project and status
- Manager
- Total tasks
- Completed tasks
- Pending tasks (all non-completed task statuses)
- Overdue tasks (deadline before today and status not Completed)
- Average completion time in hours, measured from `tasks.created_at` to `tasks.completed_at`

### Employee workload report
- Active employee name and department (email addresses are not exported)
- Active assigned tasks (all non-completed statuses)
- Completed assigned tasks
- Overdue assigned tasks
- Finalized hours logged (running timers are excluded)

### Department report
- Active employees belonging to the department and visible report scope
- Projects with at least one active Employee in that department as a project member
- Distinct tasks assigned to active Employees in that department
- Completed and overdue tasks
- Completion rate = completed tasks / department task count
- Overdue rate = overdue tasks / department task count

A task assigned to people from more than one department is counted once in each relevant department workload. Department project counts are based on current project membership, while task measures use the task date filter.

## Filter semantics

All reports provide:
- `date_from`
- `date_to`
- `project_id`
- `department_id`

Task counts and completion duration use `tasks.created_at` for date range filtering. Employee hours use `time_entries.started_at`. Employee and project membership counts are current-scope snapshots; they are not historical headcount/participation snapshots.

Project report department matching includes a project's manager department, project-member departments, or departments of assigned users. Department report project counts use active Employee project membership. Employee workload counts include tasks assigned to each active Employee.

## Authorization

- Super Admin: organization-wide reports.
- Manager: only projects where `projects.manager_id` is the authenticated Manager. Employee workload and department metrics are restricted to Employees in that Manager's managed project membership scope.
- Viewer: organization-wide read-only reports and exports.
- Employee and users without `view reports`: denied.

The existing `view reports` Spatie permission is reused. The Phase 2/11 RolePermissionSeeder already grants it to Super Admin, Manager and Viewer, not Employee.

## Performance

- The report service uses SQL aggregate subqueries and joins; it does not count per model in loops.
- Blade pages paginate 25 rows and preserve query-string filters.
- Excel exports use Laravel Excel `FromQuery` with a 500-row query chunk size, stable unique ordering and fixed column widths (avoiding expensive autosizing). Database reads are chunked; the generated XLSX workbook still consumes memory proportional to its output size, so very large exports should be queued or split by date/project.
- CSV exports stream rows in 500-row chunks using keyset pagination.
- PDF exports are capped at 2,000 rows because Dompdf renders the output document in memory. Larger exports should use CSV or Excel.
- An additive migration adds indexes for task creation/completion date scans, task assignee inverse lookups, project member inverse lookups and time-entry report scans. Existing project/status indexes are reused.

## Dependencies

`composer.json` now requires:
- `maatwebsite/excel:^4.0`
- `barryvdh/laravel-dompdf:^3.1`

Laravel Excel 4.x supports PHP 8.3 and Laravel 12. Dompdf Laravel wrapper 3.1 supports Laravel 12. Package metadata: https://packagist.org/packages/maatwebsite/excel and https://packagist.org/packages/barryvdh/laravel-dompdf.

After applying this overlay, update `composer.lock` locally:

```powershell
composer update maatwebsite/excel barryvdh/laravel-dompdf
```

## Routes

- `GET /reports`
- `GET /reports/projects`
- `GET /reports/employees`
- `GET /reports/departments`
- `GET /reports/{report}/export/{format}` where format is `csv`, `xlsx` or `pdf`

All routes require authentication and `view reports` permission.

## Apply

```powershell
composer update maatwebsite/excel barryvdh/laravel-dompdf
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan test
npm run build
```

Do not run `php artisan migrate:fresh`.
