<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'Super Admin',
            'Manager',
            'Employee',
            'Viewer',
        ];

        foreach ($roles as $name) {
            Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $permissions = [
            'view users',
            'create users',
            'edit users',
            'delete users',
            'activate users',
            'view departments',
            'create departments',
            'edit departments',
            'delete departments',
            'assign department head',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        Role::findByName('Super Admin')->syncPermissions($permissions);

        Role::findByName('Manager')->syncPermissions([
            'view departments',
            'view users',
        ]);

        Role::findByName('Employee')->syncPermissions([]);

        Role::findByName('Viewer')->syncPermissions([
            'view departments',
            'view users',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

