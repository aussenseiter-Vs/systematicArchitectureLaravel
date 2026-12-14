<?php

namespace Database\Factories;

use App\Models\SpmbApplicant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SpmbApplicant>
 */
class SpmbApplicantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_number' => 'SPMB-'.Str::upper(Str::random(12)),
            'applicant_name' => fake()->name(),
            'gender' => fake()->randomElement(['L', 'P']),
            'religion' => fake()->randomElement(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu']),
            'address' => fake()->address(),
            'parent_name' => fake()->name(),
            'previous_school' => 'SMP '.fake()->city(),
            'phone' => fake()->numerify('08##########'),
            'intended_program' => fake()->randomElement([
                'Perhotelan',
                'Pengembangan Perangkat Lunak Dan Gim',
                'Akuntansi',
            ]),
            'status' => SpmbApplicant::STATUS_PENDING,
        ];
    }
}
