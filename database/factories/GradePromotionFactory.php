<?php

namespace Database\Factories;

use App\Models\GradePromotion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradePromotion>
 */
class GradePromotionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'executed_by' => User::factory(),
            'source_class' => 'X RPL 1',
            'academic_year' => now()->format('Y').'/'.now()->addYear()->format('Y'),
            'affected_students' => 0,
            'graduated_students' => 0,
            'skipped_students' => 0,
            'executed_at' => now(),
        ];
    }
}
