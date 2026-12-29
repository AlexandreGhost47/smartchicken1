<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;


class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['nom_user', 'phone_user', 'email', 'sexe_user','login_user', 'password', 'statut_user'];
    protected $hidden = ['password', 'remember_token'];

    public function roles() {
        return $this->belongsToMany(Role::class);
    }
    public function produits() {
        return $this->hasMany(Produit::class);
    }
    public function commandes() {
        return $this->hasMany(Commande::class);
    }
    public function hasPermission(string $label): bool{
        return $this->roles()->whereHas('permissions', fn ($query) => $query->where('label_permission', $label))->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
