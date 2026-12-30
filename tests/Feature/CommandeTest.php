<?php

namespace Tests\Feature;

use App\Models\Bloc;
use App\Models\Commande;
use App\Models\Produit;
use App\Models\Role;
use App\Models\User;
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

    private function creerUtilisateurAvecRole(string $role): User
    {
        $user = User::factory()->create();

        $role = Role::where('label', $role)->firstOrFail();

        $user->roles()->attach($role);

        return $user;
    }

    private function creerProduit(array $attributs = []): Produit
    {
        return Produit::factory()->create(array_merge([
            'bloc_id' => Bloc::firstOrFail()->id,
            'quantite_produit' => 100,
            'prix_produit' => 1000,
        ], $attributs));
    }

    private function creerCommandeAvecLigne(
        User $user,
        Produit $produit,
        int $quantite
    ): Commande {
        $commande = Commande::factory()->create([
            'user_id' => $user->id,
            'statut_commande' => 'en_attente',
        ]);

        $commande->lignes()->create([
            'produit_id' => $produit->id,
            'quantite' => $quantite,
            'prix_unitaire' => $produit->prix_produit,
        ]);

        return $commande;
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
            ->assertOk()
            ->assertJsonFragment([
                'id' => $commandeUtilisateur->id,
            ])
            ->assertJsonMissing([
                'id' => $commandeAutreUtilisateur->id,
            ]);
    }

    public function test_un_utilisateur_ne_peut_pas_consulter_la_commande_d_un_autre(): void
    {
        $user = User::factory()->create();

        $autreUser = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $autreUser->id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/commandes/'.$commande->id)
            ->assertForbidden();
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
            ->assertOk()
            ->assertJsonFragment([
                'id' => $commande->id,
            ]);
    }

    public function test_un_employe_ne_voit_pas_les_commandes_des_autres(): void
    {
        $employe = $this->creerUtilisateurAvecRole('employe');

        $autreUser = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $autreUser->id,
        ]);

        Sanctum::actingAs($employe);

        $this->getJson('/api/commandes')
            ->assertOk()
            ->assertJsonMissing([
                'id' => $commande->id,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. CRÉATION DES COMMANDES
    |--------------------------------------------------------------------------
    */

    public function test_un_utilisateur_peut_creer_une_commande_avec_plusieurs_produits(): void
    {
        $user = User::factory()->create();

        $produitA = $this->creerProduit([
            'prix_produit' => 1000,
        ]);

        $produitB = $this->creerProduit([
            'prix_produit' => 2000,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/commandes', [
            'lignes' => [
                [
                    'produit_id' => $produitA->id,
                    'quantite' => 3,
                ],
                [
                    'produit_id' => $produitB->id,
                    'quantite' => 2,
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.statut_commande', 'en_attente')
            ->assertJsonCount(2, 'data.lignes');

        $this->assertDatabaseHas('commandes', [
            'user_id' => $user->id,
            'total_commande' => 7000,
            'statut_commande' => 'en_attente',
        ]);

        $this->assertDatabaseHas('ligne_commande', [
            'produit_id' => $produitA->id,
            'quantite' => 3,
            'prix_unitaire' => 1000,
        ]);

        $this->assertDatabaseHas('ligne_commande', [
            'produit_id' => $produitB->id,
            'quantite' => 2,
            'prix_unitaire' => 2000,
        ]);
    }

    public function test_le_stock_ne_change_pas_a_la_creation_d_une_commande(): void
    {
        $user = User::factory()->create();

        $produit = $this->creerProduit([
            'quantite_produit' => 50,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/commandes', [
            'lignes' => [
                [
                    'produit_id' => $produit->id,
                    'quantite' => 5,
                ],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 50,
        ]);
    }

    public function test_une_commande_sans_lignes_est_refusee(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/commandes', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lignes');
    }

    public function test_une_commande_avec_un_produit_inexistant_est_refusee(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/commandes', [
            'lignes' => [
                [
                    'produit_id' => 999999,
                    'quantite' => 2,
                ],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lignes.0.produit_id');
    }

    public function test_une_quantite_inferieure_a_un_est_refusee(): void
    {
        $produit = $this->creerProduit();

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/commandes', [
            'lignes' => [
                [
                    'produit_id' => $produit->id,
                    'quantite' => 0,
                ],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lignes.0.quantite');
    }

    /*
    |--------------------------------------------------------------------------
    | 4. AUTORISATIONS ET STATUTS
    |--------------------------------------------------------------------------
    */

    public function test_un_client_ne_peut_pas_modifier_directement_le_statut(): void
    {
        $user = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'validee',
        ])->assertForbidden();

        $this->assertDatabaseHas('commandes', [
            'id' => $commande->id,
            'statut_commande' => 'en_attente',
        ]);
    }

    public function test_un_employe_ne_peut_pas_valider_une_commande(): void
    {
        $employe = $this->creerUtilisateurAvecRole('employe');

        $client = User::factory()->create();

        $produit = $this->creerProduit();

        $commande = $this->creerCommandeAvecLigne(
            $client,
            $produit,
            5
        );

        Sanctum::actingAs($employe);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'validee',
        ])->assertForbidden();

        $this->assertDatabaseHas('commandes', [
            'id' => $commande->id,
            'statut_commande' => 'en_attente',
        ]);

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 100,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. VALIDATION ET STOCK
    |--------------------------------------------------------------------------
    */

    public function test_un_administrateur_peut_valider_une_commande_et_le_stock_diminue(): void
    {
        $admin = User::where('login_user', 'admin')->firstOrFail();

        $client = User::factory()->create();

        $produit = $this->creerProduit([
            'quantite_produit' => 50,
        ]);

        $commande = $this->creerCommandeAvecLigne(
            $client,
            $produit,
            10
        );

        Sanctum::actingAs($admin);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'validee',
        ])
            ->assertOk()
            ->assertJsonPath('data.statut_commande', 'validee');

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 40,
        ]);
    }

    public function test_un_gerant_peut_valider_une_commande(): void
    {
        $gerant = $this->creerUtilisateurAvecRole('gerant');

        $client = User::factory()->create();

        $produit = $this->creerProduit([
            'quantite_produit' => 20,
        ]);

        $commande = $this->creerCommandeAvecLigne(
            $client,
            $produit,
            4
        );

        Sanctum::actingAs($gerant);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'validee',
        ])->assertOk();

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 16,
        ]);
    }

    public function test_une_commande_ne_peut_pas_etre_validee_si_le_stock_est_insuffisant(): void
    {
        $admin = User::where('login_user', 'admin')->firstOrFail();

        $client = User::factory()->create();

        $produit = $this->creerProduit([
            'quantite_produit' => 3,
        ]);

        $commande = $this->creerCommandeAvecLigne(
            $client,
            $produit,
            5
        );

        Sanctum::actingAs($admin);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'validee',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stock');

        $this->assertDatabaseHas('commandes', [
            'id' => $commande->id,
            'statut_commande' => 'en_attente',
        ]);

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 3,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 6. LIVRAISON ET ANNULATION
    |--------------------------------------------------------------------------
    */

    public function test_la_livraison_ne_modifie_pas_le_stock(): void
    {
        $admin = User::where('login_user', 'admin')->firstOrFail();

        $client = User::factory()->create();

        $produit = $this->creerProduit([
            'quantite_produit' => 50,
        ]);

        $commande = $this->creerCommandeAvecLigne(
            $client,
            $produit,
            10
        );

        Sanctum::actingAs($admin);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'validee',
        ])->assertOk();

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'livree',
        ])->assertOk();

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 40,
        ]);
    }

    public function test_annuler_une_commande_en_attente_ne_modifie_pas_le_stock(): void
    {
        $admin = User::where('login_user', 'admin')->firstOrFail();

        $client = User::factory()->create();

        $produit = $this->creerProduit([
            'quantite_produit' => 50,
        ]);

        $commande = $this->creerCommandeAvecLigne(
            $client,
            $produit,
            10
        );

        Sanctum::actingAs($admin);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'annulee',
        ])
            ->assertOk()
            ->assertJsonPath('data.statut_commande', 'annulee');

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 50,
        ]);
    }

    public function test_annuler_une_commande_validee_restaure_le_stock(): void
    {
        $admin = User::where('login_user', 'admin')->firstOrFail();

        $client = User::factory()->create();

        $produit = $this->creerProduit([
            'quantite_produit' => 50,
        ]);

        $commande = $this->creerCommandeAvecLigne(
            $client,
            $produit,
            10
        );

        Sanctum::actingAs($admin);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'validee',
        ])->assertOk();

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'annulee',
        ])
            ->assertOk()
            ->assertJsonPath('data.statut_commande', 'annulee');

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 50,
        ]);
    }

    public function test_une_commande_annulee_ne_peut_pas_etre_revalidee(): void
    {
        $admin = User::where('login_user', 'admin')->firstOrFail();

        $client = User::factory()->create();

        $produit = $this->creerProduit();

        $commande = $this->creerCommandeAvecLigne(
            $client,
            $produit,
            2
        );

        Sanctum::actingAs($admin);

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'annulee',
        ])->assertOk();

        $this->patchJson('/api/commandes/'.$commande->id.'/statut', [
            'statut_commande' => 'validee',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'quantite_produit' => 100,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 7. SUPPRESSION DES COMMANDES
    |--------------------------------------------------------------------------
    */

    public function test_un_utilisateur_peut_supprimer_sa_commande_en_attente(): void
    {
        $user = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $user->id,
            'statut_commande' => 'en_attente',
        ]);

        Sanctum::actingAs($user);

        $this->deleteJson('/api/commandes/'.$commande->id)
            ->assertNoContent();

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

        $this->deleteJson('/api/commandes/'.$commande->id)
            ->assertForbidden();

        $this->assertDatabaseHas('commandes', [
            'id' => $commande->id,
        ]);
    }

    public function test_un_utilisateur_ne_peut_pas_supprimer_une_commande_validee(): void
    {
        $user = User::factory()->create();

        $commande = Commande::factory()->create([
            'user_id' => $user->id,
            'statut_commande' => 'validee',
        ]);

        Sanctum::actingAs($user);

        $this->deleteJson('/api/commandes/'.$commande->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('commandes', [
            'id' => $commande->id,
        ]);
    }
}
