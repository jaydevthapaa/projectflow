<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->index(['created_at', 'project_id'], 'tasks_report_created_project_idx');
            $table->index(['created_at', 'completed_at'], 'tasks_report_created_completed_idx');
        });

        Schema::table('task_assignees', function (Blueprint $table): void {
            $table->index(['user_id', 'task_id'], 'task_assignees_report_user_task_idx');
        });

        Schema::table('project_members', function (Blueprint $table): void {
            $table->index(['user_id', 'project_id'], 'project_members_report_user_project_idx');
        });

        Schema::table('time_entries', function (Blueprint $table): void {
            $table->index(['started_at', 'task_id', 'user_id'], 'time_entries_report_started_task_user_idx');
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table): void {
            $table->dropIndex('time_entries_report_started_task_user_idx');
        });

        Schema::table('project_members', function (Blueprint $table): void {
            $table->dropIndex('project_members_report_user_project_idx');
        });

        Schema::table('task_assignees', function (Blueprint $table): void {
            $table->dropIndex('task_assignees_report_user_task_idx');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex('tasks_report_created_project_idx');
            $table->dropIndex('tasks_report_created_completed_idx');
        });
    }
};
