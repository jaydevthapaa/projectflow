<?php

namespace App\Services;

use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TaskMentionParser
{
    /**
     * Parse @email mentions and persist only active project members or the
     * project manager. Email addresses are used because the existing users
     * table has no username column.
     *
     * @return Collection<int, User>
     */
    public function sync(TaskComment $comment): Collection
    {
        preg_match_all(
            '/(?<![A-Z0-9._%+\\-@])@([A-Z0-9._%+\\-]+@[A-Z0-9.\\-]+\\.[A-Z]{2,})/i',
            $comment->body,
            $matches
        );

        $emails = collect($matches[1] ?? [])
            ->map(fn (string $email) => mb_strtolower(trim($email)))
            ->unique()
            ->values();

        $comment->mentions()->delete();

        if ($emails->isEmpty()) {
            return collect();
        }

        $project = $comment->task->project;
        $mentionableIds = $project->members()->pluck('users.id');

        if ($project->manager_id) {
            $mentionableIds->push($project->manager_id);
        }

        $users = User::query()
            ->where('is_active', true)
            ->whereIn('id', $mentionableIds->unique()->all())
            ->whereIn(DB::raw('LOWER(email)'), $emails->all())
            ->get();

        $comment->mentions()->createMany(
            $users->map(fn (User $user) => [
                'mentioned_user_id' => $user->getKey(),
            ])->all()
        );

        return $users;
    }
}
