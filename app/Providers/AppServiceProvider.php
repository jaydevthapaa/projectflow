<?php

namespace App\Providers;

use App\Events\ProjectAssigned;
use App\Events\TaskApproved;
use App\Events\TaskAssigned;
use App\Events\TaskChangesRequested;
use App\Events\TaskCommentAdded;
use App\Events\TaskDeadlineApproaching;
use App\Events\TaskOverdue;
use App\Events\TaskSubmitted;
use App\Events\UserMentioned;
use App\Listeners\NotifyProjectAssigned;
use App\Listeners\NotifyTaskApproved;
use App\Listeners\NotifyTaskAssigned;
use App\Listeners\NotifyTaskChangesRequested;
use App\Listeners\NotifyTaskCommentAdded;
use App\Listeners\NotifyTaskDeadlineApproaching;
use App\Listeners\NotifyTaskOverdue;
use App\Listeners\NotifyTaskSubmitted;
use App\Listeners\NotifyUserMentioned;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use App\Policies\AttachmentPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TaskPolicy;
use App\Policies\TaskSubmissionPolicy;
use App\Policies\TimeEntryPolicy;
use App\View\Composers\NotificationComposer;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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

        Event::listen(TaskAssigned::class, NotifyTaskAssigned::class);
        Event::listen(TaskSubmitted::class, NotifyTaskSubmitted::class);
        Event::listen(TaskApproved::class, NotifyTaskApproved::class);
        Event::listen(TaskChangesRequested::class, NotifyTaskChangesRequested::class);
        Event::listen(TaskCommentAdded::class, NotifyTaskCommentAdded::class);
        Event::listen(UserMentioned::class, NotifyUserMentioned::class);
        Event::listen(ProjectAssigned::class, NotifyProjectAssigned::class);
        Event::listen(TaskDeadlineApproaching::class, NotifyTaskDeadlineApproaching::class);
        Event::listen(TaskOverdue::class, NotifyTaskOverdue::class);

        View::composer('layouts.navigation', NotificationComposer::class);
    }
}
