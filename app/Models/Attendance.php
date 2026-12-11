<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $guarded = [];
    public function scanner() { return $this->belongsTo(User::class, "scanned_by"); }
}
