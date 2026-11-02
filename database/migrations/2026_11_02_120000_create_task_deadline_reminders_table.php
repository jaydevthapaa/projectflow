<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_deadline_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reminder_type', 40);
            $table->date('deadline_date');
            $table->timestamp('notified_at');
            $table->timestamps();

            // One reminder of each type per task, recipient and deadline date.
            // If the deadline is changed, the new date can receive a new reminder.
            $table->unique(
                ['task_id', 'user_id', 'reminder_type', 'deadline_date'],
                'task_deadline_reminders_once'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_deadline_reminders');
    }
};
