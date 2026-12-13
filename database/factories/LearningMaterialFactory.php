<?php

namespace Database\Factories;

use App\Models\LearningMaterial;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningMaterial>
 */
class LearningMaterialFactory extends Factory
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
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'access_mode' => 'free',
            'manually_open' => false,
            'is_global' => false,
        ];
    }
}
