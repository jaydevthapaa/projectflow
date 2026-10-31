# ProjectFlow Phase 3 – Project Management Module

This archive contains a Phase 3 implementation layered over the supplied Phase 2 source snapshot (`7f2feaf`). It includes project CRUD, role-aware visibility, manager ownership rules, membership management, progress calculation, project detail tabs, activity logging, and Pest feature tests.

## Authorization decisions

- **Super Admin:** can view, create, edit, reassign, archive, and manage members on every project.
- **Manager:** can view all projects, create projects, and edit/manage members only on projects where `projects.manager_id` is their own user ID. A manager-created project is always assigned to the authenticated manager; a submitted `manager_id` is overwritten.
- **Employee:** can view only projects where they have a `project_members` row. Employees cannot create, edit, archive, or change membership.
- **Viewer:** can view all projects and the read-only task summary tab. Viewers cannot mutate projects or memberships.

Project members are restricted to **active users with the Employee role**. The project manager is stored in `projects.manager_id` and does not need a project-membership pivot row to manage their own project.

## Progress calculation

Progress is computed as:

`completed non-deleted tasks / total non-deleted tasks * 100`

A project with no tasks has 0% progress. The project index uses `withCount` aggregates to avoid per-project count queries. The existing `Project::progress_percentage` accessor now delegates to `ProjectProgressService`, preserving the Phase 2 accessor contract.

## Project detail tabs

- **Overview:** description, manager, dates, status, member/task counts, progress.
- **Members:** member list and a checkbox-based membership editor for authorized managers/admins.
- **Tasks:** read-only task list; task CRUD is deferred to the Task Management phase.
- **Files:** lists existing project-level attachment metadata. Upload/download/delete operations are intentionally not exposed because the Phase 2 code does not yet include the planned attachment `FileService`.

## Files added or changed

- `app/Policies/ProjectPolicy.php`
- `app/Http/Controllers/ProjectController.php`
- `app/Http/Controllers/ProjectMemberController.php`
- `app/Http/Requests/Projects/StoreProjectRequest.php`
- `app/Http/Requests/Projects/UpdateProjectRequest.php`
- `app/Http/Requests/Projects/UpdateProjectMembersRequest.php`
- `app/Services/ProjectProgressService.php`
- `resources/views/projects/**`
- Project navigation link and project routes
- Project policy registration in `AppServiceProvider`
- Viewer read-only project/task view permissions in `RolePermissionSeeder`
- Project factory states and Phase 3 Pest feature tests

No new migration is required; the Phase 2 `projects`, `project_members`, `tasks`, and `task_attachments` tables already support this module.

## Applying to the local project

1. Make sure your local Phase 2 working tree is clean or create a backup.
2. Extract this archive over the existing ProjectFlow project directory. It contains the Phase 2 source snapshot plus Phase 3 changes, but does not include `.env`, `.git`, `vendor`, or `node_modules`.
3. From the project root, run:

   ```powershell
   composer dump-autoload
   php artisan optimize:clear
   php artisan db:seed --class=RolePermissionSeeder
   php artisan route:list --name=projects
   php artisan test
   npm run build
   ```

4. Do **not** run `migrate:fresh`; Phase 3 requires no migration and your existing MySQL data should be preserved.
5. Run the tests in the local Windows environment using the project's configured PHP 8.3 installation. The uploaded archive does not contain `vendor`, so the automated test suite could not be executed in the archive-building environment.
6. Inspect the test output before committing. Then review `git diff` and commit Phase 3 as its own commit.

The source PHP files were syntax-checked with PHP 8.4 in the archive-building environment. That is a syntax check only; it is not a replacement for running Laravel/Pest against the installed dependencies and your MySQL database.
