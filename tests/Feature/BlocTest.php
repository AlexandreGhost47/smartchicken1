<?php

namespace Tests\Feature;

use App\Models\Bloc;
use App\Models\Produit;
use App\Models\Role;
use App\Models\User;
use App\Models\Vaccin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BlocTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_un_bloc_avec_des_produits_ne_peut_pas_etre_supprime_avec_409(): void
    {
        Sanctum::actingAs($this->userWithRole('admin'));
        $product = Produit::query()->firstOrFail();
        $block = $product->bloc;

        $this->deleteJson('/api/blocs/'.$block->id)
            ->assertConflict()
            ->assertJsonPath('message', 'Impossible de supprimer ce bloc : il contient encore des produits.');

        $this->assertModelExists($block);
    }

    public function test_un_administrateur_peut_administrer_et_retirer_un_vaccin_d_un_bloc(): void
    {
        Sanctum::actingAs($this->userWithRole('admin'));
        $block = Bloc::query()->whereDoesntHave('produits')->firstOrFail();
        $vaccin = Vaccin::query()->firstOrFail();

        $this->postJson('/api/blocs/'.$block->id.'/vaccins', [
            'vaccin_ids' => [$vaccin->id],
        ])->assertOk();

        $this->assertDatabaseHas('bloc_vaccin', [
            'bloc_id' => $block->id,
            'vaccin_id' => $vaccin->id,
        ]);

        $this->deleteJson('/api/blocs/'.$block->id.'/vaccins/'.$vaccin->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('bloc_vaccin', [
            'bloc_id' => $block->id,
            'vaccin_id' => $vaccin->id,
        ]);
    }

    public function test_un_identifiant_de_vaccin_inexistant_est_refuse_avec_422(): void
    {
        Sanctum::actingAs($this->userWithRole('admin'));
        $block = Bloc::query()->firstOrFail();

        $this->postJson('/api/blocs/'.$block->id.'/vaccins', [
            'vaccin_ids' => [999999],
        ])->assertUnprocessable()->assertJsonValidationErrors('vaccin_ids.0');
    }

    public function test_un_employe_ne_peut_pas_administrer_un_vaccin(): void
    {
        Sanctum::actingAs($this->userWithRole('employe'));
        $block = Bloc::query()->firstOrFail();
        $vaccin = Vaccin::query()->firstOrFail();

        $this->postJson('/api/blocs/'.$block->id.'/vaccins', [
            'vaccin_ids' => [$vaccin->id],
        ])->assertForbidden();
    }

    private function userWithRole(string $label): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('label', $label)->firstOrFail());

        return $user;
    }
}
