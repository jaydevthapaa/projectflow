<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Super Admin',
                'email' => 'admin@example.com',
                'role' => 'Super Admin',
            ],
            [
                'name' => 'Manager',
                'email' => 'manager@example.com',
                'role' => 'Manager',
            ],
            [
                'name' => 'Employee',
                'email' => 'employee@example.com',
                'role' => 'Employee',
            ],
            [
                'name' => 'Viewer',
                'email' => 'viewer@example.com',
                'role' => 'Viewer',
            ],
        ];

        foreach ($users as $data) {
            $user = User::firstOrNew([
                'email' => $data['email'],
            ]);

            $user->name = $data['name'];
            $user->password = $user->exists
                ? $user->password
                : Hash::make('Password123!');

            $user->save();
            $user->syncRoles([$data['role']]);
        }
    }
}
