<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bloc_id',
        'label_produit',
        'description_produit',
        'type_produit',
        'quantite_produit',
        'prix_produit',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bloc()
    {
        return $this->belongsTo(Bloc::class);
    }

    public function lignesCommande()
    {
        return $this->hasMany(LigneCommande::class);
    }

    public function commandes()
    {
        return $this->belongsToMany(
            Commande::class,
            'ligne_commande'
        )->withPivot('quantite', 'prix_unitaire')
            ->withTimestamps();
    }
}
