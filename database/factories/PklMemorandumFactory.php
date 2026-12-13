<?php

namespace Database\Factories;

use App\Models\PklMemorandum;
use App\Models\PklWorkplace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PklMemorandum>
 */
class PklMemorandumFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pkl_workplace_id' => PklWorkplace::factory(),
            'title' => 'Memorandum kerja sama',
            'agreement_number' => fake()->unique()->numerify('MOU-####'),
            'valid_from' => fake()->date(),
            'valid_until' => fake()->dateTimeBetween('+1 month', '+1 year')->format('Y-m-d'),
            'notes' => fake()->optional()->sentence(),
            'file_path' => 'mou-pkl/'.fake()->uuid().'.pdf',
            'original_filename' => 'agreement.pdf',
            'file_size' => 1024,
            'is_public' => false,
            'uploaded_by' => null,
        ];
    }
}
