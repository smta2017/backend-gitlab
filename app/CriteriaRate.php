<?php

namespace App;

use App\Entities\Rating;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CriteriaRate extends Model
{
    use HasFactory;

    public $timestamps = true;

    protected $fillable = [
        'rating_id',
        'criteria_code',
        'answer'
    ];


    public function rate()
    {
        return $this->belongsTo(Rating::class, 'rating_id');
    }
}
