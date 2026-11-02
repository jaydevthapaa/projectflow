<?php

namespace App\Providers;

use App\Models\Project;
use App\Policies\ProjectPolicy;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\TaskAttachment;
use App\Policies\TaskPolicy;
use App\Policies\TaskSubmissionPolicy;
use App\Policies\AttachmentPolicy;
use App\Policies\TimeEntryPolicy;
use App\Models\TimeEntry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(TaskSubmission::class, TaskSubmissionPolicy::class);
        Gate::policy(TaskAttachment::class, AttachmentPolicy::class);
        Gate::policy(TimeEntry::class, TimeEntryPolicy::class);
    }
}
