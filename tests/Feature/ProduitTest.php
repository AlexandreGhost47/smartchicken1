<?php

namespace Tests\Feature;

use App\Models\Bloc;
use App\Models\Produit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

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

    public function test_sans_token_le_catalogue_reste_public(): void
    {
        $this->getJson('/api/produits')->assertOk();
    }

    public function test_un_employe_peut_creer_un_produit(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));
        $this->postJson('/api/produits', [
            'bloc_id' => Bloc::first()->id,
            'label_produit' => 'Aliment démarrage',
            'type_produit' => 'aliment',
            'quantite_produit' => 20,
            'prix_produit' => 12000, ])->assertStatus(201)->assertJsonPath('data.label_produit', 'Aliment démarrage');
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

    public function test_un_employe_peut_modifier_un_seul_champ_du_produit(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));
        $produit = Produit::query()->firstOrFail();

        $this->patchJson('/api/produits/'.$produit->id, [
            'quantite_produit' => 23,
        ])
            ->assertOk()
            ->assertJsonPath('data.quantite_produit', 23);

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 23,
        ]);
    }

    public function test_un_prix_avec_plus_de_deux_decimales_est_refuse(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));

        $this->postJson('/api/produits', [
            'bloc_id' => Bloc::query()->firstOrFail()->id,
            'label_produit' => 'Prix invalide',
            'type_produit' => 'aliment',
            'quantite_produit' => 2,
            'prix_produit' => '10.999',
        ])->assertUnprocessable()->assertJsonValidationErrors('prix_produit');
    }

    public function test_un_prix_qui_depasse_la_precision_de_la_colonne_est_refuse(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));

        $this->postJson('/api/produits', [
            'bloc_id' => Bloc::query()->firstOrFail()->id,
            'label_produit' => 'Prix trop grand',
            'type_produit' => 'aliment',
            'quantite_produit' => 2,
            'prix_produit' => '1000000.00',
        ])->assertUnprocessable()->assertJsonValidationErrors('prix_produit');
    }

    public function test_le_filtre_en_stock_false_ne_retourne_que_les_produits_epuises(): void
    {
        Produit::factory()->create(['quantite_produit' => 0]);
        Produit::factory()->create(['quantite_produit' => 8]);

        $response = $this->getJson('/api/produits?en_stock=false&per_page=100')->assertOk();

        $this->assertNotEmpty($response->json('data'));
        foreach ($response->json('data') as $product) {
            $this->assertSame(0, $product['quantite_produit']);
        }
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
