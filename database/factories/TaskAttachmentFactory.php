<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskAttachment>
 */
class TaskAttachmentFactory extends Factory
{
    protected $model = TaskAttachment::class;

    public function definition(): array
    {
        return [
            'attachable_type' => Task::class,
            'attachable_id' => Task::factory(),
            'uploaded_by' => User::factory(),
            'path' => 'attachments/' . fake()->uuid() . '.pdf',
            'disk' => 'private',
            'original_name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1024, 500000),
            'uploaded_at' => now(),
        ];
    }
}
