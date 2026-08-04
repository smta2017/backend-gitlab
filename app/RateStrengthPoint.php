<?php

namespace App;

use App\Entities\Rating;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RateStrengthPoint extends Model
{
    use HasFactory;

    public $timestamps = true;

    protected $fillable = [
        'rating_id',
        'criteria_id',
        'criteria_code',
        'type',
        'category',
        'answer'
    ];


    public function rate()
    {
        return $this->belongsTo(Rating::class, 'rating_id');
    }
}
