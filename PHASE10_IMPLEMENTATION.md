# ProjectFlow Phase 10 – Search and Filtering

## Included

- Reusable `ProjectFilters` and `TaskFilters` query-filter classes.
- Policy-aligned `visibleTo()` query scopes on Project and Task, applied before list filtering and global search.
- Project list filters: name/description search, status, department, project member, and project start-date range.
- Task list filters: title/description search, project, assigned employee, assignee department, status, priority, exact deadline, and deadline range.
- Query-string-preserving pagination via `withQueryString()`.
- Authenticated, rate-limited (60 requests/minute) JSON global-search endpoint (`GET /search?q=...`).
- Debounced Alpine.js global navbar search with grouped project/task/user/document results.
- Search authorization mirrors existing policy decisions: employees are confined to member projects; Managers, Super Admins and Viewers retain the project's existing broad read access; user-directory results are Super Admin-only; attachments are returned only when their polymorphic parent is visible.
- A composite and supporting index migration for status/date filters, project-member and task-assignee lookups, and searchable names.
- Pest feature coverage for role-based result visibility, hidden attachment parents, filters, pagination query strings and filter-tampering attempts.

## Filter semantics

- Projects: Department matches the project's manager or any project member. Employee means a project member. Date range applies to `projects.start_date`.
- Tasks: Department and Employee filters apply to assigned employees. Project is the parent project. Date filters apply to `tasks.deadline`.
- Global search matches the beginning of project/task/user labels and searches attachment filenames by substring. Project/task descriptions are also searched by substring. Result groups are capped at five per type.

## Files added/changed

- `app/Models/Project.php`, `app/Models/Task.php`
- `app/QueryFilters/ProjectFilters.php`, `app/QueryFilters/TaskFilters.php`
- `app/Services/GlobalSearchService.php`
- `app/Http/Controllers/GlobalSearchController.php`
- `resources/views/components/global-search.blade.php`
- Updated project/task controllers, list views, navigation, routes and app CSS
- `database/migrations/2026_11_02_180000_add_search_and_filter_indexes.php`
- `tests/Feature/GlobalSearchAuthorizationTest.php`
- `tests/Feature/SearchFiltersTest.php`

## Apply

1. Merge this overlay into the ProjectFlow root.
2. Run `composer dump-autoload`.
3. Run `php artisan optimize:clear`.
4. Run `php artisan migrate` (do not use `migrate:fresh`).
5. Run `php artisan route:list --name=global-search`.
6. Run `php artisan test` and `npm run build`.

No new Composer or npm packages are required. The global search uses Alpine already bundled by Breeze.
