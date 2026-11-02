<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->index(
                ['status', 'completed_at'],
                'tasks_status_completed_at_analytics_index'
            );
        });

        Schema::table('approvals', function (Blueprint $table): void {
            $table->index(
                ['task_submission_id', 'reviewed_at'],
                'approvals_submission_reviewed_at_analytics_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('approvals', function (Blueprint $table): void {
            $table->dropIndex('approvals_submission_reviewed_at_analytics_index');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex('tasks_status_completed_at_analytics_index');
        });
    }
};
