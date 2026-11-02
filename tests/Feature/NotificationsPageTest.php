<?php

use App\Models\User;
use App\Notifications\ProjectFlowNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function phase8NotificationFor(User $user, string $title, ?\Illuminate\Support\Carbon $readAt = null): DatabaseNotification
{
    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => ProjectFlowNotification::class,
        'data' => [
            'event' => 'task_assigned',
            'title' => $title,
            'message' => 'Notification test message.',
            'url' => route('dashboard'),
        ],
        'read_at' => $readAt,
    ]);
}

it('shows the authenticated users notification list and unread count', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $unread = phase8NotificationFor($user, 'Unread notification');
    phase8NotificationFor($user, 'Read notification', now());

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Unread notification')
        ->assertSee('Read notification')
        ->assertViewHas('unreadCount', 1);
});

it('marks only the current users selected notification as read', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $other = User::factory()->create(['is_active' => true]);
    $owned = phase8NotificationFor($user, 'My notification');
    $notOwned = phase8NotificationFor($other, 'Someone else notification');

    $this->actingAs($user)
        ->post(route('notifications.read', $owned->id))
        ->assertRedirect();

    expect($owned->fresh()->read_at)->not->toBeNull()
        ->and($notOwned->fresh()->read_at)->toBeNull();

    $this->actingAs($user)
        ->post(route('notifications.read', $notOwned->id))
        ->assertNotFound();
});

it('marks all unread notifications for the current user as read', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    phase8NotificationFor($user, 'Unread one');
    phase8NotificationFor($user, 'Unread two');
    $alreadyRead = phase8NotificationFor($user, 'Already read', now());

    $this->actingAs($user)
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0)
        ->and($alreadyRead->fresh()->read_at)->not->toBeNull();
});
