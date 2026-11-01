ProjectFlow Phase 4 - Task Index Actions Fix

Copy/merge these files into the Laravel project root, preserving the directory structure:
- resources/views/tasks/index.blade.php
- tests/Feature/TaskIndexActionsTest.php

The task list now includes a policy-gated Actions column:
- View: allowed by TaskPolicy::view
- Edit: allowed by TaskPolicy::update
- Archive: allowed by TaskPolicy::delete

Archive uses the existing tasks.destroy route and Laravel soft deletion. It does not hard-delete the task or its protected history.

After copying, run:
  php artisan test --filter=TaskIndexActionsTest
  php artisan test

No migration or dependency change is required.
