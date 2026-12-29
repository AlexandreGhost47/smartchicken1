<?php

namespace Database\Factories;

use App\Models\Commande;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Commande>
 */
class CommandeFactory extends Factory
{
    /**
     * Génère une commande fictive.
     */
    public function definition(): array
    {
        return [
            // Associe automatiquement la commande à un utilisateur.
            'user_id' => User::factory(),

            // Date fictive comprise dans les 30 derniers jours.
            'date_commande' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),

            // Montant fictif.
            'total_commande' => fake()->randomFloat(2, 1000, 100000),

            // Statut initial de la commande.
            'statut_commande' => 'en_attente',
        ];
    }
}