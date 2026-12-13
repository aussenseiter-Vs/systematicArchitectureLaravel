<?php

namespace Database\Factories;

use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeachingAssignment>
 */
class TeachingAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory(),
            'subject_name' => fake()->randomElement(['Matematika', 'Bahasa Indonesia', 'IPA']),
            'class_name' => fake()->randomElement(['X RPL 1', 'XI RPL 1', 'XII RPL 1']),
            'academic_year' => now()->month >= 7 ? now()->format('Y').'/'.now()->addYear()->format('Y') : now()->subYear()->format('Y').'/'.now()->format('Y'),
            'semester' => now()->month >= 7 && now()->month <= 12 ? 'Ganjil' : 'Genap',
        ];
    }
}
