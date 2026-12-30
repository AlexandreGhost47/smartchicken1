<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nom_user',
        'phone_user',
        'email',
        'sexe_user',
        'login_user',
        'password',
        'statut_user',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    public function produits()
    {
        return $this->hasMany(Produit::class);
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }

    /**
     * Vérifier si l'utilisateur possède une permission.
     */
    public function hasPermission(string $label): bool
    {
        return $this->roles()
            ->whereHas('permissions', function ($query) use ($label) {
                $query->where('label_permission', $label);
            })
            ->exists();
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;

        return $this->roles()
            ->whereIn('label', $roles)
            ->exists();
    }

    /** @return list<string> */
    public function roleLabels(): array
    {
        return $this->roles()->pluck('label')->all();
    }

    public function getJWTIdentifier(): int|string
    {
        return $this->getKey();
    }

    /** @return array<string, mixed> */
    public function getJWTCustomClaims(): array
    {
        return ['roles' => $this->roleLabels()];
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
