<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('renders the admin dashboard for super admins', function (): void {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboards.admin')
        ->assertSee('Admin Dashboard')
        ->assertSee('Recent system activity');
});

it('renders the project-scoped dashboard for managers', function (): void {
    $user = User::factory()->create();
    $user->assignRole('Manager');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboards.manager')
        ->assertSee('Manager Dashboard')
        ->assertSee('Department workload');
});

it('renders a personal work dashboard for employees', function (): void {
    $user = User::factory()->create();
    $user->assignRole('Employee');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboards.employee')
        ->assertSee('My Work Dashboard')
        ->assertSee('Time logged this week');
});

it('renders a read-only analytics dashboard for viewers', function (): void {
    $user = User::factory()->create();
    $user->assignRole('Viewer');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboards.viewer')
        ->assertSee('Project Analytics')
        ->assertDontSee('Create project')
        ->assertDontSee('Create task');
});

it('redirects each supported role to its own dashboard after login', function (): void {
    $roles = [
        'Super Admin' => 'dashboards.admin',
        'Manager' => 'dashboards.manager',
        'Employee' => 'dashboards.employee',
        'Viewer' => 'dashboards.viewer',
    ];

    foreach ($roles as $role => $view) {
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs($view);

        $this->post(route('logout'))->assertRedirect('/');
    }
});

it('does not allow an authenticated user without a supported role to open a dashboard', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});
