
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Map legacy task statuses to the approved workflow.
     */
    private const STATUS_MAP = [
        'todo' => 'backlog',
        'in_review' => 'under_review',
        'changes_requested' => 'changes_required',
    ];

    /**
     * Apply the approved task status values.
     */
    public function up(): void
    {
        // Update existing task records, including soft-deleted tasks.
        foreach (self::STATUS_MAP as $oldStatus => $newStatus) {
            DB::table('tasks')
                ->where('status', $oldStatus)
                ->update(['status' => $newStatus]);

            // Preserve history records while updating their status values.
            DB::table('task_status_history')
                ->where('from_status', $oldStatus)
                ->update(['from_status' => $newStatus]);

            DB::table('task_status_history')
                ->where('to_status', $oldStatus)
                ->update(['to_status' => $newStatus]);
        }

        // Change the default for newly created tasks.
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('status')
                ->default('backlog')
                ->change();
        });
    }

    /**
     * Restore the previous task status values.
     */
    public function down(): void
    {
        foreach (array_flip(self::STATUS_MAP) as $newStatus => $oldStatus) {
            DB::table('tasks')
                ->where('status', $newStatus)
                ->update(['status' => $oldStatus]);

            DB::table('task_status_history')
                ->where('from_status', $newStatus)
                ->update(['from_status' => $oldStatus]);

            DB::table('task_status_history')
                ->where('to_status', $newStatus)
                ->update(['to_status' => $oldStatus]);
        }

        // Restore the previous database default.
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('status')
                ->default('todo')
                ->change();
        });
    }
};
