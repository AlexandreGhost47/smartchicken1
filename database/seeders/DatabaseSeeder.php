<?php

namespace Database\Seeders;

use App\Models\Bloc;
use App\Models\Permission;
use App\Models\Produit;
use App\Models\Role;
use App\Models\Vaccin;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $labels = ['produits.gerer', 'commandes.gerer', 'blocs.gerer','vaccins.gerer', 'users.gerer'];

        $permissions = collect($labels)->mapWithKeys(fn ($label) => [$label => Permission::create(['label_permission' =>$label])]);

        $admin = Role::create(['label' => 'admin']);

        $gerant = Role::create(['label' => 'gerant']);

        $employe = Role::create(['label' => 'employe']);

        $admin->permissions()->attach($permissions->pluck('id')->all());

        $gerant->permissions()->attach($permissions->only(['produits.gerer', 'commandes.gerer','blocs.gerer', 'vaccins.gerer'])->pluck('id')->all());

        $employe->permissions()->attach($permissions->only(['produits.gerer', 'commandes.gerer'])->pluck('id')->all());

        $blocA = Bloc::create(['label_bloc' => 'Bloc A']);

        Bloc::create(['label_bloc' => 'Bloc B']);

        $newcastle = Vaccin::create(['label_vaccin' => 'Newcastle', 'prix_vaccin'=> 1500]);

        $gumboro = Vaccin::create(['label_vaccin' => 'Gumboro', 'prix_vaccin' =>2000]);

        $blocA->vaccins()->attach([$newcastle->id, $gumboro->id]);


        $user = User::create([
            'nom_user' => 'Administrateur',
            'phone_user' => '690000000',
            'email' => 'admin@smartchicken.test',
            'sexe_user' => 'M',
            'login_user' => 'admin',
            'password' => 'password',
            'statut_user' => 'actif',
        ]);

        $user->roles()->attach($admin);

        Produit::factory(10)->create(['user_id' => $user->id, 'bloc_id' =>$blocA->id]);
    }
}
