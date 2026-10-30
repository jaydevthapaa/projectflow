
<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;

uses(RefreshDatabase::class);

it('stores database notifications and supports marking them as read', function () {
    $user = User::factory()->create();

    $notification = new class extends Notification {
        public function via(object $notifiable): array
        {
            return ['database'];
        }

        public function toArray(object $notifiable): array
        {
            return [
                'message' => 'Your task has been assigned.',
                'action' => 'task.assigned',
                'task_id' => 10,
            ];
        }
    };

    $user->notify($notification);

    $storedNotification = $user->notifications()->firstOrFail();

    expect($storedNotification->data)->toBe([
        'message' => 'Your task has been assigned.',
        'action' => 'task.assigned',
        'task_id' => 10,
    ])->and($storedNotification->read_at)->toBeNull();

    $storedNotification->markAsRead();

    expect($storedNotification->fresh()->read_at)->not->toBeNull();
});
