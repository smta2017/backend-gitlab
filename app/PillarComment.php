<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PillarComment extends Model
{
    use HasFactory;

     public $fillable = [
        'assessment_id',
        'pillar_id',
        'user_id',
        'entity_id',
        'campaign_id',
        'rate_type',
        'key_strengths',
        'key_improvement',
        'score'
    ];
}
