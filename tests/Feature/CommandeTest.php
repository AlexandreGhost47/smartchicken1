<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Commande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommandeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    /*
    |--------------------------------------------------------------------------
    | 1. AUTHENTIFICATION
    |--------------------------------------------------------------------------
    */

    public function test_un_utilisateur_non_connecte_ne_peut_pas_voir_les_commandes(): void
    {
        $this->getJson('/api/commandes')
            ->assertStatus(401);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. CONSULTATION DES COMMANDES
    |--------------------------------------------------------------------------
    */

    public function test_un_utilisateur_sans_role_ne_voit_que_ses_commandes(): void
    {
        $user = User::factory()->create();

        $autreUser = User::factory()->create();

        $commandeUtilisateur = Commande::factory()->create([
            'user_id' => $user->id,
        ]);

        $commandeAutreUtilisateur = Commande::factory()->create([
            'user_id' => $autreUser->id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/commandes')
            ->assertStatus(200)
            ->assertJsonFragment([
                'id' => $commandeUtilisateur->id,
            ])
            ->assertJsonMissing([
                'id' => $commandeAutreUtilisateur->id,
            ]);
    }

    public function test_un_utilisateur_sans_role_ne_peut_pas_consulter_la_commande_d_un_autre(): void
    {
        $user = User::factory()->create();

        $autreUser = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $autreUser->id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/commandes/' . $commande->id)
            ->assertStatus(403);
    }

    public function test_un_administrateur_peut_voir_toutes_les_commandes(): void
    {
        $admin = User::where('login_user', 'admin')->firstOrFail();

        $autreUser = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $autreUser->id,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/commandes')
            ->assertStatus(200)
            ->assertJsonFragment([
                'id' => $commande->id,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. CRÉATION DES COMMANDES
    |--------------------------------------------------------------------------
    */

    public function test_un_utilisateur_connecte_peut_creer_sa_commande(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/commandes', [
            'total_commande' => 15000,
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.statut_commande', 'en_attente');

        $this->assertDatabaseHas('commandes', [
            'user_id' => $user->id,
            'total_commande' => 15000,
            'statut_commande' => 'en_attente',
        ]);
    }

    public function test_une_commande_sans_montant_est_refusee(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/commandes', [])
            ->assertStatus(422);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. MODIFICATION DES COMMANDES
    |--------------------------------------------------------------------------
    */

    public function test_un_utilisateur_peut_modifier_sa_commande(): void
    {
        $user = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/commandes/' . $commande->id, [
            'statut_commande' => 'validee',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.statut_commande', 'validee');
    }

    public function test_un_utilisateur_ne_peut_pas_modifier_la_commande_d_un_autre(): void
    {
        $user = User::factory()->create();

        $autreUser = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $autreUser->id,
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/commandes/' . $commande->id, [
            'statut_commande' => 'validee',
        ])
            ->assertStatus(403);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. SUPPRESSION DES COMMANDES
    |--------------------------------------------------------------------------
    */

    public function test_un_utilisateur_peut_supprimer_sa_commande(): void
    {
        $user = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $this->deleteJson('/api/commandes/' . $commande->id)
            ->assertStatus(204);

        $this->assertDatabaseMissing('commandes', [
            'id' => $commande->id,
        ]);
    }

    public function test_un_utilisateur_ne_peut_pas_supprimer_la_commande_d_un_autre(): void
    {
        $user = User::factory()->create();

        $autreUser = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $autreUser->id,
        ]);

        Sanctum::actingAs($user);

        $this->deleteJson('/api/commandes/' . $commande->id)
            ->assertStatus(403);

        $this->assertDatabaseHas('commandes', [
            'id' => $commande->id,
        ]);
    }
}