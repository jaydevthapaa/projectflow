<?php

namespace App\Console\Commands;

use App\Services\TaskDeadlineNotificationService;
use Illuminate\Console\Command;

class NotifyOverdueTasks extends Command
{
    protected $signature = 'tasks:notify-overdue';

    protected $description = 'Queue one overdue notification per recipient and task deadline';

    public function handle(TaskDeadlineNotificationService $service): int
    {
        $count = $service->notifyOverdue();
        $this->info("Queued {$count} overdue notification(s).");

        return self::SUCCESS;
    }
}
