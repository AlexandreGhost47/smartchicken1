<?php

namespace Tests\Feature;

use App\Models\Bloc;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserTest extends TestCase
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

        $user->roles()->attach(
            Role::where('label', $role)->first()
        );

        return $user;
    }

    public function test_un_utilisateur_non_connecte_ne_peut_pas_lister_les_utilisateurs(): void
    {
        $this->getJson('/api/users')
            ->assertStatus(401);
    }

    public function test_un_administrateur_peut_lister_les_utilisateurs(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'nom_user',
                        'email',
                        'login_user',
                        'statut_user',
                        'roles',
                    ],
                ],
            ]);
    }

    public function test_un_employe_ne_peut_pas_lister_les_utilisateurs(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('employe')
        );

        $this->getJson('/api/users')
            ->assertStatus(403);
    }

    public function test_un_gerant_ne_peut_pas_lister_les_utilisateurs(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('gerant')
        );

        $this->getJson('/api/users')
            ->assertStatus(403);
    }

    public function test_un_administrateur_peut_creer_un_utilisateur(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $this->postJson('/api/users', [
            'nom_user' => 'Jean Dupont',
            'phone_user' => '699123456',
            'email' => 'jean@example.com',
            'sexe_user' => 'M',
            'login_user' => 'jean',
            'password' => 'password123',
            'statut_user' => 'actif',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nom_user', 'Jean Dupont');

        $this->assertDatabaseHas('users', [
            'login_user' => 'jean',
            'email' => 'jean@example.com',
        ]);
    }

    public function test_un_employe_ne_peut_pas_creer_un_utilisateur(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('employe')
        );

        $this->postJson('/api/users', [
            'nom_user' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'login_user' => 'jean',
            'password' => 'password123',
        ])
            ->assertStatus(403);
    }

    public function test_un_administrateur_peut_modifier_un_utilisateur(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'nom_user' => 'Nom modifié',
        ])
            ->assertOk()
            ->assertJsonPath('data.nom_user', 'Nom modifié');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'nom_user' => 'Nom modifié',
        ]);
    }

    public function test_un_administrateur_peut_modifier_les_roles_d_un_utilisateur(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();

        $role = Role::where('label', 'gerant')->first();

        $this->patchJson('/api/users/'.$user->id, [
            'role_ids' => [$role->id], ])->assertOk();

        $this->assertDatabaseHas('role_user', [
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_un_administrateur_ne_peut_pas_attribuer_un_email_deja_utilise(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();
        $autreUser = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'email' => $autreUser->email,
        ])->assertStatus(422);
    }

    public function test_un_administrateur_ne_peut_pas_attribuer_un_login_deja_utilise(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();
        $autreUser = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'login_user' => $autreUser->login_user,
        ])->assertStatus(422);
    }

    public function test_un_administrateur_ne_peut_pas_definir_un_mot_de_passe_trop_court(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'password' => '12345',
        ])->assertStatus(422);
    }

    public function test_un_administrateur_ne_peut_pas_attribuer_un_role_inexistant(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'role_ids' => [999999],
        ])->assertStatus(422);
    }

    public function test_un_administrateur_ne_peut_pas_supprimer_un_utilisateur_qui_possede_des_produits(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();

        $user->produits()->create([
            'bloc_id' => Bloc::first()->id,
            'label_produit' => 'Produit de test',
            'type_produit' => 'aliment',
            'quantite_produit' => 10,
            'prix_produit' => 5000,
        ]);

        $this->deleteJson('/api/users/'.$user->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }

    public function test_un_administrateur_ne_peut_pas_supprimer_un_utilisateur_qui_possede_des_commandes(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();

        $user->commandes()->create([
            'date_commande' => now(),
            'total_commande' => 15000,
            'statut_commande' => 'en_attente',
        ]);

        $this->deleteJson('/api/users/'.$user->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }

    public function test_un_administrateur_peut_supprimer_un_utilisateur_sans_dependances(): void
    {
        Sanctum::actingAs(
            $this->utilisateurAvecRole('admin')
        );

        $user = User::factory()->create();

        $this->deleteJson('/api/users/'.$user->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }

    public function test_un_administrateur_peut_consulter_un_utilisateur(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('admin'));

        $user = User::factory()->create();

        $this->getJson('/api/users/'.$user->id)
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_un_employe_ne_peut_pas_consulter_un_utilisateur(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));

        $user = User::factory()->create();

        $this->getJson('/api/users/'.$user->id)
            ->assertForbidden();
    }

    public function test_un_employe_ne_peut_pas_modifier_un_utilisateur(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));

        $user = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'nom_user' => 'Modification interdite',
        ])->assertForbidden();
    }

    public function test_un_employe_ne_peut_pas_supprimer_un_utilisateur(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('employe'));

        $user = User::factory()->create();

        $this->deleteJson('/api/users/'.$user->id)
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_un_administrateur_peut_conserver_son_propre_email(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('admin'));

        $user = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'email' => $user->email,
        ])->assertOk();
    }

    public function test_un_administrateur_peut_conserver_son_propre_login(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('admin'));

        $user = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'login_user' => $user->login_user,
        ])->assertOk();
    }

    public function test_un_administrateur_peut_desactiver_un_utilisateur(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('admin'));

        $user = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'statut_user' => 'inactif',
        ])
            ->assertOk()
            ->assertJsonPath('data.statut_user', 'inactif');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'statut_user' => 'inactif',
        ]);
    }

    public function test_un_administrateur_ne_peut_pas_utiliser_un_statut_invalide(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('admin'));

        $user = User::factory()->create();

        $this->patchJson('/api/users/'.$user->id, [
            'statut_user' => 'supprime',
        ])->assertUnprocessable();
    }

    public function test_un_administrateur_peut_retirer_tous_les_roles_d_un_utilisateur(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('admin'));

        $user = User::factory()->create();
        $role = Role::where('label', 'gerant')->first();

        $user->roles()->attach($role);

        $this->patchJson('/api/users/'.$user->id, [
            'role_ids' => [],
        ])->assertOk();

        $this->assertDatabaseMissing('role_user', [
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_un_administrateur_peut_creer_un_utilisateur_sans_role(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('admin'));

        $this->postJson('/api/users', [
            'nom_user' => 'Utilisateur sans rôle',
            'email' => 'sansrole@example.com',
            'login_user' => 'sansrole',
            'password' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nom_user', 'Utilisateur sans rôle');

        $user = User::where('login_user', 'sansrole')->firstOrFail();

        $this->assertCount(0, $user->roles);
    }

    public function test_la_ressource_utilisateur_ne_retourne_jamais_le_mot_de_passe(): void
    {
        Sanctum::actingAs($this->utilisateurAvecRole('admin'));

        $user = User::factory()->create();

        $this->getJson('/api/users/'.$user->id)
            ->assertOk()
            ->assertJsonMissingPath('data.password');
    }
}
