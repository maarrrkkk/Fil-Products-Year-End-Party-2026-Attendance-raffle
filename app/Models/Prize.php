<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prize extends Model
{
    protected $guarded = [];

    public function winners()
    {
        return $this->hasMany(Winner::class);
    }
}
