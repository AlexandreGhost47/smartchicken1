<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Vaccin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VaccinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_une_requete_sans_token_est_refusee_avec_401(): void
    {
        $this->getJson('/api/vaccins')->assertUnauthorized();
    }

    public function test_un_administrateur_peut_creer_un_vaccin(): void
    {
        Sanctum::actingAs($this->userWithRole('admin'));

        $this->postJson('/api/vaccins', [
            'label_vaccin' => 'Bronchite infectieuse',
            'prix_vaccin' => '1250.50',
        ])
            ->assertCreated()
            ->assertJsonPath('data.label_vaccin', 'Bronchite infectieuse')
            ->assertJsonPath('data.prix_vaccin', '1250.50');

        $this->assertDatabaseHas('vaccins', [
            'label_vaccin' => 'Bronchite infectieuse',
            'prix_vaccin' => '1250.50',
        ]);
    }

    public function test_un_prix_de_vaccin_avec_trop_de_decimales_est_refuse_avec_422(): void
    {
        Sanctum::actingAs($this->userWithRole('admin'));

        $this->postJson('/api/vaccins', [
            'label_vaccin' => 'Prix invalide',
            'prix_vaccin' => '10.999',
        ])->assertUnprocessable()->assertJsonValidationErrors('prix_vaccin');
    }

    public function test_un_employe_ne_peut_pas_creer_un_vaccin(): void
    {
        Sanctum::actingAs($this->userWithRole('employe'));

        $this->postJson('/api/vaccins', [
            'label_vaccin' => 'Interdit',
            'prix_vaccin' => 100,
        ])->assertForbidden();
    }

    public function test_un_administrateur_peut_modifier_partiellement_un_vaccin(): void
    {
        Sanctum::actingAs($this->userWithRole('admin'));
        $vaccin = Vaccin::query()->firstOrFail();

        $this->patchJson('/api/vaccins/'.$vaccin->id, [
            'prix_vaccin' => '2200.00',
        ])
            ->assertOk()
            ->assertJsonPath('data.prix_vaccin', '2200.00');

        $this->assertDatabaseHas('vaccins', [
            'id' => $vaccin->id,
            'prix_vaccin' => '2200.00',
        ]);
    }

    private function userWithRole(string $label): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('label', $label)->firstOrFail());

        return $user;
    }
}
