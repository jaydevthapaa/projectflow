<?php

namespace App\Listeners;

use App\Events\ProjectAssigned;

class NotifyProjectAssigned extends QueuedWorkflowListener
{
    public function handle(ProjectAssigned $event): void
    {
        if ($event->manager->is($event->assignedBy)) {
            return;
        }

        $project = $event->project;
        $this->send(
            $event->manager,
            'project_assigned',
            'A project was assigned to you',
            'You are now the manager of "'.$project->name.'".',
            route('projects.show', $project),
            ['project_id' => $project->getKey()]
        );
    }
}
