<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bloc extends Model
{
    protected $fillable = ['label_bloc'];

    public function produits() {
        return $this->hasMany(Produit::class);
    }

    public function vaccins() {
        return $this->belongsToMany(Vaccin::class);
    }
}
