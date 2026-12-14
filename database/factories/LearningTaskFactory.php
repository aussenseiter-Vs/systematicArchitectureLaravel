<?php

namespace Database\Factories;

use App\Models\LearningTask;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningTask>
 */
class LearningTaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teaching_assignment_id' => TeachingAssignment::factory(),
            'title' => fake()->sentence(3),
            'instructions' => fake()->paragraph(),
            'due_at' => now()->addDay(),
            'is_open' => true,
            'is_group' => false,
        ];
    }
}
