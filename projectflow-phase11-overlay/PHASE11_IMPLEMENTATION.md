# ProjectFlow – Phase 11: Analytics and Role Dashboards

## Scope

Phase 11 adds an aggregate-first `AnalyticsService`, role-specific dashboards, a read-only Viewer analytics page, Chart.js visualizations, reusable `<x-stat-card>` Blade component, and role-aware post-login dashboard rendering.

One additive migration adds composite indexes for completed-task and review-time aggregate queries; no application data is rewritten.

## Role dashboards

- **Super Admin:** total Employee accounts, departments, projects, active tasks, overdue tasks, recent system activity, project progress, department workload and aggregate workflow metrics.
- **Manager:** projects managed by the signed-in Manager, team workload grouped by department, pending approvals, overdue tasks, project progress and project-scoped performance metrics.
- **Employee:** tasks assigned to the signed-in Employee within projects they still belong to, due-today tasks, upcoming deadlines, their pending submissions, completed assigned tasks and their own finalized time logged for the current week.
- **Viewer:** organization-wide, read-only aggregate analytics. No user-level performance rankings or employee time surveillance.

The authenticated `dashboard` route chooses the view from the user's role. The login controller redirects to `/dashboard`; the dashboard controller renders the correct role-specific view.

## Metric definitions

These definitions are used consistently by the dashboard service:

- **Tasks completed:** non-soft-deleted tasks whose status is `completed`.
- **Tasks overdue:** non-soft-deleted, non-completed tasks with a deadline earlier than the application-local current date.
- **Average completion time:** average elapsed hours from task `created_at` to `completed_at` for completed tasks with both timestamps.
- **Average review time:** average elapsed hours from `task_submissions.submitted_at` to the matching `approvals.reviewed_at` decision timestamp.
- **Estimated hours:** sum of `tasks.estimated_hours` for the dashboard's task scope; null estimates count as zero.
- **Actual hours:** sum of finalized (`ended_at` and `total_minutes` present) time entries for that task scope, converted to hours. Running timers are excluded.
- **Variance:** actual hours minus estimated hours. Positive values indicate an overrun.
- **Completion rate:** completed tasks divided by all non-soft-deleted tasks in the dashboard scope, multiplied by 100. An empty scope returns 0%.
- **Reopened tasks:** distinct tasks with at least one history transition from `under_review` to `changes_required`.
- **Department workload:** distinct open tasks with at least one active assignee, grouped by the assignee's department. It is a workload count, not a staff ranking.
- **Project progress:** completed task count divided by non-soft-deleted task count for each project. Empty projects return 0%.
- **Bottleneck stages:** average time between consecutive task status-history entries for each entered status. For a task's current non-completed stage, elapsed time is measured up to now. The terminal `completed` state is not measured after completion.

Manager metrics are scoped to projects where `projects.manager_id` is the signed-in Manager. Employee metrics are scoped to tasks assigned to that Employee in projects where they are still a member. Admin and Viewer metrics are organization-wide aggregates.

## Query strategy

- Task totals, status distributions, estimates, actual time, reopened counts and review metrics use SQL aggregates/subqueries.
- Project progress uses `withCount()` aggregates in one project query, not per-project task counts.
- Department/team workload uses grouped joins and distinct aggregate counts.
- Bottleneck stages use a SQL `LEAD()` window function over task history; this requires MySQL 8+ (or a SQLite version with window-function support, as used in tests).
- Recent activity is eager-loaded with its actor.
- No per-employee time ranking is exposed to Managers or Viewers.

## Files added/updated

- `app/Services/AnalyticsService.php`
- `app/Http/Controllers/DashboardController.php`
- `resources/views/dashboards/{admin,manager,employee,viewer}.blade.php`
- `resources/views/components/stat-card.blade.php`
- `resources/views/components/dashboards/{charts,metrics}.blade.php`
- `resources/js/analytics.js`
- `database/migrations/2026_11_02_210000_add_analytics_query_indexes.php`
- `tests/Feature/AnalyticsDashboardTest.php`
- `tests/Feature/RoleDashboardTest.php`

The dashboard route, login redirect, `RolePermissionSeeder`, `RolePermissionSeederTest`, `package.json` and `vite.config.js` are updated.

## Apply locally

1. Back up the current Phase 10 project.
2. Extract this ZIP as an overlay into the project root and merge/overwrite matching source files.
3. Run:

```powershell
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
npm install chart.js@^4.4.7 --save
php artisan test
npm run build
```

`npm install chart.js@^4.4.7 --save` installs the Chart.js runtime and updates `package-lock.json` for this project. Do not use `npm ci` until that lockfile has been updated.

The analytics index migration is additive and does not rewrite existing records. Do not run `migrate:fresh`.

## Manual verification

- Login as Super Admin, Manager, Employee and Viewer; each should land on `/dashboard` and see the appropriate dashboard view.
- Confirm Managers see only projects they manage in project progress and workflow metrics.
- Confirm Employees see only their own assigned/member-project tasks and their own weekly time total.
- Confirm Viewer has aggregate analytics only and no mutation controls.
- Compare estimated/actual totals against task and finalized time-entry data.
- Confirm review and completion averages use recorded submission/approval/completion timestamps.
- Confirm workflow bottleneck averages use task status history.
- Check charts render after the Chart.js package is installed and Vite is rebuilt.

## Testing notes and limitations

The included Pest tests use deterministic factory records and verify metrics, dashboard role rendering, login redirects, Employee scoping, Manager project scoping, department workload aggregation and one-query project progress aggregation.

SQLite test runs cover the SQLite date/window-function branch. Verify the aggregate/window queries against the actual MySQL version used by the application before production deployment; bottleneck analytics expects MySQL 8+ window functions.
