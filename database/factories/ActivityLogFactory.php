<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    protected $model = ActivityLog::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => fake()->randomElement([
                'project.created',
                'project.updated',
                'task.created',
                'task.assigned',
                'task.completed',
            ]),
            'subject_type' => Task::class,
            'subject_id' => Task::factory(),
            'properties' => [
                'source' => 'factory',
                'description' => fake()->sentence(),
            ],
        ];
    }
}