<?php

namespace Database\Factories;

use App\Models\PklPartner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PklPartner>
 */
class PklPartnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'business_field' => fake()->randomElement(['Teknologi', 'Manufaktur', 'Kesehatan']),
            'address' => fake()->address(),
        ];
    }
}
