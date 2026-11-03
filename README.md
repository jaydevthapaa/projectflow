# ProjectFlow

ProjectFlow is a role-aware project and task management application built with Laravel. It supports project ownership and membership, controlled task workflows, review and approval, private files, work-time tracking, notifications, audit history, search, analytics dashboards and operational reports.

> **Project status:** This repository represents a learning / portfolio application. The hardening work in Phase 13 adds additional tests and controls, but it is not a substitute for a production security assessment, operational monitoring, backups or deployment-specific configuration.

## Contents

- [Features](#features)
- [Technology stack](#technology-stack)
- [Roles and access model](#roles-and-access-model)
- [Task workflow](#task-workflow)
- [Data model](#data-model)
- [Requirements](#requirements)
- [Local installation](#local-installation)
- [Demo accounts](#demo-accounts)
- [Queues, mail and scheduler](#queues-mail-and-scheduler)
- [Tests and quality checks](#tests-and-quality-checks)
- [Phase 13 review notes](#phase-13-review-notes)
- [Private file storage](#private-file-storage)
- [Screenshots](#screenshots)
- [Operational notes](#operational-notes)

## Features

### Authentication and administration

- Laravel Breeze authentication with public registration disabled.
- Super Admin-managed user creation, editing, activation and deactivation.
- Role and department assignment.
- Department management and department-head relationships.
- Profile updates, password changes and password reset flow.
- Deactivated web accounts are logged out on their next request.

### Projects and tasks

- Project creation, manager ownership and employee membership.
- Project-scoped task creation and assignment.
- Task priorities, estimates, deadlines and status history.
- Comments and project-participant email mentions.
- Submission, review, request-changes and resubmission cycle.
- Final approval completes a task; the submitter cannot approve their own work.

### Collaboration and operations

- Private project, task, comment and submission attachments.
- Time tracking with timers and manual entries.
- Database and queued mail notifications for workflow events and deadline reminders.
- Append-oriented activity/audit history.
- Search and filters for projects, tasks, users and documents.

### Analytics and reports

- Role-aware dashboards with task, project, workload and time aggregates.
- Chart.js dashboard and report visualizations.
- Project, employee workload and department reports.
- Date, project and department filters.
- CSV, Excel and PDF exports. PDF export is capped at 2,000 rows; use CSV or Excel for larger reports.

## Technology stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3+, Laravel 12 |
| Authentication/UI | Laravel Breeze, Blade |
| Frontend | Tailwind CSS, Alpine.js, Vite |
| Charts | Chart.js 4 |
| Database | MySQL (application); SQLite in-memory for automated tests |
| Authorization | Spatie Laravel Permission 6, Laravel Policies and Gates |
| Excel export | Maatwebsite Laravel Excel 4 |
| PDF export | barryvdh/laravel-dompdf 3 |
| Tests | Pest 3 / PHPUnit |
| Queues and cache | Laravel database queue/cache stores by default |

## Roles and access model

| Role | Intended capabilities |
|---|---|
| **Super Admin** | Organization-wide administration, user and department management, project/task oversight, approvals, reports and analytics. |
| **Manager** | Create and manage owned projects, manage members and tasks, assign work, review submissions and view reports. Managers can read cross-project project/task pages under the current policy contract, but edit operations are constrained to their owned projects. Reports are scoped to managed projects. |
| **Employee** | Access member projects and assigned work, comment, track time, upload permitted attachments, submit work and respond to requested changes. |
| **Viewer** | Read-only project/task visibility, dashboards and reports. No write or upload access. |

Authorization is enforced in policies, form requests, query scopes and controllers—not only by hiding buttons in Blade templates. In particular, the Manager read-versus-write distinction is intentional and is covered by authorization tests.

## Task workflow

```text
Backlog -> Assigned -> In Progress -> Under Review
                                      |          |
                                      |          +-> Completed (approved)
                                      |
                                      +-> Changes Required
                                                  |
                                                  +-> In Progress -> Under Review
```

`SubmissionService` and `ApprovalService` own the transitions into and out of `Under Review`. A requested-change submission is retained in the history; resubmission creates a new `TaskSubmission` rather than overwriting the earlier review record. Completed tasks are terminal under the normal workflow.

## Data model

The ERD below shows the main application relationships. Spatie Permission's role/permission pivot tables and Laravel infrastructure tables are omitted for readability. `task_attachments` and `activity_logs` use polymorphic relationships.

```mermaid
erDiagram
    DEPARTMENTS ||--o{ USERS : contains
    USERS ||--o{ DEPARTMENTS : heads
    USERS ||--o{ PROJECTS : manages
    PROJECTS ||--o{ TASKS : contains
    USERS ||--o{ PROJECT_MEMBERS : joins
    PROJECTS ||--o{ PROJECT_MEMBERS : has
    USERS ||--o{ TASK_ASSIGNEES : receives
    TASKS ||--o{ TASK_ASSIGNEES : assigned
    USERS ||--o{ TASKS : creates
    TASKS ||--o{ TASK_COMMENTS : has
    USERS ||--o{ TASK_COMMENTS : writes
    TASKS ||--o{ TASK_STATUS_HISTORY : records
    USERS ||--o{ TASK_STATUS_HISTORY : changes
    TASKS ||--o{ TASK_SUBMISSIONS : receives
    USERS ||--o{ TASK_SUBMISSIONS : submits
    TASK_SUBMISSIONS ||--o| APPROVALS : reviewed_by
    USERS ||--o{ APPROVALS : reviews
    TASKS ||--o{ TIME_ENTRIES : tracks
    USERS ||--o{ TIME_ENTRIES : records
    TASK_COMMENTS ||--o{ TASK_COMMENT_MENTIONS : mentions
    USERS ||--o{ TASK_COMMENT_MENTIONS : mentioned
    USERS ||--o{ TASK_DEADLINE_REMINDERS : receives
    TASKS ||--o{ TASK_DEADLINE_REMINDERS : reminder_for
    USERS ||--o{ TASK_ATTACHMENTS : uploads
    USERS ||--o{ ACTIVITY_LOGS : performs
```

**Polymorphic notes:** `task_attachments.attachable_type` / `attachable_id` can point to a project, task, task comment or task submission. Activity log subjects are also polymorphic. Laravel notifications use `notifiable_type` / `notifiable_id`. A task has many submissions; each submission can have at most one review decision.

Core tables include `users`, `departments`, `projects`, `project_members`, `tasks`, `task_assignees`, `task_comments`, `task_comment_mentions`, `task_status_history`, `task_submissions`, `approvals`, `task_attachments`, `time_entries`, `activity_logs`, `notifications` and `task_deadline_reminders`.

## Requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `xml`, `ctype`, `tokenizer` and `curl` enabled.
- Composer 2.
- Node.js and npm (use a current LTS release compatible with Vite 7).
- MySQL 8+ recommended for local development and production.
- A database and a filesystem location writable by the PHP process.

The Excel/PDF export dependencies require PHP extensions such as GD and ZIP. On Windows, confirm the CLI PHP executable and `php.ini` are the same versions used by Composer and Artisan:

```powershell
where.exe php
php -v
php --ini
php -m | findstr /I "gd zip pdo_mysql fileinfo"
```

## Local installation

1. Clone the repository and open a terminal at the project root.

2. Install PHP and JavaScript dependencies:

   ```powershell
   composer install
   npm install
   ```

3. Create your local environment file and application key:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Create an empty MySQL database (for example, `projectflow`) and configure `.env`:

   ```dotenv
   APP_NAME=ProjectFlow
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Kathmandu

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=projectflow
   DB_USERNAME=root
   DB_PASSWORD=

   QUEUE_CONNECTION=database
   CACHE_STORE=database
   PROJECTFLOW_DASHBOARD_CACHE_SECONDS=20
   MAIL_MAILER=log
   ```

   Use a dedicated, least-privileged database user outside a local development environment.

5. Apply migrations and seed local demo data:

   ```powershell
   php artisan migrate --seed
   ```

   This is the first-install command for an empty local database. For an existing database, back it up and use the additive migrations with `php artisan migrate`; **do not run `php artisan migrate:fresh`** on a database containing data you need to keep.

6. Build frontend assets:

   ```powershell
   npm run build
   ```

7. Start the application:

   ```powershell
   php artisan serve
   ```

   Open `http://127.0.0.1:8000`.

   During frontend development, use `npm run dev` in another terminal instead of `npm run build` after every edit.

8. Start a queue worker and the scheduler in separate terminals; see [Queues, mail and scheduler](#queues-mail-and-scheduler).

## Demo accounts

The development seeder creates the following accounts:

| Role | Email | Local demo password |
|---|---|---|
| Super Admin | `admin@example.com` | `Password123!` |
| Manager | `manager@example.com` | `Password123!` |
| Employee | `employee@example.com` | `Password123!` |
| Viewer | `viewer@example.com` | `Password123!` |

**Security warning:** These credentials are public development fixtures. Never deploy them to a public environment. Change or remove seeded accounts and passwords before any deployment. Registration is disabled; the Super Admin creates users through the administration interface.

## Queues, mail and scheduler

ProjectFlow uses queued listeners and Laravel notifications. The local `.env.example` defaults to the database queue and log mailer.

Open three terminals from the project root:

**Terminal 1 — web server**

```powershell
php artisan serve
```

**Terminal 2 — queue worker**

```powershell
php artisan queue:work database --queue=default --tries=3 --timeout=90
```

**Terminal 3 — scheduler**

```powershell
php artisan schedule:work
```

The schedule runs `tasks:notify-deadlines-approaching` every 15 minutes and `tasks:notify-overdue` hourly. Reminder records prevent duplicate notifications for the same task, recipient, reminder type and deadline date.

With `MAIL_MAILER=log`, outbound mail content is written to `storage/logs/laravel.log`. Configure an SMTP provider for actual email delivery. In production, run a persistent process manager for queue workers and configure the system scheduler to invoke Laravel every minute:

```cron
* * * * * cd /path/to/projectflow && php artisan schedule:run >> /dev/null 2>&1
```

After deployment or code changes, reload queue workers using the deployment process (for example, `php artisan queue:restart`). Monitor failed jobs with `php artisan queue:failed` and retry only after resolving the underlying error.

## Tests and quality checks

Run the feature and unit suite:

```powershell
php artisan test
```

Run the production frontend build and dependency audits:

```powershell
npm run build
composer audit
npm audit
```

The test environment in `phpunit.xml` uses an in-memory SQLite database and a synchronous queue. The application uses MySQL in normal local configuration. Tests do not by themselves prove MySQL concurrency, index selectivity or production queue delivery; those require an integration environment.

## Phase 13 review notes

The Phase 13 security, performance and Blade review findings are documented in [`PHASE13_SECURITY_PERFORMANCE_REVIEW.md`](PHASE13_SECURITY_PERFORMANCE_REVIEW.md). It distinguishes static source findings from checks that still require the local MySQL-backed application environment.

## Private file storage

Uploaded attachments are stored on the non-public `private` disk under `storage/app/private`. Downloads go through an authenticated route and `AttachmentPolicy`; access is checked against the parent project/task. Randomized stored filenames are used while the original filename is retained as metadata. Current validation allows PDF, DOCX, XLSX, PNG, JPG and ZIP files, up to 10 MB each and 10 files per upload request. The app performs extension/MIME and content checks, but does not include antivirus scanning; production deployments should add malware scanning and operational retention/backup controls.

## Screenshots

Place screenshots in `docs/screenshots/` and use meaningful names. Suggested captures:

- `dashboard-super-admin.png` — Super Admin analytics dashboard.
- `dashboard-manager.png` — Manager project/workload dashboard.
- `project-overview.png` — Project overview and member tabs.
- `task-workflow.png` — Task status history, comments and review timeline.
- `reports-projects.png` — Project report charts and table.
- `reports-employees.png` — Employee workload charts and table.
- `reports-departments.png` — Department charts and table.

Once the images have been added, link them here using relative paths. Do not commit real user data, access tokens, email addresses or private files in screenshots.

---

## License and attribution

This project is an educational / portfolio application. Add the license and third-party attribution appropriate to the repository before distributing it.

## Interview preparation — 15 questions

Use this checklist to rehearse clear answers and be ready to point to the relevant code, tests and database tables.

- [ ] **1.** How does authentication work in ProjectFlow, and why is public registration disabled?
- [ ] **2.** What is the difference between a role, a permission, a Laravel Gate and a Policy in this application?
- [ ] **3.** How does ProjectFlow prevent IDOR when a user changes a project, task, attachment or notification ID in a URL?
- [ ] **4.** What is mass assignment, and how do Form Requests, `$fillable` and explicit controller fields reduce the risk?
- [ ] **5.** Why is the task lifecycle modeled as a state machine instead of allowing arbitrary status updates?
- [ ] **6.** How do `SubmissionService` and `ApprovalService` guarantee a consistent review/approval cycle, including resubmissions?
- [ ] **7.** Why are transactions and `lockForUpdate()` used in workflow and time-entry operations, and what must be tested on MySQL?
- [ ] **8.** How are attachments stored privately, validated and authorized for download across polymorphic parent models?
- [ ] **9.** How does Blade escaping prevent stored XSS in comments, and when would raw HTML output be unsafe?
- [ ] **10.** How does CSRF protection work in Laravel, and what are ProjectFlow's login rate limits and password rules?
- [ ] **11.** How do domain events, queued listeners and database/mail notifications work together? What happens if a queued job fails?
- [ ] **12.** How are actual task hours calculated, and how does the application prevent overlapping time entries?
- [ ] **13.** Explain the relationships among projects, members, tasks, assignees, submissions, approvals and activity logs. Why are some relationships polymorphic?
- [ ] **14.** How does the dashboard cache avoid exposing one user's metrics to another user, and what is the freshness trade-off?
- [ ] **15.** How would you investigate an N+1 query or a slow report in production? Explain eager loading, aggregate queries, indexes and `EXPLAIN`.
