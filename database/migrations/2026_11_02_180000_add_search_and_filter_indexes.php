<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->index('name', 'projects_name_search_index');
            $table->index(['status', 'start_date'], 'projects_status_start_index');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->index('title', 'tasks_title_search_index');
            $table->index('deadline', 'tasks_deadline_search_index');
            $table->index(['status', 'priority', 'deadline'], 'tasks_status_priority_deadline_index');
        });

        Schema::table('project_members', function (Blueprint $table): void {
            $table->index('user_id', 'project_members_user_index');
        });

        Schema::table('task_assignees', function (Blueprint $table): void {
            $table->index('user_id', 'task_assignees_user_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index('name', 'users_name_search_index');
        });

        Schema::table('task_attachments', function (Blueprint $table): void {
            $table->index('original_name', 'attachments_name_search_index');
        });
    }

    public function down(): void
    {
        Schema::table('task_attachments', function (Blueprint $table): void {
            $table->dropIndex('attachments_name_search_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_name_search_index');
        });

        Schema::table('task_assignees', function (Blueprint $table): void {
            $table->dropIndex('task_assignees_user_index');
        });

        Schema::table('project_members', function (Blueprint $table): void {
            $table->dropIndex('project_members_user_index');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex('tasks_title_search_index');
            $table->dropIndex('tasks_deadline_search_index');
            $table->dropIndex('tasks_status_priority_deadline_index');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropIndex('projects_name_search_index');
            $table->dropIndex('projects_status_start_index');
        });
    }
};
