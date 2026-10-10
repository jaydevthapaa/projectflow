<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            'Human Resources' => 'Recruitment, employee relations, and staff development.',
            'Information Technology' => 'IT systems, software, and technical support.',
            'Finance' => 'Budgeting, accounting, and financial reporting.',
            'Operations' => 'Daily operations and business processes.',
        ];

        foreach ($departments as $name => $description) {
            Department::firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }

        $assignments = [
            'admin@example.com' => 'Information Technology',
            'manager@example.com' => 'Operations',
            'employee@example.com' => 'Human Resources',
            'viewer@example.com' => 'Finance',
        ];

        foreach ($assignments as $email => $departmentName) {
            $user = User::where('email', $email)->first();
            $department = Department::where('name', $departmentName)->first();

            if ($user && $department) {
                $user->department()->associate($department);
                $user->save();
            }
        }
    }
}
