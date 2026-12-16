<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $guarded = [];
    public function ticket() { return $this->hasOne(Ticket::class); }
    public function attendance() { return $this->hasOne(Attendance::class); }
    public function winners() { return $this->hasMany(Winner::class); }
}
