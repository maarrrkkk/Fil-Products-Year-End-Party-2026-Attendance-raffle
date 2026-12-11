<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Winner extends Model
{
    protected $guarded = [];
    public function employee() { return $this->belongsTo(Employee::class); }
    public function prizeRecord() { return $this->belongsTo(Prize::class, 'prize_id'); }
}
