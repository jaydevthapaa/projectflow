ProjectFlow Phase 8 overlay

This archive contains only Phase 8 new and modified files. Extract/merge it into the existing ProjectFlow root, preserving your local .env, .git, vendor and node_modules.

Read PHASE8_IMPLEMENTATION.md for architecture, event/recipient mapping, duplicate-reminder behavior and the DATE deadline interpretation.
Read PHASE8-APPLY.txt for commands to migrate, test, run the queue worker and run the scheduler locally.

The existing notifications and jobs database migrations are reused. The only new schema migration creates task_deadline_reminders for idempotent scheduled reminders.

No artisan migrate:fresh.
