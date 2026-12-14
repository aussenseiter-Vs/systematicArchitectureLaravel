<?php

namespace Database\Factories;

use App\Models\LearningMaterial;
use App\Models\MaterialCompletion;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialCompletion>
 */
class MaterialCompletionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'learning_material_id' => LearningMaterial::factory(),
            'student_id' => Student::factory(),
        ];
    }
}
