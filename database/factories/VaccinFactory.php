<?php

namespace Database\Factories;

use App\Models\Vaccin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vaccin>
 */
class VaccinFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label_vaccin' => fake()->unique()->words(2, true),
            'prix_vaccin' => fake()->randomFloat(2, 0, 100000),
        ];
    }
}
