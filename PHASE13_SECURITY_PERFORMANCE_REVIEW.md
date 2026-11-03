# Phase 13 — Security, performance and UI review

## Review scope and evidence

This review is based on the available ProjectFlow Phase 2 source archive and the Phase 3–12 implementation overlays, including the Phase 12 report-chart overlay and closure fix. It is a static source review plus additional feature tests. It is **not** a penetration test, a production MySQL load test, an automated WCAG audit or a review of the user's live Windows working tree.

The Phase 13 test files added in this patch are:

- `ProjectFlowCriticalJourneyTest.php`
- `SecurityHardeningTest.php`
- `DashboardCacheIsolationTest.php`

Existing suites already cover project/task authorization, workflow transitions, approvals, attachment upload/download, notification ownership, search scopes and reports. The new critical-journey test exercises several of those subsystems in one path so integration breaks are more likely to be caught.

## Security review

| Area | Existing control / finding | Phase 13 action | Remaining verification |
|---|---|---|---|
| IDOR and authorization | Project, task, approval and attachment policies; employees are scoped to project membership/assignment; report queries apply manager scope; notification IDs are resolved through the authenticated user's relation. | Added an end-to-end test that attempts a forged task creator/status, and checks that an unrelated employee cannot download an attachment. | Manually test every role against object IDs from another project. Keep the Manager read-versus-write rule explicit: current policy allows Managers to read cross-project projects/tasks but restricts edits to owned projects; report data is scoped to owned projects. |
| User creation | User routes are policy-protected; controller uses validated fields and explicitly assigns role/department/status; `User::$fillable` is an allowlist. | E2E tests create an Employee through the admin endpoint. Test also submits forged `created_by`, `status` and `completed_at` to task creation and verifies those fields are not trusted. | Keep future controllers on `$request->validated()` or explicit allowlists. Never pass `$request->all()` into `create()`/`update()`. |
| Mass assignment | User and task models declare fillable fields; controllers override privileged fields such as `created_by` and initial task status. | Added forged-field regression assertions to the critical workflow test. | Review new endpoints whenever fields or models are added. |
| XSS in Blade/comments | Static scan of all 73 Blade view files found no `{!! ... !!}` raw echo. Task comment body is rendered with escaped `{{ $comment->body }}`. | Added a stored XSS payload to the critical journey and asserts it is displayed as escaped text, not executable markup. | Keep rich HTML disabled unless a vetted sanitizer and strict allowlist are introduced. Test any new rich-text field separately. |
| File uploads | Upload request caps batch count and size, validates extension and detected MIME/content, and confirms OOXML internals. Files are saved to private disk with random names. Download is authenticated and policy-checked against the polymorphic parent. | E2E test uploads a PDF and rejects download by an unrelated Employee. Existing tests cover invalid extensions, extension/content mismatch, 10 MB cap and Viewer denial. | No antivirus or content-disarm-and-reconstruction scanning is present. Production should add malware scanning, backup/retention controls and optionally disallow ZIP if the workflow does not need it. Private storage alone is not malware protection. |
| CSRF | State-changing routes use Laravel's `web` middleware; Blade POST/PUT/PATCH/DELETE forms contain `@csrf`. GET filter forms do not need CSRF tokens. | Static scan found no mutation form missing `@csrf`. Login POST remains inside `web` and `guest`, with an additional throttle. | Laravel's normal feature-test environment disables CSRF verification; verify CSRF behavior with middleware enabled in a staging/integration environment. Do not exempt state-changing routes. |
| Login throttling | `LoginRequest` applies five failures per normalized email + IP and dispatches a lockout event. | Added a route-level `throttle:10,1` on login POST for a second per-IP limit; added a lockout regression test. | Configure trusted proxies correctly in production so IP-based limits use the real client IP. Add centralized abuse monitoring for distributed attacks if public-facing. |
| Password policy | Existing reset/change routes use Laravel `Password::defaults()`, but defaults were previously not explicitly configured and admin user creation used a weaker fixed minimum. | Central default is now 12 characters with mixed case, numbers and symbols; admin create/update uses the shared default. UI minimums were raised to 12. | Consider breached-password checks and MFA for privileged accounts. Do not enable uncompromised checks without deciding on availability/privacy implications. |
| Deactivated accounts | Login already rejects inactive users, but an already-authenticated session could continue on routes whose policies did not individually check `is_active`. | Added `EnsureActiveUser` to the `web` middleware group; it logs out and invalidates a deactivated user's session on the next web request. Added a regression test. | Test with real session storage and multi-worker deployment. Account deactivation cannot retroactively cancel work already executing in a request. |
| Notifications | Mark-read route finds the notification under the authenticated user's notification relationship; existing test confirms another user's ID is not readable/markable. | Critical journey checks task-assigned, changes-requested and approved notification records reach the intended users. | Keep notification read/update queries owner-scoped. |

### Password policy implemented

`Password::defaults()` is configured as:

- Minimum length: 12 characters.
- Mixed uppercase and lowercase letters.
- At least one number.
- At least one symbol.

This policy applies to routes using `Password::defaults()`. The Super Admin user-create/update endpoints now use the same rule. Existing demo password `Password123!` is a local-only seed credential and must never be used on a public deployment.

## Performance review

### Query shape and eager loading

- `AnalyticsService` uses SQL aggregate queries for task counts/hours, `withCount()` for project task totals and eager loading for recent activity. It does not loop through each task and issue one count query per task for dashboard metrics.
- Task details eager-load project manager, creator, assignees, attachment uploaders, comments/users/mentions, status history/change actors and submissions/reviewers.
- Task/project list queries use eager loads, aggregate counts and preloaded actual-time totals in the views.
- Reports use aggregate subqueries and paginate 25 rows; charts consume the full filtered report result independently of the paginated table.

These are static findings. Query count and latency still need measurement against realistic MySQL data using the target deployment configuration.

### Dashboard caching

Dashboard aggregate payloads are cached for 20 seconds by default. Cache keys include dashboard type, user ID, user update timestamp, role names and effective permission names to avoid cross-user and cross-role data reuse. Set `PROJECTFLOW_DASHBOARD_CACHE_SECONDS=0` to disable this cache. Expected freshness lag is up to the configured TTL; do not use a long TTL for authorization-sensitive records.

### Indexes

The schema already has indexes for task status/deadline, project status/start date, report task dates, task/user assignment lookups, project membership lookups and time-entry reporting. Phase 13 adds:

- `task_comments(task_id, created_at)` for task comment timeline retrieval.
- `activity_logs(created_at)` for latest activity feeds.
- Two notification-owner indexes for owner-scoped chronological lists and unread notification counts.

The new migration removes narrower `user_id` indexes from `task_assignees` and `project_members` because the existing report indexes start with the same `user_id` column and can serve those lookups. It also replaces the default notification morph index with indexes for the two observed read patterns. Review index choices using `EXPLAIN` on the production MySQL version and representative row volumes before adding more indexes; indexes add write and storage costs.

## Blade consistency, responsiveness and accessibility

A static pass covered the 73 Blade view files in the reconstructed source:

- No raw Blade `{!! ... !!}` echo was found.
- Non-GET forms include `@csrf`; the forms without it are GET search/filter forms.
- No `<img>` element without an `alt` attribute was found.
- Main page layouts commonly use responsive Tailwind breakpoints and wide tables are wrapped in horizontal overflow containers.
- A few form controls had labels without explicit `for`/`id` associations. Phase 13 links the user search field, project manager select, file upload input and inline time-entry edit controls to their labels/help text.

This does not prove WCAG 2.2 AA conformance. Manual keyboard-only navigation, focus visibility, color contrast, zoom/reflow, screen-reader testing, chart alternatives and mobile viewport review remain necessary. The charts should always be accompanied by a textual/table alternative.

## Local verification commands

Run these in the user's Windows ProjectFlow checkout after applying the Phase 13 patch:

```powershell
php artisan optimize:clear
php artisan migrate --pretend
php artisan migrate
php artisan test
npm run build
composer audit
npm audit
```

Do not run `php artisan migrate:fresh` on a database containing records you need to keep. Confirm `migrate:status` and back up MySQL before applying the additive index migration.


