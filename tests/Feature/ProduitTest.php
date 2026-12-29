<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Bloc;
use App\Models\Role;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class ProduitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function utilisateurAvecRole(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('label', $role)->first());
        return $user;
    }

    public function test_sans_token_la_liste_est_refusee(): void
    {
        $this->getJson('/api/produits')->assertStatus(401);
    }

    public function test_un_employe_peut_creer_un_produit(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));
        $this->postJson('/api/produits', [
            'bloc_id' => Bloc::first()->id,
            'label_produit' => 'Aliment démarrage',
            'type_produit' => 'aliment',
            'quantite_produit' => 20,
            'prix_produit' => 12000,])->assertStatus(201)->assertJsonPath('data.label_produit', 'Aliment démarrage');
    }

    public function test_un_employe_ne_peut_pas_creer_un_bloc(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));
        $this->postJson('/api/blocs', ['label_bloc' => 'Bloc Z'])->assertStatus(403);
    }

    public function test_un_produit_sans_bloc_est_refuse(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('gerant'));
        $this->postJson('/api/produits', ['label_produit' => 'Test'])->assertStatus(422);
    }
    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
