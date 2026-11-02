<?php

namespace App\Listeners;

use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Login;

class RecordSuccessfulLogin
{
    public function __construct(private readonly ActivityLogger $logger)
    {
    }

    public function handle(Login $event): void
    {
        $user = $event->user;

        $this->logger->record($user, 'auth.login', $user, [
            'guard' => $event->guard,
            'remember' => (bool) $event->remember,
        ], $user->name.' logged in.');
    }
}
