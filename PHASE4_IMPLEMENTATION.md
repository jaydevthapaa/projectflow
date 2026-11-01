# ProjectFlow Phase 4 – Task Management Module

This implementation builds the task-management application layer on the Phase 3 codebase and reuses the Phase 2 task schema, enums, relationships, and status service.

## Implemented features

- Task index with search, project/status/priority filters, pagination, project links, assignee, deadline, and estimated/actual hours.
- Task create, edit, and show pages.
- Task details include title, description, project, assigned employee, priority, current status, deadline, estimated hours, actual hours, created date, completion date, comments, and status history.
- A single assigned Employee is selected in the task forms. The existing `task_assignees` many-to-many relationship is retained, but these Phase 4 forms synchronize it to the selected single employee.
- Only active Employees who are members of the selected project may be assigned.
- Creating an unassigned task records its initial `NULL -> backlog` history event.
- Creating a task with an assignee records `NULL -> backlog` followed by `backlog -> assigned` and stores the assigning user.
- Adding the first assignee to a Backlog task automatically advances it to Assigned.
- A task cannot transition to Assigned through the service until at least one assignee exists. Managers may later unassign or replace an assignee; the workflow status is retained, while only currently assigned employees can progress the task.
- `TaskStatusService` is the sole status-transition path for controller actions. It uses a transaction and row lock, validates the workflow, maintains `completed_at`, and writes immutable status history with actor and timestamp plus an activity log.
- Project managers can edit/manage tasks only in projects where they are the project manager. Super Admins can manage tasks across projects.
- Employees can change progress only on tasks assigned to them and only through their permitted progress transitions. They cannot edit task details or approve tasks.
- Employees see tasks only in projects where they are members. Managers and Viewers retain the Phase 3 project visibility rules. Viewers are read-only.
- Task comments are available to authorized project participants.
- Comment `@mentions` use the unambiguous syntax `@email@example.com`. Resolved mentions are persisted only for active members of the task's project or the project's active manager. Outsiders and inactive users are ignored. Mention rows can support future notification delivery; this implementation does not send notifications.
- Actual hours are derived from finalized `time_entries` (`ended_at` and `total_minutes`) and are not duplicated in a task column. Created date is `created_at`; completion date is `completed_at`.

## Status transition matrix

| From | Allowed next status |
|---|---|
| Backlog | Assigned (requires an assignee) |
| Assigned | In Progress |
| In Progress | Under Review |
| Under Review | Completed, Changes Required |
| Changes Required | In Progress |
| Completed | None |

Employees may only perform their own progress transitions: Assigned → In Progress, In Progress → Under Review, and Changes Required → In Progress. Managers may perform valid transitions on their own projects. Super Admins may perform valid transitions on any project. The service still validates every transition regardless of actor.

## New and changed files

- `app/Policies/TaskPolicy.php`
- `app/Http/Controllers/TaskController.php`
- `app/Http/Controllers/TaskStatusController.php`
- `app/Http/Controllers/TaskCommentController.php`
- `app/Http/Requests/Tasks/StoreTaskRequest.php`
- `app/Http/Requests/Tasks/UpdateTaskRequest.php`
- `app/Http/Requests/Tasks/ChangeTaskStatusRequest.php`
- `app/Http/Requests/Tasks/StoreTaskCommentRequest.php`
- `app/Services/TaskStatusService.php` (workflow and initial-history enhancements)
- `app/Services/TaskMentionParser.php`
- `app/Models/TaskCommentMention.php`
- `database/migrations/2026_10_31_180000_create_task_comment_mentions_table.php`
- `resources/views/tasks/` (index, create, edit, show, form partial)
- `tests/Feature/TaskAuthorizationTest.php`
- `tests/Feature/TaskManagementTest.php`
- `tests/Feature/TaskStatusWorkflowTest.php`
- `tests/Feature/TaskCommentMentionTest.php`

Additional integration updates register `TaskPolicy`, add task routes and navigation, and link task records from the Project Tasks tab.

## Database changes

Phase 4 reuses existing columns for deadline, estimated hours, completed date, creation date, comments, assignments, and status history. It adds only `task_comment_mentions`, a relation table connecting comments to resolved mentioned users.

Run the new migration in the existing development database:

```powershell
php artisan migrate
```

Do not run `migrate:fresh` against the existing ProjectFlow database.

## Mention format

The User model currently has `name` and `email`, but no username. To avoid ambiguous parsing or adding an unrelated username migration, mentions use the form `@employee@example.com`. Only active project members and the project manager are stored as mentions. Unknown, inactive, or out-of-project addresses remain ordinary text and do not create mention records.

## Verification

The PHP source was syntax-checked in the package-building environment. This source archive does not include the local `vendor` directory or a Composer executable, so Laravel/Pest tests and Vite compilation were not run here. Run the following from the local project after extracting the package:

```powershell
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan route:list --name=tasks
php artisan test
npm run build
```

The new Pest tests cover all six valid status transitions, the invalid transition matrix, the Assigned prerequisite, initial and subsequent history attribution, task authorization, task creation/assignment, task details, and mention resolution boundaries.

## Deliberate boundaries

- Submission and formal approval screens remain outside this phase. The current task status flow allows authorized Managers to approve a task at Under Review; the existing Phase 2 submission and approval records are not yet wired to a full submission UI.
- Comment mentions are resolved and stored but do not dispatch notifications.
- Actual hours are read from finalized time entries; time-entry creation/management is a separate feature.
- Tasks cannot be moved between projects after creation in the Phase 4 edit form.
- The task form presents one assigned employee. The underlying pivot model continues to support multiple assignees for compatibility with the existing schema.
