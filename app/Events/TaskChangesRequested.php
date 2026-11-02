<?php

namespace App\Events;

use App\Models\Approval;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Represents the requested-changes review outcome (not terminal rejection). */
class TaskChangesRequested
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Approval $approval)
    {
    }
}
