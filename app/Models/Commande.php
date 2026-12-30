<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date_commande',
        'total_commande',
        'statut_commande',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lignes()
    {
        return $this->hasMany(LigneCommande::class);
    }

    public function produits()
    {
        return $this->belongsToMany(
            Produit::class,
            'ligne_commande'
        )->withPivot('quantite', 'prix_unitaire')
            ->withTimestamps();
    }
}
