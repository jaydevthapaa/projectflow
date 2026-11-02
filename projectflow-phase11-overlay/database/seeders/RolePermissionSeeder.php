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
            // User management
            'view users',
            'create users',
            'edit users',
            'delete users',
            'activate users',

            // Department management
            'view departments',
            'create departments',
            'edit departments',
            'delete departments',
            'assign department head',

            // Project management
            'view projects',
            'create projects',
            'edit projects',
            'delete projects',
            'manage project members',

            // Task management
            'view tasks',
            'create tasks',
            'edit tasks',
            'delete tasks',
            'assign tasks',
            'change task status',

            // Task collaboration and workflow
            'comment on tasks',
            'submit tasks',
            'review task submissions',

            // Time tracking
            'view time entries',
            'manage time entries',

            // Attachments and audit
            'upload attachments',
            'delete attachments',
            'view activity logs',

            // Reports and analytics
            'view reports',
            'view analytics',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        // Super Admin receives every currently defined permission.
        Role::findByName('Super Admin')->syncPermissions($permissions);

        // Managers manage projects and tasks, but cannot administer
        // users, departments, or delete projects and tasks.
        Role::findByName('Manager')->syncPermissions([
            'view users',
            'view departments',

            'view projects',
            'create projects',
            'edit projects',
            'manage project members',

            'view tasks',
            'create tasks',
            'edit tasks',
            'assign tasks',
            'change task status',

            'comment on tasks',
            'review task submissions',

            'view time entries',
            'manage time entries',

            'upload attachments',
            'delete attachments',

            'view reports',
            'view analytics',
        ]);

        // Employees work with assigned projects and tasks.
        Role::findByName('Employee')->syncPermissions([
            'view projects',
            'view tasks',
            'change task status',
            'comment on tasks',
            'submit tasks',
            'view time entries',
            'manage time entries',
            'upload attachments',
            // Employees receive a personal, assignment-scoped dashboard only.
            'view analytics',
        ]);

        // Viewers can inspect projects and their task summaries, but remain read-only.
        Role::findByName('Viewer')->syncPermissions([
            'view projects',
            'view tasks',
            'view reports',
            'view analytics',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
