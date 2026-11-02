<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    protected $model = TimeEntry::class;

    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'started_at' => now()->subMinutes(
                fake()->numberBetween(60, 240)
            ),
            'ended_at' => null,
            'break_minutes' => fake()->numberBetween(0, 20),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function finalized(): static
    {
        return $this
            ->state(fn(array $attributes) => [
                'ended_at' => now(),
            ])
            ->afterCreating(function (TimeEntry $entry): void {
                $elapsedMinutes = (int) $entry->started_at
                    ->diffInMinutes($entry->ended_at);

                $totalMinutes = max(
                    0,
                    $elapsedMinutes - $entry->break_minutes
                );

                $entry->forceFill([
                    'total_minutes' => $totalMinutes,
                ])->save();
            });
    }
}
