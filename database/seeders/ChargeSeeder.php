<?php

namespace Database\Seeders;

use App\Models\Bloc;
use App\Models\Role;
use App\Models\Vaccin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Adds isolated load-test data. Run explicitly with db:seed --class=ChargeSeeder.
 */
class ChargeSeeder extends Seeder
{
    use WithoutModelEvents;

    private const BATCH_SIZE = 500;

    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        DB::disableQueryLog();

        $clientCount = max(0, (int) env('CHARGE_CLIENTS', 2000));
        $managerCount = max(1, (int) env('CHARGE_GERANTS', 20));
        $productCount = max(0, (int) env('CHARGE_PRODUITS', 10000));
        $orderCount = max(0, (int) env('CHARGE_COMMANDES', 5000));

        $this->createUsers($clientCount, 'client');
        $this->createUsers($managerCount, 'gerant');
        $this->createFarm();
        $this->createProducts($productCount);
        $this->createOrders($orderCount);

        $this->command?->table(
            ['Table', 'Lignes'],
            collect(['users', 'produits', 'commandes', 'ligne_commande', 'bloc_vaccin'])
                ->map(fn (string $table): array => [$table, number_format(DB::table($table)->count())])
                ->all()
        );
    }

    private function createUsers(int $count, string $roleLabel): void
    {
        if ($count === 0) {
            return;
        }

        $nextId = (int) DB::table('users')->max('id');
        $roleId = Role::query()->where('label', $roleLabel)->value('id');
        $password = Hash::make('password123');
        $now = now();

        foreach ($this->batches($count) as $batchSize) {
            $users = [];
            $roleAssignments = [];

            for ($index = 0; $index < $batchSize; $index++) {
                $nextId++;
                $login = $roleLabel.'_'.$nextId;

                $users[] = [
                    'id' => $nextId,
                    'nom_user' => ucfirst($roleLabel).' de charge '.$nextId,
                    'phone_user' => '2376'.str_pad((string) $nextId, 8, '0', STR_PAD_LEFT),
                    'email' => $login.'@charge.smartchicken.cm',
                    'sexe_user' => $nextId % 2 === 0 ? 'M' : 'F',
                    'login_user' => $login,
                    'password' => $password,
                    'statut_user' => 'actif',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $roleAssignments[] = ['role_id' => $roleId, 'user_id' => $nextId];
            }

            DB::table('users')->insert($users);
            DB::table('role_user')->insert($roleAssignments);
        }
    }

    private function createFarm(): void
    {
        $blocks = Bloc::factory()->count(40)->create();
        $vaccins = Vaccin::factory()->count(25)->create();
        $pivotRows = [];

        foreach ($blocks as $block) {
            foreach ($vaccins->random(random_int(2, 5)) as $vaccin) {
                $pivotRows[] = ['bloc_id' => $block->id, 'vaccin_id' => $vaccin->id];
            }
        }

        foreach (array_chunk($pivotRows, self::BATCH_SIZE) as $batch) {
            DB::table('bloc_vaccin')->insertOrIgnore($batch);
        }
    }

    private function createProducts(int $count): void
    {
        if ($count === 0) {
            return;
        }

        $blockIds = Bloc::query()->pluck('id')->all();
        $managerIds = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.label', 'gerant')
            ->pluck('role_user.user_id')
            ->all();
        $now = now();

        foreach ($this->batches($count) as $batchSize) {
            $products = [];

            for ($index = 0; $index < $batchSize; $index++) {
                $products[] = [
                    'user_id' => Arr::random($managerIds),
                    'bloc_id' => Arr::random($blockIds),
                    'label_produit' => fake()->words(3, true),
                    'description_produit' => fake()->sentence(),
                    'type_produit' => fake()->randomElement(['aliment', 'materiel', 'medicament']),
                    'quantite_produit' => fake()->numberBetween(0, 500),
                    'prix_produit' => fake()->randomFloat(2, 100, 50000),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('produits')->insert($products);
        }
    }

    private function createOrders(int $count): void
    {
        if ($count === 0) {
            return;
        }

        $productRows = DB::table('produits')->select(['id', 'prix_produit'])->get();
        $productPrices = $productRows->pluck('prix_produit', 'id')->all();
        $clientIds = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.label', 'client')
            ->pluck('role_user.user_id')
            ->all();
        $nextOrderId = (int) DB::table('commandes')->max('id');
        $now = now();

        foreach ($this->batches($count) as $batchSize) {
            $orders = [];
            $lines = [];

            for ($index = 0; $index < $batchSize; $index++) {
                $nextOrderId++;
                $selectedProductIds = array_rand($productPrices, min(random_int(1, 4), count($productPrices)));
                $selectedProductIds = (array) $selectedProductIds;
                $total = 0;

                foreach ($selectedProductIds as $productId) {
                    $quantity = random_int(1, 10);
                    $unitPrice = (float) $productPrices[$productId];
                    $total += $quantity * $unitPrice;
                    $lines[] = [
                        'commande_id' => $nextOrderId,
                        'produit_id' => $productId,
                        'quantite' => $quantity,
                        'prix_unitaire' => $unitPrice,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $orders[] = [
                    'id' => $nextOrderId,
                    'user_id' => Arr::random($clientIds),
                    'date_commande' => $now->copy()->subDays(random_int(0, 365))->toDateString(),
                    'total_commande' => round($total, 2),
                    'statut_commande' => Arr::random(['livree', 'livree', 'en_cours', 'annulee']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('commandes')->insert($orders);

            foreach (array_chunk($lines, self::BATCH_SIZE) as $batch) {
                DB::table('ligne_commande')->insert($batch);
            }
        }
    }

    /** @return list<int> */
    private function batches(int $count): array
    {
        $batches = [];

        while ($count > 0) {
            $batchSize = min($count, self::BATCH_SIZE);
            $batches[] = $batchSize;
            $count -= $batchSize;
        }

        return $batches;
    }
}
