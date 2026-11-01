<?php

namespace App\Exceptions;

use App\Enums\TaskStatus;
use DomainException;

class InvalidTaskStatusTransition extends DomainException
{
    public function __construct(
        TaskStatus $from,
        TaskStatus $to,
        ?string $reason = null
    ) {
        parent::__construct($reason ?? sprintf(
            'Task status transition from "%s" to "%s" is not allowed.',
            $from->value,
            $to->value
        ));
    }
}
