
<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(RolePermissionSeeder::class)->run();
});

it('grants project and task permissions to super admin', function () {
    $role = Role::findByName('Super Admin');

    expect($role->hasPermissionTo('create projects'))->toBeTrue()
        ->and($role->hasPermissionTo('delete projects'))->toBeTrue()
        ->and($role->hasPermissionTo('assign tasks'))->toBeTrue()
        ->and($role->hasPermissionTo('review task submissions'))->toBeTrue()
        ->and($role->hasPermissionTo('view activity logs'))->toBeTrue()
        ->and($role->hasPermissionTo('view reports'))->toBeTrue()
        ->and($role->hasPermissionTo('view analytics'))->toBeTrue();
});

it('grants management permissions to managers without administrative permissions', function () {
    $role = Role::findByName('Manager');

    expect($role->hasPermissionTo('create projects'))->toBeTrue()
        ->and($role->hasPermissionTo('manage project members'))->toBeTrue()
        ->and($role->hasPermissionTo('assign tasks'))->toBeTrue()
        ->and($role->hasPermissionTo('review task submissions'))->toBeTrue()
        ->and($role->hasPermissionTo('view reports'))->toBeTrue()
        ->and($role->hasPermissionTo('view analytics'))->toBeTrue()
        ->and($role->hasPermissionTo('delete projects'))->toBeFalse()
        ->and($role->hasPermissionTo('create users'))->toBeFalse();
});

it('grants work-related permissions to employees', function () {
    $role = Role::findByName('Employee');

    expect($role->hasPermissionTo('view projects'))->toBeTrue()
        ->and($role->hasPermissionTo('view tasks'))->toBeTrue()
        ->and($role->hasPermissionTo('submit tasks'))->toBeTrue()
        ->and($role->hasPermissionTo('comment on tasks'))->toBeTrue()
        ->and($role->hasPermissionTo('view time entries'))->toBeTrue()
        ->and($role->hasPermissionTo('manage time entries'))->toBeTrue()
        ->and($role->hasPermissionTo('view analytics'))->toBeTrue()
        ->and($role->hasPermissionTo('create projects'))->toBeFalse()
        ->and($role->hasPermissionTo('review task submissions'))->toBeFalse();
});

it('grants viewers read-only project visibility alongside reports and analytics', function () {
    $role = Role::findByName('Viewer');

    expect($role->hasPermissionTo('view reports'))->toBeTrue()
        ->and($role->hasPermissionTo('view analytics'))->toBeTrue()
        ->and($role->hasPermissionTo('view projects'))->toBeTrue()
        ->and($role->hasPermissionTo('view tasks'))->toBeTrue()
        ->and($role->hasPermissionTo('view users'))->toBeFalse()
        ->and($role->hasPermissionTo('view departments'))->toBeFalse()
        ->and($role->hasPermissionTo('create projects'))->toBeFalse();
});
