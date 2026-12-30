<?php

namespace Tests\Feature\Performance;

use App\Models\Produit;
use App\Models\User;
use Database\Seeders\ChargeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('charge')]
class ChargeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ChargeSeeder::class);
    }

    public function test_catalogue_has_constant_query_count_and_returns_a_filtered_page(): void
    {
        [$response, $queryCount, $durationMilliseconds] = $this->measure(
            fn () => $this->getJson('/api/produits?per_page=50&type_produit=aliment&en_stock=1&tri=prix_produit&ordre=desc')
        );

        $response->assertOk()->assertJsonCount(50, 'data');
        $this->assertLessThanOrEqual(4, $queryCount);
        $this->assertLessThan(500, $durationMilliseconds);
    }

    public function test_last_catalogue_page_is_paginated_with_the_same_response_contract(): void
    {
        $lastPage = $this->getJson('/api/produits?per_page=50')->json('meta.last_page');

        [$response, , $durationMilliseconds] = $this->measure(
            fn () => $this->getJson('/api/produits?per_page=50&page='.$lastPage)
        );

        $response->assertOk()->assertJsonPath('meta.last_page', $lastPage);
        $this->assertLessThan(500, $durationMilliseconds);
    }

    public function test_manager_can_list_a_page_of_orders_without_n_plus_one_queries(): void
    {
        Sanctum::actingAs(User::query()->where('login_user', 'like', 'gerant_%')->firstOrFail());

        [$response, $queryCount, $durationMilliseconds] = $this->measure(
            fn () => $this->getJson('/api/commandes?per_page=100')
        );

        $response->assertOk()
            ->assertJsonCount(100, 'data')
            ->assertJsonPath('meta.total', 5000);
        $this->assertLessThanOrEqual(6, $queryCount);
        $this->assertLessThan(500, $durationMilliseconds);
    }

    public function test_order_creation_keeps_stock_and_total_consistent_on_a_large_database(): void
    {
        $client = User::query()->where('login_user', 'like', 'client_%')->firstOrFail();
        Sanctum::actingAs($client);

        $product = Produit::query()->where('quantite_produit', '>=', 5)->firstOrFail();
        $stockBefore = $product->quantite_produit;

        [$response, , $durationMilliseconds] = $this->measure(
            fn () => $this->postJson('/api/commandes', [
                'lignes' => [['produit_id' => $product->id, 'quantite' => 5]],
            ])
        );

        $response->assertCreated();
        $this->assertSame($stockBefore, $product->fresh()->quantite_produit);
        $this->assertLessThan(500, $durationMilliseconds);
    }

    /** @return array{0: mixed, 1: int, 2: float} */
    private function measure(callable $request): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $startedAt = hrtime(true);
        $response = $request();
        $durationMilliseconds = (hrtime(true) - $startedAt) / 1e6;
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        return [$response, $queryCount, $durationMilliseconds];
    }
}
