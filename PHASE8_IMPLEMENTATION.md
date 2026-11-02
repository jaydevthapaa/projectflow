# ProjectFlow Phase 8 – Events, Notifications and Deadline Reminders

## What was added

Phase 8 uses the existing Laravel `notifications` database table and existing database queue tables. No replacement notification table or second queue migration is required.

### Domain events and listeners

| Event | Dispatch point | Recipient |
|---|---|---|
| `TaskAssigned` | A new employee is assigned during task creation/update | Newly assigned employee |
| `TaskSubmitted` | `SubmissionService` commits a submission/resubmission | Active project manager |
| `TaskApproved` | `ApprovalService` commits an approval | Employee who submitted the reviewed version |
| `TaskChangesRequested` | `ApprovalService` commits a `changes_requested` decision | Employee who submitted the reviewed version |
| `TaskCommentAdded` | A task comment and mention records are committed | Other active assignees and project manager; explicit mention recipients are excluded from this general notice |
| `UserMentioned` | A resolved `@email` mention is persisted | Mentioned active project participant |
| `ProjectAssigned` | A project is created/reassigned to another active manager | Newly assigned project manager |
| `TaskDeadlineApproaching` | Scheduled deadline command records a reminder | Active project manager and active task assignees |
| `TaskOverdue` | Scheduled overdue command records a reminder | Active project manager and active task assignees |

Events originating from normal user actions are dispatched after their database transaction completes. Event listeners are registered in `AppServiceProvider` and create the queued `ProjectFlowNotification`.

The existing workflow vocabulary is preserved: a rejected review is represented by `TaskChangesRequested` / `changes_requested`; Phase 8 does not introduce a terminal `rejected` task status.

### Queued Laravel notifications

`App\Notifications\ProjectFlowNotification` implements `ShouldQueue` and delivers through both:

- `database`: creates the in-app notification used by the bell and full notifications page.
- `mail`: sends an email using Laravel's mail channel.

The database queue connection has `after_commit=true` so queued listener jobs are not released before an open database transaction commits. The existing `jobs`, `job_batches` and `failed_jobs` migration is already present in this project.

### In-app notifications UI

- Bell dropdown in the desktop and mobile navigation.
- Unread count badge.
- Recent unread notifications in the dropdown.
- Per-notification `Mark as read` action.
- `Mark all as read` action.
- Full paginated page at `/notifications`.
- Notification read routes resolve the record through the authenticated user's own `notifications()` relationship, preventing users from marking another user's notification by guessing its UUID.

### Deadline scheduling and duplicate prevention

Two Artisan commands are registered in `routes/console.php`:

- `tasks:notify-deadlines-approaching` – scheduled every 15 minutes.
- `tasks:notify-overdue` – scheduled hourly.

Both use `withoutOverlapping()` and a persistent `task_deadline_reminders` table. A unique key on `(task_id, user_id, reminder_type, deadline_date)` means the same recipient receives at most one reminder of each type for a task's particular deadline date. If the task deadline is changed to another date, a reminder for the new date can be sent.

Only non-completed tasks with an active project manager and/or active assignee recipients are considered. Recipients are deduplicated before reminders are recorded.

**Deadline field limitation:** Phase 2 stores `tasks.deadline` as a SQL `DATE`, not a timestamp. For reminder calculations, a task is considered due at 11:59:59 PM in `APP_TIMEZONE` on that date. The approaching command notifies when that end-of-day moment falls between now and the next 24 hours. A task becomes overdue after its deadline date has passed. This is deliberate; precise hour/minute deadlines would require changing the task deadline field in a future migration.

The unique reminder row is inserted in a transaction before the event is dispatched. The queue connection's `after_commit=true` defers the queued listener until that marker is committed. `insertOrIgnore` plus the unique constraint prevents concurrent scheduler runs from creating duplicate reminders.

## Local configuration

Use these `.env` values for local database-backed queue processing:

```dotenv
APP_TIMEZONE=Asia/Kathmandu
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

`MAIL_MAILER=log` is suitable for local development: queued emails are written to `storage/logs/laravel.log`. Configure SMTP credentials and `MAIL_MAILER=smtp` when testing delivery through a real mail provider.

## Apply Phase 8

From the ProjectFlow root:

```powershell
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan route:list --name=notifications
php artisan schedule:list
php artisan test
npm run build
```

Do not run `php artisan migrate:fresh` on the existing project database.

## Run locally (two terminals)

### Terminal 1 – queue worker

```powershell
php artisan queue:work database --queue=default --tries=3 --timeout=90
```

Keep this terminal running. It processes queued listeners and the database/mail notification jobs. Check failed jobs with `php artisan queue:failed`; retry with `php artisan queue:retry all` after fixing the cause.

### Terminal 2 – scheduler

```powershell
php artisan schedule:work
```

Keep this terminal running. Laravel checks the schedule and runs the approaching-deadline command every 15 minutes and the overdue command hourly.

For a one-time manual check, run:

```powershell
php artisan tasks:notify-deadlines-approaching
php artisan tasks:notify-overdue
```

Running the commands repeatedly is safe for duplicate prevention because of the persistent unique reminder key.

## Tests added

- `NotificationEventsTest.php`: event dispatch, listener registration, recipient targeting, notification channels and queue contract.
- `NotificationsPageTest.php`: notification list, mark-read ownership, mark-all-read.
- `DeadlineNotificationTest.php`: within-24-hour behavior, overdue behavior, completed-task exclusion and duplicate suppression across repeated command runs.

Tests use `Event::fake()` and `Notification::fake()` where appropriate. The application's PHPUnit/Pest test database remains SQLite in memory; MySQL queue/scheduler behavior should additionally be exercised locally using the database queue worker.
