<?php

namespace Database\Seeders;

use App\Models\Produit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Prepares the dedicated MariaDB database used by the concurrent stock test.
 */
class ConcurrentStockSeeder extends Seeder
{
    public function run(): void
    {
        if (
            app()->environment('production')
            || DB::connection()->getDriverName() !== 'mysql'
            || DB::connection()->getDatabaseName() !== 'smartchicken_concurrency_test'
            || ! (bool) env('SMARTCHICKEN_ALLOW_CONCURRENCY_SEED', false)
        ) {
            throw new RuntimeException(
                'ConcurrentStockSeeder is restricted to the explicitly enabled smartchicken_concurrency_test MariaDB database.'
            );
        }

        $this->call(DatabaseSeeder::class);

        $product = Produit::query()->orderBy('id')->firstOrFail();
        $product->update(['quantite_produit' => 50]);

        $this->command?->info('Concurrent stock test product id: '.$product->getKey());
    }
}
