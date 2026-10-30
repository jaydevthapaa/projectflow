<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Backlog = 'backlog';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case UnderReview = 'under_review';
    case Completed = 'completed';
    case ChangesRequired = 'changes_required';
}
