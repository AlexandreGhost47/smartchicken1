<?php

namespace Database\Seeders;

use App\Models\Bloc;
use App\Models\Permission;
use App\Models\Produit;
use App\Models\Role;
use App\Models\User;
use App\Models\Vaccin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const ROLE_PERMISSIONS = [
        'admin' => ['produits.gerer', 'commandes.gerer', 'blocs.gerer', 'vaccins.gerer', 'users.gerer'],
        'gerant' => ['produits.gerer', 'commandes.gerer', 'blocs.gerer', 'vaccins.gerer'],
        'employe' => ['produits.gerer', 'commandes.gerer'],
        'client' => [],
    ];

    public function run(): void
    {
        $permissions = collect([
            'produits.gerer',
            'commandes.gerer',
            'blocs.gerer',
            'vaccins.gerer',
            'users.gerer',
        ])->mapWithKeys(fn (string $label): array => [
            $label => Permission::firstOrCreate(['label_permission' => $label]),
        ]);

        $roles = collect(self::ROLE_PERMISSIONS)->mapWithKeys(
            fn (array $labels, string $roleLabel): array => [
                $roleLabel => Role::firstOrCreate(['label' => $roleLabel]),
            ]
        );

        foreach (self::ROLE_PERMISSIONS as $roleLabel => $permissionLabels) {
            $roles[$roleLabel]->permissions()->sync(
                collect($permissionLabels)->map(fn (string $label): int => $permissions[$label]->getKey())->all()
            );
        }

        $bloc = Bloc::firstOrCreate(['label_bloc' => 'Bloc A']);
        Bloc::firstOrCreate(['label_bloc' => 'Bloc B']);

        $vaccins = collect([
            'Newcastle' => 1500,
            'Gumboro' => 2000,
        ])->mapWithKeys(fn (int $prix, string $label): array => [
            $label => Vaccin::firstOrCreate(
                ['label_vaccin' => $label],
                ['prix_vaccin' => $prix]
            ),
        ]);
        $bloc->vaccins()->syncWithoutDetaching($vaccins->pluck('id')->all());

        $admin = User::firstOrCreate(
            ['login_user' => 'admin'],
            [
                'nom_user' => 'Administrateur',
                'phone_user' => '690000000',
                'email' => 'admin@smartchicken.test',
                'sexe_user' => 'M',
                'password' => 'password123',
                'statut_user' => 'actif',
            ]
        );
        $admin->roles()->syncWithoutDetaching([$roles['admin']->getKey()]);

        if (! Produit::query()->exists()) {
            Produit::factory(10)->create([
                'user_id' => $admin->getKey(),
                'bloc_id' => $bloc->getKey(),
            ]);
        }
    }
}
