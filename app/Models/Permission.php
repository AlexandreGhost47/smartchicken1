<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $fillable = ['label_permission'];

    public function roles() {
        return $this->belongsToMany(Role::class);
    }
}
