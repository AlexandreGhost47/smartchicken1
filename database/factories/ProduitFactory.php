<?php

namespace Database\Factories;

use App\Models\Bloc;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produit>
 */
class ProduitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bloc_id' => Bloc::factory(),
            'label_produit' => fake()->words(2, true),
            'description_produit' => fake()->sentence(),
            'type_produit' => fake()->randomElement([
                'aliment',
                'materiel',
                'medicament',
            ]),
            'quantite_produit' => fake()->numberBetween(0, 500),
            'prix_produit' => fake()->randomFloat(2, 100, 50000),
        ];
    }
}
