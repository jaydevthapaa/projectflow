<?php

use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    Cache::flush();
});

it('does not share cached manager dashboard data between accounts', function (): void {
    $managerOne = User::factory()->create(['is_active' => true]);
    $managerOne->assignRole('Manager');

    $managerTwo = User::factory()->create(['is_active' => true]);
    $managerTwo->assignRole('Manager');

    Project::factory()->create([
        'name' => 'Manager One Confidential Project',
        'manager_id' => $managerOne->getKey(),
    ]);

    Project::factory()->create([
        'name' => 'Manager Two Confidential Project',
        'manager_id' => $managerTwo->getKey(),
    ]);

    $this->actingAs($managerOne)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Manager One Confidential Project')
        ->assertDontSee('Manager Two Confidential Project');

    $this->actingAs($managerTwo)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Manager Two Confidential Project')
        ->assertDontSee('Manager One Confidential Project');
});
