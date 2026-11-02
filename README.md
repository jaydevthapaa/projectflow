# ProjectFlow dashboard metric card links patch

This overlay makes each role-specific dashboard metric card a full, keyboard-accessible link. It adds a real overdue-task filter to the task index and an active/inactive account filter to the admin user index, so the two dashboard cards that represent filtered counts open matching result lists.

## Files included

- `resources/views/dashboard.blade.php` — renders each metric card as an accessible full-card anchor with hover/focus feedback.
- `app/Http/Controllers/TaskController.php` and `app/QueryFilters/TaskFilters.php` — accept and apply `overdue=1` using the existing `Task::overdue()` scope.
- `resources/views/tasks/index.blade.php` — exposes the overdue-only filter and retains it in query-string navigation.
- `app/Http/Controllers/Admin/UserController.php` and `resources/views/admin/users/index.blade.php` — support the `status=active|inactive` filter used by Active users.
- `tests/Feature/DashboardMetricCardsTest.php` — tests card URLs and the two filtered destination pages.

## Apply

Extract this ZIP into the Laravel project root, merge the files and replace matching files. No migration or package installation is required.

Run:

```powershell
composer dump-autoload
php artisan optimize:clear
php artisan test --filter=DashboardMetricCardsTest
php artisan test
npm run build
```

No database migration is required.
