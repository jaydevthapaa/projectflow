<?php

namespace App\Events;

use App\Models\TaskComment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskCommentAdded
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /** @param array<int, int> $mentionedUserIds */
    public function __construct(
        public TaskComment $comment,
        public array $mentionedUserIds = []
    ) {
    }
}
