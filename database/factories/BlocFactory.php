<?php

namespace Database\Factories;

use App\Models\Bloc;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bloc>
 */
class BlocFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label_bloc' => fake()->unique()->words(2, true),
        ];
    }
}
