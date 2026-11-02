<?php

namespace App\View\Composers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with([
            'navbarUnreadCount' => $user?->unreadNotifications()->count() ?? 0,
            'navbarRecentNotifications' => $user
                ? $user->unreadNotifications()->latest()->limit(8)->get()
                : collect(),
        ]);
    }
}
