<?php

namespace App\Http\Controllers;

use App\Http\Requests\Projects\UpdateProjectMembersRequest;
use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProjectMemberController extends Controller
{
    public function update(
        UpdateProjectMembersRequest $request,
        Project $project
    ): RedirectResponse {
        $memberIds = array_map('intval', $request->validated('members'));

        DB::transaction(function () use ($project, $memberIds): void {
            $changes = $project->members()->sync($memberIds);

            if ($changes['attached'] !== [] || $changes['detached'] !== []) {
                ActivityLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'project.members_updated',
                    'subject_type' => Project::class,
                    'subject_id' => $project->getKey(),
                    'properties' => [
                        'added_user_ids' => array_values($changes['attached']),
                        'removed_user_ids' => array_values($changes['detached']),
                    ],
                    'created_at' => now(),
                ]);
            }
        });

        return redirect()
            ->route('projects.show', ['project' => $project, 'tab' => 'members'])
            ->with('success', 'Project members updated successfully.');
    }
}
