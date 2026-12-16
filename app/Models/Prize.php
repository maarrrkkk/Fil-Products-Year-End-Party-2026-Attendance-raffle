<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prize extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Prize $prize) {
            $prize->raffle_type ??= 'grand';

            if (! $prize->number) {
                $prize->number = (int) static::query()
                    ->where('raffle_type', $prize->raffle_type)
                    ->max('number') + 1;
            }
        });
    }

    public function winners()
    {
        return $this->hasMany(Winner::class);
    }
}
