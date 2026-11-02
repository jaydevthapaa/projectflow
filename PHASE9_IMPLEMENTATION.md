# ProjectFlow Phase 9 – Activity and Audit Logging

## Architecture decision

Phase 2 already created `activity_logs` with `user_id`, `action`, nullable polymorphic `subject_type`/`subject_id`, JSON `properties`, and `created_at`. The table is sufficient for Phase 9; no schema migration is required. Before/after snapshots, actor snapshots, entity labels, and human-readable descriptions are stored in `properties`.

## Reusable logging

- `app/Traits/LogsActivity.php` opts a model into audit snapshots and defines its tracked fields.
- `app/Observers/ActivityLogObserver.php` records model creation, tracked updates, archive/delete and restore events.
- `app/Services/ActivityLogger.php` is the single append-only writer. It stores actor name/email snapshots so audit rows remain understandable if a user is later deactivated, renamed or deleted.
- `app/Listeners/RecordSuccessfulLogin.php` listens to Laravel's successful `Login` auth event.

The following models use the trait and observer:

- User (password and remember token are deliberately excluded)
- Department
- Project
- Task (status/completion are excluded because TaskStatusService records them explicitly)
- TaskAttachment

Approval decisions are recorded by the `TaskApproved` and `TaskChangesRequested` domain events after the approval transaction commits. Submission, comment and mention activity is also recorded by domain-event listeners so workflow-specific context is retained.

Pivot/domain actions that do not trigger ordinary model updates continue to be written explicitly: task assignment, project membership changes, role changes, task status transitions, submission, comments, and time-entry actions. Existing duplicate project/task CRUD log writes were removed because the observers now own those lifecycle events.

## Admin audit page

- Route: `GET /admin/activity-logs`, name `admin.activity-logs.index`
- Policy: `ActivityLogPolicy::viewAny`
- Existing `view activity logs` permission is granted only to Super Admin by `RolePermissionSeeder`.
- Filters: actor, entity type, action, start date, end date.
- Pagination: 25 per page.
- No edit/delete routes or controls.

## Task activity feed

The task detail page displays a read-only activity feed. It includes direct task audit rows plus related submission, approval, comment, attachment and time-entry events. Mention events are included by their recorded `task_id`, because their polymorphic subject is the mentioned User rather than the Task.

## Append-only behavior

`ActivityLog` already blocks Eloquent update/delete events. Phase 9 keeps this behavior and provides no edit/delete UI. Database administrators could still alter rows through direct SQL; strict tamper evidence against privileged database operators would require an external immutable store or cryptographic hash chain and is outside this application-level implementation.

## Privacy choices

- Passwords and remember tokens are never copied into audit snapshots.
- Actor display name/email are captured in properties alongside the foreign key.
- Login events record guard and remember flag; IP address and user-agent are deliberately not captured in this version.

## Apply and verify

No migration is required.

```powershell
composer dump-autoload
php artisan optimize:clear
php artisan route:list --name=admin.activity-logs
php artisan test
npm run build
```

## Manual checks

1. Log in as Super Admin and visit `/admin/activity-logs`.
2. Filter by user, entity type, action and date range.
3. Create/update/archive a user, department, project and task; inspect before/after data.
4. Change project members, task assignments and roles; verify readable descriptions.
5. Approve/request changes on a submission; verify the Approval entity appears in the admin log and task feed.
6. Upload/delete an attachment; verify actor, original filename and parent are recorded.
7. Log out and log in; verify an `auth.login` entry.
8. Log in as Manager/Employee/Viewer; verify the admin audit page is forbidden and navigation link is absent.
9. Confirm there are no edit/delete controls on the audit page and ActivityLog model tests still reject update/delete.
