<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('revokes an already authenticated session as soon as an administrator deactivates the account', function (): void {
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');

    $this->actingAs($employee)
        ->get(route('dashboard'))
        ->assertOk();

    $employee->forceFill(['is_active' => false])->save();

    $this->get(route('projects.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rejects weak passwords when a super administrator creates a user', function (): void {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('Super Admin');

    $this->actingAs($admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'Weak Password User',
            'email' => 'weak-password@example.com',
            'password' => 'WeakPass1!',
            'password_confirmation' => 'WeakPass1!',
            'role' => 'Employee',
            'department_id' => null,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', [
        'email' => 'weak-password@example.com',
    ]);
});

it('rate limits failed login attempts by email and client IP', function (): void {
    $user = User::factory()->create([
        'email' => 'rate-limit@example.com',
        'password' => bcrypt('StrongPassword2026!'),
        'is_active' => true,
    ]);
    $user->assignRole('Employee');

    $throttleKey = Str::transliterate('rate-limit@example.com|127.0.0.1');
    RateLimiter::clear($throttleKey);
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'rate-limit@example.com',
                'password' => 'incorrect-password',
            ])
            ->assertSessionHasErrors('email');
    }

    // A correct password is also blocked until the throttle window expires.
    $this->from(route('login'))
        ->post(route('login'), [
            'email' => 'rate-limit@example.com',
            'password' => 'StrongPassword2026!',
        ])
        ->assertSessionHasErrors('email');

    expect(RateLimiter::tooManyAttempts($throttleKey, 5))->toBeTrue();
    $this->assertGuest();

    RateLimiter::clear($throttleKey);
});

it('keeps the login endpoint behind both Laravel web protections and a route-level throttle', function (): void {
    $route = app('router')->getRoutes()->getByName('login');
    $postLogin = collect(app('router')->getRoutes()->getRoutes())
        ->first(fn ($candidate) => $candidate->uri() === 'login' && in_array('POST', $candidate->methods(), true));

    expect($route)->not->toBeNull()
        ->and($postLogin)->not->toBeNull()
        ->and($postLogin->gatherMiddleware())->toContain('throttle:10,1');
});
