<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'created_by' => User::factory(),
            'title' => fake()->sentence(6),
            'description' => fake()->optional()->paragraph(),
            'status' => TaskStatus::Backlog,
            'priority' => TaskPriority::Medium,
            'deadline' => fake()->optional()
                ->dateTimeBetween('-10 days', '+30 days')
                ?->format('Y-m-d'),
            'estimated_hours' => fake()->optional()
                ->randomFloat(2, 0.5, 80),
            'completed_at' => null,
        ];
    }

    public function assigned(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => TaskStatus::Assigned,
            'completed_at' => null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => TaskStatus::InProgress,
            'completed_at' => null,
        ]);
    }

    public function underReview(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => TaskStatus::UnderReview,
            'completed_at' => null,
        ]);
    }

    public function changesRequired(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => TaskStatus::ChangesRequired,
            'completed_at' => null,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => TaskStatus::Completed,
            'completed_at' => now(),
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(fn(array $attributes) => [
            'priority' => TaskPriority::High,
        ]);
    }
}
