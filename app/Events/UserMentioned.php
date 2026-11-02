<?php

namespace App\Events;

use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserMentioned
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public TaskComment $comment,
        public User $mentionedUser,
        public User $mentionedBy
    ) {
    }
}
