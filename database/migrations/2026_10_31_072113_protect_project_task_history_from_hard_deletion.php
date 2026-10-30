
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Protect project and task business records from hard deletion.
     */
    public function up(): void
    {
        // A project cannot be permanently deleted while tasks exist.
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['project_id']);

            $table->foreign('project_id')
                ->references('id')
                ->on('projects')
                ->restrictOnDelete();
        });

        // Preserve task comments.
        Schema::table('task_comments', function (Blueprint $table) {
            $table->dropForeign(['task_id']);

            $table->foreign('task_id')
                ->references('id')
                ->on('tasks')
                ->restrictOnDelete();
        });

        // Preserve task status history.
        Schema::table('task_status_history', function (Blueprint $table) {
            $table->dropForeign(['task_id']);

            $table->foreign('task_id')
                ->references('id')
                ->on('tasks')
                ->restrictOnDelete();
        });

        // Preserve task submissions.
        Schema::table('task_submissions', function (Blueprint $table) {
            $table->dropForeign(['task_id']);

            $table->foreign('task_id')
                ->references('id')
                ->on('tasks')
                ->restrictOnDelete();
        });

        // Preserve approval history.
        Schema::table('approvals', function (Blueprint $table) {
            $table->dropForeign(['task_submission_id']);

            $table->foreign('task_submission_id')
                ->references('id')
                ->on('task_submissions')
                ->restrictOnDelete();
        });

        // Preserve employee time entries.
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropForeign(['task_id']);

            $table->foreign('task_id')
                ->references('id')
                ->on('tasks')
                ->restrictOnDelete();
        });
    }

    /**
     * Restore the original cascade deletion behavior.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['project_id']);

            $table->foreign('project_id')
                ->references('id')
                ->on('projects')
                ->cascadeOnDelete();
        });

        Schema::table('task_comments', function (Blueprint $table) {
            $table->dropForeign(['task_id']);

            $table->foreign('task_id')
                ->references('id')
                ->on('tasks')
                ->cascadeOnDelete();
        });

        Schema::table('task_status_history', function (Blueprint $table) {
            $table->dropForeign(['task_id']);

            $table->foreign('task_id')
                ->references('id')
                ->on('tasks')
                ->cascadeOnDelete();
        });

        Schema::table('task_submissions', function (Blueprint $table) {
            $table->dropForeign(['task_id']);

            $table->foreign('task_id')
                ->references('id')
                ->on('tasks')
                ->cascadeOnDelete();
        });

        Schema::table('approvals', function (Blueprint $table) {
            $table->dropForeign(['task_submission_id']);

            $table->foreign('task_submission_id')
                ->references('id')
                ->on('task_submissions')
                ->cascadeOnDelete();
        });

        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropForeign(['task_id']);

            $table->foreign('task_id')
                ->references('id')
                ->on('tasks')
                ->cascadeOnDelete();
        });
    }
};
