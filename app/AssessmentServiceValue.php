<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentServiceValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'assessment_id',
        'user_id',
        'entity_id',
        'campaign_id',
        'service_id',
        'value',
        'rate_type',
    ];

}
