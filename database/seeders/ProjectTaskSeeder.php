<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskStatusHistory;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use App\Enums\ApprovalDecision;

class ProjectTaskSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::query()
            ->whereIn('email', [
                'admin@example.com',
                'manager@example.com',
                'employee@example.com',
                'viewer@example.com',
            ])
            ->get()
            ->keyBy('email');

        $admin = $users->get('admin@example.com');
        $manager = $users->get('manager@example.com');
        $employee = $users->get('employee@example.com');
        $viewer = $users->get('viewer@example.com');

        if (! $admin || ! $manager || ! $employee || ! $viewer) {
            throw new RuntimeException(
                'Demo users are missing. Run RolePermissionSeeder and DemoUserSeeder first.'
            );
        }

        DB::transaction(function () use (
            $admin,
            $manager,
            $employee,
            $viewer
        ): void {
            /*
             * 1. Create projects.
             */
            $portal = Project::firstOrCreate(
                ['name' => 'Internal Operations Portal'],
                [
                    'description' => 'A centralized platform for internal project coordination.',
                    'manager_id' => $manager->id,
                    'start_date' => today()->subDays(14)->toDateString(),
                    'end_date' => today()->addDays(45)->toDateString(),
                    'status' => ProjectStatus::Active,
                ]
            );

            $onboarding = Project::firstOrCreate(
                ['name' => 'Employee Onboarding Workflow'],
                [
                    'description' => 'Organize and monitor employee onboarding activities.',
                    'manager_id' => $manager->id,
                    'start_date' => today()->toDateString(),
                    'end_date' => today()->addDays(60)->toDateString(),
                    'status' => ProjectStatus::Planning,
                ]
            );

            /*
             * 2. Add project members.
             */
            $portal->members()->syncWithoutDetaching([
                $manager->id,
                $employee->id,
                $viewer->id,
            ]);

            $onboarding->members()->syncWithoutDetaching([
                $manager->id,
                $employee->id,
            ]);

            /*
             * 3. Create tasks.
             */
            $briefTask = Task::firstOrCreate(
                [
                    'project_id' => $portal->id,
                    'title' => 'Prepare project brief',
                ],
                [
                    'created_by' => $manager->id,
                    'description' => 'Prepare the initial project scope and objectives.',
                    'status' => TaskStatus::Completed,
                    'priority' => TaskPriority::High,
                    'deadline' => today()->subDays(2)->toDateString(),
                    'estimated_hours' => 4.00,
                    'completed_at' => now()->subDays(3),
                ]
            );

            $dashboardTask = Task::firstOrCreate(
                [
                    'project_id' => $portal->id,
                    'title' => 'Implement project dashboard',
                ],
                [
                    'created_by' => $manager->id,
                    'description' => 'Develop the initial project dashboard.',
                    'status' => TaskStatus::InProgress,
                    'priority' => TaskPriority::High,
                    'deadline' => today()->addDays(7)->toDateString(),
                    'estimated_hours' => 24.00,
                ]
            );

            $qaTask = Task::firstOrCreate(
                [
                    'project_id' => $portal->id,
                    'title' => 'Perform dashboard testing',
                ],
                [
                    'created_by' => $manager->id,
                    'description' => 'Test the dashboard and document defects.',
                    'status' => TaskStatus::Assigned,
                    'priority' => TaskPriority::Medium,
                    'deadline' => today()->addDays(14)->toDateString(),
                    'estimated_hours' => 8.00,
                ]
            );

            $onboardingTask = Task::firstOrCreate(
                [
                    'project_id' => $onboarding->id,
                    'title' => 'Prepare onboarding checklist',
                ],
                [
                    'created_by' => $manager->id,
                    'description' => 'Create the onboarding checklist for new employees.',
                    'status' => TaskStatus::Assigned,
                    'priority' => TaskPriority::Medium,
                    'deadline' => today()->addDays(10)->toDateString(),
                    'estimated_hours' => 3.00,
                ]
            );

            /*
             * 4. Assign tasks.
             */
            foreach ([$briefTask, $dashboardTask, $qaTask, $onboardingTask] as $task) {
                $task->assignees()->syncWithoutDetaching([
                    $employee->id => [
                        'assigned_by' => $manager->id,
                    ],
                ]);
            }

            /*
             * 5. Create task comments.
             */
            TaskComment::firstOrCreate([
                'task_id' => $dashboardTask->id,
                'user_id' => $employee->id,
                'body' => 'Dashboard implementation has started.',
            ]);

            TaskComment::firstOrCreate([
                'task_id' => $dashboardTask->id,
                'user_id' => $manager->id,
                'body' => 'Please follow the approved project requirements.',
            ]);

            /*
             * 6. Record task status history.
             */
            $history = [
                // Project brief
                [$briefTask, null, TaskStatus::Backlog->value],
                [$briefTask, TaskStatus::Backlog->value, TaskStatus::Assigned->value],
                [$briefTask, TaskStatus::Assigned->value, TaskStatus::InProgress->value],
                [$briefTask, TaskStatus::InProgress->value, TaskStatus::UnderReview->value],
                [$briefTask, TaskStatus::UnderReview->value, TaskStatus::Completed->value],

                // Dashboard implementation
                [$dashboardTask, null, TaskStatus::Backlog->value],
                [$dashboardTask, TaskStatus::Backlog->value, TaskStatus::Assigned->value],
                [$dashboardTask, TaskStatus::Assigned->value, TaskStatus::InProgress->value],

                // Dashboard testing
                [$qaTask, null, TaskStatus::Backlog->value],
                [$qaTask, TaskStatus::Backlog->value, TaskStatus::Assigned->value],

                // Employee onboarding
                [$onboardingTask, null, TaskStatus::Backlog->value],
                [$onboardingTask, TaskStatus::Backlog->value, TaskStatus::Assigned->value],
            ];

            foreach ($history as [$task, $from, $to]) {
                TaskStatusHistory::firstOrCreate([
                    'task_id' => $task->id,
                    'changed_by' => $manager->id,
                    'from_status' => $from,
                    'to_status' => $to,
                ]);
            }

            foreach ($history as [$task, $from, $to]) {
                TaskStatusHistory::firstOrCreate([
                    'task_id' => $task->id,
                    'changed_by' => $manager->id,
                    'from_status' => $from,
                    'to_status' => $to,
                ]);
            }

            /*
             * 7. Create a task submission.
             */
            $submission = TaskSubmission::firstOrCreate(
                [
                    'task_id' => $briefTask->id,
                    'submitted_by' => $employee->id,
                    'notes' => 'Initial project brief submitted for review.',
                ],
                [
                    'submitted_at' => now()->subDays(3),
                ]
            );

            /*
             * 8. Record the review decision.
             */
            Approval::firstOrCreate(
                [
                    'task_submission_id' => $submission->id,
                    'reviewer_id' => $manager->id,
                    'decision' => ApprovalDecision::Approved->value,
                ],
                [
                    'comment' => 'The project brief has been approved.',
                    'reviewed_at' => now()->subDays(2),
                ]
            );

            /*
            * 9. Create a finalized time entry.
            */
            $startedAt = Carbon::parse('2026-10-27 09:00:00');
            $endedAt = Carbon::parse('2026-10-27 10:30:00');

            $timeEntry = TimeEntry::firstOrCreate(
                [
                    'task_id' => $dashboardTask->id,
                    'user_id' => $employee->id,
                    'started_at' => $startedAt,
                ],
                [
                    'break_minutes' => 15,
                ]
            );

            if ($timeEntry->ended_at === null) {
                $timeEntry->finalize($endedAt);
            }

            /*
             * 10. Record general activity.
             */
            ActivityLog::firstOrCreate(
                [
                    'user_id' => $admin->id,
                    'action' => 'project.created',
                    'subject_type' => Project::class,
                    'subject_id' => $portal->id,
                ],
                [
                    'properties' => [
                        'source' => 'demo_seeder',
                        'description' => 'Internal Operations Portal created.',
                    ],
                ]
            );

            ActivityLog::firstOrCreate(
                [
                    'user_id' => $manager->id,
                    'action' => 'task.completed',
                    'subject_type' => Task::class,
                    'subject_id' => $briefTask->id,
                ],
                [
                    'properties' => [
                        'source' => 'demo_seeder',
                        'description' => 'Project brief completed.',
                    ],
                ]
            );

            /*
             * 11. Create one private demo attachment when the task has none.
             * Existing public-disk records are intentionally left for the
             * attachments:secure-legacy command to migrate safely.
             */
            $hasDemoAttachment = TaskAttachment::query()
                ->where('attachable_type', Task::class)
                ->where('attachable_id', $briefTask->id)
                ->exists();

            if (! $hasDemoAttachment) {
                $path = 'demo-attachments/project-brief.pdf';
                $contents = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF";
                Storage::disk('private')->put($path, $contents);

                $briefTask->attachments()->create([
                    'uploaded_by' => $employee->id,
                    'path' => $path,
                    'disk' => 'private',
                    'original_name' => 'project-brief.pdf',
                    'mime_type' => 'application/pdf',
                    'size' => strlen($contents),
                    'uploaded_at' => now(),
                ]);
            }
        });
    }
}
