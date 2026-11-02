<?php

namespace App\Http\Controllers;

use App\Http\Requests\Projects\UpdateProjectMembersRequest;
use App\Models\Project;
use App\Services\ActivityLogger;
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
                $addedNames = \App\Models\User::query()->whereIn('id', $changes['attached'])->orderBy('name')->pluck('name')->all();
                $removedNames = \App\Models\User::query()->whereIn('id', $changes['detached'])->orderBy('name')->pluck('name')->all();
                app(ActivityLogger::class)->record(
                    auth()->user(),
                    'project.members_updated',
                    $project,
                    [
                        'added_user_ids' => array_values($changes['attached']),
                        'removed_user_ids' => array_values($changes['detached']),
                        'added_user_names' => $addedNames,
                        'removed_user_names' => $removedNames,
                    ],
                    auth()->user()->name.' updated members for '.$project->activityLogLabel().'. Added: '.($addedNames ? implode(', ', $addedNames) : 'none').'; removed: '.($removedNames ? implode(', ', $removedNames) : 'none').'.'
                );
            }
        });

        return redirect()
            ->route('projects.show', ['project' => $project, 'tab' => 'members'])
            ->with('success', 'Project members updated successfully.');
    }
}
