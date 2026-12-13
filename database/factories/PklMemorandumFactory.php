<?php

namespace Database\Factories;

use App\Models\PklMemorandum;
use App\Models\PklPartner;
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
            'pkl_partner_id' => PklPartner::factory(),
            'title' => 'Perjanjian kerja sama PKL',
            'agreement_number' => fake()->optional()->numerify('MOU-####'),
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addYear()->toDateString(),
            'file_path' => null,
            'original_file_name' => null,
            'is_public' => false,
        ];
    }
}
