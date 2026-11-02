<?php

namespace App\Console\Commands;

use App\Services\TaskDeadlineNotificationService;
use Illuminate\Console\Command;

class NotifyApproachingTaskDeadlines extends Command
{
    protected $signature = 'tasks:notify-deadlines-approaching';

    protected $description = 'Queue one notification per recipient when a task deadline is within 24 hours';

    public function handle(TaskDeadlineNotificationService $service): int
    {
        $count = $service->notifyUpcoming();
        $this->info("Queued {$count} deadline-approaching notification(s).");

        return self::SUCCESS;
    }
}
