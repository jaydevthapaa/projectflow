<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Composite report indexes already begin with user_id. Remove the
        // narrower duplicate indexes introduced during search/filter work.
        Schema::table('task_assignees', function (Blueprint $table): void {
            $table->dropIndex('task_assignees_user_index');
        });

        Schema::table('project_members', function (Blueprint $table): void {
            $table->dropIndex('project_members_user_index');
        });

        Schema::table('task_comments', function (Blueprint $table): void {
            $table->index(['task_id', 'created_at'], 'task_comments_task_created_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->index('created_at', 'activity_logs_created_idx');
        });

        // Replace the morph-only index with two indexes tailored to the two
        // hot paths: all notifications newest-first and unread-count queries.
        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_notifiable_type_notifiable_id_index');
            $table->index(
                ['notifiable_type', 'notifiable_id', 'created_at'],
                'notifications_owner_created_idx'
            );
            $table->index(
                ['notifiable_type', 'notifiable_id', 'read_at'],
                'notifications_owner_read_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_owner_read_idx');
            $table->dropIndex('notifications_owner_created_idx');
            $table->index(
                ['notifiable_type', 'notifiable_id'],
                'notifications_notifiable_type_notifiable_id_index'
            );
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('activity_logs_created_idx');
        });

        Schema::table('task_comments', function (Blueprint $table): void {
            $table->dropIndex('task_comments_task_created_idx');
        });

        Schema::table('project_members', function (Blueprint $table): void {
            $table->index('user_id', 'project_members_user_index');
        });

        Schema::table('task_assignees', function (Blueprint $table): void {
            $table->index('user_id', 'task_assignees_user_index');
        });
    }
};
