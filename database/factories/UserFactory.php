<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom_user' => fake()->name(),
            'phone_user' => fake()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'sexe_user' => fake()->randomElement(['M', 'F']),
            'login_user' => fake()->unique()->userName(),
            'password' => 'password',
            'statut_user' => 'actif',
        ];
    }

}
