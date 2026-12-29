<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vaccin extends Model
{
    /** @use HasFactory<\Database\Factories\VaccinFactory> */
    use HasFactory;

    protected $fillable = ['label_vaccin', 'prix_vaccin'];

    public function blocs() {
        return $this->belongsToMany(Bloc::class);
    }
}
