# ProjectFlow Phase 7 – Time Tracking

## Design decisions

- Reuse the Phase 2 `time_entries` table and `TimeEntry` model. No duplicate time-entry table is introduced.
- Add only nullable `notes` to the existing table. `started_at`, `ended_at`, `break_minutes` and `total_minutes` already exist.
- `total_minutes` is the finalized working duration: elapsed minutes minus break minutes. `Task::actual_hours` continues to aggregate finalized `total_minutes`; no duplicate actual-hours field is stored on tasks.
- Task estimate variance is calculated as `actual_hours - estimated_hours`. Positive variance is an overrun.
- `datetime-local` inputs are interpreted in the configured application timezone. The default was changed to `Asia/Kathmandu`; deployments can override it with `APP_TIMEZONE`.

## Behavior

### Timer

- Only an active Employee who is assigned to an `In Progress` task can start a timer.
- A user can have only one overlapping/running entry across all their tasks.
- Stopping the timer records `ended_at`, break minutes, notes and calculated `total_minutes`.
- An entry must contain at least one working minute after breaks.

### Manual entry

- Employees can add completed entries with task, start, end, break minutes and notes.
- Start/end values cannot be in the future, end must be after start, and break minutes cannot exceed elapsed minutes.
- Entries cannot overlap another entry belonging to the same user, even if the entries are for different tasks. Intervals that touch at an endpoint are permitted (for example, 09:00–10:00 followed by 10:00–11:00).

### Concurrency

All writes acquire a row lock on the user record before checking for overlaps and inserting/updating/deleting time entries. With MySQL/InnoDB, this serializes concurrent time-entry writes for the same user. SQLite's in-memory test driver does not reproduce MySQL row-lock semantics; a concurrent MySQL integration check should still be performed before production deployment.

### Access rules

- Employees see their own entries in My Time and can edit/delete only their own entries.
- Managers can read time entries belonging to projects they manage; they cannot edit/delete employee entries.
- Super Admins can view project time entries and administer entries.
- Viewers cannot access My Time or project time-entry reports.
- The project time-entry report is available at `/projects/{project}/time-entries` to that project's Manager and Super Admin.

## New files

- `app/Services/TimeEntryService.php`
- `app/Policies/TimeEntryPolicy.php`
- `app/Http/Controllers/TimeEntryController.php`
- `app/Http/Requests/TimeEntries/StartTaskTimerRequest.php`
- `app/Http/Requests/TimeEntries/StopTaskTimerRequest.php`
- `app/Http/Requests/TimeEntries/StoreManualTimeEntryRequest.php`
- `app/Http/Requests/TimeEntries/UpdateTimeEntryRequest.php`
- `database/migrations/2026_11_02_090000_add_notes_to_time_entries_table.php`
- `resources/views/time-entries/my-time.blade.php`
- `resources/views/projects/time-entries/index.blade.php`
- `tests/Feature/TimeTrackingTest.php`

## Routes

- `GET /my-time` – current user's weekly timesheet.
- `GET /projects/{project}/time-entries` – project time-entry list for owning Manager/Super Admin.
- `POST /tasks/{task}/time-entries/start` – start timer.
- `POST /time-entries/{timeEntry}/stop` – stop timer.
- `POST /time-entries/manual` – create manual time entry.
- `PUT /time-entries/{timeEntry}` – update finalized entry.
- `DELETE /time-entries/{timeEntry}` – delete authorized entry.

## Apply

1. Back up the Phase 6 project.
2. Extract this overlay into the project root, preserving paths and replacing the listed files.
3. Review `APP_TIMEZONE` in `.env`; set `APP_TIMEZONE=Asia/Kathmandu` if the app is being used in Nepal local time.
4. Run `composer dump-autoload`.
5. Run `php artisan optimize:clear`.
6. Run `php artisan migrate` (do not use `migrate:fresh`).
7. Run `php artisan route:list --name=time` and `php artisan test`.
8. Run `npm run build`.

## Scope boundaries

- Timer entries become part of task actual hours when finalized (stopped). An active timer is shown in My Time but is not added to task actual hours until stopped.
- Managers have read-only access to project time reports. They do not edit employee time entries.
- No payroll, billing, approval of timesheets, exports or background reminder features are included in this phase.
