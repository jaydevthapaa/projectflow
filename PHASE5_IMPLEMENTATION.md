# ProjectFlow Phase 5 – Submission and Approval Workflow

This is an overlay implementation for the committed Phase 4 project. It is intended to be merged into the existing Laravel 12 source tree; it is not a replacement archive of the entire project.

## Implemented workflow

1. An assigned Employee moves an `Assigned` task to `In Progress` using the existing `TaskStatusService` workflow.
2. The Employee submits review notes from the task detail page.
3. `SubmissionService` locks the task, authorizes its assigned Employee, creates a new `task_submissions` row with `submitted_by`, `notes`, and `submitted_at`, and changes the task to `Under Review` in one database transaction.
4. The project's Manager (the Team Lead) or a Super Admin sees eligible submissions on the Pending Approvals page.
5. The reviewer either approves or requests changes. `ApprovalService` locks the submission and task, verifies the reviewer, creates one `approvals` row with reviewer, decision, comment and `reviewed_at`, then changes the task to `Completed` or `Changes Required` in the same transaction.
6. A `Changes Required` task must be moved back to `In Progress` by its assigned Employee before a new submission can be made. Every resubmission creates a separate `task_submissions` row; prior submissions and approval decisions remain associated with the task.

The existing `ApprovalDecision` enum remains `approved` / `changes_requested`. The requested rejection loop is represented by repeated `changes_requested` decisions followed by employee revision and resubmission. No terminal `rejected` decision is added because the defined task flow does not include a terminal rejection state.

## Authorization safeguards

- Only active Employees assigned to a task can submit it, and only while its status is `In Progress`.
- Only the project's Manager or a Super Admin can review a submission.
- A submitter or current assignee cannot review their own task.
- Managers can review only tasks in projects they manage; Super Admins can review across projects, subject to the self-review restriction.
- Direct status updates into or out of `Under Review` are blocked by `TaskPolicy`. Only `SubmissionService` and `ApprovalService` perform those transitions, preserving the submission and decision records.
- Requesting changes requires a non-empty reviewer comment.
- A unique database index allows only one approval decision per submission. Every new submission/resubmission can receive its own decision.

## UI and routes

- `POST /tasks/{task}/submissions` – submit or resubmit work.
- `GET /approvals/pending` – Manager/Super Admin pending review queue.
- `POST /approvals/{submission}/approve` – approve and complete.
- `POST /approvals/{submission}/request-changes` – request changes with required feedback.
- Task detail page includes a vertical submission/review timeline with actors, timestamps, notes and reviewer comments.
- Desktop and responsive navigation include Pending Approvals for authorized reviewers.

File attachments on submissions are intentionally deferred to Phase 6. The existing polymorphic attachment relationship is retained; this phase accepts submission notes only.

## Database change

`2026_11_01_090000_add_unique_decision_per_task_submission.php` adds a unique index to `approvals.task_submission_id`. Before applying it, the migration checks for existing duplicate decisions and fails with a clear exception rather than deleting or arbitrarily reconciling audit data. The existing demo data has one decision per submission.

Run `php artisan migrate`; do not run `migrate:fresh`.

## Tests added/updated

- `TaskSubmissionWorkflowTest.php`: assigned employee submissions, state validation, direct-transition bypass prevention and resubmission readiness.
- `TaskApprovalWorkflowTest.php`: approval, required change-request comment, reviewer restrictions, self-review prevention, duplicate-decision protection and repeated changes/resubmission loop.
- `PendingApprovalTest.php`: project-scoped Manager queue, Super Admin queue, forbidden roles and task review timeline.
- `ApprovalDecisionTest.php`: enum casting and one-decision-per-submission uniqueness.
- `TaskAuthorizationTest.php`: direct Under Review updates now require the submission/approval services.

Existing `TaskStatusWorkflowTest.php` exercises the full valid/invalid TaskStatus transition matrix.

## Local verification

The ZIP-building environment does not include the project's Composer `vendor` dependencies, so it cannot run Laravel/Pest. After merging this overlay locally, run:

```powershell
composer dump-autoload
php artisan optimize:clear
php artisan migrate
php artisan route:list --name=approvals
php artisan test
npm run build
```

The full Pest suite and MySQL migration must be verified in the local project before committing Phase 5.
