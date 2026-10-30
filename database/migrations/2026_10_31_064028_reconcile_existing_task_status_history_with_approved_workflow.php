
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;


return new class extends Migration
{
    /**
     * Known demo tasks and their original and corrected histories.
     */
    private const DEMO_TASKS = [
        'brief' => [
            'project' => 'Internal Operations Portal',
            'title' => 'Prepare project brief',
            'old_status' => 'completed',
            'new_status' => 'completed',
            'old_history' => [
                [null, 'backlog'],
                ['backlog', 'completed'],
            ],
            'new_history' => [
                [null, 'backlog'],
                ['backlog', 'assigned'],
                ['assigned', 'in_progress'],
                ['in_progress', 'under_review'],
                ['under_review', 'completed'],
            ],
            'inserted_history' => [
                ['assigned', 'in_progress'],
                ['in_progress', 'under_review'],
                ['under_review', 'completed'],
            ],
            'old_second_to' => 'completed',
        ],

        'dashboard' => [
            'project' => 'Internal Operations Portal',
            'title' => 'Implement project dashboard',
            'old_status' => 'in_progress',
            'new_status' => 'in_progress',
            'old_history' => [
                [null, 'backlog'],
                ['backlog', 'in_progress'],
            ],
            'new_history' => [
                [null, 'backlog'],
                ['backlog', 'assigned'],
                ['assigned', 'in_progress'],
            ],
            'inserted_history' => [
                ['assigned', 'in_progress'],
            ],
            'old_second_to' => 'in_progress',
        ],

        'qa' => [
            'project' => 'Internal Operations Portal',
            'title' => 'Perform dashboard testing',
            'old_status' => 'backlog',
            'new_status' => 'assigned',
            'old_history' => [
                [null, 'backlog'],
            ],
            'new_history' => [
                [null, 'backlog'],
                ['backlog', 'assigned'],
            ],
            'inserted_history' => [
                ['backlog', 'assigned'],
            ],
            'old_second_to' => null,
        ],

        'onboarding' => [
            'project' => 'Employee Onboarding Workflow',
            'title' => 'Prepare onboarding checklist',
            'old_status' => 'backlog',
            'new_status' => 'assigned',
            'old_history' => [
                [null, 'backlog'],
            ],
            'new_history' => [
                [null, 'backlog'],
                ['backlog', 'assigned'],
            ],
            'inserted_history' => [
                ['backlog', 'assigned'],
            ],
            'old_second_to' => null,
        ],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $tasks = $this->resolveDemoTasks();

            // A fresh database may not have demo records yet.
            if ($tasks === []) {
                return;
            }

            // Validate every task before modifying any record.
            foreach (self::DEMO_TASKS as $key => $definition) {
                $task = $tasks[$key];

                if ($task->status !== $definition['old_status']) {
                    throw new RuntimeException(
                        "Unexpected status for demo task: {$definition['title']}"
                    );
                }

                $history = $this->getHistory($task->id);

                $this->assertHistoryMatches(
                    $history,
                    $definition['old_history'],
                    $definition['title']
                );
            }

            // Correct histories and task states.
            foreach (self::DEMO_TASKS as $key => $definition) {
                $task = $tasks[$key];
                $history = $this->getHistory($task->id);

                $lastExistingRecord = $history->last();

                // Correct the existing invalid second transition.
                if (count($definition['old_history']) > 1) {
                    DB::table('task_status_history')
                        ->where('id', $history[1]->id)
                        ->update([
                            'to_status' => 'assigned',
                        ]);
                }

                // Insert the missing valid transitions.
                foreach ($definition['inserted_history'] as [$from, $to]) {
                    DB::table('task_status_history')->insert([
                        'task_id' => $task->id,
                        'changed_by' => $lastExistingRecord->changed_by,
                        'from_status' => $from,
                        'to_status' => $to,
                        'created_at' => $lastExistingRecord->created_at,
                    ]);
                }

                // Update the two previously unassigned demo tasks.
                DB::table('tasks')
                    ->where('id', $task->id)
                    ->where('status', $definition['old_status'])
                    ->update([
                        'status' => $definition['new_status'],
                    ]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $tasks = $this->resolveDemoTasks();

            if ($tasks === []) {
                return;
            }

            // Refuse rollback if demo histories have changed since migration.
            foreach (self::DEMO_TASKS as $key => $definition) {
                $task = $tasks[$key];

                if ($task->status !== $definition['new_status']) {
                    throw new RuntimeException(
                        "Cannot safely roll back: demo task {$definition['title']} has changed."
                    );
                }

                $history = $this->getHistory($task->id);

                $this->assertHistoryMatches(
                    $history,
                    $definition['new_history'],
                    $definition['title']
                );
            }

            foreach (self::DEMO_TASKS as $key => $definition) {
                $task = $tasks[$key];
                $history = $this->getHistory($task->id);

                // Delete only the records inserted by this migration.
                $insertedRows = $history->slice(
                    count($definition['old_history'])
                );

                $insertedIds = $insertedRows->pluck('id')->all();

                if ($insertedIds !== []) {
                    DB::table('task_status_history')
                        ->whereIn('id', $insertedIds)
                        ->delete();
                }

                // Restore the original second history record.
                if (count($definition['old_history']) > 1) {
                    DB::table('task_status_history')
                        ->where('id', $history[1]->id)
                        ->update([
                            'to_status' => $definition['old_second_to'],
                        ]);
                }

                // Restore original task status.
                DB::table('tasks')
                    ->where('id', $task->id)
                    ->update([
                        'status' => $definition['old_status'],
                    ]);
            }
        });
    }

    /**
     * Find the exact four demo tasks by project and task name.
     */
    private function resolveDemoTasks(): array
    {
        $resolved = [];

        foreach (self::DEMO_TASKS as $key => $definition) {
            $matches = DB::table('tasks as t')
                ->join('projects as p', 'p.id', '=', 't.project_id')
                ->where('p.name', $definition['project'])
                ->where('t.title', $definition['title'])
                ->select('t.id', 't.status')
                ->get();

            if ($matches->count() > 1) {
                throw new RuntimeException(
                    "Multiple matching demo tasks found: {$definition['title']}"
                );
            }

            if ($matches->count() === 1) {
                $resolved[$key] = $matches->first();
            }
        }

        // Allow migrations to run before demo seeding on a fresh database.
        if ($resolved === []) {
            return [];
        }

        // Partial demo data requires inspection instead of guessing.
        if (count($resolved) !== count(self::DEMO_TASKS)) {
            throw new RuntimeException(
                'Incomplete demo task data. Reconciliation was stopped safely.'
            );
        }

        return $resolved;
    }

    /**
     * Retrieve a task's history in primary-key order.
     */
    private function getHistory(int $taskId): Collection
    {
        return DB::table('task_status_history')
            ->where('task_id', $taskId)
            ->orderBy('id')
            ->get();
    }

    /**
     * Ensure existing history matches the expected sequence.
     */
    private function assertHistoryMatches(
        Collection $history,
        array $expected,
        string $taskTitle
    ): void {
        if ($history->count() !== count($expected)) {
            throw new RuntimeException(
                "Unexpected history count for demo task: {$taskTitle}"
            );
        }

        foreach ($expected as $index => [$from, $to]) {
            $record = $history[$index];

            if (
                $record->from_status !== $from
                || $record->to_status !== $to
            ) {
                throw new RuntimeException(
                    "Unexpected history sequence for demo task: {$taskTitle}"
                );
            }
        }
    }
};
