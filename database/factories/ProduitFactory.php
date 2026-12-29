<?php

namespace Database\Factories;

use App\Models\Produit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produit>
 */
class ProduitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label_produit' => fake()->words(2, true),
            'description_produit' => fake()->sentence(),
            'type_produit' => fake()->randomElement(['aliment', 'medicament','equipement']),
            'quantite_produit' => fake()->numberBetween(1, 100),
            'prix_produit' => fake()->numberBetween(500, 20000),
        ];
    }
}
