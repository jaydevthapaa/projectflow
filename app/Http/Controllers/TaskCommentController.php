<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tasks\StoreTaskCommentRequest;
use App\Models\ActivityLog;
use App\Events\TaskCommentAdded;
use App\Events\UserMentioned;
use App\Models\Task;
use App\Services\TaskMentionParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TaskCommentController extends Controller
{
    public function store(
        StoreTaskCommentRequest $request,
        Task $task,
        TaskMentionParser $mentionParser
    ): RedirectResponse {
        [$comment, $mentionedUsers] = DB::transaction(function () use ($request, $task, $mentionParser): array {
            $comment = $task->comments()->create([
                'user_id' => $request->user()->getKey(),
                'body' => $request->validated('body'),
            ]);

            $mentionedUsers = $mentionParser->sync($comment);

            ActivityLog::create([
                'user_id' => $request->user()->getKey(),
                'action' => 'task.comment_added',
                'subject_type' => Task::class,
                'subject_id' => $task->getKey(),
                'properties' => [
                    'comment_id' => $comment->getKey(),
                    'mentioned_user_ids' => $mentionedUsers->pluck('id')->map(fn ($id) => (int) $id)->all(),
                ],
            ]);

            return [$comment->load(['user', 'task.project.manager']), $mentionedUsers];
        });

        TaskCommentAdded::dispatch($comment, $mentionedUsers->pluck('id')->map(fn ($id) => (int) $id)->all());
        foreach ($mentionedUsers as $mentionedUser) {
            UserMentioned::dispatch($comment, $mentionedUser, $request->user());
        }

        return redirect()
            ->to(route('tasks.show', $task).'#comments')
            ->with('success', 'Comment added successfully.');
    }
}
